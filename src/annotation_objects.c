#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_annot.h>
#include "zend_exceptions.h"

#define DIGEST_ROOM 65536

static zend_ulong appearance_digest(const pdfium_annotation *a)
{
	unsigned long room = DIGEST_ROOM;
	FPDF_WCHAR *units = malloc(room);
	unsigned long bytes = FPDFAnnot_GetAP(a->annot, FPDF_ANNOT_APPEARANCEMODE_NORMAL, units, units ? room : 0);

	if (units && bytes > room) {
		free(units);
		if ((units = malloc(bytes))) {
			FPDFAnnot_GetAP(a->annot, FPDF_ANNOT_APPEARANCEMODE_NORMAL, units, bytes);
		}
	}
	zend_ulong digest = units ? zend_hash_func((const char *) units, bytes) : bytes;

	free(units);
	return digest;
}

static bool has_value(const pdfium_annotation *a)
{
	return FPDFAnnot_HasKey(a->annot, "V") || FPDFAnnot_HasKey(a->annot, "Parent");
}

static void objects_track(pdfium_annotation *a)
{
	pdfium_doc_handle *h = a->ph->h;

	if (a->parsed || !FPDFAnnot_HasKey(a->annot, "AP")) {
		return;
	}
	a->parsed = true;
	a->had_value = has_value(a);
	a->digest = appearance_digest(a);
	a->next = h->parsed_annotations;
	if (a->next) {
		a->next->prev = a;
	}
	h->parsed_annotations = a;
}

void pdfium_annotation_objects_untrack(pdfium_annotation *a)
{
	if (!a->parsed) {
		return;
	}
	if (a->prev) {
		a->prev->next = a->next;
	} else {
		a->ph->h->parsed_annotations = a->next;
	}
	if (a->next) {
		a->next->prev = a->prev;
	}
}

void pdfium_annotation_appearance_changed(pdfium_annotation *a)
{
	pdfium_annotation *x = a->ph->h->parsed_annotations;

	if (!x) {
		return;
	}
	int index = FPDFPage_GetAnnotIndex(a->ph->page, a->annot);
	FS_RECTF rect = {0};

	FPDFAnnot_GetRect(a->annot, &rect);
	for (; x; x = x->next) {
		FS_RECTF other = {0};

		if (!x->stale && FPDFAnnot_GetRect(x->annot, &other) && !memcmp(&other, &rect, sizeof(rect)) &&
			FPDFPage_GetAnnotIndex(a->ph->page, x->annot) == index) {
			x->stale = true;
		}
	}
}

bool pdfium_annotation_appearance_replaced(pdfium_annotation *a, FPDF_WIDESTRING stream)
{
	static const FPDF_WCHAR marker[] = {'q', ' ', 'Q', ' ', 'n', 0};
	pdfium_annotation *x = a->ph->h->parsed_annotations;

	if (!x) {
		return true;
	}
	zend_ulong digest = appearance_digest(a);
	bool marked = false, distinct = false;

	for (; x; x = x->next) {
		if (x->stale || x->digest != digest) {
			continue;
		}
		if (!marked) {
			marked = FPDFAnnot_SetAP(a->annot, FPDF_ANNOT_APPEARANCEMODE_NORMAL, marker);
			distinct = marked && appearance_digest(a) != digest;
		}
		x->stale = !distinct || appearance_digest(x) != digest;
	}
	return !marked || FPDFAnnot_SetAP(a->annot, FPDF_ANNOT_APPEARANCEMODE_NORMAL, stream);
}

void pdfium_annotation_value_changed(pdfium_doc_handle *h)
{
	for (pdfium_annotation *x = h->parsed_annotations; x; x = x->next) {
		x->stale = x->stale || x->had_value || has_value(x);
	}
}

ZEND_METHOD(Pdfium_Annotation, supportsObjects)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_annotation *a = pdfium_annotation_enter(Z_OBJ_P(ZEND_THIS));

	if (!a) {
		RETURN_THROWS();
	}
	bool supported = FPDFAnnot_IsObjectSupportedSubtype(FPDFAnnot_GetSubtype(a->annot));

	pdfium_leave();
	RETURN_BOOL(supported);
}

static int objects_parse(pdfium_annotation *a)
{
	int count = FPDFAnnot_GetObjectCount(a->annot);

	objects_track(a);
	return count;
}

pdfium_annotation *pdfium_annotation_objects_enter(zval *self)
{
	pdfium_annotation *a = pdfium_annotation_enter(Z_OBJ_P(self));

	if (a) {
		objects_parse(a);
	}
	return a;
}

static bool rewrite_keeps(const pdfium_annotation *a, FPDF_PAGEOBJECT obj)
{
	const char *lost = pdfium_object_lost_on_rewrite(a->ph->h->doc, a->ph->page, obj);

	if (!lost) {
		return true;
	}
	pdfium_leave();
	zend_throw_exception_ex(pdfium_ce_unsupported_exception, 0,
		"Cannot write the annotation's appearance: PDFium would drop its %s", lost);
	return false;
}

