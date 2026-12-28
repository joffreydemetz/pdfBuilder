<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf;

/**
 * A table of contents that writes its page numbers into the PDF once the pages are
 * known, through Helper::exportToc().
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class BookToc extends Toc
{
    protected Helper $helper;
    protected Pdf $pdf;
    protected bool $printToc = false;

    /**
     * Sets the helper whose exportToc() writes the page numbers.
     */
    public function setHelper(Helper $helper): static
    {
        $this->helper = $helper;
        return $this;
    }

    /**
     * Sets the PDF the page numbers are written into.
     */
    public function setPdf(Pdf $pdf): static
    {
        $this->pdf = $pdf;
        return $this;
    }

    /**
     * Turns the writing of the page numbers by toPdf() on or off (off by default).
     */
    public function withPrintToc(bool $printToc = true): static
    {
        $this->printToc = $printToc;
        return $this;
    }

    /**
     * Writes the page number of every mark at its positions and leaves the PDF on its
     * last page, when printing is on and there is a mark; does nothing otherwise.
     * setHelper() and setPdf() must have been called.
     */
    public function toPdf(): static
    {
        if (true === $this->printToc && $this->hasMarks()) {
            $this->helper->exportToc($this, $this->pdf);
        }

        return $this;
    }
}
