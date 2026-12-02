#!/usr/bin/env python3
"""Hero illustrations and step screens for the IT Support lab series.
Drawn illustrations (not photos/screenshots); red numbers show the click order.
Output: images/blog/it/*.svg
Run from the repo root: python3 tools/make_itsupport_images.py"""
import os, sys, html
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make_marketing_images as mk

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'images', 'blog', 'it')
os.makedirs(OUT, exist_ok=True)
F = "Segoe UI, Roboto, Arial, sans-serif"
esc = lambda s: html.escape(str(s), quote=True)

def t(x, y, s, size=16, fill='#1f2937', w=400, anchor='start', font=F):
    return f'<text x="{x}" y="{y}" font-family="{font}" font-size="{size}" font-weight="{w}" fill="{fill}" text-anchor="{anchor}">{esc(s)}</text>'

def screen(*a, **k):
    old = mk.OUT; mk.OUT = OUT
    try: mk.screen(*a, **k)
    finally: mk.OUT = old

# ---------------- component icons (simple, clean) ----------------
def mon(x, y, s=1, on='#1e3a8a'):
    w, h = 150*s, 95*s
    return (f'<g><rect x="{x-w/2}" y="{y-h/2}" width="{w}" height="{h}" rx="8" fill="#1f2937"/>'
            f'<rect x="{x-w/2+7}" y="{y-h/2+7}" width="{w-14}" height="{h-14}" rx="3" fill="{on}"/>'
            f'<rect x="{x-14*s}" y="{y+h/2}" width="{28*s}" height="{14*s}" fill="#374151"/>'
            f'<rect x="{x-34*s}" y="{y+h/2+12*s}" width="{68*s}" height="{7*s}" rx="3" fill="#374151"/></g>')
def tower(x, y, s=1):
    w, h = 54*s, 120*s
    g = [f'<rect x="{x-w/2}" y="{y-h/2}" width="{w}" height="{h}" rx="7" fill="#111827" stroke="#334155" stroke-width="2"/>']
    for k in range(3): g.append(f'<rect x="{x-w/2+8}" y="{y-h/2+12+k*11}" width="{w-16}" height="5" rx="2" fill="#475569"/>')
    g.append(f'<circle cx="{x}" cy="{y+10}" r="7" fill="#1e293b" stroke="#64748b"/><circle cx="{x}" cy="{y+10}" r="2.5" fill="#22d3ee"/>')
    return '<g>'+''.join(g)+'</g>'
def laptop(x, y, s=1, on='#2563eb'):
    w, h = 150*s, 92*s
    return (f'<g><rect x="{x-w/2}" y="{y-h/2}" width="{w}" height="{h}" rx="7" fill="#1f2937"/>'
            f'<rect x="{x-w/2+7}" y="{y-h/2+7}" width="{w-14}" height="{h-14}" rx="3" fill="{on}"/>'
            f'<path d="M{x-w/2-14} {y+h/2+14} H{x+w/2+14} L{x+w/2} {y+h/2} H{x-w/2} Z" fill="#374151"/></g>')
def usb(x, y, s=1, c='#16a34a'):
    return (f'<g><rect x="{x-14*s}" y="{y-34*s}" width="{28*s}" height="{54*s}" rx="6" fill="{c}"/>'
            f'<rect x="{x-9*s}" y="{y+16*s}" width="{18*s}" height="{20*s}" rx="2" fill="#9ca3af"/>'
            f'<rect x="{x-6*s}" y="{y-24*s}" width="{12*s}" height="{30*s}" rx="2" fill="#dcfce7"/></g>')
def printer(x, y, s=1):
    w = 120*s
    return (f'<g><rect x="{x-w/2}" y="{y-10*s}" width="{w}" height="{55*s}" rx="8" fill="#e5e7eb" stroke="#9ca3af" stroke-width="2"/>'
            f'<rect x="{x-w/2+14}" y="{y-34*s}" width="{w-28}" height="{30*s}" rx="4" fill="#cbd5e1"/>'
            f'<rect x="{x-w/2+20}" y="{y-54*s}" width="{w-40}" height="{24*s}" rx="2" fill="#fff" stroke="#94a3b8"/>'
            f'<rect x="{x-w/2+14}" y="{y+22*s}" width="{w-28}" height="{10*s}" rx="2" fill="#fff" stroke="#94a3b8"/>'
            f'<circle cx="{x+w/2-16}" cy="{y+4*s}" r="4" fill="#22c55e"/></g>')
