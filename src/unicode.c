#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include "unicode_tables.h"

enum { RANGE_FIRST, RANGE_LAST, RANGE_DELTA, RANGE_STEP };

static bool in_ranges(const unsigned int (*ranges)[2], size_t count, unsigned int point)
{
	size_t low = 0, high = count;

	if (point < ranges[0][RANGE_FIRST]) {
		return false;
	}
	while (low < high) {
		size_t middle = (low + high) / 2;

		if (point > ranges[middle][RANGE_LAST]) {
			low = middle + 1;
		} else {
			high = middle;
		}
	}
	return low < count && point >= ranges[low][RANGE_FIRST];
}

bool pdfium_word_point(unsigned int point)
{
	if (point < 0x80) {
		return (point >= '0' && point <= '9') || (point >= 'a' && point <= 'z') || (point >= 'A' && point <= 'Z');
	}
	return in_ranges(pdfium_word, sizeof(pdfium_word) / sizeof(*pdfium_word), point);
}

bool pdfium_mark_point(unsigned int point)
{
	return in_ranges(pdfium_mark, sizeof(pdfium_mark) / sizeof(*pdfium_mark), point);
}

unsigned short pdfium_fold_unit(unsigned short unit)
{
	if (unit < 0x80) {
		return unit >= 'A' && unit <= 'Z' ? unit + ('a' - 'A') : unit;
	}
	size_t count = sizeof(pdfium_casefold) / sizeof(*pdfium_casefold), low = 0, high = count;

	while (low < high) {
		size_t middle = (low + high) / 2;

		if (unit > pdfium_casefold[middle][RANGE_LAST]) {
			low = middle + 1;
		} else {
			high = middle;
		}
	}
	if (low == count || unit < pdfium_casefold[low][RANGE_FIRST] ||
		(unit - pdfium_casefold[low][RANGE_FIRST]) % pdfium_casefold[low][RANGE_STEP]) {
		return unit;
	}
	return (unsigned short) (unit + pdfium_casefold[low][RANGE_DELTA]);
}
