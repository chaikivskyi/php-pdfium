--TEST--
Page::objects(), FormXObject::objects(), PageObject::dashArray() and PageObject::marks() throw MemoryException, not a fatal error, when the result would not fit under memory_limit
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$many = Pdfium\Document::fromString(objects_pdf(str_repeat('0 0 1 1 re f ', 200000)))->page(0);
$content = '/Fm1 Do [' . str_repeat('1 2 ', 500000) . '] 0 d 0 0 5 5 re S '
    . str_repeat('/M BMC ', 5000) . '0 0 5 5 re f' . str_repeat(' EMC', 5000);
$pdf = page_pdf(612, 792, $content, '/XObject << /Fm1 6 0 R >>', [
    form_xobject(str_repeat('0 0 1 1 re f ', 200000), 100, 100, '/Resources << >> '),
]);
unset($content);
$page = Pdfium\Document::fromString($pdf)->page(0);
unset($pdf);
[$form, $dashed, $nested] = $page->objects();

function check_oom(callable $fn, int $headroom = 16 << 20): void
{
    gc_mem_caches();
    ini_set('memory_limit', (string) (memory_get_usage(true) + $headroom));
    try {
        $fn();
        echo "did not throw\n";
    } catch (Pdfium\MemoryException $e) {
        echo $e->getMessage(), "\n";
    } finally {
        ini_set('memory_limit', '256M');
    }
}

check_oom(fn() => $many->objects());
check_oom(fn() => $form->objects());
check_oom(fn() => $dashed->dashArray());
check_oom(fn() => $nested->marks(), 1 << 20);
echo $many->objectCount(), ' ', $form->objectCount(), "\n";
?>
--EXPECTF--
Allowed memory size of %d bytes exhausted reading the page objects (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the page objects (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the dash array (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
200000 200000
