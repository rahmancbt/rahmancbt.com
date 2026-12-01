#!/usr/bin/env python3
"""Draws Winbox-style step pictures for the MikroTik OSPF/BGP lab.
These are illustrations of the Winbox screens (not screenshots), with numbered
markers showing where to click. Output: images/blog/winbox/*.svg
Run from the repo root: python3 tools/make_winbox_images.py"""
import os, html

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'images', 'blog', 'winbox')
os.makedirs(OUT, exist_ok=True)
W, H = 1200, 720
F = "Tahoma, Segoe UI, Verdana, Arial, sans-serif"
esc = lambda s: html.escape(str(s), quote=True)

def t(x, y, s, size=13, fill='#1f2937', weight=400, anchor='start'):
    return f'<text x="{x}" y="{y}" font-family="{F}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}">{esc(s)}</text>'

MENU = ['Quick Set', 'CAPsMAN', 'Interfaces', 'Wireless', 'WireGuard', 'Bridge', 'PPP', 'Switch', 'Mesh',
        'IP', 'IPv6', 'MPLS', 'Routing', 'System', 'Queues', 'Files', 'Log', 'RADIUS', 'Tools', 'New Terminal']
SUB = {'IP': ['ARP', 'Addresses', 'DHCP Client', 'DHCP Server', 'DNS', 'Firewall', 'Pool', 'Routes', 'Services'],
       'Routing': ['BFD', 'BGP', 'Filters', 'OSPF', 'RIP', 'Router ID', 'Rules', 'Tables']}

def frame(router, body):
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">',
         '<defs><linearGradient id="tb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f8fafc"/><stop offset="1" stop-color="#dfe3e8"/></linearGradient>'
         '<filter id="ds" x="-10%" y="-10%" width="120%" height="130%"><feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#000" flood-opacity=".28"/></filter></defs>',
         f'<rect width="{W}" height="{H}" rx="10" fill="#cfd5dc"/>',
         f'<rect x="0" y="0" width="{W}" height="34" rx="10" fill="url(#tb)"/><rect x="0" y="24" width="{W}" height="10" fill="#dfe3e8"/>',
         t(14, 22, f'admin@{router} - WinBox (64bit) v7.16 on hEX (mmips)', 13, '#111827', 700),
         f'<g fill="none" stroke="#475569" stroke-width="1.6"><path d="M{W-86} 17 h12"/><rect x="{W-60}" y="11" width="11" height="11"/><path d="M{W-30} 11 l11 11 M{W-19} 11 l-11 11"/></g>',
         f'<rect x="0" y="34" width="{W}" height="30" fill="#eef1f4" stroke="#c4cad2"/>',
         '<g fill="#64748b"><path d="M14 44 l8 5 -8 5z"/><path d="M42 44 l-8 5 8 5z"/></g>',
         t(60, 54, 'Safe Mode', 12, '#334155'), t(150, 54, f'Session: {router}', 12, '#64748b'),
         '<rect x="0" y="64" width="26" height="656" fill="#2b3640"/>',
         f'<text x="18" y="400" transform="rotate(-90 18 400)" font-family="{F}" font-size="13" font-weight="700" fill="#cbd5e1" text-anchor="middle">RouterOS WinBox</text>',
         '<rect x="26" y="64" width="160" height="656" fill="#f3f4f6" stroke="#c4cad2"/>']
    s += body
    s.append('</svg>')
    return ''.join(s)

