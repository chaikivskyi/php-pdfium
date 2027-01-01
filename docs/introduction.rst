Getting started
===============

What it does
------------

- Open a PDF from a file or a string, with an optional password.
- Read the page count, metadata, permissions, file identifiers, PDF version, page labels, page
  sizes, rotation and text.
- Check file structure: whether the file is linearised for fast web view, whether its
  cross-reference table is valid, and where each trailer ends.
- Read bookmarks, link annotations and named destinations, and where they lead.
- List the scripts in the document's JavaScript name tree, without running them.
- Find text on a page: search it, read the text inside a rectangle, list the URLs written in it,
  and get every character, or whole runs of text drawn alike, with position, font and colour.
- Render pages or part of a page to PNG, JPEG or raw pixels at fractional DPI up to 2400, in colour
  or grey, on any background or transparent, and map between pixel and page coordinates.
- Decode PNG and JPEG bytes into bitmaps.
- List, extract, add, change and delete embedded files (attachments).
- List digital signatures and read their details.
- Check whether a document is tagged, and read or set its language.
- List, read, add, change and remove annotations, such as highlights, notes and links. Change and
  remove form fields as Widget annotations; you cannot add them.
- Read, fill in and update flags on form fields (text fields, checkboxes, radio buttons, combo
  and list boxes), read their styles and scripts, extract raw XFA packets, and flatten a page's
  annotations and fields into page content.
- Draw and measure text (including Unicode with a TrueType/OpenType font file and invisible OCR
  layers), and embed only the glyphs you use when saving.
- List the fonts a page's text uses.
- Draw rectangles, straight lines and pictures (bitmaps, JPEG or PNG files) on existing pages.
- Extract embedded images from pages and nested form XObjects (bounds, raw and mask-applied
  rendered bitmaps, raw stream bytes, filters and metadata).
- Edit pages: delete, add, copy in from another document, move, rotate and set their boxes (media,
  crop, bleed, trim and art).
- Stamp a page of any PDF over or under others, as a letterhead, watermark or overlay.
- Split, merge and create documents (including from images), lay out several pages on one sheet,
  and save to a file or a string (full or incremental).
- Open and save large files without holding them whole in PHP memory.

Requirements:

=======================  ==========================================================================
PHP                      8.2 to 8.6, NTS or ZTS. No FFI.
Platforms                See :doc:`platforms`.
``pdfium.font_paths``    Optional ini setting. Tells PDFium where to find fonts; see :ref:`fonts`.
``pdfium.lock_timeout``  Optional ini setting. Limits how long a thread waits for PDFium; see
                         :ref:`threads`.
=======================  ==========================================================================


Installation
------------

You need libpng and libjpeg, unless you build :ref:`without PNG or JPEG <without-codecs>`, and a
prebuilt PDFium from `pdfium-binaries <https://github.com/bblanchon/pdfium-binaries>`_ (version
|pdfium_version|). The build downloads PDFium for you.

1. Install libpng and libjpeg:

   .. code-block:: sh

      # Debian / Ubuntu
      sudo apt-get install -y libpng-dev libjpeg-dev pkg-config

      # Alpine
      apk add libpng-dev libjpeg-turbo-dev pkgconf

      # macOS (Homebrew)
      brew install libpng jpeg-turbo pkg-config

2. Build and install the extension, either with `PIE <https://github.com/php/pie>`_:

   .. code-block:: sh

      pie install chaikivskyi/php-pdfium

   or from a checkout of the `repository <https://github.com/chaikivskyi/php-pdfium>`_:

   .. code-block:: sh

      phpize
      ./configure
      make
      sudo make install

   ``configure`` downloads the PDFium build for your platform into ``src/libpdfium/`` and checks
   it against ``pdfium.sha256``.

   ``make install`` copies ``libpdfium.so`` (``libpdfium.dylib`` on macOS) next to ``pdfium.so``
   in PHP's extension directory, where the extension finds it. You can delete the build directory
   afterwards.

3. Add ``extension=pdfium`` to ``php.ini`` if it is not there yet, and check that it loads:

   .. code-block:: sh

      php --ri pdfium

To build without internet access, download ``pdfium-<platform>.tgz`` from the pdfium-binaries
release yourself. Unpack it so that ``include/``, ``lib/`` and ``VERSION`` sit side by side, and
pass its directory with ``--with-pdfium=DIR`` to ``pie install`` or ``./configure``.

