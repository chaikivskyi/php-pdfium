--TEST--
Bitmap::toPng() throws MemoryException, not a fatal error, when the encoding would pass memory_limit
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
--INI--
memory_limit=128M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$img = Pdfium\Document::fromString(noise_pdf(1500))->page(0)->render(dpi: 72);
ini_set('memory_limit', (string) (memory_get_usage(true) + (3 << 20)));
try { $img->toPng(); echo "encoded\n"; } catch (Pdfium\MemoryException $e) { echo get_class($e), ": ", $e->getMessage(), "\n"; }
ini_set('memory_limit', '128M');
var_dump(strlen($img->toPng()) > 1 << 20);
?>
--EXPECTF--
Pdfium\MemoryException: Allowed memory size of %d bytes exhausted encoding the PNG (tried to allocate %d bytes)
bool(true)
