#ifndef PHP_PDFIUM_H
#define PHP_PDFIUM_H

#include "php.h"
#include "zend_smart_str.h"

#include <fpdfview.h>
#include <fpdf_formfill.h>
#include <fpdf_progressive.h>

#define PHP_PDFIUM_VERSION "0.7.0"
#define PDFIUM_QUAD_BYTES 256

extern zend_module_entry pdfium_module_entry;
#define phpext_pdfium_ptr &pdfium_module_entry

#if defined(ZTS) && defined(COMPILE_DL_PDFIUM)
ZEND_TSRMLS_CACHE_EXTERN()
#endif

typedef struct pdfium_local_file {
	FPDF_FILEACCESS access;
	int fd;
	bool read_failed;
	struct pdfium_local_file *next;
} pdfium_local_file;

typedef struct {
	FPDF_PAGE page;
	int page_index;
	FPDF_PAGE *pages;
	int count;
	bool editing;
} pdfium_fill;

typedef struct {
	struct pdfium_page_handle *ph;
	FPDF_TEXTPAGE tp;
	bool stale;
} pdfium_text_cache;

typedef struct pdfium_annotation pdfium_annotation;

typedef struct pdfium_doc_handle {
	FPDF_DOCUMENT doc;
	FPDF_FORMHANDLE form;
	bool form_tried;
	FPDF_FORMFILLINFO form_info;
	pdfium_fill fill;
	zend_string *buffer;
	pdfium_local_file file;
	uint32_t refs;
	uint64_t attachment_changes;
	struct pdfium_page_handle *pages;
	pdfium_annotation *parsed_annotations;
	pdfium_text_cache text_cache;
	uint64_t annotation_removals;
	uint64_t form_changes;
	HashTable objects;
	bool document_alive;
} pdfium_doc_handle;

typedef enum { PDFIUM_PAGE_PLACED, PDFIUM_PAGE_DELETED, PDFIUM_PAGE_LOST } pdfium_page_state;

typedef struct pdfium_page_handle {
	pdfium_doc_handle *h;
	FPDF_PAGE page;
	bool form_loaded;
	const char *replaced_by;
	uint64_t form_changes;
	uint32_t refs;
	int index;
	pdfium_page_state state;
	bool dirty, held, may_have_empty_images;
	bool outdated;
	uint64_t text_removals;
	struct pdfium_page_handle *prev, *next;
} pdfium_page_handle;

enum { RECT_LEFT, RECT_BOTTOM, RECT_RIGHT, RECT_TOP, RECT_SLOTS };
enum { COLOR_SLOTS = 4 };
enum {
	COLOR_SCHEME_PATH_FILL,
	COLOR_SCHEME_PATH_STROKE,
	COLOR_SCHEME_TEXT_FILL,
	COLOR_SCHEME_TEXT_STROKE,
	COLOR_SCHEME_SLOTS
};
enum { POINT_X, POINT_Y, POINT_SLOTS };
enum { MATRIX_A, MATRIX_B, MATRIX_C, MATRIX_D, MATRIX_E, MATRIX_F, MATRIX_SLOTS };

typedef struct {
	pdfium_doc_handle *h;
	zend_object std;
} pdfium_document;
typedef struct {
	pdfium_page_handle *ph;
	zend_object std;
} pdfium_page;
typedef struct {
	pdfium_doc_handle *h;
	int index;
	zval current;
	zend_object std;
} pdfium_page_iterator;
typedef struct {
	unsigned char *pixels;
	int width, height, stride, format;
	bool has_transform;
	double to_page[MATRIX_SLOTS];
	double to_pixel[MATRIX_SLOTS];
	zend_object std;
} pdfium_bitmap;
typedef struct {
	pdfium_page_handle *ph;
	FPDF_TEXTPAGE tp;
	uint64_t text_removals;
	zend_object std;
} pdfium_text_page;
typedef struct {
	pdfium_doc_handle *h;
	FPDF_ATTACHMENT att;
	int index;
	uint64_t changes;
	zend_object *owner;
	zend_object std;
} pdfium_attachment;
struct pdfium_annotation {
	pdfium_page_handle *ph;
	FPDF_ANNOTATION annot;
	uint64_t removals;
	bool removed;
	bool parsed, stale, had_value;
	zend_ulong digest;
	pdfium_annotation *prev, *next;
	zend_object std;
};

