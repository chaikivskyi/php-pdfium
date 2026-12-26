#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include "ext/spl/spl_exceptions.h"
#include "ext/standard/info.h"
#include "zend_enum.h"
#include "zend_interfaces.h"
#include "pdfium_arginfo.h"

zend_class_entry *pdfium_ce_document;
zend_class_entry *pdfium_ce_page;
zend_class_entry *pdfium_ce_page_iterator;
zend_class_entry *pdfium_ce_text_page;
zend_class_entry *pdfium_ce_bitmap;
zend_class_entry *pdfium_ce_bitmap_format;
zend_class_entry *pdfium_ce_line_join;
zend_class_entry *pdfium_ce_line_cap;
zend_class_entry *pdfium_ce_fill_mode;
zend_class_entry *pdfium_ce_path_segment_type;
zend_class_entry *pdfium_ce_path_segment;
zend_class_entry *pdfium_ce_blend_mode;
zend_class_entry *pdfium_ce_render_target;
zend_class_entry *pdfium_ce_attachment;
zend_class_entry *pdfium_ce_attachment_metadata;
zend_class_entry *pdfium_ce_signature;
zend_class_entry *pdfium_ce_annotation;
zend_class_entry *pdfium_ce_page_object;
zend_class_entry *pdfium_ce_text_object;
zend_class_entry *pdfium_ce_text_render_mode;
zend_class_entry *pdfium_ce_font;
zend_class_entry *pdfium_ce_page_x_object;
zend_class_entry *pdfium_ce_font_type;
zend_class_entry *pdfium_ce_path_object;
zend_class_entry *pdfium_ce_image_object;
zend_class_entry *pdfium_ce_color_space;
zend_class_entry *pdfium_ce_image_metadata;
zend_class_entry *pdfium_ce_shading_object;
zend_class_entry *pdfium_ce_unknown_object;
zend_class_entry *pdfium_ce_form_x_object;
zend_class_entry *pdfium_ce_form_field;
zend_class_entry *pdfium_ce_form_type;
zend_class_entry *pdfium_ce_form_field_type;
zend_class_entry *pdfium_ce_field_event;
zend_class_entry *pdfium_ce_form_field_option;
zend_class_entry *pdfium_ce_form_field_flags;
zend_class_entry *pdfium_ce_xfa_packet;
zend_class_entry *pdfium_ce_metadata;
zend_class_entry *pdfium_ce_permissions;
zend_class_entry *pdfium_ce_size;
zend_class_entry *pdfium_ce_page_mode;
zend_class_entry *pdfium_ce_rect;
zend_class_entry *pdfium_ce_color;
zend_class_entry *pdfium_ce_color_scheme;
zend_class_entry *pdfium_ce_matrix;
zend_class_entry *pdfium_ce_char;
zend_class_entry *pdfium_ce_text_match;
zend_class_entry *pdfium_ce_web_link;
zend_class_entry *pdfium_ce_bookmark;
zend_class_entry *pdfium_ce_link;
zend_class_entry *pdfium_ce_quad;
zend_class_entry *pdfium_ce_point;
zend_class_entry *pdfium_ce_border;
zend_class_entry *pdfium_ce_destination;
zend_class_entry *pdfium_ce_action;
zend_class_entry *pdfium_ce_javascript;
zend_class_entry *pdfium_ce_content_mark;
zend_class_entry *pdfium_ce_exception;
zend_class_entry *pdfium_ce_file_exception;
zend_class_entry *pdfium_ce_format_exception;
zend_class_entry *pdfium_ce_password_exception;
zend_class_entry *pdfium_ce_unsupported_exception;
zend_class_entry *pdfium_ce_memory_exception;
zend_class_entry *pdfium_ce_busy_exception;

static zend_object_handlers document_handlers;
static zend_object_handlers page_handlers;
static zend_object_handlers page_iterator_handlers;
static zend_object_handlers text_page_handlers;
static zend_object_handlers bitmap_handlers;
static zend_object_handlers attachment_handlers;
static zend_object_handlers annotation_handlers;
static zend_object_handlers page_object_handlers;
static zend_object_handlers font_handlers;
static zend_object_handlers page_xobject_handlers;
static zend_object_handlers content_mark_handlers;
static zend_object_handlers form_field_handlers;