.. warning::

   On Linux, ``make clean`` also deletes ``src/libpdfium/lib/libpdfium.so``. Run ``./configure``
   again to re-download it.

.. _without-codecs:

Without PNG or JPEG
~~~~~~~~~~~~~~~~~~~

If you do not need PNG or JPEG, turn off either one or both. Skip step 1 above only when you turn off
both; otherwise leave out just the library you do not need:

.. code-block:: sh

   pie install chaikivskyi/php-pdfium --without-png --without-jpeg
   ./configure --without-png --without-jpeg   # from a checkout

Everything else works the same, including :php:meth:`Page::render() <Pdfium\\Page::render>` with
:php:meth:`Bitmap::pixels() <Pdfium\\Bitmap::pixels>` and embedding JPEG files in a document. What
needs a missing library throws :php:exc:`UnsupportedException <Pdfium\\UnsupportedException>`:

- without PNG, the PNG methods of ``Bitmap``, and PNG files given to ``Document::fromImages()`` or
  ``Page::drawImage()``;
- without JPEG, the JPEG methods of ``Bitmap``.

``php --ri pdfium`` shows what a build has, and code can check ``Pdfium\PNG_SUPPORT`` and
``Pdfium\JPEG_SUPPORT``.


Usage
-----

Every class lives in the ``Pdfium`` namespace. Page numbers start at 0. Every error throws an
exception.

Open a document
~~~~~~~~~~~~~~~

.. code-block:: php

   use Pdfium\Document;

   $doc = Document::fromFile('/path/file.pdf');
   $doc = Document::fromFile('/path/secret.pdf', password: 'secret');
   $doc = Document::fromFile('/path/huge.pdf', lazy: true);   // read as needed, not loaded whole

   // From a string, for example a file from S3 or a phar archive:
   $doc = Document::fromString(file_get_contents('s3://bucket/report.pdf'));

``fromFile()`` reads through PHP streams too, so ``Document::fromFile('s3://bucket/report.pdf')``
works. Either way PHP holds the whole file in memory. Pass ``lazy: true`` for a local file to avoid
that.

Read document information
~~~~~~~~~~~~~~~~~~~~~~~~~

.. code-block:: php

   $doc->pageCount();     // 3
   count($doc);           // 3

   $doc->metadata()->title;        // 'Report', or null if the document has no title
   $doc->permissions()->copy;      // false

   $doc->bookmarks();              // Bookmark[]: the outline, each with title, destination, children
   $doc->namedDestinations();      // NamedDestination[]: the named destinations
   $doc->javaScripts();            // JavaScript[]: the named scripts, each with name and script

Work with pages
~~~~~~~~~~~~~~~

.. code-block:: php

   // One page at a time (the same as foreach ($doc->pages() ...)):
   foreach ($doc as $i => $page) {
       $page->width();      // 612.0 (points, 1/72 inch)
       $page->height();     // 792.0
       $page->rotation();   // 0, 90, 180 or 270
       $page->text();       // "Page 1 ..."
       $page->links();      // Link[]: the clickable areas, with where each one leads
       $page->fonts();      // Font[]: the fonts text on this page uses
   }

   // A single page:
   $page = $doc->page(4);   // the fifth page

Find text on a page
~~~~~~~~~~~~~~~~~~~

.. code-block:: php

   use Pdfium\Rect;

   $text = $doc->page(0)->textPage();   // reads the page's text once

   foreach ($text->search('invoice') as $match) {
       $match->text;       // 'Invoice', as written on the page
       $match->rects[0];   // a Rect to highlight, in points
   }

   $text->textIn(new Rect(left: 400, bottom: 90, right: 560, top: 110));   // '1 240.00'
   $text->chars()[0]->fontName;   // 'Helvetica'
   $text->runs()[0]->text;        // 'Invoice 2024', drawn alike on one line
   $text->webLinks()[0]->url;     // 'https://example.com'

See :ref:`text-positions` for the coordinates, how characters are counted and where runs end.

Render pages
~~~~~~~~~~~~

