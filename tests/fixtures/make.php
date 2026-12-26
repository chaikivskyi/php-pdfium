<?php
// Regenerates every fixture in this directory; run in the dev image (needs qpdf).
declare(strict_types=1);

const MEDIA = '[0 0 612 792]';

/** @param array<int,string> $objs object bodies keyed 1..n */
function build(array $objs, string $trailer): string
{
    $out = "%PDF-1.7\n";
    $offsets = [];
    foreach ($objs as $n => $body) {
        $offsets[$n] = strlen($out);
        $out .= "$n 0 obj\n$body\nendobj\n";
    }
    $size = count($objs) + 1;
    $xref = strlen($out);
    $out .= "xref\n0 $size\n0000000000 65535 f \n";
    foreach ($offsets as $o) {
        $out .= sprintf("%010d 00000 n \n", $o);
    }
    return $out . "trailer\n<< /Size $size /Root 1 0 R $trailer >>\nstartxref\n$xref\n%%EOF\n";
}

function stream(string $data, string $dict = ''): string
{
    return "<< $dict/Length " . strlen($data) . " >>\nstream\n$data\nendstream";
}

const HELV = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

/** @param string[] $texts one page per entry */
function textDoc(array $texts, string $info): string
{
    $n = count($texts);
    $kids = [];
    $objs = [];
    for ($i = 0; $i < $n; $i++) {
        $page = 4 + 2 * $i;
        $kids[] = "$page 0 R";
        $objs[$page] = '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA
            . ' /Resources << /Font << /F1 3 0 R >> >> /Contents ' . ($page + 1) . ' 0 R >>';
        $objs[$page + 1] = stream("BT /F1 24 Tf 72 700 Td ({$texts[$i]}) Tj ET");
    }
    $head = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $n >>",
        3 => HELV,
    ];
    $objs = $head + $objs;
    $objs[4 + 2 * $n] = $info;
    return build($objs, '/Info ' . (4 + 2 * $n) . ' 0 R');
}

function blankPage(string $extra): string
{
    return build([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => "<< /Type /Page /Parent 2 0 R $extra >>",
    ], '');
}

function form(bool $withValue): string
{
    $v = $withValue ? ' /V (FORMVALUE)' : '';
    return build([
        1 => '<< /Type /Catalog /Pages 2 0 R /AcroForm 5 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA . ' /Annots [4 0 R] >>',
        4 => '<< /Type /Annot /Subtype /Widget /FT /Tx /T (field1)' . $v
            . ' /Rect [100 600 400 650] /F 4 /DA (/Helv 24 Tf 0 g) /P 3 0 R >>',
        5 => '<< /Fields [4 0 R] /NeedAppearances true /DA (/Helv 24 Tf 0 g) /DR << /Font << /Helv 6 0 R >> >> >>',
        6 => HELV,
    ], '');
}

function encryptedFormSource(): string
{
    $on = stream('0 g 0 0 20 20 re f', '/Type /XObject /Subtype /Form /BBox [0 0 20 20] ');
    return build([
        1 => '<< /Type /Catalog /Pages 2 0 R /AcroForm 6 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA . ' /Annots [4 0 R 5 0 R] >>',
        4 => '<< /Type /Annot /Subtype /Widget /FT /Tx /T (field1) /V (before)'
            . ' /Rect [100 600 400 650] /F 4 /DA (/Helv 24 Tf 0 g) /P 3 0 R >>',
        5 => '<< /Type /Annot /Subtype /Widget /FT /Btn /T (agree) /V /Off /AS /Off /Rect [100 500 120 520] /F 4 /P 3 0 R'
            . ' /AP << /N << /Yes 8 0 R /Off 9 0 R >> >> >>',
        6 => '<< /Fields [4 0 R 5 0 R] /DA (/Helv 24 Tf 0 g) /DR << /Font << /Helv 7 0 R >> >> >>',
        7 => HELV,
        8 => $on,
        9 => stream('', '/Type /XObject /Subtype /Form /BBox [0 0 20 20] '),
    ], '');
}

