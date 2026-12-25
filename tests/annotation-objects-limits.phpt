--TEST--
PDFium quirks: what editing an annotation's page objects does to its rectangle, matrix, shared streams, strokes and fonts
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Annotation, Bitmap, BitmapFormat, Color, Document, Font, FontType, Page, Point, Rect,
    TextRenderMode, UnsupportedException};

[$red, $green, $blue] = [new Color(255, 0, 0), new Color(0, 255, 0), new Color(0, 0, 255)];

/** The colour at each "x,y" point, live and after reopening. */
function show(Document $doc, string ...$points): void
{
    foreach (['live' => $doc, 'reopened' => reopen($doc)] as $label => $d) {
        $render = $d->page(0)->render(72);
        echo "  $label:";
        foreach ($points as $p) {
            [$x, $y] = explode(',', $p);
            echo " $p ", match (pixel_rgba($render, (int) $x, 792 - (int) $y)) {
                '255,0,0,255' => 'red',
                '0,255,0,255' => 'green',
                '0,0,255,255' => 'blue',
                '255,255,255,255' => 'blank',
                default => 'other',
            };
        }
        echo "\n";
    }
}

/** Whether anything is drawn in the rectangle. */
function inked(Page $page, Rect $r): bool
{
    static $blank = null;
    $blank ??= Document::fromString(nav_pdf())->page(0);
    return $page->render(72, $r)->pixels() !== $blank->render(72, $r)->pixels();
}

function stamp(Document $doc, ?Rect $r = null): Annotation
{
    return $doc->page(0)->addAnnotation('Stamp', $r ?? new Rect(100, 100, 300, 300));
}

function rect(Rect $r): string
{
    return "$r->left,$r->bottom,$r->right,$r->top";
}

echo "outside the rectangle\n";
$doc = Document::fromString(nav_pdf());
$a = stamp($doc, new Rect(100, 100, 200, 200));
$a->appendObject(square(110, 110, $red));
$a->appendObject(square(250, 110, $blue));
show($doc, '115,115', '150,115', '260,115');
echo "setRect() stretches\n";
$a->setRect(new Rect(100, 100, 300, 200));
show($doc, '115,115', '150,115', '260,115');
echo "an append is stretched too\n";
$a->appendObject(square(150, 150, $green));
show($doc, '155,160', '220,160');
echo "clearAppearance() starts over in the new rectangle\n";
$a->clearAppearance();
$doc->page(0)->annotation(0)->appendObject(square(250, 110, $blue));
show($doc, '115,115', '260,115');

echo "setBorder()\n";
$a = $doc->page(0)->annotation(0);
$a->setBorder(0, 0, 1);
var_dump($doc->page(0)->annotation(0)->objects(), $a->hasKey('AP'));
show($doc, '260,115');

echo "shared appearance stream\n";
$shared = fn() => Document::fromString(nav_pdf(extra: [
    '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /AP << /N 8 0 R >> >>',
    '<< /Type /Annot /Subtype /Stamp /Rect [300 0 500 200] /AP << /N 8 0 R >> >>',
    form_xobject('1 0 0 rg 10 10 20 20 re f', 200, 200),
], pageExtra: ['/Annots [6 0 R 7 0 R]', '', '']));
$doc = $shared();
$doc->page(0)->annotation(0)->appendObject(square(50, 50, $blue));
show($doc, '60,60', '360,60');
echo "both read first\n";
$doc = $shared();
[$a, $b] = $doc->page(0)->annotations();
$a->objects();
$b->objects();
$a->appendObject(square(50, 50, $blue));
$o = square(100, 50, $green);
expect_throws('second edit', Pdfium\PdfiumException::class, fn() => $b->appendObject($o), 'get the annotation again');
$doc->page(0)->annotation(1)->appendObject($o);
show($doc, '60,60', '110,60', '360,60', '410,60');

