#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include <fpdf_transformpage.h>
#include "zend_enum.h"
#include "zend_exceptions.h"

enum { SEG_TYPE, SEG_POINT, SEG_CONTROL1, SEG_CONTROL2, SEG_CLOSES };

static const char *const fill_mode_cases[] = {"None", "Alternate", "Winding"};

ZEND_METHOD(Pdfium_PathSegment, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_path_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_path_segment, "type point control1 control2 closes");
}

typedef struct {
	const char *type;
	float x, y;
	float c1x, c1y, c2x, c2y;
	bool has_controls;
	bool closes;
} logical_segment;

static bool is_bezier_triple(pdfium_segment_getter get, const void *ctx, int raw_count, int i, FPDF_PATHSEGMENT *s2,
	float *x1, float *y1, float *x2, float *y2)
{
	if (raw_count - i < 3) {
		return false;
	}
	FPDF_PATHSEGMENT a = get(ctx, i + 1);
	FPDF_PATHSEGMENT b = get(ctx, i + 2);

	if (!a || !b || FPDFPathSegment_GetType(a) != FPDF_SEGMENT_BEZIERTO ||
		FPDFPathSegment_GetType(b) != FPDF_SEGMENT_BEZIERTO) {
		return false;
	}
	if (!FPDFPathSegment_GetPoint(a, x1, y1) || !FPDFPathSegment_GetPoint(b, x2, y2)) {
		return false;
	}
	if (!zend_finite(*x1) || !zend_finite(*y1) || !zend_finite(*x2) || !zend_finite(*y2)) {
		return false;
	}
	*s2 = b;
	return true;
}

static bool segment_next(pdfium_segment_getter get, const void *ctx, int raw_count, int *pos, logical_segment *out)
{
	while (*pos < raw_count) {
		int i = *pos;
		FPDF_PATHSEGMENT seg = get(ctx, i);
		float x, y;

		if (!seg || !FPDFPathSegment_GetPoint(seg, &x, &y) || !zend_finite(x) || !zend_finite(y)) {
			(*pos)++;
			continue;
		}
		int type = FPDFPathSegment_GetType(seg);

		*out = (logical_segment) {
			.type = "Unknown",
			.x = x,
			.y = y,
			.closes = FPDFPathSegment_GetClose(seg),
		};
		if (type == FPDF_SEGMENT_MOVETO) {
			out->type = "MoveTo";
			(*pos)++;
		} else if (type == FPDF_SEGMENT_LINETO) {
			out->type = "LineTo";
			(*pos)++;
		} else if (type == FPDF_SEGMENT_BEZIERTO) {
			FPDF_PATHSEGMENT s2;
			float x1, y1, x2, y2;

			if (is_bezier_triple(get, ctx, raw_count, i, &s2, &x1, &y1, &x2, &y2)) {
				*out = (logical_segment) {
					.type = "BezierTo",
					.x = x2,
					.y = y2,
					.c1x = x,
					.c1y = y,
					.c2x = x1,
					.c2y = y1,
					.has_controls = true,
					.closes = FPDFPathSegment_GetClose(s2),
				};
				*pos += 3;
			} else {
				(*pos)++;
			}
		} else {
			(*pos)++;
		}
		return true;
	}
	return false;
}

static void segment_list_measure(pdfium_segment_getter get, const void *ctx, int raw_count, int *seg_count,
	int *point_count)
{
	int i = 0, segs = 0, pts = 0;
	logical_segment s;

	while (segment_next(get, ctx, raw_count, &i, &s)) {
		segs++;
		pts += s.has_controls ? 3 : 1;
	}
	*seg_count = segs;
	*point_count = pts;
}

static bool segment_list_bytes(int seg_count, int point_count, size_t *out)
{
	size_t seg_size = sizeof(zend_object) + 5 * sizeof(zval);
	size_t pt_size = sizeof(zend_object) + 2 * sizeof(zval);
	size_t arr;

	if (!pdfium_packed_array_bytes(seg_count, &arr) || (size_t) seg_count > SIZE_MAX / seg_size ||
		(size_t) point_count > SIZE_MAX / pt_size) {
		return false;
	}
	size_t segs = (size_t) seg_count * seg_size;
	size_t pts = (size_t) point_count * pt_size;

	if (segs > SIZE_MAX - arr || pts > SIZE_MAX - (arr + segs)) {
		return false;
	}
	*out = arr + segs + pts;
	return true;
}

