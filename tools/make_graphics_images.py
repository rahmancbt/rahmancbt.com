#!/usr/bin/env python3
"""Cover illustrations for the Graphics Design labs (images/blog/graphics/).
Drawn mock-ups of design-app windows, not screenshots. Run from the repo root:
  python3 tools/make_graphics_images.py
"""
import os, sys, html, math
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make_blog_images as mb

OUT = os.path.join(mb.ROOT, 'images', 'blog', 'graphics')
os.makedirs(OUT, exist_ok=True)
W, H = 1400, 900
F = "Segoe UI, Arial, Helvetica, sans-serif"
esc = lambda s: html.escape(str(s), quote=True)


def t(x, y, s, size=20, fill='#e2e8f0', weight=400, anchor='start', font=F):
    return f'<text x="{x}" y="{y}" font-family="{font}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}">{esc(s)}</text>'


def rect(x, y, w, h, fill='#fff', stroke='none', r=0, sw=1, op=1):
    s = f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}" fill="{fill}"'
    if stroke != 'none':
        s += f' stroke="{stroke}" stroke-width="{sw}"'
    if op != 1:
        s += f' opacity="{op}"'
    return s + '/>'


# Canvas area where each lab's artwork is drawn
CX, CY, CW, CH = 360, 150, 700, 680


def win(name, app, title, sub, canvas, layers=(), accent='#7c3aed'):
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" role="img" aria-label="{esc(title)}">']
    # backdrop
    s.append(f'<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b1020"/><stop offset="1" stop-color="#1e1b3a"/></linearGradient></defs>')
    s.append(rect(0, 0, W, H, 'url(#bg)'))
    # title band
    s.append(f'<rect x="60" y="48" width="6" height="96" rx="3" fill="{accent}"/>')
    s.append(t(84, 80, app.upper(), 22, '#c4b5fd', 800))
    s.append(t(84, 124, title, 40, '#ffffff', 800))
    s.append(t(84, 160, sub, 21, '#cbd5e1', 500))
    # window chrome
    wx, wy, ww, wh = 70, 180, 1260, 660
    s.append(f'<g filter="url(#none)"><rect x="{wx}" y="{wy}" width="{ww}" height="{wh}" rx="16" fill="#111827"/></g>')
    s.append(rect(wx, wy, ww, 46, '#0b1222', r=16))
    s.append(rect(wx, wy + 30, ww, 16, '#0b1222'))
    s.append(f'<circle cx="{wx+24}" cy="{wy+23}" r="6" fill="#f87171"/><circle cx="{wx+44}" cy="{wy+23}" r="6" fill="#fbbf24"/><circle cx="{wx+64}" cy="{wy+23}" r="6" fill="#34d399"/>')
    s.append(t(wx + ww / 2, wy + 29, name, 15, '#94a3b8', 600, 'middle'))
    # left toolbar
    tbx = wx + 12
    s.append(rect(tbx, wy + 58, 52, wh - 72, '#0b1222', r=10))
    for i in range(9):
        on = i == 1
        yy = wy + 74 + i * 56
        s.append(rect(tbx + 10, yy, 32, 32, accent if on else '#1f2937', r=7))
        s.append(rect(tbx + 17, yy + 9, 18, 14, '#0b1222' if on else '#475569', r=3))
    # right panel (layers / properties)
    pw = 220
    px = wx + ww - pw - 12
    s.append(rect(px, wy + 58, pw, wh - 72, '#0b1222', r=10))
    s.append(t(px + 16, wy + 86, 'Layers', 15, '#e2e8f0', 700))
    ly = wy + 104
    for i, (nm, col) in enumerate(layers or [('Background', '#334155'), ('Artwork', accent), ('Text', '#0891b2')]):
        s.append(rect(px + 12, ly + i * 46, pw - 24, 38, '#111827', '#1f2937', 8, 1))
        s.append(rect(px + 22, ly + i * 46 + 10, 18, 18, col, r=4))
        s.append(t(px + 50, ly + i * 46 + 24, nm, 13, '#cbd5e1', 600))
    # canvas (artwork)
    s.append(rect(CX, CY + 30, CW, CH, '#f8fafc', r=10))  # note: CY offset handled by drawers using CX..
    s += canvas
    s.append('</svg>')
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(s))


# convenience: canvas box in window coords
AX, AY, AW, AH = 360, 240, 620, 560  # artwork drawing area


def frame(title):
    return [t(AX, AY - 14, title, 18, '#64748b', 700)]


