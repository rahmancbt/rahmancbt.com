<?php
return [
    'title'   => 'RHCSA Lab 17: Scheduling – cron, at ও systemd Timer (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:17',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-17.svg',
    'diagram' => false,
    'summary' => 'নিয়মিত ও এককালীন কাজ স্বয়ংক্রিয় করা: crontab দিয়ে পুনরাবৃত্ত job, at দিয়ে একবারের job, এবং systemd service+timer দিয়ে calendar-ভিত্তিক scheduling – কোনটা কখন, access control সহ।',
    'lab'     => <<<'LAB'
@overview
Exam-এ "প্রতিদিন ৩টায় এই script চালাও" টাইপ task থাকে। cron, at ও systemd timer – তিন উপায় জানা দরকার।

@scenario
server1-এ student-এর জন্য একটা দৈনিক cron job, একটা at job এবং একটা systemd timer বানাবেন।

@objectives
- crontab (user ও system)
- cron time format
- at দিয়ে এককালীন job
- systemd service + timer
- Access control (cron.allow)

@requirements
- RHEL 9 server1 (crond, atd চালু)

@topology
cron (পুনরাবৃত্ত) · at (একবার) · systemd timer (calendar)।

@table
Tool | কখন
crontab | নিয়মিত (প্রতিদিন/ঘণ্টা)
at | একবার, নির্দিষ্ট সময়
systemd timer | calendar event, service-এর সাথে

@step crontab দিয়ে পুনরাবৃত্ত job
#purpose
নিয়মিত কাজের মূল টুল।
#config
[[term title="server1 - crontab"]]
[root@server1 ~]# crontab -e -u student
# min hour dom mon dow command
0 3 * * *  /usr/local/bin/backup.sh
*/10 * * * *  logger "RHCSA cron test"
[root@server1 ~]# crontab -l -u student
[[/term]]
#explain
- ৫ field: minute hour day-of-month month day-of-week।
- `*/10` → প্রতি ১০ মিনিট; `0 3 * * *` → প্রতিদিন ৩:০০।
- User crontab: `crontab -e -u <user>`; system-wide: /etc/cron.d/।
#expected
Job তালিকায়।

@step at দিয়ে এককালীন job
#purpose
একবার, ভবিষ্যতের নির্দিষ্ট সময়ে কাজ।
#config
[[term title="server1 - at"]]
[root@server1 ~]# systemctl enable --now atd
[root@server1 ~]# echo "systemctl restart httpd" | at 23:00
job 3 at Thu Dec  4 23:00:00 2026
[root@server1 ~]# atq
3	Thu Dec  4 23:00:00 2026 a root
[root@server1 ~]# atrm 3   # বাতিল
[[/term]]
#explain
`at <time>` → stdin থেকে command নেয়; `atq` তালিকা; `atrm` বাতিল। সময়: `23:00`, `now + 1 hour`, `10:00 AM tomorrow`।
#expected
at job queue-এ।

@step systemd service + timer
#purpose
Calendar-ভিত্তিক, log ও dependency সহ আধুনিক scheduling।
#config
[[term title="server1 - timer"]]
[root@server1 ~]# cat /etc/systemd/system/backup.service
[Unit]
Description=Backup job
[Service]
Type=oneshot
ExecStart=/usr/local/bin/backup.sh
[root@server1 ~]# cat /etc/systemd/system/backup.timer
[Unit]
Description=Run backup daily
[Timer]
OnCalendar=*-*-* 03:00:00
Persistent=true
[Install]
WantedBy=timers.target
[root@server1 ~]# systemctl daemon-reload
[root@server1 ~]# systemctl enable --now backup.timer
[root@server1 ~]# systemctl list-timers backup.timer
[[/term]]
#explain
- `.service` কী করবে, `.timer` কখন।
- `OnCalendar` format; `Persistent=true` → miss হলে পরে চালায়।
- timer enable করতে হয়, service নয়।
#expected
Timer list-timers-এ দেখা যায়।

@step Access control
#purpose
কে cron/at ব্যবহার করতে পারবে নিয়ন্ত্রণ।
#config
[[term title="server1 - allow"]]
[root@server1 ~]# echo student >> /etc/cron.allow
[root@server1 ~]# echo student >> /etc/at.allow
[[/term]]
#explain
`cron.allow`/`at.allow` থাকলে শুধু তালিকাভুক্ত user পারে; নইলে `cron.deny` দেখা হয়।
#expected
নির্দিষ্ট user-ই schedule করতে পারে।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# crontab -l -u student | grep backup
[root@server1 ~]# systemctl is-active backup.timer
active
[[/term]]
**Lab সফল যদি:** cron, at ও timer তিনটাই ঠিকভাবে schedule করে।

@trouble
Problem | Possible Cause | Solution
cron চলে না | crond বন্ধ | `systemctl enable --now crond`
at: command not found | atd/at নেই | `dnf install -y at; systemctl enable --now atd`
timer চলে না | timer enable হয়নি | service নয়, timer enable করুন
Permission denied | cron.allow-এ নেই | user যোগ করুন

@summary
crontab, at ও systemd service+timer দিয়ে পুনরাবৃত্ত, এককালীন ও calendar-ভিত্তিক scheduling এবং access control শিখলাম।

@outcomes
- cron job লিখতে পারবেন
- at দিয়ে এককালীন কাজ দেবেন
- systemd timer বানাতে পারবেন

@practice
- student-এর জন্য প্রতি সোমবার ৯টায় একটা job দিন।
- ২ মিনিট পরে একটা at job চালান।
- একটা timer বানিয়ে `OnCalendar=hourly` দিন।

@seo
description: RHCSA Lab 17 বাংলায়: cron, at ও systemd timer দিয়ে job scheduling, cron time format, OnCalendar ও access control – RHEL 9 EX200।
keywords: cron bangla, at job, systemd timer, oncalendar, crontab rhel 9, rhcsa scheduling, ex200
LAB,
];
