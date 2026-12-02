#!/usr/bin/env python3
"""Pictures for the extra Cisco CCNA and CCNP labs: lab diagrams (images/blog/<slug>.svg),
subnetting explainers and Cisco WLC screen illustrations (images/blog/cisco/*.svg).
The WLC pictures are drawn illustrations of the web screens, not screenshots.
Run from the repo root: python3 tools/make_cisco_images.py"""
import os, sys, html
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make_blog_images as mb

N, L, make = mb.N, mb.L, mb.make
OUT = os.path.join(mb.ROOT, 'images', 'blog', 'cisco')
os.makedirs(OUT, exist_ok=True)
F = "Segoe UI, Arial, Helvetica, sans-serif"
MONO = "Consolas, Menlo, monospace"
esc = lambda s: html.escape(str(s), quote=True)

def t(x, y, s, size=20, fill='#e2e8f0', weight=400, anchor='start', font=F):
    return f'<text x="{x}" y="{y}" font-family="{font}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}">{esc(s)}</text>'

def fig(name, title, sub, body, w=1600, h=900):
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" role="img" aria-label="{esc(title)}">'
           '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#071233"/><stop offset="1" stop-color="#16246a"/></linearGradient></defs>'
           f'<rect width="{w}" height="{h}" fill="url(#bg)"/><rect x="60" y="50" width="6" height="80" rx="3" fill="#22d3ee"/>'
           + t(88, 92, title, 40, '#fff', 800) + t(88, 128, sub, 22, '#94a3b8', 500) + ''.join(body) + '</svg>')
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(svg)

NET, HOST, NETB = '#22d3ee', '#fbbf24', '#0e7490'

def bits_row(x, y, label, octets, nbits, cell=40, note=''):
    """One 32-bit row; the first nbits are network bits."""
    out = [t(x, y + 28, label, 22, '#e2e8f0', 700)]
    bx = x + 230
    k = 0
    for o, val in enumerate(octets):
        b = format(val, '08b')
        for i, ch in enumerate(b):
            net = k < nbits
            cx = bx + k * cell + o * 18
            out.append(f'<rect x="{cx}" y="{y}" width="{cell-4}" height="44" rx="6" fill="{"#0b3b52" if net else "#3b2f0b"}" stroke="{NET if net else HOST}" stroke-width="2"/>')
            out.append(t(cx + (cell - 4) / 2, y + 31, ch, 22, NET if net else HOST, 700, 'middle', MONO))
            k += 1
    out.append(t(bx + 32 * cell + 3 * 18 + 24, y + 30, note, 22, '#fff', 700))
    return out

# ---------------------------------------------------------------- subnetting explainers
ip, mask = [192, 168, 10, 75], [255, 255, 255, 192]
netw = [a & b for a, b in zip(ip, mask)]
body = []
body += bits_row(80, 200, 'IP address', ip, 26, cell=30, note='192.168.10.75')
body += bits_row(80, 270, 'Subnet mask', mask, 26, cell=30, note='255.255.255.192 (/26)')
body += bits_row(80, 360, 'Network (AND)', netw, 26, cell=30, note='192.168.10.64')
body += bits_row(80, 430, 'Broadcast', [192, 168, 10, 127], 26, cell=30, note='192.168.10.127')
body.append(f'<line x1="300" y1="338" x2="1420" y2="338" stroke="#475569" stroke-width="2" stroke-dasharray="8 8"/>')
body += [f'<rect x="300" y="530" width="26" height="26" rx="5" fill="#0b3b52" stroke="{NET}" stroke-width="2"/>', t(340, 551, 'network bits (mask = 1): same for every host in the subnet', 22, NET, 600),
         f'<rect x="300" y="575" width="26" height="26" rx="5" fill="#3b2f0b" stroke="{HOST}" stroke-width="2"/>', t(340, 596, 'host bits (mask = 0): 6 bits → 2⁶ = 64 addresses, 62 usable hosts', 22, HOST, 600)]
rows = [('Network address', '192.168.10.64', 'all host bits 0'), ('First usable host', '192.168.10.65', ''), ('Last usable host', '192.168.10.126', ''),
        ('Broadcast address', '192.168.10.127', 'all host bits 1'), ('Usable hosts', '62', '2⁶ − 2')]
for i, (a, b, c) in enumerate(rows):
    y = 660 + i * 42
    body += [f'<rect x="300" y="{y-30}" width="1000" height="38" rx="8" fill="#ffffff" fill-opacity="{.06 if i % 2 == 0 else .02}"/>', t(320, y, a, 22, '#cbd5e1', 600), t(700, y, b, 22, '#fff', 800, 'start', MONO), t(1000, y, c, 20, '#94a3b8')]
fig('ccna-ipv4-binary-and', 'IP address AND subnet mask = network', '192.168.10.75 /26, worked out bit by bit', body)

# /24 split into four /26 blocks
body = [t(800, 210, '192.168.10.0 /24 (256 addresses) split into four /26 subnets (block size 64)', 24, '#e2e8f0', 700, 'middle')]
cols = ['#0891b2', '#7c3aed', '#16a34a', '#ea580c']
names = [('Subnet 1', '.0', '.1 – .62', '.63'), ('Subnet 2', '.64', '.65 – .126', '.127'), ('Subnet 3', '.128', '.129 – .190', '.191'), ('Subnet 4', '.192', '.193 – .254', '.255')]
for i, (n, net, hosts, bc) in enumerate(names):
    x = 100 + i * 352
    body += [f'<rect x="{x}" y="260" width="340" height="120" rx="14" fill="{cols[i]}"/>', t(x + 170, 312, n + '  /26', 28, '#fff', 800, 'middle'), t(x + 170, 352, 'mask 255.255.255.192', 20, '#e0f2fe', 600, 'middle')]
    for j, (a, b) in enumerate([('Network', net), ('Hosts', hosts), ('Broadcast', bc)]):
        y = 440 + j * 54
        body += [t(x + 20, y, a, 21, '#94a3b8', 600), t(x + 320, y, '192.168.10' + b if j != 1 else b, 21, '#fff', 700, 'end', MONO)]
body += [t(800, 680, 'Block size = 256 − last mask octet = 256 − 192 = 64', 26, '#fbbf24', 800, 'middle'),
         t(800, 730, 'Subnets start at multiples of 64: 0, 64, 128, 192', 24, '#e2e8f0', 600, 'middle'),
         t(800, 780, 'Borrowed 2 bits → 2² = 4 subnets, each with 2⁶ − 2 = 62 hosts', 24, '#e2e8f0', 600, 'middle')]
fig('ccna-subnet-blocks', 'Subnetting a /24 into four /26', 'The "magic number" (block size) method', body)

