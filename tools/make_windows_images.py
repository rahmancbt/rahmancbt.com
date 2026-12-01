#!/usr/bin/env python3
"""Step pictures for the Windows Server labs (illustrations of the Windows
screens with numbered click markers). Output: images/blog/windows/*.svg
Run from the repo root: python3 tools/make_windows_images.py"""
import os, sys
sys.path.insert(0, os.path.dirname(__file__))
from winui import *  # noqa

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'images', 'blog', 'windows')
os.makedirs(OUT, exist_ok=True)
count = 0

def save(name, parts):
    global count
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(desktop(parts))
    count += 1

ROLES = [('Active Directory Certificate Services', False), ('Active Directory Domain Services', False), ('Active Directory Federation Services', False),
         ('DHCP Server', False), ('DNS Server', False), ('File and Storage Services (2 of 12 installed)', True), ('Hyper-V', False),
         ('Print and Document Services', False), ('Remote Desktop Services', False), ('Web Server (IIS)', False), ('Windows Server Update Services', False)]
ADD_STEPS = ['Before You Begin', 'Installation Type', 'Server Selection', 'Server Roles', 'Features', 'Confirmation', 'Results']

def roles_page(name, checked, note_lines=None, dest='DC01.office.local'):
    o, p = wizard('Add Roles and Features Wizard', 'Select server roles', ADD_STEPS, 'Server Roles', dest)
    cx, cy = p['content']
    o.append(t(cx, cy, 'Select one or more roles to install on the selected server.', 13))
    o.append(t(cx, cy + 30, 'Roles', 13, '#1f1f1f', 700))
    items = [(r, on or r == checked) for r, on in ROLES]
    c, cp = checks(cx + 10, cy + 62, items)
    o += c + callout(cp[checked], 1) + callout(p['btn:Next >'], 2, 'top')
    if note_lines:
        o += note(cx, cy + 340, 420, note_lines)
    save(name, o)

# ======================================================== Lab 1: AD DS
o, p = server_manager('Dashboard', content=[t(290, 170, 'WELCOME TO SERVER MANAGER', 14, '#0067c0', 700),
       f'<rect x="290" y="190" width="640" height="210" fill="#f3f7fc" stroke="#dbe9f8"/>', t(320, 236, '1   Configure this local server', 16, '#0067c0'),
       t(320, 276, '2   Add roles and features', 16, '#0067c0'), t(320, 316, '3   Add other servers to manage', 16, '#0067c0'), t(320, 356, '4   Create a server group', 16, '#0067c0')])
m, mp = menu_popup(890, 138, ['Add Roles and Features', 'Remove Roles and Features', 'Add Servers', 'Create Server Group', 'Server Manager Properties'], 'Add Roles and Features')
o += m + callout(p['menu:Manage'], 1) + callout(mp['Add Roles and Features'], 2)
save('01-sm-add-roles', o)

roles_page('02-adds-role', 'Active Directory Domain Services', ['Also tick "Include management tools"', 'in the pop-up, then Next to Install.'])

o, p = wizard('Active Directory Domain Services Configuration Wizard', 'Deployment Configuration',
              ['Deployment Configuration', 'Domain Controller Options', 'Additional Options', 'Paths', 'Review Options', 'Prerequisites Check', 'Installation', 'Results'],
              'Deployment Configuration')
cx, cy = p['content']
o.append(t(cx, cy, 'Select the deployment operation', 13, '#1f1f1f', 700))
r, rp = radios(cx + 10, cy + 36, [('Add a domain controller to an existing domain', False), ('Add a new domain to an existing forest', False), ('Add a new forest', True)])
o += r
o.append(t(cx, cy + 140, 'Specify the domain information for this operation', 13, '#1f1f1f', 700))
f_, fp = fields(cx, cy + 180, [('Root domain name:', 'office.local')], 160, 300)
o += f_ + callout(rp['Add a new forest'], 1) + callout(fp['Root domain name:'], 2) + callout(p['btn:Next >'], 3, 'top')
save('03-adds-new-forest', o)

o, p = mmc('Active Directory Users and Computers', [(0, 'Active Directory Users and C...'), (1, 'office.local'), (2, 'Builtin'), (2, 'Computers'), (2, 'Dhaka Office'),
           (3, 'Accounts', True), (3, 'HR'), (3, 'Sales'), (3, 'Computers'), (2, 'Domain Controllers'), (2, 'Users')],
           [('Name', 200), ('Type', 180), ('Description', 200)], [['Accounts-Staff', 'Security Group - Global', ''], ['Karim Hasan', 'User', '']], icon='#e8b339')
d, dp = dialog(420, 170, 560, 400, 'New Object - User', btns=('< Back', 'Next >', 'Cancel'), primary='Next >')
bx, by = dp['body']
d.append(t(bx, by - 8, 'Create in:  office.local/Dhaka Office/Accounts', 12, '#555'))
f_, fp = fields(bx, by + 30, [('First name:', 'Karim'), ('Last name:', 'Hasan'), ('Full name:', 'Karim Hasan'), ('User logon name:', 'karim')], 130, 260)
d += f_ + [t(bx + 400, by + 30 + 3 * 34 + 5, '@office.local', 13)]
o += d + callout(p['tree:Accounts'], 1, 'left') + callout(fp['User logon name:'], 2) + callout(dp['btn:Next >'], 3, 'top')
o += note(60, 520, 320, ['Right-click the OU → New → User', 'Then set a temporary password and tick', '"User must change password at next logon".'])
save('04-aduc-new-user', o)

