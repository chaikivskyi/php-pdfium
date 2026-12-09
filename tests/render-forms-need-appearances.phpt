--TEST--
Page::render() and Page::renderWithMatrix() on a /NeedAppearances form: missing Widget appearance
streams are generated even without form support, while existing ones are replaced only by a render
with form support
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$acroForm = '<< /Fields %s /NeedAppearances true /DA (/Helv 12 Tf 0 g) /DR << /Font << /Helv 5 0 R >> >> >>';
$widget = '/Type /Annot /Subtype /Widget /FT /Tx /T (F) /V (X) /Rect [20 40 80 60] /F 4';

$noAp = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm 4 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Annots [6 0 R] >>',
    sprintf($acroForm, '[6 0 R]'),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    "<< $widget >>",
]);
$orig = pdf_saved(Pdfium\Document::fromString($noAp));

$doc = Pdfium\Document::fromString($noAp);
$doc->page(0)->render(dpi: 72, forms: false);
var_dump(pdf_saved($doc) !== $orig, pdf_stream_contains(pdf_saved($doc), 'Tj'));

$doc = Pdfium\Document::fromString($noAp);
$doc->page(0)->renderWithMatrix(Pdfium\Matrix::identity(), 100, 100);
var_dump(pdf_saved($doc) !== $orig, pdf_stream_contains(pdf_saved($doc), 'Tj'));

$doc = Pdfium\Document::fromString($noAp);
$doc->page(0)->render(dpi: 72, annotations: false, forms: true);
$img = png_decode($doc->page(0)->render(dpi: 72, forms: true)->toPng());
var_dump(pdf_saved($doc) !== $orig, png_ink_in($img, 20, 40, 80, 60));

$doc = Pdfium\Document::fromString($noAp);
$doc->page(0)->render(dpi: 72, annotations: false);
var_dump(pdf_saved($doc) === $orig);

// The same field with an existing red /AP: without form support it survives, with form support
// the first render replaces it, so the field shows its value instead of the red box.
$redAp = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm 4 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Annots [6 0 R] >>',
    sprintf($acroForm, '[6 0 R]'),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    "<< $widget /AP << /N 7 0 R >> >>",
    form_xobject('1 0 0 rg 0 0 60 20 re f', 60, 20),
]);
$orig = pdf_saved(Pdfium\Document::fromString($redAp));

$doc = Pdfium\Document::fromString($redAp);
$doc->page(0)->render(dpi: 72, forms: false);
var_dump(pdf_saved($doc) === $orig, pdf_stream_contains(pdf_saved($doc), '1 0 0 rg'));

$doc = Pdfium\Document::fromString($redAp);
$doc->page(0)->renderWithMatrix(Pdfium\Matrix::identity(), 100, 100);
var_dump(pdf_saved($doc) === $orig);

$doc = Pdfium\Document::fromString($redAp);
$img = png_decode($doc->page(0)->render(dpi: 72)->toPng());
$kept = pdf_stream_contains(pdf_saved($doc), '1 0 0 rg');
var_dump(
    png_pixel($img, 50, 50) !== [255, 0, 0],
    png_ink_in($img, 20, 40, 80, 60),
    pdf_saved($doc) !== $orig,
    !$kept,
    pdf_stream_contains(pdf_saved($doc), 'Tj'),
);

// setAppearance() on a Widget lasts until the next render with form support.
$doc = Pdfium\Document::fromString($redAp);
$doc->page(0)->annotations()[0]->setAppearance('0 1 0 rg 0 0 60 20 re f');
var_dump(pdf_stream_contains(pdf_saved($doc), '0 1 0 rg'));
$doc->page(0)->render(dpi: 72, forms: false);
var_dump(pdf_stream_contains(pdf_saved($doc), '0 1 0 rg'));
$doc->page(0)->render(dpi: 72);
$appearance = $doc->page(0)->annotations()[0]->appearance();
var_dump(str_contains($appearance, '0 1 0 rg'), str_contains($appearance, '(X) Tj'));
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
bool(false)
bool(true)
