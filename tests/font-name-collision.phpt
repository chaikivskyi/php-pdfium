--TEST--
PDFium quirk: two different fonts with one name and subtype on a page share the first one's encoding once saved; a CID and a simple font do not collide
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;

function show(Document $doc): void
{
    $texts = fn(Document $d) => implode(' ', array_map(fn($o) => $o->text(), $d->page(0)->objects()));
    echo $texts($doc), ' | ';
    $saved = $doc->toString();
    echo $texts($doc), ' | ', $texts(Document::fromString($saved)), "\n";
}

$ttf = font_file();
$map = pack('n*', ...range(0, 199));

$doc = Document::create();
$doc->addPage(300, 300);
add_text($doc, $doc->page(0), Font::load($doc, $ttf, FontType::TrueType), 'ABC', 200);
add_text($doc, $doc->page(0), Font::loadCidType2($doc, $ttf, to_unicode_cmap([34 => 0x58, 35 => 0x59]), $map), [34, 35], 100);
show($doc);

$doc = Document::create();
$doc->addPage(300, 300);
add_text($doc, $doc->page(0), Font::load($doc, $ttf, FontType::TrueType, false), 'ABC', 200);
add_text($doc, $doc->page(0), Font::load($doc, $ttf, FontType::TrueType), 'Привіт', 100);
show($doc);
?>
--EXPECT--
ABC XY | ABC AB | ABC AB
ABC Привіт | ABC Привіт | ABC Привіт