.. code-block:: php

   $bitmap = $doc->page(0)->render(dpi: 150);
   $thumbnail = $doc->page(0)->render(maxWidth: 400, maxHeight: 400);   // fits in 400 × 400 pixels

   $bitmap->width();    // 1240 for A4 at 150 DPI
   $bitmap->height();   // 1754

   $bitmap->savePng('/tmp/page.png');
   $bitmap->saveJpeg('/tmp/page.jpg', quality: 85);

   $png  = $bitmap->toPng();    // as a string
   $jpeg = $bitmap->toJpeg();

   // Just the total, at 300 DPI, grey on a transparent background:
   $total = new Rect(left: 400, bottom: 90, right: 560, top: 110);
   $doc->page(0)->render(dpi: 300, region: $total, transparent: true, grayscale: true)
       ->savePng('/tmp/total.png');

See :ref:`rendering` for the options, raw pixels, coordinates and limits.

Create, split, merge and save
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

.. code-block:: php

   // Pages 3, 1 and 1 again, in that order:
   $doc->extractPages([2, 0, 0])->save('/tmp/subset.pdf');

   // All pages of A, then all pages of B:
   Document::merge([$docA, $docB])->save('/tmp/all.pdf');

   // Two pages side by side on each landscape A4 sheet:
   $doc->nUp(842, 595, 2, 1)->save('/tmp/2-up.pdf');

   // A new document with one blank A4 page:
   $blank = Document::create();
   $blank->addPage(595, 842);

   // A new document with one page per image, sized at 150 DPI:
   Document::fromImages(['/tmp/scan1.jpg', '/tmp/scan2.png'], dpi: 150)->save('/tmp/scans.pdf');

   // Encrypted sources must opt in; the result is unencrypted:
   $doc->extractPages([0], removeSecurity: true);

   // As a string:
   $bytes = $doc->toString();

   // Save an encrypted document without its password:
   $doc->save('/tmp/open.pdf', removeSecurity: true);

   // Keep the original file and append the changes:
   $doc->save('/tmp/appended.pdf', incremental: true);

   // Write a PDF 1.4 header:
   $doc->save('/tmp/old.pdf', version: 14);

New documents from ``extractPages()``, ``merge()`` and ``nUp()`` keep only the pages (plus viewer
preferences for ``extractPages()`` and the first document of ``merge()``). They have no encryption,
bookmarks, original metadata or ``/AcroForm``, so ``formType()`` is ``None``. See
:ref:`pdfium-defaults`.

Edit pages
~~~~~~~~~~

.. code-block:: php

   $doc = Document::fromFile('/path/report.pdf');
   $cover = $doc->page(1);

   $doc->deletePage(0);                     // $cover->index() is now 0
   $cover->setRotation(90);
   $appendix = Document::fromFile('/path/appendix.pdf');
   $doc->insertPages($appendix);            // its pages, after the last page

   $doc->save('/tmp/edited.pdf');           // written out only here; report.pdf is not changed

A ``Page`` you hold follows its page through the edits, and throws once you delete its page. See
:ref:`page-editing`.

Stamp pages
~~~~~~~~~~~

.. code-block:: php

   use Pdfium\PageXObject;

   // Put a letterhead under every page; leave out "under" for a watermark:
   $paper = Document::fromFile('/tmp/letterhead.pdf');
   $letterhead = PageXObject::fromPage($doc, $paper, 0);
   foreach ($doc as $page) {
       $page->stamp($letterhead, under: true);
   }
   $doc->save('/tmp/letter.pdf');

See :ref:`stamping` for position, scale, rotation and rewrite limits.

Extract images
~~~~~~~~~~~~~~

.. code-block:: php

   foreach ($doc->page(0)->images() as $i => $image) {
       $image->bitmap()?->savePng("/tmp/image-$i.png");
   }

Draw text
~~~~~~~~~

.. code-block:: php

   use Pdfium\Color;

   $page = $doc->page(0);
   $label = 'Page 1 of 10';
   $x = $page->width() - 20 - $page->measureText($label, size: 9);
   $page->drawText($label, x: $x, y: 20, size: 9, color: new Color(0, 0, 0));

   // Non-Latin text needs a TrueType or OpenType font file:
   $page->drawText('Привіт', x: 72, y: 700, size: 18, fontFile: '/tmp/DejaVuSans.ttf');

   $doc->save('/tmp/numbered.pdf');