# ---- per-lab artwork ----
def c_fundamentals():
    o = frame('Raster vs Vector · Color modes')
    # raster (pixelated circle)
    o.append(t(AX + 20, AY + 28, 'Raster (pixels)', 15, '#334155', 700))
    for gx in range(8):
        for gy in range(8):
            d = math.hypot(gx - 3.5, gy - 3.5)
            if d < 3.6:
                o.append(rect(AX + 20 + gx * 22, AY + 44 + gy * 22, 21, 21, '#f97316' if d < 3.0 else '#fdba74'))
    # vector (smooth circle)
    o.append(t(AX + 330, AY + 28, 'Vector (paths)', 15, '#334155', 700))
    o.append(f'<circle cx="{AX+420}" cy="{AY+120}" r="78" fill="#7c3aed"/>')
    o.append(f'<circle cx="{AX+420}" cy="{AY+120}" r="78" fill="none" stroke="#4c1d95" stroke-width="2"/>')
    for a in range(0, 360, 90):
        x = AX + 420 + 78 * math.cos(math.radians(a)); y = AY + 120 + 78 * math.sin(math.radians(a))
        o.append(f'<rect x="{x-5}" y="{y-5}" width="10" height="10" fill="#fff" stroke="#4c1d95" stroke-width="2"/>')
    # color modes
    o.append(t(AX + 20, AY + 300, 'RGB (screen)', 14, '#334155', 700))
    for i, col in enumerate(['#ef4444', '#22c55e', '#3b82f6']):
        o.append(f'<circle cx="{AX+60+i*46}" cy="{AY+340}" r="34" fill="{col}" opacity=".8"/>')
    o.append(t(AX + 330, AY + 300, 'CMYK (print)', 14, '#334155', 700))
    for i, col in enumerate(['#22d3ee', '#ec4899', '#facc15', '#111827']):
        o.append(rect(AX + 330 + i * 56, AY + 318, 46, 46, col, r=8))
    o.append(t(AX + 20, AY + 430, 'Formats: JPG · PNG · SVG · PDF · AI · PSD', 15, '#475569', 600))
    return o


def c_photoshop():
    o = frame('Photoshop · Layers, selection & mask')
    o.append(rect(AX + 20, AY + 20, 560, 300, '#dbeafe', r=8))
    o.append(f'<circle cx="{AX+300}" cy="{AY+170}" r="90" fill="#60a5fa"/>')  # subject
    o.append(rect(AX + 120, AY + 250, 360, 60, '#1d4ed8', r=8))
    # marquee selection
    o.append(f'<rect x="{AX+200}" y="{AY+70}" width="200" height="200" fill="none" stroke="#111" stroke-width="2" stroke-dasharray="8 6"/>')
    o.append(t(AX + 20, AY + 370, 'Non-destructive: each change on its own layer + mask', 15, '#475569', 600))
    o.append(rect(AX + 20, AY + 400, 560, 90, '#f1f5f9', '#e2e8f0', 8, 1))
    for i, (lab, c) in enumerate([('Text', '#0891b2'), ('Subject + mask', '#2563eb'), ('Background', '#64748b')]):
        o.append(rect(AX + 34, AY + 414 + i * 0, 0, 0))
    for i, (lab, c) in enumerate([('Text layer', '#0891b2'), ('Subject + layer mask', '#2563eb'), ('Background', '#64748b')]):
        o.append(rect(AX + 34, AY + 414 + i * 24, 16, 16, c, r=3))
        o.append(t(AX + 58, AY + 427 + i * 24, lab, 13, '#334155', 600))
    return o


def c_retouch():
    o = frame('Photo retouching · Before / After')
    for i, (lab, skin) in enumerate([('Before', '#d6a089'), ('After', '#e8b89e')]):
        bx = AX + 20 + i * 300
        o.append(rect(bx, AY + 20, 270, 320, '#e2e8f0', r=8))
        o.append(f'<ellipse cx="{bx+135}" cy="{AY+150}" rx="80" ry="96" fill="{skin}"/>')
        if i == 0:
            for sx, sy in [(110, 120), (150, 160), (120, 200), (165, 110)]:
                o.append(f'<circle cx="{bx+sx}" cy="{AY+sy}" r="5" fill="#9a6a57" opacity=".6"/>')
        o.append(rect(bx + 70, AY + 300, 130, 40, '#334155', r=6))
        o.append(t(bx + 135, AY + 365, lab, 15, '#334155', 700, 'middle'))
    o.append(t(AX + 20, AY + 410, 'Adjustments', 14, '#334155', 700))
    for i, lab in enumerate(['Exposure', 'Contrast', 'Healing', 'Dodge/Burn']):
        yy = AY + 430 + i * 30
        o.append(t(AX + 20, yy + 10, lab, 12, '#64748b', 600))
        o.append(rect(AX + 160, yy, 400, 10, '#e2e8f0', r=5))
        o.append(f'<circle cx="{AX+160+(0.4+i*0.14)*400}" cy="{yy+5}" r="9" fill="#7c3aed"/>')
    return o


