#!/usr/bin/env python3
"""Step pictures and diagrams for the Digital Marketing lab series.
Screens are drawn illustrations of each tool's web interface (not screenshots);
red numbers show the order of the clicks. Output: images/blog/marketing/*.svg
and the lab diagrams images/blog/<slug>.svg.
Run from the repo root: python3 tools/make_marketing_images.py"""
import os, sys, html, math
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make_blog_images as mb

OUT = os.path.join(mb.ROOT, 'images', 'blog', 'marketing')
os.makedirs(OUT, exist_ok=True)
F = "Segoe UI, Roboto, Helvetica, Arial, sans-serif"
esc = lambda s: html.escape(str(s), quote=True)
W, H = 1400, 820

def t(x, y, s, size=15, fill='#1f2937', weight=400, anchor='start'):
    return f'<text x="{x}" y="{y}" font-family="{F}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}">{esc(s)}</text>'

def rect(x, y, w, h, fill='#fff', stroke='#d1d5db', r=6, sw=1):
    return f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}" fill="{fill}" stroke="{stroke}" stroke-width="{sw}"/>'

# ---------------------------------------------------------------- blocks
def b_fields(b, x, y, w, C):
    out, pos = [], {}
    lw = b.get('lw', 190)
    longest = max([len(l) for it in b['items'] if isinstance(it[1], str) for l in it[1].split('\n')] + [0])
    fw = min(w - lw - 20, max(b.get('fw', 420), longest * 7.6 + 30))
    cy = y
    for item in b['items']:
        lab, val = item[0], item[1]
        kind = item[2] if len(item) > 2 else 'text'
        hh = 16 + 20 * len(str(val).split('\n')) if kind == 'textarea' else 36
        out.append(t(x, cy + 23, lab, 14, '#374151', 600))
        fx = x + lw
        if kind in ('text', 'drop', 'textarea'):
            out.append(rect(fx, cy, fw, hh, '#fff', '#c3c7cf'))
            lines = str(val).split('\n')
            for k, ln in enumerate(lines):
                out.append(t(fx + 12, cy + 23 + k * 20, ln, 14, '#111827'))
            if kind == 'drop':
                out.append(f'<path d="M{fx+fw-22} {cy+15} l6 7 6-7" fill="none" stroke="#4b5563" stroke-width="2"/>')
        elif kind == 'toggle':
            on = bool(val)
            out.append(rect(fx, cy + 8, 44, 22, C if on else '#cbd5e1', 'none', 11) + f'<circle cx="{fx + (32 if on else 12)}" cy="{cy+19}" r="8" fill="#fff"/>')
        elif kind == 'check':
            out.append(rect(fx, cy + 9, 18, 18, C if val else '#fff', '#9ca3af', 4))
            if val:
                out.append(f'<path d="M{fx+4} {cy+18} l4 4 7-9" fill="none" stroke="#fff" stroke-width="2.4"/>')
            if isinstance(val, str):
                out.append(t(fx + 28, cy + 23, val, 14))
        elif kind == 'radio':
            xx = fx
            for opt in val:
                on = opt.startswith('*')
                opt = opt.strip('*')
                out.append(f'<circle cx="{xx+9}" cy="{cy+18}" r="8" fill="#fff" stroke="{C if on else "#9ca3af"}" stroke-width="2"/>' + (f'<circle cx="{xx+9}" cy="{cy+18}" r="4" fill="{C}"/>' if on else ''))
                out.append(t(xx + 24, cy + 23, opt, 14, '#111827', 600 if on else 400))
                if on:
                    pos['opt:' + opt] = (xx - 4, cy + 4, len(opt) * 8 + 34, 28)
                xx += len(opt) * 8 + 52
        pos[lab] = (fx, cy, fw if kind in ('text', 'drop', 'textarea') else 60, hh)
        cy += hh + 14
    return out, cy - y, pos

def b_cards(b, x, y, w, C):
    out, pos = [], {}
    n = len(b['items'])
    cw = (w - (n - 1) * 14) / n
    for k, it in enumerate(b['items']):
        cx = x + k * (cw + 14)
        out.append(rect(cx, y, cw, 92, '#fff', '#e5e7eb', 10))
        out.append(t(cx + 16, y + 28, it[0], 13, '#6b7280', 600))
        out.append(t(cx + 16, y + 62, it[1], 26, '#111827', 800))
        if len(it) > 2 and it[2]:
            up = not str(it[2]).startswith('-')
            out.append(t(cx + 16, y + 82, it[2], 12, '#16a34a' if up else '#dc2626', 700))
        pos['card:' + it[0]] = (cx, y, cw, 92)
    return out, 92, pos

def b_table(b, x, y, w, C):
    out, pos = [], {}
    cols, rows = b['cols'], b['rows']
    rh = 34
    h = 38 + rh * len(rows)
    out.append(rect(x, y, w, h, '#fff', '#e5e7eb', 8))
    out.append(f'<rect x="{x}" y="{y}" width="{w}" height="38" rx="8" fill="#f3f4f6"/>')
    cx = x + 14
    for name, cw in cols:
        out.append(t(cx, y + 25, name, 13, '#374151', 700)); cx += cw
    for r, row in enumerate(rows):
        ry = y + 38 + r * rh
        if r == b.get('hl'):
            out.append(f'<rect x="{x+1}" y="{ry}" width="{w-2}" height="{rh}" fill="{C}" fill-opacity=".10"/>')
        out.append(f'<line x1="{x}" y1="{ry}" x2="{x+w}" y2="{ry}" stroke="#eef0f3"/>')
        cx = x + 14
        for k, cell in enumerate(row):
            bold = k == 0
            col = '#111827'
            s = str(cell)
            if s.startswith('!'):
                s, col = s[1:], '#16a34a'
            elif s.startswith('~'):
                s, col = s[1:], '#dc2626'
            out.append(t(cx, ry + 22, s, 13, col, 600 if bold else 400)); cx += cols[k][1]
        pos[f'row:{r}'] = (x + 2, ry + 1, w - 4, rh - 2)
    return out, h, pos

def b_buttons(b, x, y, w, C):
    out, pos = [], {}
    cx = x + (w if b.get('right') else 0)
    items = b['items'][::-1] if b.get('right') else b['items']
    for lab in items:
        bw = len(lab) * 8.2 + 34
        bx = cx - bw if b.get('right') else cx
        prim = lab == b.get('primary')
        out.append(rect(bx, y, bw, 38, C if prim else '#fff', C if prim else '#c3c7cf', 6))
        out.append(t(bx + bw / 2, y + 24, lab, 14, '#fff' if prim else '#111827', 700, 'middle'))
        pos['btn:' + lab] = (bx, y, bw, 38)
        cx = bx - 12 if b.get('right') else bx + bw + 12
    return out, 38, pos

def b_chips(b, x, y, w, C):
    out, pos = [], {}
    cx, cy = x, y
    cwid = b.get('cw')
    for lab in b['items']:
        on = lab in b.get('on', ())
        bw = cwid or len(lab) * 8 + 60
        if cx + bw > x + w:
            cx, cy = x, cy + 62
        out.append(rect(cx, cy, bw, 50, C if on else '#fff', C if on else '#d1d5db', 8, 2 if on else 1))
        if on:
            out[-1] = rect(cx, cy, bw, 50, '#fff', C, 8, 2.5)
            out.append(f'<circle cx="{cx+22}" cy="{cy+25}" r="8" fill="{C}"/>')
        else:
            out.append(f'<circle cx="{cx+22}" cy="{cy+25}" r="8" fill="#fff" stroke="#9ca3af" stroke-width="2"/>')
        out.append(t(cx + 40, cy + 30, lab, 14, '#111827', 700 if on else 500))
        pos['chip:' + lab] = (cx, cy, bw, 50)
        cx += bw + 12
    return out, cy - y + 50, pos

def b_chart(b, x, y, w, C):
    out = [rect(x, y, w, b.get('h', 170), '#fff', '#e5e7eb', 10)]
    h = b.get('h', 170)
    out.append(t(x + 16, y + 26, b.get('label', ''), 14, '#374151', 700))
    vals = b['values']
    mx = max(vals) or 1
    px, py, pw, ph = x + 20, y + 40, w - 40, h - 60
    for k in range(4):
        gy = py + ph * k / 3
        out.append(f'<line x1="{px}" y1="{gy}" x2="{px+pw}" y2="{gy}" stroke="#f1f5f9"/>')
    if b.get('kind', 'line') == 'bar':
        bw = pw / len(vals) * 0.6
        for i, v in enumerate(vals):
            bx = px + pw * (i + 0.2) / len(vals)
            bh = ph * v / mx
            out.append(f'<rect x="{bx}" y="{py+ph-bh}" width="{bw}" height="{bh}" rx="3" fill="{C}" opacity=".85"/>')
    else:
        pts = ' '.join(f'{px + pw * i / (len(vals) - 1):.1f},{py + ph - ph * v / mx:.1f}' for i, v in enumerate(vals))
        out.append(f'<polyline points="{pts}" fill="none" stroke="{C}" stroke-width="3"/>')
        out.append(f'<polygon points="{px},{py+ph} {pts} {px+pw},{py+ph}" fill="{C}" opacity=".08"/>')
    return out, h, {'chart': (x, y, w, h)}

