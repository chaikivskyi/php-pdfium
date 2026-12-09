--TEST--
Page::render() forms option separates form widgets from non-widget annotations while keeping annotations: false backward compatible
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$pdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm 4 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Annots [6 0 R 8 0 R] >>',
    '<< /Fields [8 0 R] /DA (/Helv 12 Tf 0 g) /DR << /Font << /Helv 5 0 R >> >> >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Annot /Subtype /Square /Rect [10 10 30 30] /F 4 /AP << /N 7 0 R >> >>',
    form_xobject('0 g 0 0 20 20 re f', 20, 20),
    '<< /Type /Annot /Subtype /Widget /FT /Tx /T (F) /V (X) /Rect [50 10 90 30] /F 4 >>',
]);

$saved = function ($d) {
    $s = $d->toString();
    $i = strrpos($s, '/ID');
    return substr($s, 0, $i) . substr($s, strpos($s, ']', $i) + 1);
};

$hasInk = function (array $img, int $x0, int $y0, int $x1, int $y1): bool {
    for ($y = $y0; $y <= $y1; $y++) {
        for ($x = $x0; $x <= $x1; $x++) {
            if (png_pixel($img, $x, $y) !== [255, 255, 255]) {
                return true;
            }
        }
    }
    return false;
};

$doc = Pdfium\Document::fromString($pdf);
$orig = $saved($doc);

$noForms = png_decode($doc->page(0)->render(dpi: 72, forms: false)->toPng());
var_dump(
    $hasInk($noForms, 15, 75, 25, 85),
    !$hasInk($noForms, 51, 71, 89, 89),
    $saved($doc) === $orig,
);

$noBoth = png_decode($doc->page(0)->render(dpi: 72, annotations: false)->toPng());
var_dump(
    !$hasInk($noBoth, 10, 70, 30, 90),
    !$hasInk($noBoth, 51, 71, 89, 89),
    $saved($doc) === $orig,
);

$formsOnly = png_decode($doc->page(0)->render(dpi: 72, annotations: false, forms: true)->toPng());
var_dump(
    !$hasInk($formsOnly, 10, 70, 30, 90),
    $hasInk($formsOnly, 51, 71, 89, 89),
);

$both = png_decode($doc->page(0)->render(dpi: 72)->toPng());
var_dump(
    $hasInk($both, 15, 75, 25, 85),
    $hasInk($both, 51, 71, 89, 89),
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
