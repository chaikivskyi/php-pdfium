--TEST--
drawText() and measureText() work on the flattened page when the font file's stream wrapper flattens it
--EXTENSIONS--
pdfium
--FILE--
<?php
final class FlatteningStream
{
    public $context;
    private $file;

    public function stream_open(string $path): bool
    {
        $GLOBALS['page']->flatten();
        // Reuse the memory of the page handle that flatten() released.
        for ($size = 16; $size <= 256; $size += 8) {
            for ($i = 0; $i < 50; $i++) {
                $GLOBALS['junk'][] = str_repeat('A', $size);
            }
        }
        $this->file = fopen(__DIR__ . '/fixtures/fonts/PdfiumTestText.ttf', 'rb');
        return true;
    }

    public function stream_read(int $count): string
    {
        return fread($this->file, $count);
    }

    public function stream_eof(): bool
    {
        return feof($this->file);
    }

    public function stream_stat(): array
    {
        return fstat($this->file);
    }

    public function stream_set_option(int $option, int $arg1, ?int $arg2): bool
    {
        return false;
    }
}
stream_wrapper_register('flatten', FlatteningStream::class);

$pdf = file_get_contents(__DIR__ . '/fixtures/form.pdf');
$font = __DIR__ . '/fixtures/fonts/PdfiumTestText.ttf';

$page = Pdfium\Document::fromString($pdf)->page(0);
$expected = $page->measureText('A', fontFile: $font);
$page = Pdfium\Document::fromString($pdf)->page(0);
var_dump($page->measureText('A', fontFile: 'flatten://font') === $expected);

$page = Pdfium\Document::fromString($pdf)->page(0);
$before = substr_count($page->text(), 'A');
$page->drawText('A', 10, 10, fontFile: 'flatten://font');
var_dump(substr_count($page->text(), 'A') > $before);
?>
--EXPECT--
bool(true)
bool(true)
