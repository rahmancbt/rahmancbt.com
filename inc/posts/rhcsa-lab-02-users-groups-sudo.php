<?php
return [
    'title'   => 'RHCSA Lab 2: Linux User, Group, Password Aging ও sudo Configuration',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:02',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-02.svg',
    'diagram' => false,
    'summary' => 'নির্দিষ্ট UID ও secondary group সহ user, login shell ছাড়া user, নতুন ও পুরনো account-এর password expiry এবং validate করা sudo rule, RHCSA exam-এর ঠিক যেভাবে চাওয়া হয়।',
    'lab'     => <<<'LAB'
@overview
প্রতিটা RHCSA exam-এ account-এর task থাকে, আর লেখা খুব নির্দিষ্ট: নির্দিষ্ট UID, secondary group, interactive shell নয়, password expiry। একটা detail ভুল হলে পুরো task শূন্য। এই lab-এ সেই pattern-গুলো practice করব।

@scenario
একটা company-র Linux server-এ system admin team-এর জন্য account লাগবে। natasha ও harry admin team-এ (sysadmins group), তারা sudo দিয়ে সব command চালাতে পারবে। sarah একটা application account, তার login shell থাকবে না। Security policy: password ৯০ দিনে বদলাতে হবে।

@objectives
- নির্দিষ্ট GID সহ group তৈরি করা
- নির্দিষ্ট UID ও secondary group সহ user তৈরি করা
- Non-interactive (nologin) user তৈরি করা
- নতুন ও পুরনো user-এর password aging সেট করা
- Group-এর জন্য sudo rule তৈরি ও validate করা
- User modify, lock ও delete করা

@requirements
- RHEL 9 server1, root access
- RHCSA Lab 1-এর ধারণা

@topology
একটা machine (server1)-এ local user ও group।

@table
Account | UID/GID | Groups | Shell | Note
sysadmins (group) | GID 3000 | – | – | sudo অধিকার
natasha | UID 2001 | sysadmins (secondary) | /bin/bash | Admin
harry | default | sysadmins (secondary) | /bin/bash | Admin
sarah | default | নিজের group | /sbin/nologin | Application account
সবার password | flectrag | – | – | Exam-এর মতো

@step Group ও user তৈরি করা
#purpose
Task-এর প্রতিটা detail (UID, GID, secondary group, shell) ঠিক রাখা।
#config
[[term title="server1 - create the accounts"]]
[root@server1 ~]# groupadd -g 3000 sysadmins
[root@server1 ~]# useradd -u 2001 -G sysadmins natasha
[root@server1 ~]# useradd -G sysadmins harry
[root@server1 ~]# useradd -s /sbin/nologin sarah
[root@server1 ~]# for u in natasha harry sarah; do echo "flectrag" | passwd --stdin $u; done
Changing password for user natasha.
passwd: all authentication tokens updated successfully.
[[/term]]
#explain
- `-G` (বড় হাতের) → **secondary** group। `-g` (ছোট) primary group বদলায়, সাধারণ ভুল।
- `-s /sbin/nologin` → user login করতে পারবে না।
- `passwd --stdin` → script-এ password দেওয়া (RHEL-এ কাজ করে)।
- পুরনো user-কে group-এ যোগ করতে সবসময় `usermod -aG` (a ছাড়া অন্য group মুছে যায়)।
#expected
তিনজনের password সেট।

@step Account verify করা
#purpose
Task জমা দেওয়ার আগে নিজে check করা।
#config
[[term title="server1 - check"]]
[root@server1 ~]# id natasha
uid=2001(natasha) gid=2001(natasha) groups=2001(natasha),3000(sysadmins)
[root@server1 ~]# id sarah
uid=2003(sarah) gid=2003(sarah) groups=2003(sarah)
[root@server1 ~]# getent passwd sarah
sarah:x:2003:2003::/home/sarah:/sbin/nologin
[root@server1 ~]# su - sarah
This account is currently not available.
[[/term]]
#explain
`id` → UID ও group; `getent passwd` → home ও shell।
#expected
natasha UID 2001 ও sysadmins-এ; sarah login করতে পারে না।

@step Password aging সেট করা
#purpose
নতুন user-এর নিয়ম `/etc/login.defs`-এ; পুরনো user-এর নিয়ম `chage` দিয়ে। Exam-এ দুটো আলাদা task হিসেবে আসে।
#config
[[term title="server1 - password expiry"]]
[root@server1 ~]# sed -i 's/^PASS_MAX_DAYS.*/PASS_MAX_DAYS   90/' /etc/login.defs
[root@server1 ~]# grep ^PASS_MAX_DAYS /etc/login.defs
PASS_MAX_DAYS   90
[root@server1 ~]# chage -M 90 -W 7 natasha
[root@server1 ~]# chage -d 0 harry
[root@server1 ~]# chage -E 2026-12-31 sarah
[root@server1 ~]# chage -l natasha
Last password change                                    : Dec 01, 2026
Password expires                                        : Mar 01, 2027
Maximum number of days between password change          : 90
Number of days of warning before password expires       : 7
[[/term]]
#explain
- `-M 90` → সর্বোচ্চ ৯০ দিন; `-W 7` → ৭ দিন আগে warning।
- `-d 0` → পরের login-এ password বদলাতে বাধ্য।
- `-E` → account যেদিন বন্ধ হবে।
- login.defs শুধু **নতুন** user-এ প্রযোজ্য।
#expected
`chage -l`-এ ৯০ দিন।

@step Group-এর জন্য sudo rule
#purpose
Admin-রা root password না জেনে sudo দিয়ে কাজ করবে। `/etc/sudoers` সরাসরি edit না করে আলাদা file ও syntax check, কারণ ভুল sudoers সবার sudo বন্ধ করে দেয়।
#config
[[term title="server1 - sudo rule"]]
[root@server1 ~]# echo '%sysadmins ALL=(ALL) ALL' > /etc/sudoers.d/sysadmins
[root@server1 ~]# chmod 440 /etc/sudoers.d/sysadmins
[root@server1 ~]# visudo -cf /etc/sudoers.d/sysadmins
/etc/sudoers.d/sysadmins: parsed OK
[root@server1 ~]# su - natasha
[natasha@server1 ~]$ sudo -l
User natasha may run the following commands on server1:
    (ALL) ALL
[natasha@server1 ~]$ exit
[[/term]]
#explain
- `%sysadmins` → `%` মানে group।
- `ALL=(ALL) ALL` → সব host-এ, যেকোনো user হিসেবে, সব command।
- `visudo -cf` → syntax check।
- Variation: password ছাড়া `NOPASSWD: ALL`; শুধু এক command `harry ALL=(root) /usr/bin/systemctl restart httpd`; বা `usermod -aG wheel harry` (wheel আগে থেকেই সব sudo পায়)।
#expected
"parsed OK" এবং natasha-র `(ALL) ALL`।

@step User modify, lock ও delete
#purpose
দৈনন্দিন account কাজ: group যোগ, সাময়িক lock, চলে যাওয়া কর্মীর account মুছে ফেলা।
#config
[[term title="server1 - modify and delete"]]
[root@server1 ~]# usermod -aG wheel harry
[root@server1 ~]# usermod -L sarah
[root@server1 ~]# passwd -S sarah
sarah LK 2026-12-01 0 99999 7 -1 (Password locked.)
[root@server1 ~]# usermod -U sarah
[root@server1 ~]# userdel -r olduser
[[/term]]
#explain
- `-L` lock, `-U` unlock।
- `userdel -r` → home folder ও mail সহ মুছে ফেলে।
#expected
`passwd -S`-এ LK (locked)।

@verify
[[term title="server1 - final check"]]
[root@server1 ~]# getent group sysadmins
sysadmins:x:3000:natasha,harry
[root@server1 ~]# sudo -lU harry | tail -1
    (ALL) ALL
[root@server1 ~]# chage -l natasha | grep Maximum
Maximum number of days between password change          : 90
[[/term]]
- natasha দিয়ে login করে `sudo dnf repolist` → password চেয়ে কাজ করবে।
- sarah দিয়ে SSH → login হবে না।

**Lab সফল যদি:** সব account, group, password policy ও sudo task অনুযায়ী এবং reboot-এর পরেও একই থাকে।

@trouble
Problem | Possible Cause | Solution
User-এর অন্য group মুছে গেছে | `usermod -G` (a ছাড়া) | `usermod -aG` ব্যবহার করুন
"natasha is not in the sudoers file" | File-এর নাম বা syntax ভুল, permission | `visudo -cf`; file 440
login.defs বদলেও পুরনো user-এ প্রভাব নেই | login.defs শুধু নতুন user-এ | পুরনো user-এ `chage`
useradd "UID already exists" | UID ব্যবহৃত | `getent passwd 2001` দিয়ে check

@summary
আমরা নির্দিষ্ট GID-এর group, নির্দিষ্ট UID ও secondary group সহ user, nologin user তৈরি করেছি; login.defs ও chage দিয়ে password aging দিয়েছি; validate করা sudo rule বানিয়েছি; এবং user modify, lock ও delete করেছি।

@outcomes
- RHCSA-র user ও group task নির্ভুলভাবে করতে পারবেন
- Password aging policy প্রয়োগ করতে পারবেন
- নিরাপদভাবে sudo configure করতে পারবেন

@practice
- UID 3456 সহ user alex তৈরি করুন যার password প্রতি ৩০ দিনে বদলাতে হবে।
- সব নতুন user-এর password ২০ দিনে expire করুন।
- helpdesk group-কে password ছাড়া শুধু sshd restart করার sudo অধিকার দিন।

@seo
description: RHCSA user ও group management বাংলায় step-by-step: useradd UID, secondary group, nologin, chage password aging, sudoers.d ও visudo। RHEL 9 lab।
keywords: RHCSA user management, useradd, chage, sudo configuration, Linux group, RHCSA বাংলা
LAB,
];
