#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <float.h>
#include <math.h>
#include "zend_exceptions.h"

static const double identity[MATRIX_SLOTS] = {1, 0, 0, 1, 0, 0};

bool pdfium_matrix_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_matrix, "a b c d e f");
}

static void doubles_init(zval *zv, zend_class_entry *ce, const double *values, int count)
{
	object_init_ex(zv, ce);
	for (int i = 0; i < count; i++) {
		ZVAL_DOUBLE(pdfium_slot(Z_OBJ_P(zv), i), values[i]);
	}
}

void pdfium_matrix_init(zval *zv, const double *m)
{
	doubles_init(zv, pdfium_ce_matrix, m, MATRIX_SLOTS);
}

void pdfium_matrix_init_fs(zval *zv, const FS_MATRIX *m)
{
	double values[MATRIX_SLOTS] = {pdfium_points(m->a), pdfium_points(m->b), pdfium_points(m->c), pdfium_points(m->d),
		pdfium_points(m->e), pdfium_points(m->f)};

	pdfium_matrix_init(zv, values);
}

static const char *matrix_fault(const zval *zv, double *m)
{
	return pdfium_coords_read(zv, m, MATRIX_SLOTS, "every value set", "finite values");
}

static bool matrix_fits_float(const double *m)
{
	for (int i = 0; i < MATRIX_SLOTS; i++) {
		if (!pdfium_fits_float(m[i])) {
			return false;
		}
	}
	return true;
}

bool pdfium_matrix_arg(const zval *zv, uint32_t arg, double *m)
{
	const char *fault = matrix_fault(zv, m);

	if (fault) {
		zend_argument_value_error(arg, "must have %s", fault);
		return false;
	}
	if (!matrix_fits_float(m)) {
		zend_argument_value_error(arg, "must fit in single-precision floats");
		return false;
	}
	return true;
}

FS_MATRIX pdfium_matrix_to_fs(const double *m)
{
	return (FS_MATRIX) {(float) m[MATRIX_A], (float) m[MATRIX_B], (float) m[MATRIX_C], (float) m[MATRIX_D],
		(float) m[MATRIX_E], (float) m[MATRIX_F]};
}

ZEND_METHOD(Pdfium_Matrix, __construct)
{
	static const char *const names[] = {"a", "b", "c", "d", "e", "f"};
	double m[MATRIX_SLOTS];

	memcpy(m, identity, sizeof(m));

	ZEND_PARSE_PARAMETERS_START(0, MATRIX_SLOTS)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(m[MATRIX_A])
	Z_PARAM_DOUBLE(m[MATRIX_B])
	Z_PARAM_DOUBLE(m[MATRIX_C])
	Z_PARAM_DOUBLE(m[MATRIX_D])
	Z_PARAM_DOUBLE(m[MATRIX_E])
	Z_PARAM_DOUBLE(m[MATRIX_F])
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_coords_construct(ZEND_THIS, pdfium_ce_matrix, names, m, MATRIX_SLOTS)) {
		RETURN_THROWS();
	}
}

ZEND_METHOD(Pdfium_Matrix, identity)
{
	ZEND_PARSE_PARAMETERS_NONE();

	pdfium_matrix_init(return_value, identity);
}

static void return_matrix(zval *return_value, double *m)
{
	for (int i = 0; i < MATRIX_SLOTS; i++) {
		m[i] += 0.0;
	}
	pdfium_matrix_init(return_value, m);
}

void pdfium_matrix_product(const double *first, const double *second, double *out)
{
	out[MATRIX_A] = first[MATRIX_A] * second[MATRIX_A] + first[MATRIX_B] * second[MATRIX_C];
	out[MATRIX_B] = first[MATRIX_A] * second[MATRIX_B] + first[MATRIX_B] * second[MATRIX_D];
	out[MATRIX_C] = first[MATRIX_C] * second[MATRIX_A] + first[MATRIX_D] * second[MATRIX_C];
	out[MATRIX_D] = first[MATRIX_C] * second[MATRIX_B] + first[MATRIX_D] * second[MATRIX_D];
	out[MATRIX_E] = first[MATRIX_E] * second[MATRIX_A] + first[MATRIX_F] * second[MATRIX_C] + second[MATRIX_E];
	out[MATRIX_F] = first[MATRIX_E] * second[MATRIX_B] + first[MATRIX_F] * second[MATRIX_D] + second[MATRIX_F];
}