// On a page (ph), in an annotation (annot), inside a form XObject (parent), or detached (none). Each pointer holds a
// ref. tracked is false for newly created objects not yet inserted onto a page.
typedef struct pdfium_object_record {
	FPDF_PAGEOBJECT obj;
	pdfium_doc_handle *h;
	pdfium_page_handle *ph;
	pdfium_annotation *annot;
	struct pdfium_object_record *parent;
	uint32_t refs;
	bool tracked;
} pdfium_object_record;

static inline bool pdfium_object_record_detached(const pdfium_object_record *r)
{
	return !r->ph && !r->annot && !r->parent;
}

typedef struct {
	pdfium_object_record *rec;
	zend_object std;
} pdfium_page_object;
typedef struct {
	FPDF_FONT font;
	pdfium_doc_handle *h;
	pdfium_object_record *rec;
	zend_object std;
} pdfium_font;
typedef struct {
	FPDF_XOBJECT xobject;
	pdfium_doc_handle *h;
	zend_object std;
} pdfium_page_xobject;
typedef struct pdfium_content_mark {
	pdfium_object_record *rec;
	FPDF_PAGEOBJECTMARK mark;
	bool unchecked;
	struct pdfium_content_mark *prev, *next;
	zend_object std;
} pdfium_content_mark;
typedef struct {
	pdfium_page_handle *ph;
	FPDF_ANNOTATION annot;
	uint64_t removals;
	bool gone;
	zend_object std;
} pdfium_form_field;

typedef struct {
	smart_str s;
	bool oom;
} pdfium_buf;
typedef struct {
	int index;
	int order;
} pdfium_moved_page;

extern zend_class_entry *pdfium_ce_document;
extern zend_class_entry *pdfium_ce_page;
extern zend_class_entry *pdfium_ce_page_iterator;
extern zend_class_entry *pdfium_ce_text_page;
extern zend_class_entry *pdfium_ce_bitmap;
extern zend_class_entry *pdfium_ce_bitmap_format;
extern zend_class_entry *pdfium_ce_line_join;
extern zend_class_entry *pdfium_ce_line_cap;
extern zend_class_entry *pdfium_ce_fill_mode;
extern zend_class_entry *pdfium_ce_path_segment_type;
extern zend_class_entry *pdfium_ce_path_segment;
extern zend_class_entry *pdfium_ce_blend_mode;
extern zend_class_entry *pdfium_ce_render_target;
extern zend_class_entry *pdfium_ce_attachment;
extern zend_class_entry *pdfium_ce_attachment_metadata;
extern zend_class_entry *pdfium_ce_javascript;
extern zend_class_entry *pdfium_ce_content_mark;
extern zend_class_entry *pdfium_ce_signature;
extern zend_class_entry *pdfium_ce_annotation;
extern zend_class_entry *pdfium_ce_page_object;
extern zend_class_entry *pdfium_ce_text_object;
extern zend_class_entry *pdfium_ce_text_render_mode;
extern zend_class_entry *pdfium_ce_font;
extern zend_class_entry *pdfium_ce_page_x_object;
extern zend_class_entry *pdfium_ce_font_type;
extern zend_class_entry *pdfium_ce_path_object;
extern zend_class_entry *pdfium_ce_image_object;
extern zend_class_entry *pdfium_ce_color_space;
extern zend_class_entry *pdfium_ce_image_metadata;
extern zend_class_entry *pdfium_ce_shading_object;
extern zend_class_entry *pdfium_ce_unknown_object;
extern zend_class_entry *pdfium_ce_form_x_object;
extern zend_class_entry *pdfium_ce_form_field;
extern zend_class_entry *pdfium_ce_form_type;
extern zend_class_entry *pdfium_ce_form_field_type;
extern zend_class_entry *pdfium_ce_field_event;
extern zend_class_entry *pdfium_ce_form_field_option;
extern zend_class_entry *pdfium_ce_form_field_flags;
extern zend_class_entry *pdfium_ce_xfa_packet;
extern zend_class_entry *pdfium_ce_metadata;
extern zend_class_entry *pdfium_ce_permissions;
extern zend_class_entry *pdfium_ce_size;
extern zend_class_entry *pdfium_ce_page_mode;
extern zend_class_entry *pdfium_ce_rect;
extern zend_class_entry *pdfium_ce_color;
extern zend_class_entry *pdfium_ce_color_scheme;
extern zend_class_entry *pdfium_ce_matrix;
extern zend_class_entry *pdfium_ce_char;
extern zend_class_entry *pdfium_ce_text_match;
extern zend_class_entry *pdfium_ce_web_link;
extern zend_class_entry *pdfium_ce_bookmark;
extern zend_class_entry *pdfium_ce_link;
extern zend_class_entry *pdfium_ce_quad;
extern zend_class_entry *pdfium_ce_point;
extern zend_class_entry *pdfium_ce_border;
extern zend_class_entry *pdfium_ce_destination;
extern zend_class_entry *pdfium_ce_action;
extern zend_class_entry *pdfium_ce_exception;
extern zend_class_entry *pdfium_ce_file_exception;
extern zend_class_entry *pdfium_ce_format_exception;
extern zend_class_entry *pdfium_ce_password_exception;
extern zend_class_entry *pdfium_ce_unsupported_exception;
extern zend_class_entry *pdfium_ce_memory_exception;
extern zend_class_entry *pdfium_ce_busy_exception;

