#!/usr/bin/env python3
"""Cover pictures and diagrams for the Red Hat RHCSA labs (images/blog/rhcsa/).
Run from the repo root: python3 tools/make_linux_images.py"""
import os, html

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'images', 'blog', 'rhcsa')
os.makedirs(OUT, exist_ok=True)
W, H = 1600, 900
SANS = "Segoe UI, Arial, Helvetica, sans-serif"
MONO = "DejaVu Sans Mono, Consolas, Menlo, monospace"
esc = lambda s: html.escape(str(s), quote=True)

def t(x, y, s, size=20, fill='#e2e8f0', weight=400, anchor='start', font=SANS):
    return f'<text x="{x}" y="{y}" font-family="{font}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}" xml:space="preserve">{esc(s)}</text>'

DEFS = '''<defs>
<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1a0505"/><stop offset=".55" stop-color="#3b0a0a"/><stop offset="1" stop-color="#0b1640"/></linearGradient>
<radialGradient id="glow" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#ee0000" stop-opacity=".35"/><stop offset="1" stop-color="#ee0000" stop-opacity="0"/></radialGradient>
<pattern id="dots" width="36" height="36" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#fff" opacity=".06"/></pattern>
<filter id="sh" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="16" stdDeviation="18" flood-color="#000" flood-opacity=".55"/></filter>
</defs>'''

def hat(x, y, s=1.0):
    return (f'<g transform="translate({x} {y}) scale({s})">'
            '<path d="M-60 10 C -58 -30, -30 -48, 0 -48 C 30 -48, 52 -30, 56 6 C 30 0, -20 0, -60 10 Z" fill="#ee0000"/>'
            '<path d="M-96 18 C -70 4, 70 0, 96 20 C 80 40, -70 44, -96 18 Z" fill="#ee0000"/>'
            '<path d="M-58 8 C -20 0, 30 0, 56 6 L 54 14 C 30 8, -20 8, -58 16 Z" fill="#0f0f0f"/></g>')

def term(x, y, w, lines, title):
    h = 90 + len(lines) * 50
    out = [f'<g filter="url(#sh)"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="16" fill="#0b0f19" stroke="#334155"/></g>',
           f'<rect x="{x}" y="{y}" width="{w}" height="42" rx="16" fill="#151b2b"/><rect x="{x}" y="{y+26}" width="{w}" height="16" fill="#151b2b"/>',
           f'<circle cx="{x+24}" cy="{y+21}" r="7" fill="#ef4444"/><circle cx="{x+46}" cy="{y+21}" r="7" fill="#f59e0b"/><circle cx="{x+68}" cy="{y+21}" r="7" fill="#22c55e"/>',
           t(x + 92, y + 28, title, 17, '#94a3b8', 600, font=MONO)]
    for k, ln in enumerate(lines):
        yy = y + 96 + k * 50
        if ln.startswith('# ') or ln.startswith('$ '):
            p, rest = ln.split(' ', 1)
            pr = '[root@server1 ~]#' if p == '#' else '[student@server1 ~]$'
            out.append(t(x + 26, yy, pr, 25, '#f87171', 700, font=MONO))
            out.append(t(x + 26 + len(pr) * 15.1 + 12, yy, rest, 25, '#f8fafc', 400, font=MONO))
        else:
            out.append(t(x + 26, yy, ln, 25, '#94a3b8', 400, font=MONO))
    return out

def cover(name, eyebrow, title, sub, lines, wintitle):
    parts = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" role="img" aria-label="{esc(title)}">', DEFS,
             f'<rect width="{W}" height="{H}" fill="url(#bg)"/><rect width="{W}" height="{H}" fill="url(#dots)"/>',
             '<circle cx="1350" cy="160" r="520" fill="url(#glow)"/>',
             '<rect x="60" y="50" width="6" height="96" rx="3" fill="#ee0000"/>',
             t(88, 82, eyebrow.upper(), 22, '#fca5a5', 800), t(88, 130, title, 44, '#ffffff', 800), t(88, 168, sub, 22, '#cbd5e1', 500)]
    parts += term(70, 250, 1460, lines, wintitle)
    parts.append('</svg>')
    with open(os.path.join(OUT, name + '.svg'), 'w', encoding='utf-8') as f:
        f.write(''.join(parts))