bool pdfium_doubles_finite(const double *values, int count)
{
	for (int i = 0; i < count; i++) {
		if (!zend_finite(values[i])) {
			return false;
		}
	}
	return true;
}

bool pdfium_fits_float(double v)
{
	return v >= -FLT_MAX && v <= FLT_MAX;
}

bool pdfium_result_finite(const double *values, int count)
{
	if (pdfium_doubles_finite(values, count)) {
		return true;
	}
	zend_throw_error(zend_ce_arithmetic_error, "Result is not finite");
	return false;
}

static bool this_matrix(zval *self, double *m)
{
	const char *fault = matrix_fault(self, m);

	if (fault) {
		zend_throw_error(NULL, "%s must have %s", ZSTR_VAL(pdfium_ce_matrix->name), fault);
		return false;
	}
	return true;
}

static void followed_by(zval *self, zval *return_value, const double *next)
{
	double m[MATRIX_SLOTS], out[MATRIX_SLOTS];

	if (!this_matrix(self, m)) {
		return;
	}
	pdfium_matrix_product(m, next, out);
	if (pdfium_result_finite(out, MATRIX_SLOTS)) {
		return_matrix(return_value, out);
	}
}

static double radians(double degrees)
{
	return degrees * (M_PI / 180.0);
}

ZEND_METHOD(Pdfium_Matrix, multiply)
{
	zval *zo;
	double next[MATRIX_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zo, pdfium_ce_matrix)
	ZEND_PARSE_PARAMETERS_END();

	const char *fault = matrix_fault(zo, next);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	followed_by(ZEND_THIS, return_value, next);
}

ZEND_METHOD(Pdfium_Matrix, translate)
{
	double v[2];

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_DOUBLE(v[0])
	Z_PARAM_DOUBLE(v[1])
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_args_finite(v, 2)) {
		RETURN_THROWS();
	}
	followed_by(ZEND_THIS, return_value, (const double[MATRIX_SLOTS]) {1, 0, 0, 1, v[0], v[1]});
}

ZEND_METHOD(Pdfium_Matrix, scale)
{
	double v[2];

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_DOUBLE(v[0])
	Z_PARAM_DOUBLE(v[1])
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_args_finite(v, 2)) {
		RETURN_THROWS();
	}
	followed_by(ZEND_THIS, return_value, (const double[MATRIX_SLOTS]) {v[0], 0, 0, v[1], 0, 0});
}

ZEND_METHOD(Pdfium_Matrix, rotate)
{
	static const double quarter_turns[4][2] = {{1, 0}, {0, 1}, {-1, 0}, {0, -1}};
	double degrees, cosine, sine;
	bool ccw = false;

	ZEND_PARSE_PARAMETERS_START(1, 2)
	Z_PARAM_DOUBLE(degrees)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(ccw)
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_args_finite(&degrees, 1)) {
		RETURN_THROWS();
	}
	degrees = fmod(degrees, 360);
	degrees += degrees > 180 ? -360 : degrees <= -180 ? 360 : 0;
	if (fmod(degrees, 90) == 0) {
		int q = ((int) (degrees / 90) + 4) % 4;

		cosine = quarter_turns[q][0];
		sine = quarter_turns[q][1];
	} else {
		double r = radians(degrees);

		cosine = cos(r);
		sine = sin(r);
	}
	if (ccw) {
		sine = -sine;
	}
	followed_by(ZEND_THIS, return_value, (const double[MATRIX_SLOTS]) {cosine, -sine, sine, cosine, 0, 0});
}

ZEND_METHOD(Pdfium_Matrix, mirror)
{
	bool x, y;

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_BOOL(x)
	Z_PARAM_BOOL(y)
	ZEND_PARSE_PARAMETERS_END();

	followed_by(ZEND_THIS, return_value, (const double[MATRIX_SLOTS]) {x ? -1 : 1, 0, 0, y ? -1 : 1, 0, 0});
}

ZEND_METHOD(Pdfium_Matrix, skew)
{
	double v[2];

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_DOUBLE(v[0])
	Z_PARAM_DOUBLE(v[1])
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_args_finite(v, 2)) {
		RETURN_THROWS();
	}
	followed_by(ZEND_THIS, return_value,
		(const double[MATRIX_SLOTS]) {1, tan(radians(v[0])), tan(radians(v[1])), 1, 0, 0});
}

