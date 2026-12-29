Platforms
=========

Supported
---------

CI builds and tests the extension on these platforms with PHP 8.2, 8.3, 8.4 and 8.5, NTS and ZTS.
macOS runs on demand (the ``macOS`` workflow); Linux runs on every push to ``main`` and on pull
requests.

.. list-table::
   :header-rows: 1

   * - System
     - CPU
     - PDFium build
   * - Debian 13
     - x86_64
     - ``pdfium-linux-x64.tgz``
   * - Debian 13
     - arm64
     - ``pdfium-linux-arm64.tgz``
   * - Alpine
     - x86_64
     - ``pdfium-linux-musl-x64.tgz``
   * - Alpine
     - arm64
     - ``pdfium-linux-musl-arm64.tgz``
   * - macOS 26
     - arm64
     - ``pdfium-mac-arm64.tgz``

``configure`` picks the right build automatically and checks it against ``pdfium.sha256``.

The ``pdfium.font_paths`` tests (see :ref:`fonts`) pass on Linux. They have not been run on macOS,
and PDFium's documentation notes that a platform may ignore custom font directories.


Not supported
-------------

**Windows and Intel macOS.**
   Untested. ``configure`` stops with ``unsupported platform`` followed by
   ``cannot download PDFium``. You can still download the matching PDFium build yourself and pass
   its directory to ``--with-pdfium``, at your own risk.

   The directory must contain ``include/fpdfview.h``, a ``VERSION`` file with a ``BUILD=`` line,
   and ``lib/libpdfium.so`` (``lib/libpdfium.dylib`` on macOS); otherwise ``configure`` fails with
   ``--with-pdfium=DIR must point at a pdfium-binaries tree``, ``DIR/VERSION not found``,
   ``DIR/VERSION has no BUILD=<number> line`` or ``no libpdfium.so or libpdfium.dylib in DIR/lib``.