static pdfium_annotation *objects_edit_check(zval *self)
{
	pdfium_annotation *a = pdfium_annotation_enter(Z_OBJ_P(self));

	if (!a) {
		return NULL;
	}
	FPDF_ANNOTATION_SUBTYPE subtype = FPDFAnnot_GetSubtype(a->annot);

	if (!FPDFAnnot_IsObjectSupportedSubtype(subtype)) {
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_unsupported_exception, 0,
			"PDFium cannot edit the objects of a %s annotation; it can for Stamp and Ink",
			pdfium_annotation_type_name(subtype));
		return NULL;
	}
	if (a->stale || (a->parsed && appearance_digest(a) != a->digest)) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception,
			"The annotation's appearance changed since its objects were read: get the annotation again", 0);
		return NULL;
	}
	return a;
}

static bool objects_rewrite_check(const pdfium_annotation *a, int count)
{
	for (int i = 0; i < count; i++) {
		if (!rewrite_keeps(a, FPDFAnnot_GetObject(a->annot, i))) {
			return false;
		}
	}
	return true;
}

static bool objects_edit_done(pdfium_annotation *a, bool done, const char *refusal)
{
	if (done) {
		pdfium_annotation_appearance_changed(a);
		a->stale = false;
		a->digest = appearance_digest(a);
	}
	pdfium_leave();
	if (!done) {
		zend_throw_exception(pdfium_ce_exception, refusal, 0);
	}
	return done;
}

static bool objects_colors_to_rgb(pdfium_annotation *a)
{
	int count = FPDFAnnot_GetObjectCount(a->annot);

	for (int i = 0; i < count; i++) {
		if (!pdfium_object_colors_to_rgb(FPDFAnnot_GetObject(a->annot, i))) {
			return false;
		}
	}
	return true;
}

ZEND_METHOD(Pdfium_Annotation, appendObject)
{
	zval *zo;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zo, pdfium_ce_page_object)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_annotation *a = objects_edit_check(ZEND_THIS);

	if (!a) {
		RETURN_THROWS();
	}
	pdfium_doc_handle *h = a->ph->h;
	pdfium_object_record *r = pdfium_page_object_insertable(zo, h, "must belong to this annotation's document");

	if (!r) {
		RETURN_THROWS();
	}
	int count = objects_parse(a);

	if (!objects_rewrite_check(a, count) || !rewrite_keeps(a, r->obj)) {
		RETURN_THROWS();
	}
	if (!r->tracked && !pdfium_table_reserve(&h->objects, 1)) {
		pdfium_leave();
		pdfium_memory_throw("appending the page object");
		RETURN_THROWS();
	}
	bool done =
		objects_colors_to_rgb(a) && pdfium_object_colors_to_rgb(r->obj) && FPDFAnnot_AppendObject(a->annot, r->obj);

	objects_track(a);
	if (!objects_edit_done(a, done, "Cannot append the page object")) {
		RETURN_THROWS();
	}
	pdfium_object_record_attach_annotation(r, a);
}

ZEND_METHOD(Pdfium_Annotation, updateObject)
{
	zval *zo;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zo, pdfium_ce_page_object)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_annotation *a = objects_edit_check(ZEND_THIS);

	if (!a) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_of_annotation(zo, a);

	if (!r) {
		RETURN_THROWS();
	}
	int count = objects_parse(a);

	if (!objects_rewrite_check(a, count)) {
		RETURN_THROWS();
	}
	bool done = objects_colors_to_rgb(a) && FPDFAnnot_UpdateObject(a->annot, r->obj);

	if (!objects_edit_done(a, done, "Cannot update the page object")) {
		RETURN_THROWS();
	}
}

ZEND_METHOD(Pdfium_Annotation, removeObject)
{
	zend_long index;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_annotation *a = objects_edit_check(ZEND_THIS);

	if (!a) {
		RETURN_THROWS();
	}
	int count = FPDFAnnot_HasKey(a->annot, "AP") ? objects_parse(a) : 0;

	if (index < 0 || index >= count) {
		pdfium_leave();
		pdfium_index_error(1, count, "a page object index", "the annotation has no objects");
		RETURN_THROWS();
	}
	if (!objects_rewrite_check(a, count)) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_object_record_find(a->ph->h, FPDFAnnot_GetObject(a->annot, (int) index));
	bool done = objects_colors_to_rgb(a) && FPDFAnnot_RemoveObject(a->annot, (int) index);

	if (!objects_edit_done(a, done, "Cannot remove the page object")) {
		RETURN_THROWS();
	}
	if (r) {
		pdfium_object_record_forget(r);
	}
}
