<?php
return [
    'title'   => 'RHCSA Lab 10: Shell Scripting ও সম্পূর্ণ Mock Exam (RHEL 9 EX200)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:10',
    'level'   => 'Intermediate to advanced',
    'time'    => '3 hour mock exam',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-10.svg',
    'diagram' => false,
    'summary' => 'RHCSA-র মতো shell script (argument, condition, loop, exit code) লেখা, তারপর সব objective নিয়ে ৩ ঘণ্টার timed mock exam, নিজে grade করার command এবং exam-day কৌশল।',
    'lab'     => <<<'LAB'
@overview
এই শেষ lab আগের নয়টা lab-কে exam practice-এ পরিণত করে। প্রথমে scripting objective, তারপর timed mock exam। নতুন machine-এ, notes ছাড়া, তিন ঘণ্টার timer দিয়ে করুন।

@scenario
আপনার RHCSA exam সামনে। আপনি চান exam-এর আগে একবার বাস্তব পরিবেশে পুরো exam দিয়ে দেখতে: সময় কতটা লাগে, কোন task-এ আটকে যান, আর reboot-এর পরে কী টেকে না। এছাড়া admin team-এর জন্য একটা ছোট script লাগবে যা user আছে কিনা check করে।

@objectives
- Argument, condition, loop ও exit code সহ shell script লেখা
- File process করার script লেখা
- দুই machine-এ ২০টা task-এর mock exam দেওয়া
- Reboot-এর পরে নিজে grade করা
- Exam-day কৌশল প্রয়োগ করা

@requirements
- নতুন দুটো RHEL 9 VM (server1, server2), server2-এর root password অজানা
- RHCSA Lab 1–9 সম্পূর্ণ
- ৩ ঘণ্টার timer, notes ছাড়া

@topology
server1 (172.25.250.10) ও server2 (172.25.250.11), classroom.example.com (repo ও NTP)।

@table
Machine | Tasks
server1 | Network, repo, Apache+SELinux, user, cron, folder, NTP, autofs, find, grep, container, script (১–১২)
server2 | Root password, repo, LVM, resize, swap, tuned, journal, boot target (১৩–২০)

@step User check করার script লেখা
#purpose
Exam task: /usr/local/bin/userreport username argument নেবে এবং প্রতিটার জন্য "exists" বা "missing" দেখাবে; argument না দিলে usage দেখিয়ে exit status 1।
#config
<pre class="code"><code>#!/bin/bash
# userreport - check whether users exist
if [ $# -eq 0 ]; then
    echo "Usage: $0 user1 [user2 ...]" >&2
    exit 1
fi

for u in "$@"; do
    if id "$u" &>/dev/null; then
        echo "$u exists"
    else
        echo "$u missing"
    fi
done</code></pre>
[[term title="server1 - test the script"]]
[root@server1 ~]# vim /usr/local/bin/userreport
[root@server1 ~]# chmod +x /usr/local/bin/userreport
[root@server1 ~]# userreport natasha harry nobody2
natasha exists
harry exists
nobody2 missing
[root@server1 ~]# userreport; echo "exit status: $?"
Usage: /usr/local/bin/userreport user1 [user2 ...]
exit status: 1
[[/term]]
#explain
Syntax | Meaning
`$#` | argument সংখ্যা
`$@` | সব argument
`$?` | শেষ command-এর exit status (0 = সফল)
`>&2` | error message stderr-এ
`&>/dev/null` | output লুকানো
/usr/local/bin PATH-এ থাকায় শুধু নাম লিখেই চালানো যায়।
#expected
তিনটা লাইন ও exit status 1।

@step File process করার script
#purpose
Exam task: /root/findbig.sh /usr/share-এ 30 KB-এর বড় ও 50 KB-এর ছোট file খুঁজে path /root/bigfiles.txt-এ রাখবে।
#config
<pre class="code"><code>#!/bin/bash
find /usr/share -type f -size +30k -size -50k > /root/bigfiles.txt
echo "$(wc -l < /root/bigfiles.txt) files found"</code></pre>
[[term title="server1 - run it"]]
[root@server1 ~]# chmod +x /root/findbig.sh && /root/findbig.sh
1842 files found
[[/term]]
#explain
- `-size +30k -size -50k` → দুই সীমার মধ্যে।
- `$(...)` → command-এর output বসানো।
- Test: `[ -f file ]` file আছে, `[ -d dir ]` folder, `[ "$a" = "$b" ]` লেখা সমান, `[ $n -gt 5 ]` সংখ্যা বড়। Loop: `for x in ...; do ...; done`, `while read line; do ...; done < file`।
#expected
/root/bigfiles.txt-এ তালিকা।

@step Mock exam: server1 (task ১–১২)
#purpose
সব objective একসাথে, exam-এর মতো চাপে।
#config
সব কাজ reboot-এর পরেও টিকতে হবে।
1. Network: 172.25.250.10/24, gateway ও DNS 172.25.250.254, hostname server1.lab.example.com।
2. http://content.example.com/rhel9/ থেকে BaseOS ও AppStream repository।
3. Apache port 82-তে /web serve করবে; SELinux enforcing; firewall খোলা।
4. Group sysadmins; natasha (UID 2001) ও harry তাতে; sarah login shell ছাড়া; password flectrag; sysadmins পুরো sudo।
5. Cron: natasha সোম–শুক্র ৯টা–৫টা প্রতি ২ মিনিটে `logger "EX200 in progress"`।
6. /common/admin collaborative folder sysadmins-এর জন্য: group-owned, SGID, অন্যদের access নেই।
7. classroom.example.com-এর NTP client।
8. autofs: remoteuser-এর home server2:/rhome/remoteuser থেকে /rhome/remoteuser-এ।
9. harry-র সব file /root/found-এ copy।
10. /usr/share/dict/words থেকে *strato* থাকা লাইন /root/lines-এ।
11. student হিসেবে container web, port 8080, ~/web persistent, boot-এ চালু।
12. /usr/local/bin/userreport script (উপরের মতো)।
#explain
প্রতিটা task আগের কোন lab-এ: ১ → Lab 7, ২ → Lab 4, ৩ → Lab 8, ৪ → Lab 2, ৫ → Lab 5, ৬ → Lab 3, ৭ → Lab 7, ৮ → Lab 6, ৯–১০ → Lab 1, ১১ → Lab 9, ১২ → এই lab।
#expected
সব task শেষ, reboot।

@step Mock exam: server2 (task ১৩–২০)
#purpose
Root password থেকে শুরু, storage-এর সব ধরনের task।
#config
13. server2-এর root password **redhat** করুন (পুরনো password জানা নেই)।
14. Repository configure করুন।
15. datavg VG (16 MiB extent); datalv LV ৫০ extent, xfs, /data-তে স্থায়ী।
16. datalv 1 GiB করুন (950–1050 MiB গ্রহণযোগ্য)।
17. 512 MiB swap যোগ করুন, boot-এ সক্রিয়।
18. Recommended tuned profile দিন।
19. Journal persistent করুন।
20. Default boot target multi-user।
#explain
১৩ → Lab 5, ১৪ → Lab 4, ১৫–১৭ → Lab 6, ১৮–২০ → Lab 5। Task ১৩ আগে না করলে বাকিগুলো করা যাবে না।
#expected
সব task শেষ, reboot।

@verify
Reboot-এর পরে নিজে grade করুন:
[[term title="server1 - quick self-check after reboot"]]
[root@server1 ~]# hostname; ip -4 -br addr show ens3
server1.lab.example.com
ens3             UP             172.25.250.10/24
[root@server1 ~]# curl -s localhost:82; getenforce
RHCSA web
Enforcing
[root@server1 ~]# id natasha; getent passwd sarah | cut -d: -f7; sudo -lU natasha | tail -1
uid=2001(natasha) gid=2001(natasha) groups=2001(natasha),3000(sysadmins)
/sbin/nologin
    (ALL) ALL
[root@server1 ~]# ls -ld /common/admin; crontab -lu natasha
drwxrws---. 2 root sysadmins 6 Dec  1 12:40 /common/admin
*/2 9-17 * * 1-5 logger "EX200 in progress"
[root@server1 ~]# curl -s localhost:8080; su - remoteuser -c pwd
Hello from a Podman container
/rhome/remoteuser
[[/term]]
[[term title="server2 - quick self-check after reboot"]]
[root@server2 ~]# lvs datavg; findmnt -n /data; swapon --show | wc -l
  LV     VG     Attr       LSize
  datalv datavg -wi-ao---- 1008.00m
/data /dev/mapper/datavg-datalv xfs rw,relatime,seclabel
3
[root@server2 ~]# tuned-adm active; systemctl get-default; ls /var/log/journal | wc -l
Current active profile: virtual-guest
multi-user.target
1
[[/term]]
প্রতিটা সফল task-এ ৫ নম্বর ধরুন; ২০টা task = ১০০। **৭০%-এর বেশি** হলে আপনি exam-এর জন্য প্রস্তুতির কাছাকাছি (আসল exam-এর pass mark ৩০০-এর মধ্যে ২১০)।

**Lab সফল যদি:** reboot-এর পরে কমপক্ষে ১৪টা task টিকে থাকে এবং আপনি জানেন বাকিগুলো কেন fail করেছে।

@trouble
Problem | Possible Cause | Solution
Reboot-এর পরে server2 boot হয় না | fstab ভুল | Emergency shell-এ fstab ঠিক; সবসময় `mount -a`
সময়ে শেষ হয় না | একটা task-এ আটকে থাকা | ১০ মিনিটের বেশি হলে পরেরটায় যান, পরে ফিরুন
Script "Permission denied" | Execute permission নেই | `chmod +x`
Script command not found | PATH-এ নেই | /usr/local/bin-এ রাখুন বা full path

@summary
আমরা argument, condition, loop ও exit code সহ দুটো script লিখেছি, তারপর দুই machine-এ ২০টা task-এর ৩ ঘণ্টার mock exam দিয়েছি এবং reboot-এর পরে command দিয়ে নিজে grade করেছি।

@outcomes
- RHCSA-র shell scripting task করতে পারবেন
- পুরো exam সময়মতো শেষ করার অভ্যাস হবে
- Reboot-এর পরে নিজের কাজ verify করতে পারবেন
- কোন অংশ আরো practice দরকার তা চিনতে পারবেন

@practice
- নতুন VM-এ পুরো mock exam আবার দিন, এবার ২ ঘণ্টা ৩০ মিনিটে।
- Script-এ নতুন option যোগ করুন: `-c` দিলে শুধু missing user-এর সংখ্যা দেখাবে।
- একজন বন্ধুকে task তালিকা দিয়ে আপনার machine grade করতে বলুন।

**Exam কৌশল:**
- প্রথমে root password, network ও repository; সব কিছু এদের উপর নির্ভর করে।
- Storage সাবধানে; প্রতিটা fstab পরিবর্তনের পরে `mount -a`।
- মাঝামাঝি একবার reboot করে যা ফেরেনি ঠিক করুন, শেষে আবার reboot-এর সময় রাখুন।
- প্রতিটা শব্দ পড়ুন: UID, "secondary group", "persistent", size ও extent।
- Syntax ভুলে গেলে `man nmcli-examples`, `man 5 fstab`, `man semanage-fcontext`-এর EXAMPLES।
- Red Hat মাঝে মাঝে objective বদলায়; booking-এর আগে Red Hat website-এ বর্তমান EX200 objective দেখুন।

@seo
description: RHCSA shell scripting ও ২০ task-এর full mock exam বাংলায়: script argument, loop, exit code, self-check command ও exam strategy। RHEL 9 EX200 প্রস্তুতি।
keywords: RHCSA mock exam, RHCSA practice exam, bash scripting, EX200 preparation, RHCSA exam tips, RHCSA বাংলা
LAB,
];
