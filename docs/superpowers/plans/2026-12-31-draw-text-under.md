# drawText(under:) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `Page::drawText(..., under: true)` places text beneath a page's existing content.

**Architecture:** Add a trailing bool and insert the text object through the existing `pdfium_page_insert()` helper, as `stamp()`, `drawRect()`, `drawLine()` and `drawImage()` do.

**Tech Stack:** PHP extension in C, PDFium, phpt tests, Sphinx docs.

**Spec:** `docs/superpowers/specs/2026-12-31-draw-text-under-design.md`

## Global Constraints

- `$under` is the last parameter and defaults to `false`; default behaviour does not change.
- The insert failure message stays "Cannot insert the text object".
- `measureText()` does not change. No font bytes or font handles.
- Work on branch `draw-text-under`. Commit messages are one subject line, no body or trailers, authored as `Petro Chaikivskyi <pchaikivskyi@gmail.com>`.

## Review Focus

Each line is pinned by a test in Task 1.

- Two `under` calls: the later one lies below the earlier one.
- `under` with `invisible`: no ink, text still extractable.
- `under` with `rotation`: position and angle are the same as without `under`.
- An opaque full-page background: hides the text, which stays extractable.
- Text extraction: text drawn under comes before the existing text.

---

### Task 1: Add `$under` to `drawText()`

One task: the code, stub and docs describe the same parameter and would not be reviewed apart.

**Files:**
- Modify: `src/compose.c` (`ZEND_METHOD(Pdfium_Page, drawText)`), `pdfium.stub.php`
- Regenerate: `pdfium_arginfo.h`
- Test: `tests/page-draw-text.phpt`
- Docs: `docs/php_api.rst`, `docs/behaviour.rst`, `docs/changelog.rst`

**Interfaces:**
- Consumes: `bool pdfium_page_insert(pdfium_page_handle *ph, FPDF_PAGEOBJECT obj, bool under, const char *what)`. On failure it has already destroyed the object, left the PDFium lock and thrown; on success it has marked the page dirty and the caller must call `pdfium_leave()`.
- Produces: `drawText(string $text, float $x, float $y, float $size = 12.0, ?Color $color = null, string $font = 'Helvetica', ?string $fontFile = null, float $rotation = 0.0, bool $invisible = false, bool $under = false): void`

- [ ] **Step 1: Write the failing test**

In `tests/page-draw-text.phpt`, add "under" to the `--TEST--` title, import `Pdfium\Rect`, and insert this before `-- validation errors`. The stem of a 100 pt Helvetica-Bold `I` covers about x 6-21, y 0-72, so pixel (14, 85) is inside the rectangle and (14, 50) is above it.

```php
echo "-- under\n";
$blue = new Color(0, 0, 255);
$green = new Color(0, 255, 0);
$bar = fn(Color $c, bool $under) => ['I', 0, 0, 100, $c, 'Helvetica-Bold', null, 0.0, false, $under];
$draw = [
    'over' => function ($page) use ($bar, $blue) {
        $page->drawRect(new Rect(0, 0, 100, 30), fill: new Color(255, 0, 0));
        $page->drawText(...$bar($blue, false));
    },
    'under' => function ($page) use ($bar, $blue) {
        $page->drawRect(new Rect(0, 0, 100, 30), fill: new Color(255, 0, 0));
        $page->drawText(...$bar($blue, true));
    },
    'under twice' => function ($page) use ($bar, $blue, $green) {
        $page->drawText(...$bar($blue, true));
        $page->drawText(...$bar($green, true));
    },
    'opaque background' => function ($page) use ($bar, $blue) {
        $page->drawRect(new Rect(0, 0, 100, 100), fill: new Color(255, 0, 0));
        $page->drawText(...$bar($blue, true));
    },
];
foreach ($draw as $name => $fn) {
    [$doc, $page] = blank_page();
    $fn($page);
    foreach (['live' => $doc, 'saved' => reopen($doc)] as $label => $d) {
        $bmp = $d->page(0)->render(dpi: 72);
        echo "$name $label: ", pixel_rgba($bmp, 14, 85), ' | ', pixel_rgba($bmp, 14, 50),
            ' | ', json_encode(trim($d->page(0)->text())), "\n";
    }
}

[$doc, $page] = blank_page();
$page->drawText('Body', 10, 80);
$page->drawText('Mark', 10, 20, under: true);
foreach ([$doc, reopen($doc)] as $d) {
    $text = $d->page(0)->text();
    echo 'mark first: ', strpos($text, 'Mark') < strpos($text, 'Body') ? 'yes' : 'no', "\n";
}

[$doc, $page] = blank_page();
$page->drawText('Hidden', 10, 40, invisible: true, under: true);
$saved = reopen($doc);
echo 'invisible under: ', non_white_pixels($saved), ' ', trim($saved->page(0)->text()), "\n";

$rotated = [];
foreach ([false, true] as $under) {
    [$doc, $page] = blank_page();
    $page->drawText('Turn', 50, 50, rotation: 45, under: $under);
    $rotated[] = reopen($doc)->page(0)->render(dpi: 72)->pixels();
}
echo 'rotation unchanged: ', $rotated[0] === $rotated[1] ? 'yes' : 'no', "\n";
```

