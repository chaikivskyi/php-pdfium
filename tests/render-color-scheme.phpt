--TEST--
Page::render() applies ColorScheme and fillToStroke via progressive rendering
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$pdf = page_pdf(100, 100, '0 0 0 rg 10 10 30 30 re f 0 0 0 RG 4 w 55 10 30 30 re S BT /F1 24 Tf 0 0 0 rg 10 65 Td (H) Tj ET');
$page = Pdfium\Document::fromString($pdf)->page(0);

$scheme = new Pdfium\ColorScheme(
    pathFill: new Pdfium\Color(20, 40, 60),
    pathStroke: new Pdfium\Color(200, 100, 50),
    textFill: new Pdfium\Color(240, 240, 240),
    textStroke: new Pdfium\Color(180, 180, 0),
);
$dark = png_decode($page->render(dpi: 72, background: new Pdfium\Color(10, 10, 10), colorScheme: $scheme)->toPng());
var_dump(png_pixel($dark, 25, 75) === [20, 40, 60]);
var_dump(png_pixel($dark, 55, 75) === [200, 100, 50]);
var_dump(png_pixel($dark, 5, 5) === [10, 10, 10]);

$stroked = png_decode($page->render(dpi: 72, background: new Pdfium\Color(10, 10, 10), colorScheme: $scheme, fillToStroke: true)->toPng());
var_dump(png_pixel($stroked, 25, 75) === [10, 10, 10]);

var_dump($page->render(dpi: 72, fillToStroke: true)->toPng() === $page->render(dpi: 72)->toPng());

$formPage = Pdfium\Document::fromFile(__DIR__ . '/fixtures/form.pdf')->page(0);
var_dump($formPage->render(dpi: 72, colorScheme: $scheme)->width() > 0);

$bad = (new ReflectionClass(Pdfium\ColorScheme::class))->newInstanceWithoutConstructor();
try {
    $page->render(dpi: 72, colorScheme: $bad);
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
Pdfium\Page::render(): Argument #8 ($colorScheme) must have every colour set
