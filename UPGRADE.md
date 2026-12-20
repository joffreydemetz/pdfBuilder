# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: 1.2.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.2` branch.

### Requirements

- PHP 8.5 or later.
- jdz/data 3.0.
- PHPUnit 13 for the package's own tests.

### Types

Every file declares `strict_types=1`, and every method has parameter and return types. A modelizer that overrides a method must declare the same types:

| Method | 2.0.0 signature |
|---|---|
| `Modelizer::toPdf()`, `Page()`, `Header()`, `Footer()` | `: void` |
| `Modelizer::setPdfMargins()`, `setPdfPagebreak()` | `(int\|float\|null $top = null): void`, `(int\|float\|null $bottom = null): void` |
| `Modelizer::loadPageDimensions()` | `: void` |
| `Modelizer::lightColorArray()` | `(string $key, int $value): array` |
| the `FormAbstractModelizer` helpers | typed parameters, `float` positions, `: void` or `: float` |

With strict types, a measure written as a quoted string in YAML (`pagePadding: "18"`) is still read through `Data` (it casts); only values you pass yourself to a typed method must have the right type.

### Changed

- `Pdf::get()` / `Pdf::set()` give way to typed accessors for the `iz*` state (`izPageNoShow`, `izOnLeft`, `izSourcesPath`, `izPageNoOffset`, `izModel`); `set('font', …)` becomes `addFont()`. Reading or writing another TCPDF property by name is no longer possible.
- The fluent methods of `Data`, `Font` and `Toc` return `static`; `Toc::setPage()` returns `static` for a missing key too.
- `Pdf` no longer sets the creator to "Callisto Framework": call `SetCreator()` yourself.
