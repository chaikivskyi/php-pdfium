--TEST--
While another thread is inside PDFium, the font loaders, TextObject::create(), the text setters and a subsetting save throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\TextObject;
use Pdfium\TextRenderMode;

$ttf = font_file();
$cmap = to_unicode_cmap([34 => 0x58]);
$map = str_repeat("\0\1", 100);
$doc = Document::create();
$page = $doc->addPage(300, 300);
$font = Font::standard($doc, 'Helvetica');

$reset = static function () use ($doc, $page, $font): TextObject {
    return with_retry(function () use ($doc, $page, $font): TextObject {
        while ($page->objects()) {
            $page->removeObject(0);
        }
        $text = TextObject::create($doc, $font, 12.0);
        $text->setText('ABC');
        $page->insertObject($text);
        return $text;
    });
};
$text = $reset();

$state = static function () use (&$text, $page): string {
    return with_retry(function () use ($text, $page): string {
        $xs = array_map(fn($c) => $c->x, $page->textPage()->chars());
        return json_encode([$text->text(), $text->fontSize(), $text->renderMode()->name, $xs]);
    });
};

$initial = $state();

$ops = [
    'Font::standard()' => fn(TextObject $text) => Font::standard($doc, 'Courier'),
    'Font::load()' => fn(TextObject $text) => Font::load($doc, $ttf, FontType::TrueType),
    'Font::loadCidType2()' => fn(TextObject $text) => Font::loadCidType2($doc, $ttf, $cmap, $map),
    'TextObject::create()' => fn(TextObject $text) => TextObject::create($doc, $font, 12.0),
    'TextObject::setText()' => fn(TextObject $text) => $text->setText('Changed'),
    'TextObject::setCharcodes()' => fn(TextObject $text) => $text->setCharcodes([66, 67]),
    'TextObject::setPositions()' => fn(TextObject $text) => $text->setPositions([30, 60]),
    'TextObject::setFontSize()' => fn(TextObject $text) => $text->setFontSize(30.0),
    'TextObject::setRenderMode()' => fn(TextObject $text) => $text->setRenderMode(TextRenderMode::Invisible),
    'Document::toString()' => fn(TextObject $text) => $doc->toString(subsetFonts: true),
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
                $try($text);
                $text = $reset();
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
busy Font::standard() changed nothing: yes
busy Font::load() changed nothing: yes
busy Font::loadCidType2() changed nothing: yes
busy TextObject::create() changed nothing: yes
busy TextObject::setText() changed nothing: yes
busy TextObject::setCharcodes() changed nothing: yes
busy TextObject::setPositions() changed nothing: yes
busy TextObject::setFontSize() changed nothing: yes
busy TextObject::setRenderMode() changed nothing: yes
busy Document::toString() changed nothing: yes
