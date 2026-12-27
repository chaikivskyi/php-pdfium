--TEST--
Page::fonts() throws MemoryException when the list or a font name would not fit under memory_limit
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (getenv('USE_ZEND_ALLOC') === '0') die('skip memory_limit needs the Zend allocator'); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$resources = $content = '';
$fonts = [];
for ($i = 0; $i < 30000; $i++) {
    $resources .= "/G$i " . (6 + $i) . ' 0 R ';
    $content .= "/G$i 1 Tf (A) Tj ";
    $fonts[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
}
$many = Pdfium\Document::fromString(page_pdf(612, 792, "BT $content ET", "/Font << $resources >>", $fonts))->page(0);
$name = str_repeat('a', 8 << 20);
// A /BaseFont written as a string is not held to the 255 bytes of a PDF name.
$long = Pdfium\Document::fromString(page_pdf(612, 792, 'BT /F2 1 Tf (A) Tj ET', '/Font << /F2 6 0 R >>',
    ["<< /Type /Font /Subtype /TrueType /BaseFont ($name) >>"]))->page(0);
unset($resources, $content, $fonts);
$many->text();
$long->text();

expect_oom('many fonts', fn() => $many->fonts(), "listing the page's fonts");
expect_oom('long name', fn() => $long->fonts(), "listing the page's fonts");
var_dump(count($many->fonts()), $long->fonts()[0]->baseName === $name);
?>
--EXPECT--
many fonts: MemoryException
long name: MemoryException
int(30000)
bool(true)
