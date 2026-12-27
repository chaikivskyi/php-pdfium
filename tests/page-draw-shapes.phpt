--TEST--
Page::drawRect() and drawLine(): fill, stroke, alpha, under, rotated pages, covered text and validation errors
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\Rect;

/** Prints the pixels of the live page, then of the saved and reopened one. */
function show(Document $doc, array $points): void
{
    foreach (['live' => $doc, 'saved' => reopen($doc)] as $label => $d) {
        $bmp = $d->page(0)->render(dpi: 72);
        echo "$label: ", implode(' | ', array_map(fn (array $p) => pixel_rgba($bmp, ...$p), $points)), "\n";
    }
}

$red = new Color(255, 0, 0);
$blue = new Color(0, 0, 255);

echo "-- fill\n";
[$doc, $page] = blank_page();
$page->drawRect(new Rect(10, 10, 50, 50), fill: $red);
show($doc, [[30, 70], [80, 20]]);

echo "-- line\n";
$page->drawLine(0, 80, 100, 80, $blue, 4);
show($doc, [[50, 20], [50, 30]]);

echo "-- default line colour and width\n";
[$doc, $page] = blank_page();
$page->drawLine(0, 50.5, 100, 50.5);
show($doc, [[50, 49], [50, 40]]);

echo "-- stroke only\n";
[$doc, $page] = blank_page();
$page->drawRect(new Rect(10, 10, 50, 50), stroke: $red, strokeWidth: 4);
show($doc, [[10, 70], [30, 70]]);

echo "-- fill and stroke\n";
[$doc, $page] = blank_page();
$page->drawRect(new Rect(10, 10, 50, 50), $red, $blue, 4);
show($doc, [[10, 70], [30, 70]]);

echo "-- alpha\n";
foreach (['rect', 'line'] as $shape) {
    [$doc, $page] = blank_page();
    $page->drawRect(new Rect(0, 0, 100, 100), fill: $blue);
    $half = new Color(255, 0, 0, 128);
    $shape === 'rect'
        ? $page->drawRect(new Rect(0, 0, 100, 100), fill: $half)
        : $page->drawLine(0, 50, 100, 50, $half, 20);
    foreach ([$doc, reopen($doc)] as $d) {
        var_dump(is_half_red_over_blue(rgba_tuple($d->page(0)->render(dpi: 72), 50, 50)));
    }
}

echo "-- under\n";
foreach (['rect', 'line'] as $shape) {
    [$doc, $page] = blank_page();
    $page->drawRect(new Rect(0, 0, 50, 100), fill: $red);
    $shape === 'rect'
        ? $page->drawRect(new Rect(0, 0, 100, 100), fill: $blue, under: true)
        : $page->drawLine(0, 50, 100, 50, $blue, 10, under: true);
    show($doc, [[25, 50], [75, 50]]);
}

echo "-- rotated page\n";
[$doc, $page] = blank_page();
$page->setRotation(90);
$page->drawRect(new Rect(0, 0, 20, 20), fill: $red);
$page->drawLine(0, 80, 20, 80, $blue, 4);
show($doc, [[10, 10], [10, 90], [80, 10]]);

echo "-- covered text\n";
[$doc, $page] = blank_page();
$page->drawText('Secret', 10, 45);
$page->drawRect(new Rect(0, 0, 100, 100), fill: new Color(0, 0, 0));
echo trim($page->text()), ' ', trim(reopen($doc)->page(0)->text()), "\n";

echo "-- degenerate\n";
[$doc, $page] = blank_page();
$page->drawRect(new Rect(10, 10, 10, 50), fill: $red);
$page->drawRect(new Rect(10, 10, 50, 10), fill: $red);
$page->drawLine(20, 20, 20, 20);
echo "accepted\n";

