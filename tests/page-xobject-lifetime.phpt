--TEST--
A PageXObject, its form objects, the page they are stamped on and the documents can be freed in any order, and form objects on a page that was deleted, clipped, transformed or flattened throw
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Matrix;
use Pdfium\PageXObject;
use Pdfium\Rect;

function parts(): array
{
    $doc = Document::fromString(annot_pdf());
    $source = Document::fromString(page_pdf(100, 100, 'BT /F1 12 Tf 10 10 Td (Source) Tj ET'));
    $sourcePage = $source->page(0);
    $x = PageXObject::fromPage($doc, $source, 0);
    $page = $doc->page(0);
    return [
        'doc' => $doc,
        'source' => $source,
        'sourcePage' => $sourcePage,
        'x' => $x,
        'page' => $page,
        'stamp' => $page->stamp($x),
        'detached' => $x->toFormObject(),
    ];
}

echo "-- freeing order\n";
$names = array_keys(parts());
$orders = 0;
foreach ($names as $first) {
    foreach ($names as $last) {
        if ($first === $last) {
            continue;
        }
        $parts = parts();
        unset($parts[$first]);
        foreach ($names as $name) {
            if ($name !== $last) {
                unset($parts[$name]);
            }
        }
        $left = $parts[$last];
        unset($parts);
        gc_collect_cycles();
        match ($last) {
            'doc', 'source' => $left->pageCount(),
            'sourcePage', 'page' => $left->text(),
            'x' => $left->toFormObject()->objectCount(),
            'stamp', 'detached' => $left->object(0)->fontSize(),
        };
        unset($left);
        $orders++;
    }
}
echo $orders, "\n";

echo "-- a stamp outlives its PageXObject and both documents\n";
$parts = parts();
$stamp = $parts['stamp'];
$detached = $parts['detached'];
unset($parts);
echo $stamp->object(0)->text(), ' ', $detached->object(0)->fontSize(), "\n";

echo "-- pages that change\n";
foreach ([
    'deleted' => fn($p) => $p['doc']->deletePage(0),
    'clipped' => fn($p) => $p['page']->clip(new Rect(0, 0, 50, 50)),
    'transformed' => fn($p) => $p['page']->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0)),
    'flattened' => fn($p) => $p['page']->flatten(),
] as $label => $change) {
    $parts = parts();
    $child = $parts['stamp']->object(0);
    $change($parts);
    assert_all_throw($label, [
        'bounds' => fn() => $parts['stamp']->bounds(),
        'objects' => fn() => $parts['stamp']->objects(),
        'child' => fn() => $child->text(),
    ]);
    echo $parts['x']->toFormObject()->object(0)->fontSize(), "\n";
}

echo "-- a removed stamp goes back\n";
$parts = parts();
$parts['stamp']->remove();
$parts['page']->insertObject($parts['stamp']);
echo trim(reopen($parts['doc'])->page(0)->text()), "\n";
?>
--EXPECT--
-- freeing order
42
-- a stamp outlives its PageXObject and both documents
Source 12
-- pages that change
deleted: The page was deleted from its document
12
clipped: The page object is gone: its page was clipped; list the objects again
12
transformed: The page object is gone: its page was transformed; list the objects again
12
flattened: The page object is gone: its page was flattened; list the objects again
12
-- a removed stamp goes back
Source
