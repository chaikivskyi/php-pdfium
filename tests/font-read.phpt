--TEST--
Font metadata, embedded/standard/Type 3 fonts, FLAG_* constants, 0x7FFFF masking, and fontSize validation
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\TextObject;

// Verify all 9 Font::FLAG_* constants match ISO 32000-1 Table 123.
$flags = [
    'FLAG_FIXED_PITCH' => Font::FLAG_FIXED_PITCH,
    'FLAG_SERIF' => Font::FLAG_SERIF,
    'FLAG_SYMBOLIC' => Font::FLAG_SYMBOLIC,
    'FLAG_SCRIPT' => Font::FLAG_SCRIPT,
    'FLAG_NONSYMBOLIC' => Font::FLAG_NONSYMBOLIC,
    'FLAG_ITALIC' => Font::FLAG_ITALIC,
    'FLAG_ALL_CAP' => Font::FLAG_ALL_CAP,
    'FLAG_SMALL_CAP' => Font::FLAG_SMALL_CAP,
    'FLAG_FORCE_BOLD' => Font::FLAG_FORCE_BOLD,
];
var_dump($flags);

$ttf = file_get_contents(__DIR__ . '/fixtures/fonts/PdfiumTestSquare.ttf');
$pdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /T3 5 0 R /F1 7 0 R /TT 8 0 R /BI 11 0 R /HI 13 0 R >> >> /Contents 4 0 R >>',
    stream_obj(implode("\n", [
        'BT /TT 12 Tf 72 700 Td (A) Tj ET',
        'BT /F1 12 Tf 72 650 Td (Hello) Tj ET',
        'BT /BI 12 Tf 72 600 Td (BoldItalic) Tj ET',
        'BT /T3 12 Tf 72 550 Td (a) Tj ET',
        'BT /HI 12 Tf 72 500 Td (Mask) Tj ET',
    ])),
    '<< /Type /Font /Subtype /Type3 /FontBBox [0 0 1000 1000] /FontMatrix [0.001 0 0 0.001 0 0] /CharProcs << /a 6 0 R >> '
        . '/Encoding << /Type /Encoding /Differences [97 /a] >> /FirstChar 97 /LastChar 97 /Widths [1000] /Resources << >> >>',
    stream_obj('1000 0 0 0 1000 1000 d1 0 0 1000 1000 re f'),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Font /Subtype /TrueType /BaseFont /PdfiumTestSquare /FirstChar 32 /LastChar 126 /Widths [' . str_repeat('500 ', 95) . '] /FontDescriptor 9 0 R >>',
    '<< /Type /FontDescriptor /FontName /PdfiumTestSquare /Flags 32 /FontBBox [0 0 1000 1000] /ItalicAngle 0 /Ascent 1000 /Descent 0 /CapHeight 1000 /StemV 80 /FontFile2 10 0 R >>',
    stream_obj($ttf, '/Length1 ' . strlen($ttf) . ' '),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Times-BoldItalic /FontDescriptor 12 0 R >>',
    '<< /Type /FontDescriptor /FontName /Times-BoldItalic /Flags 262242 /FontBBox [-200 -218 996 921] /ItalicAngle -15 /Ascent 683 /Descent -217 /CapHeight 662 /StemV 120 /FontWeight 700 >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /FontDescriptor 14 0 R >>',
    '<< /Type /FontDescriptor /FontName /Helvetica /Flags 2147483712 /FontBBox [-166 -225 1000 931] /ItalicAngle 0 /Ascent 718 /Descent -207 /CapHeight 718 /StemV 88 >>',
]);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
$objs = $page->objects();

// 1. Embedded TrueType font (PdfiumTestSquare.ttf)
$ttObj = $objs[0];
assert($ttObj instanceof TextObject);
$tt = $ttObj->font();
$ttData = $tt->data();
echo "tt:\n";
var_dump(
    $tt->baseName(),
    $tt->familyName(),
    $tt->isEmbedded(),
    is_string($ttData) && strlen($ttData) > 0,
    is_string($ttData) && (str_starts_with($ttData, "\x00\x01\x00\x00") || $ttData === $ttf),
    $tt->flags() === Font::FLAG_NONSYMBOLIC,
    $tt->weight() === null || $tt->weight() > 0,
    $tt->italicAngle(),
    $tt->ascent(12.0) > 0,
    $tt->descent(12.0) <= 0,
);