# ======================================================== Lab 2: DHCP and DNS
o, p = mmc('DHCP', [(0, 'DHCP'), (1, 'dc01.office.local'), (2, 'IPv4', True), (3, 'Server Options'), (3, 'Policies'), (3, 'Filters'), (2, 'IPv6')], [('Contents of DHCP Server', 400)], [['Server Options'], ['Policies'], ['Filters']], icon='#16a34a')
d, dp = dialog(420, 150, 600, 440, 'New Scope Wizard', btns=('< Back', 'Next >', 'Cancel'), primary='Next >')
bx, by = dp['body']
d.append(t(bx, by, 'IP Address Range', 15, '#1f1f1f', 700))
d.append(t(bx, by + 22, 'You define the scope address range by identifying a set of consecutive IP addresses.', 12, '#555'))
f_, fp = fields(bx, by + 70, [('Start IP address:', '192.168.10.100'), ('End IP address:', '192.168.10.200'), ('Length:', '24'), ('Subnet mask:', '255.255.255.0')], 140, 220)
d += f_
o += d + callout(p['tree:IPv4'], 1, 'left') + callout(fp['Start IP address:'], 2, 'right') + callout(fp['End IP address:'], 3, 'right') + callout(dp['btn:Next >'], 4, 'top')
o += note(60, 470, 320, ['Right-click IPv4 → New Scope...', 'Next pages: exclusions, lease duration (8 days),', 'router 192.168.10.1, DNS 192.168.10.10.'])
save('05-dhcp-new-scope', o)

o, p = mmc('DNS Manager', [(0, 'DNS'), (1, 'DC01'), (2, 'Forward Lookup Zones'), (3, '_msdcs.office.local'), (3, 'office.local', True), (2, 'Reverse Lookup Zones'), (2, 'Conditional Forwarders')],
           [('Name', 220), ('Type', 140), ('Data', 200)], [['(same as parent folder)', 'Start of Authority (SOA)', '[23], dc01.office.local.'], ['(same as parent folder)', 'Name Server (NS)', 'dc01.office.local.'], ['dc01', 'Host (A)', '192.168.10.10'], ['PC-ACC01', 'Host (A)', '192.168.10.100']], icon='#0891b2')
d, dp = dialog(470, 180, 520, 390, 'New Host', btns=('Add Host', 'Done'), primary='Add Host')
bx, by = dp['body']
f_, fp = fields(bx, by + 10, [('Name:', 'erp'), ('FQDN:', 'erp.office.local.'), ('IP address:', '192.168.10.20')], 110, 340)
c, cpp = checks(bx, by + 140, [('Create associated pointer (PTR) record', True)])
o += d + f_ + c + callout(p['tree:office.local'], 1, 'left') + callout(fp['Name:'], 2) + callout(fp['IP address:'], 3) + callout(cpp['Create associated pointer (PTR) record'], 4) + callout(dp['btn:Add Host'], 5, 'top')
save('06-dns-new-host', o)

# ======================================================== Lab 3: shares and GPO
d, dp = dialog(300, 50, 600, 600, 'Accounts Properties', ['General', 'Sharing', 'Security', 'Previous Versions', 'Customize'], 'Security')
bx, by = dp['body']
d.append(t(bx, by, 'Object name:  D:\\Shares\\Accounts', 12))
d.append(t(bx, by + 30, 'Group or user names:', 12))
tb, tp = table(bx, by + 40, 530, [('Name', 500)], [['Domain Admins (OFFICE\\Domain Admins)'], ['SYSTEM'], ['Accounts-Staff (OFFICE\\Accounts-Staff)']], 2)
d += tb
d.append(t(bx, by + 160, 'Permissions for Accounts-Staff', 12, '#1f1f1f', 700))
d.append(t(bx + 380, by + 160, 'Allow', 12)); d.append(t(bx + 460, by + 160, 'Deny', 12))
perms = [('Full control', False), ('Modify', True), ('Read & execute', True), ('List folder contents', True), ('Read', True), ('Write', True)]
for k, (pname, on) in enumerate(perms):
    yy = by + 190 + k * 28
    d.append(t(bx + 10, yy, pname, 13))
    cb, _ = checks(bx + 388, yy, [('', on)])
    cb2, _ = checks(bx + 466, yy, [('', False)])
    d += cb + cb2
o = d + callout(dp['tab:Security'], 1, 'top') + callout(tp[2], 2, 'in') + callout((bx + 376, by + 205, 30, 26), 3, 'right')
o += note(930, 200, 250, ['Modify = read, write and', 'delete files, but not change', 'permissions or take ownership.'])
save('07-folder-ntfs-permissions', o)

o, p = mmc('Group Policy Management Editor', [(0, 'Map Accounts Drive [DC01...]'), (1, 'Computer Configuration'), (1, 'User Configuration'), (2, 'Policies'), (2, 'Preferences'), (3, 'Windows Settings'), (3, 'Drive Maps', True)],
           [('Name', 120), ('Order', 80), ('Action', 100), ('Path', 200)], [], icon='#7c3aed')
