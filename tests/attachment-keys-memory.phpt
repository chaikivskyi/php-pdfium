--TEST--
Attachment::stringValue() and setStringValue() throw MemoryException, not a fatal error, when a value would not fit under memory_limit
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(attach_pdf('(a) 6 0 R (b) 8 0 R', [
    file_spec('a', 7),
    stream_obj('a', '/Params << /Big (' . str_repeat('B', 12 << 20) . ') >> '),
    file_spec('b', 9),
    stream_obj('b', '/Params << /ModDate (D:20260101000000) >> '),
]));
[$a, $b] = $doc->attachments();
$long = str_repeat('x', 12 << 20);
ini_set('memory_limit', (string) (memory_get_usage(true) + (16 << 20)));
try { $a->stringValue('Big'); } catch (Pdfium\MemoryException $e) { echo $e->getMessage(), "\n"; }
var_dump($b->stringValue('ModDate'));
try { $b->setStringValue('K', $long); } catch (Pdfium\MemoryException $e) { echo $e->getMessage(), "\n"; }
var_dump($b->hasKey('K'));
?>
--EXPECT--
The attachment value needs more memory than memory_limit leaves
string(16) "D:20260101000000"
The attachment value needs more memory than memory_limit leaves
bool(false)
