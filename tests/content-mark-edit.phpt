--TEST--
PageObject::addMark(), addExistingMark() and removeMark() change an object's content marks, on the page and after a save; objects in one marked sequence share their marks
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Page;

const A = '0 0 5 5 re f ';
const B = '10 0 5 5 re f ';
const C = '20 0 5 5 re f ';
const IMAGE = 'q 5 0 0 5 20 0 cm BI /W 1 /H 1 /BPC 8 /CS /G /F /AHx ID 80> EI Q ';

function names(Page $page): string
{
    return implode(',', array_map(
        fn($o) => implode('>', array_map(fn($m) => $m->name(), $o->marks())),
        $page->objects(),
    ));
}

function saved(Document $doc): Page
{
    return Document::fromString($doc->toString())->page(0);
}

function check(string $label, string $content, callable $edit): void
{
    $doc = Document::fromString(objects_pdf($content));
    $page = $doc->page(0);
    $edit($page);
    echo "$label: ", names($page), ' | ', names(saved($doc)), "\n";
}

check('add to one of two', A . B, fn($p) => $p->object(0)->addMark('A'));
check('add in a sequence', '/S BMC ' . A . B . 'EMC', fn($p) => $p->object(0)->addMark('A'));
check('remove', '/S BMC ' . A . B . 'EMC', fn($p) => $p->object(0)->removeMark($p->object(0)->marks()[0]));
check('remove through the neighbour', '/S BMC ' . A . B . 'EMC', fn($p) => $p->object(1)->removeMark($p->object(0)->marks()[0]));
check('remove an outer mark', '/Out BMC ' . A . '/In BMC ' . B . 'EMC ' . C . 'EMC', fn($p) => $p->object(1)->removeMark($p->object(1)->marks()[0]));
check('share', A . B . C, fn($p) => $p->object(1)->addExistingMark($p->object(0)->addMark('A')));
check('share twice, remove once', A . B, function ($p) {
    $m = $p->object(0)->addMark('A');
    $p->object(1)->addExistingMark($m);
    $p->object(1)->addExistingMark($m);
    $p->object(1)->removeMark($m);
});
check('odd names', A, function ($p) {
    $p->object(0)->addMark('');
    $p->object(0)->addMark('a b/c#П');
});
check('remove in a loop', '/A BMC /B BMC ' . A . 'EMC EMC', function ($p) {
    $o = $p->object(0);
    foreach ($o->marks() as $m) {
        $o->removeMark($m);
    }
    echo count($o->marks()), ' left; ';
});

$doc = Document::fromString(objects_pdf(A . B . C));
$page = $doc->page(0);
$page->object(1)->addExistingMark($page->object(0)->addMark('A'));
echo 'sequences written: ', substr_count(page_stream($doc->toString()), '/A BMC'), "\n";

$doc = Document::fromString(objects_pdf(A));
$doc->page(0)->object(0)->addMark('A');
echo 'extracted: ', names($doc->extractPages([0])->page(0)), "\n";
$doc = Document::fromString(objects_pdf(A));
$doc->page(0)->object(0)->addMark('A');
echo 'merged: ', names(Document::merge([$doc])->page(0)), "\n";

$doc = Document::fromString(objects_pdf(A));
$path = Pdfium\PathObject::fromRect(new Pdfium\Rect(30, 30, 40, 40));
$path->addMark('New');
$path->setDrawMode(Pdfium\FillMode::Winding, false);
$doc->page(0)->insertObject($path);
echo 'new path: ', names(saved($doc)), "\n";

$doc = Document::fromString(objects_pdf(A . B));
$page = $doc->page(0);
$object = $page->removeObject(0);
$object->addMark('Off');
$page->insertObject($object);
echo 'removed and reinserted: ', names(saved($doc)), "\n";

foreach (['path' => B, 'image' => IMAGE] as $label => $second) {
    $doc = Document::fromString(content_streams_pdf(['/Span << /MCID 1 >> BDC ' . A, $second . 'EMC']));
    $doc->page(0)->object(0)->addMark('A');
    echo "two streams, $label second: ", names($doc->page(0)), ' | ', names(saved($doc)), "\n";
}
?>
--EXPECT--
add to one of two: A, | A,
add in a sequence: S>A,S>A | S>A,S>A
remove: , | ,
remove through the neighbour: , | ,
remove an outer mark: Out,In,Out | Out,In,Out
share: A,A, | A,A,
share twice, remove once: A,A | A,A
odd names: >a b/c#П | >a b/c#П
0 left; remove in a loop:  | 
sequences written: 1
extracted: A
merged: A
new path: ,New
removed and reinserted: ,Off
two streams, path second: Span>A,Span>A | Span>A,Span>A
two streams, image second: Span>A,Span>A | Span>A,
