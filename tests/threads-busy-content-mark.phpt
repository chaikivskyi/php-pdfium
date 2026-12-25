--TEST--
While another thread is inside PDFium, the content mark methods throw BusyException and change nothing; releasing a ContentMark never does
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

$pdf = objects_pdf('/A << /K 1 /S (x) >> BDC 0 0 5 5 re f EMC /B BMC 10 0 5 5 re f EMC');
$page = Pdfium\Document::fromString($pdf)->page(0);
[$a, $b] = $page->objects();
$mark = $a->marks()[0];

$state = fn() => with_retry(fn() => json_encode(array_map(
    fn($o) => array_map(fn($m) => [$m->name(), $m->params()], $o->marks()),
    [$a, $b],
)));
$ops = [
    'marks()' => fn() => $a->marks(),
    'markedContentId()' => fn() => $a->markedContentId(),
    'addMark()' => function () use ($a) {
        $m = $a->addMark('New');
        with_retry(fn() => $a->removeMark($m));
    },
    'addExistingMark()' => function () use ($b, $mark) {
        $b->addExistingMark($mark);
        with_retry(fn() => $b->removeMark($mark));
    },
    'removeMark()' => function () use ($b) {
        $m = with_retry(fn() => $b->addMark('Gone'));
        usleep(random_int(0, 5000));
        try {
            $b->removeMark($m);
        } catch (Pdfium\BusyException $e) {
            with_retry(fn() => $b->removeMark($m));
            throw $e;
        }
    },
    'name()' => fn() => $mark->name(),
    'params()' => fn() => $mark->params(),
    'blobParam()' => fn() => $mark->blobParam('S'),
    'setParam()' => function () use ($mark) {
        $mark->setParam('K', 2);
        with_retry(fn() => $mark->setParam('K', 1));
    },
    'setBlobParam()' => function () use ($mark) {
        $mark->setBlobParam('S', 'y');
        with_retry(fn() => $mark->setBlobParam('S', 'x'));
    },
    'removeParam()' => function () use ($mark) {
        $mark->removeParam('K');
        with_retry(fn() => $mark->setParam('K', 1));
    },
];
$before = $state();
$busyOps = [];

$renderer = renderer_start();

$releaseNeverBusy = true;
$end = microtime(true) + 10;
while (count($busyOps) < count($ops) && microtime(true) < $end) {
    $released = with_retry(fn() => Pdfium\Document::fromString($pdf)->page(0)->object(0)->marks()[0]);
    usleep(random_int(0, 5000));
    try {
        unset($released);
    } catch (Pdfium\BusyException) {
        $releaseNeverBusy = false;
    }
    foreach ($ops as $name => $try) {
        if (isset($busyOps[$name])) {
            continue;
        }
        usleep(random_int(0, 5000));
        try {
            $try();
        } catch (Pdfium\BusyException) {
            $busyOps[$name] = $state() === $before;
        }
    }
}

$renders = renderer_stop($renderer);
var_dump($renders > 0);
foreach (array_keys($ops) as $name) {
    echo "busy $name changed nothing: ", ($busyOps[$name] ?? false) ? 'yes' : 'no', "\n";
}
echo 'release never busy: ', $releaseNeverBusy ? 'yes' : 'no', "\n";
?>
--EXPECT--
bool(true)
busy marks() changed nothing: yes
busy markedContentId() changed nothing: yes
busy addMark() changed nothing: yes
busy addExistingMark() changed nothing: yes
busy removeMark() changed nothing: yes
busy name() changed nothing: yes
busy params() changed nothing: yes
busy blobParam() changed nothing: yes
busy setParam() changed nothing: yes
busy setBlobParam() changed nothing: yes
busy removeParam() changed nothing: yes
release never busy: yes
