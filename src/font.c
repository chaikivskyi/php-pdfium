#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>

typedef size_t (*font_name_getter)(FPDF_FONT font, char *buffer, size_t length);

static zend_string *font_name(FPDF_FONT font, font_name_getter get, size_t size)
{
	if (size <= 1) {
		return ZSTR_EMPTY_ALLOC();
	}
	zend_string *name = zend_string_alloc(size - 1, 0);

	if (get(font, ZSTR_VAL(name), size) != size) {
		zend_string_efree(name);
		return ZSTR_EMPTY_ALLOC();
	}
	ZSTR_VAL(name)[size - 1] = '\0';
	return name;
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

	int weight = FPDFFont_GetWeight(font), flags = FPDFFont_GetFlags(font);

	PDFIUM_SET_STR(obj, "baseName", font_name(font, FPDFFont_GetBaseFontName, base_size));
	PDFIUM_SET_STR(obj, "familyName", font_name(font, FPDFFont_GetFamilyName, family_size));
	PDFIUM_SET_BOOL(obj, "embedded", FPDFFont_GetIsEmbedded(font) == 1);
	if (weight == -1) {
		PDFIUM_SET_NULL(obj, "weight");
	} else {
		PDFIUM_SET_LONG(obj, "weight", weight);
	}
	if (flags == -1) {
		PDFIUM_SET_NULL(obj, "flags");
	} else {
		PDFIUM_SET_LONG(obj, "flags", flags);
	}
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