function unicodeDoc(): string
{
    $cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n"
        . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
        . "/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n"
        . "1 begincodespacerange\n<00> <FF>\nendcodespacerange\n"
        . "3 beginbfchar\n<01> <D83DDE00>\n<02> <D800>\n<03> <0041>\nendbfchar\n"
        . "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
    return build([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA
            . ' /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        4 => stream("BT /F1 24 Tf 72 700 Td <010203> Tj ET"),
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /ToUnicode 6 0 R >>',
        6 => stream($cmap),
    ], '');
}

$dir = __DIR__;
$tmp = sys_get_temp_dir() . '/pdfium-fixtures-' . getmypid();
mkdir($tmp);

function sh(string $cmd): void
{
    passthru($cmd . ' 2>&1', $rc);
    if ($rc !== 0) {
        fwrite(STDERR, "failed: $cmd\n");
        exit(1);
    }
}

// qpdf rewrites the xref canonically; --deterministic-id keeps the trailer /ID stable across runs.
function normalise(string $raw, string $name): void
{
    global $dir, $tmp;
    file_put_contents("$tmp/$name", $raw);
    sh('qpdf --deterministic-id ' . escapeshellarg("$tmp/$name") . ' ' . escapeshellarg("$dir/$name"));
}

$author = '<FEFF' . strtoupper(bin2hex(mb_convert_encoding('Ünïcode Author', 'UTF-16BE', 'UTF-8'))) . '>';
$info = "<< /Title (Fixture Title) /Author $author /CreationDate (D:20261031120000Z) >>";

normalise(textDoc(['Page 1 alpha', 'Page 2 beta', 'Page 3 gamma'], $info), 'text-3pages.pdf');
normalise(blankPage('/MediaBox [0 0 612 792] /CropBox [0 0 300 400] /Rotate 90'), 'rotated.pdf');
normalise(blankPage('/MediaBox [0 0 1 1]'), 'tiny.pdf');
normalise(blankPage('/MediaBox [0 0 595.28 841.89]'), 'a4.pdf');
normalise(blankPage('/MediaBox [0 0 612 792] /CropBox [0 0 300 400]'), 'cropped.pdf');
normalise(build([
    1 => '<< /Type /Catalog /Pages 2 0 R >>',
    2 => '<< /Type /Pages /Kids [] /Count 0 >>',
], ''), 'empty.pdf');
normalise(unicodeDoc(), 'unicode.pdf');
normalise(form(true), 'form.pdf');
normalise(form(false), 'form-empty.pdf');
sh('qpdf --deterministic-id --linearize ' . escapeshellarg("$dir/text-3pages.pdf") . ' ' . escapeshellarg("$dir/linearized.pdf"));

