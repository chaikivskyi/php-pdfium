--TEST--
While another thread uses PDFium for longer than pdfium.lock_timeout, a method that needs it throws BusyException and changes nothing; releasing objects waits without a limit; a thread that uses PDFium in a loop does not make others time out
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';
require __DIR__ . '/form.inc';

use Pdfium\Document;

function throws_busy(callable $op): bool
{
    try {
        $op();
    } catch (Pdfium\BusyException) {
        return true;
    }
    return false;
}

$fixture = __DIR__ . '/fixtures/text-3pages.pdf';
$bytes = file_get_contents($fixture);
$target = sys_get_temp_dir() . '/pdfium-lock-timeout-' . getmypid() . '.pdf';
$doc = Document::fromFile($fixture);
$page = $doc->page(1);
$released = $doc->page(2);
$text = $page->textPage();
$rect = new Pdfium\Rect(0, 0, 100, 100);
$bitmap = $page->render(72);
$file = $doc->addAttachment('kept', 'contents');
$pages = $doc->pages();
$fields = fields(Document::fromString(standard_form())->page(0));
$state = static fn (): string => serialize([$doc->pageCount(), $doc->language(), $doc->attachmentCount(), $file->contents(),
    array_map(static fn (int $i): array => [$doc->page($i)->text(), $doc->page($i)->rotation(), $doc->page($i)->cropBox(),
        md5($doc->page($i)->render(72)->toPng())], range(0, $doc->pageCount() - 1)), $fields['name']->value()]);
$before = $state();

$ops = [
    'fromFile' => fn () => Document::fromFile($fixture),
    'fromString' => fn () => Document::fromString($bytes),
    'fromImages' => fn () => Document::fromImages([$bitmap]),
    'create' => fn () => Document::create(),
    'merge' => fn () => Document::merge([$doc, $doc]),
    'extractPages' => fn () => $doc->extractPages([0]),
    'nUp' => fn () => $doc->nUp(100, 100, 1, 1),
    'pageCount' => fn () => $doc->pageCount(),
    'page' => fn () => $doc->page(0),
    'pageLabel' => fn () => $doc->pageLabel(0),
    'metadata' => fn () => $doc->metadata(),
    'trailerEnds' => fn () => $doc->trailerEnds(),
    'isLinearized' => fn () => $doc->isLinearized(),
    'setLanguage' => fn () => $doc->setLanguage('uk'),
    'addPage' => fn () => $doc->addPage(1, 1),
    'insertPages' => fn () => $doc->insertPages($doc),
    'insertPages, some' => fn () => $doc->insertPages($doc, [0]),
    'movePages' => fn () => $doc->movePages([0], 1),
    'deletePage' => fn () => $doc->deletePage(0),
    'addAttachment' => fn () => $doc->addAttachment('new', 'contents', 'description'),
    'attachment contents' => fn () => $file->contents(),
    'deleteAttachment' => fn () => $doc->deleteAttachment(0),
    'bookmarks' => fn () => $doc->bookmarks(),
    'namedDestinations' => fn () => $doc->namedDestinations(),
    'javaScripts' => fn () => $doc->javaScripts(),
    'signatures' => fn () => $doc->signatures(),
    'toString' => fn () => $doc->toString(),
    'save' => fn () => $doc->save($target),
    'iterator valid' => fn () => $pages->valid(),
    'iterator current' => fn () => $pages->current(),
    'render' => fn () => $page->render(72),
    'setRotation' => fn () => $page->setRotation(90),
    'setCropBox' => fn () => $page->setCropBox($rect),
    'textPage' => fn () => $page->textPage(),
    'annotations' => fn () => $page->annotations(),
    'drawText' => fn () => $page->drawText('Text', 10, 10),
    'measureText' => fn () => $page->measureText('Text'),
    'drawImage' => fn () => $page->drawImage($bitmap, 0, 0),
    'search' => fn () => $text->search('a'),
    'textIn' => fn () => $text->textIn($rect),
    'textInEach' => fn () => $text->textInEach([$rect]),
    'setValue' => fn () => $fields['name']->setValue('changed'),
];

$started = "$target.started";
$runtime = new parallel\Runtime(__DIR__ . '/threads.inc');
$future = $runtime->run(static function (string $dir, string $started): string {
    require "$dir/pdf.inc";
    $doc = Pdfium\Document::fromString(sig_pdf(str_repeat('<< /FT /Sig >> ', 6000)));
    touch($started);
    $doc->signatures();
    usleep(500000); // Freeing $doc needs PDFium again: leave it free for a while first.
    return ini_get('pdfium.lock_timeout');
}, [__DIR__, $started]);
for ($end = microtime(true) + 10; !file_exists($started) && microtime(true) < $end; usleep(1000));

ini_set('pdfium.lock_timeout', '0');
for ($end = microtime(true) + 10; !throws_busy($ops['pageCount']) && microtime(true) < $end; usleep(100));

echo 'did not throw: ', implode(', ', array_keys(array_filter($ops, static fn (callable $op): bool => !throws_busy($op)))), "\n";
echo 'file left behind: ';
var_dump(file_exists($target));

ini_set('pdfium.lock_timeout', '0.2');
$start = hrtime(true);
$threw = throws_busy($ops['pageCount']);
$waited = (hrtime(true) - $start) / 1e9;
echo 'threw after the timeout: ';
var_dump($threw && $waited >= 0.2 && !$future->done());

ini_set('pdfium.lock_timeout', '0');
echo 'bitmap: ', strlen($bitmap->toPng()) > 0 ? 'works' : 'fails', "\n";
unset($released);
echo 'released once free: ';
var_dump(!throws_busy($ops['pageCount']));
echo 'timeout in the other thread: ', $future->value(), "\n";
unlink($started);
ini_set('pdfium.lock_timeout', '-1');
echo 'unchanged: ';
var_dump($state() === $before);

$renderer = renderer_start();
ini_set('pdfium.lock_timeout', '3');
$timeouts = 0;
for ($i = 0; $i < 50; $i++) {
    $timeouts += (int) throws_busy($ops['pageCount']);
}
renderer_stop($renderer);
echo "timed out beside a rendering loop: $timeouts\n";
?>
--EXPECT--
did not throw: 
file left behind: bool(false)
threw after the timeout: bool(true)
bitmap: works
released once free: bool(true)
timeout in the other thread: -1
unchanged: bool(true)
timed out beside a rendering loop: 0