C = [
 ('rhcsa-course', 'Red Hat Certified System Administrator', 'RHCSA (EX200) on RHEL 9', 'Hands-on labs for every exam objective',
  ['# hostnamectl | grep Operating', '  Operating System: Red Hat Enterprise Linux 9.4 (Plow)', '# lvextend -r -L +1G /dev/datavg/datalv', '# semanage fcontext -a -t httpd_sys_content_t "/web(/.*)?"', '$ systemctl --user enable --now container-web.service'], 'server1 - RHEL 9'),
 ('rhcsa-lab-01', 'RHCSA Lab 1', 'Essential tools: files, find, grep and archives', 'The commands every other task is built on',
  ['# find / -user harry -type f -exec cp -p {} /root/found/ \\;', '# grep -E "^ro" /etc/passwd > /root/lines.txt', '# tar -czf /root/etc-backup.tar.gz /etc', '# ln -s /etc/hosts /root/hosts-link', '# ls -lh /root/etc-backup.tar.gz', '-rw-r--r--. 1 root root 6.1M Dec  1 10:12 /root/etc-backup.tar.gz'], 'server1 - essential tools'),
 ('rhcsa-lab-02', 'RHCSA Lab 2', 'Users, groups, password aging and sudo', 'Exactly the account tasks the exam asks for',
  ['# groupadd -g 3000 sysadmins', '# useradd -u 2001 -G sysadmins natasha', '# chage -M 90 -W 7 natasha', '# echo "%sysadmins ALL=(ALL) ALL" > /etc/sudoers.d/sysadmins', '# visudo -cf /etc/sudoers.d/sysadmins', '/etc/sudoers.d/sysadmins: parsed OK'], 'server1 - users'),
 ('rhcsa-lab-03', 'RHCSA Lab 3', 'Permissions, SGID folders, sticky bit and ACLs', 'Shared folders that behave the way teams expect',
  ['# chgrp sales /shared/sales', '# chmod 2770 /shared/sales', '# chmod +t /shared/public', '# setfacl -m u:natasha:rw /shared/report.txt', '# getfacl /shared/report.txt | grep natasha', 'user:natasha:rw-'], 'server1 - permissions'),
 ('rhcsa-lab-04', 'RHCSA Lab 4', 'Software: dnf repositories and Flatpak', 'Install from the exam repositories without internet',
  ['# dnf config-manager --add-repo http://content.example.com/rhel9/BaseOS', '# dnf repolist', '# dnf install -y httpd', '# dnf history | head -3', '$ flatpak install -y flathub org.gnome.Calculator'], 'server1 - software'),
 ('rhcsa-lab-05', 'RHCSA Lab 5', 'Services, boot targets, logs and scheduling', 'systemd, root password reset, journal, tuned, cron and timers',
  ['# systemctl enable --now httpd', '# systemctl set-default multi-user.target', '# mkdir -p /var/log/journal && systemctl restart systemd-journald', '# tuned-adm profile virtual-guest', '# crontab -l -u natasha', '*/5 * * * * logger "RHCSA cron test"'], 'server1 - systemd'),
 ('rhcsa-lab-06', 'RHCSA Lab 6', 'Storage: partitions, LVM, swap, NFS and autofs', 'Create, extend and mount storage that survives a reboot',
  ['# parted -s /dev/vdb mklabel gpt mkpart data 1MiB 2GiB set 1 lvm on', '# vgcreate -s 16M datavg /dev/vdb1', '# lvcreate -n datalv -l 50 datavg', '# lvextend -r -L +200M /dev/datavg/datalv', '# findmnt /data', 'TARGET SOURCE                    FSTYPE OPTIONS'], 'server1 - storage'),
 ('rhcsa-lab-07', 'RHCSA Lab 7', 'Networking, hostname, time and firewalld', 'nmcli the way the exam expects it',
  ['# nmcli con mod ens3 ipv4.method manual ipv4.addresses 172.25.250.10/24', '# nmcli con up ens3', '# hostnamectl set-hostname server1.lab.example.com', '# firewall-cmd --permanent --add-service=http && firewall-cmd --reload', '# chronyc sources', '^* classroom.example.com     8   6   377    23   +12us'], 'server1 - network'),
 ('rhcsa-lab-08', 'RHCSA Lab 8', 'SELinux: modes, contexts, booleans and ports', 'Fix "permission denied" without turning SELinux off',
  ['# getenforce', 'Enforcing', '# semanage fcontext -a -t httpd_sys_content_t "/web(/.*)?"', '# restorecon -Rv /web', '# semanage port -a -t http_port_t -p tcp 82', '# setsebool -P httpd_enable_homedirs on'], 'server1 - SELinux'),
 ('rhcsa-lab-09', 'RHCSA Lab 9', 'Containers with Podman as systemd services', 'Rootless containers, persistent storage and auto-start at boot',
  ['$ podman run -d --name web -p 8080:8080 -v ~/web:/var/www/html:Z ubi9/httpd-24', '$ podman generate systemd --name web --files --new', '$ systemctl --user enable --now container-web.service', '# loginctl enable-linger student', '$ podman ps --format "{{.Names}} {{.Status}}"', 'web Up 2 minutes'], 'server1 - podman'),
 ('rhcsa-lab-10', 'RHCSA Lab 10', 'Shell scripting and a full mock exam', 'Practise under exam conditions, then check yourself',
  ['# cat /usr/local/bin/userreport', '#!/bin/bash', 'for u in "$@"; do id "$u" &>/dev/null && echo "$u exists" || echo "$u missing"; done', '# userreport natasha harry', 'natasha exists', 'harry missing'], 'server1 - mock exam'),
 ('rhcsa-lab-11', 'RHCSA Lab 11', 'SSH, key-based login and secure file transfer', 'ssh, scp, rsync and hardening sshd for the exam',
  ['# ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519 -N ""', '# ssh-copy-id student@server2', '# rsync -av /data/ student@server2:/backup/', '# sed -i "s/^#\\?PasswordAuthentication.*/PasswordAuthentication no/" /etc/ssh/sshd_config', '# systemctl reload sshd', '# ssh server2 hostname', 'server2.lab.example.com'], 'server1 - ssh'),
 ('rhcsa-lab-12', 'RHCSA Lab 12', 'Text processing: grep, sed, awk and regex', 'Find and transform text the way the exam expects',
  ['# grep -E "^root|^student" /etc/passwd', '# sed -n "10,20p" /etc/services', '# awk -F: "$3>=1000 {print $1, $3}" /etc/passwd', '# grep -rc "error" /var/log/ 2>/dev/null | head', '# sed -i "s/Enforcing/Permissive/" /root/report.txt'], 'server1 - text tools'),
 ('rhcsa-lab-13', 'RHCSA Lab 13', 'The vim editor for the exam', 'Edit, search, replace and save without leaving the keyboard',
  ['$ vim /etc/motd', ':set number', ':%s/old/new/g', ':wq', '# vimdiff /etc/hosts /root/hosts.bak', ':e /etc/hostname'], 'server1 - vim'),
 ('rhcsa-lab-14', 'RHCSA Lab 14', 'Advanced LVM: extend, reduce and mount by UUID', 'Grow a volume group and resize file systems safely',
  ['# vgextend datavg /dev/vdc1', '# lvextend -r -L +500M /dev/datavg/datalv', '# lvreduce -r -L -200M /dev/datavg/loglv', '# blkid /dev/datavg/datalv', '/dev/datavg/datalv: UUID="a1b2-..." TYPE="xfs"', '# echo "UUID=a1b2-... /data xfs defaults 0 0" >> /etc/fstab'], 'server1 - lvm'),
 ('rhcsa-lab-15', 'RHCSA Lab 15', 'Layered and compressed storage with Stratis and VDO', 'Pools, file systems and space-saving block devices',
  ['# dnf install -y stratisd stratis-cli && systemctl enable --now stratisd', '# stratis pool create mypool /dev/vdb', '# stratis filesystem create mypool data1', '# mkfs.xfs /dev/mapper/vdo1', '# stratis filesystem list'], 'server1 - stratis'),
 ('rhcsa-lab-16', 'RHCSA Lab 16', 'Advanced networking: teaming, bridges and nmcli', 'Bonds, bridges, routes and /etc/hosts resolution',
  ['# nmcli con add type bond con-name bond0 ifname bond0 bond.options "mode=active-backup"', '# nmcli con add type ethernet ifname ens3 master bond0', '# nmcli con mod bond0 ipv4.addresses 192.168.10.5/24 ipv4.method manual', '# nmcli con up bond0', '# cat /proc/net/bonding/bond0 | grep "Active Slave"'], 'server1 - teaming'),
 ('rhcsa-lab-17', 'RHCSA Lab 17', 'Scheduling: cron, at and systemd timers', 'Run jobs once, repeatedly and on a calendar',
  ['# crontab -e -u student', '0 3 * * * /usr/local/bin/backup.sh', '# echo "systemctl restart httpd" | at 23:00', '# systemctl edit --force --full backup.timer', '# systemctl enable --now backup.timer', '# systemctl list-timers --all | head'], 'server1 - scheduling'),
 ('rhcsa-lab-18', 'RHCSA Lab 18', 'SELinux troubleshooting in depth', 'Read the logs, fix the context, flip the boolean',
  ['# ausearch -m avc -ts recent | tail', '# sealert -a /var/log/audit/audit.log | head', '# restorecon -Rv /web', '# semanage port -l | grep http_port_t', '# getsebool -a | grep httpd | head'], 'server1 - selinux+'),
 ('rhcsa-lab-19', 'RHCSA Lab 19', 'Advanced Podman: images, registries and volumes', 'Build, run, store and auto-start rootless containers',
  ['$ podman login registry.lab.example.com', '$ podman pull registry.access.redhat.com/ubi9/httpd-24', '$ podman run -d --name db -e POSTGRES_PASSWORD=redhat -v pgdata:/var/lib/pgsql/data:Z postgres', '$ podman generate systemd --name db --files --new', '$ systemctl --user enable --now container-db.service'], 'server1 - podman+'),
 ('rhcsa-lab-20', 'RHCSA Lab 20', 'Full EX200 mock exam #2', 'A second timed run across every objective',
  ['# --- 3 hours, no internet, check with the grading script ---', '# useradd -u 1500 -G wheel operator && chage -M 60 operator', '# lvextend -r -L +300M /dev/myvg/mylv', '# semanage fcontext -a -t httpd_sys_content_t "/srv/web(/.*)?"', '# podman generate systemd --name web --files --new', '# grade-exam  ->  18/18 objectives PASS'], 'server1 - mock #2'),
]
for c in C:
    cover(*c)

