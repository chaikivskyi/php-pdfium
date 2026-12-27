#!/bin/sh
# Verifies C code style with clang-format: the expected formatting lives in
# .clang-format, generated files to skip in .clang-format-ignore.
set -eu
cd "$(dirname "$0")/.."
command -v clang-format >/dev/null 2>&1 || { echo "clang-format is not installed" >&2; exit 1; }
# git ls-files keeps build artifacts out; -r avoids reading stdin when the list is empty.
git ls-files '*.c' '*.h' | grep -v '^pdfium_arginfo\.h$' | xargs -r clang-format --dry-run --Werror
