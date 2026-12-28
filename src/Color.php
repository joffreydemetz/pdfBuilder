<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf;

/**
 * An RGB colour parsed from a hex code or an RGB triple, with lighten() and darken()
 * working in HSV. $lightness holds the HSV value (V), not the HSL lightness.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Color
{
    /** The hex code without "#", upper case (e.g. "FF8800"); unset until parse(). */
    public string $name;
    private string $hex;
    private int $r;
    private int $g;
    private int $b;
    private float $hue;
    private float $saturation;
    private float $lightness;

    /**
     * @param array|string|null $value a hex code or an RGB triple, see parse(); an empty
     *                                value leaves the colour unset until parse()
     * @throws \InvalidArgumentException for a hex code that is not 3 or 6 digits
     */
    public function __construct(array|string|null $value = null)
    {
        if ($value) {
            $this->parse($value);
        }
    }

    /**
     * Sets the colour. In a hex code, every character that is not a hex digit ("#"
     * included) is ignored and 3 digits are doubled ("F80" = "FF8800"). The values of an
     * RGB triple are rounded to integers, not clamped to 0-255.
     *
     * @param array{0: int|float, 1: int|float, 2: int|float}|string $value
     * @return static
     * @throws \InvalidArgumentException for a hex code that is not 3 or 6 digits
     */
    public function parse(array|string $value)
    {
        if (\is_string($value)) {
            $this->fromHex($value);
        } else {
            $this->fromArray($value);
        }

        $this->hex = $this->rgbToHex($this->r, $this->g, $this->b);
        $this->name = preg_replace("/[^0-9A-Fa-f]/", "", $this->hex);

        list($h, $s, $l) = $this->rgbToHsv($this->r, $this->g, $this->b);

        $this->hue        = $h;
        $this->saturation = $s;
        $this->lightness  = $l;

        //$this->reRgb = $this->hsvToRgb($this->hue, $this->saturation, $this->lightness);

        return $this;
    }

    /**
     * Raises the HSV value (brightness) by $percent points, capped at 100, keeping hue
     * and saturation; the RGB result is rounded. A colour already at full value (e.g.
     * pure red) does not change.
     *
     * @param int $percent 1 to 99; any other value does nothing
     * @return static
     */
    public function lighten(int $percent)
    {
        if ($percent > 0 && $percent < 100) {
            $percent /= 100;

            $this->lightness = min(1, $this->lightness + $percent);

            $rgb = $this->hsvToRgb($this->hue, $this->saturation, $this->lightness);
            $this->parse($rgb);
        }

        return $this;
    }

    /**
     * Lowers the HSV value (brightness) by $percent points, down to 0 (black), keeping
     * hue and saturation; the RGB result is rounded.
     *
     * @param int $percent 1 to 99; any other value does nothing
     * @return static
     */
    public function darken(int $percent)
    {
        if ($percent > 0 && $percent < 100) {
            $percent /= 100;

            $this->lightness = max(0, $this->lightness - $percent);

            $rgb = $this->hsvToRgb($this->hue, $this->saturation, $this->lightness);

            $this->parse($rgb);
        }

        return $this;
    }

    /**
     * @return array{0: int, 1: int, 2: int} the RGB triple, 0-255 each
     */
    public function toArray(): array
    {
        return [$this->r, $this->g, $this->b];
    }

    private function fromArray(array $rgb): void
    {
        // hsvToRgb() gives floats: rounded, not truncated, so a darken/lighten round trip keeps the colour;
        // 6 decimals first, so 212.49999999999997 (5/6 * 255) is 213 on every PHP version (8.4 changed round())
        $this->r = (int) round(round((float) $rgb[0], 6));
        $this->g = (int) round(round((float) $rgb[1], 6));
        $this->b = (int) round(round((float) $rgb[2], 6));
    }

    private function fromHex(string $hex): void
    {
        list($r, $g, $b) = $this->hexToRgb($hex);

        $this->r = $r;
        $this->g = $g;
        $this->b = $b;
    }

    private function hexToRgb(string $hex): array
    {
        $digits = (string) preg_replace("/[^0-9A-Fa-f]/", "", $hex);

        if (strlen($digits) === 3) {
            $digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
        }

        if (strlen($digits) !== 6) {
            throw new \InvalidArgumentException('A colour is 3 or 6 hex digits, got "' . $hex . '"');
        }

        $r = hexdec(substr($digits, 0, 2));
        $g = hexdec(substr($digits, 2, 2));
        $b = hexdec(substr($digits, 4, 2));

        return [
            (int) $r,
            (int) $g,
            (int) $b,
        ];
    }

    private function rgbToHex(int $r, int $g, int $b): string
    {
        $hex = '#';
        $hex .= str_pad(dechex($r), 2, '0', STR_PAD_LEFT);
        $hex .= str_pad(dechex($g), 2, '0', STR_PAD_LEFT);
        $hex .= str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
        return strtoupper($hex);
    }

    private function rgbToHsv(int $r, int $g, int $b): array
    {
        $var_R = ($r / 255);
        $var_G = ($g / 255);
        $var_B = ($b / 255);
        $var_Min = min($var_R, $var_G, $var_B);
        $var_Max = max($var_R, $var_G, $var_B);
        $del_Max = $var_Max - $var_Min;

        if ($del_Max == 0) {
            $h = 0;
            $s = 0;
            return [0, 0, $var_Max];
        }

        $v = $var_Max;
        $s = $del_Max / $var_Max;
        $del_R = ((($var_Max - $var_R) / 6) + ($del_Max / 2)) / $del_Max;
        $del_G = ((($var_Max - $var_G) / 6) + ($del_Max / 2)) / $del_Max;
        $del_B = ((($var_Max - $var_B) / 6) + ($del_Max / 2)) / $del_Max;
        if ($var_R == $var_Max) {
            $h = $del_B - $del_G;
        } elseif ($var_G == $var_Max) {
            $h = (1 / 3) + $del_R - $del_B;
        } else {
            $h = (2 / 3) + $del_G - $del_R;
        } // $var_B is the max
        if ($h < 0) {
            $h++;
        }
        if ($h > 1) {
            $h--;
        }

        return [$h, $s, $v];
    }

    private function hsvToRgb(float $h, float $s, float $v): array
    {
        if ($s == 0) {
            $r = $g = $b = $v * 255;
            return [$r, $g, $b];
        }

        $var_H = $h * 6;
        $var_i = floor($var_H);
        $var_1 = $v * (1 - $s);
        $var_2 = $v * (1 - $s * ($var_H - $var_i));
        $var_3 = $v * (1 - $s * (1 - ($var_H - $var_i)));

        switch ($var_i) {
            case 0:
                $var_R = $v;
                $var_G = $var_3;
                $var_B = $var_1;
                break;
            case 1:
                $var_R = $var_2;
                $var_G = $v;
                $var_B = $var_1;
                break;
            case 2:
                $var_R = $var_1;
                $var_G = $v;
                $var_B = $var_3;
                break;
            case 3:
                $var_R = $var_1;
                $var_G = $var_2;
                $var_B = $v;
                break;
            case 4:
                $var_R = $var_3;
                $var_G = $var_1;
                $var_B = $v;
                break;
            default:
                $var_R = $v;
                $var_G = $var_1;
                $var_B = $var_2;
                break;
        }

        $r = $var_R * 255;
        $g = $var_G * 255;
        $b = $var_B * 255;

        return [$r, $g, $b];
    }
}
