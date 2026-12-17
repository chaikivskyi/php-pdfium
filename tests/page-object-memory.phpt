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
$parts = [];
for ($i = 0; $i < 200000; $i++) {
    $parts[] = "/p$i 1";
}
$params = implode(' ', $parts);
$parts = ['/A (' . str_repeat('a', 5 << 19) . ')'];
for ($i = 0; $i < 100000; $i++) {
    $parts[] = "/q$i 1";
}
$earlyBig = implode(' ', $parts);
unset($parts);
$content = '/Fm1 Do [' . str_repeat('1 2 ', 500000) . '] 0 d 0 0 5 5 re S ' . "/P << $params >> BDC 0 0 5 5 re f EMC "
    . str_repeat('/P /MC2 BDC ', 100) . '0 0 5 5 re f' . str_repeat(' EMC', 100)
    . ' /P /MC0 BDC 0 0 5 5 re f EMC'
    . ' ' . str_repeat('/' . str_repeat('M', 250) . ' BMC ', 11000) . '0 0 5 5 re f' . str_repeat(' EMC', 11000)
    . ' /P /MC1 BDC 0 0 5 5 re f EMC';
$pdf = page_pdf(
    612,
    792,
    $content,
    '/XObject << /Fm1 6 0 R >> /Properties << /MC0 7 0 R /MC1 8 0 R /MC2 9 0 R >>',
    [
        form_xobject(str_repeat('0 0 1 1 re f ', 200000), 100, 100, '/Resources << >> '),
        '<< /ActualText (' . str_repeat('a', 4 << 20) . ') >>',
        "<< $earlyBig >>",
        '<< /MCID 1 /S (' . str_repeat('s', 100000) . ') >>',
    ],
);
unset($params, $earlyBig, $content);
$page = Pdfium\Document::fromString($pdf)->page(0);
unset($pdf);
[$form, $dashed, $marked, $manyMarks, $bigParam, $bigNames, $earlyBigMark] = $page->objects();

// PDFium loads nested marks in time quadratic in their depth and cuts names at about 254 bytes,
// so $manyMarks shares a large /Properties dict across 100 marks and $bigNames nests 11000 deep
// (checked both at the up-front estimate and mid-loop).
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
check_oom(fn() => $marked->marks());
check_oom(fn() => $manyMarks->marks(), 4 << 20);
check_oom(fn() => $bigParam->marks());
check_oom(fn() => $bigNames->marks(), 3 << 20);
check_oom(fn() => $bigNames->marks(), 4 << 20);
check_oom(fn() => $earlyBigMark->marks());
echo $many->objectCount(), ' ', $form->objectCount(), "\n";
?>
--EXPECTF--
Allowed memory size of %d bytes exhausted reading the page objects (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the page objects (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the dash array (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted reading the content marks (tried to allocate %d bytes)
200000 200000
