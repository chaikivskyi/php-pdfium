--TEST--
Writing back an edited page that holds text in a Type 3 font throws UnsupportedException, since PDFium would drop it; standard and embedded fonts pass, and Type 3 text inside a form XObject survives
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

// Objects 5..10: a Type 3 font /T3 drawing "a" as a square, Helvetica /F1 (not embedded) and an
// embedded TrueType /TT. $content draws the page; /Fm1 is a form XObject drawing $formContent.
function type3_pdf(string $content, string $formContent = '0 0 1 rg 0 0 10 10 re f'): string
{
    $ttf = file_get_contents(__DIR__ . '/fixtures/fonts/PdfiumTestSquare.ttf');
    $fonts = '/Font << /T3 5 0 R /F1 7 0 R /TT 8 0 R >>';
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << $fonts /XObject << /Fm1 11 0 R >> >> /Contents 4 0 R >>",
        stream_obj($content),
        '<< /Type /Font /Subtype /Type3 /FontBBox [0 0 1000 1000] /FontMatrix [0.001 0 0 0.001 0 0] /CharProcs << /a 6 0 R >> '
            . '/Encoding << /Type /Encoding /Differences [97 /a] >> /FirstChar 97 /LastChar 97 /Widths [1000] /Resources << >> >>',
        stream_obj('1000 0 0 0 1000 1000 d1 0 0 1000 1000 re f'),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Type /Font /Subtype /TrueType /BaseFont /PdfiumTestSquare /FirstChar 32 /LastChar 126 /Widths [' . str_repeat('500 ', 95) . '] /FontDescriptor 9 0 R >>',
        '<< /Type /FontDescriptor /FontName /PdfiumTestSquare /Flags 32 /FontBBox [0 0 1000 1000] /ItalicAngle 0 /Ascent 1000 /Descent 0 /CapHeight 1000 /StemV 80 /FontFile2 10 0 R >>',
        stream_obj($ttf, '/Length1 ' . strlen($ttf) . ' '),
        form_xobject($formContent, 100, 100, "/Resources << $fonts >> "),
    ]);
}

$content = <<<'PDF'
1 0 0 rg 10 10 20 20 re f
BT /T3 12 Tf 100 100 Td (a) Tj ET
BT /F1 12 Tf 200 200 Td (Hi) Tj ET
BT /TT 12 Tf 300 300 Td (A) Tj ET
q 2 0 0 2 400 400 cm /Fm1 Do Q
PDF;
$others = "1 0 0 rg 10 10 20 20 re f\nBT /F1 12 Tf 200 200 Td (Hi) Tj ET\nBT /TT 12 Tf 300 300 Td (A) Tj ET";

echo "-- every write-back path refuses\n";
$doc = Document::fromString(type3_pdf($content));
$page = $doc->page(0);
echo types($page);
try_every_write_back($doc, $page, sys_get_temp_dir() . '/pdfium-edit-type3-' . getmypid() . '.pdf');

echo "-- hidden Type 3 text is left out, so the page is written\n";
$page->object(1)->setActive(false);
echo types(Document::fromString($doc->toString())->page(0));
$page->object(1)->setActive(true);

echo "-- removing the Type 3 text lets the edit be written\n";
$page->object(1)->remove();
$re = Document::fromString($doc->toString())->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- standard and embedded fonts alone save\n";
$doc = Document::fromString(type3_pdf($others));
$doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
$re = Document::fromString($doc->toString())->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- Type 3 text only inside a form XObject saves and survives\n";
$doc = Document::fromString(type3_pdf("$others\n/Fm1 Do", 'BT /T3 12 Tf 10 10 Td (a) Tj ET'));
$doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
$saved = $doc->toString();
var_dump(pdf_stream_contains($saved, 'BT /T3 12 Tf 10 10 Td (a) Tj ET'));
$re = Document::fromString($saved)->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- Type 3 text on an unedited page saves\n";
$re = Document::fromString(Document::fromString(type3_pdf($content))->toString())->page(0);
echo types($re);
?>
--CLEAN--
<?php
array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-edit-type3-*.pdf'));
?>
--EXPECT--
-- every write-back path refuses
PathObject 10 10
TextObject 100 100
TextObject 200.924 200
TextObject 300 300
FormXObject 400 400
  PathObject 0 0
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its Type 3 text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its Type 3 text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its Type 3 text
bool(false)
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its Type 3 text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its Type 3 text
Pdfium\UnsupportedException: Cannot write page 0 of the document at index 0: PDFium would drop its Type 3 text
Pdfium\UnsupportedException: Cannot write page 0 of the source document: PDFium would drop its Type 3 text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its Type 3 text
still edited: 0,255,0,255
-- hidden Type 3 text is left out, so the page is written
PathObject 10 10
TextObject 200.924 200
TextObject 300 300
FormXObject 400 400
  PathObject 0 0
-- removing the Type 3 text lets the edit be written
PathObject 10 10
TextObject 200.924 200
TextObject 300 300
FormXObject 400 400
  PathObject 0 0
saved: 0,255,0,255
-- standard and embedded fonts alone save
PathObject 10 10
TextObject 200.924 200
TextObject 300 300
saved: 0,255,0,255
-- Type 3 text only inside a form XObject saves and survives
bool(true)
PathObject 10 10
TextObject 200.924 200
TextObject 300 300
FormXObject 10 10
  TextObject 10 10
saved: 0,255,0,255
-- Type 3 text on an unedited page saves
PathObject 10 10
TextObject 100 100
TextObject 200.924 200
TextObject 300 300
FormXObject 400 400
  PathObject 0 0