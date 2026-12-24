--TEST--
TextObject::text() keeps the text of one page per document, so holding many pages does not grow PDFium's memory
--EXTENSIONS--
pdfium
--SKIPIF--
<?php
if (!is_readable('/proc/self/status')) die('skip needs /proc/self/status');
if (getenv('LD_PRELOAD') || getenv('USE_ZEND_ALLOC') === '0') die('skip memory checkers inflate the resident size');
?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;

function rss_mb(): float
{
    preg_match('/VmRSS:\s+(\d+)/', file_get_contents('/proc/self/status'), $m);
    return $m[1] / 1024;
}

$content = '';
for ($i = 0; $i < 60; $i++) {
    $content .= 'BT /F1 8 Tf 40 ' . (780 - $i * 12) . ' Td (' . str_repeat('lorem ipsum ', 7) . ") Tj ET\n";
}
$source = Document::fromString(objects_pdf($content));
$doc = Document::create();
for ($i = 0; $i < 100; $i++) {
    $doc->insertPages($source);
}
$pages = $objects = [];
foreach ($doc->pages() as $page) {
    $pages[] = $page;
    $objects[] = $page->object(0);
}
$objects[0]->text();
$before = rss_mb();
$read = 0;
foreach ($objects as $object) {
    $read += strlen($object->text()) > 0;
}
$grown = rss_mb() - $before;
var_dump(count($pages), $read);
echo $grown < 15 ? "bounded\n" : sprintf("grew by %.1f MB\n", $grown);
?>
--EXPECT--
int(100)
int(100)
bounded