def c_illustrator():
    o = frame('Illustrator · Pen tool, paths & pathfinder')
    # bezier path with anchors
    o.append(f'<path d="M{AX+40} {AY+200} C {AX+120} {AY+60}, {AX+300} {AY+60}, {AX+360} {AY+200} S {AX+560} {AY+340}, {AX+600} {AY+180}" fill="none" stroke="#7c3aed" stroke-width="3"/>')
    for px, py in [(40, 200), (360, 200), (600, 180)]:
        o.append(f'<rect x="{AX+px-6}" y="{AY+py-6}" width="12" height="12" fill="#fff" stroke="#4c1d95" stroke-width="2"/>')
    for hx, hy in [(120, 60), (300, 60), (560, 340)]:
        o.append(f'<circle cx="{AX+hx}" cy="{AY+hy}" r="6" fill="#a78bfa"/>')
    # shapes + pathfinder
    o.append(t(AX + 20, AY + 320, 'Shapes + Pathfinder', 15, '#334155', 700))
    o.append(f'<circle cx="{AX+90}" cy="{AY+410}" r="56" fill="#f97316" opacity=".85"/>')
    o.append(rect(AX + 90, AY + 354, 100, 112, '#2563eb', r=8, op=.85))
    o.append(t(AX + 260, AY + 400, '→  Unite · Minus · Intersect', 15, '#475569', 600))
    o.append(rect(AX + 260, AY + 420, 110, 110, '#16a34a', r=10))
    return o


def c_logo():
    o = frame('Logo design · Construction grid & variations')
    cx, cy = AX + 200, AY + 170
    # grid
    for gx in range(0, 320, 40):
        o.append(f'<line x1="{AX+40+gx}" y1="{AY+20}" x2="{AX+40+gx}" y2="{AY+320}" stroke="#e2e8f0"/>')
    for gy in range(0, 320, 40):
        o.append(f'<line x1="{AX+40}" y1="{AY+20+gy}" x2="{AX+360}" y2="{AY+20+gy}" stroke="#e2e8f0"/>')
    o.append(f'<circle cx="{cx}" cy="{cy}" r="110" fill="none" stroke="#c4b5fd" stroke-width="1.5"/>')
    o.append(f'<circle cx="{cx}" cy="{cy}" r="70" fill="none" stroke="#c4b5fd" stroke-width="1.5"/>')
    # mark
    o.append(f'<path d="M{cx-60} {cy+40} L{cx} {cy-70} L{cx+60} {cy+40} Z" fill="#7c3aed"/>')
    o.append(f'<circle cx="{cx}" cy="{cy+6}" r="26" fill="#f8fafc"/>')
    # variations
    o.append(t(AX + 20, AY + 380, 'Variations', 14, '#334155', 700))
    for i, c in enumerate(['#7c3aed', '#111827', '#f8fafc']):
        bx = AX + 20 + i * 100
        o.append(rect(bx, AY + 396, 86, 86, '#111827' if i == 2 else '#f1f5f9', '#e2e8f0', 10, 1))
        o.append(f'<path d="M{bx+23} {bx*0+AY+460} L{bx+43} {AY+414} L{bx+63} {AY+460} Z" fill="{c}"/>')
    return o


def c_typography():
    o = frame('Typography · Pairing, hierarchy & kerning')
    o.append(t(AX + 20, AY + 70, 'Headline Bold', 44, '#111827', 800))
    o.append(t(AX + 20, AY + 110, 'Subheading · Medium', 22, '#7c3aed', 600))
    o.append(t(AX + 20, AY + 150, 'Body text in a readable serif or sans. Good', 17, '#475569'))
    o.append(t(AX + 20, AY + 176, 'type is 80% of design — size, weight, spacing.', 17, '#475569'))
    o.append(t(AX + 20, AY + 240, 'Scale', 14, '#334155', 700))
    for i, sz in enumerate([34, 26, 20, 15]):
        o.append(t(AX + 20, AY + 280 + i * 42, 'Aa', sz, '#111827', 700))
        o.append(t(AX + 70, AY + 280 + i * 42, f'{sz}px', 13, '#94a3b8'))
    o.append(t(AX + 300, AY + 240, 'Kerning', 14, '#334155', 700))
    o.append(t(AX + 300, AY + 300, 'A V', 48, '#cbd5e1', 800))
    o.append(t(AX + 300, AY + 360, 'AV', 48, '#111827', 800))
    o.append(t(AX + 400, AY + 360, '← tightened', 15, '#7c3aed', 600))
    o.append(t(AX + 300, AY + 430, 'Pair: Display + Text, max 2 families', 15, '#475569', 600))
    return o


