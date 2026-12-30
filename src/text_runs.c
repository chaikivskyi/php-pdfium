#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"

#include <math.h>

#include <fpdf_edit.h>
#include <fpdf_text.h>

#define RUN_BYTES 1024
#define WIDTH_BYTES 128
#define BASELINE_TOLERANCE 0.35
#define COLUMN_TOLERANCE 0.55
#define ANGLE_TOLERANCE 0.1
#define HEIGHT_TOLERANCE 0.01
#define MAX_OVERLAP 0.501
#define MAX_GAP 1.001
#define ZERO_ADVANCE 1e-3
#define DEFAULT_CELL 1.15
#define MAX_CELL 4.0
#define MIN_CELL 0.25
#define MIN_DETERMINANT 1e-9
#define SIZE_STEPS 1e4
#define MARK_REACH 0.5
#define MARK_STEP 1.0
#define MARK_RISE 1.0
#define MARK_OVERLAP 0.05

enum {
	RUN_TEXT,
	RUN_INDEX,
	RUN_LENGTH,
	RUN_BOX,
	RUN_LOOSE_BOX,
	RUN_X,
	RUN_Y,
	RUN_FONT_SIZE,
	RUN_RENDERED_SIZE,
	RUN_FONT_NAME,
	RUN_FONT_WEIGHT,
	RUN_FONT_FLAGS,
	RUN_FILL_COLOR,
	RUN_ANGLE,
};

typedef struct {
	double x, y;
} position;

typedef struct {
	double a, b, c, d;
	double det;
	double height;
	double cell;
	bool flat;
} em_matrix;

typedef struct {
	double sides[RECT_SLOTS];
	bool filled;
} extent;

typedef struct {
	extent box, loose;
} run_bounds;

typedef struct {
	FPDF_PAGEOBJECT tobj;
	em_matrix em;
	double font_size;
	double angle;
	pdfium_char_font font;
	bool has_fill;
	unsigned int fill[COLOR_SLOTS];
} run_style;

typedef struct {
	FPDF_PAGEOBJECT tobj;
	unsigned int point;
	bool rtl, ltr, mark;
	position at;
} run_anchor;

typedef struct {
	int index, span;
	bool dropped;
	run_anchor anchor;
	run_bounds bounds;
	run_style style;
} run_glyph;

typedef enum { DIR_UNKNOWN, DIR_RIGHT, DIR_LEFT, DIR_DOWN } run_dir;

typedef enum { STEP_APART, STEP_STACKED, STEP_OVER, STEP_BESIDE, STEP_UNDER, STEP_ON } step_kind;

typedef struct {
	step_kind kind;
	run_dir dir;
	position at;
	double end;
	bool extends;
} run_step;

typedef struct {
	bool open, rtl, ltr_word;
	run_dir dir;
	int start, stop;
	size_t units, spaces;
	run_style style;
	double angle, height, rendered_size;
	position origin, line, end, base_end;
	run_anchor base, last;
	extent shared;
	run_bounds bounds, held;
} active_run;

typedef struct {
	FPDF_TEXTPAGE tp;
	int count;
	int solid, strong;
	unsigned short *units;
	HashTable widths;
	pdfium_font_cache fonts;
	pdfium_points_cache points;
	pdfium_color_cache fill;
	active_run run;
	zval *runs;
} run_scan;

typedef struct {
	FPDF_FONT font;
	unsigned int point;
} width_key;

ZEND_METHOD(Pdfium_TextRun, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_text_run_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_text_run,
		"text index length box looseBox x y fontSize renderedSize "
		"fontName fontWeight fontFlags fillColor angle");
}

static bool break_point(unsigned int point)
{
	return point == '\r' || point == '\n' || point == '\t';
}

static bool space_point(unsigned int point)
{
	return point == ' ' || point == 0xA0 || point == 0x1680 || (point >= 0x2000 && point <= 0x200A) ||
		point == 0x202F || point == 0x205F || point == 0x3000;
}

static bool dropped_point(unsigned int point)
{
	return point == 0 || point == 0x02 || point == 0x03 || point == 0x93 || point == 0x94 ||
		(point >= 0x96 && point <= 0x98) || point == PDFIUM_UNMAPPED_MARK;
}

