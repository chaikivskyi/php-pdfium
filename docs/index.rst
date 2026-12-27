php-pdfium
==========

**pdfium** is a PHP extension built on Google's
`PDFium <https://pdfium.googlesource.com/pdfium/>`_, the PDF engine inside Chrome. Read, search,
render, annotate and fill in PDFs; draw text, lines, rectangles and pictures; list fonts and named
destinations; extract images; stamp, split and merge pages; put several pages on one sheet; or
start a new document.

Pages load only when you ask for them, so walking a long document does not hold every page in memory.

.. code-block:: php

   use Pdfium\Document;

   $doc = Document::fromFile('/path/file.pdf');

   foreach ($doc as $page) {
       echo $page->text();
       $page->render(dpi: 150)->savePng("/tmp/page-{$page->index()}.png");
   }

These docs cover version |release|, built against PDFium |pdfium_version|.

.. toctree::
   :maxdepth: 2

   introduction
   php_api
   behaviour
   platforms
   changelog