static zend_object *object_create(zend_class_entry *ce, size_t size, const zend_object_handlers *handlers)
{
	zend_object *obj = (zend_object *) ((char *) zend_object_alloc(size, ce) + handlers->offset);

	zend_object_std_init(obj, ce);
	object_properties_init(obj, ce);
	obj->handlers = handlers;
	return obj;
}

static zend_object *document_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_document), &document_handlers);
}

static zend_object *page_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_page), &page_handlers);
}

static zend_object *page_iterator_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_page_iterator), &page_iterator_handlers);
}

static zend_object *text_page_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_text_page), &text_page_handlers);
}

static zend_object *bitmap_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_bitmap), &bitmap_handlers);
}

static zend_object *attachment_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_attachment), &attachment_handlers);
}

static zend_object *annotation_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_annotation), &annotation_handlers);
}

static zend_object *page_object_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_page_object), &page_object_handlers);
}

static zend_object *font_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_font), &font_handlers);
}

static zend_object *page_xobject_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_page_xobject), &page_xobject_handlers);
}

static zend_object *content_mark_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_content_mark), &content_mark_handlers);
}

static zend_object *form_field_create(zend_class_entry *ce)
{
	return object_create(ce, sizeof(pdfium_form_field), &form_field_handlers);
}

static void init_handlers(zend_object_handlers *h, int offset, zend_object_free_obj_t free_obj)
{
	memcpy(h, &std_object_handlers, sizeof(*h));
	h->offset = offset;
	h->free_obj = free_obj;
	h->clone_obj = NULL;
	h->compare = zend_objects_not_comparable;
}

PHP_INI_BEGIN()
PHP_INI_ENTRY("pdfium.font_paths", "", PHP_INI_SYSTEM, NULL)
PHP_INI_END()

static char **font_paths;

static char **font_paths_parse(const char *value)
{
	static const char sep[] = {DEFAULT_DIR_SEPARATOR, 0};
	size_t entries = 0, n = 0;

	for (const char *p = value; *p; p += strcspn(p, sep)) {
		p += strspn(p, sep);
		entries += *p != '\0';
	}
	if (!entries) {
		return NULL;
	}
	char **paths = pecalloc(entries + 1, sizeof(*paths), 1);

	for (const char *p = value; *p;) {
		p += strspn(p, sep);
		size_t len = strcspn(p, sep);

		if (len) {
			paths[n++] = pestrndup(p, len, 1);
		}
		p += len;
	}
	return paths;
}

static void font_paths_free(void)
{
	if (!font_paths) {
		return;
	}
	for (char **p = font_paths; *p; p++) {
		pefree(*p, 1);
	}
	pefree(font_paths, 1);
	font_paths = NULL;
}

