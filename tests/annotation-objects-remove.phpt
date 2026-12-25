--TEST--
Annotation::removeObject() destroys the object: everything held for it throws, the rest keeps working
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\{Color, Document, Font, FontType, PdfiumException, Rect, TextObject, UnsupportedException};

const GONE = 'The page object is gone: it was removed from its annotation';
const FONT_GONE = 'The font is gone: its text object was removed from its annotation';
[$red, $blue] = [new Color(255, 0, 0), new Color(0, 0, 255)];
$png = fn(Document $d) => $d->page(0)->render(72)->toPng();
$left = fn($o) => $o->segments()[0]->point->x;
$blank = $png(Document::fromString(page_pdf(612, 792, '')));
$nested = fn(int $forms) => Document::fromString(objects_pdf(str_repeat('/Fm1 Do ', $forms), [
    'Fm1' => ['0 0 1 rg 50 0 10 10 re f /Fm2 Do', '/XObject << /Fm2 7 0 R >>'],
    'Fm2' => form_xobject('1 0 0 rg 0 0 10 10 re f BT /F1 12 Tf 20 20 Td (x) Tj ET', 100, 100,
        '/Resources << /Font << /F1 5 0 R >> >> '),
]));

$doc = $nested(1);
$page = $doc->page(0);
$a = $page->addAnnotation('Stamp', new Rect(0, 0, 400, 400));
$square = square(200, 200, $red);
$text = text_object($doc, Font::load($doc, font_file(), FontType::TrueType), 'Stamp', 250, 250);
$form = $page->removeObject(0);
foreach ([$square, $text, $form] as $o) {
    $a->appendObject($o);
}
$font = $text->font();
[$child, $inner] = $form->objects();
[$grandchild, $innerText] = $inner->objects();
$innerFont = $innerText->font();
$other = $page->annotation(0);
$otherSquare = $other->objects()[0];
var_dump($png($doc) !== $blank, $font->baseName() !== '', $innerFont->baseName());

echo "index\n";
$empty = $page->addAnnotation('Stamp', new Rect(0, 0, 9, 9));
expect_throws('-1', ValueError::class, fn() => $a->removeObject(-1), 'must be between 0 and 2');
expect_throws('count', ValueError::class, fn() => $a->removeObject(3), 'must be between 0 and 2');
expect_throws('no objects', ValueError::class, fn() => $empty->removeObject(0),
    'must be a page object index, but the annotation has no objects');
var_dump(count($a->objects()), color($grandchild->fillColor()));

echo "form\n";
$a->removeObject(2);
foreach (['form' => $form, 'child' => $child, 'inner form' => $inner, 'grandchild' => $grandchild,
    'inner text' => $innerText] as $label => $o) {
    expect_throws($label, PdfiumException::class, fn() => $o->bounds(), GONE);
}
expect_throws('form objects()', PdfiumException::class, fn() => $form->objects(), GONE);
expect_throws('inner font', PdfiumException::class, fn() => $innerFont->baseName(), FONT_GONE);
var_dump(count($a->objects()), $left($square), $text->fontSize(), $font->baseName() !== '');

echo "another Annotation object\n";
expect_throws('remove', PdfiumException::class, fn() => $other->removeObject(0), 'get the annotation again');
var_dump($left($otherSquare));

echo "text\n";
$a->removeObject(1);
expect_throws('text', PdfiumException::class, fn() => $text->fontSize(), GONE);
expect_throws('font', PdfiumException::class, fn() => $font->baseName(), FONT_GONE);
expect_throws('font of a new object', PdfiumException::class, fn() => TextObject::create($doc, $font, 20), FONT_GONE);
var_dump(count($a->objects()), $left($square));

echo "square\n";
$a->removeObject(0);
var_dump($a->objects(), $png($doc) === $blank, $png(reopen($doc)) === $blank);
expect_throws('append', PdfiumException::class, fn() => $a->appendObject($square), GONE);
expect_throws('insert', PdfiumException::class, fn() => $page->insertObject($square), GONE);
expect_throws('update', PdfiumException::class, fn() => $a->updateObject($square), GONE);
expect_throws('remove', PdfiumException::class, fn() => $square->remove(), GONE);
expect_throws('none left', ValueError::class, fn() => $a->removeObject(0), 'the annotation has no objects');

