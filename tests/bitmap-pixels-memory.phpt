--TEST--
Bitmap::pixels() throws MemoryException when copying the buffer would exceed memory_limit
--EXTENSIONS--
pdfium
--INI--
memory_limit=64M
--FILE--
<?php
use Pdfium\Bitmap;
use Pdfium\MemoryException;

$bm = Pdfium\Document::create()->addPage(2200, 2200)->render(dpi: 72);
var_dump($bm->width(), $bm->height());
ini_set('memory_limit', '32M');
try {
    $bm->pixels();
} catch (MemoryException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECTF--
int(2200)
int(2200)
Pdfium\MemoryException: Allowed memory size of %d bytes exhausted copying the bitmap's pixels (tried to allocate %d bytes)
