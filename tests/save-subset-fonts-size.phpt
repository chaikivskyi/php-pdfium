--TEST--
PDFium quirks: $subsetFonts leaves Type 1 fonts and second copies of a font whole, and changes characters of an OpenType CFF font loaded with $cid false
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

function test_font(Document $doc, FontType $type = FontType::TrueType, bool $cid = true, string $file = 'PdfiumTestText.ttf'): Font
{
    return Font::load($doc, font_file($file), $type, $cid);
}

function blank_doc(): Document
{
    $doc = Document::create();
    $doc->addPage(300, 300);
    return $doc;
}

function size(string $label, Document $doc): void
{
    $bytes = strlen($doc->toString(subsetFonts: true));
    echo "$label: ", $bytes < 10000 ? 'subset' : 'holds a whole font', "\n";
}

foreach ([true, false] as $cid) {
    foreach (FontType::cases() as $type) {
        $doc = blank_doc();
        add_text($doc, $doc->page(0), test_font($doc, $type, $cid), 'AB', 200);
        size("$type->name, cid " . json_encode($cid), $doc);
    }
}

$doc = blank_doc();
$font = test_font($doc);
add_text($doc, $doc->page(0), $font, 'AB', 200);
add_text($doc, $doc->page(0), $font, 'CD', 100);
size('loaded once', $doc);

$doc = blank_doc();
add_text($doc, $doc->page(0), test_font($doc), 'AB', 200);
add_text($doc, $doc->page(0), test_font($doc), 'CD', 100);
size('loaded twice', $doc);

foreach ([true, false] as $subset) {
    $doc = blank_doc();
    add_text($doc, $doc->page(0), test_font($doc), 'AB', 200);
    $doc = reopen($doc, $subset);
    add_text($doc, $doc->page(0), test_font($doc), 'CD', 100);
    size('stamped again after a ' . ($subset ? 'subset' : 'whole') . ' save', $doc);
}

foreach ([true, false] as $cid) {
    $doc = blank_doc();
    add_text($doc, $doc->page(0), test_font($doc, cid: $cid, file: 'PdfiumTestCff.otf'), "don't", 200);
    echo 'CFF, cid ', json_encode($cid), ':';
    foreach ([false, true] as $subset) {
        echo ' ', reopen($doc, $subset)->page(0)->text();
    }
    echo "\n";
}
?>
--EXPECT--
Type1, cid true: holds a whole font
TrueType, cid true: subset
Type1, cid false: holds a whole font
TrueType, cid false: subset
loaded once: subset
loaded twice: holds a whole font
stamped again after a subset save: subset
stamped again after a whole save: holds a whole font
CFF, cid true: don't don't
CFF, cid false: don't don©t
