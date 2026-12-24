--TEST--
TextObject::text(), fontSize(), and renderMode(), including U+0002/U+FFFE normalization, page text-page cache invalidation, and FormXObject nesting
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PdfiumException;
use Pdfium\TextObject;
use Pdfium\TextRenderMode;

// Standard text objects with render modes 0..7 and distinct font sizes.
$content = '';
for ($m = 0; $m <= 7; $m++) {
    $size = 10 + $m * 2;
    $y = 700 - $m * 40;
    $content .= "BT /F1 $size Tf $m Tr 72 $y Td (Mode $m) Tj ET\n";
}
$doc = Document::fromString(page_pdf(612, 792, $content));
$page = $doc->page(0);
$objs = $page->objects();
var_dump(count($objs));
foreach ($objs as $i => $obj) {
    assert($obj instanceof TextObject);
    echo "$i: ", json_encode($obj->text()), ' size=', $obj->fontSize(), ' mode=', $obj->renderMode()->name, "\n";
}

// Verify TextRenderMode enum cases match the expected names.
var_dump(array_map(fn($c) => $c->name, TextRenderMode::cases()));

// U+FFFE normalization: joined hyphen becomes "-" and unmapped character is dropped.
$hyphenPage = Document::fromString(lines_pdf('some hyphen-', 'ated'))->page(0);
$hyphenObjs = $hyphenPage->objects();
echo 'hyphen[0]: ', json_encode($hyphenObjs[0]->text()), "\n";
echo 'hyphen[1]: ', json_encode($hyphenObjs[1]->text()), "\n";

$cmapPage = Document::fromString(cmap_pdf('BT /F2 12 Tf 72 700 Td (aAb) Tj ET', '<41> <00410000>'))->page(0);
$cmapObj = $cmapPage->object(0);
assert($cmapObj instanceof TextObject);
echo 'cmap: ', json_encode($cmapObj->text()), ' match=', ($cmapObj->text() === $cmapPage->text() ? 'true' : 'false'), "\n";

$fffePage = Document::fromString(cmap_pdf('BT /F2 12 Tf 72 700 Td (aAb) Tj ET', '<41> <FFFE>'))->page(0);
echo 'fffe: ', json_encode($fffePage->object(0)->text()), ' match=', ($fffePage->object(0)->text() === $fffePage->text() ? 'true' : 'false'), "\n";

$fffeHyphenPage = Document::fromString(cmap_pdf("BT /F2 12 Tf 72 700 Td (A hyphen-) Tj ET\nBT /F2 12 Tf 72 600 Td (ated) Tj ET", '<41> <FFFE>'))->page(0);
echo 'fffe+hyphen: ', json_encode($fffeHyphenPage->object(0)->text()), ' page=', json_encode($fffeHyphenPage->text()), "\n";

$stxPage = Document::fromString(lines_pdf('a\002b hyphen-', 'ated'))->page(0);
echo 'stx+hyphen: ', json_encode($stxPage->object(0)->text()), ' page=', json_encode($stxPage->text()), "\n";

$nonBmpPage = Document::fromString(cmap_pdf('BT /F2 12 Tf 72 700 Td (A some hyphen-) Tj ET BT /F2 12 Tf 72 600 Td (ated A) Tj ET', '<41> <D83DDE00>'))->page(0);
echo 'nonbmp+hyphen: ', json_encode($nonBmpPage->object(0)->text()), "\n";

// Repeated reads via cache, setActive(false)/(true), remove/re-insert, and write-back.
$cacheDoc = Document::fromString(lines_pdf('First line', 'Second line'));
$cachePage = $cacheDoc->page(0);
$first = $cachePage->object(0);
$second = $cachePage->object(1);
assert($first instanceof TextObject && $second instanceof TextObject);
echo 'cache1: ', json_encode([$first->text(), $second->text(), $first->text()]), "\n";

$first->setActive(false);
echo 'hidden: ', json_encode([$first->text(), $second->text()]), "\n";
$first->setActive(true);
echo 'shown: ', json_encode([$first->text(), $second->text()]), "\n";

$first->remove();
expect_throws('detached text', PdfiumException::class, fn() => $first->text(), 'Cannot read the text of a detached text object');
echo 'after remove second: ', json_encode($second->text()), "\n";

$cachePage->insertObject($first, 0);
echo 'reinserted: ', json_encode([$first->text(), $second->text()]), "\n";

$saved = $cacheDoc->toString();
echo 'after save: ', json_encode([$first->text(), $second->text()]), "\n";
$reloaded = Document::fromString($saved)->page(0);
echo 'reloaded: ', json_encode([$reloaded->object(0)->text(), $reloaded->object(1)->text()]), "\n";

// Mutate page before the first text() call (clears text_page_stale on initial load).
$dirtyBeforeDoc = Document::fromString(lines_pdf('Alpha', 'Beta'));
$dirtyBeforePage = $dirtyBeforeDoc->page(0);
$dirtyA = $dirtyBeforePage->object(0);
$dirtyB = $dirtyBeforePage->object(1);
$dirtyA->setActive(false);
echo 'dirty before read: ', json_encode([$dirtyA->text(), $dirtyB->text(), $dirtyB->text()]), "\n";
$dirtyA->setActive(true);
echo 'dirty before restored: ', json_encode([$dirtyA->text(), $dirtyB->text()]), "\n";

