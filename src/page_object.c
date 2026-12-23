#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"
#include "zend_enum.h"
#include <limits.h>
#include <math.h>

enum { MARK_NAME, MARK_PARAMS };

typedef struct {
	pdfium_doc_handle *h;
	pdfium_page_handle *ph;
	pdfium_object_record *form;
} object_list;

typedef struct {
	FPDF_PAGEOBJECTMARK mark;
	const char *key;
	unsigned long index;
} mark_source;

ZEND_METHOD(Pdfium_PageObject, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

ZEND_METHOD(Pdfium_ContentMark, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_page_object_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_content_mark, "name params");
}

void pdfium_page_object_free_obj(zend_object *obj)
{
	pdfium_page_object *o = pdfium_page_object_from_obj(obj);

	if (o->rec) {
		pdfium_object_record_release(o->rec);
	}
	zend_object_std_dtor(obj);
}

static pdfium_object_record *page_object_record(zval *zv)
{
	pdfium_object_record *r = pdfium_page_object_from_obj(Z_OBJ_P(zv))->rec;

	if (!r) {
		zend_throw_error(NULL, "%s cannot be created outside the extension", ZSTR_VAL(Z_OBJCE_P(zv)->name));
		return NULL;
	}
	if (pdfium_object_record_freed(r)) {
		zend_throw_exception(pdfium_ce_exception, "The page object is gone: PDFium freed it when inserting it failed",
			0);
		return NULL;
	}
	return r;
}

bool pdfium_object_record_enter(pdfium_object_record *r, const char *noun, const char *owner)
{
	if (pdfium_object_record_freed(r)) {
		zend_throw_exception_ex(pdfium_ce_exception, 0, "The %s is gone: PDFium freed %s when inserting it failed",
			noun, owner);
		return false;
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);

	if (!ph) {
		return pdfium_enter();
	}
	if (!pdfium_page_handle_enter(ph)) {
		return false;
	}
	if (ph->replaced_by) {
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_exception, 0, "The %s is gone: its page was %s; list the objects again", noun,
			ph->replaced_by);
		return false;
	}
	return true;
}

