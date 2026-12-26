--TEST--
A PageXObject, the page it is stamped on and both documents can be freed in any order
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PageXObject;

function parts(): array
{
    $doc = Document::fromString(annot_pdf());
    $source = Document::fromString(page_pdf(100, 100, 'BT /F1 12 Tf 10 10 Td (Source) Tj ET'));
    $sourcePage = $source->page(0);
    $x = PageXObject::fromPage($doc, $source, 0);
    $page = $doc->page(0);
    $page->stamp($x);
    return [
        'doc' => $doc,
        'source' => $source,
        'sourcePage' => $sourcePage,
        'x' => $x,
        'page' => $page,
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
            'x' => $doc2 = Document::create(),
        };
        unset($left);
        $orders++;
    }
}
echo $orders, "\n";
?>
--EXPECT--
-- freeing order
20
