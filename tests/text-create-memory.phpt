--TEST--
TextObject::setText(), setCharcodes() and setPositions() throw MemoryException under a tight memory_limit and change nothing
--EXTENSIONS--
pdfium
--INI--
memory_limit=512M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\TextObject;

$doc = Document::create();
$page = $doc->addPage(300, 300);
$text = TextObject::create($doc, Font::standard($doc, 'Helvetica'), 12.0);
$text->setText('ABC');
$page->insertObject($text);

$string = str_repeat('A', 4 << 20);
$codes = array_fill(0, 2 << 20, 65);
$positions = array_fill(0, 2 << 20, 1.0);
expect_oom('setText', fn() => $text->setText($string), 'setting the text');
expect_oom('setCharcodes', fn() => $text->setCharcodes($codes), 'setting the character codes');
expect_oom('setPositions', fn() => $text->setPositions($positions), 'setting the character positions');
var_dump($text->text());
?>
--EXPECT--
setText: MemoryException
setCharcodes: MemoryException
setPositions: MemoryException
string(3) "ABC"
