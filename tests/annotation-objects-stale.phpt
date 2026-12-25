--TEST--
Annotation::appendObject() refuses when the appearance changed since the annotation's objects were read
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\{Annotation, Color, Document, PdfiumException, Rect};

const STALE = "The annotation's appearance changed since its objects were read: get the annotation again";
const DRAWINGS = ['other drawing' => '0 0 7 7 re f 20 20 9 9 re f', 'same drawing' => '0 0 5 5 re f'];

/** $a refuses an append and changes nothing; the same annotation taken again accepts it. Prints the right sides in the saved file. */
function refused_then_fresh(string $label, Document $doc, Annotation $a, int $n = 0): void
{
    $left = $a->appearance();
    $o = square(50, 50, new Color(0, 0, 255));
    expect_throws($label, PdfiumException::class, fn() => $a->appendObject($o), STALE);
    echo $a->appearance() === $left ? '  ' : '  changed: ';
    $doc->page(0)->annotation($n)->appendObject($o);
    echo implode(' ', array_map(fn($o) => $o->bounds()->right, reopen($doc)->page(0)->annotation($n)->objects())), "\n";
}

$blue = new Color(0, 0, 255);
$routes = [
    'append through another' => fn($a, $b) => $b->appendObject(square(50, 50, new Color(0, 0, 255))),
    'setAppearance' => fn($a, $b) => $b->setAppearance('0 0 9 9 re f'),
    'setAppearance, same text' => fn($a, $b) => $b->setAppearance($b->appearance()),
    'clearAppearance' => fn($a, $b) => $b->clearAppearance(),
    'setBorder' => fn($a, $b) => $b->setBorder(0, 0, 1),
    'AP key' => fn($a, $b) => $b->setStringValue('AP', 'x'),
    'own setAppearance' => fn($a, $b) => $a->setAppearance('0 0 9 9 re f'),
];
foreach ($routes as $label => $route) {
    $doc = Document::fromString(appearance_pdf('0 0 5 5 re f'));
    $page = $doc->page(0);
    $a = $page->annotation(0);
    $b = $doc->page(0)->annotation(0);
    $a->objects();
    $route($a, $b);
    $left = $a->appearance();
    $o = square(50, 50, $blue);
    expect_throws($label, PdfiumException::class, fn() => $a->appendObject($o), STALE);
    $fresh = $page->annotation(0);
    $had = count($fresh->objects());
    var_dump($a->appearance() === $left, $o->isDetached(), count($a->objects()));
    $fresh->appendObject($o);
    var_dump(count($fresh->objects()) - $had, pixel_rgba(reopen($doc)->page(0)->render(72), 60, 792 - 60));
}

echo "read with objectCount() or object()\n";
foreach (['objectCount' => fn($a) => $a->objectCount(), 'object' => fn($a) => $a->object(0)] as $label => $read) {
    $doc = Document::fromString(appearance_pdf('0 0 5 5 re f'));
    $a = $doc->page(0)->annotation(0);
    $read($a);
    $doc->page(0)->annotation(0)->setAppearance('0 0 9 9 re f');
    refused_then_fresh($label, $doc, $a);
}

echo "appearance states\n";
foreach (['AS' => '/AS /A', 'V' => '/V (A)'] as $key => $state) {
    foreach (['same', 'second'] as $through) {
        $doc = Document::fromString(states_pdf($state, '0 0 5 5 re f', '0 0 7 7 re f 20 20 9 9 re f'));
        $a = $doc->page(0)->annotation(0);
        $b = $through === 'same' ? $a : $doc->page(0)->annotation(0);
        $a->objects();
        $b->setStringValue($key, 'B');
        refused_then_fresh("$key, $through", $doc, $a);
    }
}

echo "state from the parent\n";
foreach (['Parent', 'V'] as $key) {
    foreach (DRAWINGS as $what => $drawing) {
        $doc = Document::fromString(nav_pdf(extra: [
            '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /Parent 9 0 R /AP << /N << /Off 7 0 R /B 8 0 R >> >> >>',
            form_xobject('0 0 5 5 re f', 200, 200),
            form_xobject($drawing, 200, 200),
            '<< /Type /Annot /Subtype /Stamp /Rect [300 300 400 400] /V /B >>',
        ], pageExtra: ['/Annots [6 0 R 9 0 R]', '', '']));
        $page = $doc->page(0);
        $a = $page->annotation(0);
        $a->objects();
        $page->annotation($key === 'V' ? 1 : 0)->setStringValue($key, 'Off');
        refused_then_fresh("$key, $what", $doc, $a);
    }
}

