--TEST--
Writing back an edited page drops its own inline images, replaces its graphics states with ones holding only opacity and blend mode (losing soft masks), and drops shading-pattern colours, the pattern colour and text state a form XObject inherits, a tiling pattern PDFium cannot draw, character and word spacing, the miter limit and font dictionaries written inline in its resources; PDFium reports nothing that tells them apart, so this pins the loss (a PDFium upgrade that fixes it fails here)
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

// /GS1 draws through a luminosity soft mask (object 7, a grey form). The form /Fm1 (object 6)
// draws the same soft-masked square and inline image as the page.
$gs = '/ExtGState << /GS1 << /Type /ExtGState /SMask << /Type /Mask /S /Luminosity /G 7 0 R >> >> >>';
$masked = 'q /GS1 gs 1 0 0 rg 0 0 100 100 re f Q';
$inline = "q 20 0 0 20 150 150 cm BI /W 1 /H 1 /BPC 8 /CS /G ID \x80 EI Q";
$pdf = objects_pdf("$masked\n$inline\n0 1 0 rg 300 300 10 10 re f\nq 1 0 0 1 400 400 cm /Fm1 Do Q", [
    'Fm1' => ["$masked\n$inline", $gs],
    'Mask' => form_xobject('0.5 g 0 0 200 200 re f', 200, 200, '/Group << /S /Transparency /CS /DeviceGray >> '),
], $gs);

echo "-- before\n";
echo types(Document::fromString($pdf)->page(0));
var_dump(pdf_stream_contains($pdf, "$masked\n$inline\n0 1 0 rg"));

echo "-- an edited page loses its inline image and its soft mask\n";
$doc = Document::fromString($pdf);
$doc->page(0)->object(2)->setFillColor(new Color(0, 0, 255));
$saved = $doc->toString();
echo types(Document::fromString($saved)->page(0));
// The page's square now uses a generated graphics state instead of /GS1.
var_dump(pdf_stream_contains($saved, $masked . "\n" . $inline . "\n0 1 0 rg"));
var_dump(str_contains($saved, '<</BM/Normal/CA 1/ca 1>>'));
var_dump(preg_match('/\/FXE\d+ gs q 1 0 0 rg/', implode(' ', array_map(
    fn($s) => @gzuncompress($s) ?: $s,
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $saved, $m) ? $m[1] : [],
))));

echo "-- the form XObject keeps both\n";
var_dump(pdf_stream_contains($saved, "$masked\n$inline"));

echo "-- an unedited page keeps both\n";
$saved = Document::fromString($pdf)->toString();
echo types(Document::fromString($saved)->page(0));
var_dump(pdf_stream_contains($saved, "$masked\n$inline\n0 1 0 rg"));
echo "-- an edited page loses shading-pattern colours, an inherited pattern, Tc, Tw and the miter limit\n";
// /Sh1 (object 6) is a shading pattern, /P1 (object 7) a tiling pattern; /Fm2 (object 8) fills with
// whatever colour it inherits and /Fm3 (object 9) fills with /Sh1 itself.
$patterns = '/Pattern << /Sh1 6 0 R /P1 7 0 R >>';
$shaded = '/Pattern cs /Sh1 scn 10 10 80 50 re f';
$spaced = 'BT /F1 12 Tf 3 Tc 8 Tw 10 200 Td (A B) Tj ET';
$mitered = '0 0 1 RG 20 w 0 j 1 M 20 400 m 100 560 l 180 400 l S';
$pdf = page_pdf(612, 792, "1 0 0 rg 300 300 10 10 re f\n$shaded\n$spaced\n$mitered\nq 1 0 0 1 400 400 cm /Fm3 Do Q\n"
    . '/Pattern cs /P1 scn q 1 0 0 1 400 600 cm /Fm2 Do Q', "$patterns /XObject << /Fm2 8 0 R /Fm3 9 0 R >>", [
    '<< /Type /Pattern /PatternType 2 /Shading << /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] '
        . '/Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >> >>',
    stream_obj('1 0 0 rg 0 0 5 5 re f 0 0 1 rg 5 5 5 5 re f', '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 '
        . '/BBox [0 0 10 10] /XStep 10 /YStep 10 /Resources << >> '),
    form_xobject('10 10 80 80 re f', 100, 100),
    form_xobject($shaded, 100, 100, "/Resources << $patterns >> "),
]);
function spaced_bounds(string $pdf): string
{
    $b = Document::fromString($pdf)->page(0)->object(2)->bounds();
    return sprintf("text %g..%g\n", $b->left, $b->right);
}
$doc = Document::fromString($pdf);
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$saved = $doc->toString();
$stream = page_stream($saved);
echo spaced_bounds($pdf), spaced_bounds($saved);
// Patterns are written as the colours PDFium reports: white for a shading, light grey (191) for a tiling.
var_dump(str_contains($stream, 'scn'), str_contains($stream, 'Tc'), str_contains($stream, 'Tw'), preg_match('/ M\b/', $stream));
var_dump(str_contains($stream, 'q 1 1 1 rg 0 0 0 RG 10 10 80 50 re f Q'));
var_dump((bool) preg_match('/q \.7490196 \.7490196 \.7490196 rg [^Q]*400 600 cm \/FXX\d+ Do Q/', $stream));

