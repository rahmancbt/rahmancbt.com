"""Small toolkit that draws Windows Server style screens (illustrations, not
screenshots) as SVG: Server Manager, wizards, MMC consoles and dialogs, with
numbered red markers. Used by tools/make_windows_images.py."""
import html

W, H = 1200, 720
F = "Segoe UI, Tahoma, Arial, sans-serif"
esc = lambda s: html.escape(str(s), quote=True)

DEFS = ('<defs><filter id="ds" x="-10%" y="-10%" width="120%" height="130%"><feDropShadow dx="0" dy="8" stdDeviation="10" flood-color="#000" flood-opacity=".25"/></filter>'
        '<linearGradient id="wall" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b3a75"/><stop offset="1" stop-color="#0a1e45"/></linearGradient></defs>')


def t(x, y, s, size=13, fill='#1f1f1f', weight=400, anchor='start'):
    return f'<text x="{x}" y="{y}" font-family="{F}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}">{esc(s)}</text>'


def mark(n, x, y):
    return (f'<circle cx="{x}" cy="{y}" r="15" fill="#dc2626" stroke="#fff" stroke-width="3"/>' + t(x, y + 5, str(n), 15, '#fff', 700, 'middle'))


def box(r, pad=3):
    x, y, w, h = r
    return f'<rect x="{x-pad}" y="{y-pad}" width="{w+2*pad}" height="{h+2*pad}" rx="4" fill="none" stroke="#dc2626" stroke-width="3"/>'


def callout(r, n, side='right'):
    """Red box around rect r and a numbered marker beside it."""
    x, y, w, h = r
    cx = x - 24 if side == 'left' else x + w + 24
    if side == 'top':
        return [box(r), mark(n, x + w / 2, y - 22)]
    if side == 'in':
        return [box(r), mark(n, x + w - 22, y + h / 2)]
    cx = max(18, min(W - 18, cx))
    return [box(r), mark(n, cx, y + h / 2)]


