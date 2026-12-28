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

/**
 * - Methods to build forms: titles, parts, labels, TCPDF text fields and check boxes,
 *   a signature box. Measures are data keys in px, converted to mm; x, y and widths
 *   given as arguments are in mm.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class FormAbstractModelizer extends Modelizer
{
    /**
     * Draws a rule at the current Y from the inside left edge (insidePadding +
     * insideX_Pad), then moves Y to $lastY + rowHeight.
     *
     * @param float      $lastY the top of the row, mm; receives the new Y
     * @param float|null $width the length of the rule in mm, null for widthInside
     * @return float the new Y
     */
    protected function toNextRow(int|float &$lastY, int|float|null $width = null): int|float
    {
        if ($width === null) {
            $width = $this->data->getFloat('widthInside');
        }

        $x = $this->data->getFloat('insidePadding') + $this->data->px2mm('insideX_Pad');
        $y = $this->pdf->GetY();
        $this->pdf->Line($x, $y, $x + $width, $y, $this->helper->border($this->data->getBorderWidth(0.1), $this->data->getColor('black')));
        $y = $lastY + $this->data->px2mm('rowHeight');
        $this->pdf->SetY($y, false);
        $lastY = $y;
        return $y;
    }

    /**
     * Writes a bold 17 px title at the inside left edge (fontDefault), then moves Y
     * down by yAfterTitle.
     *
     * @param string $color a colour name, data key or hex code (Data::getColor())
     */
    protected function setTitle(string $title, string $color = 'themeColor'): void
    {
        $y = $this->pdf->GetY();
        $x = $this->data->getFloat('insidePadding') + $this->data->px2mm('insideX_Pad');

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $this->pdf->SetTextColorArray($this->data->getColor($color));
        $this->pdf->SetFont($this->data->get('fontDefault'), 'B', $this->helper->px2pt(17));
        $_w = $this->pdf->GetStringWidth($title);
        $this->pdf->Cell($_w, $this->helper->px2mm(17), $title, 0, 1);

        $y = $this->pdf->GetY() + $this->data->px2mm('yAfterTitle');
        $this->pdf->setY($y, false);
    }

    /**
     * Writes the part title, if any (setPartTitle()), sets black text, white fill and a
     * light grey draw colour, calls the subclass's setForm<Key>($x, $y) to draw the part,
     * then moves Y down by yAfterPart.
     *
     * @param string $key the part: setForm . ucfirst($key) must exist
     */
    protected function setPart(string $key, string $title = '', string $subtitle = '', int $subpart = 0, ?string $color = 'themeColor'): void
    {
        $x = $this->data->getFloat('insidePadding') + $this->data->px2mm('insideX_Pad');
        $y = $this->pdf->GetY();

        if ($title) {
            $this->setPartTitle($x, $y, $title, $subtitle, $subpart, $color);
            $y = $this->pdf->GetY();
        }

        $this->pdf->SetTextColorArray($this->data->getColor('black'));
        $this->pdf->SetFillColorArray($this->data->getColor('white'));
        $this->pdf->SetDrawColorArray($this->lightColorArray('black', 80));

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $method = 'setForm' . ucfirst($key);
        $this->{$method}($x, $y);
        $y = $this->pdf->GetY() + $this->data->px2mm('yAfterPart');
        $this->pdf->SetY($y);
    }

    /**
     * Writes a 12 px part title, followed on the same line by an optional italic 10 px
     * subtitle in fontLight, then moves Y down by yAfterPartTitle.
     *
     * @param int         $subpart 0 for a part (bold); 1 or more for a sub-part (regular),
     *                             above 1 also underlined by a rule under the last text
     * @param string|null $color   a colour name, data key or hex code; null for defaultColor
     */
    protected function setPartTitle(int|float $x, int|float $y, string $title, string $subtitle = '', int $subpart = 0, ?string $color = null): void
    {
        // the default colour by name: getColor() below resolves it (this compared with the string 'null')
        if (null === $color) {
            $color = 'defaultColor';
        }

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $this->pdf->SetTextColorArray($this->data->getColor($color));
        $this->pdf->SetFont($this->data->get('fontDefault'), $subpart ? '' : 'B', $this->helper->px2pt(12));
        $_w = $this->pdf->GetStringWidth($title);
        $this->pdf->Cell($_w, $this->helper->px2mm(12), $title, 0, '' !== $subtitle ? 0 : 1);

        if ('' !== $subtitle) {
            $x += $_w;
            $x += $this->helper->px2mm(5);
            $y += $this->helper->px2mm(2);
            $this->pdf->setX($x);
            $this->pdf->setY($y, false);

            $this->pdf->SetFont($this->data->get('fontLight'), 'I', $this->helper->px2pt(10));
            $_w = $this->pdf->GetStringWidth($subtitle);
            $this->pdf->Cell($_w, $this->helper->px2mm(9), $subtitle, 0, 1);
        }

        if ($subpart > 1) {
            $y = $this->pdf->GetY();
            $y -= $this->helper->px2mm(1);
            $this->pdf->Line($x, $y, $x + $_w, $y, $this->helper->border($this->data->getBorderWidth(0.1), $this->data->getColor($color)));
        }

        $y = $this->pdf->GetY() + $this->data->px2mm('yAfterPartTitle');
        $this->pdf->SetY($y, false);
    }

    /**
     * Writes a label and, on the same line, a text field filling the rest of $fieldWidth.
     *
     * @param float       $fieldWidth the width of the label and the field together, mm
     * @param float|false $labelWidth mm; false to fit the label's text
     */
    protected function setFormField(int|float $x, int|float $y, string $label, string $fieldName, int|float $fieldWidth, int|float|false $labelWidth = false, bool $labelBold = false): void
    {
        $this->pdf->setX($x);
        $this->pdf->setY($y, false);
        $this->setFormFieldLabel($label, $labelWidth, $labelBold);
        $this->setFormFieldInput($x + $labelWidth, $y, $fieldName, $fieldWidth - $labelWidth);
    }

    /**
     * Writes a label on its own row, then $numRows full-width text fields named
     * $fieldName . 1, $fieldName . 2, …, one field height less 1 px apart, then a rule
     * and the next row.
     */
    protected function setFormFieldFulllength(int|float $x, int|float $y, string $label, string $fieldName, int|float $fieldWidth, int $numRows = 1): void
    {
        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $lastY = $y;

        $labelWidth = false;
        $this->setFormFieldLabel($label, $labelWidth, false, false);
        $y = $this->toNextRow($lastY);
        $y -= $this->helper->px2mm(3);
        // each next input a field height less 1px under the previous one, like the label
        // row (the second one used to be 17px lower and the next ones 18px: the cursor, not
        // the input, had been moved)
        $rowStep = $this->data->px2mm('fieldHeight') - $this->helper->px2mm(1);
        for ($i = 1; $i <= $numRows; $i++) {
            $lastY = $y;
            $this->setFormFieldInput($x, $y, $fieldName . $i, $fieldWidth);
            $y += $rowStep;
        }
        // the rule under the inputs: one field height under the last one (it was 19px under
        // a single input, 18px under several)
        $this->pdf->SetY($lastY + $this->data->px2mm('fieldHeight'), false);
        $y = $this->toNextRow($lastY);
    }

    /**
     * Writes a label in a cell, in fontDefault at labelFsize.
     *
     * @param int|float|false $labelWidth mm; false to fit the text plus 3 px, and then receives
     *                                that width; receives 0 when not $inline
     * @param bool        $inline     false to move down a field height less 1 px, to the
     *                                left margin
     */
    protected function setFormFieldLabel(string $label, int|float|false &$labelWidth, bool $labelBold = false, bool $inline = true): void
    {
        $this->pdf->SetTextColorArray($this->data->getColor('black'));
        $this->pdf->SetFont($this->data->get('fontDefault'), $labelBold ? 'B' : '', $this->data->px2pt('labelFsize'));
        if ($labelWidth === false) {
            $labelWidth = $this->pdf->GetStringWidth($label) + $this->helper->px2mm(3);
        }
        $this->pdf->Cell($labelWidth, $this->data->px2mm('labelFsize'), $label);
        if ($inline === false) {
            $labelWidth = 0;
            $this->pdf->Ln($this->data->px2mm('fieldHeight') - $this->helper->px2mm(1));
        }
    }

    /**
     * Adds a TCPDF text field at ($x, $y), inputHeight high, on the fieldBgColor fill,
     * then a line break of fieldHeight.
     */
    protected function setFormFieldInput(int|float $x, int|float $y, string $fieldName, int|float $fieldWidth): void
    {
        $this->pdf->SetFont($this->data->get('fontDefault'), '', $this->data->px2pt('inputFsize'));
        $this->pdf->SetTextColorArray($this->data->getColor('black'));
        $this->pdf->SetFillColorArray($this->data->getColor('fieldBgColor'));
        $this->pdf->TextField($fieldName, $fieldWidth, $this->data->px2mm('inputHeight'), [], [], $x, $y, false);
        $this->pdf->Ln($this->data->px2mm('fieldHeight'));
    }

    /**
     * Writes a label followed by a checkboxSize check box whose checked value is "OUI".
     */
    protected function setFormFieldCheckbox(int|float $x, int|float $y, string $label, string $fieldName): void
    {
        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $this->pdf->SetFont($this->data->get('fontDefault'), '', $this->data->px2pt('inputFsize'));
        $this->pdf->SetTextColorArray($this->data->getColor('black'));
        $_w = $this->pdf->GetStringWidth($label) + $this->helper->px2mm(3);
        $this->pdf->Cell($_w, $this->data->px2mm('checkboxSize'), $label, 0, 0);

        $this->pdf->SetFillColorArray($this->data->getColor('white'));
        $this->pdf->SetFont($this->data->get('fontDefault'), '', $this->data->px2pt('checkboxFsize'));
        $this->pdf->CheckBox($fieldName, $this->data->px2mm('checkboxSize'), false, [], [], 'OUI', $x + $_w, $y, false);
        $this->pdf->SetFont($this->data->get('fontDefault'), '', $this->data->px2pt('inputFsize'));
    }

    /**
     * Draws a signature box of $w x $h mm: a bordered formBgColor frame, a white header
     * holding $title (italic, 9 px) and a fieldBgColor area below. Not a form field.
     */
    protected function setFormFieldSignature(int|float $x, int|float $y, int|float $w, int|float $h, string $title = 'Cachet de l’entreprise et signature'): void
    {
        $border       = $this->helper->px2mm(1);
        $headerHeight = $this->helper->px2mm(10);
        $insideWidth  = $w - $border * 2;
        $boxWidth     = $insideWidth;
        $boxHeight    = $h - $border * 3 - $headerHeight;

        $this->pdf->SetCellPadding(0);
        $this->pdf->SetDrawColorArray($this->data->getColor('fieldStrokeColor'));
        $this->pdf->SetFillColorArray($this->data->getColor('formBgColor'));
        $this->pdf->SetTextColorArray($this->data->getColor('black'));
        $this->pdf->SetFont($this->data->get('fontLight'), 'I', $this->helper->px2pt(9));

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $this->pdf->Cell($w, $h, '', [
            'TRBL' => $this->helper->border($this->data->getBorderWidth(), $this->data->getColor('fieldStrokeColor')),
        ], 0, '', true);

        $x += $border;
        $y += $border;

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);
        $this->pdf->SetFillColorArray($this->data->getColor('white'));
        $this->pdf->Cell($insideWidth, $headerHeight, $title, 0, 1, 'C', true);

        $y += $headerHeight;
        $y += $border;

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);
        $this->pdf->SetFillColorArray($this->data->getColor('fieldBgColor'));
        $this->pdf->Cell($boxWidth, $boxHeight, '', 0, 1, '', true);
    }

    /**
     * Writes the French "Fait à …, le …" line: the text fields faita (54 % of $w) and
     * faitle (44 %), then a rule of $w and the next row.
     */
    protected function setFormFieldFaitA(int|float $x, int|float $y, int|float $w): void
    {
        $lastY = $y;
        $labelWidth = false;
        $wFaitA = $w * 0.54;
        $wLe    = $w * 0.44;
        $xLe    = $x + $wFaitA + $w * 0.02; // margin between label and field

        $this->setFormField($x, $y, 'Fait à  ', 'faita', $wFaitA, $labelWidth);
        $this->setFormField($xLe, $y, ', le  ', 'faitle', $wLe, false);
        $y = $this->toNextRow($lastY, $w);
        $this->pdf->setY($y, false);
    }

    /**
     * Writes, 4 px below $y, a check box whose checked value is "OUI", followed by an HTML
     * text wrapped in the rest of $w.
     *
     * @param string $html TCPDF HTML
     * @param bool   $big  the bigcheckboxSize / bigcheckboxFsize sizes instead of the
     *                     checkboxSize / checkboxFsize ones
     */
    protected function setFormFieldCheckboxText(int|float $x, int|float $y, int|float $w, string $fieldName, string $html, bool $big = true): void
    {
        $y += $this->helper->px2mm(4);

        $this->pdf->setX($x);
        $this->pdf->setY($y, false);

        $fsizeCheckbox = $big ? $this->data->px2pt('bigcheckboxFsize') : $this->data->px2pt('checkboxFsize');
        $sizeCheckbox  = $big ? $this->data->px2mm('bigcheckboxSize') : $this->data->px2mm('checkboxSize');
        $textOffset    = $sizeCheckbox + $this->helper->px2mm(2);

        $this->pdf->SetFont($this->data->get('fontDefault'), '', $fsizeCheckbox);
        $this->pdf->CheckBox($fieldName, $sizeCheckbox, false, [], [], 'OUI', $x, $y, false);

        $this->pdf->SetFont($this->data->get('fontDefault'), '', $this->data->px2pt('labelFsize'));
        $this->pdf->writeHtmlCell($w - $textOffset, 0, $x + $textOffset, $y + $this->helper->px2mm(2), $html, 0, 1);
    }
}