Pass ``invisible: true`` to add a searchable OCR layer over a scan. ``drawText()`` does not throw
for characters the font lacks, and rotated pages need adjusted coordinates; see :ref:`writing-text`.
Saving can refuse or alter some edited pages; see :ref:`page-write-back`.

Draw shapes and images
~~~~~~~~~~~~~~~~~~~~~~

.. code-block:: php

   use Pdfium\Color;
   use Pdfium\Rect;

   $page = $doc->page(0);
   $page->drawRect(new Rect(50, 50, 200, 120), fill: new Color(240, 240, 240));
   $page->drawLine(50, 50, 200, 50, color: new Color(0, 0, 0), width: 2);
   $page->drawImage('/tmp/logo.png', x: 60, y: 60, width: 80);

   $doc->save('/tmp/marked.pdf');

See :ref:`page-write-back` for coordinates, JPEG handling and rewrite limits.

Embedded files
~~~~~~~~~~~~~~

.. code-block:: php

   foreach ($doc->attachments() as $a) {
       $type = $a->metadata()->subtype ?? 'unknown type';
       echo $a->name(), " ($type): ", strlen($a->contents() ?? ''), " bytes\n";
   }

   // Changes this document in place; save() or toString() writes it out:
   $doc->addAttachment('data.csv', $csv, 'Raw figures');
   $doc->save('/tmp/with-data.pdf');

Adding a file can shift the others, so fetch attachments again afterwards. See :ref:`attachments`.

Signatures
~~~~~~~~~~

.. code-block:: php

   foreach ($doc->signatures() as $s) {
       if ($s->contents !== null) {
           echo $s->subFilter, ' ', $s->time, ' ', $s->reason, "\n";
       }
   }

See :ref:`signatures` for which fields the list includes.

Language and tagging
~~~~~~~~~~~~~~~~~~~~

.. code-block:: php

   if ($doc->language() === null) {
       $doc->setLanguage('en-US');
       $doc->save('/tmp/with-language.pdf');
   }
   var_dump($doc->isTagged());

``isTagged()`` reports the document's own claim. See :ref:`accessibility`.

Annotations
~~~~~~~~~~~

.. code-block:: php

   use Pdfium\Quad;

   $page = $doc->page(0);
   foreach ($page->annotations() as $a) {
       echo $a->type(), ': ', $a->stringValue('Contents') ?? '', "\n";   // Text: Check this
   }

   // Highlight a word; changes this document in place:
   $r = $page->textPage()->search('total')[0]->rects[0];
   $h = $page->addAnnotation('Highlight', $r);
   $h->addQuadPoints(new Quad(
       $r->left, $r->top, $r->right, $r->top, $r->left, $r->bottom, $r->right, $r->bottom,
   ));
   $h->setColor(255, 200, 0);
   $h->setStringValue('Contents', 'Check the total');

   $page->render();   // draws the highlight and stores its appearance, for other viewers
   $doc->save('/tmp/highlighted.pdf');

Other viewers draw an annotation from its appearance stream. ``render()`` generates one for most
types, so render the page before you save. See :ref:`annotations`.

Fill in a form
~~~~~~~~~~~~~~

.. code-block:: php

   $doc = Document::fromFile('/path/form.pdf');
   $page = $doc->page(0);

   foreach ($page->formFields() as $field) {
       echo $field->name(), ' (', $field->type()->name, '): ', $field->value(), "\n";
   }

   foreach ($page->formFields() as $field) {
       match ($field->name()) {
           'name' => $field->setValue('Jane Doe'),
           'agree' => $field->setChecked(),
           'country' => $field->select(2),
           default => null,
       };
   }

   // Turn the fields and every other annotation into page content, then write the document out:
   $page->flatten();
   $doc->save('/tmp/filled.pdf');

Filling and flattening change the loaded document, never the file it came from. See :ref:`forms`
for what PDFium does with read-only fields, scripts and long text.

Free a document
~~~~~~~~~~~~~~~

There is no ``close()``. PHP frees a document once nothing uses it. Pages keep their document
alive:

.. code-block:: php

   $page = Document::fromFile('/path/file.pdf')->page(0);
   echo $page->text();   // works: the page keeps the document open
   unset($page);         // now the document is freed

Handle errors
~~~~~~~~~~~~~

