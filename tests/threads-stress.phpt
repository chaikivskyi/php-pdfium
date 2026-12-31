--TEST--
Four threads running the same workloads as a single thread get identical results while contending for PDFium
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
$dir = __DIR__ . '/fixtures';
$iterations = 20;

$expected = [];
for ($seed = 0; $seed < 4; $seed++) {
    $expected[$seed] = stress_workload($dir, $seed);
}

$futures = [];
for ($seed = 0; $seed < 4; $seed++) {
    $runtime = new parallel\Runtime(__DIR__ . '/threads.inc');
    $futures[$seed] = $runtime->run(static function (string $dir, int $seed, int $iterations): array {
        $all = [];
        for ($i = 0; $i < $iterations; $i++) {
            $all[] = stress_workload($dir, $seed);
        }
        return $all;
    }, [$dir, $seed, $iterations]);
}

$match = true;
foreach ($futures as $seed => $future) {
    $runs = $future->value();
    if (count($runs) !== $iterations) {
        $match = false;
    }
    foreach ($runs as $i => $results) {
        if ($results !== $expected[$seed]) {
            $match = false;
            echo "seed $seed run $i differs\n";
            foreach (array_diff_assoc($results, $expected[$seed]) as $k => $v) {
                echo "  $k\n";
            }
        }
    }
}
echo 'results match: ', $match ? 'yes' : 'no', "\n";
?>
--EXPECT--
results match: yes
