# jdz/pdfbuilder

PHP library for building structured PDFs using TCPDF and FPDI.

Provides a **Builder/Modelizer** pattern for generating multi-page PDFs with YAML-driven configuration, automatic config inheritance, color/font management, and unit conversion utilities.

## Requirements

- PHP >= 8.5 (tested on 8.5 and 8.6; on PHP 8.2 to 8.4, use `^1.2`), with `ext-gd` and `ext-mbstring`
- [TCPDF](https://github.com/tecnickcom/TCPDF) ^6.11
- [FPDI](https://www.setasign.com/products/fpdi/about/) ^2.6.12
- [Symfony YAML](https://symfony.com/doc/current/components/yaml.html) ^7.4.23 or ^8.1.11
- [jdz/data](https://github.com/joffreydemetz/data) ^3.0 (`JDZ\Utils\Data`, which `Builder` and `Data` build on; `getFloat()` reads the measures)

## Installation

```bash
composer require jdz/pdfbuilder
```

### TCPDF advisory

TCPDF 6 fetches the URLs it is given and follows redirects ([GHSA-w76r-cf73-c2vx](https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-w76r-cf73-c2vx), fixed in TCPDF 7 only). `Pdf` refuses every remote file (`Pdf::isRemoteFile()`): `Image()` returns `false` and an `<img>` or `<link>` with a URL in `writeHTML()` is skipped, so TCPDF requests nothing. Draw images from local files.

Composer 2.10 blocks every TCPDF 6 release because of that advisory. In the project that requires this package, ignore it with its reason:

```json
"config": {
    "policy": {
        "advisories": {
            "ignore-id": {
                "PKSA-2q83-1815-s24b": "TCPDF 6 SSRF: jdz/pdfbuilder refuses remote files"
            }
        }
    }
}
```

The package stays on TCPDF 6 for now: TCPDF 7 changes the rendering (fonts, units, HTML spacing) and FPDI does not support it yet.

### PDF 1.5+ support (optional)

FPDI natively handles PDF documents up to version 1.4. To import PDF 1.5+ files (those using compressed cross-references and object streams), you need the commercial [FPDI PDF-Parser](https://www.setasign.com/products/fpdi-pdf-parser/details/) add-on from Setasign.

1. Purchase a license at [setasign.com](https://www.setasign.com/products/fpdi-pdf-parser/details/)

2. Add the Setasign private Composer repository to your project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "composer",
            "url": "https://www.setasign.com/downloads/"
        }
    ]
}
```

3. Require the package (you will be prompted for your Setasign credentials):

```bash
composer require setasign/fpdi_pdf-parser
```

Once installed, FPDI automatically detects the parser and enables PDF 1.5+ support — no code changes needed.

## Architecture

### Core classes

| Class | Role |
|-------|------|
| `Builder` | Abstract base class (implements `Contract\BuilderInterface`). Loads YAML modelizer configs with inheritance, registers fonts, orchestrates PDF generation. Concrete builders extend this and implement `build()`. Holds the sources path, target path and data (getters/setters), plus a `withToc(bool)` / `getToc()` flag a build can read to print a table of contents. |
| `Modelizer` | Base class for rendering a single page type. Subclasses override `Page()`, `Header()`, and `Footer()` to define layout. Handles margins, page breaks, and page number placeholders. |
| `Data` | Configuration container extending `jData`. Manages colors (`Color`), fonts (`Font`), and provides unit conversion methods (`px2mm`, `px2pt`, `mm2px`, `percent2mm`). |
| `Pdf` | FPDI/TCPDF bridge. Extends `setasign\Fpdi\Tcpdf\Fpdi` with font loading (`addFontStyles()`), model-based Header/Footer callbacks, page number offset support, and the state the modelizers share: `izSourcesPath`, `izPageNoShow`, `izPageNoOffset`, `izOnLeft`, `izModel`, `tocFont` (typed public properties). |
| `Helper` | Utility class for unit conversions, image sizing/resolution, border definition, and TOC export. |

### Built-in modelizers

| Modelizer | Purpose |
|-----------|---------|
| `ImageModelizer` | Renders a full-page image scaled to page width. |
| `PdfModelizer` | Includes pages from an existing PDF file via FPDI. |
| `FormAbstractModelizer` | Provides form building helpers: text fields, checkboxes, a signature box and the "fait à" line. |

### Supporting classes

| Class | Purpose |
|-------|---------|
| `Color` | RGB/Hex color with HSV conversion, `lighten()` and `darken()` methods. |
| `Font` | Font name, size, and style holder. |
| `Book` | Container for `Toc` and `BookText` in multi-page documents. |
| `BookText` | Multilingual text management (fr, en, it) with plural support. |
| `Toc` | Table of Contents with page mark tracking. |
| `BookToc` | `Toc` that prints itself into the PDF (`setPdf()`, `setHelper()`, `withPrintToc()`, `toPdf()` via `Helper::exportToc()`). |

## Configuration

Modelizer configs are YAML files stored in a `config/` directory. They support inheritance via the `inherits` key.

**Example:** `modelizer.formation.yml`
```yaml
inherits:
  - base
  - catalogue

colors:
  pictoNewColor: "#cc0000"
  pictoCpfColor: "#01a6ba"

marginTop: 120
marginBottom: 62
pagePadding: 18
```

The `base` config provides defaults for all colors, fonts, and font sizes:

```yaml
colors:
    white: "#FFFFFF"
    black: "#000000"
    textColor: "#000000"
    linkColor: "#0b8181"

fonts:
    default: helvetica
    black: helvetica
    light: helvetica

h1Fsize: 17
h2Fsize: 16
pFsize: 9
borderWidth: 0.1
```

Configs are loaded from your `build()` via `$this->loadModelizerConfig('formation')` (protected), which reads `<sourcesPath>config/modelizer.<name>.yml`, resolves the full inheritance chain and merges colors, fonts, and all other properties. A name without a file loads `base`.

`marginTop` and `marginBottom` are in px; without one, the margin is `pagePadding`, which is in mm.

Every measure (`borderWidth`, the `*Fsize` sizes, margins, paddings) is read as a float: `0.1`, `7.5` and `"7.5"` all work. `borderWidth` is a line width in mm (`getBorderWidth(0.1)` is a tenth of it).

## Usage

### 1. Create a Modelizer (page layout)

```php
use JDZ\Pdf\Modelizer;

class InvoiceModelizer extends Modelizer
{
    protected bool $printHeader = true;
    protected bool $printFooter = true;

    public function Header(): void
    {
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 10, 'INVOICE', 0, 1, 'C');
    }

    public function Page(): void
    {
        $invoice = $this->data->get('invoice');

        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Cell(0, 8, 'Client: ' . $invoice->client, 0, 1);
        $this->pdf->Cell(0, 8, 'Amount: ' . $invoice->amount, 0, 1);
    }

    public function Footer(): void
    {
        $this->pdf->SetY(-15);
        $this->pdf->SetFont('helvetica', '', 8);
        $this->pdf->Cell(0, 10, 'Page ' . $this->pdf->getAliasNumPage(), 0, 0, 'C');
    }
}
```

### 2. Create a Builder

```php
use JDZ\Pdf\Builder;
use JDZ\Pdf\Pdf;
use JDZ\Pdf\Data;

class InvoiceBuilder extends Builder
{
    private object $invoiceData;

    public function setInvoiceData(object $data): void
    {
        $this->invoiceData = $data;
    }

    public function build(): void
    {
        $pdf = new Pdf();
        $pdf->SetTitle('Invoice');
        $pdf->izSourcesPath = $this->sourcesPath;

        // Load YAML config with inheritance
        $modelizerData = new Data();
        $modelizerData->sets($this->loadModelizerConfig('invoice'));
        $modelizerData->set('invoice', $this->invoiceData);

        // Create modelizer, render page
        $modelizer = new InvoiceModelizer($pdf, $modelizerData);
        $modelizer->load();
        $modelizer->toPdf();

        // Write PDF to disk
        $pdf->Output($this->targetPath, 'F');
    }
}
```

### 3. Generate the PDF

```php
use JDZ\Utils\Data as jData;

$data = new jData();
$data->set('label', 'Invoice #001');

$builder = new InvoiceBuilder(
    sourcesPath: __DIR__ . '/resources/',
    targetPath: __DIR__ . '/files/invoice.pdf',
    data: $data
);

$builder->setInvoiceData((object)[
    'client' => 'Acme Corp',
    'amount' => '1 500,00 EUR',
]);

$builder->build();
```

## Custom fonts

Register fonts in your Builder's `build()` method before creating the Modelizer:

```php
$pdf->addFontStyles('montserrat', ['', 'B', 'I', 'BI']);
```

It calls TCPDF's `AddFont()` once per style (`''` = regular, the only one by default).

Font definition files (TCPDF PHP font files) go in the folder TCPDF reads fonts from: define `K_PATH_FONTS` before TCPDF loads, as `examples/autoload.php` does (it points at `examples/resources/fonts/`). The examples ship Helvetica, Courier, Montserrat, and Merienda.

## Color manipulation

```php
// Get a color clone and lighten it
$color = $data->getColorObject('theme');
$color->lighten(20);
$lightTheme = $color->toArray(); // [r, g, b]
```

A `Color` takes a 3- or 6-digit hex (`#FFF`, `#FF8800`; anything else throws `\InvalidArgumentException`) or an `[r, g, b]` array. `lighten()` and `darken()` shift the colour's HSV **value** (its brightness, not the HSL lightness) by a percent between 1 and 99; the result is rounded to whole RGB units.

## Helpers worth knowing

- `$this->liToDash($html)` (protected, in a modelizer) turns `<li>` items into `<p> - …</p>` paragraphs and drops `<ul>`, for TCPDF's list rendering.
- `Helper::imageSize($path, $maxW, $maxH)` returns `['w' => mm, 'h' => mm, 'path' => …]` for a local image fitted in the caps (mm); `Helper::getImageInfos($path)` gives its pixel size and resolution.
- `BookText::sprintf($key, ...$args)` fills `[[%1:label]]` placeholders (the label is only a reminder: `[[%1:name]]` becomes `%1$s`).
- Page numbers: a modelizer appends `(object)['page' => $this->pdf->getPage(), 'format' => 'Page %page% / %total%', 'x' => …, 'y' => …, 'w' => …, 'h' => …]` to `$this->pagePlaceholders`; `toPdf()` writes each one on its page once the document is complete, `%total%` being the page count.

## Examples

The `examples/` directory contains complete working examples:

| Example | Description | Output |
|---------|-------------|--------|
| `cv.php` | CV / Resume | Single-page CV with photo, skills, experience |
| `offre.php` | Job offer | Job posting with company info and description |
| `formation.php` | Training course | Course sheet with programme, sessions, side panel |
| `catalogue.php` | Multi-page catalogue | Cover page + category separators + 10 course sheets |
| `invoice.php` | Invoice | Professional invoice with items table and totals |
| `booktoc.php` | Book with TOC | Cover + table of contents + 5 chapters with clickable links |

Run an example:

```bash
php examples/cv.php
# Output: examples/files/cv-1.pdf
```

## Testing

```bash
vendor/bin/phpunit
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) to move from 1.x to 2.0.0.

## License

MIT - See [LICENSE](LICENSE) for details.
