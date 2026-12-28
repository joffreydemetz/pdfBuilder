# Changelog

## 2.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6) and `jdz/data ^3.0`; `symfony/yaml` 8 is accepted next to 7.4. TCPDF stays on 6. Read [UPGRADE.md](UPGRADE.md) before moving from 1.x.

- `Pdf::get()` and `set()` are removed: the `iz…` state and `tocFont` are typed public properties, TCPDF has its own getters, and `addFontStyles()` registers the styles of a font.
- **`pagePadding`, in mm, is the top and bottom margin when `marginTop` / `marginBottom` are not set.** It was read as px: a padding of 10 mm gave margins of 10 mm on the sides and 3.5 mm at the top and bottom.
- A bookmark or a destination without a page is on the current page when `izPageNoOffset` is set; it was that many pages too early.
- `Pdf` no longer writes "Callisto Framework" as the creator.
- `ImageModelizer` and `Helper::getImageInfos()` name a file that is no image (a division by zero, and an image without a size).
- Every file declares `strict_types=1` and every method its types. A colour, a font or a key read as a number by YAML (`theme: 336699`) still works.
- `BookText::sprintf()` and `printf()` declare their values (`mixed ...$args`); `Helper::spanner()` takes a fraction.
- PHPUnit 13.

## 1.2.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- **Remote files are refused.** TCPDF 6 fetches the URLs it is given and follows redirects ([GHSA-w76r-cf73-c2vx](https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-w76r-cf73-c2vx), no 6.x fix): HTML written by a user (a CV) with `<img src="http://169.254.169.254/…">` made the server request that address. `Pdf` now reports any remote file as missing, so TCPDF requests nothing: `Image()` returns `false`, an `<img>` or `<link rel="stylesheet">` in `writeHTML()` is skipped. Remote = a URL with any scheme but `file://`, a protocol-relative URL (`//host/…`) or a UNC path (`\\server\share`). `Pdf::isRemoteFile()` is public, for a caller that wants to check first. `ImageModelizer` throws `\InvalidArgumentException` for a remote `incImage`, and `setSourceFile()` (FPDI, so `PdfModelizer`) for a remote PDF, before anything is requested.
- `liToDash()` uses `preg_replace()` with `/u` instead of `mb_ereg_replace()`, deprecated on PHP 8.6: the same output, Unicode white space included (U+00A0, U+202F…). On invalid UTF-8 it converts the items byte-wise (it returned an empty string, with a deprecation).
- `Color` rounds its HSV to RGB conversion (it truncated: `#336699` darkened then lightened by 1 came back `#326598`; `#FF8000` darkened by 50 gives `#804000`, it gave `#7F3F00`). A lightened or darkened colour can change by one unit; a plain colour does not change. The result is the same on every PHP version (PHP 8.4 changed `round()`).
- `Color` refuses a hex other than 3 or 6 digits with `\InvalidArgumentException`: an 8-digit `#RRGGBBAA` was mis-read (`#11223344` gave `34,51,68`), more than 16 digits overflowed `hexdec()` (a warning on PHP 8.5+).
- `Helper::borders()` without a colour draws black (its `null` default was a `TypeError` in `border()`). `liToDash()` also drops `<ul>` tags with attributes (they stayed, unbalanced) and leaves a `<link>` tag alone (it was taken for an item). `Toc::setPage()` returns the `Toc` for an entry with no mark too (it returned null, which broke a chain).
- `Data::px2pt()`, `mm2px()` and `percent2mm()` accept a configured `0`, as `px2mm()` does (they threw "Error in …").
- `Helper::exportToc()` gives the TOC export at least 120 s but never lowers the script's time limit (it set 120 s even under a longer limit or none).
- `Pdf::$izPageNoShow`, `$izOnLeft` (`false`) and `$izSourcesPath` (`''`) have defaults: reading one before `set()` was an Error.
- composer.json: `tecnickcom/tcpdf ^6.11` (the PHP 8.5 fixes; 6.3–6.10 carry older advisories), `setasign/fpdi ^2.6.12` (2.6.11 fixes two denial-of-service advisories on crafted PDFs, 2.6.12 drops `spl_object_hash()`, deprecated on PHP 8.6), `symfony/yaml ^7.4.23` (parser advisory), `ext-gd` and `ext-mbstring` (used, not declared). The TCPDF SSRF advisory is ignored in the package's own `config.policy` with its reason: Composer 2.10 blocks every tcpdf 6 release because of it, so a project that requires this package needs the same entry (see the README). PHPUnit fails on a deprecation.
- Docblocks on the public API. README: no radio-button helper, `set('font', …)`, `lighten()` / `darken()` shift the HSV value, `liToDash()`, `imageSize()`, the `[[%n:label]]` and `%page%` / `%total%` placeholders; the changelog moved to this file.

## 1.1.2 — 2026-10-11

- Every measure is read as a float through `jdz/data`'s `getFloat()` (`borderWidth: 0.1` was 0, `px2pt` of 7.5 was 7, a numeric string works); `Helper::imageSize()` meets a binding cap exactly (a 10 mm cap gave 9.88 mm: the box was rounded to whole pixels first), applies both caps (the width cap was ignored once the height cap applied) and converts each axis with its own resolution (they were swapped); `%total%` is the number of pages (it counted the placeholders); `setFormFieldFulllength()` stacks its inputs 17 px apart (17 then 18); an unknown modelizer loads `base` (it was an empty config, no colours, no fonts). Requires `jdz/data ^2.0.4`.

## 1.1.1 — 2026-10-10

- `BookText::printf()` prints and returns what `sprintf()` builds (`[[%n:name]]` placeholders were a `ValueError`); `Helper::borders()` merges the four sides, `imageSize()` caches by full path, WebP and BMP images get a resolution; `Modelizer` keeps the break margin without its margins step, `liToDash()` takes `<li>` with attributes; `FormAbstractModelizer` part titles default to `defaultColor`, the signature header is its title; an empty modelizer config is an empty array (it was a `TypeError`), circular inherits throw (they recursed forever); `Data` throws for a missing colour or font with no fallback (it recursed forever), `getFont()` applies its style, `getArrayItem()` returns falsy items; `Color::darken()` darkens (the value was pinned at full brightness). First full test suite.

## 1.1.0 — 2026-09-09

- README wording only.

## 1.0.1 — 2026-04-09

- Getters and setters, `setToc()` renamed `withToc()`, the optional FPDI PDF 1.5+ parser removed, PHPUnit 11.
