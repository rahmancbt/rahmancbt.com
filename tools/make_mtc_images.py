#!/usr/bin/env python3
"""Pictures for the MikroTik MTCNA and MTCRE lab series.
- Lab diagrams (images/blog/<slug>.svg) via make_blog_images.make()
- Winbox step pictures (images/blog/winbox/<name>.svg). These are drawn
  illustrations of the Winbox screens, not screenshots; red numbers show the
  order of the clicks.
Run from the repo root: python3 tools/make_mtc_images.py"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make_blog_images as mb
import make_winbox_images as wb
from make_winbox_images import t, frame, window, dialog, mark, box, OUT

N, L, make = mb.N, mb.L, mb.make

MENU = ['Quick Set', 'CAPsMAN', 'Interfaces', 'WiFi', 'WireGuard', 'Bridge', 'PPP', 'Switch', 'Mesh',
        'IP', 'IPv6', 'MPLS', 'Routing', 'System', 'Queues', 'Files', 'Log', 'RADIUS', 'Tools', 'New Terminal']
SUB = {'IP': ['ARP', 'Addresses', 'DHCP Client', 'DHCP Server', 'DNS', 'Firewall', 'IPsec', 'Neighbors', 'Pool', 'Routes', 'Services', 'SNMP'],
       'Routing': ['BFD', 'BGP', 'Filters', 'OSPF', 'RIP', 'Router ID', 'Rules', 'Tables'],
       'System': ['Clock', 'Identity', 'Logging', 'NTP Client', 'Packages', 'Reset Configuration', 'Resources', 'RouterBOARD', 'Scripts', 'Users'],
       'Tools': ['Bandwidth Test', 'Email', 'Graphing', 'MAC Server', 'Netwatch', 'Ping', 'Profile', 'Torch', 'Traceroute']}
MY = {m: 86 + i * 26 for i, m in enumerate(MENU)}


def nav(active, sub=None):
    """Left menu with the active item (and its pop-up). Returns svg parts and the click marks."""
    out, marks = [], []
    for m in MENU:
        y = MY[m]
        on = m == active
        if on:
            out.append(f'<rect x="28" y="{y-15}" width="156" height="22" fill="#cfe3ff"/>')
        out.append(f'<rect x="36" y="{y-11}" width="13" height="13" rx="2" fill="{"#2563eb" if on else "#94a3b8"}"/>')
        out.append(t(58, y, m, 13, '#0f172a', 700 if on else 400))
        if m in SUB:
            out.append(f'<path d="M172 {y-9} l5 4 -5 4z" fill="#475569"/>')
    y = MY[active]
    marks.append(box(30, y - 16, 150, 22) + mark(1, 13, y - 5))
    if sub:
        items = SUB[active]
        h = len(items) * 24 + 8
        y0 = min(y - 15, 712 - h)
        out.append(f'<g filter="url(#ds)"><rect x="186" y="{y0}" width="140" height="{h}" fill="#fff" stroke="#9ca3af"/></g>')
        for k, it in enumerate(items):
            yy = y0 + 22 + k * 24
            if it == sub:
                out.append(f'<rect x="188" y="{yy-16}" width="136" height="22" fill="#2563eb"/>')
                marks.append(box(188, yy - 16, 136, 22) + mark(2, 342, yy - 5))
            out.append(t(200, yy, it, 13, '#fff' if it == sub else '#0f172a', 700 if it == sub else 400))
    return out, marks


def tab_pos(x, tabs, name):
    tx = x + 6
    for tb in tabs:
        tw = len(tb) * 7.4 + 18
        if tb == name:
            return tx, tw
        tx += tw + 2
    return tx, 60


def note_box(x, y, title, lines, w=640):
    h = 50 + len(lines) * 24
    out = [f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="#0f172a"/></g>', t(x + 24, y + 34, title, 15, '#e2e8f0', 700)]
    for k, ln in enumerate(lines):
        out.append(t(x + 24, y + 62 + k * 24, ln, 14, '#94a3b8'))
    return out


def shot(name, router, menu, sub=None, win=None, dlg=None, hl=(), row=None, note=None, plus=True, btn=None, extra=(), nonav=False):
    """One Winbox picture.
    menu/sub: left menu path.  win: list window dict.  dlg: dialog dict.
    hl: dialog field labels to mark.  row: index of a list row to mark.
    note: (title, [lines]) dark explanation box.  btn: (label, x, y, w) extra toolbar button to draw and mark."""
    body, marks = nav(menu, sub)
    if nonav:
        marks = []
    n = len(marks)
    wx, wy = (350, 84)
    if win:
        tabs = win.get('tabs', ())
        ww, wh = win.get('w', 820), win.get('h', 270)
        w, cy = window(wx, wy, ww, wh, win['title'], tabs, win.get('tab'), win.get('cols', ()), win.get('rows', ()),
                       win.get('count'), win.get('toolbar', True))
        body += w
        if tabs and win.get('tab') and win.get('tab') != tabs[0]:
            n += 1
            tx, tw = tab_pos(wx, tabs, win['tab'])
            marks.append(box(tx, wy + 30, tw, 24) + mark(n, tx + tw / 2, wy + 13))
        if btn:
            label, bw = btn
            bx = wx + 166
            by = wy + 26 + (30 if tabs else 0) + 4
            body.append(f'<rect x="{bx}" y="{by}" width="{bw}" height="22" rx="3" fill="#fff" stroke="#9ca3af"/>' + t(bx + bw / 2, by + 16, label, 12, '#0f172a', 400, 'middle'))
            n += 1
            marks.append(box(bx, by, bw, 22) + mark(n, bx + bw + 18, by + 11))
        if row is not None:
            ry = cy + 30 + row * 22
            body.append(f'<rect x="{wx+5}" y="{ry}" width="{ww-10}" height="22" fill="#cfe3ff" opacity=".55"/>')
            n += 1
            marks.append(box(wx + 5, ry, ww - 10, 22) + mark(n, wx - 16, ry + 11))
        if dlg and plus and win.get('toolbar', True):
            n += 1
            ty = wy + 26 + (30 if tabs else 0)
            marks.append(box(wx + 8, ty + 4, 24, 22) + mark(n, wx - 16, ty + 15))
    if dlg:
        fields = dlg['fields']
        dtabs = dlg.get('tabs', ())
        buttons = dlg.get('buttons', ('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy', 'Remove'))
        h = max(34 + (30 if dtabs else 0) + len(fields) * 34 + 30, 34 + (30 if dtabs else 0) + len(buttons) * 30 + 20)
        dw = dlg.get('w', 680)
        dx = dlg.get('x', 440)
        dy = dlg.get('y', min(250 if win else 110, 708 - h))
        d, p = dialog(dx, dy, dw, dlg['title'], fields, dtabs, dlg.get('tab'), buttons)
        body += d
        for lab in hl:
            n += 1
            fx, fy, fw, fh = p[lab]
            marks.append(box(fx, fy, fw, fh) + mark(n, dx - 17, fy + 12))
        if 'OK' in buttons:
            n += 1
            bx, by, bw, bh = p['btn:OK']
            marks.append(box(bx, by, bw, bh) + mark(n, bx + bw + 20, by + 12))
    body += list(extra)
    if note:
        nx, ny = note[2] if len(note) > 2 else (420, 720 - 70 - len(note[1]) * 24 - 30)
        body += note_box(nx, ny, note[0], note[1])
    body += marks
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(frame(router, body))


def login_shot(name):
    """The Winbox login window (Neighbors tab)."""
    W, H = 1200, 720
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">',
         '<defs><linearGradient id="tb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f8fafc"/><stop offset="1" stop-color="#dfe3e8"/></linearGradient>'
         '<filter id="ds" x="-10%" y="-10%" width="120%" height="130%"><feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#000" flood-opacity=".28"/></filter></defs>',
         f'<rect width="{W}" height="{H}" rx="10" fill="#1e3a5f"/>']
    x, y, w, h = 120, 40, 960, 640
    s.append(f'<g filter="url(#ds)"><rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#f3f4f6" stroke="#6b7280"/></g>')
    s.append(f'<rect x="{x}" y="{y}" width="{w}" height="28" fill="url(#tb)" stroke="#6b7280"/>' + t(x + 12, y + 19, 'WinBox v3.41 (Addresses)', 13, '#111827', 700))
    fields = [('Connect To', 'D4:CA:6D:2E:11:4A'), ('Login', 'admin'), ('Password', '')]
    for k, (lab, val) in enumerate(fields):
        yy = y + 64 + k * 36
        s.append(t(x + 130, yy + 5, lab + ':', 13, '#111827', 400, 'end'))
        s.append(f'<rect x="{x+142}" y="{yy-12}" width="420" height="26" fill="#fff" stroke="#9ca3af"/>' + t(x + 150, yy + 6, val, 13, '#0f172a'))
    s.append(f'<rect x="{x+142}" y="{y+160}" width="15" height="15" fill="#fff" stroke="#6b7280"/>' + t(x + 166, y + 173, 'Keep Password', 13))
    s.append(f'<rect x="{x+290}" y="{y+160}" width="15" height="15" fill="#fff" stroke="#6b7280"/>' + t(x + 314, y + 173, 'Open In New Window', 13))
    for k, b in enumerate(['Add/Set', 'Connect To RoMON', 'Connect']):
        bx = x + 600 + k * 118
        s.append(f'<rect x="{bx}" y="{y+52}" width="110" height="28" rx="3" fill="#fff" stroke="#6b7280"/>' + t(bx + 55, y + 71, b, 12, '#0f172a', 700 if b == 'Connect' else 400, 'middle'))
    ty = y + 200
    for k, tb in enumerate(['Managed', 'Neighbors']):
        tx = x + 10 + k * 100
        s.append(f'<rect x="{tx}" y="{ty}" width="96" height="26" fill="{"#fff" if tb == "Neighbors" else "#e5e7eb"}" stroke="#9ca3af"/>' + t(tx + 48, ty + 18, tb, 12, '#0f172a', 700 if tb == 'Neighbors' else 400, 'middle'))
    s.append(f'<rect x="{x+10}" y="{ty+34}" width="{w-20}" height="26" fill="#eef1f4"/>' + f'<rect x="{x+16}" y="{ty+37}" width="80" height="20" rx="3" fill="#fff" stroke="#9ca3af"/>' + t(x + 56, ty + 52, 'Refresh', 12, '#0f172a', 400, 'middle'))
    cols = [('MAC Address', 170), ('IP Address', 140), ('Identity', 130), ('Version', 170), ('Board', 140), ('Uptime', 100)]
    s.append(f'<rect x="{x+10}" y="{ty+64}" width="{w-20}" height="300" fill="#fff" stroke="#c4cad2"/><rect x="{x+10}" y="{ty+64}" width="{w-20}" height="24" fill="#e9ecef" stroke="#c4cad2"/>')
    cx = x + 18
    for c, cw in cols:
        s.append(t(cx, ty + 81, c, 12, '#111827', 700)); cx += cw
    rows = [['D4:CA:6D:2E:11:4A', '0.0.0.0', 'MikroTik', '7.16 (stable)', 'hAP ac^2', '00:02:11'],
            ['48:A9:8A:10:22:33', '192.168.88.1', 'Branch-R2', '7.16 (stable)', 'RB750Gr3', '3d 04:10']]
    for r, cells in enumerate(rows):
        ry = ty + 108 + r * 24
        if r == 0:
            s.append(f'<rect x="{x+12}" y="{ry-16}" width="{w-24}" height="22" fill="#cfe3ff"/>')
        cx = x + 18
        for k, c in enumerate(cells):
            s.append(t(cx, ry, c, 12)); cx += cols[k][1]
    s.append(box(x + 12, ty + 92, w - 24, 22) + mark(1, x + w + 22, ty + 103))
    s.append(box(x + 142, y + 52, 420, 26) + mark(2, x + 120 - 100, y + 65))
    s.append(box(x + 142, y + 88, 420, 62) + mark(3, x + 120 - 100, y + 118))
    s.append(box(x + 836, y + 52, 110, 28) + mark(4, x + 891, y + 104))
    s += note_box(x + 200, y + 560, 'MAC login works with no IP address on the router.', [], 560)
    s.append('</svg>')
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(s))


OKC = ('OK', 'Cancel', 'Apply')

# =====================================================================
# MTCNA
# =====================================================================
MT = 'mikrotik'

make('mtcna-lab-01-winbox-first-access', 'MTCNA Lab 1', 'First access and a secure baseline', 'Winbox MAC login, reset, identity, users, services and Safe Mode',
     {'pc': N('laptop', 380, 520, 'Admin laptop', ['Winbox', 'MAC login, then 192.168.88.10']),
      'mt': N(MT, 900, 520, 'Office-GW', ['hAP ac²  ·  RouterOS 7.16', 'ether2 192.168.88.1/24'], lp='below'),
      'isp': N('cloud', 1330, 520, text='ISP')},
     [L('pc', 'mt', lb='ether2', mid='Layer 2 (MAC)', mc='#34d399'), L('mt', 'isp', style='wan', la='ether1', mid='not used yet', mc='#fb923c')])

login_shot('mtcna-01-a-winbox-login')
shot('mtcna-01-b-reset', 'MikroTik', 'System', 'Reset Configuration',
     dlg=dict(title='Reset Configuration', fields=[('Keep User Configuration', False, 'check'), ('CAPS Mode', False, 'check'), ('No Default Configuration', True, 'check'),
                                                    ('Do Not Backup', True, 'check'), ('Run After Reset', '', 'drop')], buttons=('Reset Config', 'Cancel'), x=420, y=200),
     hl=('No Default Configuration', 'Do Not Backup'),
     note=('No Default Configuration = a completely empty router.', ['The router reboots. Log in again by MAC address (no IP yet).'], (420, 520)))
shot('mtcna-01-c-identity', 'MikroTik', 'System', 'Identity',
     dlg=dict(title='Identity', fields=[('Identity', 'Office-GW')], buttons=OKC, x=420, y=260, w=560), hl=('Identity',))
shot('mtcna-01-d-users', 'Office-GW', 'System', 'Users',
     win=dict(title='User List', tabs=('Users', 'Groups', 'SSH Keys', 'Active Users', 'Settings'), tab='Users',
              cols=[('Name', 130), ('Group', 100), ('Allowed Address', 180), ('Last Logged In', 200)],
              rows=[['admin', 'full', '', 'Dec/01/2026 10:12:04']]),
     dlg=dict(title='New User', fields=[('Name', 'rahman'), ('Group', 'full', 'drop'), ('Allowed Address', '192.168.88.0/24'),
                                        ('Password', '••••••••••••'), ('Confirm Password', '••••••••••••')], buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'), y=300),
     hl=('Name', 'Group', 'Allowed Address', 'Password'))
shot('mtcna-01-e-address', 'Office-GW', 'IP', 'Addresses',
     win=dict(title='Address List', cols=[('Address', 180), ('Network', 160), ('Interface', 160)], rows=[], count=0, h=220),
     dlg=dict(title='New Address', fields=[('Address', '192.168.88.1/24'), ('Network', '192.168.88.0'), ('Interface', 'ether2', 'drop')],
              buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'), y=290), hl=('Address', 'Interface'))
shot('mtcna-01-f-services', 'Office-GW', 'IP', 'Services',
     win=dict(title='IP Service List', cols=[('Name', 120), ('Port', 80), ('Available From', 200), ('Certificate', 120), ('Status', 90)],
              rows=[['X  api', '8728', '', '', 'disabled'], ['X  api-ssl', '8729', '', 'none', 'disabled'], ['X  ftp', '21', '', '', 'disabled'],
                    ['ssh', '22', '192.168.88.0/24', '', ''], ['X  telnet', '23', '', '', 'disabled'], ['winbox', '8291', '192.168.88.0/24', '', ''],
                    ['X  www', '80', '', '', 'disabled'], ['X  www-ssl', '443', '', 'none', 'disabled']], toolbar=False, h=300),
     dlg=dict(title="IP Service <winbox>", fields=[('Name', 'winbox'), ('Port', '8291'), ('Available From', '192.168.88.0/24')], buttons=OKC, x=470, y=420, w=600),
     row=5, hl=('Available From',), plus=False)
shot('mtcna-01-g-mac-server', 'Office-GW', 'Tools', 'MAC Server',
     win=dict(title='MAC Server', tabs=('MAC Telnet', 'MAC WinBox', 'MAC Ping'), tab='MAC WinBox', toolbar=False, h=140, cols=()),
     dlg=dict(title='MAC WinBox Server', fields=[('Allowed Interface List', 'LAN', 'drop')], buttons=OKC, x=440, y=280, w=600), hl=('Allowed Interface List',), plus=False,
     note=('Interface list LAN contains only ether2 (and later bridge-lan).', ['MAC Telnet tab: set the same list. MAC Ping can stay on.'], (440, 470)))
shot('mtcna-01-h-safe-mode', 'Office-GW', 'Quick Set', nonav=True,
     extra=[box(56, 39, 70, 22), mark(1, 140, 50)],
     note=('Safe Mode: Winbox button (or Ctrl+X in the terminal).', ['While it is on, every change is undone if the connection drops.',
           'Turn it on before firewall or address changes; turn it off to keep them.'], (330, 240)))

# ---------------------------------------------------------------- Lab 2
make('mtcna-lab-02-internet-access-setup', 'MTCNA Lab 2', 'Internet access for a small office', 'Bridge, WAN DHCP client, DHCP server wizard, DNS, NAT and NTP',
     {'isp': N('cloud', 1380, 500, text='ISP'),
      'mt': N(MT, 1000, 500, 'Office-GW', ['ether1 WAN: DHCP client', 'bridge-lan 192.168.88.1/24'], lp='below'),
      'sw': N('switch', 640, 500, 'LAN switch', lp='above'),
      'p1': N('pc', 300, 330, 'PC', ['DHCP 192.168.88.10–254'], lp='left'), 'p2': N('laptop', 300, 680, 'Laptop', ['DHCP'], lp='left')},
     [L('mt', 'isp', style='wan', la='ether1'), L('sw', 'mt', lb='ether2'), L('p1', 'sw'), L('p2', 'sw')])
shot('mtcna-02-a-bridge-port', 'Office-GW', 'Bridge',
     win=dict(title='Bridge', tabs=('Bridge', 'Ports', 'Port Extensions', 'VLANs', 'MSTIs', 'Port MST Overrides', 'Filters', 'NAT', 'Hosts', 'MDB'), tab='Ports',
              cols=[('Interface', 140), ('Bridge', 130), ('Horizon', 80), ('Trusted', 80), ('Priority (hex)', 110), ('Path Cost', 90)],
              rows=[['ether2', 'bridge-lan', '', 'no', '80', '10'], ['ether3', 'bridge-lan', '', 'no', '80', '10']], w=840),
     dlg=dict(title='New Bridge Port', fields=[('Interface', 'ether4', 'drop'), ('Bridge', 'bridge-lan', 'drop'), ('Hardware Offload', True, 'check')],
              tabs=('General', 'STP', 'VLAN', 'Status'), tab='General', buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'), y=300), hl=('Interface', 'Bridge'))
shot('mtcna-02-b-dhcp-client', 'Office-GW', 'IP', 'DHCP Client',
     win=dict(title='DHCP Client', tabs=('DHCP Client', 'DHCP Client Options'), tab='DHCP Client',
              cols=[('Interface', 120), ('Use Peer DNS', 110), ('Add Default Route', 140), ('IP Address', 150), ('Status', 90)], rows=[], count=0, h=200),
     dlg=dict(title='New DHCP Client', fields=[('Interface', 'ether1', 'drop'), ('Use Peer DNS', False, 'check'), ('Use Peer NTP', False, 'check'),
                                               ('Add Default Route', 'yes', 'drop'), ('Default Route Distance', '1')],
              tabs=('DHCP', 'Status', 'Advanced'), tab='DHCP', buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy', 'Release', 'Renew'), y=250),
     hl=('Interface', 'Use Peer DNS', 'Add Default Route'))
shot('mtcna-02-c-dhcp-setup', 'Office-GW', 'IP', 'DHCP Server',
     win=dict(title='DHCP Server', tabs=('DHCP', 'Networks', 'Leases', 'Options', 'Option Sets', 'Vendor Classes', 'Alerts'), tab='DHCP',
              cols=[('Name', 120), ('Interface', 120), ('Relay', 80), ('Lease Time', 100), ('Address Pool', 130)], rows=[], count=0, h=200),
     btn=('DHCP Setup', 96), plus=False,
     dlg=dict(title='DHCP Setup', fields=[('DHCP Server Interface', 'bridge-lan', 'drop')], buttons=('Back', 'Next', 'Cancel'), x=460, y=330, w=620),
     hl=('DHCP Server Interface',),
     note=('Next → address space 192.168.88.0/24 → gateway 192.168.88.1 →', ['pool 192.168.88.10-192.168.88.254 → DNS 192.168.88.1 →',
           'lease time 1d → "Setup has completed successfully".'], (460, 520)))
shot('mtcna-02-d-dns', 'Office-GW', 'IP', 'DNS',
     dlg=dict(title='DNS Settings', fields=[('Servers', '8.8.8.8'), ('', '1.1.1.1'), ('Dynamic Servers', ''), ('Allow Remote Requests', True, 'check'),
                                            ('Max UDP Packet Size', '4096'), ('Cache Size', '2048 KiB')], buttons=('OK', 'Cancel', 'Apply', 'Static', 'Cache'), x=420, y=150),
     hl=('Servers', 'Allow Remote Requests'))
shot('mtcna-02-e-nat', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=('Filter Rules', 'NAT', 'Mangle', 'Raw', 'Service Ports', 'Connections', 'Address Lists', 'Layer7 Protocols'), tab='NAT',
              cols=[('#', 40), ('Action', 110), ('Chain', 90), ('Src. Address', 130), ('Out. Interface', 120), ('Bytes', 90)], rows=[], count=0, h=200, w=840),
     dlg=dict(title='New NAT Rule', fields=[('Chain', 'srcnat', 'drop'), ('Src. Address', '192.168.88.0/24'), ('Out. Interface', 'ether1', 'drop'), ('Action (Action tab)', 'masquerade', 'drop')],
              tabs=('General', 'Advanced', 'Extra', 'Action', 'Statistics'), tab='General', y=270), hl=('Chain', 'Out. Interface', 'Action (Action tab)'))
shot('mtcna-02-f-ntp', 'Office-GW', 'System', 'NTP Client',
     dlg=dict(title='NTP Client', fields=[('Enabled', True, 'check'), ('Mode', 'unicast', 'drop'), ('Servers', 'bd.pool.ntp.org'), ('', 'time.google.com'),
                                          ('Status', 'synchronized')], buttons=OKC, x=420, y=200), hl=('Enabled', 'Servers'))

# ---------------------------------------------------------------- Lab 3
make('mtcna-lab-03-upgrade-backup-netinstall', 'MTCNA Lab 3', 'Upgrade, backup, restore and Netinstall', 'Keep RouterOS current and be able to rebuild any router in minutes',
     {'pc': N('laptop', 380, 520, 'Admin laptop', ['Winbox · Netinstall', 'backups folder']),
      'mt': N(MT, 900, 520, 'Office-GW', ['RouterOS 7.15 → 7.16', 'firmware 7.15 → 7.16'], lp='below'),
      'net': N('cloud', 1330, 520, text='download.mikrotik.com', label='')},
     [L('pc', 'mt', lb='ether2', mid='backup / export / netinstall', mc='#34d399'), L('mt', 'net', style='wan', la='ether1', mid='check for updates', mc='#fb923c')])
shot('mtcna-03-a-resources', 'Office-GW', 'System', 'Resources',
     dlg=dict(title='Resources', fields=[('Uptime', '3d 04:22:10'), ('Version', '7.15.3 (stable)'), ('Build Time', 'Jul/09/2024 11:20'), ('Free Memory', '196.2 MiB'),
                                         ('Total Memory', '256.0 MiB'), ('CPU', 'ARM'), ('CPU Load', '3 %'), ('Free HDD Space', '2.1 MiB'), ('Architecture', 'arm'),
                                         ('Board Name', 'hAP ac^2')], buttons=('OK', 'PCI', 'USB', 'CPU', 'IRQ'), x=420, y=90), hl=('Version', 'Free HDD Space', 'Board Name'))
shot('mtcna-03-b-packages', 'Office-GW', 'System', 'Packages',
     win=dict(title='Package List', cols=[('Name', 180), ('Version', 140), ('Build Time', 180), ('Size', 100)],
              rows=[['routeros', '7.15.3', 'Jul/09/2024 11:20', '11.6 MiB'], ['wifi-qcom-ac', '7.15.3', 'Jul/09/2024 11:20', '1824.1 KiB']], toolbar=False, h=200),
     dlg=dict(title='Check For Updates', fields=[('Channel', 'stable', 'drop'), ('Installed Version', '7.15.3'), ('Latest Version', '7.16'),
                                                 ('Status', 'New version is available')], buttons=('OK', 'Check For Updates', 'Download', 'Download&Install'), x=420, y=330), hl=('Channel', 'Latest Version'),
     plus=False)
shot('mtcna-03-c-routerboard', 'Office-GW', 'System', 'RouterBOARD',
     dlg=dict(title='RouterBOARD', fields=[('RouterBOARD', True, 'check'), ('Model', 'RBD52G-5HacD2HnD'), ('Serial Number', 'HE908ABCDEF'),
                                           ('Firmware Type', 'ipq4000L'), ('Factory Firmware', '6.45.9'), ('Current Firmware', '7.15.3'), ('Upgrade Firmware', '7.16')],
              buttons=('OK', 'Upgrade', 'Settings', 'Mode Button'), x=420, y=120), hl=('Current Firmware', 'Upgrade Firmware'),
     note=('Upgrade → OK, then System → Reboot.', ['Current Firmware must equal Upgrade Firmware after the reboot.'], (420, 560)))
shot('mtcna-03-d-backup', 'Office-GW', 'Files',
     win=dict(title='File List', cols=[('File Name', 300), ('Type', 120), ('Size', 100), ('Creation Time', 200)],
              rows=[['flash', 'disk', '', 'Jan/01/1970'], ['flash/office-gw-2026-12-01.backup', 'backup', '31.4 KiB', 'Dec/01/2026 11:02'],
                    ['flash/office-gw-2026-12-01.rsc', 'script', '6.2 KiB', 'Dec/01/2026 11:03']], h=250),
     btn=('Backup', 70), plus=False,
     dlg=dict(title='Backup', fields=[('Name', 'office-gw-2026-12-01'), ('Password', '••••••••'), ('Don\'t Encrypt', False, 'check')], buttons=('Backup', 'Cancel'), x=470, y=360, w=600),
     hl=('Name', 'Password'),
     note=('Drag the .backup and .rsc files from this list to your PC.', ['A backup in the router\'s own flash is lost with the router.'], (470, 560)))

# ---------------------------------------------------------------- Lab 4
make('mtcna-lab-04-dhcp-server-deep-dive', 'MTCNA Lab 4', 'DHCP server in depth', 'Leases, static leases, options, ARP reply-only and rogue DHCP alerts',
     {'mt': N(MT, 800, 300, 'Office-GW', ['bridge-lan 192.168.88.1/24', 'DHCP server lan-dhcp'], lp='above'),
      'sw': N('switch', 800, 560, 'LAN switch', lp='right'),
      'pr': N('box', 380, 760, 'Printer', ['static lease .20'], text='PRN', color='#0f766e', size=80, fs=20),
      'ph': N('phone', 800, 770, 'IP phone', ['option 66 TFTP'], lp='right'),
      'pc': N('pc', 1220, 760, 'Staff PC', ['dynamic lease'])},
     [L('mt', 'sw', la='ether2'), L('sw', 'pr'), L('sw', 'ph'), L('sw', 'pc')])
shot('mtcna-04-a-leases', 'Office-GW', 'IP', 'DHCP Server',
     win=dict(title='DHCP Server', tabs=('DHCP', 'Networks', 'Leases', 'Options', 'Option Sets', 'Vendor Classes', 'Alerts'), tab='Leases',
              cols=[('Address', 140), ('MAC Address', 160), ('Host Name', 130), ('Server', 100), ('Status', 80), ('Expires After', 110)],
              rows=[['D 192.168.88.254', '3C:52:82:1A:9F:01', 'HP-LaserJet', 'lan-dhcp', 'bound', '23:41:12'],
                    ['D 192.168.88.253', 'B4:2E:99:0C:44:7E', 'ACC-PC01', 'lan-dhcp', 'bound', '23:12:40'],
                    ['D 192.168.88.252', '00:15:65:AB:CD:10', 'SIP-T31P', 'lan-dhcp', 'bound', '22:58:02']], w=840, h=250),
     row=0, btn=('Make Static', 92), plus=False,
     note=('Make Static keeps the same IP for this MAC forever.', ['Then double-click the lease and change Address to 192.168.88.20.'], (420, 470)))
shot('mtcna-04-b-static-lease', 'Office-GW', 'IP', 'DHCP Server',
     dlg=dict(title='DHCP Lease <192.168.88.20>', fields=[('Address', '192.168.88.20'), ('MAC Address', '3C:52:82:1A:9F:01'), ('Client ID', ''),
                                                          ('Server', 'lan-dhcp', 'drop'), ('Lease Time', '00:00:00'), ('Comment', 'HP printer - accounts')],
              tabs=('General', 'Active'), tab='General', x=420, y=150), hl=('Address', 'Server'))
shot('mtcna-04-c-option', 'Office-GW', 'IP', 'DHCP Server',
     win=dict(title='DHCP Server', tabs=('DHCP', 'Networks', 'Leases', 'Options', 'Option Sets', 'Vendor Classes', 'Alerts'), tab='Options',
              cols=[('Name', 140), ('Code', 80), ('Value', 220), ('Raw Value', 200)], rows=[], count=0, h=200, w=840),
     dlg=dict(title='New DHCP Option', fields=[('Name', 'tftp-phones'), ('Code', '66'), ('Value', "'192.168.88.5'"), ('Raw Value', '3139322e3136382e38382e35')],
              buttons=('OK', 'Cancel', 'Apply', 'Copy', 'Remove'), y=290), hl=('Name', 'Code', 'Value'))
shot('mtcna-04-d-arp-reply-only', 'Office-GW', 'Bridge',
     win=dict(title='Bridge', tabs=('Bridge', 'Ports', 'Port Extensions', 'VLANs', 'MSTIs', 'Port MST Overrides', 'Filters', 'NAT', 'Hosts', 'MDB'), tab='Bridge',
              cols=[('Name', 140), ('Type', 100), ('L2 MTU', 80), ('MAC Address', 170), ('Protocol', 80)], rows=[['R  bridge-lan', 'Bridge', '1598', 'D4:CA:6D:2E:11:4B', 'rstp']], h=200, w=840),
     dlg=dict(title="Interface <bridge-lan>", fields=[('Name', 'bridge-lan'), ('MTU', 'auto'), ('ARP', 'reply-only', 'drop'), ('ARP Timeout', 'auto'), ('Admin. MAC Address', 'D4:CA:6D:2E:11:4B')],
              tabs=('General', 'STP', 'VLAN', 'IGMP Snooping', 'Status', 'Traffic'), tab='General', y=270), row=0, hl=('ARP',), plus=False,
     note=('Do this LAST: first set "Add ARP For Leases" on the DHCP server,', ['otherwise every PC loses the router until it renews.'], (420, 620)))

# ---------------------------------------------------------------- Lab 5
make('mtcna-lab-05-bridging-rstp', 'MTCNA Lab 5', 'Bridging and RSTP', 'Hardware-offloaded bridge, a loop between two switches, and who becomes root',
     {'r1': N(MT, 520, 330, 'SW-A (hEX)', ['bridge1 priority 0x1000', 'root bridge'], lp='above'),
      'r2': N(MT, 1080, 330, 'SW-B (hEX)', ['bridge1 priority 0x8000'], lp='above'),
      'p1': N('pc', 520, 720, 'PC-A', ['192.168.50.11']), 'p2': N('pc', 1080, 720, 'PC-B', ['192.168.50.12'])},
     [L('r1', 'r2', la='ether4', lb='ether4', mid='link 1 · forwarding'),
      L('r1', 'p1', la='ether2'), L('r2', 'p2', la='ether2')],
     [dict(box=(380, 420, 840, 150), label='link 2 (ether5–ether5): alternate / discarding', color='#f87171')])
shot('mtcna-05-a-new-bridge', 'SW-A', 'Bridge',
     win=dict(title='Bridge', tabs=('Bridge', 'Ports', 'Port Extensions', 'VLANs', 'MSTIs', 'Port MST Overrides', 'Filters', 'NAT', 'Hosts', 'MDB'), tab='Bridge',
              cols=[('Name', 140), ('Type', 100), ('L2 MTU', 80), ('MAC Address', 170), ('Protocol', 80)], rows=[], count=0, h=200, w=840),
     dlg=dict(title='New Interface', fields=[('Name', 'bridge1'), ('Protocol Mode', 'RSTP', 'drop'), ('Priority (hex)', '1000'), ('Max Message Age', '00:00:20'),
                                             ('Forward Delay', '00:00:15')], tabs=('General', 'STP', 'VLAN', 'IGMP Snooping'), tab='STP', y=270),
     hl=('Name', 'Protocol Mode', 'Priority (hex)'))
shot('mtcna-05-b-port-roles', 'SW-B', 'Bridge',
     win=dict(title='Bridge', tabs=('Bridge', 'Ports', 'Port Extensions', 'VLANs', 'MSTIs', 'Port MST Overrides', 'Filters', 'NAT', 'Hosts', 'MDB'), tab='Ports',
              cols=[('Interface', 110), ('Bridge', 90), ('H', 30), ('Role', 120), ('Root Path Cost', 120), ('State', 120)],
              rows=[['ether2', 'bridge1', 'H', 'designated port', '', 'forwarding'], ['ether3', 'bridge1', 'H', 'designated port', '', 'forwarding'],
                    ['ether4', 'bridge1', 'H', 'root port', '10', 'forwarding'], ['ether5', 'bridge1', 'H', 'alternate port', '10', 'discarding']], w=840, h=260),
     row=3, note=('ether5 is the second link to SW-A. RSTP blocks it, so there is no loop.', ['Unplug ether4 and ether5 becomes root port in about 1 second.'], (420, 440)))
shot('mtcna-05-c-hosts', 'SW-A', 'Bridge',
     win=dict(title='Bridge', tabs=('Bridge', 'Ports', 'Port Extensions', 'VLANs', 'MSTIs', 'Port MST Overrides', 'Filters', 'NAT', 'Hosts', 'MDB'), tab='Hosts',
              cols=[('MAC Address', 170), ('On Interface', 120), ('Bridge', 90), ('Flags', 80), ('Age', 80)],
              rows=[['B4:2E:99:0C:44:7E', 'ether2', 'bridge1', 'H', '12s'], ['B4:2E:99:0C:51:20', 'ether4', 'bridge1', 'H', '4s'],
                    ['D4:CA:6D:2E:11:4B', 'bridge1', 'bridge1', 'L', '']], w=840, h=230, toolbar=False),
     note=('The bridge host table = the switch MAC address table.', ['PC-B\'s MAC is learned on ether4 (the link to SW-B). H = hardware offloaded, L = local.'], (420, 420)))

# ---------------------------------------------------------------- Lab 6
make('mtcna-lab-06-static-routing', 'MTCNA Lab 6', 'Static routing with a backup link', 'Routes between two offices, a default route and automatic failover',
     {'r1': N(MT, 500, 420, 'R1 Head office', ['LAN 192.168.10.0/24'], lp='above'),
      'r2': N(MT, 1100, 420, 'R2 Branch', ['LAN 192.168.20.0/24'], lp='above'),
      'net': N('cloud', 160, 420, text='Internet'),
      'p1': N('pc', 500, 760, 'PC-HQ', ['192.168.10.10']), 'p2': N('pc', 1100, 760, 'PC-BR', ['192.168.20.10'])},
     [L('r1', 'r2', la='ether3', lb='ether3', mid='fiber 10.0.12.0/30', tm=.5), L('r1', 'net', style='wan', la='ether1'),
      L('r1', 'p1', la='ether2'), L('r2', 'p2', la='ether2')],
     [dict(box=(560, 520, 480, 120), label='backup radio ether4: 10.0.99.0/30', color='#fb923c')])
shot('mtcna-06-a-new-route', 'R1', 'IP', 'Routes',
     win=dict(title='Route List', cols=[('', 50), ('Dst. Address', 150), ('Gateway', 170), ('Distance', 80), ('Routing Table', 110)],
              rows=[['DAS', '0.0.0.0/0', '203.0.113.1', '1', 'main'], ['DAC', '10.0.12.0/30', 'ether3', '0', 'main'], ['DAC', '192.168.10.0/24', 'ether2', '0', 'main']], h=230),
     dlg=dict(title='New Route', fields=[('Dst. Address', '192.168.20.0/24'), ('Gateway', '10.0.12.2', 'drop'), ('Check Gateway', 'ping', 'drop'), ('Distance', '1'),
                                         ('Routing Table', 'main', 'drop')], tabs=('General', 'Attributes'), tab='General', y=300),
     hl=('Dst. Address', 'Gateway', 'Check Gateway', 'Distance'))
shot('mtcna-06-b-route-failover', 'R1', 'IP', 'Routes',
     win=dict(title='Route List', cols=[('', 50), ('Dst. Address', 150), ('Gateway', 190), ('Distance', 80), ('Comment', 200)],
              rows=[['DAS', '0.0.0.0/0', '203.0.113.1', '1', ''], ['XS', '192.168.20.0/24', '10.0.12.2 unreachable', '1', 'fiber'],
                    ['DAS', '192.168.20.0/24', '10.0.99.2', '2', 'radio backup'], ['DAC', '10.0.99.0/30', 'ether4', '0', '']], h=250),
     row=2, note=('Fiber down: check-gateway marks 10.0.12.2 unreachable,', ['so the distance-2 route via the radio link becomes active (A).',
           'When the fiber returns, the distance-1 route takes over again.'], (420, 430)))

# ---------------------------------------------------------------- Lab 7
make('mtcna-lab-07-wireless-ap-station', 'MTCNA Lab 7', 'Wi-Fi: access point, guest SSID and station', 'RouterOS v7 WiFi: configuration, security, access list and a client link',
     {'mt': N(MT, 800, 330, 'Office-GW', ['wifi1 2.4 GHz · wifi2 5 GHz', 'SSID Office-WiFi + Guest'], lp='above'),
      'l1': N('laptop', 330, 680, 'Staff laptop', ['Office-WiFi (WPA2/WPA3)']),
      'ph': N('phone', 800, 700, 'Guest phone', ['Guest SSID'], lp='right'),
      'st': N(MT, 1270, 680, 'Store-R (station)', ['wifi1 mode station'])},
     [L('mt', 'l1', style='flow'), L('mt', 'ph', style='flow'), L('mt', 'st', style='flow', mid='station link', mc='#c4b5fd')])
WIFI_TABS = ('WiFi', 'Configurations', 'Channels', 'Security', 'Access List', 'Registration', 'Provisioning')
shot('mtcna-07-a-security', 'Office-GW', 'WiFi',
     win=dict(title='WiFi', tabs=WIFI_TABS, tab='Security', cols=[('Name', 150), ('Authentication Types', 220), ('Encryption', 140)], rows=[], count=0, h=200, w=840),
     dlg=dict(title='New WiFi Security', fields=[('Name', 'office-sec'), ('Authentication Types', 'wpa2-psk, wpa3-psk', 'drop'), ('Passphrase', '••••••••••••'),
                                                 ('Management Protection', 'allowed', 'drop')], y=280), hl=('Name', 'Authentication Types', 'Passphrase'))
shot('mtcna-07-b-configuration', 'Office-GW', 'WiFi',
     win=dict(title='WiFi', tabs=WIFI_TABS, tab='Configurations', cols=[('Name', 150), ('Mode', 80), ('SSID', 150), ('Country', 120), ('Security', 120)], rows=[], count=0, h=200, w=840),
     dlg=dict(title='New WiFi Configuration', fields=[('Name', 'office-cfg'), ('Mode', 'ap', 'drop'), ('SSID', 'Office-WiFi'), ('Country', 'Bangladesh', 'drop'),
                                                      ('Security', 'office-sec', 'drop'), ('Channel', 'ch-2g', 'drop')],
              tabs=('Configuration', 'Channel', 'Security', 'Datapath', 'Steering'), tab='Configuration', y=250),
     hl=('Mode', 'SSID', 'Country', 'Security'))
shot('mtcna-07-c-interface', 'Office-GW', 'WiFi',
     win=dict(title='WiFi', tabs=WIFI_TABS, tab='WiFi', cols=[('Name', 110), ('Master', 90), ('SSID', 140), ('Configuration', 130), ('Channel', 210)],
              rows=[['RB wifi1', '', 'Office-WiFi', 'office-cfg', '2437/n/Ce'], ['RB wifi2', '', 'Office-WiFi', 'office-cfg-5g', '5180/ac/Ceee'],
                    ['B wifi-guest', 'wifi1', 'Guest', 'guest-cfg', '']], w=840, h=230),
     dlg=dict(title="WiFi Interface <wifi1>", fields=[('Name', 'wifi1'), ('Configuration', 'office-cfg', 'drop'), ('Disabled', False, 'check')],
              tabs=('General', 'Configuration', 'Channel', 'Security', 'Status'), tab='General', y=360), hl=('Configuration',), plus=False, row=0)
shot('mtcna-07-d-registration', 'Office-GW', 'WiFi',
     win=dict(title='WiFi', tabs=WIFI_TABS, tab='Registration', cols=[('Interface', 100), ('SSID', 120), ('MAC Address', 160), ('Signal', 70), ('Band', 80), ('Uptime', 100)],
              rows=[['wifi1', 'Office-WiFi', '6A:3F:22:10:9B:01', '-58', '2ghz-n', '00:14:02'], ['wifi2', 'Office-WiFi', 'B4:2E:99:7C:00:5A', '-49', '5ghz-ac', '01:02:44'],
                    ['wifi-guest', 'Guest', '9E:11:52:A0:7D:33', '-71', '2ghz-n', '00:03:12']], w=840, h=230, toolbar=False),
     note=('Every connected client with its signal.', ['-50 to -67 dBm = good. Below -75 dBm the client is too far away.'], (420, 440)))

# ---------------------------------------------------------------- Lab 8
make('mtcna-lab-08-firewall-filter', 'MTCNA Lab 8', 'Firewall filter rules that protect the router and the LAN', 'Connection tracking, input and forward chains, address lists and FastTrack',
     {'net': N('cloud', 1380, 500, text='Internet'),
      'mt': N('firewall', 960, 500, 'Office-GW', ['input: protect router', 'forward: protect LAN'], lp='below'),
      'sw': N('switch', 600, 500, 'LAN', lp='above'),
      'adm': N('laptop', 280, 330, 'Admin PC', ['192.168.88.10 · list admins'], lp='left'),
      'pc': N('pc', 280, 690, 'Staff PCs', ['192.168.88.0/24'], lp='left')},
     [L('mt', 'net', style='wan', la='ether1 · WAN'), L('sw', 'mt', lb='bridge-lan · LAN'), L('adm', 'sw'), L('pc', 'sw')])
FW_TABS = ('Filter Rules', 'NAT', 'Mangle', 'Raw', 'Service Ports', 'Connections', 'Address Lists', 'Layer7 Protocols')
shot('mtcna-08-a-input-rule', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=FW_TABS, tab='Filter Rules', cols=[('#', 30), ('Action', 70), ('Chain', 70), ('Src. Address', 120), ('In. Interface List', 130), ('Connection State', 170)],
              rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Firewall Rule', fields=[('Chain', 'input', 'drop'), ('Protocol', '', 'drop'), ('In. Interface List', '', 'drop'),
                                                 ('Connection State', 'established, related, untracked', 'drop'), ('Action (Action tab)', 'accept', 'drop'),
                                                 ('Comment', 'accept established,related,untracked')],
              tabs=('General', 'Advanced', 'Extra', 'Action', 'Statistics'), tab='General', y=250), hl=('Chain', 'Connection State', 'Action (Action tab)'))
shot('mtcna-08-b-rule-list', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=FW_TABS, tab='Filter Rules', cols=[('#', 30), ('Action', 90), ('Chain', 70), ('Src. / In.', 160), ('Conn. State / Notes', 260), ('Packets', 80)],
              rows=[['0', 'fasttrack', 'forward', '', 'established, related', '1 204 551'], ['1', 'accept', 'input', '', 'established, related, untracked', '88 213'],
                    ['2', 'drop', 'input', '', 'invalid', '1 024'], ['3', 'accept', 'input', 'protocol icmp', '', '312'],
                    ['4', 'accept', 'input', 'src list admins', 'winbox / ssh', '1 420'], ['5', 'accept', 'input', 'in list LAN', 'DNS / DHCP', '25 110'],
                    ['6', 'drop', 'input', '', 'everything else', '48 905'], ['7', 'accept', 'forward', '', 'established, related, untracked', '9 812 333'],
                    ['8', 'drop', 'forward', '', 'invalid', '2 001'], ['9', 'drop', 'forward', 'in list WAN', '!dstnat', '612']], w=840, h=380, toolbar=True),
     row=6, note=('Rules are read from the top. The first match wins.', ['Packets on rule 6 = attacks from the internet that were dropped.'], (420, 500)))
shot('mtcna-08-c-address-list', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=FW_TABS, tab='Address Lists', cols=[('Name', 140), ('Address', 180), ('Timeout', 100), ('Creation Time', 180)],
              rows=[['admins', '192.168.88.10', '', 'Dec/01/2026 10:40'], ['blocked', '198.51.100.66', '', 'Dec/01/2026 10:42']], w=840, h=220),
     dlg=dict(title='New Firewall Address List', fields=[('Name', 'admins', 'drop'), ('Address', '192.168.88.11'), ('Timeout', '')], y=330), hl=('Name', 'Address'))

# ---------------------------------------------------------------- Lab 9
make('mtcna-lab-09-nat-port-forwarding', 'MTCNA Lab 9', 'NAT: masquerade, src-nat, port forwarding and hairpin', 'Share the internet and publish a CCTV recorder and a web server',
     {'net': N('cloud', 1390, 330, text='Internet'),
      'mt': N(MT, 1000, 500, 'Office-GW', ['WAN 203.0.113.10/29', 'LAN 192.168.88.1/24'], lp='below'),
      'dvr': N('box', 520, 330, 'CCTV DVR', ['192.168.88.50:8000'], text='DVR', color='#0f766e', size=86, fs=22, lp='left'),
      'web': N('server', 520, 690, 'Web server', ['192.168.88.60:80'], lp='left'),
      'rem': N('phone', 1390, 700, 'Remote viewer', ['203.0.113.10:8000'])},
     [L('mt', 'net', style='wan', la='ether1'), L('dvr', 'mt'), L('web', 'mt'), L('rem', 'net', style='flow')])
shot('mtcna-09-a-dstnat', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=FW_TABS, tab='NAT', cols=[('#', 30), ('Action', 100), ('Chain', 80), ('Dst. Address', 140), ('Protocol', 70), ('Dst. Port', 80), ('To Addresses', 130)],
              rows=[['0', 'masquerade', 'srcnat', '', '', '', '']], h=190, w=840),
     dlg=dict(title='New NAT Rule', fields=[('Chain', 'dstnat', 'drop'), ('Dst. Address', '203.0.113.10'), ('Protocol', '6 (tcp)', 'drop'), ('Dst. Port', '8000'),
                                            ('Action (Action tab)', 'dst-nat', 'drop'), ('To Addresses', '192.168.88.50'), ('To Ports', '8000')],
              tabs=('General', 'Advanced', 'Extra', 'Action', 'Statistics'), tab='General', y=260),
     hl=('Chain', 'Dst. Address', 'Protocol', 'Dst. Port', 'To Addresses'))
shot('mtcna-09-b-connections', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=FW_TABS, tab='Connections', cols=[('', 40), ('Src. Address', 170), ('Dst. Address', 170), ('Proto', 60), ('TCP State', 110), ('Reply Src.', 170)],
              rows=[['SAC', '37.111.200.9:51544', '203.0.113.10:8000', 'tcp', 'established', '192.168.88.50:8000'],
                    ['SAC', '192.168.88.253:50122', '142.250.193.78:443', 'tcp', 'established', '142.250.193.78:443'],
                    ['C', '192.168.88.254:5353', '224.0.0.251:5353', 'udp', '', '224.0.0.251:5353']], w=840, h=230, toolbar=False),
     row=0, note=('D = dstnat: the phone at 37.111.200.9 reached the DVR through port 8000.', ['S = srcnat (masquerade), A = assured, C = confirmed.'], (420, 440)))

# ---------------------------------------------------------------- Lab 10
make('mtcna-lab-10-qos-simple-queue-pcq', 'MTCNA Lab 10', 'QoS: simple queues, burst and PCQ', 'Per-user limits, short bursts, fair sharing and department parent queues',
     {'net': N('cloud', 1330, 300, text='Internet 50 Mbps'),
      'mt': N(MT, 800, 300, 'Office-GW', ['queue: total 50M'], lp='above'),
      'acc': N('pc', 380, 680, 'Accounts', ['192.168.88.0/26', 'parent 20M'], subc='#fbbf24'),
      'st': N('users', 800, 690, 'Staff', ['192.168.88.64/26', 'PCQ fair share'], subc='#34d399'),
      'g': N('phone', 1220, 690, 'Guests', ['192.168.89.0/24', '2M each'], subc='#f87171')},
     [L('mt', 'net', style='wan', la='ether1'), L('mt', 'acc'), L('mt', 'st'), L('mt', 'g')])
shot('mtcna-10-a-simple-queue', 'Office-GW', 'Queues',
     win=dict(title='Queue List', tabs=('Simple Queues', 'Interface Queues', 'Queue Tree', 'Queue Types'), tab='Simple Queues',
              cols=[('#', 30), ('Name', 120), ('Target', 160), ('Upload Max Limit', 140), ('Download Max Limit', 150)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Simple Queue', fields=[('Name', 'boss-pc'), ('Target', '192.168.88.10'), ('Max Limit (up / down)', '5M / 10M'), ('Burst Limit', '8M / 20M'),
                                                ('Burst Threshold', '4M / 8M'), ('Burst Time', '16s / 16s')],
              tabs=('General', 'Advanced', 'Statistics', 'Traffic', 'Total', 'Total Statistics'), tab='General', y=250),
     hl=('Target', 'Max Limit (up / down)', 'Burst Limit', 'Burst Threshold', 'Burst Time'))
shot('mtcna-10-b-pcq-type', 'Office-GW', 'Queues',
     win=dict(title='Queue List', tabs=('Simple Queues', 'Interface Queues', 'Queue Tree', 'Queue Types'), tab='Queue Types',
              cols=[('Type Name', 170), ('Kind', 100), ('Rate', 100), ('Classifier', 160)],
              rows=[['default', 'pfifo', '', ''], ['pcq-download-default', 'pcq', '0', 'dst-address'], ['pcq-upload-default', 'pcq', '0', 'src-address']], h=230, w=840),
     dlg=dict(title='New Queue Type', fields=[('Type Name', 'pcq-down-2M'), ('Kind', 'pcq', 'drop'), ('Rate', '2M'), ('Classifier', 'Dst. Address', 'check'),
                                              ('Limit', '50'), ('Total Limit', '2000')], y=330), hl=('Type Name', 'Kind', 'Rate', 'Classifier'))
shot('mtcna-10-c-queue-list', 'Office-GW', 'Queues',
     win=dict(title='Queue List', tabs=('Simple Queues', 'Interface Queues', 'Queue Tree', 'Queue Types'), tab='Simple Queues',
              cols=[('#', 30), ('Name', 130), ('Target', 170), ('Max Limit', 110), ('Queue Type', 170), ('Rate (down)', 100)],
              rows=[['0', 'boss-pc', '192.168.88.10', '5M/10M', 'default-small', '7.8 Mbps'], ['1', 'accounts', '192.168.88.0/26', '10M/20M', 'default-small', '12.1 Mbps'],
                    ['2', ';; accounts-pc', '192.168.88.0/26', '', 'pcq-up/pcq-down', '12.1 Mbps'], ['3', 'guests', '192.168.89.0/24', '', 'pcq 1M/2M', '5.9 Mbps']], w=840, h=260),
     note=('Green = under limit, yellow = near, red = at the limit.', ['Rate shows live traffic; open Statistics to see dropped packets.'], (420, 450)))

# ---------------------------------------------------------------- Lab 11
make('mtcna-lab-11-ppp-pppoe-server-client', 'MTCNA Lab 11', 'PPP: PPPoE server and client', 'IP pool, PPP profile with speed limit, secrets and a customer router',
     {'up': N('cloud', 1390, 450, text='Upstream'),
      'mt': N(MT, 1020, 450, 'ISP-PPPoE', ['ether3 · pppoe-service', 'pool 10.20.0.2–254'], lp='below'),
      'sw': N('switch', 650, 450, 'Access switch', lp='above'),
      'c1': N(MT, 300, 260, 'Cust-001', ['pppoe-client · 10M'], lp='left'),
      'c2': N(MT, 300, 650, 'Cust-002', ['pppoe-client · 20M'], lp='left')},
     [L('mt', 'up', style='wan', la='ether1'), L('sw', 'mt', lb='ether3', mid='PPPoE', mc='#34d399'), L('c1', 'sw'), L('c2', 'sw')])
PPP_TABS = ('Interface', 'PPPoE Servers', 'Secrets', 'Profiles', 'Active Connections', 'L2TP Secrets')
shot('mtcna-11-a-profile', 'ISP-PPPoE', 'PPP',
     win=dict(title='PPP', tabs=PPP_TABS, tab='Profiles', cols=[('Name', 140), ('Local Address', 130), ('Remote Address', 130), ('Rate Limit (rx/tx)', 150)],
              rows=[['default', '', '', ''], ['default-encryption', '', '', '']], h=210, w=840),
     dlg=dict(title='New PPP Profile', fields=[('Name', 'pkg-10M'), ('Local Address', '10.20.0.1', 'drop'), ('Remote Address', 'pppoe-pool', 'drop'), ('DNS Server', '10.20.0.1'),
                                               ('Rate Limit (rx/tx) (Limits tab)', '10M/10M'), ('Only One (Limits tab)', 'yes', 'drop')],
              tabs=('General', 'Protocols', 'Limits', 'Queue', 'Scripts'), tab='General', y=270),
     hl=('Name', 'Local Address', 'Remote Address', 'Rate Limit (rx/tx) (Limits tab)'))
shot('mtcna-11-b-secret', 'ISP-PPPoE', 'PPP',
     win=dict(title='PPP', tabs=PPP_TABS, tab='Secrets', cols=[('Name', 120), ('Password', 100), ('Service', 90), ('Profile', 110), ('Remote Address', 140)],
              rows=[['cust-001', '*****', 'pppoe', 'pkg-10M', '']], h=200, w=840),
     dlg=dict(title='New PPP Secret', fields=[('Name', 'cust-002'), ('Password', '••••••••'), ('Service', 'pppoe', 'drop'), ('Profile', 'pkg-20M', 'drop'), ('Remote Address', '')], y=290),
     hl=('Name', 'Password', 'Service', 'Profile'))
shot('mtcna-11-c-pppoe-server', 'ISP-PPPoE', 'PPP',
     win=dict(title='PPP', tabs=PPP_TABS, tab='PPPoE Servers', cols=[('Service', 140), ('Interface', 120), ('Max MTU', 90), ('Default Profile', 140), ('Authentication', 160)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New PPPoE Service', fields=[('Service Name', 'isp-pppoe'), ('Interface', 'ether3', 'drop'), ('Max MTU', '1480'), ('Max MRU', '1480'),
                                                 ('Default Profile', 'pkg-10M', 'drop'), ('One Session Per Host', True, 'check'), ('Authentication', 'mschap2, chap')], y=250),
     hl=('Service Name', 'Interface', 'Default Profile', 'One Session Per Host'))
shot('mtcna-11-d-active', 'ISP-PPPoE', 'PPP',
     win=dict(title='PPP', tabs=PPP_TABS, tab='Active Connections', cols=[('Name', 120), ('Service', 80), ('Caller ID', 170), ('Address', 130), ('Uptime', 110), ('Encoding', 100)],
              rows=[['cust-001', 'pppoe', '48:A9:8A:10:22:33', '10.20.0.254', '00:21:40', ''], ['cust-002', 'pppoe', '64:D1:54:AA:01:02', '10.20.0.253', '00:03:05', '']], w=840, h=210, toolbar=False),
     note=('Caller ID = the customer router\'s MAC address.', ['Each connection also creates a dynamic simple queue <pppoe-cust-001>.'], (420, 420)))

# ---------------------------------------------------------------- Lab 12
make('mtcna-lab-12-vpn-l2tp-ipsec-sstp', 'MTCNA Lab 12', 'VPN: L2TP/IPsec and SSTP', 'Staff connect from home, and a branch router joins the head office',
     {'hq': N(MT, 800, 420, 'HQ-GW', ['WAN 203.0.113.10', 'LAN 192.168.10.0/24', 'VPN 10.99.0.1'], lp='below'),
      'net': N('cloud', 800, 160, text='Internet'),
      'home': N('laptop', 300, 330, 'Staff at home', ['Windows L2TP/IPsec', 'gets 10.99.0.x'], lp='left'),
      'br': N(MT, 1300, 330, 'Branch-GW', ['l2tp-client', 'LAN 192.168.20.0/24'], lp='right')},
     [L('hq', 'net', style='wan'), L('home', 'net', style='flow', mid='L2TP/IPsec', mc='#c4b5fd'), L('br', 'net', style='flow', mid='L2TP/IPsec', mc='#c4b5fd')])
shot('mtcna-12-a-l2tp-server', 'HQ-GW', 'PPP',
     win=dict(title='PPP', tabs=PPP_TABS, tab='Interface', cols=[('Name', 150), ('Type', 140), ('Actual MTU', 100), ('Tx', 90), ('Rx', 90)], rows=[], count=0, h=180, w=840),
     btn=('L2TP Server', 96), plus=False,
     dlg=dict(title='L2TP Server', fields=[('Enabled', True, 'check'), ('Default Profile', 'vpn-profile', 'drop'), ('Authentication', 'mschap2'), ('Use IPsec', 'required', 'drop'),
                                          ('IPsec Secret', 'L2tp#Shared-Key-2026'), ('Caller ID Type', 'ip-address', 'drop')], buttons=OKC, y=270),
     hl=('Enabled', 'Default Profile', 'Use IPsec', 'IPsec Secret'))
shot('mtcna-12-b-active', 'HQ-GW', 'PPP',
     win=dict(title='PPP', tabs=PPP_TABS, tab='Active Connections', cols=[('Name', 120), ('Service', 80), ('Caller ID', 160), ('Address', 130), ('Uptime', 110), ('Encoding', 160)],
              rows=[['rahman', 'l2tp', '37.111.200.9', '10.99.0.10', '00:08:11', 'cbc(aes) + hmac(sha1)'], ['branch1', 'l2tp', '198.51.100.2', '10.99.0.2', '02:44:20', 'cbc(aes) + hmac(sha1)']],
              w=840, h=210, toolbar=False),
     note=('Encoding shows IPsec is protecting the tunnel.', ['IP → IPsec → Active Peers shows the same two peers as "established".'], (420, 420)))

# ---------------------------------------------------------------- Lab 13
make('mtcna-lab-13-monitoring-troubleshooting-tools', 'MTCNA Lab 13', 'Monitoring and troubleshooting tools', 'Ping, traceroute, Torch, graphs, SNMP, logging, Netwatch, bandwidth test and supout',
     {'mt': N(MT, 800, 420, 'Office-GW', ['Torch · Graphing · Netwatch'], lp='below'),
      'net': N('cloud', 1300, 420, text='Internet'),
      'sys': N('server', 300, 300, 'Syslog / SNMP server', ['192.168.88.5'], lp='left'),
      'pc': N('pc', 300, 620, 'Users', ['who is using the bandwidth?'], lp='left')},
     [L('mt', 'net', style='wan', la='ether1', mid='netwatch 8.8.8.8', mc='#fbbf24'), L('sys', 'mt', style='flow', mid='syslog · SNMP', mc='#c4b5fd'), L('pc', 'mt')])
shot('mtcna-13-a-torch', 'Office-GW', 'Tools', 'Torch',
     dlg=dict(title='Torch (Running)', fields=[('Interface', 'ether1', 'drop'), ('Entry Timeout', '00:00:03'), ('Collect', 'Src. Address, Dst. Address, Port', 'drop'),
                                               ('Src. Address', '0.0.0.0/0'), ('Dst. Address', '0.0.0.0/0')], buttons=('Start', 'Stop', 'Close', 'New Window'), x=380, y=90, w=760),
     hl=('Interface', 'Collect'),
     extra=[f'<rect x="384" y="330" width="752" height="160" fill="#fff" stroke="#c4cad2"/><rect x="384" y="330" width="752" height="24" fill="#e9ecef" stroke="#c4cad2"/>',
            *[t(392 + sum([130, 140, 80, 110, 120, 120][:k]), 347 + 0, c, 12, '#111827', 700) for k, c in enumerate(['Src. Address', 'Dst. Address', 'Src. Port', 'Dst. Port', 'Tx Rate', 'Rx Rate'])],
            *[t(392 + sum([130, 140, 80, 110, 120, 120][:k]), 375 + r * 24, c, 12) for r, row in enumerate([
                ['192.168.88.253', '142.250.193.78', '50122', '443 (https)', '1.2 Mbps', '38.4 Mbps'],
                ['192.168.88.254', '157.240.7.35', '61230', '443 (https)', '220 kbps', '4.1 Mbps'],
                ['192.168.88.10', '20.190.160.4', '52001', '443 (https)', '80 kbps', '640 kbps']]) for k, c in enumerate(row)],
            box(384, 361, 752, 22), mark(4, 1160, 372)],
     note=('192.168.88.253 is downloading at 38 Mbps (YouTube/Google).', ['Torch shows live traffic per address and port, like Wireshark summary.'], (420, 540)))
shot('mtcna-13-b-netwatch', 'Office-GW', 'Tools', 'Netwatch',
     win=dict(title='Netwatch', cols=[('Host', 140), ('Type', 80), ('Interval', 90), ('Status', 90), ('Since', 180)],
              rows=[['8.8.8.8', 'icmp', '00:00:10', 'up', 'Dec/01/2026 09:12:40']], h=180),
     dlg=dict(title='New Netwatch Host', fields=[('Host', '8.8.8.8'), ('Type', 'icmp', 'drop'), ('Interval', '00:00:10'), ('Timeout', '1000ms'),
                                                 ('Up (Up tab)', ':log info "ISP UP"'), ('Down (Down tab)', ':log error "ISP DOWN"')],
              tabs=('Host', 'Up', 'Down', 'Test', 'Status'), tab='Host', y=260), hl=('Host', 'Type', 'Interval', 'Down (Down tab)'))
shot('mtcna-13-c-logging', 'Office-GW', 'System', 'Logging',
     win=dict(title='Logging', tabs=('Rules', 'Actions'), tab='Actions', cols=[('Name', 140), ('Type', 100), ('Remote Address', 160)],
              rows=[['memory', 'memory', ''], ['disk', 'disk', ''], ['echo', 'echo', ''], ['remote', 'remote', '']], h=230),
     dlg=dict(title='New Log Action', fields=[('Name', 'syslog'), ('Type', 'remote', 'drop'), ('Remote Address', '192.168.88.5'), ('Remote Port', '514'), ('BSD Syslog', True, 'check')], y=320),
     hl=('Name', 'Type', 'Remote Address'))

# =====================================================================
# MTCRE
# =====================================================================
IF_TABS = ('Interface', 'Interface List', 'Ethernet', 'EoIP Tunnel', 'IP Tunnel', 'GRE Tunnel', 'VLAN', 'VRRP', 'Bonding')
OSPF_TABS = ('Instances', 'Areas', 'Area Ranges', 'Virtual Links', 'Interface Templates', 'Interfaces', 'Neighbors', 'LSA')
ROUTE_COLS = [('', 50), ('Dst. Address', 150), ('Gateway', 190), ('Distance', 70), ('Scope', 60), ('Target Scope', 100), ('Routing Table', 110)]

make('mtcre-lab-01-static-routing-ecmp', 'MTCRE Lab 1', 'Static routing in depth: /32 links, longest match and ECMP', 'Route selection, distance, summary and blackhole routes, two equal paths',
     {'r1': N(MT, 380, 480, 'R1', ['LAN 192.168.1.0/24', 'lo 10.255.0.1'], lp='left'),
      'r2': N(MT, 800, 260, 'R2', ['lo 10.255.0.2'], lp='above'),
      'r3': N(MT, 800, 700, 'R3', ['lo 10.255.0.3'], lp='below'),
      'r4': N(MT, 1220, 480, 'R4', ['LANs 172.16.0.0/16', '(172.16.1–4.0/24)'], lp='right')},
     [L('r1', 'r2', mid='10.0.0.1 ↔ 10.0.0.2 /32'), L('r1', 'r3', mid='10.0.0.5 ↔ 10.0.0.6 /32'),
      L('r2', 'r4', mid='10.0.0.9 ↔ .10'), L('r3', 'r4', mid='10.0.0.13 ↔ .14')])
shot('mtcre-01-a-ptp-address', 'R1', 'IP', 'Addresses',
     win=dict(title='Address List', cols=[('Address', 180), ('Network', 160), ('Interface', 160)], rows=[['192.168.1.1/24', '192.168.1.0', 'ether5']], h=200),
     dlg=dict(title='New Address', fields=[('Address', '10.0.0.1/32'), ('Network', '10.0.0.2'), ('Interface', 'ether1', 'drop')],
              buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'), y=290), hl=('Address', 'Network', 'Interface'),
     note=('Point-to-point addressing: our IP /32, Network = the other end.', ['No subnet is wasted; one route to 10.0.0.2 is created on ether1.'], (420, 560)))
shot('mtcre-01-b-ecmp', 'R1', 'IP', 'Routes',
     win=dict(title='Route List', cols=ROUTE_COLS, w=840, h=300,
              rows=[['DAS', '0.0.0.0/0', '10.0.0.2%ether1', '1', '30', '10', 'main'], ['DAS', '172.16.0.0/16', '10.0.0.2%ether1', '1', '30', '10', 'main'],
                    ['DAS', '172.16.0.0/16', '10.0.0.6%ether2', '1', '30', '10', 'main'], ['DAS', '172.16.3.0/24', '10.0.0.6%ether2', '1', '30', '10', 'main'],
                    ['DAC', '10.0.0.2/32', 'ether1', '0', '10', '5', 'main'], ['DAC', '10.0.0.6/32', 'ether2', '0', '10', '5', 'main']]),
     row=1, note=('Two active routes to 172.16.0.0/16 with the same distance = ECMP.', ['172.16.3.0/24 is longer (/24), so traffic to it always uses ether2.',
           'Longest prefix wins first; distance only compares routes of the same prefix.'], (420, 470)))

make('mtcre-lab-02-recursive-routing-dual-wan', 'MTCRE Lab 2', 'Dual WAN failover with recursive routing', 'Detect a dead ISP even when its gateway still answers, using scope and target-scope',
     {'mt': N(MT, 760, 500, 'Office-GW', ['LAN 192.168.10.0/24'], lp='below'),
      'i1': N(MT, 1180, 300, 'ISP-1 gateway', ['203.0.113.1'], lp='above'),
      'i2': N(MT, 1180, 700, 'ISP-2 gateway', ['198.51.100.1'], lp='below'),
      'g': N('cloud', 1480, 300, text='8.8.8.8', label=''), 'c': N('cloud', 1480, 700, text='1.1.1.1', label=''),
      'pc': N('users', 300, 500, 'Office users')},
     [L('mt', 'i1', style='wan', la='ether1', mid='primary', mc='#34d399'), L('mt', 'i2', style='wan', la='ether2', mid='backup', mc='#fb923c'),
      L('i1', 'g', style='flow'), L('i2', 'c', style='flow'), L('pc', 'mt')])
shot('mtcre-02-a-host-route', 'Office-GW', 'IP', 'Routes',
     win=dict(title='Route List', cols=ROUTE_COLS, rows=[], count=0, w=840, h=200),
     dlg=dict(title='New Route', fields=[('Dst. Address', '8.8.8.8/32'), ('Gateway', '203.0.113.1', 'drop'), ('Distance', '1'), ('Scope', '10'), ('Target Scope', '10')],
              tabs=('General', 'Attributes'), tab='General', y=290), hl=('Dst. Address', 'Gateway', 'Scope'))
shot('mtcre-02-b-recursive-default', 'Office-GW', 'IP', 'Routes',
     win=dict(title='Route List', cols=ROUTE_COLS, w=840, h=200, rows=[['AS', '8.8.8.8/32', '203.0.113.1', '1', '10', '10', 'main'], ['AS', '1.1.1.1/32', '198.51.100.1', '1', '10', '10', 'main']]),
     dlg=dict(title='New Route', fields=[('Dst. Address', '0.0.0.0/0'), ('Gateway', '8.8.8.8', 'drop'), ('Check Gateway', 'ping', 'drop'), ('Distance', '1'),
                                         ('Scope', '30'), ('Target Scope', '11')], tabs=('General', 'Attributes'), tab='General', y=290),
     hl=('Gateway', 'Check Gateway', 'Distance', 'Target Scope'))
shot('mtcre-02-c-route-list', 'Office-GW', 'IP', 'Routes',
     win=dict(title='Route List', cols=[('', 50), ('Dst. Address', 140), ('Gateway', 250), ('Distance', 70), ('Comment', 220)], w=840, h=300,
              rows=[['DAS', '0.0.0.0/0', '8.8.8.8 recursive via 203.0.113.1', '1', 'ISP-1 (checked via 8.8.8.8)'], ['DS', '0.0.0.0/0', '1.1.1.1 recursive via 198.51.100.1', '2', 'ISP-2 backup'],
                    ['DAS', '8.8.8.8/32', '203.0.113.1', '1', ''], ['S', '8.8.8.8/32', 'blackhole', '20', 'never via ISP-2'],
                    ['DAS', '1.1.1.1/32', '198.51.100.1', '1', '']]),
     row=0, note=('"recursive via" = the gateway 8.8.8.8 is reached through another route.', ['If 8.8.8.8 stops answering pings, route 0 goes inactive and ISP-2 takes over.'], (420, 480)))

make('mtcre-lab-03-policy-based-routing', 'MTCRE Lab 3', 'Policy-based routing with routing tables', 'Accounts uses ISP-2, everyone else ISP-1, with automatic fallback',
     {'mt': N(MT, 800, 500, 'Office-GW', ['table main → ISP-1', 'table via-isp2 → ISP-2'], lp='below'),
      'i1': N('cloud', 1330, 300, text='ISP-1'), 'i2': N('cloud', 1330, 700, text='ISP-2'),
      'st': N('users', 300, 330, 'Staff', ['192.168.10.0/24'], lp='left', subc='#34d399'),
      'ac': N('pc', 300, 690, 'Accounts', ['192.168.20.0/24'], lp='left', subc='#fbbf24')},
     [L('mt', 'i1', style='wan', la='ether1', mid='main', mc='#34d399'), L('mt', 'i2', style='wan', la='ether2', mid='via-isp2', mc='#fbbf24'),
      L('st', 'mt'), L('ac', 'mt')])
shot('mtcre-03-a-routing-table', 'Office-GW', 'Routing', 'Tables',
     win=dict(title='Routing Tables', cols=[('Name', 160), ('FIB', 80), ('Comment', 200)], rows=[['main', 'yes', '']], h=200),
     dlg=dict(title='New Routing Table', fields=[('Name', 'via-isp2'), ('FIB', True, 'check'), ('Comment', 'Accounts department')],
              buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Comment', 'Copy'), y=290), hl=('Name', 'FIB'))
shot('mtcre-03-b-mangle', 'Office-GW', 'IP', 'Firewall',
     win=dict(title='Firewall', tabs=FW_TABS, tab='Mangle', cols=[('#', 30), ('Action', 110), ('Chain', 90), ('Src. Address', 140), ('Dst. Address List', 140), ('New Routing Mark', 140)],
              rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Mangle Rule', fields=[('Chain', 'prerouting', 'drop'), ('Src. Address', '192.168.20.0/24'), ('Dst. Address List', '! local-nets', 'drop'),
                                               ('Action (Action tab)', 'mark routing', 'drop'), ('New Routing Mark', 'via-isp2', 'drop'), ('Passthrough', False, 'check')],
              tabs=('General', 'Advanced', 'Extra', 'Action', 'Statistics'), tab='General', y=250),
     hl=('Chain', 'Src. Address', 'Dst. Address List', 'Action (Action tab)', 'New Routing Mark'))
shot('mtcre-03-c-routing-rule', 'Office-GW', 'Routing', 'Rules',
     win=dict(title='Routing Rules', cols=[('#', 30), ('Src. Address', 150), ('Dst. Address', 150), ('Action', 160), ('Table', 120)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Routing Rule', fields=[('Src. Address', '192.168.30.0/24'), ('Dst. Address', ''), ('Routing Mark', '', 'drop'), ('Interface', '', 'drop'),
                                                ('Action', 'lookup', 'drop'), ('Table', 'via-isp2', 'drop')], y=250),
     hl=('Src. Address', 'Action', 'Table'),
     note=('Routing rule = simpler than mangle; it matches only addresses/interfaces.', ['"lookup" falls back to main if via-isp2 has no active route.'], (420, 560)))

make('mtcre-lab-04-ipip-gre-tunnels', 'MTCRE Lab 4', 'IPIP and GRE tunnels with IPsec', 'Connect two offices over the internet as if they had a private link',
     {'hq': N(MT, 380, 480, 'HQ', ['WAN 203.0.113.2', 'LAN 192.168.10.0/24'], lp='below'),
      'br': N(MT, 1220, 480, 'Branch', ['WAN 198.51.100.2', 'LAN 192.168.20.0/24'], lp='below'),
      'net': N('cloud', 800, 300, text='Internet')},
     [L('hq', 'net', style='wan'), L('br', 'net', style='wan'), L('hq', 'br', style='flow', mid='gre-branch 172.16.0.1–2/30 + IPsec', mc='#c4b5fd', tm=.5)])
shot('mtcre-04-a-ipip', 'HQ', 'Interfaces',
     win=dict(title='Interface List', tabs=IF_TABS, tab='IP Tunnel', cols=[('Name', 130), ('MTU', 70), ('Local Address', 140), ('Remote Address', 140), ('Keepalive', 100)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Interface', fields=[('Name', 'ipip-branch'), ('MTU', 'auto'), ('Local Address', '203.0.113.2'), ('Remote Address', '198.51.100.2'),
                                             ('IPsec Secret', 'Tunnel#Key-2026'), ('Keepalive', '10s,10'), ('Clamp TCP MSS', True, 'check')], tabs=('General', 'Status', 'Traffic'), tab='General', y=250),
     hl=('Name', 'Local Address', 'Remote Address', 'IPsec Secret'))
shot('mtcre-04-b-gre', 'HQ', 'Interfaces',
     win=dict(title='Interface List', tabs=IF_TABS, tab='GRE Tunnel', cols=[('Name', 130), ('MTU', 70), ('Local Address', 140), ('Remote Address', 140), ('Keepalive', 100)],
              rows=[['R gre-branch', '1476', '203.0.113.2', '198.51.100.2', '10s,10']], h=200, w=840),
     dlg=dict(title='Interface <gre-branch>', fields=[('Name', 'gre-branch'), ('Actual MTU', '1418'), ('Local Address', '203.0.113.2'), ('Remote Address', '198.51.100.2'),
                                                     ('IPsec Secret', 'Tunnel#Key-2026'), ('Keepalive', '10s,10'), ('Running', True, 'check')], tabs=('General', 'Status', 'Traffic'), tab='General', y=290),
     row=0, plus=False, hl=('Actual MTU', 'Keepalive'),
     note=('R = running: keepalives come back from the branch.', ['MTU is lower because GRE + IPsec headers are added.'], (420, 30 + 600)))

make('mtcre-lab-05-eoip-layer2-tunnel', 'MTCRE Lab 5', 'EoIP: one Layer 2 network across two sites', 'Bridge a remote office into the same subnet, and carry VLANs over the tunnel',
     {'hq': N(MT, 380, 480, 'HQ', ['WAN 203.0.113.2', 'bridge-lan 192.168.10.1/24'], lp='below'),
      'br': N(MT, 1220, 480, 'Warehouse', ['WAN 198.51.100.2', 'bridge-lan (no IP)'], lp='below'),
      'net': N('cloud', 800, 300, text='Internet'),
      'p1': N('pc', 140, 730, 'HQ PC', ['192.168.10.20']), 'p2': N('pc', 1460, 730, 'Warehouse PC', ['192.168.10.150 (DHCP from HQ)'])},
     [L('hq', 'net', style='wan'), L('br', 'net', style='wan'), L('hq', 'br', style='flow', mid='eoip tunnel-id 100 (Layer 2)', mc='#c4b5fd', tm=.5),
      L('hq', 'p1'), L('br', 'p2')])
shot('mtcre-05-a-eoip', 'HQ', 'Interfaces',
     win=dict(title='Interface List', tabs=IF_TABS, tab='EoIP Tunnel', cols=[('Name', 130), ('MTU', 70), ('Local Address', 140), ('Remote Address', 140), ('Tunnel ID', 90)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Interface', fields=[('Name', 'eoip-warehouse'), ('MTU', '1500'), ('Local Address', '203.0.113.2'), ('Remote Address', '198.51.100.2'),
                                             ('Tunnel ID', '100'), ('IPsec Secret', 'Eoip#Key-2026'), ('Keepalive', '10s,10')], tabs=('General', 'Status', 'Traffic'), tab='General', y=250),
     hl=('Name', 'MTU', 'Remote Address', 'Tunnel ID', 'IPsec Secret'))
shot('mtcre-05-b-bridge-port', 'HQ', 'Bridge',
     win=dict(title='Bridge', tabs=('Bridge', 'Ports', 'Port Extensions', 'VLANs', 'MSTIs', 'Port MST Overrides', 'Filters', 'NAT', 'Hosts', 'MDB'), tab='Hosts',
              cols=[('MAC Address', 170), ('On Interface', 150), ('Bridge', 100), ('Flags', 60), ('Age', 70)],
              rows=[['B4:2E:99:0C:44:7E', 'ether2', 'bridge-lan', 'H', '10s'], ['00:0C:29:5E:A1:77', 'eoip-warehouse', 'bridge-lan', '', '3s'],
                    ['D4:CA:6D:2E:11:4B', 'bridge-lan', 'bridge-lan', 'L', '']], w=840, h=220, toolbar=False),
     row=1, note=('The warehouse PC\'s MAC is learned on the EoIP tunnel port.', ['Both sites are one broadcast domain: one subnet, one DHCP server.'], (420, 420)))

make('mtcre-lab-06-wireguard-site-to-site', 'MTCRE Lab 6', 'WireGuard site-to-site VPN', 'Fast, modern RouterOS v7 VPN between head office and a branch',
     {'hq': N(MT, 380, 480, 'HQ', ['WAN 203.0.113.2', 'LAN 192.168.10.0/24', 'wg 10.255.255.1'], lp='below'),
      'br': N(MT, 1220, 480, 'Branch', ['WAN dynamic (behind NAT)', 'LAN 192.168.20.0/24', 'wg 10.255.255.2'], lp='below'),
      'net': N('cloud', 800, 300, text='Internet')},
     [L('hq', 'net', style='wan'), L('br', 'net', style='wan'), L('hq', 'br', style='flow', mid='wireguard UDP 13231', mc='#c4b5fd', tm=.5)])
shot('mtcre-06-a-wg-interface', 'HQ', 'WireGuard',
     win=dict(title='WireGuard', tabs=('WireGuard', 'Peers'), tab='WireGuard', cols=[('Name', 120), ('MTU', 70), ('Listen Port', 100), ('Public Key', 380)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Interface', fields=[('Name', 'wg-s2s'), ('MTU', '1420'), ('Listen Port', '13231'), ('Private Key', '(generated automatically)'),
                                             ('Public Key', 'hQ7c1mZ3...gk9Y=')], tabs=('General', 'Status', 'Traffic'), tab='General', y=250),
     hl=('Name', 'Listen Port', 'Public Key'),
     note=('Copy the Public Key: the branch needs it. Never share the private key.', [], (420, 560)))
shot('mtcre-06-b-wg-peer', 'HQ', 'WireGuard',
     win=dict(title='WireGuard', tabs=('WireGuard', 'Peers'), tab='Peers', cols=[('Interface', 100), ('Public Key', 200), ('Endpoint', 150), ('Allowed Address', 200), ('Last Handshake', 110)],
              rows=[], count=0, h=180, w=840),
     dlg=dict(title='New WireGuard Peer', fields=[('Name', 'branch'), ('Interface', 'wg-s2s', 'drop'), ('Public Key', 'Br4nch9Kx...2pQ='), ('Endpoint', ''), ('Endpoint Port', ''),
                                                  ('Allowed Address', '10.255.255.2/32, 192.168.20.0/24'), ('Persistent Keepalive', '')], y=250),
     hl=('Interface', 'Public Key', 'Allowed Address'))

make('mtcre-lab-07-ospf-single-area', 'MTCRE Lab 7', 'OSPF in a single area (RouterOS v7)', 'Instance, area, interface templates, network types, DR/BDR, passive and cost',
     {'r1': N(MT, 400, 330, 'R1', ['router-id 10.255.0.1'], lp='above'), 'r2': N(MT, 1200, 330, 'R2', ['router-id 10.255.0.2'], lp='above'),
      'r3': N(MT, 400, 690, 'R3', ['router-id 10.255.0.3', 'LAN 192.168.3.0/24'], lp='below'), 'r4': N(MT, 1200, 690, 'R4', ['router-id 10.255.0.4', 'LAN 192.168.4.0/24'], lp='below'),
      'sw': N('switch', 800, 330, 'Core switch', ['10.0.0.0/24 broadcast'], lp='above')},
     [L('r1', 'sw', la='ether1 .1'), L('r2', 'sw', la='ether1 .2'), L('r1', 'r3', mid='ptp 10.1.13.0/30'), L('r2', 'r4', mid='ptp 10.1.24.0/30'),
      L('r3', 'r4', mid='ptp 10.1.34.0/30')],
     [dict(box=(140, 220, 1320, 640), label='OSPF area 0 (backbone)', color='#22d3ee')])
shot('mtcre-07-a-template', 'R1', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='Interface Templates', cols=[('Interfaces', 110), ('Networks', 150), ('Area', 100), ('Type', 90), ('Cost', 60), ('Priority', 70), ('Passive', 70)],
              rows=[['lo', '', 'backbone', 'broadcast', '1', '128', 'yes']], h=200, w=840),
     dlg=dict(title='New OSPF Interface Template', fields=[('Interfaces', 'ether2', 'drop'), ('Networks', ''), ('Area', 'backbone', 'drop'), ('Type', 'ptp', 'drop'),
                                                          ('Cost', '10'), ('Priority', '128'), ('Passive', False, 'check')], tabs=('General', 'Authentication', 'Timers'), tab='General', y=280),
     hl=('Interfaces', 'Area', 'Type', 'Cost'))
shot('mtcre-07-b-neighbors', 'R1', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='Neighbors', cols=[('Instance', 80), ('Area', 90), ('Address', 110), ('Router ID', 110), ('State', 70), ('Role', 90), ('Adjacency', 90)],
              rows=[['ospf-1', 'backbone', '10.0.0.2', '10.255.0.2', 'Full', 'DR', '00:12:40'], ['ospf-1', 'backbone', '10.1.13.2', '10.255.0.3', 'Full', 'ptp', '00:12:31']],
              h=220, w=840, toolbar=False),
     row=0, note=('On the switch segment R2 is DR (highest router ID, same priority).', ['On ptp links there is no DR/BDR election, so they come up faster.'], (420, 440)))
shot('mtcre-07-c-interfaces', 'R1', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='Interfaces', cols=[('Address', 140), ('Area', 90), ('Type', 90), ('State', 90), ('Cost', 60), ('Priority', 70), ('DR', 110)],
              rows=[['10.0.0.1%ether1', 'backbone', 'broadcast', 'bdr', '10', '128', '10.0.0.2'], ['10.1.13.1%ether2', 'backbone', 'ptp', 'ptp', '10', '128', ''],
                    ['10.255.0.1%lo', 'backbone', 'broadcast', 'passive', '1', '128', '']], h=230, w=840, toolbar=False),
     note=('State: dr / bdr / drother on broadcast, ptp on point-to-point,', ['passive on interfaces that are advertised but send no hellos.'], (420, 440)))

make('mtcre-lab-08-ospf-multi-area-stub-nssa', 'MTCRE Lab 8', 'Multi-area OSPF: ABR, summarization, stub and NSSA', 'Smaller routing tables in branches; summarise areas at the ABR',
     {'core': N(MT, 800, 330, 'CORE (ABR)', ['area 0 + area 1 + area 2'], lp='above'),
      'a1': N(MT, 330, 640, 'BR-1', ['area 1 (stub)', 'LANs 10.1.0.0/16'], lp='below'),
      'a2': N(MT, 1270, 640, 'BR-2 (ASBR)', ['area 2 (nssa)', 'static 172.20.0.0/16'], lp='below'),
      'dc': N(MT, 800, 700, 'DC', ['area 0', 'servers 10.0.50.0/24'], lp='below')},
     [L('core', 'a1', mid='area 1'), L('core', 'a2', mid='area 2'), L('core', 'dc', mid='area 0')])
shot('mtcre-08-a-area-stub', 'CORE', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='Areas', cols=[('Name', 130), ('Instance', 100), ('Area ID', 120), ('Type', 100), ('Default Cost', 110)],
              rows=[['backbone', 'ospf-1', '0.0.0.0', 'default', '']], h=200, w=840),
     dlg=dict(title='New OSPF Area', fields=[('Name', 'area1'), ('Instance', 'ospf-1', 'drop'), ('Area ID', '0.0.0.1'), ('Type', 'stub', 'drop'), ('Default Cost', '10'),
                                             ('No Summaries', True, 'check')], y=280), hl=('Area ID', 'Type', 'No Summaries'))
shot('mtcre-08-b-area-range', 'CORE', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='Area Ranges', cols=[('Area', 120), ('Prefix', 160), ('Advertise', 100), ('Cost', 80)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New OSPF Area Range', fields=[('Area', 'area1', 'drop'), ('Prefix', '10.1.0.0/16'), ('Advertise', True, 'check'), ('Cost', 'calculated')], y=260),
     hl=('Area', 'Prefix', 'Advertise'),
     note=('Area 0 now sees one route 10.1.0.0/16 instead of every BR-1 subnet.', ['A flapping LAN in area 1 no longer causes SPF runs in area 0.'], (420, 500)))
shot('mtcre-08-c-lsa', 'CORE', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='LSA', cols=[('Area', 90), ('Type', 110), ('ID', 130), ('Originator', 120), ('Age', 60), ('Sequence', 110)],
              rows=[['backbone', 'router', '10.255.0.1', '10.255.0.1', '312', '0x80000012'], ['backbone', 'summary-network', '10.1.0.0', '10.255.0.1', '301', '0x80000002'],
                    ['area1', 'summary-network', '0.0.0.0', '10.255.0.1', '301', '0x80000001'], ['area2', 'nssa-external', '172.20.0.0', '10.255.0.12', '220', '0x80000003'],
                    ['', 'external', '172.20.0.0', '10.255.0.1', '219', '0x80000001']], h=280, w=840, toolbar=False),
     note=('Type 3 summary 10.1.0.0 = the area range. Type 7 nssa-external from BR-2', ['is translated by the ABR into a type 5 external for the rest of the network.'], (420, 460)))

make('mtcre-lab-09-ospf-redistribution-filters-auth', 'MTCRE Lab 9', 'OSPF redistribution, routing filters and authentication', 'Default route origination, static and connected redistribution, filter chains and MD5/SHA keys',
     {'edge': N(MT, 1180, 480, 'EDGE', ['default route to ISP', 'originate-default'], lp='below'),
      'r1': N(MT, 640, 480, 'R1', ['area 0'], lp='below'),
      'r2': N(MT, 260, 480, 'R2', ['connected 172.31.0.0/24', 'lab net (filtered)'], lp='below'),
      'net': N('cloud', 1480, 480, text='ISP')},
     [L('edge', 'net', style='wan'), L('r1', 'edge', mid='auth sha256', mc='#34d399'), L('r2', 'r1', mid='auth sha256', mc='#34d399')])
shot('mtcre-09-a-instance', 'EDGE', 'Routing', 'OSPF',
     win=dict(title='OSPF', tabs=OSPF_TABS, tab='Instances', cols=[('Name', 110), ('Version', 70), ('Router ID', 120), ('Originate Default', 140), ('Redistribute', 140)],
              rows=[['ospf-1', '2', '10.255.0.9', 'never', '']], h=200, w=840),
     dlg=dict(title='OSPF Instance <ospf-1>', fields=[('Name', 'ospf-1'), ('Router ID', '10.255.0.9', 'drop'), ('Originate Default', 'if-installed', 'drop'),
                                                     ('Redistribute', 'static', 'drop'), ('In Filter Chain', '', 'drop'), ('Out Filter Chain', 'ospf-out', 'drop')], y=280),
     row=0, plus=False, hl=('Originate Default', 'Redistribute', 'Out Filter Chain'))
shot('mtcre-09-b-filter', 'R2', 'Routing', 'Filters',
     win=dict(title='Route Filters', tabs=('Rules', 'Select Rules', 'Num Lists', 'Community Lists'), tab='Rules', cols=[('Chain', 120), ('Rule', 560)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Routing Filter Rule', fields=[('Chain', 'ospf-out'), ('Rule', 'if (dst in 172.31.0.0/16) { reject; } else { accept; }')], buttons=('OK', 'Cancel', 'Apply', 'Disable', 'Copy'),
              y=270, x=390, w=780), hl=('Chain', 'Rule'))
shot('mtcre-09-c-auth', 'R1', 'Routing', 'OSPF',
     dlg=dict(title='OSPF Interface Template <ether1>', fields=[('Auth.', 'sha256', 'drop'), ('Auth. Key', 'Ospf#Area0-Key'), ('Auth. ID', '1')],
              tabs=('General', 'Authentication', 'Timers'), tab='Authentication', x=420, y=200), hl=('Auth.', 'Auth. Key', 'Auth. ID'),
     note=('Use the same Auth., key and key ID on both ends of the link.', ['A mismatch keeps the neighbor down: check the Log for "auth" messages.'], (420, 460)))

make('mtcre-lab-10-vrrp-gateway-redundancy', 'MTCRE Lab 10', 'VRRP: two routers, one gateway address', 'If the master router fails, the backup takes over the gateway in about 3 seconds',
     {'m': N(MT, 520, 320, 'GW-A (master)', ['192.168.10.2', 'priority 200'], lp='above'),
      'b': N(MT, 1080, 320, 'GW-B (backup)', ['192.168.10.3', 'priority 100'], lp='above'),
      'sw': N('switch', 800, 560, 'LAN switch', ['virtual IP 192.168.10.1'], lp='right'),
      'pc': N('users', 800, 780, 'Users', ['gateway 192.168.10.1'], lp='right'),
      'net': N('cloud', 800, 150, text='Internet')},
     [L('m', 'sw'), L('b', 'sw'), L('sw', 'pc'), L('m', 'net', style='wan'), L('b', 'net', style='wan')])
shot('mtcre-10-a-vrrp', 'GW-A', 'Interfaces',
     win=dict(title='Interface List', tabs=IF_TABS, tab='VRRP', cols=[('Name', 110), ('Interface', 110), ('VRID', 60), ('Priority', 70), ('Version', 70), ('State', 90)], rows=[], count=0, h=180, w=840),
     dlg=dict(title='New Interface', fields=[('Name', 'vrrp-lan'), ('Interface', 'bridge-lan', 'drop'), ('VRID', '10'), ('Priority', '200'), ('Interval', '1s'),
                                             ('Preemption Mode', True, 'check'), ('Version', '3', 'drop')], tabs=('General', 'VRRP', 'Status'), tab='VRRP', y=250),
     hl=('Interface', 'VRID', 'Priority', 'Preemption Mode'))
shot('mtcre-10-b-state', 'GW-B', 'Interfaces',
     win=dict(title='Interface List', tabs=IF_TABS, tab='VRRP', cols=[('Name', 110), ('Interface', 110), ('VRID', 60), ('Priority', 70), ('Version', 70), ('State', 90)],
              rows=[['R vrrp-lan', 'bridge-lan', '10', '100', '3', 'master']], h=200, w=840, toolbar=False),
     row=0, note=('GW-A was switched off: GW-B is now master and owns 192.168.10.1.', ['Users keep working; when GW-A returns (priority 200) it takes over again.'], (420, 400)))

print('MTCNA/MTCRE pictures written')
