<?php
return [
    'title'   => 'RHCSA Lab 8: SELinux Troubleshooting – Mode, File Context, Port ও Boolean',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:08',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-08.svg',
    'diagram' => false,
    'summary' => 'SELinux enforcing রেখেই service চালু করা: custom folder থেকে website, non-standard port-এ Apache, boolean পরিবর্তন, AVC denial পড়া ও স্থায়ী সমাধান।',
    'lab'     => <<<'LAB'
@overview
"SELinux বন্ধ করে দিন" RHCSA-তে fail: grader reboot-এর পরে check করে SELinux enforcing কিনা। Exam-এ একটা service দেওয়া হয় যা SELinux-এর কারণে কাজ করছে না; আপনাকে **label, boolean বা port** খুঁজে ঠিক করতে হবে। এই lab সেই অবস্থা।

@scenario
Web team website রেখেছে /web folder-এ এবং Apache-কে port 82-তে চালাতে বলেছে (port 80 অন্য app-এর)। Configuration দেওয়ার পরে httpd চালু হয় না, পরে চালু হলেও 403 Forbidden দেখায়। Security policy অনুযায়ী SELinux enforcing থাকতেই হবে।

@objectives
- SELinux mode দেখা ও বদলানো
- AVC denial log পড়া
- `semanage port` দিয়ে port label যোগ করা
- `semanage fcontext` ও `restorecon` দিয়ে file context ঠিক করা
- Boolean স্থায়ীভাবে বদলানো
- SELinux troubleshooting-এর ক্রম মনে রাখা

@requirements
- RHEL 9 server1, httpd installed
- `policycoreutils-python-utils` (semanage command)
- Firewall (Lab 7)

@topology
Client → port 82 → server1 httpd (httpd_t) → /web (content)।

@table
Item | Value | SELinux type
Website folder | /web | httpd_sys_content_t (দরকার)
Apache port | 82/tcp | http_port_t (দরকার)
Boolean | httpd_enable_homedirs | on (উদাহরণ)
Mode | Enforcing | /etc/selinux/config

@step SELinux mode দেখা
#purpose
প্রথমেই নিশ্চিত হওয়া SELinux enforcing আছে এবং reboot-এর পরেও থাকবে।
#config
[[term title="server1 - SELinux mode"]]
[root@server1 ~]# getenforce
Enforcing
[root@server1 ~]# grep ^SELINUX= /etc/selinux/config
SELINUX=enforcing
[root@server1 ~]# setenforce 0; getenforce; setenforce 1
Permissive
[[/term]]
#explain
- `setenforce 0/1` → শুধু এখনকার জন্য (permissive/enforcing)।
- `/etc/selinux/config` → স্থায়ী setting। Task-এ "enforcing" বললে দুটোই check করুন।
#expected
Enforcing।

@step সমস্যা তৈরি ও denial খোঁজা
#purpose
Exam-এর মতো broken অবস্থা তৈরি করে log থেকে কারণ খোঁজা।
#config
[[term title="server1 - see the problem"]]
[root@server1 ~]# mkdir /web && echo "RHCSA web" > /web/index.html
[root@server1 ~]# sed -i 's/^Listen 80/Listen 82/; s#DocumentRoot "/var/www/html"#DocumentRoot "/web"#' /etc/httpd/conf/httpd.conf
[root@server1 ~]# printf '<Directory "/web">\n  Require all granted\n</Directory>\n' > /etc/httpd/conf.d/web.conf
[root@server1 ~]# systemctl restart httpd
Job for httpd.service failed because the control process exited with error code.
[root@server1 ~]# ausearch -m AVC -ts recent | grep denied | tail -1
type=AVC msg=audit(1764570321.412:233): avc:  denied  { name_bind } for  pid=2412 comm="httpd" src=82 scontext=system_u:system_r:httpd_t:s0 tcontext=system_u:object_r:reserved_port_t:s0 tclass=tcp_socket permissive=0
[[/term]]
#explain
Denial পড়ার পদ্ধতি: `httpd_t` (process) port 82-তে `name_bind` করতে চেয়েছে, কিন্তু port-এর label `reserved_port_t`, web port নয়।
#expected
AVC denial পাওয়া গেছে।

@step Port label যোগ করা
#purpose
SELinux শুধু `http_port_t` label-এর port-এ httpd চালাতে দেয়। Port 82 সেই তালিকায় যোগ করতে হবে।
#config
[[term title="server1 - port 82"]]
[root@server1 ~]# semanage port -l | grep ^http_port_t
http_port_t                    tcp      80, 81, 443, 488, 8008, 8009, 8443, 9000
[root@server1 ~]# semanage port -a -t http_port_t -p tcp 82
[root@server1 ~]# semanage port -l | grep ^http_port_t
http_port_t                    tcp      82, 80, 81, 443, 488, 8008, 8009, 8443, 9000
[root@server1 ~]# systemctl restart httpd && systemctl is-active httpd
active
[root@server1 ~]# firewall-cmd --permanent --add-port=82/tcp && firewall-cmd --reload
[[/term]]
#explain
`-a` add, `-t` type, `-p` protocol। semanage না থাকলে `dnf install policycoreutils-python-utils`।
#expected
httpd active।

@step File context ঠিক করা
#purpose
httpd চালু হলেও /web-এর label `default_t` হওয়ায় Apache file পড়তে পারে না (403)।
#config
[[term title="server1 - content label"]]
[root@server1 ~]# curl http://localhost:82
<title>403 Forbidden</title>
[root@server1 ~]# ls -Zd /web /var/www/html
unconfined_u:object_r:default_t:s0 /web
system_u:object_r:httpd_sys_content_t:s0 /var/www/html
[root@server1 ~]# semanage fcontext -a -t httpd_sys_content_t '/web(/.*)?'
[root@server1 ~]# restorecon -Rv /web
Relabeled /web from unconfined_u:object_r:default_t:s0 to unconfined_u:object_r:httpd_sys_content_t:s0
Relabeled /web/index.html from unconfined_u:object_r:default_t:s0 to unconfined_u:object_r:httpd_sys_content_t:s0
[root@server1 ~]# curl http://localhost:82
RHCSA web
[[/term]]
#explain
- `semanage fcontext -a` → নিয়ম লেখে (policy-তে স্থায়ী); `'/web(/.*)?'` = folder ও ভেতরের সব।
- `restorecon -Rv` → নিয়ম অনুযায়ী আসল label বদলায়।
- `ls -Z` → label দেখায়।
> warn: `chcon` দিয়েও label বদলায়, কিন্তু পরের relabel-এ (যেমন password reset-এর /.autorelabel) হারিয়ে যায়। সবসময় semanage fcontext + restorecon।
- `mv` করা file পুরনো label রাখে; copy বা নতুন file folder-এর label পায়।
#expected
curl-এ "RHCSA web"।

@step Boolean বদলানো
#purpose
Boolean দিয়ে ঐচ্ছিক আচরণ চালু/বন্ধ হয়, যেমন Apache user-দের public_html পড়বে কিনা বা database-এ connect করবে কিনা।
#config
[[term title="server1 - booleans"]]
[root@server1 ~]# getsebool -a | grep httpd_enable_homedirs
httpd_enable_homedirs --> off
[root@server1 ~]# setsebool -P httpd_enable_homedirs on
[root@server1 ~]# semanage boolean -l | grep httpd_can_network_connect_db
httpd_can_network_connect_db   (off  ,  off)  Allow httpd to can network connect db
[root@server1 ~]# setsebool -P httpd_can_network_connect_db on
[[/term]]
#explain
`-P` → স্থায়ী। এটা ছাড়া reboot-এ boolean আগের অবস্থায় ফেরে এবং task fail।
#expected
`getsebool`-এ on।

@verify
Reboot-এর পরে:
[[term title="server1 - after reboot"]]
[root@server1 ~]# getenforce
Enforcing
[root@server1 ~]# curl -s http://localhost:82
RHCSA web
[root@server1 ~]# ls -Zd /web | cut -d: -f3
httpd_sys_content_t
[root@server1 ~]# getsebool httpd_enable_homedirs
httpd_enable_homedirs --> on
[[/term]]
Troubleshooting ক্রম মনে রাখুন:
1. Service configuration ঠিক আছে? (`httpd -t`, `journalctl -u httpd`)
2. Firewall খোলা?
3. SELinux কী deny করছে? (`ausearch -m AVC -ts recent`)
4. ঠিক করুন **port**, **file context** বা **boolean**।

**Lab সফল যদি:** SELinux enforcing অবস্থায় port 82-তে /web-এর content দেখা যায়, reboot-এর পরেও।

@trouble
Problem | Possible Cause | Solution
httpd start হয় না | Port label নেই বা config error | `semanage port -a`; `httpd -t`
403 Forbidden | File context ভুল বা Directory permission নেই | semanage fcontext + restorecon; `Require all granted`
Reboot-এর পরে আবার 403 | chcon ব্যবহার করা হয়েছিল | semanage fcontext দিয়ে নিয়ম লিখুন
Boolean reboot-এ বন্ধ | `-P` দেওয়া হয়নি | `setsebool -P`
বাইরে থেকে খোলে না, localhost-এ খোলে | Firewall | `firewall-cmd --permanent --add-port=82/tcp`

@summary
আমরা SELinux enforcing রেখে httpd-কে port 82-তে /web থেকে চালিয়েছি: AVC denial পড়ে port label যোগ করেছি, semanage fcontext ও restorecon দিয়ে file context ঠিক করেছি, এবং boolean স্থায়ীভাবে বদলেছি।

@outcomes
- SELinux mode ও context বুঝবেন
- AVC denial পড়ে কারণ খুঁজতে পারবেন
- Port, file context ও boolean স্থায়ীভাবে ঠিক করতে পারবেন

@practice
- /srv/site থেকে port 8888-এ Apache চালান, SELinux enforcing রেখে।
- /root থেকে একটা file `mv` করে /var/www/html-এ আনুন এবং ভুল label ঠিক করুন।
- Apache-কে email পাঠানোর boolean খুঁজে চালু করুন।

@seo
description: RHCSA SELinux troubleshooting বাংলায় step-by-step: getenforce, ausearch AVC, semanage port, semanage fcontext, restorecon ও setsebool। RHEL 9 lab।
keywords: SELinux troubleshooting, semanage fcontext, restorecon, SELinux port, setsebool, RHCSA SELinux বাংলা
LAB,
];
