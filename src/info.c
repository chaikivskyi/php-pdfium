#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include "zend_exceptions.h"

#define TRAILER_ENDS_INLINE 16

bool pdfium_info_slots_match(void)
{
	return true;
}

ZEND_METHOD(Pdfium_Document, effectivePermissions)
{
	FPDF_DOCUMENT doc = pdfium_this_document(ZEND_THIS)->doc;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	unsigned long perms = FPDF_GetDocPermissions(doc);
	bool r2 = FPDF_GetSecurityHandlerRevision(doc) == 2;
	pdfium_leave();

	pdfium_permissions_init(return_value, perms, r2);
}

ZEND_METHOD(Pdfium_Document, version)
{
	int version = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	bool known = FPDF_GetFileVersion(pdfium_this_document(ZEND_THIS)->doc, &version);
	pdfium_leave();

	if (!known) {
		RETURN_NULL();
	}
	RETURN_LONG(version);
}

ZEND_METHOD(Pdfium_Document, hasValidCrossReferenceTable)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	bool valid = FPDF_DocumentHasValidCrossReferenceTable(pdfium_this_document(ZEND_THIS)->doc);
	pdfium_leave();
	RETURN_BOOL(valid);
}

static bool read_from_bytes(FPDF_DOCUMENT doc)
{
	int version;

	return FPDF_GetFileVersion(doc, &version);
}

ZEND_METHOD(Pdfium_Document, trailerEnds)
{
	pdfium_doc_handle *h = pdfium_this_document(ZEND_THIS);
	FPDF_DOCUMENT doc = h->doc;
	unsigned int inline_ends[TRAILER_ENDS_INLINE];
	unsigned int *ends = inline_ends;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	unsigned long count = read_from_bytes(doc) ? FPDF_GetTrailerEnds(doc, inline_ends, TRAILER_ENDS_INLINE) : 0;
	pdfium_leave();

	if (h->file.read_failed) {
		zend_throw_exception(pdfium_ce_format_exception, pdfium_read_failed_message, 0);
		RETURN_THROWS();
	}
	if (count > TRAILER_ENDS_INLINE) {
		if (!pdfium_fits_or_throw(count * (sizeof(unsigned int) + sizeof(zval)), "The trailer ends need")) {
			RETURN_THROWS();
		}
		ends = safe_emalloc(count, sizeof(unsigned int), 0);
		if (!pdfium_enter()) {
			efree(ends);
			RETURN_THROWS();
		}
		unsigned long filled = FPDF_GetTrailerEnds(doc, ends, count);
		pdfium_leave();

		if (h->file.read_failed) {
			efree(ends);
			zend_throw_exception(pdfium_ce_format_exception, pdfium_read_failed_message, 0);
			RETURN_THROWS();
		}
		if (filled > count) {
			efree(ends);
			zend_throw_exception(pdfium_ce_exception, "PDFium reported more trailer ends than it first counted", 0);
			RETURN_THROWS();
		}
		count = filled;
	}
	array_init_size(return_value, count);
	for (unsigned long i = 0; i < count; i++) {
		add_next_index_long(return_value, ends[i]);
	}
	if (ends != inline_ends) {
		efree(ends);
	}
}
