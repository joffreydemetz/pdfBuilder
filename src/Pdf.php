<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf;

use JDZ\Pdf\Modelizer;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * FPDI bridge: TCPDF 6 with FPDI 2 page import, plus a page-number offset, a header
 * and footer drawn by the current Modelizer, state shared by the modelizers (iz…), and
 * no fetching of remote files.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Pdf extends Fpdi
{
    /** Pages before page 1 of the numbering (covers, TOC): PageNo() subtracts it. */
    public int $izPageNoOffset = 0;
    /** Whether the modelizers print page numbers; read by them, not by this class. */
    public bool $izPageNoShow = false;
    /** Set to true by every AddPage(); for the modelizers. */
    public bool $izOnLeft = false;
    /** The modelizer that draws the header and footer (set by Modelizer::toPdf()). */
    public ?Modelizer $izModel = null;
    /** The sources folder, for the modelizers to build file paths. */
    public string $izSourcesPath = '';
    /** The font family of the TOC page numbers (Helper::exportToc()). */
    public string $tocFont = 'helvetica';

    /**
     * The TCPDF constructor (defaults from TCPDF's config: portrait, mm, A4), then the
     * default monospaced font, an image scale of 1.25, a JPEG quality of 100 and an
     * English, left-to-right, UTF-8 language array.
     *
     * @param string|array<mixed> $format a TCPDF page format name, or [width, height]
     */
    public function __construct(
        string $orientation = PDF_PAGE_ORIENTATION,
        string $unit = PDF_UNIT,
        string|array $format = PDF_PAGE_FORMAT,
        bool $unicode = true,
        string $encoding = 'UTF-8',
        bool $diskcache = false,
        int|bool $pdfa = false,
    ) {
        parent::__construct($orientation, $unit, $format, $unicode, $encoding, $diskcache, $pdfa);

        $this->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $this->setImageScale(1.25);
        $this->setJPEGQuality(100);

        $this->setLanguageArray([
            'a_meta_charset' => 'UTF-8',
            'a_meta_dir' => 'ltr',
            'a_meta_language' => 'en',
            'w_page' => 'Page',
        ]);
    }

    /**
     * Whether a file name points outside the local file system: a URL (any
     * scheme but `file://`), a protocol-relative URL or a UNC path.
     */
    public static function isRemoteFile(string $file): bool
    {
        return 1 === preg_match('#^(?:(?!file://)[a-z][a-z0-9+.-]*://|[/\\\\]{2})#i', $file);
    }

    /**
     * TCPDF::AddPage(), then sets izOnLeft to true. TCPDF's automatic page breaks go
     * through it too.
     */
    public function AddPage($orientation = '', $format = '', $keepmargins = false, $tocpage = false): void
    {
        parent::AddPage($orientation, $format, $keepmargins, $tocpage);

        $this->izOnLeft = true;
    }

    /**
     * The current page number less izPageNoOffset: 0 or negative on the pages before
     * the numbering. The physical page is getPage().
     */
    public function PageNo(): int
    {
        return parent::PageNo() - $this->izPageNoOffset;
    }

    /**
     * Whether a block of height $h fits above the page break from $y
     * (TCPDF::checkPageBreak()). When it does not and $addpage is true, a page is added
     * (and false is still returned). Always true when the automatic page break is off.
     *
     * @param int|float        $h height in the user unit (mm)
     * @param int|float|string $y the top of the block, '' for the current Y
     */
    public function pageHoldsEnoughSpace(int|float $h = 0, int|float|string $y = '', bool $addpage = true): bool
    {
        return !$this->checkPageBreak($h, $y, $addpage);
    }

    /**
     * Called by TCPDF on each page when the header is printed: the current modelizer
     * draws it, if there is one.
     */
    public function Header(): void
    {
        $this->izModel?->Header();
    }

    /**
     * Called by TCPDF on each page when the footer is printed: the current modelizer
     * draws it, if there is one.
     */
    public function Footer(): void
    {
        $this->izModel?->Footer();
    }

    /**
     * TCPDF 6 fetches the URLs it is given (`Image()`, `<img src>` and
     * `<link href>` in writeHTML()) and follows redirects: a remote file is
     * reported missing, so nothing is requested.
     */
    protected function fileExists($file): bool
    {
        if (self::isRemoteFile((string) $file)) {
            return false;
        }

        return parent::fileExists($file);
    }

    /**
     * @see Pdf::fileExists()
     *
     * @return string|false The content, false when the file cannot be read or is remote.
     */
    protected function getCachedFileContents($file): string|false
    {
        if (self::isRemoteFile((string) $file)) {
            return false;
        }

        return parent::getCachedFileContents($file);
    }

    /**
     * FPDI opens the source PDF (setSourceFile()) with fopen(), which requests a URL:
     * a remote file is refused before that.
     *
     * @throws \InvalidArgumentException for a remote file
     */
    protected function getPdfReaderId($file, array $parserParams = []): string
    {
        if (\is_string($file) && self::isRemoteFile($file)) {
            throw new \InvalidArgumentException('A source PDF must be a local file, not a remote one: ' . $file);
        }

        return parent::getPdfReaderId($file, $parserParams);
    }

    /**
     * Registers the styles of a font family with AddFont(), from the TCPDF font files of
     * K_PATH_FONTS.
     *
     * @param list<string> $styles TCPDF style letters: '' for regular, 'B', 'I', 'BI'
     */
    public function addFontStyles(string $family, array $styles = ['']): static
    {
        foreach ($styles as $style) {
            $this->AddFont($family, $style);
        }

        return $this;
    }

    /**
     * TCPDF::Bookmark(); without a page, the bookmark is on the current one, whatever
     * izPageNoOffset is.
     */
    public function Bookmark($txt, $level = 0, $y = -1, $page = '', $style = '', $color = [0, 0, 0], $x = -1, $link = ''): void
    {
        parent::Bookmark($txt, $level, $y, empty($page) ? $this->getPage() : $page, $style, $color, $x, $link);
    }

    /**
     * TCPDF::setDestination(); without a page, the destination is on the current one,
     * whatever izPageNoOffset is.
     *
     * @return string|false the encoded name, false when it is empty
     */
    public function setDestination($name, $y = -1, $page = '', $x = -1): string|false
    {
        return parent::setDestination($name, $y, empty($page) ? $this->getPage() : $page, $x);
    }
}
