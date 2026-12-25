--TEST--
Making and dropping PageXObjects and form objects does not grow PHP's memory, and Page::stamp() throws MemoryException and changes nothing when the document's object table would not fit under memory_limit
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

$cycle = function (int $n) use ($doc, $source): void {
    for ($i = 0; $i < $n; $i++) {
        PageXObject::fromPage($doc, $source, 0)->toFormObject();
    }
};
$cycle(10);
$before = memory_get_usage();
$cycle(1000);
var_dump(memory_get_usage() - $before);

$x = PageXObject::fromPage($doc, $source, 0);
$stamps = [];
for ($i = 0; $i < 1986; $i++) {
    $stamps[] = $page->stamp($x);
}
echo count($stamps), ' ', $page->objectCount(), "\n";
expect_oom('stamp', fn() => $page->stamp($x), 'inserting the page object', headroom: 1 << 20);
echo $page->objectCount(), "\n";
?>
--EXPECT--
int(0)
1986 1986
stamp: MemoryException
1986
