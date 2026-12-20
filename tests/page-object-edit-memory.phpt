--TEST--
PageObject::setDashPattern() throws MemoryException, not a fatal error, when the lengths would not fit under memory_limit; editing every object of a large page writes its content back once
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function check_oom(callable $fn, int $headroom): void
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

$doc = Pdfium\Document::fromString(objects_pdf('[3 1] 0 d 0 0 5 5 re S'));
$path = $doc->page(0)->object(0);
$lengths = array_fill(0, 1000000, 2.0);
// The 4 MB float buffer does not fit in 1 MB of headroom; the array itself is already allocated.
check_oom(fn() => $path->setDashPattern($lengths), 1 << 20);
unset($lengths);
var_dump($path->dashArray());
var_dump(Pdfium\Document::fromString($doc->toString())->page(0)->object(0)->dashArray());

// When the detached table cannot grow, nothing is removed.
$n = 1 << 14;
$doc = Pdfium\Document::fromString(objects_pdf(str_repeat('0 0 1 1 re f ', $n + 2)));
$page = $doc->page(0);
for ($i = 0; $i < $n; $i++) {
    $page->removeObject(0);
}
$o = $page->object(0);
check_oom(fn() => $o->remove(), 100000);
check_oom(fn() => $page->removeObject(0), 100000);
var_dump($o->isDetached(), $page->objectCount());
unset($o, $page, $doc);

// Writing back after every edit would rewrite the page once per object, which takes minutes here.
// Without the Zend allocator (the sanitizer and Valgrind jobs) the page is smaller and not timed.
$slow = getenv('USE_ZEND_ALLOC') === '0';
$count = $slow ? 20000 : 200000;
$doc = Pdfium\Document::fromString(objects_pdf(str_repeat('0 0 1 1 re f ', $count)));
$page = $doc->page(0);
$color = new Pdfium\Color(10, 20, 30);
$start = hrtime(true);
foreach ($page->objects() as $object) {
    $object->setFillColor($color);
}
$saved = $doc->toString();
$seconds = (hrtime(true) - $start) / 1e9;
echo 'fast enough: ', $slow || $seconds < 30 ? 'yes' : "no, $seconds s", "\n";
unset($page, $doc);
$page = Pdfium\Document::fromString($saved)->page(0);
var_dump($page->objectCount() === $count);
echo color($page->object(0)->fillColor()), ' ', color($page->object($count - 1)->fillColor()), "\n";
?>
--EXPECTF--
Allowed memory size of %d bytes exhausted setting the dash pattern (tried to allocate 4000000 bytes)
array(2) {
  [0]=>
  float(3)
  [1]=>
  float(1)
}
array(2) {
  [0]=>
  float(3)
  [1]=>
  float(1)
}
Allowed memory size of %d bytes exhausted removing the page object (tried to allocate %d bytes)
Allowed memory size of %d bytes exhausted removing the page object (tried to allocate %d bytes)
bool(false)
int(2)
fast enough: yes
bool(true)
10,20,30,255 10,20,30,255