def b_text(b, x, y, w, C):
    out = []
    lines = b['s'].split('\n')
    size = b.get('size', 14)
    for k, ln in enumerate(lines):
        out.append(t(x, y + size + k * (size + 7), ln, size, b.get('fill', '#4b5563'), b.get('weight', 400)))
    return out, len(lines) * (size + 7), {}

def b_tabs(b, x, y, w, C):
    out, pos = [], {}
    cx = x
    out.append(f'<line x1="{x}" y1="{y+38}" x2="{x+w}" y2="{y+38}" stroke="#e5e7eb" stroke-width="2"/>')
    for lab in b['items']:
        bw = len(lab) * 8.4 + 30
        on = lab == b.get('on')
        out.append(t(cx + bw / 2, y + 25, lab, 14, C if on else '#4b5563', 700 if on else 500, 'middle'))
        if on:
            out.append(f'<rect x="{cx}" y="{y+35}" width="{bw}" height="4" rx="2" fill="{C}"/>')
        pos['tab:' + lab] = (cx, y, bw, 38)
        cx += bw + 8
    return out, 40, pos

def b_post(b, x, y, w, C):
    """A designed social post / banner preview."""
    s = b.get('size', 300)
    pw, ph = (s, s) if b.get('shape', 'square') == 'square' else (int(s * 16 / 9), s)
    bg = b.get('bg', '#0f766e')
    out = [f'<rect x="{x}" y="{y}" width="{pw}" height="{ph}" rx="8" fill="{bg}"/>',
           f'<circle cx="{x+pw*0.82}" cy="{y+ph*0.2}" r="{s*0.22}" fill="#fff" opacity=".12"/>',
           f'<rect x="{x+18}" y="{y+18}" width="{len(b.get("badge","NEW"))*9+24}" height="26" rx="13" fill="{b.get("accent","#facc15")}"/>',
           t(x + 30, y + 36, b.get('badge', 'NEW'), 13, '#111827', 800)]
    yy = y + ph * 0.42
    for k, ln in enumerate(b['headline'].split('\n')):
        out.append(t(x + 20, yy + k * (s * 0.11), ln, s * 0.095, '#fff', 800))
    out.append(t(x + 20, y + ph - 52, b.get('sub', ''), s * 0.05, '#e0f2fe', 600))
    out.append(rect(x + 20, y + ph - 40, len(b.get('cta', 'Order now')) * s * 0.032 + 30, 28, b.get('accent', '#facc15'), 'none', 14))
    out.append(t(x + 35, y + ph - 21, b.get('cta', 'Order now'), s * 0.048, '#111827', 800))
    return out, ph, {'post': (x, y, pw, ph)}

def b_flow(b, x, y, w, C):
    out, pos = [], {}
    items = b['items']
    bh = 54
    cy = y
    for i, it in enumerate(items):
        kind, lab = it
        col = {'trigger': '#16a34a', 'wait': '#f59e0b', 'email': C, 'cond': '#7c3aed', 'end': '#64748b', 'step': C}[kind]
        bw = min(w, 420)
        bx = x + (w - bw) / 2
        out.append(rect(bx, cy, bw, bh, '#fff', col, 10, 2))
        out.append(f'<rect x="{bx}" y="{cy}" width="8" height="{bh}" rx="4" fill="{col}"/>')
        out.append(t(bx + 24, cy + 22, kind.upper(), 11, col, 800))
        out.append(t(bx + 24, cy + 42, lab, 14, '#111827', 600))
        pos[f'flow:{i}'] = (bx, cy, bw, bh)
        if i < len(items) - 1:
            out.append(f'<line x1="{bx+bw/2}" y1="{cy+bh}" x2="{bx+bw/2}" y2="{cy+bh+20}" stroke="#94a3b8" stroke-width="2"/><path d="M{bx+bw/2-5} {cy+bh+14} l5 6 5-6" fill="#94a3b8"/>')
        cy += bh + 22
    return out, cy - y - 22, pos

def b_chat(b, x, y, w, C):
    out, pos = [], {}
    cy = y
    for i, (role, text_) in enumerate(b['items']):
        lines = text_.split('\n')
        bh = 20 + len(lines) * 21
        me = role == 'user'
        bw = min(w * 0.78, max(len(l) for l in lines) * 7.6 + 36)
        bx = x + w - bw if me else x
        out.append(rect(bx, cy, bw, bh, '#f3f4f6' if me else '#fff', '#e5e7eb' if me else C, 12))
        for k, ln in enumerate(lines):
            out.append(t(bx + 16, cy + 26 + k * 21, ln, 14, '#111827'))
        pos[f'msg:{i}'] = (bx, cy, bw, bh)
        cy += bh + 14
    return out, cy - y - 14, pos

def b_code(b, x, y, w, C):
    lines = b['lines']
    h = 24 + len(lines) * 22
    out = [rect(x, y, w, h, '#0f172a', '#0f172a', 8)]
    for k, ln in enumerate(lines):
        out.append(f'<text x="{x+16}" y="{y+28+k*22}" font-family="Consolas, Menlo, monospace" font-size="14" fill="#e2e8f0" xml:space="preserve">{esc(ln)}</text>')
    return out, h, {'code': (x, y, w, h)}

def b_kanban(b, x, y, w, C):
    out, pos = [], {}
    cols = b['cols']
    cw = (w - (len(cols) - 1) * 12) / len(cols)
    maxh = 0
    for k, (name, cards) in enumerate(cols):
        cx = x + k * (cw + 12)
        hh = 44 + len(cards) * 62
        maxh = max(maxh, hh)
        out.append(rect(cx, y, cw, hh, '#f1f5f9', '#e2e8f0', 10))
        out.append(t(cx + 14, y + 28, f'{name} ({len(cards)})', 14, '#334155', 800))
        for j, c in enumerate(cards):
            out.append(rect(cx + 10, y + 42 + j * 62, cw - 20, 52, '#fff', '#e5e7eb', 8))
            for m, ln in enumerate(c.split('\n')[:2]):
                out.append(t(cx + 22, y + 63 + j * 62 + m * 19, ln, 13 if m == 0 else 12, '#111827' if m == 0 else '#6b7280', 700 if m == 0 else 400))
            pos[f'card:{k}:{j}'] = (cx + 10, y + 42 + j * 62, cw - 20, 52)
    return out, maxh, pos

def b_score(b, x, y, w, C):
    out, pos = [], {}
    n = len(b['items'])
    cw = w / n
    for k, (lab, v) in enumerate(b['items']):
        cx = x + cw * k + cw / 2
        col = '#16a34a' if v >= 90 else '#f59e0b' if v >= 50 else '#dc2626'
        r = 46
        a = 2 * math.pi * v / 100
        ex, ey = cx + r * math.sin(a), y + 56 - r * math.cos(a)
        large = 1 if v > 50 else 0
        out.append(f'<circle cx="{cx}" cy="{y+56}" r="{r}" fill="{col}" fill-opacity=".1" stroke="#e5e7eb" stroke-width="7"/>')
        out.append(f'<path d="M{cx} {y+56-r} A{r} {r} 0 {large} 1 {ex:.1f} {ey:.1f}" fill="none" stroke="{col}" stroke-width="7"/>')
        out.append(t(cx, y + 66, str(v), 28, col, 800, 'middle'))
        out.append(t(cx, y + 130, lab, 14, '#374151', 600, 'middle'))
        pos['score:' + lab] = (cx - 60, y, 120, 140)
    return out, 140, pos

BLOCKS = {'fields': b_fields, 'cards': b_cards, 'table': b_table, 'buttons': b_buttons, 'chips': b_chips, 'chart': b_chart,
          'text': b_text, 'tabs': b_tabs, 'post': b_post, 'flow': b_flow, 'chat': b_chat, 'code': b_code, 'kanban': b_kanban, 'score': b_score}

def render(b, x, y, w, C):
    if b['t'] == 'row':
        out, pos, mh = [], {}, 0
        n = len(b['items'])
        ws = b.get('ws') or [(w - (n - 1) * 24) / n] * n
        cx = x
        for it, ww in zip(b['items'], ws):
            o, h, p = render(it, cx, y, ww, C)
            out += o; pos.update(p); mh = max(mh, h)
            cx += ww + 24
        return out, mh, pos
    return BLOCKS[b['t']](b, x, y, w, C)

def mark(n, x, y):
    return f'<circle cx="{x}" cy="{y}" r="15" fill="#dc2626" stroke="#fff" stroke-width="3"/>' + t(x, y + 5, str(n), 15, '#fff', 800, 'middle')

