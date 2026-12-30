--TEST--
TextPage::runs() splits where the text direction changes, keeps combining marks with their base, trims Unicode spaces, and measures Type 3 fonts and tall fonts at the size they draw
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function placed(array $glyphs, string ...$map): string
{
    $content = 'BT /F2 12 Tf';
    foreach ($glyphs as [$text, $x, $y]) {
        $content .= " 1 0 0 1 $x $y Tm ($text) Tj";
    }
    return cmap_pdf("$content ET", ...$map);
}

function courier_pdf(string $content, string ...$map): string
{
    return str_replace('/BaseFont /Helvetica /ToUnicode', '/BaseFont /Courier /ToUnicode', cmap_pdf($content, ...$map));
}

$hebrew = ['<41> <05E9>', '<42> <05DC>', '<43> <05D5>'];
show_runs('rtl_number', placed([['A', 200, 700], ['B', 192, 700], ['C', 184, 700], ['12', 166, 700]], ...$hebrew));
show_runs('rtl_number_rtl', placed([['A', 200, 700], ['B', 192, 700], ['C', 184, 700], ['12', 166, 700], ['A', 154, 700], ['B', 146, 700]], ...$hebrew));
show_runs('rtl_digit', placed([['A', 200, 700], ['B', 192, 700], ['5', 182, 700], ['A', 170, 700], ['B', 162, 700]], ...$hebrew));
show_runs('arabic_digits', placed([['A', 200, 700], ['B', 192, 700], ['CD', 174, 700]], '<41> <0634>', '<42> <0644>', '<43> <0661>', '<44> <0662>'));
show_runs('ltr_rtl', placed([['OK', 72, 700], ['A', 102, 700], ['B', 94, 700]], ...$hebrew));

show_runs('ligature_in_rtl', placed([['A', 200, 700], ['B', 192, 700], ['C', 184, 700], ['Dt', 170, 700], ['A', 158, 700], ['B', 150, 700]], '<44> <00660069>', ...$hebrew));
show_runs('ligature_in_ltr', placed([['OK', 72, 700], ['A', 99, 700], ['D', 91, 700]], '<44> <06440627>', ...$hebrew));
show_runs('ligature_starts_rtl', placed([['OK', 72, 700], ['D', 101, 700], ['A', 93, 700], ['ok', 111, 700]], '<44> <06440627>', ...$hebrew));
show_runs('actual_text_in_rtl', cmap_pdf('BT /F2 12 Tf 1 0 0 1 200 700 Tm (A) Tj 1 0 0 1 192 700 Tm (B) Tj 1 0 0 1 164 700 Tm /Span <</ActualText (find)>> BDC (find) Tj EMC 1 0 0 1 152 700 Tm (A) Tj 1 0 0 1 144 700 Tm (B) Tj ET', ...$hebrew));
show_runs('ligature_only', placed([['A', 200, 700], ['B', 192, 700], ['D', 182, 700], ['A', 170, 700]], '<44> <00660069>', ...$hebrew));

foreach (['.' => 180.7, '5' => 177.4, '!' => 180.7] as $last => $x) {
    show_runs('rtl_last', placed([['A', 200, 700], ['B', 192, 700], ['C', 184, 700], [(string) $last, $x, 700], ['A', 200, 680], ['B', 192, 680]], ...$hebrew));
}

show_runs('mark_shifted', placed([['xM', 72, 700], ['A', 81, 700], ['y', 88, 700]], '<41> <0301>'));
show_runs('mark_raised', placed([['xM', 72, 700], ['A', 81, 705], ['y', 88, 700]], '<41> <0301>'));
show_runs('mark_rtl', placed([['A', 200, 700], ['B', 192, 700], ['D', 194, 704], ['C', 184, 700]], '<44> <064E>', ...$hebrew));

show_runs('mark_first', placed([['A', 200, 700], ['D', 191, 700], ['B', 190, 700], ['C', 182, 700]], '<44> <05B8>', ...$hebrew));
show_runs('mark_first_in_run', placed([['D', 191, 700], ['B', 190, 700], ['C', 182, 700]], '<44> <05B8>', ...$hebrew));
show_runs('mark_other_font', courier_pdf('BT /F1 12 Tf 1 0 0 1 72 700 Tm (xe) Tj /F2 12 Tf 1 0 0 1 78 700 Tm (A) Tj /F1 12 Tf 1 0 0 1 84.7 700 Tm (y) Tj ET', '<41> <0301>'));

show_runs('mark_starts_smaller', courier_pdf('BT /F1 48 Tf 72 700 Td (Big) Tj /F2 8 Tf 228 0 Td [(Ab) -3000 (cd)] TJ ET', '<41> <0301>'));

