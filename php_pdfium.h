#ifndef PHP_PDFIUM_H
#define PHP_PDFIUM_H

#include "php.h"
#include "zend_smart_str.h"

#include <fpdfview.h>
#include <fpdf_formfill.h>

#define PHP_PDFIUM_VERSION "0.2.0"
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
	uint64_t annotation_removals;
	uint64_t form_changes;
	HashTable fonts;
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
	bool dirty, held;
	bool outdated;
	struct pdfium_page_handle *prev, *next;
} pdfium_page_handle;

enum { RECT_LEFT, RECT_BOTTOM, RECT_RIGHT, RECT_TOP, RECT_SLOTS };
enum { COLOR_SLOTS = 4 };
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
typedef struct pdfium_annotation {
	pdfium_page_handle *ph;
	FPDF_ANNOTATION annot;
	uint64_t removals;
	bool removed;
	zend_object std;
} pdfium_annotation;
typedef struct {
	pdfium_page_handle *ph;
	FPDF_PAGEOBJECT obj;
	double bounds[RECT_SLOTS];
	zend_object std;
} pdfium_page_image;
typedef struct {
	FPDF_XOBJECT xobject;
	pdfium_doc_handle *h;
	zend_object std;
} pdfium_page_xobject;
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

typedef struct pdfium_output pdfium_output;

typedef bool (*pdfium_producer)(void *ctx, pdfium_output *out);

enum { PDFIUM_POINTS_KEPT = 256 };

typedef struct {
	uint32_t bits[PDFIUM_POINTS_KEPT];
	double points[PDFIUM_POINTS_KEPT];
} pdfium_points_cache;

typedef struct {
	unsigned int rgba[COLOR_SLOTS];
	zend_object *color;
} pdfium_color_cache;

typedef struct {
	zend_string *name;
	char *buf;
	unsigned long cap;
} pdfium_font_cache;

typedef struct {
	zend_string *name;
	int weight;
	uint32_t flags;
} pdfium_char_font;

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
extern zend_class_entry *pdfium_ce_render_target;
extern zend_class_entry *pdfium_ce_attachment;
extern zend_class_entry *pdfium_ce_attachment_metadata;
extern zend_class_entry *pdfium_ce_javascript;
extern zend_class_entry *pdfium_ce_signature;
extern zend_class_entry *pdfium_ce_annotation;
extern zend_class_entry *pdfium_ce_page_x_object;
extern zend_class_entry *pdfium_ce_page_image;
extern zend_class_entry *pdfium_ce_color_space;
extern zend_class_entry *pdfium_ce_image_metadata;
extern zend_class_entry *pdfium_ce_font;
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
extern zend_class_entry *pdfium_ce_rect;
extern zend_class_entry *pdfium_ce_color;
extern zend_class_entry *pdfium_ce_char;
extern zend_class_entry *pdfium_ce_text_run;
extern zend_class_entry *pdfium_ce_text_match;
extern zend_class_entry *pdfium_ce_web_link;
extern zend_class_entry *pdfium_ce_bookmark;
extern zend_class_entry *pdfium_ce_link;
extern zend_class_entry *pdfium_ce_quad;
extern zend_class_entry *pdfium_ce_point;
extern zend_class_entry *pdfium_ce_border;
extern zend_class_entry *pdfium_ce_destination;
extern zend_class_entry *pdfium_ce_named_destination;
extern zend_class_entry *pdfium_ce_action;
extern zend_class_entry *pdfium_ce_exception;
extern zend_class_entry *pdfium_ce_file_exception;
extern zend_class_entry *pdfium_ce_format_exception;
extern zend_class_entry *pdfium_ce_password_exception;
extern zend_class_entry *pdfium_ce_unsupported_exception;
extern zend_class_entry *pdfium_ce_memory_exception;
extern zend_class_entry *pdfium_ce_busy_exception;

#ifdef ZTS
/* Waits for PDFium for up to pdfium.lock_timeout seconds; throws BusyException and returns false after that. */
bool pdfium_enter(void) __attribute__((warn_unused_result));
/* Waits without a limit, for freeing PDFium's objects: giving up would leak them. */
void pdfium_enter_wait(void);
void pdfium_leave(void);
void pdfium_guard_startup(void);
void pdfium_guard_shutdown(void);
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
static inline void pdfium_guard_shutdown(void)
{
}
#endif

