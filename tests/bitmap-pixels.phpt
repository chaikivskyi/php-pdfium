--TEST--
Bitmap::format(), stride() and pixels() report the pixel layout and bytes for every render combination
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$page = Pdfium\Document::fromString(page_pdf(100, 100, '1 0 0 rg 10 10 30 30 re f'))->page(0);
$px = function (Pdfium\Bitmap $b, int $x, int $y, int $bpp): array {
    $off = $y * $b->stride() + $x * $bpp;
    return array_values(unpack('C*', substr($b->pixels(), $off, $bpp)));
};

$bgrx = $page->render(dpi: 72);
var_dump($bgrx->format() === Pdfium\BitmapFormat::Bgrx, $bgrx->stride(), strlen($bgrx->pixels()));
var_dump($px($bgrx, 50, 50, 4) === [255, 255, 255, 255]);
$red = $px($bgrx, 25, 75, 4);
var_dump([$red[0], $red[1], $red[2]] === [0, 0, 255]);

$bgra = $page->render(dpi: 72, transparent: true);
var_dump($bgra->format() === Pdfium\BitmapFormat::Bgra, $bgra->stride(), strlen($bgra->pixels()));
var_dump($px($bgra, 50, 50, 4) === [0, 0, 0, 0], $px($bgra, 25, 75, 4) === [0, 0, 255, 255]);

$gray = $page->render(dpi: 72, grayscale: true);
var_dump($gray->format() === Pdfium\BitmapFormat::Gray, $gray->stride(), strlen($gray->pixels()));
var_dump($px($gray, 50, 50, 1) === [255], $px($gray, 25, 75, 1) === [76]);

$tgray = $page->render(dpi: 72, transparent: true, grayscale: true);
var_dump($tgray->format() === Pdfium\BitmapFormat::Bgra, $tgray->stride(), strlen($tgray->pixels()));
var_dump($px($tgray, 50, 50, 4) === [0, 0, 0, 0], $px($tgray, 25, 75, 4) === [76, 76, 76, 255]);
?>
--EXPECT--
bool(true)
int(400)
int(40000)
bool(true)
bool(true)
bool(true)
int(400)
int(40000)
bool(true)
bool(true)
bool(true)
int(100)
int(10000)
bool(true)
bool(true)
bool(true)
int(400)
int(40000)
bool(true)
bool(true)