def screen(name, app, url, C, nav=(), active=None, title='', blocks=(), marks=(), note=None, dark=False, sub=''):
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">',
         f'<rect width="{W}" height="{H}" rx="12" fill="#f8fafc"/>',
         f'<rect width="{W}" height="42" rx="12" fill="#e5e7eb"/><rect y="30" width="{W}" height="12" fill="#e5e7eb"/>',
         '<circle cx="22" cy="21" r="6" fill="#f87171"/><circle cx="42" cy="21" r="6" fill="#fbbf24"/><circle cx="62" cy="21" r="6" fill="#34d399"/>',
         rect(160, 9, 900, 24, '#fff', '#fff', 12), t(178, 26, url, 13, '#475569'),
         f'<rect y="42" width="{W}" height="58" fill="{"#111827" if dark else "#fff"}" stroke="#e5e7eb"/>',
         f'<rect x="20" y="55" width="32" height="32" rx="8" fill="{C}"/>', t(36, 77, app[0], 18, '#fff', 800, 'middle'),
         t(64, 78, app, 19, '#fff' if dark else '#111827', 800),
         f'<circle cx="{W-36}" cy="71" r="16" fill="#cbd5e1"/>', t(W - 36, 76, 'R', 14, '#334155', 800, 'middle')]
    cx0 = 30
    if nav:
        s.append(f'<rect y="100" width="230" height="{H-100}" fill="#fff" stroke="#e5e7eb"/>')
        for k, item in enumerate(nav):
            yy = 136 + k * 42
            on = item == active
            if on:
                s.append(rect(12, yy - 24, 206, 36, C, 'none', 8).replace('fill="' + C + '"', f'fill="{C}" fill-opacity=".12"'))
            s.append(f'<rect x="26" y="{yy-14}" width="14" height="14" rx="3" fill="{C if on else "#cbd5e1"}"/>')
            s.append(t(52, yy - 2, item, 15, C if on else '#374151', 700 if on else 500))
        cx0 = 262
    cw = W - cx0 - 40
    y = 124
    pos = {}
    if nav and active:
        k = list(nav).index(active)
        pos['nav'] = (12, 136 + k * 42 - 24, 206, 36)
    if title:
        s.append(t(cx0, y + 18, title, 24, '#111827', 800))
        y += 34
        if sub:
            s.append(t(cx0, y + 12, sub, 14, '#6b7280'))
            y += 22
        y += 14
    for b in blocks:
        o, h, p = render(b, cx0 + b.get('dx', 0), y, b.get('w', cw), C)
        s += o; pos.update(p)
        y += h + b.get('gap', 20)
    for n, key in enumerate(marks, 1):
        x, yy, w, h = pos[key]
        s.append(f'<rect x="{x-4}" y="{yy-4}" width="{w+8}" height="{h+8}" rx="8" fill="none" stroke="#dc2626" stroke-width="3"/>')
        s.append(mark(n, max(x - 4, 18), max(yy - 4, 18)))
    if note:
        ny = H - 30 - 34 - len(note[1]) * 22
        s.append(f'<rect x="{cx0}" y="{ny}" width="{min(cw, 980)}" height="{40 + len(note[1]) * 22}" rx="10" fill="#0f172a"/>')
        s.append(t(cx0 + 22, ny + 27, note[0], 15, '#f8fafc', 700))
        for k, ln in enumerate(note[1]):
            s.append(t(cx0 + 22, ny + 52 + k * 22, ln, 14, '#94a3b8'))
    s.append('</svg>')
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(s))

# brand colours (only colours; no logos)
META, GOOG, CANVA, FIVERR, UPWORK, SHEET, WP, AI, MAIL, TRELLO, GA, GTM, YT, LOOKER = (
    '#1877f2', '#1a73e8', '#7d2ae8', '#1dbf73', '#14a800', '#188038', '#21759b', '#10a37f', '#f59e0b', '#0079bf', '#e37400', '#246fdb', '#ff0000', '#4285f4')

# =====================================================================
# Screens per lab
# =====================================================================
SH = ['File', 'Edit', 'View', 'Insert', 'Format', 'Data']
BIZ = 'GreenLeaf Organic'

# 01 Fundamentals
screen('dm01-a-persona', 'Google Sheets', 'docs.google.com/spreadsheets/  ·  GreenLeaf - Marketing Plan', SHEET,
       title='Customer persona: "Busy Mother Nadia"', sub='Sheet 1 of the marketing plan',
       blocks=[dict(t='table', cols=[('Question', 300), ('Answer', 760)], hl=4, rows=[
           ['Age / location', '28–40, Dhanmondi, Mirpur, Uttara (Dhaka)'], ['Job / income', 'Working mother, family income 80k–150k BDT'],
           ['Problem', 'Worried about chemicals in vegetables and fish'], ['Where online', 'Facebook, Instagram reels, YouTube recipes, Google search'],
           ['What makes her buy', 'Lab-tested proof, home delivery in 24h, cash on delivery'], ['Objections', 'Price is higher; "is it really organic?"'],
           ['Message that works', '"Safe food for your children, delivered today"']])],
       marks=['row:4'], note=('Every ad, post and keyword later in the course is written for this one person.', ['Make 2–3 personas at most; more makes the message weak.']))
screen('dm01-b-kpi-plan', 'Google Sheets', 'docs.google.com/spreadsheets/  ·  GreenLeaf - Marketing Plan', SHEET,
       title='Goal, channels and KPIs (next 90 days)', sub='SMART goal: 300 online orders a month by March, cost per order under 150 BDT',
       blocks=[dict(t='table', cols=[('Funnel stage', 170), ('Channel', 230), ('KPI', 270), ('Target / month', 180), ('Budget (BDT)', 160)], hl=2, rows=[
           ['Awareness', 'Facebook/Instagram reels', 'Reach, 3-sec video views', '200,000 reach', '15,000'], ['Consideration', 'SEO blog + YouTube recipe', 'Website sessions', '8,000 sessions', '5,000'],
           ['Conversion', 'Meta + Google Search ads', 'Orders, cost per order', '300 orders', '35,000'], ['Retention', 'Email + WhatsApp', 'Repeat-order rate', '25 % repeat', '2,000'],
           ['Total', '', '', '', '57,000']]),
           dict(t='chart', kind='bar', label='Planned budget split', values=[15, 5, 35, 2], h=170, w=620)],
       marks=['row:2'])

# 02 Social media
FBNAV = ['Professional dashboard', 'Insights', 'Content', 'Ad Center', 'Inbox', 'Edit Page info', 'Settings']
screen('dm02-a-page-info', 'Facebook', 'facebook.com/greenleaforganic  ·  Edit Page info', META, FBNAV, 'Edit Page info',
       title='Edit Page info', blocks=[dict(t='fields', items=[('Category', 'Organic food store, Grocery store', 'drop'), ('Bio (intro)', 'Lab-tested organic vegetables, fish & honey.\nHome delivery in Dhaka within 24 hours.', 'textarea'),
           ('Website', 'greenleaforganic.example', 'text'), ('Phone', '+880 1700-000000', 'text'), ('WhatsApp', '+880 1700-000000', 'text'),
           ('Action button', 'Send WhatsApp message', 'drop'), ('Username', '@greenleaforganic', 'text')])],
       marks=['Category', 'Bio (intro)', 'Action button', 'Username'])
screen('dm02-b-content-calendar', 'Google Sheets', 'docs.google.com/spreadsheets/  ·  GreenLeaf - Content calendar', SHEET,
       title='Content calendar – week 1', sub='4 content pillars: Education · Proof · Offer · Community',
       blocks=[dict(t='table', cols=[('Day', 90), ('Pillar', 140), ('Format', 130), ('Topic / caption idea', 470), ('Time', 90), ('Status', 120)], hl=1, rows=[
           ['Sat', 'Education', 'Carousel', '5 signs your vegetables have chemicals', '8:30 pm', '!Scheduled'], ['Sun', 'Proof', 'Reel 25s', 'Farm visit + lab test report in 25 seconds', '9:00 pm', '!Scheduled'],
           ['Mon', 'Community', 'Poll', 'Which vegetable do your kids refuse to eat?', '1:00 pm', 'Draft'], ['Tue', 'Offer', 'Image', 'Free delivery this week on orders over 1,500', '8:00 pm', 'Draft'],
           ['Wed', 'Education', 'Reel 30s', 'Recipe: 10-minute organic khichuri', '9:00 pm', 'Idea'], ['Thu', 'Proof', 'Story', 'Customer review screenshot + reply', '7:00 pm', 'Idea'],
           ['Fri', 'Community', 'Live 15m', 'Q&A with the farmer', '4:00 pm', 'Idea']])],
       marks=['row:1'], note=('Rule of thumb: 80 % helpful/proof content, 20 % selling.', ['Post when your audience is online – check Insights → Audience after 2 weeks.']))
screen('dm02-c-insights', 'Facebook', 'facebook.com/professional_dashboard/insights', META, FBNAV, 'Insights',
       title='Insights – last 28 days', blocks=[dict(t='cards', items=[('Reach', '86.4K', '+42 %'), ('Content interactions', '5.1K', '+18 %'), ('Link clicks', '1,240', '+9 %'), ('New followers', '612', '+31 %')]),
           dict(t='chart', kind='line', label='Reach per day', values=[1.2, 1.5, 1.4, 2.2, 3.8, 2.9, 2.5, 3.1, 4.6, 4.1, 3.7, 5.2, 6.8, 5.5]),
           dict(t='table', cols=[('Top content', 470), ('Format', 140), ('Reach', 140), ('Interactions', 140)], hl=0, rows=[
               ['Farm visit + lab test report in 25 seconds', 'Reel', '31.2K', '1,904'], ['5 signs your vegetables have chemicals', 'Carousel', '18.7K', '1,122']])],
       marks=['card:Reach', 'row:0'])

