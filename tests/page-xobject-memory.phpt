--TEST--
Making and dropping PageXObjects and stamping repeatedly does not grow PHP's memory
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PageXObject;

$source = Document::fromString(page_pdf(100, 100, '0 0 10 10 re f'));
$doc = Document::create();
$page = $doc->addPage(100, 100);

$cycle = function (int $n) use ($doc, $source, $page): void {
    for ($i = 0; $i < $n; $i++) {
        $x = PageXObject::fromPage($doc, $source, 0);
        $page->stamp($x);
    }
};
$cycle(10);
$before = memory_get_usage();
$cycle(500);
var_dump(memory_get_usage() - $before);
?>
--EXPECT--
int(0)
