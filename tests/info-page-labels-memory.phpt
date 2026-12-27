--TEST--
pageLabel() throws MemoryException, not a fatal error, when the label would not fit under memory_limit
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [0 << /P (' . str_repeat('a', 32 << 20) . ') >>] >>'));
ini_set('memory_limit', (string) (memory_get_usage(true) + (16 << 20)));
try { $doc->pageLabel(0); } catch (Pdfium\MemoryException $e) { echo $e->getMessage(), "\n"; }
var_dump(Pdfium\Document::fromString(nav_pdf())->pageLabel(0));
?>
--EXPECTF--
Allowed memory size of %d bytes exhausted reading the page label (tried to allocate %d bytes)
NULL