static bool rtl_point(unsigned int point)
{
	return (point >= 0x0590 && point <= 0x08FF) || (point >= 0xFB1D && point <= 0xFDFF) ||
		(point >= 0xFE70 && point <= 0xFEFC) || (point >= 0x10800 && point <= 0x10FFF) ||
		(point >= 0x1E800 && point <= 0x1EFFF);
}

static bool rtl_digit(unsigned int point)
{
	return (point >= 0x0660 && point <= 0x0669) || (point >= 0x06F0 && point <= 0x06F9) ||
		(point >= 0x10D30 && point <= 0x10D39) || (point >= 0x10E60 && point <= 0x10E7E);
}

static bool accent_point(unsigned int point)
{
	return point == 0x60 || point == 0xA8 || point == 0xAF || point == 0xB4 || point == 0xB8 ||
		(point >= 0x02C6 && point <= 0x02DD);
}

static bool mark_point(unsigned int point)
{
	return accent_point(point) || pdfium_mark_point(point);
}

static bool ltr_point(unsigned int point)
{
	return !(point >= '0' && point <= '9') && pdfium_word_point(point) && !rtl_point(point) && !mark_point(point);
}

static bool solid_point(unsigned int point)
{
	return !space_point(point) && !mark_point(point);
}

static bool strong_point(unsigned int point)
{
	return break_point(point) || rtl_point(point) || ltr_point(point);
}

static unsigned int char_point(const run_scan *s, int i, int *span)
{
	unsigned int unit = FPDFText_GetUnicode(s->tp, i);

	*span = 1;
	if (pdfium_high_surrogate(unit) && i + 1 < s->count) {
		unsigned int next = FPDFText_GetUnicode(s->tp, i + 1);

		if (pdfium_low_surrogate(next)) {
			*span = 2;
			return pdfium_surrogate_pair(unit, next);
		}
	}
	return unit;
}

static int find_point(const run_scan *s, int from, bool (*wanted)(unsigned int point))
{
	int span = 1;

	while (from < s->count && !wanted(char_point(s, from, &span))) {
		from += span;
	}
	return from;
}

static int find_ahead(const run_scan *s, int *found, int from, bool (*wanted)(unsigned int point))
{
	if (*found < from) {
		*found = find_point(s, from, wanted);
	}
	return *found;
}

static bool rtl_ahead(run_scan *s, int from)
{
	int span, next = find_ahead(s, &s->strong, from, strong_point);

	return next < s->count && rtl_point(char_point(s, next, &span));
}

static extent extent_of(double left, double bottom, double right, double top)
{
	extent e = {.filled = left != right || bottom != top};

	e.sides[RECT_LEFT] = MIN(left, right);
	e.sides[RECT_BOTTOM] = MIN(bottom, top);
	e.sides[RECT_RIGHT] = MAX(left, right);
	e.sides[RECT_TOP] = MAX(bottom, top);
	return e;
}

static void extent_add(extent *to, const extent *e)
{
	if (!e->filled) {
		return;
	}
	if (!to->filled) {
		*to = *e;
		return;
	}
	to->sides[RECT_LEFT] = MIN(to->sides[RECT_LEFT], e->sides[RECT_LEFT]);
	to->sides[RECT_BOTTOM] = MIN(to->sides[RECT_BOTTOM], e->sides[RECT_BOTTOM]);
	to->sides[RECT_RIGHT] = MAX(to->sides[RECT_RIGHT], e->sides[RECT_RIGHT]);
	to->sides[RECT_TOP] = MAX(to->sides[RECT_TOP], e->sides[RECT_TOP]);
}

static double extent_width(const extent *e)
{
	return e->sides[RECT_RIGHT] - e->sides[RECT_LEFT];
}

static double extent_height(const extent *e)
{
	return e->sides[RECT_TOP] - e->sides[RECT_BOTTOM];
}

static void extent_init(zval *zv, pdfium_points_cache *points, const extent *e)
{
	const double *sides = e->sides;

	pdfium_rect_init_cached(zv, points, sides[RECT_LEFT], sides[RECT_BOTTOM], sides[RECT_RIGHT], sides[RECT_TOP]);
}

static void bounds_add(run_bounds *to, const run_bounds *b)
{
	extent_add(&to->box, &b->box);
	extent_add(&to->loose, &b->loose);
}

