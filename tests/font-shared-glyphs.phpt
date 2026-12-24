--TEST--
PDFium quirk: with $cid true, characters that share a glyph read back as one of them; $cid false reads them back exactly but loses accented letters, and loadCidType2() with its own ToUnicode CMap keeps both
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\TextObject;

$ttf = font_file('PdfiumTestShared.ttf');

function show(string $label, Closure $load, Closure $write): void
{
    $doc = Document::create();
    $page = $doc->addPage(300, 300);
    $text = TextObject::create($doc, $load($doc), 12.0);
    $write($text);
    $page->insertObject($text);
    $page = Document::fromString($doc->toString())->page(0);
    echo "$label: ", json_encode($page->text()), ' found ', count($page->textPage()->search('A-B')), "\n";
}

$set = fn(TextObject $text) => $text->setText('A-B Aé');
show('cid', fn($doc) => Font::load($doc, $ttf, FontType::TrueType), $set);
show('single-byte', fn($doc) => Font::load($doc, $ttf, FontType::TrueType, false), $set);
show('cid type 2', fn($doc) => Font::loadCidType2($doc, $ttf, to_unicode_cmap([1 => 0x20, 2 => 0x2D, 3 => 0x41, 4 => 0x42, 5 => 0xE9]), pack('n*', 0, 1, 2, 3, 4, 5)), fn(TextObject $text) => $text->setCharcodes([3, 2, 4, 1, 3, 5]));
?>
--EXPECT--
cid: "A\u00adB\u00a0A\u00e9" found 0
single-byte: "A-B A\u00ff" found 1
cid type 2: "A-B A\u00e9" found 1