# VLSM plan
body = [t(800, 200, '192.168.50.0 /24 – biggest subnet first, each block starts on its own boundary', 24, '#e2e8f0', 700, 'middle')]
plan = [('Staff', 100, 25, 128, '#0891b2'), ('Accounts', 50, 26, 64, '#7c3aed'), ('Servers', 20, 27, 32, '#16a34a'), ('Free', 0, 28, 16, '#334155'),
        ('Free', 0, 29, 8, '#334155'), ('R1–R2', 2, 30, 4, '#ea580c'), ('R1–R3', 2, 30, 4, '#db2777')]
x0, scale, start = 100, 1400 / 256, 0
for name, need, pre, size, c in plan:
    w = size * scale
    x = x0 + start * scale
    body.append(f'<rect x="{x}" y="250" width="{w-3}" height="110" rx="8" fill="{c}"/>')
    if size >= 32:
        body += [t(x + w / 2, 295, name, 24, '#fff', 800, 'middle'), t(x + w / 2, 330, f'/{pre} · .{start}', 20, '#e0f2fe', 600, 'middle')]
    start += size
y = 440
body += [t(140, y, 'Need', 22, '#94a3b8', 700), t(330, y, 'Hosts', 22, '#94a3b8', 700), t(470, y, 'Prefix', 22, '#94a3b8', 700), t(600, y, 'Mask', 22, '#94a3b8', 700),
         t(860, y, 'Network', 22, '#94a3b8', 700), t(1070, y, 'Usable range', 22, '#94a3b8', 700), t(1380, y, 'Broadcast', 22, '#94a3b8', 700)]
rows = [('Staff', '100', '/25', '255.255.255.128', '.0', '.1 – .126', '.127'), ('Accounts', '50', '/26', '255.255.255.192', '.128', '.129 – .190', '.191'),
        ('Servers', '20', '/27', '255.255.255.224', '.192', '.193 – .222', '.223'), ('R1–R2 link', '2', '/30', '255.255.255.252', '.248', '.249 – .250', '.251'),
        ('R1–R3 link', '2', '/30', '255.255.255.252', '.252', '.253 – .254', '.255')]
for i, r in enumerate(rows):
    yy = 490 + i * 52
    body.append(f'<rect x="120" y="{yy-34}" width="1400" height="46" rx="8" fill="#fff" fill-opacity="{.07 if i % 2 == 0 else .03}"/>')
    for k, (xx, v) in enumerate(zip([140, 330, 470, 600, 860, 1070, 1380], r)):
        body.append(t(xx, yy, v, 21, '#fff' if k else '#e2e8f0', 700 if k == 0 else 500, 'start', MONO if k >= 3 else F))
body.append(t(800, 790, '.224 – .247 stays free for growth (a /28 and a /29)', 22, '#fbbf24', 700, 'middle'))
fig('ccna-vlsm-plan', 'VLSM: one /24, five subnets of different sizes', 'No address is wasted on the point-to-point links', body)

# ---------------------------------------------------------------- WLC web GUI illustrations
def wlc(name, menu, page, fields, marks, note=None):
    W, H = 1400, 820
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">', f'<rect width="{W}" height="{H}" rx="10" fill="#e5e7eb"/>',
         f'<rect width="{W}" height="40" rx="10" fill="#d1d5db"/><rect x="200" y="9" width="900" height="24" rx="12" fill="#fff"/>',
         t(220, 26, 'https://192.168.99.10/screens/frameset.html', 14, '#475569'),
         f'<rect y="40" width="{W}" height="56" fill="#0d274d"/>', t(24, 76, 'cisco', 24, '#fff', 800)]
    tops = ['MONITOR', 'WLANs', 'CONTROLLER', 'WIRELESS', 'SECURITY', 'MANAGEMENT', 'COMMANDS', 'HELP']
    x = 160
    for tp in tops:
        on = tp == menu
        if on:
            s.append(f'<rect x="{x-10}" y="56" width="{len(tp)*10+20}" height="30" rx="4" fill="#1d4ed8"/>')
        s.append(t(x, 76, tp, 15, '#fff', 700 if on else 500))
        x += len(tp) * 10 + 34
    s.append(f'<rect y="96" width="230" height="{H-96}" fill="#f3f4f6" stroke="#d1d5db"/>')
    s.append(t(20, 130, menu.title(), 18, '#111827', 800))
    s.append(f'<rect x="230" y="96" width="{W-230}" height="{H-96}" fill="#fff"/>')
    s.append(t(260, 140, page, 22, '#0d274d', 800))
    y = 190
    pos = {}
    for lab, val, kind in fields:
        s.append(t(470, y + 6, lab, 16, '#111827', 600, 'end'))
        if kind == 'drop':
            s.append(f'<rect x="490" y="{y-16}" width="360" height="30" rx="4" fill="#fff" stroke="#9ca3af"/><path d="M830 {y-4} l6 7 6-7z" fill="#334155"/>' + t(500, y + 5, val, 16, '#0f172a'))
        elif kind == 'check':
            s.append(f'<rect x="490" y="{y-12}" width="20" height="20" rx="3" fill="#fff" stroke="#6b7280"/>' + (f'<path d="M494 {y-2} l5 6 9-11" stroke="#1d4ed8" stroke-width="3" fill="none"/>' if val else '') + t(520, y + 5, val if isinstance(val, str) else '', 16, '#0f172a'))
        elif kind == 'tabs':
            xx = 260
            for k, tb in enumerate(val.split('|')):
                on = tb.startswith('*')
                tb = tb.strip('*')
                s.append(f'<rect x="{xx}" y="{y-18}" width="{len(tb)*10+30}" height="32" fill="{"#fff" if on else "#e5e7eb"}" stroke="#9ca3af"/>' + t(xx + 15, y + 4, tb, 15, '#111827', 700 if on else 400))
                pos[tb] = (xx, y - 18, len(tb) * 10 + 30, 32)
                xx += len(tb) * 10 + 32
        else:
            s.append(f'<rect x="490" y="{y-16}" width="360" height="30" rx="4" fill="#fff" stroke="#9ca3af"/>' + t(500, y + 5, val, 16, '#0f172a'))
        pos.setdefault(lab, (490, y - 16, 360, 30))
        y += 52
    for b, xx in (('Apply', 1180), ('< Back', 1060)):
        s.append(f'<rect x="{xx}" y="120" width="100" height="32" rx="4" fill="#f3f4f6" stroke="#6b7280"/>' + t(xx + 50, 141, b, 15, '#111827', 600, 'middle'))
    pos['Apply'] = (1180, 120, 100, 32)
    for n, key in enumerate(marks, 1):
        x0, y0, w, h = pos[key]
        s.append(f'<rect x="{x0-4}" y="{y0-4}" width="{w+8}" height="{h+8}" rx="6" fill="none" stroke="#dc2626" stroke-width="3"/>')
        cx = x0 + w + 22 if key not in ('Apply',) else x0 + w / 2
        cy = y0 + h / 2 if key != 'Apply' else y0 + h + 22
        s.append(f'<circle cx="{cx}" cy="{cy}" r="16" fill="#dc2626" stroke="#fff" stroke-width="3"/>' + t(cx, cy + 6, str(n), 16, '#fff', 800, 'middle'))
    if note:
        s.append(f'<rect x="260" y="{H-120}" width="1100" height="80" rx="10" fill="#0f172a"/>' + t(285, H - 85, note[0], 18, '#e2e8f0', 700) + t(285, H - 57, note[1], 16, '#94a3b8'))
    s.append('</svg>')
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(s))

