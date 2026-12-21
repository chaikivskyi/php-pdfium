#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_enum.h"

enum { SEG_TYPE, SEG_POINT, SEG_CONTROL1, SEG_CONTROL2, SEG_CLOSES };

static const char *const fill_mode_cases[] = {"None", "Alternate", "Winding"};

typedef FPDF_PATHSEGMENT (*segment_getter)(const void *ctx, int index);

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

static bool is_bezier_triple(segment_getter get, const void *ctx, int raw_count, int i, FPDF_PATHSEGMENT *s2, float *x1,
	float *y1, float *x2, float *y2)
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

static bool segment_next(segment_getter get, const void *ctx, int raw_count, int *pos, logical_segment *out)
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

static void segment_list_measure(segment_getter get, const void *ctx, int raw_count, int *seg_count, int *point_count)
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

static void segment_list_fill(zval *out, segment_getter get, const void *ctx, int raw_count, int seg_count)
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

static FPDF_PATHSEGMENT path_segment_get(const void *ctx, int index)
{
	return FPDFPath_GetPathSegment(*(const FPDF_PAGEOBJECT *) ctx, index);
}

ZEND_METHOD(Pdfium_PathObject, segments)
{
	const char *oom = NULL;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int raw_count = FPDFPath_CountSegments(r->obj);

	if (raw_count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
	} else {
		int seg_count, point_count;
		size_t bytes;

		segment_list_measure(path_segment_get, &r->obj, raw_count, &seg_count, &point_count);
		if (seg_count <= 0) {
			ZVAL_EMPTY_ARRAY(return_value);
		} else if (!segment_list_bytes(seg_count, point_count, &bytes) || !pdfium_memory_fits(bytes)) {
			oom = "reading the path segments";
		} else {
			segment_list_fill(return_value, path_segment_get, &r->obj, raw_count, seg_count);
		}
	}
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