static run_bounds char_bounds(FPDF_TEXTPAGE tp, int i)
{
	double left = 0, right = 0, bottom = 0, top = 0;
	FS_RECTF loose = {0};

	FPDFText_GetCharBox(tp, i, &left, &right, &bottom, &top);
	FPDFText_GetLooseCharBox(tp, i, &loose);
	return (run_bounds) {
		.box = extent_of(left, bottom, right, top),
		.loose = extent_of(loose.left, loose.bottom, loose.right, loose.top),
	};
}

static position char_origin(FPDF_TEXTPAGE tp, int i)
{
	position at = {0};

	FPDFText_GetCharOrigin(tp, i, &at.x, &at.y);
	return at;
}

static em_matrix em_of(double a, double b, double c, double d, double cell)
{
	double det = a * d - b * c;

	return (em_matrix) {.a = a, .b = b, .c = c, .d = d, .det = det, .height = fabs(det) / hypot(a, b), .cell = cell};
}

static bool em_usable(const em_matrix *em)
{
	return isfinite(em->det) && fabs(em->det) > MIN_DETERMINANT;
}

static double font_cell(FPDF_FONT font)
{
	float ascent = 0, descent = 0;

	if (font && FPDFFont_GetAscent(font, 1.0f, &ascent) && FPDFFont_GetDescent(font, 1.0f, &descent)) {
		return fabs((double) ascent - descent);
	}
	return DEFAULT_CELL;
}

static em_matrix char_em(FPDF_TEXTPAGE tp, int i, FPDF_PAGEOBJECT tobj, double size, double angle)
{
	FPDF_FONT font = tobj ? FPDFTextObj_GetFont(tobj) : NULL;
	double cell = font_cell(font);
	FS_MATRIX m = {0};
	em_matrix em;

	if (font && cell > 0 && (cell > MAX_CELL || cell < MIN_CELL) && FPDFFont_GetBaseFontName(font, NULL, 0) <= 1) {
		size *= cell;
		cell = 1.0;
	}
	FPDFText_GetMatrix(tp, i, &m);
	em = em_of(size * m.a, size * m.b, size * m.c, size * m.d, cell);
	if (!em_usable(&em)) {
		double theta = angle * M_PI / 180.0;

		em = em_of(cos(theta), sin(theta), -sin(theta), cos(theta), DEFAULT_CELL);
		em.flat = true;
	}
	return em;
}

static position em_offset(const em_matrix *em, position from, position to)
{
	double dx = to.x - from.x, dy = to.y - from.y;

	return (position) {.x = (dx * em->d - dy * em->c) / em->det, .y = (dy * em->a - dx * em->b) / em->det};
}

static position em_along(const em_matrix *em, position from, double distance)
{
	return (position) {.x = from.x + distance * em->a, .y = from.y + distance * em->b};
}

static position em_above(const em_matrix *em, position from, double distance)
{
	return (position) {.x = from.x + distance * em->c, .y = from.y + distance * em->d};
}

static double em_width(const em_matrix *em, const extent *loose)
{
	double width;

	if (fabs(em->a) >= fabs(em->b)) {
		width = (extent_width(loose) - em->cell * fabs(em->c)) / fabs(em->a);
	} else {
		width = (extent_height(loose) - em->cell * fabs(em->d)) / fabs(em->b);
	}
	return fmax(width, 0);
}

static double em_reach(const em_matrix *em, position at, const extent *loose)
{
	const double *sides = loose->sides;
	position middle = {(sides[RECT_LEFT] + sides[RECT_RIGHT]) / 2, (sides[RECT_BOTTOM] + sides[RECT_TOP]) / 2};
	double width = em_width(em, loose);

	return width > 0 ? fmax(em_offset(em, at, middle).x + width / 2, 0) : 0;
}

static bool style_read(run_scan *s, int i, FPDF_PAGEOBJECT tobj, run_style *style)
{
	double size = FPDFText_GetFontSize(s->tp, i);
	unsigned int *fill = style->fill;

	*style = (run_style) {.tobj = tobj, .angle = pdfium_char_angle(s->tp, i)};
	style->em = char_em(s->tp, i, tobj, size, style->angle);
	style->font_size = pdfium_points_cached(&s->points, (float) size);
	style->has_fill = FPDFText_GetFillColor(s->tp, i, &fill[0], &fill[1], &fill[2], &fill[3]) != 0;
	for (int k = 0; k < COLOR_SLOTS; k++) {
		fill[k] = pdfium_color_channel(fill[k]);
	}
	return pdfium_char_font_read(&s->fonts, s->tp, i, &style->font);
}

