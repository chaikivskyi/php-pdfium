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

$doc = Pdfium\Document::fromString($pdf);
$orig = pdf_saved($doc);

$noForms = png_decode($doc->page(0)->render(dpi: 72, forms: false)->toPng());
var_dump(
    png_ink_in($noForms, 15, 75, 25, 85),
    !png_ink_in($noForms, 51, 71, 89, 89),
    pdf_saved($doc) === $orig,
);

$noBoth = png_decode($doc->page(0)->render(dpi: 72, annotations: false)->toPng());
var_dump(
    !png_ink_in($noBoth, 10, 70, 30, 90),
    !png_ink_in($noBoth, 51, 71, 89, 89),
    pdf_saved($doc) === $orig,
);

$formsOnly = png_decode($doc->page(0)->render(dpi: 72, annotations: false, forms: true)->toPng());
var_dump(
    !png_ink_in($formsOnly, 10, 70, 30, 90),
    png_ink_in($formsOnly, 51, 71, 89, 89),
);

$both = png_decode($doc->page(0)->render(dpi: 72)->toPng());
var_dump(
    png_ink_in($both, 15, 75, 25, 85),
    png_ink_in($both, 51, 71, 89, 89),
);

$pdfNoAp = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm 4 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Annots [6 0 R 7 0 R] >>',
    '<< /Fields [7 0 R] /DA (/Helv 12 Tf 0 g) /DR << /Font << /Helv 5 0 R >> >> >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Annot /Subtype /Square /Rect [10 10 30 30] /C [1 0 0] /F 4 >>',
    '<< /Type /Annot /Subtype /Widget /FT /Tx /T (F) /V (X) /Rect [50 10 90 30] /F 4 >>',
]);
$docNoAp = Pdfium\Document::fromString($pdfNoAp);
$origNoAp = pdf_saved($docNoAp);
$docNoAp->page(0)->render(dpi: 72, annotations: false);
$afterNoAnnot = pdf_saved($docNoAp);
$noApNoForms = png_decode($docNoAp->page(0)->render(dpi: 72, forms: false)->toPng());
var_dump(
    $afterNoAnnot === $origNoAp,
    pdf_saved($docNoAp) !== $origNoAp,
    png_ink_in($noApNoForms, 10, 70, 30, 90),
    !png_ink_in($noApNoForms, 51, 71, 89, 89),
);

$docNoAp2 = Pdfium\Document::fromString($pdfNoAp);
$noApFormsOnly = png_decode($docNoAp2->page(0)->render(dpi: 72, annotations: false, forms: true)->toPng());
var_dump(
    !png_ink_in($noApFormsOnly, 10, 70, 30, 90),
    png_ink_in($noApFormsOnly, 51, 71, 89, 89),
    pdf_saved($docNoAp2) !== $origNoAp,
);

$formFile = __DIR__ . '/fixtures/form.pdf';
$formOrig = pdf_saved(Pdfium\Document::fromFile($formFile));
$d1 = Pdfium\Document::fromFile($formFile);
$d1->page(0)->render(dpi: 72, annotations: false);
$d2 = Pdfium\Document::fromFile($formFile);
$d2->page(0)->renderWithMatrix(Pdfium\Matrix::identity(), 100, 100, annotations: false);
$d3 = Pdfium\Document::fromFile($formFile);
$formNoWidgets = $d3->page(0)->render(dpi: 72, forms: false)->toPng();
$d4 = Pdfium\Document::fromFile($formFile);
$d4->page(0)->renderWithMatrix(Pdfium\Matrix::identity(), 100, 100);
var_dump(
    pdf_saved($d1) === $formOrig,
    pdf_saved($d2) === $formOrig,
    pdf_saved($d3) !== $formOrig,
    pdf_saved($d4) !== $formOrig,
    $formNoWidgets !== $d3->page(0)->render(dpi: 72)->toPng(),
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
