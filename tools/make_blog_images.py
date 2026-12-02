#!/usr/bin/env python3
"""Draws the lab diagrams used as blog post pictures (images/blog/<slug>.svg).
Run from the repo root: python3 tools/make_blog_images.py"""
import os, html

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'images', 'blog')
os.makedirs(OUT, exist_ok=True)
W, H = 1600, 900
FONT = "Segoe UI, Arial, Helvetica, sans-serif"
esc = lambda s: html.escape(str(s), quote=True)

DEFS = '''<defs>
<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#071233"/><stop offset="1" stop-color="#16246a"/></linearGradient>
<radialGradient id="glow" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#06b6d4" stop-opacity=".35"/><stop offset="1" stop-color="#06b6d4" stop-opacity="0"/></radialGradient>
<radialGradient id="glow2" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#8b5cf6" stop-opacity=".3"/><stop offset="1" stop-color="#8b5cf6" stop-opacity="0"/></radialGradient>
<pattern id="dots" width="36" height="36" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#fff" opacity=".07"/></pattern>
<linearGradient id="g-router" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#22d3ee"/><stop offset="1" stop-color="#4f46e5"/></linearGradient>
<linearGradient id="g-mikrotik" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#60a5fa"/><stop offset="1" stop-color="#1d4ed8"/></linearGradient>
<linearGradient id="g-switch" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#14b8a6"/><stop offset="1" stop-color="#0e7490"/></linearGradient>
<linearGradient id="g-fw" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fb923c"/><stop offset="1" stop-color="#dc2626"/></linearGradient>
<linearGradient id="g-metal" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#334155"/><stop offset="1" stop-color="#1e293b"/></linearGradient>
<filter id="sh" x="-30%" y="-30%" width="160%" height="170%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#000" flood-opacity=".45"/></filter>
</defs>'''

def text(x, y, s, size=20, fill='#e2e8f0', weight=400, anchor='middle', extra=''):
    return f'<text x="{x}" y="{y}" font-family="{FONT}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}" {extra}>{esc(s)}</text>'

# ---------------------------------------------------------------- device icons
def i_router(x, y, grad='g-router'):
    return (f'<g filter="url(#sh)"><circle cx="{x}" cy="{y}" r="42" fill="url(#{grad})" stroke="#e0f2fe" stroke-width="3"/></g>'
            f'<g stroke="#fff" stroke-width="5" stroke-linecap="round" fill="none">'
            f'<path d="M{x-22} {y-8} H{x+18} M{x+10} {y-16} L{x+18} {y-8} L{x+10} {y}"/>'
            f'<path d="M{x+22} {y+8} H{x-18} M{x-10} {y} L{x-18} {y+8} L{x-10} {y+16}"/></g>')

def i_switch(x, y, l3=False):
    s = (f'<g filter="url(#sh)"><rect x="{x-62}" y="{y-30}" width="124" height="60" rx="12" fill="url(#g-switch)" stroke="#ccfbf1" stroke-width="3"/></g>'
         f'<g stroke="#fff" stroke-width="4.5" stroke-linecap="round" fill="none">'
         f'<path d="M{x-38} {y-9} H{x+30} M{x+22} {y-17} L{x+30} {y-9} L{x+22} {y-1}"/>'
         f'<path d="M{x+38} {y+9} H{x-30} M{x-22} {y+1} L{x-30} {y+9} L{x-22} {y+17}"/></g>')
    if l3:
        s += f'<rect x="{x+34}" y="{y-44}" width="40" height="26" rx="8" fill="#fbbf24"/>' + text(x+54, y-25, 'L3', 17, '#0f172a', 800)
    return s

def i_pc(x, y):
    return (f'<g filter="url(#sh)"><rect x="{x-42}" y="{y-34}" width="84" height="56" rx="7" fill="#1e293b" stroke="#7dd3fc" stroke-width="3"/></g>'
            f'<rect x="{x-34}" y="{y-27}" width="68" height="42" rx="3" fill="#0ea5e9" opacity=".85"/>'
            f'<path d="M{x-10} {y+22} L{x-14} {y+36} H{x+14} L{x+10} {y+22}" fill="#94a3b8"/>')

def i_laptop(x, y):
    return (f'<g filter="url(#sh)"><rect x="{x-40}" y="{y-34}" width="80" height="52" rx="6" fill="#1e293b" stroke="#c4b5fd" stroke-width="3"/></g>'
            f'<rect x="{x-32}" y="{y-27}" width="64" height="38" rx="3" fill="#8b5cf6" opacity=".8"/>'
            f'<path d="M{x-54} {y+20} H{x+54} L{x+46} {y+32} H{x-46} Z" fill="#94a3b8"/>')

def i_server(x, y, color='#7dd3fc'):
    s = f'<g filter="url(#sh)"><rect x="{x-34}" y="{y-46}" width="68" height="92" rx="9" fill="url(#g-metal)" stroke="{color}" stroke-width="3"/></g>'
    for k in range(3):
        yy = y - 34 + k * 28
        s += f'<rect x="{x-24}" y="{yy}" width="48" height="18" rx="4" fill="#0f172a"/><circle cx="{x+14}" cy="{yy+9}" r="4" fill="#34d399"/><rect x="{x-18}" y="{yy+6}" width="22" height="5" rx="2" fill="#475569"/>'
    return s

def i_firewall(x, y):
    s = f'<g filter="url(#sh)"><rect x="{x-56}" y="{y-36}" width="112" height="72" rx="10" fill="url(#g-fw)" stroke="#fed7aa" stroke-width="3"/></g><g stroke="#fff" stroke-width="3" opacity=".85">'
    for k in range(1, 4):
        s += f'<line x1="{x-56}" y1="{y-36+k*18}" x2="{x+56}" y2="{y-36+k*18}"/>'
    for r in range(4):
        off = 0 if r % 2 == 0 else 18
        for c in range(-2, 3):
            xx = x + c * 36 + off
            if x - 56 < xx < x + 56:
                s += f'<line x1="{xx}" y1="{y-36+r*18}" x2="{xx}" y2="{y-18+r*18}"/>'
    return s + '</g>'

def i_cloud(x, y, label='Internet'):
    return (f'<g filter="url(#sh)"><path d="M{x-80} {y+34} C {x-120} {y+34}, {x-122} {y-18}, {x-82} {y-24} C {x-76} {y-62}, {x-24} {y-74}, {x+2} {y-46} '
            f'C {x+26} {y-72}, {x+84} {y-60}, {x+82} {y-18} C {x+122} {y-14}, {x+118} {y+34}, {x+80} {y+34} Z" fill="#1e3a8a" stroke="#a5f3fc" stroke-width="3"/></g>'
            + text(x, y + 10, label, 22, '#fff', 700))