static bool fonts_match(const pdfium_char_font *a, const pdfium_char_font *b)
{
	if (a->weight != b->weight || a->flags != b->flags || !a->name != !b->name) {
		return false;
	}
	return !a->name || zend_string_equals(a->name, b->name);
}

static bool style_matches(const active_run *run, const run_style *style)
{
	double turn = fabs(run->angle - style->angle);

	return fmin(turn, 360.0 - turn) <= ANGLE_TOLERANCE && run->style.font_size == style->font_size &&
		fabs(run->height - style->em.height) <= HEIGHT_TOLERANCE * run->height &&
		run->style.has_fill == style->has_fill && !memcmp(run->style.fill, style->fill, sizeof(style->fill)) &&
		fonts_match(&run->style.font, &style->font);
}

static bool glyph_read(run_scan *s, run_glyph *g)
{
	FPDF_PAGEOBJECT tobj = FPDFText_GetTextObject(s->tp, g->index);
	unsigned int point = g->anchor.point;

	g->anchor.tobj = tobj;
	g->anchor.rtl = rtl_point(point);
	g->anchor.ltr = ltr_point(point);
	g->anchor.mark = mark_point(point);
	g->anchor.at = char_origin(s->tp, g->index);
	g->bounds = char_bounds(s->tp, g->index);
	if (s->run.open && tobj && tobj == s->run.style.tobj) {
		g->style = s->run.style;
		return true;
	}
	return style_read(s, g->index, tobj, &g->style);
}

static bool gap_fits(double gap)
{
	return gap >= -MAX_OVERLAP && gap <= MAX_GAP;
}

static double glyph_width(HashTable *widths, const run_anchor *from)
{
	FPDF_FONT font = from->tobj ? FPDFTextObj_GetFont(from->tobj) : NULL;
	width_key key;
	float width = 0;
	zval value;

	if (!font) {
		return 0;
	}
	memset(&key, 0, sizeof(key));
	key.font = font;
	key.point = from->point;

	zval *known = zend_hash_str_find(widths, (const char *) &key, sizeof(key));

	if (known) {
		return Z_DVAL_P(known);
	}
	ZVAL_DOUBLE(&value, FPDFFont_GetGlyphWidth(font, key.point, 1.0f, &width) ? (double) width : 0);
	if (pdfium_memory_fits(RUN_BYTES + WIDTH_BYTES * (size_t) zend_hash_num_elements(widths))) {
		zend_hash_str_add_new(widths, (const char *) &key, sizeof(key), &value);
	}
	return Z_DVAL(value);
}

static double vertical_advance(HashTable *widths, const run_anchor *from)
{
	double width = glyph_width(widths, from);

	return width < 0 ? -width : 1.0;
}

static bool down_fits(HashTable *widths, const run_anchor *from, double drop)
{
	return drop > ZERO_ADVANCE && (drop <= MAX_GAP || drop - vertical_advance(widths, from) <= MAX_GAP);
}

static run_step locate(const active_run *run, const em_matrix *em, position at, const extent *loose)
{
	run_step step = {.dir = run->dir, .at = em_offset(em, run->line, at)};

	step.end = step.at.x + em_reach(em, at, loose);
	return step;
}

static bool under_mark(const run_step *step, position mark)
{
	return mark.x >= step->at.x - MARK_REACH && mark.x <= step->end + MARK_REACH &&
		fabs(mark.y - step->at.y) <= MARK_RISE;
}

static step_kind mark_step(const run_step *step, position base, double end)
{
	double moved = step->at.x - base.x;

	if (moved < -MARK_STEP || step->at.x > end + MARK_REACH || fabs(base.y - step->at.y) > MARK_RISE) {
		return STEP_APART;
	}
	if (moved >= -MARK_REACH && (step->at.x < end - MARK_OVERLAP || step->end - step->at.x < MARK_OVERLAP)) {
		return STEP_OVER;
	}
	return STEP_BESIDE;
}

static bool may_go_left(run_scan *s, const run_glyph *g)
{
	const active_run *run = &s->run;

	if (run->ltr_word) {
		return false;
	}
	return run->rtl || g->anchor.rtl ||
		(!g->dropped && !g->anchor.ltr && !run->base.ltr && rtl_ahead(s, g->index + g->span));
}