wlc('wlc-01-interface', 'CONTROLLER', 'Interfaces > New / Edit  staff-vlan', [
    ('Interface Name', 'staff-vlan', 'text'), ('VLAN Identifier', '10', 'text'), ('IP Address', '192.168.10.5', 'text'), ('Netmask', '255.255.255.0', 'text'),
    ('Gateway', '192.168.10.1', 'text'), ('Port Number', '1', 'text'), ('Primary DHCP Server', '192.168.10.1', 'text')],
    ['VLAN Identifier', 'IP Address', 'Gateway', 'Primary DHCP Server', 'Apply'],
    ('Dynamic interface = the WLC\'s address in VLAN 10.', 'WLAN clients are put into this VLAN; DHCP requests are relayed to 192.168.10.1.'))
wlc('wlc-02-wlan-general', 'WLANs', "WLANs > Edit  'Staff'", [
    ('', '*General|Security|QoS|Policy-Mapping|Advanced', 'tabs'), ('Profile Name', 'Staff', 'text'), ('SSID', 'Staff', 'text'), ('Status', 'Enabled', 'check'),
    ('Interface/Interface Group', 'staff-vlan', 'drop'), ('Broadcast SSID', 'Enabled', 'check')],
    ['SSID', 'Status', 'Interface/Interface Group', 'Apply'])
wlc('wlc-03-wlan-security', 'WLANs', "WLANs > Edit  'Staff'", [
    ('', 'General|*Security|QoS|Policy-Mapping|Advanced', 'tabs'), ('Layer 2 Security', 'WPA+WPA2', 'drop'), ('WPA2 Policy', 'Enabled', 'check'),
    ('WPA2 Encryption', 'AES', 'check'), ('Auth Key Mgmt PSK', 'Enable', 'check'), ('PSK Format', 'ASCII', 'drop'), ('Pre-Shared Key', '••••••••••••', 'text')],
    ['Layer 2 Security', 'WPA2 Policy', 'WPA2 Encryption', 'Auth Key Mgmt PSK', 'Pre-Shared Key', 'Apply'],
    ('WPA2 + AES + PSK = "WPA2 Personal".', 'Clients connect with the pre-shared key; use 802.1X (RADIUS) for "WPA2 Enterprise".'))

# ---------------------------------------------------------------- CCNA diagrams
make('ccna-lab-ipv4-address-subnet-mask', 'CCNA Lab 1', 'IPv4 address and subnet mask', 'Network, broadcast and host range, configured and proven on real interfaces',
     {'r1': N('router', 800, 330, 'R1', ['G0/0 192.168.10.1/26', 'G0/1 192.168.10.65/26'], lp='above'),
      's1': N('switch', 470, 560, 'SW1', lp='left'), 's2': N('switch', 1130, 560, 'SW2', lp='right'),
      'p1': N('pc', 330, 760, 'PC1', ['192.168.10.10/26', 'gw .1']), 'p2': N('pc', 610, 760, 'PC2', ['192.168.10.62/26', 'gw .1']),
      'p3': N('pc', 990, 760, 'PC3', ['192.168.10.70/26', 'gw .65']), 'p4': N('pc', 1270, 760, 'PC4', ['192.168.10.126/26', 'gw .65'])},
     [L('r1', 's1', la='G0/0', mid='192.168.10.0/26', mc='#22d3ee'), L('r1', 's2', la='G0/1', mid='192.168.10.64/26', mc='#fbbf24'),
      L('s1', 'p1'), L('s1', 'p2'), L('s2', 'p3'), L('s2', 'p4')])
make('ccna-lab-subnetting-vlsm', 'CCNA Lab 2', 'Subnetting and VLSM design', 'One /24 for three LANs and two router links, without wasting addresses',
     {'r1': N('router', 800, 380, 'R1 (HQ)', ['Staff /25 · Accounts /26'], lp='above'),
      'r2': N('router', 560, 640, 'R2', ['Servers /27'], lp='left'), 'r3': N('router', 1040, 640, 'R3', ['loopback test'], lp='right'),
      'st': N('users', 330, 380, 'Staff', ['100 hosts'], lp='below'), 'ac': N('pc', 1270, 380, 'Accounts', ['50 hosts'], lp='below'),
      'sv': N('server', 300, 770, 'Servers', ['20 hosts'], lp='left')},
     [L('r1', 'r2', mid='/30 .248', mc='#fb923c'), L('r1', 'r3', mid='/30 .252', mc='#f472b6'), L('r1', 'st'), L('r1', 'ac'), L('r2', 'sv')])
make('ccna-lab-ipv6-addressing-routing', 'CCNA Lab 11', 'IPv6 addressing and static routing', 'Global unicast, link-local, EUI-64, SLAAC and IPv6 static routes',
     {'r1': N('router', 560, 420, 'R1', ['G0/0 2001:db8:acad:1::1/64', 'S0/0/0 2001:db8:acad:12::1/64'], lp='above'),
      'r2': N('router', 1040, 420, 'R2', ['G0/0 2001:db8:acad:2::1/64', 'S0/0/0 2001:db8:acad:12::2/64'], lp='above'),
      'p1': N('pc', 300, 700, 'PC1', ['SLAAC 2001:db8:acad:1::/64']), 'p2': N('pc', 1300, 700, 'PC2', ['SLAAC 2001:db8:acad:2::/64'])},
     [L('r1', 'r2', mid='2001:db8:acad:12::/64'), L('r1', 'p1', la='G0/0'), L('r2', 'p2', la='G0/0')])
make('ccna-lab-l3-switch-dhcp-relay', 'CCNA Lab 12', 'Layer 3 switch routing and DHCP relay', 'SVIs route between VLANs; ip helper-address reaches a central DHCP server',
     {'ml': N('l3switch', 800, 400, 'DSW1 (multilayer)', ['SVI 10 192.168.10.1', 'SVI 20 192.168.20.1', 'SVI 99 10.99.0.1'], lp='above'),
      'as': N('switch', 800, 640, 'ASW1', lp='right'),
      'p1': N('pc', 470, 790, 'PC Sales', ['VLAN 10 · DHCP'], lp='left'), 'p2': N('pc', 1130, 790, 'PC Accounts', ['VLAN 20 · DHCP'], lp='right'),
      'dh': N('server', 1300, 400, 'DHCP server', ['VLAN 99 · 10.99.0.10'], lp='below')},
     [L('ml', 'as', style='trunk', la='G1/0/1', mid='trunk 10,20'), L('as', 'p1', la='Fa0/1'), L('as', 'p2', la='Fa0/2'), L('ml', 'dh', la='G1/0/24')])
