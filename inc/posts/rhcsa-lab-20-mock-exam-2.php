<?php
return [
    'title'   => 'RHCSA Lab 20: Full EX200 Mock Exam #2 – Timed, সব Objective (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:20',
    'level'   => 'Advanced',
    'time'    => '180 min exam',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-20.svg',
    'diagram' => false,
    'summary' => 'দ্বিতীয় সম্পূর্ণ mock exam: internet ছাড়া, ৩ ঘণ্টায়, দুটো server-এ user/sudo, storage/LVM/Stratis, networking, SELinux, container, scheduling ও scripting সহ সব EX200 objective – নিজের প্রস্তুতি যাচাই।',
    'lab'     => <<<'LAB'
@overview
RHCSA একটা **performance-based** exam: ৩ ঘণ্টা, internet নেই, শুধু কাজ করে দেখাতে হয়। এটা Lab 10-এর পরে দ্বিতীয় পূর্ণ mock – সব objective একসাথে।

> warn: পরীক্ষার নিয়ম: সব পরিবর্তন **reboot-safe** হতে হবে। শেষে অবশ্যই reboot করে যাচাই করুন – অনেকে এখানেই নম্বর হারায়।

@scenario
server1 ও server2 দেওয়া আছে। নিচের কাজগুলো ৩ ঘণ্টায় শেষ করুন, তারপর reboot করে সব টিকে আছে কিনা দেখুন।

@objectives
- সব EX200 domain একসাথে প্রয়োগ
- সময় ব্যবস্থাপনা
- Reboot-safe যাচাই
- নিজেকে grade করা

@requirements
- দুই RHEL 9 VM (server1, server2), console
- Lab 1–19-এর সব skill

@topology
server1 + server2; প্রতিটা কাজ স্বাধীন – যেটা পারেন আগে করুন।

@table
Domain | Task উদাহরণ
Users | user, group, sudo, password aging
Storage | LVM extend, swap, Stratis
Network | static IP, firewalld, hostname
SELinux | context, port, boolean
Container | podman + systemd auto-start

@step Task 1–5: User, permission, software
#purpose
দ্রুত নম্বর – আগে শেষ করুন।
#config
[[term title="exam - tasks 1-5"]]
# 1. group 'devteam' (GID 5000); user 'operator' (UID 1500) devteam-এ
# 2. operator-এর password 60 দিনে expire, 7 দিন আগে warn
# 3. %devteam-কে passwordless sudo
# 4. /shared/dev → devteam, SGID, group-writable
# 5. BaseOS ও AppStream repo যোগ করে httpd install
[root@server1 ~]# groupadd -g 5000 devteam; useradd -u 1500 -G devteam operator
[root@server1 ~]# chage -M 60 -W 7 operator
[root@server1 ~]# echo '%devteam ALL=(ALL) NOPASSWD: ALL' > /etc/sudoers.d/devteam
[root@server1 ~]# install -d -m 2770 -g devteam /shared/dev
[[/term]]
#explain
সহজ ও দ্রুত কাজ আগে – আত্মবিশ্বাস ও নম্বর দুটোই বাড়ে।
#expected
User/sudo/share তৈরি।

@step Task 6–9: Storage
#purpose
Storage প্রায়ই সময়সাপেক্ষ – মনোযোগ দিন।
#config
[[term title="exam - storage"]]
# 6. datavg-এ datalv-কে 200 MiB বড় করুন (filesystem সহ)
# 7. 512 MiB swap LV বানিয়ে fstab-এ যোগ করুন
# 8. Stratis pool 'exampool' + filesystem 'exfs', boot-এ mount
# 9. NFS share /exports server2 থেকে /mnt/nfs-এ mount (fstab)
[root@server1 ~]# lvextend -r -L +200M /dev/datavg/datalv
[root@server1 ~]# lvcreate -n swaplv -L 512M datavg; mkswap /dev/datavg/swaplv
[root@server1 ~]# echo "UUID=$(blkid -o value -s UUID /dev/datavg/swaplv) swap swap defaults 0 0" >> /etc/fstab
[[/term]]
#explain
Swap/Stratis-এ fstab option ঠিক রাখুন; `swapon -a`, `mount -a` দিয়ে test।
#expected
সব storage reboot-safe।

@step Task 10–13: Network, SELinux, scheduling
#purpose
Service-নির্ভর কাজ।
#config
[[term title="exam - net/selinux/cron"]]
# 10. server1 static IP, hostname, firewalld http খোলা
# 11. httpd /web-এ (অপ্রচলিত DocumentRoot), SELinux context ঠিক
# 12. httpd port 82-এ; SELinux port যোগ; firewall 82 খোলা
# 13. operator-এর জন্য প্রতি ঘণ্টায় একটা cron job
[root@server1 ~]# semanage fcontext -a -t httpd_sys_content_t "/web(/.*)?"; restorecon -Rv /web
[root@server1 ~]# semanage port -a -t http_port_t -p tcp 82
[root@server1 ~]# firewall-cmd --permanent --add-port=82/tcp; firewall-cmd --reload
[[/term]]
#explain
SELinux enforcing রাখুন – বন্ধ করলে বড় নম্বর কাটা।
#expected
Service enforcing-এ চলে।

@step Task 14–16: Container, script
#purpose
আধুনিক objective – auto-start মনে রাখুন।
#config
[[term title="exam - container/script"]]
# 14. operator rootless httpd container, volume সহ, port 8080
# 15. container-কে systemd service, boot auto-start (enable-linger)
# 16. /usr/local/bin/userinfo script: argument user আছে কিনা বলবে
[operator@server1 ~]$ podman run -d --name web -p 8080:8080 -v ~/web:/var/www/html:Z ubi9/httpd-24
[operator@server1 ~]$ podman generate systemd --name web --files --new
[root@server1 ~]# loginctl enable-linger operator
[[/term]]
#explain
`:Z`, `--new`, `enable-linger` – তিনটাই না দিলে container reboot-এ fail করে।
#expected
Container boot-এ ওঠে।

@verify
[[term title="exam - final reboot check"]]
[root@server1 ~]# reboot
# ফিরে এসে:
[root@server1 ~]# id operator; swapon --show; findmnt /exports /web
[root@server1 ~]# firewall-cmd --list-all | grep 82
[root@server1 ~]# systemctl --user -M operator@ is-active container-web.service
[[/term]]
**নিজেকে grade করুন:** প্রতিটা task reboot-এর পরে কাজ করলে ✓। লক্ষ্য ৩ ঘণ্টায় ≥ ৭০%।

@trouble
Problem | Possible Cause | Solution
Reboot-এ অনেক কিছু হারায় | permanent/enable বাদ | প্রতিটা change reboot-safe করুন
সময় শেষ | কঠিন task-এ আটকে | সহজ আগে, কঠিন পরে
Service fail | SELinux/firewall | denial ও port দেখুন
Container নেই | linger বাদ | enable-linger

@summary
দুই server-এ user, storage (LVM/swap/Stratis/NFS), network, SELinux, scheduling ও container – সব EX200 objective একসাথে timed প্রয়োগ করে reboot-safe যাচাই করলাম। এটাই RHCSA series-এর সমাপ্তি।

@outcomes
- সময়ের মধ্যে সব domain প্রয়োগ করতে পারবেন
- Reboot-safe কাজ নিশ্চিত করবেন
- নিজের দুর্বলতা চিহ্নিত করবেন

@practice
- এই mock ৩ ঘণ্টায় শেষ করুন, নম্বর লিখুন।
- যে domain-এ দুর্বল, সেই Lab আবার করুন।
- ১ সপ্তাহ পরে আবার timed করুন – গতি মাপুন।

@seo
description: RHCSA Lab 20 বাংলায়: সম্পূর্ণ EX200 mock exam #2, timed, user/storage/network/SELinux/container/scheduling সব objective সহ reboot-safe যাচাই – RHEL 9।
keywords: rhcsa mock exam bangla, ex200 practice, rhel 9 exam, rhcsa objectives, reboot safe, timed exam
LAB,
];
