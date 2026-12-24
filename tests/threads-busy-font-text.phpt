--TEST--
While another thread is inside PDFium, TextObject read methods, TextPage::textObject() and Font methods throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\TextObject;
use Pdfium\TextPage;

$doc = Document::fromString(page_pdf(100, 100, 'BT /F1 12 Tf 10 50 Td (Hello) Tj ET'));
$page = $doc->page(0);
$tp = $page->textPage();
$text = $page->object(0);
$font = $text->font();

$state = static fn(): string => with_retry(function () use ($text, $tp, $font): string {
    return implode('|', [
        $text->text(),
        $text->fontSize(),
        $text->renderMode()->name,
        $text->renderedBitmap()?->width() ?? 0,
        $tp->textObject(0)?->text() ?? '',
        $font->baseName() ?? '',
        $font->familyName() ?? '',
        $font->isEmbedded() ? '1' : '0',
        strlen($font->data() ?? ''),
        $font->flags(),
        $font->weight() ?? -1,
        $font->italicAngle() ?? -999,
        $font->ascent(12.0) ?? -1,
        $font->descent(12.0) ?? 1,
        $font->glyphWidth('A', 12.0) ?? -1,
        count($font->glyphPath('B') ?? []),
    ]);
});

$initial = $state();

$ops = [
    'TextObject::text()' => fn() => $text->text(),
    'TextObject::fontSize()' => fn() => $text->fontSize(),
    'TextObject::renderMode()' => fn() => $text->renderMode(),
    'TextObject::renderedBitmap()' => fn() => $text->renderedBitmap(),
    'TextObject::font()' => fn() => $text->font(),
    'TextPage::textObject()' => fn() => $tp->textObject(0),
    'Font::baseName()' => fn() => $font->baseName(),
    'Font::familyName()' => fn() => $font->familyName(),
    'Font::isEmbedded()' => fn() => $font->isEmbedded(),
    'Font::data()' => fn() => $font->data(),
    'Font::flags()' => fn() => $font->flags(),
    'Font::weight()' => fn() => $font->weight(),
    'Font::italicAngle()' => fn() => $font->italicAngle(),
    'Font::ascent()' => fn() => $font->ascent(12.0),
    'Font::descent()' => fn() => $font->descent(12.0),
    'Font::glyphWidth()' => fn() => $font->glyphWidth('A', 12.0),
    'Font::glyphPath()' => fn() => $font->glyphPath('B'),
];

$busyOps = [];
$renderer = null;
$renders = 0;

try {
    $renderer = renderer_start();
    $end = microtime(true) + 10;
    while (count($busyOps) < count($ops) && microtime(true) < $end) {
        foreach ($ops as $name => $try) {
            if (isset($busyOps[$name])) {
                continue;
            }
            $before = $state();
            usleep(random_int(0, 5000));
            try {
                $try();
            } catch (Pdfium\BusyException $e) {
                $busyOps[$name] = $state() === $before;
            }
        }
    }
} finally {
    if ($renderer !== null) {
        $renders = renderer_stop($renderer);
    }
}
var_dump($renders > 0);
echo "fixture unchanged: ", $state() === $initial ? 'yes' : 'no', "\n";
foreach (array_keys($ops) as $name) {
    echo "busy $name changed nothing: ", ($busyOps[$name] ?? false) ? 'yes' : 'no', "\n";
}
?>
--EXPECT--
bool(true)
fixture unchanged: yes
busy TextObject::text() changed nothing: yes
busy TextObject::fontSize() changed nothing: yes
busy TextObject::renderMode() changed nothing: yes
busy TextObject::renderedBitmap() changed nothing: yes
busy TextObject::font() changed nothing: yes
busy TextPage::textObject() changed nothing: yes
busy Font::baseName() changed nothing: yes
busy Font::familyName() changed nothing: yes
busy Font::isEmbedded() changed nothing: yes
busy Font::data() changed nothing: yes
busy Font::flags() changed nothing: yes
busy Font::weight() changed nothing: yes
busy Font::italicAngle() changed nothing: yes
busy Font::ascent() changed nothing: yes
busy Font::descent() changed nothing: yes
busy Font::glyphWidth() changed nothing: yes
busy Font::glyphPath() changed nothing: yes
