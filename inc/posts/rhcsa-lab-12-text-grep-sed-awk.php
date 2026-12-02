<?php
return [
    'title'   => 'RHCSA Lab 12: Text Processing – grep, sed, awk ও Regular Expression (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:12',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-12.svg',
    'diagram' => false,
    'summary' => 'Exam-এ file থেকে নির্দিষ্ট লাইন বের করা ও বদলানো খুব দরকারি: grep ও regular expression দিয়ে খোঁজা, sed দিয়ে stream edit/replace, awk দিয়ে column process এবং এগুলো দিয়ে report তৈরি করা।',
    'lab'     => <<<'LAB'
@overview
RHCSA-তে "এই pattern-যুক্ত লাইনগুলো এই file-এ রাখুন" বা "এই শব্দ বদলান" – এমন task সাধারণ। grep/sed/awk দ্রুত সমাধান দেয়।

@scenario
server1-এ /etc/passwd ও log থেকে তথ্য বের করে report বানাবেন এবং একটা config file-এ শব্দ বদলাবেন।

@objectives
- grep ও basic/extended regex
- নির্দিষ্ট লাইন বের করে file-এ রাখা
- sed দিয়ে replace
- awk দিয়ে column
- Pipe দিয়ে report

@requirements
- RHEL 9 server1

@topology
File → grep/sed/awk → নতুন file/report।

@table
Tool | কাজ
grep -E | regex দিয়ে খোঁজা
sed | replace, নির্দিষ্ট লাইন
awk -F | column/field process
pipe | একাধিক tool জোড়া

@step grep ও regex
#purpose
Pattern দিয়ে লাইন খুঁজে নির্দিষ্ট file-এ রাখা – সাধারণ exam task।
#config
[[term title="server1 - grep"]]
[root@server1 ~]# grep -E '^(root|student)' /etc/passwd
root:x:0:0:root:/root:/bin/bash
student:x:1000:1000:Student User:/home/student:/bin/bash
[root@server1 ~]# grep -E 'nologin$' /etc/passwd | wc -l
38
[root@server1 ~]# grep -i 'error' /var/log/messages > /root/errors.txt
[[/term]]
#explain
- `-E` → extended regex; `^` শুরু, `$` শেষ, `()` group, `|` or।
- `-i` → case ignore; `-v` → উল্টো; `-c` → গণনা; `-r` → recursive।
#expected
Pattern-মিল লাইন output/file-এ।

@step sed দিয়ে edit ও replace
#purpose
File-এ শব্দ বদলানো বা নির্দিষ্ট লাইন বের করা।
#config
[[term title="server1 - sed"]]
[root@server1 ~]# sed -n '10,15p' /etc/services
[root@server1 ~]# cp /etc/chrony.conf /root/chrony.conf
[root@server1 ~]# sed -i 's/^pool/#pool/' /root/chrony.conf
[root@server1 ~]# sed -i '/^$/d' /root/chrony.conf
[[/term]]
#explain
- `-n '10,15p'` → শুধু 10-15 লাইন ছাপে।
- `s/old/new/` → replace; `-i` → in-place; `/^$/d` → ফাঁকা লাইন মোছে।
- RHCSA-তে `-i` দিয়ে সরাসরি file বদলানো বেশি দরকার হয়।
#expected
File-এ কাঙ্ক্ষিত পরিবর্তন।

@step awk দিয়ে column
#purpose
Field/column-ভিত্তিক তথ্য বের করা।
#config
[[term title="server1 - awk"]]
[root@server1 ~]# awk -F: '$3>=1000 && $3<65534 {print $1, $3}' /etc/passwd
student 1000
natasha 2001
[root@server1 ~]# awk -F: '{print $1}' /etc/passwd | sort | head -3
adm
bin
daemon
[[/term]]
#explain
- `-F:` → field separator `:`; `$1`,`$3` → column; `{print ...}` → action; শর্ত `$3>=1000`।
#expected
নির্দিষ্ট column/শর্তের output।

@step Report তৈরি (pipe)
#purpose
একাধিক tool জুড়ে কাজ করা।
#config
[[term title="server1 - report"]]
[root@server1 ~]# grep -E 'bash$' /etc/passwd | awk -F: '{print $1}' | sort > /root/bash-users.txt
[root@server1 ~]# cat /root/bash-users.txt
root
student
[[/term]]
#explain
grep (ফিল্টার) → awk (column) → sort → file। Pipe `|` এক command-এর output পরেরটিতে দেয়।
#expected
সাজানো report file।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# wc -l /root/errors.txt /root/bash-users.txt
[root@server1 ~]# grep -c '^#pool' /root/chrony.conf
1
[[/term]]
**Lab সফল যদি:** grep/sed/awk দিয়ে বানানো file-গুলো সঠিক বিষয়বস্তু রাখে।

@trouble
Problem | Possible Cause | Solution
grep কিছু পায় না | regex ভুল | `-E` দিন, pattern যাচাই
sed file খালি | ভুল range/pattern | আগে `-n ...p` দিয়ে test
awk field ভুল | ভুল `-F` | separator ঠিক করুন
মূল file নষ্ট | `-i` সরাসরি | আগে copy নিয়ে test

@summary
grep ও regex দিয়ে খোঁজা, sed দিয়ে edit/replace, awk দিয়ে column এবং pipe দিয়ে report শিখলাম – exam-এর text task দ্রুত করার হাতিয়ার।

@outcomes
- regex দিয়ে লাইন খুঁজতে পারবেন
- sed দিয়ে file edit করতে পারবেন
- awk দিয়ে column process করবেন

@practice
- UID ≥ 1000 user-দের নাম একটা file-এ রাখুন (awk)।
- /etc/fstab-এর comment লাইন বাদে বাকি লাইন বের করুন (grep -v)।
- একটা file-এ "Enforcing" → "Permissive" বদলান (sed -i)।

@seo
description: RHCSA Lab 12 বাংলায়: grep, sed, awk ও regular expression দিয়ে text processing, লাইন খোঁজা ও replace – RHEL 9 EX200 essential tools।
keywords: grep sed awk bangla, regex rhcsa, text processing rhel 9, sed replace, awk column, ex200
LAB,
];
