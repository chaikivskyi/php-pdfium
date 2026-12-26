--TEST--
Attachment::setContents() replaces a file's bytes in place: the index, name, description and AFRelationship stay, PDFium writes new Size, CreationDate and CheckSum and drops ModDate, other /Params keys and the MIME subtype, and the saved PDF leaves out the bytes the file came with unless saved incrementally or another entry shares them, but keeps bytes written since loading; setDescription() replaces the description; neither makes other handles stale; an entry named only in /UF reads as having no embedded file afterwards; an entry that is only a file name string refuses both
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$source = attach_pdf('(a.txt) 6 0 R (ext.txt) 8 0 R (factur-x.xml) 9 0 R', [
    file_spec('a.txt', 7),
    stream_obj('a'),
    '<< /Type /Filespec /F (ext.txt) /UF (ext.txt) >>',
    file_spec('factur-x.xml', 10, '/Desc (Invoice data) /AFRelationship /Alternative'),
    stream_obj('<old/>', '/Type /EmbeddedFile /Subtype /text#2Fxml /Params << /Size 6 /ModDate (D:20260101000000) /Note (keep?) >> '),
]);
$doc = Pdfium\Document::fromString($source);
$x = $doc->attachment(2);
$ext = $doc->attachment(1);
$also = $doc->attachments()[2];
var_dump($x->metadata()->subtype);
$x->setContents('<new/>');
var_dump($x->index(), $x->name(), $x->contents(), $also->contents(), $doc->attachmentCount(), $doc->attachment(0)->contents());
$m = $x->metadata();
var_dump($m->description, $m->afRelationship, $m->subtype, $m->modDate, $m->checksum === md5('<new/>'),
    preg_match('/^D:\d{14}/', $m->creationDate));
var_dump($x->hasKey('Note'), $x->valueType('Size'));
$saved = Pdfium\Document::fromString($source);
$saved->attachment(2)->setContents('<new/>');
$saved->addAttachment('z.txt', 'ADDED-BYTES')->setContents('z');
$out = $saved->toString();
var_dump(pdf_stream_contains($out, '<old/>'), pdf_stream_contains($out, '<new/>'), pdf_stream_contains($out, 'ADDED-BYTES'));
var_dump(pdf_stream_contains($saved->toString(incremental: true), '<old/>'));
$shared = Pdfium\Document::fromString(attach_pdf('(a) 6 0 R (b) 8 0 R', [file_spec('a', 7), stream_obj('SHARED-BYTES'), file_spec('b', 7)]));
$shared->attachment(0)->setContents('new');
var_dump(pdf_stream_contains($shared->toString(), 'SHARED-BYTES'), $shared->attachment(1)->contents());

$x->setStringValue('ModDate', 'D:20261124120000');
$x->setDescription('Invoice, corrected');
$re = Pdfium\Document::fromString($doc->toString());
var_dump(array_map(fn ($a) => $a->name(), $re->attachments()));
$r = $re->attachment(2);
var_dump($r->contents(), $r->metadata()->description, $r->metadata()->afRelationship, $r->metadata()->subtype,
    $r->stringValue('ModDate'));

$x->setContents('');
var_dump($x->contents());
$x->setDescription('');
var_dump($x->metadata()->description);

var_dump($ext->contents());
$ext->setContents('now embedded');
var_dump($ext->contents());

foreach (["\xFF", "a\0b", "a\x1Bb"] as $bad) {
    try { $x->setDescription($bad); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}

$f = $doc->page(0)->addAnnotation('FileAttachment', new Pdfium\Rect(10, 10, 30, 30))->setAttachment('n.txt', 'hi', 'd');
$f->setContents('bye');
$f->setDescription('e');
var_dump($f->contents(), $f->metadata()->description);
var_dump(Pdfium\Document::fromString($doc->toString())->page(0)->annotation(0)->attachment()->contents());

$uf = Pdfium\Document::fromString(attach_pdf('(u.txt) 6 0 R', ['<< /Type /Filespec /UF (u.txt) /EF << /UF 7 0 R >> >>', stream_obj('old')]));
$u = $uf->attachment(0);
var_dump($u->contents());
$u->setContents('new');
var_dump($u->contents(), $u->hasKey('Size'), Pdfium\Document::fromString($uf->toString())->attachment(0)->contents());

$bare = Pdfium\Document::fromString(attach_pdf('(s.txt) (bare.txt)', []))->attachment(0);
try { $bare->setContents('x'); } catch (Pdfium\PdfiumException $e) { echo $e->getMessage(), "\n"; }
try { $bare->setDescription('d'); } catch (Pdfium\PdfiumException $e) { echo $e->getMessage(), "\n"; }
?>
--EXPECT--
string(8) "text/xml"
int(2)
string(12) "factur-x.xml"
string(6) "<new/>"
string(6) "<new/>"
int(3)
string(1) "a"
string(12) "Invoice data"
string(11) "Alternative"
NULL
NULL
bool(true)
int(1)
bool(false)
string(6) "Number"
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
string(12) "SHARED-BYTES"
array(3) {
  [0]=>
  string(5) "a.txt"
  [1]=>
  string(7) "ext.txt"
  [2]=>
  string(12) "factur-x.xml"
}
string(6) "<new/>"
string(18) "Invoice, corrected"
string(11) "Alternative"
NULL
string(16) "D:20261124120000"
string(0) ""
NULL
NULL
string(12) "now embedded"
Pdfium\Attachment::setDescription(): Argument #1 ($description) must be valid UTF-8
Pdfium\Attachment::setDescription(): Argument #1 ($description) must not contain any null bytes
Pdfium\Attachment::setDescription(): Argument #1 ($description) must not contain the escape character (U+001B)
string(3) "bye"
string(1) "e"
string(3) "bye"
string(3) "old"
NULL
bool(false)
NULL
Cannot store the attachment's contents
Cannot set the attachment's description