pdfium_object_record *pdfium_page_object_enter(zval *self)
{
	pdfium_object_record *r = pdfium_page_object_from_obj(Z_OBJ_P(self))->rec;

	if (!r) {
		zend_throw_error(NULL, "%s cannot be created outside the extension", ZSTR_VAL(Z_OBJCE_P(self)->name));
		return NULL;
	}
	return pdfium_object_record_enter(r, "page object", "it") ? r : NULL;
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

zend_object *pdfium_page_object_new_record(zend_class_entry *ce, pdfium_object_record *rec)
{
	zval zv;

	object_init_ex(&zv, ce);
	pdfium_page_object_from_obj(Z_OBJ(zv))->rec = rec;
	return Z_OBJ(zv);
}

static zend_object *page_object_new(const object_list *list, FPDF_PAGEOBJECT obj)
{
	return pdfium_page_object_new_record(page_object_class(obj),
		pdfium_object_record_get(list->h, obj, list->ph, list->form));
}

zend_object *pdfium_page_object_new_standalone(zend_class_entry *ce, FPDF_PAGEOBJECT obj)
{
	zval zv;

	object_init_ex(&zv, ce);
	pdfium_page_object_from_obj(Z_OBJ(zv))->rec = pdfium_object_record_create_standalone(obj);
	return Z_OBJ(zv);
}

zend_object *pdfium_page_object_new_owned(zend_class_entry *ce, pdfium_doc_handle *h, FPDF_PAGEOBJECT obj)
{
	zval zv;

	object_init_ex(&zv, ce);
	pdfium_page_object_from_obj(Z_OBJ(zv))->rec = pdfium_object_record_create_owned(h, obj);
	return Z_OBJ(zv);
}

static bool page_list_enter(zval *self, object_list *list)
{
	list->ph = pdfium_this_page(self);
	list->h = list->ph->h;
	list->form = NULL;
	if (!pdfium_page_handle_enter(list->ph)) {
		return false;
	}
	return pdfium_page_check_unreplaced(list->ph);
}

static bool form_list_enter(zval *self, object_list *list)
{
	pdfium_object_record *r = pdfium_page_object_enter(self);

	if (!r) {
		return false;
	}
	list->h = r->h;
	list->ph = pdfium_object_record_page(r);
	list->form = r;
	return true;
}

static size_t array_bytes(int count, bool packed)
{
	size_t slots = count < HT_MIN_SIZE ? HT_MIN_SIZE : (size_t) count * 2;

	return sizeof(HashTable) + slots * (packed ? sizeof(zval) : sizeof(Bucket) + 2 * sizeof(uint32_t));
}

bool pdfium_packed_array_bytes(int count, size_t *out)
{
	if (count < 0 || (size_t) count > (SIZE_MAX - sizeof(HashTable)) / (2 * sizeof(zval))) {
		return false;
	}
	*out = array_bytes(count, true);
	return true;
}

// Upper bound: PHP keeps the old table while filling the doubled one.
size_t pdfium_object_records_bytes(pdfium_doc_handle *h, int count)
{
	size_t entries = (size_t) zend_hash_num_elements(&h->objects) + (size_t) count;

	return (size_t) count * sizeof(pdfium_object_record) + entries * 3 * (sizeof(Bucket) + 2 * sizeof(uint32_t));
}

static size_t records_bytes(const object_list *list, int count)
{
	return pdfium_object_records_bytes(list->h, count);
}

static FPDF_PAGEOBJECT list_get(const object_list *list, int index)
{
	return list->form ? FPDFFormObj_GetObject(list->form->obj, (unsigned long) index)
					  : FPDFPage_GetObject(list->ph->page, index);
}

static int list_count(const object_list *list)
{
	if (!list->form) {
		int count = FPDFPage_CountObjects(list->ph->page);

		return count < 0 ? -1 : count;
	}
	int count = FPDFFormObj_CountObjects(list->form->obj);

	return count > 0 ? count : 0;
}

static void list_count_error(const object_list *list)
{
	ZEND_ASSERT(!list->form);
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
	if (!pdfium_memory_fits(
			array_bytes(count, true) + (size_t) count * sizeof(pdfium_page_object) + records_bytes(list, count))) {
		oom = "reading the page objects";
	} else {
		array_init_size(return_value, (uint32_t) count);
		for (int i = 0; i < count; i++) {
			FPDF_PAGEOBJECT obj = list_get(list, i);

			if (obj) {
				zval zv;

				ZVAL_OBJ(&zv, page_object_new(list, obj));
				add_index_zval(return_value, i, &zv);
			}
		}
	}
	pdfium_leave_or_throw(return_value, oom);
}

static FPDF_PAGEOBJECT list_pick(const object_list *list, zend_long index, int *count)
{
	*count = list_count(list);
	return index >= 0 && index < *count ? list_get(list, (int) index) : NULL;
}

static void list_pick_error(const object_list *list, zend_long index, int count)
{
	if (count < 0) {
		list_count_error(list);
	} else if (index < 0 || index >= count) {
		pdfium_index_error(1, count, "a page object index",
			list->form ? "the form XObject has no objects" : "the page has no objects");
	} else {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read page object %d", (int) index);
	}
}

static bool object_fits(const object_list *list)
{
	return pdfium_memory_fits(sizeof(pdfium_page_object) + records_bytes(list, 1));
}

static void list_object_return(const object_list *list, zend_long index, zval *return_value)
{
	int count;
	FPDF_PAGEOBJECT obj = list_pick(list, index, &count);
	bool fits = obj && object_fits(list);

	if (fits) {
		RETVAL_OBJ(page_object_new(list, obj));
	}
	pdfium_leave_or_throw(return_value, obj && !fits ? "reading the page object" : NULL);
	if (!obj) {
		list_pick_error(list, index, count);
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
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetBounds(r->obj, &left, &bottom, &right, &top);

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
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetRotatedBounds(r->obj, &q);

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
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetMatrix(r->obj, &m);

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
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = get(r->obj, &rgba[0], &rgba[1], &rgba[2], &rgba[3]);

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

typedef FPDF_BITMAP (*pattern_getter)(FPDF_DOCUMENT doc, FPDF_PAGEOBJECT obj);

static void pattern_return(INTERNAL_FUNCTION_PARAMETERS, pattern_getter get, const char *what)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	if (!r->h) {
		pdfium_leave();
		RETURN_NULL();
	}
	FPDF_BITMAP bmp = get(r->h->doc, r->obj);

	if (!bmp) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_bitmap_from_fpdf(return_value, bmp, what);
}

ZEND_METHOD(Pdfium_PageObject, fillPattern)
{
	pattern_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetRenderedFillPattern, "the fill pattern");
}

ZEND_METHOD(Pdfium_PageObject, strokePattern)
{
	pattern_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetRenderedStrokePattern, "the stroke pattern");
}