d, dp = dialog(440, 120, 580, 470, 'New Drive Properties', ['General', 'Common'], 'General')
bx, by = dp['body']
f_, fp = fields(bx, by + 10, [('Action:', 'Update', 'drop'), ('Location:', '\\\\DC01\\Accounts'), ('Label as:', 'Accounts')], 110, 360)
c, cpp = checks(bx + 110, by + 120, [('Reconnect', True)])
f2, fp2 = fields(bx, by + 170, [('Drive Letter  Use:', 'S', 'drop')], 140, 80)
o += d + f_ + c + f2 + callout(p['tree:Drive Maps'], 1, 'left') + callout(fp['Location:'], 2) + callout(fp2['Drive Letter  Use:'], 3, 'right') + callout(dp['tab:Common'], 4) + callout(dp['btn:OK'], 5, 'top')
o += note(60, 520, 340, ['Common tab → Item-level targeting', '→ Security Group = OFFICE\\Accounts-Staff', 'so only Accounts users get the S: drive.'])
save('08-gpo-drive-map', o)

# ======================================================== Lab 4: printers and OU management
o, p = mmc('Print Management', [(0, 'Print Management'), (1, 'Custom Filters'), (1, 'Print Servers'), (2, 'DC01 (local)'), (3, 'Drivers'), (3, 'Forms'), (3, 'Ports'), (3, 'Printers', True), (1, 'Deployed Printers')],
           [('Printer Name', 210), ('Queue Status', 120), ('Jobs', 60), ('Driver Name', 260)],
           [['HP-LaserJet-Accounts', 'Ready', '0', 'HP Universal Printing PCL 6'], ['Canon-Color-HR', 'Ready', '2', 'Canon Generic Plus PCL6']], sel=0, icon='#0891b2')
m, mp = menu_popup(520, 140, ['Open Printer Queue', 'Pause Printing', '-', 'List in Directory', 'Deploy with Group Policy...', 'Set Printing Defaults...', 'Manage Sharing...', 'Properties...'], 'Deploy with Group Policy...')
o += m + callout(p['tree:Printers'], 1, 'left') + callout(p['row:0'], 2, 'in') + callout(mp['Deploy with Group Policy...'], 3, 'right')
o += note(60, 470, 340, ['Right-click the printer.', 'Deploy with Group Policy pushes it to every', 'user or PC in the linked OU automatically.'])
save('09-print-management-deploy', o)

d, dp = dialog(280, 70, 640, 560, 'Deploy with Group Policy')
bx, by = dp['body']
d.append(t(bx, by, 'Printer Name:  \\\\DC01\\HP-LaserJet-Accounts', 13))
f_, fp = fields(bx, by + 44, [('GPO name:', 'Printers - Accounts')], 100, 360)
d += f_
d += buttons(bx + 470, by + 31, ['Browse...'])[0]
d.append(t(bx, by + 96, 'Deploy this printer connection to the following:', 13))
c, cpp = checks(bx + 10, by + 130, [('The users that this GPO applies to (per user)', True), ('The computers that this GPO applies to (per machine)', False)])
d += c
b, bp = buttons(bx + 470, by + 160, ['Add'])
d += b
tb, tp = table(bx, by + 210, 590, [('GPO Name', 220), ('Connection Type', 160)], [['Printers - Accounts', 'User']])
d += tb
o = d + callout(fp['GPO name:'], 1, 'left') + callout(cpp['The users that this GPO applies to (per user)'], 2) + callout(bp['Add'], 3, 'right') + callout(dp['btn:OK'], 4, 'top')
save('10-deploy-printer-gpo', o)

d, dp = dialog(260, 60, 680, 580, 'Delegation of Control Wizard', btns=('< Back', 'Next >', 'Cancel'), primary='Next >')
bx, by = dp['body']
d.append(t(bx, by, 'Tasks to Delegate', 16, '#1f1f1f', 700))
d.append(t(bx, by + 24, 'Delegate the following common tasks for OU=Dhaka Office:', 12, '#555'))
c, cpp = checks(bx + 10, by + 70, [('Create, delete, and manage user accounts', False), ('Reset user passwords and force password change at next logon', True),
                                    ('Read all user information', True), ('Create, delete and manage groups', False), ('Modify the membership of a group', False),
                                    ('Manage Group Policy links', False)], 30)
d += c
o = d + callout(cpp['Reset user passwords and force password change at next logon'], 1) + callout(cpp['Read all user information'], 2) + callout(dp['btn:Next >'], 3, 'top')
o += note(270, 470, 560, ['Example: the HR-Helpdesk group may reset staff passwords', 'in the Dhaka Office OU, but cannot delete users or change', 'Group Policy. Right-click the OU → Delegate Control...'])
save('11-ou-delegation', o)

# ======================================================== Lab 5: file server
SH_STEPS = ['Select Profile', 'Share Location', 'Share Name', 'Other Settings', 'Permissions', 'Confirmation', 'Results']
o, p = wizard('New Share Wizard', 'Select the profile for this share', SH_STEPS, 'Select Profile', 'FS01.office.local')
cx, cy = p['content']
tb, tp = table(cx, cy, 600, [('File share profile', 300)], [['SMB Share - Quick'], ['SMB Share - Advanced'], ['SMB Share - Applications'], ['NFS Share - Quick'], ['NFS Share - Advanced']], 1)
o += tb + [t(cx, cy + 170, 'Advanced adds: share owners, folder classification and quotas (needs FSRM).', 12, '#555')]
o += callout(tp[1], 1, 'in') + callout(p['btn:Next >'], 2, 'top')
o += note(cx, cy + 210, 560, ['Server Manager → File and Storage Services → Shares', '→ TASKS → New Share...'])
save('12-new-share-profile', o)

