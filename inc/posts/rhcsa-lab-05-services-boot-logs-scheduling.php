<?php
return [
    'title'   => 'RHCSA Lab 5: systemd Service, Boot Target, Root Password Reset, Journal, tuned ও Job Scheduling',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:05',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-05.svg',
    'diagram' => false,
    'summary' => 'ভুলে যাওয়া root password reset, systemd দিয়ে service ও boot target, process priority, reboot-এর পরেও log রাখা, tuned profile এবং cron, at ও systemd timer দিয়ে job schedule।',
    'lab'     => <<<'LAB'
@overview
এই lab-এ systemd-সম্পর্কিত কয়েকটা exam objective একসাথে। সবচেয়ে গুরুত্বপূর্ণ **root password reset**: exam-এ এমন machine থাকতে পারে যার root password জানা নেই, আর সেই machine-এর বাকি সব task এর উপর নির্ভর করে।

@scenario
একজন admin চাকরি ছেড়েছেন, server2-এর root password কেউ জানে না। নতুন admin-কে password reset করতে হবে, web server boot-এ চালু হওয়ার ব্যবস্থা করতে হবে, server যেন graphical mode-এ boot না করে, reboot-এর পরেও log থাকে, VM-এর জন্য সঠিক performance profile লাগে, আর কিছু কাজ নির্দিষ্ট সময়ে নিজে থেকে চলবে।

@objectives
- `rd.break` দিয়ে root password reset করা
- Service enable/start/mask এবং default target সেট করা
- Process খোঁজা, priority বদলানো ও বন্ধ করা
- Persistent journal চালু করা ও log খোঁজা
- tuned profile প্রয়োগ করা
- cron, at ও systemd timer দিয়ে job schedule করা

@requirements
- RHEL 9 server1/server2, console access (VM console)
- httpd installed (Lab 4)
- tuned ও at package (`dnf install -y tuned at`)

@topology
একটা machine-এ systemd, journald, tuned, crond, atd।

@table
Item | Value | Purpose
Service | httpd | boot-এ চালু
Default target | multi-user.target | Text mode boot
Journal | Storage=persistent, /var/log/journal | Reboot-এর পরেও log
tuned | virtual-guest | VM-এর জন্য
cron | natasha: */2 9-17 * * 1-5 | Office সময়ে job

@step Root password reset (rd.break)
#purpose
Root password ছাড়া machine-এর কোনো কাজ করা যায় না। Boot-এর মাঝখানে emergency shell-এ ঢুকে password বদলানো যায়।
#config
1. Reboot করুন; GRUB menu-তে প্রথম entry-তে **e** চাপুন।
2. `linux` দিয়ে শুরু লাইনের শেষে যোগ করুন: `rd.break`
3. **Ctrl + X** চাপুন; `switch_root:/#` prompt আসবে।
[[term title="server2 - emergency shell"]]
switch_root:/# mount -o remount,rw /sysroot
switch_root:/# chroot /sysroot
sh-5.1# passwd root
New password:
Retype new password:
passwd: all authentication tokens updated successfully.
sh-5.1# touch /.autorelabel
sh-5.1# exit
switch_root:/# exit
[[/term]]
#explain
- `/sysroot` প্রথমে read-only; `remount,rw` দিয়ে লেখার উপযোগী।
- `chroot /sysroot` → আসল system-এর ভেতরে।
- `touch /.autorelabel` → পরের boot-এ SELinux label ঠিক করে।
> warn: `/.autorelabel` কখনো বাদ দেবেন না। নাহলে /etc/shadow-এর ভুল SELinux label-এর কারণে login হবে না। Relabel-এ এক-দুই মিনিট লাগে, অপেক্ষা করুন।
#expected
Relabel শেষে নতুন password দিয়ে root login হবে।

@step Service ও boot target
#purpose
Exam reboot-এর পরে check হয়; শুধু start করা কিন্তু enable না করা service fail হিসেবে গণ্য।
#config
[[term title="server1 - systemd services and target"]]
[root@server1 ~]# systemctl enable --now httpd
Created symlink /etc/systemd/system/multi-user.target.wants/httpd.service → /usr/lib/systemd/system/httpd.service.
[root@server1 ~]# systemctl is-active httpd; systemctl is-enabled httpd
active
enabled
[root@server1 ~]# systemctl mask cups
Created symlink /etc/systemd/system/cups.service → /dev/null.
[root@server1 ~]# systemctl get-default
graphical.target
[root@server1 ~]# systemctl set-default multi-user.target
Created symlink /etc/systemd/system/default.target → /usr/lib/systemd/system/multi-user.target.
[[/term]]
#explain
- `enable` → boot-এ চালু; `--now` → এখনই চালু।
- `mask` → কোনোভাবেই চালু করা যাবে না।
- `multi-user.target` → text mode; `graphical.target` → GUI।
#expected
httpd active ও enabled; default target multi-user।

@step Process খোঁজা ও priority
#purpose
কোনো process CPU দখল করলে খুঁজে priority কমানো বা বন্ধ করা।
#config
[[term title="server1 - processes"]]
[root@server1 ~]# ps aux --sort=-%cpu | head -3
USER         PID %CPU %MEM    VSZ   RSS TTY      STAT START   TIME COMMAND
root        2211 98.7  0.1 223456  1024 pts/0    R    11:20   1:02 dd if=/dev/zero of=/dev/null
[root@server1 ~]# renice -n 10 -p 2211
2211 (process ID) old priority 0, new priority 10
[root@server1 ~]# kill 2211
[root@server1 ~]# nice -n 15 tar -czf /tmp/big.tgz /usr &
[[/term]]
#explain
Nice value -20 (সবচেয়ে বেশি priority) থেকে 19 (সবচেয়ে কম)। `renice` চলমান process-এর, `nice` নতুন process-এর।
#expected
dd process-এর priority কমে, তারপর বন্ধ।

@step Persistent journal
#purpose
Default-এ journal RAM-এ থাকে, reboot-এ মুছে যায়। Exam task: "journal persistent করুন"।
#config
[[term title="server1 - persistent journal"]]
[root@server1 ~]# mkdir -p /var/log/journal
[root@server1 ~]# sed -i 's/^#Storage=.*/Storage=persistent/' /etc/systemd/journald.conf
[root@server1 ~]# systemctl restart systemd-journald
[root@server1 ~]# journalctl -u sshd --since today --no-pager | tail -2
Dec 01 11:24:03 server1 sshd[2301]: Accepted password for natasha from 172.25.250.11 port 51022 ssh2
[root@server1 ~]# journalctl -p err -b --no-pager | tail -2
[[/term]]
#explain
- /var/log/journal folder থাকলেই journal disk-এ লেখা হয়; Storage=persistent নিশ্চিত করে।
- `-u sshd` service অনুযায়ী, `-p err` শুধু error, `-b` বর্তমান boot।
#expected
/var/log/journal-এ machine-id নামে folder।

@step tuned profile
#purpose
Workload অনুযায়ী kernel ও disk setting ঠিক করে performance বাড়ায়।
#config
[[term title="server1 - tuned"]]
[root@server1 ~]# dnf install -y tuned && systemctl enable --now tuned
[root@server1 ~]# tuned-adm recommend
virtual-guest
[root@server1 ~]# tuned-adm profile virtual-guest
[root@server1 ~]# tuned-adm active
Current active profile: virtual-guest
[[/term]]
#explain
Exam-এ সাধারণত "recommended profile প্রয়োগ করুন"; `recommend` যা বলে সেটাই দিন।
#expected
Active profile virtual-guest।

@step cron, at ও systemd timer
#purpose
Exam task: natasha সোম–শুক্র, ৯টা–৫টা প্রতি ২ মিনিটে `logger "EX200 in progress"` চালাবে।
#config
[[term title="server1 - cron and at"]]
[root@server1 ~]# crontab -e -u natasha
[root@server1 ~]# crontab -l -u natasha
*/2 9-17 * * 1-5 logger "EX200 in progress"
[root@server1 ~]# systemctl enable --now atd
[root@server1 ~]# echo "date >> /tmp/at-test.log" | at now + 5 minutes
job 1 at Mon Dec  1 11:35:00 2026
[root@server1 ~]# atq
1	Mon Dec  1 11:35:00 2026 a root
[[/term]]
Systemd timer (`/etc/systemd/system/` এ দুটো file):
<pre class="code"><code># backup.service
[Unit]
Description=Nightly etc backup
[Service]
Type=oneshot
ExecStart=/bin/bash -c 'tar -czf /root/etc-$(date +%%F).tgz /etc'

# backup.timer
[Unit]
Description=Run backup.service every night
[Timer]
OnCalendar=*-*-* 02:00:00
Persistent=true
[Install]
WantedBy=timers.target</code></pre>
[[term title="server1 - enable the timer"]]
[root@server1 ~]# systemctl daemon-reload
[root@server1 ~]# systemctl enable --now backup.timer
[root@server1 ~]# systemctl list-timers backup.timer --no-pager
NEXT                        LEFT     LAST PASSED UNIT         ACTIVATES
Tue 2026-12-02 02:00:00 +06 14h left -    -      backup.timer backup.service
[[/term]]
#explain
- Cron field: minute, hour, day of month, month, day of week। `*/2` = প্রতি ২ মিনিট, `9-17` = ৯টা থেকে ১৭:৫৮, `1-5` = সোম–শুক্র। "৫টা পর্যন্ত" কঠোরভাবে হলে `9-16`।
- `at` → একবার চালানো job।
- Timer-এ `%%` → systemd-এ `%` লিখতে দুইবার; `Persistent=true` → machine বন্ধ থাকলে চালু হলেই চালায়।
#expected
crontab-এ লাইন, atq-তে job, timer-এর পরের সময়।

@verify
Reboot করে check করুন:
[[term title="server1 - after reboot"]]
[root@server1 ~]# systemctl is-enabled httpd; systemctl get-default
enabled
multi-user.target
[root@server1 ~]# journalctl --list-boots | tail -2
 -1 8f1c... Mon 2026-12-01 09:02:11 +06—Mon 2026-12-01 12:40:02 +06
  0 2b7a... Mon 2026-12-01 12:40:31 +06—Mon 2026-12-01 12:41:05 +06
[root@server1 ~]# tuned-adm active
Current active profile: virtual-guest
[[/term]]
`--list-boots`-এ একাধিক boot দেখা মানে journal persistent।

**Lab সফল যদি:** reboot-এর পরে service, target, journal, tuned ও cron সব ঠিক থাকে, এবং server2-এ নতুন root password কাজ করে।

@trouble
Problem | Possible Cause | Solution
Password reset-এর পরে login হয় না | `/.autorelabel` বাদ পড়েছে | আবার rd.break করে touch /.autorelabel
"Read-only file system" chroot-এ | remount করা হয়নি | `mount -o remount,rw /sysroot`
Reboot-এ service চালু হয় না | শুধু start করা | `systemctl enable`
Cron job চলে না | ভুল user-এর crontab বা syntax | `crontab -l -u natasha`; `journalctl -u crond`
at কাজ করে না | atd চালু নেই | `systemctl enable --now atd`

@summary
আমরা rd.break দিয়ে root password reset করেছি, service enable/mask ও default target সেট করেছি, process priority নিয়ন্ত্রণ করেছি, journal persistent করেছি, tuned profile দিয়েছি এবং cron, at ও systemd timer দিয়ে job schedule করেছি।

@outcomes
- RHEL 9-এ root password recover করতে পারবেন
- systemd দিয়ে service ও boot target manage করতে পারবেন
- journalctl দিয়ে log বিশ্লেষণ করতে পারবেন
- বিভিন্ন পদ্ধতিতে job schedule করতে পারবেন

@practice
- server2-এর root password না জেনে reset করুন।
- server2 default-এ text target-এ boot করান।
- harry-র জন্য প্রতিদিন ১৪:২৩-এ /tmp/harry.log-এ তারিখ লেখার cron job বানান।

@seo
description: RHCSA systemd ও boot বাংলায় step-by-step: root password reset rd.break, systemctl, default target, persistent journal, tuned, cron, at ও systemd timer। RHEL 9 lab।
keywords: RHCSA root password reset, systemctl, journalctl persistent, tuned-adm, cron at, systemd timer বাংলা
LAB,
];