static void segment_append(zval *out, const logical_segment *s)
{
	zval seg, pt;

	object_init_ex(&seg, pdfium_ce_path_segment);
	ZVAL_OBJ_COPY(pdfium_slot(Z_OBJ(seg), SEG_TYPE), zend_enum_get_case_cstr(pdfium_ce_path_segment_type, s->type));
	pdfium_point_init(&pt, s->x, s->y);
	ZVAL_COPY_VALUE(pdfium_slot(Z_OBJ(seg), SEG_POINT), &pt);
	if (s->has_controls) {
		zval c1, c2;

		pdfium_point_init(&c1, s->c1x, s->c1y);
		pdfium_point_init(&c2, s->c2x, s->c2y);
		ZVAL_COPY_VALUE(pdfium_slot(Z_OBJ(seg), SEG_CONTROL1), &c1);
		ZVAL_COPY_VALUE(pdfium_slot(Z_OBJ(seg), SEG_CONTROL2), &c2);
	} else {
		ZVAL_NULL(pdfium_slot(Z_OBJ(seg), SEG_CONTROL1));
		ZVAL_NULL(pdfium_slot(Z_OBJ(seg), SEG_CONTROL2));
	}
	ZVAL_BOOL(pdfium_slot(Z_OBJ(seg), SEG_CLOSES), s->closes);
	add_next_index_zval(out, &seg);
}

static void segment_list_fill(zval *out, pdfium_segment_getter get, const void *ctx, int raw_count, int seg_count)
{
	if (seg_count <= 0) {
		ZVAL_EMPTY_ARRAY(out);
		return;
	}
	array_init_size(out, (uint32_t) seg_count);
	int i = 0;
	logical_segment s;

	while (segment_next(get, ctx, raw_count, &i, &s)) {
		segment_append(out, &s);
	}
}

const char *pdfium_path_segments_fill(zval *return_value, pdfium_segment_getter get, const void *ctx, int raw_count,
	const char *oom_what)
{
	if (raw_count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
		return NULL;
	}
	int seg_count, point_count;
	size_t bytes;

	segment_list_measure(get, ctx, raw_count, &seg_count, &point_count);
	if (seg_count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
		return NULL;
	}
	if (!segment_list_bytes(seg_count, point_count, &bytes) || !pdfium_memory_fits(bytes)) {
		return oom_what;
	}
	segment_list_fill(return_value, get, ctx, raw_count, seg_count);
	return NULL;
}

static FPDF_PATHSEGMENT path_segment_get(const void *ctx, int index)
{
	return FPDFPath_GetPathSegment(*(const FPDF_PAGEOBJECT *) ctx, index);
}

ZEND_METHOD(Pdfium_PathObject, segments)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int raw_count = FPDFPath_CountSegments(r->obj);
	const char *oom =
		pdfium_path_segments_fill(return_value, path_segment_get, &r->obj, raw_count, "reading the path segments");

	pdfium_leave_or_throw(return_value, oom);
}

ZEND_METHOD(Pdfium_PathObject, fillMode)
{
	int fillmode = FPDF_FILLMODE_NONE;
	FPDF_BOOL stroke = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFPath_GetDrawMode(r->obj, &fillmode, &stroke);

	pdfium_leave();
	RETURN_OBJ_COPY(zend_enum_get_case_cstr(pdfium_ce_fill_mode, PDFIUM_CASE_NAME(fill_mode_cases, ok ? fillmode : 0)));
}

ZEND_METHOD(Pdfium_PathObject, isStroked)
{
	int fillmode = FPDF_FILLMODE_NONE;
	FPDF_BOOL stroke = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFPath_GetDrawMode(r->obj, &fillmode, &stroke);

	pdfium_leave();
	RETURN_BOOL(ok && stroke);
}

static bool coord_fits(double v, uint32_t arg)
{
	if (!pdfium_fits_float(v)) {
		zend_argument_value_error(arg, "must be finite and fit in a single-precision float");
		return false;
	}
	return true;
}