def menu(active=None, sub=None):
    out = []
    y = 86
    pos = {}
    for m in MENU:
        on = m == active
        if on:
            out.append(f'<rect x="28" y="{y-15}" width="156" height="22" fill="#cfe3ff"/>')
        out.append(f'<rect x="36" y="{y-11}" width="13" height="13" rx="2" fill="{"#2563eb" if on else "#94a3b8"}"/>')
        out.append(t(58, y, m, 13, '#0f172a', 700 if on else 400))
        if m in SUB:
            out.append(f'<path d="M172 {y-9} l5 4 -5 4z" fill="#475569"/>')
        pos[m] = y
        y += 26
    if active in SUB:
        y0 = pos[active] - 15
        items = SUB[active]
        out.append(f'<g filter="url(#ds)"><rect x="186" y="{y0}" width="140" height="{len(items)*24+8}" fill="#fff" stroke="#9ca3af"/></g>')
        for k, it in enumerate(items):
            yy = y0 + 22 + k * 24
            if it == sub:
                out.append(f'<rect x="188" y="{yy-16}" width="136" height="22" fill="#2563eb"/>')
            out.append(t(200, yy, it, 13, '#fff' if it == sub else '#0f172a', 700 if it == sub else 400))
    return out

def window(x, y, w, h, title, tabs=(), active_tab=None, cols=(), rows=(), count=None, toolbar=True):
    out = [f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#f3f4f6" stroke="#8b95a1"/></g>',
           f'<rect x="{x}" y="{y}" width="{w}" height="26" fill="url(#tb)" stroke="#8b95a1"/>', t(x + 10, y + 18, title, 13, '#111827', 700),
           f'<g fill="none" stroke="#475569" stroke-width="1.5"><rect x="{x+w-40}" y="{y+8}" width="10" height="10"/><path d="M{x+w-20} {y+8} l10 10 M{x+w-10} {y+8} l-10 10"/></g>']
    cy = y + 26
    if tabs:
        tx = x + 6
        for tb in tabs:
            tw = len(tb) * 7.4 + 18
            on = tb == active_tab
            out.append(f'<rect x="{tx}" y="{cy+4}" width="{tw}" height="24" fill="{"#fff" if on else "#e5e7eb"}" stroke="#9ca3af"/>')
            out.append(t(tx + tw / 2, cy + 21, tb, 12, '#0f172a', 700 if on else 400, 'middle'))
            tx += tw + 2
        cy += 30
    if toolbar:
        out.append(f'<rect x="{x}" y="{cy}" width="{w}" height="30" fill="#eef1f4"/>')
        btns = [('+', '#16a34a'), ('−', '#dc2626'), ('✓', '#2563eb'), ('✗', '#dc2626'), ('▼', '#475569')]
        for k, (b, c) in enumerate(btns):
            bx = x + 8 + k * 30
            out.append(f'<rect x="{bx}" y="{cy+4}" width="24" height="22" rx="3" fill="#fff" stroke="#9ca3af"/>' + t(bx + 12, cy + 20, b, 15, c, 700, 'middle'))
        out.append(f'<rect x="{x+w-190}" y="{cy+5}" width="180" height="20" fill="#fff" stroke="#9ca3af"/>' + t(x + w - 182, cy + 19, 'Find', 12, '#9ca3af'))
        cy += 30
    if cols:
        out.append(f'<rect x="{x+4}" y="{cy+2}" width="{w-8}" height="{h-(cy-y)-30}" fill="#fff" stroke="#c4cad2"/>')
        out.append(f'<rect x="{x+4}" y="{cy+2}" width="{w-8}" height="24" fill="#e9ecef" stroke="#c4cad2"/>')
        cx = x + 10
        widths = [c[1] for c in cols]
        for name, cw in cols:
            out.append(t(cx, cy + 19, name, 12, '#111827', 700))
            cx += cw
        ry = cy + 46
        for r in rows:
            sel = isinstance(r, dict)
            cells = r['cells'] if sel else r
            if sel:
                out.append(f'<rect x="{x+5}" y="{ry-16}" width="{w-10}" height="22" fill="#cfe3ff"/>')
            cx = x + 10
            for k, cell in enumerate(cells):
                out.append(t(cx, ry, cell, 12, '#111827'))
                cx += widths[k]
            ry += 22
        out.append(t(x + 10, y + h - 10, f'{count if count is not None else len(rows)} items', 12, '#475569'))
    return out, cy