static inline pdfium_document *pdfium_document_from_obj(zend_object *obj)
{
	return (pdfium_document *) ((char *) obj - offsetof(pdfium_document, std));
}

static inline pdfium_doc_handle *pdfium_this_document(zval *self)
{
	return pdfium_document_from_obj(Z_OBJ_P(self))->h;
}

static inline pdfium_page *pdfium_page_from_obj(zend_object *obj)
{
	return (pdfium_page *) ((char *) obj - offsetof(pdfium_page, std));
}

static inline pdfium_page_handle *pdfium_this_page(zval *self)
{
	return pdfium_page_from_obj(Z_OBJ_P(self))->ph;
}

static inline pdfium_page_iterator *pdfium_page_iterator_from_obj(zend_object *obj)
{
	return (pdfium_page_iterator *) ((char *) obj - offsetof(pdfium_page_iterator, std));
}

static inline pdfium_text_page *pdfium_text_page_from_obj(zend_object *obj)
{
	return (pdfium_text_page *) ((char *) obj - offsetof(pdfium_text_page, std));
}

static inline pdfium_bitmap *pdfium_bitmap_from_obj(zend_object *obj)
{
	return (pdfium_bitmap *) ((char *) obj - offsetof(pdfium_bitmap, std));
}

static inline pdfium_attachment *pdfium_attachment_from_obj(zend_object *obj)
{
	return (pdfium_attachment *) ((char *) obj - offsetof(pdfium_attachment, std));
}

static inline pdfium_annotation *pdfium_annotation_from_obj(zend_object *obj)
{
	return (pdfium_annotation *) ((char *) obj - offsetof(pdfium_annotation, std));
}

static inline pdfium_page_xobject *pdfium_page_xobject_from_obj(zend_object *obj)
{
	return (pdfium_page_xobject *) ((char *) obj - offsetof(pdfium_page_xobject, std));
}

static inline pdfium_page_image *pdfium_page_image_from_obj(zend_object *obj)
{
	return (pdfium_page_image *) ((char *) obj - offsetof(pdfium_page_image, std));
}

