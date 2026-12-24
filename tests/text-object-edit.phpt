--TEST--
TextObject::setText(), setFontSize() and setRenderMode() edit text on a page or detached, reach the saved file, and change nothing when they throw
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PdfiumException;
use Pdfium\TextObject;
use Pdfium\TextRenderMode;
use Pdfium\UnsupportedException;

function state(TextObject $t): string
{
    return json_encode([$t->text(), $t->fontSize(), $t->renderMode()->name]);
}

$setters = [
    'setText' => fn(TextObject $t) => $t->setText('Changed'),
    'setFontSize' => fn(TextObject $t) => $t->setFontSize(30.0),
    'setRenderMode' => fn(TextObject $t) => $t->setRenderMode(TextRenderMode::Invisible),
];

$doc = Document::fromString(lines_pdf('Hello'));
$page = $doc->page(0);
$text = $page->object(0);
echo state($text), "\n";
foreach ($setters as $set) {
    $set($text);
}
echo state($text), ' ', $page->text(), "\n";
$again = Document::fromString($doc->toString())->page(0);
echo state($again->object(0)), ' ', $again->text(), "\n";

echo "-- rejected values\n";
foreach ([
    'empty text' => fn() => $text->setText(''),
    'NUL' => fn() => $text->setText("a\0b"),
    'invalid UTF-8' => fn() => $text->setText("\xFF"),
    'negative size' => fn() => $text->setFontSize(-1.0),
    'NAN size' => fn() => $text->setFontSize(NAN),
    '1e300 size' => fn() => $text->setFontSize(1e300),
    'Unknown mode' => fn() => $text->setRenderMode(TextRenderMode::Unknown),
] as $label => $fn) {
    expect_throws($label, ValueError::class, $fn);
}
echo state($text), "\n";
$text->setFontSize(0.0);
var_dump($text->fontSize());

echo "-- clip modes\n";
$text->setRenderMode(TextRenderMode::Clip);
echo $text->renderMode()->name, "\n";
expect_throws('save', UnsupportedException::class, fn() => $doc->toString(), 'clipping text');
$text->setActive(false);
var_dump(count(Document::fromString($doc->toString())->page(0)->objects()));

echo "-- detached\n";
$doc = Document::fromString(lines_pdf('Hello'));
$page = $doc->page(0);
$text = $page->removeObject(0);
foreach ($setters as $set) {
    $set($text);
}
$page->insertObject($text);
echo state(Document::fromString($doc->toString())->page(0)->object(0)), "\n";

echo "-- refused\n";
$font = '/Resources << /Font << /F1 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> >> >> ';
$form = Document::fromString(objects_pdf('/Fm Do', ['Fm' => form_xobject('BT /F1 12 Tf 0 20 Td (Form) Tj ET', 100, 100, $font)]));
$inner = $form->page(0)->object(0)->object(0);
$doc = Document::fromString(lines_pdf('Hello'));
$other = $doc->page(0);
$stale = $doc->page(0)->object(0);
$other->object(0)->setFontSize(20.0);
foreach ($setters as $name => $set) {
    expect_throws("$name in a form XObject", UnsupportedException::class, fn() => $set($inner));
    expect_throws("$name against another Page's edits", PdfiumException::class, fn() => $set($stale));
}
echo state($inner), "\n";
?>
--EXPECT--
["Hello",12,"Fill"]
["Changed",30,"Invisible"] Changed
["Changed",30,"Invisible"] Changed
-- rejected values
empty text: ok
NUL: ok
invalid UTF-8: ok
negative size: ok
NAN size: ok
1e300 size: ok
Unknown mode: ok
["Changed",30,"Invisible"]
float(0)
-- clip modes
Clip
save: ok
int(0)
-- detached
["Changed",30,"Invisible"]
-- refused
setText in a form XObject: ok
setText against another Page's edits: ok
setFontSize in a form XObject: ok
setFontSize against another Page's edits: ok
setRenderMode in a form XObject: ok
setRenderMode against another Page's edits: ok
["Form",12,"Fill"]
