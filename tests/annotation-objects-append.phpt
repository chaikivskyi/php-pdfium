--TEST--
Annotation::appendObject() builds a Stamp from path, image and text objects, live and after reopening
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\{Bitmap, BitmapFormat, Color, Document, Font, FontType, ImageObject, Rect, UnsupportedException};

[$red, $green] = [new Color(255, 0, 0), new Color(0, 255, 0)];
$area = new Rect(100, 100, 300, 300);

$doc = Document::fromString(nav_pdf());
$page = $doc->page(0);
$a = $page->addAnnotation('Stamp', $area);
$square = square(110, 110, $red);
$image = image_object($doc, Bitmap::fromPixels(str_repeat("\x00\xff\x00", 4), 2, 2, BitmapFormat::Bgr, 6), 150, 150);
$text = text_object($doc, Font::load($doc, font_file(), FontType::TrueType), 'Stamp', 110, 250);
$bounds = $text->bounds();
foreach ([$square, $image, $text] as $o) {
    $a->appendObject($o);
    var_dump($o->isDetached());
}
foreach (['live' => $doc, 'reopened' => reopen($doc)] as $label => $d) {
    echo "$label\n";
    $p = $d->page(0);
    $render = $p->render(72);
    echo pixel_rgba($render, 120, 792 - 120), ' ', pixel_rgba($render, 170, 792 - 170), "\n";
    $inked = $p->render(72, $bounds)->pixels();
    var_dump(strspn($inked, "\xff") < strlen($inked));
    var_dump(count($p->annotation(0)->objects()), $p->objectCount());
}
var_dump(count($a->objects()), $page->objectCount());

echo "removed from a page\n";
$page->insertObject($moved = square(200, 110, $green));
$moved->remove();
$a->appendObject($moved);
var_dump($moved->isDetached(), $page->objectCount(), pixel_rgba($page->render(72), 210, 792 - 120));

echo "empty image\n";
$a->appendObject($empty = ImageObject::create($doc));
var_dump($empty->isDetached(), count($a->objects()), $page->render(72)->width());
var_dump(count(reopen($doc)->page(0)->annotation(0)->objects()));

echo "Ink\n";
$ink = $page->addAnnotation('Ink', new Rect(400, 400, 500, 500));
$ink->appendObject(square(410, 410, $red));
var_dump(pixel_rgba(reopen($doc)->page(0)->render(72), 420, 792 - 420));

echo "a hidden object is written all the same\n";
$hidden = square(440, 440, $red);
$hidden->setActive(false);
$ink->appendObject($hidden);
var_dump($hidden->isActive(), pixel_rgba(reopen($doc)->page(0)->render(72), 450, 792 - 450));

echo "refused\n";
$page->insertObject($onPage = square(0, 0, $red));
$detached = 'must be a detached page object';
$other = $page->addAnnotation('Stamp', $area);
expect_throws('on a page', ValueError::class, fn() => $a->appendObject($onPage), $detached);
expect_throws('in this annotation', ValueError::class, fn() => $a->appendObject($square), $detached);
expect_throws('in another annotation', ValueError::class, fn() => $other->appendObject($square), $detached);
expect_throws('other document', ValueError::class, fn() => $a->appendObject(ImageObject::create(Document::create())),
    "must belong to this annotation's document");
var_dump(count($a->objects()), count($other->objects()), $onPage->isDetached());

$plain = $page->addAnnotation('Square', $area);
$free = square(0, 0, $red);
expect_throws('type', UnsupportedException::class, fn() => $plain->appendObject($free),
    'PDFium cannot edit the objects of a Square annotation; it can for Stamp and Ink');
var_dump($free->isDetached());
$page->insertObject($free);
var_dump($free->isDetached(), $page->objectCount());

echo "lifetime\n";
$late = square(5, 5, $red);
$other->appendObject($late);
$page->removeAnnotation($other->index());
unset($doc, $page, $a, $other, $ink, $plain, $p, $d);
gc_collect_cycles();
var_dump(color($square->fillColor()));
expect_throws('annotation removed', Pdfium\PdfiumException::class, fn() => $late->bounds(), 'The annotation was removed from its page');
?>
--EXPECT--
bool(false)
bool(false)
bool(false)
live
255,0,0,255 0,255,0,255
bool(true)
int(3)
int(0)
reopened
255,0,0,255 0,255,0,255
bool(true)
int(3)
int(0)
int(3)
int(0)
removed from a page
bool(false)
int(0)
string(11) "0,255,0,255"
empty image
bool(false)
int(5)
int(612)
int(4)
Ink
string(11) "255,0,0,255"
a hidden object is written all the same
bool(false)
string(11) "255,0,0,255"
refused
on a page: ok
in this annotation: ok
in another annotation: ok
other document: ok
int(5)
int(0)
bool(false)
type: ok
bool(true)
bool(false)
int(2)
lifetime
string(11) "255,0,0,255"
annotation removed: ok
