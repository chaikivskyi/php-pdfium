--TEST--
A Page taken while its page holds unwritten edits shares the edited copy; an edit or flatten through another copy loaded before them throws, as does one through a copy whose page was since written back or flattened; copying pages writes back only the pages it copies; merge() names the source it cannot write
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

$shading = '/Shading << /Sh1 << /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] '
    . '/Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >> >>';

// Page 0 holds two paths; page 1 a path and a shading, which a write-back of page 1 refuses.
function two_pages_pdf(string $shading): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 5 0 R >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << $shading >> /Contents 6 0 R >>",
        stream_obj('1 0 0 rg 10 10 20 20 re f 1 0 0 rg 40 40 20 20 re f'),
        stream_obj('1 0 0 rg 10 10 20 20 re f /Sh1 sh'),
    ]);
}

function fills(Document $doc, int $index): string
{
    return implode(' ', array_map(fn($o) => color($o->fillColor()), $doc->page($index)->objects()));
}

echo "-- chained edits through page() land in one copy\n";
$doc = Document::fromString(two_pages_pdf($shading));
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$doc->page(0)->object(1)->setFillColor(new Color(0, 255, 0));
echo fills($doc, 0), "\n";
echo fills(Document::fromString($doc->toString()), 0), "\n";

echo "-- after a refused save, removing through a new Page lets it be written\n";
$doc = Document::fromString(two_pages_pdf($shading));
$doc->page(1)->object(0)->setFillColor(new Color(0, 0, 255));
echo_outcome(fn() => $doc->toString());
$doc->page(1)->object(1)->remove();
echo fills(Document::fromString($doc->toString()), 1), "\n";

echo "-- a second copy loaded before the edit refuses to be edited\n";
$doc = Document::fromString(two_pages_pdf($shading));
$a = $doc->page(0);
$b = $doc->page(0);
$bObject = $b->object(1);
$a->object(0)->setFillColor(new Color(0, 0, 255));
$removed = $a->removeObject(1);
echo_outcome(fn() => $bObject->setFillColor(new Color(0, 255, 0)));
echo_outcome(fn() => $bObject->remove());
echo_outcome(fn() => $b->removeObject(0));
echo_outcome(fn() => $b->insertObject($removed));
echo_outcome(fn() => $b->flatten());
// Argument errors come first.
echo_outcome(fn() => $b->insertObject($removed, 5));
var_dump($removed->isDetached(), $b->objectCount());
echo "reads still work: ", color($bObject->fillColor()), "\n";
echo "the edited copy: ", fills($doc, 0), "\n";
$doc->toString();
echo "-- once written back, the older copy is out of date\n";
echo_outcome(fn() => $bObject->setFillColor(new Color(0, 255, 0)));
echo_outcome(fn() => $b->flatten());
echo "a new Page sees the written content: ", fills($doc, 0), "\n";
$doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
echo fills(Document::fromString($doc->toString()), 0), "\n";

echo "-- flattening outdates the Pages that shared the flattened copy\n";
// A path and a square annotation, which flattening turns into a form XObject on the page.
$annotated = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Contents 4 0 R /Annots [5 0 R] >>',
    stream_obj('1 0 0 rg 10 10 20 20 re f'),
    '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 /AP << /N 6 0 R >> >>',
    form_xobject('0 g 0 0 30 30 re f', 30, 30),
]);
foreach (['page()' => fn($doc) => $doc->page(0), 'the page iterator' => fn($doc) => $doc->pages()->current()] as $how => $take) {
    $doc = Document::fromString($annotated);
    $a = $doc->page(0);
    $a->object(0)->setFillColor(new Color(0, 0, 255));
    $shared = $take($doc);
    var_dump($a->flatten(), $a->objectCount());
    echo "$how: ";
    echo_outcome(fn() => $shared->objects());
    echo_outcome(fn() => $shared->removeObject(0));
    echo_outcome(fn() => $shared->flatten());
    echo 'saved: ', Document::fromString($doc->toString())->page(0)->objectCount(), "\n";
}

echo "-- flattening through one copy outdates the others\n";
$doc = Document::fromString(annot_pdf());
$a = $doc->page(0);
$b = $doc->page(0);
var_dump($a->flatten());
echo_outcome(fn() => $b->flatten());

echo "-- copying pages writes back only the pages copied\n";
$doc = Document::fromString(two_pages_pdf($shading));
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$doc->page(1)->object(0)->setFillColor(new Color(0, 0, 255));
$out = $doc->extractPages([0]);
echo 'extractPages([0]): ', fills(Document::fromString($out->toString()), 0), "\n";
$dest = Document::create();
$dest->insertPages($doc, [0]);
echo 'insertPages($doc, [0]): ', fills(Document::fromString($dest->toString()), 0), "\n";
echo_outcome(fn() => $doc->extractPages([1]));
echo_outcome(fn() => Document::create()->insertPages($doc));
echo_outcome(fn() => $doc->toString());

echo "-- merge() names the source it cannot write\n";
$good = Document::fromString(two_pages_pdf($shading));
$good->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$bad = Document::fromString(two_pages_pdf($shading));
$bad->page(1)->object(0)->setFillColor(new Color(0, 0, 255));
echo_outcome(fn() => Document::merge([$good, $bad]));
echo_outcome(fn() => Document::merge(['first' => $good, 'second' => $bad]));
echo 'the first source was written: ', fills(Document::fromString($good->toString()), 0), "\n";
?>
--EXPECT--
-- chained edits through page() land in one copy
0,0,255,255 0,255,0,255
0,0,255,255 0,255,0,255
-- after a refused save, removing through a new Page lets it be written
Pdfium\UnsupportedException: Cannot write page 1: PDFium would drop its shading objects
0,0,255,255
-- a second copy loaded before the edit refuses to be edited
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
ValueError: Pdfium\Page::insertObject(): Argument #2 ($index) must be between 0 and 2
bool(true)
int(2)
reads still work: 255,0,0,255
the edited copy: 0,0,255,255
-- once written back, the older copy is out of date
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
a new Page sees the written content: 0,0,255,255
0,255,0,255
-- flattening outdates the Pages that shared the flattened copy
bool(true)
int(2)
page(): Pdfium\PdfiumException: Page 0 was flattened through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was flattened through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
saved: 2
bool(true)
int(2)
the page iterator: Pdfium\PdfiumException: Page 0 was flattened through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was flattened through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
saved: 2
-- flattening through one copy outdates the others
bool(true)
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
-- copying pages writes back only the pages copied
extractPages([0]): 0,0,255,255 255,0,0,255
insertPages($doc, [0]): 0,0,255,255 255,0,0,255
Pdfium\UnsupportedException: Cannot write page 1: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 1 of the source document: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 1: PDFium would drop its shading objects
-- merge() names the source it cannot write
Pdfium\UnsupportedException: Cannot write page 1 of the document at index 1: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 1 of the document at index "second": PDFium would drop its shading objects
the first source was written: 0,0,255,255 255,0,0,255
