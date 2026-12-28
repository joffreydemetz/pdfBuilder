<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Pdf;

use JDZ\Pdf\Color;
use JDZ\Pdf\Font;
use JDZ\Pdf\Helper;
use JDZ\Utils\Data as jData;

/**
 * The document data (jdz/data, dot paths) with registries of named colours and fonts,
 * and readers that convert config measures between px, pt and mm.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Data extends jData
{
    private Helper $helper;
    private jData $colors;
    private jData $fonts;

    public function __construct()
    {
        $this->helper = new Helper();
        $this->colors = new jData();
        $this->fonts = new jData();
    }

    /**
     * Sets values like jData::sets(), except the colors and fonts maps: their entries
     * go to the colour and font registries (a hex code or RGB triple becomes a Color, a
     * family name a Font) and are not stored as data.
     *
     * @param array<string, mixed> $properties
     */
    public function sets(array $properties, bool $merge = true): static
    {
        if (isset($properties['colors'])) {
            foreach ((array) $properties['colors'] as $key => $value) {
                if (!$value instanceof Color) {
                    // a hex code without quotes in YAML may be read as a number
                    $value = new Color(is_array($value) ? $value : (string) $value);
                }
                $this->addColor((string) $key, $value);
            }
            unset($properties['colors']);
        }

        if (isset($properties['fonts'])) {
            foreach ((array) $properties['fonts'] as $key => $value) {
                if (!$value instanceof Font) {
                    $value = new Font((string) $value);
                }
                $this->addFont((string) $key, $value);
            }
            unset($properties['fonts']);
        }

        parent::sets($properties, $merge);

        return $this;
    }

    /**
     * Registers a colour under a name, replacing one already there.
     */
    public function addColor(string $name, Color $color): static
    {
        $this->colors->set($name, $color);
        return $this;
    }

    /**
     * Registers a font under a name, replacing one already there.
     */
    public function addFont(string $name, Font $font): static
    {
        $this->fonts->set($name, $font);
        return $this;
    }

    /**
     * Upper-cases a UTF-8 string, accented letters included.
     */
    public function toUppercase(string $str): string
    {
        return $this->helper->uppercaseString($str);
    }

    /**
     * A value as a string, typographic single quotes (U+2018, U+2019) made straight.
     */
    public function getString(string $name, string $default = ''): string
    {
        $str = (string) $this->get($name, $default);
        $str = $this->helper->cleanText($str);
        return $str;
    }

    /**
     * getString(), upper-cased (UTF-8).
     */
    public function getUppercaseString(string $name, string $default = ''): string
    {
        $str = $this->getString($name, $default);
        return $this->toUppercase($str);
    }

    /**
     * An item of an array value.
     *
     * @return mixed the item; false when the value is missing or empty, or the item is
     *               missing or null
     */
    public function getArrayItem(string $name, int $i = 0): mixed
    {
        if ($array = $this->getArray($name)) {
            return $array[$i] ?? false;
        }

        return false;
    }

    /**
     * The RGB triple of a colour. $key is tried as a hex code ("#RGB" / "#RRGGBB",
     * registered on first use), then as a data key whose value names a colour (followed
     * recursively), then as a registered colour name.
     *
     * @return array{0: int, 1: int, 2: int}
     * @throws \Exception when no colour matches
     * @throws \InvalidArgumentException for a "#" code that is not 3 or 6 hex digits
     */
    public function getColor(string $key): array
    {
        // it's an hex code so build the color if not found
        if (preg_match("/^#[0-9A-Fa-f]+$/", $key)) {
            if (!$this->colors->has($key)) {
                $this->addColor($key, new Color($key));
            }
        } elseif (null !== ($value = $this->get($key))) {
            return $this->getColor((string) $value);
        }

        if (!$this->colors->has($key)) {
            throw new \Exception('Color not found -- ' . $key);
        }

        $color = $this->getColorObject($key);
        return $color->toArray();
    }

    /**
     * A copy of a registered colour, to change (e.g. lighten()) without touching the
     * registry. An unknown name gives black when black is registered. Unlike getColor(),
     * $key is neither a hex code nor resolved through the data.
     *
     * @throws \Exception when neither the name nor black is registered
     */
    public function getColorObject(string $key): Color
    {
        if (!$this->colors->has($key)) {
            // black is the fallback, when there is one (this used to recurse forever)
            if ('black' === $key || !$this->colors->has('black')) {
                throw new \Exception('Color not found -- ' . $key);
            }

            return $this->getColorObject('black');
        }

        return clone $this->colors->get($key);
    }

    /**
     * A registered font as the arguments of TCPDF::SetFont(). $name is a registered font
     * name or a data key whose value names one (followed recursively); an unknown name
     * gives the "default" font.
     *
     * @param string|null $style TCPDF style letters ("B", "I", "BI", …) replacing the
     *                           font's own; null keeps it
     * @return array{0: string, 1: ?string, 2: ?int} family, style, size in pt (null when unset)
     * @throws \Exception when neither the name nor "default" is registered
     */
    public function getFont(string $name, ?string $style = null): array
    {
        if (!$this->fonts->has($name)) {
            if (null !== ($k = $this->get($name))) {
                return $this->getFont((string) $k, $style);
            }

            // the default font is the fallback, when there is one (this used to recurse forever)
            if ('default' === $name || !$this->fonts->has('default')) {
                throw new \Exception('Font not found -- ' . $name);
            }

            return $this->getFont('default', $style);
        }

        $font = clone $this->fonts->get($name);

        if (null !== $style) {
            $font->setStyle($style);
        }

        return $font->toArray();
    }

    /**
     * The borderWidth setting (0 when missing or not a number) times $width, in the
     * document unit (mm).
     */
    public function getBorderWidth(int|float $width = 1): int|float
    {
        return $this->getFloat('borderWidth') * $width;
    }

    /**
     * Reads a measure in px and converts it to mm.
     *
     * @param string         $k       a key holding a number (int, float or numeric string; 0 included)
     * @param int|float|null $default the value in px when the key holds no number
     * @return int|float mm
     * @throws \Exception when the key holds no number and there is no default
     */
    public function px2mm(string $k, int|float|null $default = null, int $dpi = 72): int|float
    {
        if (null !== ($value = $this->measure($k, $default))) {
            return $this->helper->px2mm($value, $dpi);
        }

        throw new \Exception('Error in ' . __METHOD__ . ' : $k=' . $k);
    }

    /**
     * Reads a measure in px and converts it to pt, rounded to 0.1 (the same number at 72 dpi).
     *
     * @throws \Exception when the key holds no number (0 is one)
     */
    public function px2pt(string $k, int $dpi = 72): int|float
    {
        if (null !== ($value = $this->measure($k))) {
            return $this->helper->px2pt($value, $dpi);
        }

        throw new \Exception('Error in ' . __METHOD__ . ' : $k=' . $k);
    }

    /**
     * Reads a measure in mm and converts it to px, rounded to a whole px.
     *
     * @throws \Exception when the key holds no number (0 is one)
     */
    public function mm2px(string $k, int $dpi = 72): int|float
    {
        if (null !== ($value = $this->measure($k))) {
            return $this->helper->mm2px($value, $dpi);
        }

        throw new \Exception('Error in ' . __METHOD__ . ' : $k=' . $k);
    }

    /**
     * Reads a percentage and returns that share of $base.
     *
     * @param int $base the length the percentage applies to, in mm
     * @return int|float mm
     * @throws \Exception when the key holds no number (0 is one)
     */
    public function percent2mm(string $k, int $base): int|float
    {
        if (null !== ($value = $this->measure($k))) {
            return $this->helper->percent2mm($value, $base);
        }

        throw new \Exception('Error in ' . __METHOD__ . ' : $k=' . $k);
    }

    /**
     * A measure of the config (a width, a size, a margin) as a float: an int, a
     * float or a numeric string. Missing, null or not a number: the default
     * (null when there is none). getInt() used to truncate 0.1 to 0 and 7.5 to 7.
     */
    private function measure(string $k, int|float|null $default = null): ?float
    {
        if (!is_numeric($this->get($k))) {
            return null === $default ? null : (float) $default;
        }

        return $this->getFloat($k);
    }
}
