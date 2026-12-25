--TEST--
PDFium quirks: an object moved to another page, or to an annotation with other /Properties, leaves its layer and loses mark parameters kept in /Resources
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Document, Rect};

$objs = [
    '<< /Type /Catalog /Pages 2 0 R /OCProperties << /OCGs [6 0 R] /D << /OFF [6 0 R] /Order [6 0 R] >> >> >>',
    '<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 2 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Contents 4 0 R'
        . ' /Resources << /Properties << /L 6 0 R /M1 << /ActualText (listed) >> >> >> >>',
    stream_obj("/OC /L BDC 1 0 0 rg 0 0 50 50 re f EMC\n/Span /M1 BDC 0 1 0 rg 100 0 50 50 re f EMC\n"
        . '/Span << /ActualText (inline) >> BDC 0 0 1 rg 150 0 50 50 re f EMC'),
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] >>',
    '<< /Type /OCG /Name (L) >>',
];
$pdf = build_pdf($objs);
$hidden = fn($page) => pixel_rgba($page->render(72), 20, 280) === '255,255,255,255' ? 'hidden' : 'visible';
$marks = fn(array $objects) => implode(', ', array_map(fn($o) => implode(' ', array_map(
    fn($m) => $m->name() . (isset($m->params()['ActualText']) ? "={$m->params()['ActualText']}" : ''), $o->marks())) ?: '-', $objects));
$doc = Document::fromString($pdf);
echo 'before: ', $hidden($doc->page(0)), '; ', $marks($doc->page(0)->objects()), "\n";
foreach (['same page' => 0, 'other page' => 1] as $where => $n) {
    foreach (['page', 'stamp'] as $to) {
        $doc = Document::fromString($pdf);
        $source = $doc->page(0);
        $page = $n ? $doc->page($n) : $source;
        $stamp = $to === 'stamp' ? $page->addAnnotation('Stamp', new Rect(0, 0, 300, 300)) : null;
        for ($i = 0; $i < 3; $i++) {
            $object = $source->removeObject(0);
            $stamp ? $stamp->appendObject($object) : $page->insertObject($object);
        }
        $new = reopen($doc)->page($n);
        echo "$where, $to: ", $hidden($page), ', saved ', $hidden($new), '; ',
            $marks(($stamp ? $new->annotation(0) : $new)->objects()), "\n";
    }
}
foreach (['no /Resources' => '', 'empty /Resources' => '/Resources << >> ',
    'other /Properties' => '/Resources << /Properties << /Z << /K 1 >> >> >> ',
    'same name, other list' => '/Resources << /Properties << /L << /K 1 >> >> >> '] as $label => $resources) {
    $foreign = $objs;
    $foreign[2] = str_replace('/Contents', '/Annots [7 0 R] /Contents', $objs[2]);
    $doc = Document::fromString(build_pdf([...$foreign,
        '<< /Type /Annot /Subtype /Stamp /Rect [0 0 300 300] /AP << /N 8 0 R >> >>',
        form_xobject('200 200 9 9 re f', 300, 300, $resources)]));
    $page = $doc->page(0);
    $page->annotation(0)->appendObject($page->removeObject(0));
    echo "same page, stamp with $label: ", $hidden($page), ', saved ', $hidden(reopen($doc)->page(0)), "\n";
}
?>
--EXPECT--
before: hidden; OC, Span=listed, Span=inline
same page, page: hidden, saved hidden; OC, Span=listed, Span=inline
same page, stamp: hidden, saved hidden; OC, Span=listed, Span=inline
other page, page: hidden, saved visible; -, -, Span=inline
other page, stamp: visible, saved visible; -, -, Span=inline
same page, stamp with no /Resources: hidden, saved hidden
same page, stamp with empty /Resources: hidden, saved hidden
same page, stamp with other /Properties: visible, saved visible
same page, stamp with same name, other list: visible, saved visible
