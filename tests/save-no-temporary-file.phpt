--TEST--
A large save continues in memory when its temporary file cannot be created or runs out of space, and fails only when the output does not fit there
--EXTENSIONS--
pdfium
--SKIPIF--
<?php
require __DIR__ . '/streams.inc';
skip_without_file_size_limit(4200);
if (getenv('USE_ZEND_ALLOC') === '0' && !getenv('USE_TRACKED_ALLOC')) die('skip needs memory_limit');
?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/streams.inc';
$dir = sys_get_temp_dir() . '/pdfium-no-temporary-' . getmypid();
mkdir($dir);
$parts = [];
for ($i = 0; $i < 12; $i++) { $parts[] = Pdfium\Document::fromString(noise_pdf(400)); }
Pdfium\Document::merge($parts)->save("$dir/source.pdf");
unset($parts);
file_put_contents("$dir/child.php", php_requiring('streams.inc') . <<<'PHP'

class Collecting {
    public static string $data;
    public static int $largest;
    public $context;
    public static function start(): void { self::$data = ''; self::$largest = 0; }
    public function stream_open($path, $mode, $options, &$opened) { return true; }
    public function stream_write($data) {
        self::$largest = max(self::$largest, strlen($data));
        self::$data .= $data;
        return strlen($data);
    }
    public function stream_flush() { return true; }
}
stream_wrapper_register('collecting', Collecting::class);
$doc = Pdfium\Document::fromFile(__DIR__ . '/source.pdf', lazy: true);
$hash = fn (string $pdf) => hash('sha256', preg_replace('~/ID\[<\w+><\w+>\]>>(?=\s+startxref\s+\d+\s+%%EOF\s*$)~', '', $pdf));
if ($argv[1] === 'hash') { die($hash($doc->toString())); }
$want = $argv[2];
$before = open_descriptors();
$calls = [
    'path' => fn () => $doc->save('collecting://a'),
];
if ($argv[1] === 'files') {
    $new = __DIR__ . '/new.pdf';
    $calls['new file'] = function () use ($doc, $new) { $doc->save($new); Collecting::$data = file_get_contents($new); unlink($new); };
    $calls['hard link'] = function () use ($doc) {
        $path = __DIR__ . '/linked.pdf';
        file_put_contents($path, 'old');
        link($path, "$path.other");
        $doc->save($path);
        Collecting::$data = file_get_contents("$path.other");
        unlink($path);
        unlink("$path.other");
    };
}
foreach ($calls as $name => $call) {
    Collecting::start();
    try {
        $call();
        echo $name, ': ', $hash(Collecting::$data) === $want ? 'saved' : 'wrong', Collecting::$largest > 65536 ? ' in one piece' : '', "\n";
    } catch (Pdfium\FileException $e) {
        echo $name, ': ', with_reason($e), ', wrote ', Collecting::$largest, "\n";
    }
    unset($e);
}
var_dump(open_descriptors() === $before);
PHP);
$child = fn (string $options, string ...$args) => php_command($options, "$dir/child.php", ...$args);
$hash = shell_exec($child('-d memory_limit=128M', 'hash'));
$full = file_size_limit(4200);
echo "-- no directory, enough memory\n";
passthru($child('-d memory_limit=128M -d sys_temp_dir=/nonexistent-pdfium', 'files', $hash));
echo "-- no directory, too little memory\n";
passthru($child('-d memory_limit=10M -d sys_temp_dir=/nonexistent-pdfium', 'wrapper', $hash));
echo "-- full disk, enough memory\n";
passthru($full . $child('-d memory_limit=128M', 'wrapper', $hash));
echo "-- full disk, too little memory\n";
passthru($full . $child('-d memory_limit=10M', 'wrapper', $hash));
echo implode(' ', array_diff(scandir($dir), ['.', '..'])), "\n";
?>
--CLEAN--
<?php
foreach (glob(sys_get_temp_dir() . '/pdfium-no-temporary-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', glob("$dir/*"));
    rmdir($dir);
}
?>
--EXPECTF--
-- no directory, enough memory
path: saved
new file: saved
hard link: saved
bool(true)
-- no directory, too little memory
path: Cannot write collecting://a <- Pdfium\Document::save(%S): Cannot create a temporary file: No such file or directory, wrote 0
bool(true)
-- full disk, enough memory
path: saved
bool(true)
-- full disk, too little memory
path: Cannot write collecting://a <- Pdfium\Document::save(%S): Cannot write the temporary file: File too large, wrote 0
bool(true)
child.php source.pdf
