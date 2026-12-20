--TEST--
Colour edits are written back on save, toString(), flatten() and page copies, even after the Page is dropped
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

use Pdfium\Color;
use Pdfium\Document;

function rect_pdf(): string
{
    return objects_pdf('1 0 0 rg 10 10 20 20 re f');
}

function first_fill(Document $doc): string
{
    return color(Document::fromString($doc->toString())->page(0)->object(0)->fillColor());
}

echo "-- round trip\n";
$doc = Document::fromString(rect_pdf());
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
echo first_fill($doc), "\n";
$path = tempnam(sys_get_temp_dir(), 'pdfium');
$doc->save($path);
echo color(Document::fromFile($path)->page(0)->object(0)->fillColor()), "\n";
unlink($path);

echo "-- dropped before save\n";
$doc = Document::fromString(rect_pdf());
$page = $doc->page(0);
$obj = $page->object(0);
$obj->setFillColor(new Color(0, 255, 0));
unset($page, $obj);
gc_collect_cycles();
echo first_fill($doc), "\n";

echo "-- save twice\n";
$doc = Document::fromString(objects_pdf('1 0 0 rg 10 10 20 20 re f 0 0 0 rg 50 50 5 5 re f'));
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 0, 255));
$first = $doc->toString();
$page->object(1)->setFillColor(new Color(0, 255, 0));
$second = $doc->toString();
foreach (['first' => $first, 'second' => $second] as $name => $bytes) {
    $p = Document::fromString($bytes)->page(0);
    echo $name, ': ', color($p->object(0)->fillColor()), ' ', color($p->object(1)->fillColor()), "\n";
}

echo "-- flatten after edit\n";
$doc = Document::fromString(form_pdf([
    8 => '<< /Type /Annot /Subtype /Widget /P 3 0 R /FT /Tx /T (name) /V (old) /Rect [100 700 300 720] /AP << /N 9 0 R >> >>',
], [
    3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [8 0 R] /Contents 10 0 R >>',
    9 => text_ap('old'),
    10 => stream_obj('1 0 0 rg 10 10 20 20 re f'),
]));
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 0, 255));
var_dump($page->flatten());
$again = Document::fromString($doc->toString())->page(0);
var_dump(count($again->annotations()));
echo color($again->object(0)->fillColor()), "\n";

echo "-- copies after edit\n";
$src = Document::fromString(rect_pdf());
$src->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
$dst = Document::create();
$dst->insertPages($src);
echo 'insertPages: ', first_fill($dst), "\n";
$src = Document::fromString(rect_pdf());
$src->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
echo 'extractPages: ', first_fill($src->extractPages([0])), "\n";
$src = Document::fromString(rect_pdf());
$src->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
echo 'nUp: ', first_fill($src->nUp(612, 792, 1, 1)), "\n";
$src = Document::fromString(rect_pdf());
$src->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
echo 'merge: ', first_fill(Document::merge([$src])), "\n";

echo "-- delete dirty page\n";
$doc = Document::fromString(rect_pdf());
$doc->insertPages($doc);
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 0, 255));
$doc->deletePage(0);
$saved = Document::fromString($doc->toString());
var_dump($saved->pageCount());
echo color($saved->page(0)->object(0)->fillColor()), "\n";
echo_outcome(fn() => $page->object(0));

echo "-- Document dropped\n";
$doc = Document::fromString(rect_pdf());
$obj = $doc->page(0)->object(0);
$obj->setFillColor(new Color(0, 0, 255));
unset($doc);
gc_collect_cycles();
echo color($obj->fillColor()), "\n";
$obj->setFillColor(new Color(0, 255, 0));
echo color($obj->fillColor()), "\n";
?>
--EXPECT--
-- round trip
0,0,255,255
0,0,255,255
-- dropped before save
0,255,0,255
-- save twice
first: 0,0,255,255 0,0,0,255
second: 0,0,255,255 0,255,0,255
-- flatten after edit
bool(true)
int(0)
0,0,255,255
-- copies after edit
insertPages: 0,0,255,255
extractPages: 0,0,255,255
nUp: 0,0,255,255
merge: 0,0,255,255
-- delete dirty page
int(1)
255,0,0,255
Pdfium\PdfiumException: The page was deleted from its document
-- Document dropped
0,0,255,255
0,255,0,255