echo "-- errors\n";
[$doc, $page] = blank_page();
$rect = new Rect(10, 10, 50, 50);
$unsetRect = (new ReflectionClass(Rect::class))->newInstanceWithoutConstructor();
function forged_rect(string $left, string $bottom, string $right, string $top): Rect
{
    return unserialize("O:11:\"Pdfium\\Rect\":4:{s:4:\"left\";d:$left;s:6:\"bottom\";d:$bottom;s:5:\"right\";d:$right;s:3:\"top\";d:$top;}");
}
foreach ([
    fn () => $page->drawRect($rect),
    fn () => $page->drawRect($rect, $red, strokeWidth: 0),
    fn () => $page->drawRect($rect, $red, strokeWidth: NAN),
    fn () => $page->drawRect($unsetRect, $red),
    fn () => $page->drawRect(forged_rect('5', '0', '1', '1'), $red),
    fn () => $page->drawRect(forged_rect('0', '9', '1', '1'), $red),
    fn () => $page->drawRect(forged_rect('NAN', '0', '1', '1'), $red),
    fn () => $page->drawRect(forged_rect('0', '0', 'INF', '1'), $red),
    fn () => $page->drawRect(new Rect(0, 0, 1e39, 1), $red),
    fn () => $page->drawRect(new Rect(-3e38, 0, 3e38, 1), $red),
    fn () => $page->drawRect($rect, unset_color()),
    fn () => $page->drawRect($rect, stroke: out_of_range_color()),
    fn () => $page->drawLine(NAN, 0, 1, 1),
    fn () => $page->drawLine(0, NAN, 1, 1),
    fn () => $page->drawLine(0, 0, NAN, 1),
    fn () => $page->drawLine(0, 0, 1, 1e39),
    fn () => $page->drawLine(0, 0, 1, 1, width: 0),
    fn () => $page->drawLine(0, 0, 1, 1, unset_color()),
] as $call) {
    try {
        $call();
        echo "no error\n";
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}
var_dump(reopen($doc)->page(0)->render(dpi: 72)->pixels() === str_repeat("\xff", 40000));

echo "-- copy refusal\n";
[$doc, $a] = blank_page();
$b = $doc->page(0);
$a->drawRect($rect, fill: $red);
foreach ([
    fn () => $b->drawRect($rect, fill: $blue),
    fn () => $b->drawLine(0, 0, 10, 10),
] as $call) {
    try {
        $call();
        echo "no error\n";
    } catch (Pdfium\PdfiumException $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
-- fill
live: 255,0,0,255 | 255,255,255,255
saved: 255,0,0,255 | 255,255,255,255
-- line
live: 0,0,255,255 | 255,255,255,255
saved: 0,0,255,255 | 255,255,255,255
-- default line colour and width
live: 0,0,0,255 | 255,255,255,255
saved: 0,0,0,255 | 255,255,255,255
-- stroke only
live: 255,0,0,255 | 255,255,255,255
saved: 255,0,0,255 | 255,255,255,255
-- fill and stroke
live: 0,0,255,255 | 255,0,0,255
saved: 0,0,255,255 | 255,0,0,255
-- alpha
bool(true)
bool(true)
bool(true)
bool(true)
-- under
live: 255,0,0,255 | 0,0,255,255
saved: 255,0,0,255 | 0,0,255,255
live: 255,0,0,255 | 0,0,255,255
saved: 255,0,0,255 | 0,0,255,255
-- rotated page
live: 255,0,0,255 | 255,255,255,255 | 0,0,255,255
saved: 255,0,0,255 | 255,255,255,255 | 0,0,255,255
-- covered text
Secret Secret
-- degenerate
accepted
-- errors
Pdfium\Page::drawRect(): Argument #2 ($fill) must not be null when argument #3 ($stroke) is null
Pdfium\Page::drawRect(): Argument #4 ($strokeWidth) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
Pdfium\Page::drawRect(): Argument #4 ($strokeWidth) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
Pdfium\Page::drawRect(): Argument #1 ($rect) must have every side set
Pdfium\Page::drawRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
Pdfium\Page::drawRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
Pdfium\Page::drawRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
Pdfium\Page::drawRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
Pdfium\Page::drawRect(): Argument #1 ($rect) must have sides, a width and a height that fit in a 32-bit float
Pdfium\Page::drawRect(): Argument #1 ($rect) must have sides, a width and a height that fit in a 32-bit float
Pdfium\Page::drawRect(): Argument #2 ($fill) must have every component set
Pdfium\Page::drawRect(): Argument #3 ($stroke) must have components between 0 and 255
Pdfium\Page::drawLine(): Argument #1 ($x1) must be finite and fit in a 32-bit float
Pdfium\Page::drawLine(): Argument #2 ($y1) must be finite and fit in a 32-bit float
Pdfium\Page::drawLine(): Argument #3 ($x2) must be finite and fit in a 32-bit float
Pdfium\Page::drawLine(): Argument #4 ($y2) must be finite and fit in a 32-bit float
Pdfium\Page::drawLine(): Argument #6 ($width) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
Pdfium\Page::drawLine(): Argument #5 ($color) must have every component set
bool(true)
-- copy refusal
Page 0 has edits through another Page: edit it through that one, or save first
Page 0 has edits through another Page: edit it through that one, or save first
