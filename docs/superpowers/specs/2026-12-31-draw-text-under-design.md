# Page::drawText(under:)

Status: approved 2026-12-31.

## Intent

Let `Page::drawText()` place text beneath a page's existing content, mainly for background text
watermarks, as `stamp()`, `drawRect()`, `drawLine()` and `drawImage()` already do.

## Approaches

1. **Trailing `bool $under = false`, inserted through `pdfium_page_insert()` (chosen).** Matches the
   other four methods and breaks no positional call.
2. The same parameter earlier in the list: breaks positional calls.
3. A separate method or an enum: does not match the other four methods.

## Design

- Signature: `drawText(..., float $rotation = 0.0, bool $invisible = false, bool $under = false)`.
  The default behaviour does not change. `$under` combines with `$invisible` and `$rotation`.
- `drawText()` calls `pdfium_page_insert(ph, obj, under, "the text object")` instead of
  `FPDFPage_InsertObject()`. The failure message stays "Cannot insert the text object".
- New error: `FormatException` when the page's object list cannot be read, as in the other methods.
- A later `under` call goes below earlier ones.
- Text drawn under is first in the object list, so it is expected to come first in `Page::text()`.
  A test confirms the actual order before the docs state it.

## Tests

In `tests/page-draw-text.phpt`: rendered pixels over and under a filled rectangle, the same after
save and reload, and the text order.

## Docs

`pdfium.stub.php`, regenerated `pdfium_arginfo.h`, `docs/php_api.rst`, `docs/behaviour.rst`
(an opaque page background or full-page scan hides the text) and `docs/changelog.rst`.

## Non-goals

Font bytes or font handles, and any change to `measureText()`.
