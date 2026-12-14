#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"

typedef struct {
	pdfium_page_handle *ph;
	FPDF_PAGEOBJECT form;
} object_list;

ZEND_METHOD(Pdfium_PageObject, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

void pdfium_page_object_free_obj(zend_object *obj)
{
	pdfium_page_object *o = pdfium_page_object_from_obj(obj);

	if (o->ph) {
		pdfium_page_handle_release(o->ph);
	}
	zend_object_std_dtor(obj);
}

static pdfium_page_object *page_object_enter(zval *self)
{
	pdfium_page_object *o = pdfium_page_object_from_obj(Z_OBJ_P(self));

	return pdfium_page_handle_enter(o->ph) ? o : NULL;
}

static zend_class_entry *page_object_class(FPDF_PAGEOBJECT obj)
{
	switch (FPDFPageObj_GetType(obj)) {
	case FPDF_PAGEOBJ_TEXT:
		return pdfium_ce_text_object;
	case FPDF_PAGEOBJ_PATH:
		return pdfium_ce_path_object;
	case FPDF_PAGEOBJ_IMAGE:
		return pdfium_ce_image_object;
	case FPDF_PAGEOBJ_SHADING:
		return pdfium_ce_shading_object;
	case FPDF_PAGEOBJ_FORM:
		return pdfium_ce_form_x_object;
	default:
		return pdfium_ce_unknown_object;
	}
}

static zend_object *page_object_new(pdfium_page_handle *ph, FPDF_PAGEOBJECT obj)
{
	zval zv;

	object_init_ex(&zv, page_object_class(obj));
	pdfium_page_object *o = pdfium_page_object_from_obj(Z_OBJ(zv));
	o->ph = ph;
	o->obj = obj;
	pdfium_page_handle_addref(ph);
	return Z_OBJ(zv);
}

static bool page_list_enter(zval *self, object_list *list)
{
	list->ph = pdfium_this_page(self);
	list->form = NULL;
	return pdfium_page_handle_enter(list->ph);
}

static bool form_list_enter(zval *self, object_list *list)
{
	pdfium_page_object *o = page_object_enter(self);

	if (!o) {
		return false;
	}
	list->ph = o->ph;
	list->form = o->obj;
	return true;
}

// An upper bound on an array of count entries without its values: PHP sizes the table up to twice
// the count, with a zval per slot when packed (keys 0, 1, 2...) and a Bucket and two hash slots
// per slot otherwise.
static size_t array_bytes(int count, bool packed)
{
	size_t slots = count < HT_MIN_SIZE ? HT_MIN_SIZE : (size_t) count * 2;

	return sizeof(HashTable) + slots * (packed ? sizeof(zval) : sizeof(Bucket) + 2 * sizeof(uint32_t));
}

static FPDF_PAGEOBJECT list_get(const object_list *list, int index)
{
	return list->form ? FPDFFormObj_GetObject(list->form, (unsigned long) index)
					  : FPDFPage_GetObject(list->ph->page, index);
}

static int list_count(const object_list *list)
{
	if (!list->form) {
		int count = FPDFPage_CountObjects(list->ph->page);

		return count < 0 ? -1 : count;
	}
	int count = FPDFFormObj_CountObjects(list->form);

	return count > 0 ? count : 0;
}

static void list_count_error(const object_list *list)
{
	zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read the objects of page %d", list->ph->index);
}

static void list_count_return(const object_list *list, zval *return_value)
{
	int count = list_count(list);

	pdfium_leave();
	if (count < 0) {
		list_count_error(list);
		RETURN_THROWS();
	}
	RETURN_LONG(count);
}

static void list_objects_return(const object_list *list, zval *return_value)
{
	const char *oom = NULL;
	int count = list_count(list);

	if (count < 0) {
		pdfium_leave();
		list_count_error(list);
		RETURN_THROWS();
	}
	if (!pdfium_memory_fits(array_bytes(count, true) + (size_t) count * sizeof(pdfium_page_object))) {
		oom = "The page objects need";
	} else {
		array_init_size(return_value, (uint32_t) count);
		for (int i = 0; i < count; i++) {
			FPDF_PAGEOBJECT obj = list_get(list, i);

			if (obj) {
				zval zv;

				ZVAL_OBJ(&zv, page_object_new(list->ph, obj));
				add_index_zval(return_value, i, &zv);
			}
		}
	}
	pdfium_leave_or_throw(return_value, oom);
}

static void list_object_return(const object_list *list, zend_long index, zval *return_value)
{
	int count = list_count(list);
	bool in_range = index >= 0 && index < count;
	FPDF_PAGEOBJECT obj = in_range ? list_get(list, (int) index) : NULL;

	if (obj) {
		RETVAL_OBJ(page_object_new(list->ph, obj));
	}
	pdfium_leave();
	if (count < 0) {
		list_count_error(list);
	} else if (!in_range) {
		pdfium_index_error(1, count, "a page object index",
			list->form ? "the form XObject has no objects" : "the page has no objects");
	} else if (!obj) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read page object %d", (int) index);
	}
}

ZEND_METHOD(Pdfium_Page, objectCount)
{
	object_list list;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!page_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	list_count_return(&list, return_value);
}

