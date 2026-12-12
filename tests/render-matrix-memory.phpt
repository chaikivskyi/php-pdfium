--TEST--
Page::renderWithMatrix() refuses a bitmap that would not fit under memory_limit
--EXTENSIONS--
pdfium
--INI--
memory_limit=64M
--FILE--
<?php
$page = Pdfium\Document::fromFile(__DIR__ . '/fixtures/text-3pages.pdf')->page(0);
try {
    $page->renderWithMatrix(Pdfium\Matrix::identity(), 5000, 5000);
} catch (Pdfium\MemoryException $e) {
    echo "MemoryException\n";
}
var_dump($page->renderWithMatrix(Pdfium\Matrix::identity(), 100, 100)->width());
?>
--EXPECT--
MemoryException
int(100)
