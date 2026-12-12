--TEST--
Page::render() applies ColorScheme and fillToStroke via progressive rendering
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$pdf = page_pdf(100, 100, '0 0 0 rg 10 10 30 30 re f 0 0 0 RG 4 w 55 10 30 30 re S BT /F1 24 Tf 0 0 0 rg 10 65 Td (H) Tj ET BT /F1 24 Tf 1 Tr 3 w 0 0 0 RG 55 65 Td (H) Tj ET');
$page = Pdfium\Document::fromString($pdf)->page(0);

$scheme = new Pdfium\ColorScheme(
    pathFill: new Pdfium\Color(20, 40, 60),
    pathStroke: new Pdfium\Color(200, 100, 50),
    textFill: new Pdfium\Color(240, 240, 240),
    textStroke: new Pdfium\Color(180, 180, 0),
);
$dark = png_decode($page->render(dpi: 72, background: new Pdfium\Color(10, 10, 10), colorScheme: $scheme)->toPng());
$hasTextFill = false;
for ($y = 0; $y < 45; $y++) {
    for ($x = 0; $x < 45; $x++) {
        if (png_pixel($dark, $x, $y) === [240, 240, 240]) {
            $hasTextFill = true;
            break 2;
        }
    }
}
$hasTextStroke = false;
for ($y = 0; $y < 45; $y++) {
    for ($x = 45; $x < 100; $x++) {
        if (png_pixel($dark, $x, $y) === [180, 180, 0]) {
            $hasTextStroke = true;
            break 2;
        }
    }
}
var_dump(png_pixel($dark, 25, 75) === [20, 40, 60]);
var_dump(png_pixel($dark, 55, 75) === [200, 100, 50]);
var_dump($hasTextFill, $hasTextStroke);
var_dump(png_pixel($dark, 5, 5) === [10, 10, 10]);

$stroked = png_decode($page->render(dpi: 72, background: new Pdfium\Color(10, 10, 10), colorScheme: $scheme, fillToStroke: true)->toPng());
$strokedSharp = png_decode($page->render(dpi: 72, background: new Pdfium\Color(10, 10, 10), colorScheme: $scheme, fillToStroke: true, smoothPaths: false)->toPng());
var_dump(png_pixel($stroked, 25, 75) === [10, 10, 10]);
var_dump(png_pixel($stroked, 10, 75) !== [10, 10, 10]);
var_dump(png_pixel($strokedSharp, 10, 75) === [200, 100, 50]);

try { $page->render(dpi: 72, fillToStroke: true); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }

$formPage = Pdfium\Document::fromFile(__DIR__ . '/fixtures/form.pdf')->page(0);
$formWithWidgets = $formPage->render(dpi: 72, colorScheme: $scheme)->toPng();
$formNoWidgets = $formPage->render(dpi: 72, colorScheme: $scheme, forms: false)->toPng();
$fw = png_decode($formWithWidgets);
$fn = png_decode($formNoWidgets);
$schemeColors = [[20, 40, 60], [200, 100, 50], [240, 240, 240], [180, 180, 0]];
$hasWidgetNonScheme = false;
for ($y = 0; $y < $fw['height']; $y++) {
    for ($x = 0; $x < $fw['width']; $x++) {
        $p = png_pixel($fw, $x, $y);
        if ($p !== png_pixel($fn, $x, $y) && !in_array($p, $schemeColors, true)) {
            $hasWidgetNonScheme = true;
            break 2;
        }
    }
}
var_dump($formWithWidgets !== $formNoWidgets, $hasWidgetNonScheme);

$bad = (new ReflectionClass(Pdfium\ColorScheme::class))->newInstanceWithoutConstructor();
$badInner = unserialize(str_replace('s:3:"red";i:20;', 's:3:"red";i:300;', serialize($scheme)));
foreach ([$bad, $badInner] as $invalid) {
    try {
        $page->render(dpi: 72, colorScheme: $invalid);
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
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
Pdfium\Page::render(): Argument #9 ($fillToStroke) must be given with $colorScheme
bool(true)
bool(true)
Pdfium\Page::render(): Argument #8 ($colorScheme) must have every colour set
Pdfium\Page::render(): Argument #8 ($colorScheme) must have components between 0 and 255