echo "-- the form XObject keeps its shading-pattern colour\n";
var_dump(pdf_stream_contains($saved, $shaded));

echo "-- an unedited page keeps them\n";
$saved = Document::fromString($pdf)->toString();
echo spaced_bounds($saved);
var_dump(pdf_stream_contains($saved, "$shaded\n$spaced\n$mitered"));

echo "-- an edited page loses the text state a form XObject inherits\n";
// /Fm (object 6) draws text with the font, size and render mode it inherits, so with 3 Tr it is hidden.
$hidden = page_pdf(612, 792, "1 0 0 rg 300 300 10 10 re f\nq 1 0 0 1 100 100 cm 3 Tr /Fm Do Q",
    '/XObject << /Fm 6 0 R >>', [form_xobject('BT /F1 40 Tf 10 10 Td (ABC) Tj ET', 200, 100, '/Resources << /Font << /F1 5 0 R >> >> ')]);
function inked_pixels(string $pdf): int
{
    $pixels = Document::fromString($pdf)->page(0)->render(72)->pixels();
    $n = 0;
    for ($i = 0; $i < strlen($pixels); $i += 4) {
        $n += substr($pixels, $i, 3) !== "\xff\xff\xff";
    }
    return $n;
}
$doc = Document::fromString($hidden);
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$saved = $doc->toString();
var_dump(pdf_stream_contains($hidden, '3 Tr'), str_contains(page_stream($saved), 'Tr'));
// Only the red square (100 pixels) is drawn before; the text shows up after.
echo inked_pixels($hidden), " ", inked_pixels($saved) > 100 ? "text visible" : "text hidden", "\n";

echo "-- a tiling pattern PDFium cannot draw is not refused and comes out light grey\n";
$empty = page_pdf(612, 792, "1 0 0 rg 300 300 10 10 re f\n/Pattern cs /P1 scn 10 10 80 50 re f", '/Pattern << /P1 6 0 R >>', [
    stream_obj('1 0 0 rg 0 0 5 5 re f', '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 0 0] '
        . '/XStep 10 /YStep 10 /Resources << >> '),
]);
$doc = Document::fromString($empty);
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$saved = $doc->toString();
// No pattern is written for the square, only the light grey (191) PDFium reports for it.
var_dump(str_contains(page_stream($saved), 'scn'), str_contains(page_stream($saved), 'q .7490196 .7490196 .7490196 rg 0 0 0 RG 10 10 80 50 re f Q'));

echo "-- an edited page loses a font dictionary written inline in its resources\n";
// /F1 is a direct dictionary whose /Widths make W 3000 units wide; written back, it becomes a bare
// << /BaseFont /Subtype /Type >> and the text takes Helvetica's widths. An indirect font is kept.
$fontPdf = fn(string $font, array $extra = []) => build_pdf(array_merge([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 200] /Resources << /Font << /F1 $font >> >> /Contents 4 0 R >>",
    stream_obj("BT /F1 20 Tf 10 100 Td (WWW) Tj ET\n0 0 1 rg 10 10 20 20 re f"),
    '<< /Type /FontDescriptor /FontName /Foo /Flags 32 /FontBBox [0 0 1000 1000] /ItalicAngle 0 /Ascent 800 '
        . '/Descent -200 /CapHeight 700 /StemV 80 >>',
], $extra));
$wide = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /FirstChar 87 /LastChar 87 /Widths [3000] /FontDescriptor 5 0 R >>';
foreach (['inline' => $fontPdf($wide), 'indirect' => $fontPdf('6 0 R', [$wide])] as $name => $pdf) {
    $doc = Document::fromString($pdf);
    $before = $doc->page(0)->object(0)->bounds();
    $doc->page(0)->object(1)->setFillColor(new Color(0, 255, 0));
    $after = Document::fromString($doc->toString())->page(0)->object(0)->bounds();
    printf("%s: text %g..%g, then %g..%g\n", $name, $before->left, $before->right, $after->left, $after->right);
}
?>
--EXPECT--
-- before
PathObject 0 0
ImageObject 150 150
PathObject 300 300
FormXObject 400 400
  PathObject 0 0
  ImageObject 150 150
bool(true)
-- an edited page loses its inline image and its soft mask
PathObject 0 0
PathObject 300 300
FormXObject 400 400
  PathObject 0 0
  ImageObject 150 150
bool(false)
bool(true)
int(1)
-- the form XObject keeps both
bool(true)
-- an unedited page keeps both
PathObject 0 0
ImageObject 150 150
PathObject 300 300
FormXObject 400 400
  PathObject 0 0
  ImageObject 150 150
bool(true)
-- an edited page loses shading-pattern colours, an inherited pattern, Tc, Tw and the miter limit
text 10.168..42.864
text 10.168..28.864
bool(false)
bool(false)
bool(false)
int(0)
bool(true)
bool(true)
-- the form XObject keeps its shading-pattern colour
bool(true)
-- an unedited page keeps them
text 10.168..42.864
bool(true)
-- an edited page loses the text state a form XObject inherits
bool(true)
bool(false)
100 text visible
-- a tiling pattern PDFium cannot draw is not refused and comes out light grey
bool(false)
bool(true)
-- an edited page loses a font dictionary written inline in its resources
inline: text 10.32..148.56, then 10.32..66.32
indirect: text 10.32..148.56, then 10.32..148.56
