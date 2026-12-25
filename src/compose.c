#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include <fpdf_ppo.h>
#include "zend_exceptions.h"

ZEND_METHOD(Pdfium_PageXObject, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

void pdfium_page_xobject_free_obj(zend_object *obj)
{
	pdfium_page_xobject *x = pdfium_page_xobject_from_obj(obj);

	if (x->xobject) {
		pdfium_enter_wait();
		FPDF_CloseXObject(x->xobject);
		pdfium_leave();
	}
	if (x->h) {
		pdfium_doc_handle_release(x->h);
	}
	zend_object_std_dtor(obj);
}

ZEND_METHOD(Pdfium_PageXObject, fromPage)
{
	zval *zdoc, *zsource;
	zend_long index;
	bool remove_security = false;

	ZEND_PARSE_PARAMETERS_START(3, 4)
	Z_PARAM_OBJECT_OF_CLASS(zdoc, pdfium_ce_document)
	Z_PARAM_OBJECT_OF_CLASS(zsource, pdfium_ce_document)
	Z_PARAM_LONG(index)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(remove_security)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_doc_handle *h = pdfium_this_document(zdoc);
	pdfium_doc_handle *src = pdfium_this_document(zsource);

	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	int page_count = FPDF_GetPageCount(src->doc);

	if (index < 0 || index >= page_count) {
		pdfium_leave();
		pdfium_index_error(3, page_count, "a page index", "the source document has no pages");
		RETURN_THROWS();
	}
	if (src != h && !remove_security && pdfium_is_encrypted(src)) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_unsupported_exception,
			"The source document is encrypted and its page "
			"leaves its encryption; pass removeSecurity: true to copy it",
			0);
		RETURN_THROWS();
	}
	int page = (int) index;

	if (!pdfium_doc_write_back(src, &page, 1)) {
		pdfium_leave();
		pdfium_write_back_fail(src, src != h ? " of the source document" : "");
		RETURN_THROWS();
	}
	FPDF_XOBJECT xobject = FPDF_NewXObjectFromPage(h->doc, src->doc, page);
	bool unread = src->file.read_failed;

	if (unread && xobject) {
		FPDF_CloseXObject(xobject);
		xobject = NULL;
	}
	pdfium_leave();
	pdfium_doc_drop_holds(src, false);
	if (unread) {
		zend_throw_exception(pdfium_ce_format_exception, pdfium_read_failed_message, 0);
		RETURN_THROWS();
	}
	if (!xobject) {
		zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot copy page %d", page);
		RETURN_THROWS();
	}
	object_init_ex(return_value, pdfium_ce_page_x_object);
	pdfium_page_xobject *x = pdfium_page_xobject_from_obj(Z_OBJ_P(return_value));

	x->xobject = xobject;
	x->h = h;
	pdfium_doc_handle_addref(h);
}

static zend_object *form_object_new(const pdfium_page_xobject *x)
{
	FPDF_PAGEOBJECT form = FPDF_NewFormObjectFromXObject(x->xobject);

	if (!form) {
		pdfium_leave();
		pdfium_out_of_memory_throw("creating the form object");
		return NULL;
	}
	return pdfium_page_object_new_owned(pdfium_ce_form_x_object, x->h, form);
}

ZEND_METHOD(Pdfium_PageXObject, toFormObject)
{
	pdfium_page_xobject *x = pdfium_page_xobject_from_obj(Z_OBJ_P(ZEND_THIS));

	ZEND_PARSE_PARAMETERS_NONE();
	if (!x->xobject) {
		pdfium_uncreated_throw(Z_OBJ_P(ZEND_THIS));
		RETURN_THROWS();
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	zend_object *form = form_object_new(x);

	if (!form) {
		RETURN_THROWS();
	}
	pdfium_leave();
	RETURN_OBJ(form);
}

ZEND_METHOD(Pdfium_Page, stamp)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);
	zval *zx, *zm = NULL;
	bool under = false;
	double m[MATRIX_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 3)
	Z_PARAM_OBJECT_OF_CLASS(zx, pdfium_ce_page_x_object)
	Z_PARAM_OPTIONAL
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(zm, pdfium_ce_matrix)
	Z_PARAM_BOOL(under)
	ZEND_PARSE_PARAMETERS_END();
	if (!pdfium_page_usable(ph)) {
		RETURN_THROWS();
	}
	pdfium_page_xobject *x = pdfium_page_xobject_from_obj(Z_OBJ_P(zx));

	if (x->h != ph->h) {
		zend_argument_value_error(1, "must belong to this page's document");
		RETURN_THROWS();
	}
	if (zm && !pdfium_matrix_arg(zm, 2, m)) {
		RETURN_THROWS();
	}
	if (!pdfium_enter() || !pdfium_page_check_unreplaced(ph)) {
		RETURN_THROWS();
	}
	int count = FPDFPage_CountObjects(ph->page);

	if (count < 0) {
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read the objects of page %d", ph->index);
		RETURN_THROWS();
	}
	zend_object *form = form_object_new(x);

	if (!form) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_from_obj(form)->rec;

	if (zm) {
		FS_MATRIX matrix = pdfium_matrix_to_fs(m);

		FPDFPageObj_TransformF(r->obj, &matrix);
	}
	if (!pdfium_page_insert_record(ph, r, under ? 0 : count)) {
		OBJ_RELEASE(form);
		RETURN_THROWS();
	}
	RETURN_OBJ(form);
}