# 03 Canva + AI
screen('dm03-a-canva-editor', 'Canva', 'canva.com/design/  ·  Instagram post (1080 × 1080)', CANVA,
       ['Design', 'Elements', 'Text', 'Brand', 'Uploads', 'Apps', 'Magic Media'], 'Brand',
       title='Editor – Instagram post 1080 × 1080', blocks=[dict(t='row', ws=[330, 700], items=[
           dict(t='post', headline='Safe food\nfor your kids', sub='Lab-tested · Delivered in 24h', badge='100% ORGANIC', cta='Order on WhatsApp', size=330, bg='#14532d'),
           dict(t='fields', lw=150, fw=420, items=[('Brand colours', '#14532D   #FACC15   #FFFFFF', 'text'), ('Heading font', 'Poppins ExtraBold', 'drop'), ('Body font', 'Hind Siliguri', 'drop'),
                                                    ('Logo', 'greenleaf-logo.png', 'text'), ('Resize', 'Story 1080×1920, FB cover', 'drop')])]),
           dict(t='buttons', items=['Share', 'Download PNG', 'Schedule'], primary='Download PNG', right=True)],
       marks=['nav', 'post', 'Brand colours', 'Resize', 'btn:Download PNG'])
screen('dm03-b-ai-prompt', 'AI assistant', 'chat.openai.com  ·  any AI chat tool', AI,
       title='Prompt → 3 caption options', blocks=[dict(t='chat', items=[
           ('user', 'You are a social media copywriter for GreenLeaf Organic, Dhaka.\nAudience: working mothers 28–40. Tone: warm, trustworthy, Bangla + English.\nWrite 3 Facebook captions (max 60 words) for a reel showing our lab test report.\nEach must end with a WhatsApp call to action and 3 hashtags.'),
           ('ai', 'Option 1: সবজিতে কেমিক্যাল আছে কিনা ভাবছেন? আমাদের প্রতিটা batch lab-tested ✅\nরিপোর্ট দেখুন reel-এ, আর আজই order করুন WhatsApp-এ 👉 01700-000000\n#SafeFood #OrganicDhaka #GreenLeaf'),
           ('user', 'Make option 1 shorter and add a line about free delivery over 1,500 BDT.')])],
       marks=['msg:0', 'msg:1'], note=('AI gives a first draft – always check facts, prices and Bangla spelling yourself.', ['Never paste customer phone numbers or private data into an AI tool.']))

# 04 Meta Business Suite & Ads Manager
MBS = ['Home', 'Inbox', 'Planner', 'Content', 'Insights', 'Ads', 'All tools', 'Settings']
screen('dm04-a-business-settings', 'Meta Business Suite', 'business.facebook.com/settings  ·  Business portfolio', META, MBS, 'Settings',
       title='Business portfolio settings', blocks=[dict(t='tabs', items=['Business assets', 'People', 'Partners', 'Ad accounts', 'Pixels / Datasets', 'Billing'], on='Business assets'),
           dict(t='table', cols=[('Asset', 330), ('Type', 180), ('ID', 220), ('People with access', 260)], hl=1, rows=[
               ['GreenLeaf Organic', 'Facebook Page', '1048…2291', 'Rahman (Full control)'], ['GreenLeaf - Ads BDT', 'Ad account (BDT, Asia/Dhaka)', 'act_5521…09', 'Rahman, Nadia (Advertiser)'],
               ['@greenleaforganic', 'Instagram account', '1784…5530', 'Rahman (Full control)'], ['GreenLeaf Website', 'Dataset (Pixel)', '9921…4410', 'Rahman']]),
           dict(t='buttons', items=['+ Add', 'Assign people'], primary='+ Add')],
       marks=['tab:Business assets', 'row:1', 'btn:+ Add'], note=('Ad account currency and time zone cannot be changed later.', ['Choose BDT and Asia/Dhaka when you create it, and give staff "partial" access only.']))
screen('dm04-b-planner', 'Meta Business Suite', 'business.facebook.com/latest/content_calendar', META, MBS, 'Planner',
       title='Create post', blocks=[dict(t='row', ws=[620, 450], items=[
           dict(t='fields', lw=150, fw=440, items=[('Post to', 'GreenLeaf Organic (FB) + @greenleaforganic (IG)', 'drop'), ('Media', 'farm-visit-reel.mp4  (0:25)', 'text'),
                                                  ('Text', 'রিপোর্ট দেখুন reel-এ 👇 Lab-tested organic\nvegetables, free delivery over 1,500 BDT.', 'textarea'),
                                                  ('Schedule', 'Sun, 9:00 pm (Asia/Dhaka)', 'drop'), ('Button', 'Send WhatsApp message', 'drop')]),
           dict(t='post', headline='Farm to your\nkitchen', sub='Reel preview', badge='REEL', cta='WhatsApp', size=300, bg='#166534')]),
           dict(t='buttons', items=['Save as draft', 'Schedule'], primary='Schedule', right=True)],
       marks=['Post to', 'Schedule', 'btn:Schedule'])
screen('dm04-c-campaign-objective', 'Ads Manager', 'adsmanager.facebook.com  ·  Create new campaign', META,
       title='Choose a campaign objective', sub='Buying type: Auction',
       blocks=[dict(t='chips', cw=320, items=['Awareness', 'Traffic', 'Engagement', 'Leads', 'App promotion', 'Sales'], on=['Engagement']),
               dict(t='text', s='Engagement → Messages: people start a WhatsApp or Messenger chat with you.\nGood first campaign for a shop that sells through chat; switch to Sales after the Pixel has purchase data.', size=15),
               dict(t='buttons', items=['Cancel', 'Continue'], primary='Continue', right=True)],
       marks=['chip:Engagement', 'btn:Continue'])

# 05 Advanced FB/IG ads
screen('dm05-a-events-manager', 'Events Manager', 'business.facebook.com/events_manager2  ·  GreenLeaf Website', META,
       ['Overview', 'Test events', 'Diagnostics', 'History', 'Settings'], 'Overview', title='Dataset: GreenLeaf Website (Pixel + Conversions API)',
       blocks=[dict(t='table', cols=[('Event', 220), ('Received from', 260), ('Last received', 200), ('Total events (7d)', 200), ('Status', 160)], hl=3, rows=[
           ['PageView', 'Browser · Server', '2 minutes ago', '24,810', '!Active'], ['ViewContent', 'Browser · Server', '4 minutes ago', '9,302', '!Active'],
           ['AddToCart', 'Browser', '12 minutes ago', '1,477', '!Active'], ['Purchase', 'Browser · Server', '31 minutes ago', '318', '!Active'],
           ['Lead', 'Browser', '3 hours ago', '96', '!Active']]),
           dict(t='cards', items=[('Event match quality (Purchase)', '7.8 / 10', '+ add email & phone'), ('Deduplication', 'OK', 'event_id matched')])],
       marks=['row:3', 'card:Event match quality (Purchase)'])
screen('dm05-b-audiences', 'Ads Manager', 'adsmanager.facebook.com/audiences', META,
       ['Campaigns', 'Audiences', 'Events Manager', 'Reports'], 'Audiences', title='Create a custom audience → lookalike',
       blocks=[dict(t='fields', items=[('Source', 'Website (GreenLeaf Website dataset)', 'drop'), ('Events', 'AddToCart  AND NOT  Purchase', 'drop'), ('Retention', '14 days', 'text'),
                                       ('Audience name', 'WEB - Cart 14d - no purchase', 'text')]),
               dict(t='text', s='Then: Create → Lookalike audience', weight=700, fill='#111827', size=15),
               dict(t='fields', items=[('Source', 'Purchasers 180d (318 people)', 'drop'), ('Location', 'Bangladesh', 'drop'), ('Audience size', '1 %  (≈ 1.1 M people)', 'drop')])],
       marks=['Events', 'Retention', 'Audience size'])
screen('dm05-c-ab-results', 'Ads Manager', 'adsmanager.facebook.com  ·  A/B test results', META,
       ['Campaigns', 'Audiences', 'Events Manager', 'Reports', 'Experiments'], 'Experiments', title='A/B test: creative – Reel vs Carousel (7 days, 5,000 BDT each)',
       blocks=[dict(t='table', cols=[('Ad', 280), ('Spend', 120), ('CTR', 100), ('CPC', 110), ('Purchases', 130), ('Cost / purchase', 160), ('Winner', 120)], hl=0, rows=[
           ['A – Farm reel 25s', '৳5,000', '2.9 %', '৳6.10', '41', '৳122', '!95 % chance'], ['B – Carousel "5 signs"', '৳5,000', '1.6 %', '৳9.80', '22', '৳227', '']]),
           dict(t='chart', kind='bar', label='Cost per purchase (lower is better)', values=[122, 227], w=520, h=180)],
       marks=['row:0'], note=('Change one thing per test (creative OR audience OR copy) and wait for ~50 conversions per side.', ['Scale the winner slowly: +20–30 % budget every 2–3 days.']))