static void form_edit_throw(void)
{
	zend_throw_exception(pdfium_ce_unsupported_exception, "PDFium cannot save edits inside a form XObject", 0);
}

pdfium_object_record *pdfium_page_object_enter_edit(zval *self)
{
	pdfium_object_record *r = pdfium_page_object_enter(self);

	if (r && r->parent) {
		pdfium_leave();
		form_edit_throw();
		return NULL;
	}
	if (r && r->ph && pdfium_page_edit_refused(r->ph)) {
		pdfium_leave();
		pdfium_page_edit_refused_throw(r->ph);
		return NULL;
	}
	return r;
}

void pdfium_page_object_edit_done(pdfium_object_record *r, bool ok, const char *what)
{
	pdfium_leave();
	if (!ok) {
		zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot set the page object's %s", what);
		return;
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);

	if (ph) {
		pdfium_page_mark_dirty(ph);
	}
}

typedef FPDF_BOOL (*color_setter)(FPDF_PAGEOBJECT obj, unsigned int r, unsigned int g, unsigned int b, unsigned int a);

static void color_set(INTERNAL_FUNCTION_PARAMETERS, color_getter get, color_setter set, const char *what)
{
	zval *zc;
	unsigned char rgba[COLOR_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zc, pdfium_ce_color)
	ZEND_PARSE_PARAMETERS_END();

	const char *fault = pdfium_color_fault(zc, rgba);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	unsigned int old[COLOR_SLOTS];

	// Setting a colour on an object without one would add a colour state whose alpha fades images.
	if (!get(r->obj, &old[0], &old[1], &old[2], &old[3])) {
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_unsupported_exception, 0, "The page object has no %s", what);
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, set(r->obj, rgba[0], rgba[1], rgba[2], rgba[3]), what);
}

ZEND_METHOD(Pdfium_PageObject, setFillColor)
{
	color_set(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetFillColor, FPDFPageObj_SetFillColor, "fill colour");
}

ZEND_METHOD(Pdfium_PageObject, setStrokeColor)
{
	color_set(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPageObj_GetStrokeColor, FPDFPageObj_SetStrokeColor,
		"stroke colour");
}

// PDFium's CFX_Matrix::Concat works in floats: every product and partial sum must fit, since an
// overflowed term can cancel out (inf - inf is NaN) while the result looks in range.
static bool concat_fits_float(const double *cur, const double *next)
{
	static const int rows[3][2] = {{MATRIX_A, MATRIX_B}, {MATRIX_C, MATRIX_D}, {MATRIX_E, MATRIX_F}};

	for (int r = 0; r < 3; r++) {
		double x = cur[rows[r][0]], y = cur[rows[r][1]];

		for (int col = 0; col < 2; col++) {
			double first = x * next[rows[0][col]], second = y * next[rows[1][col]], sum = first + second;
			double total = r == 2 ? sum + next[rows[2][col]] : sum;

			if (!pdfium_fits_float(first) || !pdfium_fits_float(second) || !pdfium_fits_float(sum) ||
				!pdfium_fits_float(total)) {
				return false;
			}
		}
	}
	return true;
}

