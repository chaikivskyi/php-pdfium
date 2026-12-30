--TEST--
A large save to a buffered php://output that passes memory_limit stops with PHP's fatal error
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (getenv('USE_ZEND_ALLOC') === '0') die('skip needs memory_limit'); ?>
--FILE--
<?php
require __DIR__ . '/streams.inc';
$file = sys_get_temp_dir() . '/pdfium-output-limit-' . getmypid() . '.php';
file_put_contents($file, php_requiring('pdf.inc') . <<<'PHP'

$big = Pdfium\Document::merge(array_fill(0, 16, Pdfium\Document::fromString(noise_pdf(1000))));
gc_mem_caches();
register_shutdown_function(function () {
    fwrite(STDERR, 'shutdown: ' . preg_replace('~ of \d+ bytes.*~s', '', error_get_last()['message'] ?? 'no error') . "\n");
});
ini_set('memory_limit', '40M');
ob_start(fn () => '');
try { $big->save('php://output'); } catch (Throwable $e) { fwrite(STDERR, get_class($e) . "\n"); } finally { fwrite(STDERR, "finally\n"); }
fwrite(STDERR, "went on\n");
PHP);
passthru(quiet_php_command($file) . ' 2>&1', $status);
var_dump($status);
?>
--CLEAN--
<?php array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-output-limit-*.php')); ?>
--EXPECT--
shutdown: Allowed memory size
int(255)
