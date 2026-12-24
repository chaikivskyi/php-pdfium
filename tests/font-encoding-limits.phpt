--TEST--
PDFium quirks: a standard font loses control characters, U+00A0 and U+00AD but no other Windows-1252 character, $cid false gives ' and ` the wrong width, and a Type 1 font loaded with $cid true is written with a font file that does not match its type
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\TextObject;

$doc = Document::create();
$page = $doc->addPage(300, 300);
$text = TextObject::create($doc, Font::standard($doc, 'Helvetica'), 12.0);
$text->setText('x');
$page->insertObject($text);
$high = [0x20AC, 0x201A, 0x192, 0x201E, 0x2026, 0x2020, 0x2021, 0x2C6, 0x2030, 0x160, 0x2039, 0x152, 0x17D, 0x2018, 0x2019,
    0x201C, 0x201D, 0x2022, 0x2013, 0x2014, 0x2DC, 0x2122, 0x161, 0x203A, 0x153, 0x17E, 0x178];
$lost = [];
foreach ([0x09, 0x0A, 0x0D, ...range(0x20, 0x7E), ...$high, ...range(0xA0, 0xFF)] as $code) {
    $char = json_decode(sprintf('"\u%04X"', $code));
    $text->setText("x{$char}x");
    if ($text->text() !== "x{$char}x") {
        $lost[] = sprintf('%02X %s', $code, $text->text());
    }
}
echo implode(', ', $lost), "\n";

$ttf = font_file();
foreach ([true, false] as $cid) {
    $font = Font::load($doc, $ttf, FontType::TrueType, $cid);
    $wrong = array_filter(range('!', '~'), fn($char) => $font->glyphWidth((string) $char, 10.0) !== 6.0);
    echo 'wrong widths with cid ', json_encode($cid), ': ', implode(' ', $wrong), "\n";
}

foreach (FontType::cases() as $type) {
    foreach ([true, false] as $cid) {
        $doc = Document::create();
        add_text($doc, $doc->addPage(300, 300), Font::load($doc, $ttf, $type, $cid), 'A', 100);
        preg_match_all('~/(CIDFontType\d|FontFile\d?)\b~', $doc->toString(), $m);
        $names = array_unique($m[1]);
        sort($names);
        echo "$type->name, cid ", json_encode($cid), ': ', implode(' ', $names), "\n";
    }
}
?>
--EXPECT--
09 xÿx, 0A xÿx, 0D xÿx, A0 xÿx, AD xÿx
wrong widths with cid true: 
wrong widths with cid false: ' `
Type1, cid true: CIDFontType0 FontFile
Type1, cid false: FontFile
TrueType, cid true: CIDFontType2 FontFile2
TrueType, cid false: FontFile2
