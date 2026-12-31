--TEST--
A save through php://filter from a stream_close() that PHP calls at the end of the request does not use freed memory
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
--FILE--
<?php
class SavesOnClose {
    public static Closure $save;
    public $context;
    public function stream_open($path, $mode, $options, &$opened) { return true; }
    public function stream_write($data) { return strlen($data); }
    public function stream_flush() { return true; }
    public function stream_close() { (self::$save)(); }
}
stream_wrapper_register('saves', SavesOnClose::class);
$doc = Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf');
$png = $doc->page(0)->render(dpi: 10);
$path = sys_get_temp_dir() . '/pdfium-filter-shutdown-' . getmypid();
SavesOnClose::$save = function () use ($doc, $png, $path) {
    foreach ([fn () => $doc->save("php://filter/write=string.rot13/resource=$path"), fn () => $png->savePng("php://filter/write=string.rot13/resource=$path")] as $save) {
        try { $save(); } catch (Pdfium\FileException) { }
        echo str_starts_with(str_rot13(file_get_contents($path)), '%PDF') ? 'PDF' : 'other', "\n";
    }
    unlink($path);
};
$h = fopen('saves://a', 'wb');
echo "done\n";
?>
--CLEAN--
<?php
array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-filter-shutdown-*'));
?>
--EXPECT--
done
PDF
other