ZEND_METHOD(Pdfium_Page, objects)
{
	object_list list;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!page_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	list_objects_return(&list, return_value);
}

ZEND_METHOD(Pdfium_Page, object)
{
	object_list list;
	zend_long index;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();
	if (!page_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	list_object_return(&list, index, return_value);
}

ZEND_METHOD(Pdfium_FormXObject, objectCount)
{
	object_list list;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!form_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	list_count_return(&list, return_value);
}

ZEND_METHOD(Pdfium_FormXObject, objects)
{
	object_list list;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!form_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	list_objects_return(&list, return_value);
}

ZEND_METHOD(Pdfium_FormXObject, object)
{
	object_list list;
	zend_long index;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();
	if (!form_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	list_object_return(&list, index, return_value);
}

ZEND_METHOD(Pdfium_PageObject, bounds)
{
	float left, bottom, right, top;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetBounds(o->obj, &left, &bottom, &right, &top);

	pdfium_leave();
	if (!ok) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the page object's bounds", 0);
		RETURN_THROWS();
	}
	pdfium_rect_init(return_value, left, bottom, right, top);
}

ZEND_METHOD(Pdfium_TextObject, rotatedBounds)
{
	FS_QUADPOINTSF q;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetRotatedBounds(o->obj, &q);

	pdfium_leave();
	if (!ok || !pdfium_doubles_finite((const double[]) {q.x1, q.y1, q.x2, q.y2, q.x3, q.y3, q.x4, q.y4}, 8)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the page object's rotated bounds", 0);
		RETURN_THROWS();
	}
	pdfium_quad_init(return_value, &q);
}

ZEND_METHOD(Pdfium_PageObject, matrix)
{
	FS_MATRIX m;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetMatrix(o->obj, &m);

	pdfium_leave();
	if (!ok || !pdfium_doubles_finite((const double[]) {m.a, m.b, m.c, m.d, m.e, m.f}, MATRIX_SLOTS)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the page object's matrix", 0);
		RETURN_THROWS();
	}
	pdfium_matrix_init_fs(return_value, &m);
}

typedef FPDF_BOOL (
	*color_getter)(FPDF_PAGEOBJECT obj, unsigned int *r, unsigned int *g, unsigned int *b, unsigned int *a);

static void color_return(INTERNAL_FUNCTION_PARAMETERS, color_getter get)
{
	unsigned int rgba[COLOR_SLOTS];

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	bool ok = get(o->obj, &rgba[0], &rgba[1], &rgba[2], &rgba[3]);

	pdfium_leave();
	if (!ok) {
		RETURN_NULL();
	}
	pdfium_color_init_clamped(return_value, rgba);
}

ZEND_METHOD(Pdfium_PageObject, fillColor)
{
	color_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetFillColor);
}

ZEND_METHOD(Pdfium_PageObject, strokeColor)
{
	color_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetStrokeColor);
}

typedef FPDF_BOOL (*float_getter)(FPDF_PAGEOBJECT obj, float *value);

static void float_return(INTERNAL_FUNCTION_PARAMETERS, float_getter get)
{
	float value;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	bool ok = get(o->obj, &value);

	pdfium_leave();
	RETURN_DOUBLE(ok ? pdfium_points(value) : 0.0);
}

ZEND_METHOD(Pdfium_PageObject, strokeWidth)
{
	float_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetStrokeWidth);
}

ZEND_METHOD(Pdfium_PageObject, dashPhase)
{
	float_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetDashPhase);
}

typedef int (*style_getter)(FPDF_PAGEOBJECT obj);

static void line_style_return(INTERNAL_FUNCTION_PARAMETERS, style_getter get)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	int style = get(o->obj);

	pdfium_leave();
	RETURN_LONG(style < 0 || style > 2 ? 0 : style);
}

ZEND_METHOD(Pdfium_PageObject, lineJoin)
{
	line_style_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetLineJoin);
}

ZEND_METHOD(Pdfium_PageObject, lineCap)
{
	line_style_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetLineCap);
}

ZEND_METHOD(Pdfium_PageObject, dashArray)
{
	const char *oom = NULL;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	int count = FPDFPageObj_GetDashCount(o->obj);

	if (count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
	} else if (!pdfium_memory_fits(array_bytes(count, true) + (size_t) count * sizeof(float))) {
		oom = "The dash array needs";
	} else {
		float *dashes = safe_emalloc((size_t) count, sizeof(float), 0);

		array_init_size(return_value, (uint32_t) count);
		if (FPDFPageObj_GetDashArray(o->obj, dashes, (size_t) count)) {
			for (int i = 0; i < count; i++) {
				add_next_index_double(return_value, pdfium_points(dashes[i]));
			}
		}
		efree(dashes);
	}
	pdfium_leave_or_throw(return_value, oom);
}

ZEND_METHOD(Pdfium_PageObject, hasTransparency)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_object *o = page_object_enter(ZEND_THIS);

	if (!o) {
		RETURN_THROWS();
	}
	bool has = FPDFPageObj_HasTransparency(o->obj);

	pdfium_leave();
	RETURN_BOOL(has);
}
