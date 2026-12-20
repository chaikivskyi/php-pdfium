--TEST--
Editing, reordering and moving page objects on a page whose /Contents is an array of streams keeps every object, but PDFium writes each one back into the stream it came from
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

function colors(Pdfium\Page $page): string
{
    return implode(',', array_map(fn($o) => color($o->fillColor()), $page->objects()));
}

// Page 1 draws from three content streams, the last empty; page 2 from one. PDFium writes each object
// back to the stream it came from, so a reorder across streams is lost. Update this if PDFium changes.
function streams_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << >> /Contents [5 0 R 6 0 R 7 0 R] >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << >> /Contents 8 0 R >>',
        stream_obj('1 0 0 rg 10 10 20 20 re f 0 1 0 rg 50 10 20 20 re f'),
        stream_obj('0 0 1 rg 90 10 20 20 re f 1 1 0 rg 130 10 20 20 re f'),
        stream_obj('% nothing drawn here'),
        stream_obj('0 0 0 rg 200 200 5 5 re f'),
    ]);
}

echo "-- edit an object of the second stream\n";
$doc = Document::fromString(streams_pdf());
$page = $doc->page(0);
echo 'before: ', lefts($page), "\n";
$page->object(3)->setFillColor(new Color(7, 7, 7));
$re = Document::fromString($doc->toString())->page(0);
echo 'saved: ', lefts($re), "\n";
echo 'colours: ', colors($re), "\n";

echo "-- move an object of the second stream to the front: saved in its old place\n";
$doc = Document::fromString(streams_pdf());
$page = $doc->page(0);
$page->insertObject($page->removeObject(2), 0);
echo 'page: ', lefts($page), "\n";
$re = Document::fromString($doc->toString())->page(0);
echo 'saved: ', lefts($re), "\n";
echo 'colours: ', colors($re), "\n";

echo "-- move an object of the first stream to the end: saved at the end of its stream\n";
$doc = Document::fromString(streams_pdf());
$page = $doc->page(0);
$page->insertObject($page->removeObject(0));
echo 'page: ', lefts($page), "\n";
echo 'saved: ', lefts(Document::fromString($doc->toString())->page(0)), "\n";

echo "-- move an object of the second stream to the front of a page with one stream: saved last\n";
$doc = Document::fromString(streams_pdf());
$from = $doc->page(0);
$to = $doc->page(1);
$to->insertObject($from->removeObject(3), 0);
echo 'from: ', lefts($from), "\n";
echo 'to: ', lefts($to), "\n";
$re = Document::fromString($doc->toString());
echo 'saved from: ', lefts($re->page(0)), ' ', colors($re->page(0)), "\n";
echo 'saved to: ', lefts($re->page(1)), ' ', colors($re->page(1)), "\n";

echo "-- an object of a first stream, moved to the front of another page, stays in front\n";
$from->insertObject($to->removeObject(1), 0);
$re = Document::fromString($doc->toString());
echo 'saved from: ', lefts($re->page(0)), ' ', colors($re->page(0)), "\n";
echo 'saved to: ', lefts($re->page(1)), ' ', colors($re->page(1)), "\n";

echo "-- editing an object of the second stream rewrites the first too\n";
// Writing an edited page back sets every object's colour again (CMYK to RGB), which marks every
// content stream dirty, so the first stream, which was not edited, also loses an inline image and 3 Tc.
$pdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 200] /Resources << /Font << /F1 6 0 R >> >> /Contents [4 0 R 5 0 R] >>',
    stream_obj("q 50 0 0 50 10 10 cm BI /W 2 /H 2 /BPC 8 /CS /G ID \x00\xff\xff\x00 EI Q "
        . "BT /F1 12 Tf 3 Tc 100 100 Td (AB) Tj ET 0 1 0 0 k 200 10 20 20 re f"),
    stream_obj('0 0 1 rg 250 10 20 20 re f'),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
]);
var_dump(pdf_stream_contains($pdf, 'BI'), pdf_stream_contains($pdf, '3 Tc'), pdf_stream_contains($pdf, ' k '));
$doc = Document::fromString($pdf);
$page = $doc->page(0);
$last = $page->object(count($page->objects()) - 1);
$last->setFillColor(new Color(0, 255, 0));
$saved = $doc->toString();
var_dump(pdf_stream_contains($saved, 'BI'), pdf_stream_contains($saved, 'Tc'), pdf_stream_contains($saved, ' k'));
var_dump(pdf_stream_contains($saved, ' rg'));
?>
--EXPECT--
-- edit an object of the second stream
before: 10,50,90,130
saved: 10,50,90,130
colours: 255,0,0,255,0,255,0,255,0,0,255,255,7,7,7,255
-- move an object of the second stream to the front: saved in its old place
page: 90,10,50,130
saved: 10,50,90,130
colours: 255,0,0,255,0,255,0,255,0,0,255,255,255,255,0,255
-- move an object of the first stream to the end: saved at the end of its stream
page: 50,90,130,10
saved: 50,10,90,130
-- move an object of the second stream to the front of a page with one stream: saved last
from: 10,50,90
to: 130,200
saved from: 10,50,90 255,0,0,255,0,255,0,255,0,0,255,255
saved to: 200,130 0,0,0,255,255,255,0,255
-- an object of a first stream, moved to the front of another page, stays in front
saved from: 200,10,50,90 0,0,0,255,255,0,0,255,0,255,0,255,0,0,255,255
saved to: 130 255,255,0,255
-- editing an object of the second stream rewrites the first too
bool(true)
bool(true)
bool(true)
bool(false)
bool(false)
bool(false)
bool(true)