#ifdef ZTS
bool pdfium_enter(void);
void pdfium_enter_wait(void);
void pdfium_leave(void);
void pdfium_guard_startup(void);
#else
static inline bool pdfium_enter(void)
{
	return true;
}
static inline void pdfium_enter_wait(void)
{
}
static inline void pdfium_leave(void)
{
}
static inline void pdfium_guard_startup(void)
{
}
#endif

static inline pdfium_document *pdfium_document_from_obj(zend_object *obj)
{
	return (pdfium_document *) ((char *) obj - XtOffsetOf(pdfium_document, std));
}

static inline pdfium_doc_handle *pdfium_this_document(zval *self)
{
	return pdfium_document_from_obj(Z_OBJ_P(self))->h;
}

static inline pdfium_page *pdfium_page_from_obj(zend_object *obj)
{
	return (pdfium_page *) ((char *) obj - XtOffsetOf(pdfium_page, std));
}

static inline pdfium_page_handle *pdfium_this_page(zval *self)
{
	return pdfium_page_from_obj(Z_OBJ_P(self))->ph;
}

static inline pdfium_page_iterator *pdfium_page_iterator_from_obj(zend_object *obj)
{
	return (pdfium_page_iterator *) ((char *) obj - XtOffsetOf(pdfium_page_iterator, std));
}

static inline pdfium_text_page *pdfium_text_page_from_obj(zend_object *obj)
{
	return (pdfium_text_page *) ((char *) obj - XtOffsetOf(pdfium_text_page, std));
}

static inline pdfium_bitmap *pdfium_bitmap_from_obj(zend_object *obj)
{
	return (pdfium_bitmap *) ((char *) obj - XtOffsetOf(pdfium_bitmap, std));
}

static inline pdfium_attachment *pdfium_attachment_from_obj(zend_object *obj)
{
	return (pdfium_attachment *) ((char *) obj - XtOffsetOf(pdfium_attachment, std));
}

static inline pdfium_annotation *pdfium_annotation_from_obj(zend_object *obj)
{
	return (pdfium_annotation *) ((char *) obj - XtOffsetOf(pdfium_annotation, std));
}

static inline pdfium_page_object *pdfium_page_object_from_obj(zend_object *obj)
{
	return (pdfium_page_object *) ((char *) obj - XtOffsetOf(pdfium_page_object, std));
}

