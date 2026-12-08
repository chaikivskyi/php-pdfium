--TEST--
Bitmap::fromPixels() round-trips every format, preserves custom stride padding, and validates dimensions, stride and length
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;

$page = Pdfium\Document::fromString(page_pdf(40, 30, '1 0 0 rg 5 5 20 15 re f'))->page(0);
$bgrRaw = pack('C*',
    10, 20, 30,   40, 50, 60,   70, 80, 90,
    100, 110, 120, 130, 140, 150, 160, 170, 180
);
$samples = [
    $page->render(dpi: 72),
    $page->render(dpi: 72, transparent: true),
    $page->render(dpi: 72, grayscale: true),
    Bitmap::fromPixels($bgrRaw, 3, 2, BitmapFormat::Bgr),
];

foreach ($samples as $b) {
    $copy = Bitmap::fromPixels($b->pixels(), $b->width(), $b->height(), $b->format(), $b->stride());
    var_dump($copy->format() === $b->format(), $copy->stride() === $b->stride(), $copy->pixels() === $b->pixels(), $copy->toPng() === $b->toPng());
}

$bgrPng = png_decode($samples[3]->toPng());
var_dump($bgrPng['colorType'], png_pixel($bgrPng, 0, 0), png_pixel($bgrPng, 2, 1));

$pad = "\xAA\xBB\xCC";
$paddedBgr = substr($bgrRaw, 0, 9) . $pad . substr($bgrRaw, 9, 9) . $pad;
$pb = Bitmap::fromPixels($paddedBgr, 3, 2, BitmapFormat::Bgr, 12);
var_dump($pb->stride() === 12, $pb->pixels() === $paddedBgr, $pb->toPng() === $samples[3]->toPng(), $pb->toJpeg(quality: 100) === $samples[3]->toJpeg(quality: 100));

$paddedGray = "\x10\x20\x30\xDE\xAD\xBE\xEF\xFF" . "\x40\x50\x60\x11\x22\x33\x44\x55";
$tightGray = Bitmap::fromPixels("\x10\x20\x30\x40\x50\x60", 3, 2, BitmapFormat::Gray, null);
$pg = Bitmap::fromPixels($paddedGray, 3, 2, BitmapFormat::Gray, 8);
$pgPng = png_decode($pg->toPng());
var_dump($tightGray->stride() === 3, $pg->stride() === 8, $pg->pixels() === $paddedGray, $pgPng['colorType'] === 0, png_pixel($pgPng, 0, 0) === [0x10], png_pixel($pgPng, 2, 1) === [0x60], $pg->toJpeg(quality: 100) === $tightGray->toJpeg(quality: 100));

$pad4 = "\xDE\xAD\xBE\xEF";
$tightRow4 = pack('C*', 10, 20, 30, 128, 40, 50, 60, 255);
$row4 = $tightRow4 . $pad4;
foreach ([[BitmapFormat::Bgrx, 2], [BitmapFormat::Bgra, 6]] as [$fmt, $pngType]) {
    $t4 = Bitmap::fromPixels($tightRow4 . $tightRow4, 2, 2, $fmt, null);
    $p4 = Bitmap::fromPixels($row4 . $row4, 2, 2, $fmt, 12);
    $d4 = png_decode($p4->toPng());
    var_dump($p4->stride() === 12, $p4->pixels() === $row4 . $row4, $d4['colorType'] === $pngType, png_pixel($d4, 0, 0)[0] === 30, $p4->toJpeg(quality: 100) === $t4->toJpeg(quality: 100));
}

try {
    Bitmap::fromPixels('', 10000, 10000, BitmapFormat::Gray);
} catch (ValueError $e) {
    var_dump(str_contains($e->getMessage(), 'must be 100000000 bytes'));
}
try {
    Bitmap::fromPixels('', 10001, 10000, BitmapFormat::Gray);
} catch (ValueError $e) {
    var_dump(str_contains($e->getMessage(), '100000000-pixel ceiling'));
}

$invalid = [
    fn() => Bitmap::fromPixels('', 0, 1, BitmapFormat::Gray),
    fn() => Bitmap::fromPixels('', 1, 0, BitmapFormat::Gray),
    fn() => Bitmap::fromPixels('', 65501, 1, BitmapFormat::Gray),
    fn() => Bitmap::fromPixels('', 1, 65501, BitmapFormat::Gray),
    fn() => Bitmap::fromPixels('', 20000, 10000, BitmapFormat::Gray),
    fn() => Bitmap::fromPixels(str_repeat("\0", 9), 3, 2, BitmapFormat::Bgr, 0),
    fn() => Bitmap::fromPixels(str_repeat("\0", 9), 3, 2, BitmapFormat::Bgr, -4),
    fn() => Bitmap::fromPixels(str_repeat("\0", 16), 3, 2, BitmapFormat::Bgr, 8),
    fn() => Bitmap::fromPixels(substr($bgrRaw, 0, 17), 3, 2, BitmapFormat::Bgr),
    fn() => Bitmap::fromPixels($bgrRaw . "\0", 3, 2, BitmapFormat::Bgr),
];

foreach ($invalid as $fn) {
    try {
        $fn();
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}

$strideCapOk = true;
if (PHP_INT_SIZE >= 8) {
    $strideCapOk = false;
    try {
        Bitmap::fromPixels('', 1, 1, BitmapFormat::Gray, 2147483648);
    } catch (ValueError $e) {
        $strideCapOk = str_contains($e->getMessage(), 'Argument #5 ($stride)');
    }
}
var_dump($strideCapOk);
?>
--EXPECT--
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
int(2)
array(3) {
  [0]=>
  int(30)
  [1]=>
  int(20)
  [2]=>
  int(10)
}
array(3) {
  [0]=>
  int(180)
  [1]=>
  int(170)
  [2]=>
  int(160)
}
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
Pdfium\Bitmap::fromPixels(): Argument #2 ($width) must be between 1 and 65500
Pdfium\Bitmap::fromPixels(): Argument #3 ($height) must be between 1 and 65500
Pdfium\Bitmap::fromPixels(): Argument #2 ($width) must be between 1 and 65500
Pdfium\Bitmap::fromPixels(): Argument #3 ($height) must be between 1 and 65500
Pdfium\Bitmap::fromPixels(): Argument #2 ($width) and height exceed the 100000000-pixel ceiling (20000x10000)
Pdfium\Bitmap::fromPixels(): Argument #5 ($stride) must be between 9 and 2147483647
Pdfium\Bitmap::fromPixels(): Argument #5 ($stride) must be between 9 and 2147483647
Pdfium\Bitmap::fromPixels(): Argument #5 ($stride) must be between 9 and 2147483647
Pdfium\Bitmap::fromPixels(): Argument #1 ($pixels) must be 18 bytes (9 * 2), got 17
Pdfium\Bitmap::fromPixels(): Argument #1 ($pixels) must be 18 bytes (9 * 2), got 19
bool(true)