static void matrix_set(INTERNAL_FUNCTION_PARAMETERS, bool compose)
{
	zval *zm;
	double m[MATRIX_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zm, pdfium_ce_matrix)
	ZEND_PARSE_PARAMETERS_END();

	const char *fault = pdfium_matrix_fault(zm, m);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	if (!pdfium_matrix_fits_float(m)) {
		zend_argument_value_error(1, "must fit in single-precision floats");
		RETURN_THROWS();
	}
	FS_MATRIX fm = {(float) m[MATRIX_A], (float) m[MATRIX_B], (float) m[MATRIX_C], (float) m[MATRIX_D],
		(float) m[MATRIX_E], (float) m[MATRIX_F]};
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	if (compose) {
		FS_MATRIX cur;

		if (FPDFPageObj_GetMatrix(r->obj, &cur)) {
			double now[MATRIX_SLOTS] = {cur.a, cur.b, cur.c, cur.d, cur.e, cur.f};

			if (!concat_fits_float(now, m)) {
				pdfium_leave();
				zend_argument_value_error(1, "must keep the object's matrix within single-precision floats");
				RETURN_THROWS();
			}
		}
	}
	pdfium_page_object_edit_done(r, compose ? FPDFPageObj_TransformF(r->obj, &fm) : FPDFPageObj_SetMatrix(r->obj, &fm),
		"matrix");
}

ZEND_METHOD(Pdfium_PageObject, setMatrix)
{
	matrix_set(INTERNAL_FUNCTION_PARAM_PASSTHRU, false);
}

ZEND_METHOD(Pdfium_PageObject, transform)
{
	matrix_set(INTERNAL_FUNCTION_PARAM_PASSTHRU, true);
}

ZEND_METHOD(Pdfium_PageObject, setStrokeWidth)
{
	double width;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_DOUBLE(width)
	ZEND_PARSE_PARAMETERS_END();
	if (!zend_finite(width) || width < 0) {
		zend_argument_value_error(1, "must be finite and not negative");
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFPageObj_SetStrokeWidth(r->obj, pdfium_float_side(width) + 0.0f),
		"stroke width");
}

typedef struct {
	int (*get)(FPDF_PAGEOBJECT obj);
	FPDF_BOOL (*set)(FPDF_PAGEOBJECT obj, int style);
	zend_class_entry **ce;
	const char *const *cases;
	size_t count;
	const char *what;
} line_style_kind;

static const char *const line_join_cases[] = {"Miter", "Round", "Bevel"};
static const char *const line_cap_cases[] = {"Butt", "Round", "ProjectingSquare"};

static const line_style_kind line_join_kind = {
	.get = FPDFPageObj_GetLineJoin,
	.set = FPDFPageObj_SetLineJoin,
	.ce = &pdfium_ce_line_join,
	.cases = line_join_cases,
	.count = sizeof(line_join_cases) / sizeof(line_join_cases[0]),
	.what = "line join",
};
static const line_style_kind line_cap_kind = {
	.get = FPDFPageObj_GetLineCap,
	.set = FPDFPageObj_SetLineCap,
	.ce = &pdfium_ce_line_cap,
	.cases = line_cap_cases,
	.count = sizeof(line_cap_cases) / sizeof(line_cap_cases[0]),
	.what = "line cap",
};

static void line_style_set(INTERNAL_FUNCTION_PARAMETERS, const line_style_kind *kind)
{
	zend_object *style_obj;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJ_OF_CLASS(style_obj, *kind->ce)
	ZEND_PARSE_PARAMETERS_END();

	int style = pdfium_case_index(kind->cases, kind->count, Z_STR_P(zend_enum_fetch_case_name(style_obj)));
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, kind->set(r->obj, style), kind->what);
}

ZEND_METHOD(Pdfium_PageObject, setLineJoin)
{
	line_style_set(INTERNAL_FUNCTION_PARAM_PASSTHRU, &line_join_kind);
}

ZEND_METHOD(Pdfium_PageObject, setLineCap)
{
	line_style_set(INTERNAL_FUNCTION_PARAM_PASSTHRU, &line_cap_kind);
}

