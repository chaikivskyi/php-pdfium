#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_annot.h>
#include <fpdf_flatten.h>
#include "zend_enum.h"
#include "zend_exceptions.h"

typedef struct {
	pdfium_page_handle *ph;
	FPDF_FORMHANDLE form;
	FPDF_ANNOTATION annot;
	int option;
	int event;
} field_span;

static const char *const form_type_cases[] = {"None", "AcroForm", "XfaFull", "XfaForeground"};

static const char *const field_event_cases[] = {"Keystroke", "Format", "Validate", "Calculate"};

static const int field_event_codes[] = {
	FPDF_ANNOT_AACTION_KEY_STROKE,
	FPDF_ANNOT_AACTION_FORMAT,
	FPDF_ANNOT_AACTION_VALIDATE,
	FPDF_ANNOT_AACTION_CALCULATE,
};

static const char *const field_type_cases[] = {
	"Unknown",
	"PushButton",
	"Checkbox",
	"RadioButton",
	"ComboBox",
	"ListBox",
	"Text",
	"Signature",
};

static unsigned long name_get(void *source, unsigned short *buf, unsigned long len)
{
	field_span *s = source;

	return FPDFAnnot_GetFormFieldName(s->form, s->annot, buf, len);
}

static unsigned long alternate_name_get(void *source, unsigned short *buf, unsigned long len)
{
	field_span *s = source;

	return FPDFAnnot_GetFormFieldAlternateName(s->form, s->annot, buf, len);
}

static unsigned long value_get(void *source, unsigned short *buf, unsigned long len)
{
	field_span *s = source;

	return FPDFAnnot_GetFormFieldValue(s->form, s->annot, buf, len);
}

static unsigned long export_value_get(void *source, unsigned short *buf, unsigned long len)
{
	field_span *s = source;

	return FPDFAnnot_GetFormFieldExportValue(s->form, s->annot, buf, len);
}

static unsigned long option_label_get(void *source, unsigned short *buf, unsigned long len)
{
	field_span *s = source;

	return FPDFAnnot_GetOptionLabel(s->form, s->annot, s->option, buf, len);
}

static unsigned long script_get(void *source, unsigned short *buf, unsigned long len)
{
	field_span *s = source;

	return FPDFAnnot_GetFormAdditionalActionJavaScript(s->form, s->annot, s->event, buf, len);
}

static zend_object *field_new(pdfium_page *p, FPDF_ANNOTATION annot)
{
	zval zv;

	object_init_ex(&zv, pdfium_ce_form_field);
	pdfium_form_field *f = pdfium_form_field_from_obj(Z_OBJ(zv));

	f->ph = p->ph;
	f->annot = annot;
	f->removals = p->ph->h->annotation_removals;
	pdfium_page_handle_addref(p->ph);
	return Z_OBJ(zv);
}

static FPDF_PAGE fill_get_page(FPDF_FORMFILLINFO *info, FPDF_DOCUMENT doc, int index)
{
	pdfium_doc_handle *h = (pdfium_doc_handle *) ((char *) info - offsetof(pdfium_doc_handle, form_info));
	pdfium_fill *fill = &h->fill;

	if (index == fill->page_index) {
		return fill->page;
	}
	if (!fill->editing) {
		return NULL;
	}
	if (!fill->pages) {
		int count = FPDF_GetPageCount(h->doc);

		if (count <= 0 || !pdfium_memory_fits((size_t) count * sizeof(FPDF_PAGE))) {
			return NULL;
		}
		fill->pages = ecalloc((size_t) count, sizeof(FPDF_PAGE));
		fill->count = count;
	}
	if (index < 0 || index >= fill->count) {
		return NULL;
	}
	if (!fill->pages[index]) {
		FPDF_PAGE page = FPDF_LoadPage(h->doc, index);

		if (!page) {
			return NULL;
		}
		fill->pages[index] = page;
		FORM_OnAfterLoadPage(page, h->form);
	}
	return fill->pages[index];
}

