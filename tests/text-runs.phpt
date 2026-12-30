--TEST--
TextPage::runs() groups adjacent characters into positioned TextRun spans by line, gap and style
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function union_rect(array $rects): Pdfium\Rect
{
    $left = $bottom = INF;
    $right = $top = -INF;
    foreach ($rects as $r) {
        $left = min($left, $r->left);
        $bottom = min($bottom, $r->bottom);
        $right = max($right, $r->right);
        $top = max($top, $r->top);
    }
    return new Pdfium\Rect($left, $bottom, $right, $top);
}

$tp = Pdfium\Document::fromString(lines_pdf('Hello World', 'Second'))->page(0)->textPage();
$chars = $tp->chars();
$runs = $tp->runs();
var_dump(array_is_list($runs), count($runs));
[$r0, $r1] = $runs;
var_dump($r0->text, $r0->index, $r0->length, $r1->text, $r1->index, $r1->length);
var_dump(
    $r0->x === $chars[$r0->index]->x,
    $r0->y === $chars[$r0->index]->y,
    $r0->fontSize === $chars[$r0->index]->fontSize,
    $r0->fontName === $chars[$r0->index]->fontName,
    $r0->fontWeight === $chars[$r0->index]->fontWeight,
    $r0->fontFlags === $chars[$r0->index]->fontFlags,
    $r0->angle === $chars[$r0->index]->angle,
    $r0->fillColor == $chars[$r0->index]->fillColor,
);

$nonSpace0 = array_filter(array_slice($chars, $r0->index, $r0->length), fn($c) => $c->text !== ' ');
var_dump(
    $r0->box == union_rect(array_map(fn($c) => $c->box, $nonSpace0)),
    $r0->looseBox == union_rect(array_map(fn($c) => $c->looseBox, $nonSpace0)),
    $r0->box->left >= 72.0 && $r0->looseBox->left >= 72.0,
);

$ws = runs_of(page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td (   Hello\tWorld   ) Tj ET'));
var_dump(array_map(fn($r) => [$r->text, $r->index, $r->length], $ws));

foreach (['', '   ', "\t  "] as $blank) {
    $content = $blank === '' ? '' : "BT /F1 12 Tf 72 700 Td ($blank) Tj ET";
    var_dump(runs_of(page_pdf(612, 792, $content)));
}
var_dump(Pdfium\Document::fromFile(__DIR__ . '/fixtures/rotated.pdf')->page(0)->textPage()->runs());

$tdCols = runs_of(page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td (Item) Tj 200 0 Td (100.00) Tj ET'));
var_dump(array_map(fn($r) => [$r->text, $r->index, $r->length], $tdCols));

$tjCols = runs_of(page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td [(Item) -12000 (100.00)] TJ ET'));
var_dump(array_map(fn($r) => [$r->text, $r->index, $r->length, $r->box->left > 0 && $r->looseBox->left > 0], $tjCols));

$tjWord = runs_of(page_pdf(612, 792, 'BT /F1 12 Tf 72 700 Td [(Hello) -300 (World)] TJ ET'));
var_dump(array_map(fn($r) => [$r->text, $r->box->left >= 72.0, $r->looseBox->left >= 72.0], $tjWord));

$styled = page_pdf(
    612,
    792,
    'BT /F1 12 Tf 72 700 Td (AA) Tj /F2 12 Tf (BB) Tj /F1 10 Tf (CC) Tj /F3 10 Tf (DD) Tj ET '
    . 'BT /F1 12 Tf 0 0 0 rg 0 0 0 RG 72 650 Td (K1) Tj 1 0 0 RG 2 Tr (K2) Tj 1 0 0 rg 0 Tr (R1) Tj 0 0 0 rg (K3) Tj ET',
    '/Font << /F2 6 0 R /F3 7 0 R >>',
    [
        '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
    ],
);
$sruns = runs_of($styled);
var_dump(array_map(fn($r) => [
    $r->text,
    $r->fontName,
    $r->fontSize,
    $r->fontWeight,
    $r->fillColor ? [$r->fillColor->red, $r->fillColor->green, $r->fillColor->blue, $r->fillColor->alpha] : null,
], $sruns));

$sameFill = runs_of(page_pdf(612, 792, 'BT /F1 12 Tf 1 0 0 rg 72 700 Td (One) Tj 72 650 Td (Two) Tj ET'));
var_dump(count($sameFill), $sameFill[0]->fillColor === $sameFill[1]->fillColor);
?>
--EXPECT--
bool(true)
int(2)
string(11) "Hello World"
int(0)
int(11)
string(6) "Second"
int(13)
int(6)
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
array(2) {
  [0]=>
  array(3) {
    [0]=>
    string(5) "Hello"
    [1]=>
    int(1)
    [2]=>
    int(5)
  }
  [1]=>
  array(3) {
    [0]=>
    string(5) "World"
    [1]=>
    int(7)
    [2]=>
    int(5)
  }
}
array(0) {
}
array(0) {
}
array(0) {
}
array(0) {
}
array(2) {
  [0]=>
  array(3) {
    [0]=>
    string(4) "Item"
    [1]=>
    int(0)
    [2]=>
    int(4)
  }
  [1]=>
  array(3) {
    [0]=>
    string(6) "100.00"
    [1]=>
    int(5)
    [2]=>
    int(6)
  }
}
array(2) {
  [0]=>
  array(4) {
    [0]=>
    string(4) "Item"
    [1]=>
    int(0)
    [2]=>
    int(4)
    [3]=>
    bool(true)
  }
  [1]=>
  array(4) {
    [0]=>
    string(6) "100.00"
    [1]=>
    int(5)
    [2]=>
    int(6)
    [3]=>
    bool(true)
  }
}
array(1) {
  [0]=>
  array(3) {
    [0]=>
    string(11) "Hello World"
    [1]=>
    bool(true)
    [2]=>
    bool(true)
  }
}
array(7) {
  [0]=>
  array(5) {
    [0]=>
    string(2) "AA"
    [1]=>
    string(9) "Helvetica"
    [2]=>
    float(12)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(0)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
  [1]=>
  array(5) {
    [0]=>
    string(2) "BB"
    [1]=>
    string(7) "Courier"
    [2]=>
    float(12)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(0)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
  [2]=>
  array(5) {
    [0]=>
    string(2) "CC"
    [1]=>
    string(9) "Helvetica"
    [2]=>
    float(10)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(0)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
  [3]=>
  array(5) {
    [0]=>
    string(2) "DD"
    [1]=>
    string(14) "Helvetica-Bold"
    [2]=>
    float(10)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(0)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
  [4]=>
  array(5) {
    [0]=>
    string(4) "K1K2"
    [1]=>
    string(9) "Helvetica"
    [2]=>
    float(12)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(0)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
  [5]=>
  array(5) {
    [0]=>
    string(2) "R1"
    [1]=>
    string(9) "Helvetica"
    [2]=>
    float(12)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(255)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
  [6]=>
  array(5) {
    [0]=>
    string(2) "K3"
    [1]=>
    string(9) "Helvetica"
    [2]=>
    float(12)
    [3]=>
    NULL
    [4]=>
    array(4) {
      [0]=>
      int(0)
      [1]=>
      int(0)
      [2]=>
      int(0)
      [3]=>
      int(255)
    }
  }
}
int(2)
bool(true)
