<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf;

use JDZ\Pdf\Toc;
use JDZ\Pdf\BookText;

/**
 * A book being built: its optional table of contents and its translated strings.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Book
{
    public ?Toc $toc;
    public BookText $text;

    /**
     * Starts with an empty string table in the default language.
     *
     * @param Toc|null $toc the table of contents to fill, null for none
     */
    public function __construct(?Toc $toc = null)
    {
        $this->toc = $toc;
        $this->text = new BookText();
    }
}