o, p = wizard('New Share Wizard', 'Configure share settings', SH_STEPS, 'Other Settings', 'FS01.office.local')
cx, cy = p['content']
c, cpp = checks(cx + 10, cy + 10, [('Enable access-based enumeration', True), ('Allow caching of share', True), ('Enable BranchCache on the file share', False), ('Encrypt data access', True)], 40)
o += c + [t(cx + 32, cy + 30, 'Users only see the folders they have permission to open.', 12, '#555'), t(cx + 32, cy + 150, 'SMB 3 encryption protects data on the network.', 12, '#555')]
o += callout(cpp['Enable access-based enumeration'], 1) + callout(cpp['Encrypt data access'], 2) + callout(p['btn:Next >'], 3, 'top')
save('13-share-settings', o)

o, p = mmc('File Server Resource Manager', [(0, 'File Server Resource Manager'), (1, 'Quota Management'), (2, 'Quotas', True), (2, 'Quota Templates'), (1, 'File Screening Management'), (2, 'File Screens'), (2, 'File Screen Templates'), (2, 'File Groups'), (1, 'Storage Reports Management')],
           [('Quota Path', 220), ('% Used', 80), ('Limit', 110), ('Quota Type', 100)],
           [['D:\\Shares\\Accounts', '38%', '20.0 GB', 'Hard'], ['D:\\Shares\\Sales', '71%', '20.0 GB', 'Hard'], ['D:\\Shares\\Users\\*', '', '5.00 GB', 'Hard (auto)']],
           actions=['Quotas', 'Create Quota...', 'Create Auto Apply...', 'Refresh'], icon='#0891b2')
o += callout(p['tree:Quotas'], 1, 'left') + callout(p['act:Create Quota...'], 2, 'left') + callout(p['row:2'], 3, 'in')
o += note(330, 420, 440, ['Auto apply on D:\\Shares\\Users gives every new', 'home folder a 5 GB limit automatically.'])
save('14-fsrm-quotas', o)

# ======================================================== Lab 6: security policies
o, p = mmc('Group Policy Management Editor', [(0, 'Workstation Security [DC01...]'), (1, 'Computer Configuration'), (2, 'Policies'), (3, 'Administrative Templates'), (3, 'System'), (3, 'Removable Storage Access', True)],
           [('Setting', 380), ('State', 120)],
           [['All Removable Storage classes: Deny all access', 'Enabled'], ['Removable Disks: Deny execute access', 'Not configured'], ['Removable Disks: Deny read access', 'Not configured'], ['Removable Disks: Deny write access', 'Not configured'], ['CD and DVD: Deny write access', 'Not configured']], sel=0, x=20, w=1160, tree_w=300, icon='#7c3aed')
d, dp = dialog(560, 230, 600, 400, 'All Removable Storage classes: Deny all access')
bx, by = dp['body']
r, rp = radios(bx, by + 10, [('Not Configured', False), ('Enabled', True), ('Disabled', False)], 32)
d += r + [t(bx + 160, by + 10, 'Help:', 12, '#1f1f1f', 700), t(bx + 160, by + 34, 'Configures access to all removable storage', 12, '#555'),
          t(bx + 160, by + 54, 'classes. If enabled, USB drives, phones in', 12, '#555'), t(bx + 160, by + 74, 'storage mode and memory cards cannot be', 12, '#555'), t(bx + 160, by + 94, 'read or written.', 12, '#555')]
o += d + callout(p['tree:Removable Storage Access'], 1, 'left') + callout(p['row:0'], 2, 'in') + callout(rp['Enabled'], 3) + callout(dp['btn:OK'], 4, 'top')
save('15-gpo-block-usb', o)

o, p = mmc('Group Policy Management Editor', [(0, 'Workstation Security [DC01...]'), (1, 'Computer Configuration'), (2, 'Policies'), (3, 'Windows Settings'), (3, 'Security Settings'), (3, 'Application Control Policies'), (3, 'AppLocker'), (3, 'Executable Rules', True), (3, 'Windows Installer Rules'), (3, 'Packaged app Rules')],
           [('Action', 70), ('User', 190), ('Name', 330)],
           [['Allow', 'Everyone', '(Default Rule) All files located in the Program Files folder'], ['Allow', 'Everyone', '(Default Rule) All files located in the Windows folder'], ['Allow', 'BUILTIN\\Administrators', '(Default Rule) All files']],
           actions=['Executable Rules', 'Create New Rule...', 'Automatically Generate Rules...', 'Create Default Rules'], x=20, w=1160, tree_w=290, icon='#7c3aed')
o += callout(p['tree:Executable Rules'], 1, 'left') + callout(p['act:Create Default Rules'], 2, 'left') + callout(p['row:1'], 3, 'in')
o += note(330, 430, 560, ['Default rules: staff can run programs from Program Files', 'and Windows only. Setup files in Downloads or on a USB', 'stick are blocked. Admins can still install software.', 'Also start the "Application Identity" service via GPO.'])
save('16-applocker-default-rules', o)