// Reading another page's text replaces the cached page; edits, saves and freed pages still read correctly.
$source = Document::fromString(lines_pdf('One', 'Two'));
$multiDoc = Document::create();
$multiDoc->insertPages($source);
$multiDoc->insertPages($source);
$pageA = $multiDoc->page(0);
$pageB = $multiDoc->page(1);
[$a1, $a2] = $pageA->objects();
[$b1, $b2] = $pageB->objects();
echo 'alternate: ', json_encode([$a1->text(), $b2->text(), $a2->text(), $b1->text()]), "\n";
$a1->setActive(false);
echo 'edit uncached: ', json_encode([$b1->text(), $a1->text(), $a2->text(), $b2->text()]), "\n";
$a1->setActive(true);
$multiDoc->toString();
echo 'after multi save: ', json_encode([$a1->text(), $b1->text()]), "\n";
unset($pageB, $b1, $b2);
echo 'after freeing cached page: ', json_encode([$a1->text(), $a2->text()]), "\n";
$multiDoc->deletePage(0);
$left = $multiDoc->page(0)->object(1);
expect_throws('deleted page text', PdfiumException::class, fn() => $a1->text(), 'The page was deleted from its document');
echo 'after deleting cached page: ', json_encode($left->text()), "\n";
unset($pageA, $a1, $a2);
echo 'after freeing deleted page: ', json_encode($left->text()), "\n";

// Rotating the page refreshes the cached text, also through another Page for the same page.
$rotated = objects_pdf('BT /F1 12 Tf 72 700 Td (one) Tj ET BT /F1 12 Tf 110 700 Td (two) Tj ET');
$texts = fn($page) => array_map(fn($o) => $o->text(), $page->objects());
$freshPage = Document::fromString($rotated)->page(0);
$freshPage->setRotation(180);
$rotDoc = Document::fromString($rotated);
$rotPage = $rotDoc->page(0);
$rotOther = $rotDoc->page(0);
$upright = $texts($rotPage);
$rotOther->setRotation(180);
echo 'rotated: ', json_encode([$upright !== $texts($freshPage), $texts($rotPage) === $texts($freshPage)]), "\n";
$rotPage->setRotation(0);
echo 'rotated back: ', json_encode($texts($rotPage) === $upright), "\n";

// TextObject inside a FormXObject: reads normally, throws after removing the parent form.
$formDoc = Document::fromString(objects_pdf(
    'q 1 0 0 1 50 50 cm /Fm1 Do Q',
    ['Fm1' => ['BT /F1 18 Tf 2 Tr 10 20 Td (Inside Form) Tj ET', '/Font << /F1 5 0 R >>']],
));
$formPage = $formDoc->page(0);
$form = $formPage->object(0);
$inner = $form->object(0);
assert($inner instanceof TextObject);
echo 'form text: ', json_encode($inner->text()), ' size=', $inner->fontSize(), ' mode=', $inner->renderMode()->name, "\n";
$form->remove();
expect_throws('removed form child text', PdfiumException::class, fn() => $inner->text(), 'Cannot read the text of a detached text object');
?>
--EXPECT--
int(8)
0: "Mode 0" size=10 mode=Fill
1: "Mode 1" size=12 mode=Stroke
2: "Mode 2" size=14 mode=FillStroke
3: "Mode 3" size=16 mode=Invisible
4: "Mode 4" size=18 mode=FillClip
5: "Mode 5" size=20 mode=StrokeClip
6: "Mode 6" size=22 mode=FillStrokeClip
7: "Mode 7" size=24 mode=Clip
array(9) {
  [0]=>
  string(7) "Unknown"
  [1]=>
  string(4) "Fill"
  [2]=>
  string(6) "Stroke"
  [3]=>
  string(10) "FillStroke"
  [4]=>
  string(9) "Invisible"
  [5]=>
  string(8) "FillClip"
  [6]=>
  string(10) "StrokeClip"
  [7]=>
  string(14) "FillStrokeClip"
  [8]=>
  string(4) "Clip"
}
hyphen[0]: "some hyphen-"
hyphen[1]: "ated"
cmap: "aAb" match=true
fffe: "ab" match=true
fffe+hyphen: " hyphen-" page=" hyphen-ated"
stx+hyphen: "ab hyphen-" page="ab hyphen-ated"
nonbmp+hyphen: "\ud83d\ude00 some hyphen-"
cache1: ["First line","Second line","First line"]
hidden: ["","Second line"]
shown: ["First line","Second line"]
detached text: ok
after remove second: "Second line"
reinserted: ["First line","Second line"]
after save: ["First line","Second line"]
reloaded: ["First line","Second line"]
dirty before read: ["","Beta","Beta"]
dirty before restored: ["Alpha","Beta"]
alternate: ["One","Two","Two","One"]
edit uncached: ["One","","Two","Two"]
after multi save: ["One","One"]
after freeing cached page: ["One","Two"]
deleted page text: ok
after deleting cached page: "Two"
after freeing deleted page: "Two"
rotated: [true,true]
rotated back: true
form text: "Inside Form" size=18 mode=FillStroke
removed form child text: ok
