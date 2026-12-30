--TEST--
A large save that fits neither in a temporary file nor in memory, or whose wrapper throws partway, fails without touching the target or leaving files open
--EXTENSIONS--
pdfium
--INI--
sys_temp_dir=/nonexistent-pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/streams.inc';
$dir = '/tmp/pdfium-large-failures-' . getmypid();
mkdir($dir);
$doc = Pdfium\Document::fromString(noise_pdf(1000));
gc_mem_caches();
ini_set('memory_limit', (string) (memory_get_usage(true) + (4 << 20)));
$reason = function (string $path) use ($doc, $dir): void {
    try { $doc->save($path); echo "saved\n"; } catch (Pdfium\FileException $e) {
        echo str_replace($dir, 'DIR', with_reason($e)), "\n";
    }
};
$reason("$dir/new.pdf");
var_dump(file_exists("$dir/new.pdf"));

file_put_contents("$dir/a.pdf", 'old bytes');
link("$dir/a.pdf", "$dir/b.pdf");
$reason("$dir/a.pdf");
var_dump(file_get_contents("$dir/a.pdf") === 'old bytes', file_get_contents("$dir/b.pdf") === 'old bytes');

$tiny = Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf');
$tiny->save("$dir/tiny.pdf");
var_dump(Pdfium\Document::fromFile("$dir/tiny.pdf")->pageCount());

file_put_contents("$dir/child.php", php_requiring('pdf.inc', 'streams.inc') . <<<'PHP'

class ThrowsOnSecond {
    public $context;
    private int $calls = 0;
    public function stream_open($path, $mode, $options, &$opened) { return true; }
    public function stream_write($data) {
        if (++$this->calls === 2) { throw new RuntimeException('disk gone'); }
        return strlen($data);
    }
}
stream_wrapper_register('second', ThrowsOnSecond::class);
$doc = Pdfium\Document::fromString(noise_pdf(1000));
$before = open_descriptors();
foreach ([1, 2] as $attempt) {
    try { $doc->save('second://a.pdf'); echo "saved\n"; } catch (Pdfium\FileException $e) {
        echo $e->getMessage(), ' <- ', get_class($e->getPrevious()), ': ', $e->getPrevious()->getMessage(), "\n";
    }
    unset($e);
    var_dump(open_descriptors() === $before);
}
PHP);
file_put_contents("$dir/fatal.php", php_requiring('pdf.inc', 'streams.inc') . <<<'PHP'

class DiesOnWrite {
    public $context;
    public function stream_open($path, $mode, $options, &$opened) { return true; }
    public function stream_write($data) {
        register_shutdown_function(function () {
            echo 'left open after a fatal error: ', open_temporary_files(), "\n";
        });
        eval('break;');
    }
}
stream_wrapper_register('dies', DiesOnWrite::class);
$doc = Pdfium\Document::fromString(noise_pdf(1000));
$doc->save('dies://a.pdf');
PHP);
$options = '-d sys_temp_dir=/tmp -d memory_limit=128M';
passthru(php_command($options, "$dir/child.php"));
passthru(php_command("$options -d display_errors=0 -d log_errors=0", "$dir/fatal.php"));
?>
--CLEAN--
<?php
foreach (glob('/tmp/pdfium-large-failures-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', glob("$dir/*"));
    rmdir($dir);
}
?>
--EXPECT--
Cannot write DIR/new.pdf <- Pdfium\Document::save(DIR/new.pdf): Cannot create a temporary file: No such file or directory
bool(false)
Cannot write DIR/a.pdf <- Pdfium\Document::save(DIR/a.pdf): Cannot create a temporary file: No such file or directory
bool(true)
bool(true)
int(1)
Cannot write second://a.pdf <- RuntimeException: disk gone
bool(true)
Cannot write second://a.pdf <- RuntimeException: disk gone
bool(true)
left open after a fatal error: 0
