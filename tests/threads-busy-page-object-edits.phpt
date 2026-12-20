--TEST--
While another thread is inside PDFium, the page object edits throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Matrix;

$doc = Pdfium\Document::fromString(objects_pdf(
    '0 0 1 rg [3 1] 0 d 0 0 5 5 re B 10 0 5 5 re f 20 0 5 5 re f 30 0 5 5 re S 40 0 5 5 re f 50 0 5 5 re f 60 0 5 5 re f',
));
$page = $doc->page(0);
[$first, $filled, $moved, $dashed, $hidden, $removed, $inserted] = $page->objects();
$inserted->remove();
$active = true;

$state = fn() => with_retry(function () use ($page, $removed, $inserted): string {
    $s = $page->objectCount() . ($removed->isDetached() ? ' R' : ' r') . ($inserted->isDetached() ? 'I' : 'i');
    foreach ([...$page->objects(), $inserted] as $o) {
        $m = $o->matrix();
        $s .= sprintf(' %s|%s|%s,%s|%s|%d', $o->bounds()->left, color($o->fillColor()), $m->e, $m->f,
            implode(',', $o->dashArray()), $o->isActive());
    }
    return $s;
});
$ops = [
    'setFillColor()' => fn() => $filled->setFillColor(new Color(random_int(0, 255), 0, 0)),
    'setMatrix()' => fn() => $moved->setMatrix(new Matrix(e: random_int(0, 50))),
    'setDashPattern()' => fn() => $dashed->setDashPattern([random_int(1, 9), 1]),
    'setActive()' => function () use ($hidden, &$active) {
        $hidden->setActive(!$active);
        $active = !$active;
    },
    // A successful remove or insert is undone, so the next try can do the same again.
    'remove()' => function () use ($page, $removed) {
        $removed->remove();
        with_retry(fn() => $page->insertObject($removed));
    },
    'Page::insertObject()' => function () use ($page, $inserted) {
        $page->insertObject($inserted, 0);
        with_retry(fn() => $inserted->remove());
    },
    'Page::removeObject()' => function () use ($page) {
        $o = $page->removeObject(0);
        with_retry(fn() => $page->insertObject($o, 0));
    },
    // Busy comes first, as for the other Page methods: the object is checked inside PDFium.
    'Page::insertObject() of an object not removed' => function () use ($page, $first) {
        try {
            $page->insertObject($first);
        } catch (ValueError) {
        }
    },
];
$busyOps = [];

$renderer = renderer_start();

$end = microtime(true) + 10;
while (count($busyOps) < count($ops) && microtime(true) < $end) {
    foreach ($ops as $name => $try) {
        if (isset($busyOps[$name])) {
            continue;
        }
        $before = $state();
        usleep(random_int(0, 5000));
        try {
            $try();
        } catch (Pdfium\BusyException $e) {
            $busyOps[$name] = $state() === $before;
        }
    }
}

$renders = renderer_stop($renderer);
var_dump($renders > 0);
foreach (array_keys($ops) as $name) {
    echo "busy $name changed nothing: ", ($busyOps[$name] ?? false) ? 'yes' : 'no', "\n";
}
$re = Pdfium\Document::fromString(with_retry(fn() => $doc->toString()))->page(0);
var_dump($re->objectCount() === with_retry(fn() => $page->objectCount()) - ($hidden->isActive() ? 0 : 1));
?>
--EXPECT--
bool(true)
busy setFillColor() changed nothing: yes
busy setMatrix() changed nothing: yes
busy setDashPattern() changed nothing: yes
busy setActive() changed nothing: yes
busy remove() changed nothing: yes
busy Page::insertObject() changed nothing: yes
busy Page::removeObject() changed nothing: yes
busy Page::insertObject() of an object not removed changed nothing: yes
bool(true)
