--TEST--
A removed ContentMark throws PdfiumException, also when it was removed through another object; one still on its object keeps working
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\ContentMark;
use Pdfium\Document;
use Pdfium\PageObject;
use Pdfium\PdfiumException;
use Pdfium\Rect;

function assert_gone(string $label, ContentMark $m, PageObject $o): void
{
    assert_all_throw($label, mark_calls($m) + [
        'addExistingMark' => fn() => $o->addExistingMark($m),
        'removeMark' => fn() => $o->removeMark($m),
    ]);
}

[$a, $b] = page_objects('0 0 5 5 re f 10 0 5 5 re f');
$m = $a->addMark('A');
$a->removeMark($m);
assert_gone('own object', $m, $a);

[$a, $b] = page_objects('/S BMC 0 0 5 5 re f 10 0 5 5 re f EMC');
$ma = $a->marks()[0];
$mb = $b->marks()[0];
$b->removeMark($ma);
assert_gone('through the neighbour, first', $ma, $a);
assert_gone('through the neighbour, second', $mb, $b);

[$a, $b] = page_objects('0 0 5 5 re f 10 0 5 5 re f');
$ma = $a->addMark('A');
$b->addExistingMark($ma);
$mb = $b->marks()[0];
$a->removeMark($ma);
assert_gone('shared, removed here', $ma, $a);
echo 'shared, still there: ', $mb->name(), "\n";

$m = $b->marks()[0];
$b->addExistingMark($m);
$b->removeMark($m);
echo 'twice, removed once: ', $m->name(), "\n";
$b->removeMark($m);
assert_gone('twice, removed twice', $m, $b);

$wrong = 0;
for ($i = 0; $i < 1000; $i++) {
    $old = $a->addMark('Old');
    $a->removeMark($old);
    $new = $a->addMark('New');
    try {
        $old->name();
        $wrong++;
    } catch (PdfiumException) {
    }
    $wrong += $new->name() === 'New' ? 0 : 1;
    $a->removeMark($new);
}
echo "address reuse: $wrong wrong\n";

$wrong = 0;
for ($i = 0; $i < 1000; $i++) {
    [$from, $x, $y] = page_objects('0 0 5 5 re f 10 0 5 5 re f 20 0 5 5 re f');
    $m = $from->addMark('Old');
    $x->addExistingMark($m);
    $held = $x->marks()[0];
    $x->removeMark($m);
    $from->removeMark($m);
    $loaded = page_objects('/New BMC 0 0 5 5 re f EMC')[0]->marks()[0];
    $new = $y->addMark('New');
    $x->addExistingMark($new);
    try {
        $held->name();
        $wrong++;
    } catch (PdfiumException) {
    }
    $wrong += $new->name() === 'New' && $loaded->name() === 'New' ? 0 : 1;
}
echo "address reuse, new mark shared: $wrong wrong\n";

$wrong = 0;
for ($i = 0; $i < 1000; $i++) {
    $doc = Document::fromString(build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] /Contents 5 0 R >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] /Contents 6 0 R >>',
        stream_obj('0 0 5 5 re f 10 0 5 5 re f'),
        stream_obj('/New BMC 0 0 5 5 re f EMC'),
    ]));
    [$a, $b] = $doc->page(0)->objects();
    $m = $a->addMark('Old');
    $b->addExistingMark($m);
    $held = $b->marks()[0];
    $b->removeMark($m);
    $a->removeMark($m);
    $new = $doc->page(1)->object(0)->marks()[0];
    $b->addExistingMark($new);
    try {
        $held->name();
        $wrong++;
    } catch (PdfiumException) {
    }
    $wrong += $new->name() === 'New' ? 0 : 1;
}
echo "address reuse, loaded mark shared: $wrong wrong\n";

[$a, $b] = page_objects('0 0 5 5 re f 10 0 5 5 re f');
$ma = $a->addMark('A');
$b->addExistingMark($ma);
$mb = $b->marks()[0];
$a->removeMark($ma);
$a->addExistingMark($mb);
assert_gone('removed, then put back', $ma, $a);
echo 'put back: ', $a->marks()[0]->name(), "\n";

$doc = Document::fromString(objects_pdf('/S BMC 0 0 5 5 re f EMC'));
$page = $doc->page(0);
$old = $page->object(0);
$held = $old->marks()[0];
$page->clip(new Rect(0, 0, 50, 50));
$object = $page->object(0);
$object->removeMark($object->marks()[0]);
echo count($object->marks()), " marks after the clip\n";
assert_gone('clipped', $held, $old);
?>
--EXPECT--
own object: The content mark is gone: it was removed from its page object
through the neighbour, first: The content mark is gone: it was removed from its page object
through the neighbour, second: The content mark is gone: it was removed from its page object
shared, removed here: The content mark is gone: it was removed from its page object
shared, still there: A
twice, removed once: A
twice, removed twice: The content mark is gone: it was removed from its page object
address reuse: 0 wrong
address reuse, new mark shared: 0 wrong
address reuse, loaded mark shared: 0 wrong
removed, then put back: The content mark is gone: it was removed from its page object
put back: A
0 marks after the clip
clipped: The content mark is gone: its page was clipped; list the objects again | The page object is gone: its page was clipped; list the objects again
