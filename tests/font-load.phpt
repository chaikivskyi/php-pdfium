--TEST--
Font::standard(), Font::load() and Font::loadCidType2() load fonts that every read method accepts and that outlive their Document
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\FormatException;
use Pdfium\PdfiumException;

$ttf = font_file();
$cmap = to_unicode_cmap([34 => 0x58, 35 => 0x59]);
$map = pack('n*', ...range(0, 199));
$doc = Document::create();

$standard = Font::standard($doc, 'Helvetica');
var_dump($standard->baseName(), $standard->isEmbedded());
var_dump(Font::standard($doc, 'Arial')->baseName());

$font = Font::load($doc, $ttf, FontType::TrueType);
var_dump($font->baseName(), $font->isEmbedded(), $font->data() === $ttf, $font->glyphWidth('П', 10.0));
var_dump(Font::loadCidType2($doc, $ttf, $cmap, $map)->baseName());

expect_throws('unknown standard', PdfiumException::class, fn() => Font::standard($doc, 'Nope'));
expect_throws('empty standard', PdfiumException::class, fn() => Font::standard($doc, ''));
expect_throws('NUL in name', ValueError::class, fn() => Font::standard($doc, "Helvetica\0x"));
expect_throws('empty data', ValueError::class, fn() => Font::load($doc, '', FontType::TrueType));
expect_throws('garbage', FormatException::class, fn() => Font::load($doc, 'not a font', FontType::TrueType));
expect_throws('cid2 empty data', ValueError::class, fn() => Font::loadCidType2($doc, '', $cmap, $map));
expect_throws('cid2 empty cmap', ValueError::class, fn() => Font::loadCidType2($doc, $ttf, '', $map));
expect_throws('cid2 empty map', ValueError::class, fn() => Font::loadCidType2($doc, $ttf, $cmap, ''));
expect_throws('cid2 odd map', ValueError::class, fn() => Font::loadCidType2($doc, $ttf, $cmap, substr($map, 0, 3)));
expect_throws('cid2 NUL cmap', ValueError::class, fn() => Font::loadCidType2($doc, $ttf, "$cmap\0", $map));
expect_throws('cid2 garbage', FormatException::class, fn() => Font::loadCidType2($doc, 'not a font', $cmap, $map));

for ($i = 0; $i < 50; $i++) {
    Font::load($doc, $ttf, FontType::TrueType);
}
unset($doc);
gc_collect_cycles();
var_dump($font->baseName(), $font->ascent(10.0) > 0, count($font->glyphPath('A')) > 0);
?>
--EXPECT--
string(9) "Helvetica"
bool(false)
string(9) "Helvetica"
string(14) "PdfiumTestText"
bool(true)
bool(true)
float(6)
string(14) "PdfiumTestText"
unknown standard: ok
empty standard: ok
NUL in name: ok
empty data: ok
garbage: ok
cid2 empty data: ok
cid2 empty cmap: ok
cid2 empty map: ok
cid2 odd map: ok
cid2 NUL cmap: ok
cid2 garbage: ok
string(14) "PdfiumTestText"
bool(true)
bool(true)
