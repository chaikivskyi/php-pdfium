--TEST--
Page::renderWithMatrix() renders with affine transforms, shared render options, and validates matrix, dimensions and memory
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

use Pdfium\{BitmapFormat, Color, Document, Matrix, PdfiumException, RenderTarget};

$page = Document::fromString(page_pdf(100, 80, '0 0 1 rg 20 40 20 20 re f'))->page(0);

$identity = $page->renderWithMatrix(Matrix::identity(), 100, 80);
var_dump($identity->toPng() === $page->render(dpi: 72, forms: false)->toPng());

$scaled = $page->renderWithMatrix(Matrix::identity()->scale(2, 2), 200, 160);
var_dump($scaled->toPng() === $page->render(dpi: 144, forms: false)->toPng());

$translated = png_decode($page->renderWithMatrix(Matrix::identity()->translate(-20, -10), 100, 80)->toPng());
var_dump(
    png_pixel($translated, 10, 20) === [0, 0, 255],
    png_pixel($translated, 1, 11) === [0, 0, 255],
    png_pixel($translated, 19, 29) === [0, 0, 255],
    png_pixel($translated, 30, 30) === [255, 255, 255],
    png_pixel($translated, 25, 20) === [255, 255, 255],
    png_pixel($translated, 10, 5) === [255, 255, 255],
    png_pixel($translated, 10, 35) === [255, 255, 255],
);

$rotated = png_decode(
    $page->renderWithMatrix(Matrix::identity()->translate(-50, -50)->rotate(45)->translate(50, 50), 100, 80)->toPng()
);
var_dump(
    png_pixel($rotated, 22, 50) === [0, 0, 255],
    png_pixel($rotated, 30, 30) === [255, 255, 255],
    png_pixel($rotated, 50, 50) === [255, 255, 255],
);

$mirrored = png_decode(
    $page->renderWithMatrix(Matrix::identity()->mirror(true, false)->translate(100, 0), 100, 80)->toPng()
);
var_dump(
    png_pixel($mirrored, 70, 30) === [0, 0, 255],
    png_pixel($mirrored, 61, 21) === [0, 0, 255],
    png_pixel($mirrored, 79, 39) === [0, 0, 255],
    png_pixel($mirrored, 30, 30) === [255, 255, 255],
);

$trans = $page->renderWithMatrix(Matrix::identity(), 100, 80, transparent: true);
$transPng = png_decode($trans->toPng());
var_dump(
    $trans->format() === BitmapFormat::Bgra,
    png_pixel($transPng, 5, 5) === [0, 0, 0, 0],
    png_pixel($transPng, 30, 30) === [0, 0, 255, 255],
);

$alphaBg = $page->renderWithMatrix(Matrix::identity(), 100, 80, background: new Color(10, 20, 30, 128));
$alphaPng = png_decode($alphaBg->toPng());
var_dump(
    $alphaBg->format() === BitmapFormat::Bgra,
    png_pixel($alphaPng, 5, 5) === [10, 20, 30, 128],
    png_pixel($alphaPng, 30, 30) === [0, 0, 255, 255],
);

$gray = $page->renderWithMatrix(Matrix::identity(), 100, 80, grayscale: true);
$grayPng = png_decode($gray->toPng());
var_dump(
    $gray->format() === BitmapFormat::Gray,
    png_pixel($grayPng, 30, 30) === [28],
    png_pixel($grayPng, 5, 5) === [255],
);

$bgr = $page->renderWithMatrix(Matrix::identity(), 100, 80, format: BitmapFormat::Bgr);
var_dump(
    $bgr->format() === BitmapFormat::Bgr,
    $bgr->stride() === 300,
    array_values(unpack('C*', substr($bgr->pixels(), (30 * 100 + 30) * 3, 3))) === [255, 0, 0],
);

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
$targetPage = Document::fromString($targetPdf)->page(0);
$screen = png_decode($targetPage->renderWithMatrix(Matrix::identity(), 100, 100, target: RenderTarget::Screen)->toPng());
$print = png_decode($targetPage->renderWithMatrix(Matrix::identity(), 100, 100, target: RenderTarget::Print)->toPng());
$noAnnots = png_decode($targetPage->renderWithMatrix(Matrix::identity(), 100, 100, annotations: false)->toPng());
var_dump(
    png_pixel($screen, 25, 75) === [0, 0, 0],
    png_pixel($screen, 75, 75) === [255, 255, 255],
    png_pixel($print, 25, 75) === [255, 255, 255],
    png_pixel($print, 75, 75) === [0, 0, 0],
    png_pixel($noAnnots, 25, 75) === [255, 255, 255],
    png_pixel($noAnnots, 75, 75) === [255, 255, 255],
);

$triPage = Document::fromString(page_pdf(50, 50, '0 0 0 rg 0 0 m 50 50 l 50 0 l f'))->page(0);
$triSmooth = unpack('C*', $triPage->renderWithMatrix(Matrix::identity(), 50, 50)->pixels());
$triSharp = unpack('C*', $triPage->renderWithMatrix(Matrix::identity(), 50, 50, smoothPaths: false)->pixels());
$triHasGray = false;
foreach ($triSmooth as $v) {
    if ($v > 0 && $v < 255) {
        $triHasGray = true;
        break;
    }
}
var_dump($triHasGray, array_diff(array_unique($triSharp), [0, 255]) === []);