static bool dash_lengths(HashTable *ht, float *dashes)
{
	zval *zv;
	size_t n = 0;
	bool any = false;

	ZEND_HASH_FOREACH_VAL(ht, zv)
	{
		double d;

		ZVAL_DEREF(zv);
		if (Z_TYPE_P(zv) == IS_LONG) {
			d = (double) Z_LVAL_P(zv);
		} else if (Z_TYPE_P(zv) == IS_DOUBLE) {
			d = Z_DVAL_P(zv);
		} else {
			zend_argument_type_error(1, "must contain only int or float, %s given", zend_zval_type_name(zv));
			return false;
		}
		if (!zend_finite(d) || d < 0) {
			zend_argument_value_error(1, "must contain only lengths that are finite and not negative");
			return false;
		}
		dashes[n] = pdfium_float_side(d) + 0.0f;
		any = any || dashes[n] > 0;
		n++;
	}
	ZEND_HASH_FOREACH_END();
	if (n > 0 && !any) {
		zend_argument_value_error(1, "must contain at least one length above 0");
		return false;
	}
	return true;
}

ZEND_METHOD(Pdfium_PageObject, setDashPattern)
{
	HashTable *ht;
	double phase = 0.0;

	ZEND_PARSE_PARAMETERS_START(1, 2)
	Z_PARAM_ARRAY_HT(ht)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(phase)
	ZEND_PARSE_PARAMETERS_END();

	size_t count = zend_hash_num_elements(ht);
	float *dashes = NULL;

	if (!zend_finite(phase)) {
		zend_argument_value_error(2, "must be finite");
		RETURN_THROWS();
	}
	if (count > 0) {
		if (!pdfium_memory_fits(count * sizeof(float))) {
			pdfium_memory_throw("setting the dash pattern");
			RETURN_THROWS();
		}
		dashes = safe_emalloc(count, sizeof(float), 0);
		if (!dash_lengths(ht, dashes)) {
			efree(dashes);
			RETURN_THROWS();
		}
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		efree(dashes);
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_SetDashArray(r->obj, dashes, count, pdfium_float_side(phase));

	efree(dashes);
	pdfium_page_object_edit_done(r, ok, "dash pattern");
}

ZEND_METHOD(Pdfium_PageObject, setDashPhase)
{
	double phase;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_DOUBLE(phase)
	ZEND_PARSE_PARAMETERS_END();
	if (!zend_finite(phase)) {
		zend_argument_value_error(1, "must be finite");
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFPageObj_SetDashPhase(r->obj, pdfium_float_side(phase) + 0.0f), "dash phase");
}

ZEND_METHOD(Pdfium_PageObject, setBlendMode)
{
	zend_object *mode;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJ_OF_CLASS(mode, pdfium_ce_blend_mode)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	FPDFPageObj_SetBlendMode(r->obj, Z_STRVAL_P(zend_enum_fetch_case_value(mode)));
	pdfium_page_object_edit_done(r, true, "blend mode");
}

ZEND_METHOD(Pdfium_PageObject, isActive)
{
	FPDF_BOOL active = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFPageObj_GetIsActive(r->obj, &active);

	pdfium_leave();
	RETURN_BOOL(ok && active);
}

ZEND_METHOD(Pdfium_PageObject, setActive)
{
	bool active = true;

	ZEND_PARSE_PARAMETERS_START(0, 1)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(active)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFPageObj_SetIsActive(r->obj, active), "active state");
}

typedef FPDF_BOOL (*float_getter)(FPDF_PAGEOBJECT obj, float *value);

static void float_return(INTERNAL_FUNCTION_PARAMETERS, float_getter get)
{
	float value;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = get(r->obj, &value);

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

static void line_style_return(INTERNAL_FUNCTION_PARAMETERS, const line_style_kind *kind)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int style = kind->get(r->obj);

	pdfium_leave();
	RETURN_OBJ_COPY(zend_enum_get_case_cstr(*kind->ce, pdfium_case_name(kind->cases, kind->count, style)));
}

