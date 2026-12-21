--TEST--
PathObject::create(), fromRect(), segment builders, setDrawMode() and standalone insertion
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\BlendMode;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\FillMode;
use Pdfium\LineCap;
use Pdfium\LineJoin;
use Pdfium\MemoryException;
use Pdfium\PathObject;
use Pdfium\Rect;

function unset_rect(): Rect
{
    return (new ReflectionClass(Rect::class))->newInstanceWithoutConstructor();
}

function inverted_rect(): Rect
{
    return unserialize('O:11:"Pdfium\Rect":4:{s:4:"left";d:20;s:6:"bottom";d:10;s:5:"right";d:10;s:3:"top";d:30;}');
}

function inf_rect(): Rect
{
    return unserialize('O:11:"Pdfium\Rect":4:{s:4:"left";d:0;s:6:"bottom";d:0;s:5:"right";d:INF;s:3:"top";d:10;}');
}

echo "-- create defaults\n";
$p = PathObject::create(10, 20);
var_dump($p->isDetached());
dump_path($p);
var_dump($p->fillPattern(), $p->strokePattern());

echo "-- build complex path and insert\n";
$p->lineTo(60, 20);
$p->bezierTo(60, 50, 40, 70, 10, 70);
$p->close();
$p->moveTo(70, 20);
$p->lineTo(90, 20);
$p->lineTo(80, 50);
$p->close();
$p->setDrawMode(FillMode::Winding, true);
$p->setFillColor(new Color(200, 40, 20));
$p->setStrokeColor(new Color(10, 20, 180));
$p->setStrokeWidth(3.0);
$p->setLineJoin(LineJoin::Round);
$p->setLineCap(LineCap::ProjectingSquare);
$p->setDashPattern([6, 2], 1.5);
$p->setDashPhase(2.5);
$p->setBlendMode(BlendMode::Multiply);

echo "detached:\n";
dump_path($p);
echo 'fill=', color($p->fillColor()), ' stroke=', color($p->strokeColor()),
    ' w=', $p->strokeWidth(), ' join=', $p->lineJoin()->name, ' cap=', $p->lineCap()->name,
    ' dash=', implode(',', $p->dashArray()), ' phase=', $p->dashPhase(), "\n";

$doc = Document::create();
$page = $doc->addPage(100, 100);
$page->insertObject($p);
var_dump($p->isDetached(), $page->objectCount());

$bmp = $page->render(72);
echo 'inside: ', pixel_rgba($bmp, 30, 60), "\n";
echo 'outside: ', pixel_rgba($bmp, 5, 10), "\n";

$re = Document::fromString($doc->toString())->page(0)->object(0);
echo "saved:\n";
dump_path($re);
echo 'fill=', color($re->fillColor()), ' stroke=', color($re->strokeColor()),
    ' w=', $re->strokeWidth(), ' join=', $re->lineJoin()->name, ' cap=', $re->lineCap()->name,
    ' dash=', implode(',', $re->dashArray()), ' phase=', $re->dashPhase(), "\n";

echo "-- fromRect\n";
$r = PathObject::fromRect(new Rect(10, 20, 50, 80));
var_dump($r->isDetached());
echo 'default mode=', $r->fillMode()->name, ' stroked=', $r->isStroked() ? 'true' : 'false', "\n";
dump_path($r);
$b0 = $r->bounds();
echo "detached bounds: $b0->left,$b0->bottom,$b0->right,$b0->top\n";
$r->setDrawMode(FillMode::Winding, false);
$r->setFillColor(new Color(0, 128, 0));
$doc2 = Document::create();
$page2 = $doc2->addPage(100, 100);
$page2->insertObject($r);
$b = $r->bounds();
echo "inserted bounds: $b->left,$b->bottom,$b->right,$b->top\n";
$re2 = Document::fromString($doc2->toString())->page(0)->object(0);
$b2 = $re2->bounds();
echo "saved: $b2->left,$b2->bottom,$b2->right,$b2->top ",
    $re2->fillMode()->name, ' ', $re2->isStroked() ? 'true' : 'false', ' ', color($re2->fillColor()), "\n";

echo "-- degenerate rects\n";
$dw = PathObject::fromRect(new Rect(10, 20, 10, 40));
$dh = PathObject::fromRect(new Rect(10, 20, 40, 20));
$dw->setDrawMode(FillMode::Winding, false);
$dh->setDrawMode(FillMode::Winding, false);
$degPage = Document::create()->addPage(100, 100);
$degPage->insertObject($dw);
$degPage->insertObject($dh);
$dbw = $dw->bounds();
$dbh = $dh->bounds();
echo "zero-w: $dbw->left,$dbw->bottom,$dbw->right,$dbw->top segs=", count($dw->segments()), "\n";
echo "zero-h: $dbh->left,$dbh->bottom,$dbh->right,$dbh->top segs=", count($dh->segments()), "\n";

