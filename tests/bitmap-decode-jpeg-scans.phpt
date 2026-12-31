--TEST--
Bitmap::fromJpegString() decodes a JPEG with 500 scans and throws FormatException for one with more
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\JPEG_SUPPORT) die('skip needs JPEG support'); ?>
--FILE--
<?php
require __DIR__ . '/jpeg.inc';

use Pdfium\Bitmap;
use Pdfium\FormatException;

echo bin2hex(Bitmap::fromJpegString(make_many_scans_jpeg(180, 500))->pixels()), "\n";
try {
    Bitmap::fromJpegString(make_many_scans_jpeg(180, 501));
    echo "decoded\n";
} catch (FormatException $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
b4
Cannot decode JPEG: more than 500 scans
