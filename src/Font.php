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
 * A TCPDF font: family, style and size, in the order TCPDF::SetFont() takes them.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Font
{
    private ?int $size = null;
    private ?string $style = null;

    /**
     * @param string $name TCPDF font family, e.g. "helvetica"
     */
    public function __construct(private string $name) {}

    /**
     * @param int $size in pt
     */
    public function setSize(int $size): static
    {
        $this->size = $size;
        return $this;
    }

    /**
     * @param string $style TCPDF style letters, combinable: B bold, I italic, U underline,
     *                      D line-through, O overline; '' for regular
     */
    public function setStyle(string $style): static
    {
        $this->style = $style;
        return $this;
    }

    /**
     * The arguments for TCPDF::SetFont().
     *
     * @return array{0: string, 1: ?string, 2: ?int} family, style, size in pt; style and size are null when unset
     */
    public function toArray(): array
    {
        return [
            $this->name,
            $this->style,
            $this->size,
        ];
    }
}
