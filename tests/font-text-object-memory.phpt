--TEST--
TextObject::text(), TextObject::renderedBitmap(), Font::baseName(), Font::familyName(), Font::data(), Font::glyphPath() and TextPage::textObject() throw MemoryException under a tight memory_limit
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\MemoryException;

function check_oom(string $label, callable $fn, int $headroom = 2 << 20): void
{
    gc_mem_caches();
    ini_set('memory_limit', (string) (memory_get_usage(true) + $headroom));
    try {
        $fn();
        echo "$label: did not throw\n";
    } catch (MemoryException $e) {
        echo "$label: ", $e->getMessage(), "\n";
    } finally {
        ini_set('memory_limit', '256M');
    }
}

$bigText = '[' . str_repeat('(' . str_repeat('A', 1000) . ') ', 1000) . '] TJ';
$doc = Document::fromString(objects_pdf(
    "BT /F1 12 Tf 72 700 Td $bigText ET\nBT /F1 24 Tf 72 600 Td (Hello) Tj ET",
));
unset($bigText);
$page = $doc->page(0);
$longObj = $page->object(0);
$helloObj = $page->object(1);
$font = $helloObj->font();

// Build a page with many listed path objects (to grow the object record table) and an unlisted nested form text object.
$nestedDoc = Document::fromString(objects_pdf(
    str_repeat('0 0 1 1 re f ', 2000) . 'q 1 0 0 1 20 20 cm /Fm1 Do Q',
    [
        'Fm1' => ['q 1 0 0 1 10 10 cm /Fm2 Do Q', '/XObject << /Fm2 7 0 R >>'],
        'Fm2' => ['BT /F1 12 Tf 0 20 Td (Deep) Tj ET', '/Font << /F1 5 0 R >>'],
    ],
));
$nestedPage = $nestedDoc->page(0);
$listedPaths = $nestedPage->objects();
$tp = $nestedPage->textPage();

check_oom('text', fn() => $longObj->text(), 3 << 20);
check_oom('renderedBitmap', fn() => $helloObj->renderedBitmap(100.0), 8 << 20);
check_oom('baseName', fn() => $font->baseName(), 2 << 20);
check_oom('familyName', fn() => $font->familyName(), 2 << 20);
check_oom('fontData', fn() => $font->data(), 2 << 20);
check_oom('glyphPath', fn() => $font->glyphPath('B'), 2 << 20);
check_oom('textObject', fn() => $tp->textObject(0), (2 << 20) + 65536);

// After restoring memory_limit, every call succeeds.
var_dump(
    strlen($longObj->text()) === 1000000,
    $helloObj->renderedBitmap(1.0)?->width() > 0,
    $font->baseName() === 'Helvetica',
    is_string($font->familyName()) && $font->familyName() !== '',
    strlen($font->data() ?? '') > 0,
    count($font->glyphPath('B') ?? []) > 0,
    $tp->textObject(0)?->text(),
);
?>
--EXPECTF--
text: Allowed memory size of %d bytes exhausted reading the text object's text (tried to allocate %d bytes)
renderedBitmap: Allowed memory size of %d bytes exhausted reading the rendered text bitmap (tried to allocate %d bytes)
baseName: Allowed memory size of %d bytes exhausted reading the font base name (tried to allocate %d bytes)
familyName: Allowed memory size of %d bytes exhausted reading the font family name (tried to allocate %d bytes)
fontData: Allowed memory size of %d bytes exhausted reading the font data (tried to allocate %d bytes)
glyphPath: Allowed memory size of %d bytes exhausted reading the glyph path (tried to allocate %d bytes)
textObject: Allowed memory size of %d bytes exhausted reading the text object (tried to allocate %d bytes)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
string(4) "Deep"
