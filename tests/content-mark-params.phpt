--TEST--
ContentMark::setParam(), setBlobParam() and removeParam() change a mark's parameters, on the page and after saves
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\ContentMark;
use Pdfium\Document;
use Pdfium\PathObject;
use Pdfium\PdfiumException;
use Pdfium\Rect;
use Pdfium\UnsupportedException;


function show(string $label, ContentMark $m): void
{
    $params = $m->params();
    unset($params['B']);
    echo "$label: ", json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION),
        ' B=', bin2hex($m->blobParam('B')), ' EB=', var_export($m->blobParam('EB'), true),
        ' U=', bin2hex($m->blobParam('U')), "\n";
}

function mcids(Pdfium\Page $page): string
{
    return json_encode(array_map(fn($o) => $o->markedContentId(), $page->objects()));
}

$doc = Document::fromString(objects_pdf('0 0 5 5 re f'));
$m = $doc->page(0)->object(0)->addMark('Span');
$m->setParam('I', 'replaced');
$m->setParam('I', -5);
$m->setParam('F', 1.5);
$m->setParam('S', 'h(e)l\\lo П😀');
$m->setBlobParam('B', "\x00\xff()\\\n");
$m->setBlobParam('EB', '');
$m->setBlobParam('U', "\xFE\xFF\x04\x1F");
$m->setParam('Whole', 2.0);
$m->setParam('Numeric', '3');
$m->setParam('k e/y#', 1);
$m->setParam('Min', -2147483648);
show('set', $m);
$doc = Document::fromString($doc->toString());
show('saved', $doc->page(0)->object(0)->marks()[0]);
$doc->page(0)->object(0)->marks()[0]->setParam('F', 2.5);
$doc = Document::fromString($doc->toString());
show('saved twice', $doc->page(0)->object(0)->marks()[0]);

$doc = Document::fromString(objects_pdf('/S BMC BT /F1 12 Tf 10 10 Td (Hi) Tj ET 10 0 5 5 re f EMC 20 0 5 5 re f'));
$page = $doc->page(0);
$text = $page->textPage();
$m = $page->object(0)->marks()[0];
$page->object(2)->addExistingMark($m);
$m->setParam('MCID', 4);
echo 'shared: ', mcids($page), ' ', mcids(Document::fromString($doc->toString())->page(0)), "\n";
var_dump($m->removeParam('MCID'), $m->removeParam('MCID'));
echo 'removed: ', mcids($page), ' ', mcids(Document::fromString($doc->toString())->page(0)), "\n";
var_dump($text->text());

$page = Document::fromString(objects_pdf('/S << /1 1 /A 2 /B (x) /C /Name >> BDC 0 0 5 5 re f EMC'))->page(0);
$m = $page->object(0)->marks()[0];
foreach (array_keys($m->params()) as $key) {
    $m->removeParam($key);
}
echo 'emptied: ', json_encode($m->params()), "\n";

$doc = Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 9 9] /Resources << /Properties << /MC0 6 0 R >> >> /Contents 5 0 R >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 9 9] /Resources << /Properties << /MC0 6 0 R >> >> /Contents 5 0 R >>',
    stream_obj('/P /MC0 BDC 0 0 5 5 re f EMC'),
    '<< /MCID 9 >>',
]));
$doc->page(0)->object(0)->marks()[0]->setParam('MCID', 70);
$re = Document::fromString($doc->toString());
echo 'named list: ', mcids($re->page(0)), ' ', mcids($re->page(1)), "\n";

$doc = Document::fromString(objects_pdf(
    '/A << /K 1 >> BDC 0 0 5 5 re f EMC /Fm Do /Sh1 sh',
    ['Fm' => ['/F << /K 1 >> BDC 0 0 5 5 re f EMC', '']],
    SHADING_RESOURCES,
));
$page = $doc->page(0);
$m = $page->object(0)->marks()[0];
$inner = $page->object(1)->object(0)->marks()[0];
$nul = "a\0b";
expect_throws('setParam NUL key', ValueError::class, fn() => $m->setParam($nul, 1), 'must not contain any null bytes');
expect_throws('setBlobParam NUL key', ValueError::class, fn() => $m->setBlobParam($nul, ''), 'must not contain any null bytes');
expect_throws('removeParam NUL key', ValueError::class, fn() => $m->removeParam($nul), 'must not contain any null bytes');
expect_throws('NUL string', ValueError::class, fn() => $m->setParam('S', $nul), 'must not contain any null bytes');
foreach ([2147483648, -2147483649] as $int) {
    expect_throws("int $int", ValueError::class, fn() => $m->setParam('N', $int), 'must be between -2147483648 and 2147483647');
}
foreach ([NAN, INF, 1e39] as $float) {
    expect_throws('float ' . var_export($float, true), ValueError::class, fn() => $m->setParam('N', $float), 'must be finite and fit in a single-precision float');
}
expect_throws('array', TypeError::class, fn() => $m->setParam('N', []), 'must be of type string|int|float, array given');
expect_throws('form setParam', UnsupportedException::class, fn() => $inner->setParam('K', 2));
expect_throws('form setBlobParam', UnsupportedException::class, fn() => $inner->setBlobParam('K', 'x'));
expect_throws('form removeParam', UnsupportedException::class, fn() => $inner->removeParam('K'));
var_dump($m->removeParam('Nope'));
echo json_encode([$m->params(), $inner->params()]), ' ', strlen($doc->toString()) > 0 ? 'page not edited' : '', "\n";
var_dump($m->removeParam('K'));
expect_throws('page edited', UnsupportedException::class, fn() => $doc->toString(), 'shading');