void pdfium_matrix_map(const double *m, double x, double y, double *out)
{
	out[POINT_X] = m[MATRIX_A] * x + m[MATRIX_C] * y + m[MATRIX_E];
	out[POINT_Y] = m[MATRIX_B] * x + m[MATRIX_D] * y + m[MATRIX_F];
}

ZEND_METHOD(Pdfium_Matrix, apply)
{
	zval *zp;
	double m[MATRIX_SLOTS], p[POINT_SLOTS], out[POINT_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zp, pdfium_ce_point)
	ZEND_PARSE_PARAMETERS_END();

	const char *fault = pdfium_coords_fault(zp, p, POINT_SLOTS);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	if (!this_matrix(ZEND_THIS, m)) {
		RETURN_THROWS();
	}
	pdfium_matrix_map(m, p[POINT_X], p[POINT_Y], out);
	if (!pdfium_result_finite(out, POINT_SLOTS)) {
		RETURN_THROWS();
	}
	doubles_init(return_value, pdfium_ce_point, out, POINT_SLOTS);
}

ZEND_METHOD(Pdfium_Matrix, applyToRect)
{
	zval *zr;
	double m[MATRIX_SLOTS], r[RECT_SLOTS], out[RECT_SLOTS], corners[4][POINT_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zr, pdfium_ce_rect)
	ZEND_PARSE_PARAMETERS_END();

	const char *fault = pdfium_rect_fault(zr, r);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	if (!this_matrix(ZEND_THIS, m)) {
		RETURN_THROWS();
	}
	pdfium_matrix_map(m, r[RECT_LEFT], r[RECT_TOP], corners[0]);
	pdfium_matrix_map(m, r[RECT_LEFT], r[RECT_BOTTOM], corners[1]);
	pdfium_matrix_map(m, r[RECT_RIGHT], r[RECT_TOP], corners[2]);
	pdfium_matrix_map(m, r[RECT_RIGHT], r[RECT_BOTTOM], corners[3]);
	for (int k = 0; k < 4; k++) {
		if (!pdfium_result_finite(corners[k], POINT_SLOTS)) {
			RETURN_THROWS();
		}
	}
	out[RECT_LEFT] = out[RECT_RIGHT] = corners[0][POINT_X];
	out[RECT_BOTTOM] = out[RECT_TOP] = corners[0][POINT_Y];
	for (int k = 1; k < 4; k++) {
		out[RECT_LEFT] = MIN(out[RECT_LEFT], corners[k][POINT_X]);
		out[RECT_RIGHT] = MAX(out[RECT_RIGHT], corners[k][POINT_X]);
		out[RECT_BOTTOM] = MIN(out[RECT_BOTTOM], corners[k][POINT_Y]);
		out[RECT_TOP] = MAX(out[RECT_TOP], corners[k][POINT_Y]);
	}
	doubles_init(return_value, pdfium_ce_rect, out, RECT_SLOTS);
}

bool pdfium_matrix_invert(const double *m, double *out)
{
	double bc = m[MATRIX_B] * m[MATRIX_C];
	double err = fma(-m[MATRIX_B], m[MATRIX_C], bc);
	double det = fma(m[MATRIX_A], m[MATRIX_D], -bc) + err;

	if (!isnormal(det)) {
		return false;
	}
	out[MATRIX_A] = m[MATRIX_D] / det;
	out[MATRIX_B] = -m[MATRIX_B] / det;
	out[MATRIX_C] = -m[MATRIX_C] / det;
	out[MATRIX_D] = m[MATRIX_A] / det;
	out[MATRIX_E] = -(m[MATRIX_E] * out[MATRIX_A] + m[MATRIX_F] * out[MATRIX_C]);
	out[MATRIX_F] = -(m[MATRIX_E] * out[MATRIX_B] + m[MATRIX_F] * out[MATRIX_D]);
	return pdfium_doubles_finite(out, MATRIX_SLOTS);
}

ZEND_METHOD(Pdfium_Matrix, invert)
{
	double m[MATRIX_SLOTS], out[MATRIX_SLOTS];

	ZEND_PARSE_PARAMETERS_NONE();

	if (!this_matrix(ZEND_THIS, m)) {
		RETURN_THROWS();
	}
	if (!pdfium_matrix_invert(m, out)) {
		RETURN_NULL();
	}
	return_matrix(return_value, out);
}