make('ccna-lab-hsrp-first-hop-redundancy', 'CCNA Lab 13', 'HSRP: first-hop redundancy', 'Two routers share virtual gateway 192.168.1.254',
     {'r1': N('router', 520, 420, 'R1 active', ['192.168.1.1 · priority 150'], lp='left'), 'r2': N('router', 1080, 420, 'R2 standby', ['192.168.1.2 · priority 100'], lp='right'),
      'sw': N('switch', 800, 620, 'SW1', ['virtual IP 192.168.1.254'], lp='right'), 'pc': N('users', 800, 800, 'Users', ['gateway 192.168.1.254'], lp='right'),
      'net': N('cloud', 800, 250, text='ISP')},
     [L('r1', 'sw', la='G0/1'), L('r2', 'sw', la='G0/1'), L('sw', 'pc'), L('r1', 'net', style='wan'), L('r2', 'net', style='wan')])
make('ccna-lab-cdp-lldp-ntp-syslog-snmp', 'CCNA Lab 14', 'CDP, LLDP, NTP, syslog and SNMP', 'Discover neighbors, keep correct time and send logs to a server',
     {'r1': N('router', 520, 360, 'R1 (NTP master)', ['10.0.0.1'], lp='above'), 'sw': N('switch', 1000, 360, 'SW1', ['VLAN 1 10.0.0.2'], lp='above'),
      'srv': N('server', 1000, 680, 'Syslog / SNMP', ['10.0.0.100'], lp='right'), 'ip': N('phone', 520, 680, 'IP phone', ['LLDP-MED'], lp='left')},
     [L('r1', 'sw', la='G0/1', lb='G0/1', mid='CDP + LLDP', mc='#34d399'), L('sw', 'srv', la='Fa0/10'), L('sw', 'ip', la='Fa0/5')])
make('ccna-lab-aaa-radius-device-hardening', 'CCNA Lab 15', 'AAA with RADIUS and device hardening', 'Central logins, local fallback, login protection and secure management',
     {'r1': N('router', 800, 380, 'R1', ['AAA new-model'], lp='above'), 'rad': N('server', 1220, 600, 'RADIUS server', ['10.0.0.50'], lp='right'),
      'adm': N('laptop', 380, 600, 'Admin PC', ['SSH only'], lp='left'), 'att': N('laptop', 800, 760, 'Attacker', ['brute force'], lp='below', subc='#f87171')},
     [L('r1', 'rad', mid='RADIUS 1812/1813', mc='#c4b5fd'), L('adm', 'r1', mid='SSH v2', mc='#34d399'), L('att', 'r1', style='flow', mid='blocked', mc='#f87171')])
make('ccna-lab-wlc-wpa2-wlan', 'CCNA Lab 16', 'Wireless LAN Controller: WPA2 WLAN', 'Dynamic interface, WLAN, WPA2-PSK and lightweight APs',
     {'wlc': N('box', 800, 320, 'WLC 2504', ['mgmt 192.168.99.10'], text='WLC', color='#0d274d', size=96, fs=24, lp='above'),
      'sw': N('l3switch', 800, 560, 'Core switch', ['DHCP · VLAN 10, 99'], lp='right'),
      'ap1': N('box', 480, 760, 'LAP1', ['CAPWAP'], text='AP', color='#0891b2', size=72, fs=22), 'ap2': N('box', 1120, 760, 'LAP2', ['CAPWAP'], text='AP', color='#0891b2', size=72, fs=22),
      'cl': N('laptop', 1380, 560, 'Client', ['SSID Staff · WPA2'], lp='below')},
     [L('wlc', 'sw', style='trunk', mid='trunk 10,99'), L('sw', 'ap1'), L('sw', 'ap2'), L('ap2', 'cl', style='flow')])

# ---------------------------------------------------------------- CCNP diagrams
make('ccnp-lab-eigrp-named-mode', 'CCNP Lab 3', 'EIGRP named mode', 'Successor, feasible successor, variance, summarisation and stub routing',
     {'r1': N('router', 420, 520, 'R1', ['AS 100'], lp='left'), 'r2': N('router', 800, 330, 'R2', ['fast path'], lp='above'),
      'r3': N('router', 800, 720, 'R3', ['backup path'], lp='below'), 'r4': N('router', 1180, 520, 'R4 (stub)', ['10.4.0.0/22 LANs'], lp='right')},
     [L('r1', 'r2', mid='1 Gbps'), L('r2', 'r4', mid='1 Gbps'), L('r1', 'r3', mid='100 Mbps', mc='#fb923c'), L('r3', 'r4', mid='1 Gbps')])
make('ccnp-lab-ospfv3-address-families', 'CCNP Lab 4', 'OSPFv3 with address families', 'One OSPFv3 process routes both IPv4 and IPv6',
     {'r1': N('router', 380, 470, 'R1', ['area 0'], lp='above'), 'r2': N('router', 800, 470, 'R2 (ABR)', ['area 0 / 1'], lp='above'),
      'r3': N('router', 1220, 470, 'R3', ['area 1'], lp='above'),
      'p1': N('pc', 380, 720, 'LAN 1', ['10.1.1.0/24', '2001:db8:1::/64']), 'p3': N('pc', 1220, 720, 'LAN 3', ['10.3.3.0/24', '2001:db8:3::/64'])},
     [L('r1', 'r2', mid='area 0'), L('r2', 'r3', mid='area 1'), L('r1', 'p1'), L('r3', 'p3')])
make('ccnp-lab-ibgp-path-selection', 'CCNP Lab 5', 'iBGP and BGP path selection', 'Weight, local preference, AS-path prepend and MED with two ISPs',
     {'ce1': N('router', 560, 580, 'CE1', ['AS 65001'], lp='left'), 'ce2': N('router', 1040, 580, 'CE2', ['AS 65001'], lp='right'),
      'i1': N('router', 560, 330, 'ISP-A', ['AS 64500'], lp='left'), 'i2': N('router', 1040, 330, 'ISP-B', ['AS 64600'], lp='right'),
      'lan': N('users', 800, 790, 'Company', ['198.51.100.0/24'], lp='right')},
     [L('ce1', 'i1', style='wan', mid='eBGP · primary', mc='#34d399'), L('ce2', 'i2', style='wan', mid='eBGP · backup', mc='#fb923c'),
      L('ce1', 'ce2', mid='iBGP'), L('i1', 'i2', style='wan'), L('ce1', 'lan'), L('ce2', 'lan')])
make('ccnp-lab-route-redistribution', 'CCNP Lab 6', 'Redistribution between OSPF and EIGRP', 'Metrics, route-maps, tags and loop prevention at two boundary routers',
     {'r1': N('router', 380, 470, 'R1', ['OSPF only'], lp='left'), 'r2': N('router', 800, 270, 'R2 (redistributes)', [], lp='above'),
      'r3': N('router', 800, 670, 'R3 (redistributes)', [], lp='below'), 'r4': N('router', 1220, 470, 'R4', ['EIGRP only'], lp='right')},
     [L('r1', 'r2', mid='OSPF'), L('r1', 'r3', mid='OSPF'), L('r2', 'r4', mid='EIGRP', mc='#34d399'), L('r3', 'r4', mid='EIGRP', mc='#34d399')],
     [dict(box=(120, 200, 560, 560), label='OSPF area 0', color='#22d3ee'), dict(box=(920, 200, 560, 560), label='EIGRP AS 100', color='#34d399')])
