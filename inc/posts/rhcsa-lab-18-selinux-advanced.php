<?php
return [
    'title'   => 'RHCSA Lab 18: SELinux Troubleshooting গভীরে – ausearch, sealert, Context, Port ও Boolean',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:18',
    'level'   => 'Intermediate to advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-18.svg',
    'diagram' => false,
    'summary' => 'SELinux সমস্যা log দেখে সমাধান: ausearch ও sealert দিয়ে AVC denial পড়া, semanage fcontext + restorecon দিয়ে context ঠিক, অপ্রচলিত port যোগ, boolean flip – SELinux বন্ধ না করেই "permission denied" সারানো (exam-এর গুরুত্বপূর্ণ দক্ষতা)।',
    'lab'     => <<<'LAB'
@overview
Lab 8-এ SELinux-এর ভিত্তি করেছি; এখানে বাস্তব সমস্যা **log দেখে** সমাধান – exam-এ প্রায়ই service SELinux-এর কারণে কাজ করে না।

@scenario
Apache একটা অপ্রচলিত directory ও port-এ চলবে কিন্তু SELinux আটকাচ্ছে। Log পড়ে context, port ও boolean ঠিক করবেন – enforcing রেখে।

@objectives
- ausearch/sealert দিয়ে denial পড়া
- File context ঠিক (semanage + restorecon)
- Port label যোগ
- Boolean flip
- Enforcing রেখে সমাধান

@requirements
- RHEL 9 server1, httpd, setroubleshoot-server, policycoreutils-python-utils

@topology
Service → SELinux denial → audit.log → context/port/boolean fix।

@table
সমস্যা | টুল
কোথায় আটকাল | ausearch -m avc / sealert
File context | semanage fcontext + restorecon
Non-standard port | semanage port
Feature (homedir ইত্যাদি) | setsebool -P

@step Denial পড়া
#purpose
আন্দাজ নয় – log বলে ঠিক কী আটকাল।
#config
[[term title="server1 - read denials"]]
[root@server1 ~]# getenforce
Enforcing
[root@server1 ~]# ausearch -m avc -ts recent | tail
type=AVC ... denied { read } ... comm="httpd" name="index.html" scontext=...httpd_t tcontext=...default_t
[root@server1 ~]# sealert -a /var/log/audit/audit.log | less
# সমাধানের suggestion সহ বিস্তারিত
[[/term]]
#explain
- `ausearch -m avc -ts recent` → সাম্প্রতিক AVC denial।
- `sealert -a` → মানুষ-পাঠযোগ্য ব্যাখ্যা ও সম্ভাব্য সমাধান (setroubleshoot লাগে)।
- `tcontext=default_t` ইঙ্গিত দেয় file-এর context ভুল।
#expected
কোন context/port আটকাল বোঝা যায়।

@step File context ঠিক
#purpose
Service-কে সঠিক type label দিতে হবে (httpd_sys_content_t)।
#config
[[term title="server1 - fcontext"]]
[root@server1 ~]# semanage fcontext -a -t httpd_sys_content_t "/web(/.*)?"
[root@server1 ~]# restorecon -Rv /web
Relabeled /web/index.html from unconfined_u:object_r:default_t ... to ...httpd_sys_content_t
[root@server1 ~]# ls -Z /web/index.html
[[/term]]
#explain
- `semanage fcontext -a` → স্থায়ী নিয়ম (reboot/relabel-এ টেকে)।
- `restorecon` নিয়ম অনুযায়ী আসল label বসায়।
- শুধু `chcon` দিলে relabel-এ হারায় – তাই semanage+restorecon।
#expected
File-এ httpd_sys_content_t।

@step Port label
#purpose
Apache-কে অপ্রচলিত port-এ চলতে দিতে port label লাগে।
#config
[[term title="server1 - port"]]
[root@server1 ~]# semanage port -l | grep http_port_t
http_port_t   tcp   80, 81, 443, 488, 8008, 8009, 8443, 9000
[root@server1 ~]# semanage port -a -t http_port_t -p tcp 82
[root@server1 ~]# semanage port -l | grep http_port_t
http_port_t   tcp   82, 80, 81, ...
[[/term]]
#explain
SELinux জানে কোন port কোন service-এর; নতুন port যোগ না করলে service bind করতে পারে না।
#expected
82/tcp http_port_t-তে।

@step Boolean flip
#purpose
কিছু feature (homedir, network connect) boolean দিয়ে চালু।
#config
[[term title="server1 - boolean"]]
[root@server1 ~]# getsebool -a | grep httpd_enable_homedirs
httpd_enable_homedirs --> off
[root@server1 ~]# setsebool -P httpd_enable_homedirs on
[root@server1 ~]# getsebool httpd_enable_homedirs
httpd_enable_homedirs --> on
[[/term]]
#explain
`-P` → persistent (reboot-এ টেকে)। boolean ছাড়া policy পুনর্লিখন লাগত না – সহজ সমাধান।
#expected
Boolean on, স্থায়ী।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# systemctl restart httpd && curl -s http://localhost:82/ | head -1
[root@server1 ~]# ausearch -m avc -ts recent | wc -l
0
[[/term]]
**Lab সফল যদি:** enforcing রেখেই service কাজ করে, নতুন denial নেই।

@trouble
Problem | Possible Cause | Solution
restorecon-এ context বদলায় না | semanage নিয়ম নেই | আগে `semanage fcontext -a`
Service port-এ bind fail | port label নেই | `semanage port -a`
Boolean reboot-এ হারায় | `-P` বাদ | `setsebool -P`
sealert নেই | package নেই | `dnf install -y setroubleshoot-server`

@summary
ausearch/sealert দিয়ে denial পড়া, semanage fcontext+restorecon দিয়ে context, semanage port দিয়ে port ও setsebool -P দিয়ে boolean – SELinux enforcing রেখেই সমস্যা সমাধান শিখলাম।

@outcomes
- AVC denial পড়তে পারবেন
- File context ও port ঠিক করতে পারবেন
- Boolean দিয়ে feature চালু করবেন

@practice
- /srv/web-কে httpd_sys_content_t দিন ও relabel করুন।
- 8888/tcp http_port_t-তে যোগ করুন।
- `httpd_can_network_connect` on করে দেখুন।

@seo
description: RHCSA Lab 18 বাংলায়: SELinux troubleshooting, ausearch, sealert, semanage fcontext, restorecon, port ও boolean – enforcing রেখে permission denied সমাধান (RHEL 9)।
keywords: selinux troubleshooting bangla, ausearch sealert, semanage fcontext, restorecon, setsebool, rhcsa selinux, ex200
LAB,
];
