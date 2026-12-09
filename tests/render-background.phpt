--TEST--
Page::render() custom background, translucent background alpha, and FPDF_GRAYSCALE
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$page = Pdfium\Document::fromString(page_pdf(40, 40, '0 0 1 rg 0 0 20 20 re f'))->page(0);

$redBg = $page->render(dpi: 72, transparent: true, background: new Pdfium\Color(255, 0, 0));
var_dump($redBg->format() === Pdfium\BitmapFormat::Bgrx);
$redPng = png_decode($redBg->toPng());
var_dump($redPng['colorType'], png_pixel($redPng, 30, 10), png_pixel($redPng, 10, 30));

$alphaBg = $page->render(dpi: 72, background: new Pdfium\Color(10, 20, 30, 128));
var_dump($alphaBg->format() === Pdfium\BitmapFormat::Bgra);
$alphaPng = png_decode($alphaBg->toPng());
var_dump($alphaPng['colorType'], png_pixel($alphaPng, 30, 10), png_pixel($alphaPng, 10, 30));

$gray = $page->render(dpi: 72, grayscale: true);
var_dump($gray->format() === Pdfium\BitmapFormat::Gray);
$grayPng = png_decode($gray->toPng());
var_dump($grayPng['colorType'], png_pixel($grayPng, 10, 30), png_pixel($grayPng, 30, 10));

$grayColorBg = $page->render(dpi: 72, grayscale: true, transparent: true, background: new Pdfium\Color(255, 0, 0));
var_dump($grayColorBg->format() === Pdfium\BitmapFormat::Gray);
$grayColorPng = png_decode($grayColorBg->toPng());
var_dump($grayColorPng['colorType'], png_pixel($grayColorPng, 30, 10), png_pixel($grayColorPng, 10, 30));

$grayAlphaBg = $page->render(dpi: 72, grayscale: true, background: new Pdfium\Color(255, 0, 0, 128));
var_dump($grayAlphaBg->format() === Pdfium\BitmapFormat::Bgra);
$grayAlphaPng = png_decode($grayAlphaBg->toPng());
$bgPx = png_pixel($grayAlphaPng, 30, 10);
$fgPx = png_pixel($grayAlphaPng, 10, 30);
var_dump(
    $grayAlphaPng['colorType'],
    $bgPx[0] === $bgPx[1] && $bgPx[1] === $bgPx[2] && $bgPx[3] === 128,
    $fgPx === [28, 28, 28, 255]
);

$unset = (new ReflectionClass(Pdfium\Color::class))->newInstanceWithoutConstructor();
$oob = unserialize('O:12:"Pdfium\Color":4:{s:3:"red";i:300;s:5:"green";i:0;s:4:"blue";i:0;s:5:"alpha";i:255;}');
foreach ([$unset, $oob] as $badBg) {
    try {
        $page->render(dpi: 72, background: $badBg);
        echo "unexpected\n";
    } catch (ValueError $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
bool(true)
int(2)
array(3) {
  [0]=>
  int(255)
  [1]=>
  int(0)
  [2]=>
  int(0)
}
array(3) {
  [0]=>
  int(0)
  [1]=>
  int(0)
  [2]=>
  int(255)
}
bool(true)
int(6)
array(4) {
  [0]=>
  int(10)
  [1]=>
  int(20)
  [2]=>
  int(30)
  [3]=>
  int(128)
}
array(4) {
  [0]=>
  int(0)
  [1]=>
  int(0)
  [2]=>
  int(255)
  [3]=>
  int(255)
}
bool(true)
int(0)
array(1) {
  [0]=>
  int(28)
}
array(1) {
  [0]=>
  int(255)
}
bool(true)
int(0)
array(1) {
  [0]=>
  int(76)
}
array(1) {
  [0]=>
  int(28)
}
bool(true)
int(6)
bool(true)
bool(true)
ValueError: Pdfium\Page::render(): Argument #7 ($background) must have every component set
ValueError: Pdfium\Page::render(): Argument #7 ($background) must have components between 0 and 255