.. code-block:: php

   use Pdfium\Document;
   use Pdfium\PasswordException;
   use Pdfium\PdfiumException;

   try {
       $doc = Document::fromFile($path);
   } catch (PasswordException) {
       $doc = Document::fromFile($path, password: askForPassword());
   } catch (PdfiumException $e) {
       error_log($e->getMessage());   // "Cannot open document: not a PDF or corrupted"
       throw $e;
   }

See :ref:`exceptions` for the full list.


Development
-----------

Tests
~~~~~

Run the tests (the script builds the extension first if needed):

.. code-block:: sh

   scripts/test.sh                      # all tests
   scripts/test.sh tests/render.phpt    # one test

Or run them in Docker, with all tools installed:

.. code-block:: sh

   scripts/dev.sh scripts/test.sh
   PDFIUM_ZTS=1 scripts/dev.sh scripts/test.sh   # ZTS PHP, with the thread tests

``CONFIGURE_ARGS`` passes options to ``./configure``; the script rebuilds when they change:

.. code-block:: sh

   CONFIGURE_ARGS="--without-png --without-jpeg" scripts/test.sh
   CONFIGURE_ARGS="--without-png --without-jpeg" scripts/dev.sh scripts/test.sh   # in Docker

The thread tests need the ``parallel`` extension; ``scripts/test.sh`` loads it. To run PHP's test
runner directly, pass ``-d extension=parallel`` on ZTS PHP so the thread tests are not skipped:

.. code-block:: sh

   php run-tests.php -n -d extension=$PWD/modules/pdfium.so tests
   php run-tests.php -n -d extension=$PWD/modules/pdfium.so -d extension=parallel tests   # ZTS PHP

Generated files and CI
~~~~~~~~~~~~~~~~~~~~~~

- ``pdfium.stub.php`` defines the public API. PHP's ``build/gen_stub.php`` generates
  ``pdfium_arginfo.h`` from it.
- ``src/unicode_tables.h`` holds the case-folding, word-character and combining-mark tables for
  ``TextPage::search()`` and ``TextPage::runs()``. Do not edit it by hand; regenerate it with
  ``scripts/unicode-tables.py``, which pulls Unicode data from the Python running it and records
  ``PDFIUM_UNICODE_VERSION``.

CI builds with ``-Wall -Wextra -Wno-unused-parameter -Wno-sign-compare -Werror``, checks C
formatting with ``clang-format``, checks that ``pdfium_arginfo.h`` matches the stub, runs the
tests on every supported Linux platform and PHP version (macOS runs on demand), and runs them
again on Linux x86_64 under AddressSanitizer and UndefinedBehaviorSanitizer (PHP 8.4, NTS and ZTS)
and Valgrind (PHP 8.6, NTS). It also tests builds without PNG, without JPEG and without both. Most
Linux jobs use prebuilt images from ``ci/docker/`` published to ``ghcr.io`` by the ``CI images``
workflow.

Updating PDFium
~~~~~~~~~~~~~~~

``PDFIUM_VERSION`` and ``pdfium.sha256`` pin PDFium. Run ``scripts/update-pdfium.sh`` to update
both to the latest pdfium-binaries release (or pass a specific version as an argument).

The ``PDFium update`` workflow runs this script on the first day of each month and opens a pull
request using the ``PDFIUM_BOT_TOKEN`` secret (falling back to ``github.token`` if unset; a
fine-grained token with contents and pull request write access lets CI run on the PR).

Documentation
~~~~~~~~~~~~~

Build these docs:

.. code-block:: sh

   python3 -m venv .venv
   .venv/bin/pip install -r docs/requirements.txt
   .venv/bin/sphinx-build -W -b html docs docs/_build/html


Contributing
------------

Report bugs and send pull requests on `GitHub <https://github.com/chaikivskyi/php-pdfium>`_.
Include the output of ``php -v`` and ``php --ri pdfium``, and the PDF that causes the problem if
you can share it.


Licence
-------

The extension is MIT-licensed. PDFium is BSD-3-Clause / Apache-2.0. Its licence files ship with the
prebuilt binaries; include them if you distribute those binaries.

Thanks to the `PDFium <https://pdfium.googlesource.com/pdfium/>`_ authors,
`pdfium-binaries <https://github.com/bblanchon/pdfium-binaries>`_ for the prebuilt releases, and
`pypdfium2 <https://github.com/pypdfium2-team/pypdfium2>`_, whose docs inspired these.