ZEND_METHOD(Pdfium_PathObject, create)
{
	double x, y;

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_DOUBLE(x)
	Z_PARAM_DOUBLE(y)
	ZEND_PARSE_PARAMETERS_END();
	if (!coord_fits(x, 1) || !coord_fits(y, 2)) {
		RETURN_THROWS();
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = FPDFPageObj_CreateNewPath((float) x + 0.0f, (float) y + 0.0f);

	pdfium_leave();
	if (!obj) {
		pdfium_out_of_memory_throw("creating the path object");
		RETURN_THROWS();
	}
	RETURN_OBJ(pdfium_page_object_new_standalone(pdfium_ce_path_object, obj));
}

ZEND_METHOD(Pdfium_PathObject, fromRect)
{
	zval *zr;
	double sides[RECT_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zr, pdfium_ce_rect)
	ZEND_PARSE_PARAMETERS_END();
	const char *fault = pdfium_rect_fault(zr, sides);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	double w = sides[RECT_RIGHT] - sides[RECT_LEFT];
	double h = sides[RECT_TOP] - sides[RECT_BOTTOM];

	if (!pdfium_fits_float(sides[RECT_LEFT]) || !pdfium_fits_float(sides[RECT_BOTTOM]) ||
		!pdfium_fits_float(sides[RECT_RIGHT]) || !pdfium_fits_float(sides[RECT_TOP]) || !pdfium_fits_float(w) ||
		!pdfium_fits_float(h)) {
		zend_argument_value_error(1, "must fit in single-precision floats");
		RETURN_THROWS();
	}
	float fx = (float) sides[RECT_LEFT] + 0.0f;
	float fy = (float) sides[RECT_BOTTOM] + 0.0f;
	float fw = (float) w + 0.0f;
	float fh = (float) h + 0.0f;

	if (!zend_finite((double) (fx + fw)) || !zend_finite((double) (fy + fh))) {
		zend_argument_value_error(1, "must fit in single-precision floats");
		RETURN_THROWS();
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = FPDFPageObj_CreateNewRect(fx, fy, fw, fh);

	pdfium_leave();
	if (!obj) {
		pdfium_out_of_memory_throw("creating the path object");
		RETURN_THROWS();
	}
	RETURN_OBJ(pdfium_page_object_new_standalone(pdfium_ce_path_object, obj));
}

typedef FPDF_BOOL (*point_setter)(FPDF_PAGEOBJECT path, float x, float y);

static void path_point_add(INTERNAL_FUNCTION_PARAMETERS, point_setter set)
{
	double x, y;

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_DOUBLE(x)
	Z_PARAM_DOUBLE(y)
	ZEND_PARSE_PARAMETERS_END();
	if (!coord_fits(x, 1) || !coord_fits(y, 2)) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, set(r->obj, (float) x + 0.0f, (float) y + 0.0f), "path segment");
}

ZEND_METHOD(Pdfium_PathObject, moveTo)
{
	path_point_add(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPath_MoveTo);
}

ZEND_METHOD(Pdfium_PathObject, lineTo)
{
	path_point_add(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFPath_LineTo);
}

ZEND_METHOD(Pdfium_PathObject, bezierTo)
{
	double c[6];

	ZEND_PARSE_PARAMETERS_START(6, 6)
	Z_PARAM_DOUBLE(c[0])
	Z_PARAM_DOUBLE(c[1])
	Z_PARAM_DOUBLE(c[2])
	Z_PARAM_DOUBLE(c[3])
	Z_PARAM_DOUBLE(c[4])
	Z_PARAM_DOUBLE(c[5])
	ZEND_PARSE_PARAMETERS_END();
	for (uint32_t i = 0; i < 6; i++) {
		if (!coord_fits(c[i], i + 1)) {
			RETURN_THROWS();
		}
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r,
		FPDFPath_BezierTo(r->obj, (float) c[0] + 0.0f, (float) c[1] + 0.0f, (float) c[2] + 0.0f, (float) c[3] + 0.0f,
			(float) c[4] + 0.0f, (float) c[5] + 0.0f),
		"path segment");
}

ZEND_METHOD(Pdfium_PathObject, close)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFPath_Close(r->obj), "path segment");
}

ZEND_METHOD(Pdfium_PathObject, setDrawMode)
{
	zend_object *mode_obj;
	bool stroke;

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_OBJ_OF_CLASS(mode_obj, pdfium_ce_fill_mode)
	Z_PARAM_BOOL(stroke)
	ZEND_PARSE_PARAMETERS_END();

	int fillmode = PDFIUM_CASE_INDEX(fill_mode_cases, Z_STR_P(zend_enum_fetch_case_name(mode_obj)));
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFPath_SetDrawMode(r->obj, fillmode, stroke), "draw mode");
}

typedef struct {
	FPDF_CLIPPATH clip;
	int path_index;
} clip_source;

