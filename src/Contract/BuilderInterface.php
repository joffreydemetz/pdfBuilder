<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf\Contract;

/**
 * A PDF document builder.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface BuilderInterface
{
    /**
     * Builds the PDF document; where it goes (file, output) is up to the implementation.
     */
    public function build(): void;
}
