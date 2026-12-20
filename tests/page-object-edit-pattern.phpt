--TEST--
Writing back an edited page that paints with a tiling pattern colour throws UnsupportedException, since PDFium would write the object with no colour; only what an object paints counts, so an inherited pattern it does not fill or stroke with passes, and a pattern inside a form XObject survives
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

// /P1 (object 6) is a coloured tiling pattern, /P2 (object 7) an uncoloured one, /Im (object 8)
// an image mask, /Rgb (object 9) an RGB image and /Fm1 (object 10) a form XObject filling with /P1.
$tile = '1 0 0 rg 0 0 5 5 re f 0 0 1 rg 5 5 5 5 re f';
$fill = '/Pattern cs /P1 scn 10 10 80 80 re f';
function pattern_pdf(string $content): string
{
    $pattern = '/Type /Pattern /PatternType 1 /PaintType %d /TilingType 1 /BBox [0 0 10 10] /XStep 10 /YStep 10 /Resources << >> ';
    $patterns = '/Pattern << /P1 6 0 R /P2 7 0 R >> /ColorSpace << /CS1 [/Pattern /DeviceRGB] >>';
    return page_pdf(612, 792, "1 0 0 rg 300 300 10 10 re f\n$content", "$patterns /XObject << /Im 8 0 R /Rgb 9 0 R /Fm1 10 0 R >>", [
        stream_obj($GLOBALS['tile'], sprintf($pattern, 1)),
        stream_obj('0 0 5 5 re f', sprintf($pattern, 2)),
        stream_obj("\x40\x80", '/Type /XObject /Subtype /Image /Width 2 /Height 2 /ImageMask true /BitsPerComponent 1 '),
        image_xobject(),
        form_xobject($GLOBALS['fill'], 100, 100, "/Resources << $patterns >> "),
    ]);
}

echo "-- every write-back path refuses\n";
$doc = Document::fromString(pattern_pdf("$fill\n/Fm1 Do"));
$page = $doc->page(0);
echo types($page);
try_every_write_back($doc, $page, sys_get_temp_dir() . '/pdfium-edit-pattern-' . getmypid() . '.pdf');

echo "-- painting with a pattern refuses\n";
foreach ([
    'path fill' => $fill,
    'path stroke' => '/Pattern CS /P1 SCN 4 w 10 10 m 80 80 l S',
    'path fill and stroke' => '/Pattern CS /P1 SCN 0 0 1 rg 10 10 80 80 re B',
    'text fill' => '/Pattern cs /P1 scn BT /F1 40 Tf 10 50 Td (W) Tj ET',
    'text stroke' => '/Pattern CS /P1 SCN BT /F1 40 Tf 1 Tr 10 50 Td (W) Tj ET',
    'text fill and stroke' => '/Pattern cs /P1 scn BT /F1 40 Tf 2 Tr 10 50 Td (W) Tj ET',
    'uncoloured pattern' => '/CS1 cs 0 1 0 /P2 scn 10 10 80 80 re f',
    'image mask' => '/Pattern cs /P1 scn q 80 0 0 80 10 10 cm /Im Do Q',
] as $name => $content) {
    echo "$name: ";
    echo_outcome(fn() => edit_and_save(pattern_pdf($content)));
}

echo "-- a pattern an object does not paint with saves\n";
foreach ([
    'fill-only path' => '/Pattern CS /P1 SCN 0 0 1 rg 10 10 80 80 re f',
    'stroke-only path' => '/Pattern cs /P1 scn 0 0 1 RG 4 w 10 10 m 80 80 l S',
    'filled text' => '/Pattern CS /P1 SCN BT /F1 40 Tf 10 50 Td (W) Tj ET',
    'stroked text' => '/Pattern cs /P1 scn 0 0 1 RG BT /F1 40 Tf 1 Tr 10 50 Td (W) Tj ET',
    'invisible text' => '/Pattern cs /P1 scn BT /F1 40 Tf 3 Tr 10 50 Td (W) Tj ET',
    'image' => '/Pattern cs /P1 scn q 80 0 0 80 10 10 cm /Rgb Do Q',
    'image mask in a plain colour' => '/Pattern cs /P1 scn 0 0 1 rg q 80 0 0 80 10 10 cm /Im Do Q',
] as $name => $content) {
    $saved = edit_and_save(pattern_pdf($content));
    echo "$name: ", color(Document::fromString($saved)->page(0)->object(0)->fillColor()), "\n";
}

echo "-- removing the patterned object lets the edit be written\n";
$page->object(1)->remove();
$re = Document::fromString($doc->toString())->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- setting a plain colour replaces the pattern, so the page is written\n";
$doc = Document::fromString(pattern_pdf($fill));
$doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
$doc->page(0)->object(1)->setFillColor(new Color(0, 0, 255));
$stream = page_stream($doc->toString());
var_dump(str_contains($stream, 'scn'), str_contains($stream, '0 0 1 rg'));

echo "-- a pattern only inside a form XObject saves and survives\n";
$saved = edit_and_save(pattern_pdf('/Fm1 Do'));
var_dump(pdf_stream_contains($saved, $fill));
var_dump(pdf_stream_contains($saved, $tile));
$re = Document::fromString($saved)->page(0);
echo types($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- a pattern on an unedited page saves\n";
$saved = Document::fromString(pattern_pdf($fill))->toString();
var_dump(pdf_stream_contains($saved, $fill));
echo types(Document::fromString($saved)->page(0));
?>
--CLEAN--
<?php
array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-edit-pattern-*.pdf'));
?>
--EXPECT--
-- every write-back path refuses
PathObject 300 300
PathObject 10 10
FormXObject 10 10
  PathObject 10 10
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
bool(false)
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
Pdfium\UnsupportedException: Cannot write page 0 of the document at index 0: PDFium would drop its tiling pattern colours
Pdfium\UnsupportedException: Cannot write page 0 of the source document: PDFium would drop its tiling pattern colours
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
still edited: 0,255,0,255
-- painting with a pattern refuses
path fill: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
path stroke: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
path fill and stroke: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
text fill: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
text stroke: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
text fill and stroke: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
uncoloured pattern: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
image mask: Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
-- a pattern an object does not paint with saves
fill-only path: 0,255,0,255
stroke-only path: 0,255,0,255
filled text: 0,255,0,255
stroked text: 0,255,0,255
invisible text: 0,255,0,255
image: 0,255,0,255
image mask in a plain colour: 0,255,0,255
-- removing the patterned object lets the edit be written
PathObject 300 300
FormXObject 10 10
  PathObject 10 10
saved: 0,255,0,255
-- setting a plain colour replaces the pattern, so the page is written
bool(false)
bool(true)
-- a pattern only inside a form XObject saves and survives
bool(true)
bool(true)
PathObject 300 300
FormXObject 10 10
  PathObject 10 10
saved: 0,255,0,255
-- a pattern on an unedited page saves
bool(true)
PathObject 300 300
PathObject 10 10