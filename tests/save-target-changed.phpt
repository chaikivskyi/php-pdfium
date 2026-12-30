--TEST--
A mode or hard link the target gets while save() writes the document is kept
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (PHP_OS_FAMILY === 'Windows') die('skip needs POSIX modes'); ?>
--INI--
memory_limit=512M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$dir = sys_get_temp_dir() . '/pdfium-target-changed-' . getmypid();
mkdir($dir);
$big = Pdfium\Document::merge(array_fill(0, 30, Pdfium\Document::fromString(noise_pdf(1000))));
$during = function (string $command) use ($big, $dir): void {
    file_put_contents("$dir/a.pdf", 'old bytes');
    chmod("$dir/a.pdf", 0644);
    $wait = 'cd "$0" || exit; until ls .pdfium-* >/dev/null 2>&1; do sleep 0.01; done; ';
    $process = proc_open(['sh', '-c', "echo ready; $wait$command; ls .pdfium-* >/dev/null 2>&1 && echo during", $dir], [1 => ['pipe', 'w']], $pipes);
    fgets($pipes[1]);
    $big->save("$dir/a.pdf");
    echo trim(stream_get_contents($pipes[1])), "\n";
    proc_close($process);
    clearstatcache();
};
$during('chmod 600 a.pdf');
printf("%o\n", fileperms("$dir/a.pdf") & 07777);
$during('ln a.pdf b.pdf');
var_dump(fileinode("$dir/a.pdf") === fileinode("$dir/b.pdf"), Pdfium\Document::fromFile("$dir/b.pdf")->pageCount());
echo implode(' ', array_diff(scandir($dir), ['.', '..'])), "\n";
?>
--CLEAN--
<?php
foreach (glob(sys_get_temp_dir() . '/pdfium-target-changed-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', array_merge(glob("$dir/*"), glob("$dir/.pdfium-*")));
    rmdir($dir);
}
?>
--EXPECT--
during
600
during
bool(true)
int(30)
a.pdf b.pdf
