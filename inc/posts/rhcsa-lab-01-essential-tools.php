<?php
return [
    'title'   => 'RHCSA Lab 1: Linux Essential Tools – Redirection, find, grep, tar ও Link (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:01',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-01.svg',
    'diagram' => false,
    'summary' => 'RHCSA-র প্রতিটা task-এর ভিত্তি: output redirection, owner ও size দিয়ে file খোঁজা, grep ও regular expression, tar archive, hard ও soft link এবং দ্রুত help খোঁজা।',
    'lab'     => <<<'LAB'
@overview
**RHCSA (EX200)** একটা hands-on exam: আসল RHEL 9 machine আর task-এর তালিকা দেওয়া হয়, reboot-এর পরে result check হয়। Command line-এ দ্রুততাই ঠিক করে আপনি সময়ে শেষ করতে পারবেন কিনা। এই প্রথম lab-এ "essential tools" objective শিখব, যা প্রায় প্রতিটা task-এর ভেতরে লাগে।

@scenario
একটা company-র Linux admin-কে বলা হয়েছে: harry নামের user চলে যাচ্ছে, তার সব file খুঁজে একটা folder-এ রাখতে হবে; একটা dictionary থেকে নির্দিষ্ট শব্দের লাইন আলাদা করতে হবে; /usr/local-এর একটা compressed backup বানাতে হবে; আর একটা config file-এর shortcut (link) তৈরি করতে হবে। এগুলো RHCSA exam-এর সাধারণ task।

@objectives
- stdout ও stderr redirection এবং pipe ব্যবহার করা
- `find` দিয়ে owner, size, সময় ও permission অনুযায়ী file খোঁজা
- `grep` ও regular expression দিয়ে লাইন filter করা
- `tar` দিয়ে gzip/bzip2 archive তৈরি, list ও extract করা
- Hard link ও soft link-এর পার্থক্য বোঝা
- `man` ও `--help` দিয়ে নিজে উত্তর খোঁজা

@requirements
- RHEL 9 (Red Hat Developer subscription free) অথবা Rocky/AlmaLinux 9 practice-এর জন্য
- ২টা VM: server1 ও server2, প্রতিটায় 2 GB RAM, server1-এ দুটো অতিরিক্ত 5 GB disk (পরের labs-এর জন্য)
- root password ও একটা normal user (student)

@topology
পুরো RHCSA series-এ দুটো machine ব্যবহার হবে, একই network-এ।

@table
Machine | IP Address | Role
server1.lab.example.com | 172.25.250.10 | প্রধান practice machine, অতিরিক্ত disk vdb, vdc
server2.lab.example.com | 172.25.250.11 | NFS server, SSH ও mock exam-এর দ্বিতীয় machine

@step Output redirection ও pipe
#purpose
Exam-এ প্রায়ই বলা হয় "output একটা file-এ save করুন"। কোন চিহ্ন কী করে তা জানা জরুরি।
#config
[[term title="server1 - redirection"]]
[root@server1 ~]# ls /etc /nonexistent > /root/out.txt 2> /root/err.txt
[root@server1 ~]# cat /root/err.txt
ls: cannot access '/nonexistent': No such file or directory
[root@server1 ~]# ls /etc /nonexistent &> /root/all.txt
[root@server1 ~]# df -h | grep -v tmpfs | tee /root/disks.txt
Filesystem             Size  Used Avail Use% Mounted on
/dev/mapper/rhel-root   17G  2.1G   15G  13% /
[[/term]]
#explain
Symbol | Meaning
`>` / `>>` | Output file-এ লেখা / শেষে যোগ করা
`2>` | Error file-এ (`2>/dev/null` দিলে error লুকায়)
`&>` | Output ও error একই file-এ
`|` ও `tee` | পরের command-এ পাঠানো; tee screen-এ দেখায় ও file-এ রাখে
#expected
out.txt-এ /etc-এর তালিকা, err.txt-এ error।

@step find দিয়ে file খোঁজা
#purpose
Exam task: "harry-র সব file খুঁজে /root/found-এ copy করুন, attribute ঠিক রেখে।"
#config
[[term title="server1 - find"]]
[root@server1 ~]# mkdir /root/found
[root@server1 ~]# find / -user harry -type f -exec cp -p {} /root/found/ \; 2>/dev/null
[root@server1 ~]# ls -l /root/found
-rw-r--r--. 1 harry harry  512 Nov 28 09:10 notes.txt
-rw-rw-r--. 1 harry harry 2048 Nov 29 14:02 report.csv
[root@server1 ~]# find /usr/share -type f -size +5M -name "*.gz"
[root@server1 ~]# find /etc -type f -mmin -60
/etc/resolv.conf
[root@server1 ~]# find / -perm -4000 -type f 2>/dev/null | head -3
/usr/bin/passwd
/usr/bin/sudo
/usr/bin/su
[[/term]]
#explain
- `-user harry -type f` → harry-র শুধু file (folder নয়)।
- `-exec cp -p {} /root/found/ \;` → প্রতিটা file copy; `{}` = পাওয়া file, `-p` = owner ও time রাখে।
- `-size +5M` → 5 MB-এর বড়; `-mmin -60` → শেষ ৬০ মিনিটে বদলেছে।
- `-perm -4000` → SUID program (security check)।
#expected
/root/found-এ harry-র file।

@step grep ও regular expression
#purpose
Exam task: "/usr/share/dict/words থেকে *strato* থাকা সব লাইন /root/lines-এ রাখুন, একই ক্রমে।"
#config
[[term title="server1 - grep"]]
[root@server1 ~]# grep strato /usr/share/dict/words > /root/lines
[root@server1 ~]# wc -l /root/lines
6 /root/lines
[root@server1 ~]# grep -E '^(root|harry):' /etc/passwd
root:x:0:0:root:/root:/bin/bash
harry:x:1002:1002::/home/harry:/bin/bash
[root@server1 ~]# grep -v '^#' /etc/ssh/sshd_config | grep -v '^$' | head -3
Include /etc/ssh/sshd_config.d/*.conf
AuthorizedKeysFile	.ssh/authorized_keys
[[/term]]
#explain
- `^` = লাইনের শুরু, `$` = শেষ, `-v` = উল্টো (match না করা লাইন), `-E` = extended regex (`|`, `()`)।
- শেষ command → comment ও খালি লাইন বাদ দিয়ে আসল setting দেখায়।
- `/usr/share/dict/words` না থাকলে `dnf install words`।
#expected
/root/lines-এ ৬টা লাইন।

@step tar দিয়ে archive তৈরি ও extract
#purpose
Exam task: "/usr/local-এর bzip2 compressed archive /root/backup.tar.bz2 নামে বানান।"
#config
[[term title="server1 - tar"]]
[root@server1 ~]# tar -cjf /root/backup.tar.bz2 /usr/local
tar: Removing leading `/' from member names
[root@server1 ~]# tar -tjf /root/backup.tar.bz2 | head -3
usr/local/
usr/local/bin/
usr/local/etc/
[root@server1 ~]# tar -czf /root/etc.tar.gz /etc
[root@server1 ~]# mkdir /tmp/restore && tar -xzf /root/etc.tar.gz -C /tmp/restore
[root@server1 ~]# file /root/backup.tar.bz2
/root/backup.tar.bz2: bzip2 compressed data, block size = 900k
[[/term]]
#explain
- `c` create, `x` extract, `t` list, `f` file name।
- Compression: `z` gzip (.gz), `j` bzip2 (.bz2), `J` xz (.xz)।
- `-C` → কোন folder-এ extract হবে।
- "Removing leading /" warning স্বাভাবিক।
#expected
`file` command-এ "bzip2 compressed data"।

@step Hard link ও soft link
#purpose
Link দিয়ে একই file একাধিক নামে বা জায়গা থেকে ব্যবহার করা যায়; দুই ধরনের আচরণ আলাদা।
#config
[[term title="server1 - links"]]
[root@server1 ~]# echo "lab" > /root/original.txt
[root@server1 ~]# ln /root/original.txt /root/hard.txt
[root@server1 ~]# ln -s /root/original.txt /root/soft.txt
[root@server1 ~]# ls -li /root/original.txt /root/hard.txt /root/soft.txt
67153409 -rw-r--r--. 2 root root  4 Dec  1 10:20 /root/hard.txt
67153409 -rw-r--r--. 2 root root  4 Dec  1 10:20 /root/original.txt
67153412 lrwxrwxrwx. 1 root root 18 Dec  1 10:20 /root/soft.txt -> /root/original.txt
[[/term]]
#explain
- **Hard link** একই inode number (67153409) শেয়ার করে; original মুছলেও data থাকে। অন্য file system বা folder-এ হয় না।
- **Soft link** (`-s`) একটা pointer; original মুছলে ভেঙে যায়, কিন্তু folder ও অন্য file system-এ কাজ করে।
#expected
Hard link-এর link count 2, soft link-এ `->` চিহ্ন।

@step man page ও help ব্যবহার
#purpose
Exam-এ internet নেই, কিন্তু documentation machine-এই আছে। Option ভুলে গেলে এটাই ভরসা।
#config
[[term title="server1 - documentation"]]
[root@server1 ~]# man -k partition | grep 8
fdisk (8)            - manipulate disk partition table
parted (8)           - a partition manipulation program
[root@server1 ~]# man 5 fstab
[root@server1 ~]# tar --help | grep -- --exclude
      --exclude=PATTERN      exclude files, given as a PATTERN
[[/term]]
#explain
- `man -k word` → keyword দিয়ে man page খোঁজা।
- `man 5 fstab` → section 5 (file format)।
- man-এর ভেতরে `/word` দিয়ে খোঁজা, `n` দিয়ে পরেরটা; শেষের **EXAMPLES** অংশ সবচেয়ে কাজের।
#expected
দরকারি option খুঁজে পাওয়া।

@verify
[[term title="server1 - check your work"]]
[root@server1 ~]# ls /root/found | wc -l
2
[root@server1 ~]# wc -l /root/lines
6 /root/lines
[root@server1 ~]# tar -tjf /root/backup.tar.bz2 > /dev/null && echo "archive OK"
archive OK
[root@server1 ~]# readlink /root/soft.txt
/root/original.txt
[[/term]]
**Lab সফল যদি:** found-এ harry-র সব file, lines-এ সঠিক লাইন, archive পড়া যায় এবং link ঠিক জায়গা দেখায়।

@trouble
Problem | Possible Cause | Solution
find অনেক "Permission denied" দেখায় | /proc ইত্যাদি | `2>/dev/null` যোগ করুন বা root হিসেবে চালান
cp-এর পরে owner বদলে গেছে | `-p` দেওয়া হয়নি | `cp -p` ব্যবহার করুন
tar "Cannot open" | Compression letter ও file type মেলে না | .bz2-এর জন্য `j`, .gz-এর জন্য `z`
Soft link লাল দেখায় | Target মুছে গেছে বা relative path ভুল | Absolute path দিয়ে link বানান

@summary
আমরা redirection ও pipe, `find` দিয়ে owner/size/time অনুযায়ী file খোঁজা ও copy, `grep` দিয়ে লাইন filter, `tar` দিয়ে compressed archive, hard ও soft link এবং man page থেকে উত্তর খোঁজা শিখেছি। এগুলো পরের সব RHCSA lab-এ ব্যবহার হবে।

@outcomes
- Linux command line-এ file দ্রুত খুঁজে ও পরিচালনা করতে পারবেন
- Redirection ও pipe দিয়ে output নিয়ন্ত্রণ করতে পারবেন
- Archive তৈরি ও restore করতে পারবেন
- Internet ছাড়াই documentation থেকে সমাধান খুঁজতে পারবেন

@practice
- /etc-এর নিচে 1 MB-এর বড় সব file-এর তালিকা /root/bigfiles-এ রাখুন।
- /home-এর gzip archive /root/home.tgz বানিয়ে তার content দেখুন।
- /etc/passwd-এর যে লাইন `/bin/bash` দিয়ে শেষ হয় সেগুলো /root/bashusers-এ রাখুন।

@seo
description: RHCSA essential tools বাংলায় step-by-step: Linux redirection, find, grep, tar archive, hard link ও soft link, man page। RHEL 9 EX200 lab।
keywords: RHCSA lab, RHEL 9, Linux find command, grep regex, tar archive, RHCSA বাংলা
LAB,
];
