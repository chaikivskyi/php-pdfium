--TEST--
PageObject::clipPaths() and PageObject::transformClipPath()
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Matrix;
use Pdfium\MemoryException;
use Pdfium\PathObject;

function dump_clips(\Pdfium\PageObject $obj): void
{
    $paths = $obj->clipPaths();
    echo 'paths=', count($paths), "\n";
    foreach ($paths as $i => $segs) {
        echo "  path[$i]:\n";
        dump_segments($segs, '    ');
    }
}

function unset_matrix(): Matrix
{
    return (new ReflectionClass(Matrix::class))->newInstanceWithoutConstructor();
}

function bad_matrix(string $prop, float $value): Matrix
{
    $rc = new ReflectionClass(Matrix::class);
    $m = $rc->newInstanceWithoutConstructor();
    foreach (['a' => 1.0, 'b' => 0.0, 'c' => 0.0, 'd' => 1.0, 'e' => 0.0, 'f' => 0.0] as $name => $default) {
        $rc->getProperty($name)->setValue($m, $name === $prop ? $value : $default);
    }
    return $m;
}

echo "-- unclipped and standalone\n";
$standalone = PathObject::create(0, 0);
var_dump($standalone->clipPaths());
$unclipped = Document::fromString(objects_pdf('10 20 30 40 re f'))->page(0)->object(0);
var_dump($unclipped->clipPaths());

echo "-- single rectangular clip\n";
$single = Document::fromString(page_pdf(200, 200, 'q 10 20 30 40 re W n 1 0 0 rg 0 0 200 200 re f Q'))
    ->page(0)
    ->object(0);
dump_clips($single);

echo "-- cm before W n\n";
$cmBefore = Document::fromString(page_pdf(400, 400, 'q 2 0 0 3 100 200 cm 10 20 30 40 re W n 0 0 100 100 re f Q'))
    ->page(0)
    ->object(0);
dump_clips($cmBefore);

echo "-- cm after W n\n";
$cmAfter = Document::fromString(page_pdf(400, 400, 'q 10 20 30 40 re W n 2 0 0 3 100 200 cm 0 0 50 50 re f Q'))
    ->page(0)
    ->object(0);
dump_clips($cmAfter);

echo "-- nested clips with bezier\n";
$nested = Document::fromString(page_pdf(
    200,
    200,
    'q 0 0 40 40 re W n 0 0 m 10 20 30 40 50 60 c 50 0 l h W n 0 0 200 200 re f Q',
))->page(0)->object(0);
dump_clips($nested);

echo "-- text, image, form and child inside form\n";
$formContent = 'q 1 2 20 30 re W n 0 0 50 50 re f Q';
$formCmContent = 'q 2 0 0 3 10 20 cm 1 2 20 30 re W n 0 0 50 50 re f Q';
$mixed = page_pdf(
    400,
    400,
    implode("\n", [
        'q 5 6 12 10 re W n BT /F1 24 Tf 10 10 Td (Hello) Tj ET Q',
        'q 7 8 40 50 re W n 50 0 0 50 10 10 cm /Im1 Do Q',
        'q 9 10 120 120 re W n 2 0 0 2 100 200 cm /Fm1 Do Q',
        'q 9 10 120 120 re W n 2 0 0 2 100 200 cm /Fm2 Do Q',
    ]),
    '/XObject << /Im1 6 0 R /Fm1 7 0 R /Fm2 8 0 R >>',
    [
        image_xobject(),
        form_xobject($formContent, 100, 100),
        form_xobject($formCmContent, 100, 100),
    ],
);
$mixedPage = Document::fromString($mixed)->page(0);
echo "text:\n";
dump_clips($mixedPage->object(0));
echo "image:\n";
dump_clips($mixedPage->object(1));
$form = $mixedPage->object(2);
echo "form:\n";
dump_clips($form);
$child = $form->object(0);
echo "form child:\n";
dump_clips($child);
echo "form child with cm before W n:\n";
dump_clips($mixedPage->object(3)->object(0));

