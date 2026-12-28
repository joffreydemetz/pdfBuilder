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
use JDZ\Pdf\BookText;

/**
 * A book being built: its optional table of contents and its translated strings.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Book
{
    public BookText $text;

    /**
     * Starts with an empty string table in the default language.
     *
     * @param Toc|null $toc the table of contents to fill, null for none
     */
    public function __construct(public ?Toc $toc = null)
    {
        $this->text = new BookText();
    }
}