static bool field_enter(zval *self, field_span *s)
{
	pdfium_form_field *f = pdfium_form_field_from_obj(Z_OBJ_P(self));

	s->ph = f->ph;
	if (!pdfium_page_handle_enter(f->ph)) {
		return false;
	}
	if (!f->gone && f->removals != f->ph->h->annotation_removals) {
		f->removals = f->ph->h->annotation_removals;
		f->gone = FPDFPage_GetAnnotIndex(f->ph->page, f->annot) < 0;
	}
	s->form = pdfium_page_form(f->ph);
	s->annot = f->annot;
	if (f->gone || FPDFAnnot_GetSubtype(s->annot) != FPDF_ANNOT_WIDGET) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception,
			"The form field is gone: its widget was removed or its page flattened", 0);
		return false;
	}
	f->ph->h->fill = (pdfium_fill) {f->ph->page, f->ph->index, NULL, 0, false};
	f->ph->h->form_info.FFI_GetPage = fill_get_page;
	return true;
}

static void field_leave(field_span *s)
{
	pdfium_doc_handle *h = s->ph->h;
	pdfium_fill fill = h->fill;

	h->form_info.FFI_GetPage = NULL;
	h->fill = (pdfium_fill) {0};
	for (int i = 0; i < fill.count; i++) {
		if (fill.pages[i]) {
			FORM_OnBeforeClosePage(fill.pages[i], h->form);
			FPDF_ClosePage(fill.pages[i]);
		}
	}
	if (fill.pages) {
		efree(fill.pages);
	}
	pdfium_leave();
}

static void field_string_return(zval *self, zval *return_value, pdfium_utf16le_getter get, int event, bool nullable)
{
	field_span s;
	size_t used = 0;
	bool oom = false;

	if (!field_enter(self, &s)) {
		RETURN_THROWS();
	}
	s.event = event;
	zend_string *str = pdfium_utf16le_fetch_under_limit(get, &s, &used, &oom);

	field_leave(&s);
	if (oom) {
		pdfium_memory_throw("reading the form field");
		RETURN_THROWS();
	}
	if (str) {
		RETURN_STR(str);
	}
	if (nullable) {
		RETURN_NULL();
	}
	RETURN_EMPTY_STRING();
}

static void string_method(INTERNAL_FUNCTION_PARAMETERS, pdfium_utf16le_getter get, bool nullable)
{
	ZEND_PARSE_PARAMETERS_NONE();
	field_string_return(ZEND_THIS, return_value, get, 0, nullable);
}

ZEND_METHOD(Pdfium_Document, formType)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	int type = FPDF_GetFormType(pdfium_this_document(ZEND_THIS)->doc);

	pdfium_leave();
	RETURN_OBJ_COPY(zend_enum_get_case_cstr(pdfium_ce_form_type, PDFIUM_CASE_NAME(form_type_cases, type)));
}

static bool xfa_read_packet(FPDF_DOCUMENT doc, int index, size_t rest, zval *packets)
{
	unsigned long name_len = FPDF_GetXFAPacketName(doc, index, NULL, 0);
	unsigned long content_len = 0, actual_len = 0;

	if (name_len == 0 || !FPDF_GetXFAPacketContent(doc, index, NULL, 0, &content_len)) {
		return true;
	}
	if (!pdfium_memory_fits(rest + name_len + content_len)) {
		return false;
	}
	zend_string *name = zend_string_alloc(name_len, 0);
	zend_string *content = zend_string_alloc(content_len, 0);
	unsigned long got_name = FPDF_GetXFAPacketName(doc, index, ZSTR_VAL(name), name_len);

	if (!got_name || got_name > name_len ||
		(content_len &&
			(!FPDF_GetXFAPacketContent(doc, index, ZSTR_VAL(content), content_len, &actual_len) ||
				actual_len > content_len))) {
		zend_string_efree(name);
		zend_string_efree(content);
		return true;
	}
	ZSTR_LEN(name) = got_name - (ZSTR_VAL(name)[got_name - 1] == '\0');
	ZSTR_VAL(name)[ZSTR_LEN(name)] = '\0';
	ZSTR_LEN(content) = actual_len;
	ZSTR_VAL(content)[actual_len] = '\0';

	zval zv;

	object_init_ex(&zv, pdfium_ce_xfa_packet);
	PDFIUM_SET_STR(Z_OBJ(zv), "name", name);
	PDFIUM_SET_STR(Z_OBJ(zv), "content", content);
	add_next_index_zval(packets, &zv);
	return true;
}