echo "state from a form field\n";
$widget = '<< /Type /Annot /Subtype /Widget /F 4 /T (f) /Rect [100 700 300 720]';
$fields = [
    'setChecked' => ["$widget /FT /Btn /V /Off /AS /Off /AP << /N << /Yes 11 0 R /Off 10 0 R >> >> >>", fn($f) => $f->setChecked()],
    'setValue' => ["$widget /FT /Tx /V (Off) >>", fn($f) => $f->setValue('Yes')],
    'select' => ["$widget /FT /Ch /Ff 131072 /V (Off) /Opt [(Off) (Yes)] >>", fn($f) => $f->select(1)],
];
foreach ($fields as $label => [$field, $change]) {
    foreach (DRAWINGS as $what => $drawing) {
        $doc = Document::fromString(form_pdf([8 => $field], [
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [8 0 R 9 0 R] >>',
            9 => '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /Parent 8 0 R /AP << /N << /Off 10 0 R /Yes 11 0 R >> >> >>',
            10 => form_xobject('0 0 5 5 re f', 200, 200),
            11 => form_xobject($drawing, 200, 200),
        ]));
        $page = $doc->page(0);
        $a = $page->annotation(1);
        $a->objects();
        $change($page->formFields()[0]);
        refused_then_fresh("$label, $what", $doc, $a, 1);
    }
}

echo "the stamp is the form field\n";
$button = ['/FT /Btn', '/AS /Off /AP << /N << /Yes 11 0 R /Off 10 0 R >> >>'];
$list = ['/FT /Ch /Opt [(Off) (Yes)]', ''];
$cases = [
    'checked' => [$button, '/V /Off', fn($f) => $f->setChecked()],
    'checked, no /V before' => [$button, '', fn($f) => $f->setChecked()],
    'selected' => [$list, '/V (Off)', fn($f) => $f->select(1)],
    'deselected, no /V after' => [$list, '/V (Yes)', fn($f) => $f->select(1, false)],
];
foreach ($cases as $label => [[$field, $kid], $value, $change]) {
    foreach (DRAWINGS as $what => $drawing) {
        $doc = Document::fromString(form_pdf([8 => "<< /Type /Annot /Subtype /Widget /F 4 /Rect [100 700 300 720] /Parent 9 0 R $kid >>"], [
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [8 0 R 9 0 R] >>',
            4 => '<< /Fields [9 0 R] /DA (/Helv 12 Tf 0 g) >>',
            9 => "<< /Type /Annot /Subtype /Stamp $field /T (f) $value /Kids [8 0 R] /Rect [0 0 200 200]"
                . ' /AP << /N << /Off 10 0 R /Yes 11 0 R >> >> >>',
            10 => form_xobject('0 0 5 5 re f', 200, 200),
            11 => form_xobject($drawing, 200, 200),
        ]));
        $page = $doc->page(0);
        $a = $page->annotation(1);
        $a->objects();
        echo $a->hasKey('V') ? 'V' : '-';
        $change($page->formFields()[0]);
        echo ' ', $a->hasKey('V') ? 'V' : '-', "\n";
        refused_then_fresh("$label, $what", $doc, $a, 1);
    }
}

echo "not stale\n";
$doc = Document::fromString(appearance_pdf('0 0 5 5 re f'));
$a = $doc->page(0)->annotation(0);
$a->objects();
$a->setAppearance('0 0 9 9 re f', Annotation::APPEARANCE_DOWN);
$a->clearAppearance(Annotation::APPEARANCE_DOWN);
$a->setStringValue('Contents', 'x');
$a->appendObject(square(50, 50, $blue));
$a->appendObject(square(80, 50, $blue));
var_dump(count(reopen($doc)->page(0)->annotation(0)->objects()));

$a = Document::fromString(appearance_pdf('0 0 5 5 re f'))->page(0)->annotation(0);
$a->setAppearance('0 0 9 9 re f 20 20 9 9 re f');
$a->appendObject(square(50, 50, $blue));
var_dump($a->objects()[0]->bounds()->right, count($a->objects()));

