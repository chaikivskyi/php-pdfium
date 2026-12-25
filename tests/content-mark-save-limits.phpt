--TEST--
Content mark edits PDFium does not write as they read: a named property list put on another page, marks shared with a content stream that holds only images or with an object moved to another page, and long names, keys and strings
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Page;

const IMAGE = 'q 5 0 0 5 20 0 cm /Im1 Do Q ';
const PATH = '0 0 5 5 re f ';

function marks(Page $page): string
{
    return json_encode(array_map(
        fn($o) => array_map(fn($m) => [$m->name(), $m->params()['MCID'] ?? null], $o->marks()),
        $page->objects(),
    ));
}

function show(string $label, Document $doc, int $index = 0): void
{
    echo "$label: ", marks($doc->page($index)), ' saved ', marks(Document::fromString($doc->toString())->page($index)), "\n";
}

function lists_doc(string $second): Document
{
    return Document::fromString(build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] /Resources << /Properties << /MC0 7 0 R >> >> /Contents 5 0 R >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] /Resources << $second >> /Contents 6 0 R >>",
        stream_obj('/P /MC0 BDC ' . PATH . 'EMC'),
        stream_obj(PATH),
        '<< /MCID 9 >>',
        '<< /MCID 55 >>',
    ]));
}

foreach (['no list' => '', 'another list' => '/Properties << /MC0 8 0 R >>'] as $label => $second) {
    $doc = lists_doc($second);
    $doc->page(1)->object(0)->addExistingMark($doc->page(0)->object(0)->marks()[0]);
    show("named list, page with $label", $doc, 1);
}
$doc = lists_doc('');
$doc->page(1)->object(0)->addMark('P')->setParam('MCID', 9);
show('new mark instead', $doc, 1);

$open = content_streams_pdf(['/Span << /MCID 1 >> BDC ' . IMAGE, PATH . 'EMC'], '/XObject << /Im1 6 0 R >>', [image_xobject()]);
$doc = Document::fromString($open);
$path = $doc->page(0)->object(1);
$path->removeMark($path->marks()[0]);
show('image first, removed through the path', $doc);

$doc = Document::fromString($open);
$doc->page(0)->object(1)->marks()[0]->setParam('MCID', 2);
show('image first, set through the path', $doc);

$doc = Document::fromString($open);
$doc->page(0)->object(0)->marks()[0]->setParam('MCID', 2);
show('image first, set through the image', $doc);

foreach (['saved before' => true, 'not saved before' => false] as $label => $save) {
    $doc = Document::fromString(build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] /Contents 5 0 R >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] >>',
        stream_obj('/S BMC ' . PATH . PATH . 'EMC'),
    ]));
    $first = $doc->page(0);
    $moved = $first->removeObject(0);
    $doc->page(1)->insertObject($moved);
    if ($save) {
        $doc->toString();
    }
    $moved->addMark('X');
    echo "old neighbour of a moved object, $label: ", marks($first), ' saved ', marks(Document::fromString($doc->toString())->page(0)), "\n";
}

$doc = Document::fromString(objects_pdf(PATH));
$object = $doc->page(0)->object(0);
$object->addMark(str_repeat('n', 255))->setBlobParam(str_repeat('k', 255), str_repeat('x', 32768));
$object->addMark(str_repeat(' ', 255))->setParam('S', str_repeat('x', 32768));
[$long, $escaped] = Document::fromString($doc->toString())->page(0)->object(0)->marks();
$key = array_key_first($long->params());
echo 'long: name ', strlen($long->name()), ', key ', strlen($key), ', blob ', strlen($long->blobParam($key)),
    ', escaped name ', strlen($escaped->name()), ', string ', strlen($escaped->blobParam('S')), "\n";
?>
--EXPECT--
named list, page with no list: [[["P",9]]] saved [[]]
named list, page with another list: [[["P",9]]] saved [[["P",55]]]
new mark instead: [[["P",9]]] saved [[["P",9]]]
image first, removed through the path: [[],[]] saved [[["Span",1]],[["Span",1]]]
image first, set through the path: [[["Span",2]],[["Span",2]]] saved [[["Span",1]],[["Span",1],["Span",2]]]
image first, set through the image: [[["Span",2]],[["Span",2]]] saved [[["Span",2]],[["Span",2]]]
old neighbour of a moved object, saved before: [[["S",null],["X",null]]] saved [[["S",null]]]
old neighbour of a moved object, not saved before: [[["S",null],["X",null]]] saved [[["S",null],["X",null]]]
long: name 254, key 254, blob 32767, escaped name 86, string 32767
