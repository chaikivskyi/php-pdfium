--TEST--
findBookmark() throws MemoryException, never a fatal error, when the outline or the entry found would not fit under memory_limit
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (getenv('USE_ZEND_ALLOC') === '0') die('skip walks a large outline, minutes without the Zend allocator'); ?>
--INI--
memory_limit=512M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(nav_pdf('/Outlines 6 0 R', [
    '<< /Type /Outlines /First 7 0 R /Last 7 0 R >>',
    '<< /Title (Small) /Parent 6 0 R /First 8 0 R /Last 8 0 R >>',
    '<< /Title (' . str_repeat('A', 12 << 20) . ') /Parent 7 0 R >>',
]));
ini_set('memory_limit', (string) (memory_get_usage(true) + (32 << 20)));
try { $doc->findBookmark('Small'); } catch (Pdfium\MemoryException $e) { echo $e->getMessage(), "\n"; }
ini_set('memory_limit', '512M');
unset($doc);
$n = 70000;
$objs = ['<< /Type /Outlines /First 7 0 R /Last ' . ($n + 6) . ' 0 R >>'];
for ($i = 0; $i < $n; $i++) {
    $objs[] = '<< /Title (B) /Parent 6 0 R' . ($i + 1 < $n ? ' /Next ' . ($i + 8) . ' 0 R' : '') . ' >>';
}
$flat = Pdfium\Document::fromString(nav_pdf('/Outlines 6 0 R', $objs));
unset($objs);
$base = memory_get_usage(true);
$seen = [];
for ($extra = 256 << 10; $extra <= 64 << 20; $extra += 256 << 10) {
    ini_set('memory_limit', (string) ($base + $extra));
    try {
        $flat->findBookmark('Z');
        break;
    } catch (Pdfium\MemoryException $e) {
        $seen[preg_replace('/\d+/', 'N', $e->getMessage())] = true;
    }
}
ini_set('memory_limit', '512M');
var_dump(isset($seen['Allowed memory size of N bytes exhausted reading the outline (tried to allocate N bytes)']));
var_dump($flat->findBookmark('Z'), $flat->findBookmark('B')->title);
?>
--EXPECTF--
Allowed memory size of %d bytes exhausted reading the bookmarks (tried to allocate %d bytes)
bool(true)
NULL
string(1) "B"
