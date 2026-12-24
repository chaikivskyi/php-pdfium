--TEST--
Writing back an edited page that holds clipping text (render modes 4 to 7) throws UnsupportedException, since PDFium would write the text without the clip it sets for the objects after it; modes 0 to 3 pass, and clipping text inside a form XObject survives
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\TextRenderMode;

// The W clips the blue square drawn after it; /Fm1 draws the same.
$clipped = 'q BT /F1 60 Tf %d Tr 10 100 Td (W) Tj ET 0 0 1 rg 0 90 100 80 re f Q';
function clip_pdf(string $content): string
{
    $form = sprintf($GLOBALS['clipped'], 7);
    return objects_pdf("1 0 0 rg 300 300 10 10 re f\n$content", ['Fm1' => [$form, '/Font << /F1 5 0 R >>']]);
}

echo "-- every write-back path refuses\n";
$doc = Document::fromString(clip_pdf(sprintf($clipped, 7)));
$page = $doc->page(0);
echo types($page);
try_every_write_back($doc, $page, sys_get_temp_dir() . '/pdfium-edit-clip-text-' . getmypid() . '.pdf');

echo "-- every clipping mode refuses\n";
foreach ([4, 5, 6, 7] as $mode) {
    echo "$mode: ";
    echo_outcome(fn() => edit_and_save(clip_pdf(sprintf($clipped, $mode))));
}

echo "-- modes 0 to 3 save\n";
foreach ([0, 1, 2, 3] as $mode) {
    $saved = edit_and_save(clip_pdf(sprintf($clipped, $mode)));
    echo "$mode: ", color(Document::fromString($saved)->page(0)->object(0)->fillColor()), "\n";
}

echo "-- removing the clipping text lets the edit be written\n";
$page->object(1)->remove();
$re = Document::fromString($doc->toString())->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- giving the clipping text another mode lets the edit be written, without the clip\n";
$doc = Document::fromString(clip_pdf(sprintf($clipped, 7)));
$page = $doc->page(0);
$page->object(1)->setRenderMode(TextRenderMode::Invisible);
$full = clip_pdf('0 0 1 rg 0 90 100 80 re f');
$look = fn($page) => $page->render(72)->pixels();
$saved = $look(Document::fromString($doc->toString())->page(0));
var_dump($look($page) === $saved, $saved === $look(Document::fromString($full)->page(0)));

echo "-- clipping text only inside a form XObject saves and survives\n";
$saved = edit_and_save(clip_pdf('/Fm1 Do'));
var_dump(pdf_stream_contains($saved, sprintf($clipped, 7)));
$re = Document::fromString($saved)->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- clipping text on an unedited page saves\n";
$pdf = clip_pdf(sprintf($clipped, 7));
$saved = Document::fromString($pdf)->toString();
var_dump(pdf_stream_contains($saved, sprintf($clipped, 7)));
echo types(Document::fromString($saved)->page(0));
?>
--CLEAN--
<?php
array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-edit-clip-text-*.pdf'));
?>
--EXPECT--
-- every write-back path refuses
PathObject 300 300
TextObject 10.96 100
PathObject 0 90
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
bool(false)
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
Pdfium\UnsupportedException: Cannot write page 0 of the document at index 0: PDFium would drop its clipping text
Pdfium\UnsupportedException: Cannot write page 0 of the source document: PDFium would drop its clipping text
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
still edited: 0,255,0,255
-- every clipping mode refuses
4: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
5: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
6: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
7: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its clipping text
-- modes 0 to 3 save
0: 0,255,0,255
1: 0,255,0,255
2: 0,255,0,255
3: 0,255,0,255
-- removing the clipping text lets the edit be written
PathObject 300 300
PathObject 0 90
saved: 0,255,0,255
-- giving the clipping text another mode lets the edit be written, without the clip
bool(false)
bool(true)
-- clipping text only inside a form XObject saves and survives
bool(true)
PathObject 300 300
FormXObject 0 90
  TextObject 10.96 100
  PathObject 0 90
saved: 0,255,0,255
-- clipping text on an unedited page saves
bool(true)
PathObject 300 300
TextObject 10.96 100
PathObject 0 90