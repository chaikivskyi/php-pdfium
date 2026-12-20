--TEST--
On a page holding a shading object, bad arguments and encryption are reported before the page is written back, failed edits leave the page unedited, and a deleted or lost edited page no longer blocks a save
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\Matrix;

echo "-- bad arguments come first\n";
$doc = Document::fromString(every_object_pdf());
$doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $doc->extractPages([99]));
$other = Document::fromString(every_object_pdf());
echo_outcome(fn() => $other->insertPages($doc, [99]));
echo_outcome(fn() => $other->insertPages($doc, null, 99));
echo_outcome(fn() => $doc->insertPages($doc, [99]));
// The arguments are fine: the edited page is refused, named without a source within one document.
echo_outcome(fn() => $doc->extractPages([0]));
echo_outcome(fn() => $doc->insertPages($doc, [0]));

echo "-- encryption comes first\n";
$enc = Document::fromFile(__DIR__ . '/fixtures/encrypted-user.pdf', password: 'user');
$last = $enc->pageCount();
$enc->insertPages(Document::fromString(every_object_pdf()));
$enc->page($last)->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $enc->extractPages([$last]));
echo_outcome(fn() => $enc->nUp(612, 792, 2, 1));
echo_outcome(fn() => Document::merge([$enc]));
echo_outcome(fn() => $other->insertPages($enc));
// With removeSecurity the edited page is refused.
echo_outcome(fn() => $enc->extractPages([$last], removeSecurity: true));

echo "-- failed edits leave the page unedited\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$shading = $page->object(3);
echo get_class($shading), "\n";
echo_outcome(fn() => $shading->setMatrix(new Matrix(1, 0, 0, 1, 5, 5)));
echo_outcome(fn() => $page->object(0)->setStrokeWidth(-1));
echo_outcome(fn() => $page->object(0)->setStrokeWidth(NAN));
echo strlen($doc->toString()) > 0 ? "saved\n" : "empty\n";

echo "-- a deleted edited page no longer blocks a save\n";
$doc = Document::fromString(every_object_pdf());
$doc->insertPages(Document::fromString(objects_pdf('0 0 1 rg 10 10 20 20 re f')));
$doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $doc->toString());
$doc->deletePage(0);
echo Document::fromString($doc->toString())->pageCount(), " page saved\n";

echo "-- a lost edited page no longer blocks a save\n";
$shadingRes = '/Shading << /Sh1 << /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] '
    . '/Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >> >>';
$doc = Document::fromString(loop_pdf([], $shadingRes, '1 0 0 rg 0 0 5 5 re f /Sh1 sh'));
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $doc->toString());
echo_outcome(fn() => $doc->movePages([0], 1));
echo_outcome(fn() => $page->object(0)->setFillColor(new Color(0, 0, 255)));
echo strlen($doc->toString()) > 0 ? "saved\n" : "empty\n";
?>
--EXPECT--
-- bad arguments come first
ValueError: Pdfium\Document::extractPages(): Argument #1 ($indexes) must contain only indexes between 0 and 0
ValueError: Pdfium\Document::insertPages(): Argument #2 ($indexes) must contain only indexes between 0 and 0
ValueError: Pdfium\Document::insertPages(): Argument #3 ($index) must be between 0 and 1
ValueError: Pdfium\Document::insertPages(): Argument #2 ($indexes) must contain only indexes between 0 and 0
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
-- encryption comes first
Pdfium\UnsupportedException: The document is encrypted and PDFium cannot encrypt the result; pass removeSecurity: true to extract its pages unencrypted
Pdfium\UnsupportedException: The document is encrypted and PDFium cannot encrypt the result; pass removeSecurity: true to put its pages on sheets unencrypted
Pdfium\UnsupportedException: The document at index 0 is encrypted and PDFium cannot encrypt the result; pass removeSecurity: true to merge it unencrypted
Pdfium\UnsupportedException: The source document is encrypted and its pages leave its encryption; pass removeSecurity: true to insert them
Pdfium\UnsupportedException: Cannot write page 3: PDFium would drop its shading objects
-- failed edits leave the page unedited
Pdfium\ShadingObject
Pdfium\PdfiumException: Cannot set the page object's matrix
ValueError: Pdfium\PageObject::setStrokeWidth(): Argument #1 ($width) must be finite and not negative
ValueError: Pdfium\PageObject::setStrokeWidth(): Argument #1 ($width) must be finite and not negative
saved
-- a deleted edited page no longer blocks a save
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
1 page saved
-- a lost edited page no longer blocks a save
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
Pdfium\PdfiumException: Cannot move the pages: the document's page order is now undefined; load the document again
Pdfium\PdfiumException: The page's position is unknown after a failed edit of its document; load the document again
saved
