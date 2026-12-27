--TEST--
TextPage::runs() groups rotated LTR, RTL, vertical CJK (WMode 1) and zero-advance combining marks while splitting column/line jumps and stacked 1-character rows
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

// 1. Rotated LTR at 0, 45, 90, 180, 270 degrees
foreach ([
    ['0', '1 0 0 1 100 500 Tm'],
    ['45', '0.70710678 0.70710678 -0.70710678 0.70710678 200 200 Tm'],
    ['90', '0 1 -1 0 300 300 Tm'],
    ['180', '-1 0 0 -1 400 400 Tm'],
    ['270', '0 -1 1 0 500 500 Tm'],
] as [$deg, $tm]) {
    show_runs("rot$deg", page_pdf(612, 792, "BT /F1 12 Tf $tm (Hi there) Tj ET"), 'angle');
}

// Rotated 90 deg: wide reading-axis gap and shifted parallel baseline split
show_runs('rot90_split', page_pdf(612, 792, 'BT /F1 12 Tf 0 1 -1 0 300 300 Tm (AA) Tj 60 0 Td (BB) Tj -60 20 Td (CC) Tj ET'), 'angle');

// 2. RTL logical-order Hebrew text placed right-to-left
$rtlSingle = cmap_pdf(
    'BT /F2 12 Tf 200 700 Td (A) Tj -8 0 Td (B) Tj -8 0 Td (C) Tj ET',
    '<41> <05E9>', '<42> <05DC>', '<43> <05D5>'
);
$rs = show_runs('rtl_single', $rtlSingle, 'angle');
var_dump($rs[0]->x === 200.0 && $rs[0]->y === 700.0);

$rtlWords = cmap_pdf(
    'BT /F2 12 Tf 200 700 Td (A) Tj -8 0 Td (B) Tj -11 0 Td (C) Tj -8 0 Td (D) Tj ET',
    '<41> <05E9>', '<42> <05DC>', '<43> <05D5>', '<44> <05DD>'
);
show_runs('rtl_words', $rtlWords, 'angle');

$rtlGap = cmap_pdf(
    'BT /F2 12 Tf 200 700 Td (A) Tj -8 0 Td (B) Tj -40 0 Td (C) Tj -8 0 Td (D) Tj ET',
    '<41> <05E9>', '<42> <05DC>', '<43> <05D5>', '<44> <05DD>'
);
show_runs('rtl_gap', $rtlGap, 'angle');

// Backwards jump after a locked LTR run must split (TJ positive kerning jumps left in stream order)
$ltrBack = page_pdf(612, 792, 'BT /F1 12 Tf 200 700 Td [(Total) 4000 (10)] TJ ET');
show_runs('ltr_back', $ltrBack, 'angle');

// 3. Vertical CJK (WMode 1 / Identity-V)
$cjk = bfchars('<0001> <65E5>', '<0002> <672C>', '<0003> <8A9E>', '<0004> <3099>');
show_runs('vert_0', vertical_pdf('BT /FV 12 Tf 300 700 Td <000100020003> Tj ET', $cjk), 'angle');
show_runs('vert_90', vertical_pdf('BT /FV 12 Tf 0 1 -1 0 300 300 Tm <000100020003> Tj ET', $cjk), 'angle');
show_runs('vert_split', vertical_pdf('BT /FV 12 Tf 300 700 Td <00010002> Tj 0 -48 Td <00030001> Tj -30 48 Td <00020003> Tj ET', $cjk), 'angle');

// Stacked 1-character horizontal table rows must NOT merge vertically
show_runs('stack_12', page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td (1) Tj 0 -12 Td (2) Tj 0 -12 Td (3) Tj ET'), 'angle');
show_runs('stack_18', page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td (1) Tj 0 -18 Td (2) Tj 0 -18 Td (3) Tj ET'), 'angle');

// 4. Zero-advance combining mark on wide base glyph M at run start and mid-run
$combStart = cmap_pdf(
    'BT /F2 12 Tf 72 700 Td (M) Tj 0 0 Td (A) Tj 10 0 Td (x) Tj ET',
    '<41> <0301>'
);
show_runs('comb_start', $combStart, 'angle');

$combMid = cmap_pdf(
    'BT /F2 12 Tf 72 700 Td (aM) Tj 6.672 0 Td (A) Tj 10 0 Td (x) Tj ET',
    '<41> <0301>'
);
show_runs('comb_mid', $combMid, 'angle');

$combRev = cmap_pdf(
    'BT /F2 12 Tf 200 700 Td (A) Tj -8 0 Td (B) Tj 0 0 Td (D) Tj -8 0 Td (C) Tj ET',
    '<41> <05E9>', '<42> <05DC>', '<43> <05D5>', '<44> <05B8>'
);
show_runs('comb_rev', $combRev, 'angle');

show_runs('comb_vert', vertical_pdf('BT /FV 12 Tf 300 700 Td <00010002> Tj 0 -24 Td <0003> Tj 0 0 Td <0004> Tj 0 -12 Td <0001> Tj ET', $cjk), 'angle');
?>
--EXPECT--
rot0: [["Hi there",0,8,0]]
rot45: [["Hi there",0,8,45]]
rot90: [["Hi there",0,8,90]]
rot180: [["Hi there",0,8,180]]
rot270: [["Hi there",0,8,270]]
rot90_split: [["AA",0,2,90],["BB",3,2,90],["CC",7,2,90]]
rtl_single: [["שלו",0,3,0]]
bool(true)
rtl_words: [["של ום",0,5,0]]
rtl_gap: [["של",0,2,0],["ום",3,2,0]]
ltr_back: [["Total",0,5,0],["10",5,2,0]]
vert_0: [["日本語",0,3,0]]
vert_90: [["日本語",0,3,90]]
vert_split: [["日本",0,2,0],["語日",2,2,0],["本語",6,2,0]]
stack_12: [["1",0,1,0],["2",1,1,0],["3",2,1,0]]
stack_18: [["1",0,1,0],["2",1,1,0],["3",2,1,0]]
comb_start: [["Ḿx",0,3,0]]
comb_mid: [["aḾx",0,4,0]]
comb_rev: [["שָלו",0,4,0]]
comb_vert: [["日本語゙",0,4,0]]