echo "-- transformClipPath in memory, render, save and reopen\n";
$doc = Document::fromString(page_pdf(200, 200, 'q 10 20 30 40 re W n 1 0 0 rg 0 0 200 200 re f Q'));
$page = $doc->page(0);
$obj = $page->object(0);
$before = $page->render(72);
echo 'before old=(25,160): ', pixel_rgba($before, 25, 160), ' new=(75,135): ', pixel_rgba($before, 75, 135), "\n";
var_dump($obj->transformClipPath(Matrix::identity()->translate(50, 25)));
echo "after:\n";
dump_clips($obj);
$after = $page->render(72);
echo 'after old=(25,160): ', pixel_rgba($after, 25, 160), ' new=(75,135): ', pixel_rgba($after, 75, 135), "\n";
$re = Document::fromString($doc->toString())->page(0)->object(0);
echo "reopened:\n";
dump_clips($re);

echo "-- transformClipPath on unclipped object marks page dirty\n";
$dirtyDoc = Document::fromString(page_pdf(200, 200, '1 0 0 rg 10 20 30 40 re f'));
$p1 = $dirtyDoc->page(0);
$p2 = $dirtyDoc->page(0);
var_dump($p1->object(0)->transformClipPath(Matrix::identity()->translate(5, 5)));
echo_outcome(fn() => $p2->object(0)->transformClipPath(Matrix::identity()));

echo "-- transformClipPath on object inside FormXObject\n";
echo_outcome(fn() => $child->transformClipPath(Matrix::identity()->translate(5, 5)));

echo "-- validation\n";
echo_outcome(fn() => $obj->transformClipPath(unset_matrix()));
echo_outcome(fn() => $obj->transformClipPath(bad_matrix('e', NAN)));
echo_outcome(fn() => $obj->transformClipPath(bad_matrix('f', INF)));
echo_outcome(fn() => $obj->transformClipPath(bad_matrix('a', 1e300)));
echo_outcome(fn() => $obj->transformClipPath(new Matrix(1e38, 0, 0, 1e38, 0, 0)));
echo_outcome(fn() => $obj->transformClipPath(new Matrix(1.890456611399936e+36, 0, 2.0016615772176074e+36, 1, 2.0 ** 103, 0)));
var_dump($obj->clipPaths()[0][0]->point->x === 60.0);

echo "-- memory_limit\n";
$bigClip = Document::fromString(page_pdf(
    200,
    200,
    'q 0 0 m ' . str_repeat('1 1 l ', 200000) . 'h W n 0 0 100 100 re f Q',
))->page(0)->object(0);
gc_mem_caches();
ini_set('memory_limit', (string) (memory_get_usage(true) + (8 << 20)));
try {
    $bigClip->clipPaths();
    echo "did not throw\n";
} catch (MemoryException $e) {
    echo $e->getMessage(), "\n";
} finally {
    ini_set('memory_limit', '256M');
}
?>
--EXPECTF--
-- unclipped and standalone
array(0) {
}
array(0) {
}
-- single rectangular clip
paths=1
  path[0]:
    MoveTo (10,20) c1=null c2=null closes=false
    LineTo (40,20) c1=null c2=null closes=false
    LineTo (40,60) c1=null c2=null closes=false
    LineTo (10,60) c1=null c2=null closes=false
    LineTo (10,20) c1=null c2=null closes=true
-- cm before W n
paths=1
  path[0]:
    MoveTo (120,260) c1=null c2=null closes=false
    LineTo (180,260) c1=null c2=null closes=false
    LineTo (180,380) c1=null c2=null closes=false
    LineTo (120,380) c1=null c2=null closes=false
    LineTo (120,260) c1=null c2=null closes=true
-- cm after W n
paths=1
  path[0]:
    MoveTo (10,20) c1=null c2=null closes=false
    LineTo (40,20) c1=null c2=null closes=false
    LineTo (40,60) c1=null c2=null closes=false
    LineTo (10,60) c1=null c2=null closes=false
    LineTo (10,20) c1=null c2=null closes=true