static void step_along(run_scan *s, const run_glyph *g, run_step *step, position base, position last, double end)
{
	double moved = step->at.x - base.x;
	run_dir dir = s->run.dir;

	if (fabs(step->at.y) > BASELINE_TOLERANCE) {
		return;
	}
	if (fabs(moved) <= ZERO_ADVANCE) {
		step->kind = STEP_STACKED;
	} else if (dir != DIR_LEFT && moved > 0 && gap_fits(step->at.x - end)) {
		step->kind = STEP_ON;
		step->dir = DIR_RIGHT;
	} else if (dir != DIR_RIGHT && moved < 0 && (gap_fits(base.x - step->end) || gap_fits(last.x - step->end)) &&
		(dir == DIR_LEFT || may_go_left(s, g))) {
		step->kind = STEP_ON;
		step->dir = DIR_LEFT;
	}
}

static void step_down(run_scan *s, run_step *step, position base, position last)
{
	const active_run *run = &s->run;

	if (fabs(step->at.x) > COLUMN_TOLERANCE) {
		return;
	}
	if (fabs(base.y - step->at.y) <= ZERO_ADVANCE) {
		step->kind = STEP_STACKED;
	} else if (down_fits(&s->widths, &run->base, base.y - step->at.y) ||
		down_fits(&s->widths, &run->last, last.y - step->at.y)) {
		step->kind = STEP_ON;
		step->dir = DIR_DOWN;
	}
}

static bool may_go_down(run_scan *s, const run_glyph *g, const run_step *step)
{
	const active_run *run = &s->run;

	if (run->dir != DIR_UNKNOWN) {
		return run->dir == DIR_DOWN;
	}
	if (!g->anchor.tobj || g->anchor.tobj != run->style.tobj) {
		return false;
	}
	return fabs(step->at.y) > BASELINE_TOLERANCE ||
		(-step->at.y > ZERO_ADVANCE && glyph_width(&s->widths, &run->base) < 0);
}

static run_step step_to(run_scan *s, const run_glyph *g, const em_matrix *em)
{
	const active_run *run = &s->run;
	run_step step = locate(run, em, g->anchor.at, &g->bounds.loose);
	position base = em_offset(em, run->line, run->base.at);
	position last = em_offset(em, run->line, run->last.at);
	double end = em_offset(em, run->line, run->end).x;

	if (!g->anchor.mark && under_mark(&step, last) && !gap_fits(step.at.x - end)) {
		end = em_offset(em, run->line, run->base_end).x;
	}
	step.extends = step.end > end;
	if (g->anchor.mark) {
		step.kind = mark_step(&step, base, end);
	} else if (run->base.mark && under_mark(&step, base)) {
		step.kind = STEP_UNDER;
	}
	if (step.kind == STEP_APART) {
		if (may_go_down(s, g, &step)) {
			step_down(s, &step, base, last);
		} else {
			step_along(s, g, &step, base, last, end);
		}
	}
	return step;
}

static bool step_advances(const run_step *step)
{
	return step->kind == STEP_ON || step->kind == STEP_UNDER;
}

static bool next_place(run_scan *s, const run_glyph *g, const run_step *step, run_step *next)
{
	int i = find_ahead(s, &s->solid, g->index + g->span, solid_point);

	while (i < s->count) {
		int span;

		if (break_point(char_point(s, i, &span)) && !pdfium_char_hyphen(s->tp, i)) {
			return false;
		}
		run_bounds bounds = char_bounds(s->tp, i);

		*next = locate(&s->run, &g->style.em, char_origin(s->tp, i), &bounds.loose);
		if (fabs(next->at.x - step->at.x) > ZERO_ADVANCE || fabs(next->at.y - step->at.y) > ZERO_ADVANCE) {
			return true;
		}
		i = find_point(s, i + span, solid_point);
	}
	return false;
}

static bool turns_back(run_scan *s, const run_glyph *g, const run_step *step)
{
	run_step next;

	if (!next_place(s, g, step, &next) || fabs(next.at.y - step->at.y) > BASELINE_TOLERANCE) {
		return false;
	}
	if (step->dir == DIR_LEFT) {
		return next.at.x - step->at.x > ZERO_ADVANCE && gap_fits(next.at.x - step->end);
	}
	return step->at.x - next.at.x > ZERO_ADVANCE && gap_fits(step->at.x - next.end);
}

