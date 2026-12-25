--TEST--
While another thread is inside PDFium, the annotation object methods throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Color;

$doc = Pdfium\Document::fromString(appearance_pdf('1 0 0 rg 0 0 5 5 re f 10 0 5 5 re f'));
$a = $doc->page(0)->annotation(0);
[$first, $second] = $a->objects();
$new = fn() => with_retry(fn() => square(random_int(20, 90), 0, new Color(0, 0, 255)));
$detached = $new();

// Not an arrow function: that would keep the first $detached.
$state = function () use ($a, &$detached): string {
    return with_retry(function () use ($a, $detached): string {
        $s = $a->appearance() . ($detached->isDetached() ? ' detached' : ' attached');
        foreach ($a->objects() as $o) {
            $s .= ' ' . $o->segments()[0]->point->x . '|' . color($o->fillColor());
        }
        return $s;
    });
};
$ops = [
    'supportsObjects()' => fn() => $a->supportsObjects(),
    'objectCount()' => fn() => $a->objectCount(),
    'objects()' => fn() => $a->objects(),
    'object()' => fn() => $a->object(0),
    // A successful append takes the object, so the next try gets a new one.
    'appendObject()' => function () use ($a, $new, &$detached) {
        $a->appendObject($detached);
        $detached = $new();
    },
    'updateObject()' => fn() => $a->updateObject($first),
    'removeObject()' => fn() => $a->removeObject(2),
];
// These tries start with a change to write and a third object to remove.
$prepare = [
    'updateObject()' => fn() => with_retry(fn() => $first->setFillColor(new Color(random_int(0, 255), random_int(0, 255), 0))),
    'removeObject()' => function () use ($a, $new) {
        if (count(with_retry(fn() => $a->objects())) < 3) {
            $o = $new();
            with_retry(fn() => $a->appendObject($o));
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
        ($prepare[$name] ?? fn() => null)();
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
with_retry(fn() => $a->updateObject($second));
$re = Pdfium\Document::fromString(with_retry(fn() => $doc->toString()))->page(0)->annotation(0);
var_dump(count($re->objects()) === count($a->objects()));
?>
--EXPECT--
bool(true)
busy supportsObjects() changed nothing: yes
busy objectCount() changed nothing: yes
busy objects() changed nothing: yes
busy object() changed nothing: yes
busy appendObject() changed nothing: yes
busy updateObject() changed nothing: yes
busy removeObject() changed nothing: yes
bool(true)