echo "append after removing everything\n";
$a->appendObject($again = square(200, 200, $blue));
var_dump(count($a->objects()), $left($again), pixel_rgba(reopen($doc)->page(0)->render(72), 210, 792 - 210));

echo "nobody holds it\n";
$a->appendObject(square(230, 200, $red));
$a->appendObject($last = square(260, 200, $red));
$last->setFillColor($blue);
$a->removeObject(1);
var_dump($left($again), $left($last), count($a->objects()));
$render = reopen($doc)->page(0)->render(72);
var_dump(pixel_rgba($render, 240, 792 - 210), pixel_rgba($render, 270, 792 - 210));

echo "only an object inside it is held\n";
$doc = $nested(1);
$a = $doc->page(0)->addAnnotation('Stamp', new Rect(0, 0, 400, 400));
$a->appendObject($doc->page(0)->removeObject(0));
$grandchild = $a->objects()[0]->object(1)->object(0);
$a->removeObject(0);
expect_throws('grandchild', PdfiumException::class, fn() => $grandchild->fillColor(), GONE);

echo "reused addresses\n";
$doc = $nested(50);
$page = $doc->page(0);
$a = $page->addAnnotation('Stamp', new Rect(0, 0, 400, 400));
$held = [];
$right = 0;
for ($i = 0; $i < 50; $i++) {
    $a->appendObject($o = square($i, 0, $red));
    $a->appendObject($form = $page->removeObject(0));
    $held[] = [$o, $form, $form->object(0), $form->object(1), $form->object(1)->object(0)];
    $a->removeObject(1);
    $a->removeObject(0);
    for ($j = 0; $j < 5; $j++) {
        $a->appendObject(square($i + $j, 100, $blue));
    }
    $lefts = array_map($left, $a->objects());
    $right += $lefts === array_map(floatval(...), range($i, $i + 4));
    for ($j = 0; $j < 5; $j++) {
        $a->removeObject(0);
    }
}
$gone = 0;
foreach (array_merge(...$held) as $o) {
    try {
        $o->bounds();
    } catch (PdfiumException $e) {
        $gone += $e->getMessage() === GONE;
    }
}
var_dump($right, $gone, $a->objects());

echo "refused\n";
$plain = $page->addAnnotation('Square', new Rect(0, 0, 10, 10));
expect_throws('type', UnsupportedException::class, fn() => $plain->removeObject(0),
    'PDFium cannot edit the objects of a Square annotation; it can for Stamp and Ink');
$a->appendObject($kept = square(7, 7, $red));
$a->setAppearance('0 0 9 9 re f');
expect_throws('stale', PdfiumException::class, fn() => $a->removeObject(0),
    "The annotation's appearance changed since its objects were read: get the annotation again");
var_dump($a->appearance(), $left($kept));

$a = Document::fromString(appearance_pdf('/Sh1 sh', resources: SHADING_RESOURCES))->page(0)->annotation(0);
[$only] = $a->objects();
expect_throws('the only object PDFium would drop', UnsupportedException::class, fn() => $a->removeObject(0),
    "Cannot write the annotation's appearance: PDFium would drop its shading objects");
var_dump($a->appearance(), count($a->objects()), $only->isDetached());
?>
--EXPECT--
bool(true)
bool(true)
string(9) "Helvetica"
index
-1: ok
count: ok
no objects: ok
int(3)
string(11) "255,0,0,255"
form
form: ok
child: ok
inner form: ok
grandchild: ok
inner text: ok
form objects(): ok
inner font: ok
int(2)
float(200)
float(20)
bool(true)
another Annotation object
remove: ok
float(200)
text
text: ok
font: ok
font of a new object: ok
int(1)
float(200)
square
array(0) {
}
bool(true)
bool(true)
append: ok
insert: ok
update: ok
remove: ok
none left: ok
append after removing everything
int(1)
float(200)
string(11) "0,0,255,255"
nobody holds it
float(200)
float(260)
int(2)
string(15) "255,255,255,255"
string(11) "0,0,255,255"
only an object inside it is held
grandchild: ok
reused addresses
int(50)
int(250)
array(0) {
}
refused
type: ok
stale: ok
string(12) "0 0 9 9 re f"
float(7)
the only object PDFium would drop: ok
string(7) "/Sh1 sh"
int(1)
bool(false)