# 06 Google Ads & YouTube
GADS = ['Overview', 'Campaigns', 'Ad groups', 'Keywords', 'Ads', 'Audiences', 'Goals', 'Tools']
screen('dm06-a-new-campaign', 'Google Ads', 'ads.google.com  ·  New campaign', GOOG, GADS, 'Campaigns', title='Choose your objective → campaign type',
       blocks=[dict(t='chips', cw=250, items=['Sales', 'Leads', 'Website traffic', 'App promotion', 'Awareness', 'Local visits'], on=['Sales']),
               dict(t='chips', cw=200, items=['Search', 'Performance Max', 'Display', 'Shopping', 'Video'], on=['Search']),
               dict(t='fields', items=[('Conversion goal', 'Purchases (website) – Primary', 'drop'), ('Campaign name', 'SRCH - Organic vegetables - Dhaka', 'text')])],
       marks=['chip:Sales', 'chip:Search', 'Conversion goal'])
screen('dm06-b-rsa', 'Google Ads', 'ads.google.com  ·  Keywords and ads', GOOG, GADS, 'Ads', title='Ad group: Organic vegetables',
       blocks=[dict(t='row', ws=[420, 650], items=[
           dict(t='table', cols=[('Keyword', 280), ('Match', 120)], rows=[['organic vegetables dhaka', 'Phrase'], ['[organic vegetable delivery]', 'Exact'],
                                                                          ['chemical free vegetables', 'Phrase'], ['organic sobji', 'Phrase'], ['– free (negative)', 'Negative']], hl=1),
           dict(t='fields', lw=130, fw=500, items=[('Final URL', 'greenleaforganic.example/vegetables', 'text'), ('Headline 1', 'Organic Vegetables in Dhaka', 'text'), ('Headline 2', 'Lab-Tested, Chemical-Free', 'text'),
                                                  ('Headline 3', 'Delivered Within 24 Hours', 'text'), ('Description 1', 'Fresh from our farm. Cash on delivery.', 'text')])]),
           dict(t='cards', items=[('Ad strength', 'Good', 'add 6 more headlines for Excellent'), ('Daily budget', '৳800', 'Maximize conversions')])],
       marks=['row:1', 'Headline 1', 'card:Ad strength'])
screen('dm06-c-youtube', 'Google Ads', 'ads.google.com  ·  Video campaign', YT, GADS, 'Campaigns', title='Video campaign → Skippable in-stream',
       blocks=[dict(t='fields', items=[('YouTube video', 'youtube.com/watch?v=… "10-minute organic khichuri"', 'text'), ('Ad format', 'Skippable in-stream', 'drop'),
                                       ('Bidding', 'Target CPV  ৳1.50', 'drop'), ('Audience', 'Parents · Cooking enthusiasts · Bangladesh', 'drop'),
                                       ('Call to action', 'Order now → greenleaforganic.example', 'text'), ('Companion banner', 'Auto-generated from channel', 'drop')])],
       marks=['YouTube video', 'Ad format', 'Bidding', 'Audience'], note=('Hook in the first 5 seconds – viewers can skip after that and you do not pay.', ['You pay (CPV) only when someone watches 30 s (or the whole ad) or clicks.']))

# 07 SEO
screen('dm07-a-keyword-planner', 'Keyword Planner', 'ads.google.com/aw/keywordplanner  ·  Discover new keywords', GOOG,
       title='Keyword ideas – "organic vegetables" · Bangladesh · English & Bengali',
       blocks=[dict(t='table', cols=[('Keyword', 360), ('Avg. monthly searches', 220), ('Competition', 160), ('Top of page bid (high)', 220), ('Intent', 160)], hl=1, rows=[
           ['organic vegetables', '1K – 10K', 'Medium', '৳18.40', 'Info / buy'], ['organic vegetables home delivery dhaka', '100 – 1K', 'Low', '৳12.10', '!Buy'],
           ['chemical free vegetables', '100 – 1K', 'Low', '৳9.70', 'Info'], ['organic honey price in bangladesh', '1K – 10K', 'High', '৳22.00', '!Buy'],
           ['how to wash vegetables pesticide', '1K – 10K', 'Low', '৳3.20', 'Info (blog)'], ['organic food shop near me', '100 – 1K', 'Medium', '৳15.60', '!Local'],
           ['অর্গানিক সবজি', '100 – 1K', 'Low', '৳6.10', 'Buy']])],
       marks=['row:1'], note=('Pick keywords with buying intent for product pages, and "how to" keywords for blog posts.', ['Long-tail (4+ words) keywords have less volume but rank faster and convert better.']))
screen('dm07-b-onpage', 'WordPress', 'greenleaforganic.example/wp-admin  ·  Edit page', WP,
       ['Dashboard', 'Posts', 'Pages', 'Products', 'Media', 'SEO', 'Settings'], 'Pages', title='Organic Vegetables Home Delivery in Dhaka',
       blocks=[dict(t='row', ws=[560, 510], items=[
           dict(t='text', s='H1: Organic Vegetables Home Delivery in Dhaka\n\nIntro (first 100 words contain the keyword)…\nH2: Why our vegetables are chemical-free\nH2: How delivery works (24 hours)\nH2: Price list\nH2: FAQ\nImage alt: "organic tomato from GreenLeaf farm"', size=15, fill='#111827'),
           dict(t='fields', lw=150, fw=340, items=[('Focus keyword', 'organic vegetables dhaka', 'text'), ('SEO title', 'Organic Vegetables Dhaka | 24h Delivery', 'text'),
                                                  ('Slug', '/organic-vegetables-dhaka', 'text'), ('Meta description', 'Lab-tested organic vegetables delivered\nin Dhaka within 24 hours. Order now.', 'textarea')])]),
           dict(t='cards', items=[('SEO score', '86 / 100', 'Good'), ('Readability', 'Good', ''), ('Internal links', '4', '+ link to honey & fish pages')])],
       marks=['Focus keyword', 'SEO title', 'Meta description', 'card:SEO score'])
screen('dm07-c-search-console', 'Search Console', 'search.google.com/search-console  ·  Performance', GOOG,
       ['Overview', 'Performance', 'URL inspection', 'Pages', 'Sitemaps', 'Core Web Vitals', 'Links'], 'Performance', title='Search results – last 3 months',
       blocks=[dict(t='cards', items=[('Total clicks', '3,412', '+65 %'), ('Total impressions', '96.8K', '+120 %'), ('Average CTR', '3.5 %', ''), ('Average position', '11.4', '+6.2')]),
               dict(t='table', cols=[('Query', 430), ('Clicks', 150), ('Impressions', 170), ('Position', 150)], hl=1, rows=[
                   ['organic vegetables dhaka', '612', '9,840', '4.1'], ['organic honey price in bangladesh', '118', '14,220', '~12.8'], ['greenleaf organic', '980', '1,450', '1.0']])],
       marks=['card:Average position', 'row:1'], note=('Position 11–20 = page 2. Improve these pages first (content, title, internal links):', ['small changes move them to page 1, where most clicks are.']))

# 08 Technical / local SEO
screen('dm08-a-pagespeed', 'PageSpeed Insights', 'pagespeed.web.dev  ·  greenleaforganic.example (mobile)', GOOG,
       title='Mobile report – before optimisation',
       blocks=[dict(t='score', items=[('Performance', 41), ('Accessibility', 88), ('Best Practices', 92), ('SEO', 91)]),
               dict(t='table', cols=[('Metric', 380), ('Value', 200), ('Good is', 200), ('Fix', 400)], hl=0, rows=[
                   ['Largest Contentful Paint (LCP)', '~6.8 s', '< 2.5 s', 'Compress hero image to WebP, lazy-load'], ['Interaction to Next Paint (INP)', '310 ms', '< 200 ms', 'Remove unused plugins / scripts'],
                   ['Cumulative Layout Shift (CLS)', '0.21', '< 0.1', 'Set width/height on images and banners']])],
       marks=['score:Performance', 'row:0'])
screen('dm08-b-sitemaps', 'Search Console', 'search.google.com/search-console  ·  Sitemaps', GOOG,
       ['Overview', 'Performance', 'URL inspection', 'Pages', 'Sitemaps', 'Core Web Vitals', 'Links'], 'Sitemaps', title='Add a new sitemap',
       blocks=[dict(t='fields', items=[('Sitemap URL', 'https://greenleaforganic.example/sitemap_index.xml', 'text')]),
               dict(t='buttons', items=['Submit'], primary='Submit'),
               dict(t='table', cols=[('Sitemap', 420), ('Type', 120), ('Submitted', 150), ('Status', 140), ('Discovered pages', 180)], hl=0, rows=[
                   ['/sitemap_index.xml', 'Index', 'Oct 18, 2026', '!Success', '146'], ['/product-sitemap.xml', 'Sitemap', 'Oct 18, 2026', '!Success', '112']])],
       marks=['Sitemap URL', 'btn:Submit', 'row:0'])
