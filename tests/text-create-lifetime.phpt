--TEST--
A loaded Font, the text made with it, its page and its Document can be freed in any order, and a loaded Font outlives page deletion, clip and flatten
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\Rect;
use Pdfium\TextObject;

$ttf = font_file();

function check(array $live): void
{
    if (isset($live['font'])) {
        assert_true($live['font']->baseName() === 'PdfiumTestText' && $live['font']->glyphWidth('П', 10.0) === 6.0);
    }
    if (isset($live['text'])) {
        $live['text']->setText('світ');
        assert_true($live['text']->renderedBitmap() !== null && $live['text']->font()->baseName() === 'PdfiumTestText');
    }
    if (isset($live['doc'])) {
        assert_true(strlen($live['doc']->toString()) > 0);
    }
}

function assert_true(bool $ok): void
{
    global $checks, $failed;
    $checks++;
    $failed += $ok ? 0 : 1;
}

$checks = $failed = 0;
$orders = [
    ['font', 'text', 'doc'], ['font', 'doc', 'text'], ['text', 'font', 'doc'],
    ['text', 'doc', 'font'], ['doc', 'font', 'text'], ['doc', 'text', 'font'],
];
foreach ([false, true] as $insert) {
    foreach ($orders as $order) {
        $live = ['doc' => Document::create()];
        $page = $live['doc']->addPage(300, 300);
        $live['font'] = Font::load($live['doc'], $ttf, FontType::TrueType);
        $live['text'] = TextObject::create($live['doc'], $live['font'], 12.0);
        $live['text']->setText('Привіт');
        if ($insert) {
            $page->insertObject($live['text']);
        }
        unset($page);
        check($live);
        foreach ($order as $name) {
            unset($live[$name]);
            gc_collect_cycles();
            check($live);
        }
    }
}
var_dump($checks, $failed);

foreach (['delete', 'clip', 'flatten'] as $how) {
    $doc = Document::create();
    $page = $doc->addPage(300, 300);
    $font = Font::load($doc, $ttf, FontType::TrueType);
    $text = add_text($doc, $page, $font, 'Привіт', 100);
    match ($how) {
        'delete' => $doc->deletePage(0),
        'clip' => $page->clip(new Rect(0, 0, 300, 300)),
        'flatten' => $page->flatten(),
    };
    $again = add_text($doc, $doc->addPage(300, 300), $font, 'Again', 100);
    echo "$how: ", $font->baseName(), ' ', $again->text(), "\n";
}

for ($i = 0; $i < 50; $i++) {
    TextObject::create($doc, Font::standard($doc, 'Helvetica'), 12.0)->setText('never inserted');
}
echo "done\n";
?>
--EXPECT--
int(72)
int(0)
delete: PdfiumTestText Again
clip: PdfiumTestText Again
flatten: PdfiumTestText Again
done
