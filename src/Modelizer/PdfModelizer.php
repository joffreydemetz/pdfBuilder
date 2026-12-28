<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf\Modelizer;

use JDZ\Pdf\Modelizer;

/**
 * - PDF file includer: page 1 of the PDF file in the incPdf data key, imported
 *   with FPDI and placed on the page.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class PdfModelizer extends Modelizer
{
    /**
     * Imports page 1 of incPdf (its MediaBox) and places it at the top-left corner at its
     * own size (FPDI's useTemplate() defaults), then sets a page mark so that borders and
     * fills drawn afterwards go over it.
     *
     * @throws \InvalidArgumentException when the file cannot be opened (FPDI)
     * @throws \setasign\Fpdi\PdfParser\PdfParserException when it cannot be parsed
     */
    public function Page(): void
    {
        $pdf_file = (string) $this->data->get('incPdf');

        $this->pdf->setSourceFile($pdf_file);
        $tplIdx = $this->pdf->importPage(1, 'MediaBox');
        $this->pdf->useTemplate($tplIdx);
        $this->pdf->setPageMark();
    }
}
