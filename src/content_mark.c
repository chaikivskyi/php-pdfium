#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"
#include <limits.h>
#include <math.h>

typedef struct {
	FPDF_PAGEOBJECTMARK mark;
	const char *key;
	unsigned long index;
} mark_source;

ZEND_METHOD(Pdfium_ContentMark, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

void pdfium_content_mark_free_obj(zend_object *obj)
{
	pdfium_content_mark *m = pdfium_content_mark_from_obj(obj);

	if (m->rec) {
		pdfium_object_record_release(m->rec);
	}
	zend_object_std_dtor(obj);
}

static zend_object *mark_new(pdfium_object_record *rec, FPDF_PAGEOBJECTMARK mark)
{
	zval zv;

	object_init_ex(&zv, pdfium_ce_content_mark);
	pdfium_content_mark *m = pdfium_content_mark_from_obj(Z_OBJ(zv));

	pdfium_object_record_addref(rec);
	m->rec = rec;
	m->mark = mark;
	return Z_OBJ(zv);
}

static pdfium_content_mark *mark_enter(zval *self)
{
	pdfium_content_mark *m = pdfium_content_mark_from_obj(Z_OBJ_P(self));

	if (!m->rec) {
		pdfium_uncreated_throw(&m->std);
		return NULL;
	}
	return pdfium_object_record_enter(m->rec, "content mark", "its page object") ? m : NULL;
}

static unsigned long mark_name_get(void *source, unsigned short *buf, unsigned long bytes)
{
	unsigned long len = 0;

	return FPDFPageObjMark_GetName(((mark_source *) source)->mark, buf, bytes, &len) ? len : 0;
}

static unsigned long mark_string_get(void *source, unsigned short *buf, unsigned long bytes)
{
	mark_source *m = source;
	unsigned long len = 0;

	return FPDFPageObjMark_GetParamStringValue(m->mark, m->key, buf, bytes, &len) ? len : 0;
}

static unsigned long mark_key_get(void *source, unsigned short *buf, unsigned long bytes)
{
	mark_source *m = source;
	unsigned long len = 0;

	return FPDFPageObjMark_GetParamKey(m->mark, m->index, buf, bytes, &len) ? len : 0;
}

static size_t mark_blob_get(void *source, void *buf, size_t size)
{
	mark_source *m = source;
	unsigned long len = 0;

	return FPDFPageObjMark_GetParamBlobValue(m->mark, m->key, buf, (unsigned long) size, &len) ? len : 0;
}

static void mark_number(zval *into, FPDF_PAGEOBJECTMARK mark, const char *key)
{
	float f;
	int i;

	if (!FPDFPageObjMark_GetParamFloatValue(mark, key, &f)) {
		ZVAL_NULL(into);
		return;
	}
	// An int when the int getter agrees with the float one. (float) i rounds ints near 2^31 up to
	// 2^31, which keeps them exact; but INT_MAX is also what PDFium reads for 2147483648.0, so it
	// stays a float.
	if (FPDFPageObjMark_GetParamIntValue(mark, key, &i) && (float) i == f && i != INT_MAX) {
		ZVAL_LONG(into, i);
	} else {
		ZVAL_DOUBLE(into, f == truncf(f) ? (double) f : pdfium_points(f));
	}
}

static void mark_param_value(zval *into, zend_string *key, FPDF_PAGEOBJECTMARK mark, bool *oom)
{
	mark_source src = {.mark = mark, .key = ZSTR_VAL(key)};

	switch (FPDFPageObjMark_GetParamValueType(mark, src.key)) {
	case FPDF_OBJECT_NUMBER:
		mark_number(into, mark, src.key);
		break;
	case FPDF_OBJECT_STRING: {
		size_t used = sizeof(zend_string);
		zend_string *s = pdfium_utf16le_fetch_under_limit(mark_string_get, &src, &used, oom);

		ZVAL_STR(into, s ? s : ZSTR_EMPTY_ALLOC());
		break;
	}
	default:
		ZVAL_NULL(into);
	}
}

static void mark_params(zval *params, FPDF_PAGEOBJECTMARK mark, bool *oom)
{
	int count = FPDFPageObjMark_CountParams(mark);

	if (count <= 0) {
		ZVAL_EMPTY_ARRAY(params);
		return;
	}
	if (!pdfium_memory_fits(pdfium_array_bytes(count, false) + (size_t) count * sizeof(zend_string))) {
		*oom = true;
		return;
	}
	array_init_size(params, (uint32_t) count);
	// Allocate the table now, so the string fetches below count it against memory_limit.
	zend_hash_real_init_mixed(Z_ARRVAL_P(params));
	for (int i = 0; i < count && !*oom; i++) {
		mark_source src = {.mark = mark, .index = (unsigned long) i};
		size_t used = sizeof(zend_string);
		zend_string *key = pdfium_utf16le_fetch_under_limit(mark_key_get, &src, &used, oom);

		if (!key) {
			continue;
		}
		zval value;

		mark_param_value(&value, key, mark, oom);
		if (*oom) {
			zval_ptr_dtor(&value);
		} else {
			zend_symtable_update(Z_ARRVAL_P(params), key, &value);
		}
		zend_string_release(key);
	}
}

ZEND_METHOD(Pdfium_ContentMark, name)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_content_mark *m = mark_enter(ZEND_THIS);

	if (!m) {
		RETURN_THROWS();
	}
	mark_source src = {.mark = m->mark};

	RETVAL_EMPTY_STRING();
	pdfium_utf16le_leave_return(return_value, mark_name_get, &src, "reading the content mark's name");
}

