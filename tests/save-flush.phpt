--TEST--
save() treats a missing or failing stream_flush() of a stream wrapper as file_put_contents() does
--EXTENSIONS--
pdfium
--FILE--
<?php
class NoFlush {
    public $context;
    public function stream_open($path, $mode, $options, &$opened) { return true; }
    public function stream_write($data) { return strlen($data); }
}
class Flushes extends NoFlush {
    public function stream_flush() { return true; }
}
class FailsFlush extends NoFlush {
    public function stream_flush() { return false; }
}
$doc = Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf');
foreach ([NoFlush::class, Flushes::class, FailsFlush::class] as $class) {
    stream_wrapper_register(strtolower($class), $class);
    $url = strtolower($class) . '://a.pdf';
    try { $doc->save($url); $saved = true; } catch (Pdfium\FileException) { $saved = false; }
    echo $class, ': ', $saved === (@file_put_contents($url, 'x') !== false) ? 'same' : 'different', "\n";
}
?>
--EXPECT--
NoFlush: same
Flushes: same
FailsFlush: same