ZEND_METHOD(Pdfium_Document, xfaPackets)
{
	FPDF_DOCUMENT doc = pdfium_this_document(ZEND_THIS)->doc;
	size_t per_entry = sizeof(Bucket) + sizeof(zend_object) + 2 * sizeof(zval) + 2 * sizeof(zend_string);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	int count = FPDF_GetXFAPacketCount(doc);

	if (count <= 0) {
		pdfium_leave();
		RETURN_EMPTY_ARRAY();
	}
	bool fits = pdfium_memory_fits((size_t) count * per_entry);

	array_init(return_value);
	for (int i = 0; fits && i < count; i++) {
		fits = xfa_read_packet(doc, i, (size_t) (count - i) * per_entry, return_value);
	}
	pdfium_leave_or_throw(return_value, fits ? NULL : "reading the document's XFA packets");
}

ZEND_METHOD(Pdfium_Page, formFields)
{
	pdfium_page *p = pdfium_page_from_obj(Z_OBJ_P(ZEND_THIS));
	pdfium_page_handle *ph = p->ph;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	if (!pdfium_page_form(ph)) {
		pdfium_leave();
		RETURN_EMPTY_ARRAY();
	}
	int count = MAX(FPDFPage_GetAnnotCount(ph->page), 0);
	bool fits = pdfium_memory_fits((size_t) count * (sizeof(pdfium_form_field) + 2 * sizeof(zval)));

	array_init(return_value);
	for (int i = 0; fits && i < count; i++) {
		FPDF_ANNOTATION a = FPDFPage_GetAnnot(ph->page, i);
		zval zv;

		if (!a) {
			continue;
		}
		if (FPDFAnnot_GetSubtype(a) != FPDF_ANNOT_WIDGET) {
			FPDFPage_CloseAnnot(a);
			continue;
		}
		ZVAL_OBJ(&zv, field_new(p, a));
		add_next_index_zval(return_value, &zv);
	}
	pdfium_leave_or_throw(return_value, fits ? NULL : "reading the form fields");
}

ZEND_METHOD(Pdfium_Page, flatten)
{
	bool for_print = false;
	pdfium_page *p = pdfium_page_from_obj(Z_OBJ_P(ZEND_THIS));

	ZEND_PARSE_PARAMETERS_START(0, 1)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(for_print)
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	pdfium_page_handle *ph = p->ph;

	if (!pdfium_page_prepare_rewrite(ph)) {
		RETURN_THROWS();
	}
	if (FPDF_GetFormType(ph->h->doc) != FORMTYPE_NONE) {
		pdfium_page_form(ph);
	}
	if (ph->form_loaded) {
		FORM_OnBeforeClosePage(ph->page, ph->h->form);
		ph->form_loaded = false;
	}
	int result = FPDFPage_Flatten(ph->page, for_print ? FLAT_PRINT : FLAT_NORMALDISPLAY);

	if (result == FLATTEN_SUCCESS) {
		ph->h->annotation_removals++;
		// Pages sharing this copy keep the old content; this Page moves to a fresh one.
		if (!pdfium_page_rewrite_done(p, "flattened")) {
			RETURN_THROWS();
		}
		RETURN_TRUE;
	}
	pdfium_leave();
	pdfium_doc_drop_holds(ph->h, false);
	if (result == FLATTEN_NOTHINGTODO) {
		RETURN_FALSE;
	}
	zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot flatten page %d", ph->index);
	RETURN_THROWS();
}

typedef struct {
	int mask;
	int required_type;
	const char *name;
	const char *action;
} field_flag_spec;

static const field_flag_spec field_flags[] = {
	{FPDF_FORMFLAG_READONLY, -1, "readOnly", NULL},
	{FPDF_FORMFLAG_REQUIRED, -1, "required", NULL},
	{FPDF_FORMFLAG_NOEXPORT, -1, "noExport", NULL},
	{FPDF_FORMFLAG_TEXT_MULTILINE, FPDF_FORMFIELD_TEXTFIELD, "multiline", "set the multiline flag of"},
	{FPDF_FORMFLAG_TEXT_PASSWORD, FPDF_FORMFIELD_TEXTFIELD, "password", "set the password flag of"},
	{FPDF_FORMFLAG_CHOICE_EDIT, FPDF_FORMFIELD_COMBOBOX, "editable", "set the editable flag of"},
	{FPDF_FORMFLAG_CHOICE_MULTI_SELECT, FPDF_FORMFIELD_LISTBOX, "multiSelect", "set the multiSelect flag of"},
};

enum { FIELD_FLAG_COUNT = sizeof(field_flags) / sizeof(field_flags[0]) };