make('ccnp-lab-ip-sla-tracking-pbr', 'CCNP Lab 7', 'IP SLA, object tracking and PBR', 'Detect a dead ISP, move the default route and the HSRP role, steer one VLAN',
     {'r1': N('router', 700, 460, 'R1 (edge)', ['HSRP active · track 1'], lp='below'),
      'i1': N('cloud', 1200, 260, text='ISP-1'), 'i2': N('cloud', 1200, 660, text='ISP-2'),
      'lan': N('users', 260, 460, 'LAN', ['VLAN 10 · VLAN 20'], lp='below')},
     [L('r1', 'i1', style='wan', la='G0/1', mid='IP SLA ping 8.8.8.8', mc='#fbbf24'), L('r1', 'i2', style='wan', la='G0/2', mid='backup / VLAN 20 via PBR', mc='#c4b5fd'), L('lan', 'r1')])
make('ccnp-lab-vrf-lite', 'CCNP Lab 8', 'VRF-Lite', 'Two customers with overlapping addresses on the same routers',
     {'r1': N('router', 600, 470, 'PE1', ['VRF RED · VRF BLUE'], lp='above'), 'r2': N('router', 1000, 470, 'PE2', ['VRF RED · VRF BLUE'], lp='above'),
      'a1': N('pc', 260, 300, 'RED site A', ['10.1.1.0/24'], subc='#f87171'), 'b1': N('pc', 260, 680, 'BLUE site A', ['10.1.1.0/24'], subc='#60a5fa'),
      'a2': N('pc', 1340, 300, 'RED site B', ['10.2.2.0/24'], subc='#f87171'), 'b2': N('pc', 1340, 680, 'BLUE site B', ['10.2.2.0/24'], subc='#60a5fa')},
     [L('r1', 'r2', style='trunk', mid='dot1q .100 RED · .200 BLUE'), L('a1', 'r1'), L('b1', 'r1'), L('r2', 'a2'), L('r2', 'b2')])
make('ccnp-lab-gre-over-ipsec-vti', 'CCNP Lab 9', 'GRE over IPsec (tunnel protection)', 'Encrypted site-to-site tunnel that also carries OSPF',
     {'hq': N('router', 380, 480, 'HQ', ['WAN 203.0.113.2', 'LAN 10.10.0.0/24'], lp='below'), 'br': N('router', 1220, 480, 'Branch', ['WAN 198.51.100.2', 'LAN 10.20.0.0/24'], lp='below'),
      'net': N('cloud', 800, 300, text='Internet')},
     [L('hq', 'net', style='wan'), L('br', 'net', style='wan'), L('hq', 'br', style='flow', mid='Tunnel0 172.16.0.0/30 · IPsec · OSPF', mc='#c4b5fd', tm=.5)])
make('ccnp-lab-netconf-restconf-automation', 'CCNP Lab 10', 'NETCONF and RESTCONF automation', 'Read and change IOS XE configuration with YANG models, curl and Python',
     {'pc': N('laptop', 380, 480, 'Automation PC', ['curl · Python ncclient'], lp='below'),
      'r1': N('router', 1200, 480, 'CSR1 (IOS XE)', ['192.168.56.101', 'NETCONF 830 · RESTCONF 443'], lp='below')},
     [L('pc', 'r1', mid='HTTPS / SSH · YANG · JSON / XML', mc='#34d399')])

# ---- CCNA labs 17-26 ----
make('ccna-lab-port-security', 'CCNA Lab 17', 'Switchport port security', 'Sticky MAC, violation modes and protecting access ports',
     {'sw': N('switch', 800, 360, 'SW1', ['Fa0/1-0/3 access VLAN 10'], lp='above'),
      'p1': N('pc', 470, 640, 'PC1', ['allowed MAC']), 'p2': N('pc', 800, 640, 'PC2', ['allowed MAC']),
      'att': N('laptop', 1130, 640, 'Rogue hub/PC', ['extra MACs'], lp='right', subc='#f87171')},
     [L('sw', 'p1', la='Fa0/1', mid='sticky', mc='#34d399'), L('sw', 'p2', la='Fa0/2', mid='sticky', mc='#34d399'),
      L('sw', 'att', la='Fa0/3', style='flow', mid='err-disable', mc='#f87171')])
make('ccna-lab-l2-security-dhcp-snooping', 'CCNA Lab 18', 'Layer 2 security: DHCP snooping, DAI, BPDU guard', 'Trust the right ports, block rogue servers and spoofing',
     {'sw': N('switch', 800, 360, 'SW1', ['snooping + DAI'], lp='above'),
      'dh': N('server', 470, 600, 'DHCP server', ['trusted G0/1'], lp='left'),
      'pc': N('pc', 800, 640, 'PC', ['untrusted port']),
      'rog': N('laptop', 1130, 600, 'Rogue DHCP', ['blocked'], lp='right', subc='#f87171')},
     [L('sw', 'dh', la='G0/1', mid='trusted', mc='#34d399'), L('sw', 'pc', la='Fa0/2', mid='untrusted', mc='#fbbf24'),
      L('sw', 'rog', la='Fa0/3', style='flow', mid='dropped', mc='#f87171')])
make('ccna-lab-stp-deep-dive', 'CCNA Lab 19', 'Spanning Tree deep dive (RSTP)', 'Root bridge election, port roles, PortFast and load balancing',
     {'c': N('switch', 800, 300, 'SW1 (root)', ['priority 24576'], lp='above'),
      'd1': N('switch', 520, 620, 'SW2', ['root/desig ports'], lp='left'), 'd2': N('switch', 1080, 620, 'SW3', ['alt port blocks'], lp='right'),
      'pc': N('pc', 800, 800, 'PC', ['PortFast + BPDU guard'])},
     [L('c', 'd1', mid='root path', mc='#34d399'), L('c', 'd2', mid='root path', mc='#34d399'),
      L('d1', 'd2', style='flow', mid='blocked (alt)', mc='#f87171'), L('d1', 'pc', la='Fa0/5')])
make('ccna-lab-ospf-tuning', 'CCNA Lab 20', 'OSPF tuning', 'DR/BDR, cost, passive interfaces, default-route injection and MD5 auth',
     {'r1': N('router', 520, 400, 'R1 (DR)', ['priority 255'], lp='left'), 'r2': N('router', 1080, 400, 'R2 (BDR)', ['priority 100'], lp='right'),
      'r3': N('router', 800, 620, 'R3', ['reference-bw 10000'], lp='below'),
      'net': N('cloud', 800, 240, text='Internet'), 'lan': N('users', 800, 800, 'Users', ['passive G0/0'])},
     [L('r1', 'r2', mid='area 0 · MD5', mc='#c4b5fd'), L('r1', 'r3'), L('r2', 'r3'),
      L('r1', 'net', style='wan', mid='default-information originate', mc='#fbbf24'), L('r3', 'lan')])
