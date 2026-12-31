# php-pdfium

A native PHP extension for fast PDF work, built on Google's [PDFium](https://pdfium.googlesource.com/pdfium/).
Open, read, search, render, annotate, fill in, split and merge PDFs, with text positions; draw
text, lines, rectangles and pictures, stamp pages, extract images, list fonts and named
destinations, put several pages on one sheet or start a new document. Pages load on demand, so long
documents stay cheap.

PHP 8.2 to 8.6, NTS and ZTS, on Linux x86_64 and arm64 and macOS arm64.

**Documentation: <https://php-pdfium.readthedocs.io/>**

## Why

Pure-PHP parsers are slow and use far more memory just from running in PHP; on large PDFs they read
the whole file into memory and blow past `memory_limit`. Shelling out via `spatie/pdf-to-text`,
`spatie/pdf-to-image`, Poppler, Ghostscript or `qpdf` avoids that, but you end up spawning
processes, wiring several tools together and still lacking support for text positions, annotations,
forms, bookmarks and attachments.

With `php-pdfium`, PDFium runs inside PHP. Pass `lazy: true` and it reads pages from disk as you
need them instead of loading the whole file.

### Benchmark

2,000-page, 149 MB PDF, median of 3 runs on PHP 8.4.27 (Debian 12 x86_64, Ryzen 7 4700U,
`memory_limit=2G`). Memory is peak process RSS, including any spawned CLI binary:

| Task | `php-pdfium` (`lazy: true`) | C CLI (Poppler 22.12 / `qpdf` 11.3) | `smalot/pdfparser` 2.14 |
| :--- | :--- | :--- | :--- |
| Count pages | **1.5 ms** · 27 MB | 13.1 ms · 47 MB (`pdfinfo`) | 742 ms · 350 MB |
| Text, 1 page (page 1,000) | **15.4 ms** · 30 MB | 23.6 ms · 48 MB (`spatie/pdf-to-text`) | 762 ms · 350 MB |
| Text, all 2,000 pages | 1.72 s · 185 MB | **1.33 s** · 56 MB (`spatie/pdf-to-text`) | 3.48 s · 349 MB |
| Render 1 page (150 DPI PNG) | **115 ms** · 40 MB | 406 ms · 47 MB (`pdftoppm`) | — |
| Render 10 pages (150 DPI PNG) | **1.17 s** · 40 MB | 3.58 s · 47 MB (`pdftoppm`) | — |
| Extract 10 pages to PDF | **14.4 ms** · 32 MB | 203 ms · 47 MB (`qpdf`) | — |
| Extract 500 pages to PDF | **119 ms** · 170 MB | 367 ms · 52 MB (`qpdf`) | — |

At PHP's default `memory_limit=128M`, `smalot/pdfparser` runs out of memory even when counting
pages. Every `php-pdfium` task above works fine under 128M.

## Install

The extension reads and writes PNG and JPEG with libpng and libjpeg. Install them first:

```sh
# Debian / Ubuntu
sudo apt-get install -y libpng-dev libjpeg-dev pkg-config

# Alpine
apk add libpng-dev libjpeg-turbo-dev pkgconf

# macOS (Homebrew)
brew install libpng jpeg-turbo pkg-config
```

Then install with [PIE](https://github.com/php/pie):

```sh
pie install chaikivskyi/php-pdfium
```

If you do not need PNG or JPEG, skip that step and turn off either one or both:

```sh
pie install chaikivskyi/php-pdfium --without-png --without-jpeg
```

Text, merging, forms, `render()` with the raw `pixels()` and embedding JPEG files work without them.
The PNG and JPEG methods of `Bitmap`, and PNG files given to `fromImages()` or `drawImage()`, throw
`UnsupportedException`.

The build downloads the pinned PDFium release for your platform and checks its checksum, and the
install puts it next to the extension. Without internet access, download a
[pdfium-binaries](https://github.com/bblanchon/pdfium-binaries) release yourself, unpack it, and
pass the directory holding `include/`, `lib/` and `VERSION` as `--with-pdfium=DIR`.

Or build from source:

```sh
git clone https://github.com/chaikivskyi/php-pdfium
cd php-pdfium
phpize
./configure
make
sudo make install
```

Add `extension=pdfium` to `php.ini` if it is not there yet.

## Usage

Extract text and render every page:

```php
use Pdfium\Document;

$doc = Document::fromFile('/path/file.pdf');

foreach ($doc as $page) {
    echo $page->text();
    $page->render(dpi: 150)->savePng("/tmp/page-{$page->index()}.png");
}
```

Split and merge:

```php
$doc->extractPages([0, 1, 4])->save('/tmp/subset.pdf');
Document::merge([$docA, $docB])->save('/tmp/all.pdf');
```

Edit pages, then save; the file you opened is not changed:

```php
$doc->deletePage(0);
$doc->movePages([2], 0);
$doc->page(0)->setRotation(90);
$doc->save('/tmp/edited.pdf');
```

## Licence

MIT, see `LICENSE`. PDFium is BSD-3-Clause / Apache-2.0; its licence files come with the prebuilt
binaries and must accompany any distribution that bundles them.

## Development

Built with Claude and Gemini.
