--TEST--
Content marks on an annotation's page objects are written by updateObject(), and are gone once the object is removed
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Color, Document, Rect};

function stamp_marks(Document $doc): string
{
    $marks = [];
    foreach (reopen($doc)->page(0)->annotation(0)->objects() as $o) {
        $marks[] = array_map(fn($m) => [$m->name(), $m->params()], $o->marks());
    }
    return json_encode($marks);
}

$blue = new Color(0, 0, 255);
$doc = Document::create();
$page = $doc->addPage(612, 792);
$stamp = $page->addAnnotation('Stamp', new Rect(0, 0, 200, 200));
$first = square(10, 10, $blue);
$second = square(50, 50, $blue);
$stamp->appendObject($first);
$stamp->appendObject($second);

$mark = $first->addMark('Span');
$mark->setParam('K', 7);
echo 'not written: ', stamp_marks($doc), "\n";
$stamp->updateObject($first);
echo 'updated: ', stamp_marks($doc), "\n";

$second->addExistingMark($mark);
$stamp->updateObject($second);
echo 'shared: ', stamp_marks($doc), "\n";

$first->removeMark($mark);
$mark2 = $second->marks()[0];
$mark2->removeParam('K');
$stamp->updateObject($second);
echo 'removed: ', stamp_marks($doc), "\n";

$stamp->removeObject(1);
$calls = [...mark_calls($mark2), 'removeMark' => fn() => $first->removeMark($mark2),
    'addExistingMark' => fn() => $first->addExistingMark($mark2)];
assert_all_throw('object removed', $calls);
$other = square(20, 20, $blue);
for ($i = 0; $i < 20; $i++) {
    $other->addMark('Reused');
}
$calls['removeMark'] = fn() => $other->removeMark($mark2);
assert_all_throw('its memory used again', $calls);

$moved = square(90, 90, $blue);
$page->insertObject($moved);
$kept = $moved->addMark('Moved');
$moved->remove();
$stamp->appendObject($moved);
var_dump($kept->name());
echo 'moved in: ', stamp_marks($doc), "\n";

unset($stamp, $page, $first, $second, $moved, $doc);
var_dump($kept->name());
?>
--EXPECT--
not written: [[],[]]
updated: [[["Span",{"K":7}]],[]]
shared: [[["Span",{"K":7}]],[["Span",{"K":7}]]]
removed: [[],[["Span",[]]]]
object removed: The content mark is gone: its page object was removed from its annotation
its memory used again: The content mark is gone: its page object was removed from its annotation
string(5) "Moved"
moved in: [[],[["Moved",[]]]]
string(5) "Moved"
