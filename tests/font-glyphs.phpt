--TEST--
Font::glyphWidth() and Font::glyphPath(): UTF-8 decoding, Bezier grouping, empty/multi/invalid UTF-8 and fontSize validation
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PathSegment;
use Pdfium\PathSegmentType;

$ttf = file_get_contents(__DIR__ . '/fixtures/fonts/PdfiumTestSquare.ttf');
$pdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R /TT 6 0 R >> >> /Contents 4 0 R >>',
    stream_obj("BT /TT 12 Tf 72 700 Td (A) Tj ET\nBT /F1 12 Tf 72 650 Td (A) Tj ET"),
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Font /Subtype /TrueType /BaseFont /PdfiumTestSquare /FirstChar 32 /LastChar 126 /Widths [' . str_repeat('500 ', 95) . '] /FontDescriptor 7 0 R >>',
    '<< /Type /FontDescriptor /FontName /PdfiumTestSquare /Flags 32 /FontBBox [0 0 1000 1000] /ItalicAngle 0 /Ascent 1000 /Descent 0 /CapHeight 1000 /StemV 80 /FontFile2 8 0 R >>',
    stream_obj($ttf, '/Length1 ' . strlen($ttf) . ' '),
]);

$objs = Document::fromString($pdf)->page(0)->objects();
$tt = $objs[0]->font();
$helv = $objs[1]->font();

function check_segments(?array $segments, string $label): array
{
    if (!is_array($segments) || $segments === []) {
        echo "$label: expected non-empty segment list\n";
        return [];
    }
    $seen = [];
    foreach ($segments as $seg) {
        if (!$seg instanceof PathSegment) {
            echo "$label: element is not PathSegment\n";
            return [];
        }
        $seen[$seg->type->name] = true;
        if ($seg->type === PathSegmentType::BezierTo) {
            if ($seg->control1 === null || $seg->control2 === null) {
                echo "$label: BezierTo missing control points\n";
                return [];
            }
        } elseif ($seg->control1 !== null || $seg->control2 !== null) {
            echo "$label: non-BezierTo has control points\n";
            return [];
        }
    }
    return $seen;
}

// Embedded TrueType font (square glyph 'A' has MoveTo + LineTo)
var_dump(
    $tt->glyphWidth('A', 12.0) > 0,
    $tt->glyphWidth('A', 0.0) === 0.0,
);
$ttSeen = check_segments($tt->glyphPath('A'), 'tt A');
var_dump(
    !empty($ttSeen['MoveTo']),
    !empty($ttSeen['LineTo']),
);

// Standard Helvetica ('B' has MoveTo, LineTo, and BezierTo curves in outlines)
var_dump(
    $helv->glyphWidth('A', 12.0) > 0,
    $helv->glyphWidth('A', 0.0) === 0.0,
    fdiv(1.0, $helv->glyphWidth('A', -0.0)) > 0,
);
$helvSeen = check_segments($helv->glyphPath('B'), 'helv B');
var_dump(
    !empty($helvSeen['MoveTo']),
    !empty($helvSeen['LineTo']),
    !empty($helvSeen['BezierTo']),
);

// glyphPath() returns the outline at size 1; glyphWidth() scales with the font size.
$height = max(array_map(fn($s) => $s->point?->y ?? 0.0, $helv->glyphPath('B')));
var_dump(
    $height > 0.5 && $height < 1.0,
    abs($helv->glyphWidth('B', 24.0) - 24 * $helv->glyphWidth('B', 1.0)) < 0.01,
);

// Multi-byte UTF-8, non-BMP, space, and NUL decode cleanly without ValueError.
foreach (['é', '😀', ' ', "\0"] as $ch) {
    $w = $helv->glyphWidth($ch, 12.0);
    $p = $helv->glyphPath($ch);
    $wOk = $w === null || is_float($w);
    $pOk = $p === null || is_array($p);
    echo bin2hex($ch), ': w=', $wOk ? 'ok' : 'bad', ' p=', $pOk ? 'ok' : 'bad', "\n";
}

// Unmapped private-use code point has no glyph outline.
var_dump(
    $tt->glyphWidth("\u{E000}", 12.0),
    $tt->glyphPath("\u{E000}"),
    $helv->glyphPath("\u{E000}"),
);

// Empty, multi-character, and invalid UTF-8 throw ValueError.
foreach (['', 'AB', "\xFF"] as $bad) {
    $hex = bin2hex($bad);
    expect_throws("glyphWidth($hex)", ValueError::class, fn() => $helv->glyphWidth($bad, 12.0));
    expect_throws("glyphPath($hex)", ValueError::class, fn() => $helv->glyphPath($bad));
}

// Invalid $fontSize throws ValueError.
foreach ([-1.0, NAN, INF, 1e300] as $bad) {
    $label = is_nan($bad) ? 'NAN' : (string) $bad;
    expect_throws("glyphWidth($label)", ValueError::class, fn() => $helv->glyphWidth('A', $bad));
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
c3a9: w=ok p=ok
f09f9880: w=ok p=ok
20: w=ok p=ok
00: w=ok p=ok
float(0)
NULL
NULL
glyphWidth(): ok
glyphPath(): ok
glyphWidth(4142): ok
glyphPath(4142): ok
glyphWidth(ff): ok
glyphPath(ff): ok
glyphWidth(-1): ok
glyphWidth(NAN): ok
glyphWidth(INF): ok
glyphWidth(1.0E+300): ok