d, dp = dialog(240, 40, 720, 620, 'Permission Entry for Accounts')
bx, by = dp['body']
d += [t(bx, by, 'Principal:   Accounts-Staff (OFFICE\\Accounts-Staff)', 13), t(bx, by + 30, 'Type:          Allow', 13), t(bx, by + 60, 'Applies to:  This folder, subfolders and files', 13)]
d.append(t(bx, by + 100, 'Advanced permissions:', 13, '#1f1f1f', 700))
left = [('Full control', False), ('Traverse folder / execute file', True), ('List folder / read data', True), ('Read attributes', True), ('Read extended attributes', True), ('Create files / write data', True), ('Create folders / append data', True)]
right = [('Write attributes', True), ('Write extended attributes', True), ('Delete subfolders and files', False), ('Delete', False), ('Read permissions', True), ('Change permissions', False), ('Take ownership', False)]
c1, _ = checks(bx + 10, by + 135, left, 30)
c2, cp2 = checks(bx + 340, by + 135, right, 30)
d += c1 + c2
o = d + callout(cp2['Delete subfolders and files'], 1, 'right') + callout(cp2['Delete'], 2, 'right') + callout(dp['btn:OK'], 3, 'top')
o += note(980, 140, 210, ['Staff can create and', 'edit files but cannot', 'delete them.'])
save('17-ntfs-no-delete', o)

# ======================================================== Lab 7: NIC teaming
props = [('Computer name', 'HV01'), ('Domain', 'office.local'), ('Microsoft Defender Firewall', 'Domain: On'), ('Remote management', 'Enabled'), ('Remote Desktop', 'Enabled'),
         ('NIC Teaming', 'Disabled'), ('Ethernet0', '192.168.10.21, IPv6 enabled'), ('Ethernet1', 'Not connected')]
content = [t(290, 170, 'PROPERTIES', 14, '#0067c0', 700), t(290, 192, 'For HV01', 12, '#555')]
for k, (a, b) in enumerate(props):
    content += [t(300, 236 + k * 32, a, 13), t(560, 236 + k * 32, b, 13, '#0067c0')]
o, p = server_manager('Local Server', content=content)
o += callout(p['nav:Local Server'], 1) + callout((552, 236 + 5 * 32 - 17, 80, 24), 2, 'right')
save('18-local-server-nic-teaming', o)

d, dp = dialog(260, 40, 680, 620, 'NIC Teaming - New team')
bx, by = dp['body']
f_, fp = fields(bx, by + 10, [('Team name:', 'Team-LAN')], 120, 300)
d += f_ + [t(bx, by + 60, 'Member adapters:', 13, '#1f1f1f', 700)]
tb, tp = table(bx, by + 70, 620, [('In Team', 70), ('Adapter', 130), ('Speed', 110), ('State', 120)], [['', 'Ethernet0', '1 Gbps', 'Connected'], ['', 'Ethernet1', '1 Gbps', 'Connected'], ['', 'Ethernet2', '1 Gbps', 'Disconnected']])
d += tb
for k, on in enumerate([True, True, False]):
    d += checks(bx + 28, by + 70 + 24 + k * 22 + 16, [('', on)])[0]
d.append(t(bx, by + 200, 'Additional properties', 13, '#1f1f1f', 700))
f2, fp2 = fields(bx, by + 236, [('Teaming mode:', 'Switch Independent', 'drop'), ('Load balancing mode:', 'Dynamic', 'drop'), ('Standby adapter:', 'None (all adapters Active)', 'drop')], 170, 300)
d += f2
o = d + callout(fp['Team name:'], 1, 'right') + callout((bx + 20, by + 94, 26, 44), 2, 'left') + callout(fp2['Teaming mode:'], 3, 'right') + callout(fp2['Load balancing mode:'], 4, 'right') + callout(dp['btn:OK'], 5, 'top')
save('19-new-nic-team', o)

# ======================================================== Lab 8: backup, RDS, Hyper-V
o, p = wizard('Backup Schedule Wizard', 'Specify Backup Time', ['Getting Started', 'Select Backup Configuration', 'Specify Backup Time', 'Specify Destination Type', 'Select Destination Disk', 'Confirmation', 'Summary'],
              'Specify Backup Time', 'FS01', last=('< Previous', 'Next >', 'Finish', 'Cancel'))
cx, cy = p['content']
o.append(t(cx, cy, 'How often and when do you want to run backups?', 13))
r, rp = radios(cx + 10, cy + 40, [('Once a day', True), ('More than once a day', False)], 120)
f_, fp = fields(cx + 30, cy + 80, [('Select time of day:', '9:00 PM', 'drop')], 150, 140)
o += r + f_ + callout(rp['Once a day'], 1) + callout(fp['Select time of day:'], 2, 'right') + callout(p['btn:Next >'], 3, 'top')
o += note(cx, cy + 250, 560, ['Open: Tools → Windows Server Backup → Backup Schedule...', 'Choose "Full server (recommended)" on the previous page,', 'then a dedicated backup disk as the destination.'])
save('20-wsb-schedule', o)