static bool against_script(const run_glyph *g, run_dir dir)
{
	bool leftward = g->anchor.rtl && !rtl_digit(g->anchor.point);

	return (dir == DIR_LEFT && !leftward) || (dir == DIR_RIGHT && leftward);
}

static run_step next_step(run_scan *s, run_glyph *g)
{
	const active_run *run = &s->run;
	run_step step = {.kind = STEP_APART};

	if (!run->open) {
		return step;
	}
	if (style_matches(run, &g->style)) {
		step = step_to(s, g, &g->style.em);
		if (step_advances(&step) && !g->dropped && !g->anchor.mark && against_script(g, step.dir) &&
			turns_back(s, g, &step)) {
			step.kind = STEP_APART;
		}
	} else if (g->anchor.mark && !run->spaces) {
		step = step_to(s, g, &run->style.em);
		if (step.kind == STEP_OVER) {
			g->style = run->style;
		} else {
			step.kind = STEP_APART;
		}
	}
	return step;
}

static void run_write(run_scan *s, const run_glyph *g)
{
	unsigned short pair[2];

	if (!g->dropped) {
		pdfium_point_units(g->anchor.point, pair);
		memcpy(s->units + s->run.units, pair, (size_t) g->span * sizeof(*pair));
		s->run.units += (size_t) g->span;
	}
}

static void run_space(run_scan *s, unsigned int point)
{
	if (s->run.open) {
		s->units[s->run.units + s->run.spaces++] = (unsigned short) point;
	}
}

static void run_start(run_scan *s, const run_glyph *g)
{
	const em_matrix *em = &g->style.em;
	position at = g->anchor.at, end = em_along(em, at, em_reach(em, at, &g->bounds.loose));

	s->run = (active_run) {
		.open = true,
		.rtl = g->anchor.rtl,
		.start = g->index,
		.stop = g->index + g->span,
		.style = g->style,
		.angle = g->style.angle,
		.height = em->height,
		.rendered_size = em->flat ? 0 : round(em->height * SIZE_STEPS) / SIZE_STEPS,
		.origin = at,
		.line = at,
		.end = end,
		.base_end = end,
		.base = g->anchor,
		.last = g->anchor,
		.shared = g->bounds.loose,
		.bounds = g->bounds,
	};
	if (g->style.font.name) {
		zend_string_addref(g->style.font.name);
	}
	run_write(s, g);
}

static void run_cover(run_scan *s, const run_glyph *g)
{
	active_run *run = &s->run;

	if (g->dropped && run->spaces) {
		bounds_add(&run->held, &g->bounds);
		return;
	}
	run->units += run->spaces;
	run->spaces = 0;
	run_write(s, g);
	bounds_add(&run->bounds, &run->held);
	bounds_add(&run->bounds, &g->bounds);
	run->held = (run_bounds) {0};
	run->stop = g->index + g->span;
}

static void run_move(active_run *run, const run_glyph *g, const run_step *step)
{
	const em_matrix *em = &g->style.em;
	bool advances = step_advances(step);
	bool extends = step->extends;
	double end = step->end;

	run->dir = step->dir;
	run->rtl = run->rtl || g->anchor.rtl;
	run->ltr_word = run->ltr_word || (g->anchor.ltr && run->base.ltr);
	if (g->style.tobj && (advances || run->dir != DIR_UNKNOWN)) {
		run->style.tobj = g->style.tobj;
		run->style.em = *em;
		run->style.angle = g->style.angle;
	}
	if (step->kind == STEP_UNDER) {
		run->origin = em_above(em, run->origin, step->at.y);
		run->line = g->anchor.at;
	}
	if (g->anchor.mark) {
		run->last = g->anchor;
	} else if (advances) {
		run->base = run->last = g->anchor;
		run->shared = g->bounds.loose;
		extends = true;
	} else {
		run->last = run->base;
		if (extent_width(&g->bounds.loose) > 0) {
			extent_add(&run->shared, &g->bounds.loose);
			end = fmax(end, step->at.x + em_reach(em, g->anchor.at, &run->shared));
			extends = extends || end > step->end;
		}
	}
	if (extends) {
		run->end = em_along(em, g->anchor.at, end - step->at.x);
	}
	if (!g->anchor.mark) {
		run->base_end = run->end;
	}
}

