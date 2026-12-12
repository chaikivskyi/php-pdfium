--TEST--
Bitmap::create() and fromPixels() enforce memory_limit with MemoryException
--EXTENSIONS--
pdfium
--INI--
memory_limit=32M
--FILE--
<?php
use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\MemoryException;

try {
    Bitmap::create(5000, 5000, BitmapFormat::Bgra);
} catch (MemoryException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}

$buf = str_repeat("\0", 4500 * 1024 * 4);
try {
    Bitmap::fromPixels($buf, 4500, 1024, BitmapFormat::Bgra);
} catch (MemoryException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
Pdfium\MemoryException: The bitmap needs more memory than memory_limit leaves
Pdfium\MemoryException: The bitmap needs more memory than memory_limit leaves