def dialog(x, y, w, title, fields, tabs=(), active_tab=None, buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy', 'Remove')):
    rows = len(fields)
    h = 34 + (30 if tabs else 0) + rows * 34 + 30
    h = max(h, 34 + (30 if tabs else 0) + len(buttons) * 30 + 20)
    out = [f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#f3f4f6" stroke="#6b7280"/></g>',
           f'<rect x="{x}" y="{y}" width="{w}" height="26" fill="url(#tb)" stroke="#6b7280"/>', t(x + 10, y + 18, title, 13, '#111827', 700)]
    cy = y + 30
    if tabs:
        tx = x + 8
        for tb in tabs:
            tw = len(tb) * 7.4 + 18
            on = tb == active_tab
            out.append(f'<rect x="{tx}" y="{cy}" width="{tw}" height="24" fill="{"#fff" if on else "#e5e7eb"}" stroke="#9ca3af"/>' + t(tx + tw / 2, cy + 17, tb, 12, '#0f172a', 700 if on else 400, 'middle'))
            tx += tw + 2
        cy += 30
    lx, fx, fw = x + 170, x + 182, w - 300
    pos = {}
    for k, f in enumerate(fields):
        label, value = f[0], f[1]
        kind = f[2] if len(f) > 2 else 'text'
        yy = cy + 14 + k * 34
        out.append(t(lx, yy + 5, label + ':', 13, '#111827', 400, 'end'))
        if kind == 'check':
            out.append(f'<rect x="{fx}" y="{yy-8}" width="15" height="15" fill="#fff" stroke="#6b7280"/>')
            if value:
                out.append(f'<path d="M{fx+3} {yy} l4 4 7-9" fill="none" stroke="#1d4ed8" stroke-width="2.2"/>')
        else:
            out.append(f'<rect x="{fx}" y="{yy-11}" width="{fw}" height="24" fill="#fff" stroke="#9ca3af"/>' + t(fx + 7, yy + 5, value, 13, '#0f172a'))
            if kind == 'drop':
                out.append(f'<rect x="{fx+fw-20}" y="{yy-10}" width="19" height="22" fill="#e5e7eb"/><path d="M{fx+fw-15} {yy-2} l5 6 5-6z" fill="#334155"/>')
        pos[label] = (fx, yy - 11, fw, 24)
    bx = x + w - 104
    for k, b in enumerate(buttons):
        by = y + 34 + (30 if tabs else 0) + k * 30
        out.append(f'<rect x="{bx}" y="{by}" width="92" height="24" rx="3" fill="#fff" stroke="#6b7280"/>' + t(bx + 46, by + 17, b, 12, '#0f172a', 700 if b == 'OK' else 400, 'middle'))
        pos['btn:' + b] = (bx, by, 92, 24)
    return out, pos

def mark(n, x, y):
    return (f'<circle cx="{x}" cy="{y}" r="15" fill="#dc2626" stroke="#fff" stroke-width="3"/>' + t(x, y + 5, str(n), 15, '#fff', 700, 'middle'))

def box(x, y, w, h):
    return f'<rect x="{x-3}" y="{y-3}" width="{w+6}" height="{h+6}" rx="4" fill="none" stroke="#dc2626" stroke-width="3"/>'

def plus(n, wx, wy, tabs=True):
    ty = wy + 26 + (30 if tabs else 0)
    return [box(wx + 8, ty + 4, 24, 22), mark(n, wx - 14, ty + 15)]

def save(name, router, body):
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(frame(router, body))

def menu_marks(active, sub, n1=1, n2=2):
    ys = {m: 86 + i * 26 for i, m in enumerate(MENU)}
    y = ys[active]
    k = SUB[active].index(sub)
    return [box(30, y - 16, 150, 22), mark(n1, 13, y - 5), box(188, y - 15 + 22 + k * 24 - 23, 136, 22), mark(n2, 336, y + 22 + k * 24 - 20)]

OSPF_TABS = ['Instances', 'Areas', 'Area Ranges', 'Virtual Links', 'Interface Templates', 'Interfaces', 'Neighbors', 'LSA']
BGP_TABS = ['Connections', 'Templates', 'Sessions', 'Advertisements', 'VPN']

# 1. Loopback address
b = menu('IP', 'Addresses') + menu_marks('IP', 'Addresses')
w, cy = window(360, 90, 700, 300, 'Address List', cols=[('Address', 170), ('Network', 150), ('Interface', 150)],
               rows=[['10.0.12.1/30', '10.0.12.0', 'ether3'], ['10.0.13.1/30', '10.0.13.0', 'ether1'], ['192.168.1.1/24', '192.168.1.0', 'ether2']])
d, p = dialog(470, 330, 560, 'New Address', [('Address', '1.1.1.1/32'), ('Network', '1.1.1.1'), ('Interface', 'loopback', 'drop')],
              buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'))
b += w + d + plus(3, 360, 90, False) + [box(*p['Address']), mark(4, p['Address'][0] - 165, p['Address'][1] + 12), box(*p['Interface']),
              mark(5, p['Interface'][0] - 165, p['Interface'][1] + 12), box(*p['btn:OK']), mark(6, p['btn:OK'][0] + 112, p['btn:OK'][1] + 12)]
save('01-loopback-address', 'R1', b)

# 2. OSPF instance
b = menu('Routing', 'OSPF') + menu_marks('Routing', 'OSPF')
w, cy = window(360, 90, 800, 260, 'OSPF', OSPF_TABS, 'Instances', cols=[('Name', 140), ('Version', 90), ('VRF', 90), ('Router ID', 140), ('Originate Default', 150)], rows=[])
d, p = dialog(440, 290, 640, 'New OSPF Instance', [('Name', 'ospf-1'), ('Version', '2', 'drop'), ('VRF', 'main', 'drop'), ('Router ID', '1.1.1.1', 'drop'),
              ('Originate Default', 'never', 'drop'), ('Redistribute', '', 'drop')], tabs=('General',), active_tab='General')
b += w + d + plus(3, 360, 90) + [box(*p['Name']), mark(4, p['Name'][0] - 165, p['Name'][1] + 12), box(*p['Router ID']),
              mark(5, p['Router ID'][0] - 165, p['Router ID'][1] + 12), box(*p['btn:OK']), mark(6, p['btn:OK'][0] + 112, p['btn:OK'][1] + 12)]
save('02-ospf-instance', 'R1', b)

# 3. OSPF area
w, cy = window(220, 80, 900, 250, 'OSPF', OSPF_TABS, 'Areas', cols=[('Name', 150), ('Instance', 120), ('Area ID', 140), ('Type', 120)],
               rows=[], count=0)
d, p = dialog(380, 290, 640, 'New OSPF Area', [('Name', 'backbone'), ('Instance', 'ospf-1', 'drop'), ('Area ID', '0.0.0.0'), ('Type', 'default', 'drop')],
              buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'))
tab_x = 220 + 6 + (len('Instances') * 7.4 + 18) + 2
b = menu('Routing', 'OSPF') + w + d + [box(tab_x, 110, len('Areas') * 7.4 + 18, 24), mark(1, tab_x + 30, 98)] + plus(2, 220, 80) + [
     box(*p['Instance']), mark(3, p['Instance'][0] - 165, p['Instance'][1] + 12), box(*p['Area ID']), mark(4, p['Area ID'][0] - 165, p['Area ID'][1] + 12),
     box(*p['btn:OK']), mark(5, p['btn:OK'][0] + 112, p['btn:OK'][1] + 12)]
save('03-ospf-area', 'R1', b)

# 4. Interface template
tabs_w = [len(x) * 7.4 + 20 for x in OSPF_TABS]
it_x = 220 + 6 + sum(tabs_w[:4])
w, cy = window(220, 80, 900, 250, 'OSPF', OSPF_TABS, 'Interface Templates', cols=[('Interfaces', 140), ('Networks', 160), ('Area', 120), ('Type', 120), ('Cost', 60), ('Passive', 70)],
               rows=[['', '1.1.1.1/32', 'backbone', 'broadcast', '1', 'yes'], ['', '192.168.1.0/24', 'backbone', 'broadcast', '1', 'yes']])
d, p = dialog(360, 300, 700, 'New OSPF Interface Template', [('Interfaces', 'ether1', 'drop'), ('Networks', '10.0.13.0/30'), ('Area', 'backbone', 'drop'),
              ('Type', 'ptp', 'drop'), ('Cost', '10'), ('Passive', False, 'check')], tabs=('General', 'Authentication', 'Timers'), active_tab='General',
              buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'))
b = menu('Routing', 'OSPF') + w + d + [box(it_x, 110, tabs_w[4] - 2, 24), mark(1, it_x + 70, 98)] + plus(2, 220, 80) + [
     box(*p['Networks']), mark(3, p['Networks'][0] - 165, p['Networks'][1] + 12), box(*p['Area']), mark(4, p['Area'][0] - 165, p['Area'][1] + 12),
     box(*p['Type']), mark(5, p['Type'][0] - 165, p['Type'][1] + 12), box(*p['btn:OK']), mark(6, p['btn:OK'][0] + 112, p['btn:OK'][1] + 12)]
save('04-ospf-interface-template', 'R1', b)

# 5. Neighbors
nb_x = 220 + 6 + sum(tabs_w[:6])
w, cy = window(220, 80, 940, 300, 'OSPF', OSPF_TABS, 'Neighbors', cols=[('Instance', 90), ('Area', 100), ('Address', 130), ('Router ID', 110), ('State', 80), ('State Changes', 110), ('Adjacency', 100)],
               rows=[{'cells': ['ospf-1', 'backbone', '10.0.13.2', '3.3.3.3', 'Full', '5', '00:04:12']}, ['ospf-1', 'backbone', '10.0.12.2', '2.2.2.2', 'Full', '5', '00:03:58']])
b = menu('Routing', 'OSPF') + w + [box(nb_x, 110, tabs_w[6] - 2, 24), mark(1, nb_x + 40, 98), box(655, 197, 70, 44), mark(2, 750, 219)]
b.append(f'<g filter="url(#ds)"><rect x="420" y="430" width="560" height="120" rx="10" fill="#0f172a"/></g>')
b.append(t(444, 466, 'State "Full" = neighbor is up and databases are synchronised.', 15, '#e2e8f0', 700))
b.append(t(444, 496, 'Stuck in Init / 2-Way / ExStart? Check area ID, network type (ptp on', 14, '#94a3b8'))
b.append(t(444, 518, 'both ends), MTU, and that the link subnet matches on both routers.', 14, '#94a3b8'))
save('05-ospf-neighbors', 'R1', b)

# 6. BGP connection
w, cy = window(360, 90, 800, 220, 'BGP', BGP_TABS, 'Connections', cols=[('Name', 140), ('Remote Address', 150), ('Remote AS', 100), ('Local Role', 100)], rows=[], count=0)
d, p = dialog(400, 250, 760, 'New BGP Connection', [('Name', 'to-ISP'), ('AS', '65001'), ('Router ID', '3.3.3.3', 'drop'), ('Remote Address', '203.0.113.1'),
              ('Remote AS', '65002'), ('Local Role', 'ebgp', 'drop'), ('Output Network', 'bgp-networks', 'drop'), ('Input Filter', 'isp-in', 'drop')],
              tabs=('General', 'Remote', 'Local', 'Filter', 'Extra'), active_tab='General')
b = menu('Routing', 'BGP') + menu_marks('Routing', 'BGP') + w + d + plus(3, 360, 90) + [
     box(*p['Remote Address']), mark(4, p['Remote Address'][0] - 165, p['Remote Address'][1] + 12),
     box(*p['Remote AS']), mark(5, p['Remote AS'][0] - 165, p['Remote AS'][1] + 12),
     box(*p['Local Role']), mark(6, p['Local Role'][0] - 165, p['Local Role'][1] + 12),
     box(*p['Output Network']), mark(7, p['Output Network'][0] - 165, p['Output Network'][1] + 12),
     box(*p['btn:OK']), mark(8, p['btn:OK'][0] + 112, p['btn:OK'][1] + 12)]
b.append(t(420, 700, 'In real Winbox, Remote, Local and Output/Input settings are on their own tabs. All are shown together here.', 12, '#334155'))
save('06-bgp-connection', 'R3-Edge', b)

# 7. BGP session
bw = [len(x) * 7.4 + 20 for x in BGP_TABS]
ss_x = 220 + 6 + sum(bw[:2])
w, cy = window(220, 80, 940, 260, 'BGP', BGP_TABS, 'Sessions', cols=[('Name', 120), ('Remote Address', 140), ('Remote AS', 90), ('Local Role', 90), ('Established', 100), ('Uptime', 100), ('Prefix Count', 100)],
               rows=[{'cells': ['to-ISP-1', '203.0.113.1', '65002', 'ebgp', 'yes', '00:06:12', '1']}])
b = menu('Routing', 'BGP') + w + [box(ss_x, 110, bw[2] - 2, 24), mark(1, ss_x + 35, 98), box(665, 197, 300, 22), mark(2, 990, 208)]
b.append(f'<g filter="url(#ds)"><rect x="420" y="400" width="600" height="110" rx="10" fill="#0f172a"/></g>')
b.append(t(444, 436, 'Established = the BGP session with the ISP is up.', 15, '#e2e8f0', 700))
b.append(t(444, 466, 'Prefix Count 1 = we receive one route: the default route 0.0.0.0/0,', 14, '#94a3b8'))
b.append(t(444, 488, 'because our input filter accepts nothing else.', 14, '#94a3b8'))
save('07-bgp-session', 'R3-Edge', b)

# 8. Routes on R1
w, cy = window(360, 80, 800, 330, 'Route List', cols=[('', 50), ('Dst. Address', 150), ('Gateway', 190), ('Distance', 80), ('Routing Table', 110)],
               rows=[['DAo', '0.0.0.0/0', '10.0.13.2%ether1', '110', 'main'], ['DAc', '1.1.1.1/32', 'loopback', '0', 'main'], ['DAo', '2.2.2.2/32', '10.0.12.2%ether3', '110', 'main'],
                     ['DAo', '3.3.3.3/32', '10.0.13.2%ether1', '110', 'main'], ['DAc', '192.168.1.0/24', 'ether2', '0', 'main'],
                     {'cells': ['DAo', '192.168.2.0/24', '10.0.12.2%ether3', '110', 'main']}, ['DAo', '10.0.23.0/30', '10.0.13.2%ether1', '110', 'main']], toolbar=True)
b = menu('IP', 'Routes') + menu_marks('IP', 'Routes') + w + [box(366, 167, 788, 22), mark(3, 1178, 178), box(366, 277, 788, 22), mark(4, 1178, 288)]
b.append(f'<g filter="url(#ds)"><rect x="420" y="460" width="640" height="120" rx="10" fill="#0f172a"/></g>')
b.append(t(444, 494, 'D = dynamic, A = active, o = learned by OSPF, c = connected.', 15, '#e2e8f0', 700))
b.append(t(444, 524, 'R1 learned the default route from R3 (which got it from the ISP by BGP)', 14, '#94a3b8'))
b.append(t(444, 546, 'and Branch-B\'s LAN 192.168.2.0/24 directly from R2.', 14, '#94a3b8'))
save('08-route-list', 'R1', b)
print('winbox pictures written to', OUT)