def camera(x, y, s=1, c='#334155'):
    return (f'<g><rect x="{x-40*s}" y="{y-16*s}" width="{72*s}" height="{32*s}" rx="16" fill="{c}"/>'
            f'<circle cx="{x+30*s}" cy="{y}" r="15*s" fill="#0f172a" stroke="#64748b" stroke-width="2"/>'.replace('15*s',str(15*s))
            + f'<circle cx="{x+30*s}" cy="{y}" r="{7*s}" fill="#1e40af"/>'
            f'<rect x="{x-6*s}" y="{y+16*s}" width="{10*s}" height="{18*s}" fill="#475569"/>'
            f'<rect x="{x-24*s}" y="{y+32*s}" width="{46*s}" height="{8*s}" rx="3" fill="#334155"/></g>')
def nvr(x, y, s=1):
    w = 160*s
    g = [f'<rect x="{x-w/2}" y="{y-24*s}" width="{w}" height="{48*s}" rx="7" fill="#1f2937" stroke="#334155" stroke-width="2"/>']
    for k in range(4): g.append(f'<circle cx="{x-w/2+24+k*22}" cy="{y}" r="4" fill="#22d3ee"/>')
    g.append(f'<rect x="{x+w/2-40}" y="{y-10*s}" width="{30*s}" height="{20*s}" rx="3" fill="#0f172a"/>')
    return '<g>'+''.join(g)+'</g>'
def hdd(x, y, s=1):
    return (f'<g><rect x="{x-34*s}" y="{y-24*s}" width="{68*s}" height="{48*s}" rx="6" fill="#64748b" stroke="#334155" stroke-width="2"/>'
            f'<circle cx="{x}" cy="{y}" r="{16*s}" fill="#94a3b8" stroke="#475569"/><circle cx="{x}" cy="{y}" r="4" fill="#334155"/></g>')
def router(x, y, s=1):
    return (f'<g><rect x="{x-50*s}" y="{y-6*s}" width="{100*s}" height="{30*s}" rx="6" fill="#0f766e" stroke="#ccfbf1" stroke-width="2"/>'
            f'<line x1="{x-20*s}" y1="{y-6*s}" x2="{x-20*s}" y2="{y-30*s}" stroke="#334155" stroke-width="3"/>'
            f'<line x1="{x+20*s}" y1="{y-6*s}" x2="{x+20*s}" y2="{y-30*s}" stroke="#334155" stroke-width="3"/></g>')
ICONS = {'mon': mon, 'tower': tower, 'laptop': laptop, 'usb': usb, 'printer': printer,
         'camera': camera, 'nvr': nvr, 'hdd': hdd, 'router': router}

