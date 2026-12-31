--TEST--
Page::drawImage() throws MemoryException when decoding a large PNG would exceed memory_limit, and leaves the page unchanged
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
--INI--
memory_limit=128M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$path = sys_get_temp_dir() . '/php-pdfium-draw-image-' . getmypid() . '.png';
file_put_contents($path, png_build(2000, 2000, 8, 2, str_repeat("\x00" . str_repeat("\xFF\x00\x00", 2000), 2000)));
try {
    $page = Pdfium\Document::create()->addPage(100, 100);
    expect_oom('tight memory png', fn () => $page->drawImage($path, 0, 0), 'decoding the PNG', 3 << 20, match: 'ok');
    var_dump(count($page->images()));
    $page->drawImage($path, 0, 0, 10, 10);
    echo rect($page->images()[0]->bounds()), "\n";
} finally {
    unlink($path);
}
?>
--EXPECT--
tight memory png: ok
int(0)
0 0 10 10