static inline pdfium_form_field *pdfium_form_field_from_obj(zend_object *obj)
{
	return (pdfium_form_field *) ((char *) obj - offsetof(pdfium_form_field, std));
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
bool pdfium_page_rewrite_done(pdfium_page *p, const char *reason);
bool pdfium_page_usable(pdfium_page_handle *ph);
bool pdfium_page_handle_enter(pdfium_page_handle *ph);
bool pdfium_page_check_unreplaced(const pdfium_page_handle *ph);
bool pdfium_page_enter(zval *self);
void pdfium_text_page_free_obj(zend_object *obj);
const char *pdfium_text_runs(FPDF_TEXTPAGE tp, zval *return_value);
bool pdfium_char_hyphen(FPDF_TEXTPAGE tp, int i);
double pdfium_char_angle(FPDF_TEXTPAGE tp, int i);
bool pdfium_char_font_read(pdfium_font_cache *cache, FPDF_TEXTPAGE tp, int i, pdfium_char_font *font);
void pdfium_char_font_set(zend_object *obj, const pdfium_char_font *font);
void pdfium_font_cache_free(pdfium_font_cache *cache);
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

/* Hands the value over to the property. Dropping the reference directly keeps it out of the garbage collector's
 * buffer: a collection could run destructors while PDFium is locked. */
static inline void pdfium_property_give(zend_object *obj, const char *name, size_t len, zval *value)
{
	zend_update_property(obj->ce, obj, name, len, value);
	Z_TRY_DELREF_P(value);
}

static inline void pdfium_property_give_str(zend_object *obj, const char *name, size_t len, zend_string *value)
{
	zval zv;

	ZVAL_STR(&zv, value);
	pdfium_property_give(obj, name, len, &zv);
}

#define PDFIUM_SET(obj, name, zv) pdfium_property_give(obj, ZEND_STRL(name), zv)
#define PDFIUM_SET_STR(obj, name, str) pdfium_property_give_str(obj, ZEND_STRL(name), str)
#define PDFIUM_SET_NULL(obj, name) zend_update_property_null((obj)->ce, obj, ZEND_STRL(name))
#define PDFIUM_SET_BOOL(obj, name, value) zend_update_property_bool((obj)->ce, obj, ZEND_STRL(name), value)
#define PDFIUM_SET_LONG(obj, name, value) zend_update_property_long((obj)->ce, obj, ZEND_STRL(name), value)
#define PDFIUM_SET_DOUBLE(obj, name, value) zend_update_property_double((obj)->ce, obj, ZEND_STRL(name), value)

double pdfium_points(float value);
float pdfium_float_side(double value);
bool pdfium_rect_sides(const zval *zr, double *sides);
const char *pdfium_rect_fault(const zval *zr, double *sides);
bool pdfium_args_finite(const double *args, uint32_t count);
bool pdfium_coords_construct(zval *self, zend_class_entry *ce, const char *const *names, const double *coords,
	uint32_t count);
const char *pdfium_coords_read(const zval *zv, const char *const *names, double *coords, int count, const char *unset,
	const char *infinite);
const char *pdfium_coords_fault(const zval *zv, const char *const *names, double *coords, int count);
void pdfium_rect_init(zval *zv, double x1, double y1, double x2, double y2);
void pdfium_rect_init_cached(zval *zv, pdfium_points_cache *cache, double x1, double y1, double x2, double y2);
double pdfium_points_cached(pdfium_points_cache *cache, float value);
unsigned int pdfium_color_channel(unsigned int channel);
void pdfium_color_init_cached(zval *zv, pdfium_color_cache *cache, bool known, const unsigned int *rgba);
void pdfium_color_init(zval *zv, const zend_long *rgba);
void pdfium_color_init_clamped(zval *zv, const unsigned int *rgba);
bool pdfium_color_args(INTERNAL_FUNCTION_PARAMETERS, zend_long *rgba, bool with_alpha);
const char *pdfium_color_fault(const zval *zv, unsigned char *rgba);
bool pdfium_doubles_finite(const double *values, int count);
bool pdfium_fits_float(double v);
bool pdfium_result_finite(const double *values, int count);
void pdfium_matrix_product(const double *first, const double *second, double *out);
void pdfium_matrix_map(const double *m, double x, double y, double *out);
bool pdfium_matrix_invert(const double *m, double *out);
void pdfium_leave_or_throw(zval *return_value, const char *oom);
void pdfium_index_error(uint32_t arg, int count, const char *one, const char *none);
bool pdfium_int_arg(zend_long v, uint32_t arg);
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

extern const char *const pdfium_quad_names[8];
void pdfium_quad_init(zval *zv, const FS_QUADPOINTSF *q);
bool pdfium_link_build(zval *zv, FPDF_DOCUMENT doc, FPDF_LINK link);

void pdfium_bitmap_free_obj(zend_object *obj);
void pdfium_bitmap_from_fpdf(zval *return_value, FPDF_BITMAP bmp, const char *what);
#define PDFIUM_MAX_BITMAP_SIDE 65500
int pdfium_format_bpp(int format);
int pdfium_out_channels(int format, bool keep_alpha);
void pdfium_bitmap_row_out(const pdfium_bitmap *img, int y, unsigned char *out, bool keep_alpha);
bool pdfium_decoded_dims_ok(unsigned long w, unsigned long h, const char *kind);

zend_string *pdfium_png_encode(const pdfium_bitmap *img);
bool pdfium_png_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format);
zend_string *pdfium_jpeg_encode(const pdfium_bitmap *img, int quality);
bool pdfium_jpeg_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format);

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
zend_object *pdfium_attachment_for_annotation(zend_object *annotation);
bool pdfium_attachment_args(zend_string *name, zend_string *contents, zend_string *description, unsigned short **wname,
	unsigned short **wdesc);
void pdfium_attachment_args_free(unsigned short *wname, unsigned short *wdesc);
bool pdfium_attachment_fill(FPDF_ATTACHMENT att, FPDF_DOCUMENT doc, zend_string *contents,
	const unsigned short *description);

