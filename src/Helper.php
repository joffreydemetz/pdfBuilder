<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf;

use JDZ\Pdf\Toc;
use JDZ\Pdf\Pdf;

/**
 * Unit conversions, image measures, TCPDF border styles and the writing of the
 * table-of-contents page numbers. imageSize() keeps a per-process cache.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Helper
{
    /**
     * Writes the page number of every TOC mark at each of its positions: right-aligned
     * in the position's cell, black, in the PDF's tocFont at 7.5 pt, and linked to the
     * marked page (its number plus Pdf::$izPageNoOffset). Raises the time limit to at
     * least 120 s, never lowers it and leaves an unlimited one (0) alone. Ends on the
     * last page; does nothing when the TOC has no mark.
     */
    public function exportToc(Toc $toc, Pdf $pdf): void
    {
        if (false !== ($marks = $toc->getMarks())) {
            // at least 120 s, never less than the app's own limit (0 = none)
            $limit = (int) ini_get('max_execution_time');
            if (0 !== $limit) {
                set_time_limit(max(120, $limit));
            }

            foreach ($marks as $data) {
                foreach ($data->positions as $item) {
                    $pdf->setPage($item->p);

                    $pdf->SetFillColorArray([255, 255, 255]);
                    $pdf->SetTextColorArray([0, 0, 0]);
                    $pdf->SetFont($pdf->tocFont, '', $this->px2pt(7.5));

                    $pdf->SetX($item->x);
                    $pdf->SetY($item->y, false);

                    $link = $pdf->AddLink();
                    $pdf->SetLink($link, 0, $data->page + $pdf->izPageNoOffset);

                    $pdf->setCellPaddings(0, $this->px2mm(3), $this->px2mm(10), $this->px2mm(2));
                    $pdf->Cell($item->w, $item->h, $data->page, 0, 0, 'R', false, $link);
                }
            }

            $pdf->lastPage();
        }
    }

    /**
     * Replaces the typographic single quotes (U+2018, U+2019) with straight ones.
     */
    public function cleanText(string $str): string
    {
        $str = str_replace("\xE2\x80\x99", "'", $str);
        $str = str_replace("\xE2\x80\x98", "'", $str);
        return $str;
    }

    /**
     * Upper-cases a UTF-8 string with mbstring; the internal encoding is restored afterwards.
     */
    public function uppercaseString(string $str): string
    {
        return mb_strtoupper($str, 'UTF-8');
    }

    /**
     * Converts px to mm at $dpi (1 px = 25.4 / $dpi mm), not rounded.
     */
    public function px2mm(int|float $px, int $dpi = 72): int|float
    {
        $dpcm = $dpi * 0.393701;

        /* switch($dpi){
          case 72:
            $dpcm = 28.35; // ≈ 30
            break;
          case 96:
            $dpcm = 37.8; // ≈ 40
            break;
          case 150:
            $dpcm = 59.06; // ≈ 60
            break;
          case 300:
            $dpcm = 118.11; // ≈ 120
            break;
          default:
            throw new \Exception($dpi);
            break;
        } */

        $cm = $px / $dpcm; // round($dpcm, 1); // en cm
        $mm = $cm * 10; // en mm
        return $mm;
    }

    /**
     * Converts px to pt at $dpi, rounded to 0.1 pt (at 72 dpi, 1 px = 1 pt).
     */
    public function px2pt(int|float $px, int $dpi = 72): int|float
    {
        $pt = ($px / $dpi) * 72;
        return round($pt, 1);
    }

    /**
     * $percent % of $base, in the unit of $base.
     */
    public function percent2mm(int|float $percent, int|float $base): int|float
    {
        return $base * ($percent / 100);
    }

    /**
     * Converts mm to px at $dpi, rounded to a whole px (a float).
     */
    public function mm2px(int|float $mm, int $dpi = 72): int|float
    {
        $in = $mm * 0.039370079;
        $px = $in * $dpi;
        return round($px);
    }

    /**
     * A TCPDF line style, for the border argument of Cell(), Line() or Rect(): square
     * caps and round joins, or butt caps and miter joins when $rounded or $dash is set.
     *
     * @param int|float    $size  line width in the document unit (mm)
     * @param string|array $color an RGB triple array{0: int, 1: int, 2: int}, stored as given
     * @param bool         $dash  a dash pattern of 1 unit (TCPDF reads true as "1")
     * @return array{width: int|float, color: string|array, cap: string, join: string, dash: int|bool, phase: int}
     */
    public function border(int|float $size, string|array $color, bool $rounded = false, bool $dash = false): array
    {
        $data = [];
        $data['width'] = $size;
        $data['color'] = $color;
        $data['cap']   = 'square'; // round
        $data['join']  = 'round';
        $data['dash']  = 0;
        $data['phase'] = 0;

        if (false !== $dash) {
            $data['cap']  = 'butt';
            $data['join'] = 'miter';
            $data['dash'] = $dash;
        }

        if ($rounded === true) {
            $data['cap']  = 'butt';
            $data['join'] = 'miter';
        }

        return $data;
    }

    /**
     * The same border() style on several sides, keyed for TCPDF's border argument.
     *
     * @param string $sides "all", or side letters T, R, B, L in any order (all four
     *                      letters give "all")
     * @param string|array|null $color see border(); null = black
     * @return array<string, array> side ("all", "T", "R", "B", "L") => border() style
     */
    public function borders(string $sides = 'all', float|int $size = 1, string|array|null $color = null, bool $rounded = false, bool $dash = false): array
    {
        $borders = [];
        $color ??= [0, 0, 0];

        // the four sides, in any order, are "all" (strpos() had its arguments reversed)
        if (str_contains($sides, 'T') && str_contains($sides, 'R') && str_contains($sides, 'B') && str_contains($sides, 'L')) {
            $sides = 'all';
        }

        if ($sides === 'all') {
            $borders['all'] = $this->border($size, $color, $rounded, $dash);
            return $borders;
        }

        while (strlen($sides) > 0) {
            $side = substr($sides, 0, 1);
            $borders[$side] = $this->border($size, $color, $rounded, $dash);
            $sides = substr($sides, 1);
        }

        return $borders;
    }

    /**
     * The pixel size, type and resolution of an image. The resolution is read with GD
     * for JPEG, GIF, PNG, WebP and BMP, and is 96 dpi for other types.
     *
     * @return \stdClass path; width and height in px; type, an IMAGETYPE_* constant;
     *                   resX and resY in dpi
     * @throws \Exception when the file does not exist
     */
    public function getImageInfos(string $path): \stdClass
    {
        $img = new \stdClass();

        if (!file_exists($path)) {
            throw new \Exception('image ' . $path . ' not found');
        }

        // $fi = new \SplFileInfo($path);

        $size = \getimagesize($path);
        if (false === $size) {
            throw new \Exception('image ' . $path . ' cannot be read');
        }
        [$width, $height, $type] = $size;

        $img->path = $path;
        $img->width = $width;
        $img->height = $height;
        $img->type = $type;

        if (\IMAGETYPE_JPEG === $type) {
            $src = \imagecreatefromjpeg($path);
        } elseif (\IMAGETYPE_GIF === $type) {
            $src = \imagecreatefromgif($path);
        } elseif (\IMAGETYPE_PNG === $type) {
            $src = \imagecreatefrompng($path);
        } elseif (\IMAGETYPE_WEBP === $type) {
            $src = \imagecreatefromwebp($path);
        } elseif (\IMAGETYPE_BMP === $type) {
            $src = \imagecreatefrombmp($path);
        } else {
            // GD's default resolution (it used to be left unset: imageSize() then failed)
            $img->resX = 96;
            $img->resY = 96;
            return $img;
        }

        [$resX, $resY] = \imageresolution($src);
        $img->resX = $resX;
        $img->resY = $resY;

        return $img;
    }

    /**
     * The size of an image in mm from its pixels and resolution, scaled down (never up)
     * to fit the caps, ratio kept. Cached per path and caps for the process.
     *
     * @param int|float|null $w maximum width in mm, null or 0 for none
     * @param int|float|null $h maximum height in mm, null or 0 for none
     * @return array{path: string, oriW: int, oriH: int, wPx: int|float, hPx: int|float, resX: int, resY: int, w: float, h: float}
     *         oriW/oriH: pixels; wPx/hPx: scaled pixels; resX/resY: dpi; w/h: mm
     * @throws \Exception when the file does not exist
     */
    public function imageSize(string $path, int|float|null $w = null, int|float|null $h = null): array
    {
        static $images;

        if (!isset($images)) {
            $images = [];
        }

        // the full path: two images with the same name in different folders are different images
        $key  = $path . '.' . ($w ? $w : '-') . '.' . ($h ? $h : '-');

        if (isset($images[$key])) {
            return $images[$key];
        }

        if (!file_exists($path)) {
            throw new \Exception('image ' . $path . ' not found');
        }

        $img = $this->getImageInfos($path);

        // the natural size in mm: the width through the horizontal resolution, the
        // height through the vertical one (they were swapped)
        $wMm = $this->px2mm($img->width, $img->resX);
        $hMm = $this->px2mm($img->height, $img->resY);

        // the box: the smaller scale of the two caps (the width cap was ignored once
        // the height cap applied), worked out in mm so that a binding cap is met
        // exactly (the box used to be rounded to whole pixels: 10 mm gave 9.88 mm)
        $scale = 1;

        if (null !== $w && $w > 0 && $wMm > $w) {
            $scale = min($scale, $w / $wMm);
        }

        if (null !== $h && $h > 0 && $hMm > $h) {
            $scale = min($scale, $h / $hMm);
        }

        $images[$key] = [
            'path' => $img->path,
            'oriW' => $img->width,
            'oriH' => $img->height,
            'wPx'  => $img->width * $scale,
            'hPx'  => $img->height * $scale,
            'resX' => $img->resX,
            'resY' => $img->resY,
            'w'    => $wMm * $scale,
            'h'    => $hMm * $scale,
        ];

        return $images[$key];
    }

    /**
     * Wraps $text (HTML, not escaped) in a span with a line-height of $height pt.
     */
    public function spanner(int|float $height, string $text): string
    {
        return '<span style="line-height:' . $height . 'pt;">' . $text . '</span>';
    }
}