PHP_MINIT_FUNCTION(pdfium)
{
	FPDF_LIBRARY_CONFIG config = {.version = 2};

#ifdef ZTS
	if (type != MODULE_PERSISTENT) {
		php_error_docref(NULL, E_WARNING,
			"pdfium cannot be loaded with dl() on ZTS PHP; load it "
			"with extension=pdfium");
		return FAILURE;
	}
#endif
	ZEND_TSRMLS_CACHE_UPDATE();
	REGISTER_INI_ENTRIES();
	font_paths = font_paths_parse(INI_STR("pdfium.font_paths"));
	config.m_pUserFontPaths = (const char **) font_paths;
	FPDF_InitLibraryWithConfig(&config);
	pdfium_guard_startup();

	register_pdfium_symbols(module_number);
	pdfium_ce_exception = register_class_Pdfium_PdfiumException(spl_ce_RuntimeException);
	pdfium_ce_file_exception = register_class_Pdfium_FileException(pdfium_ce_exception);
	pdfium_ce_format_exception = register_class_Pdfium_FormatException(pdfium_ce_exception);
	pdfium_ce_password_exception = register_class_Pdfium_PasswordException(pdfium_ce_exception);
	pdfium_ce_unsupported_exception = register_class_Pdfium_UnsupportedException(pdfium_ce_exception);
	pdfium_ce_memory_exception = register_class_Pdfium_MemoryException(pdfium_ce_exception);
	pdfium_ce_busy_exception = register_class_Pdfium_BusyException(pdfium_ce_exception);
	pdfium_ce_metadata = register_class_Pdfium_Metadata();
	pdfium_ce_permissions = register_class_Pdfium_Permissions();
	pdfium_ce_size = register_class_Pdfium_Size();
	pdfium_ce_page_mode = register_class_Pdfium_PageMode();
	pdfium_ce_rect = register_class_Pdfium_Rect();
	pdfium_ce_color = register_class_Pdfium_Color();
	pdfium_ce_render_target = register_class_Pdfium_RenderTarget();
	pdfium_ce_color_scheme = register_class_Pdfium_ColorScheme();
	pdfium_ce_matrix = register_class_Pdfium_Matrix();
	pdfium_ce_char = register_class_Pdfium_Char();
	pdfium_ce_text_match = register_class_Pdfium_TextMatch();
	pdfium_ce_web_link = register_class_Pdfium_WebLink();
	pdfium_ce_bookmark = register_class_Pdfium_Bookmark();
	pdfium_ce_link = register_class_Pdfium_Link();
	pdfium_ce_quad = register_class_Pdfium_Quad();
	pdfium_ce_point = register_class_Pdfium_Point();
	pdfium_ce_border = register_class_Pdfium_Border();
	pdfium_ce_destination = register_class_Pdfium_Destination();
	pdfium_ce_action = register_class_Pdfium_Action();
	pdfium_ce_javascript = register_class_Pdfium_JavaScript();
	init_handlers(&content_mark_handlers, XtOffsetOf(pdfium_content_mark, std), pdfium_content_mark_free_obj);
	pdfium_ce_content_mark = register_class_Pdfium_ContentMark();
	pdfium_ce_content_mark->create_object = content_mark_create;
	pdfium_ce_attachment_metadata = register_class_Pdfium_AttachmentMetadata();
	pdfium_ce_signature = register_class_Pdfium_Signature();

	/* Before Document: its getIterator() return type narrows IteratorAggregate's
	 * to PageIterator. */
	init_handlers(&page_iterator_handlers, XtOffsetOf(pdfium_page_iterator, std), pdfium_page_iterator_free_obj);
	pdfium_ce_page_iterator = register_class_Pdfium_PageIterator(zend_ce_iterator);
	pdfium_ce_page_iterator->create_object = page_iterator_create;

	init_handlers(&document_handlers, XtOffsetOf(pdfium_document, std), pdfium_document_free_obj);
	pdfium_ce_document = register_class_Pdfium_Document(zend_ce_countable, zend_ce_aggregate);
	pdfium_ce_document->create_object = document_create;

	init_handlers(&page_handlers, XtOffsetOf(pdfium_page, std), pdfium_page_free_obj);
	pdfium_ce_page = register_class_Pdfium_Page();
	pdfium_ce_page->create_object = page_create;

	init_handlers(&text_page_handlers, XtOffsetOf(pdfium_text_page, std), pdfium_text_page_free_obj);
	pdfium_ce_text_page = register_class_Pdfium_TextPage();
	pdfium_ce_text_page->create_object = text_page_create;

	pdfium_ce_bitmap_format = register_class_Pdfium_BitmapFormat();
	pdfium_ce_color_space = register_class_Pdfium_ColorSpace();
	pdfium_ce_image_metadata = register_class_Pdfium_ImageMetadata();
	pdfium_ce_line_join = register_class_Pdfium_LineJoin();
	pdfium_ce_line_cap = register_class_Pdfium_LineCap();
	pdfium_ce_fill_mode = register_class_Pdfium_FillMode();
	pdfium_ce_path_segment_type = register_class_Pdfium_PathSegmentType();
	pdfium_ce_path_segment = register_class_Pdfium_PathSegment();
	pdfium_ce_blend_mode = register_class_Pdfium_BlendMode();
	init_handlers(&bitmap_handlers, XtOffsetOf(pdfium_bitmap, std), pdfium_bitmap_free_obj);
	pdfium_ce_bitmap = register_class_Pdfium_Bitmap();
	pdfium_ce_bitmap->create_object = bitmap_create;

	init_handlers(&attachment_handlers, XtOffsetOf(pdfium_attachment, std), pdfium_attachment_free_obj);
	pdfium_ce_attachment = register_class_Pdfium_Attachment();
	pdfium_ce_attachment->create_object = attachment_create;

	init_handlers(&annotation_handlers, XtOffsetOf(pdfium_annotation, std), pdfium_annotation_free_obj);
	pdfium_ce_annotation = register_class_Pdfium_Annotation();
	pdfium_ce_annotation->create_object = annotation_create;

	init_handlers(&page_object_handlers, XtOffsetOf(pdfium_page_object, std), pdfium_page_object_free_obj);
	pdfium_ce_page_object = register_class_Pdfium_PageObject();
	pdfium_ce_page_object->create_object = page_object_create;
	pdfium_ce_text_render_mode = register_class_Pdfium_TextRenderMode();
	init_handlers(&font_handlers, XtOffsetOf(pdfium_font, std), pdfium_font_free_obj);
	pdfium_ce_font = register_class_Pdfium_Font();
	pdfium_ce_font->create_object = font_create;
	pdfium_ce_font_type = register_class_Pdfium_FontType();
	pdfium_ce_text_object = register_class_Pdfium_TextObject(pdfium_ce_page_object);
	pdfium_ce_path_object = register_class_Pdfium_PathObject(pdfium_ce_page_object);
	pdfium_ce_image_object = register_class_Pdfium_ImageObject(pdfium_ce_page_object);
	pdfium_ce_shading_object = register_class_Pdfium_ShadingObject(pdfium_ce_page_object);
	pdfium_ce_unknown_object = register_class_Pdfium_UnknownObject(pdfium_ce_page_object);
	pdfium_ce_form_x_object = register_class_Pdfium_FormXObject(pdfium_ce_page_object);
	init_handlers(&page_xobject_handlers, XtOffsetOf(pdfium_page_xobject, std), pdfium_page_xobject_free_obj);
	pdfium_ce_page_x_object = register_class_Pdfium_PageXObject();
	pdfium_ce_page_x_object->create_object = page_xobject_create;

	pdfium_ce_form_type = register_class_Pdfium_FormType();
	pdfium_ce_form_field_type = register_class_Pdfium_FormFieldType();
	pdfium_ce_field_event = register_class_Pdfium_FieldEvent();
	pdfium_ce_form_field_option = register_class_Pdfium_FormFieldOption();
	pdfium_ce_form_field_flags = register_class_Pdfium_FormFieldFlags();
	pdfium_ce_xfa_packet = register_class_Pdfium_XfaPacket();
	init_handlers(&form_field_handlers, XtOffsetOf(pdfium_form_field, std), pdfium_form_field_free_obj);
	pdfium_ce_form_field = register_class_Pdfium_FormField();
	pdfium_ce_form_field->create_object = form_field_create;

	if (!pdfium_text_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/text.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_matrix_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/matrix.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_navigation_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/navigation.c "
			"do not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_attachment_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/attachment.c "
			"do not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_javascript_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/javascript.c "
			"do not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_path_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/path.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_image_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/image.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_signature_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/signature.c "
			"do not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_annotation_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/annotation.c "
			"do not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_form_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/form.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_info_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/info.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_color_scheme_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/color.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	if (!pdfium_color_slots_match()) {
		zend_error(E_CORE_WARNING,
			"pdfium: the property slots in src/color.c do "
			"not match pdfium.stub.php");
		return FAILURE;
	}
	return SUCCESS;
}