ZEND_METHOD(Pdfium_FormField, flags)
{
	field_span s;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);
	int bits = FPDFAnnot_GetFormFieldFlags(s.form, s.annot);

	field_leave(&s);
	object_init_ex(return_value, pdfium_ce_form_field_flags);
	for (size_t i = 0; i < FIELD_FLAG_COUNT; i++) {
		bool on =
			(field_flags[i].required_type < 0 || type == field_flags[i].required_type) && (bits & field_flags[i].mask);

		zend_update_property_bool(pdfium_ce_form_field_flags, Z_OBJ_P(return_value), field_flags[i].name,
			strlen(field_flags[i].name), on);
	}
}

ZEND_METHOD(Pdfium_FormField, options)
{
	field_span s;
	bool oom;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);
	int count = type == FPDF_FORMFIELD_COMBOBOX || type == FPDF_FORMFIELD_LISTBOX
		? MAX(FPDFAnnot_GetOptionCount(s.form, s.annot), 0)
		: 0;
	size_t per_entry = sizeof(zend_object) + 4 * sizeof(zval);

	oom = !pdfium_memory_fits((size_t) count * per_entry);
	array_init(return_value);
	for (s.option = 0; !oom && s.option < count; s.option++) {
		size_t used = (size_t) (count - s.option) * per_entry;
		zend_string *label = pdfium_utf16le_fetch_under_limit(option_label_get, &s, &used, &oom);
		zval zv;

		object_init_ex(&zv, pdfium_ce_form_field_option);
		PDFIUM_SET_STR(Z_OBJ(zv), "label", label ? label : ZSTR_EMPTY_ALLOC());
		PDFIUM_SET_BOOL(Z_OBJ(zv), "selected", FPDFAnnot_IsOptionSelected(s.form, s.annot, s.option));
		add_next_index_zval(return_value, &zv);
	}
	field_leave(&s);
	if (oom) {
		zval_ptr_dtor(return_value);
		ZVAL_NULL(return_value);
		pdfium_memory_throw("reading the form field options");
	}
}

static void wrong_type(const char *action, int type, const char *tail)
{
	const char *name = PDFIUM_CASE_NAME(field_type_cases, type);

	zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot %s %s %s field%s", action,
		strchr("AEIOU", name[0]) ? "an" : "a", name, tail);
}

ZEND_METHOD(Pdfium_FormField, setFlags)
{
	bool flags[FIELD_FLAG_COUNT] = {0};
	bool is_null[FIELD_FLAG_COUNT] = {true, true, true, true, true, true, true};
	field_span s;

	ZEND_PARSE_PARAMETERS_START(0, FIELD_FLAG_COUNT)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL_OR_NULL(flags[0], is_null[0])
	Z_PARAM_BOOL_OR_NULL(flags[1], is_null[1])
	Z_PARAM_BOOL_OR_NULL(flags[2], is_null[2])
	Z_PARAM_BOOL_OR_NULL(flags[3], is_null[3])
	Z_PARAM_BOOL_OR_NULL(flags[4], is_null[4])
	Z_PARAM_BOOL_OR_NULL(flags[5], is_null[5])
	Z_PARAM_BOOL_OR_NULL(flags[6], is_null[6])
	ZEND_PARSE_PARAMETERS_END();

	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);
	const char *bad_action = NULL;
	bool any = false;

	for (size_t i = 0; i < FIELD_FLAG_COUNT; i++) {
		if (is_null[i]) {
			continue;
		}
		any = true;
		if (field_flags[i].required_type >= 0 && type != field_flags[i].required_type) {
			bad_action = field_flags[i].action;
			break;
		}
	}
	if (bad_action || !any) {
		field_leave(&s);
		if (bad_action) {
			wrong_type(bad_action, type, "");
			RETURN_THROWS();
		}
		return;
	}
	int bits = FPDFAnnot_GetFormFieldFlags(s.form, s.annot);

	for (size_t i = 0; i < FIELD_FLAG_COUNT; i++) {
		if (!is_null[i]) {
			bits = flags[i] ? (bits | field_flags[i].mask) : (bits & ~field_flags[i].mask);
		}
	}
	bool ok = FPDFAnnot_SetFormFieldFlags(s.form, s.annot, bits);

	field_leave(&s);
	if (!ok) {
		zend_throw_exception(pdfium_ce_exception, "Cannot set the form field's flags", 0);
	}
}

