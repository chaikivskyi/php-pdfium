#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"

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