static FPDF_PATHSEGMENT clip_segment_get(const void *ctx, int index)
{
	const clip_source *c = ctx;

	return FPDFClipPath_GetPathSegment(c->clip, c->path_index, index);
}

ZEND_METHOD(Pdfium_PageObject, clipPaths)
{
	const char *oom = NULL;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	FPDF_CLIPPATH clip = FPDFPageObj_GetClipPath(r->obj);
	int n = clip ? FPDFClipPath_CountPaths(clip) : 0;

	if (n <= 0) {
		pdfium_leave();
		RETURN_EMPTY_ARRAY();
	}
	enum { CLIP_STACK_COUNTS = 64 };
	size_t total;
	int counts[CLIP_STACK_COUNTS];

	if (!pdfium_packed_array_bytes(n, &total) || !pdfium_memory_fits(total)) {
		oom = "reading the clip paths";
	} else {
		for (int p = 0; p < n; p++) {
			int raw_count = FPDFClipPath_CountPathSegments(clip, p);
			int seg_count = 0, point_count = 0;

			if (raw_count > 0) {
				clip_source src = {.clip = clip, .path_index = p};

				segment_list_measure(clip_segment_get, &src, raw_count, &seg_count, &point_count);
			}
			if (p < CLIP_STACK_COUNTS) {
				counts[p] = seg_count;
			}
			if (seg_count > 0) {
				size_t path_bytes;

				if (!segment_list_bytes(seg_count, point_count, &path_bytes) || path_bytes > SIZE_MAX - total ||
					!pdfium_memory_fits(total + path_bytes)) {
					oom = "reading the clip paths";
					break;
				}
				total += path_bytes;
			}
		}
	}
	if (!oom) {
		array_init_size(return_value, (uint32_t) n);
		for (int p = 0; p < n; p++) {
			clip_source src = {.clip = clip, .path_index = p};
			int raw_count = FPDFClipPath_CountPathSegments(clip, p);
			int seg_count = 0, point_count = 0;
			zval inner;

			if (p < CLIP_STACK_COUNTS) {
				seg_count = counts[p];
			} else if (raw_count > 0) {
				segment_list_measure(clip_segment_get, &src, raw_count, &seg_count, &point_count);
			}
			segment_list_fill(&inner, clip_segment_get, &src, raw_count, seg_count);
			add_next_index_zval(return_value, &inner);
		}
	}
	pdfium_leave_or_throw(return_value, oom);
}

static bool point_transform_fits_float(float x, float y, const double *m)
{
	float ax = (float) m[MATRIX_A] * x, cy = (float) m[MATRIX_C] * y, s1 = ax + cy, nx = s1 + (float) m[MATRIX_E];
	float bx = (float) m[MATRIX_B] * x, dy = (float) m[MATRIX_D] * y, s2 = bx + dy, ny = s2 + (float) m[MATRIX_F];

	return zend_finite((double) ax) && zend_finite((double) cy) && zend_finite((double) s1) &&
		zend_finite((double) nx) && zend_finite((double) bx) && zend_finite((double) dy) && zend_finite((double) s2) &&
		zend_finite((double) ny);
}

static bool clip_transform_fits_float(FPDF_PAGEOBJECT obj, const double *m)
{
	FPDF_CLIPPATH clip = FPDFPageObj_GetClipPath(obj);

	if (!clip) {
		return true;
	}
	int n = FPDFClipPath_CountPaths(clip);

	for (int p = 0; p < n; p++) {
		int segs = FPDFClipPath_CountPathSegments(clip, p);

		for (int i = 0; i < segs; i++) {
			FPDF_PATHSEGMENT seg = FPDFClipPath_GetPathSegment(clip, p, i);
			float x, y;

			if (seg && FPDFPathSegment_GetPoint(seg, &x, &y) && zend_finite(x) && zend_finite(y) &&
				!point_transform_fits_float(x, y, m)) {
				return false;
			}
		}
	}
	return true;
}

ZEND_METHOD(Pdfium_PageObject, transformClipPath)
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
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	if (!clip_transform_fits_float(r->obj, m)) {
		pdfium_leave();
		zend_argument_value_error(1, "must keep the object's clip path within single-precision floats");
		RETURN_THROWS();
	}
	FPDFPageObj_TransformClipPath(r->obj, m[MATRIX_A], m[MATRIX_B], m[MATRIX_C], m[MATRIX_D], m[MATRIX_E], m[MATRIX_F]);
	pdfium_page_object_edit_done(r, true, "clip path");
}