ZEND_METHOD(Pdfium_ContentMark, params)
{
	bool oom = false;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_content_mark *m = mark_enter(ZEND_THIS);

	if (!m) {
		RETURN_THROWS();
	}
	mark_params(return_value, m->mark, &oom);
	pdfium_leave_or_throw(return_value, oom ? "reading the content mark's parameters" : NULL);
}

ZEND_METHOD(Pdfium_ContentMark, blobParam)
{
	zend_string *key;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_PATH_STR(key)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_content_mark *m = mark_enter(ZEND_THIS);

	if (!m) {
		RETURN_THROWS();
	}
	if (FPDFPageObjMark_GetParamValueType(m->mark, ZSTR_VAL(key)) != FPDF_OBJECT_STRING) {
		pdfium_leave();
		RETURN_NULL();
	}
	mark_source src = {.mark = m->mark, .key = ZSTR_VAL(key)};

	RETVAL_EMPTY_STRING();
	pdfium_bytes_leave_return(return_value, mark_blob_get, &src, "the content mark's blob", pdfium_ce_exception);
}

ZEND_METHOD(Pdfium_PageObject, marks)
{
	bool oom = false;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int count = FPDFPageObj_CountMarks(r->obj);

	if (count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
	} else if (!pdfium_memory_fits(pdfium_array_bytes(count, true) + (size_t) count * sizeof(pdfium_content_mark))) {
		oom = true;
	} else {
		array_init_size(return_value, (uint32_t) count);
		for (int i = 0; i < count; i++) {
			FPDF_PAGEOBJECTMARK mark = FPDFPageObj_GetMark(r->obj, (unsigned long) i);

			if (mark) {
				zval zv;

				ZVAL_OBJ(&zv, mark_new(r, mark));
				add_next_index_zval(return_value, &zv);
			}
		}
	}
	pdfium_leave_or_throw(return_value, oom ? "reading the content marks" : NULL);
}

ZEND_METHOD(Pdfium_PageObject, markedContentId)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int id = FPDFPageObj_GetMarkedContentID(r->obj);

	pdfium_leave();
	if (id == -1) {
		RETURN_NULL();
	}
	RETURN_LONG(id);
}