static void field_edit_end(const field_span *s)
{
	FORM_ForceToKillFocus(s->form);
}

ZEND_METHOD(Pdfium_FormField, setValue)
{
	zend_string *value;
	field_span s;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_STR(value)
	ZEND_PARSE_PARAMETERS_END();

	unsigned short *units = pdfium_utf16_arg(value, 1, "converting the form field value");

	if (!units) {
		RETURN_THROWS();
	}
	if (!field_enter(ZEND_THIS, &s)) {
		efree(units);
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);
	bool combo = type == FPDF_FORMFIELD_COMBOBOX;
	bool takes_text = type == FPDF_FORMFIELD_TEXTFIELD ||
		(combo && (FPDFAnnot_GetFormFieldFlags(s.form, s.annot) & FPDF_FORMFLAG_CHOICE_EDIT));
	const char *fail = NULL;

	if (takes_text) {
		s.ph->h->fill.editing = true;
		if (FORM_SetFocusedAnnot(s.form, s.annot) && FORM_SelectAllText(s.form, s.ph->page) &&
			FORM_OnChar(s.form, s.ph->page, '\b', 0)) {
			FORM_ReplaceSelection(s.form, s.ph->page, units);
		} else {
			fail = "PDFium refused to edit the field";
		}
		field_edit_end(&s);
	}
	field_leave(&s);
	efree(units);
	if (!takes_text) {
		wrong_type("set the text of", type, combo ? " that is not editable" : "");
		RETURN_THROWS();
	}
	if (fail) {
		zend_throw_exception(pdfium_ce_exception, fail, 0);
	}
}

ZEND_METHOD(Pdfium_FormField, setChecked)
{
	bool checked = true;
	field_span s;

	ZEND_PARSE_PARAMETERS_START(0, 1)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(checked)
	ZEND_PARSE_PARAMETERS_END();

	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);
	bool button = type == FPDF_FORMFIELD_CHECKBOX || type == FPDF_FORMFIELD_RADIOBUTTON;
	const char *fail = NULL;

	if (button && (bool) FPDFAnnot_IsChecked(s.form, s.annot) != checked) {
		s.ph->h->fill.editing = true;
		if (!FORM_SetFocusedAnnot(s.form, s.annot) || !FORM_OnChar(s.form, s.ph->page, ' ', 0)) {
			fail = "PDFium refused to edit the field";
		}
		field_edit_end(&s);
		s.ph->h->fill.editing = false;
		if (!fail && (bool) FPDFAnnot_IsChecked(s.form, s.annot) != checked) {
			fail = FPDFAnnot_GetFormFieldFlags(s.form, s.annot) & FPDF_FORMFLAG_READONLY
				? "PDFium did not change the field; it is read-only"
				: "PDFium did not change the field";
		}
	}
	field_leave(&s);
	if (!button) {
		wrong_type("check or uncheck", type, "");
		RETURN_THROWS();
	}
	if (fail) {
		zend_throw_exception(pdfium_ce_exception, fail, 0);
	}
}

ZEND_METHOD(Pdfium_FormField, select)
{
	zend_long option;
	bool selected = true;
	field_span s;

	ZEND_PARSE_PARAMETERS_START(1, 2)
	Z_PARAM_LONG(option)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(selected)
	ZEND_PARSE_PARAMETERS_END();

	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);
	bool choice = type == FPDF_FORMFIELD_COMBOBOX || type == FPDF_FORMFIELD_LISTBOX;
	int count = choice ? FPDFAnnot_GetOptionCount(s.form, s.annot) : 0;
	bool in_range = option >= 0 && option < count;
	const char *fail = NULL;

	if (in_range) {
		s.ph->h->fill.editing = true;
		if (!FORM_SetFocusedAnnot(s.form, s.annot)) {
			fail = "PDFium refused to edit the field";
		} else if (!FORM_SetIndexSelected(s.form, s.ph->page, (int) option, selected)) {
			fail = "PDFium did not change the selection";
		}
		field_edit_end(&s);
	}
	field_leave(&s);
	if (!choice) {
		wrong_type("select an option of", type, "");
		RETURN_THROWS();
	}
	if (!in_range) {
		if (count > 0) {
			zend_argument_value_error(1, "must be between 0 and %d", count - 1);
		} else {
			zend_argument_value_error(1, "must be an option index, but the field has no options");
		}
		RETURN_THROWS();
	}
	if (fail) {
		zend_throw_exception(pdfium_ce_exception, fail, 0);
	}
}

