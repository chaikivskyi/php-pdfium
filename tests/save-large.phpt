--TEST--
save() writes a document larger than memory_limit to every kind of target
--EXTENSIONS--
pdfium
--INI--
memory_limit=32M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
class Appending {
    public static string $file;
    public static int $largest = 0;
    public $context;
    private $out;
    public function stream_open($path, $mode, $options, &$opened) { return (bool) $this->out = fopen(self::$file, 'wb'); }
    public function stream_write($data) {
        self::$largest = max(self::$largest, strlen($data));
        return fwrite($this->out, $data);
    }
    public function stream_flush() { return fflush($this->out); }
    public function stream_close() { fclose($this->out); }
}
stream_wrapper_register('appending', Appending::class);

$dir = sys_get_temp_dir() . '/pdfium-save-large-' . getmypid();
mkdir($dir);
ini_set('memory_limit', '512M');
$src = Pdfium\Document::fromString(noise_pdf(1000));
$big = Pdfium\Document::merge(array_fill(0, 30, $src));
gc_collect_cycles();
gc_mem_caches();
ini_set('memory_limit', '32M');

$check = function (string $name, string $path): void {
    clearstatcache();
    $pages = Pdfium\Document::fromFile($path, lazy: true)->pageCount();
    echo $name, ': ', filesize($path) > 80 << 20 && $pages === 30 ? 'saved' : 'wrong', "\n";
};
memory_reset_peak_usage();
$before = memory_get_usage();

$big->save("$dir/new.pdf");
$check('new file', "$dir/new.pdf");

file_put_contents("$dir/existing.pdf", 'old');
$big->save("$dir/existing.pdf");
$check('existing file', "$dir/existing.pdf");
unlink("$dir/existing.pdf");

file_put_contents("$dir/linked.pdf", 'old');
link("$dir/linked.pdf", "$dir/other.pdf");
$inode = fileinode("$dir/linked.pdf");
$big->save("$dir/linked.pdf");
$check('hard link', "$dir/other.pdf");
var_dump(fileinode("$dir/linked.pdf") === $inode, fileinode("$dir/other.pdf") === $inode);
unlink("$dir/linked.pdf");
unlink("$dir/other.pdf");

Appending::$file = "$dir/wrapped.pdf";
$big->save('appending://wrapped.pdf');
$check('wrapper', "$dir/wrapped.pdf");
var_dump(Appending::$largest <= 65536);
unlink("$dir/wrapped.pdf");

$lazy = Pdfium\Document::fromFile("$dir/new.pdf", lazy: true);
$lazy->save("$dir/new.pdf");
$check('lazy source', "$dir/new.pdf");
var_dump($lazy->page(29)->render(dpi: 10)->width());

var_dump(memory_get_peak_usage() - $before < 8 << 20);
try { $big->toString(); } catch (Pdfium\MemoryException $e) { echo get_class($e), "\n"; }
var_dump(scandir($dir));
?>
--CLEAN--
<?php
foreach (glob(sys_get_temp_dir() . '/pdfium-save-large-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', array_merge(glob("$dir/*"), glob("$dir/.pdfium-*")));
    rmdir($dir);
}
?>
--EXPECT--
new file: saved
existing file: saved
hard link: saved
bool(true)
bool(true)
wrapper: saved
bool(true)
lazy source: saved
int(139)
bool(true)
Pdfium\MemoryException
array(3) {
  [0]=>
  string(1) "."
  [1]=>
  string(2) ".."
  [2]=>
  string(7) "new.pdf"
}
