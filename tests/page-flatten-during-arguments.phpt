--TEST--
A Page method whose argument conversion runs PHP code that flattens the page works on the flattened page
--EXTENSIONS--
pdfium
--FILE--
<?php
$pdf = file_get_contents(__DIR__ . '/fixtures/form.pdf');
$rect = new Pdfium\Rect(10, 10, 50, 50);
$black = new Pdfium\Color(0, 0, 0);
$armed = false;
$junk = [];

function flatten_page(): void
{
    global $page, $rect, $armed, $junk;
    if (!$armed) {
        return;
    }
    $armed = false;
    $page->flatten();
    // Reuse the memory of the page handle that flatten() released.
    for ($size = 16; $size <= 256; $size += 8) {
        for ($i = 0; $i < 50; $i++) {
            $junk[] = str_repeat('A', $size);
        }
    }
    $page->addAnnotation('Square', $rect);
}

final class Name
{
    public function __toString(): string
    {
        flatten_page();
        return 'Text';
    }
}

// Deprecations for null and fractional arguments arrive here while the arguments are converted.
set_error_handler(function (): bool {
    flatten_page();
    return true;
});

$calls = [
    'annotation' => fn($p) => $p->annotation(0.5)->type(),
    'addAnnotation' => fn($p) => $p->addAnnotation(new Name(), $rect)->type(),
    'removeAnnotation' => function ($p) {
        $p->removeAnnotation(0.5);
        return $p->annotationCount();
    },
    'setRotation' => function ($p) {
        $p->setRotation(90.5);
        return $p->rotation();
    },
    'render' => fn($p) => get_class($p->render(dpi: 10, transparent: null)),
    'stamp' => fn($p, $d) => $p->stamp(Pdfium\PageXObject::fromPage($d, $d, 0), null),
    'drawRect' => fn($p) => $p->drawRect($rect, $black, under: null),
    'drawLine' => fn($p) => $p->drawLine(null, 10, 20, 20),
    'drawText' => function ($p) {
        $p->drawText(new Name(), 10, 10);
        return str_contains($p->text(), 'Text');
    },
    'measureText' => fn($p) => $p->measureText(new Name()) > 0,
    'drawImage' => fn($p) => $p->drawImage($p->render(dpi: 10), null, 10),
];
foreach ($calls as $name => $call) {
    $doc = Pdfium\Document::fromString($pdf);
    $page = $doc->page(0);
    $junk = [];
    $armed = true;
    try {
        $result = json_encode($call($page, $doc));
    } catch (Throwable $e) {
        $result = get_class($e) . ': ' . $e->getMessage();
    }
    echo $name, ': ', $armed ? 'not flattened, ' : '', $result, "\n";
}
?>
--EXPECT--
annotation: "Square"
addAnnotation: "Text"
removeAnnotation: 0
setRotation: 90
render: "Pdfium\\Bitmap"
stamp: null
drawRect: null
drawLine: null
drawText: true
measureText: true
drawImage: null
