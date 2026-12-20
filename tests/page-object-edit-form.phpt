--TEST--
Setters on an object inside a form XObject throw UnsupportedException, since PDFium cannot save the edit
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

$doc = Document::fromString(every_object_pdf());
$form = $doc->page(0)->object(4);
$child = $form->object(0);
echo_outcome(fn() => $child->setFillColor(new Color(0, 255, 0)));
echo_outcome(fn() => $child->setStrokeColor(new Color(0, 255, 0)));
echo 'fill: ', color($child->fillColor()), "\n";
echo 'stroke: ', color($child->strokeColor()), "\n";

echo "-- nested form\n";
$doc = Document::fromString(objects_pdf('/Fm1 Do', [
    'Fm1' => ['/Fm2 Do', '/XObject << /Fm2 7 0 R >>'],
    'Fm2' => form_xobject('1 0 0 rg 0 0 10 10 re f', 100, 100),
]));
$grandchild = $doc->page(0)->object(0)->object(0)->object(0);
echo_outcome(fn() => $grandchild->setFillColor(new Color(0, 255, 0)));
echo 'fill: ', color($grandchild->fillColor()), "\n";

echo "-- the page is not marked edited\n";
// The page holds a shading, so writing it back would throw.
$doc = Document::fromString(every_object_pdf());
echo_outcome(fn() => $doc->page(0)->object(4)->object(0)->setFillColor(new Color(0, 255, 0)));
$re = Document::fromString($doc->toString());
echo 'saved: ', color($re->page(0)->object(4)->object(0)->fillColor()), "\n";

echo "-- the object is gone before the form guard\n";
$doc = Document::fromString(every_object_pdf());
$child = $doc->page(0)->object(4)->object(0);
$doc->deletePage(0);
echo_outcome(fn() => $child->setFillColor(new Color(0, 255, 0)));
?>
--EXPECT--
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
fill: 0,0,255,255
stroke: 0,0,0,255
-- nested form
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
fill: 255,0,0,255
-- the page is not marked edited
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
saved: 0,0,255,255
-- the object is gone before the form guard
Pdfium\PdfiumException: The page was deleted from its document
