--TEST--
An annotation's page objects keep their annotation, page and document open in any order of release, and throw once their page is deleted or flattened
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Color, Document, PathObject, PdfiumException, Rect};

const STAMP = '0 0 5 5 re f /Fm Do BT /F1 20 Tf 10 10 Td (Hi) Tj ET';

function stamp_pdf(): string
{
    return appearance_pdf(STAMP, 'Stamp', '/XObject << /Fm 8 0 R >> /Font << /F1 9 0 R >>', [
        form_xobject('0 0 7 7 re f', 100, 100),
        HELVETICA,
    ]);
}

/** Whether this process has the file open; $unknown where /proc cannot tell. */
function is_open(string $file, bool $unknown): bool
{
    if (!is_dir('/proc/self/fd')) {
        return $unknown;
    }
    foreach (scandir('/proc/self/fd') as $fd) {
        if (@readlink("/proc/self/fd/$fd") === $file) {
            return true;
        }
    }
    return false;
}

$take = [
    'object' => fn($a) => $a->objects()[0],
    'child' => fn($a) => $a->objects()[1]->object(0),
    'font' => fn($a) => $a->objects()[2]->font(),
];
$read = [
    'object' => fn($o) => $o->bounds()->right,
    'child' => fn($o) => $o->bounds()->right,
    'font' => fn($o) => $o->baseName(),
];

echo "released in every order\n";
$orders = [];
foreach (['doc', 'page', 'annotation'] as $first) {
    foreach (array_diff(['doc', 'page', 'annotation'], [$first]) as $second) {
        $orders[] = [$first, $second, ...array_diff(['doc', 'page', 'annotation'], [$first, $second])];
    }
}
foreach ($take as $what => $fn) {
    $seen = [];
    foreach ($orders as $order) {
        $held = ['doc' => Document::fromString(stamp_pdf())];
        $held['page'] = $held['doc']->page(0);
        $held['annotation'] = $held['page']->annotation(0);
        $o = $fn($held['annotation']);
        foreach ($order as $name) {
            unset($held[$name]);
            gc_collect_cycles();
            $seen[] = $read[$what]($o);
        }
        unset($o);
    }
    echo "$what: ", count($orders), ' orders, ', implode(',', array_unique($seen)), "\n";
}

echo "the object released first\n";
$doc = Document::fromString(stamp_pdf());
$a = $doc->page(0)->annotation(0);
foreach ($take as $fn) {
    $fn($a);
}
var_dump(count($a->objects()), $a->objects()[0]->bounds()->right);

echo "a removed object keeps the document open\n";
$file = realpath(sys_get_temp_dir()) . '/pdfium-annotation-objects-' . getmypid() . '.pdf';
file_put_contents($file, stamp_pdf());
$a = Document::fromFile($file, lazy: true)->page(0)->annotation(0);
$o = $a->objects()[0];
$a->removeObject(0);
unset($a);
gc_collect_cycles();
expect_throws('removed', PdfiumException::class, fn() => $o->bounds(), 'it was removed from its annotation');
var_dump(is_open($file, true));
unset($o);
var_dump(is_open($file, false));
unlink($file);

echo "page deleted\n";
$doc = Document::fromString(stamp_pdf());
$a = $doc->page(0)->annotation(0);
$held = array_map(fn($fn) => $fn($a), $take);
$doc->deletePage(0);
foreach ($held as $what => $o) {
    expect_throws($what, PdfiumException::class, fn() => $read[$what]($o), 'The page was deleted from its document');
}

echo "page flattened\n";
$doc = Document::fromString(stamp_pdf());
$page = $doc->page(0);
$a = $page->annotation(0);
$held = array_map(fn($fn) => $fn($a), $take);
$other = $doc->page(0)->annotation(0)->objects()[0];
$page->flatten();
$gone = 'The annotation was removed from its page';
foreach ($held as $what => $o) {
    expect_throws($what, PdfiumException::class, fn() => $read[$what]($o), $gone);
}
expect_throws('setter', PdfiumException::class, fn() => $held['object']->setFillColor(new Color(0, 0, 0)), $gone);
expect_throws('through another Page', PdfiumException::class, fn() => $other->bounds(), $gone);
expect_throws('appendObject()', PdfiumException::class, fn() => $a->appendObject(square(0, 0, new Color(0, 0, 0))), $gone);

echo "removing paths frees them\n";
$measured = is_readable('/proc/self/status') && !getenv('LD_PRELOAD') && getenv('USE_ZEND_ALLOC') !== '0';
$rss = function () use ($measured): float {
    if (!$measured) {
        return 0;
    }
    preg_match('/VmRSS:\s+(\d+)/', file_get_contents('/proc/self/status'), $m);
    return $m[1] / 1024;
};
$a = Document::fromString(nav_pdf())->page(0)->addAnnotation('Stamp', new Rect(0, 0, 200, 200));
$cycle = function () use ($a): void {
    $path = PathObject::create(0, 0);
    for ($i = 0; $i < 2000; $i++) {
        $path->lineTo($i, $i % 7);
    }
    $a->appendObject($path);
    $a->removeObject(0);
};
$cycle();
$before = $rss();
for ($i = 0, $cycles = $measured ? 500 : 20; $i < $cycles; $i++) {
    $cycle();
}
$grown = $rss() - $before;
var_dump($a->objects());
echo $grown < 5 ? "freed\n" : sprintf("grew by %.1f MB\n", $grown);

$a = Document::fromString(stamp_pdf())->page(0)->annotation(0);
$GLOBALS['kept'] = array_map(fn($fn) => $fn($a), $take);
$GLOBALS['removed'] = $a->objects()[0];
$a->removeObject(0);
echo "end\n";
?>
--EXPECT--
released in every order
object: 6 orders, 5
child: 6 orders, 7
font: 6 orders, Helvetica
the object released first
int(3)
float(5)
a removed object keeps the document open
removed: ok
bool(true)
bool(false)
page deleted
object: ok
child: ok
font: ok
page flattened
object: ok
child: ok
font: ok
setter: ok
through another Page: ok
appendObject(): ok
removing paths frees them
array(0) {
}
freed
end