static inline pdfium_page_xobject *pdfium_page_xobject_from_obj(zend_object *obj)
{
	return (pdfium_page_xobject *) ((char *) obj - XtOffsetOf(pdfium_page_xobject, std));
}

static inline pdfium_font *pdfium_font_from_obj(zend_object *obj)
{
	return (pdfium_font *) ((char *) obj - XtOffsetOf(pdfium_font, std));
}

static inline pdfium_content_mark *pdfium_content_mark_from_obj(zend_object *obj)
{
	return (pdfium_content_mark *) ((char *) obj - XtOffsetOf(pdfium_content_mark, std));
}

static inline pdfium_form_field *pdfium_form_field_from_obj(zend_object *obj)
{
	return (pdfium_form_field *) ((char *) obj - XtOffsetOf(pdfium_form_field, std));
}

pdfium_doc_handle *pdfium_doc_handle_create(zend_string *buffer);
zend_object *pdfium_document_new(pdfium_doc_handle *h);
void pdfium_doc_handle_addref(pdfium_doc_handle *h);
void pdfium_doc_handle_release(pdfium_doc_handle *h);
FPDF_FORMHANDLE pdfium_doc_handle_form(pdfium_doc_handle *h);
void pdfium_document_free_obj(zend_object *obj);
bool pdfium_page_size_args(const double *size, float *sides);

void pdfium_page_handle_addref(pdfium_page_handle *ph);
FPDF_FORMHANDLE pdfium_page_form(pdfium_page_handle *ph);
int pdfium_page_rotation(FPDF_PAGE page);
void pdfium_page_handle_release(pdfium_page_handle *ph);
void pdfium_page_close_text_cache(pdfium_page_handle *ph);
void pdfium_doc_outdate_text_cache(pdfium_doc_handle *h);
void pdfium_page_outdate_text_cache(pdfium_page_handle *ph);
FPDF_TEXTPAGE pdfium_page_text_cache(pdfium_page_handle *ph);
bool pdfium_page_rewrite_done(pdfium_page *p, const char *reason);
bool pdfium_page_usable(pdfium_page_handle *ph);
bool pdfium_page_handle_enter(pdfium_page_handle *ph);
bool pdfium_page_check_unreplaced(const pdfium_page_handle *ph);
bool pdfium_page_enter(zval *self);
void pdfium_text_page_free_obj(zend_object *obj);
bool pdfium_text_slots_match(void);
bool pdfium_matrix_slots_match(void);
zend_object *pdfium_page_new(pdfium_doc_handle *h);
zend_object *pdfium_page_attach(zend_object *obj, FPDF_PAGE page, int index);
zend_object *pdfium_page_load(pdfium_doc_handle *h, zend_long index, int *page_count);
bool pdfium_page_live(pdfium_page_handle *ph);
void pdfium_pages_deleted(pdfium_doc_handle *h, int index);
void pdfium_pages_inserted(pdfium_doc_handle *h, int index, int count);
void pdfium_pages_moved(pdfium_doc_handle *h, const pdfium_moved_page *sorted, int count, int to);
void pdfium_pages_lost(pdfium_doc_handle *h);
zend_object *pdfium_page_iterator_create(pdfium_doc_handle *h);
void pdfium_page_free_obj(zend_object *obj);
void pdfium_page_iterator_free_obj(zend_object *obj);
double pdfium_points(float value);
float pdfium_float_side(double value);
bool pdfium_rect_sides(const zval *zr, double *sides);
const char *pdfium_rect_fault(const zval *zr, double *sides);
bool pdfium_args_finite(const double *args, uint32_t count);
bool pdfium_coords_construct(zval *self, zend_class_entry *ce, const char *const *names, const double *coords,
	uint32_t count);