static void run_close(active_run *run)
{
	if (run->style.font.name) {
		zend_string_release(run->style.font.name);
	}
	*run = (active_run) {0};
}

static bool run_flush(run_scan *s)
{
	active_run *run = &s->run;
	size_t grow = 2 * zend_hash_num_elements(Z_ARRVAL_P(s->runs)) * sizeof(zval);
	zval zr;

	if (!run->open) {
		return true;
	}
	if (!pdfium_memory_fits(RUN_BYTES + grow + run->units * 3)) {
		return false;
	}
	object_init_ex(&zr, pdfium_ce_text_run);
	zend_object *obj = Z_OBJ(zr);

	ZVAL_STR(pdfium_slot(obj, RUN_TEXT), pdfium_utf16le_to_utf8(s->units, run->units));
	ZVAL_LONG(pdfium_slot(obj, RUN_INDEX), run->start);
	ZVAL_LONG(pdfium_slot(obj, RUN_LENGTH), run->stop - run->start);
	extent_init(pdfium_slot(obj, RUN_BOX), &s->points, &run->bounds.box);
	extent_init(pdfium_slot(obj, RUN_LOOSE_BOX), &s->points, &run->bounds.loose);
	ZVAL_DOUBLE(pdfium_slot(obj, RUN_X), pdfium_points_cached(&s->points, (float) run->origin.x));
	ZVAL_DOUBLE(pdfium_slot(obj, RUN_Y), pdfium_points_cached(&s->points, (float) run->origin.y));
	ZVAL_DOUBLE(pdfium_slot(obj, RUN_FONT_SIZE), run->style.font_size);
	ZVAL_DOUBLE(pdfium_slot(obj, RUN_RENDERED_SIZE), run->rendered_size);
	pdfium_char_font_init(pdfium_slot(obj, RUN_FONT_NAME), pdfium_slot(obj, RUN_FONT_WEIGHT),
		pdfium_slot(obj, RUN_FONT_FLAGS), &run->style.font);
	pdfium_color_init_cached(pdfium_slot(obj, RUN_FILL_COLOR), &s->fill, run->style.has_fill, run->style.fill);
	ZVAL_DOUBLE(pdfium_slot(obj, RUN_ANGLE), run->angle);
	add_next_index_zval(s->runs, &zr);
	run_close(run);
	return true;
}

static bool glyph_take(run_scan *s, run_glyph *g)
{
	if (g->dropped && !s->run.open) {
		return true;
	}
	if (!glyph_read(s, g)) {
		return false;
	}
	run_step step = next_step(s, g);

	if (step.kind != STEP_APART) {
		run_cover(s, g);
		run_move(&s->run, g, &step);
		return true;
	}
	if (!run_flush(s)) {
		return false;
	}
	if (!g->dropped) {
		run_start(s, g);
	}
	return true;
}

static bool char_take(run_scan *s, int i, int *span)
{
	run_glyph g = {.index = i, .span = 1, .anchor.point = '-'};

	if (!pdfium_char_hyphen(s->tp, i)) {
		unsigned int point = char_point(s, i, &g.span);

		if (break_point(point)) {
			return run_flush(s);
		}
		if (space_point(point)) {
			run_space(s, point);
			return true;
		}
		g.anchor.point = point;
		g.dropped = dropped_point(point);
	}
	*span = g.span;
	return glyph_take(s, &g);
}

const char *pdfium_text_runs(FPDF_TEXTPAGE tp, zval *return_value)
{
	run_scan s = {.tp = tp, .count = MAX(FPDFText_CountChars(tp), 0), .runs = return_value};
	size_t size = ((size_t) s.count + 1) * sizeof(*s.units);
	bool done = pdfium_memory_fits(RUN_BYTES + size);

	array_init(return_value);
	if (done) {
		s.units = emalloc(size);
		zend_hash_init(&s.widths, 0, NULL, NULL, 0);
		for (int i = 0, span = 1; done && i < s.count; i += span) {
			span = 1;
			done = char_take(&s, i, &span);
		}
		done = done && run_flush(&s);
		run_close(&s.run);
		zend_hash_destroy(&s.widths);
		pdfium_font_cache_free(&s.fonts);
		efree(s.units);
	}
	return done ? NULL : "reading the page text runs";
}
