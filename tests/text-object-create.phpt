--TEST--
TextObject::create() writes text in standard, embedded and borrowed fonts that survives save and reopen, and rejects foreign or gone fonts and bad sizes
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\PdfiumException;
use Pdfium\TextObject;

function texts(Pdfium\Page $page): string
{
    return json_encode(array_map(fn($o) => $o->text(), $page->objects()), JSON_UNESCAPED_UNICODE);
}

$ttf = font_file();
$doc = Document::create();
$page = $doc->addPage(300, 300);
add_text($doc, $page, Font::standard($doc, 'Helvetica'), 'CONFIDENTIAL', 200, 24.0);
add_text($doc, $page, Font::load($doc, $ttf, FontType::TrueType), 'Привіт світ', 100);
echo texts($page), "\n", texts(reopen($doc)->page(0)), "\n";
var_dump(reopen($doc)->page(0)->object(0)->fontSize());

echo "-- outside the BMP: PDFium loses the character though the font has it\n";
$emoji = Document::create();
$page = $emoji->addPage(300, 300);
add_text($emoji, $page, Font::load($emoji, $ttf, FontType::TrueType), 'A😀B', 100);
echo texts($page), "\n", texts(reopen($emoji)->page(0)), "\n";

echo "-- characters the font or its encoding lacks\n";
$lossy = Document::create();
$page = $lossy->addPage(300, 300);
add_text($lossy, $page, Font::standard($lossy, 'Helvetica'), 'Привіт', 200);
add_text($lossy, $page, Font::load($lossy, $ttf, FontType::TrueType, false), 'Привіт', 100);
add_text($lossy, $page, Font::load($lossy, $ttf, FontType::TrueType), "A\u{4E2D}B", 50);
echo texts(reopen($lossy)->page(0)), "\n";

echo "-- borrowed font\n";
$existing = Document::fromString(lines_pdf('Hello'));
$page = $existing->page(0);
add_text($existing, $page, $page->object(0)->font(), 'Again', 300);
echo texts(reopen($existing)->page(0)), "\n";

$helvetica = Font::standard($doc, 'Helvetica');
var_dump(TextObject::create($doc, $helvetica, -5.0)->fontSize());
expect_throws('other document', ValueError::class, fn() => TextObject::create($existing, $helvetica, 12.0));
expect_throws('borrowed from other document', ValueError::class, fn() => TextObject::create($doc, $page->object(0)->font(), 12.0));
foreach (['NAN' => NAN, 'INF' => INF, '1e300' => 1e300] as $name => $size) {
    expect_throws("size $name", ValueError::class, fn() => TextObject::create($doc, $helvetica, $size));
}
$gone = $page->object(0)->font();
$existing->deletePage(0);
expect_throws('gone font', PdfiumException::class, fn() => TextObject::create($existing, $gone, 12.0));
?>
--EXPECT--
["CONFIDENTIAL","Привіт світ"]
["CONFIDENTIAL","Привіт світ"]
float(24)
-- outside the BMP: PDFium loses the character though the font has it
["AB"]
["AB"]
-- characters the font or its encoding lacks
["ÿÿÿÿÿÿ","","AB"]
-- borrowed font
["Hello","Again"]
float(-5)
other document: ok
borrowed from other document: ok
size NAN: ok
size INF: ok
size 1e300: ok
gone font: ok