d, dp = dialog(120, 40, 960, 620, 'Virtual Switch Manager for HV01')
bx, by = dp['body']
tv, tp = tree(bx - 10, by + 10, [(0, 'Virtual Switches'), (1, 'New virtual network switch'), (1, 'LAN-External', True), (0, 'Global Network Settings'), (1, 'MAC Address Range')], 260)
d += tv
sx = bx + 280
f_, fp = fields(sx, by + 10, [('Name:', 'LAN-External')], 80, 400)
d += f_ + [t(sx, by + 60, 'Connection type', 13, '#1f1f1f', 700)]
r, rp = radios(sx + 10, by + 92, [('External network:', True)])
r2, _ = radios(sx + 10, by + 220, [('Internal network', False), ('Private network', False)], 30)
r += r2
f2, fp2 = fields(sx + 30, by + 120, [('', 'Team-LAN (Microsoft Network Adapter Multiplexor)', 'drop')], 0, 480)
c, cpp = checks(sx + 30, by + 160, [('Allow management operating system to share this network adapter', True)])
d += r + f2 + c
o = d + callout(tp['LAN-External'], 1, 'left') + callout(rp['External network:'], 2) + callout(fp2[''], 3, 'right') + callout(cpp['Allow management operating system to share this network adapter'], 4) + callout(dp['btn:OK'], 5, 'top')
save('21-hyperv-virtual-switch', o)

d, dp = dialog(120, 40, 960, 620, 'Hyper-V Settings for HV02')
bx, by = dp['body']
tv, tp = tree(bx - 10, by + 10, [(0, 'Server'), (1, 'Virtual Hard Disks'), (1, 'Virtual Machines'), (1, 'Live Migrations'), (1, 'Replication Configuration', True), (0, 'User'), (1, 'Keyboard')], 260)
d += tv
sx = bx + 280
c, cpp = checks(sx, by + 10, [('Enable this computer as a Replica server.', True)])
d += c + [t(sx, by + 56, 'Authentication and ports', 13, '#1f1f1f', 700)]
c2, cp2 = checks(sx + 10, by + 88, [('Use Kerberos (HTTP):   Port 80', True), ('Use certificate-based Authentication (HTTPS)', False)], 30)
d += c2 + [t(sx, by + 170, 'Authorization and storage', 13, '#1f1f1f', 700)]
r, rp = radios(sx + 10, by + 202, [('Allow replication from any authenticated server', False), ('Allow replication from the specified servers:', True)], 30)
d += r
tb, tbp = table(sx + 10, by + 250, 560, [('Primary Server', 200), ('Storage Location', 220), ('Trust Group', 110)], [['hv01.office.local', 'D:\\Hyper-V\\Replica', 'OFFICE']])
d += tb
o = d + callout(tp['Replication Configuration'], 1, 'left') + callout(cpp['Enable this computer as a Replica server.'], 2) + callout(cp2['Use Kerberos (HTTP):   Port 80'], 3) + callout(rp['Allow replication from the specified servers:'], 4) + callout(tbp[0], 5, 'in')
save('22-hyperv-replica-server', o)

o, p = wizard('Add Roles and Features Wizard', 'Select installation type', ADD_STEPS[:2] + ['Deployment Type', 'Deployment Scenario', 'Role Services', 'RD Connection Broker', 'RD Web Access', 'RD Session Host', 'Confirmation'], 'Installation Type', 'RDS01.office.local')
cx, cy = p['content']
r, rp = radios(cx + 10, cy + 20, [('Role-based or feature-based installation', False), ('Remote Desktop Services installation', True)], 70)
o += r + [t(cx + 32, cy + 42, 'Configure a single server by adding roles, role services and features.', 12, '#555'),
          t(cx + 32, cy + 112, 'Install required role services for Virtual Desktop Infrastructure (VDI)', 12, '#555'),
          t(cx + 32, cy + 130, 'or session-based desktop deployment.', 12, '#555')]
o += callout(rp['Remote Desktop Services installation'], 1) + callout(p['btn:Next >'], 2, 'top')
o += note(cx, cy + 190, 560, ['Next: Quick Start → Session-based desktop deployment.', 'One server gets Connection Broker, Web Access and', 'Session Host. Add RD Licensing within 120 days.'])
save('23-rds-installation-type', o)

# ======================================================== Lab 9: IIS
o, p = mmc('Internet Information Services (IIS) Manager', [(0, 'Start Page'), (1, 'WEB01 (OFFICE\\admin)'), (2, 'Application Pools'), (2, 'Sites', True), (3, 'Default Web Site')],
           [('Name', 180), ('ID', 50), ('Status', 90), ('Binding', 200)], [['Default Web Site', '1', 'Started (http)', '*:80 (http)']],
           actions=['Sites', 'Add Website...', 'Set Website Defaults...'], menubar=('File', 'View', 'Help'), icon='#16a34a')
d, dp = dialog(340, 110, 640, 520, 'Add Website')
bx, by = dp['body']
f_, fp = fields(bx, by + 10, [('Site name:', 'intranet'), ('Application pool:', 'intranet'), ('Physical path:', 'C:\\inetpub\\intranet')], 140, 400)
d += f_ + [t(bx, by + 130, 'Binding', 13, '#1f1f1f', 700)]
f2, fp2 = fields(bx, by + 166, [('Type:', 'http', 'drop'), ('IP address:', 'All Unassigned', 'drop'), ('Port:', '80'), ('Host name:', 'intranet.office.local')], 140, 300)
d += f2
o += d + callout(p['act:Add Website...'], 1, 'left') + callout(fp['Site name:'], 2) + callout(fp['Physical path:'], 3) + callout(fp2['Host name:'], 4) + callout(dp['btn:OK'], 5, 'top')
save('24-iis-add-website', o)