make('ccna-lab-dhcp-dns-services', 'CCNA Lab 21', 'DHCP and DNS services on IOS', 'IOS DHCP pools, relay (ip helper-address) and DNS',
     {'r1': N('router', 800, 360, 'R1 (DHCP + DNS)', ['pool LAN10'], lp='above'),
      'sw': N('switch', 800, 580, 'SW1', lp='right'),
      'p1': N('pc', 520, 780, 'PC1', ['DHCP client']), 'p2': N('pc', 1080, 780, 'PC2', ['DHCP client']),
      'srv': N('server', 1250, 360, 'DNS/DHCP central', ['10.0.0.10'], lp='right')},
     [L('r1', 'sw', la='G0/0', mid='ip helper-address', mc='#fbbf24'), L('sw', 'p1'), L('sw', 'p2'), L('r1', 'srv', la='G0/1')])
make('ccna-lab-qos-fundamentals', 'CCNA Lab 22', 'QoS fundamentals', 'Classification, DSCP marking, queuing, policing and shaping',
     {'r1': N('router', 800, 360, 'R1 (edge)', ['MQC policy'], lp='above'),
      'voip': N('phone', 470, 620, 'Voice', ['EF / DSCP 46'], lp='left'), 'data': N('pc', 800, 640, 'Data', ['default']),
      'net': N('cloud', 1180, 620, text='WAN')},
     [L('voip', 'r1', mid='priority queue', mc='#34d399'), L('data', 'r1', mid='bulk', mc='#60a5fa'),
      L('r1', 'net', style='wan', la='G0/1', mid='shape + mark', mc='#fbbf24')])
make('ccna-lab-network-automation', 'CCNA Lab 23', 'Network automation and programmability', 'JSON, REST APIs, Ansible/Puppet/Chef and controller-based SDN',
     {'pc': N('laptop', 420, 480, 'Automation PC', ['Python · Ansible · curl'], lp='below'),
      'ctl': N('box', 920, 320, 'SDN Controller', ['Cisco DNA Center'], text='SDN', color='#0d274d', size=96, fs=22, lp='above'),
      'r1': N('router', 1200, 620, 'R1', ['REST / NETCONF'], lp='right'), 'sw': N('switch', 760, 700, 'SW1', lp='below')},
     [L('pc', 'ctl', mid='REST API · JSON', mc='#34d399'), L('ctl', 'r1', style='flow', mid='push config', mc='#c4b5fd'), L('ctl', 'sw', style='flow', mc='#c4b5fd')])
make('ccna-lab-ios-device-management', 'CCNA Lab 24', 'IOS device management', 'IOS image backup/upgrade, config backup/restore and password recovery',
     {'r1': N('router', 800, 380, 'R1', ['flash: IOS image'], lp='above'),
      'tftp': N('server', 1200, 600, 'TFTP server', ['10.0.0.100'], lp='right'),
      'adm': N('laptop', 420, 600, 'Admin PC', ['console + SSH'], lp='left')},
     [L('r1', 'tftp', mid='copy run tftp / copy tftp flash', mc='#fbbf24'), L('adm', 'r1', mid='console recovery', mc='#34d399')])
make('ccna-lab-troubleshooting-methodology', 'CCNA Lab 25', 'Network troubleshooting methodology', 'Ping, traceroute, show/debug and an OSI-layer approach',
     {'pc': N('pc', 420, 500, 'PC1', ['192.168.10.10']), 's1': N('switch', 760, 420, 'SW1', lp='above'),
      'r1': N('router', 1060, 420, 'R1', lp='above'), 'srv': N('server', 1320, 500, 'Server', ['no reply?'], lp='right', subc='#f87171')},
     [L('pc', 's1', la='Fa0/1'), L('s1', 'r1', la='G0/1', style='trunk'), L('r1', 'srv', style='flow', mid='where does it break?', mc='#fbbf24')])
make('ccna-lab-capstone-review', 'CCNA Lab 26', 'CCNA capstone review', 'Build it all: VLANs, trunk, inter-VLAN, OSPF, DHCP, NAT and ACLs',
     {'r1': N('router', 800, 320, 'R1 (edge)', ['OSPF · NAT · ACL'], lp='right'),
      'ml': N('l3switch', 800, 500, 'DSW1', ['SVI 10/20/99 · DHCP'], lp='right'),
      'a1': N('switch', 540, 680, 'ASW1', lp='left'), 'a2': N('switch', 1060, 680, 'ASW2', lp='right'),
      'p1': N('pc', 440, 820, 'Sales', ['VLAN 10']), 'p2': N('pc', 1160, 820, 'Accounts', ['VLAN 20']),
      'net': N('cloud', 800, 140, text='Internet')},
     [L('r1', 'net', style='wan', mid='NAT/PAT', mc='#fbbf24', tm=0.4), L('r1', 'ml', style='trunk'), L('ml', 'a1', style='trunk'), L('ml', 'a2', style='trunk'), L('a1', 'p1'), L('a2', 'p2')])


# ---- CCNP labs 11-28 ----
make('ccnp-lab-vlan-trunk-etherchannel', 'CCNP Lab 11', 'VLAN trunking and EtherChannel', 'DTP/VTP, LACP and Layer 3 EtherChannel between switches',
     {'d1': N('l3switch', 560, 420, 'DSW1', ['LACP · L3 port-channel'], lp='left'), 'd2': N('l3switch', 1040, 420, 'DSW2', ['LACP'], lp='right'),
      'a1': N('switch', 560, 680, 'ASW1', lp='left'), 'a2': N('switch', 1040, 680, 'ASW2', lp='right')},
     [L('d1', 'd2', style='bundle', mid='Po1 · L3 LACP', mc='#34d399'), L('d1', 'a1', style='bundle', mid='Po2'), L('d2', 'a2', style='bundle', mid='Po3'), L('a1', 'a2', style='trunk', mid='802.1Q')])
make('ccnp-lab-stp-advanced', 'CCNP Lab 12', 'Advanced STP: RPVST+, MST and guards', 'Root/loop guard, BPDU guard/filter and UDLD',
     {'c': N('switch', 800, 300, 'Root (MST0)', ['priority 0'], lp='above'),
      'd1': N('switch', 540, 600, 'SW2', ['root guard'], lp='left'), 'd2': N('switch', 1060, 600, 'SW3', ['loop guard'], lp='right'),
      'ed': N('switch', 800, 760, 'Edge', ['BPDU guard'], lp='below')},
     [L('c', 'd1', mid='MST region', mc='#c4b5fd'), L('c', 'd2', mid='MST region', mc='#c4b5fd'), L('d1', 'd2', style='flow', mid='UDLD', mc='#fbbf24'), L('d1', 'ed')])