// 2. Non-embedded standard Type 1 font (/Helvetica)
$helv = $objs[1]->font();
$helvData = $helv->data();
echo "helvetica:\n";
var_dump(
    $helv->baseName(),
    is_string($helv->familyName()) && $helv->familyName() !== '',
    $helv->isEmbedded(),
    is_string($helvData) && strlen($helvData) > 0,
    $helv->flags() === Font::FLAG_NONSYMBOLIC,
    $helv->ascent(12.0) > 0,
    $helv->descent(12.0) < 0,
    $helv->ascent(0.0),
    $helv->descent(0.0),
    fdiv(1.0, $helv->ascent(-0.0)) > 0,
    fdiv(1.0, $helv->descent(-0.0)) > 0,
);

// 3. Non-embedded /Times-BoldItalic with descriptor flags & italic angle
$bi = $objs[2]->font();
echo "boldItalic:\n";
var_dump(
    $bi->baseName(),
    $bi->isEmbedded(),
    $bi->flags() === (Font::FLAG_SERIF | Font::FLAG_NONSYMBOLIC | Font::FLAG_ITALIC | Font::FLAG_FORCE_BOLD),
    $bi->weight(),
    $bi->italicAngle(),
);

// 4. Type 3 font
$t3 = $objs[3]->font();
echo "type3:\n";
var_dump(
    $t3->isEmbedded(),
    $t3->data(),
    $t3->weight(),
    $t3->baseName() === null || is_string($t3->baseName()),
    $t3->familyName() === null || is_string($t3->familyName()),
    $t3->glyphPath('a'),
);

// 5. High undefined bits in /Flags (0x80000040): Font::flags() masks to 0x7FFFF, Char::$fontFlags does not.
$hi = $objs[4]->font();
$tp = $page->textPage();
$maskChar = null;
foreach ($tp->chars() as $c) {
    if ($c->text === 'M') {
        $maskChar = $c;
        break;
    }
}
assert($maskChar !== null);
echo "flagsMask:\n";
var_dump(
    $hi->flags() === Font::FLAG_ITALIC,
    $hi->flags(),
    $maskChar->fontFlags !== $hi->flags(),
);

// 6. Invalid $fontSize on ascent() and descent().
foreach ([-1.0, NAN, INF, 1e300] as $bad) {
    $label = is_nan($bad) ? 'NAN' : (string) $bad;
    expect_throws("ascent($label)", ValueError::class, fn() => $helv->ascent($bad));
    expect_throws("descent($label)", ValueError::class, fn() => $helv->descent($bad));
}
?>
--EXPECT--
array(9) {
  ["FLAG_FIXED_PITCH"]=>
  int(1)
  ["FLAG_SERIF"]=>
  int(2)
  ["FLAG_SYMBOLIC"]=>
  int(4)
  ["FLAG_SCRIPT"]=>
  int(8)
  ["FLAG_NONSYMBOLIC"]=>
  int(32)
  ["FLAG_ITALIC"]=>
  int(64)
  ["FLAG_ALL_CAP"]=>
  int(65536)
  ["FLAG_SMALL_CAP"]=>
  int(131072)
  ["FLAG_FORCE_BOLD"]=>
  int(262144)
}
tt:
string(16) "PdfiumTestSquare"
string(16) "PdfiumTestSquare"
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
int(0)
bool(true)
bool(true)
helvetica:
string(9) "Helvetica"
bool(true)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
float(0)
float(0)
bool(true)
bool(true)
boldItalic:
string(16) "Times-BoldItalic"
bool(false)
bool(true)
int(700)
int(-15)
type3:
bool(true)
NULL
NULL
bool(true)
bool(true)
NULL
flagsMask:
bool(true)
int(64)
bool(true)
ascent(-1): ok
descent(-1): ok
ascent(NAN): ok
descent(NAN): ok
ascent(INF): ok
descent(INF): ok
ascent(1.0E+300): ok
descent(1.0E+300): ok
