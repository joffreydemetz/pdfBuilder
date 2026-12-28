<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf;

/**
 * Table-of-contents marks: for each entry (e.g. a chapter key), the page number to
 * print and the places in the TOC where it is printed. See Helper::exportToc().
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Toc
{
    /** @var array<string|int, \stdClass> by entry key: {page: int, positions: list of {p, x, y, w, h}} */
    private array $marks = [];

    /**
     * The mark of an entry, created with page 1 and no position when missing.
     *
     * @param string|int $page the entry key (not a page number)
     * @return \stdClass
     */
    public function getItem(string|int $page): object
    {
        if (!isset($this->marks[$page])) {
            $this->marks[$page] = (object) [
                'page' => 1,
                'positions' => [],
            ];
        }

        return $this->marks[$page];
    }

    /**
     * Adds a place where the entry's page number is printed, creating the mark if needed.
     *
     * @param array{p: int, x: float, y: float, w: float, h: float} $data p: the PDF page (physical)
     *        of the TOC line; x, y, w, h: the cell of the number, in mm
     * @return static
     */
    public function setPosition(string|int $key, array $data)
    {
        $item = $this->getItem($key);

        $item->positions[] = (object) [
            'p' => $data['p'],
            'x' => $data['x'],
            'y' => $data['y'],
            'w' => $data['w'],
            'h' => $data['h'],
        ];

        return $this;
    }

    /**
     * Sets the page number printed for an entry: the number as shown (Pdf::PageNo()),
     * the link adds Pdf::$izPageNoOffset back. Does nothing for an entry with no mark.
     *
     * @param string|int $key the entry key
     * @return static
     */
    public function setPage($key, int $page)
    {
        if (!isset($this->marks[$key])) {
            return $this;
        }
        $this->marks[$key]->page = $page;

        return $this;
    }

    /**
     * Whether at least one entry has a mark.
     */
    public function hasMarks(): bool
    {
        return count($this->marks) > 0;
    }

    /**
     * @return array<string|int, \stdClass>|false
     *         the marks by entry key, false when there is none
     */
    public function getMarks(): array|false
    {
        return true === $this->hasMarks() ? $this->marks : false;
    }
}