const char *pdfium_coords_read(const zval *zv, double *coords, int count, const char *unset, const char *infinite);
const char *pdfium_coords_fault(const zval *zv, double *coords, int count);
zval *pdfium_slot(zend_object *obj, int index);
void pdfium_point_init(zval *zv, float x, float y);
void pdfium_rect_init(zval *zv, double x1, double y1, double x2, double y2);
void pdfium_color_init(zval *zv, const zend_long *rgba);
void pdfium_color_init_clamped(zval *zv, const unsigned int *rgba);
bool pdfium_color_args(INTERNAL_FUNCTION_PARAMETERS, zend_long *rgba, bool with_alpha);
const char *pdfium_color_fault(const zval *zv, unsigned char *rgba);
const char *pdfium_color_scheme_fault(const zval *zv, FPDF_COLORSCHEME *out);
bool pdfium_color_slots_match(void);
bool pdfium_color_scheme_slots_match(void);
bool pdfium_matrix_arg(const zval *zv, uint32_t arg, double *m);
FS_MATRIX pdfium_matrix_to_fs(const double *m);
void pdfium_matrix_init(zval *zv, const double *m);
void pdfium_matrix_init_fs(zval *zv, const FS_MATRIX *m);
bool pdfium_doubles_finite(const double *values, int count);
bool pdfium_fits_float(double v);
bool pdfium_result_finite(const double *values, int count);
void pdfium_matrix_product(const double *first, const double *second, double *out);
void pdfium_matrix_map(const double *m, double x, double y, double *out);
bool pdfium_matrix_invert(const double *m, double *out);
bool pdfium_slots_named(zend_class_entry *ce, const char *names);
void pdfium_leave_or_throw(zval *return_value, const char *oom);
void pdfium_index_error(uint32_t arg, int count, const char *one, const char *none);
bool pdfium_int_arg(zend_long v, uint32_t arg);
bool pdfium_float_arg(double v, uint32_t arg);
bool pdfium_c_string_arg(const zend_string *s, uint32_t arg);
bool pdfium_parse_key(INTERNAL_FUNCTION_PARAMETERS, zend_string **key);
const char *pdfium_value_type_name(FPDF_OBJECT_TYPE type);
bool pdfium_page_index_enter(FPDF_DOCUMENT doc, zend_long index, int *count);

static inline const char *pdfium_case_name(const char *const *names, size_t count, int value)
{
	return value >= 0 && (size_t) value < count ? names[value] : names[0];
}

#define PDFIUM_CASE_NAME(cases, value) pdfium_case_name(cases, sizeof(cases) / sizeof(cases[0]), value)

static inline int pdfium_case_index(const char *const *names, size_t count, const zend_string *name)
{
	for (size_t i = 0; i < count; i++) {
		if (zend_string_equals_cstr(name, names[i], strlen(names[i]))) {
			return (int) i;
		}
	}
	return -1;
}

#define PDFIUM_CASE_INDEX(cases, name) pdfium_case_index(cases, sizeof(cases) / sizeof(cases[0]), name)

typedef enum { PDFIUM_INDEXES_OK, PDFIUM_INDEXES_NO_PAGES, PDFIUM_INDEXES_OUT_OF_RANGE } pdfium_indexes_status;
pdfium_indexes_status pdfium_indexes_from(HashTable *ht, int page_count, int *out);
void pdfium_throw_indexes_error(pdfium_indexes_status status, int page_count, uint32_t arg);
void pdfium_indexes_memory_error(void);
int *pdfium_indexes_checked(HashTable *ht, uint32_t arg, uint32_t *count);
bool pdfium_is_encrypted(pdfium_doc_handle *h);

bool pdfium_info_slots_match(void);

bool pdfium_navigation_slots_match(void);
void pdfium_quad_init(zval *zv, const FS_QUADPOINTSF *q);
bool pdfium_link_build(zval *zv, FPDF_DOCUMENT doc, FPDF_LINK link);

void pdfium_bitmap_free_obj(zend_object *obj);
void pdfium_bitmap_from_fpdf(zval *return_value, FPDF_BITMAP bmp, const char *what);
typedef enum { PDFIUM_SCALE_OK, PDFIUM_SCALE_SIDE, PDFIUM_SCALE_TOTAL, PDFIUM_SCALE_MEMORY } pdfium_scale_status;
pdfium_scale_status pdfium_bitmap_scaled_bounds_check(float left, float bottom, float right, float top, float scale,
	int *out_w, int *out_h);
