--TEST--
PDFium quirks: $subsetFonts damages text inside a form XObject, an annotation or a tiling pattern whose font the page text also uses, symbol fonts loaded with $cid false, and symbol fonts already on an extracted page
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\PageXObject;

function compare(string $label, Document $doc, bool $text = true): void
{
    [$full, $subset] = array_map(fn($s) => $doc->toString(subsetFonts: $s), [false, true]);
    [$a, $b] = array_map(fn($pdf) => Document::fromString($pdf)->page(0), [$full, $subset]);
    echo "$label: ", $text ? json_encode($a->text()) . ' ' . json_encode($b->text()) . ' ' : '',
        strlen($subset) < strlen($full) ? 'smaller' : 'same size', ', ',
        $a->render(72)->pixels() === $b->render(72)->pixels() ? 'same look' : 'other look', "\n";
}

$doc = Document::create();
$doc->addPage(300, 300);
add_text($doc, $doc->page(0), Font::load($doc, font_file(), FontType::TrueType), 'xyz', 100);
$sheet = $doc->nUp(600, 300, 2, 1);
add_text($sheet, $sheet->page(0), $sheet->page(0)->object(0)->objects()[0]->font(), 'ABC', 200);
compare('shared with a form', $sheet);
$sheet = reopen($sheet);
compare('extracted', $sheet->extractPages([0]));
$again = reopen($sheet->extractPages([0]));
add_text($again, $again->page(0), Font::load($again, font_file('PdfiumTestShared.ttf'), FontType::TrueType, false), 'A-B', 50);
compare('reopened, then stamped', $again);

$codes = fn(string $s) => '<' . implode('', array_map(fn($c) => sprintf('%04X', ord($c) - 0x1F), str_split($s))) . '> Tj';
$fonts = '/Resources << /Font << /F1 5 0 R >> >>';
$annotated = Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] $fonts /Contents 4 0 R /Annots [9 0 R] >>",
    stream_obj("BT /F1 20 Tf 20 200 Td {$codes('ABC')} ET"),
    '<< /Type /Font /Subtype /Type0 /BaseFont /PdfiumTestText /Encoding /Identity-H /DescendantFonts [6 0 R] >>',
    '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /PdfiumTestText /DW 600 /CIDToGIDMap /Identity'
        . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor 7 0 R >>',
    '<< /Type /FontDescriptor /FontName /PdfiumTestText /Flags 4 /FontBBox [0 -200 600 800] /ItalicAngle 0'
        . ' /Ascent 800 /Descent -200 /CapHeight 800 /StemV 80 /FontFile2 8 0 R >>',
    stream_obj(font_file()),
    '<< /Type /Annot /Subtype /Stamp /Rect [20 50 120 100] /F 4 /AP << /N 10 0 R >> >>',
    form_xobject("BT /F1 20 Tf 10 10 Td {$codes('xyz')} ET", 100, 50, $fonts),
]));
compare('shared with an annotation', $annotated);
compare('shared with an annotation, extracted', $annotated->extractPages([0]));

$source = Document::create();
add_text($source, $source->addPage(300, 300), Font::load($source, font_file(), FontType::TrueType), 'ABC', 200);
$source = reopen($source);
foreach ([false, true] as $reuse) {
    $doc = Document::create();
    $page = $doc->addPage(300, 300);
    $stamp = $page->stamp(PageXObject::fromPage($doc, $source, 0));
    $font = $reuse ? $stamp->object(0)->font() : Font::load($doc, font_file(), FontType::TrueType);
    add_text($doc, $page, $font, 'XYZ', 100);
    compare($reuse ? "stamp, text in the stamp's font" : 'stamp, text in another font', $doc);
}

function simple_font_pdf(string $font, int $flags, string $content = '', string $resources = '', array $extra = []): string
{
    return build_pdf(array_merge([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Resources << /Font << /F1 5 0 R >> $resources >> /Contents 4 0 R >>",
        stream_obj("BT /F1 20 Tf 20 200 Td (ABC) Tj ET $content"),
        "<< /Type /Font /Subtype /TrueType /BaseFont /$font /FirstChar 65 /LastChar 90 /Widths ["
            . implode(' ', array_fill(0, 26, 600)) . '] /FontDescriptor 6 0 R >>',
        "<< /Type /FontDescriptor /FontName /$font /Flags $flags /FontBBox [0 -200 600 800] /ItalicAngle 0"
            . ' /Ascent 800 /Descent -200 /CapHeight 800 /StemV 80 /FontFile2 7 0 R >>',
        stream_obj(font_file("$font.ttf")),
    ], $extra));
}

$tile = stream_obj('BT /F1 20 Tf 2 5 Td (XYZ) Tj ET', '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1'
    . ' /BBox [0 0 40 25] /XStep 40 /YStep 25 /Resources << /Font << /F1 5 0 R >> >> ');
foreach ([
    'plain font' => simple_font_pdf('PdfiumTestText', 32),
    'shared with a tiling pattern' => simple_font_pdf('PdfiumTestText', 32, '/Pattern cs /P1 scn 0 0 200 100 re f', '/Pattern << /P1 8 0 R >>', [$tile]),
    'symbol font' => simple_font_pdf('PdfiumTestSymbol', 4),
] as $label => $pdf) {
    $doc = Document::fromString($pdf);
    compare("$label, opened", $doc);
    compare("$label, extracted", $doc->extractPages([0]));
}

foreach ([true, false] as $own) {
    $doc = Document::create();
    $doc->addPage(300, 300);
    $symbol = $own
        ? Font::loadCidType2($doc, font_file('PdfiumTestSymbol.ttf'), to_unicode_cmap([1 => 0x41, 2 => 0x42, 3 => 0x43]), pack('n*', 0, 1, 2, 3))
        : Font::load($doc, font_file('PdfiumTestSymbol.ttf'), FontType::TrueType, false);
    add_text($doc, $doc->page(0), $symbol, $own ? [1, 2, 3] : 'ABC', 100);
    compare($own ? 'symbol, loadCidType2()' : 'symbol, single-byte', $doc, $own);
}
?>
--EXPECT--
shared with a form: "xyz\r\nABC" "YZ[\r\nABC" smaller, other look
extracted: "xyz\r\nABC" "YZ[\r\nABC" smaller, other look
reopened, then stamped: "xyz\r\nABC\r\nA-B" "xyz\r\nABC\r\nA-B" smaller, same look
shared with an annotation: "\"#$" "\"#$" same size, same look
shared with an annotation, extracted: "\"#$" "\"#$" smaller, other look
stamp, text in another font: "ABC\r\nXYZ" "ABC\r\nXYZ" smaller, same look
stamp, text in the stamp's font: "ABC\r\nXYZ" "\"#$\r\nXYZ" smaller, other look
plain font, opened: "ABC" "ABC" same size, same look
plain font, extracted: "ABC" "ABC" smaller, same look
shared with a tiling pattern, opened: "ABC" "ABC" same size, same look
shared with a tiling pattern, extracted: "ABC" "ABC" smaller, other look
symbol font, opened: "ABC" "ABC" same size, same look
symbol font, extracted: "ABC" "ABC" smaller, other look
symbol, loadCidType2(): "ABC" "ABC" smaller, same look
symbol, single-byte: smaller, other look
