--TEST--
Bitmap::toPage() and toPixel() map pixels and page points across rotations, regions and page edits, and return null on non-rendered bitmaps
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
--FILE--
<?php
require __DIR__ . '/form.inc';
require __DIR__ . '/png.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Document;
use Pdfium\Point;
use Pdfium\Rect;

function rect_contains(Rect $r, Point $p): bool
{
    return $p->x >= $r->left && $p->x <= $r->right && $p->y >= $r->bottom && $p->y <= $r->top;
}

$doc = Document::create();
$page = $doc->addPage(200, 300);
$page->setCropBox(new Rect(10, 20, 190, 280));
$annot = $page->addAnnotation('Link', new Rect(40, 60, 100, 110));
$annot->setUri('https://example.test/hit');
$saved = $doc->toString();
unset($annot, $page, $doc);
$doc = Document::fromString($saved);
$page = $doc->page(0);

foreach ([0, 90, 180, 270] as $rot) {
    $page->setRotation($rot);
    $bm = $page->render(dpi: 150);
    $dev = $bm->toPixel(70.0, 85.0);
    var_dump(is_array($dev) && count($dev) === 2 && is_int($dev[0]) && is_int($dev[1]));
    var_dump($dev[0] >= 0 && $dev[0] < $bm->width() && $dev[1] >= 0 && $dev[1] < $bm->height());
    $pt = $bm->toPage($dev[0], $dev[1]);
    var_dump($pt instanceof Point && abs($pt->x - 70.0) < 1.0 && abs($pt->y - 85.0) < 1.0);
    var_dump(rect_contains($page->links()[0]->rect, $pt));

    $reg = $page->render(dpi: 150, region: new Rect(30, 50, 120, 130));
    $rdev = $reg->toPixel(70.0, 85.0);
    var_dump($rdev[0] >= 0 && $rdev[0] < $reg->width() && $rdev[1] >= 0 && $rdev[1] < $reg->height());
    $rpt = $reg->toPage($rdev[0], $rdev[1]);
    var_dump(abs($rpt->x - 70.0) < 1.0 && abs($rpt->y - 85.0) < 1.0);
    var_dump(rect_contains($page->links()[0]->rect, $rpt));
}

$page->setRotation(0);
$bm = $page->render(dpi: 150);
$p0 = $bm->toPage(10, 20);
$p1 = $bm->toPage(11, 21);
$pm = $bm->toPage(10.5, 20.5);
var_dump(abs($pm->x - ($p0->x + $p1->x) / 2) < 1e-9, abs($pm->y - ($p0->y + $p1->y) / 2) < 1e-9);

$oobPage = $bm->toPage(-10, -20);
$oobDev = $bm->toPixel(-50.0, 400.0);
var_dump($oobPage->x < 10.0 && $oobPage->y > 280.0, $oobDev[0] < 0 && $oobDev[1] < 0);

$before = [$bm->toPage(50, 50), $bm->toPixel(70.0, 85.0)];
$page->setRotation(90);
$page->setCropBox(new Rect(0, 0, 100, 100));
$doc->deletePage(0);
unset($page, $doc);
var_dump([$bm->toPage(50, 50), $bm->toPixel(70.0, 85.0)] == $before);

$raw = Bitmap::fromPngString(png_build(10, 10, 8, 0, str_repeat("\x00" . str_repeat("\x00", 10), 10)));
var_dump($raw->toPage(0, 0), $raw->toPixel(0.0, 0.0));

$emptyDoc = Document::create();
$disjoint = $emptyDoc->addPage(100, 100);
$disjoint->setCropBox(new Rect(200, 200, 300, 300));
$disjointBm = $disjoint->render(dpi: 72);
$tinyBm = $emptyDoc->addPage(1e-20, 1e-20)->render(dpi: 72);
var_dump($disjointBm->toPage(0, 0), $disjointBm->toPixel(0.0, 0.0), $tinyBm->toPage(0, 0), $tinyBm->toPixel(0.0, 0.0));

foreach ([$bm, $raw] as $target) {
    foreach ([
        fn() => $target->toPage(NAN, 0),
        fn() => $target->toPage(0, INF),
        fn() => $target->toPixel(NAN, 0),
        fn() => $target->toPixel(0, -INF),
    ] as $fn) {
        try {
            $fn();
        } catch (ValueError $e) {
            echo $e->getMessage(), "\n";
        }
    }
}

$zeroDoc = Document::create();
$zeroPage = $zeroDoc->addPage(200, 300);
$zeroBm = $zeroPage->render(dpi: 72);
$origin = $zeroBm->toPage(-0.0, 300);
var_dump($origin->x === 0.0 && fdiv(1.0, $origin->x) > 0, $origin->y === 0.0 && fdiv(1.0, $origin->y) > 0);
var_dump($zeroBm->toPixel((float) PHP_INT_MIN, 0.0) === [PHP_INT_MIN, 300]);

$formPage = Document::fromString(standard_form())->page(0);
$formBm = $formPage->render(dpi: 150);
[$fx, $fy] = $formBm->toPixel(150.0, 710.0);
$fp = $formBm->toPage($fx, $fy);
var_dump($formPage->formFields()[0]->name() === 'name' && rect_contains($formPage->formFields()[0]->rect(), $fp));

$low = Document::create()->addPage(200, 300)->render(dpi: 1);
foreach ([
    fn() => $low->toPage(1e308, 0),
    fn() => $zeroBm->toPixel(-(float) PHP_INT_MIN, 0.0),
    fn() => $bm->toPixel(1e20, 0),
    fn() => $bm->toPixel(1e308, 0),
] as $fn) {
    try {
        $fn();
    } catch (ArithmeticError $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

try {
    $disjoint->render(dpi: 72, region: new Rect(50, 50, 250, 250));
    $straddle = 'rendered';
} catch (ValueError $e) {
    $straddle = $e->getMessage();
}
var_dump($disjointBm->width() === 1, $disjointBm->height() === 1, $straddle === 'Pdfium\Page::render(): Argument #2 ($region) must overlap the page');
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
NULL
NULL
NULL
NULL
NULL
Pdfium\Bitmap::toPage(): Argument #1 ($x) must be finite
Pdfium\Bitmap::toPage(): Argument #2 ($y) must be finite
Pdfium\Bitmap::toPixel(): Argument #1 ($x) must be finite
Pdfium\Bitmap::toPixel(): Argument #2 ($y) must be finite
Pdfium\Bitmap::toPage(): Argument #1 ($x) must be finite
Pdfium\Bitmap::toPage(): Argument #2 ($y) must be finite
Pdfium\Bitmap::toPixel(): Argument #1 ($x) must be finite
Pdfium\Bitmap::toPixel(): Argument #2 ($y) must be finite
bool(true)
bool(true)
bool(true)
bool(true)
ArithmeticError: Result is not finite
ArithmeticError: Result does not fit in an integer
ArithmeticError: Result does not fit in an integer
ArithmeticError: Result is not finite
bool(true)
bool(true)
bool(true)