echo "setAppearance() on another stamp with the same drawing\n";
$text = '0 0 5 5 re f';
foreach (['one /AP' => 8, 'an /AP each' => 10] as $label => $second) {
    foreach (['same text' => [$text], 'other text, then back' => ['0 0 9 9 re f', $text], 'other text' => ['0 0 9 9 re f']] as $what => $set) {
        $doc = Document::fromString(nav_pdf(extra: [
            '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /AP 8 0 R >>',
            "<< /Type /Annot /Subtype /Stamp /Rect [300 0 500 200] /AP $second 0 R >>",
            '<< /N 9 0 R >>',
            form_xobject($text, 200, 200, '/Resources << >> '),
            '<< /N 11 0 R >>',
            form_xobject($text, 200, 200, '/Resources << >> '),
        ], pageExtra: ['/Annots [6 0 R 7 0 R]', '', '']));
        [$a, $b] = $doc->page(0)->annotations();
        $b->objects();
        foreach ($set as $stream) {
            $a->setAppearance($stream);
        }
        try {
            $b->appendObject(square(50, 50, $blue));
            echo "$label, $what: ", count(reopen($doc)->page(0)->annotation(1)->objects()), "\n";
        } catch (PdfiumException) {
            echo "$label, $what: refused\n";
        }
    }
}

$doc = Document::fromString(nav_pdf(extra: [
    '<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /AS /A /AP 8 0 R >>',
    '<< /Type /Annot /Subtype /Stamp /Rect [300 0 500 200] /AS /B /AP 8 0 R >>',
    '<< /N << /A 9 0 R /B 10 0 R >> >>',
    form_xobject('0 0 9 9 re f', 200, 200),
    form_xobject($text, 200, 200, '/Resources << >> '),
], pageExtra: ['/Annots [6 0 R 7 0 R]', '', '']));
[$a, $b] = $doc->page(0)->annotations();
$b->objects();
$a->setAppearance($text);
expect_throws('one /AP, two states', PdfiumException::class, fn() => $b->appendObject(square(50, 50, $blue)), STALE);
var_dump($a->appearance() === $text, $b->appearance() === $text);

echo "clearAppearance() next to an empty drawing\n";
$doc = Document::create();
$page = $doc->addPage(612, 792);
$a = $page->addAnnotation('Stamp', new Rect(0, 0, 200, 200));
$a->appendObject(square(50, 50, $blue));
$a->removeObject(0);
$page->addAnnotation('Stamp', new Rect(300, 0, 500, 200))->clearAppearance();
$a->appendObject(square(50, 50, $blue));
var_dump(count($a->objects()));

echo "identical new stamps\n";
$doc = Document::create();
$page = $doc->addPage(612, 792);
$stamps = [];
for ($i = 0; $i < 3; $i++) {
    $page->addAnnotation('Stamp', new Rect(0, 0, 200, 200))->setAppearance($text);
    $stamps[] = $page->annotation($i);
    $stamps[$i]->objects();
}
foreach ($stamps as $stamp) {
    $stamp->appendObject(square(50, 50, $blue));
}
var_dump(array_map(fn($a) => count($a->objects()), reopen($doc)->page(0)->annotations()) === [2, 2, 2]);
var_dump(pdf_stream_contains($doc->toString(), 'q Q n'));

echo "a large appearance\n";
$doc = Document::fromString(appearance_pdf(str_repeat("0 0 5 5 re f\n", 1000)));
$a = $doc->page(0)->annotation(0);
$a->appendObject(square(50, 50, $blue));
$a->appendObject(square(80, 50, $blue));
var_dump(count(reopen($doc)->page(0)->annotation(0)->objects()));

echo "two stamps\n";
$doc = Document::fromString(appearance_pdf('0 0 5 5 re f'));
$page = $doc->page(0);
$a = $page->annotation(0);
$c = $page->addAnnotation('Stamp', new Rect(0, 0, 200, 200));
for ($i = 0; $i < 3; $i++) {
    $a->appendObject(square(10 * $i, 50, $blue));
    $c->appendObject(square(10 * $i, 80, $blue));
}
$re = reopen($doc)->page(0);
var_dump(count($re->annotation(0)->objects()), count($re->annotation(1)->objects()));