def scene(name, title, sub, items, links=(), zones=(), w=1600, h=900):
    """items: list of (type,x,y,label,sublabel,scale). links: (x1,y1,x2,y2,color,label)."""
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" role="img" aria-label="{esc(title)}">',
         '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#eef2f9"/><stop offset="1" stop-color="#dfe7f5"/></linearGradient>'
         '<filter id="sh" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="8" stdDeviation="10" flood-color="#334155" flood-opacity=".25"/></filter></defs>',
         f'<rect width="{w}" height="{h}" fill="url(#bg)"/>',
         f'<rect x="60" y="48" width="6" height="74" rx="3" fill="#2563eb"/>',
         t(88, 86, title, 40, '#0f172a', 800), t(88, 120, sub, 21, '#475569', 500)]
    for z in zones:
        zx, zy, zw, zh, zc, zl = z
        s.append(f'<rect x="{zx}" y="{zy}" width="{zw}" height="{zh}" rx="18" fill="{zc}" fill-opacity=".08" stroke="{zc}" stroke-opacity=".5" stroke-width="2" stroke-dasharray="9 7"/>')
        s.append(t(zx+18, zy+30, zl, 18, zc, 700))
    for x1, y1, x2, y2, col, lab in links:
        s.append(f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{col}" stroke-width="4"/>')
        if lab:
            mx, my = (x1+x2)/2, (y1+y2)/2
            wpx = len(lab)*8.6+20
            s.append(f'<rect x="{mx-wpx/2}" y="{my-15}" width="{wpx}" height="28" rx="14" fill="#fff" stroke="{col}" stroke-width="1.5"/>'+t(mx, my+5, lab, 14, '#334155', 600, 'middle'))
    for it in items:
        typ, x, y, lab, sub2, sc = (it + (1,))[:6]
        s.append(f'<g filter="url(#sh)">{ICONS[typ](x, y, sc)}</g>')
        if lab: s.append(t(x, y+78*sc, lab, 19, '#0f172a', 700, 'middle'))
        if sub2: s.append(t(x, y+78*sc+22, sub2, 15, '#64748b', 500, 'middle'))
    s.append('</svg>')
    with open(os.path.join(OUT, name+'.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(s))

def bios(name, title, rows, note=None, marks=()):
    """A dark BIOS/boot-menu style screen."""
    w, h = 1400, 820
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}">',
         f'<rect width="{w}" height="{h}" rx="10" fill="#0a1a3a"/>',
         f'<rect x="0" y="0" width="{w}" height="54" fill="#13214d"/>', t(28, 36, title, 22, '#67e8f9', 800, 'start', 'Consolas, monospace')]
    y = 110; pos = {}
    for i, (k, v, hl) in enumerate(rows):
        col = '#fde047' if hl else '#cbd5e1'
        if hl: s.append(f'<rect x="40" y="{y-26}" width="{w-80}" height="34" fill="#1d4ed8" fill-opacity=".4"/>')
        s.append(t(70, y, k, 20, col, 700 if hl else 400, 'start', 'Consolas, monospace'))
        s.append(t(w-70, y, v, 20, col, 400, 'end', 'Consolas, monospace'))
        pos[k] = (40, y-26, w-80, 34)
        y += 40
    s.append(f'<rect x="0" y="{h-50}" width="{w}" height="50" fill="#13214d"/>'+t(28, h-20, "↑↓ Select   Enter: Confirm   F10: Save & Exit   Esc: Back", 16, '#94a3b8', 400, 'start', 'Consolas, monospace'))
    for n, key in enumerate(marks, 1):
        x0, y0, ww, hh = pos[key]
        s.append(f'<rect x="{x0-4}" y="{y0-4}" width="{ww+8}" height="{hh+8}" rx="5" fill="none" stroke="#f87171" stroke-width="3"/>'+mk.mark(n, x0-18, y0+hh/2) if False else f'<rect x="{x0-4}" y="{y0-4}" width="{ww+8}" height="{hh+8}" rx="5" fill="none" stroke="#f87171" stroke-width="3"/><circle cx="{x0-16}" cy="{y0+hh/2}" r="15" fill="#dc2626" stroke="#fff" stroke-width="3"/>'+t(x0-16, y0+hh/2+5, str(n), 15, '#fff', 800, 'middle'))
    if note:
        ny = h-110-len(note[1])*22
        s.append(f'<rect x="70" y="{ny}" width="900" height="{40+len(note[1])*22}" rx="10" fill="#020617"/>'+t(94, ny+28, note[0], 15, '#e2e8f0', 700))
        for k, ln in enumerate(note[1]): s.append(t(94, ny+52+k*22, ln, 14, '#94a3b8'))
    s.append('</svg>')
    with open(os.path.join(OUT, name+'.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(s))

# ===================== brand colours =====================
WIN, UBU, SRV, OUTL, AV, NVRc, PRN, RUF = '#0078d4', '#e95420', '#0b5394', '#0f6cbd', '#107c10', '#0ea5e9', '#2563eb', '#1e40af'
GREY = '#475569'

# ---- Lab 1: basic computer hardware
scene('it-lab-01-basic-computer', 'A desktop computer and its parts', 'How the pieces connect before the first power-on',
      [('mon', 760, 300, 'Monitor', 'HDMI / DisplayPort', 1.1), ('tower', 420, 420, 'CPU case (tower)', 'PSU, motherboard, RAM, SSD', 1.3),
       ('router', 1180, 560, 'Router', 'internet', 0.9)],
      links=[(540, 430, 680, 320, '#1e3a8a', 'video'), (470, 500, 760, 640, '#334155', 'keyboard/mouse (USB)'), (470, 470, 1130, 560, '#0f766e', 'LAN')],
      zones=[(300, 230, 980, 560, '#2563eb', 'Office workstation')])
screen('it-lab-01-b-first-boot', 'POST screen', 'first power-on self-test', '#0a1a3a', dark=True,
       title='First power-on: POST', blocks=[dict(t='code', lines=['American Megatrends / UEFI', 'CPU: Intel Core i5   3.40 GHz', 'Memory: 8192 MB OK', 'Detecting drives...',
                                                                    '  SATA0: KINGSTON SSD 240GB', 'Press DEL to enter SETUP, F12 for Boot Menu'])],
       marks=['code'])

# ---- Lab 2: BIOS / UEFI boot order
bios('it-lab-02-boot-order', 'UEFI BIOS — Boot', [
    ('Boot Option #1', '[ UEFI: USB Flash Drive ]', True), ('Boot Option #2', '[ Windows Boot Manager ]', False),
    ('Boot Option #3', '[ SATA: KINGSTON SSD ]', False), ('Secure Boot', '[ Disabled for USB install ]', False),
    ('Fast Boot', '[ Disabled ]', False), ('SATA Mode', '[ AHCI ]', False)],
    note=('Set the USB first to boot the installer; set the SSD first after Windows is installed.', ['Save with F10. Disable Secure Boot only if the USB will not boot.']),
    marks=['Boot Option #1'])

# ---- Lab 3: USB bootable (Rufus)
screen('it-lab-03-rufus', 'Rufus', 'rufus.ie  ·  3.22', RUF, title='Rufus — make a bootable Windows USB',
       blocks=[dict(t='fields', items=[('Device', 'KINGSTON DataTraveler (G:) [32 GB]', 'drop'), ('Boot selection', 'windows11.iso', 'drop'),
                                       ('Partition scheme', 'GPT', 'drop'), ('Target system', 'UEFI (non CSM)', 'drop'),
                                       ('File system', 'NTFS', 'drop'), ('Volume label', 'WIN11', 'text')]),
               dict(t='buttons', items=['CLOSE', 'START'], primary='START', right=True)],
       marks=['Device', 'Boot selection', 'Partition scheme', 'btn:START'],
       note=('Rufus writes the ISO so the USB can boot the installer; everything on the USB is erased.', ['GPT + UEFI for modern PCs; MBR + BIOS for old machines. Ventoy is an alternative (copy ISOs, no re-flash).']))

# ---- Lab 4: Windows install
screen('it-lab-04-win-partition', 'Windows Setup', 'Where do you want to install Windows?', WIN, title='Windows Setup — install location',
       blocks=[dict(t='table', cols=[('Drive', 260), ('Total size', 180), ('Free space', 180), ('Type', 180)], hl=0, rows=[
           ['Drive 0 Unallocated', '238.0 GB', '238.0 GB', '—'], ['Drive 1', '931 GB', '880 GB', 'Data (keep)']]),
           dict(t='buttons', items=['Delete', 'Format', 'New', 'Next'], primary='Next', right=True)],
       marks=['row:0', 'btn:New', 'btn:Next'],
       note=('Install Windows on the SSD (Drive 0). "New" creates the partitions; Windows adds recovery/EFI/system partitions automatically.', ['Do NOT format the data drive. Pick the right drive — formatting erases it.']))
screen('it-lab-04-win-oobe', 'Windows Setup', 'Out-of-box experience', WIN, title='First boot — set up Windows',
       blocks=[dict(t='fields', items=[('Region', 'Bangladesh', 'drop'), ('Keyboard', 'US / English', 'drop'),
                                       ('Account', 'Local account (offline)', 'drop'), ('User name', 'office-pc', 'text'),
                                       ('Password', '••••••••', 'text'), ('Privacy', 'Location Off, Diagnostics Basic', 'text')])],
       marks=['Account', 'User name'],
       note=('A local account keeps things simple for a shared office PC; a Microsoft account syncs settings and BitLocker key.', ['Install drivers and updates next (Lab 5).']))

# ---- Lab 5: drivers, updates, software
screen('it-lab-05-device-manager', 'Device Manager', 'devmgmt.msc', WIN, title='Device Manager — missing drivers',
       blocks=[dict(t='table', cols=[('Device', 460), ('Status', 320)], hl=2, rows=[
           ['Display adapters — Intel UHD Graphics', 'OK', ], ['Network adapters — Realtek PCIe GbE', 'OK'],
           ['Other devices — Ethernet Controller', '~Driver missing (yellow !)'], ['Other devices — PCI Device', '~Driver missing']]),
           dict(t='text', s='Fix: install the chipset + LAN driver from the motherboard/laptop maker, then Windows Update finds the rest.', size=15)],
       marks=['row:2'])
screen('it-lab-05-windows-update', 'Settings', 'Windows Update', WIN, ['System', 'Bluetooth', 'Network', 'Apps', 'Accounts', 'Windows Update'], 'Windows Update',
       title='Windows Update', blocks=[dict(t='cards', items=[('Updates', '6 ready', 'Download & install'), ('Status', 'Up to date', 'after restart'), ('Driver updates', '2 optional', '')]),
           dict(t='text', s='Essential software: browser, 7-Zip, PDF reader, VLC, antivirus (Lab 19), and the office suite. Use winget or Ninite to install in one go.', size=15)],
       marks=['card:Updates'])

# ---- Lab 6: dual boot
scene('it-lab-06-dual-boot', 'Dual boot: Windows + Ubuntu', 'One SSD, two systems, a boot menu at startup',
      [('hdd', 800, 460, 'One SSD (238 GB)', 'shrink Windows, free space for Linux', 1.2)],
      zones=[(360, 560, 500, 120, '#0078d4', 'Windows  (C:)  ~140 GB'), (900, 560, 340, 120, '#e95420', 'Ubuntu  ~90 GB'), (1250, 560, 110, 120, '#64748b', 'swap')])
screen('it-lab-06-grub', 'GRUB boot menu', 'startup', '#0a1a3a', dark=True, title='GRUB — choose the system at boot',
       blocks=[dict(t='code', lines=['*Ubuntu', ' Advanced options for Ubuntu', ' Windows Boot Manager (on /dev/sda1)', ' UEFI Firmware Settings', '',
                                     ' Use ↑↓ to select, Enter to boot'])],
       marks=['code'], note=('GRUB appears every boot so you can pick Windows or Ubuntu.', ['Always install Windows FIRST, then Ubuntu — Ubuntu adds Windows to GRUB automatically.']))

# ---- Lab 7: Ubuntu install
screen('it-lab-07-ubuntu-install', 'Ubuntu installer', 'Installation type', UBU, title='Install Ubuntu — installation type',
       blocks=[dict(t='fields', items=[('Option', ['*Erase disk and install Ubuntu', 'Install alongside Windows', 'Something else (manual)'], 'radio'),
                                       ('Updates', 'Download updates while installing', 'check'), ('Drivers', 'Install third-party (Wi-Fi, GPU)', 'check')])],
       marks=['opt:Erase disk and install Ubuntu'],
       note=('"Erase disk" for a Linux-only machine; "Install alongside" for dual boot (Lab 6); "Something else" for manual partitions.', ['Then set region, keyboard, user name and password; reboot and remove the USB.']))

# ---- Lab 8: Windows Server
screen('it-lab-08-server-manager', 'Server Manager', 'Server Manager  ·  Dashboard', SRV, ['Dashboard', 'Local Server', 'All Servers', 'File Services', 'AD DS', 'DNS', 'DHCP'], 'Dashboard',
       title='Server Manager — after install', blocks=[dict(t='fields', items=[('Computer name', 'SRV01 (rename from WIN-xxxx)', 'text'), ('Static IP', '192.168.10.10 / 24', 'text'),
                                                                                ('Time zone', '(UTC+6) Dhaka', 'drop'), ('Remote Desktop', 'Enabled (admins)', 'check'), ('Windows Update', 'Checked', 'check')]),
           dict(t='buttons', items=['Add roles and features'], primary='Add roles and features')],
       marks=['Computer name', 'Static IP', 'btn:Add roles and features'],
       note=('After install: rename, set a static IP, time and updates, then add roles (AD DS, DNS, DHCP, File) from here.', ['See the Windows Server lab series for AD, DHCP and shares.']))

# ---- Lab 9: user accounts & passwords
screen('it-lab-09-accounts', 'Settings', 'Accounts  ·  Other users', WIN, ['System', 'Accounts', 'Network', 'Apps', 'Privacy'], 'Accounts',
       title='Accounts — other users', blocks=[dict(t='table', cols=[('Account', 300), ('Type', 200), ('Sign-in', 200)], hl=1, rows=[
           ['office-pc (you)', 'Administrator', 'password'], ['reception', 'Standard user', 'password'], ['Guest-Temp', 'Standard user', 'no password']]),
           dict(t='buttons', items=['Add account', 'Change type', 'Remove'], primary='Add account')],
       marks=['row:1', 'btn:Add account'],
       note=('Give daily users a Standard account; keep one Administrator. Create/change/remove passwords here or with the commands below.', ['netplwiz hides auto-login; lusrmgr.msc manages local users on Pro.']))
screen('it-lab-09-password-cmd', 'Command Prompt (admin)', 'cmd.exe', '#0a1a3a', dark=True, title='Manage passwords from the command line',
       blocks=[dict(t='code', lines=['C:\\> net user                       (list local accounts)',
                                     'C:\\> net user reception *            (set/change password)',
                                     'C:\\> net user reception "" /yes      (remove password)',
                                     'C:\\> net user helpdesk Str0ng#1 /add (new user)',
                                     'C:\\> net localgroup administrators helpdesk /add'])],
       marks=['code'])

# ---- Lab 10: printer setup
scene('it-lab-10-printer', 'Three ways to connect a printer', 'USB, network (IP), or shared from another PC',
      [('printer', 800, 440, 'Printer', '', 1.1), ('tower', 400, 440, 'USB directly', 'cable', 1.0),
       ('router', 1180, 300, 'Network printer', 'Wi-Fi / LAN IP', 0.9), ('laptop', 1180, 620, 'Shared from a PC', '\\\\PC\\Printer', 0.9)],
      links=[(460, 440, 740, 440, '#2563eb', 'USB'), (1130, 330, 860, 420, '#0f766e', 'LAN'), (1110, 620, 860, 470, '#7c3aed', 'share')])
screen('it-lab-10-add-printer', 'Settings', 'Bluetooth & devices  ·  Printers', PRN, title='Add a printer',
       blocks=[dict(t='fields', items=[('Add device', 'Windows found: EPSON L3250 Series', 'text'),
                                       ('If not listed', 'Add manually → By TCP/IP → 192.168.10.50', 'text'), ('Driver', 'From Windows Update / maker site', 'drop'),
                                       ('Set as default', 'Yes', 'check'), ('Test page', 'Print', 'text')])],
       marks=['Add device', 'If not listed', 'Test page'],
       note=('USB: plug in, Windows installs it. Network: add by its IP. Shared: open \\\\PC and double-click the printer.', ['Always print a test page; keep the driver from the maker for scan features.']))

# ---- Lab 11: scan / copy / troubleshooting
screen('it-lab-11-print-queue', 'Print queue', 'EPSON L3250  ·  See what is printing', PRN, title='Printer troubleshooting — the queue',
       blocks=[dict(t='table', cols=[('Document', 360), ('Status', 200), ('Owner', 200)], hl=0, rows=[
           ['Invoice-104.pdf', '~Error — paper jam', 'reception'], ['report.docx', 'Paused', 'office-pc']]),
           dict(t='text', s='Fix order: clear the stuck job (cancel all) → restart Print Spooler → check paper/ink/cable → reinstall driver.', size=15),
           dict(t='buttons', items=['Cancel all', 'Restart Spooler'], primary='Cancel all')],
       marks=['row:0', 'btn:Cancel all'],
       note=('services.msc → Print Spooler → Restart clears most "stuck printer" problems.', ['Scanning: use the maker\'s Scan app or Windows Fax and Scan; copy = scan then print.']))

# ---- Lab 12: Outlook
screen('it-lab-12-outlook', 'Outlook', 'Add Account', OUTL, title='Outlook — add an email account',
       blocks=[dict(t='fields', items=[('Email address', 'rahman@greenleaf.example', 'text'), ('Account type', ['*IMAP', 'POP', 'Exchange / Microsoft 365'], 'radio'),
                                       ('Incoming (IMAP)', 'imap.greenleaf.example : 993 (SSL)', 'text'), ('Outgoing (SMTP)', 'smtp.greenleaf.example : 465 (SSL)', 'text'),
                                       ('Password', '••••••••', 'text')]),
           dict(t='buttons', items=['Back', 'Connect'], primary='Connect', right=True)],
       marks=['opt:IMAP', 'Incoming (IMAP)', 'Outgoing (SMTP)', 'btn:Connect'],
       note=('IMAP keeps mail on the server (read on phone + PC); POP downloads and removes. Ports: IMAP 993, SMTP 465/587, both SSL.', ['Then set a signature and export a .pst backup (File → Open & Export).']))

# ---- Lab 13: shared folder / file sharing
scene('it-lab-13-shared-folder', 'Office file sharing', 'One shared folder everyone on the LAN can use',
      [('tower', 420, 440, 'File PC / server', 'shares  D:\\Office', 1.2), ('router', 800, 300, 'Switch / router', 'same network', 0.9),
       ('laptop', 1120, 360, 'Staff laptop', '\\\\FILE-PC\\Office', 0.9), ('laptop', 1120, 600, 'Reception PC', 'mapped drive Z:', 0.9)],
      links=[(480, 440, 760, 320, '#0f766e', ''), (840, 320, 1050, 370, '#0f766e', ''), (840, 340, 1050, 600, '#0f766e', '')])
screen('it-lab-13-share-dialog', 'Folder properties', 'Sharing  ·  Office', PRN, title='Share a folder on the network',
       blocks=[dict(t='fields', items=[('Share name', 'Office', 'text'), ('People', 'office-staff (group)', 'drop'),
                                       ('Permission', 'Read / Write for staff; Read for others', 'drop'), ('Network discovery', 'On (Private network)', 'check'),
                                       ('Access from a PC', '\\\\FILE-PC\\Office  →  Map network drive (Z:)', 'text')])],
       marks=['Share name', 'Permission', 'Access from a PC'],
       note=('Share + NTFS permissions both apply — the stricter one wins. Give a group, not individual users.', ['Map a drive letter so staff see it in This PC.']))

# ---- Lab 14: backup & recovery
screen('it-lab-14-backup', 'Backup', 'File History / Backup', WIN, ['System', 'Accounts', 'Update', 'Backup', 'Recovery'], 'Backup',
       title='Backup — 3-2-1 rule', blocks=[dict(t='fields', items=[('File History drive', 'External HDD (E:) 1 TB', 'drop'), ('Folders', 'Desktop, Documents, Pictures', 'text'),
                                                                     ('Frequency', 'Every hour', 'drop'), ('System image', 'Monthly to E:', 'check'), ('Offsite copy', 'OneDrive / Google Drive', 'check')]),
           dict(t='text', s='3-2-1: 3 copies, 2 media, 1 offsite. Test a restore — a backup you never restored is not a backup.', size=15, weight=700, fill='#0f172a')],
       marks=['File History drive', 'Offsite copy'])
screen('it-lab-14-recuva', 'Recuva', 'deleted file recovery', '#0891b2', title='Recover deleted files (Recuva)',
       blocks=[dict(t='table', cols=[('File', 360), ('State', 200), ('Path', 200)], hl=0, rows=[
           ['Invoice-Oct.xlsx', '~Excellent', 'D:\\Office'], ['photo_1021.jpg', 'Good', 'E:\\DCIM'], ['report.docx', '~Unrecoverable', '—']]),
           dict(t='buttons', items=['Scan', 'Recover'], primary='Recover', right=True)],
       marks=['row:0', 'btn:Recover'],
       note=('Stop using the drive immediately after deletion — new data overwrites recoverable files.', ['For a failed/physical disk, stop and use a professional service.']))

# ---- Lab 15: CCTV cameras/cabling/power
scene('it-lab-15-cctv', 'CCTV system layout', 'Cameras, cable and power to the recorder',
      [('camera', 320, 300, 'Camera 1', 'IP / PoE', 1.0), ('camera', 320, 560, 'Camera 2', '', 1.0),
       ('nvr', 900, 440, 'NVR + PoE switch', '4 ch', 1.1), ('mon', 1300, 300, 'Monitor', 'HDMI', 0.9), ('hdd', 1300, 600, 'Surveillance HDD', '2 TB', 0.9)],
      links=[(390, 300, 820, 420, '#0f766e', 'Cat6 + power (PoE)'), (390, 560, 820, 460, '#0f766e', 'Cat6'), (980, 420, 1230, 320, '#1e3a8a', 'HDMI'), (980, 460, 1270, 600, '#334155', 'SATA')],
      zones=[(260, 220, 1200, 560, '#2563eb', 'Shop / office premises')])

# ---- Lab 16: NVR/DVR setup
screen('it-lab-16-nvr', 'NVR Web UI', 'http://192.168.1.108  ·  Setup', NVRc, ['Live', 'Playback', 'Camera', 'Record', 'Network', 'Storage', 'System'], 'Record',
       title='NVR setup — channels and recording', blocks=[dict(t='table', cols=[('Channel', 120), ('Camera', 220), ('Status', 160), ('Record', 180)], hl=0, rows=[
           ['CH1', 'Front door', '!Online', 'Motion + schedule'], ['CH2', 'Counter', '!Online', 'Continuous'], ['CH3', 'Store room', '!Online', 'Motion'], ['CH4', '— (add)', 'Searching', '—']]),
           dict(t='fields', items=[('Storage', 'HDD 2 TB — overwrite when full', 'drop'), ('Record', 'Continuous + Motion, 24/7', 'drop'), ('Resolution', '1080p / 15 fps', 'drop')])],
       marks=['row:0', 'Storage', 'Record'],
       note=('Add cameras (auto/plug-and-play on PoE), set each channel\'s recording, and format the HDD before recording.', ['Set the clock/time zone — footage timestamps must be correct for evidence.']))

# ---- Lab 17: remote view mobile
screen('it-lab-17-remote', 'Mobile app', 'IP camera app  ·  Add device', NVRc, title='CCTV remote view on a phone',
       blocks=[dict(t='fields', items=[('Add by', ['*QR / Serial (P2P)', 'IP address', 'DDNS'], 'radio'), ('Device serial', 'scan QR on the NVR', 'text'),
                                       ('Username / password', 'admin / (strong)', 'text'), ('Stream', 'Sub-stream on mobile data', 'drop')])],
       marks=['opt:QR / Serial (P2P)', 'Username / password'],
       note=('P2P (QR/serial) works without port forwarding — easiest and safest for most shops.', ['Change the default password first; never leave the NVR on the internet with admin/admin.']))

# ---- Lab 18: export footage to pendrive
screen('it-lab-18-export', 'NVR Playback', 'Playback  ·  Backup / Export', NVRc, ['Live', 'Playback', 'Camera', 'Record', 'Network', 'System'], 'Playback',
       title='Export CCTV footage to a pendrive', blocks=[dict(t='fields', items=[('Channel', 'CH1 — Front door', 'drop'), ('Date / time', '2026-12-05  10:00 – 10:30', 'text'),
                                                                                   ('USB device', 'Kingston 16 GB (detected)', 'drop'), ('Format', 'MP4 (player) or native + player', 'drop'), ('File', 'CH1_1000-1030.mp4', 'text')]),
           dict(t='buttons', items=['Search', 'Backup / Export'], primary='Backup / Export', right=True)],
       marks=['Date / time', 'USB device', 'btn:Backup / Export'],
       note=('Plug the pendrive into the NVR\'s USB port, pick the camera and time range, choose MP4 and export.', ['Export the maker\'s player too if the file is native format; copy the hash/log for evidence.']))

# ---- Lab 19: antivirus / malware
screen('it-lab-19-defender', 'Windows Security', 'Virus & threat protection', AV, ['Home', 'Virus & threat', 'Firewall', 'App & browser', 'Device security'], 'Virus & threat',
       title='Antivirus and malware removal', blocks=[dict(t='cards', items=[('Real-time protection', 'On', ''), ('Last scan', 'Full — 2 threats', 'quarantined'), ('Definitions', 'Up to date', '')]),
           dict(t='table', cols=[('Threat', 420), ('Action', 200), ('Status', 160)], hl=0, rows=[
               ['Trojan:Win32/Wacatac', 'Quarantine', '!Removed'], ['PUA:Win32/Toolbar', 'Remove', '!Removed']])],
       marks=['card:Last scan', 'row:0'],
       note=('Full scan with Defender, then a second opinion with Malwarebytes; boot to Safe Mode for stubborn malware.', ['Then change passwords, update Windows, and check startup items (Lab 20).']))

# ---- Lab 20: troubleshooting & maintenance
screen('it-lab-20-taskmgr', 'Task Manager', 'Startup & performance', '#334155', title='Troubleshooting a slow PC',
       blocks=[dict(t='table', cols=[('Startup app', 360), ('Impact', 200), ('Action', 200)], hl=0, rows=[
           ['Some Updater', '~High', 'Disable'], ['Cloud Sync', 'Medium', 'Keep'], ['Chat app', '~High', 'Disable']]),
           dict(t='text', s='Checklist: disable heavy startup apps, run Disk Cleanup, check disk health (CrystalDiskInfo), 8+ GB RAM, SSD not full, scan for malware (Lab 19).', size=15),
           dict(t='flow', items=[('step', 'No boot? → check power, RAM reseat, Startup Repair'), ('step', 'Slow? → startup apps, SSD, malware'), ('step', 'Overheating? → clean fans, repaste'), ('end', 'Document the fix')])],
       marks=['row:0', 'flow:0'])
print('IT support images written')