void pdfium_bitmap_scaled_bounds_throw(pdfium_scale_status status, int w, int h, uint32_t arg, const char *what,
	const char *oom_what);
bool pdfium_png_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format);
bool pdfium_jpeg_header_ok(const unsigned char *data, size_t len);
bool pdfium_image_obj_is_empty(FPDF_PAGEOBJECT obj);

static inline bool pdfium_is_jpeg_magic(const unsigned char *data, size_t len)
{
	return len >= 2 && data[0] == 0xFF && data[1] == 0xD8;
}

static inline bool pdfium_is_png_magic(const unsigned char *data, size_t len)
{
	static const unsigned char sig[8] = {0x89, 'P', 'N', 'G', '\r', '\n', 0x1A, '\n'};

	return len >= sizeof(sig) && memcmp(data, sig, sizeof(sig)) == 0;
}

void pdfium_attachment_free_obj(zend_object *obj);
bool pdfium_attachment_slots_match(void);
zend_object *pdfium_attachment_for_annotation(zend_object *annotation);
bool pdfium_attachment_args(zend_string *name, zend_string *contents, zend_string *description, unsigned short **wname,
	unsigned short **wdesc);
void pdfium_attachment_args_free(unsigned short *wname, unsigned short *wdesc);
bool pdfium_attachment_fill(FPDF_ATTACHMENT att, FPDF_DOCUMENT doc, zend_string *contents,
	const unsigned short *description);

bool pdfium_signature_slots_match(void);
void pdfium_annotation_free_obj(zend_object *obj);
FPDF_ATTACHMENT pdfium_annotation_file_enter(zend_object *annotation);
zend_object *pdfium_annotation_new(pdfium_page_handle *ph, FPDF_ANNOTATION annot);
FPDF_ANNOTATION pdfium_annotation_listed(FPDF_PAGE page, FPDF_ANNOTATION annot);
bool pdfium_annotation_check_listed(pdfium_annotation *a);
pdfium_annotation *pdfium_annotation_enter(zend_object *obj);
const char *pdfium_annotation_type_name(FPDF_ANNOTATION_SUBTYPE subtype);
pdfium_annotation *pdfium_annotation_objects_enter(zval *self);
void pdfium_annotation_objects_untrack(pdfium_annotation *a);
void pdfium_annotation_appearance_changed(pdfium_annotation *a);
bool pdfium_annotation_appearance_replaced(pdfium_annotation *a, FPDF_WIDESTRING stream);
void pdfium_annotation_value_changed(pdfium_doc_handle *h);
bool pdfium_annotation_slots_match(void);