echo "shifted index\n";
$page->annotation(0)->remove();
$c->appendObject(square(100, 100, $blue));
var_dump($c->index(), count(reopen($doc)->page(0)->annotation(0)->objects()));
$doc->page(0)->annotation(0)->appendObject(square(130, 100, $blue));
expect_throws('after a shift', PdfiumException::class, fn() => $c->appendObject(square(0, 0, $blue)), STALE);

echo "freed annotations leave the list\n";
$first = $page->annotation(0);
$middle = $page->annotation(0);
$last = $page->annotation(0);
foreach ([$first, $middle, $last] as $x) {
    $x->objects();
}
unset($x, $middle);
$last->appendObject(square(0, 130, $blue));
expect_throws('first', PdfiumException::class, fn() => $first->appendObject(square(0, 0, $blue)), STALE);
unset($last);
$page->annotation(0)->appendObject(square(30, 130, $blue));
unset($first, $c);
$page->annotation(0)->appendObject(square(60, 130, $blue));
var_dump(count($page->annotation(0)->objects()));
[$left, $held, $right] = [$page->annotation(0), $page->annotation(0), $page->annotation(0)];
foreach ([$left, $held, $right] as $x) {
    $x->objects();
}
unset($x, $left, $right);
$page->annotation(0)->appendObject(square(90, 130, $blue));
expect_throws('held between freed ones', PdfiumException::class, fn() => $held->appendObject(square(0, 0, $blue)), STALE);

echo "failed validation does not mark annotation parsed\n";
$doc = Document::fromString(appearance_pdf('0 0 5 5 re f'));
$page = $doc->page(0);
$page->insertObject($onPage = square(0, 0, $blue));
$a = $page->annotation(0);
$b = $page->annotation(0);
expect_throws('append invalid', ValueError::class, fn() => $a->appendObject($onPage), 'must be a detached page object');
expect_throws('update invalid', ValueError::class, fn() => $a->updateObject(square(0, 0, $blue)), 'must be an object of this annotation');
$b->setAppearance('0 0 9 9 re f');
$a->appendObject(square(50, 50, $blue));
var_dump(count($a->objects()));
?>
--EXPECT--
append through another: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
setAppearance: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
setAppearance, same text: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
clearAppearance: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
setBorder: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
AP key: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
own setAppearance: ok
bool(true)
bool(true)
int(1)
int(1)
string(11) "0,0,255,255"
read with objectCount() or object()
objectCount: ok
  9 70
object: ok
  9 70
appearance states
AS, same: ok
  7 29 70
AS, second: ok
  7 29 70
V, same: ok
  7 29 70
V, second: ok
  7 29 70
state from the parent
Parent, other drawing: ok
  5 70
Parent, same drawing: ok
  5 70
V, other drawing: ok
  5 70
V, same drawing: ok
  5 70
state from a form field
setChecked, other drawing: ok
  7 29 70
setChecked, same drawing: ok
  5 70
setValue, other drawing: ok
  7 29 70
setValue, same drawing: ok
  5 70
select, other drawing: ok
  7 29 70
select, same drawing: ok
  5 70
the stamp is the form field
V V
checked, other drawing: ok
  7 29 70
V V
checked, same drawing: ok
  5 70
- V
checked, no /V before, other drawing: ok
  7 29 70
- V
checked, no /V before, same drawing: ok
  5 70
V V
selected, other drawing: ok
  7 29 70
V V
selected, same drawing: ok
  5 70
V -
deselected, no /V after, other drawing: ok
  5 70
V -
deselected, no /V after, same drawing: ok
  5 70
not stale
int(3)
float(9)
int(3)
setAppearance() on another stamp with the same drawing
one /AP, same text: refused
one /AP, other text, then back: refused
one /AP, other text: refused
an /AP each, same text: 2
an /AP each, other text, then back: 2
an /AP each, other text: 2
one /AP, two states: ok
bool(true)
bool(true)
clearAppearance() next to an empty drawing
int(1)
identical new stamps
bool(true)
bool(false)
a large appearance
int(1002)
two stamps
int(4)
int(3)
shifted index
int(0)
int(4)
after a shift: ok
freed annotations leave the list
first: ok
int(8)
held between freed ones: ok
failed validation does not mark annotation parsed
append invalid: ok
update invalid: ok
int(2)
