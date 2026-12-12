#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_dataavail.h>
#include <fpdf_doc.h>
#include <fpdf_ext.h>
#include "zend_enum.h"
#include "zend_exceptions.h"

#define TRAILER_ENDS_INLINE 16

enum { SIZE_SLOT_WIDTH, SIZE_SLOT_HEIGHT };

static const char *const page_mode_cases[] = {
	"Unknown",
	"UseNone",
	"UseOutlines",
	"UseThumbs",
	"FullScreen",
	"UseOC",
	"UseAttachments",
};

typedef struct {
	FPDF_DOCUMENT doc;
	int index;
} label_source;

ZEND_METHOD(Pdfium_Size, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_info_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_size, "width height");
}

static unsigned long label_get(void *source, unsigned short *buf, unsigned long bytes)
{
	label_source *l = source;

	return FPDF_GetPageLabel(l->doc, l->index, buf, bytes);
}

ZEND_METHOD(Pdfium_Document, pageLabel)
{
	zend_long index;
	size_t used = 0;
	bool oom = false;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();

	label_source l = {pdfium_this_document(ZEND_THIS)->doc, (int) index};

	if (!pdfium_page_index_enter(l.doc, index, NULL)) {
		RETURN_THROWS();
	}
	unsigned long bytes = label_get(&l, NULL, 0);
	zend_string *label = pdfium_utf16le_fetch_under_limit_sized(label_get, &l, bytes, &used, &oom);
	pdfium_leave();

	if (oom) {
		zend_throw_exception(pdfium_ce_memory_exception, "The page label needs more memory than memory_limit leaves",
			0);
		RETURN_THROWS();
	}
	if (!label) {
		if (bytes >= 2) {
			RETURN_EMPTY_STRING();
		}
		RETURN_NULL();
	}
	RETURN_STR(label);
}

ZEND_METHOD(Pdfium_Document, pageSize)
{
	FPDF_DOCUMENT doc = pdfium_this_document(ZEND_THIS)->doc;
	zend_long index;
	FS_SIZEF size;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_page_index_enter(doc, index, NULL)) {
		RETURN_THROWS();
	}
	bool read = FPDF_GetPageSizeByIndexF(doc, (int) index, &size);
	pdfium_leave();

	if (!read) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read the size of page %d", (int) index);
		RETURN_THROWS();
	}
	object_init_ex(return_value, pdfium_ce_size);
	ZVAL_DOUBLE(pdfium_slot(Z_OBJ_P(return_value), SIZE_SLOT_WIDTH), pdfium_points(size.width));
	ZVAL_DOUBLE(pdfium_slot(Z_OBJ_P(return_value), SIZE_SLOT_HEIGHT), pdfium_points(size.height));
}

ZEND_METHOD(Pdfium_Document, pageMode)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	int mode = FPDFDoc_GetPageMode(pdfium_this_document(ZEND_THIS)->doc);
	pdfium_leave();

	RETURN_OBJ_COPY(
		zend_enum_get_case_cstr(pdfium_ce_page_mode, PDFIUM_CASE_NAME(page_mode_cases, mode - PAGEMODE_UNKNOWN)));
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

static bool read_from_bytes(const pdfium_doc_handle *h)
{
	return h->buffer || h->file.access.m_GetBlock;
}

static bool reads_begin(pdfium_doc_handle *h)
{
	bool earlier = h->file.read_failed;

	h->file.read_failed = false;
	return earlier;
}

static bool reads_end(pdfium_doc_handle *h, bool earlier, bool keep)
{
	bool failed = h->file.read_failed;

	h->file.read_failed = earlier || (keep && failed);
	return failed;
}

ZEND_METHOD(Pdfium_Document, trailerEnds)
{
	pdfium_doc_handle *h = pdfium_this_document(ZEND_THIS);
	FPDF_DOCUMENT doc = h->doc;
	unsigned int inline_ends[TRAILER_ENDS_INLINE];
	unsigned int *ends = inline_ends;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!read_from_bytes(h)) {
		RETURN_EMPTY_ARRAY();
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	bool earlier = reads_begin(h);
	unsigned long count = FPDF_GetTrailerEnds(doc, inline_ends, TRAILER_ENDS_INLINE);
	bool failed = reads_end(h, earlier, true);
	pdfium_leave();

	if (failed) {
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
		earlier = reads_begin(h);
		unsigned long filled = FPDF_GetTrailerEnds(doc, ends, count);
		failed = reads_end(h, earlier, true);
		pdfium_leave();

		if (failed) {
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

static int buffer_block(void *param, unsigned long position, unsigned char *buf, unsigned long size)
{
	zend_string *bytes = param;

	if (position > ZSTR_LEN(bytes) || size > ZSTR_LEN(bytes) - position) {
		return 0;
	}
	memcpy(buf, ZSTR_VAL(bytes) + position, size);
	return 1;
}

static FPDF_BOOL all_available(FX_FILEAVAIL *avail, size_t offset, size_t size)
{
	return true;
}

ZEND_METHOD(Pdfium_Document, isLinearized)
{
	pdfium_doc_handle *h = pdfium_this_document(ZEND_THIS);
	FPDF_FILEACCESS buffer_access = {0};
	FX_FILEAVAIL avail = {.version = 1, .IsDataAvail = all_available};
	FPDF_FILEACCESS *access = &h->file.access;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!read_from_bytes(h)) {
		RETURN_NULL();
	}
	if (h->buffer) {
		buffer_access.m_FileLen = ZSTR_LEN(h->buffer);
		buffer_access.m_GetBlock = buffer_block;
		buffer_access.m_Param = h->buffer;
		access = &buffer_access;
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	int linearized = PDF_LINEARIZATION_UNKNOWN;
	bool earlier = reads_begin(h);
	FPDF_AVAIL checker = FPDFAvail_Create(&avail, access);

	if (checker) {
		linearized = FPDFAvail_IsLinearized(checker);
		FPDFAvail_Destroy(checker);
	}
	bool failed = reads_end(h, earlier, false);
	pdfium_leave();

	if (failed) {
		zend_throw_exception(pdfium_ce_format_exception, pdfium_read_failed_message, 0);
		RETURN_THROWS();
	}
	if (linearized == PDF_LINEARIZED) {
		RETURN_TRUE;
	}
	if (linearized == PDF_NOT_LINEARIZED) {
		RETURN_FALSE;
	}
	RETURN_NULL();
}
