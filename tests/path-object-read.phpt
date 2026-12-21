--TEST--
PathObject::segments(), fillMode(), isStroked(), PathSegment, PathSegmentType and FillMode
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\FillMode;
use Pdfium\MemoryException;
use Pdfium\PathSegment;
use Pdfium\PathSegmentType;

echo 'FillMode: ', implode(', ', array_map(fn($c) => $c->name, FillMode::cases())), "\n";
echo 'PathSegmentType: ', implode(', ', array_map(fn($c) => $c->name, PathSegmentType::cases())), "\n";
echo_outcome(fn() => new PathSegment());

$content = <<<'PDF'
10 20 m 30 40 l 50 20 l h f
0 0 m 10 20 30 40 50 60 c S
0 0 m 10 20 30 40 50 60 c h B*
1 2 3 4 re 10 20 30 40 re f
q 2 0 0 3 100 200 cm 10 20 m 30 40 l 30 20 l h f Q
/Fm1 Do
0 0 m 10 20 30 40 v S
0 0 m 10 20 30 40 y S
PDF;
$pdf = objects_pdf($content, ['Fm1' => ['5 6 m 15 26 l h B', '']]);
$page = Document::fromString($pdf)->page(0);

echo "--- triangle ---\n";
dump_path($page->object(0));

echo "--- bezier ---\n";
dump_path($page->object(1));

echo "--- closed bezier ---\n";
dump_path($page->object(2));

echo "--- two rects ---\n";
dump_path($page->object(3));

echo "--- local coords ---\n";
$local = $page->object(4);
$segs = $local->segments();
$m = $local->matrix();
$b = $local->bounds();
$p0 = $m->apply($segs[0]->point);
$p1 = $m->apply($segs[1]->point);
printf("local: %s -> %s\n", fmt_pt($segs[0]->point), fmt_pt($segs[1]->point));
var_dump(
    $p0->x === $b->left && $p0->y === $b->bottom,
    $p1->x === $b->right && $p1->y === $b->top,
);

echo "--- form path ---\n";
dump_path($page->object(5)->object(0));

echo "--- v and y ---\n";
dump_path($page->object(6));
dump_path($page->object(7));

echo "--- operators ---\n";
foreach (['f', 'f*', 'S', 'B', 'B*', 'n'] as $op) {
    $opPage = Document::fromString(objects_pdf("0 0 10 10 re $op"))->page(0);
    if ($opPage->objectCount() === 0) {
        echo "$op: dropped\n";
    } else {
        $obj = $opPage->object(0);
        echo "$op: ", $obj->fillMode()->name, ' ', $obj->isStroked() ? 'true' : 'false', "\n";
    }
}

echo "--- truncated curves ---\n";
foreach (['0 0 m 10 20 c S', '0 0 m 10 20 v S', '0 0 m 10 20 y S'] as $stream) {
    $tPage = Document::fromString(objects_pdf($stream))->page(0);
    echo "$stream -> count=", $tPage->objectCount();
    if ($tPage->objectCount() > 0) {
        $ok = true;
        foreach ($tPage->object(0)->segments() as $s) {
            $ok = $ok && $s->type instanceof PathSegmentType;
        }
        echo ' valid=', $ok ? 'true' : 'false';
    }
    echo "\n";
}

echo "--- memory_limit ---\n";
$big = Document::fromString(objects_pdf('0 0 m ' . str_repeat('1 1 l ', 200000) . 'S'))->page(0)->object(0);
gc_mem_caches();
ini_set('memory_limit', (string) (memory_get_usage(true) + (8 << 20)));
try {
    $big->segments();
    echo "did not throw\n";
} catch (MemoryException $e) {
    echo $e->getMessage(), "\n";
} finally {
    ini_set('memory_limit', '256M');
}
?>
--EXPECTF--
FillMode: None, Alternate, Winding
PathSegmentType: MoveTo, LineTo, BezierTo, Unknown
Error: Call to private Pdfium\PathSegment::__construct() from global scope
--- triangle ---
mode=Winding stroked=false
  MoveTo (10,20) c1=null c2=null closes=false
  LineTo (30,40) c1=null c2=null closes=false
  LineTo (50,20) c1=null c2=null closes=false
  LineTo (10,20) c1=null c2=null closes=true
--- bezier ---
mode=None stroked=true
  MoveTo (0,0) c1=null c2=null closes=false
  BezierTo (50,60) c1=(10,20) c2=(30,40) closes=false
--- closed bezier ---
mode=Alternate stroked=true
  MoveTo (0,0) c1=null c2=null closes=false
  BezierTo (50,60) c1=(10,20) c2=(30,40) closes=false
  LineTo (0,0) c1=null c2=null closes=true
--- two rects ---
mode=Winding stroked=false
  MoveTo (1,2) c1=null c2=null closes=false
  LineTo (4,2) c1=null c2=null closes=false
  LineTo (4,6) c1=null c2=null closes=false
  LineTo (1,6) c1=null c2=null closes=false
  LineTo (1,2) c1=null c2=null closes=true
  MoveTo (10,20) c1=null c2=null closes=false
  LineTo (40,20) c1=null c2=null closes=false
  LineTo (40,60) c1=null c2=null closes=false
  LineTo (10,60) c1=null c2=null closes=false
  LineTo (10,20) c1=null c2=null closes=true
--- local coords ---
local: (10,20) -> (30,40)
bool(true)
bool(true)
--- form path ---
mode=Winding stroked=true
  MoveTo (5,6) c1=null c2=null closes=false
  LineTo (15,26) c1=null c2=null closes=false
  LineTo (5,6) c1=null c2=null closes=true
--- v and y ---
mode=None stroked=true
  MoveTo (0,0) c1=null c2=null closes=false
  BezierTo (30,40) c1=(0,0) c2=(10,20) closes=false
mode=None stroked=true
  MoveTo (0,0) c1=null c2=null closes=false
  BezierTo (30,40) c1=(10,20) c2=(30,40) closes=false
--- operators ---
f: Winding false
f*: Alternate false
S: None true
B: Winding true
B*: Alternate true
n: dropped
--- truncated curves ---
0 0 m 10 20 c S -> count=1 valid=true
0 0 m 10 20 v S -> count=1 valid=true
0 0 m 10 20 y S -> count=1 valid=true
--- memory_limit ---
Allowed memory size of %d bytes exhausted reading the path segments (tried to allocate %d bytes)