echo "-- mutate on-page and in FormXObject\n";
$onPage = $page2->object(0);
$onPage->moveTo(60, 20);
$onPage->lineTo(80, 40);
$onPage->setDrawMode(FillMode::Alternate, true);
$re3 = Document::fromString($doc2->toString())->page(0)->object(0);
echo 'on-page saved: count=', count($re3->segments()), ' mode=', $re3->fillMode()->name,
    ' stroked=', $re3->isStroked() ? 'true' : 'false', "\n";

$form = Document::fromString(every_object_pdf())->page(0)->object(4)->object(0);
echo_outcome(fn() => $form->moveTo(1, 2));
echo_outcome(fn() => $form->lineTo(1, 2));
echo_outcome(fn() => $form->bezierTo(1, 2, 3, 4, 5, 6));
echo_outcome(fn() => $form->close());
echo_outcome(fn() => $form->setDrawMode(FillMode::Winding, true));

echo "-- standalone remove messages\n";
$s = PathObject::create(1, 2);
echo_outcome(fn() => $s->remove());
$page2->insertObject($s);
$s->remove();
echo_outcome(fn() => $s->remove());

echo "-- standalone GC without insert\n";
for ($i = 0; $i < 1000; $i++) {
    $tmp = ($i % 2 === 0) ? PathObject::create(1, 2) : PathObject::fromRect(new Rect(0, 0, 10, 10));
    $tmp->lineTo(5, 6);
}
unset($tmp);
echo "gc ok\n";

echo "-- cross-document ownership after insert\n";
$docA = Document::create();
$pA0 = $docA->addPage(100, 100);
$pA1 = $docA->addPage(100, 100);
$docB = Document::create();
$pB = $docB->addPage(100, 100);
$owned = PathObject::create(5, 5);
$owned->lineTo(15, 15);
$owned->setDrawMode(FillMode::None, true);
$pA0->insertObject($owned);
$owned->remove();
$pA1->insertObject($owned);
var_dump($pA0->objectCount(), $pA1->objectCount());
$owned->remove();
echo_outcome(fn() => $pB->insertObject($owned));
var_dump($owned->isDetached(), $pB->objectCount());

echo "-- insert index order\n";
$ord = Document::create();
$op = $ord->addPage(100, 100);
$r1 = PathObject::fromRect(new Rect(10, 10, 20, 20));
$r2 = PathObject::fromRect(new Rect(50, 10, 60, 20));
$r3 = PathObject::fromRect(new Rect(90, 10, 95, 20));
$op->insertObject($r2);
$op->insertObject($r1, 0);
$op->insertObject($r3, null);
echo 'order: ', lefts($op), "\n";

echo "-- validation\n";
foreach ([NAN, INF, -INF, 1e300, -1e300] as $bad) {
    echo_outcome(fn() => PathObject::create($bad, 0));
    echo_outcome(fn() => PathObject::create(0, $bad));
    echo_outcome(fn() => $r1->moveTo($bad, 0));
    echo_outcome(fn() => $r1->lineTo(0, $bad));
    echo_outcome(fn() => $r1->bezierTo($bad, 0, 0, 0, 0, 0));
    echo_outcome(fn() => $r1->bezierTo(0, 0, 0, 0, 0, $bad));
}
echo_outcome(fn() => PathObject::fromRect(unset_rect()));
echo_outcome(fn() => PathObject::fromRect(inverted_rect()));
echo_outcome(fn() => PathObject::fromRect(inf_rect()));
echo_outcome(fn() => PathObject::fromRect(new Rect(-3e38, 0, 3e38, 10)));
echo_outcome(fn() => PathObject::fromRect(new Rect(3.4e38, 0, 3.41e38, 10)));
echo_outcome(fn() => PathObject::fromRect(new Rect((2.0 ** 103) - (2.0 ** 78), 0, 3.4028234663852886e+38, 10)));

$nz = PathObject::create(-0.0, -0.0);
$nz->lineTo(-0.0, -0.0);
$nz->bezierTo(-0.0, -0.0, -0.0, -0.0, -0.0, -0.0);
$allPos = true;
foreach ($nz->segments() as $seg) {
    foreach ([$seg->point, $seg->control1, $seg->control2] as $pt) {
        if ($pt !== null && (fdiv(1.0, $pt->x) < 0 || fdiv(1.0, $pt->y) < 0)) {
            $allPos = false;
        }
    }
}
$nzRect = PathObject::fromRect(new Rect(-0.0, -0.0, -0.0, -0.0));
foreach ($nzRect->segments() as $seg) {
    if (fdiv(1.0, $seg->point->x) < 0 || fdiv(1.0, $seg->point->y) < 0) {
        $allPos = false;
    }
}
echo 'no neg zero: ', $allPos ? 'true' : 'false', "\n";

