--TEST--
Bitmap::create() allocates zero-initialised tightly packed bitmaps for all four formats and enforces size limits
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/png.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;

$def = Bitmap::create(5, 3);
var_dump($def->format() === BitmapFormat::Bgra, $def->width(), $def->height(), $def->stride());

$cases = [
    [BitmapFormat::Gray, 1, 0, 1],
    [BitmapFormat::Bgr, 3, 2, 3],
    [BitmapFormat::Bgrx, 4, 2, 3],
    [BitmapFormat::Bgra, 4, 6, 3],
];

foreach ($cases as [$fmt, $bpp, $pngType, $jpegCh]) {
    $bm = Bitmap::create(5, 3, $fmt);
    $png = png_decode($bm->toPng());
    $jpeg = $bm->toJpeg(quality: 100);
    $info = getimagesizefromstring($jpeg);
    var_dump(
        $bm->format() === $fmt,
        $bm->width() === 5 && $bm->height() === 3,
        $bm->stride() === 5 * $bpp,
        $bm->pixels() === str_repeat("\0", 5 * $bpp * 3),
        $png['colorType'] === $pngType,
        $info['channels'] === $jpegCh,
    );
}

$white = Bitmap::create(4, 4, BitmapFormat::Bgra)->toJpeg(quality: 100);
$opaqueWhite = Bitmap::fromPixels(str_repeat("\xFF", 4 * 4 * 3), 4, 4, BitmapFormat::Bgr)->toJpeg(quality: 100);
var_dump($white === $opaqueWhite);

foreach ([[0, 1], [-1, 1], [1, 0], [1, -1], [65501, 1], [1, 65501], [10001, 10000]] as [$w, $h]) {
    try {
        Bitmap::create($w, $h);
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
bool(true)
int(5)
int(3)
int(20)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
Pdfium\Bitmap::create(): Argument #1 ($width) must be between 1 and 65500
Pdfium\Bitmap::create(): Argument #1 ($width) must be between 1 and 65500
Pdfium\Bitmap::create(): Argument #2 ($height) must be between 1 and 65500
Pdfium\Bitmap::create(): Argument #2 ($height) must be between 1 and 65500
Pdfium\Bitmap::create(): Argument #1 ($width) must be between 1 and 65500
Pdfium\Bitmap::create(): Argument #2 ($height) must be between 1 and 65500
Pdfium\Bitmap::create(): Argument #1 ($width) and height exceed the 100000000-pixel ceiling (10001x10000)