echo "appearance states\n";
$widths = fn($a) => implode('+', array_map(fn($o) => $o->bounds()->right, $a->objects())) ?: 'none';
foreach ([['A', 'B'], ['Off', 'B']] as $names) {
    foreach (['', '/AS ()', '/AS /B', '/AS /Missing', '/AS /Missing /V /B', '/V /B', '/V (Missing)'] as $select) {
        $doc = Document::fromString(states_pdf($select, '0 0 20 20 re f', '0 0 30 30 re f', first: $names[0]));
        $a = $doc->page(0)->annotation(0);
        echo '  ', implode(',', $names), ' [', $select, ']: ', $widths($a);
        $a->appendObject(square(50, 50, $blue));
        foreach ($names as $name) {
            $page = reopen($doc)->page(0);
            $page->annotation(0)->setStringValue('AS', $name);
            echo ", $name ", $widths($page->annotation(0));
        }
        echo "\n";
    }
}

echo "bounds() of a fromRect() path\n";
$doc = Document::fromString(nav_pdf());
$a = stamp($doc);
$a->appendObject($o = square(110, 110, $red));
echo '  ', rect($o->bounds()), ' ', rect($doc->page(0)->annotation(0)->objects()[0]->bounds()), "\n";

echo "Ink, never rendered\n";
$stroke = [new Point(110, 110), new Point(290, 290)];
$line = new Rect(190, 190, 210, 210);
foreach ([false, true] as $rendered) {
    $doc = Document::fromString(nav_pdf());
    $page = $doc->page(0);
    $ink = $page->addAnnotation('Ink', new Rect(100, 100, 300, 300));
    $ink->addInkStroke($stroke);
    if ($rendered) {
        echo "Ink, rendered before\n";
        $page->render(72);
    }
    $ink->appendObject(square(110, 250, $blue));
    show($doc, '120,260');
    var_dump(inked($page, $line), inked(reopen($doc)->page(0), $line), count($ink->inkStrokes()));
}

echo "/Matrix\n";
foreach (['1 0 0 1 50 0', '2 0 0 1 0 0', '0 1 -1 0 0 0'] as $matrix) {
    $make = fn() => Document::fromString(nav_pdf(extra: [
        '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /AP << /N 7 0 R >> >>',
        form_xobject('1 0 0 rg 10 10 20 40 re f', 200, 200, "/Matrix [$matrix] "),
    ], pageExtra: ['/Annots [6 0 R]', '', '']));
    $png = fn(Document $d) => $d->page(0)->render(72)->toPng();
    $doc = $make();
    [$before, $saved] = [$png($doc), pdf_saved($doc)];
    [$o] = $doc->page(0)->annotation(0)->objects();
    $kept = $png($doc) === $before && $png(reopen($doc)) === $before && pdf_saved($doc) === $saved;
    $doc->page(0)->annotation(0)->appendObject(square(100, 150, $blue));
    echo "  $matrix: objects() ", $kept ? 'changes nothing' : 'changes the document', ', append ',
        str_contains($doc->toString(), "/Matrix[ $matrix]") ? 'keeps the matrix' : 'changes the matrix', ', bounds ', rect($o->bounds()), "\n";
    show($doc, ...($matrix === '0 1 -1 0 0 0' ? ['170,20', '40,110', '110,160'] : ['20,30', '110,160']));
}

echo "getting past a refusal\n";
$refused = [
    'clipping text' => ['BT /F1 60 Tf 7 Tr 10 100 Td (W) Tj ET', '/Font << /F1 8 0 R >>',
        HELVETICA, fn($o) => $o->setRenderMode(TextRenderMode::Fill)],
    'pattern' => ['/Pattern cs /P1 scn 10 10 80 80 re f', '/Pattern << /P1 8 0 R >>',
        stream_obj('1 0 0 rg 0 0 5 5 re f', '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 10 10]'
            . ' /XStep 10 /YStep 10 /Resources << >> '), fn($o) => $o->setFillColor($green)],
    'shading' => ['/Sh1 sh', SHADING_RESOURCES, 'null', null],
];
foreach ($refused as $label => [$content, $resources, $extra, $fix]) {
    $doc = Document::fromString(appearance_pdf($content, 'Stamp', $resources, [$extra]));
    $a = $doc->page(0)->annotation(0);
    expect_throws($label, UnsupportedException::class, fn() => $a->updateObject($a->objects()[0]), 'PDFium would drop');
    if ($fix) {
        $fix($o = $a->objects()[0]);
        $a->updateObject($o);
    } else {
        $a->clearAppearance();
        $doc->page(0)->annotation(0)->appendObject(square(50, 50, $blue));
    }
    var_dump(count(reopen($doc)->page(0)->annotation(0)->objects()));
}