echo "-- memory_limit on standalone insert\n";
$n = 1 << 14;
$full = Document::fromString(objects_pdf(str_repeat('0 0 1 1 re f ', $n)));
$fp = $full->page(0);
$existing = $fp->objects(); // fills h->objects to 16384 so growing it needs > 1 MB
$fresh = PathObject::create(10, 10);
$fresh->lineTo(20, 20);
gc_mem_caches();
ini_set('memory_limit', (string) (memory_get_usage(true) + 100000));
try {
    $fp->insertObject($fresh);
    echo "did not throw\n";
} catch (MemoryException $e) {
    echo 'MemoryException: ', str_contains($e->getMessage(), 'inserting the page object') ? 'ok' : $e->getMessage(), "\n";
} finally {
    ini_set('memory_limit', '256M');
}
var_dump($fresh->isDetached(), count($fresh->segments()), $fp->objectCount() === $n);
unset($fresh, $existing, $fp, $full);
?>
--EXPECT--
-- create defaults
bool(true)
mode=None stroked=false
  MoveTo (10,20) c1=null c2=null closes=false
NULL
NULL
-- build complex path and insert
detached:
mode=Winding stroked=true
  MoveTo (10,20) c1=null c2=null closes=false
  LineTo (60,20) c1=null c2=null closes=false
  BezierTo (10,70) c1=(60,50) c2=(40,70) closes=true
  MoveTo (70,20) c1=null c2=null closes=false
  LineTo (90,20) c1=null c2=null closes=false
  LineTo (80,50) c1=null c2=null closes=true
fill=200,40,20,255 stroke=10,20,180,255 w=3 join=Round cap=ProjectingSquare dash=6,2 phase=2.5
bool(false)
int(1)
inside: 200,40,20,255
outside: 255,255,255,255
saved:
mode=Winding stroked=true
  MoveTo (10,20) c1=null c2=null closes=false
  LineTo (60,20) c1=null c2=null closes=false
  BezierTo (10,70) c1=(60,50) c2=(40,70) closes=false
  LineTo (10,20) c1=null c2=null closes=true
  MoveTo (70,20) c1=null c2=null closes=false
  LineTo (90,20) c1=null c2=null closes=false
  LineTo (80,50) c1=null c2=null closes=false
  LineTo (70,20) c1=null c2=null closes=true
fill=200,40,20,255 stroke=10,20,180,255 w=3 join=Round cap=ProjectingSquare dash=6,2 phase=2.5
-- fromRect
bool(true)
default mode=None stroked=false
mode=None stroked=false
  MoveTo (10,20) c1=null c2=null closes=false
  LineTo (10,80) c1=null c2=null closes=false
  LineTo (50,80) c1=null c2=null closes=false
  LineTo (50,20) c1=null c2=null closes=false
  LineTo (10,20) c1=null c2=null closes=true
detached bounds: 0,0,0,0
inserted bounds: 10,20,50,80
saved: 10,20,50,80 Winding false 0,128,0,255
-- degenerate rects
zero-w: 10,20,10,40 segs=5
zero-h: 10,20,40,20 segs=5
-- mutate on-page and in FormXObject
on-page saved: count=7 mode=Alternate stroked=true
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
-- standalone remove messages
Pdfium\PdfiumException: The page object is not on a page
Pdfium\PdfiumException: The page object is already removed
-- standalone GC without insert
gc ok
-- cross-document ownership after insert
int(0)
int(1)
ValueError: Pdfium\Page::insertObject(): Argument #1 ($object) must belong to this page's document
bool(true)
int(0)
-- insert index order
order: 10,50,90
-- validation
ValueError: Pdfium\PathObject::create(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::moveTo(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::lineTo(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #1 ($x1) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #6 ($y3) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::moveTo(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::lineTo(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #1 ($x1) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #6 ($y3) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::moveTo(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::lineTo(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #1 ($x1) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #6 ($y3) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::moveTo(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::lineTo(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #1 ($x1) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #6 ($y3) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::create(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::moveTo(): Argument #1 ($x) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::lineTo(): Argument #2 ($y) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #1 ($x1) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::bezierTo(): Argument #6 ($y3) must be finite and fit in a single-precision float
ValueError: Pdfium\PathObject::fromRect(): Argument #1 ($rect) must have every side set
ValueError: Pdfium\PathObject::fromRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
ValueError: Pdfium\PathObject::fromRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
ValueError: Pdfium\PathObject::fromRect(): Argument #1 ($rect) must fit in single-precision floats
ValueError: Pdfium\PathObject::fromRect(): Argument #1 ($rect) must fit in single-precision floats
ValueError: Pdfium\PathObject::fromRect(): Argument #1 ($rect) must fit in single-precision floats
no neg zero: true
-- memory_limit on standalone insert
MemoryException: ok
bool(true)
int(2)
bool(true)