d, dp = dialog(300, 120, 600, 420, 'Edit Site Binding')
bx, by = dp['body']
f_, fp = fields(bx, by + 10, [('Type:', 'https', 'drop'), ('IP address:', 'All Unassigned', 'drop'), ('Port:', '443'), ('Host name:', 'intranet.office.local')], 120, 320)
c, cpp = checks(bx + 120, by + 150, [('Require Server Name Indication', True)])
f2, fp2 = fields(bx, by + 200, [('SSL certificate:', 'intranet.office.local', 'drop')], 120, 320)
o = d + f_ + c + f2 + callout(fp['Type:'], 1) + callout(fp['Host name:'], 2) + callout(fp2['SSL certificate:'], 3) + callout(dp['btn:OK'], 4, 'top')
o += note(920, 160, 260, ['Site → Bindings... → Add', 'Certificate from your internal', 'CA or a public one.'])
save('25-iis-https-binding', o)

# ======================================================== Lab 10: logs, cluster
o, p = mmc('Event Viewer', [(0, 'Event Viewer (Local)'), (1, 'Custom Views'), (1, 'Windows Logs'), (2, 'Application'), (2, 'Security', True), (2, 'Setup'), (2, 'System'), (2, 'Forwarded Events'), (1, 'Applications and Services Logs'), (1, 'Subscriptions')],
           [('Keywords', 110), ('Date and Time', 160), ('Event ID', 70), ('Task Category', 140)],
           [['Audit Failure', '12/1/2026 9:14:02 AM', '4625', 'Logon'], ['Audit Failure', '12/1/2026 9:14:00 AM', '4625', 'Logon'], ['Audit Success', '12/1/2026 9:10:41 AM', '4624', 'Logon'], ['Audit Success', '12/1/2026 9:02:13 AM', '4720', 'User Account Management']],
           sel=0, actions=['Security', 'Open Saved Log...', 'Create Custom View...', 'Filter Current Log...', 'Find...', 'Save All Events As...'], icon='#dc2626')
o += callout(p['tree:Security'], 1, 'left') + callout(p['act:Filter Current Log...'], 2, 'left') + callout(p['row:0'], 3, 'in')
o += note(330, 420, 500, ['4625 = failed logon, 4624 = successful logon,', '4720 = user account created, 4740 = account locked out.', 'Many 4625 in a row from one IP = password guessing.'])
save('26-event-viewer-security', o)

o, p = mmc('Failover Cluster Manager', [(0, 'Failover Cluster Manager'), (1, 'FS-CLUSTER.office.local'), (2, 'Roles', True), (2, 'Nodes'), (2, 'Storage'), (2, 'Networks'), (2, 'Cluster Events')],
           [('Name', 140), ('Status', 100), ('Type', 120), ('Owner Node', 120)], [['FS-Files', 'Running', 'File Server', 'NODE1']], sel=0,
           actions=['Roles', 'Configure Role...', 'Virtual Machines', 'Create Empty Role', 'FS-Files', 'Move', 'Stop Role'], icon='#2563eb')
o += callout(p['tree:Roles'], 1, 'left') + callout(p['row:0'], 2, 'in') + callout(p['act:Move'], 3, 'left')
o += note(330, 400, 500, ['Move → Select Node → NODE2 moves the file server', 'to the other node in seconds. Use it before patching', 'a node; users keep working.'])
save('27-failover-cluster-roles', o)

# ======================================================== Lab 11: forests, automation, performance
d, dp = dialog(260, 60, 680, 560, 'New Trust Wizard', btns=('< Back', 'Next >', 'Cancel'), primary='Next >')
bx, by = dp['body']
d += [t(bx, by, 'Trust Type', 16, '#1f1f1f', 700), t(bx, by + 24, 'This domain is a forest root domain (office.local). Partner: partner.local', 12, '#555')]
r, rp = radios(bx + 10, by + 70, [('External trust', False), ('Forest trust', True)], 80)
d += r + [t(bx + 32, by + 92, 'Non-transitive trust between one domain in each forest.', 12, '#555'), t(bx + 32, by + 172, 'Transitive trust between two forests: every domain in one', 12, '#555'), t(bx + 32, by + 190, 'forest can trust every domain in the other.', 12, '#555')]
o = d + callout(rp['Forest trust'], 1) + callout(dp['btn:Next >'], 2, 'top')
o += note(270, 420, 560, ['Open: Active Directory Domains and Trusts → right-click', 'office.local → Properties → Trusts → New Trust...', 'DNS must resolve partner.local first (conditional forwarder).'])
save('28-new-forest-trust', o)