$path = PathObject::fromRect(new Rect(0, 0, 5, 5));
$path->setDrawMode(Pdfium\FillMode::Winding, false);
$m = $path->addMark('New');
expect_throws('new path setParam', PdfiumException::class, fn() => $m->setParam('MCID', 1), 'insert the page object first');
expect_throws('new path setBlobParam', PdfiumException::class, fn() => $m->setBlobParam('B', 'x'), 'insert the page object first');
var_dump($m->removeParam('MCID'));
$doc = Document::fromString(objects_pdf(''));
$doc->page(0)->insertObject($path);
$m->setParam('MCID', 1);
echo 'inserted: ', mcids(Document::fromString($doc->toString())->page(0)), "\n";

$doc = Document::fromString(objects_pdf('/A << /K 1 >> BDC 0 0 5 5 re f EMC'));
$m = $doc->page(0)->object(0)->marks()[0];
$doc->page(0)->object(0)->addMark('B');
$doc->toString();
$outdated = 'was written through another Page';
expect_throws('outdated setParam', PdfiumException::class, fn() => $m->setParam('K', 2), $outdated);
expect_throws('outdated setBlobParam', PdfiumException::class, fn() => $m->setBlobParam('K', 'x'), $outdated);
expect_throws('outdated removeParam', PdfiumException::class, fn() => $m->removeParam('K'), $outdated);
echo json_encode($m->params()), "\n";

echo "-- weak-mode coercion\n";
$doc = Document::fromString(objects_pdf('0 0 5 5 re f'));
$m = $doc->page(0)->object(0)->addMark('Span');
$m->setParam('BoolT', true);
$m->setParam('BoolF', false);
set_error_handler(function (int $no, string $msg): bool {
    echo "deprecated: $msg\n";
    return true;
});
$m->setParam('NullVal', null);
restore_error_handler();
var_dump($m->params());
?>
--EXPECT--
set: {"EB":"","F":1.5,"I":-5,"Min":-2147483648,"Numeric":"3","S":"h(e)l\\lo П😀","U":"\u0004\u001f","Whole":2,"k e/y#":1} B=00ff28295c0a EB='' U=feff041f
saved: {"EB":"","F":1.5,"I":-5,"Min":-2147483648,"Numeric":"3","S":"h(e)l\\lo П😀","U":"\u0004\u001f","Whole":2,"k e/y#":1} B=00ff28295c0a EB='' U=feff041f
saved twice: {"EB":"","F":2.5,"I":-5,"Min":-2147483648,"Numeric":"3","S":"h(e)l\\lo П😀","U":"\u0004\u001f","Whole":2,"k e/y#":1} B=00ff28295c0a EB='' U=feff041f
shared: [4,4,4] [4,4,4]
bool(true)
bool(false)
removed: [null,null,null] [null,null,null]
string(2) "Hi"
emptied: []
named list: [70] [70]
setParam NUL key: ok
setBlobParam NUL key: ok
removeParam NUL key: ok
NUL string: ok
int 2147483648: ok
int -2147483649: ok
float NAN: ok
float INF: ok
float 1.0E+39: ok
array: ok
form setParam: ok
form setBlobParam: ok
form removeParam: ok
bool(false)
[{"K":1},{"K":1}] page not edited
bool(true)
page edited: ok
new path setParam: ok
new path setBlobParam: ok
bool(false)
inserted: [1]
outdated setParam: ok
outdated setBlobParam: ok
outdated removeParam: ok
{"K":1}
-- weak-mode coercion
deprecated: Pdfium\ContentMark::setParam(): Passing null to parameter #2 ($value) of type string|int|float is deprecated
array(3) {
  ["BoolF"]=>
  int(0)
  ["BoolT"]=>
  int(1)
  ["NullVal"]=>
  int(0)
}
