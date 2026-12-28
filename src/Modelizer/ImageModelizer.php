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
     *                                   or cannot be read as an image
     */
    public function Page(): void
    {
        $bMargin = $this->pdf->getBreakMargin();
        $auto_page_break = $this->pdf->getAutoPageBreak();
        $img_file = (string) $this->data->get('incImage');

        if (Pdf::isRemoteFile($img_file)) {
            throw new \InvalidArgumentException('incImage must be a local file: ' . $img_file);
        }

        $size = is_file($img_file) ? getimagesize($img_file) : false;
        if (!$size || !$size[1]) {
            throw new \InvalidArgumentException('incImage is not an image: ' . $img_file);
        }

        $imgWidth  = $this->pdf->getPageWidth();
        $imgHeight = $imgWidth / ($size[0] / $size[1]);

        $this->pdf->SetAutoPageBreak(false, 0);
        $this->pdf->Image($img_file, 0, 0, $imgWidth, $imgHeight);
        $this->pdf->SetAutoPageBreak($auto_page_break, $bMargin);
        $this->pdf->setPageMark();
    }
}
