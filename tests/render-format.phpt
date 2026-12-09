--TEST--
Page::render() explicit BitmapFormat across Gray, Bgr, Bgrx, Bgra with grayscale and translucent background
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$page = Pdfium\Document::fromString(page_pdf(40, 40, '0 0 1 rg 10 10 20 20 re f'))->page(0);
$pxAt = function (Pdfium\Bitmap $bm, int $x, int $y): array {
    $bpp = intdiv($bm->stride(), $bm->width());
    $off = $y * $bm->stride() + $x * $bpp;
    return array_values(unpack('C*', substr($bm->pixels(), $off, $bpp)));
};

$default = $page->render(dpi: 72);
$bgr = $page->render(dpi: 72, format: Pdfium\BitmapFormat::Bgr);
var_dump(
    $bgr->format() === Pdfium\BitmapFormat::Bgr,
    $bgr->stride() === 120,
    strlen($bgr->pixels()) === 4800,
    $pxAt($bgr, 20, 20) === [255, 0, 0],
    $bgr->toPng() === $default->toPng(),
);

$bgrxTrans = $page->render(dpi: 72, transparent: true, format: Pdfium\BitmapFormat::Bgrx);
$bgrxAlpha = $page->render(dpi: 72, background: new Pdfium\Color(10, 20, 30, 128), format: Pdfium\BitmapFormat::Bgrx);
var_dump(
    $bgrxTrans->format() === Pdfium\BitmapFormat::Bgrx,
    $bgrxTrans->stride() === 160,
    $pxAt($bgrxTrans, 5, 5) === [0, 0, 0, 255],
    $bgrxAlpha->format() === Pdfium\BitmapFormat::Bgrx,
    $bgrxAlpha->stride() === 160,
    $pxAt($bgrxAlpha, 5, 5) === [30, 20, 10, 255],
);

$bgra = $page->render(dpi: 72, format: Pdfium\BitmapFormat::Bgra);
var_dump(
    $bgra->format() === Pdfium\BitmapFormat::Bgra,
    $bgra->stride() === 160,
    $pxAt($bgra, 5, 5) === [255, 255, 255, 255],
);

$grayColor = $page->render(dpi: 72, grayscale: false, format: Pdfium\BitmapFormat::Gray);
$grayPdfium = $page->render(dpi: 72, grayscale: true, format: Pdfium\BitmapFormat::Gray);
var_dump(
    $grayColor->format() === Pdfium\BitmapFormat::Gray,
    $grayColor->stride() === 40,
    $pxAt($grayColor, 20, 20) === [29],
    $pxAt($grayPdfium, 20, 20) === [28],
);

$bgrGray = $page->render(dpi: 72, grayscale: true, background: new Pdfium\Color(255, 0, 0), format: Pdfium\BitmapFormat::Bgr);
$bgrxGray = $page->render(dpi: 72, grayscale: true, background: new Pdfium\Color(255, 0, 0), format: Pdfium\BitmapFormat::Bgrx);
var_dump(
    $pxAt($bgrGray, 20, 20) === [28, 28, 28],
    $pxAt($bgrGray, 5, 5) === [76, 76, 76],
    $pxAt($bgrxGray, 20, 20) === [28, 28, 28, 255],
    $pxAt($bgrxGray, 5, 5) === [76, 76, 76, 255],
);

$scheme = new Pdfium\ColorScheme(
    new Pdfium\Color(10, 20, 30),
    new Pdfium\Color(40, 50, 60),
    new Pdfium\Color(70, 80, 90),
    new Pdfium\Color(100, 110, 120),
);
$bgrScheme = $page->render(dpi: 72, colorScheme: $scheme, format: Pdfium\BitmapFormat::Bgr);
var_dump($bgrScheme->format() === Pdfium\BitmapFormat::Bgr, $pxAt($bgrScheme, 20, 20) === [30, 20, 10]);

$formPage = Pdfium\Document::fromFile(__DIR__ . '/fixtures/form.pdf')->page(0);
$bgrForm = $formPage->render(dpi: 72, forms: true, format: Pdfium\BitmapFormat::Bgr);
$bgrxForm = $formPage->render(dpi: 72, forms: true);
var_dump(
    $bgrForm->format() === Pdfium\BitmapFormat::Bgr,
    $bgrForm->stride() === $bgrForm->width() * 3,
    $bgrForm->toPng() === $bgrxForm->toPng(),
);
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
bool(true)
bool(true)
bool(true)
bool(true)