foreach (['(Hello ) Tj', '(Hello) Tj'] as $before) {
    $runs = show_runs('mark_starts_word', courier_pdf("BT /F1 12 Tf 72 700 Td $before /F2 12 Tf (ABC) Tj ET", '<41> <093F>', '<42> <0915>', '<43> <0924>'));
    var_dump(array_column($runs, 'fontName') === ['Helvetica', 'Courier']);
}
foreach ([['0.70711 0.70711 -0.70711 0.70711', '0.7071 0.70712 -0.70712 0.7071', 212.73], ['1 0.0002 -0.0002 1', '1 -0.0002 0.0002 1', 0]] as [$first, $second, $x]) {
    $y = $x ?: 200;
    $x = $x ?: 218;
    show_runs('angle_rounding', page_pdf(612, 792, "BT /F1 12 Tf $first 200 200 Tm (Hel) Tj $second $x $y Tm (lo) Tj ET"));
}
show_runs('angle_change', page_pdf(612, 792, 'BT /F1 12 Tf 1 0 0 1 200 200 Tm (Hel) Tj 0.99985 0.01745 -0.01745 0.99985 218 200 Tm (lo) Tj ET'));

$tex = fn(string $content, string $accent) => page_pdf(612, 792, "BT /FT 12 Tf 72 700 Td $content TJ ET", '/Font << /FT 6 0 R >>', [
    '<< /Type /Font /Subtype /Type1 /BaseFont /CMR10 /FirstChar 65 /LastChar 122 /Widths [' . str_repeat('750 ', 26) . str_repeat('500 ', 6) . str_repeat('556 ', 26) . '] /FontDescriptor 7 0 R /ToUnicode 8 0 R >>',
    '<< /Type /FontDescriptor /FontName /CMR10 /Flags 4 /FontBBox [0 -250 1000 750] /ItalicAngle 0 /Ascent 700 /Descent -200 /CapHeight 700 /StemV 80 >>',
    cmap_stream('FF', bfchars("<5E> <$accent>") . ' 2 beginbfrange <41> <5A> <0041> <61> <7A> <0061> endbfrange'),
]);
foreach (['00A8', '00B4', '02C6'] as $accent) {
    show_runs('tex_accent', $tex('[(f^) 528 (ur)]', $accent));
    show_runs('tex_accent', $tex('[(K^) 640 (OLN)]', $accent));
    show_runs('tex_accent', $tex('[(^) 528 (uber)]', $accent));
}
show_runs('backticks', page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td (say ``````x`` or `y`) Tj ET'));
show_runs('mark_before_ltr', cmap_pdf('BT /F2 12 Tf 72 700 Td (x) Tj 1 0 0 1 81.6 700 Tm (A) Tj 1 0 0 1 78 700 Tm (My) Tj ET', '<41> <0301>'));
show_runs('mark_before_rtl', placed([['A', 200, 700], ['D', 191, 704], ['B', 190, 700], ['C', 182, 700]], '<44> <05B8>', ...$hebrew));
show_runs('mark_before_rotated', cmap_pdf('BT /F2 12 Tf 0 1 -1 0 296 75 Tm (A) Tj 0 1 -1 0 300 74 Tm (My) Tj ET', '<41> <0301>'), 'x', 'y');
show_runs('backtick_first', cmap_pdf('BT /F2 12 Tf 72 700 Td (AyA) Tj ET', '<41> <0060>'), 'x', 'y');
show_runs('rtl_list', placed([['1', 200, 700], ['.', 196.7, 700], ['A', 185, 700], ['B', 177, 700]], ...$hebrew));
show_runs('rtl_brackets', placed([['\\(', 200, 700], ['5', 193.3, 700], ['\\)', 189.3, 700], ['A', 178, 700], ['B', 170, 700]], ...$hebrew));
show_runs('ltr_brackets_back', page_pdf(612, 792, 'BT /F1 12 Tf 200 700 Td [(1) 1500 (.) -100 (ab)] TJ ET'));

show_runs('rtl_accents', placed([['A', 240, 700], ['B', 232, 700], ['D', 228, 700], ['D', 224, 700], ['D', 220, 700], ['D', 216, 700], ['D', 212, 700], ['C', 204, 700], ['A', 196, 700]], '<44> <00B4>', ...$hebrew));
$pdf = page_pdf(612, 792, 'BT /F1 12 Tf 1 0 0 1 72 700 Tm (Hel) Tj 0.99999877 0.0015708 -0.0015708 0.99999877 90 700 Tm [(lo) -12000 (100)] TJ ET');
$runs = show_runs('angle_after_gap', $pdf);
var_dump($runs[0]->angle, $runs[1]->angle === Pdfium\Document::fromString($pdf)->page(0)->textPage()->chars()[$runs[1]->index]->angle);

$actual = fn(string $matrix, string $before, string $word, string $after) => page_pdf(612, 792, "BT /F1 12 Tf $matrix 200 300 Tm ($before) Tj /Span <</ActualText ($word)>> BDC ($word) Tj EMC ($after) Tj ET");
foreach (['1 0 0 1', '0 1 -1 0', '.7071068 .7071068 -.7071068 .7071068', '1 0 .25 1'] as $matrix) {
    show_runs('actual_text', $actual($matrix, '', 'Hello', ' world'));
    show_runs('actual_text', $actual($matrix, 'Say ', 'difficult', ' world again'));
}

$runs = show_runs('ideographic_spaces', cmap_pdf('BT /F2 12 Tf 72 700 Td (AabAcdA) Tj ET', '<41> <3000>'));
$plain = Pdfium\Document::fromString(cmap_pdf('BT /F2 12 Tf 72 700 Td (AabAcdA) Tj ET', '<41> <3000>'))->page(0)->textPage()->chars();
var_dump($runs[0]->looseBox->left === $plain[1]->looseBox->left);
foreach (['3000', '2003', '1680', '202F', '205F'] as $space) {
    show_runs("only_$space", cmap_pdf('BT /F2 12 Tf 72 700 Td (AA) Tj ET', "<41> <$space>"));
}

$type3 = fn(string $content) => page_pdf(612, 792, $content, '/Font << /T3 6 0 R >>', [
    '<< /Type /Font /Subtype /Type3 /FontMatrix [1 0 0 1 0 0] /FontBBox [0 0 50 70] /FirstChar 97 /LastChar 100 /Widths [50 50 50 50] /CharProcs << /a 7 0 R >> /Encoding << /Type /Encoding /Differences [97 /a /a /a /a] >> /Resources << >> /ToUnicode 8 0 R >>',
    stream_obj('50 0 0 0 50 70 d1 0 0 40 60 re f'),
    cmap_stream('FF', bfchars('<61> <0061>', '<62> <0062>', '<63> <0063>', '<64> <0064>')),
]);
show_runs('type3', $type3('BT /T3 1 Tf 0.12 0 0 0.12 72 700 Tm [(ab) -3000 (cd)] TJ ET'));
show_runs('type3_columns', $type3('BT /T3 1 Tf 0.12 0 0 0.12 72 700 Tm [(ab) -300000 (cd)] TJ ET'));

foreach ([[1900, -900], [500, 0]] as [$ascent, $descent]) {
    foreach (['1 0 0 1', '.8660254 .5 -.5 .8660254', '.7071068 .7071068 -.7071068 .7071068', '-.7071068 .7071068 -.7071068 -.7071068'] as $matrix) {
        show_runs("font_height_$ascent", page_pdf(612, 792, "BT /FT 12 Tf $matrix 300 300 Tm (Hello you) Tj 100 0 Td (x) Tj ET", '/Font << /FT 6 0 R >>', [
            '<< /Type /Font /Subtype /TrueType /BaseFont /Foo /FirstChar 32 /LastChar 126 /Widths [' . str_repeat('600 ', 95) . '] /FontDescriptor 7 0 R /Encoding /WinAnsiEncoding >>',
            "<< /Type /FontDescriptor /FontName /Foo /Flags 32 /FontBBox [0 $descent 1000 $ascent] /ItalicAngle 0 /Ascent $ascent /Descent $descent /CapHeight 700 /StemV 80 >>",
        ]));
    }
}

show_runs('tall_ascent', page_pdf(612, 792, 'BT /FT 12 Tf 72 700 Td (Item) Tj 65 0 Td (100) Tj 0 -14 Td (x) Tj ET', '/Font << /FT 6 0 R >>', [
    '<< /Type /Font /Subtype /TrueType /BaseFont /Foo /FirstChar 32 /LastChar 126 /Widths [' . str_repeat('600 ', 95) . '] /FontDescriptor 7 0 R /Encoding /WinAnsiEncoding >>',
    '<< /Type /FontDescriptor /FontName /Foo /Flags 32 /FontBBox [0 -500 1000 4500] /ItalicAngle 0 /Ascent 4500 /Descent -500 /CapHeight 700 /StemV 80 >>',
]));
show_runs('type3_small', str_replace('[1 0 0 1 0 0]', '[0.001 0 0 0.001 0 0]', $type3('BT /T3 120 Tf 72 700 Td (ab) Tj 60 0 Td (cd) Tj ET')));

$long = Pdfium\Document::fromString(page_pdf(612, 792, 'BT /FL 12 Tf 72 700 Td (a) Tj ET', '/Font << /FL 6 0 R >>', [
    '<< /Type /Font /Subtype /Type1 /BaseFont (' . str_repeat('F', 5000000) . ') >>',
]))->page(0)->textPage();
gc_mem_caches();
$base = memory_get_usage(true);
$thrown = 0;
$names = [];
for ($extra = 1; $extra <= 24; $extra++) {
    ini_set('memory_limit', (string) ($base + ($extra << 20)));
    try {
        $names[strlen($long->runs()[0]->fontName)] = true;
    } catch (Pdfium\MemoryException) {
        $thrown++;
    }
    gc_mem_caches();
}
var_dump($thrown > 0, array_keys($names));
?>
--EXPECT--
rtl_number: [["שלו",0,3],["12",4,2]]
rtl_number_rtl: [["שלו",0,3],["12",4,2],["של",7,2]]
rtl_digit: [["של 5 של",0,7]]
arabic_digits: [["شل",0,2],["١٢",2,2]]
ltr_rtl: [["OK",0,2],["של",3,2]]
ligature_in_rtl: [["שלו",0,3],["fit",4,3],["של",8,2]]
ligature_in_ltr: [["OK",0,2],["שال",2,3]]
ligature_starts_rtl: [["OK",0,2],["الש",3,3],["ok",6,2]]
actual_text_in_rtl: [["של",0,2],["find",3,4],["של",8,2]]
ligature_only: [["שלfi ש",0,6]]
rtl_last: [["שלו.",0,4],["של",6,2]]
rtl_last: [["שלו5",0,4],["של",6,2]]
rtl_last: [["שלו!",0,4],["של",6,2]]
mark_shifted: [["xḾy",0,4]]
mark_raised: [["xḾy",0,4]]
mark_rtl: [["שَלו",0,4]]
mark_first: [["שָלו",0,4]]
mark_first_in_run: [["ָלו",0,3]]
mark_other_font: [["xéy",0,4]]
mark_starts_smaller: [["Big",0,3],["́b",4,2],["cd",7,2]]
mark_starts_word: [["Hello",0,5],["िकत",6,3]]
bool(true)
mark_starts_word: [["Hello",0,5],["िकत",5,3]]
bool(true)
angle_rounding: [["Hello",0,5]]
angle_rounding: [["Hello",0,5]]
angle_change: [["Hel",0,3],["lo",3,2]]
tex_accent: [["f¨ur",0,4]]
tex_accent: [["K¨OLN",0,5]]
tex_accent: [["¨uber",0,5]]
tex_accent: [["f´ur",0,4]]
tex_accent: [["K´OLN",0,5]]
tex_accent: [["´uber",0,5]]
tex_accent: [["fˆur",0,4]]
tex_accent: [["KˆOLN",0,5]]
tex_accent: [["ˆuber",0,5]]
backticks: [["say ‘‘‘‘‘‘x‘‘ or ‘y‘",0,20]]
mark_before_ltr: [["xMý",0,4]]
mark_before_rtl: [["שָלו",0,4]]
mark_before_rotated: [["́My",0,3,300,75]]
backtick_first: [["`y`",0,3,72,700]]
rtl_list: [[".1",0,2],["של",3,2]]
rtl_brackets: [[")5( של",0,6]]
ltr_brackets_back: [["1",0,1],[".ab",1,3]]
rtl_accents: [["של́́́́́וש",0,9]]
angle_after_gap: [["Hello",0,5],["100",6,3]]
float(0)
bool(true)
actual_text: [["Hello world",0,11]]
actual_text: [["Say difficult world again",0,25]]
actual_text: [["Hello world",0,11]]
actual_text: [["Say difficult world again",0,25]]
actual_text: [["Hello world",0,11]]
actual_text: [["Say difficult world again",0,25]]
actual_text: [["Hello world",0,11]]
actual_text: [["Say difficult world again",0,25]]
ideographic_spaces: [["ab　cd",1,5]]
bool(true)
only_3000: []
only_2003: []
only_1680: []
only_202F: []
only_205F: []
type3: [["abcd",0,4]]
type3_columns: [["ab",0,2],["cd",3,2]]
font_height_1900: [["Hello you",0,9],["x",10,1]]
font_height_1900: [["Hello you",0,9],["x",11,1]]
font_height_1900: [["Hello you",0,9],["x",11,1]]
font_height_1900: [["Hello you",0,9],["x",11,1]]
font_height_500: [["Hello you",0,9],["x",10,1]]
font_height_500: [["Hello you",0,9],["x",11,1]]
font_height_500: [["Hello you",0,9],["x",11,1]]
font_height_500: [["Hello you",0,9],["x",11,1]]
tall_ascent: [["Item",0,4],["100",5,3],["x",9,1]]
type3_small: [["ab",0,2],["cd",3,2]]
bool(true)
array(1) {
  [0]=>
  int(5000000)
}
