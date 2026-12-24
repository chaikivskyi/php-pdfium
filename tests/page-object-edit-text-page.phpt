--TEST--
Removing a text object or a form XObject makes the page's earlier TextPage objects throw, also once a moved form's new page is closed; removing a path does not
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Rect;

$doc = Document::fromString(objects_pdf(
    '1 0 0 rg 10 10 20 20 re f BT /F1 12 Tf 100 700 Td (Keep) Tj ET BT /F1 12 Tf 100 600 Td (Drop) Tj ET'
));
$page = $doc->page(0);
$tp = $page->textPage();
echo $tp->text(), "\n";

echo "-- removing a path keeps the text page\n";
$page->removeObject(0);
echo $tp->text(), "\n";

echo "-- removing a text object\n";
$other = $doc->page(0)->textPage();
$text = $page->removeObject(1);
$calls = [
    'text' => fn() => $tp->text(),
    'charCount' => fn() => $tp->charCount(),
    'chars' => fn() => $tp->chars(),
    'charIndexAt' => fn() => $tp->charIndexAt(100, 600),
    'textObject' => fn() => $tp->textObject(0),
    'textIn' => fn() => $tp->textIn(new Rect(0, 0, 612, 792)),
    'textInEach' => fn() => $tp->textInEach([new Rect(0, 0, 612, 792)]),
    'search' => fn() => $tp->search('Keep'),
    'webLinks' => fn() => $tp->webLinks(),
];
foreach ($calls as $name => $f) {
    echo "$name: ";
    echo_outcome($f);
}
$methods = array_map(fn($m) => $m->getName(), (new ReflectionClass(Pdfium\TextPage::class))->getMethods(ReflectionMethod::IS_PUBLIC));
echo 'not called: ', json_encode(array_values(array_diff($methods, array_keys($calls), ['__construct']))), "\n";
echo 'new: ', $page->textPage()->text(), "\n";
echo 'page text: ', $page->text(), "\n";
// The Page loaded after the path's removal shares the edited copy, so its text page is out of date too.
echo 'another Page: ';
echo_outcome(fn() => $other->text());

echo "-- inserting it again keeps the new text page\n";
$fresh = $page->textPage();
$page->insertObject($text);
echo $fresh->text(), "\n";
echo $page->textPage()->text(), "\n";

echo "-- removing a form XObject that holds text\n";
function form_text_pdf(): string
{
    $form = form_xobject('BT /F1 12 Tf 0 50 Td (Form) Tj ET', 100, 100, '/Resources << /Font << /F1 7 0 R >> >> ');
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 7 0 R >> /XObject << /Fm1 6 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << >> >>',
        stream_obj('BT /F1 12 Tf 100 700 Td (Page) Tj ET q 1 0 0 1 100 100 cm /Fm1 Do Q'),
        $form,
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ]);
}
$doc = Document::fromString(form_text_pdf());
$page = $doc->page(0);
$tp = $page->textPage();
echo str_replace("\r\n", ' ', $tp->text()), "\n";
$page->removeObject(1);
echo_outcome(fn() => $tp->text());
echo 'new: ', $page->textPage()->text(), "\n";

echo "-- a removed form XObject moved to a page that is then closed\n";
$doc = Document::fromString(form_text_pdf());
$page = $doc->page(0);
$tp = $page->textPage();
$form = $page->removeObject(1);
$other = $doc->page(1);
$other->insertObject($form);
unset($form, $other);
$re = Document::fromString($doc->toString());
echo 'saved: ', $re->page(0)->text(), ' / ', $re->page(1)->text(), "\n";
echo_outcome(fn() => $tp->chars());
?>
--EXPECT--
Keep
Drop
-- removing a path keeps the text page
Keep
Drop
-- removing a text object
text: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
charCount: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
chars: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
charIndexAt: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
textObject: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
textIn: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
textInEach: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
search: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
webLinks: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
not called: []
new: Keep
page text: Keep
another Page: Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
-- inserting it again keeps the new text page
Keep
Keep
Drop
-- removing a form XObject that holds text
Page Form
Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
new: Page
-- a removed form XObject moved to a page that is then closed
saved: Page / Form
Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