o, p = mmc('Performance Monitor', [(0, 'Performance'), (1, 'Monitoring Tools'), (2, 'Performance Monitor', True), (1, 'Data Collector Sets'), (2, 'User Defined'), (2, 'System'), (1, 'Reports')], [], [], icon='#16a34a')
gx, gy, gw, gh = 330, 120, 800, 380
o.append(f'<rect x="{gx}" y="{gy}" width="{gw}" height="{gh}" fill="#fff" stroke="#c8c8c8"/>')
for k in range(1, 5):
    o.append(f'<line x1="{gx}" y1="{gy+k*gh/5}" x2="{gx+gw}" y2="{gy+k*gh/5}" stroke="#eee"/>')
import math
for color, base, amp, ph in [('#dc2626', .35, .25, 0), ('#16a34a', .7, .05, 1), ('#2563eb', .55, .12, 2)]:
    pts = ' '.join(f'{gx+i*gw/60:.1f},{gy+gh*(1-(base+amp*math.sin(i/4+ph)+amp*.5*math.sin(i/1.7+ph)))/1:.1f}' for i in range(61))
    o.append(f'<polyline points="{pts}" fill="none" stroke="{color}" stroke-width="2"/>')
tb, tp = table(gx, gy + gh + 8, gw, [('Show', 60), ('Color', 70), ('Counter', 260), ('Instance', 100), ('Object', 160)],
               [['✓', '———', '% Processor Time', '_Total', 'Processor'], ['✓', '———', 'Available MBytes', '---', 'Memory'], ['✓', '———', 'Avg. Disk sec/Transfer', '_Total', 'PhysicalDisk']])
o += tb
for k, c in enumerate(['#dc2626', '#16a34a', '#2563eb']):
    o.append(f'<rect x="{gx+70}" y="{gy+gh+8+24+k*22+8}" width="40" height="5" fill="{c}"/>')
o += callout(p['tree:Performance Monitor'], 1, 'left') + callout((gx + 1, gy + gh + 8, gw - 2, 90), 2, 'right')
save('29-performance-monitor', o)

o, p = mmc('Task Scheduler', [(0, 'Task Scheduler (Local)'), (1, 'Task Scheduler Library', True), (2, 'Microsoft')],
           [('Name', 190), ('Status', 70), ('Triggers', 220), ('Last Run Result', 160)],
           [['AD-Daily-Report', 'Ready', 'At 7:00 AM every day', 'The operation completed...'], ['Disable-Inactive-Users', 'Ready', 'At 11:00 PM every Friday', 'The operation completed...']], sel=0,
           actions=['Task Scheduler Library', 'Create Basic Task...', 'Create Task...', 'Import Task...', 'Selected Item', 'Run', 'Properties'], icon='#0891b2')
o += callout(p['tree:Task Scheduler Library'], 1, 'left') + callout(p['row:0'], 2, 'in') + callout(p['act:Run'], 3, 'left')
o += note(330, 360, 520, ['Action: Start a program', 'Program: powershell.exe', 'Arguments: -NoProfile -ExecutionPolicy Bypass -File C:\\Scripts\\AD-Report.ps1', 'Run whether user is logged on or not.'])
save('30-task-scheduler-script', o)

# ======================================================== Lab 12: hybrid
o, p = wizard('Microsoft Entra Connect Sync', 'User sign-in', ['Welcome', 'Express Settings', 'Required Components', 'User Sign-In', 'Connect to Microsoft Entra ID', 'Sync', 'Connect Directories', 'Entra sign-in', 'Domain/OU Filtering', 'Optional Features', 'Configure'],
              'User Sign-In', 'SYNC01', last=('Previous', 'Next', 'Exit', 'Cancel'), primary='Next')
cx, cy = p['content']
o.append(t(cx, cy, 'Select the sign-on method.', 13))
r, rp = radios(cx + 10, cy + 40, [('Password Hash Synchronization', True), ('Pass-through authentication', False), ('Federation with AD FS', False), ('Federation with PingFederate', False), ('Do not configure', False)], 34)
c, cpp = checks(cx + 10, cy + 230, [('Enable single sign-on', True)])
o += r + c + callout(rp['Password Hash Synchronization'], 1) + callout(cpp['Enable single sign-on'], 2) + callout(p['btn:Next'], 3, 'top')
o += note(cx, cy + 280, 560, ['Password hash sync is the simplest and most resilient choice:', 'users sign in to Microsoft 365 with the same password,', 'even if the office internet or the DC is down.'])
save('31-entra-connect-sign-in', o)

d, dp = dialog(280, 80, 640, 520, 'Active Directory Domains and Trusts', ['UPN Suffixes'], 'UPN Suffixes')
bx, by = dp['body']
d += [t(bx, by, 'The names of the current domain and the root domain are the default', 12, '#555'), t(bx, by + 18, 'user principal name (UPN) suffixes.', 12, '#555'), t(bx, by + 52, 'Alternative UPN suffixes:', 13, '#1f1f1f', 700)]
f_, fp = fields(bx, by + 86, [('', 'rahmancbt.com')], 0, 400)
b, bp = buttons(bx + 420, by + 73, ['Add'])
tb, tbp = table(bx, by + 130, 500, [('Suffix', 300)], [['rahmancbt.com']], 0)
o = d + f_ + b + tb + callout(fp[''], 1, 'left') + callout(bp['Add'], 2, 'right') + callout(dp['btn:OK'], 3, 'top')
o += note(940, 140, 240, ['Add the domain you', 'verified in Entra ID, then', 'set it on each user.'])
save('32-upn-suffix', o)

print(count, 'windows pictures written to', OUT)
