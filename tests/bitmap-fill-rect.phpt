--TEST--
Bitmap::fillRect() replaces pixels across all four formats, clips safely, preserves stride padding, and rejects invalid colours
--EXTENSIONS--
pdfium
--FILE--
<?php
use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Color;

$px = function (Bitmap $b, int $x, int $y, int $bpp): array {
    $off = $y * $b->stride() + $x * $bpp;
    return array_values(unpack('C*', substr($b->pixels(), $off, $bpp)));
};

$c = new Color(17, 34, 51, 128);

$g = Bitmap::create(4, 4, BitmapFormat::Gray);
$g->fillRect($c, 1, 1, 2, 2);
var_dump($px($g, 0, 0, 1) === [0], $px($g, 1, 1, 1) === [31], $px($g, 2, 2, 1) === [31], $px($g, 3, 3, 1) === [0]);

$bgr = Bitmap::create(4, 4, BitmapFormat::Bgr);
$bgr->fillRect($c, 1, 1, 2, 2);
var_dump($px($bgr, 0, 0, 3) === [0, 0, 0], $px($bgr, 1, 1, 3) === [51, 34, 17], $px($bgr, 3, 3, 3) === [0, 0, 0]);

$bgrx = Bitmap::create(4, 4, BitmapFormat::Bgrx);
$bgrx->fillRect($c, 1, 1, 2, 2);
var_dump($px($bgrx, 0, 0, 4) === [0, 0, 0, 0], $px($bgrx, 1, 1, 4) === [51, 34, 17, 255], $px($bgrx, 3, 3, 4) === [0, 0, 0, 0]);

$bgra = Bitmap::create(4, 4, BitmapFormat::Bgra);
$bgra->fillRect(new Color(255, 0, 0, 255), 0, 0, 4, 4);
$bgra->fillRect($c, 1, 1, 2, 2);
var_dump($px($bgra, 0, 0, 4) === [0, 0, 255, 255], $px($bgra, 1, 1, 4) === [51, 34, 17, 128], $px($bgra, 3, 3, 4) === [0, 0, 255, 255]);

$clip = Bitmap::create(4, 4, BitmapFormat::Gray);
$clip->fillRect(new Color(255, 255, 255), -2, -1, 4, 3);
var_dump($px($clip, 0, 0, 1) === [255], $px($clip, 1, 1, 1) === [255], $px($clip, 2, 0, 1) === [0], $px($clip, 0, 2, 1) === [0]);
$clip->fillRect(new Color(100, 100, 100), 2, 2, 10, 10);
var_dump($px($clip, 2, 2, 1) === [100], $px($clip, 3, 3, 1) === [100], $px($clip, 1, 2, 1) === [0]);

$before = $clip->pixels();
$clip->fillRect(new Color(50, 50, 50), 4, 0, 2, 2);
$clip->fillRect(new Color(50, 50, 50), -10, 0, 5, 2);
$clip->fillRect(new Color(50, 50, 50), 0, 0, 0, 2);
$clip->fillRect(new Color(50, 50, 50), 0, 0, 2, -3);
$clip->fillRect(new Color(50, 50, 50), PHP_INT_MAX, 0, 10, 10);
$clip->fillRect(new Color(50, 50, 50), PHP_INT_MIN, PHP_INT_MIN, PHP_INT_MAX, PHP_INT_MAX);
var_dump($clip->pixels() === $before);

$clip->fillRect(new Color(77, 77, 77), -10, -10, PHP_INT_MAX, PHP_INT_MAX);
var_dump($clip->pixels() === str_repeat(chr(77), 16));

$pad = "\xAA\xBB\xCC";
$padded = Bitmap::fromPixels(str_repeat("\0", 9) . $pad . str_repeat("\0", 9) . $pad, 3, 2, BitmapFormat::Bgr, 12);
$padded->fillRect($c, 0, 0, 3, 2);
$raw = $padded->pixels();
$row = str_repeat(chr(51) . chr(34) . chr(17), 3) . $pad;
var_dump($raw === $row . $row);

$unset = (new ReflectionClass(Color::class))->newInstanceWithoutConstructor();
try {
    $g->fillRect($unset, 0, 0, 1, 1);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}

$bad = unserialize('O:12:"Pdfium\Color":4:{s:3:"red";i:300;s:5:"green";i:0;s:4:"blue";i:0;s:5:"alpha";i:255;}');
try {
    $g->fillRect($bad, 0, 0, 1, 1);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}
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
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
Pdfium\Bitmap::fillRect(): Argument #1 ($color) must have every component set
Pdfium\Bitmap::fillRect(): Argument #1 ($color) must have components between 0 and 255
