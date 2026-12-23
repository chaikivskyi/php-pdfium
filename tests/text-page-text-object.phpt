--TEST--
TextPage::textObject() returns TextObject handles for characters, shares records, resolves nested FormXObjects, and checks bounds and page state
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\Rect;
use Pdfium\TextObject;

echo "-- top-level text objects and generated chars\n";
$doc = Document::fromString(lines_pdf('Hello', 'World'));
$page = $doc->page(0);
$tp = $page->textPage();
$chars = $tp->chars();
$generated = 0;
$matched = 0;
foreach ($chars as $i => $c) {
    $obj = $tp->textObject($i);
    if ($c->generated) {
        $generated++;
        var_dump($obj);
    } else {
        if ($obj instanceof TextObject && str_contains($obj->text(), $c->text)) {
            $matched++;
        } else {
            echo "mismatch at $i\n";
        }
    }
}
echo "generated=$generated matched=$matched total=" . count($chars) . "\n";

$o0 = $tp->textObject(0);
$o1 = $tp->textObject(1);
$o0->setFillColor(new Color(12, 34, 56));
echo 'o1: ', color($o1->fillColor()), "\n";
echo 'page obj 0: ', color($page->object(0)->fillColor()), "\n";

echo "-- out-of-range and empty page\n";
echo_outcome(fn() => $tp->textObject(-1));
echo_outcome(fn() => $tp->textObject($tp->charCount()));
$empty = Document::create()->addPage(100, 100)->textPage();
echo_outcome(fn() => $empty->textObject(0));

echo "-- nested FormXObject (2 levels deep, never listed)\n";
$nestedPdf = objects_pdf(
    'q 1 0 0 1 20 20 cm /Fm1 Do Q',
    [
        'Fm1' => ['q 1 0 0 1 10 10 cm /Fm2 Do Q', '/XObject << /Fm2 7 0 R >>'],
        'Fm2' => ['BT /F1 12 Tf 0 20 Td (Deep) Tj ET', '/Font << /F1 5 0 R >>'],
    ],
);
$doc = Document::fromString($nestedPdf);
$page = $doc->page(0);
$tp = $page->textPage();
$deep = $tp->textObject(0);
var_dump($deep instanceof TextObject, $deep->text());
echo_outcome(fn() => $deep->setFillColor(new Color(1, 2, 3)));
echo_outcome(fn() => $deep->remove());
$deep2 = $tp->textObject(1);
var_dump($deep2 instanceof TextObject, $deep2->text());
echo_outcome(fn() => $deep2->setFillColor(new Color(4, 5, 6)));
echo_outcome(fn() => $deep2->remove());

echo "-- nested FormXObject (outer listed, inner unlisted)\n";
$mixedDoc = Document::fromString($nestedPdf);
$mixedPage = $mixedDoc->page(0);
$outerForm = $mixedPage->objects()[0];
$mixedTp = $mixedPage->textPage();
$mixedDeep = $mixedTp->textObject(0);
var_dump($mixedDeep instanceof TextObject, $mixedDeep->text());
echo_outcome(fn() => $mixedDeep->setFillColor(new Color(7, 8, 9)));
echo_outcome(fn() => $mixedDeep->remove());
$outerForm->remove();
echo_outcome(fn() => $mixedDeep->text());

echo "-- page replaced by clip()\n";
$doc = Document::fromString(lines_pdf('Clip'));
$page = $doc->page(0);
$tp = $page->textPage();
$page->clip(new Rect(0, 0, 612, 792));
echo_outcome(fn() => $tp->textObject(0));

echo "-- page replaced by flatten()\n";
$flatPdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R /Annots [6 0 R] >>',
    stream_obj('BT /F1 12 Tf 72 700 Td (Flat) Tj ET'),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 /AP << /N 7 0 R >> >>',
    form_xobject('0 g 0 0 30 30 re f', 30, 30),
]);
$doc = Document::fromString($flatPdf);
$page = $doc->page(0);
$tp = $page->textPage();
var_dump($page->flatten());
echo_outcome(fn() => $tp->textObject(0));
?>
--EXPECT--
-- top-level text objects and generated chars
NULL
NULL
generated=2 matched=10 total=12
o1: 12,34,56,255
page obj 0: 12,34,56,255
-- out-of-range and empty page
ValueError: Pdfium\TextPage::textObject(): Argument #1 ($index) must be between 0 and 11
ValueError: Pdfium\TextPage::textObject(): Argument #1 ($index) must be between 0 and 11
ValueError: Pdfium\TextPage::textObject(): Argument #1 ($index) must be a character index, but the page has no characters
-- nested FormXObject (2 levels deep, never listed)
bool(true)
string(4) "Deep"
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
bool(true)
string(4) "Deep"
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
-- nested FormXObject (outer listed, inner unlisted)
bool(true)
string(4) "Deep"
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\PdfiumException: Cannot read the text of a detached text object
-- page replaced by clip()
Pdfium\PdfiumException: Page 0 was clipped through another Page: call Document::page() again
-- page replaced by flatten()
bool(true)
Pdfium\PdfiumException: Page 0 was flattened through another Page: call Document::page() again