make('ccnp-lab-fhrp-hsrp-vrrp-glbp', 'CCNP Lab 13', 'FHRP: HSRP, VRRP and GLBP', 'Gateway redundancy, tracking and load sharing',
     {'r1': N('router', 540, 420, 'R1 active', ['priority 150 · track'], lp='left'), 'r2': N('router', 1060, 420, 'R2 standby', ['priority 100'], lp='right'),
      'sw': N('switch', 800, 620, 'SW1', ['VIP 10.1.1.254'], lp='right'), 'u': N('users', 800, 800, 'Users', ['gw .254']),
      'net': N('cloud', 800, 240, text='WAN')},
     [L('r1', 'sw'), L('r2', 'sw'), L('sw', 'u'), L('r1', 'net', style='wan'), L('r2', 'net', style='wan')])
make('ccnp-lab-wireless-wlc-encor', 'CCNP Lab 14', 'Enterprise wireless (WLC and CAPWAP)', 'AP modes, CAPWAP, roaming and WLAN security',
     {'wlc': N('box', 800, 300, 'WLC', ['mgmt · WLANs'], text='WLC', color='#0d274d', size=96, fs=24, lp='above'),
      'sw': N('l3switch', 800, 540, 'Core', ['VLAN 10/60/99'], lp='right'),
      'ap1': N('box', 520, 740, 'AP1', ['local mode'], text='AP', color='#0891b2', size=70, fs=20), 'ap2': N('box', 1080, 740, 'AP2', ['FlexConnect'], text='AP', color='#0891b2', size=70, fs=20),
      'cl': N('laptop', 800, 820, 'Client', ['WPA2/3-Enterprise'])},
     [L('wlc', 'sw', mid='CAPWAP', mc='#34d399'), L('sw', 'ap1', mid='CAPWAP'), L('sw', 'ap2', mid='CAPWAP'), L('ap1', 'cl', style='flow', mc='#60a5fa')])
make('ccnp-lab-overlay-vxlan-sdaccess-sdwan', 'CCNP Lab 15', 'Overlay and WAN architecture', 'VXLAN fabric, SD-Access and SD-WAN overview',
     {'f1': N('l3switch', 540, 460, 'Fabric Edge 1', ['VTEP'], lp='left'), 'f2': N('l3switch', 1060, 460, 'Fabric Edge 2', ['VTEP'], lp='right'),
      'core': N('cloud', 800, 280, text='Underlay / Transport'),
      'ctl': N('box', 800, 680, 'Controller', ['DNA-C / vManage'], text='CTRL', color='#0d274d', size=90, fs=20, lp='below')},
     [L('f1', 'core', style='wan'), L('f2', 'core', style='wan'), L('f1', 'f2', style='flow', mid='VXLAN overlay', mc='#c4b5fd'), L('ctl', 'f1', style='flow', mc='#34d399'), L('ctl', 'f2', style='flow', mc='#34d399')])
make('ccnp-lab-network-assurance', 'CCNP Lab 16', 'Network assurance and monitoring', 'NetFlow, SPAN/ERSPAN, IP SLA, SNMP and syslog',
     {'r1': N('router', 540, 440, 'R1', ['Flexible NetFlow · IP SLA'], lp='left'), 'sw': N('switch', 1000, 440, 'SW1', ['SPAN source'], lp='above'),
      'col': N('server', 1000, 720, 'Collector', ['NetFlow · SNMP · Syslog'], lp='right'), 'an': N('laptop', 540, 720, 'Analyzer', ['SPAN dest'], lp='left')},
     [L('r1', 'sw', mid='flow export', mc='#fbbf24'), L('sw', 'col', la='G0/24'), L('sw', 'an', style='flow', mid='SPAN', mc='#34d399'), L('r1', 'col', style='flow', mid='SNMP/Syslog', mc='#60a5fa')])
make('ccnp-lab-qos-encor', 'CCNP Lab 17', 'Enterprise QoS', 'Classification, marking, policing, shaping and queuing',
     {'r1': N('router', 800, 360, 'R1 (WAN edge)', ['MQC · LLQ'], lp='above'),
      'v': N('phone', 500, 620, 'Voice', ['EF'], lp='left'), 'd': N('pc', 800, 640, 'Data', ['AF/BE']), 'vid': N('pc', 1100, 620, 'Video', ['AF41'], lp='right'),
      'net': N('cloud', 800, 180, text='WAN')},
     [L('v', 'r1', mid='priority', mc='#34d399'), L('d', 'r1'), L('vid', 'r1', mid='AF41', mc='#60a5fa'), L('r1', 'net', style='wan', mid='shape + mark', mc='#fbbf24')])
make('ccnp-lab-security-copp-dot1x', 'CCNP Lab 18', 'Device and control-plane security', 'CoPP, AAA/TACACS+, 802.1X and hardening',
     {'r1': N('router', 800, 380, 'R1', ['CoPP · AAA'], lp='above'), 'tac': N('server', 1220, 600, 'TACACS+/RADIUS', ['ISE'], lp='right'),
      'sw': N('switch', 560, 600, 'SW1', ['802.1X'], lp='left'), 'cl': N('laptop', 560, 800, 'Supplicant', ['dot1x'])},
     [L('r1', 'tac', mid='AAA', mc='#c4b5fd'), L('sw', 'r1'), L('sw', 'cl', style='flow', mid='802.1X', mc='#34d399'), L('sw', 'tac', mid='RADIUS', mc='#c4b5fd')])
make('ccnp-lab-automation-eem-python', 'CCNP Lab 19', 'On-box automation: EEM and Python', 'EEM applets, Guest Shell, Ansible and model-driven config',
     {'pc': N('laptop', 440, 480, 'Automation PC', ['Ansible · REST'], lp='below'), 'r1': N('router', 1100, 460, 'R1 (IOS XE)', ['EEM · Guest Shell'], lp='above'),
      'sw': N('switch', 760, 720, 'SW1', lp='below')},
     [L('pc', 'r1', mid='playbook / RESTCONF', mc='#34d399'), L('r1', 'sw', style='flow', mid='EEM action', mc='#fbbf24')])
make('ccnp-lab-eigrp-advanced-troubleshooting', 'CCNP Lab 20', 'Advanced EIGRP and troubleshooting', 'Stub, SIA, summarization, load balancing and authentication',
     {'r1': N('router', 540, 440, 'R1 (hub)', ['summary · auth'], lp='left'), 'r2': N('router', 1060, 320, 'R2', ['variance'], lp='above'),
      'r3': N('router', 1060, 580, 'R3 (stub)', ['eigrp stub'], lp='right'), 'lan': N('users', 540, 700, 'LAN', [], lp='below')},
     [L('r1', 'r2', mid='EIGRP AS 100', mc='#34d399'), L('r1', 'r3', mid='stub', mc='#fbbf24'), L('r2', 'r3'), L('r1', 'lan')])