ZEND_METHOD(Pdfium_FormField, name)
{
	string_method(INTERNAL_FUNCTION_PARAM_PASSTHRU, name_get, false);
}

ZEND_METHOD(Pdfium_FormField, alternateName)
{
	string_method(INTERNAL_FUNCTION_PARAM_PASSTHRU, alternate_name_get, true);
}

ZEND_METHOD(Pdfium_FormField, value)
{
	string_method(INTERNAL_FUNCTION_PARAM_PASSTHRU, value_get, false);
}

ZEND_METHOD(Pdfium_FormField, exportValue)
{
	string_method(INTERNAL_FUNCTION_PARAM_PASSTHRU, export_value_get, true);
}

ZEND_METHOD(Pdfium_FormField, fontSize)
{
	field_span s;
	float size = 0.0f;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	bool ok = FPDFAnnot_GetFontSize(s.form, s.annot, &size);

	field_leave(&s);
	if (!ok || !zend_finite(size)) {
		RETURN_NULL();
	}
	RETURN_DOUBLE(pdfium_points(size == 0.0f ? 0.0f : size));
}

ZEND_METHOD(Pdfium_FormField, fontColor)
{
	field_span s;
	unsigned int rgba[COLOR_SLOTS] = {0, 0, 0, 255};

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	bool got = FPDFAnnot_GetFontColor(s.form, s.annot, &rgba[0], &rgba[1], &rgba[2]);

	field_leave(&s);
	if (!got) {
		RETURN_NULL();
	}
	pdfium_color_init_clamped(return_value, rgba);
}

ZEND_METHOD(Pdfium_FormField, script)
{
	zend_object *event_obj;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJ_OF_CLASS(event_obj, pdfium_ce_field_event)
	ZEND_PARSE_PARAMETERS_END();

	int idx = PDFIUM_CASE_INDEX(field_event_cases, Z_STR_P(zend_enum_fetch_case_name(event_obj)));

	field_string_return(ZEND_THIS, return_value, script_get, field_event_codes[idx], true);
}

ZEND_METHOD(Pdfium_FormField, type)
{
	field_span s;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int type = FPDFAnnot_GetFormFieldType(s.form, s.annot);

	field_leave(&s);
	RETURN_OBJ_COPY(zend_enum_get_case_cstr(pdfium_ce_form_field_type, PDFIUM_CASE_NAME(field_type_cases, type)));
}

ZEND_METHOD(Pdfium_FormField, isChecked)
{
	field_span s;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	bool checked = FPDFAnnot_IsChecked(s.form, s.annot);

	field_leave(&s);
	RETURN_BOOL(checked);
}

ZEND_METHOD(Pdfium_FormField, rect)
{
	field_span s;
	FS_RECTF r = {0};

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	FPDFAnnot_GetRect(s.annot, &r);
	field_leave(&s);
	pdfium_rect_init(return_value, r.left, r.bottom, r.right, r.top);
}

static void control_method(INTERNAL_FUNCTION_PARAMETERS, bool count)
{
	field_span s;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!field_enter(ZEND_THIS, &s)) {
		RETURN_THROWS();
	}
	int n = count ? FPDFAnnot_GetFormControlCount(s.form, s.annot) : FPDFAnnot_GetFormControlIndex(s.form, s.annot);

	field_leave(&s);
	if (n < 0) {
		zend_throw_exception(pdfium_ce_exception, "Cannot read the field's place in its group", 0);
		RETURN_THROWS();
	}
	RETURN_LONG(n);
}

ZEND_METHOD(Pdfium_FormField, controlIndex)
{
	control_method(INTERNAL_FUNCTION_PARAM_PASSTHRU, false);
}

ZEND_METHOD(Pdfium_FormField, controlCount)
{
	control_method(INTERNAL_FUNCTION_PARAM_PASSTHRU, true);
}

void pdfium_form_field_free_obj(zend_object *obj)
{
	pdfium_form_field *f = pdfium_form_field_from_obj(obj);

	if (f->annot) {
		pdfium_enter_wait();
		FPDFPage_CloseAnnot(f->annot);
		pdfium_leave();
	}
	if (f->ph) {
		pdfium_page_handle_release(f->ph);
	}
	zend_object_std_dtor(obj);
}