echo "content lost without an error\n";
$lossy = [
    'inline image' => ["q 50 0 0 50 0 0 cm BI /W 1 /H 1 /CS /RGB /BPC 8 ID \xff\x00\x00 EI Q", '', [], new Rect(10, 10, 40, 40)],
    'character spacing' => ['BT /F1 20 Tf 60 Tc 10 100 Td (HH) Tj ET', '/Font << /F1 8 0 R >>',
        [HELVETICA], new Rect(80, 95, 110, 120)],
];
foreach ($lossy as $label => [$content, $resources, $extra, $where]) {
    $doc = Document::fromString(appearance_pdf($content, 'Stamp', $resources, $extra));
    echo "  $label: ", inked($doc->page(0), $where) ? 'drawn' : 'missing';
    $doc->page(0)->annotation(0)->appendObject(square(150, 150, $blue));
    echo ', after an append ', inked($doc->page(0), $where) ? 'drawn' : 'missing', "\n";
}

echo "\$subsetFonts\n";
$area = new Rect(105, 240, 180, 275);
foreach (['stamp only', 'a second load() on the page', 'the same Font on the page'] as $case) {
    $doc = Document::fromString(nav_pdf());
    $font = Font::load($doc, font_file(), FontType::TrueType);
    stamp($doc)->appendObject(text_object($doc, $font, 'xyz', 110, 250));
    if ($case !== 'stamp only') {
        $second = $case === 'the same Font on the page' ? $font : Font::load($doc, font_file(), FontType::TrueType);
        add_text($doc, $doc->page(0), $second, 'AB', 500);
    }
    echo "  $case:";
    foreach ([false, true] as $subset) {
        echo inked(reopen($doc, $subset)->page(0), $area) ? ' drawn' : ' missing';
    }
    echo "\n";
}

echo "iccProfile()\n";
foreach (['', '/Resources << >>'] as $resources) {
    $a = Document::fromString(nav_pdf(extra: [
        '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /AP << /N 7 0 R >> >>',
        form_xobject('q 50 0 0 50 0 0 cm /Im Do Q', 200, 200, '/Resources << /XObject << /Im 8 0 R >> >> '),
        image_xobject(cs: '[/ICCBased 9 0 R]'),
        stream_obj(icc_profile(), '/N 3 '),
    ], pageExtra: ["/Annots [6 0 R] $resources", '', '']))->page(0)->annotation(0);
    var_dump($a->objects()[0]->iccProfile() === ($resources === '' ? null : icc_profile()));
}

echo "flatten() and page copies\n";
$solid = Bitmap::create(4, 4, BitmapFormat::Bgr);
$solid->fillRect($green, 0, 0, 4, 4);
$make = function () use ($red, $solid): Document {
    $doc = Document::fromString(nav_pdf());
    $a = stamp($doc);
    $a->appendObject(square(110, 110, $red));
    $a->appendObject(image_object($doc, $solid, 150, 150));
    $a->appendObject(text_object($doc, Font::load($doc, font_file(), FontType::TrueType), 'xyz', 110, 250));
    return $doc;
};
$png = fn(Document $d) => $d->page(0)->render(72)->toPng();
$doc = $make();
$drawn = $png($doc);
show($doc, '120,120', '170,170');
var_dump(inked($doc->page(0), $area));
$page = $doc->page(0);
$page->flatten();
var_dump($page->annotationCount(), $page->render(72)->toPng() === $drawn, $png(reopen($doc)) === $drawn);
$doc = $make();
$copy = Document::create();
$copy->insertPages($doc);
unset($doc);
var_dump(count($copy->page(0)->annotation(0)->objects()), $png($copy) === $drawn, $png(reopen($copy)) === $drawn);
$copy->page(0)->annotation(0)->appendObject(square(200, 110, $blue));
show($copy, '120,120', '210,120');
echo "flatten() without updateObject()\n";
$doc = Document::fromString(nav_pdf());
stamp($doc)->appendObject($o = square(110, 110, $red));
$o->setFillColor($blue);
$doc->page(0)->flatten();
show($doc, '120,120');
?>
--EXPECT--
outside the rectangle
  live: 115,115 red 150,115 blank 260,115 blank
  reopened: 115,115 red 150,115 blank 260,115 blank
