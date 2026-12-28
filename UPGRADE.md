# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.2` branch.

### Requirements

- PHP 8.5 or later.
- jdz/data 3.0; symfony/yaml 7.4 or 8.1. TCPDF stays on 6: keep the Composer entry of the README.

### `Pdf::get()` and `Pdf::set()` are removed

| 1.x | 2.0.0 |
|---|---|
| `$pdf->set('izSourcesPath', $path)` | `$pdf->izSourcesPath = $path` |
| `$pdf->get('izSourcesPath')` | `$pdf->izSourcesPath` |
| the same for `izPageNoShow`, `izPageNoOffset`, `izOnLeft`, `izModel`, `tocFont` | the property |
| `$pdf->get('w')`, `get('h')` | `$pdf->getPageWidth()`, `getPageHeight()` |
| `$pdf->get('page')` | `$pdf->getPage()` |
| `$pdf->set('font', (object) ['name' => 'x', 'styles' => [null, 'B']])` | `$pdf->addFontStyles('x', ['', 'B'])` |

Another protected property of TCPDF is reached from a subclass of `Pdf`.

### Margins

Without `marginTop` or `marginBottom`, that margin is `pagePadding` as it is, in mm. In 1.x its number was read as px. To keep a page as it was, give the margin: `marginTop: 10` for a `pagePadding` of 10.

### Creator

`Pdf` sets none. Call `$pdf->SetCreator('…')`.

### Types

A modelizer that overrides a method must declare its return type:

| Method | 2.0.0 signature |
|---|---|
| `Modelizer::toPdf()`, `Page()`, `Header()`, `Footer()`, `loadPageDimensions()` | `: void` |
| `Modelizer::setPdfMargins()`, `setPdfPagebreak()` | `(int\|float\|null $top = null): void`, `(int\|float\|null $bottom = null): void` |
| `Modelizer::lightColorArray()` | `(string $key, int $value): array` |
| the `FormAbstractModelizer` helpers | `int\|float` positions and sizes, `: void`; `toNextRow()` returns `int\|float` |

So does a subclass of `Pdf`: `Header()`, `Footer()`, `AddPage()` and `Bookmark()` `: void`, `PageNo(): int`. The fluent methods of `Data`, `Font`, `Color`, `Toc` and `BookText` return `static`; `Toc::setPage()` does for a missing key too.

A measure written between quotes in YAML (`pagePadding: "18"`) is still read as a number; only the values you pass yourself to a typed method must have the right type.
