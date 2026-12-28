<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf;

use JDZ\Pdf\Modelizer;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * FPDI bridge: TCPDF 6 with FPDI 2 page import, plus a page-number offset, a header
 * and footer drawn by the current Modelizer, generic get()/set() of properties, and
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
     * creator, the default monospaced font, an image scale of 1.25, a JPEG quality of
     * 100 and an English, left-to-right, UTF-8 language array.
     */
    public function __construct($orientation = PDF_PAGE_ORIENTATION, $unit = PDF_UNIT, $format = PDF_PAGE_FORMAT, $unicode = true, $encoding = 'UTF-8', $diskcache = false, $pdfa = false)
    {
        parent::__construct($orientation, $unit, $format, $unicode, $encoding, $diskcache, $pdfa);

        $this->SetCreator('Callisto Framework');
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
    public function AddPage($orientation = '', $format = '', $keepmargins = false, $tocpage = false)
    {
        parent::AddPage($orientation, $format, $keepmargins, $tocpage);

        $this->set('izOnLeft', true);
    }

    /**
     * The current page number less izPageNoOffset: 0 or negative on the pages before
     * the numbering. TCPDF also calls it: Bookmark() and setDestination() without a page
     * use it as their page.
     *
     * @return int
     */
    public function PageNo()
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
    public function pageHoldsEnoughSpace($h = 0, $y = '', $addpage = true): bool
    {
        return $this->checkPageBreak($h, $y, $addpage) ? false : true;
    }

    /**
     * Called by TCPDF on each page when the header is printed: the current modelizer
     * draws it, if there is one.
     */
    public function Header()
    {
        if (null !== $this->izModel) {
            $this->izModel->Header();
        }
    }

    /**
     * Called by TCPDF on each page when the footer is printed: the current modelizer
     * draws it, if there is one.
     */
    public function Footer()
    {
        if (null !== $this->izModel) {
            $this->izModel->Footer();
        }
    }

    /**
     * TCPDF 6 fetches the URLs it is given (`Image()`, `<img src>` and
     * `<link href>` in writeHTML()) and follows redirects: a remote file is
     * reported missing, so nothing is requested.
     */
    protected function fileExists($file)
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
    protected function getCachedFileContents($file)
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
    protected function getPdfReaderId($file, array $parserParams = [])
    {
        if (\is_string($file) && self::isRemoteFile($file)) {
            throw new \InvalidArgumentException('A source PDF must be a local file, not a remote one: ' . $file);
        }

        return parent::getPdfReaderId($file, $parserParams);
    }

    /**
     * A property of the PDF, TCPDF's protected ones included (e.g. "w", "h": the page
     * size in the user unit).
     *
     * @return mixed the value; $default when the property is unset or null
     */
    public function get(string $k, $default = null)
    {
        return isset($this->{$k}) ? $this->{$k} : $default;
    }

    /**
     * Sets a property of the PDF, TCPDF's protected ones included. "font" is special:
     * nothing is stored, $v->name is registered with AddFont() once per entry of
     * $v->styles (null meaning regular).
     *
     * @param mixed $v the value; for "font", an object{name: string, styles: list<?string>}
     * @return static
     */
    public function set(string $k, $v = null)
    {
        if ('font' === $k) {
            foreach ($v->styles as $style) {
                if ($style === null) {
                    $style = '';
                }

                $this->AddFont($v->name, $style);
            }
        } else {
            $this->{$k} = $v;
        }

        return $this;
    }
}