PHP_MSHUTDOWN_FUNCTION(pdfium)
{
	FPDF_DestroyLibrary();
	font_paths_free();
	UNREGISTER_INI_ENTRIES();
	return SUCCESS;
}

PHP_RINIT_FUNCTION(pdfium)
{
#ifdef ZTS
	ZEND_TSRMLS_CACHE_UPDATE();
#endif
	pdfium_io_request_start();
	pdfium_live_marks_request_start();
	return SUCCESS;
}

PHP_MINFO_FUNCTION(pdfium)
{
	php_info_print_table_start();
	php_info_print_table_row(2, "pdfium support", "enabled");
	php_info_print_table_row(2, "Extension version", PHP_PDFIUM_VERSION);
	php_info_print_table_row(2, "PDFium version", "chromium/" ZEND_TOSTR(PHP_PDFIUM_BUILD));
	php_info_print_table_end();
	DISPLAY_INI_ENTRIES();
}

static const zend_module_dep pdfium_deps[] = {ZEND_MOD_REQUIRED("spl") ZEND_MOD_END};

zend_module_entry pdfium_module_entry = {STANDARD_MODULE_HEADER_EX, NULL, pdfium_deps, "pdfium", NULL,
	PHP_MINIT(pdfium), PHP_MSHUTDOWN(pdfium), PHP_RINIT(pdfium), NULL, PHP_MINFO(pdfium), PHP_PDFIUM_VERSION,
	STANDARD_MODULE_PROPERTIES};

#ifdef COMPILE_DL_PDFIUM
#ifdef ZTS
ZEND_TSRMLS_CACHE_DEFINE()
#endif
ZEND_GET_MODULE(pdfium)
#endif
