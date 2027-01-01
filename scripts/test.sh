#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
export TEST_PHP_EXECUTABLE="${TEST_PHP_EXECUTABLE:-$(command -v php)}"
bindir=$(dirname "$TEST_PHP_EXECUTABLE")
phpize=phpize
php_config=php-config
if [ -x "$bindir/phpize" ] && [ -x "$bindir/php-config" ]; then
  phpize="$bindir/phpize"
  php_config="$bindir/php-config"
fi
want=$("$php_config" --extension-dir)
have=$(sed -n 's/^EXTENSION_DIR = //p' Makefile 2>/dev/null || true)
built_args=$(sed -n 's/^# configure-args: //p' Makefile 2>/dev/null || true)
if [ ! -f Makefile ] || [ config.m4 -nt Makefile ] || [ PDFIUM_VERSION -nt Makefile ] || [ "$have" != "$want" ] \
  || [ "$built_args" != "${CONFIGURE_ARGS:-}" ] \
  || { [ ! -f src/libpdfium/lib/libpdfium.so ] && [ ! -f src/libpdfium/lib/libpdfium.dylib ]; }; then
  rm -rf modules .libs src/.libs ./*.lo ./*.la ./*.dep src/*.lo src/*.dep
  "$phpize"
  # shellcheck disable=SC2086 # CONFIGURE_ARGS holds several options, such as --without-png --without-jpeg
  ./configure --with-php-config="$php_config" ${CONFIGURE_ARGS:-}
  echo "# configure-args: ${CONFIGURE_ARGS:-}" >>Makefile
fi
# Compare only the last part, the API number and build type: Homebrew's php-config and php name different parents.
have=$(sed -n 's/^EXTENSION_DIR = //p' Makefile)
need=$("$TEST_PHP_EXECUTABLE" -n -r 'echo PHP_EXTENSION_DIR;')
if [ "${have##*/}" != "${need##*/}" ]; then
  echo "$phpize builds for $have, but $TEST_PHP_EXECUTABLE needs $need" >&2
  exit 1
fi
make
[ $# -gt 0 ] || set -- tests
if ! "$TEST_PHP_EXECUTABLE" -n -r 'exit(extension_loaded("parallel") ? 0 : 1);' >/dev/null 2>&1 \
  && "$TEST_PHP_EXECUTABLE" -n -d extension=parallel -r 'exit(extension_loaded("parallel") ? 0 : 1);' >/dev/null 2>&1; then
  set -- -d extension=parallel "$@"
fi
exec "$TEST_PHP_EXECUTABLE" run-tests.php -q --show-diff -n -d extension="$PWD/modules/pdfium.so" "$@"
