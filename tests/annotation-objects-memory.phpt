--TEST--
Annotation::objects() throws MemoryException, not a fatal error, when the list would not fit under memory_limit
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$a = Pdfium\Document::fromString(appearance_pdf(str_repeat("0 0 5 5 re f\n", 50000)))->page(0)->annotation(0);
expect_oom('objects', fn() => $a->objects(), 'reading the page objects');
var_dump(count($a->objects()));
?>
--EXPECT--
objects: MemoryException
int(50000)