$textPage = Document::fromString(page_pdf(50, 50, 'BT /F1 13 Tf 5 20 Td (A) Tj ET'))->page(0);
$textSmooth = unpack('C*', $textPage->renderWithMatrix(Matrix::identity(), 50, 50)->pixels());
$textSharp = unpack('C*', $textPage->renderWithMatrix(Matrix::identity(), 50, 50, smoothText: false)->pixels());
var_dump(
    count(array_unique($textSmooth)) > 2,
    array_diff(array_unique($textSharp), [0, 255]) === [],
);

$imgPage = Document::fromString(page_pdf(
    40,
    40,
    'q 40 0 0 40 0 0 cm /Im Do Q',
    '/XObject << /Im 6 0 R >>',
    [stream_obj(
        "\xFF\x00\x00\x00\x00\xFF\x00\x00\xFF\xFF\x00\x00",
        '/Type /XObject /Subtype /Image /Width 2 /Height 2 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Interpolate true ',
    )],
))->page(0);
$imgSmooth = $imgPage->renderWithMatrix(Matrix::identity(), 40, 40);
$imgCrisp = $imgPage->renderWithMatrix(Matrix::identity(), 40, 40, smoothImages: false);
$imgHalftone = $imgPage->renderWithMatrix(Matrix::identity(), 40, 40, forceHalftone: true);
var_dump(
    $imgCrisp->pixels() !== $imgSmooth->pixels(),
    count(array_unique(str_split($imgCrisp->pixels(), 4))) === 2,
    count(array_unique(str_split($imgSmooth->pixels(), 4))) > 2,
    $imgHalftone->width() === 40,
);

$noisePage = Document::fromString(noise_pdf(50))->page(0);
var_dump(
    $noisePage->renderWithMatrix(Matrix::identity(), 50, 50, limitImageCache: true)->pixels()
        === $noisePage->renderWithMatrix(Matrix::identity(), 50, 50)->pixels()
);

$formPage = Document::fromFile(__DIR__ . '/fixtures/form.pdf')->page(0);
var_dump(
    $formPage->renderWithMatrix(Matrix::identity(), (int) round($formPage->width()), (int) round($formPage->height()))->toPng()
        === $formPage->render(dpi: 72, forms: false)->toPng()
);

$blankMatrix = (new ReflectionClass(Matrix::class))->newInstanceWithoutConstructor();
$infMatrix = unserialize(str_replace('d:1;', 'd:INF;', serialize(new Matrix(1, 2, 3, 4, 5, 6))));
$blankColor = unset_color();
$oobColor = out_of_range_color();
$x = 1.0 + 3 * 2**-26;
$singularDouble = new Matrix(7.0 * $x, 7.0, $x, 1.0, 0, 0);
var_dump($singularDouble->invert() === null);

foreach ([
    fn() => $page->renderWithMatrix(new Matrix(1, 2, 2, 4, 0, 0), 100, 80),
    fn() => $page->renderWithMatrix($blankMatrix, 100, 80),
    fn() => $page->renderWithMatrix($infMatrix, 100, 80),
    fn() => $page->renderWithMatrix(new Matrix(1e300, 0, 0, 1, 0, 0), 100, 80),
    fn() => $page->renderWithMatrix(new Matrix(1e-25, 0, 0, 1e-25, 0, 0), 100, 80),
    fn() => $page->renderWithMatrix(new Matrix(1e20, 0, 0, 1e20, 0, 0), 100, 80),
    fn() => $page->renderWithMatrix(new Matrix(0.1 * 3, 0.7, 0.3, 0.7, 0, 0), 100, 80),
    fn() => $page->renderWithMatrix($singularDouble, 10, 10),
    fn() => $page->renderWithMatrix(Matrix::identity(), 0, 80),
    fn() => $page->renderWithMatrix(Matrix::identity(), 100, 65501),
    fn() => $page->renderWithMatrix(Matrix::identity(), 20000, 6000),
    fn() => $page->renderWithMatrix(Matrix::identity(), 100, 80, background: $blankColor),
    fn() => $page->renderWithMatrix(Matrix::identity(), 100, 80, background: $oobColor),
] as $fn) {
    echo_outcome($fn);
}

$delDoc = Document::create();
$delDoc->addPage(100, 80);
$delPage = $delDoc->page(0);
$delDoc->deletePage(0);
echo_outcome(fn() => $delPage->renderWithMatrix(Matrix::identity(), 100, 80));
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
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must be invertible
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must have every value set
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must have finite values
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must fit in single-precision floats
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must be invertible
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must have a determinant that fits in single-precision floats
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must be invertible
ValueError: Pdfium\Page::renderWithMatrix(): Argument #1 ($matrix) must be invertible
ValueError: Pdfium\Page::renderWithMatrix(): Argument #2 ($width) must be between 1 and 65500
ValueError: Pdfium\Page::renderWithMatrix(): Argument #3 ($height) must be between 1 and 65500
ValueError: Pdfium\Page::renderWithMatrix(): Argument #2 ($width) renders the page at 20000x6000 pixels, above the 100000000-pixel ceiling
ValueError: Pdfium\Page::renderWithMatrix(): Argument #7 ($background) must have every component set
ValueError: Pdfium\Page::renderWithMatrix(): Argument #7 ($background) must have components between 0 and 255
Pdfium\PdfiumException: The page was deleted from its document