def c_color():
    o = frame('Color theory · Wheel, harmony & palette')
    cx, cy, r = AX + 160, AY + 160, 120
    for i in range(12):
        a0 = math.radians(i * 30 - 90); a1 = math.radians((i + 1) * 30 - 90)
        hue = i * 30
        x0, y0 = cx + r * math.cos(a0), cy + r * math.sin(a0)
        x1, y1 = cx + r * math.cos(a1), cy + r * math.sin(a1)
        o.append(f'<path d="M{cx} {cy} L{x0:.1f} {y0:.1f} A{r} {r} 0 0 1 {x1:.1f} {y1:.1f} Z" fill="hsl({hue} 75% 55%)"/>')
    o.append(f'<circle cx="{cx}" cy="{cy}" r="46" fill="#f8fafc"/>')
    o.append(t(AX + 340, AY + 60, 'Harmony', 15, '#334155', 700))
    for i, lab in enumerate(['Complementary', 'Analogous', 'Triadic']):
        o.append(t(AX + 340, AY + 96 + i * 30, '• ' + lab, 14, '#475569', 600))
    o.append(t(AX + 20, AY + 340, 'Brand palette', 14, '#334155', 700))
    for i, c in enumerate(['#7c3aed', '#22d3ee', '#f97316', '#111827', '#f8fafc']):
        o.append(rect(AX + 20 + i * 86, AY + 360, 76, 100, c, '#e2e8f0', 10, 1))
    return o


def c_social():
    o = frame('Social media graphics · Template & sizes')
    o.append(rect(AX + 20, AY + 20, 300, 300, '#0f766e', r=12))
    o.append(f'<circle cx="{AX+250}" cy="{AY+70}" r="60" fill="#fff" opacity=".12"/>')
    o.append(rect(AX + 42, AY + 44, 70, 24, '#facc15', r=12))
    o.append(t(AX + 54, AY + 61, 'NEW', 13, '#111827', 800))
    o.append(t(AX + 44, AY + 170, 'Your Headline', 30, '#fff', 800))
    o.append(t(AX + 44, AY + 205, 'short supporting line', 16, '#d1fae5', 600))
    o.append(rect(AX + 44, AY + 240, 150, 40, '#facc15', r=20))
    o.append(t(AX + 60, AY + 266, 'Order now', 16, '#111827', 800))
    o.append(t(AX + 20, AY + 348, '1080 × 1080 · square', 13, '#64748b'))
    o.append(t(AX + 360, AY + 50, 'Formats', 15, '#334155', 700))
    for i, (lab, w, h) in enumerate([('Post 1:1', 70, 70), ('Story 9:16', 44, 78), ('Cover 16:9', 90, 50)]):
        yy = AY + 86 + i * 110
        o.append(rect(AX + 360, yy, w, h, '#ddd6fe', '#a78bfa', 6, 1))
        o.append(t(AX + 360 + w + 16, yy + h / 2 + 5, lab, 14, '#475569', 600))
    return o


def c_print():
    o = frame('Print design · Business card, bleed & CMYK')
    bx, by, bw, bh = AX + 40, AY + 40, 380, 230
    # bleed
    o.append(rect(bx - 16, by - 16, bw + 32, bh + 32, 'none', '#f87171', 6, 1.5))
    o.append(rect(bx, by, bw, bh, '#111827', r=8))
    # margin
    o.append(rect(bx + 20, by + 20, bw - 40, bh - 40, 'none', '#34d399', 4, 1))
    o.append(f'<path d="M{bx+40} {by+150} L{bx+70} {by+90} L{bx+100} {by+150} Z" fill="#7c3aed"/>')
    o.append(t(bx + 120, by + 120, 'MD Abdur Rahman', 20, '#fff', 800))
    o.append(t(bx + 120, by + 148, 'IT Trainer · Dhaka', 14, '#cbd5e1'))
    o.append(t(bx - 16, by + bh + 44, 'red = bleed · green = safe margin', 14, '#475569', 600))
    o.append(t(AX + 40, AY + 360, 'Export: PDF/X · CMYK · 300 DPI · crop marks', 15, '#475569', 700))
    for i, c in enumerate(['#22d3ee', '#ec4899', '#facc15', '#111827']):
        o.append(rect(AX + 40 + i * 44, AY + 388, 36, 36, c, r=6))
    o.append(t(AX + 220, AY + 412, 'C   M   Y   K', 15, '#334155', 700))
    return o


