import os
import random
from fontTools.agl import UV2AGL
from fontTools.fontBuilder import FontBuilder
from fontTools.pens.t2CharStringPen import T2CharStringPen
from fontTools.pens.ttGlyphPen import TTGlyphPen


def square(size):
    pen = TTGlyphPen(None)
    if size:
        pen.moveTo((0, 0))
        pen.lineTo((0, size))
        pen.lineTo((size, size))
        pen.lineTo((size, 0))
        pen.closePath()
    return pen.glyph()


def build(family, path):
    fb = FontBuilder(1000, isTTF=True)
    fb.setupGlyphOrder([".notdef", "A"])
    fb.setupCharacterMap({0x41: "A"})
    fb.setupGlyf({".notdef": square(0), "A": square(1000)})
    fb.setupHorizontalMetrics({".notdef": (1000, 0), "A": (1000, 0)})
    fb.setupHorizontalHeader(ascent=1000, descent=0)
    fb.setupNameTable({"familyName": family, "styleName": "Regular"})
    fb.setupOS2(sTypoAscender=1000, sTypoDescender=0, usWinAscent=1000, usWinDescent=0)
    fb.setupPost()
    fb.save(path)


def scribble(rng):
    pen = TTGlyphPen(None)
    pen.moveTo((0, 0))
    for _ in range(39):
        pen.lineTo((rng.randrange(600), rng.randrange(800)))
    pen.closePath()
    return pen.glyph()


def finish(fb, family, order, path):
    fb.setupHorizontalMetrics({name: (600, 0) for name in order})
    fb.setupHorizontalHeader(ascent=800, descent=-200)
    fb.setupNameTable({"familyName": family, "styleName": "Regular", "psName": family})
    fb.setupOS2(sTypoAscender=800, sTypoDescender=-200, usWinAscent=800, usWinDescent=200)
    fb.setupPost()
    fb.save(path)


def build_text(family, path):
    rng = random.Random(0)
    codes = [*range(0x20, 0x7F), *range(0x400, 0x460), 0x1F600]
    names = {code: f"u{code:04X}" for code in codes}
    order = [".notdef", *names.values()]
    fb = FontBuilder(1000, isTTF=True)
    fb.setupGlyphOrder(order)
    fb.setupCharacterMap(names)
    fb.setupGlyf({name: square(0) if name in (".notdef", names[0x20]) else scribble(rng) for name in order})
    finish(fb, family, order, path)


def build_mapped(family, path, cmap, symbol=False):
    rng = random.Random(1)
    order = [".notdef", *dict.fromkeys(cmap.values())]
    fb = FontBuilder(1000, isTTF=True)
    fb.setupGlyphOrder(order)
    fb.setupCharacterMap(cmap)
    if symbol:
        tables = [t for t in fb.font["cmap"].tables if t.platformID == 3]
        tables[0].platEncID = 0
        fb.font["cmap"].tables = tables
    fb.setupGlyf({name: square(0) if name == "space" else square(500) if name == ".notdef" else scribble(rng) for name in order})
    finish(fb, family, order, path)


def scribble_cff(rng, blank):
    pen = T2CharStringPen(600, None)
    if not blank:
        pen.moveTo((0, 0))
        for _ in range(9):
            pen.lineTo((rng.randrange(600), rng.randrange(800)))
        pen.closePath()
    return pen.getCharString()


def build_cff(family, path):
    rng = random.Random(2)
    cmap = {code: UV2AGL[code] for code in range(0x20, 0x7F)}
    order = [".notdef", *cmap.values()]
    fb = FontBuilder(1000, isTTF=False)
    fb.setupGlyphOrder(order)
    fb.setupCharacterMap(cmap)
    fb.setupCFF(family, {"FullName": family}, {name: scribble_cff(rng, name in (".notdef", "space")) for name in order}, {})
    finish(fb, family, order, path)


here = os.path.dirname(os.path.abspath(__file__))
build("PdfiumTestSquare", os.path.join(here, "PdfiumTestSquare.ttf"))
os.makedirs(os.path.join(here, "..", "fonts-standard"), exist_ok=True)
build("Arial", os.path.join(here, "..", "fonts-standard", "Arial.ttf"))
build_text("PdfiumTestText", os.path.join(here, "PdfiumTestText.ttf"))
build_mapped(
    "PdfiumTestShared",
    os.path.join(here, "PdfiumTestShared.ttf"),
    {0x20: "space", 0xA0: "space", 0x2D: "hyphen", 0xAD: "hyphen", 0x41: "A", 0x42: "B", 0xE9: "eacute", 0xFF: "ydieresis"},
)
build_mapped(
    "PdfiumTestSymbol",
    os.path.join(here, "PdfiumTestSymbol.ttf"),
    {code: f"u{code:04X}" for code in range(0xF041, 0xF05B)},
    symbol=True,
)
build_cff("PdfiumTestCff", os.path.join(here, "PdfiumTestCff.otf"))
