--TEST--
Document::fromImages() frees its partial PDFium document on bailout from a stream wrapper
--EXTENSIONS--
pdfium
--FILE--
<?php
use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Document;

final class BailoutStream
{
    public $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        exit("bailed\n");
    }
}

stream_wrapper_register('bailout', BailoutStream::class);
$bmp = Document::create()->addPage(4, 4)->render(dpi: 72, format: BitmapFormat::Bgr);
Document::fromImages([$bmp, 'bailout://boom']);
echo "unreachable\n";
?>
--EXPECT--
bailed