ZEND_METHOD(Pdfium_PageObject, lineJoin)
{
	line_style_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, &line_join_kind);
}

ZEND_METHOD(Pdfium_PageObject, lineCap)
{
	line_style_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, &line_cap_kind);
}

ZEND_METHOD(Pdfium_PageObject, dashArray)
{
	const char *oom = NULL;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int count = FPDFPageObj_GetDashCount(r->obj);

	if (count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
	} else if (!pdfium_memory_fits(array_bytes(count, true) + (size_t) count * sizeof(float))) {
		oom = "reading the dash array";
	} else {
		float *dashes = safe_emalloc((size_t) count, sizeof(float), 0);

		array_init_size(return_value, (uint32_t) count);
		if (FPDFPageObj_GetDashArray(r->obj, dashes, (size_t) count)) {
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
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool has = FPDFPageObj_HasTransparency(r->obj);

	pdfium_leave();
	RETURN_BOOL(has);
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
	if (!pdfium_memory_fits(array_bytes(count, false) + (size_t) count * sizeof(zend_string))) {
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

static bool mark_append(zval *into, FPDF_PAGEOBJECTMARK mark)
{
	mark_source src = {.mark = mark};
	size_t used = sizeof(zend_string);
	bool oom = false;
	zend_string *name = pdfium_utf16le_fetch_under_limit(mark_name_get, &src, &used, &oom);
	zval params, zv;

	ZVAL_UNDEF(&params);
	if (!oom) {
		mark_params(&params, mark, &oom);
	}
	if (oom) {
		if (name) {
			zend_string_release(name);
		}
		zval_ptr_dtor(&params);
		return false;
	}
	object_init_ex(&zv, pdfium_ce_content_mark);
	ZVAL_STR(pdfium_slot(Z_OBJ(zv), MARK_NAME), name ? name : ZSTR_EMPTY_ALLOC());
	ZVAL_COPY_VALUE(pdfium_slot(Z_OBJ(zv), MARK_PARAMS), &params);
	add_next_index_zval(into, &zv);
	return true;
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
	} else if (!pdfium_memory_fits(
				   array_bytes(count, true) + (size_t) count * (sizeof(zend_object) + 2 * sizeof(zval)))) {
		oom = true;
	} else {
		array_init_size(return_value, (uint32_t) count);
		// Allocate the table now, so the name and parameter fetches count it against memory_limit.
		zend_hash_real_init_packed(Z_ARRVAL_P(return_value));
		for (int i = 0; i < count && !oom; i++) {
			FPDF_PAGEOBJECTMARK mark = FPDFPageObj_GetMark(r->obj, (unsigned long) i);

			oom = mark && !mark_append(return_value, mark);
		}
	}
	pdfium_leave_or_throw(return_value, oom ? "reading the content marks" : NULL);
}

ZEND_METHOD(Pdfium_PageObject, isDetached)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool detached = pdfium_object_record_detached(r);

	pdfium_leave();
	RETURN_BOOL(detached);
}

static bool remove_leave(pdfium_object_record *r, pdfium_page_handle *ph)
{
	int type = FPDFPageObj_GetType(r->obj);
	// Text pages include text inside form XObjects.
	bool text = type == FPDF_PAGEOBJ_TEXT || type == FPDF_PAGEOBJ_FORM;
	bool ok = FPDFPage_RemoveObject(ph->page, r->obj);

	pdfium_leave();
	if (!ok) {
		zend_throw_exception(pdfium_ce_exception, "Cannot remove the page object", 0);
		return false;
	}
	pdfium_page_mark_dirty(ph);
	if (text) {
		ph->text_removals++;
	}
	// Last: it can release the last ref on ph.
	pdfium_object_record_detach(r);
	return true;
}

ZEND_METHOD(Pdfium_PageObject, remove)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	if (pdfium_object_record_detached(r)) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception,
			r->tracked ? "The page object is already removed" : "The page object is not on a page", 0);
		RETURN_THROWS();
	}
	remove_leave(r, r->ph);
}

