<?php
return [
    'title'   => 'CCNA Lab 15: AAA with RADIUS ও Device Hardening – কেন্দ্রীয় Login, Local Fallback, Login Block ও Secure Management',
    'cat'     => 'ccna',
    'date'    => '2026-09-27',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccna-lab-aaa-radius-device-hardening.svg',
    'summary' => 'সব router/switch-এ একটা RADIUS server দিয়ে login, server না পেলে local user, privilege level, password policy, brute-force-এ login block, শুধু SSH ও নির্দিষ্ট subnet থেকে management, অপ্রয়োজনীয় service বন্ধ এবং login banner।',
    'lab'     => <<<'LAB'
@overview
প্রতিটা device-এ আলাদা username/password রাখলে কর্মী চলে গেলে ২০টা device-এ হাত দিতে হয়, আর কে কী করল তার হিসাব থাকে না। **AAA** তিনটা কাজ:

অংশ | প্রশ্ন | উদাহরণ
Authentication | তুমি কে? | username/password, RADIUS
Authorization | কী করতে পারবে? | privilege 15 বনাম 1
Accounting | কী করেছ? | কে কখন কোন command দিল

Server | Protocol | Port | বৈশিষ্ট্য
RADIUS | UDP | 1812/1813 | open standard, শুধু password encrypt, Wi-Fi/VPN-এ বেশি
TACACS+ | TCP | 49 | Cisco, পুরো packet encrypt, command-by-command authorization

@scenario
Office-এর R1-এ এখন local `admin` user আর telnet চালু (Lab 3-এর আগের অবস্থা)। নিরাপত্তা audit বলেছে:

- Login হবে কেন্দ্রীয় RADIUS server (10.0.0.50) দিয়ে; server বন্ধ থাকলে local emergency account।
- ২ মিনিটে ৩ বার ভুল password দিলে login ১২০ সেকেন্ডের জন্য বন্ধ।
- শুধু SSH, শুধু admin subnet 10.0.0.0/24 থেকে।
- Password কমপক্ষে ১০ অক্ষর, সব password encrypted।

@objectives
- `aaa new-model` ও method list
- RADIUS server configure (Packet Tracer AAA service)
- Local fallback user
- Password policy ও encryption
- Login block-for
- VTY-তে SSH-only ও ACL
- অপ্রয়োজনীয় service বন্ধ, banner
- যাচাই ও test

@requirements
- Packet Tracer: router, switch, server (AAA service), admin PC
- CCNA Lab 3 (SSH basic), Lab 9 (ACL)

@topology
Admin PC ও RADIUS server 10.0.0.0/24-এ, R1 G0/1 10.0.0.1।

@table
Item | Value
RADIUS server | 10.0.0.50, key `Rad#Key-2026`, port 1812
RADIUS users | rahman / Rahman#2026 (admin)
Local fallback | emergency / Emerg#Local-2026, privilege 15
Management ACL | 10.0.0.0/24 only
Login block | 3 fails in 120s → block 120s

@step RADIUS server-এ client ও user
#purpose
Server-কে জানানো কোন device (NAS) কোন key দিয়ে আসবে এবং কোন user বৈধ।
#config
Packet Tracer → Server (10.0.0.50) → Services → **AAA**: Service On।

Client Name | Client IP | Secret | Server Type
R1 | 10.0.0.1 | Rad#Key-2026 | Radius

User Setup: Username **rahman**, Password **Rahman#2026** → Add।
#explain
বাস্তবে RADIUS server = Windows NPS, FreeRADIUS বা Cisco ISE। NPS-এ Network Policy-তে `Service-Type = Administrative` ও Cisco-AV-Pair `shell:priv-lvl=15` দিলে user সরাসরি privileged mode পায়।
#expected
Client ও user তালিকায়।

@step Local fallback user ও password policy
#purpose
RADIUS server বন্ধ বা network সমস্যায় নিজেকে lock out না করা।
#config
[[term title="R1 - local user and passwords"]]
R1(config)# security passwords min-length 10
R1(config)# username emergency privilege 15 algorithm-type scrypt secret Emerg#Local-2026
R1(config)# enable algorithm-type scrypt secret Enable#2026-R1
R1(config)# service password-encryption
[[/term]]
#explain
- `secret` (scrypt/SHA-256) hash হিসেবে রাখে; `password` (type 7) সহজে উল্টানো যায়।
- `service password-encryption` শুধু type 7 লুকায় (console/line password), শক্ত সুরক্ষা নয়।
- Packet Tracer-এ algorithm-type না থাকলে `username emergency privilege 15 secret ...` দিন।
#expected
`show run | include username` hash দেখায়, plain text নয়।

@step AAA চালু ও RADIUS server যোগ
#purpose
Device-কে কেন্দ্রীয় authentication ব্যবহার করতে বলা।
#config
[[term title="R1 - AAA with RADIUS"]]
R1(config)# aaa new-model
R1(config)# radius server RAD1
R1(config-radius-server)# address ipv4 10.0.0.50 auth-port 1812 acct-port 1813
R1(config-radius-server)# key Rad#Key-2026
R1(config-radius-server)# exit
R1(config)# aaa authentication login default group radius local
R1(config)# aaa authorization exec default group radius local
R1(config)# aaa accounting exec default start-stop group radius
R1(config)# ip radius source-interface g0/1
[[/term]]
#explain
- **method list** `group radius local` = আগে RADIUS; server **সাড়া না দিলে** local। (RADIUS "wrong password" বললে local চেষ্টা হয় না।)
- `default` list সব line-এ (console, VTY) প্রয়োগ হয়। Console-এ শুধু local চাইলে আলাদা named list বানিয়ে `line con 0` → `login authentication CONSOLE`।
- পুরনো syntax (Packet Tracer): `radius-server host 10.0.0.50 key Rad#Key-2026`।
> warn: `aaa new-model` দেওয়ার সাথে সাথে login পদ্ধতি বদলে যায়। একটা SSH session খোলা রেখে নতুন session দিয়ে পরীক্ষা করুন।
#expected
নতুন login RADIUS user দিয়ে কাজ করে।

@step Login brute-force সুরক্ষা
#purpose
Password guessing ধীর করে দেওয়া।
#config
[[term title="R1 - login protection"]]
R1(config)# login block-for 120 attempts 3 within 120
R1(config)# login quiet-mode access-class 10
R1(config)# login on-failure log
R1(config)# login on-success log
R1(config)# login delay 2
[[/term]]
#explain
- ১২০ সেকেন্ডে ৩টা ব্যর্থ login → ১২০ সেকেন্ড "quiet mode", কেউ login করতে পারবে না…
- …শুধু ACL 10-এর address (admin subnet) ছাড়া (`quiet-mode access-class`), যাতে attacker admin-কেও আটকাতে না পারে।
- `login delay 2` → প্রতি চেষ্টার মাঝে ২ সেকেন্ড।
#expected
`show login` এ policy দেখা যায়।

@step VTY: শুধু SSH, শুধু admin subnet
#purpose
Management শুধু encrypted ও নির্দিষ্ট জায়গা থেকে।
#config
[[term title="R1 - secure VTY lines"]]
R1(config)# ip domain-name office.local
R1(config)# crypto key generate rsa modulus 2048
R1(config)# ip ssh version 2
R1(config)# ip ssh time-out 60
R1(config)# ip ssh authentication-retries 3
R1(config)# access-list 10 permit 10.0.0.0 0.0.0.255
R1(config)# line vty 0 15
R1(config-line)# transport input ssh
R1(config-line)# access-class 10 in
R1(config-line)# exec-timeout 10 0
R1(config-line)# exit
R1(config)# line con 0
R1(config-line)# exec-timeout 5 0
R1(config-line)# logging synchronous
[[/term]]
#explain
- `transport input ssh` → telnet বন্ধ।
- `access-class 10 in` → শুধু admin subnet থেকে SSH।
- `exec-timeout` → ভুলে খোলা session নিজে বন্ধ হয়।
#expected
Admin PC থেকে SSH কাজ করে, অন্য subnet থেকে "connection refused"।

@step অপ্রয়োজনীয় service বন্ধ ও banner
#purpose
Attack surface কমানো ও আইনি সতর্কবার্তা।
#config
[[term title="R1 - hardening"]]
R1(config)# no ip http server
R1(config)# no ip http secure-server
R1(config)# no cdp run
R1(config)# no ip source-route
R1(config)# no service pad
R1(config)# service tcp-keepalives-in
R1(config)# banner login ^ Authorized access only. All activity is logged. ^
R1(config)# end
R1# copy running-config startup-config
[[/term]]
#explain
- Web GUI ব্যবহার না করলে http বন্ধ।
- CDP পুরো বন্ধ করলে IP phone/troubleshooting-এ অসুবিধা; শুধু WAN-এ বন্ধ করাও যথেষ্ট (Lab 14)।
- Banner-এ "Welcome" লিখবেন না।
#expected
`show ip http server status` → disabled।

@verify
[[term title="Admin PC - SSH test"]]
C:\> ssh -l rahman 10.0.0.1
Password:
Authorized access only. All activity is logged.
R1#
[[/term]]
[[term title="R1 - verification"]]
R1# show aaa servers
RADIUS: id 1, priority 1, host 10.0.0.50, auth-port 1812, acct-port 1813
     State: current UP, duration 312s, previous duration 0s
     Authen: request 3, timeouts 0, failover 0, retransmission 0
R1# show login
     A login delay of 2 seconds is applied.
     Quiet-Mode access list 10 is applied.
     Router enabled to watch for login Attacks.
     If more than 3 login failures occur in 120 seconds or less,
     logins will be disabled for 120 seconds.
R1# show users
[[/term]]
- RADIUS server বন্ধ করলে `emergency` local user দিয়ে login হয়।
- ৩ বার ভুল password-এ quiet mode, log-এ `%SEC_LOGIN-1-QUIET_MODE_ON`।

@trouble
Problem | Cause | Fix
RADIUS user দিয়ে login ব্যর্থ, local-ও না | key অমিল (server reject করে, fallback হয় না) | দুই দিকে একই key, server-এ client IP
`aaa new-model`-এর পরে console-এ ঢুকতে পারছি না | default list-এ RADIUS, server নেই এবং local user নেই | password recovery; ভবিষ্যতে আগে local user
Server UP কিন্তু timeout | source interface ভুল, server ভিন্ন IP থেকে request পায় | `ip radius source-interface`
SSH "connection refused" | access-class বা transport input | ACL-এ admin subnet, `transport input ssh`
User exec mode-এ ঢোকে, privileged নয় | authorization বা priv-lvl attribute নেই | `aaa authorization exec`, server-এ priv-lvl=15

@summary
RADIUS server-এ client ও user বানিয়ে `aaa new-model` দিয়ে কেন্দ্রীয় authentication, local fallback, accounting, password policy, login block, SSH-only ও ACL-সীমিত VTY, অপ্রয়োজনীয় service বন্ধ এবং banner দিয়ে router hardening করলাম।

@outcomes
- AAA-র তিন অংশ ও RADIUS/TACACS+ তুলনা বলতে পারবেন
- AAA method list ও fallback configure করতে পারবেন
- Cisco device hardening checklist প্রয়োগ করতে পারবেন

@practice
1. একই lab TACACS+ দিয়ে করুন (Packet Tracer AAA-তে Server Type Tacacs) এবং `aaa authorization commands 15`।
2. Console-এর জন্য `CONSOLE` নামে শুধু local method list বানান।
3. Privilege level 5-এর একটা user বানান যে শুধু `show` চালাতে পারে (`privilege exec level 5 show`)।

@seo
description: CCNA Lab 15 বাংলায়: Cisco AAA new-model RADIUS authentication, local fallback, accounting, login block-for, SSH only VTY access-class, password policy ও device hardening – CLI step-by-step।
keywords: Cisco AAA RADIUS, aaa new-model, RADIUS vs TACACS+, login block-for, device hardening Cisco, SSH access-class, CCNA security lab bangla
LAB,
];
