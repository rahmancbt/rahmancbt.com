<?php
return [
    'title'   => 'RHCSA Lab 15: Stratis ও VDO – Layered এবং Space-saving Storage (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:15',
    'level'   => 'Intermediate to advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-15.svg',
    'diagram' => false,
    'summary' => 'RHEL 9-এর advanced storage: Stratis দিয়ে pool ও thin-provisioned filesystem তৈরি ও বড় করা, persistent mount; এবং VDO ধারণা (deduplication ও compression) – exam-এর layered storage objective।',
    'lab'     => <<<'LAB'
@overview
LVM ছাড়াও RHEL 9-এ **Stratis** (সহজ pooled storage) ও **VDO** (dedup/compression) আছে। Exam-এ Stratis pool/filesystem তৈরি ও mount চাওয়া হতে পারে।

@scenario
server1-এ একটা Stratis pool বানিয়ে filesystem তৈরি করবেন, বড় করবেন এবং UUID দিয়ে boot-এ mount করবেন।

@objectives
- stratisd install ও enable
- Pool তৈরি (disk যোগ)
- Filesystem তৈরি ও বড়
- Persistent mount (x-systemd)
- VDO ধারণা

@requirements
- RHEL 9 server1, খালি disk (/dev/vdb, /dev/vdd)

@topology
Disk → Stratis pool → thin filesystem → mount (UUID)।

@table
Task | Command
Install | dnf install -y stratisd stratis-cli
Pool | stratis pool create mypool /dev/vdb
FS | stratis filesystem create mypool data1
Grow pool | stratis pool add-data mypool /dev/vdd

@step stratisd চালু
#purpose
Stratis daemon ছাড়া pool তৈরি হয় না।
#config
[[term title="server1 - install stratis"]]
[root@server1 ~]# dnf install -y stratisd stratis-cli
[root@server1 ~]# systemctl enable --now stratisd
[root@server1 ~]# stratis --version
stratis-cli 3.x
[[/term]]
#explain
`stratisd` block layer manage করে; `stratis-cli` command tool। `--now` এখনই চালু করে।
#expected
stratisd active।

@step Pool ও filesystem তৈরি
#purpose
Pool = disk-এর সমষ্টি; তার উপরে thin-provisioned filesystem।
#config
[[term title="server1 - pool & fs"]]
[root@server1 ~]# stratis pool create mypool /dev/vdb
[root@server1 ~]# stratis filesystem create mypool data1
[root@server1 ~]# stratis filesystem list
Pool    Filesystem  Used     Created            Device
mypool  data1       546 MiB  ...                /dev/stratis/mypool/data1
[[/term]]
#explain
- Filesystem thin-provisioned – ব্যবহার অনুযায়ী বাড়ে।
- Pool-এ disk যোগ: `stratis pool add-data mypool /dev/vdd`।
#expected
`/dev/stratis/mypool/data1` তৈরি।

@step Persistent mount
#purpose
Stratis thin FS boot-এ mount করতে বিশেষ option লাগে।
#config
[[term title="server1 - mount stratis"]]
[root@server1 ~]# mkdir /stratis-data
[root@server1 ~]# UUID=$(blkid -o value -s UUID /dev/stratis/mypool/data1)
[root@server1 ~]# echo "UUID=$UUID /stratis-data xfs defaults,x-systemd.requires=stratisd.service 0 0" >> /etc/fstab
[root@server1 ~]# systemctl daemon-reload && mount -a
[root@server1 ~]# findmnt /stratis-data
[[/term]]
#explain
- **`x-systemd.requires=stratisd.service`** জরুরি – না দিলে boot-এ stratisd-এর আগে mount চেষ্টা করে fail করে।
- এই option মনে রাখা exam-এ গুরুত্বপূর্ণ।
#expected
mount -a কাজ করে, reboot-safe।

@step VDO ধারণা
#purpose
VDO একই data একবার রেখে (dedup) ও compress করে জায়গা বাঁচায়।
#config
[[term title="server1 - vdo idea"]]
# VDO = Virtual Data Optimizer (deduplication + compression)
# RHEL 9-এ LVM VDO: lvcreate --type vdo ...
[root@server1 ~]# lvcreate --type vdo -n vdolv -L 10G --virtualsize 50G datavg
# 10G physical থেকে 50G virtual (dedup/compress ভরসায়)
[[/term]]
#explain
VDO backup/archive-এর মতো পুনরাবৃত্ত data-তে জায়গা অনেক বাঁচায়। ধারণা ও কমান্ড জানা থাকলেই যথেষ্ট।
#expected
VDO-র কাজ বুঝবেন।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# stratis pool list; stratis filesystem list
[root@server1 ~]# mount -a && echo "stratis mount OK"
stratis mount OK
[[/term]]
**Lab সফল যদি:** Stratis pool/filesystem তৈরি ও reboot-safe mount হয়।

@trouble
Problem | Possible Cause | Solution
pool create fail | disk ব্যবহৃত/ছোট | খালি, ≥1 GiB disk
boot ঝুলে যায় | x-systemd.requires বাদ | fstab option যোগ
stratis: command not found | package নেই | dnf install stratis-cli
filesystem বাড়ে না | thin হলেও pool full | pool-এ disk যোগ

@summary
Stratis pool ও thin filesystem তৈরি, grow, `x-systemd.requires` সহ persistent mount এবং VDO (dedup/compression) ধারণা শিখলাম – RHEL 9-এর layered storage।

@outcomes
- Stratis pool/filesystem বানাতে পারবেন
- Reboot-safe mount করতে পারবেন
- VDO-র উদ্দেশ্য বুঝবেন

@practice
- দ্বিতীয় disk দিয়ে pool বড় করুন (`pool add-data`)।
- একটা snapshot নিন: `stratis filesystem snapshot mypool data1 snap1`।
- fstab-এ x-systemd option ভুলে গেলে কী হয় দেখুন (test VM-এ)।

@seo
description: RHCSA Lab 15 বাংলায়: Stratis pool ও filesystem, persistent mount (x-systemd.requires) ও VDO deduplication/compression – RHEL 9 EX200 advanced storage।
keywords: stratis bangla, vdo rhel 9, stratis filesystem mount, x-systemd.requires, layered storage, rhcsa ex200
LAB,
];
