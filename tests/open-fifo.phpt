--TEST--
fromFile() refuses a FIFO without blocking on it or opening it
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!function_exists('posix_mkfifo')) die('skip posix_mkfifo is not available'); ?>
--FILE--
<?php
$fifo = sys_get_temp_dir() . '/pdfium-fifo-' . getmypid();
posix_mkfifo($fifo, 0600);
try { Pdfium\Document::fromFile($fifo); } catch (Pdfium\FileException $e) { echo $e->getPrevious()->getMessage(), "\n"; }

$writer = proc_open(['sh', '-c', 'echo waiting; echo data > "$1"', 'sh', $fifo], [1 => ['pipe', 'w']], $pipes);
fgets($pipes[1]);
usleep(200000);
foreach ([false, true] as $lazy) {
    try { Pdfium\Document::fromFile($fifo, lazy: $lazy); } catch (Pdfium\FileException $e) { echo $e->getPrevious()->getMessage(), "\n"; }
}
usleep(200000);
echo 'writer still waiting: ';
var_dump(proc_get_status($writer)['running']);
file_get_contents($fifo);
proc_close($writer);
unlink($fifo);
?>
--EXPECTF--
Pdfium\Document::fromFile(%S): Failed to open stream: Not a regular file
Pdfium\Document::fromFile(%S): Failed to open stream: Not a regular file
Pdfium\Document::fromFile(%S): Failed to open stream: Not a regular file
writer still waiting: bool(true)
