<?php
return [
    'title'   => 'RHCSA Lab 3: Linux Permission, SGID Shared Folder, Sticky Bit, umask ও ACL',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:03',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-03.svg',
    'diagram' => false,
    'summary' => 'Team-এর shared folder যেখানে নতুন file নিজে থেকে team-এর হয়, একে অপরের file মুছতে না পারা, umask দিয়ে default permission, আর ACL দিয়ে একজন অতিরিক্ত ব্যক্তিকে access।',
    'lab'     => <<<'LAB'
@overview
RHCSA-র permission প্রশ্ন সাধারণত "chmod 755" নয়। এগুলো shared folder নিয়ে: team folder যেখানে প্রতিটা নতুন file group-এর হবে, যেখানে শুধু owner মুছতে পারবে, এবং group না বদলে একজন অতিরিক্ত user-কে access দিতে হবে।

@scenario
sysadmins team একটা shared folder চায় যেখানে সবাই file রাখবে ও edit করবে, বাইরের কেউ দেখবে না। একটা public upload folder লাগবে যেখানে কেউ অন্যের file মুছতে পারবে না। natasha-র নতুন file যেন অন্যরা লিখতে না পারে। আর /var/tmp/fstab-এ natasha লিখতে পারবে, harry পড়তেও পারবে না।

@objectives
- Permission-এর অর্থ (file ও directory) বোঝা
- SGID দিয়ে collaborative folder তৈরি করা
- Sticky bit দিয়ে মোছা নিয়ন্ত্রণ করা
- umask দিয়ে default permission সেট করা
- ACL দিয়ে নির্দিষ্ট user-কে অনুমতি দেওয়া ও নিষেধ করা

@requirements
- RHEL 9 server1
- RHCSA Lab 2-এর user (natasha, harry, sarah) ও sysadmins group

@topology
একটা machine; folder: /shared/sysadmins, /shared/public; file: /var/tmp/fstab।

@table
Path | Owner:Group | Mode | Purpose
/shared/sysadmins | root:sysadmins | 2770 | Team folder, SGID
/shared/public | root:root | 1777 | Public, sticky bit
/var/tmp/fstab | root:root | 644 + ACL | natasha rw, harry কিছুই না
natasha-র umask | 027 | – | নতুন file 640, folder 750

@step Permission-এর অর্থ বোঝা
#purpose
File আর directory-তে একই বিট-এর অর্থ আলাদা; না বুঝলে shared folder ঠিকমতো কাজ করে না।
#config
Symbol | Number | File-এ | Directory-তে
r | 4 | পড়া | নাম তালিকা দেখা
w | 2 | পরিবর্তন | ভেতরে file তৈরি ও মোছা
x | 1 | চালানো | ভেতরে ঢোকা (cd)
SUID / SGID / sticky | 4 / 2 / 1 (চতুর্থ অঙ্ক) | owner/group হিসেবে চলে | SGID: নতুন file group পায়; sticky: শুধু owner মোছে
#explain
`chmod 2770` → প্রথম অঙ্ক 2 = SGID, বাকি 770 = owner ও group সব, অন্যরা কিছুই না।
#expected
পরের step-গুলোতে এই নিয়ম প্রয়োগ হবে।

@step SGID collaborative folder
#purpose
Exam-এর প্রিয় task: group-owned folder, member-রা পড়তে-লিখতে পারবে, অন্যরা পারবে না, নতুন file নিজে থেকে group-এর।
#config
[[term title="server1 - SGID folder"]]
[root@server1 ~]# mkdir -p /shared/sysadmins
[root@server1 ~]# chgrp sysadmins /shared/sysadmins
[root@server1 ~]# chmod 2770 /shared/sysadmins
[root@server1 ~]# ls -ld /shared/sysadmins
drwxrws---. 2 root sysadmins 6 Dec  1 10:41 /shared/sysadmins
[root@server1 ~]# su - natasha -c "touch /shared/sysadmins/plan.txt"
[root@server1 ~]# ls -l /shared/sysadmins
-rw-r--r--. 1 natasha sysadmins 0 Dec  1 10:42 plan.txt
[[/term]]
#explain
Group অংশে ছোট `s` (`rws`) = SGID। natasha-র file natasha group-এর না হয়ে **sysadmins**-এর হয়েছে।
#expected
নতুন file-এর group sysadmins।

@step Sticky bit
#purpose
সবাই লিখতে পারে এমন folder-এ একজন যেন অন্যের file মুছতে না পারে (যেমন /tmp)।
#config
[[term title="server1 - sticky bit"]]
[root@server1 ~]# mkdir /shared/public
[root@server1 ~]# chmod 1777 /shared/public
[root@server1 ~]# ls -ld /shared/public
drwxrwxrwt. 2 root root 6 Dec  1 10:44 /shared/public
[root@server1 ~]# su - natasha -c "touch /shared/public/natasha.txt"
[root@server1 ~]# su - harry -c "rm -f /shared/public/natasha.txt"
rm: cannot remove '/shared/public/natasha.txt': Operation not permitted
[[/term]]
#explain
শেষে `t` = sticky bit। `chmod +t` দিয়েও দেওয়া যায়।
#expected
harry natasha-র file মুছতে পারে না।

@step umask দিয়ে default permission
#purpose
নতুন file 666 আর folder 777 থেকে শুরু হয়; umask কিছু বিট সরিয়ে দেয়। 027 দিলে file 640, folder 750।
#config
[[term title="server1 - umask for one user"]]
[root@server1 ~]# su - natasha
[natasha@server1 ~]$ umask
0022
[natasha@server1 ~]$ echo "umask 027" >> ~/.bashrc
[natasha@server1 ~]$ source ~/.bashrc
[natasha@server1 ~]$ touch f1 && mkdir d1 && ls -ld f1 d1
drwxr-x---. 2 natasha natasha 6 Dec  1 10:47 d1
-rw-r-----. 1 natasha natasha 0 Dec  1 10:47 f1
[natasha@server1 ~]$ exit
[[/term]]
#explain
~/.bashrc-এ লিখলে প্রতিবার login-এ প্রযোজ্য, তাই reboot-এর পরেও থাকে।
#expected
f1 640, d1 750।

@step ACL দিয়ে নির্দিষ্ট user-এর অনুমতি
#purpose
Exam task: /etc/fstab /var/tmp/fstab-এ copy; natasha পড়বে ও লিখবে, harry পড়তেও পারবে না, বাকি সবাই পড়বে। সাধারণ permission-এ এটা সম্ভব নয়, ACL লাগে।
#config
[[term title="server1 - ACLs"]]
[root@server1 ~]# cp /etc/fstab /var/tmp/fstab
[root@server1 ~]# chown root:root /var/tmp/fstab
[root@server1 ~]# chmod 644 /var/tmp/fstab
[root@server1 ~]# setfacl -m u:natasha:rw /var/tmp/fstab
[root@server1 ~]# setfacl -m u:harry:--- /var/tmp/fstab
[root@server1 ~]# getfacl /var/tmp/fstab
# file: var/tmp/fstab
# owner: root
# group: root
user::rw-
user:natasha:rw-
user:harry:---
group::r--
mask::rw-
other::r--
[[/term]]
#explain
- `setfacl -m u:natasha:rw` → natasha-কে rw।
- `u:harry:---` → harry-কে কিছুই না (other-এর r থাকলেও)।
- `ls -l`-এ শেষে `+` মানে ACL আছে।
- Default ACL: `setfacl -m d:g:sales:rwx /shared/sales` → folder-এর নতুন file-এ inherit হয়। সব ACL মুছতে `setfacl -b`।
#expected
getfacl-এ natasha rw-, harry ---।

@verify
[[term title="server1 - test as each user"]]
[root@server1 ~]# su - natasha -c "echo test >> /var/tmp/fstab" && echo "natasha can write"
natasha can write
[root@server1 ~]# su - harry -c "cat /var/tmp/fstab"
cat: /var/tmp/fstab: Permission denied
[root@server1 ~]# su - sarah -s /bin/bash -c "ls /shared/sysadmins"
ls: cannot open directory '/shared/sysadmins': Permission denied
[[/term]]
**Lab সফল যদি:** natasha লিখতে পারে, harry পড়তে পারে না, sysadmins-এর বাইরের কেউ team folder দেখতে পারে না, এবং public folder-এ অন্যের file মোছা যায় না।

@trouble
Problem | Possible Cause | Solution
নতুন file team group পায় না | SGID নেই | `chmod g+s` বা `2770`
ACL দিয়েও লিখতে পারে না | mask সীমিত | `setfacl -m m::rw file`
harry এখনো পড়তে পারে | ACL ভুল user-এ বা file copy আবার হয়েছে | `getfacl` দিয়ে check
umask reboot-এ হারায় | শুধু shell-এ দেওয়া | ~/.bashrc-এ লিখুন

@summary
আমরা permission-এর অর্থ বুঝে SGID collaborative folder, sticky bit public folder, umask দিয়ে default permission এবং ACL দিয়ে নির্দিষ্ট user-কে অনুমতি দেওয়া ও নিষেধ করা শিখেছি।

@outcomes
- File ও directory permission সঠিকভাবে সেট করতে পারবেন
- SGID ও sticky bit দিয়ে shared folder বানাতে পারবেন
- umask নিয়ন্ত্রণ করতে পারবেন
- ACL দিয়ে সূক্ষ্ম অনুমতি দিতে পারবেন

@practice
- /common/admin তৈরি করুন admins group-এর জন্য, SGID সহ 2770।
- sarah-কে ACL দিয়ে /common/admin-এ শুধু read অনুমতি দিন।
- harry-র default umask 007 করুন।

@seo
description: RHCSA Linux permission বাংলায় step-by-step: chmod, SGID collaborative directory, sticky bit, umask ও setfacl ACL। RHEL 9 EX200 lab।
keywords: Linux permissions, SGID directory, sticky bit, umask, ACL setfacl, RHCSA বাংলা
LAB,
];
