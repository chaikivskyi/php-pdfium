#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>

enum {
	FONT_BASE_NAME,
	FONT_FAMILY_NAME,
	FONT_EMBEDDED,
	FONT_WEIGHT,
	FONT_FLAGS,
};

ZEND_METHOD(Pdfium_Font, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_font_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_font, "baseName familyName embedded weight flags");
}

typedef size_t (*font_name_getter)(FPDF_FONT font, char *buffer, size_t length);

static void font_name_set(zval *slot, FPDF_FONT font, font_name_getter get, size_t size)
{
	if (size <= 1) {
		ZVAL_EMPTY_STRING(slot);
		return;
	}
	zend_string *name = zend_string_alloc(size - 1, 0);

	if (get(font, ZSTR_VAL(name), size) != size) {
		zend_string_efree(name);
		ZVAL_EMPTY_STRING(slot);
		return;
	}
	ZSTR_VAL(name)[size - 1] = '\0';
	ZVAL_NEW_STR(slot, name);
}

static void font_number_set(zval *slot, int value)
{
	if (value == -1) {
		ZVAL_NULL(slot);
	} else {
		ZVAL_LONG(slot, value);
	}
}

static bool page_font_append(zval *into, HashTable *seen, FPDF_FONT font)
{
	size_t base_size = FPDFFont_GetBaseFontName(font, NULL, 0);
	size_t family_size = FPDFFont_GetFamilyName(font, NULL, 0);
	size_t held = zend_hash_num_elements(Z_ARRVAL_P(into));
	size_t fixed = sizeof(zend_object) + pdfium_ce_font->default_properties_count * sizeof(zval) +
		2 * sizeof(zend_string) + 2 * held * (sizeof(zval) + PDFIUM_HASH_SLOT_BYTES);

	if (base_size > SIZE_MAX - fixed || family_size > SIZE_MAX - fixed - base_size ||
		!pdfium_memory_fits(fixed + base_size + family_size)) {
		return false;
	}
	zend_hash_index_add_empty_element(seen, (zend_ulong) (uintptr_t) font);
	zval zv;

	object_init_ex(&zv, pdfium_ce_font);
	zend_object *obj = Z_OBJ(zv);

	font_name_set(pdfium_slot(obj, FONT_BASE_NAME), font, FPDFFont_GetBaseFontName, base_size);
	font_name_set(pdfium_slot(obj, FONT_FAMILY_NAME), font, FPDFFont_GetFamilyName, family_size);
	ZVAL_BOOL(pdfium_slot(obj, FONT_EMBEDDED), FPDFFont_GetIsEmbedded(font) == 1);
	font_number_set(pdfium_slot(obj, FONT_WEIGHT), FPDFFont_GetWeight(font));
	font_number_set(pdfium_slot(obj, FONT_FLAGS), FPDFFont_GetFlags(font));
	add_next_index_zval(into, &zv);
	return true;
}

static bool collect_page_fonts(zval *into, HashTable *seen, FPDF_PAGE page, FPDF_PAGEOBJECT form, int depth)
{
	int count = form ? FPDFFormObj_CountObjects(form) : FPDFPage_CountObjects(page);

	for (int i = 0; i < count; i++) {
		FPDF_PAGEOBJECT obj = form ? FPDFFormObj_GetObject(form, (unsigned long) i) : FPDFPage_GetObject(page, i);

		if (!obj) {
			continue;
		}
		int type = FPDFPageObj_GetType(obj);

		if (type == FPDF_PAGEOBJ_TEXT) {
			FPDF_FONT font = FPDFTextObj_GetFont(obj);

			if (font && !zend_hash_index_exists(seen, (zend_ulong) (uintptr_t) font) &&
				!page_font_append(into, seen, font)) {
				return false;
			}
		} else if (type == FPDF_PAGEOBJ_FORM && depth < PDFIUM_FORM_MAX_DEPTH) {
			if (!collect_page_fonts(into, seen, page, obj, depth + 1)) {
				return false;
			}
		}
	}
	return true;
}

ZEND_METHOD(Pdfium_Page, fonts)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);
	HashTable seen;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS) || !pdfium_page_check_unreplaced(ph)) {
		RETURN_THROWS();
	}
	array_init(return_value);
	zend_hash_init(&seen, 8, NULL, NULL, 0);
	bool ok = collect_page_fonts(return_value, &seen, ph->page, NULL, 0);

	zend_hash_destroy(&seen);
	pdfium_leave_or_throw(return_value, ok ? NULL : "listing the page's fonts");
}