void pdfium_page_object_free_obj(zend_object *obj);
void pdfium_font_free_obj(zend_object *obj);
void pdfium_page_xobject_free_obj(zend_object *obj);
void pdfium_font_init(zval *out, pdfium_doc_handle *h, FPDF_FONT font, pdfium_object_record *rec);
FPDF_FONT pdfium_font_enter(zval *self);
bool pdfium_font_size_arg(double size, uint32_t arg, float *out);
void pdfium_content_mark_free_obj(zend_object *obj);
void pdfium_live_marks_request_start(void);
bool pdfium_live_marks_reserve(uint32_t count, size_t extra_bytes);
void pdfium_live_marks_trim(void);
void pdfium_live_marks_track(pdfium_content_mark *m);
void pdfium_live_marks_untrack(pdfium_content_mark *m);
void pdfium_live_marks_note_removal(FPDF_PAGEOBJECTMARK mark);
bool pdfium_live_marks_retire_if_lost(pdfium_content_mark *m);
void pdfium_live_marks_retire_all(FPDF_PAGEOBJECTMARK mark);
void pdfium_uncreated_throw(const zend_object *obj);
pdfium_object_record *pdfium_page_object_enter(zval *self);
pdfium_object_record *pdfium_page_object_insertable(zval *zo, pdfium_doc_handle *h, const char *foreign);
pdfium_object_record *pdfium_page_object_of_annotation(zval *zo, const pdfium_annotation *a);
bool pdfium_object_record_check_alive(const pdfium_object_record *r, const char *noun, const char *owner);
bool pdfium_object_record_enter(pdfium_object_record *r, const char *noun, const char *owner);
bool pdfium_object_record_check_edit(pdfium_object_record *r);
pdfium_object_record *pdfium_page_object_enter_edit(zval *self);
void pdfium_page_object_edit_done(pdfium_object_record *r, bool ok, const char *what);
bool pdfium_page_insert_record(pdfium_page_handle *ph, pdfium_object_record *r, int index);
zend_object *pdfium_page_object_new_record(zend_class_entry *ce, pdfium_object_record *rec);
zend_object *pdfium_page_object_new_standalone(zend_class_entry *ce, FPDF_PAGEOBJECT obj);
zend_object *pdfium_page_object_new_owned(zend_class_entry *ce, pdfium_doc_handle *h, FPDF_PAGEOBJECT obj);
size_t pdfium_object_records_bytes(pdfium_doc_handle *h, int count);
pdfium_object_record *pdfium_object_record_find(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj);
pdfium_object_record *pdfium_object_record_get(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj, pdfium_page_handle *ph,
	pdfium_annotation *annot, pdfium_object_record *parent);
pdfium_object_record *pdfium_object_record_create_standalone(FPDF_PAGEOBJECT obj);
pdfium_object_record *pdfium_object_record_create_owned(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj);
void pdfium_object_record_addref(pdfium_object_record *r);
void pdfium_object_record_release(pdfium_object_record *r);
bool pdfium_object_record_freed(const pdfium_object_record *r);
bool pdfium_object_record_has_mark(const pdfium_object_record *r, FPDF_PAGEOBJECTMARK mark);
pdfium_annotation *pdfium_object_record_annotation(const pdfium_object_record *r);
pdfium_page_handle *pdfium_object_record_page(const pdfium_object_record *r);
void pdfium_object_record_mark_dirty(pdfium_object_record *r);
void pdfium_object_record_detach(pdfium_object_record *r);
void pdfium_object_record_attach(pdfium_object_record *r, pdfium_page_handle *ph);
void pdfium_object_record_attach_annotation(pdfium_object_record *r, pdfium_annotation *a);
void pdfium_object_record_forget(pdfium_object_record *r);
bool pdfium_path_slots_match(void);
typedef FPDF_PATHSEGMENT (*pdfium_segment_getter)(const void *ctx, int index);
const char *pdfium_path_segments_fill(zval *return_value, pdfium_segment_getter get, const void *ctx, int raw_count,
	const char *oom_what);
bool pdfium_image_slots_match(void);

bool pdfium_page_placed_at(const pdfium_page_handle *ph, int index);
pdfium_page_handle *pdfium_page_edited_copy(pdfium_doc_handle *h, int index);
bool pdfium_page_edit_refused(const pdfium_page_handle *ph);
void pdfium_page_edit_refused_throw(const pdfium_page_handle *ph);
bool pdfium_page_prepare_rewrite(pdfium_page_handle *ph);
const char *pdfium_object_lost_on_rewrite(FPDF_DOCUMENT doc, FPDF_PAGE page, FPDF_PAGEOBJECT obj);
bool pdfium_object_colors_to_rgb(FPDF_PAGEOBJECT obj);
FPDF_PAGE pdfium_page_reload(pdfium_page_handle *ph);
void pdfium_page_mark_dirty(pdfium_page_handle *ph);
bool pdfium_page_write_back(pdfium_page_handle *ph);
bool pdfium_doc_write_back(pdfium_doc_handle *h, const int *indexes, uint32_t n);
void pdfium_write_back_fail(pdfium_doc_handle *h, const char *of);
void pdfium_doc_drop_holds(pdfium_doc_handle *h, bool dirty_too);

