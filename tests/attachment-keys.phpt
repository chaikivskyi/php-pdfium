--TEST--
Attachment::hasKey(), valueType(), stringValue() and setStringValue() read and write the embedded file's /Params, on document files and an annotation's file; a value that starts with what a reader takes for a byte order mark or holds U+001B is stored as given and reads back changed; an entry with no embedded file has no keys and refuses a value
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(attach_pdf('(a.txt) 6 0 R (ext.txt) 8 0 R (plain.txt) 9 0 R', [
    file_spec('a.txt', 7),
    stream_obj('abc', '/Type /EmbeddedFile /Params << /Size 3 /ModDate (D:20260101000000) /Kind /xml /CheckSum <0123456789ABCDEF0123456789ABCDEF> >> '),
    '<< /Type /Filespec /F (ext.txt) /UF (ext.txt) >>',
    file_spec('plain.txt', 10),
    stream_obj('p'),
]));
[$a, $ext, $plain] = $doc->attachments();
$keys = ['Size', 'ModDate', 'Kind', 'CheckSum', 'Missing'];
$keyed = ['hasKey' => [], 'valueType' => [], 'stringValue' => [], 'setStringValue' => ['v']];
var_dump($a->hasKey('Size'), $a->hasKey('Missing'));
echo implode(' ', array_map(fn ($k) => $a->valueType($k), $keys)), "\n";
echo implode(' ', array_map(fn ($k) => $a->stringValue($k) ?? 'null', $keys)), "\n";

$a->setStringValue('ModDate', 'D:20261124120000');
echo $a->stringValue('ModDate'), ' ', $a->metadata()->modDate, "\n";
$a->setStringValue('Note', 'café');
echo $a->stringValue('Note'), ' ', $a->valueType('Note'), "\n";
$a->setStringValue('Size', 'x');
echo $a->valueType('Size'), "\n";
$a->setStringValue('CheckSum', 'FEDCBA9876543210FEDCBA9876543210');
echo $a->stringValue('CheckSum'), ' ', $a->metadata()->checksum, "\n";
$a->setStringValue('CheckSum', 'ab c');
var_dump($a->stringValue('CheckSum'), $a->metadata()->checksum);
$a->setStringValue('CheckSum', 'zz');
var_dump($a->stringValue('CheckSum'));
$a->setStringValue('CheckSum', 'ab>cd');
var_dump($a->stringValue('CheckSum'));

$re = Pdfium\Document::fromString($doc->toString())->attachment(0);
echo $re->stringValue('Note'), ' ', $re->stringValue('ModDate'), "\n";
var_dump($doc->attachmentCount(), $a->index());
foreach (["a\x1Bb", "a\x1Bb\x1Bc", 'þÿAB', 'ï»¿x', 'ï»¿café', 'ï»¿Ã©'] as $v) {
    $a->setStringValue('Quirk', $v);
    var_dump($a->stringValue('Quirk'));
}

var_dump($ext->hasKey('Size'), $ext->valueType('Size'), $ext->stringValue('Size'));
try { $ext->setStringValue('Size', '1'); } catch (Pdfium\PdfiumException $e) { echo get_class($e), ': ', $e->getMessage(), "\n"; }
var_dump($plain->hasKey('Size'));
try { $plain->setStringValue('Size', '1'); } catch (Pdfium\PdfiumException $e) { echo $e->getMessage(), "\n"; }

foreach ($keyed as $method => $more) {
    foreach (['', "a\0b"] as $key) {
        try { $a->$method($key, ...$more); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
    }
}
try { $a->setStringValue('K', "\xFF"); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
try { $a->setStringValue('K', "a\0b"); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }

$f = $doc->page(0)->addAnnotation('FileAttachment', new Pdfium\Rect(10, 10, 30, 30))->setAttachment('n.txt', 'hi');
$f->setStringValue('ModDate', 'D:20260202000000');
echo $f->stringValue('ModDate'), ' ', $f->valueType('Size'), ' ', var_export($f->hasKey('ModDate'), true), "\n";
?>
--EXPECT--
bool(true)
bool(false)
Number String Name String Unknown
null D:20260101000000 xml <0123456789ABCDEF0123456789ABCDEF> null
D:20261124120000 D:20261124120000
café String
String
<FEDCBA9876543210FEDCBA9876543210> fedcba9876543210fedcba9876543210
string(6) "<ABC0>"
NULL
string(2) "<>"
string(4) "<AB>"
café D:20261124120000
int(3)
int(0)
string(1) "a"
string(2) "ac"
string(3) "䅂"
string(1) "x"
string(3) "caf"
string(2) "é"
bool(false)
string(7) "Unknown"
NULL
Pdfium\PdfiumException: Cannot set the attachment's value: it has no embedded file, or the file has no /Params dictionary
bool(false)
Cannot set the attachment's value: it has no embedded file, or the file has no /Params dictionary
Pdfium\Attachment::hasKey(): Argument #1 ($key) must not be empty
Pdfium\Attachment::hasKey(): Argument #1 ($key) must not contain any null bytes
Pdfium\Attachment::valueType(): Argument #1 ($key) must not be empty
Pdfium\Attachment::valueType(): Argument #1 ($key) must not contain any null bytes
Pdfium\Attachment::stringValue(): Argument #1 ($key) must not be empty
Pdfium\Attachment::stringValue(): Argument #1 ($key) must not contain any null bytes
Pdfium\Attachment::setStringValue(): Argument #1 ($key) must not be empty
Pdfium\Attachment::setStringValue(): Argument #1 ($key) must not contain any null bytes
Pdfium\Attachment::setStringValue(): Argument #2 ($value) must be valid UTF-8
Pdfium\Attachment::setStringValue(): Argument #2 ($value) must not contain any null bytes
D:20260202000000 Number true