screen('dm08-c-business-profile', 'Google Business Profile', 'business.google.com  ·  GreenLeaf Organic – Dhanmondi', '#34a853',
       title='Edit profile', blocks=[dict(t='row', ws=[640, 430], items=[
           dict(t='fields', lw=150, fw=470, items=[('Business name', 'GreenLeaf Organic', 'text'), ('Category', 'Organic food store (+ Grocery delivery)', 'drop'),
                                                  ('Hours', 'Sat–Thu 9 am – 9 pm', 'text'), ('Phone', '+880 1700-000000', 'text'), ('Website', 'greenleaforganic.example', 'text'),
                                                  ('Service area', 'Dhanmondi, Mohammadpur, Mirpur, Uttara', 'text')]),
           dict(t='cards', items=[('Rating', '4.8 ★', '126 reviews')])]),
           dict(t='buttons', items=['Add photos', 'Reply to reviews', 'Save'], primary='Save', right=True)],
       marks=['Category', 'Service area', 'card:Rating'])

# 09 Lead gen
screen('dm09-a-instant-form', 'Ads Manager', 'adsmanager.facebook.com  ·  Instant form', META,
       title='Create instant form: "Free organic starter box – book a trial"',
       blocks=[dict(t='fields', items=[('Form type', ['More volume', '*Higher intent'], 'radio'), ('Intro headline', 'Get a FREE starter box with your first order', 'text'),
                                       ('Questions', 'Full name · Phone number · Area (multiple choice)', 'text'), ('Custom question', 'How many people in your family? (1–2 / 3–4 / 5+)', 'drop'),
                                       ('Privacy policy', 'greenleaforganic.example/privacy', 'text'), ('Completion message', 'We will call you within 1 hour (9am–9pm)', 'text')])],
       marks=['opt:Higher intent', 'Custom question', 'Privacy policy'], note=('"Higher intent" adds a review screen: fewer leads, but real ones.', ['Leads go cold fast – call within 1 hour (connect the form to a sheet or CRM).']))
screen('dm09-b-crm-pipeline', 'Trello', 'trello.com/b/  ·  GreenLeaf – Lead pipeline', TRELLO,
       title='Lead pipeline', blocks=[dict(t='kanban', cols=[('New lead', ['Farhana – Mirpur\nform · 10:12 am', 'Sabbir – Uttara\nform · 10:40 am', 'Mitu – Dhanmondi\nWhatsApp · 11:05 am']),
                                                            ('Contacted', ['Rafiq – Banani\ncalled 10:30 · wants honey', 'Tania – Mohammadpur\nsent price list']),
                                                            ('Trial box sent', ['Jahid – Gulshan\ndelivered today']), ('Customer', ['Nusrat – Uttara\n2nd order ✔', 'Arif – Mirpur\nweekly box ✔'])])],
       marks=['card:0:0', 'card:3:0'])
screen('dm09-c-funnel-numbers', 'Google Sheets', 'docs.google.com/spreadsheets/  ·  Funnel report (October)', SHEET,
       title='Funnel numbers – October', blocks=[dict(t='table', cols=[('Stage', 300), ('People', 160), ('Rate to next stage', 220), ('Cost', 160)], hl=2, rows=[
           ['Saw the ad (reach)', '120,000', '1.8 % clicked', '৳18,000'], ['Opened the form / landing page', '2,160', '18 % submitted', ''], ['Leads', '389', '~41 % reached by phone', '৳46 / lead'],
           ['Contacted', '160', '52 % took trial box', ''], ['Trial → paying customer', '83', '', '৳217 / customer']]),
           dict(t='chart', kind='bar', label='Funnel (people)', values=[120, 21.6, 3.9, 1.6, 0.83], h=170, w=620)],
       marks=['row:2'], note=('Biggest leak: only 41 % of leads were reached by phone.', ['Fix the follow-up (faster calls, WhatsApp message) before spending more on ads.']))

# 10 Email
MC = ['Home', 'Campaigns', 'Audience', 'Automations', 'Content', 'Analytics', 'Website']
screen('dm10-a-audience', 'Mailchimp', 'admin.mailchimp.com/audience  ·  GreenLeaf customers', MAIL, MC, 'Audience', title='Audience: GreenLeaf customers (2,418 contacts)',
       blocks=[dict(t='table', cols=[('Email', 320), ('Tags', 300), ('Source', 200), ('Status', 160)], hl=0, rows=[
           ['nusrat@example.com', 'customer, honey, uttara', 'Checkout', '!Subscribed'], ['rafiq@example.com', 'lead, trial-box', 'Signup form', '!Subscribed'],
           ['mitu@example.com', 'lead', 'Facebook lead form', '!Subscribed'], ['old@example.com', 'customer', 'Import', '~Unsubscribed']]),
           dict(t='fields', items=[('Signup form', 'Embedded form · double opt-in ON', 'drop'), ('Lead magnet', '"7-day organic meal plan" PDF', 'text')])],
       marks=['row:0', 'Signup form', 'Lead magnet'])
screen('dm10-b-automation', 'Mailchimp', 'admin.mailchimp.com/customer-journey', MAIL, MC, 'Automations', title='Customer journey: Welcome series',
       blocks=[dict(t='flow', items=[('trigger', 'Contact joins audience (tag: lead)'), ('email', 'Email 1 – Your 7-day meal plan (PDF)'), ('wait', 'Wait 2 days'),
                                     ('email', 'Email 2 – Our farm & lab test story'), ('cond', 'If: placed an order?  No ↓  /  Yes → end'), ('email', 'Email 3 – 10 % off first order (48h)'), ('end', 'Exit journey')])],
       marks=['flow:0', 'flow:4'])
screen('dm10-c-report', 'Mailchimp', 'admin.mailchimp.com/reports  ·  "Winter vegetables are here"', MAIL, MC, 'Analytics', title='Campaign report',
       blocks=[dict(t='cards', items=[('Open rate', '38.2 %', 'industry ≈ 30 %'), ('Click rate', '4.9 %', 'industry ≈ 2.5 %'), ('Orders', '57', '৳98,400 revenue'), ('Unsubscribed', '0.3 %', '')]),
               dict(t='table', cols=[('Link', 520), ('Unique clicks', 180), ('Orders', 160)], hl=0, rows=[
                   ['/winter-vegetable-box', '71', '39'], ['/organic-honey', '24', '11'], ['WhatsApp button', '18', '7']])],
       marks=['card:Open rate', 'card:Click rate', 'row:0'])

# 11 GA4 & GTM
screen('dm11-a-ga4-stream', 'Google Analytics', 'analytics.google.com  ·  Admin → Data streams', GA,
       ['Home', 'Reports', 'Explore', 'Advertising', 'Admin'], 'Admin', title='Web stream details',
       blocks=[dict(t='fields', items=[('Stream name', 'GreenLeaf website', 'text'), ('Stream URL', 'https://greenleaforganic.example', 'text'),
                                       ('Measurement ID', 'G-AB12CD34EF', 'text'), ('Enhanced measurement', True, 'toggle'), ('Time zone / currency', 'Asia/Dhaka · BDT', 'text')]),
               dict(t='text', s='Enhanced measurement collects page views, scrolls, outbound clicks, site search, video and file downloads automatically.', size=14)],
       marks=['Measurement ID', 'Enhanced measurement'])
screen('dm11-b-gtm-tag', 'Tag Manager', 'tagmanager.google.com  ·  GTM-K7Q2X9 · Workspace', GTM,
       ['Overview', 'Tags', 'Triggers', 'Variables', 'Folders', 'Templates'], 'Tags', title='New tag: GA4 – generate_lead',
       blocks=[dict(t='fields', items=[('Tag type', 'Google Analytics: GA4 Event', 'drop'), ('Measurement ID', 'G-AB12CD34EF', 'text'), ('Event name', 'generate_lead', 'text'),
                                       ('Event parameters', 'form_name = trial_box', 'text'), ('Trigger', 'Form submit – Trial box form (Form ID equals trial-form)', 'drop')]),
               dict(t='buttons', items=['Preview', 'Submit'], primary='Submit', right=True)],
       marks=['Tag type', 'Event name', 'Trigger', 'btn:Preview'])
screen('dm11-c-key-events', 'Google Analytics', 'analytics.google.com  ·  Admin → Events', GA,
       ['Home', 'Reports', 'Explore', 'Advertising', 'Admin'], 'Admin', title='Events (last 28 days)',
       blocks=[dict(t='table', cols=[('Event name', 300), ('Count', 160), ('Users', 160), ('Mark as key event', 220)], hl=2, rows=[
           ['page_view', '61,204', '14,980', ''], ['add_to_cart', '2,911', '1,702', ''], ['generate_lead', '402', '389', '!● Key event'], ['purchase', '331', '298', '!● Key event'],
           ['click_whatsapp', '1,188', '1,021', '!● Key event']]),
           dict(t='text', s='Next: Admin → Product links → Google Ads links (import key events as conversions) · Meta: same events via the Pixel / CAPI.', size=14)],
       marks=['row:2', 'row:3'])

