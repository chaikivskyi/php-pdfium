--TEST--
PageObject::addMark(), addExistingMark() and removeMark() refuse null bytes, foreign marks, form XObject contents and outdated pages, and a refusal changes nothing
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PathObject;
use Pdfium\PdfiumException;
use Pdfium\Rect;
use Pdfium\UnsupportedException;

$content = '/A BMC 0 0 5 5 re f EMC /B BMC 10 0 5 5 re f EMC /Fm Do /Sh1 sh';
$doc = Document::fromString(objects_pdf($content, ['Fm' => ['/F BMC 0 0 5 5 re f EMC', '']], SHADING_RESOURCES));
$page = $doc->page(0);
[$a, $b, $form] = $page->objects();
$inner = $form->object(0);
$ma = $a->marks()[0];
$mf = $inner->marks()[0];
$foreign = Document::fromString(objects_pdf('/X BMC 0 0 1 1 re f EMC'))->page(0)->object(0)->marks()[0];
$path = PathObject::fromRect(new Rect(0, 0, 5, 5));
$unbound = $path->addMark('U');

expect_throws('add NUL', ValueError::class, fn() => $a->addMark("a\0b"), 'must not contain any null bytes');
expect_throws('remove another object\'s mark', ValueError::class, fn() => $b->removeMark($ma), 'must be a content mark of this page object');
$same = 'must belong to the same document as this page object';
expect_throws('other document', ValueError::class, fn() => $a->addExistingMark($foreign), $same);
expect_throws('mark of a new path', ValueError::class, fn() => $a->addExistingMark($unbound), $same);
expect_throws('onto a new path', ValueError::class, fn() => $path->addExistingMark($ma), $same);
expect_throws('new path onto itself', ValueError::class, fn() => $path->addExistingMark($unbound), $same);
expect_throws('form add', UnsupportedException::class, fn() => $inner->addMark('A'));
expect_throws('form share', UnsupportedException::class, fn() => $inner->addExistingMark($ma));
expect_throws('form remove', UnsupportedException::class, fn() => $inner->removeMark($mf));

$names = fn() => json_encode(array_map(fn($o) => array_map(fn($m) => $m->name(), $o->marks()), [$a, $b, $inner, $path]));
echo $names(), "\n";
echo 'page not edited: ', strlen($doc->toString()) > 0 ? 'yes' : 'no', "\n";

$b->addExistingMark($mf);
echo $names(), "\n";
expect_throws('page edited', UnsupportedException::class, fn() => $doc->toString(), 'shading');

$doc = Document::fromString(objects_pdf('/A BMC 0 0 5 5 re f EMC'));
$stale = $doc->page(0)->object(0);
$mark = $stale->marks()[0];
$doc->page(0)->object(0)->addMark('B');
$doc->toString();
$outdated = 'was written through another Page';
expect_throws('outdated add', PdfiumException::class, fn() => $stale->addMark('C'), $outdated);
expect_throws('outdated share', PdfiumException::class, fn() => $stale->addExistingMark($mark), $outdated);
expect_throws('outdated remove', PdfiumException::class, fn() => $stale->removeMark($mark), $outdated);
echo count($stale->marks()), "\n";
?>
--EXPECT--
add NUL: ok
remove another object's mark: ok
other document: ok
mark of a new path: ok
onto a new path: ok
new path onto itself: ok
form add: ok
form share: ok
form remove: ok
[["A"],["B"],["F"],["U"]]
page not edited: yes
[["A"],["B","F"],["F"],["U"]]
page edited: ok
outdated add: ok
outdated share: ok
outdated remove: ok
1