def i_box(x, y, label, color='#4f46e5', size=100, fs=22):
    h = size / 2
    lines = label.split('\n')
    s = f'<g filter="url(#sh)"><rect x="{x-h}" y="{y-h}" width="{size}" height="{size}" rx="20" fill="{color}" stroke="#fff" stroke-opacity=".6" stroke-width="3"/></g>'
    y0 = y + fs * 0.35 - (len(lines) - 1) * fs * 0.6
    for k, ln in enumerate(lines):
        s += text(x, y0 + k * fs * 1.2, ln, fs, '#fff', 800)
    return s

def i_phone(x, y):
    return (f'<g filter="url(#sh)"><rect x="{x-30}" y="{y-50}" width="60" height="100" rx="12" fill="#0f172a" stroke="#fbbf24" stroke-width="3"/></g>'
            f'<rect x="{x-22}" y="{y-38}" width="44" height="70" rx="4" fill="#1877f2"/><rect x="{x-16}" y="{y-30}" width="32" height="20" rx="3" fill="#fff" opacity=".9"/>'
            f'<rect x="{x-16}" y="{y-4}" width="32" height="5" rx="2" fill="#fff" opacity=".7"/><rect x="{x-16}" y="{y+6}" width="22" height="5" rx="2" fill="#fff" opacity=".7"/>'
            f'<circle cx="{x}" cy="{y+42}" r="4" fill="#475569"/>')

def i_users(x, y):
    s = ''
    for dx, c, sc in [(-34, '#a78bfa', .85), (34, '#34d399', .85), (0, '#22d3ee', 1)]:
        s += (f'<g transform="translate({x+dx} {y}) scale({sc})" filter="url(#sh)"><circle cx="0" cy="-22" r="20" fill="{c}"/>'
              f'<path d="M-34 38 C -34 6, 34 6, 34 38 Z" fill="{c}"/></g>')
    return s

ICONS = {
    'router': lambda n: i_router(n['x'], n['y']),
    'mikrotik': lambda n: i_router(n['x'], n['y'], 'g-mikrotik'),
    'switch': lambda n: i_switch(n['x'], n['y']),
    'l3switch': lambda n: i_switch(n['x'], n['y'], True),
    'pc': lambda n: i_pc(n['x'], n['y']),
    'laptop': lambda n: i_laptop(n['x'], n['y']),
    'server': lambda n: i_server(n['x'], n['y']),
    'winserver': lambda n: i_server(n['x'], n['y'], '#60a5fa'),
    'firewall': lambda n: i_firewall(n['x'], n['y']),
    'cloud': lambda n: i_cloud(n['x'], n['y'], n.get('text', 'Internet')),
    'box': lambda n: i_box(n['x'], n['y'], n.get('text', ''), n.get('color', '#4f46e5'), n.get('size', 100), n.get('fs', 22)),
    'phone': lambda n: i_phone(n['x'], n['y']),
    'users': lambda n: i_users(n['x'], n['y']),
}
HALF = {'router': 46, 'mikrotik': 46, 'switch': 34, 'l3switch': 34, 'pc': 40, 'laptop': 36, 'server': 50, 'winserver': 50,
        'firewall': 40, 'cloud': 40, 'box': 52, 'phone': 54, 'users': 42}

HW = {'switch': 64, 'l3switch': 64, 'firewall': 58, 'cloud': 122, 'laptop': 56, 'pc': 44}

def label_block(n):
    t = n['type']
    half = n.get('size', 100) / 2 + 2 if t == 'box' else HALF[t]
    pos = n.get('lp', 'below')
    lines = [(n.get('label', ''), 23, '#fff', 700)] + [(s, 18, n.get('subc', '#a5b4fc'), 500) for s in n.get('sub', [])]
    lines = [l for l in lines if l[0]]
    out = ''
    if pos == 'below':
        y = n['y'] + half + 28
        for s, size, fill, wt in lines:
            out += text(n['x'], y, s, size, fill, wt); y += size + 6
    elif pos == 'above':
        y = n['y'] - half - 14 - (len(lines) - 1) * 24
        for s, size, fill, wt in lines:
            out += text(n['x'], y, s, size, fill, wt); y += size + 6
    else:
        right = pos == 'right'
        hw = n.get('size', 100) / 2 + 2 if t == 'box' else HW.get(t, half)
        x = n['x'] + (hw + 22 if right else -hw - 22)
        y = n['y'] - (len(lines) - 1) * 12 + 6
        for s, size, fill, wt in lines:
            out += text(x, y, s, size, fill, wt, 'start' if right else 'end'); y += size + 6
    return out

STYLES = {
    'eth': ('#7dd3fc', 3, ''),
    'trunk': ('#fbbf24', 5, ''),
    'wan': ('#fb923c', 4, 'stroke-dasharray="12 9"'),
    'bundle': ('#34d399', 4, ''),
    'flow': ('#c4b5fd', 4, 'stroke-dasharray="3 10" stroke-linecap="round"'),
}

def link(nodes, l):
    a, b = nodes[l['a']], nodes[l['b']]
    color, w, dash = STYLES[l.get('style', 'eth')]
    x1, y1, x2, y2 = a['x'], a['y'], b['x'], b['y']
    out = ''
    if l.get('style') == 'bundle':
        dx, dy = x2 - x1, y2 - y1
        ln = (dx * dx + dy * dy) ** .5
        px, py = -dy / ln * 7, dx / ln * 7
        for s in (1, -1):
            out += f'<line x1="{x1+px*s}" y1="{y1+py*s}" x2="{x2+px*s}" y2="{y2+py*s}" stroke="{color}" stroke-width="{w}"/>'
        out += f'<ellipse cx="{(x1+x2)/2}" cy="{(y1+y2)/2}" rx="20" ry="26" fill="none" stroke="{color}" stroke-width="3" transform="rotate({__import__("math").degrees(__import__("math").atan2(dy, dx))} {(x1+x2)/2} {(y1+y2)/2})"/>'
    else:
        out += f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{color}" stroke-width="{w}" {dash}/>'
    return out

def link_labels(nodes, l):
    a, b = nodes[l['a']], nodes[l['b']]
    x1, y1, x2, y2 = a['x'], a['y'], b['x'], b['y']
    dx, dy = x2 - x1, y2 - y1
    ln = (dx * dx + dy * dy) ** .5 or 1
    px, py = -dy / ln, dx / ln
    if py > 0 or (py == 0 and px < 0):
        px, py = -px, -py  # put labels above / to the left of the line
    out = ''
    for key, t in (('la', l.get('ta', 0.24)), ('lb', 1 - l.get('tb', 0.24))):
        if l.get(key):
            x, y = x1 + dx * t + px * 20, y1 + dy * t + py * 20
            out += text(round(x), round(y + 6), l[key], 17, '#e2e8f0', 600)
    if l.get('mid'):
        t = l.get('tm', 0.5)
        x, y = x1 + dx * t, y1 + dy * t
        wpx = len(l['mid']) * 9.6 + 26
        out += f'<rect x="{x-wpx/2}" y="{y-17}" width="{wpx}" height="34" rx="17" fill="#0b1640" stroke="{l.get("mc", "#fbbf24")}" stroke-width="2"/>'
        out += text(round(x), round(y + 6), l['mid'], 17, l.get('mc', '#fde68a'), 700)
    return out