def note(x, y, w, lines):
    h = 26 + 24 * len(lines)
    out = [f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="#0f172a"/></g>']
    for k, ln in enumerate(lines):
        out.append(t(x + 20, y + 34 + k * 24, ln, 15 if k == 0 else 14, '#e2e8f0' if k == 0 else '#94a3b8', 700 if k == 0 else 400))
    return out


def window(x, y, w, h, title, icon='#2563eb', menubar=None):
    out = [f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#fff" stroke="#8a8a8a"/></g>',
           f'<rect x="{x}" y="{y}" width="{w}" height="30" fill="#fff"/>',
           f'<rect x="{x+10}" y="{y+8}" width="14" height="14" rx="2" fill="{icon}"/>', t(x + 32, y + 20, title, 12, '#1f1f1f'),
           f'<g stroke="#333" stroke-width="1.2" fill="none"><path d="M{x+w-118} {y+15} h10"/><rect x="{x+w-74}" y="{y+10}" width="10" height="10"/>'
           f'<path d="M{x+w-28} {y+10} l10 10 M{x+w-18} {y+10} l-10 10"/></g>']
    cy = y + 30
    pos = {}
    if menubar:
        out.append(f'<rect x="{x}" y="{cy}" width="{w}" height="24" fill="#f5f5f5" stroke="#e5e5e5"/>')
        mx = x + 10
        for m in menubar:
            pos['menu:' + m] = (mx - 4, cy + 3, len(m) * 7.4 + 8, 19)
            out.append(t(mx, cy + 17, m, 12))
            mx += len(m) * 7.4 + 18
        cy += 24
    return out, cy, pos


def desktop(body):
    return ''.join([f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">', DEFS,
                    f'<rect width="{W}" height="{H}" rx="10" fill="url(#wall)"/>',
                    f'<rect x="0" y="{H-40}" width="{W}" height="40" fill="#e9eef5" opacity=".95"/>',
                    f'<g fill="#0078d4"><rect x="16" y="{H-29}" width="8" height="8"/><rect x="26" y="{H-29}" width="8" height="8"/><rect x="16" y="{H-19}" width="8" height="8"/><rect x="26" y="{H-19}" width="8" height="8"/></g>',
                    t(54, H - 15, 'Search', 12, '#555'), t(W - 20, H - 15, '10:42 AM', 12, '#333', 400, 'end')] + body + ['</svg>'])


# ---------------------------------------------------------------- widgets
def tree(x, y, items, w=230, row=24):
    """items: (level, text, selected) ; returns svg, positions by text"""
    out, pos = [], {}
    for k, it in enumerate(items):
        lvl, txt = it[0], it[1]
        sel = len(it) > 2 and it[2]
        yy = y + k * row
        if sel:
            out.append(f'<rect x="{x+2}" y="{yy-15}" width="{w-4}" height="21" fill="#cce8ff" stroke="#99d1ff"/>')
        ix = x + 10 + lvl * 16
        out.append(f'<path d="M{ix} {yy-8} l4 4 -4 4" fill="none" stroke="#666" stroke-width="1.3"/>' if lvl < 3 else '')
        out.append(f'<rect x="{ix+10}" y="{yy-11}" width="12" height="12" rx="2" fill="#e8b339"/>')
        out.append(t(ix + 28, yy, txt, 12))
        pos[txt] = (x + 2, yy - 15, w - 4, 21)
    return out, pos


def table(x, y, w, cols, rows, sel=None, row=22, h=None):
    out, pos = [], {}
    out.append(f'<rect x="{x}" y="{y}" width="{w}" height="24" fill="#fafafa" stroke="#e5e5e5"/>')
    cx = x + 8
    for name, cw in cols:
        out.append(t(cx, y + 17, name, 12, '#333'))
        out.append(f'<line x1="{cx+cw-10}" y1="{y+4}" x2="{cx+cw-10}" y2="{y+20}" stroke="#e5e5e5"/>')
        cx += cw
    for k, r in enumerate(rows):
        yy = y + 24 + k * row
        if sel == k:
            out.append(f'<rect x="{x+1}" y="{yy}" width="{w-2}" height="{row}" fill="#cce8ff"/>')
        cx = x + 8
        for c, (name, cw) in zip(r, cols):
            out.append(t(cx, yy + 16, c, 12))
            cx += cw
        pos[k] = (x + 1, yy, w - 2, row)
    return out, pos


def checks(x, y, items, row=26):
    """items: (text, checked, indent)"""
    out, pos = [], {}
    for k, it in enumerate(items):
        txt, on = it[0], it[1]
        ind = it[2] if len(it) > 2 else 0
        yy = y + k * row
        cx = x + ind * 18
        out.append(f'<rect x="{cx}" y="{yy-12}" width="14" height="14" fill="#fff" stroke="#555"/>')
        if on:
            out.append(f'<rect x="{cx}" y="{yy-12}" width="14" height="14" fill="#0067c0"/><path d="M{cx+3} {yy-5} l3 3 6-7" fill="none" stroke="#fff" stroke-width="2"/>')
        out.append(t(cx + 22, yy, txt, 13))
        pos[txt] = (cx - 2, yy - 15, len(txt) * 7 + 30, 20)
    return out, pos


def radios(x, y, items, row=26):
    out, pos = [], {}
    for k, (txt, on) in enumerate(items):
        yy = y + k * row
        out.append(f'<circle cx="{x+7}" cy="{yy-5}" r="7" fill="#fff" stroke="#555"/>')
        if on:
            out.append(f'<circle cx="{x+7}" cy="{yy-5}" r="4" fill="#0067c0"/>')
        out.append(t(x + 22, yy, txt, 13))
        pos[txt] = (x - 2, yy - 15, len(txt) * 7 + 30, 20)
    return out, pos


def fields(x, y, items, lw=150, fw=300, row=34):
    """items: (label, value, kind) kind: text|drop|pass"""
    out, pos = [], {}
    for k, it in enumerate(items):
        label, value = it[0], it[1]
        kind = it[2] if len(it) > 2 else 'text'
        yy = y + k * row
        out.append(t(x, yy + 4, label, 13))
        out.append(f'<rect x="{x+lw}" y="{yy-12}" width="{fw}" height="26" fill="#fff" stroke="#8a8a8a"/>')
        out.append(t(x + lw + 8, yy + 5, '●●●●●●●●●●' if kind == 'pass' else value, 13))
        if kind == 'drop':
            out.append(f'<path d="M{x+lw+fw-18} {yy-2} l5 5 5-5" fill="none" stroke="#333" stroke-width="1.5"/>')
        pos[label] = (x + lw, yy - 12, fw, 26)
    return out, pos


def buttons(x, y, names, primary=None, bw=88, gap=8):
    out, pos = [], {}
    for k, n in enumerate(names):
        bx = x + k * (bw + gap)
        on = n == primary
        out.append(f'<rect x="{bx}" y="{y}" width="{bw}" height="28" rx="3" fill="{"#0067c0" if on else "#fdfdfd"}" stroke="{"#0067c0" if on else "#8a8a8a"}"/>')
        out.append(t(bx + bw / 2, y + 19, n, 12, '#fff' if on else '#1f1f1f', 400, 'middle'))
        pos[n] = (bx, y, bw, 28)
    return out, pos


def tabs(x, y, names, active):
    out, pos = [], {}
    tx = x
    for n in names:
        tw = len(n) * 7 + 20
        on = n == active
        out.append(f'<rect x="{tx}" y="{y}" width="{tw}" height="24" fill="{"#fff" if on else "#f0f0f0"}" stroke="#c8c8c8"/>')
        out.append(t(tx + tw / 2, y + 17, n, 12, '#1f1f1f', 600 if on else 400, 'middle'))
        pos[n] = (tx, y, tw, 24)
        tx += tw
    return out, pos


def menu_popup(x, y, items, hi=None, w=220):
    out, pos = [f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{len(items)*26+8}" fill="#fff" stroke="#c8c8c8"/></g>'], {}
    for k, it in enumerate(items):
        yy = y + 4 + k * 26
        if it == '-':
            out.append(f'<line x1="{x+8}" y1="{yy+13}" x2="{x+w-8}" y2="{yy+13}" stroke="#e0e0e0"/>')
            continue
        if it == hi:
            out.append(f'<rect x="{x+3}" y="{yy}" width="{w-6}" height="24" fill="#cce8ff"/>')
        out.append(t(x + 14, yy + 17, it, 12))
        pos[it] = (x + 3, yy, w - 6, 24)
    return out, pos


# ---------------------------------------------------------------- composite screens
SM_NAV = ['Dashboard', 'Local Server', 'All Servers', 'AD DS', 'DHCP', 'DNS', 'File and Storage Services ▸', 'IIS', 'Hyper-V']


def server_manager(page='Dashboard', nav=None, content=None, menu_hi=None):
    """Server Manager main window. Returns svg list and pos."""
    nav = nav or SM_NAV
    x, y, w, h = 30, 24, 1140, 640
    out, cy, pos = window(x, y, w, h, 'Server Manager', '#0067c0')
    out.append(f'<rect x="{x}" y="{cy}" width="{w}" height="52" fill="#fff" stroke="#e5e5e5"/>')
    out.append(f'<circle cx="{x+26}" cy="{cy+26}" r="12" fill="#fff" stroke="#555"/><path d="M{x+30} {cy+20} l-6 6 6 6" fill="none" stroke="#555" stroke-width="2"/>')
    out.append(t(x + 52, cy + 34, 'Server Manager  ▸  ' + page, 22, '#1f1f1f', 300))
    mx = x + w - 260
    for m in ['Manage', 'Tools', 'View', 'Help']:
        pos['menu:' + m] = (mx - 6, cy + 14, len(m) * 8 + 12, 24)
        out.append(t(mx, cy + 32, m, 14))
        mx += len(m) * 8 + 26
    cy += 52
    out.append(f'<rect x="{x}" y="{cy}" width="210" height="{h-(cy-y)}" fill="#f3f3f3"/>')
    for k, n in enumerate(nav):
        yy = cy + 30 + k * 34
        if n == page or n.rstrip(' ▸') == page:
            out.append(f'<rect x="{x}" y="{yy-20}" width="210" height="30" fill="#dbe9f8"/><rect x="{x}" y="{yy-20}" width="4" height="30" fill="#0067c0"/>')
        out.append(f'<rect x="{x+16}" y="{yy-12}" width="14" height="14" rx="2" fill="#7a9cc6"/>')
        out.append(t(x + 40, yy, n, 13))
        pos['nav:' + n] = (x + 2, yy - 20, 206, 30)
    if content:
        out += content
    return out, pos


def wizard(title, heading, steps, current, dest='DC01.office.local', primary='Next >', last=('< Previous', 'Next >', 'Install', 'Cancel')):
    x, y, w, h = 150, 50, 900, 600
    out, cy, pos = window(x, y, w, h, title, '#0067c0')
    out.append(t(x + 30, cy + 48, heading, 24, '#1f1f1f', 300))
    out.append(t(x + w - 30, cy + 30, 'DESTINATION SERVER', 10, '#555', 400, 'end'))
    out.append(t(x + w - 30, cy + 46, dest, 12, '#1f1f1f', 400, 'end'))
    sy = cy + 100
    for k, s in enumerate(steps):
        yy = sy + k * 30
        on = s == current
        if on:
            out.append(f'<rect x="{x+20}" y="{yy-18}" width="4" height="26" fill="#0067c0"/>')
        out.append(t(x + 34, yy, s, 13, '#0067c0' if on else ('#1f1f1f' if k < steps.index(current) else '#8a8a8a'), 700 if on else 400))
    out.append(f'<line x1="{x+20}" y1="{y+h-58}" x2="{x+w-20}" y2="{y+h-58}" stroke="#e5e5e5"/>')
    b, bp = buttons(x + w - 4 * 96 - 20, y + h - 44, list(last), primary)
    out += b
    pos.update({'btn:' + k: v for k, v in bp.items()})
    pos['content'] = (x + 230, cy + 90)
    return out, pos


def mmc(title, tree_items, cols, rows, sel=None, actions=(), menubar=('File', 'Action', 'View', 'Help'), x=40, y=30, w=1120, h=600, tree_w=270, icon='#7c3aed'):
    out, cy, pos = window(x, y, w, h, title, icon, list(menubar))
    out.append(f'<rect x="{x}" y="{cy}" width="{w}" height="30" fill="#fafafa" stroke="#e5e5e5"/>')
    for k in range(6):
        out.append(f'<rect x="{x+10+k*28}" y="{cy+6}" width="18" height="18" rx="3" fill="{["#9ca3af", "#9ca3af", "#60a5fa", "#9ca3af", "#34d399", "#f87171"][k]}"/>')
    cy += 30
    act_w = 210 if actions else 0
    out.append(f'<rect x="{x}" y="{cy}" width="{tree_w}" height="{h-(cy-y)}" fill="#fff" stroke="#e5e5e5"/>')
    tv, tp = tree(x, cy + 22, tree_items, tree_w)
    out += tv
    pos.update({'tree:' + k: v for k, v in tp.items()})
    lx, lw = x + tree_w, w - tree_w - act_w
    if cols:
        tb, rp = table(lx, cy, lw, cols, rows, sel)
        out += tb
        pos.update({'row:' + str(k): v for k, v in rp.items()})
    if actions:
        ax = x + w - act_w
        out.append(f'<rect x="{ax}" y="{cy}" width="{act_w}" height="{h-(cy-y)}" fill="#fff" stroke="#e5e5e5"/>')
        out.append(f'<rect x="{ax}" y="{cy}" width="{act_w}" height="24" fill="#f0f0f0"/>' + t(ax + 10, cy + 17, 'Actions', 12, '#1f1f1f', 700))
        for k, a in enumerate(actions):
            yy = cy + 48 + k * 24
            bold = k == 0
            out.append(t(ax + (10 if bold else 26), yy, a, 12, '#1f1f1f' if bold else '#0b57d0', 700 if bold else 400))
            pos['act:' + a] = (ax + 4, yy - 16, act_w - 8, 22)
    pos['list'] = (lx, cy, lw)
    return out, pos


def dialog(x, y, w, h, title, tab_names=None, active=None, btns=('OK', 'Cancel', 'Apply'), primary='OK'):
    out, cy, pos = window(x, y, w, h, title, '#e8b339')
    out[0] = out[0].replace('fill="#fff"', 'fill="#f9f9f9"', 1)
    if tab_names:
        tb, tp = tabs(x + 12, cy + 10, tab_names, active)
        out += tb
        pos.update({'tab:' + k: v for k, v in tp.items()})
        out.append(f'<rect x="{x+12}" y="{cy+34}" width="{w-24}" height="{h-(cy-y)-90}" fill="#fff" stroke="#c8c8c8"/>')
        cy += 34
    b, bp = buttons(x + w - len(btns) * 96 - 8, y + h - 44, list(btns), primary)
    out += b
    pos.update({'btn:' + k: v for k, v in bp.items()})
    pos['body'] = (x + 24, cy + 30)
    return out, pos
