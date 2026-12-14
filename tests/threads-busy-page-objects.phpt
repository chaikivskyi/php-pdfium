--TEST--
While another thread is inside PDFium, the page object methods throw BusyException and do nothing; releasing a PageObject never does
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';
$pdf = objects_pdf(
    '0 0 1 rg 2 w [3 1] 0 d 10 10 20 20 re B /Fm1 Do BT /F1 12 Tf 10 10 Td (A) Tj ET',
    ['Fm1' => ['0 0 5 5 re f', '']],
);
$opage = Pdfium\Document::fromString($pdf)->page(0);
[$path, $form, $text] = $opage->objects();
$same = fn() => with_retry(fn() => $opage->objectCount()) === 3 && with_retry(fn() => $path->bounds()->right) === 32.0;
$ops = [
    'objects()' => [fn() => $opage->objects(), $same],
    'object()' => [fn() => $opage->object(0), $same],
    'objectCount()' => [fn() => $opage->objectCount(), $same],
    'bounds()' => [fn() => $path->bounds(), $same],
    'rotatedBounds()' => [fn() => $text->rotatedBounds(), $same],
    'matrix()' => [fn() => $path->matrix(), $same],
    'fillColor()' => [fn() => $path->fillColor(), fn() => with_retry(fn() => $path->fillColor()->blue) === 255 && $same()],
    'dashArray()' => [fn() => $path->dashArray(), fn() => with_retry(fn() => $path->dashArray()) === [3.0, 1.0] && $same()],
    'marks()' => [fn() => $path->marks(), fn() => with_retry(fn() => $path->marks()) === [] && $same()],
    'FormXObject::objects()' => [fn() => $form->objects(), fn() => with_retry(fn() => count($form->objects())) === 1 && $same()],
];
$busyOps = [];

$renderer = renderer_start();

$releaseNeverBusy = true;
$end = microtime(true) + 10;
while (count($busyOps) < count($ops) && microtime(true) < $end) {
    $released = with_retry(fn() => Pdfium\Document::fromString($pdf)->page(0)->object(0));
    usleep(random_int(0, 5000));
    try {
        unset($released);
    } catch (Pdfium\BusyException $e) {
        $releaseNeverBusy = false;
    }
    foreach ($ops as $name => [$try, $changedNothing]) {
        if (isset($busyOps[$name])) {
            continue;
        }
        usleep(random_int(0, 5000));
        try {
            $try();
        } catch (Pdfium\BusyException $e) {
            $busyOps[$name] = $changedNothing();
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
busy objects() changed nothing: yes
busy object() changed nothing: yes
busy objectCount() changed nothing: yes
busy bounds() changed nothing: yes
busy rotatedBounds() changed nothing: yes
busy matrix() changed nothing: yes
busy fillColor() changed nothing: yes
busy dashArray() changed nothing: yes
busy marks() changed nothing: yes
busy FormXObject::objects() changed nothing: yes
release never busy: yes