void pdfium_form_field_free_obj(zend_object *obj);
bool pdfium_form_slots_match(void);

bool pdfium_javascript_slots_match(void);

bool pdfium_memory_fits(size_t bytes);
void pdfium_memory_throw(const char *what);
void pdfium_memory_throwf(const char *format, ...) ZEND_ATTRIBUTE_FORMAT(printf, 1, 2);
void pdfium_out_of_memory_throw(const char *what);
void pdfium_out_of_memory_throwf(const char *format, ...) ZEND_ATTRIBUTE_FORMAT(printf, 1, 2);
bool pdfium_fits_or_throw(size_t bytes, const char *what);
static inline bool pdfium_string_fits(size_t len)
{
	return len <= SIZE_MAX - sizeof(zend_string) && pdfium_memory_fits(sizeof(zend_string) + len);
}

#define PDFIUM_HASH_SLOT_BYTES (sizeof(Bucket) + 2 * sizeof(uint32_t))
zend_ulong pdfium_pointer_key(const void *ptr);
bool pdfium_table_reserve(HashTable *ht, uint32_t extra);
size_t pdfium_array_bytes(int count, bool packed);
bool pdfium_packed_array_bytes(int count, size_t *out);

bool pdfium_buf_append(pdfium_buf *b, const void *data, size_t len);
bool pdfium_path_given(size_t len);
zend_string *pdfium_read_file(const char *path);
extern const char pdfium_read_failed_message[];
bool pdfium_local_open(pdfium_local_file *f, const char *path);
void pdfium_local_close(pdfium_local_file *f);
void pdfium_io_request_start(void);
void pdfium_write_and_release(zend_string *data, const char *path);

#define PDFIUM_UNMAPPED_MARK 0xFFFE

static inline bool pdfium_high_surrogate(uint32_t u)
{
	return u >= 0xD800 && u <= 0xDBFF;
}

static inline bool pdfium_low_surrogate(uint32_t u)
{
	return u >= 0xDC00 && u <= 0xDFFF;
}

static inline uint32_t pdfium_surrogate_pair(uint32_t high, uint32_t low)
{
	return 0x10000 + ((high - 0xD800) << 10) + (low - 0xDC00);
}

zend_string *pdfium_utf16le_to_utf8(const unsigned short *units, size_t count);
typedef unsigned long (*pdfium_utf16le_getter)(void *source, unsigned short *buf, unsigned long bytes);
size_t pdfium_utf16le_read(pdfium_utf16le_getter get, void *source, unsigned short *units, unsigned long bytes);
zend_string *pdfium_utf16le_fetch(pdfium_utf16le_getter get, void *source, unsigned long bytes);
zend_string *pdfium_utf16le_fetch_under_limit(pdfium_utf16le_getter get, void *source, size_t *used, bool *oom);
zend_string *pdfium_utf16le_fetch_under_limit_sized(pdfium_utf16le_getter get, void *source, unsigned long bytes,
	size_t *used, bool *oom);
void pdfium_utf16le_leave_return(zval *return_value, pdfium_utf16le_getter get, void *source, const char *what);
typedef size_t (*pdfium_bytes_getter)(void *source, void *buf, size_t size);
void pdfium_bytes_leave_return(zval *return_value, pdfium_bytes_getter get, void *source, const char *what,
	zend_class_entry *failure);
size_t pdfium_utf8_encode(uint32_t cp, char *out);
unsigned short *pdfium_utf8_to_utf16le_sized(const zend_string *s, size_t count);
const char *pdfium_pdf_text_fault(const zend_string *s, size_t *units);
bool pdfium_utf16_arg_units(const zend_string *s, uint32_t arg, size_t *units);
bool pdfium_utf8_single_char_arg(const zend_string *s, uint32_t arg, uint32_t *out);
unsigned short *pdfium_utf16_arg(const zend_string *s, uint32_t arg, const char *what);
unsigned short *pdfium_pdf_text_arg(const zend_string *s, uint32_t arg, const char *what);

#endif
