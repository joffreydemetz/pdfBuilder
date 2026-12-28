<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf;

use JDZ\Pdf\Pdf;
use JDZ\Pdf\Book;
use JDZ\Pdf\Data;
use JDZ\Pdf\Helper;

/**
 * Draws one part of a document (a cover, a set of pages, a form) into a shared Pdf:
 * load() applies the data to the PDF, toPdf() adds a page and calls Page(), and the
 * Pdf calls Header() and Footer() while this modelizer is its current one.
 * Subclasses override Page(), Header() and Footer().
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Modelizer
{
    protected Helper $helper;

    protected string $name = 'blank';
    protected bool $loadWithPdfMargins = true;
    protected bool $autoPageBreak = true;
    protected bool $printHeader = false;
    protected bool $printFooter = false;
    /**
     * Page-number cells that toPdf() fills once the page count is known; format may
     * hold %page% and %total%, x/y/w/h are in mm.
     *
     * @var list<object{page: int, format: string, x: float, y: float, w: float, h: float}>
     */
    protected array $pagePlaceholders = [];

    public function __construct(
        protected Pdf $pdf,
        protected Data $data,
    ) {
        $this->helper = new Helper();
    }

    /**
     * Applies the data to the PDF: when $loadWithPdfMargins, the left and right margins
     * (pagePadding, mm) and the top one (marginTop, px, else pagePadding); when
     * $autoPageBreak, the automatic page break with the bottom margin (marginBottom, px,
     * else pagePadding; the PDF's own break margin when the margins step is off); then
     * header and footer printing, no cell padding, a line width of borderWidth x 0.1 and
     * no vertical space around <p> in HTML. Stores pageWidth (the page width less two
     * pagePadding, mm) in the data.
     *
     * @throws \Exception when marginTop or marginBottom is needed and neither it nor
     *                    pagePadding holds a number
     */
    public function load(): void
    {
        $padding = $this->data->getFloat('pagePadding');
        $bottom = null;

        if (true === $this->loadWithPdfMargins) {
            $bottom = $this->margin('marginBottom');

            $this->pdf->SetMargins($padding, $this->margin('marginTop'), $padding);
        }

        if (true === $this->autoPageBreak) {
            // without the margins step the PDF keeps its own break margin
            $this->pdf->SetAutoPageBreak(true, $bottom ?? $this->pdf->getBreakMargin());
        }

        $this->pdf->setPrintHeader($this->printHeader);
        $this->pdf->setPrintFooter($this->printFooter);
        $this->pdf->SetCellPadding(0);
        $this->pdf->SetLineWidth($this->data->getBorderWidth(0.1));

        $this->pdf->setHtmlVSpace([
            'p' => [
                0 => ['h' => 0, 'n' => 0],
                1 => ['h' => 0, 'n' => 0],
            ],
        ]);

        $this->data->set('pageWidth', $this->pdf->getPageWidth() - 2 * $padding);
    }

    /**
     * Draws the modelizer: stores the page dimensions in the data (loadPageDimensions()),
     * becomes the PDF's current modelizer, adds a page, calls Page() and ends the page.
     * Then writes each page-number placeholder on its page, %page% replaced with that
     * page and %total% with the page count (physical numbers: izPageNoOffset is not
     * applied), right-aligned on a filled cell in pageNbFont at pageNbSize px in
     * pageNbColor, and moves back to the last page.
     */
    public function toPdf(): void
    {
        $this->loadPageDimensions();

        $this->pdf->izModel = $this;

        $this->pdf->AddPage();
        $this->Page();
        $this->pdf->endPage();

        if ($this->pagePlaceholders) {
            // the number of pages (it was the number of placeholders)
            $total = $this->pdf->getNumPages();

            foreach ($this->pagePlaceholders as $placeholder) {
                $this->pdf->setPage($placeholder->page);

                $placeholder->text = $placeholder->format;
                $placeholder->text = str_replace('%page%', (string) $placeholder->page, $placeholder->text);
                $placeholder->text = str_replace('%total%', (string) $total, $placeholder->text);

                $this->pdf->SetTextColorArray($this->data->getColor('pageNbColor'));
                $this->pdf->SetFont((string) $this->data->get('pageNbFont'), '', $this->data->px2pt('pageNbSize'));
                $this->pdf->setX($placeholder->x);
                $this->pdf->setY($placeholder->y, false);
                $this->pdf->Cell($placeholder->w, $placeholder->h, $placeholder->text, 0, 0, 'R', true, '', 0, false, 'T', 'M');
            }

            $this->pdf->lastPage();
        }
    }

    /**
     * Draws the page header; called by Pdf::Header(). Draws nothing here.
     */
    public function Header(): void {}

    /**
     * Draws the page footer; called by Pdf::Footer(). Draws nothing here.
     */
    public function Footer(): void {}

    /**
     * Draws the content, from the page toPdf() has just added; it may add more pages.
     * Draws nothing here.
     */
    public function Page(): void {}

    /**
     * Sets the left and right margins to pagePadding (mm) and the top one to marginTop
     * (px, else pagePadding), raised to $top when that is larger.
     *
     * @param int|float|null $top a minimum top margin in mm; null or 0 for none
     * @throws \Exception when neither marginTop nor pagePadding holds a number
     */
    protected function setPdfMargins(int|float|null $top = null): void
    {
        $padding = $this->data->getFloat('pagePadding');
        $margin = $this->margin('marginTop');

        $this->pdf->SetMargins($padding, $top ? max($margin, $top) : $margin, $padding);
    }

    /**
     * Turns the automatic page break on with the bottom margin marginBottom (px, else
     * pagePadding), raised to $bottom when that is larger.
     *
     * @param int|float|null $bottom a minimum bottom margin in mm; null or 0 for none
     * @throws \Exception when neither marginBottom nor pagePadding holds a number
     */
    protected function setPdfPagebreak(int|float|null $bottom = null): void
    {
        $margin = $this->margin('marginBottom');

        $this->pdf->SetAutoPageBreak(true, $bottom ? max($margin, $bottom) : $margin);
    }

    /**
     * A top or bottom margin in mm: the key in px converted, else pagePadding, which is
     * in mm already.
     *
     * @throws \Exception from Data::px2mm() when neither holds a number
     */
    private function margin(string $key): int|float
    {
        if (!is_numeric($this->data->get($key)) && is_numeric($this->data->get('pagePadding'))) {
            return $this->data->getFloat('pagePadding');
        }

        return $this->data->px2mm($key);
    }

    /**
     * Stores in the data, in mm: availableWidth (= pageWidth, set by load()),
     * availableHeight (the page height less the top and bottom margins) and offsetLeft
     * (half of availableWidth).
     */
    protected function loadPageDimensions(): void
    {
        $margins = $this->pdf->getMargins();

        $availableWidth  = $this->data->getFloat('pageWidth');
        $availableHeight = $this->pdf->getPageHeight() - $margins['top'] - $margins['bottom'];
        $offsetLeft      = $availableWidth / 2;

        $this->data->set('availableWidth', $availableWidth);
        $this->data->set('availableHeight', $availableHeight);
        $this->data->set('offsetLeft', $offsetLeft);
    }

    /**
     * A registered colour lightened by $value points (Color::lighten()); the registry
     * keeps the original.
     *
     * @return array{0: int, 1: int, 2: int}
     * @throws \Exception when neither $key nor black is registered
     */
    protected function lightColorArray(string $key, int $value): array
    {
        $color = $this->data->getColorObject($key);
        $color->lighten($value);
        return $color->toArray();
    }

    /**
     * Turns an HTML list into dash paragraphs for TCPDF: each <li> tag (attributes
     * included) and the white space around it becomes "<p> - ", each </li> "</p>",
     * and the <ul> and </ul> tags are removed.
     */
    protected function liToDash(string $content): string
    {
        if ($content) {
            // /u: \s matches the Unicode white space mb_ereg_replace() matched; invalid UTF-8 falls back to bytes
            $content = preg_replace('/\s*<li\b[^>]*>\s*/u', '<p> - ', $content)
              ?? preg_replace('/\s*<li\b[^>]*>\s*/', '<p> - ', $content)
              ?? $content;
            $content = str_replace('</li>', '</p>', $content);
            $content = preg_replace('/<\/?ul\b[^>]*>/', '', $content);
        }

        return $content;
    }
}
