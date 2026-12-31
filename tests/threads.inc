<?php

function threads_skipif(): void
{
    if (!PHP_ZTS) {
        die('skip needs ZTS PHP');
    }
    if (!extension_loaded('parallel')) {
        die('skip parallel not loaded');
    }
}

/** @return array{parallel\Runtime, parallel\Future, string} */
function renderer_start(): array
{
    $stop = sys_get_temp_dir() . '/pdfium-renderer-stop-' . getmypid();
    @unlink($stop);
    @unlink("$stop.started");
    $runtime = new parallel\Runtime(__DIR__ . '/threads.inc');
    $future = $runtime->run(static function (string $fixture, string $stop): int {
        $page = Pdfium\Document::fromFile($fixture)->page(0);
        $renders = 0;
        $end = microtime(true) + 10;
        while (!file_exists($stop) && microtime(true) < $end) {
            $page->render(200);
            $renders++;
            touch("$stop.started");
        }
        return $renders;
    }, [__DIR__ . '/fixtures/a4.pdf', $stop]);
    for ($end = microtime(true) + 10; !file_exists("$stop.started") && microtime(true) < $end; usleep(1000));
    return [$runtime, $future, $stop];
}

/** @param array{parallel\Runtime, parallel\Future, string} $renderer */
function renderer_stop(array $renderer): int
{
    [, $future, $stop] = $renderer;
    touch($stop);
    $renders = $future->value();
    unlink($stop);
    @unlink("$stop.started");
    return $renders;
}

/**
 * Runs each check once alone and then three times while another thread renders, and prints whether it passed.
 *
 * @param array<string, callable(): mixed> $checks each returns true, or a value that must be the same every time
 */
function check_while_rendering(array $checks): void
{
    $alone = array_map(static fn (callable $check): mixed => $check(), $checks);
    $renderer = renderer_start();
    $same = [];
    foreach ($checks as $name => $check) {
        $same[$name] = $alone[$name] !== false;
        for ($i = 0; $i < 3; $i++) {
            $same[$name] = $check() === $alone[$name] && $same[$name];
        }
    }
    echo 'rendered meanwhile: ', renderer_stop($renderer) > 0 ? 'yes' : 'no', "\n";
    foreach ($same as $name => $ok) {
        echo "$name: ", $ok ? 'yes' : 'no', "\n";
    }
}

function stress_workload(string $dir, int $seed): array
{
    $names = ['text-3pages.pdf', 'rotated.pdf', 'unicode.pdf', 'form.pdf', 'a4.pdf'];
    $dpi = 72 + 24 * ($seed % 4);
    $open = static function (string $bytes, string $path, bool $fromString): Pdfium\Document {
        return $fromString ? Pdfium\Document::fromString($bytes) : Pdfium\Document::fromFile($path);
    };
    $results = [];
    $tmp = sys_get_temp_dir() . '/pdfium-stress-' . getmypid() . '-' . $seed . '.pdf';
    foreach ($names as $k => $name) {
        $path = "$dir/$name";
        $bytes = file_get_contents($path);
        $doc = $open($bytes, $path, $seed % 2 === 1);
        $count = $doc->pageCount();
        $results["$name count"] = $count;
        for ($i = 0; $i < $count; $i++) {
            $page = $doc->page($i);
            $results["$name $i png"] = md5($page->render($dpi)->toPng());
            $results["$name $i text"] = md5($page->text());
            unset($page);
        }
        $one = $doc->extractPages([0]);
        $copy = $open($one->toString(), '', true);
        $results["$name extract"] = $copy->pageCount();
        unset($one, $copy);
        $merged = Pdfium\Document::merge([$doc, $doc]);
        $results["$name merge"] = $merged->pageCount();
        unset($merged);
        $doc->save($tmp);
        $saved = $open('', $tmp, false);
        $results["$name save"] = $saved->pageCount();
        unset($saved, $doc);
        unlink($tmp);
    }
    return $results;
}
