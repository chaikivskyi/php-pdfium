PHP_ARG_WITH([pdfium],
  [for pdfium support],
  [AS_HELP_STRING([[--with-pdfium[=DIR]]], [Path to a pdfium-binaries tree (include/, lib/ and VERSION); without DIR the release in PDFIUM_VERSION is downloaded])],
  [yes])

PHP_ARG_WITH([png],
  [for PNG support in pdfium],
  [AS_HELP_STRING([--without-png], [Build pdfium without PNG support (libpng)])],
  [yes],
  [no])

PHP_ARG_WITH([jpeg],
  [for JPEG support in pdfium],
  [AS_HELP_STRING([--without-jpeg], [Build pdfium without JPEG support (libjpeg)])],
  [yes],
  [no])

if test "$PHP_PDFIUM" != "no"; then
  PHP_NEW_EXTENSION([pdfium], [pdfium.c src/document.c src/page.c src/text.c src/text_runs.c src/unicode.c src/navigation.c src/attachment.c src/javascript.c src/signature.c src/annotation.c src/image.c src/font.c src/content.c src/compose.c src/form.c src/edit.c src/bitmap.c src/png.c src/jpeg.c src/color.c src/io.c src/io_errors.c src/lazy.c src/memory.c src/output.c src/replace.c src/utf16.c src/guard.c src/info.c], [$ext_shared],, [-DZEND_ENABLE_STATIC_TSRMLS_CACHE=1])
  PHP_ADD_BUILD_DIR([$ext_builddir/src])

  pdfium_version=`cat "$ext_srcdir/PDFIUM_VERSION" 2>/dev/null | tr -d '\r\n'`
  if test -z "$pdfium_version"; then
    AC_MSG_ERROR([cannot read $ext_srcdir/PDFIUM_VERSION])
  fi

  if test "$PHP_PDFIUM" = "yes"; then
    PHP_PDFIUM="$ext_srcdir/src/libpdfium"
    have_version=`cat "$PHP_PDFIUM/PDFIUM_VERSION" 2>/dev/null | tr -d '\r\n'`
    if test "$have_version" != "$pdfium_version" || { test ! -f "$PHP_PDFIUM/lib/libpdfium.so" && test ! -f "$PHP_PDFIUM/lib/libpdfium.dylib"; }; then
      AC_MSG_NOTICE([downloading PDFium $pdfium_version])
      sh "$ext_srcdir/scripts/fetch-pdfium.sh" || AC_MSG_ERROR([cannot download PDFium (see the message above); download a pdfium-binaries release yourself and pass --with-pdfium=DIR])
    fi
  fi

  if test ! -f "$PHP_PDFIUM/include/fpdfview.h"; then
    AC_MSG_ERROR([--with-pdfium=DIR must point at a pdfium-binaries tree: DIR/include/fpdfview.h not found])
  fi

  if test ! -f "$PHP_PDFIUM/VERSION"; then
    AC_MSG_ERROR([$PHP_PDFIUM/VERSION not found; a pdfium-binaries tree has one])
  fi
  pdfium_build=`tr -d ' \t\r' < "$PHP_PDFIUM/VERSION" | sed -n 's|^BUILD=\([[1-9]][[0-9]]*\)$|\1|p' | head -n 1`
  if test -z "$pdfium_build"; then
    AC_MSG_ERROR([$PHP_PDFIUM/VERSION has no BUILD=<number> line; a pdfium-binaries tree has one])
  fi
  AC_DEFINE_UNQUOTED([PHP_PDFIUM_BUILD], [$pdfium_build], [PDFium build number])

  if test -f "$PHP_PDFIUM/lib/libpdfium.dylib"; then
    PDFIUM_LIB_NAME=libpdfium.dylib
    pdfium_rpath="-Wl,-rpath,@loader_path"
  elif test -f "$PHP_PDFIUM/lib/libpdfium.so"; then
    PDFIUM_LIB_NAME=libpdfium.so
    pdfium_rpath="-Wl,-rpath,'\$\$ORIGIN'"
  else
    AC_MSG_ERROR([no libpdfium.so or libpdfium.dylib in $PHP_PDFIUM/lib])
  fi
  PDFIUM_LIB_DIR=`cd "$PHP_PDFIUM/lib" && pwd`

  PHP_ADD_INCLUDE([$PHP_PDFIUM/include])
  PDFIUM_SHARED_LIBADD="$pdfium_rpath -L$PDFIUM_LIB_DIR -lpdfium $PDFIUM_SHARED_LIBADD"

  dnl Must come before the first PKG_CHECK_MODULES: autoconf would expand it inside that one's "if".
  PKG_PROG_PKG_CONFIG

  pdfium_png=0
  if test "$PHP_PNG" != "no"; then
    PKG_CHECK_MODULES([LIBPNG], [libpng], [],
      [if test -z "$PKG_CONFIG"; then
        AC_MSG_ERROR([pkg-config not found. Install pkg-config, or build without PNG support: --without-png])
      fi
      AC_MSG_ERROR([libpng not found. Install libpng-dev, or build without PNG support: --without-png
If it is installed, PKG_CONFIG_PATH may need the directory of its .pc file. pkg-config said:
$LIBPNG_PKG_ERRORS])])
    PHP_EVAL_INCLINE([$LIBPNG_CFLAGS])
    PHP_EVAL_LIBLINE([$LIBPNG_LIBS], [PDFIUM_SHARED_LIBADD])
    pdfium_png=1
  fi
  AC_DEFINE_UNQUOTED([PHP_PDFIUM_PNG], [$pdfium_png], [Whether PNG support is compiled in])

  pdfium_jpeg=0
  if test "$PHP_JPEG" != "no"; then
    PKG_CHECK_MODULES([LIBJPEG], [libjpeg], [],
      [if test -z "$PKG_CONFIG"; then
        AC_MSG_ERROR([pkg-config not found. Install pkg-config, or build without JPEG support: --without-jpeg])
      fi
      AC_MSG_ERROR([libjpeg not found. Install libjpeg-dev, or build without JPEG support: --without-jpeg
If it is installed, PKG_CONFIG_PATH may need the directory of its .pc file. pkg-config said:
$LIBJPEG_PKG_ERRORS])])
    PHP_EVAL_INCLINE([$LIBJPEG_CFLAGS])
    PHP_EVAL_LIBLINE([$LIBJPEG_LIBS], [PDFIUM_SHARED_LIBADD])
    pdfium_jpeg=1
  fi
  AC_DEFINE_UNQUOTED([PHP_PDFIUM_JPEG], [$pdfium_jpeg], [Whether JPEG support is compiled in])

  AC_CHECK_HEADERS([sys/xattr.h])
  AC_CHECK_FUNCS([posix_fallocate])

  PHP_SUBST([PDFIUM_SHARED_LIBADD])
  PHP_SUBST([PDFIUM_LIB_DIR])
  PHP_SUBST([PDFIUM_LIB_NAME])
  PHP_ADD_MAKEFILE_FRAGMENT
fi