setRect() stretches
  live: 115,115 blank 150,115 red 260,115 blank
  reopened: 115,115 blank 150,115 red 260,115 blank
an append is stretched too
  live: 155,160 blank 220,160 green
  reopened: 155,160 blank 220,160 green
clearAppearance() starts over in the new rectangle
  live: 115,115 blank 260,115 blue
  reopened: 115,115 blank 260,115 blue
setBorder()
array(0) {
}
bool(false)
  live: 260,115 blank
  reopened: 260,115 blank
shared appearance stream
  live: 60,60 blue 360,60 blue
  reopened: 60,60 blue 360,60 blue
both read first
second edit: ok
  live: 60,60 blue 110,60 green 360,60 blue 410,60 green
  reopened: 60,60 blue 110,60 green 360,60 blue 410,60 green
appearance states
  A,B []: none, A 70, B 70
  A,B [/AS ()]: none, A 70, B 70
  A,B [/AS /B]: 30, A 20, B 30+70
  A,B [/AS /Missing]: none, A 70, B 70
  A,B [/AS /Missing /V /B]: none, A 70, B 70
  A,B [/V /B]: 30, A 20, B 30+70
  A,B [/V (Missing)]: none, A 70, B 70
  Off,B []: 20, Off 20+70, B 30
  Off,B [/AS ()]: 20, Off 20+70, B 30
  Off,B [/AS /B]: 30, Off 20, B 30+70
  Off,B [/AS /Missing]: none, Off 70, B 70
  Off,B [/AS /Missing /V /B]: none, Off 70, B 70
  Off,B [/V /B]: 30, Off 20, B 30+70
  Off,B [/V (Missing)]: 20, Off 20+70, B 30
bounds() of a fromRect() path
  0,0,0,0 110,110,130,130
Ink, never rendered
  live: 120,260 blue
  reopened: 120,260 blue
bool(false)
bool(false)
int(1)
Ink, rendered before
  live: 120,260 blue
  reopened: 120,260 blue
bool(true)
bool(true)
int(1)
/Matrix
  1 0 0 1 50 0: objects() changes nothing, append keeps the matrix, bounds 10,10,30,50
  live: 20,30 red 110,160 blue
  reopened: 20,30 red 110,160 blue
  2 0 0 1 0 0: objects() changes nothing, append keeps the matrix, bounds 10,10,30,50
  live: 20,30 red 110,160 blue
  reopened: 20,30 red 110,160 blue
  0 1 -1 0 0 0: objects() changes nothing, append keeps the matrix, bounds 10,10,30,50
  live: 170,20 red 40,110 blue 110,160 blank
  reopened: 170,20 red 40,110 blue 110,160 blank
getting past a refusal
clipping text: ok
int(1)
pattern: ok
int(1)
shading: ok
int(1)
content lost without an error
  inline image: drawn, after an append missing
  character spacing: drawn, after an append missing
$subsetFonts
  stamp only: drawn drawn
  a second load() on the page: drawn drawn
  the same Font on the page: drawn missing
iccProfile()
bool(true)
bool(true)
flatten() and page copies
  live: 120,120 red 170,170 green
  reopened: 120,120 red 170,170 green
bool(true)
int(0)
bool(true)
bool(true)
int(3)
bool(true)
bool(true)
  live: 120,120 red 210,120 blue
  reopened: 120,120 red 210,120 blue
flatten() without updateObject()
  live: 120,120 red
  reopened: 120,120 red
