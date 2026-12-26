--TEST--
PageXObject::fromPage() copies a page into a document for Page::stamp(); the source can be edited, encrypted, lazy, rotated, cropped or the same document, and is not kept
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PageXObject;

function source_pdf(string $attributes = '', string $word = 'SOURCE'): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 400] $attributes /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>",
        stream_obj("BT /F1 24 Tf 60 100 Td ($word) Tj ET"),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 >>',
    ]);
}

echo "-- reuse, after the source is gone\n";
$doc = Document::fromString(page_pdf(300, 400, 'BT /F1 24 Tf 60 300 Td (TARGET) Tj ET'));
$source = Document::fromString(source_pdf('/Annots [6 0 R]'));
$x = PageXObject::fromPage($doc, $source, 0);
unset($source);
$page = $doc->page(0);
$page->stamp($x);
$page->stamp($x, x: 100, y: 0, scale: 0.5);
unset($x);
echo words($page), "\n";
$re = reopen($doc)->page(0);
echo words($re), ' annotations=', $re->annotationCount(), "\n";

echo "-- same document\n";
$doc = Document::fromString(source_pdf());
$page = $doc->addPage(300, 400);
$page->stamp(PageXObject::fromPage($doc, $doc, 0));
$re = reopen($doc);
echo $re->pageCount(), ' ', words($re->page(0)), ' ', words($re->page(1)), "\n";

echo "-- edited source\n";
$doc = Document::create();
$source = Document::fromString(every_object_pdf());
$source->page(0)->drawText('Edited', 10, 10);
echo_outcome(fn() => PageXObject::fromPage($doc, $source, 0));

echo "-- rotated and cropped source\n";
foreach (['/Rotate 90 /CropBox [50 50 250 350]', '/CropBox [50 50 250 350]', '/Rotate 180'] as $attributes) {
    $doc = Document::create();
    $page = $doc->addPage(300, 400);
    $page->stamp(PageXObject::fromPage($doc, Document::fromString(source_pdf($attributes)), 0));
    echo words($page), ' ', first_char_at($page), "\n";
}

echo "-- empty source page\n";
$doc = Document::create();
$page = $doc->addPage(300, 400);
$source = Document::create();
$source->addPage(300, 400);
$page->stamp(PageXObject::fromPage($doc, $source, 0));
var_dump(reopen($doc)->pageCount());

echo "-- lazy source\n";
$doc = Document::create();
$page = $doc->addPage(612, 792);
$page->stamp(PageXObject::fromPage($doc, Document::fromFile(__DIR__ . '/fixtures/text-3pages.pdf', lazy: true), 1));
var_dump(words($page) === words(Document::fromFile(__DIR__ . '/fixtures/text-3pages.pdf')->page(1)));
$path = tempnam(sys_get_temp_dir(), 'pdfium-xobject');
copy(__DIR__ . '/fixtures/text-3pages.pdf', $path);
$lazy = Document::fromFile($path, lazy: true);
$fh = fopen($path, 'r+');
ftruncate($fh, 1000);
fclose($fh);
echo_outcome(fn() => PageXObject::fromPage($doc, $lazy, 0));
unset($lazy);
unlink($path);
var_dump(words(reopen($doc)->page(0)) !== '');

echo "-- encrypted source\n";
$source = Document::fromFile(__DIR__ . '/fixtures/encrypted-user.pdf', password: 'user');
echo_outcome(fn() => PageXObject::fromPage($doc, $source, 0));
$page = $doc->addPage(612, 792);
$page->stamp(PageXObject::fromPage($doc, $source, 0, removeSecurity: true));
var_dump(words(reopen($doc)->page(1)) === words($source->page(0)));
echo_outcome(fn() => PageXObject::fromPage($source, $source, 0));

echo "-- arguments\n";
$doc = Document::create();
$source = Document::fromString(source_pdf());
echo_outcome(fn() => PageXObject::fromPage($doc, $source, -1));
echo_outcome(fn() => PageXObject::fromPage($doc, $source, 1));
echo_outcome(fn() => PageXObject::fromPage($doc, Document::create(), 0));
echo_outcome(fn() => new PageXObject());
$x = PageXObject::fromPage($doc, $source, 0);
echo_outcome(fn() => clone $x);
echo_outcome(fn() => serialize($x));
?>
--EXPECT--
-- reuse, after the source is gone
TARGET SOURCESOURCE
TARGET SOURCESOURCE annotations=0
-- same document
2 SOURCE SOURCE
-- edited source
Pdfium\UnsupportedException: Cannot write page 0 of the source document: PDFium would drop its shading objects
-- rotated and cropped source
SOURCE 50,190
SOURCE 10,50
SOURCE 240,300
-- empty source page
int(1)
-- lazy source
bool(true)
Pdfium\FormatException: The document's file could not be read in full: a read failed, or the file changed or was truncated after the document was opened
bool(true)
-- encrypted source
Pdfium\UnsupportedException: The source document is encrypted and its page leaves its encryption; pass removeSecurity: true to copy it
bool(true)
no exception
-- arguments
ValueError: Pdfium\PageXObject::fromPage(): Argument #3 ($index) must be between 0 and 0
ValueError: Pdfium\PageXObject::fromPage(): Argument #3 ($index) must be between 0 and 0
ValueError: Pdfium\PageXObject::fromPage(): Argument #3 ($index) must be a page index, but the source document has no pages
Error: Call to private Pdfium\PageXObject::__construct() from global scope
Error: Trying to clone an uncloneable object of class Pdfium\PageXObject
Exception: Serialization of 'Pdfium\PageXObject' is not allowed
