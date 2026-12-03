--TEST--
effectivePermissions() reports everything allowed when the owner password unlocked the document; permissions() keeps the user set
--EXTENSIONS--
pdfium
--FILE--
<?php
$f = __DIR__ . '/fixtures/';
$user = Pdfium\Document::fromFile($f . 'encrypted-owner.pdf');
var_dump($user->effectivePermissions() == $user->permissions());
$owner = Pdfium\Document::fromFile($f . 'encrypted-owner.pdf', 'owner');
echo json_encode($owner->effectivePermissions()), "\n";
var_dump($owner->permissions()->print, $owner->permissions()->copy);
echo json_encode(Pdfium\Document::fromFile($f . 'encrypted-r2.pdf', 'owner')->effectivePermissions()), "\n";
echo json_encode(Pdfium\Document::fromFile($f . 'text-3pages.pdf')->effectivePermissions()), "\n";
$plain = Pdfium\Document::fromFile($f . 'text-3pages.pdf');
foreach ([Pdfium\Document::create(), $plain->extractPages([0]), Pdfium\Document::merge([$plain]), $plain->nUp(612, 792, 2, 1), $owner->extractPages([0], removeSecurity: true)] as $derived) {
    var_dump($derived->effectivePermissions() == $derived->permissions(), $derived->effectivePermissions()->print);
}
?>
--EXPECT--
bool(true)
{"print":true,"modify":true,"copy":true,"annotate":true,"fillForms":true,"extractForAccessibility":true,"assemble":true,"printHighQuality":true}
bool(false)
bool(false)
{"print":true,"modify":true,"copy":true,"annotate":true,"fillForms":true,"extractForAccessibility":true,"assemble":true,"printHighQuality":true}
{"print":true,"modify":true,"copy":true,"annotate":true,"fillForms":true,"extractForAccessibility":true,"assemble":true,"printHighQuality":true}
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
