--TEST--
Page::render() target, smoothText, smoothImages, smoothPaths, forceHalftone and limitImageCache
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$targetPdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Contents 4 0 R /Annots [5 0 R 6 0 R] >>',
    stream_obj(''),
    '<< /Type /Annot /Subtype /Square /Rect [10 10 40 40] /F 0 /AP << /N 7 0 R >> >>',
    '<< /Type /Annot /Subtype /Square /Rect [60 10 90 40] /F 36 /AP << /N 8 0 R >> >>',
    form_xobject('0 g 0 0 30 30 re f', 30, 30),
    form_xobject('0 g 0 0 30 30 re f', 30, 30),
]);
$targetPage = Pdfium\Document::fromString($targetPdf)->page(0);

$screen = png_decode($targetPage->render(dpi: 72, target: Pdfium\RenderTarget::Screen)->toPng());
$print = png_decode($targetPage->render(dpi: 72, target: Pdfium\RenderTarget::Print)->toPng());
var_dump(
    png_pixel($screen, 25, 75) === [0, 0, 0],
    png_pixel($screen, 75, 75) === [255, 255, 255],
    png_pixel($print, 25, 75) === [255, 255, 255],
    png_pixel($print, 75, 75) === [0, 0, 0],
);

$triPage = Pdfium\Document::fromString(page_pdf(50, 50, '0 0 0 rg 0 0 m 50 50 l 50 0 l f'))->page(0);
$triSmooth = unpack('C*', $triPage->render(dpi: 72)->pixels());
$triSharp = unpack('C*', $triPage->render(dpi: 72, smoothPaths: false)->pixels());
$triHasGray = false;
foreach ($triSmooth as $v) {
    if ($v > 0 && $v < 255) {
        $triHasGray = true;
        break;
    }
}
$triBinary = array_diff(array_unique($triSharp), [0, 255]) === [];
var_dump($triHasGray, $triBinary);

$textPage = Pdfium\Document::fromString(page_pdf(50, 50, 'BT /F1 13 Tf 5 20 Td (A) Tj ET'))->page(0);
$textSmooth = unpack('C*', $textPage->render(dpi: 72)->pixels());
$textSharp = unpack('C*', $textPage->render(dpi: 72, smoothText: false)->pixels());
$textSmoothShades = count(array_unique($textSmooth));
$textBinary = array_diff(array_unique($textSharp), [0, 255]) === [];
var_dump($textSmoothShades > 2, $textBinary);

$imgPage = Pdfium\Document::fromString(page_pdf(
    40,
    40,
    'q 40 0 0 40 0 0 cm /Im Do Q',
    '/XObject << /Im 6 0 R >>',
    [stream_obj(
        "\xFF\x00\x00\x00\x00\xFF\x00\x00\xFF\xFF\x00\x00",
        '/Type /XObject /Subtype /Image /Width 2 /Height 2 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Interpolate true ',
    )],
))->page(0);
$imgSmooth = $imgPage->render(dpi: 72);
$imgCrisp = $imgPage->render(dpi: 72, smoothImages: false);
$imgHalftone = $imgPage->render(dpi: 72, forceHalftone: true);
$crispTriplets = count(array_unique(str_split($imgCrisp->pixels(), 4)));
$smoothTriplets = count(array_unique(str_split($imgSmooth->pixels(), 4)));
// Neither flag changes exact RGB output: forceHalftone only dithers 8-bpp surfaces and
// limitImageCache only trades memory for re-decoding. These smoke checks only catch crashes.
var_dump($imgCrisp->pixels() !== $imgSmooth->pixels(), $crispTriplets === 2, $smoothTriplets > 2, $imgHalftone->width() === 40);

$noisePage = Pdfium\Document::fromString(noise_pdf(50))->page(0);
var_dump($noisePage->render(dpi: 72, limitImageCache: true)->pixels() === $noisePage->render(dpi: 72)->pixels());

var_dump(array_map(fn ($c) => $c->name, Pdfium\RenderTarget::cases()));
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
array(2) {
  [0]=>
  string(6) "Screen"
  [1]=>
  string(5) "Print"
}
