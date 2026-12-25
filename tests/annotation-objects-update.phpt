--TEST--
Annotation::updateObject() writes an object's changes to the appearance, only for objects of this annotation
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\{Bitmap, BitmapFormat, Color, Document, Font, FontType, ImageObject, Matrix, PdfiumException,
    Rect, TextRenderMode, UnsupportedException};

[$red, $blue, $green] = [new Color(255, 0, 0), new Color(0, 0, 255), new Color(0, 255, 0)];
$at = fn(Document $d, int $x, int $y) => pixel_rgba($d->page(0)->render(72), $x, 792 - $y);

$doc = Document::fromString(nav_pdf());
$page = $doc->page(0);
$a = $page->addAnnotation('Stamp', new Rect(100, 100, 400, 400));
$a->appendObject($p = square(110, 110, $red));
$a->appendObject($q = square(150, 110, $red));
$a->appendObject($image = ImageObject::create($doc));

echo "one\n";
$p->setFillColor($blue);
var_dump($at($doc, 120, 120), $at(reopen($doc), 120, 120));
$a->updateObject($p);
var_dump($at($doc, 120, 120), $at(reopen($doc), 120, 120), $at($doc, 160, 120));

echo "both\n";
$p->setFillColor($green);
$q->setFillColor($blue);
$a->updateObject($p);
var_dump($at(reopen($doc), 120, 120), $at(reopen($doc), 160, 120));

echo "transform\n";
$q->transform(new Matrix(1, 0, 0, 1, 0, 40));
$a->updateObject($q);
var_dump($at(reopen($doc), 160, 120), $at(reopen($doc), 160, 160));

echo "setActive(false)\n";
$q->setActive(false);
$a->updateObject($q);
var_dump($q->isActive(), $at($doc, 160, 160), $at(reopen($doc), 160, 160));

echo "image\n";
$image->setMatrix(new Matrix(40, 0, 0, 40, 200, 200));
$jpeg = Bitmap::create(4, 4, BitmapFormat::Bgr);
$jpeg->fillRect($blue, 0, 0, 4, 4);
file_put_contents($file = tempnam(sys_get_temp_dir(), 'jpg'), $jpeg->toJpeg(100));
$image->loadJpegFile($file);
unlink($file);
$a->updateObject($image);
foreach ([$doc, reopen($doc)] as $d) {
    [$r, $g, $b] = explode(',', $at($d, 220, 220));
    var_dump($r < 10 && $g < 10 && $b > 245);
}

echo "text\n";
$text = text_object($doc, Font::load($doc, font_file(), FontType::TrueType), 'I', 110, 300);
$a->appendObject($text);
$right = fn() => reopen($doc)->page(0)->annotation(0)->objects()[3]->bounds()->right;
$narrow = $right();
$text->setText('IIIIIIII');
var_dump($right() === $narrow);
$a->updateObject($text);
var_dump($right() > $narrow + 20);

echo "not this annotation's\n";
$stamp = Document::fromString(appearance_pdf('0 0 5 5 re f /Fm Do', 'Stamp', '/XObject << /Fm 8 0 R >>',
    [form_xobject('0 0 5 5 re f', 100, 100)]));
$first = $stamp->page(0)->annotation(0);
$second = $stamp->page(0)->annotation(0);
[$own, $form] = $first->objects();
$stamp->page(0)->insertObject($onPage = square(0, 0, $red));
$before = $first->appearance();
foreach (['detached' => square(0, 0, $red), 'on a page' => $onPage, 'in a form' => $form->objects()[0],
    'second Annotation' => $second->objects()[0]] as $label => $o) {
    expect_throws($label, ValueError::class, fn() => $first->updateObject($o), 'must be an object of this annotation');
}
var_dump($first->appearance() === $before);
$first->updateObject($own);

echo "clipping text\n";
$before = $a->appearance();
$text->setRenderMode(TextRenderMode::FillClip);
expect_throws('update', UnsupportedException::class, fn() => $a->updateObject($text), 'PDFium would drop its clipping text');
var_dump($a->appearance() === $before);
$text->setRenderMode(TextRenderMode::Fill);

echo "CMYK\n";
$cmyk = Document::fromString(appearance_pdf('0 1 1 0 k 10 10 20 20 re f'));
$pixel = $at($cmyk, 20, 20);
$c = $cmyk->page(0)->annotation(0);
$c->updateObject($c->objects()[0]);
[$r, $g, $b] = explode(',', $at(reopen($cmyk), 20, 20));
var_dump($c->appearance() !== '0 1 1 0 k 10 10 20 20 re f', abs($r - explode(',', $pixel)[0]) <= 40 && $g <= 40 && $b <= 40);
var_dump(preg_match('/ rg\b/', $c->appearance()), preg_match('/ k\b/', $c->appearance()));

echo "stale\n";
$a->setAppearance('0 0 9 9 re f');
expect_throws('update', PdfiumException::class, fn() => $a->updateObject($p),
    "The annotation's appearance changed since its objects were read: get the annotation again");
var_dump($a->appearance());

echo "type\n";
$plain = $page->addAnnotation('Square', new Rect(0, 0, 10, 10));
expect_throws('update', UnsupportedException::class, fn() => $plain->updateObject($p),
    'PDFium cannot edit the objects of a Square annotation; it can for Stamp and Ink');
?>
--EXPECT--
one
string(11) "255,0,0,255"
string(11) "255,0,0,255"
string(11) "0,0,255,255"
string(11) "0,0,255,255"
string(11) "255,0,0,255"
both
string(11) "0,255,0,255"
string(11) "0,0,255,255"
transform
string(15) "255,255,255,255"
string(11) "0,0,255,255"
setActive(false)
bool(false)
string(11) "0,0,255,255"
string(11) "0,0,255,255"
image
bool(true)
bool(true)
text
bool(true)
bool(true)
not this annotation's
detached: ok
on a page: ok
in a form: ok
second Annotation: ok
bool(true)
clipping text
update: ok
bool(true)
CMYK
bool(true)
bool(true)
int(1)
int(0)
stale
update: ok
string(12) "0 0 9 9 re f"
type
update: ok
