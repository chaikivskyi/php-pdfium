--TEST--
Page::objectCount(), objects() and object() list the page's objects by class
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$page = Pdfium\Document::fromString(every_object_pdf())->page(0);

var_dump($page->objectCount());
var_dump(array_map('get_class', $page->objects()));
var_dump(get_class($page->object(4)));
foreach ([-1, 5] as $i) {
    try {
        $page->object($i);
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}

$empty = Pdfium\Document::fromString(objects_pdf(''))->page(0);
var_dump($empty->objectCount(), $empty->objects());
try {
    $empty->object(0);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
int(5)
array(5) {
  [0]=>
  string(17) "Pdfium\PathObject"
  [1]=>
  string(17) "Pdfium\TextObject"
  [2]=>
  string(18) "Pdfium\ImageObject"
  [3]=>
  string(20) "Pdfium\ShadingObject"
  [4]=>
  string(18) "Pdfium\FormXObject"
}
string(18) "Pdfium\FormXObject"
Pdfium\Page::object(): Argument #1 ($index) must be between 0 and 4
Pdfium\Page::object(): Argument #1 ($index) must be between 0 and 4
int(0)
array(0) {
}
Pdfium\Page::object(): Argument #1 ($index) must be a page object index, but the page has no objects