# 12 E-commerce & remarketing
screen('dm12-a-catalog', 'Commerce Manager', 'business.facebook.com/commerce  ·  GreenLeaf catalog', META,
       ['Overview', 'Catalog', 'Items', 'Sets', 'Data sources', 'Events'], 'Items', title='Catalog items (112) – data source: website feed, daily',
       blocks=[dict(t='table', cols=[('Item', 330), ('Content ID', 160), ('Price', 120), ('Availability', 150), ('Issues', 220)], hl=3, rows=[
           ['Organic tomato 1 kg', 'veg-tom-1', '৳180', 'in stock', '!None'], ['Sundarban honey 500 g', 'hny-500', '৳650', 'in stock', '!None'], ['Deshi chicken (whole)', 'chk-01', '৳780', 'out of stock', ''],
           ['Winter vegetable box', 'box-win', '৳1,450', 'in stock', '~Image too small (min 500 px)']]),
           dict(t='fields', items=[('Content ID match', 'Pixel content_ids = catalog Content ID  ✔ 98 %', 'text')])],
       marks=['row:3', 'Content ID match'])
screen('dm12-b-merchant-center', 'Merchant Center', 'merchants.google.com  ·  Products → Needs attention', GOOG,
       ['Overview', 'Products', 'Marketing', 'Performance', 'Settings'], 'Products', title='Products – 108 approved · 4 need attention',
       blocks=[dict(t='table', cols=[('Product', 330), ('Status', 160), ('Issue', 380), ('Fix', 200)], hl=0, rows=[
           ['Sundarban honey 500 g', '~Disapproved', 'Price mismatch (website ৳690, feed ৳650)', 'update feed'], ['Organic rice 5 kg', '~Limited', 'Missing GTIN / brand', 'add brand'],
           ['Winter vegetable box', '~Disapproved', 'Image has promotional text', 'clean photo']]),
           dict(t='cards', items=[('Approved', '108', ''), ('Free listings clicks (28d)', '1,940', '+')])],
       marks=['row:0'])
screen('dm12-c-retargeting', 'Ads Manager', 'adsmanager.facebook.com  ·  Advantage+ catalog ads', META,
       title='Ad set: Retarget – viewed or added to cart, not purchased',
       blocks=[dict(t='fields', items=[('Catalog', 'GreenLeaf catalog (112 items)', 'drop'), ('Product set', 'All in-stock products', 'drop'),
                                       ('Audience', ['*Retarget products', 'Broad audience'], 'radio'), ('Rule', 'Viewed or added to cart in last 14 days, not purchased', 'drop'),
                                       ('Ad copy', 'Still thinking about {{product.name}}? Only {{product.price}} – delivered in 24h', 'text')])],
       marks=['Catalog', 'opt:Retarget products', 'Rule', 'Ad copy'], note=('Dynamic ads show each person the exact product they looked at.', ['Exclude buyers of the last 7 days, and cap frequency to avoid annoying people.']))

# 13 Fiverr / Upwork
screen('dm13-a-fiverr-gig', 'Fiverr', 'fiverr.com/seller  ·  Create a new gig', FIVERR,
       title='Gig overview → pricing', blocks=[dict(t='tabs', items=['Overview', 'Pricing', 'Description & FAQ', 'Requirements', 'Gallery', 'Publish'], on='Pricing'),
           dict(t='fields', items=[('Gig title', 'I will set up and manage your Facebook and Instagram ads', 'text'), ('Category', 'Digital Marketing › Social Media Advertising', 'drop'),
                                   ('Search tags', 'facebook ads, instagram ads, meta ads, pixel, ads manager', 'text')]),
           dict(t='table', cols=[('', 210), ('Basic', 250), ('Standard', 250), ('Premium', 250)], hl=1, rows=[
               ['Price', '$40', '$90', '$180'], ['Delivery', '2 days', '4 days', '7 days'], ['Includes', '1 campaign, 2 ads', 'Pixel + 2 campaigns', 'Pixel/CAPI + 3 campaigns + report']])],
       marks=['tab:Pricing', 'Gig title', 'row:1'])
screen('dm13-b-upwork-profile', 'Upwork', 'upwork.com/freelancers/settings/profile', UPWORK,
       title='Freelancer profile', blocks=[dict(t='fields', items=[('Title', 'Meta & Google Ads Specialist | E-commerce Growth | GA4 Tracking', 'text'),
           ('Overview (first 2 lines)', 'I help online shops get more sales from Facebook, Instagram and Google ads.\nRecent: 4.1x ROAS for an organic food store in 90 days.', 'textarea'),
           ('Hourly rate', '$15.00 / hr', 'text'), ('Skills', 'Facebook Ads · Google Ads · GA4 · GTM · Shopify · Copywriting', 'text'), ('Portfolio', '3 case studies with screenshots and results', 'text')])],
       marks=['Title', 'Overview (first 2 lines)', 'Portfolio'], note=('Clients see only the title and the first 2 lines in search – put the result there.', ['Complete profile + ID verification + a video intro increase invites.']))
screen('dm13-c-job-search', 'Upwork', 'upwork.com/nx/search/jobs/?q=facebook ads', UPWORK,
       ['Best matches', 'Most recent', 'Saved jobs', 'Filters'], 'Most recent', title='Jobs: "facebook ads"  ·  filters: payment verified, < 10 proposals, entry/intermediate',
       blocks=[dict(t='table', cols=[('Job', 450), ('Budget', 130), ('Proposals', 120), ('Client', 220), ('Posted', 110)], hl=0, rows=[
           ['Facebook ads for a skincare Shopify store (US)', '$300', '5 to 10', '✔ verified · $8k spent · 4.9★', '18 min'], ['Set up Meta Pixel + CAPI on WooCommerce', '$120', 'Less than 5', '✔ verified · $1k spent', '42 min'],
           ['Need ads expert ASAP!!! cheap', '$20', '50+', '✘ not verified', '1 hour'], ['Google Ads search campaign for dentist', '$25/hr', '10 to 15', '✔ verified · 4.7★', '2 hours']])],
       marks=['row:0', 'row:2'])

# 14 Proposal / pricing / client management
screen('dm14-a-proposal', 'Upwork', 'upwork.com/ab/proposals/job/  ·  Submit a proposal', UPWORK,
       title='Submit a proposal – "Facebook ads for a skincare Shopify store"', blocks=[dict(t='fields', lw=170, fw=880, items=[
           ('Cover letter', 'Hi Sarah – I checked your store: the Pixel fires PageView but not Purchase, so Meta cannot\noptimise for sales. I would (1) fix Purchase + CAPI, (2) test 3 UGC creatives, (3) report\nweekly. Similar result: organic store 4.1x ROAS in 90 days (screenshot attached).\nCan I ask: what is your target cost per purchase?', 'textarea'),
           ('Payment', ['*By milestone', 'By project'], 'radio'), ('Milestone 1', 'Tracking fix + audit report – $80 (3 days)', 'text'), ('Milestone 2', 'Campaign setup + 3 creatives – $220 (7 days)', 'text'),
           ('Attachment', 'case-study-greenleaf.pdf', 'text')])],
       marks=['Cover letter', 'opt:By milestone', 'Attachment'])
screen('dm14-b-pricing', 'Google Sheets', 'docs.google.com/spreadsheets/  ·  Pricing calculator', SHEET,
       title='Monthly retainer pricing (local clients, BDT)', blocks=[dict(t='table', cols=[('Package', 200), ('Includes', 520), ('Hours / month', 150), ('Price / month', 180)], hl=1, rows=[
           ['Starter', 'Page management, 12 posts, 1 ad campaign, monthly report', '18', '৳15,000'], ['Growth', '20 posts + 8 reels, 3 campaigns, Pixel, weekly report', '35', '৳30,000'],
           ['Performance', 'Growth + Google Ads + GA4/GTM + landing page tests', '55', '৳50,000'], ['Ad spend', 'Paid by the client directly (not included)', '', '–']]),
           dict(t='text', s='Hourly cost check: (salary + tools + tax) ÷ billable hours  →  ৳30,000 ÷ 35 h ≈ ৳860/h', size=15, weight=700, fill='#111827')],
       marks=['row:1'])
screen('dm14-c-client-board', 'Trello', 'trello.com/b/  ·  Client – GreenLeaf (Growth plan)', TRELLO,
       title='Client board – November', blocks=[dict(t='kanban', cols=[('To do', ['Brief: winter campaign\ndue Nov 3', 'Design 8 reels\ndue Nov 8']), ('In progress', ['Retargeting ads\nrunning since Nov 4', 'Blog: honey guide\ndraft']),
                                                                    ('Client review', ['Ad copy v2\nwaiting for approval']), ('Done', ['Weekly report #1\nsent Nov 7 ✔', 'Pixel CAPI fix ✔'])])],
       marks=['card:2:0', 'card:3:0'], note=('One board per client: they see progress without asking "any update?"', ['Send a short weekly report every Thursday: results, what we learned, next week.']))

# 15 Project & portfolio
screen('dm15-a-dashboard', 'Looker Studio', 'lookerstudio.google.com  ·  GreenLeaf – 90-day results', LOOKER,
       title='90-day campaign report (Aug–Oct)', blocks=[dict(t='cards', items=[('Revenue (online)', '৳14.2 L', '+212 %'), ('Orders', '1,018', '+188 %'), ('Ad spend', '৳3.4 L', ''), ('ROAS', '4.1x', '+1.6x')]),
           dict(t='row', items=[dict(t='chart', kind='line', label='Orders per week', values=[38, 42, 51, 60, 58, 71, 80, 86, 92, 101, 110, 116, 123], h=200),
                                dict(t='table', cols=[('Channel', 200), ('Orders', 110), ('Cost/order', 160)], hl=0, rows=[['Meta ads', '512', '৳310'], ['Google Search', '238', '৳270'], ['SEO (organic)', '164', '৳0'], ['Email', '104', '৳12']])])],
       marks=['card:ROAS', 'row:0'])
