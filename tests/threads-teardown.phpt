--TEST--
Threads that end, exit() or die of a fatal error with live documents, pages, bitmaps and iterators free them while another thread uses PDFium
--EXTENSIONS--
pdfium
--SKIPIF--
<?php
require __DIR__ . '/threads.inc';
threads_skipif();
if (PHP_VERSION_ID < 80400) {
    die('skip parallel crashes before PHP 8.4 when a task dies of memory_limit');
}
?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
$fixtures = __DIR__ . '/fixtures';

$task = static function (string $fixtures, string $how): string {
    $doc = Pdfium\Document::fromFile("$fixtures/text-3pages.pdf");
    $page = $doc->page(1);
    $bitmap = $page->render(150);
    $it = $doc->pages();
    $current = $it->current();
    $GLOBALS['keep'] = [
        Pdfium\Document::fromFile("$fixtures/form.pdf"),
        Pdfium\Document::fromFile("$fixtures/a4.pdf")->page(0),
        Pdfium\Document::fromFile("$fixtures/form.pdf")->page(0)->render(100),
        $doc->pages(),
        $doc, $page, $bitmap, $it, $current,
    ];
    $form = Pdfium\Document::fromFile("$fixtures/form.pdf")->page(0);
    $form->render(72);
    $GLOBALS['keep'][] = $form;
    for ($i = 0; $i < 20; $i++) {
        $page->render(72);
    }
    if ($how === 'exit') {
        exit();
    }
    if ($how === 'fatal') {
        ini_set('memory_limit', '64M');
        $GLOBALS['keep'][] = str_repeat('x', 128 << 20);
    }
    return $how;
};

$runtimes = $futures = [];
foreach (['return', 'return', 'exit', 'fatal'] as $how) {
    $runtimes[] = $runtime = new parallel\Runtime(__DIR__ . '/threads.inc');
    $futures[] = $runtime->run($task, [$fixtures, $how]);
}

$page = Pdfium\Document::fromFile("$fixtures/a4.pdf")->page(0);
$renders = 0;
do {
    $page->render(100);
    $renders++;
    $running = count(array_filter($futures, fn ($f) => !$f->done()));
} while ($running || $renders < 20);

var_dump($futures[0]->value(), $futures[1]->value());

$stop = sys_get_temp_dir() . '/pdfium-threads-teardown-stop-' . getmypid();
@unlink($stop);
@unlink("$stop.started");
$renderer = new parallel\Runtime(__DIR__ . '/threads.inc');
$rendering = $renderer->run(static function (string $fixtures, string $stop): bool {
    $page = Pdfium\Document::fromFile("$fixtures/a4.pdf")->page(0);
    $end = microtime(true) + 10;
    while (!file_exists($stop) && microtime(true) < $end) {
        $page->render(100);
        @touch("$stop.started");
    }
    return true;
}, [$fixtures, $stop]);
for ($end = microtime(true) + 10; !file_exists("$stop.started") && microtime(true) < $end; usleep(1000));
echo 'renderer started: ', file_exists("$stop.started") ? 'yes' : 'no', "\n";
foreach ($runtimes as $runtime) {
    $runtime->close();
}
unset($runtimes, $futures);
touch($stop);
var_dump($rendering->value());
$renderer->close();
unlink($stop);
unlink("$stop.started");

$bitmap = Pdfium\Document::fromFile("$fixtures/text-3pages.pdf")->page(0)->render(72);
var_dump($bitmap->width());
echo "done\n";
?>
--EXPECTF--
Fatal error: Allowed memory size of %d bytes exhausted%s(tried to allocate %d bytes) in %s on line %d
string(6) "return"
string(6) "return"
renderer started: yes
bool(true)
int(612)
done