make('ccnp-lab-ospf-areas-lsa', 'CCNP Lab 21', 'OSPF areas, LSA types and filtering', 'Stub, NSSA, totally stubby, virtual links and LSA filtering',
     {'b': N('router', 800, 300, 'Backbone (area 0)', [], lp='above'), 'abr': N('router', 800, 500, 'ABR', ['area filter'], lp='right'),
      's1': N('router', 540, 720, 'Area 1 (stub)', [], lp='left'), 's2': N('router', 1060, 720, 'Area 2 (NSSA)', ['type-7'], lp='right')},
     [L('b', 'abr', mid='area 0', mc='#c4b5fd'), L('abr', 's1', mid='stub', mc='#34d399'), L('abr', 's2', mid='NSSA', mc='#fbbf24')])
make('ccnp-lab-bgp-communities-rr', 'CCNP Lab 22', 'BGP communities and route reflectors', 'Path control with communities, RR and local preference',
     {'rr': N('router', 800, 300, 'Route Reflector', ['cluster'], lp='above'),
      'c1': N('router', 540, 540, 'Client 1', [], lp='left'), 'c2': N('router', 1060, 540, 'Client 2', [], lp='right'),
      'e': N('router', 800, 720, 'Edge', ['set community'], lp='below'), 'net': N('cloud', 1240, 720, text='Internet')},
     [L('rr', 'c1', mid='iBGP RR', mc='#c4b5fd'), L('rr', 'c2', mid='iBGP RR', mc='#c4b5fd'), L('e', 'rr', mid='community', mc='#fbbf24'), L('e', 'net', style='wan')])
make('ccnp-lab-redistribution-filtering', 'CCNP Lab 23', 'Redistribution and route filtering', 'Prefix-lists, distribute-lists, route-maps and AD',
     {'r1': N('router', 540, 460, 'R1 (OSPF)', [], lp='left'), 'r2': N('router', 800, 300, 'ASBR', ['route-map · prefix-list'], lp='above'),
      'r3': N('router', 1060, 460, 'R3 (EIGRP)', [], lp='right'), 'lan': N('users', 800, 680, 'Networks', [], lp='below')},
     [L('r1', 'r2', mid='OSPF', mc='#22d3ee'), L('r2', 'r3', mid='EIGRP', mc='#34d399'), L('r2', 'lan', style='flow', mid='filter', mc='#f87171')])
make('ccnp-lab-mpls-l3vpn', 'CCNP Lab 24', 'MPLS and L3VPN fundamentals', 'LDP label switching, MP-BGP VPNv4 and PE-CE routing',
     {'ce1': N('router', 400, 480, 'CE1', ['Customer A'], lp='below'), 'pe1': N('router', 720, 480, 'PE1', ['VRF A'], lp='above'),
      'p': N('router', 940, 320, 'P', ['LDP'], lp='above'), 'pe2': N('router', 1160, 480, 'PE2', ['VRF A'], lp='above'), 'ce2': N('router', 1460, 480, 'CE2', ['Customer A'], lp='below')},
     [L('ce1', 'pe1'), L('pe1', 'p', style='trunk', mid='LDP', mc='#fbbf24'), L('p', 'pe2', style='trunk', mid='LDP', mc='#fbbf24'), L('pe2', 'ce2'), L('pe1', 'pe2', style='flow', mid='MP-BGP VPNv4', mc='#c4b5fd', tm=.5)])
make('ccnp-lab-dmvpn', 'CCNP Lab 25', 'DMVPN (hub-and-spoke)', 'mGRE, NHRP, IPsec and spoke-to-spoke tunnels',
     {'hub': N('router', 800, 300, 'Hub', ['NHRP server · mGRE'], lp='above'), 'net': N('cloud', 800, 480, text='Internet'),
      's1': N('router', 520, 700, 'Spoke 1', ['NHRP client'], lp='left'), 's2': N('router', 1080, 700, 'Spoke 2', ['NHRP client'], lp='right')},
     [L('hub', 'net', style='wan'), L('s1', 'net', style='wan'), L('s2', 'net', style='wan'),
      L('hub', 's1', style='flow', mid='tunnel', mc='#c4b5fd'), L('hub', 's2', style='flow', mid='tunnel', mc='#c4b5fd'), L('s1', 's2', style='flow', mid='on-demand spoke-spoke', mc='#34d399', tm=.5)])
make('ccnp-lab-ipv6-routing', 'CCNP Lab 26', 'IPv6 routing: OSPFv3 and EIGRP for IPv6', 'Dual-stack, static, OSPFv3, EIGRPv6 and IPv6 ACLs',
     {'r1': N('router', 540, 440, 'R1', ['2001:db8:1::/64'], lp='left'), 'r2': N('router', 800, 300, 'R2', [], lp='above'),
      'r3': N('router', 1060, 440, 'R3', ['2001:db8:3::/64'], lp='right'), 'lan': N('users', 800, 680, 'Dual-stack LAN', [], lp='below')},
     [L('r1', 'r2', mid='OSPFv3', mc='#22d3ee'), L('r2', 'r3', mid='EIGRPv6', mc='#34d399'), L('r1', 'r3', style='flow', mid='IPv6 static', mc='#fbbf24'), L('r2', 'lan')])
make('ccnp-lab-infrastructure-services', 'CCNP Lab 27', 'Infrastructure services and troubleshooting', 'DHCP, NTP, SLA tracking and PBR in the enterprise',
     {'r1': N('router', 800, 360, 'R1 (edge)', ['DHCP · NTP · IP SLA'], lp='above'),
      'i1': N('cloud', 1200, 260, text='ISP-1'), 'i2': N('cloud', 1200, 660, text='ISP-2'),
      'lan': N('users', 400, 500, 'LAN', ['PBR by VLAN'], lp='below')},
     [L('r1', 'i1', style='wan', mid='IP SLA track', mc='#fbbf24'), L('r1', 'i2', style='wan', mid='backup', mc='#c4b5fd'), L('lan', 'r1')])
make('ccnp-lab-troubleshooting-capstone', 'CCNP Lab 28', 'ENARSI/ENCOR troubleshooting capstone', 'Diagnose routing, redistribution, path control and services end to end',
     {'r1': N('router', 500, 440, 'R1 (OSPF)', [], lp='left'), 'r2': N('router', 800, 300, 'R2 (redistribute)', [], lp='above'),
      'r3': N('router', 1100, 440, 'R3 (BGP/EIGRP)', [], lp='right'), 'lan': N('users', 500, 700, 'Users', ['no reach?'], lp='below', subc='#f87171'), 'net': N('cloud', 1100, 680, text='Internet')},
     [L('r1', 'r2', mid='OSPF', mc='#22d3ee'), L('r2', 'r3', mid='redistribute', mc='#fbbf24'), L('r1', 'lan'), L('r3', 'net', style='wan', mid='where does it break?', mc='#f87171')])

print('cisco pictures written')