void pdfium_annotation_free_obj(zend_object *obj);
FPDF_ATTACHMENT pdfium_annotation_file_enter(zend_object *annotation);
zend_object *pdfium_annotation_new(pdfium_page_handle *ph, FPDF_ANNOTATION annot);
FPDF_ANNOTATION pdfium_annotation_listed(FPDF_PAGE page, FPDF_ANNOTATION annot);
pdfium_annotation *pdfium_annotation_enter(zend_object *obj);
const char *pdfium_annotation_type_name(FPDF_ANNOTATION_SUBTYPE subtype);

void pdfium_page_xobject_free_obj(zend_object *obj);
void pdfium_uncreated_throw(const zend_object *obj);
#define PDFIUM_FORM_MAX_DEPTH 100
void pdfium_page_image_free_obj(zend_object *obj);

bool pdfium_page_placed_at(const pdfium_page_handle *ph, int index);
pdfium_page_handle *pdfium_page_edited_copy(pdfium_doc_handle *h, int index);
bool pdfium_page_prepare_rewrite(pdfium_page_handle *ph);
const char *pdfium_object_lost_on_rewrite(FPDF_DOCUMENT doc, FPDF_PAGE page, FPDF_PAGEOBJECT obj);
bool pdfium_object_colors_to_rgb(FPDF_PAGEOBJECT obj);
FPDF_PAGE pdfium_page_reload(pdfium_page_handle *ph);
void pdfium_page_mark_dirty(pdfium_page_handle *ph);
bool pdfium_page_write_back(pdfium_page_handle *ph);
bool pdfium_page_edit_enter(pdfium_page_handle *ph);
bool pdfium_float_arg(double value, uint32_t arg, bool positive);
void pdfium_clockwise_matrix(double degrees, double scale, double x, double y, FS_MATRIX *out);
bool pdfium_page_insert(pdfium_page_handle *ph, FPDF_PAGEOBJECT obj, bool under, const char *what);
bool pdfium_doc_write_back(pdfium_doc_handle *h, const int *indexes, uint32_t n);
void pdfium_write_back_fail(pdfium_doc_handle *h, const char *of);
void pdfium_doc_drop_holds(pdfium_doc_handle *h, bool dirty_too);

void pdfium_form_field_free_obj(zend_object *obj);

bool pdfium_memory_fits(size_t bytes);
void pdfium_memory_throw(const char *what);
void pdfium_memory_throwf(const char *format, ...) ZEND_ATTRIBUTE_FORMAT(printf, 1, 2);
void pdfium_out_of_memory_throw(const char *what);
void pdfium_out_of_memory_throwf(const char *format, ...) ZEND_ATTRIBUTE_FORMAT(printf, 1, 2);
bool pdfium_fits_or_throw(size_t bytes, const char *what);
static inline bool pdfium_string_fits(size_t len)
{
	return len <= ZSTR_MAX_LEN && pdfium_memory_fits(_ZSTR_STRUCT_SIZE(len));
}

#define PDFIUM_HASH_SLOT_BYTES HT_SIZE_EX(1, HT_SIZE_TO_MASK(1))
bool pdfium_packed_array_bytes(int count, size_t *out);

bool pdfium_buf_append(pdfium_buf *b, const void *data, size_t len);
bool pdfium_first_arg_given(size_t len);
zend_string *pdfium_read_file(const char *path);
extern const char pdfium_read_failed_message[];
bool pdfium_local_open(pdfium_local_file *f, const char *path);
void pdfium_local_close(pdfium_local_file *f);
void pdfium_io_reset(void);
bool pdfium_output_write(pdfium_output *out, const void *data, size_t len);
void pdfium_save_produced(const char *path, pdfium_producer produce, void *ctx);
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

static inline size_t pdfium_point_units(uint32_t point, unsigned short *units)
{
	if (point < 0x10000) {
		units[0] = (unsigned short) point;
		return 1;
	}
	units[0] = (unsigned short) (0xD800 | ((point - 0x10000) >> 10));
	units[1] = (unsigned short) (0xDC00 | ((point - 0x10000) & 0x3FF));
	return 2;
}

bool pdfium_word_point(unsigned int point);
bool pdfium_mark_point(unsigned int point);
unsigned short pdfium_fold_unit(unsigned short unit);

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
unsigned short *pdfium_utf16_arg(const zend_string *s, uint32_t arg, const char *what);
unsigned short *pdfium_pdf_text_arg(const zend_string *s, uint32_t arg, const char *what);

#endif
