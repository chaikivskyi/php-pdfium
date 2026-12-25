--TEST--
PDFium quirks: page copies made in one call share their annotations' appearances
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Color, Document, PdfiumException, Rect};

$indirect = appearance_pdf('0 0 5 5 re f');
$inline = nav_pdf(extra: ['null', form_xobject('0 0 5 5 re f', 200, 200)],
    pageExtra: ['/Annots [<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] /AP << /N 7 0 R >> >>]', '', '']);
$insert = function (Document $source, array ...$calls): Document {
    $doc = Document::create();
    foreach ($calls as $pages) {
        $doc->insertPages($source, $pages);
    }
    return $doc;
};
$ways = [
    'extractPages([0, 0])' => fn($source) => $source->extractPages([0, 0]),
    'insertPages([0, 0])' => fn($source) => $insert($source, [0, 0]),
    'one insertPages() per copy' => fn($source) => $insert($source, [0], [0]),
];
$blue = new Color(0, 0, 255);
foreach (['indirect annotation' => $indirect, 'inline annotation' => $inline] as $label => $pdf) {
    foreach ($ways as $way => $copy) {
        $doc = $copy(Document::fromString($pdf));
        [$a, $b] = [$doc->page(0)->annotation(0), $doc->page(1)->annotation(0)];
        $a->appendObject(square(50, 50, $blue));
        $a->setRect(new Rect(0, 0, 150, 150));
        $new = reopen($doc);
        echo "$label, $way: ", count($new->page(0)->annotation(0)->objects()), ' ', count($new->page(1)->annotation(0)->objects()),
            ', rect ', $b->rect()->right;
        $doc = $copy(Document::fromString($pdf));
        [$a, $b] = [$doc->page(0)->annotation(0), $doc->page(1)->annotation(0)];
        $a->objects();
        $b->objects();
        $a->appendObject(square(50, 50, $blue));
        try {
            $b->appendObject(square(80, 80, $blue));
            $new = reopen($doc);
            echo ', both read: ', count($new->page(0)->annotation(0)->objects()), ' ', count($new->page(1)->annotation(0)->objects()), "\n";
        } catch (PdfiumException) {
            echo ", both read: refused\n";
        }
    }
}
?>
--EXPECT--
indirect annotation, extractPages([0, 0]): 2 2, rect 150, both read: refused
indirect annotation, insertPages([0, 0]): 2 2, rect 150, both read: refused
indirect annotation, one insertPages() per copy: 2 1, rect 200, both read: 2 2
inline annotation, extractPages([0, 0]): 2 2, rect 200, both read: refused
inline annotation, insertPages([0, 0]): 2 2, rect 200, both read: refused
inline annotation, one insertPages() per copy: 2 1, rect 200, both read: 2 2