Expected output, before `-- validation errors`:

```text
-- under
over live: 0,0,255,255 | 0,0,255,255 | "I"
over saved: 0,0,255,255 | 0,0,255,255 | "I"
under live: 255,0,0,255 | 0,0,255,255 | "I"
under saved: 255,0,0,255 | 0,0,255,255 | "I"
under twice live: 0,0,255,255 | 0,0,255,255 | "II"
under twice saved: 0,0,255,255 | 0,0,255,255 | "II"
opaque background live: 255,0,0,255 | 255,0,0,255 | "I"
opaque background saved: 255,0,0,255 | 255,0,0,255 | "I"
mark first: yes
mark first: yes
invisible under: 0 Hidden
rotation unchanged: yes
```

PDFium may read the two overlapping glyphs of "under twice" as one `I`; if so, record what it returns. Any other mismatch after Step 3 is a finding: stop and report it instead of editing the expectation. In particular, if "mark first" is "no", Step 5's text-order sentence must change.

- [ ] **Step 2: Run it to make sure it fails**

Run: `scripts/dev.sh scripts/test.sh tests/page-draw-text.phpt`
Expected: FAIL, with `ArgumentCountError` ("expects at most 9 arguments, 10 given").

- [ ] **Step 3: Implement**

In `pdfium.stub.php`, add the parameter; say in the docblock that text goes over the page's content or, with `$under`, below it; add "or the page's object list cannot be read" to `@throws FormatException`. In `src/compose.c`, parse the tenth argument and replace the `FPDFPage_InsertObject()` block and the `pdfium_page_mark_dirty()` after it with `pdfium_page_insert(ph, obj, under, "the text object")`. `units` must be freed on both paths.

Regenerate: `scripts/dev.sh php /usr/local/lib/php/build/gen_stub.php -f pdfium.stub.php`
Expected: `git diff pdfium_arginfo.h` shows only the new `under` line and, if present, the stub hash.

- [ ] **Step 4: Run the tests**

Run: `scripts/dev.sh scripts/test.sh tests/page-draw-text.phpt`, then `scripts/dev.sh scripts/test.sh`, then `scripts/check-style.sh`
Expected: the test passes, the full suite has no failures, and the style check prints nothing.

- [ ] **Step 5: Document it**

- `docs/php_api.rst`, `drawText`: the new signature; "over the page's content, or below it"; `:param bool $under: Draw it below the existing content.`; the `FormatException` case from Step 3.
- `docs/behaviour.rst`, `writing-text` section: a watermark example, `$page->drawText('DRAFT', x: 150, y: 300, size: 96, color: new Pdfium\Color(220, 220, 220), rotation: -45, under: true);`, and a **Text under a page.** entry with three facts: a page that paints its whole background first, or a full-page scan, hides the text; a later `under` call goes below earlier ones; the text comes first in `text()`.
- `docs/changelog.rst`, Unreleased, Features: "- Draw text under a page's content with ``Page::drawText(under: true)``."

- [ ] **Step 6: Commit**

```bash
git add src/compose.c pdfium.stub.php pdfium_arginfo.h tests/page-draw-text.phpt docs/php_api.rst docs/behaviour.rst docs/changelog.rst
git -c user.name="Petro Chaikivskyi" -c user.email=pchaikivskyi@gmail.com commit -m "feat: draw text under a page's content"
```
