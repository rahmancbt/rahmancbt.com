<?php
return [
    'title'   => 'CCNA Lab 3: Cisco Router ও Switch Basic Configuration এবং SSH Setup (Step-by-Step)',
    'cat'     => 'ccna',
    'date'    => '2026-09-01',
    'level'   => 'Beginner',
    'time'    => '30 min lab',
    'image'   => '/images/blog/ccna-lab-01-basic-device-setup-ssh.svg',
    'summary' => 'নতুন Cisco router ও switch-এ প্রথম যে কাজগুলো করতে হয়: hostname, secure password, banner, SSH version 2 আর configuration save, সহজ ভাষায় step-by-step।',
    'lab'     => <<<'LAB'
@overview
প্রতিটা নতুন Cisco router বা switch হাতে পেলে প্রথমেই কিছু basic security configuration করতে হয়। এই lab-এ আমরা device-কে একটা নাম দেব, password দিয়ে সুরক্ষিত করব, login banner দেব এবং Telnet বন্ধ করে শুধু **SSH version 2** দিয়ে remote access চালু করব।

এই lab শেষ করলে আপনি যেকোনো নতুন Cisco device-কে নিরাপদভাবে network-এ যুক্ত করতে পারবেন। CCNA exam-এ এবং real office-এ এটাই সবচেয়ে বেশি ব্যবহৃত কাজ।

@scenario
Dhaka-র একটা ছোট office নতুন একটা Cisco router (**R1**) আর একটা switch (**SW1**) কিনেছে। IT admin চান:

- প্রতিটা device-এর আলাদা নাম থাকবে, যাতে চেনা সহজ হয়।
- কেউ যেন password ছাড়া configuration mode-এ ঢুকতে না পারে।
- Admin নিজের PC থেকে remotely login করবেন, কিন্তু Telnet নয় (কারণ Telnet password plain text-এ পাঠায়), শুধু **SSH** দিয়ে।
- Reboot হলেও configuration যেন হারিয়ে না যায়।

@objectives
- Router ও switch-এ hostname সেট করা
- `enable secret` দিয়ে privileged mode সুরক্ষিত করা
- Console আর VTY line-এ password ও timeout দেওয়া
- Login banner (MOTD) সেট করা
- SSH version 2 চালু করে Telnet বন্ধ করা
- Switch-এ management IP আর default gateway দেওয়া
- Configuration save এবং verify করা

@requirements
- Cisco Packet Tracer (8.x) অথবা real Cisco router (ISR 4321/2901) ও switch (Catalyst 2960)
- একটা Admin PC (Windows 10/11, built-in SSH client আছে)
- Console cable (real device-এর জন্য) এবং PuTTY/Tera Term
- Straight-through Ethernet cable ২টা
- Basic CLI mode জ্ঞান (User EXEC, Privileged EXEC, Global Config)

@topology
Admin PC switch-এর **Fa0/1** port-এ যুক্ত। Switch-এর **Gi0/1** port router-এর **G0/0** interface-এ যুক্ত। তিনটা device একই LAN 192.168.10.0/24-এ।

Device | Role | Connection
R1 | Gateway router, SSH server | G0/0 → SW1 Gi0/1
SW1 | Access switch, SSH-এ manage হবে | Fa0/1 → Admin PC, Gi0/1 → R1
Admin PC | IT admin-এর computer | NIC → SW1 Fa0/1

@table
Device | Interface | IP Address | Subnet Mask | Gateway | Role
R1 | G0/0 | 192.168.10.1 | 255.255.255.0 | – | Default gateway
SW1 | VLAN 1 (SVI) | 192.168.10.2 | 255.255.255.0 | 192.168.10.1 | Switch management
Admin PC | NIC | 192.168.10.10 | 255.255.255.0 | 192.168.10.1 | SSH client

@step Router-এ hostname ও privileged mode password সেট করা
#purpose
Hostname দিলে device চেনা সহজ হয় এবং SSH key তৈরির জন্যও hostname লাগে। `enable secret` দিলে কেউ password ছাড়া privileged mode-এ ঢুকতে পারবে না।
#config
[[term title="R1 - hostname and passwords"]]
Router> enable
Router# configure terminal
Enter configuration commands, one per line.  End with CNTL/Z.
Router(config)# hostname R1
R1(config)# enable secret Cisco@123
R1(config)# service password-encryption
R1(config)# no ip domain-lookup
[[/term]]
#explain
- `enable` → User EXEC (`>`) থেকে Privileged EXEC (`#`) mode-এ যায়।
- `configure terminal` → Global configuration mode-এ ঢোকে, যেখানে device-এর setting বদলানো যায়।
- `hostname R1` → device-এর নাম R1 করে; prompt-ও বদলে যায়।
- `enable secret Cisco@123` → privileged mode-এর password, যা **hash** করে রাখা হয়। `enable password` ব্যবহার করবেন না, কারণ ওটা plain text।
- `service password-encryption` → configuration-এর বাকি plain text password-গুলো লুকিয়ে রাখে।
- `no ip domain-lookup` → ভুল command টাইপ করলে router যেন DNS খুঁজতে গিয়ে আটকে না যায়।
#expected
Prompt `Router(config)#` থেকে বদলে `R1(config)#` হবে। এখন `enable` দিলে password চাইবে।

@step Login banner (MOTD) দেওয়া
#purpose
Banner দিয়ে login-এর আগে warning দেখানো হয় যে শুধু অনুমোদিত ব্যক্তি ঢুকতে পারবে। অনেক company-র security policy-তে এটা বাধ্যতামূলক।
#config
[[term title="R1 - banner"]]
R1(config)# banner motd # Authorized access only. Activity is logged. #
[[/term]]
#explain
- `banner motd` → "Message of the Day", login-এর আগে দেখায়।
- `#` চিহ্ন হলো delimiter; দুই `#`-এর মাঝের লেখাই banner।
#expected
Console বা SSH দিয়ে login করার সময় "Authorized access only. Activity is logged." লেখা দেখাবে।

@step Local admin user তৈরি ও SSH version 2 চালু করা
#purpose
SSH সব data **encrypt** করে পাঠায়, তাই password চুরি হয় না। SSH চালু করতে চারটা জিনিস লাগে: hostname, domain name, RSA key আর একটা local user।
#config
[[term title="R1 - SSH version 2"]]
R1(config)# ip domain-name lab.local
R1(config)# username admin privilege 15 secret Admin@123
R1(config)# crypto key generate rsa modulus 2048
The name for the keys will be: R1.lab.local
% The key modulus size is 2048 bits
% Generating 2048 bit RSA keys, keys will be non-exportable...
[OK] (elapsed time was 2 seconds)
R1(config)# ip ssh version 2
R1(config)# ip ssh time-out 60
R1(config)# ip ssh authentication-retries 3
[[/term]]
#explain
- `ip domain-name lab.local` → RSA key-এর নাম তৈরি হয় hostname + domain দিয়ে (R1.lab.local)।
- `username admin privilege 15 secret ...` → admin নামে user, privilege 15 মানে login করেই সরাসরি `#` mode।
- `crypto key generate rsa modulus 2048` → encryption key তৈরি করে। SSH v2-এর জন্য কমপক্ষে 768 bit লাগে; 2048 bit নিরাপদ।
- `ip ssh version 2` → পুরনো, দুর্বল SSH v1 বন্ধ রাখে।
- `time-out 60` ও `authentication-retries 3` → ৬০ সেকেন্ডে login না হলে বা ৩ বার ভুল হলে connection কেটে দেয়।
#expected
"[OK]" message আসবে এবং `%SSH-5-ENABLED: SSH 2.0 has been enabled` log দেখাতে পারে।

@step Console ও VTY line সুরক্ষিত করা
#purpose
Console port (সরাসরি cable) আর VTY line (remote access) দুটোতেই password আর timeout দরকার। VTY-তে শুধু SSH অনুমতি দিলে Telnet বন্ধ হয়ে যায়।
#config
[[term title="R1 - console and VTY lines"]]
R1(config)# line console 0
R1(config-line)# password Con@123
R1(config-line)# login
R1(config-line)# logging synchronous
R1(config-line)# exec-timeout 10 0
R1(config-line)# exit
R1(config)# line vty 0 4
R1(config-line)# login local
R1(config-line)# transport input ssh
R1(config-line)# exec-timeout 10 0
R1(config-line)# exit
[[/term]]
#explain
- `line console 0` → console port-এর setting।
- `password` + `login` → console-এ ঢুকতে password লাগবে।
- `logging synchronous` → টাইপ করার সময় log message যেন লেখার মাঝে না ঢোকে।
- `exec-timeout 10 0` → ১০ মিনিট কিছু না করলে নিজে থেকে logout।
- `line vty 0 4` → একসাথে ৫টা remote session।
- `login local` → Step 3-এর local username/password দিয়ে login।
- `transport input ssh` → **শুধু SSH**; Telnet বন্ধ।
#expected
এখন কেউ Telnet করলে connection refuse হবে; SSH কাজ করবে।

@step Router interface-এ IP দেওয়া ও configuration save করা
#purpose
Admin PC যেন router-এ SSH করতে পারে, তাই LAN interface-এ IP লাগবে। Router-এর interface default-এ shutdown থাকে, তাই `no shutdown` জরুরি। Save না করলে reboot-এ সব হারিয়ে যাবে।
#config
[[term title="R1 - interface and save"]]
R1(config)# interface g0/0
R1(config-if)# description LAN to SW1
R1(config-if)# ip address 192.168.10.1 255.255.255.0
R1(config-if)# no shutdown
%LINK-5-CHANGED: Interface GigabitEthernet0/0, changed state to up
R1(config-if)# end
R1# copy running-config startup-config
Destination filename [startup-config]?
Building configuration...
[OK]
[[/term]]
#explain
- `description` → interface-এর উদ্দেশ্য লিখে রাখা, troubleshooting-এ কাজে লাগে।
- `ip address` → IP ও subnet mask।
- `no shutdown` → interface চালু করে।
- `copy running-config startup-config` → RAM-এর চলমান configuration NVRAM-এ save করে। (`write memory` একই কাজ করে।)
#expected
Interface "up" হবে এবং save শেষে "[OK]" দেখাবে।

@step Switch-এ basic security ও management IP সেট করা
#purpose
Layer 2 switch-এ IP থাকে না port-এ; management-এর জন্য VLAN 1 interface (SVI)-তে IP দিতে হয়। অন্য network থেকে manage করতে `ip default-gateway` লাগে।
#config
[[term title="SW1 - management IP and SSH"]]
Switch> enable
Switch# configure terminal
Switch(config)# hostname SW1
SW1(config)# enable secret Cisco@123
SW1(config)# ip domain-name lab.local
SW1(config)# username admin privilege 15 secret Admin@123
SW1(config)# crypto key generate rsa modulus 2048
SW1(config)# ip ssh version 2
SW1(config)# interface vlan 1
SW1(config-if)# ip address 192.168.10.2 255.255.255.0
SW1(config-if)# no shutdown
SW1(config-if)# exit
SW1(config)# ip default-gateway 192.168.10.1
SW1(config)# line vty 0 15
SW1(config-line)# login local
SW1(config-line)# transport input ssh
SW1(config-line)# end
SW1# write memory
[[/term]]
#explain
- `interface vlan 1` → switch-এর virtual management interface।
- `ip default-gateway` → switch অন্য subnet-এর সাথে কথা বলার জন্য router-কে gateway হিসেবে ব্যবহার করবে।
- `line vty 0 15` → switch-এ ১৬টা VTY line থাকে, সবগুলোতে SSH-only।
- `write memory` → configuration save।
#expected
`show ip interface brief`-এ Vlan1 "up/up" এবং IP 192.168.10.2 দেখাবে।

@verify
**১. Interface status check করুন:**
[[term title="R1 - interfaces"]]
R1# show ip interface brief
Interface              IP-Address      OK? Method Status                Protocol
GigabitEthernet0/0     192.168.10.1    YES manual up                    up
GigabitEthernet0/1     unassigned      YES unset  administratively down down
[[/term]]
G0/0-এর Status ও Protocol দুটোই **up** হতে হবে।

**২. SSH চালু আছে কিনা দেখুন:**
[[term title="R1 - SSH status"]]
R1# show ip ssh
SSH Enabled - version 2.0
Authentication timeout: 60 secs; Authentication retries: 3
[[/term]]

**৩. Admin PC থেকে SSH login test করুন:**
[[term title="Admin PC - SSH test"]]
C:\> ssh admin@192.168.10.1
Password:
Authorized access only. Activity is logged.
R1#
[[/term]]
Banner দেখাবে এবং সরাসরি `R1#` prompt আসবে।

**৪. Telnet বন্ধ কিনা test করুন:** `telnet 192.168.10.1` দিলে "Connection refused" আসা উচিত।

**Lab সফল যদি:** SSH দিয়ে R1 ও SW1 দুটোতেই login হয়, Telnet না হয়, এবং router reload করার পরেও hostname ও password থাকে।

@trouble
Problem | Possible Cause | Solution
SSH connection refused | RSA key তৈরি হয়নি বা domain name নেই | `ip domain-name` দিয়ে আবার `crypto key generate rsa` দিন
Login-এ "% Login invalid" | VTY-তে `login local` নেই বা username ভুল | `line vty 0 4` → `login local`; `show run | include username` check করুন
PC থেকে ping-ই হয় না | Interface shutdown বা PC-র IP ভুল | `no shutdown` দিন; PC-র IP/gateway মিলিয়ে দেখুন
Switch-এ অন্য subnet থেকে SSH হয় না | `ip default-gateway` নেই | `ip default-gateway 192.168.10.1` দিন
Reload-এর পরে সব configuration নেই | Save করা হয়নি | `copy running-config startup-config`

@summary
এই lab-এ আমরা একটা নতুন Cisco router ও switch-কে নিরাপদ করেছি: hostname, hashed enable secret, banner, console ও VTY password, timeout, local user আর SSH version 2। Telnet বন্ধ করে শুধু encrypted SSH remote access রেখেছি, switch-এ management IP দিয়েছি এবং configuration save করেছি। এই কাজগুলো প্রতিটা নতুন device-এ সবার আগে করতে হয়।

@outcomes
- নতুন Cisco device-এর initial security configuration করতে পারবেন
- `enable secret` আর `enable password`-এর পার্থক্য বুঝবেন
- SSH v2 চালু ও verify করতে পারবেন
- Switch-এ management IP ও default gateway দিতে পারবেন
- Configuration save এবং basic show command দিয়ে verify করতে পারবেন

@practice
- SW1-এ একটা banner দিন এবং console-এ `exec-timeout 5 0` সেট করুন।
- `security passwords min-length 10` দিয়ে password-এর minimum length ১০ করুন।
- `login block-for 120 attempts 3 within 60` দিয়ে বারবার ভুল login-এ ২ মিনিট block করুন এবং test করুন।
- R1-এ দ্বিতীয় একটা user `support` (privilege 1) তৈরি করে SSH দিয়ে login করে পার্থক্য দেখুন।

@seo
description: Cisco router ও switch-এর basic configuration ও SSH setup step-by-step বাংলায়: hostname, enable secret, banner, VTY, SSH v2। CCNA lab with Packet Tracer।
keywords: CCNA lab, Cisco SSH configuration, Cisco router basic configuration, Packet Tracer lab, enable secret, CCNA বাংলা
LAB,
];