def c_portfolio():
    o = frame('Branding & portfolio · Brand kit board')
    o.append(rect(AX + 20, AY + 20, 270, 150, '#111827', r=10))
    o.append(f'<path d="M{AX+120} {AY+120} L{AX+155} {AY+58} L{AX+190} {AY+120} Z" fill="#7c3aed"/>')
    o.append(t(AX + 20, AY + 200, 'Logo', 13, '#64748b', 700))
    o.append(t(AX + 320, AY + 50, 'Colors', 13, '#64748b', 700))
    for i, c in enumerate(['#7c3aed', '#22d3ee', '#f97316', '#111827']):
        o.append(rect(AX + 320 + i * 56, AY + 64, 48, 48, c, r=8))
    o.append(t(AX + 320, AY + 160, 'Type', 13, '#64748b', 700))
    o.append(t(AX + 320, AY + 196, 'Poppins Bold', 22, '#111827', 800))
    o.append(t(AX + 320, AY + 222, 'Inter Regular', 16, '#475569'))
    o.append(t(AX + 20, AY + 270, 'Mockups & case studies', 13, '#64748b', 700))
    for i in range(3):
        o.append(rect(AX + 20 + i * 190, AY + 288, 170, 160, '#f1f5f9', '#e2e8f0', 10, 1))
        o.append(rect(AX + 38 + i * 190, AY + 306, 134, 90, ['#ddd6fe', '#cffafe', '#fed7aa'][i], r=6))
        o.append(t(AX + 38 + i * 190, AY + 420, 'Project ' + str(i + 1), 13, '#475569', 600))
    return o


LABS = [
    ('graphics-lab-01-fundamentals', 'Photoshop · Illustrator', 'Graphics Design Fundamentals', 'Raster vs vector, resolution, RGB/CMYK and file formats', c_fundamentals, [('Vector', '#7c3aed'), ('Raster', '#2563eb'), ('Swatches', '#0891b2')]),
    ('graphics-lab-02-photoshop-basics', 'Adobe Photoshop', 'Photoshop Basics', 'Interface, layers, selections and masks', c_photoshop, [('Text', '#0891b2'), ('Subject + mask', '#2563eb'), ('Background', '#64748b')]),
    ('graphics-lab-03-photo-retouching', 'Adobe Photoshop', 'Photo Editing & Retouching', 'Adjustments, healing, dodge and burn', c_retouch, [('Retouch', '#7c3aed'), ('Adjustments', '#2563eb'), ('Photo', '#64748b')]),
    ('graphics-lab-04-illustrator-vectors', 'Adobe Illustrator', 'Illustrator & Vector Basics', 'Shapes, the pen tool and pathfinder', c_illustrator, [('Paths', '#7c3aed'), ('Shapes', '#f97316'), ('Artboard', '#64748b')]),
    ('graphics-lab-05-logo-design', 'Adobe Illustrator', 'Logo Design', 'Concept, construction grid and variations', c_logo, [('Mark', '#7c3aed'), ('Grid', '#a78bfa'), ('Variations', '#64748b')]),
    ('graphics-lab-06-typography', 'Design tools', 'Typography & Text', 'Font pairing, hierarchy and kerning', c_typography, [('Headline', '#111827'), ('Body', '#7c3aed'), ('Scale', '#0891b2')]),
    ('graphics-lab-07-color-theory', 'Design tools', 'Color Theory & Palettes', 'The wheel, harmony and brand palettes', c_color, [('Palette', '#7c3aed'), ('Wheel', '#22d3ee'), ('Harmony', '#f97316')]),
    ('graphics-lab-08-social-media-graphics', 'Canva · Photoshop', 'Social Media Graphics', 'Templates, sizes and carousels', c_social, [('Text', '#0f766e'), ('Shapes', '#facc15'), ('Background', '#64748b')]),
    ('graphics-lab-09-print-design', 'Illustrator · InDesign', 'Print Design', 'Business cards, flyers, bleed and CMYK', c_print, [('Artwork', '#7c3aed'), ('Guides', '#34d399'), ('Bleed', '#f87171')]),
    ('graphics-lab-10-branding-portfolio', 'Design tools', 'Branding & Portfolio', 'Brand kit, mockups and freelancing', c_portfolio, [('Logo', '#7c3aed'), ('Colors', '#22d3ee'), ('Mockups', '#f97316')]),
]

for name, app, title, sub, fn, layers in LABS:
    win(name, app, title, sub, fn(), layers)

print(len(LABS), 'graphics pictures written to', OUT)