def zone(z):
    x, y, w, h = z['box']
    c = z.get('color', '#22d3ee')
    return (f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="22" fill="{c}" fill-opacity=".07" stroke="{c}" stroke-opacity=".55" stroke-width="2" stroke-dasharray="10 8"/>'
            + text(x + 20, y + 32, z['label'], 19, c, 700, 'start'))

def make(slug, eyebrow, title, subtitle, nodes, links, zones=()):
    nd = {k: dict(v, x=v['x'], y=v['y']) for k, v in nodes.items()}
    body = ''.join(zone(z) for z in zones)
    body += ''.join(link(nd, l) for l in links)
    body += ''.join(ICONS[n['type']](n) for n in nd.values())
    body += ''.join(link_labels(nd, l) for l in links)
    body += ''.join(label_block(n) for n in nd.values())
    svg = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" role="img" aria-label="{esc(title)}">
{DEFS}
<rect width="{W}" height="{H}" fill="url(#bg)"/><rect width="{W}" height="{H}" fill="url(#dots)"/>
<circle cx="1300" cy="180" r="520" fill="url(#glow)"/><circle cx="200" cy="860" r="480" fill="url(#glow2)"/>
<rect x="60" y="50" width="6" height="96" rx="3" fill="#22d3ee"/>
{text(88, 82, eyebrow.upper(), 22, '#67e8f9', 800, 'start', 'letter-spacing="3"')}
{text(88, 130, title, 44, '#ffffff', 800, 'start')}
{text(88, 168, subtitle, 22, '#94a3b8', 500, 'start')}
{body}
</svg>'''
    with open(os.path.join(OUT, slug + '.svg'), 'w', encoding='utf-8') as f:
        f.write(svg)

N = lambda t, x, y, label='', sub=(), **k: dict(type=t, x=x, y=y, label=label, sub=list(sub), **k)
L = lambda a, b, **k: dict(a=a, b=b, **k)

# ============================================================== CCNA / CCNP
make('ccna-lab-01-basic-device-setup-ssh', 'CCNA Lab 3', 'Basic router and switch setup with SSH', 'Hostname, passwords, banner, SSH v2 and saving the configuration',
     {'pc': N('laptop', 300, 560, 'Admin PC', ['192.168.10.10/24']),
      'sw': N('switch', 800, 560, 'SW1', ['VLAN 1: 192.168.10.2']),
      'r1': N('router', 1300, 560, 'R1', ['G0/0: 192.168.10.1'])},
     [L('pc', 'sw', lb='Fa0/1'), L('sw', 'r1', la='Gi0/1', lb='G0/0', mid='SSH v2 only', mc='#34d399')])

make('ccna-lab-02-vlans-and-trunks', 'CCNA Lab 4', 'VLANs and 802.1Q trunks', 'Two switches, two departments, one trunk link',
     {'sw1': N('switch', 520, 420, 'SW1', lp='above'), 'sw2': N('switch', 1080, 420, 'SW2', lp='above'),
      'p1': N('pc', 330, 700, 'PC1', ['VLAN 10 SALES', '192.168.10.11'], subc='#67e8f9'),
      'p2': N('pc', 700, 700, 'PC2', ['VLAN 20 ACCOUNTS', '192.168.20.11'], subc='#fbbf24'),
      'p3': N('pc', 900, 700, 'PC3', ['VLAN 10 SALES', '192.168.10.12'], subc='#67e8f9'),
      'p4': N('pc', 1270, 700, 'PC4', ['VLAN 20 ACCOUNTS', '192.168.20.12'], subc='#fbbf24')},
     [L('sw1', 'sw2', style='trunk', la='Gi0/1', lb='Gi0/1', mid='802.1Q trunk · native VLAN 99'),
      L('sw1', 'p1', la='Fa0/1'), L('sw1', 'p2', la='Fa0/2'), L('sw2', 'p3', la='Fa0/1'), L('sw2', 'p4', la='Fa0/2')])

make('ccna-lab-03-router-on-a-stick', 'CCNA Lab 5', 'Inter-VLAN routing: router-on-a-stick', 'One router port, three sub-interfaces, VLANs that can talk',
     {'r1': N('router', 800, 300, 'R1', ['G0/0.10  192.168.10.1', 'G0/0.20  192.168.20.1'], lp='right'),
      'sw': N('switch', 800, 540, 'SW1', lp='right'),
      'p1': N('pc', 470, 740, 'PC1', ['VLAN 10 · 192.168.10.10', 'gateway 192.168.10.1'], subc='#67e8f9'),
      'p2': N('pc', 1130, 740, 'PC2', ['VLAN 20 · 192.168.20.10', 'gateway 192.168.20.1'], subc='#fbbf24')},
     [L('r1', 'sw', style='trunk', la='G0/0', lb='Gi0/1', mid='trunk'), L('sw', 'p1', la='Fa0/1', ta=.4), L('sw', 'p2', la='Fa0/2', ta=.4)])

make('ccna-lab-04-static-and-default-routes', 'CCNA Lab 6', 'Static, default and floating routes', 'Three routers, a primary path and a backup path',
     {'r1': N('router', 360, 470, 'R1', lp='left'), 'r2': N('router', 800, 290, 'R2', lp='above'), 'r3': N('router', 1240, 470, 'R3 (ISP)', lp='right'),
      'pa': N('pc', 360, 730, 'PC-A', ['192.168.1.10/24']), 'pb': N('pc', 800, 560, 'PC-B', ['LAN 192.168.2.0/24', '192.168.2.10']),
      'net': N('cloud', 1240, 740, text='Internet', label='', sub=['R3 Lo0: 8.8.8.8'])},
     [L('r1', 'r2', mid='10.0.12.0/30'), L('r2', 'r3', mid='10.0.23.0/30'),
      L('r1', 'r3', style='wan', mid='backup 10.0.13.0/30', mc='#fb923c', tm=.27),
      L('r1', 'pa', mid='192.168.1.0/24', mc='#67e8f9'),  L('r2', 'pb'), L('r3', 'net')])

make('ccna-lab-05-ospf-single-area', 'CCNA Lab 7', 'OSPFv2 in a single area', 'Three routers learn every network automatically',
     {'r1': N('router', 430, 360, 'R1', ['RID 1.1.1.1'], lp='above'), 'r2': N('router', 1170, 360, 'R2', ['RID 2.2.2.2'], lp='above'),
      'r3': N('router', 800, 600, 'R3', ['RID 3.3.3.3'], lp='right'),
      'p1': N('pc', 200, 600, 'LAN 1', ['192.168.1.0/24']), 'p2': N('pc', 1400, 600, 'LAN 2', ['192.168.2.0/24']),
      'p3': N('pc', 520, 780, 'LAN 3', ['192.168.3.0/24'], lp='left')},
     [L('r1', 'r2', mid='10.0.12.0/30'), L('r1', 'r3', mid='10.0.13.0/30'), L('r2', 'r3', mid='10.0.23.0/30'),
      L('r1', 'p1'), L('r2', 'p2'), L('r3', 'p3')],
     [dict(box=(120, 220, 1360, 650), label='OSPF Area 0', color='#22d3ee')])

make('ccna-lab-06-dhcp-and-nat-pat', 'CCNA Lab 8', 'DHCP server and NAT/PAT on a router', 'Give out addresses, share one public IP, publish a web server',
     {'p1': N('pc', 290, 330, 'PC1', ['DHCP client'], lp='left'), 'p2': N('pc', 290, 560, 'PC2', ['DHCP client'], lp='left'),
      'web': N('server', 290, 780, 'Web server', ['192.168.10.5 (static)'], lp='right'),
      'sw': N('switch', 680, 560, 'SW1', lp='above'),
      'r1': N('router', 1040, 560, 'R1', ['inside  G0/0 192.168.10.1', 'outside G0/1 203.0.113.2'], lp='below'),
      'isp': N('cloud', 1380, 560, text='ISP')},
     [L('p1', 'sw'), L('p2', 'sw'), L('web', 'sw'), L('sw', 'r1', lb='G0/0'),
      L('r1', 'isp', style='wan', la='G0/1', mid='203.0.113.0/30', mc='#fb923c')])

make('ccna-lab-07-access-control-lists', 'CCNA Lab 9', 'Standard and extended ACLs', 'Guests get the internet only, and only the admin PC can SSH',
     {'r1': N('router', 800, 520, 'R1', lp='right'),
      'st': N('pc', 380, 320, 'Staff LAN', ['192.168.10.0/24', 'admin PC .50'], lp='left'),
      'gu': N('laptop', 380, 720, 'Guest Wi-Fi', ['192.168.20.0/24'], lp='left'),
      'sv': N('server', 1220, 320, 'Server LAN', ['192.168.100.10'], lp='right'),
      'net': N('cloud', 1220, 720, text='Internet')},
     [L('r1', 'st', la='G0/0'), L('r1', 'gu', la='G0/1', mid='ACL GUEST-IN (in)', mc='#f87171'),
      L('r1', 'sv', la='G0/2'), L('r1', 'net', style='wan', la='G0/3')])

make('ccna-lab-08-etherchannel-and-stp', 'CCNA Lab 10', 'EtherChannel (LACP) and Rapid PVST+', 'Two links act as one, and the root bridge is chosen on purpose',
     {'d1': N('l3switch', 500, 330, 'DSW1', ['root bridge', 'VLAN 10, 20'], lp='left', subc='#34d399'),
      'd2': N('l3switch', 1100, 330, 'DSW2', ['secondary root'], lp='right'),
      'a1': N('switch', 800, 560, 'ASW1', ['PortFast + BPDU Guard'], lp='right', subc='#fbbf24'),
      'p1': N('pc', 520, 780, 'PC1', ['VLAN 10'], lp='left'), 'p2': N('pc', 1080, 780, 'PC2', ['VLAN 20'], lp='right')},
     [L('d1', 'd2', style='bundle', mid='Po1 · LACP · Gi0/1–2', mc='#34d399', tm=.5),
      L('d1', 'a1', style='trunk', la='Gi0/3', lb='Gi0/1'), L('d2', 'a1', style='trunk', la='Gi0/3', lb='Gi0/2'),
      L('a1', 'p1'), L('a1', 'p2')])

make('ccnp-lab-09-ospf-multi-area', 'CCNP Lab 1', 'Multi-area OSPF, summaries and stub areas', 'ABR route summarisation and a totally stubby area',
     {'r1': N('router', 230, 470, 'R1', ['Lo0–Lo3', '172.16.0–3.0/24']),
      'r2': N('router', 630, 470, 'R2 (ABR)', ['summary', '172.16.0.0/22'], subc='#34d399'),
      'r3': N('router', 1000, 470, 'R3 (ABR)', ['totally stubby', 'no-summary'], subc='#fbbf24'),
      'r4': N('router', 1380, 470, 'R4', ['LAN', '192.168.4.0/24'])},
     [L('r1', 'r2', mid='10.0.12.0/30', tm=.5), L('r2', 'r3', mid='10.0.23.0/30'), L('r3', 'r4', mid='10.0.34.0/30')],
     [dict(box=(90, 260, 640, 470), label='Area 1', color='#a78bfa'),
      dict(box=(540, 300, 560, 390), label='Area 0 (backbone)', color='#22d3ee'),
      dict(box=(900, 260, 620, 470), label='Area 2 (stub)', color='#fbbf24')])

make('ccnp-lab-10-ebgp-peering', 'CCNP Lab 2', 'eBGP between three autonomous systems', 'Neighbors, network statements and reading the BGP table',
     {'r1': N('router', 330, 450, 'R1', ['AS 65001']), 'r2': N('router', 800, 450, 'R2', ['AS 65002 (transit)']),
      'r3': N('router', 1270, 450, 'R3', ['AS 65003']),
      'p1': N('pc', 330, 740, 'LAN', ['192.168.1.0/24']), 'p3': N('pc', 1270, 740, 'LAN', ['192.168.3.0/24'])},
     [L('r1', 'r2', mid='eBGP · 10.0.12.0/30', mc='#34d399'), L('r2', 'r3', mid='eBGP · 10.0.23.0/30', mc='#34d399'),
      L('r1', 'p1'), L('r3', 'p3')],
     [dict(box=(150, 260, 360, 600), label='AS 65001', color='#a78bfa'), dict(box=(620, 260, 360, 380), label='AS 65002', color='#22d3ee'),
      dict(box=(1090, 260, 360, 600), label='AS 65003', color='#fbbf24')])

# ============================================================== Windows Server
make('windows-server-ad-ds-domain-setup', 'Windows Server Lab 1', 'Build an office domain with Active Directory', 'Promote a domain controller, create OUs and users, join PCs',
     {'dc': N('winserver', 800, 380, 'DC01', ['AD DS + DNS', '192.168.10.10'], lp='right'),
      'p1': N('pc', 430, 720, 'PC-ACC01', ['Accounts']), 'p2': N('pc', 800, 720, 'PC-HR01', ['HR']),
      'p3': N('laptop', 1170, 720, 'LT-SALES01', ['Sales'])},
     [L('dc', 'p1', style='flow', mid='domain join', mc='#c4b5fd'), L('dc', 'p2', style='flow'), L('dc', 'p3', style='flow')],
     [dict(box=(250, 230, 1100, 640), label='Domain: office.local', color='#60a5fa')])

make('windows-server-dhcp-dns-office', 'Windows Server Lab 2', 'DHCP and DNS for an office network', 'Scopes, options, reservations, A records and forwarders',
     {'dc': N('winserver', 420, 360, 'DC01', ['DHCP + DNS', '192.168.10.10'], lp='left'),
      'gw': N('router', 1180, 360, 'Gateway', ['192.168.10.1'], lp='right'),
      'sw': N('switch', 800, 520, 'Office switch', lp='right'),
      'erp': N('server', 1250, 620, 'ERP', ['erp.office.local', '192.168.10.20'], lp='right'),
      'pr': N('box', 330, 650, 'Printer', ['reserved .150'], text='PRN', color='#0891b2', size=84, lp='left'),
      'p1': N('pc', 640, 770, 'PC', ['.100–.200']), 'p2': N('pc', 960, 770, 'PC', ['.100–.200'])},
     [L('dc', 'sw'), L('gw', 'sw'), L('erp', 'sw'), L('pr', 'sw'), L('p1', 'sw'), L('p2', 'sw')])

make('windows-server-file-share-gpo', 'Windows Server Lab 3', 'Shared folders, permissions and Group Policy', 'An S: drive for Accounts, locked down with NTFS and a GPO',
     {'fs': N('winserver', 800, 360, 'DC01', ['\\\\DC01\\Accounts'], lp='right'),
      'gpo': N('box', 1240, 360, 'GPO', ['Map S: drive', 'Password policy'], text='GPO', color='#7c3aed', size=96, lp='below'),
      'p1': N('pc', 470, 720, 'Accounts staff', ['S: drive · Modify'], subc='#34d399'),
      'p2': N('pc', 1130, 720, 'Sales staff', ['no access'], subc='#f87171')},
     [L('fs', 'p1', mid='SMB share', mc='#34d399'), L('fs', 'p2', style='wan', mid='access denied', mc='#f87171'),
      L('gpo', 'fs', style='flow')])

# ============================================================== Cyber security
make('cyber-network-scan-nmap', 'Cyber Security Lab 1', 'Audit your own network with Nmap', 'Find live hosts, open ports and risky services before attackers do',
     {'kali': N('laptop', 320, 520, 'Auditor laptop', ['192.168.10.50'], lp='below'),
      'sw': N('switch', 720, 520, 'LAN', lp='above'),
      'r1': N('router', 1150, 300, 'Router', ['192.168.10.1'], lp='right'),
      'web': N('server', 1250, 520, 'Web server', ['192.168.10.20', '3306 open!'], lp='right', subc='#fca5a5'),
      'cam': N('box', 1150, 760, 'IP camera', ['192.168.10.40', 'telnet open!'], text='CAM', color='#0891b2', size=84, lp='right', subc='#fca5a5')},
     [L('kali', 'sw', style='flow', mid='nmap -sS -sV', mc='#c4b5fd'), L('sw', 'r1'), L('sw', 'web'), L('sw', 'cam')])

make('cyber-linux-server-hardening', 'Cyber Security Lab 2', 'Harden a Linux server in 30 minutes', 'SSH keys, a host firewall, fail2ban and automatic updates',
     {'adm': N('laptop', 280, 400, 'Admin', ['SSH key login'], subc='#34d399'),
      'bad': N('users', 280, 720, 'Attackers', ['password guessing'], subc='#fca5a5'),
      'net': N('cloud', 700, 560, text='Internet'),
      'fw': N('firewall', 1020, 560, 'UFW', ['22 · 80 · 443 only'], lp='above'),
      'srv': N('server', 1330, 560, 'web01', ['Ubuntu 24.04', 'fail2ban'], lp='below')},
     [L('adm', 'net', mid='ed25519 key', mc='#34d399'), L('bad', 'net', style='wan', mid='blocked', mc='#f87171'),
      L('net', 'fw'), L('fw', 'srv')])

make('cyber-switch-port-security', 'Cyber Security Lab 3', 'Stop LAN attacks on Cisco switches', 'Port security, DHCP snooping and Dynamic ARP Inspection',
     {'r1': N('router', 800, 270, 'R1 / DHCP server', [], lp='right'),
      'sw': N('switch', 800, 480, 'SW1', ['DHCP snooping · DAI'], lp='right', subc='#34d399'),
      'p1': N('pc', 430, 740, 'Staff PC', ['port security max 2']),
      'bad': N('laptop', 800, 760, 'Rogue device', ['fake DHCP blocked'], subc='#fca5a5'),
      'p2': N('pc', 1170, 740, 'Staff PC', ['sticky MAC'])},
     [L('r1', 'sw', style='trunk', mid='trusted uplink', mc='#34d399'), L('sw', 'p1', la='Fa0/1', ta=.4),
      L('sw', 'bad', style='wan', mid='untrusted', mc='#f87171'), L('sw', 'p2', la='Fa0/3', ta=.4)])

make('cyber-fortigate-policy-webfilter-ips', 'Cyber Security Lab 4', 'FortiGate policy, web filter and IPS', 'A secure internet policy for staff, built from the CLI',
     {'p1': N('pc', 290, 400, 'Staff PC', [], lp='left'), 'p2': N('laptop', 290, 700, 'Staff laptop', [], lp='left'),
      'sw': N('switch', 620, 550, 'LAN', lp='above'),
      'fgt': N('firewall', 1000, 550, 'FortiGate', ['port2 LAN 192.168.10.1', 'port1 WAN 203.0.113.2', 'Web filter · IPS · AV'], lp='below'),
      'net': N('cloud', 1380, 550, text='Internet')},
     [L('p1', 'sw'), L('p2', 'sw'), L('sw', 'fgt', lb='port2'), L('fgt', 'net', style='wan', la='port1')])

# ============================================================== MikroTik
make('mikrotik-basic-internet-setup', 'MikroTik Lab 1', 'MikroTik office router from zero', 'WAN, LAN bridge, DHCP server, NAT and a safe firewall',
     {'isp': N('cloud', 1380, 500, text='ISP'),
      'mt': N('mikrotik', 1000, 500, 'Office-GW', ['ether1 WAN (DHCP client)', 'bridge-lan 192.168.88.1/24'], lp='below'),
      'sw': N('switch', 640, 500, 'LAN switch', lp='above'),
      'p1': N('pc', 300, 330, 'PC', ['DHCP .100–.200'], lp='left'), 'p2': N('laptop', 300, 680, 'Laptop', ['DHCP .100–.200'], lp='left')},
     [L('mt', 'isp', style='wan', la='ether1'), L('sw', 'mt', lb='ether2'), L('p1', 'sw'), L('p2', 'sw')])

make('mikrotik-pppoe-server-isp', 'MikroTik Lab 2', 'PPPoE server for a local ISP', 'Profiles with speed limits, user accounts and NAT',
     {'up': N('cloud', 1390, 450, text='Upstream'),
      'mt': N('mikrotik', 1020, 450, 'PPPoE server', ['ether3 · service ISP', 'pool 10.10.0.0/22'], lp='below'),
      'sw': N('box', 650, 450, 'Access switch / OLT', [], text='OLT', color='#0f766e', size=92, lp='below'),
      'c1': N('router', 300, 260, 'client001', ['profile 5M'], lp='left'),
      'c2': N('router', 300, 470, 'client002', ['profile 10M'], lp='left'),
      'c3': N('router', 300, 680, 'client003', ['profile 5M'], lp='left')},
     [L('mt', 'up', style='wan', la='ether1'), L('sw', 'mt', lb='ether3', mid='PPPoE', mc='#34d399'),
      L('c1', 'sw'), L('c2', 'sw'), L('c3', 'sw')])

make('mikrotik-bandwidth-simple-queue-pcq', 'MikroTik Lab 3', 'Bandwidth control: Simple Queues and PCQ', 'A fixed limit for one PC and fair sharing for everyone else',
     {'net': N('cloud', 1320, 300, text='Internet'),
      'mt': N('mikrotik', 800, 300, 'Office-GW', ['100M total'], lp='above'),
      'acc': N('pc', 400, 680, 'Accounts PC', ['max 5M up / 10M down'], subc='#fbbf24'),
      'g': N('laptop', 800, 700, 'Guest Wi-Fi', ['PCQ fair share'], subc='#34d399'),
      'st': N('users', 1200, 680, 'Staff LAN', ['PCQ fair share'], subc='#34d399')},
     [L('mt', 'net', style='wan', la='ether1'), L('mt', 'acc', mid='simple queue', mc='#fbbf24'), L('mt', 'g'), L('mt', 'st', mid='PCQ', mc='#34d399')])

# ============================================================== AWS
make('aws-ec2-web-server', 'AWS Cloud Lab 1', 'Launch a web server on Amazon EC2', 'Key pair, security group, instance and nginx in 20 minutes',
     {'you': N('laptop', 250, 520, 'You', ['SSH + browser']),
      'net': N('cloud', 620, 520, text='Internet'),
      'ec2': N('box', 1180, 520, 'web01', ['t3.micro · Amazon Linux 2023', 'nginx on port 80'], text='EC2', color='#f97316', size=110, fs=26)},
     [L('you', 'net'), L('net', 'ec2', mid='22 from your IP · 80 from all', mc='#fbbf24', tm=.55)],
     [dict(box=(860, 240, 660, 600), label='AWS ap-south-1 (Mumbai) · default VPC', color='#fbbf24'),
      dict(box=(990, 330, 380, 440), label='security group web-sg', color='#f87171')])

make('aws-vpc-public-private-subnets', 'AWS Cloud Lab 2', 'Build a VPC with public and private subnets', 'Internet gateway, NAT gateway and route tables, from the CLI',
     {'net': N('cloud', 220, 360, text='Internet'),
      'igw': N('box', 470, 360, 'IGW', [], text='IGW', color='#7c3aed', size=80, lp='below'),
      'nat': N('box', 800, 420, 'NAT gateway', [], text='NAT', color='#0891b2', size=84),
      'web': N('box', 800, 680, 'web', ['10.0.1.10'], text='EC2', color='#f97316', size=84),
      'app': N('box', 1260, 420, 'app', ['10.0.2.10'], text='EC2', color='#f97316', size=84),
      'db': N('box', 1260, 680, 'database', ['10.0.2.20'], text='DB', color='#2563eb', size=84)},
     [L('net', 'igw', style='wan'), L('igw', 'nat'), L('igw', 'web'), L('app', 'nat', style='flow', mid='0.0.0.0/0 → NAT', mc='#c4b5fd')],
     [dict(box=(400, 230, 1140, 640), label='VPC 10.0.0.0/16', color='#fbbf24'),
      dict(box=(620, 290, 360, 540), label='Public 10.0.1.0/24', color='#34d399'),
      dict(box=(1080, 290, 360, 540), label='Private 10.0.2.0/24', color='#f87171')])

make('aws-s3-static-website-backup', 'AWS Cloud Lab 3', 'Amazon S3: static website and office backups', 'Host a site from a bucket, then back up file shares every night',
     {'vis': N('users', 250, 360, 'Visitors'),
      's3w': N('box', 800, 360, 'website bucket', ['static website hosting'], text='S3', color='#16a34a', size=100, fs=28),
      'fs': N('server', 250, 690, 'Office file server', ['/srv/shares']),
      's3b': N('box', 800, 690, 'backup bucket', ['versioning on'], text='S3', color='#16a34a', size=100, fs=28),
      'gl': N('box', 1300, 690, 'Glacier Instant Retrieval', ['after 30 days'], text='GIR', color='#0e7490', size=92)},
     [L('vis', 's3w', mid='HTTP', mc='#67e8f9'), L('fs', 's3b', style='flow', mid='aws s3 sync · 02:00', mc='#c4b5fd'),
      L('s3b', 'gl', style='flow', mid='lifecycle rule', mc='#c4b5fd')])

# ============================================================== Facebook marketing
make('facebook-page-setup-training-business', 'Facebook Marketing 1', 'A Facebook Page that brings students', 'Setup, content plan and the numbers to watch',
     {'page': N('box', 800, 520, 'Your Page', [], text='f', color='#1877f2', size=130, fs=80),
      'a': N('box', 400, 340, 'Profile and cover', ['logo · lab photo'], text='1', color='#334155', size=80, fs=36, lp='left'),
      'b': N('box', 1200, 340, 'Action button', ['WhatsApp / Message'], text='2', color='#334155', size=80, fs=36, lp='right'),
      'c': N('box', 400, 720, 'Content plan', ['5 posts a week'], text='3', color='#334155', size=80, fs=36, lp='left'),
      'd': N('box', 1200, 720, 'Insights', ['reach · messages'], text='4', color='#334155', size=80, fs=36, lp='right')},
     [L('a', 'page', style='flow'), L('b', 'page', style='flow'), L('c', 'page', style='flow'), L('d', 'page', style='flow')])

make('facebook-lead-ads-course-enrollment', 'Facebook Marketing 2', 'Lead ads that fill a CCNA batch', 'Audience, ad, instant form and fast follow-up',
     {'aud': N('users', 200, 520, 'Audience', ['Dhaka · 18–35', 'IT interests']),
      'ad': N('phone', 520, 520, 'Ad', ['lab photo + offer']),
      'form': N('box', 840, 520, 'Instant form', ['name · phone · course'], text='FORM', color='#1877f2', size=96, fs=20),
      'call': N('box', 1140, 520, 'Call in 1 hour', ['WhatsApp + phone'], text='CALL', color='#f97316', size=96, fs=20),
      'win': N('box', 1420, 520, 'Enrolled', ['new student'], text='✓', color='#16a34a', size=96, fs=48)},
     [L('aud', 'ad', style='flow'), L('ad', 'form', style='flow'), L('form', 'call', style='flow'), L('call', 'win', style='flow')])

make('mikrotik-ospf-bgp-lab', 'MikroTik Lab 4', 'OSPF inside, eBGP to the ISP (RouterOS v7)', 'Three office routers share routes with OSPF; the edge router peers with the ISP',
     {'r1': N('mikrotik', 330, 330, 'R1 Branch-A', ['loopback 1.1.1.1', 'LAN 192.168.1.0/24'], lp='left'),
      'r2': N('mikrotik', 330, 700, 'R2 Branch-B', ['loopback 2.2.2.2', 'LAN 192.168.2.0/24'], lp='left'),
      'r3': N('mikrotik', 820, 515, 'R3 Edge', ['loopback 3.3.3.3', 'AS 65001'], lp='below'),
      'isp': N('mikrotik', 1300, 515, 'ISP', ['AS 65002', '203.0.113.1'], lp='below'),
      'net': N('cloud', 1300, 260, text='Internet')},
     [L('r1', 'r3', la='ether1', lb='ether2', mid='10.0.13.0/30'), L('r2', 'r3', la='ether1', lb='ether3', mid='10.0.23.0/30'),
      L('r1', 'r2', la='ether3', lb='ether3', mid='10.0.12.0/30'),
      L('r3', 'isp', style='wan', la='ether1', mid='eBGP 203.0.113.0/30', mc='#34d399'), L('isp', 'net', style='wan')],
     [dict(box=(110, 230, 900, 610), label='OSPF area 0 (backbone)', color='#22d3ee'),
      dict(box=(1110, 380, 380, 300), label='ISP network', color='#fb923c')])


# ============================================================== Windows Server labs 13-25
make('windows-server-lab-13-dns-advanced', 'Windows Server Lab 13', 'Advanced DNS: zones, forwarders and scavenging', 'Conditional forwarders, DNSSEC, aging and secondary zones',
     {'dc': N('winserver', 540, 400, 'DC01', ['AD-integrated DNS'], lp='left'), 'dc2': N('winserver', 1060, 400, 'DNS02', ['secondary'], lp='right'),
      'fwd': N('cloud', 800, 220, text='Internet / 8.8.8.8'), 'cl': N('pc', 800, 700, 'Client', ['resolver'])},
     [L('dc', 'dc2', style='flow', mid='zone transfer', mc='#c4b5fd'), L('dc', 'fwd', style='wan', mid='forwarder', mc='#fbbf24'), L('dc', 'cl', mid='A / PTR', mc='#34d399')],
     [dict(box=(300, 300, 1000, 460), label='office.local DNS', color='#60a5fa')])
make('windows-server-lab-14-sites-replication', 'Windows Server Lab 14', 'AD Sites, replication and RODC', 'Subnets, site links, replication schedule and a branch RODC',
     {'dc1': N('winserver', 500, 400, 'DC01 (HQ)', ['site: HQ'], lp='left'), 'dc2': N('winserver', 1100, 400, 'DC02 (HQ)', ['site: HQ'], lp='right'),
      'rodc': N('winserver', 800, 700, 'RODC (Branch)', ['read-only'], lp='below'), 'wan': N('cloud', 800, 240, text='WAN link')},
     [L('dc1', 'dc2', style='flow', mid='intra-site repl', mc='#34d399'), L('dc1', 'wan', style='wan'), L('rodc', 'wan', style='wan', mid='inter-site', mc='#fbbf24')],
     [dict(box=(300, 300, 1000, 230), label='Site: HQ', color='#60a5fa'), dict(box=(560, 620, 480, 220), label='Site: Branch', color='#fb923c')])
make('windows-server-lab-15-fine-grained-password', 'Windows Server Lab 15', 'Fine-grained password policy', 'PSOs for admins vs users, lockout and precedence',
     {'dc': N('winserver', 800, 360, 'DC01', ['PSOs'], lp='above'),
      'adm': N('users', 500, 660, 'Admins', ['14-char, 30-day'], subc='#f87171', lp='below'), 'usr': N('users', 1100, 660, 'Users', ['8-char, 90-day'], lp='below')},
     [L('dc', 'adm', style='flow', mid='strict PSO', mc='#f87171'), L('dc', 'usr', style='flow', mid='standard PSO', mc='#34d399')])
make('windows-server-lab-16-gpo-advanced', 'Windows Server Lab 16', 'Advanced Group Policy', 'Preferences, loopback, WMI filters and security filtering',
     {'dc': N('winserver', 800, 340, 'DC01', ['GPOs'], lp='above'), 'gpo': N('box', 1240, 340, 'GPO', ['preferences', 'WMI filter'], text='GPO', color='#7c3aed', size=92, lp='below'),
      'kiosk': N('pc', 500, 680, 'Kiosk PC', ['loopback'], subc='#fbbf24'), 'laptop': N('laptop', 1100, 680, 'Laptop', ['security filtering'])},
     [L('gpo', 'dc', style='flow'), L('dc', 'kiosk', mid='loopback merge', mc='#fbbf24'), L('dc', 'laptop', mid='filtered', mc='#34d399')])
make('windows-server-lab-17-ad-cs-pki', 'Windows Server Lab 17', 'AD Certificate Services (PKI)', 'Enterprise CA, templates and auto-enrollment',
     {'ca': N('winserver', 800, 340, 'CA01', ['Enterprise Root CA'], lp='above'), 'web': N('server', 1200, 600, 'Web server', ['TLS cert'], lp='right'),
      'pc': N('pc', 500, 640, 'Domain PC', ['auto-enroll'], subc='#34d399'), 'dc': N('winserver', 800, 640, 'DC01', ['publishes CRL'])},
     [L('ca', 'pc', style='flow', mid='auto-enroll', mc='#34d399'), L('ca', 'web', style='flow', mid='TLS cert', mc='#c4b5fd'), L('ca', 'dc', style='flow')])
make('windows-server-lab-18-nps-radius', 'Windows Server Lab 18', 'NPS and RADIUS (802.1X)', 'Network Policy Server for Wi-Fi, switch and VPN authentication',
     {'nps': N('winserver', 800, 340, 'NPS01', ['RADIUS'], lp='above'), 'dc': N('winserver', 1220, 340, 'DC01', ['AD accounts'], lp='right'),
      'sw': N('switch', 500, 620, 'Switch', ['802.1X'], lp='left'), 'ap': N('box', 800, 660, 'Wi-Fi AP', text='AP', color='#0891b2', size=76, lp='right'), 'cl': N('laptop', 800, 820, 'Client', [])},
     [L('nps', 'dc', mid='LDAP', mc='#c4b5fd'), L('sw', 'nps', mid='RADIUS', mc='#fbbf24'), L('ap', 'nps', mid='RADIUS', mc='#fbbf24'), L('cl', 'ap', style='flow', mid='802.1X', mc='#34d399')])
make('windows-server-lab-19-wsus', 'Windows Server Lab 19', 'WSUS update management', 'Approve, decline and deploy Windows updates by group',
     {'wsus': N('winserver', 800, 340, 'WSUS01', ['sync · approve'], lp='above'), 'ms': N('cloud', 800, 180, text='Microsoft Update'),
      'g1': N('pc', 500, 660, 'Pilot group', ['test first'], subc='#fbbf24', lp='below'), 'g2': N('pc', 1100, 660, 'Production', ['after pilot'], lp='below')},
     [L('ms', 'wsus', style='wan', mid='sync', mc='#c4b5fd'), L('wsus', 'g1', mid='approve pilot', mc='#fbbf24'), L('wsus', 'g2', mid='approve prod', mc='#34d399')])
make('windows-server-lab-20-dfs', 'Windows Server Lab 20', 'DFS Namespaces and Replication', 'One \\\\company\\share path, replicated across servers',
     {'ns': N('box', 800, 300, 'DFS Namespace', ['\\\\company\\data'], text='DFS', color='#7c3aed', size=96, lp='above'),
      'fs1': N('winserver', 500, 600, 'FS01 (HQ)', ['target'], lp='left'), 'fs2': N('winserver', 1100, 600, 'FS02 (Branch)', ['target'], lp='right'), 'cl': N('pc', 800, 760, 'User', [])},
     [L('ns', 'fs1', style='flow'), L('ns', 'fs2', style='flow'), L('fs1', 'fs2', style='flow', mid='DFS-R replication', mc='#34d399'), L('cl', 'ns', mid='single path', mc='#c4b5fd')])
make('windows-server-lab-21-storage-iscsi', 'Windows Server Lab 21', 'Storage Spaces and iSCSI', 'Pools, virtual disks, tiering and an iSCSI target',
     {'tgt': N('winserver', 800, 340, 'Storage01', ['iSCSI target', 'Storage Spaces'], lp='above'),
      'd1': N('server', 540, 620, 'Pool', ['SSD + HDD tier'], lp='left'), 'init': N('server', 1120, 620, 'App server', ['iSCSI initiator'], lp='right')},
     [L('tgt', 'd1', style='flow', mid='virtual disk', mc='#34d399'), L('tgt', 'init', mid='iSCSI LUN', mc='#fbbf24')])
make('windows-server-lab-22-failover-cluster', 'Windows Server Lab 22', 'Failover clustering and high availability', 'Quorum, CSV and a highly available file server role',
     {'n1': N('winserver', 540, 420, 'Node1', ['active'], lp='left'), 'n2': N('winserver', 1060, 420, 'Node2', ['standby'], lp='right'),
      'csv': N('server', 800, 640, 'Shared storage', ['CSV · witness'], lp='below'), 'cl': N('pc', 800, 240, 'Clients', ['\\\\Cluster\\share'])},
     [L('n1', 'n2', style='flow', mid='heartbeat', mc='#34d399'), L('n1', 'csv'), L('n2', 'csv'), L('cl', 'n1', mid='VCO / role', mc='#c4b5fd')],
     [dict(box=(320, 330, 960, 420), label='Failover cluster', color='#60a5fa')])
make('windows-server-lab-23-admin-center-remoting', 'Windows Server Lab 23', 'Windows Admin Center and remote management', 'WAC, PowerShell remoting and Just Enough Administration',
     {'wac': N('winserver', 800, 320, 'WAC gateway', ['web console'], lp='above'), 'adm': N('laptop', 420, 560, 'Admin', ['browser / PS'], lp='left'),
      's1': N('server', 1100, 500, 'Server Core', ['no GUI'], lp='right'), 's2': N('winserver', 1100, 720, 'Member server', ['JEA endpoint'], lp='right')},
     [L('adm', 'wac', mid='HTTPS', mc='#34d399'), L('wac', 's1', style='flow', mid='WinRM', mc='#c4b5fd'), L('wac', 's2', style='flow', mid='JEA', mc='#fbbf24')])
make('windows-server-lab-24-powershell-dsc', 'Windows Server Lab 24', 'PowerShell Desired State Configuration', 'Define, push and enforce server configuration as code',
     {'auth': N('laptop', 440, 480, 'Author', ['.ps1 → MOF'], lp='below'), 'pull': N('winserver', 920, 320, 'Pull server', ['MOF · modules'], lp='above'),
      't1': N('server', 1200, 600, 'Web01', ['IIS role'], lp='right'), 't2': N('server', 760, 700, 'Web02', ['drift corrected'], lp='below')},
     [L('auth', 'pull', mid='publish MOF', mc='#34d399'), L('pull', 't1', style='flow', mid='apply', mc='#c4b5fd'), L('pull', 't2', style='flow', mid='enforce', mc='#c4b5fd')])
make('windows-server-lab-25-core-hardening', 'Windows Server Lab 25', 'Server Core, hardening and monitoring', 'Server Core, LAPS, Defender, firewall and audit policy',
     {'core': N('winserver', 800, 340, 'Server Core', ['minimal surface'], lp='above'), 'laps': N('box', 1240, 340, 'LAPS', ['rotated local admin'], text='LAPS', color='#7c3aed', size=92, lp='below'),
      'fw': N('firewall', 500, 640, 'Firewall', ['least ports'], lp='left'), 'log': N('server', 1100, 640, 'Log/SIEM', ['audit events'], lp='right')},
     [L('core', 'laps', style='flow'), L('core', 'fw', mid='harden', mc='#34d399'), L('core', 'log', style='flow', mid='forward logs', mc='#fbbf24')])

print('diagrams written to', OUT)
