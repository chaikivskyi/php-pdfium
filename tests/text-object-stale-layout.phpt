--TEST--
PDFium quirks: setFontSize() after the text keeps the live layout until setText() and scales positions in the file, and a font borrowed from a subset file lacks unused glyphs
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;

function layout(Document $doc): string
{
    $xs = [];
    foreach ($doc->page(0)->textPage()->chars() as $c) {
        if (trim($c->text) !== '') {
            $xs[] = round($c->x);
        }
    }
    return implode(',', $xs) . ' right ' . round($doc->page(0)->object(0)->bounds()->right);
}

function abc(): array
{
    $doc = Document::create();
    return [$doc, add_text($doc, $doc->addPage(400, 300), Font::standard($doc, 'Helvetica'), 'ABC', 100, 12.0)];
}

function show(string $label, Document $doc): void
{
    $live = layout($doc);
    echo "$label: live $live, saved ", layout(Document::fromString($doc->toString())), "\n";
}

[$doc, $text] = abc();
$text->setFontSize(48.0);
show('size after text', $doc);

[$doc, $text] = abc();
$text->setFontSize(48.0);
$text->setText('ABC');
show('text set again', $doc);

[$doc, $text] = abc();
$text->setPositions([40, 80]);
$text->setFontSize(48.0);
show('size after positions', $doc);

[$doc, $text] = abc();
$text->setFontSize(48.0);
$text->setText('ABC');
$text->setPositions([40, 80]);
show('size, text, positions', $doc);

$ttf = font_file();
$doc = Document::create();
add_text($doc, $doc->addPage(300, 300), Font::load($doc, $ttf, FontType::TrueType), 'Привіт', 200);
$again = reopen($doc, subset: true);
$page = $again->page(0);
foreach (['borrowed' => $page->object(0)->font(), 'loaded' => Font::load($again, $ttf, FontType::TrueType)] as $label => $font) {
    echo "$label: ", add_text($again, $page, $font, 'світ', 100)->text(), "\n";
}
?>
--EXPECT--
size after text: live 20,28,36 right 44, saved 20,52,84 right 117
text set again: live 20,52,84 right 117, saved 20,52,84 right 117
size after positions: live 20,60,100 right 108, saved 20,180,340 right 373
size, text, positions: live 20,60,100 right 133, saved 20,60,100 right 133
borrowed: віт
loaded: світ