ZEND_METHOD(Pdfium_Page, removeObject)
{
	object_list list;
	zend_long index;
	int count;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();
	if (!page_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = list_pick(&list, index, &count);

	if (!obj) {
		pdfium_leave();
		list_pick_error(&list, index, count);
		RETURN_THROWS();
	}
	if (pdfium_page_edit_refused(list.ph)) {
		pdfium_leave();
		pdfium_page_edit_refused_throw(list.ph);
		RETURN_THROWS();
	}
	if (!object_fits(&list)) {
		pdfium_leave();
		pdfium_memory_throw("removing the page object");
		RETURN_THROWS();
	}
	RETVAL_OBJ(page_object_new(&list, obj));
	if (!remove_leave(pdfium_page_object_from_obj(Z_OBJ_P(return_value))->rec, list.ph)) {
		zval_ptr_dtor(return_value);
		ZVAL_NULL(return_value);
		RETURN_THROWS();
	}
}

ZEND_METHOD(Pdfium_FormXObject, removeObject)
{
	object_list list;
	zend_long index;
	int count;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_LONG(index)
	ZEND_PARSE_PARAMETERS_END();
	if (!form_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = list_pick(&list, index, &count);

	pdfium_leave();
	if (!obj) {
		list_pick_error(&list, index, count);
		RETURN_THROWS();
	}
	form_edit_throw();
}

ZEND_METHOD(Pdfium_Page, insertObject)
{
	object_list list;
	zval *zo;
	zend_long index = 0;
	bool append = true;

	ZEND_PARSE_PARAMETERS_START(1, 2)
	Z_PARAM_OBJECT_OF_CLASS(zo, pdfium_ce_page_object)
	Z_PARAM_OPTIONAL
	Z_PARAM_LONG_OR_NULL(index, append)
	ZEND_PARSE_PARAMETERS_END();
	if (!page_list_enter(ZEND_THIS, &list)) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_from_obj(Z_OBJ_P(zo))->rec;

	if (!r || pdfium_object_record_freed(r) || !pdfium_object_record_detached(r) || (r->h && r->h != list.h)) {
		pdfium_leave();
		if (!page_object_record(zo)) {
			RETURN_THROWS();
		}
		zend_argument_value_error(1,
			pdfium_object_record_detached(r) ? "must belong to this page's document"
											 : "must be a detached page object");
		RETURN_THROWS();
	}
	int count = list_count(&list);

	if (count < 0) {
		pdfium_leave();
		list_count_error(&list);
		RETURN_THROWS();
	}
	if (!append && (index < 0 || index > count)) {
		pdfium_leave();
		zend_argument_value_error(2, "must be between 0 and %d", count);
		RETURN_THROWS();
	}
	// FPDFPage_InsertObjectAtIndex takes ownership before its checks, so a failed insert frees the object.
	if (pdfium_page_edit_refused(list.ph)) {
		pdfium_leave();
		pdfium_page_edit_refused_throw(list.ph);
		RETURN_THROWS();
	}
	if (!r->tracked && !pdfium_object_record_reserve_objects(list.h)) {
		pdfium_leave();
		pdfium_memory_throw("inserting the page object");
		RETURN_THROWS();
	}
	bool empty_image = pdfium_image_obj_is_empty(r->obj);
	bool ok = FPDFPage_InsertObjectAtIndex(list.ph->page, r->obj, append ? (size_t) count : (size_t) index);

	pdfium_leave();
	if (!ok) {
		// Unreachable: page and index were checked. Treat the object as freed: a leak beats a double free.
		// Debug only: release builds turn ZEND_ASSERT into an assumption and would drop this branch.
#if ZEND_DEBUG
		ZEND_ASSERT(!"FPDFPage_InsertObjectAtIndex failed after its checks");
#endif
		pdfium_object_record_forget(r);
		zend_throw_exception(pdfium_ce_exception, "Cannot insert the page object", 0);
		RETURN_THROWS();
	}
	if (empty_image) {
		list.ph->may_have_empty_images = true;
	}
	pdfium_object_record_attach(r, list.ph);
	pdfium_page_mark_dirty(list.ph);
}
