--TEST--
Annotation::objects() reads the normal appearance's page objects, which keep their annotation open
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\Color, Pdfium\Document, Pdfium\Rect;

$page = Document::fromString(nav_pdf())->page(0);
foreach (['Stamp' => true, 'Ink' => true, 'Square' => false, 'Text' => false] as $type => $want) {
    $a = $page->addAnnotation($type, new Rect(0, 0, 100, 100));
    var_dump($a->supportsObjects() === $want, $a->objects() === [], $a->objectCount() === 0);
    expect_throws('object(0)', ValueError::class, fn() => $a->object(0), 'must be a page object index, but the annotation has no objects');
}
foreach (['Stamp', 'Square'] as $type) {
    echo "$type\n";
    $doc = Document::fromString(appearance_pdf('1 0 0 rg 10 10 20 20 re f /Fm Do', $type,
        '/XObject << /Fm 8 0 R >>', [form_xobject('0 0 5 5 re f', 100, 100)]));
    [$page, $other] = [$doc->page(0), $doc->page(0)];
    $a = $page->annotation(0);
    var_dump($a->objectCount(), $a->object(1)->object(0)->bounds()->right);
    foreach ([-1, 2] as $index) {
        expect_throws("object($index)", ValueError::class, fn() => $a->object($index), 'must be between 0 and 1');
    }
    [$path, $form] = $a->objects();
    var_dump($path::class, color($path->fillColor()), $path->bounds()->left, $path->isDetached());
    var_dump($form::class, count($form->objects()), $form->objects()[0]->isDetached());
    $before = pdf_saved($doc);
    $path->setFillColor(new Color(0, 0, 255));
    var_dump(color($a->object(0)->fillColor()), pdf_saved($doc) === $before);
    $other->insertObject(Pdfium\PathObject::fromRect(new Rect(0, 0, 5, 5)));
    var_dump($other->objectCount());
    expect_throws('insert on page', ValueError::class, fn() => $page->insertObject($path), 'must be a detached page object');
    expect_throws('remove', Pdfium\UnsupportedException::class, fn() => $path->remove(), 'Annotation::removeObject()');
    expect_throws('edit in form', Pdfium\UnsupportedException::class, fn() => $form->objects()[0]->setFillColor(new Color(0, 0, 0)), 'inside a form XObject');
    $child = $form->objects()[0];
    unset($doc, $page, $other, $a, $form);
    gc_collect_cycles();
    var_dump($path->bounds()->left, $child->bounds()->right);
}

echo "removed\n";
$page = Document::fromString(appearance_pdf('0 0 5 5 re f /Fm Do', 'Stamp', '/XObject << /Fm 8 0 R >>',
    [form_xobject('0 0 5 5 re f', 100, 100)]))->page(0);
$a = $page->annotation(0);
[$o, $form] = $a->objects();
$child = $form->objects()[0];
$page->removeAnnotation(0);
foreach (['object' => fn() => $o->bounds(), 'edit' => fn() => $o->setFillColor(new Color(0, 0, 0)),
    'form' => fn() => $form->objects(), 'child' => fn() => $child->bounds(), 'objects' => fn() => $a->objects(),
    'objectCount' => fn() => $a->objectCount(), 'object()' => fn() => $a->object(0),
    'supportsObjects' => fn() => $a->supportsObjects()] as $label => $fn) {
    expect_throws($label, Pdfium\PdfiumException::class, $fn, 'The annotation was removed from its page');
}

echo "clipped page\n";
$page = Document::fromString(appearance_pdf('0 0 5 5 re f'))->page(0);
$a = $page->annotation(0);
$o = $a->objects()[0];
$page->clip(new Rect(0, 0, 100, 100));
var_dump($a->type(), $o->bounds()->right, count($a->objects()));

echo "text\n";
$page = Document::fromString(appearance_pdf('BT /F1 20 Tf 10 10 Td (Hi) Tj ET', 'Stamp', '/Font << /F1 8 0 R >>',
    [HELVETICA]))->page(0);
$text = $page->annotation(0)->objects()[0];
var_dump($text::class, $text->renderedBitmap() !== null, $text->font()->baseName());
expect_throws('text()', Pdfium\PdfiumException::class, fn() => $text->text(), "Cannot read the text of an annotation's text object");

echo "image\n";
$page = Document::fromString(appearance_pdf('q 50 0 0 50 0 0 cm /Im Do Q', 'Stamp', '/XObject << /Im 8 0 R >>',
    [image_xobject()]))->page(0);
$image = $page->annotation(0)->objects()[0];
var_dump($image::class, $image->renderedBitmap() !== null, round($image->metadata()->horizontalDpi, 2));

echo "loadJpegString()\n";
$doc = Document::fromString(appearance_pdf('q 50 0 0 50 0 0 cm /Im Do Q', 'Stamp', '/XObject << /Im 8 0 R >>',
    [image_xobject()]));
[$page, $other] = [$doc->page(0), $doc->page(0)];
$image = $page->annotation(0)->objects()[0];
$image->loadJpegString(Pdfium\Bitmap::create(2, 2, Pdfium\BitmapFormat::Bgr)->toJpeg());
var_dump($image->pixelWidth());
$other->insertObject(Pdfium\PathObject::fromRect(new Rect(0, 0, 5, 5)));
var_dump($other->objectCount());
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
object(0): ok
bool(true)
bool(true)
bool(true)
object(0): ok
bool(true)
bool(true)
bool(true)
object(0): ok
bool(true)
bool(true)
bool(true)
object(0): ok
Stamp
int(2)
float(5)
object(-1): ok
object(2): ok
string(17) "Pdfium\PathObject"
string(11) "255,0,0,255"
float(10)
bool(false)
string(18) "Pdfium\FormXObject"
int(1)
bool(false)
string(11) "0,0,255,255"
bool(true)
int(1)
insert on page: ok
remove: ok
edit in form: ok
float(10)
float(5)
Square
int(2)
float(5)
object(-1): ok
object(2): ok
string(17) "Pdfium\PathObject"
string(11) "255,0,0,255"
float(10)
bool(false)
string(18) "Pdfium\FormXObject"
int(1)
bool(false)
string(11) "0,0,255,255"
bool(true)
int(1)
insert on page: ok
remove: ok
edit in form: ok
float(10)
float(5)
removed
object: ok
edit: ok
form: ok
child: ok
objects: ok
objectCount: ok
object(): ok
supportsObjects: ok
clipped page
string(5) "Stamp"
float(5)
int(1)
text
string(17) "Pdfium\TextObject"
bool(true)
string(9) "Helvetica"
text(): ok
image
string(18) "Pdfium\ImageObject"
bool(true)
float(1.44)
loadJpegString()
int(2)
int(1)