-- nested clips with bezier
paths=2
  path[0]:
    MoveTo (0,0) c1=null c2=null closes=false
    LineTo (40,0) c1=null c2=null closes=false
    LineTo (40,40) c1=null c2=null closes=false
    LineTo (0,40) c1=null c2=null closes=false
    LineTo (0,0) c1=null c2=null closes=true
  path[1]:
    MoveTo (0,0) c1=null c2=null closes=false
    BezierTo (50,60) c1=(10,20) c2=(30,40) closes=false
    LineTo (50,0) c1=null c2=null closes=false
    LineTo (0,0) c1=null c2=null closes=true
-- text, image, form and child inside form
text:
paths=1
  path[0]:
    MoveTo (5,6) c1=null c2=null closes=false
    LineTo (17,6) c1=null c2=null closes=false
    LineTo (17,16) c1=null c2=null closes=false
    LineTo (5,16) c1=null c2=null closes=false
    LineTo (5,6) c1=null c2=null closes=true
image:
paths=1
  path[0]:
    MoveTo (7,8) c1=null c2=null closes=false
    LineTo (47,8) c1=null c2=null closes=false
    LineTo (47,58) c1=null c2=null closes=false
    LineTo (7,58) c1=null c2=null closes=false
    LineTo (7,8) c1=null c2=null closes=true
form:
paths=1
  path[0]:
    MoveTo (9,10) c1=null c2=null closes=false
    LineTo (129,10) c1=null c2=null closes=false
    LineTo (129,130) c1=null c2=null closes=false
    LineTo (9,130) c1=null c2=null closes=false
    LineTo (9,10) c1=null c2=null closes=true
form child:
paths=1
  path[0]:
    MoveTo (1,2) c1=null c2=null closes=false
    LineTo (21,2) c1=null c2=null closes=false
    LineTo (21,32) c1=null c2=null closes=false
    LineTo (1,32) c1=null c2=null closes=false
    LineTo (1,2) c1=null c2=null closes=true
form child with cm before W n:
paths=2
  path[0]:
    MoveTo (0,0) c1=null c2=null closes=false
    LineTo (0,100) c1=null c2=null closes=false
    LineTo (100,100) c1=null c2=null closes=false
    LineTo (100,0) c1=null c2=null closes=false
    LineTo (0,0) c1=null c2=null closes=true
  path[1]:
    MoveTo (12,26) c1=null c2=null closes=false
    LineTo (52,26) c1=null c2=null closes=false
    LineTo (52,116) c1=null c2=null closes=false
    LineTo (12,116) c1=null c2=null closes=false
    LineTo (12,26) c1=null c2=null closes=true
-- transformClipPath in memory, render, save and reopen
before old=(25,160): 255,0,0,255 new=(75,135): 255,255,255,255
NULL
after:
paths=1
  path[0]:
    MoveTo (60,45) c1=null c2=null closes=false
    LineTo (90,45) c1=null c2=null closes=false
    LineTo (90,85) c1=null c2=null closes=false
    LineTo (60,85) c1=null c2=null closes=false
    LineTo (60,45) c1=null c2=null closes=true
after old=(25,160): 255,255,255,255 new=(75,135): 255,0,0,255
reopened:
paths=1
  path[0]:
    MoveTo (60,45) c1=null c2=null closes=false
    LineTo (90,45) c1=null c2=null closes=false
    LineTo (90,85) c1=null c2=null closes=false
    LineTo (60,85) c1=null c2=null closes=false
    LineTo (60,45) c1=null c2=null closes=true
-- transformClipPath on unclipped object marks page dirty
NULL
Pdfium\PdfiumException: %s
-- transformClipPath on object inside FormXObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
-- validation
ValueError: %s
ValueError: %s
ValueError: %s
ValueError: %s
ValueError: Pdfium\PageObject::transformClipPath(): Argument #1 ($matrix) must keep the object's clip path within single-precision floats
ValueError: Pdfium\PageObject::transformClipPath(): Argument #1 ($matrix) must keep the object's clip path within single-precision floats
bool(true)
-- memory_limit
Allowed memory size of %d bytes exhausted reading the clip paths (tried to allocate %d bytes)
