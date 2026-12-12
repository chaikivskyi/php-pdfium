--TEST--
Page::render() explicit BitmapFormat across Gray, Bgr, Bgrx, Bgra with grayscale and translucent background
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$page = Pdfium\Document::fromString(page_pdf(40, 40, '0 0 1 rg 10 10 20 20 re f'))->page(0);

$default = $page->render(dpi: 72);
$bgr = $page->render(dpi: 72, format: Pdfium\BitmapFormat::Bgr);
var_dump(
    $bgr->format() === Pdfium\BitmapFormat::Bgr,
    $bgr->stride() === 120,
    strlen($bgr->pixels()) === 4800,
    bitmap_pixel($bgr, 20, 20) === [255, 0, 0],
    $bgr->toPng() === $default->toPng(),
);

$bgrxAlpha = $page->render(dpi: 72, background: new Pdfium\Color(10, 20, 30, 128), format: Pdfium\BitmapFormat::Bgrx);
var_dump(
    $bgrxAlpha->format() === Pdfium\BitmapFormat::Bgrx,
    $bgrxAlpha->stride() === 160,
    bitmap_pixel($bgrxAlpha, 5, 5) === [30, 20, 10, 255],
);

try { $page->render(dpi: 72, transparent: true, format: Pdfium\BitmapFormat::Bgrx); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
try { $page->render(dpi: 72, transparent: true, format: Pdfium\BitmapFormat::Gray); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
try { $page->renderWithMatrix(Pdfium\Matrix::identity(), 40, 40, transparent: true, format: Pdfium\BitmapFormat::Bgr); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
$ok = $page->render(dpi: 72, transparent: true, format: Pdfium\BitmapFormat::Bgra);
var_dump($ok->format() === Pdfium\BitmapFormat::Bgra, bitmap_pixel($ok, 5, 5) === [0, 0, 0, 0]);

$bgra = $page->render(dpi: 72, format: Pdfium\BitmapFormat::Bgra);
var_dump(
    $bgra->format() === Pdfium\BitmapFormat::Bgra,
    $bgra->stride() === 160,
    bitmap_pixel($bgra, 5, 5) === [255, 255, 255, 255],
);

$grayColor = $page->render(dpi: 72, grayscale: false, format: Pdfium\BitmapFormat::Gray);
$grayPdfium = $page->render(dpi: 72, grayscale: true, format: Pdfium\BitmapFormat::Gray);
var_dump(
    $grayColor->format() === Pdfium\BitmapFormat::Gray,
    $grayColor->stride() === 40,
    bitmap_pixel($grayColor, 20, 20) === [29],
    bitmap_pixel($grayPdfium, 20, 20) === [28],
);

$bgrGray = $page->render(dpi: 72, grayscale: true, background: new Pdfium\Color(255, 0, 0), format: Pdfium\BitmapFormat::Bgr);
$bgrxGray = $page->render(dpi: 72, grayscale: true, background: new Pdfium\Color(255, 0, 0), format: Pdfium\BitmapFormat::Bgrx);
$bgraGray = $page->render(dpi: 72, grayscale: true, background: new Pdfium\Color(255, 0, 0), format: Pdfium\BitmapFormat::Bgra);
var_dump(
    bitmap_pixel($bgrGray, 20, 20) === [28, 28, 28],
    bitmap_pixel($bgrGray, 5, 5) === [76, 76, 76],
    bitmap_pixel($bgrxGray, 20, 20) === [28, 28, 28, 255],
    bitmap_pixel($bgrxGray, 5, 5) === [76, 76, 76, 255],
    $bgraGray->format() === Pdfium\BitmapFormat::Bgra,
    bitmap_pixel($bgraGray, 20, 20) === [28, 28, 28, 255],
    bitmap_pixel($bgraGray, 5, 5) === [76, 76, 76, 255],
);

$scheme = new Pdfium\ColorScheme(
    new Pdfium\Color(10, 20, 30),
    new Pdfium\Color(40, 50, 60),
    new Pdfium\Color(70, 80, 90),
    new Pdfium\Color(100, 110, 120),
);
$bgrScheme = $page->render(dpi: 72, colorScheme: $scheme, format: Pdfium\BitmapFormat::Bgr);
var_dump($bgrScheme->format() === Pdfium\BitmapFormat::Bgr, bitmap_pixel($bgrScheme, 20, 20) === [30, 20, 10]);

$oddPage = Pdfium\Document::fromString(page_pdf(41, 40, '0 0 1 rg 10 10 20 20 re f'))->page(0);
$oddBgr = $oddPage->render(dpi: 72, format: Pdfium\BitmapFormat::Bgr);
$oddBgrx = $oddPage->render(dpi: 72);
var_dump(
    $oddBgr->width() === 41,
    $oddBgr->stride() === 123,
    strlen($oddBgr->pixels()) === 4920,
    bitmap_pixel($oddBgr, 20, 20) === [255, 0, 0],
    bitmap_pixel($oddBgr, 40, 5) === [255, 255, 255],
    $oddBgr->toPng() === $oddBgrx->toPng(),
);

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
Pdfium\Page::render(): Argument #17 ($format) cannot keep transparency in Bgrx; use BitmapFormat::Bgra or leave $format out
Pdfium\Page::render(): Argument #17 ($format) cannot keep transparency in Gray; use BitmapFormat::Bgra or leave $format out
Pdfium\Page::renderWithMatrix(): Argument #14 ($format) cannot keep transparency in Bgr; use BitmapFormat::Bgra or leave $format out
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
