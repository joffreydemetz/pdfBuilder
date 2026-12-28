<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf\Modelizer;

use JDZ\Pdf\Modelizer;
use JDZ\Pdf\Pdf;

/**
 * - Full page image: the local image file in the incImage data key, drawn at the
 *   full page width from the top-left corner, its ratio kept.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ImageModelizer extends Modelizer
{
    /**
     * Draws incImage at (0, 0) across the page width, with the automatic page break off
     * while drawing, then sets a page mark (TCPDF::setPageMark()) so that borders and
     * fills drawn afterwards go over the image.
     *
     * @throws \InvalidArgumentException when incImage is a remote file (Pdf::isRemoteFile())
     * @throws \DivisionByZeroError when incImage cannot be read as an image
     */
    public function Page()
    {
        $bMargin = $this->pdf->getBreakMargin();
        $auto_page_break = $this->pdf->getAutoPageBreak();
        $img_file = $this->data->get('incImage');

        if (Pdf::isRemoteFile((string) $img_file)) {
            throw new \InvalidArgumentException('incImage must be a local file: ' . $img_file);
        }

        list($width_orig, $height_orig) = \getimagesize($img_file);
        $ratio_orig = $width_orig / $height_orig;

        $imgWidth  = $this->pdf->get('w');
        $imgHeight = $imgWidth / $ratio_orig;

        $this->pdf->SetAutoPageBreak(false, 0);
        $this->pdf->Image($img_file, 0, 0, $imgWidth, $imgHeight);
        $this->pdf->SetAutoPageBreak($auto_page_break, $bMargin);
        $this->pdf->setPageMark();
    }
}
