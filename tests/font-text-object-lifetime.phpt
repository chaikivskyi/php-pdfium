--TEST--
Font outlives its TextObject, Page and Document, works when detached, and both Font and TextObject throw PdfiumException after page delete, clip or flatten
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\PdfiumException;
use Pdfium\Rect;
use Pdfium\TextObject;

function font_calls(Font $font): array
{
    return [
        'baseName' => fn() => $font->baseName(),
        'familyName' => fn() => $font->familyName(),
        'isEmbedded' => fn() => $font->isEmbedded(),
        'data' => fn() => $font->data(),
        'flags' => fn() => $font->flags(),
        'weight' => fn() => $font->weight(),
        'italicAngle' => fn() => $font->italicAngle(),
        'ascent' => fn() => $font->ascent(12.0),
        'descent' => fn() => $font->descent(12.0),
        'glyphWidth' => fn() => $font->glyphWidth('A', 12.0),
        'glyphPath' => fn() => $font->glyphPath('B'),
    ];
}

function text_object_calls(TextObject $obj): array
{
    return [
        'rotatedBounds' => fn() => $obj->rotatedBounds(),
        'text' => fn() => $obj->text(),
        'fontSize' => fn() => $obj->fontSize(),
        'renderMode' => fn() => $obj->renderMode(),
        'renderedBitmap' => fn() => $obj->renderedBitmap(),
        'font' => fn() => $obj->font(),
        'setText' => fn() => $obj->setText('Hello'),
        'setCharcodes' => fn() => $obj->setCharcodes([72, 101]),
        'setPositions' => fn() => $obj->setPositions([10.0]),
        'setFontSize' => fn() => $obj->setFontSize(12.0),
        'setRenderMode' => fn() => $obj->setRenderMode(Pdfium\TextRenderMode::Fill),
    ];
}

function check_all_methods_covered(string $class, array $calls): void
{
    $methods = [];
    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getDeclaringClass()->getName() === $class && !$method->isStatic() && !$method->isConstructor()) {
            $methods[] = $method->getName();
        }
    }
    $missing = array_values(array_diff($methods, array_keys($calls)));
    echo substr(strrchr($class, '\\'), 1), ' not called: ', json_encode($missing), "\n";
}

function assert_all_throw(string $label, array $calls): void
{
    $messages = [];
    foreach ($calls as $name => $fn) {
        try {
            $fn();
            $messages[] = "$name did not throw";
        } catch (PdfiumException $e) {
            $messages[] = $e->getMessage();
        }
    }
    echo "$label: ", implode(' | ', array_unique($messages)), "\n";
}

function flat_text_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> /XObject << /Fm1 8 0 R >> >> /Contents 4 0 R /Annots [6 0 R] >>',
        stream_obj("BT /F1 12 Tf 72 700 Td (Hello) Tj ET\nq 1 0 0 1 50 50 cm /Fm1 Do Q"),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 /AP << /N 7 0 R >> >>',
        form_xobject('0 g 0 0 30 30 re f', 30, 30),
        form_xobject('BT /F1 12 Tf 0 20 Td (Form) Tj ET', 100, 100, '/Resources << /Font << /F1 5 0 R >> >> '),
    ]);
}

// 1. Font outlives Document, Page, and TextObject.
$doc = Document::fromString(lines_pdf('Hello'));
$page = $doc->page(0);
$textObj = $page->object(0);
$font = $textObj->font();
unset($textObj, $page, $doc);
gc_collect_cycles();

$fontCalls = font_calls($font);
check_all_methods_covered(Font::class, $fontCalls);
check_all_methods_covered(TextObject::class, text_object_calls(Document::fromString(lines_pdf('Check'))->page(0)->object(0)));
var_dump(
    $font->baseName(),
    is_string($font->familyName()) && $font->familyName() !== '',
    $font->isEmbedded(),
    is_string($font->data()) && strlen($font->data()) > 0,
    is_int($font->flags()),
    $font->weight() === null || is_int($font->weight()),
    $font->italicAngle() === null || is_int($font->italicAngle()),
    $font->ascent(12.0) > 0,
    $font->descent(12.0) < 0,
    $font->glyphWidth('A', 12.0) > 0,
    is_array($font->glyphPath('B')) && count($font->glyphPath('B')) > 0,
);
unset($font, $fontCalls);

// 2. Removing and unsetting TextObject keeps Font working (detached object stays alive via record).
$doc = Document::fromString(lines_pdf('Detached'));
$page = $doc->page(0);
$textObj = $page->object(0);
$font = $textObj->font();
$textObj->remove();
unset($textObj, $page, $doc);
gc_collect_cycles();
var_dump(
    $font->baseName(),
    is_string($font->data()) && strlen($font->data()) > 0,
    $font->ascent(12.0) > 0,
    $font->glyphWidth('A', 12.0) > 0,
    is_array($font->glyphPath('B')) && count($font->glyphPath('B')) > 0,
);
unset($font);

// 3. Deleting the page invalidates both TextObject and Font (including inside a FormXObject).
$doc = Document::fromString(flat_text_pdf());
$page = $doc->page(0);
$textObj = $page->object(0);
$font = $textObj->font();
$formText = $page->object(1)->object(0);
$formFont = $formText->font();
$doc->deletePage(0);
assert_all_throw('delete textObj', text_object_calls($textObj));
assert_all_throw('delete font', font_calls($font));
assert_all_throw('delete formText', text_object_calls($formText));
assert_all_throw('delete formFont', font_calls($formFont));

// 4. Clipping the page invalidates both TextObject and Font (including inside a FormXObject).
$doc = Document::fromString(flat_text_pdf());
$page = $doc->page(0);
$textObj = $page->object(0);
$font = $textObj->font();
$formText = $page->object(1)->object(0);
$formFont = $formText->font();
$page->clip(new Rect(0, 0, 612, 792));
assert_all_throw('clip textObj', text_object_calls($textObj));
assert_all_throw('clip font', font_calls($font));
assert_all_throw('clip formText', text_object_calls($formText));
assert_all_throw('clip formFont', font_calls($formFont));

// 5. Flattening the page invalidates both TextObject and Font (including inside a FormXObject).
$doc = Document::fromString(flat_text_pdf());
$page = $doc->page(0);
$textObj = $page->object(0);
$font = $textObj->font();
$formText = $page->object(1)->object(0);
$formFont = $formText->font();
var_dump($page->flatten());
assert_all_throw('flatten textObj', text_object_calls($textObj));
assert_all_throw('flatten font', font_calls($font));
assert_all_throw('flatten formText', text_object_calls($formText));
assert_all_throw('flatten formFont', font_calls($formFont));
?>
--EXPECT--
Font not called: []
TextObject not called: []
string(9) "Helvetica"
bool(true)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
string(9) "Helvetica"
bool(true)
bool(true)
bool(true)
bool(true)
delete textObj: The page was deleted from its document
delete font: The page was deleted from its document
delete formText: The page was deleted from its document
delete formFont: The page was deleted from its document
clip textObj: The page object is gone: its page was clipped; list the objects again
clip font: The font is gone: its page was clipped; list the objects again
clip formText: The page object is gone: its page was clipped; list the objects again
clip formFont: The font is gone: its page was clipped; list the objects again
bool(true)
flatten textObj: The page object is gone: its page was flattened; list the objects again
flatten font: The font is gone: its page was flattened; list the objects again
flatten formText: The page object is gone: its page was flattened; list the objects again
flatten formFont: The font is gone: its page was flattened; list the objects again