screen('dm15-b-case-study', 'Portfolio', 'rahman.example/portfolio/greenleaf-organic', '#0f766e',
       title='Case study: GreenLeaf Organic – 4.1x ROAS in 90 days', blocks=[dict(t='row', items=[
           dict(t='text', s='Client: organic food shop, Dhaka (online + WhatsApp)\nProblem: 90 orders/month, no tracking, boosting posts\n\nWhat I did:\n1. Persona, offer & content plan\n2. Pixel + CAPI, GA4 + GTM, key events\n3. Meta: reels test → retargeting catalog ads\n4. Google Search on buying keywords\n5. SEO pages + Business Profile\n6. Welcome email series', size=15, fill='#111827'),
           dict(t='cards', items=[('Orders / month', '90 → 340', ''), ('Cost / order', '৳420 → ৳215', '-49 %')])]),
           dict(t='text', s='"Rahman fixed our tracking first; after that every taka of ads made sense." – Owner, GreenLeaf (example testimonial)', size=15, fill='#0f766e', weight=700)],
       marks=['card:Orders / month'], note=('Portfolio = problem → action → measurable result, with screenshots.', ['Ask the client\'s permission and hide private numbers if needed.']))

# =====================================================================
# Lab diagrams (top image of each post)
# =====================================================================
N, L, make = mb.N, mb.L, mb.make
def flow(slug, n, title, sub, steps, colors=None):
    xs = [180 + i * (1240 / (len(steps) - 1)) for i in range(len(steps))]
    nodes = {}
    for i, (txt, lab, subl) in enumerate(steps):
        nodes[f's{i}'] = N('box', xs[i], 520, lab, [subl] if subl else [], text=txt, color=(colors or ['#4f46e5'])[i % len(colors or ['#4f46e5'])], size=104, fs=24 if len(txt) < 5 else 18)
    links = [L(f's{i}', f's{i+1}', style='flow') for i in range(len(steps) - 1)]
    make(slug, f'Digital Marketing Lab {n}', title, sub, nodes, links)

P = ['#0891b2', '#7c3aed', '#16a34a', '#ea580c', '#db2777', '#2563eb']
flow('dm-lab-01-fundamentals-freelancing', 1, 'Digital marketing fundamentals & freelancing', 'Persona → goal → channels → KPIs → career path',
     [('WHO', 'Persona', 'Busy Mother Nadia'), ('GOAL', 'SMART goal', '300 orders / month'), ('FUNNEL', 'Funnel', 'aware → buy → repeat'), ('KPI', 'KPIs & budget', 'cost per order'), ('JOB', 'Career', 'agency · freelance')], P)
flow('dm-lab-02-social-media-marketing', 2, 'Social media marketing & management', 'Page setup, content pillars, calendar, community and insights',
     [('PAGE', 'Optimised Page', 'bio · button'), ('4×', 'Content pillars', 'educate · proof'), ('CAL', 'Calendar', '7 posts / week'), ('CHAT', 'Community', 'reply < 1 hour'), ('DATA', 'Insights', 'reach · clicks')], P)
flow('dm-lab-03-canva-content-ai', 3, 'Canva, content creation & AI tools', 'Brand kit, post and reel design, AI-assisted copy',
     [('KIT', 'Brand kit', 'colours · fonts'), ('POST', 'Post design', '1080 × 1080'), ('REEL', 'Reel / story', '1080 × 1920'), ('AI', 'AI copy', 'prompt → edit'), ('PNG', 'Export & schedule', '')], P)
flow('dm-lab-04-meta-business-suite-ads-manager', 4, 'Meta Business Suite & Ads Manager', 'Business portfolio, assets, planner and the first campaign',
     [('BIZ', 'Business portfolio', 'page · IG · ad acct'), ('TEAM', 'People', 'roles'), ('PLAN', 'Planner', 'schedule posts'), ('ADS', 'Ads Manager', 'campaign → ad set → ad'), ('MSG', 'Messages', 'WhatsApp chats')], P)
flow('dm-lab-05-advanced-facebook-instagram-ads', 5, 'Advanced Facebook & Instagram ads', 'Pixel + CAPI, audiences, A/B tests and scaling',
     [('PIXEL', 'Pixel + CAPI', 'events'), ('AUD', 'Audiences', 'custom · lookalike'), ('A/B', 'A/B test', 'one variable'), ('WIN', 'Winner', 'cost / purchase'), ('SCALE', 'Scale', '+20 % / 3 days')], P)
flow('dm-lab-06-google-ads-youtube', 6, 'Google Ads & YouTube advertising', 'Search campaign, keywords, responsive search ads and video ads',
     [('GOAL', 'Conversion goal', 'purchase'), ('KW', 'Keywords', 'phrase · exact'), ('RSA', 'Search ads', '15 headlines'), ('YT', 'YouTube', 'skippable in-stream'), ('OPT', 'Optimise', 'search terms')], P)
flow('dm-lab-07-seo-keyword-research', 7, 'SEO, keyword research & website optimisation', 'Find keywords, map them to pages, optimise and measure',
     [('KW', 'Keyword research', 'Keyword Planner'), ('MAP', 'Keyword map', '1 page = 1 topic'), ('ON', 'On-page SEO', 'title · H1 · meta'), ('GSC', 'Search Console', 'clicks · position'), ('UP', 'Improve', 'page 2 → page 1')], P)
flow('dm-lab-08-technical-local-seo-links', 8, 'Technical SEO, local SEO & link building', 'Speed, indexing, schema, Google Business Profile and links',
     [('FAST', 'Core Web Vitals', 'LCP · INP · CLS'), ('MAP', 'Sitemap & robots', 'indexing'), ('{ }', 'Schema', 'LocalBusiness'), ('GBP', 'Business Profile', 'reviews'), ('LINK', 'Backlinks', 'local · PR')], P)
flow('dm-lab-09-lead-generation-funnel', 9, 'Lead generation & marketing funnel', 'Lead magnet, instant form, fast follow-up and a CRM pipeline',
     [('GIFT', 'Lead magnet', 'free starter box'), ('FORM', 'Instant form', 'higher intent'), ('1H', 'Follow-up', 'call < 1 hour'), ('CRM', 'Pipeline', 'new → customer'), ('%', 'Funnel report', 'find the leak')], P)
flow('dm-lab-10-email-marketing-automation', 10, 'Email marketing & automation', 'List building, segments, welcome journey and campaign reports',
     [('FORM', 'Signup form', 'double opt-in'), ('TAG', 'Segments', 'tags'), ('AUTO', 'Welcome journey', '3 emails'), ('SEND', 'Campaign', 'A/B subject'), ('RPT', 'Report', 'open · click · orders')], P)
flow('dm-lab-11-ga4-gtm-conversion-tracking', 11, 'Google Analytics 4, GTM & conversion tracking', 'Property, stream, tags, triggers, key events and ad platforms',
     [('GA4', 'Property & stream', 'G-XXXX'), ('GTM', 'Tag Manager', 'container'), ('TAG', 'Tags & triggers', 'generate_lead'), ('KEY', 'Key events', 'purchase · lead'), ('ADS', 'Import to ads', 'Google · Meta')], P)
flow('dm-lab-12-ecommerce-remarketing', 12, 'E-commerce marketing & remarketing', 'Catalog, Merchant Center, dynamic ads and cart recovery',
     [('FEED', 'Product feed', 'daily'), ('CAT', 'Meta catalog', 'content IDs'), ('GMC', 'Merchant Center', 'free listings'), ('DPA', 'Dynamic ads', 'viewed → buy'), ('CART', 'Cart recovery', 'email · WhatsApp')], P)
flow('dm-lab-13-fiverr-upwork-client-hunting', 13, 'Fiverr, Upwork & client hunting', 'Niche, gig, profile, job filters and first reviews',
     [('NICHE', 'Niche', 'one service'), ('GIG', 'Fiverr gig', '3 packages'), ('PROF', 'Upwork profile', 'result in 2 lines'), ('FIND', 'Job search', 'filters'), ('★', 'First reviews', '5-star')], P)
flow('dm-lab-14-proposal-client-management-pricing', 14, 'Proposal writing, client management & pricing', 'Proposals that win, packages, contracts and reports',
     [('READ', 'Read the job', 'their problem'), ('PROP', 'Proposal', 'hook · plan · proof'), ('৳', 'Pricing', 'packages'), ('BOARD', 'Client board', 'tasks'), ('RPT', 'Weekly report', 'results')], P)
flow('dm-lab-15-digital-marketing-project-portfolio', 15, 'Complete digital marketing project & portfolio', 'A 90-day campaign for a real business, a report and a case study',
     [('BRIEF', 'Brief & audit', 'week 1'), ('SETUP', 'Tracking & assets', 'week 2'), ('RUN', 'Campaigns', 'weeks 3–10'), ('RPT', 'Report', 'Looker Studio'), ('CASE', 'Case study', 'portfolio')], P)
print('marketing pictures written')
