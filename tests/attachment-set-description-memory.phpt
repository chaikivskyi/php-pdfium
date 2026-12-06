--TEST--
Attachment::setDescription() throws MemoryException, not a fatal error, and changes nothing when the description would not fit under memory_limit
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(attach_pdf('(a) 6 0 R', [file_spec('a', 7, '/Desc (before)'), stream_obj('a')]));
$a = $doc->attachment(0);
$long = str_repeat('d', 12 << 20);
ini_set('memory_limit', (string) (memory_get_usage(true) + (16 << 20)));
try { $a->setDescription($long); } catch (Pdfium\MemoryException $e) { echo $e->getMessage(), "\n"; }
var_dump($a->metadata()->description);
?>
--EXPECT--
The attachment description needs more memory than memory_limit leaves
string(6) "before"