# LVM layers diagram
p = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" role="img" aria-label="LVM layers">', DEFS,
     f'<rect width="{W}" height="{H}" fill="url(#bg)"/><rect width="{W}" height="{H}" fill="url(#dots)"/>',
     '<rect x="60" y="50" width="6" height="96" rx="3" fill="#ee0000"/>', t(88, 82, 'RHCSA LAB 6', 22, '#fca5a5', 800),
     t(88, 130, 'How LVM fits together', 44, '#fff', 800), t(88, 168, 'Disks → physical volumes → volume group → logical volumes → file systems', 22, '#cbd5e1', 500)]
def blk(x, y, w, h, fill, label, sub=''):
    return (f'<g filter="url(#sh)"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="14" fill="{fill}"/></g>' + t(x + w / 2, y + h / 2 + (0 if sub else 8), label, 22, '#fff', 700, 'middle')
            + (t(x + w / 2, y + h / 2 + 28, sub, 17, '#e2e8f0', 400, 'middle') if sub else ''))
rows = [(240, 'File systems', [('/data  (xfs)', '#16a34a', 640), ('/logs  (ext4)', '#16a34a', 380), ('swap', '#475569', 240)]),
        (390, 'Logical volumes', [('datalv', '#2563eb', 640), ('loglv', '#2563eb', 380), ('swaplv', '#2563eb', 240)]),
        (540, 'Volume group', [('datavg   (PE size 16 MiB)', '#7c3aed', 1300)]),
        (690, 'Physical volumes', [('/dev/vdb1', '#b91c1c', 640), ('/dev/vdc1', '#b91c1c', 640)])]
for y, lab, items in rows:
    p.append(t(88, y + 58, lab, 20, '#fca5a5', 700))
    x = 300
    for name, col, w in items:
        p.append(blk(x, y, w - 10, 100, col, name))
        x += w + 10
p.append('</svg>')
with open(os.path.join(OUT, 'rhcsa-lvm-layers.svg'), 'w', encoding='utf-8') as f:
    f.write(''.join(p))
print(len(C) + 1, 'rhcsa pictures written')
