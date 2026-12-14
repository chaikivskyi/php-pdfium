--TEST--
A PageObject keeps its page and document alive, cannot be cloned or serialized, and throws once its page is flattened, deleted or lost
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function flat_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [6 0 R] /Resources << /Font << /F1 5 0 R >> /XObject << /Fm1 8 0 R >> >> /Contents 4 0 R >>',
        stream_obj('0 0 5 5 re f /Fm1 Do'),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Type /Annot /Subtype /Square /Rect [20 20 60 60] /AP << /N 7 0 R >> >>',
        form_xobject('0 0 1 rg 0 0 30 30 re f', 40, 40),
        form_xobject('0 0 10 10 re f 1 1 3 3 re f', 100, 100),
    ]);
}

$o = Pdfium\Document::fromString(objects_pdf('0 0 5 5 re f'))->page(0)->object(0);
gc_collect_cycles();
$junk = str_repeat("\xFF", 1 << 20);
var_dump($o->bounds()->right);
echo_outcome(fn() => $o->extra = 1);
echo_outcome(fn() => clone $o);
echo_outcome(fn() => serialize($o));

$form = Pdfium\Document::fromString(objects_pdf('/Fm1 Do', ['Fm1' => ['0 0 7 7 re f', '']]))->page(0)->object(0);
$child = $form->objects()[0];
unset($form);
gc_collect_cycles();
var_dump($child->bounds()->right);

$doc = Pdfium\Document::fromString(flat_pdf());
$page = $doc->page(0);
$other = $doc->page(0);
$objs = $page->objects();
var_dump($objs[0] === $page->object(0), $objs[0] == $page->object(0));
$oldClasses = array_map(fn($x) => get_class($x), $objs);
$otherObjs = $other->objects();
var_dump($oldClasses);
$form = $objs[1];
$child = $form->object(0);
var_dump(count($form->objects()));
var_dump($page->flatten());
echo_outcome(fn() => $objs[0]->bounds());
echo_outcome(fn() => $objs[0]->marks());
echo_outcome(fn() => $form->objects());
echo_outcome(fn() => $form->objectCount());
echo_outcome(fn() => $form->object(0));
echo_outcome(fn() => $child->bounds());
var_dump(count($page->objects()) > count($objs));
$after = $page->object(0);
var_dump($page->flatten());
var_dump($after->bounds()->right);
var_dump(array_map(fn($x) => get_class($x), $otherObjs) === $oldClasses, count($other->objects()) === count($oldClasses));
var_dump($otherObjs[0]->bounds()->right, count($otherObjs[1]->objects()));
$doc->deletePage(0);
echo_outcome(fn() => $objs[0]->bounds());

$doc = Pdfium\Document::fromString(nav_pdf(extra: [stream_obj('0 0 5 5 re f')], pageExtra: ['/Contents 6 0 R', '', '']));
$a = $doc->page(0)->object(0);
$doc->movePages([0], 2);
var_dump($a->bounds()->right);
$doc->deletePage(2);
echo_outcome(fn() => $a->bounds());
?>
--EXPECT--
float(5)
Error: Cannot create dynamic property Pdfium\PathObject::$extra
Error: Trying to clone an uncloneable object of class Pdfium\PathObject
Exception: Serialization of 'Pdfium\PathObject' is not allowed
float(7)
bool(false)
bool(false)
array(2) {
  [0]=>
  string(17) "Pdfium\PathObject"
  [1]=>
  string(18) "Pdfium\FormXObject"
}
int(2)
bool(true)
Pdfium\PdfiumException: The page object is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was flattened; list the objects again
bool(true)
bool(false)
float(5)
bool(true)
bool(true)
float(5)
int(2)
Pdfium\PdfiumException: The page was deleted from its document
float(5)
Pdfium\PdfiumException: The page was deleted from its document