// qpdf 11 rejects --deterministic-id with encryption and AES-256 keys/IVs are random per run,
// so existing encrypted fixtures are kept to avoid git churn; delete them to regenerate.
$src = escapeshellarg("$dir/text-3pages.pdf");
if (!file_exists("$dir/encrypted-user.pdf")) {
    sh("qpdf --encrypt user owner 256 -- $src " . escapeshellarg("$dir/encrypted-user.pdf"));
}
if (!file_exists("$dir/encrypted-owner.pdf")) {
    sh("qpdf --encrypt '' owner 256 --print=none --modify=none --extract=n -- $src " . escapeshellarg("$dir/encrypted-owner.pdf"));
}
if (!file_exists("$dir/encrypted-r2.pdf")) {
    sh("qpdf --allow-weak-crypto --encrypt '' owner 40 --print=n --modify=n --extract=y --annotate=y -- $src "
        . escapeshellarg("$dir/encrypted-r2.pdf"));
}
if (!file_exists("$dir/encrypted-signed.pdf")) {
    file_put_contents("$tmp/signed.pdf", build([
        1 => '<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [4 0 R 6 0 R] /SigFlags 3 >> >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA . ' >>',
        4 => '<< /FT /Sig /T (Sig) /V 5 0 R >>',
        5 => '<< /Type /Sig /Filter /Adobe.PPKLite /SubFilter /adbe.pkcs7.detached /ByteRange [0 10 20 30] '
            . "/Contents <3082AB000000> /Reason (I approve) /M (D:20261118120000+02'00') >>",
        6 => '<< /FT /Sig /T (Untyped) /V 7 0 R >>',
        7 => '<< /ByteRange [0 1 2 3] /Contents <CAFE00> /Reason (No type) >>',
    ], ''));
    sh('qpdf --encrypt user owner 256 -- ' . escapeshellarg("$tmp/signed.pdf") . ' ' . escapeshellarg("$dir/encrypted-signed.pdf"));
}
if (!file_exists("$dir/signed-cms.pdf")) {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $csr = openssl_csr_new(['commonName' => 'php-pdfium test signer'], $key, ['digest_alg' => 'sha256']);
    $cert = openssl_csr_sign($csr, null, $key, 36500, ['digest_alg' => 'sha256']);
    openssl_x509_export_to_file($cert, "$dir/signer.pem");
    $range = '/ByteRange [0 0000000000 0000000000 0000000000]';
    $hole = '<' . str_repeat('0', 8192) . '>';
    $pdf = build([
        1 => '<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [4 0 R] /SigFlags 3 >> >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA . ' >>',
        4 => '<< /FT /Sig /T (Sig) /V 5 0 R >>',
        5 => "<< /Type /Sig /Filter /Adobe.PPKLite /SubFilter /adbe.pkcs7.detached $range /Contents $hole "
            . "/Reason (Tested) /M (D:20261121120000Z) >>",
    ], '');
    $start = strpos($pdf, $hole);
    $end = $start + strlen($hole);
    $pdf = str_replace($range, str_pad(sprintf('/ByteRange [0 %d %d %d]', $start, $end, strlen($pdf) - $end), strlen($range)), $pdf);
    file_put_contents("$tmp/signed-bytes", substr($pdf, 0, $start) . substr($pdf, $end));
    openssl_cms_sign("$tmp/signed-bytes", "$tmp/signature.der", $cert, $key, [], OPENSSL_CMS_DETACHED | OPENSSL_CMS_BINARY,
        OPENSSL_ENCODING_DER) or throw new RuntimeException(openssl_error_string());
    $signature = strtoupper(bin2hex(file_get_contents("$tmp/signature.der")));
    file_put_contents("$dir/signed-cms.pdf", substr_replace($pdf, '<' . str_pad($signature, 8192, '0') . '>', $start, strlen($hole)));
}

if (!file_exists("$dir/encrypted-form.pdf")) {
    file_put_contents("$tmp/form-source.pdf", encryptedFormSource());
    sh('qpdf --encrypt user owner 256 -- ' . escapeshellarg("$tmp/form-source.pdf") . ' ' . escapeshellarg("$dir/encrypted-form.pdf"));
}
if (!file_exists("$dir/encrypted-form-locked.pdf")) {
    file_put_contents("$tmp/form-source.pdf", encryptedFormSource());
    sh("qpdf --encrypt '' owner 256 --modify=none -- " . escapeshellarg("$tmp/form-source.pdf") . ' ' . escapeshellarg("$dir/encrypted-form-locked.pdf"));
}

sh('qpdf --deterministic-id --object-streams=generate ' . escapeshellarg("$dir/tiny.pdf") . ' '
    . escapeshellarg("$dir/xref-stream.pdf"));

// Written raw: qpdf refuses a security handler it does not know.
file_put_contents("$dir/unsupported-security.pdf", build([
    1 => '<< /Type /Catalog /Pages 2 0 R >>',
    2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    3 => '<< /Type /Page /Parent 2 0 R /MediaBox ' . MEDIA . ' >>',
    4 => '<< /Filter /FooBarSecurity /V 1 /R 2 /P -4 >>',
], '/Encrypt 4 0 R /ID [<00112233445566778899AABBCCDDEEFF> <00112233445566778899AABBCCDDEEFF>]'));
file_put_contents("$dir/truncated.pdf", substr(file_get_contents("$dir/text-3pages.pdf"), 0, 200));
file_put_contents("$dir/not-a-pdf.txt", "this is not a pdf\n");

array_map('unlink', glob("$tmp/*"));
rmdir($tmp);
