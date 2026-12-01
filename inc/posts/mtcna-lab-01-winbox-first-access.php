<?php
return [
    'title'   => 'MTCNA Lab 1: Winbox দিয়ে প্রথম Access ও Secure Baseline – Reset, Identity, User, Services, Safe Mode',
    'cat'     => 'mtcna',
    'date'    => '2026-11-01',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/mtcna-lab-01-winbox-first-access.svg',
    'summary' => 'নতুন MikroTik router-এ Winbox দিয়ে MAC address-এ login, default config reset, identity, নিজের admin user, management IP, অপ্রয়োজনীয় service বন্ধ, MAC server সীমিত করা এবং Safe Mode ব্যবহার। MTCNA course-এর প্রথম module।',
    'lab'     => <<<'LAB'
@overview
MTCNA (MikroTik Certified Network Associate) course শুরু হয় router-এ প্রথমবার ঢোকা আর সেটাকে নিরাপদ করা দিয়ে। Factory default config-এ admin user-এর password খালি থাকে (পুরনো model-এ) এবং অনেক service চালু থাকে। এই lab-এ blank router থেকে একটা **secure baseline** বানাব, যেটা পরের সব MTCNA lab-এর শুরু।

প্রতিটা step **CLI (New Terminal)** আর **Winbox screen** দুইভাবেই দেখানো হয়েছে। ছবিগুলো Winbox-এর আঁকা illustration, লাল নম্বর = কোন ক্রমে click করবেন।

@scenario
Office-এর জন্য নতুন MikroTik hAP ac² এসেছে। IT admin চান:

- Router-এ প্রথমবার ঢুকে পুরনো/default config মুছে ফেলবেন।
- Router-এর নাম **Office-GW**, admin-এর নিজের user থাকবে, default `admin` বন্ধ।
- Router শুধু LAN (192.168.88.0/24) থেকে manage করা যাবে; telnet, ftp, web বন্ধ।
- ভুল config দিয়ে নিজেকে lock out না করার জন্য Safe Mode ব্যবহার করবেন।

@objectives
- Winbox দিয়ে MAC address-এ login করা (IP ছাড়াই)
- `no-defaults` দিয়ে configuration reset করা
- Router identity ও নিজের full user তৈরি, admin disable
- Management IP দেওয়া
- IP services বন্ধ/সীমিত করা
- MAC server ও neighbor discovery শুধু LAN-এ সীমিত করা
- Safe Mode ও `/export` বোঝা

@requirements
- MikroTik router (যেকোনো RouterBOARD বা CHR) RouterOS v7
- Windows PC/laptop + **Winbox 3.40+** (mikrotik.com/download থেকে) বা Winbox 4
- একটা Ethernet cable (laptop → router ether2)
- Laptop-এ IP 192.168.88.10/24 (step 5-এর পরে)

@topology
Admin laptop ether2-তে যুক্ত। ether1 (WAN) এই lab-এ ব্যবহার হবে না; Lab 2-তে internet দেওয়া হবে।

@table
Item | Value | Notes
Router identity | Office-GW | prompt-এ দেখাবে
Management IP | 192.168.88.1/24 on ether2 | Lab 2-তে bridge-lan-এ সরানো হবে
Admin laptop | 192.168.88.10/24 | gateway লাগবে না
New user | rahman (group full) | allowed-address 192.168.88.0/24
Interface list | LAN = ether2 | MAC server, neighbor discovery
Services on | winbox 8291, ssh 22 | শুধু 192.168.88.0/24 থেকে

@step Winbox দিয়ে MAC address-এ login
#purpose
নতুন বা reset করা router-এ IP না থাকলেও Winbox **Layer 2 (MAC address)** দিয়ে connect করতে পারে। এটাই MikroTik-এর সবচেয়ে বড় সুবিধা।
#config
1. Laptop-কে ether2-তে cable দিয়ে যুক্ত করুন, Winbox খুলুন।
2. **Neighbors** tab-এ router দেখা যাবে (MAC D4:CA:6D:...); না দেখালে **Refresh**।
3. MAC address-এ click করুন যাতে **Connect To**-তে MAC বসে।
4. Login `admin`, Password: নতুন model-এ router-এর নিচের sticker-এ লেখা password, পুরনো model-এ খালি।
5. **Connect**।
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-a-winbox-login.svg" alt="Winbox login window, Neighbors tab, connect by MAC address" loading="lazy"><figcaption>Winbox: <strong>Neighbors</strong> → router-এর MAC → Login/Password → <strong>Connect</strong>।</figcaption></figure>
Login হলে বাঁদিকের menu থেকে **New Terminal** খুলুন:
[[term title="MikroTik - first look"]]
[admin@MikroTik] > /system resource print
                   uptime: 2m11s
                  version: 7.16 (stable)
               board-name: hAP ac^2
[admin@MikroTik] > /interface print brief
Flags: R - RUNNING
 #   NAME     TYPE   MTU
 0 R ether1   ether  1500
 1 R ether2   ether  1500
[[/term]]
#explain
- Winbox MAC login চলে MNDP (neighbor discovery) ও MAC-Winbox server দিয়ে, একই Layer 2 segment-এ থাকলেই কাজ করে।
- Router-এ IP থাকলে IP address দিয়েও connect করা যায় (TCP 8291)।
> tip: v7.x-এর নতুন router-এ default password sticker-এ থাকে; প্রথম login-এ নতুন password চাইবে।
#expected
Winbox-এর title bar-এ `admin@D4:CA:6D:...` দেখাবে এবং menu খুলবে।

@step Default configuration reset (no-defaults)
#purpose
Factory default config-এ আগে থেকে bridge, DHCP, NAT, firewall থাকে। MTCNA-তে সব কিছু নিজের হাতে বুঝে করার জন্য একদম খালি router দিয়ে শুরু করব।
#config
[[term title="MikroTik - reset to an empty router"]]
[admin@MikroTik] > /system reset-configuration no-defaults=yes skip-backup=yes
Dangerous! Reset anyway? [y/N]: y
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-b-reset.svg" alt="Winbox System Reset Configuration with No Default Configuration and Do Not Backup checked" loading="lazy"><figcaption>Winbox: <strong>System → Reset Configuration</strong> → <em>No Default Configuration</em> ✓, <em>Do Not Backup</em> ✓ → Reset।</figcaption></figure>
#explain
- `no-defaults=yes` → reboot-এর পরে কোনো default config apply হবে না (IP-ও না)।
- `skip-backup=yes` → reset-এর আগে স্বয়ংক্রিয় backup রাখবে না।
- Router reboot হবে; Winbox-এ আবার **MAC address** দিয়ে ঢুকুন।
> warn: Production router-এ reset করার আগে অবশ্যই backup নিন (Lab 3)। Reset-এর পরে remote থেকে ঢোকা যাবে না।
#expected
`/ip address print` খালি, `/interface bridge print` খালি।

@step Router identity সেট করা
#purpose
অনেক router manage করলে নাম দিয়ে চেনা জরুরি। Identity Winbox title, terminal prompt, neighbor list ও log-এ দেখায়।
#config
[[term title="MikroTik - identity"]]
[admin@MikroTik] > /system identity set name=Office-GW
[admin@Office-GW] >
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-c-identity.svg" alt="Winbox System Identity dialog" loading="lazy"><figcaption>Winbox: <strong>System → Identity</strong> → <em>Office-GW</em> → OK।</figcaption></figure>
#explain
নামকরণের নিয়ম ঠিক করে নিন, যেমন `<site>-<role>`: Dhaka-GW, Ctg-SW1।
#expected
Prompt `[admin@Office-GW] >`।

@step নিজের admin user তৈরি করে default admin বন্ধ
#purpose
Attacker-রা সবার আগে `admin` নাম দিয়ে password guess করে। নিজের নামে full user রেখে `admin` disable করলে brute force-এর অর্ধেক কাজ শেষ।
#config
[[term title="Office-GW - users"]]
[admin@Office-GW] > /user add name=rahman group=full password="Rbt#Office-2026!" address=192.168.88.0/24 comment="Rahman - IT"
[admin@Office-GW] > /user group add name=helpdesk policy=read,winbox,test,!write,!policy,!sensitive
[admin@Office-GW] > /user add name=support group=helpdesk password="Help#Desk-2026" address=192.168.88.0/24
[admin@Office-GW] > /user print
Columns: NAME, GROUP, ADDRESS
# NAME     GROUP     ADDRESS
0 admin    full
1 rahman   full      192.168.88.0/24
2 support  helpdesk  192.168.88.0/24
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-d-users.svg" alt="Winbox System Users, New User dialog" loading="lazy"><figcaption>Winbox: <strong>System → Users → +</strong> → Name, Group <em>full</em>, Allowed Address, Password → OK।</figcaption></figure>
এখন Winbox **disconnect** করে `rahman` দিয়ে login করে দেখুন, তারপর admin disable করুন:
[[term title="Office-GW - disable admin"]]
[rahman@Office-GW] > /user disable admin
[[/term]]
#explain
- **Group** ঠিক করে user কী করতে পারবে: `full`, `write`, `read` বা নিজের তৈরি group।
- `address=` → এই user শুধু ঐ subnet থেকে login করতে পারবে, password চুরি হলেও বাইরে থেকে কাজে লাগবে না।
- `helpdesk` group শুধু দেখতে ও ping/traceroute (test) করতে পারে, config বদলাতে পারে না।
> warn: নতুন user দিয়ে login নিশ্চিত না করে admin disable করবেন না।
#expected
`/user print`-এ admin-এর পাশে `X` (disabled) flag।

@step Management IP দেওয়া
#purpose
MAC login শুধু একই LAN-এ কাজ করে। SSH, Winbox-IP, SNMP-এর জন্য router-এর একটা IP লাগবে।
#config
[[term title="Office-GW - management IP"]]
[rahman@Office-GW] > /ip address add address=192.168.88.1/24 interface=ether2 comment="management / LAN"
[rahman@Office-GW] > /ip address print
Columns: ADDRESS, NETWORK, INTERFACE
# ADDRESS          NETWORK       INTERFACE
0 192.168.88.1/24  192.168.88.0  ether2
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-e-address.svg" alt="Winbox IP Addresses, New Address 192.168.88.1/24 on ether2" loading="lazy"><figcaption>Winbox: <strong>IP → Addresses → +</strong> → 192.168.88.1/24, Interface <em>ether2</em> → OK।</figcaption></figure>
Laptop-এ IP 192.168.88.10, mask 255.255.255.0 দিন। তারপর:
[[term title="Admin laptop"]]
C:\> ping 192.168.88.1
Reply from 192.168.88.1: bytes=32 time<1ms TTL=64
[[/term]]
#explain
`Network` field খালি রাখলে RouterOS নিজে হিসাব করে (192.168.88.0)।
#expected
Laptop থেকে ping যায়, Winbox-এ IP 192.168.88.1 দিয়ে login করা যায়।

@step অপ্রয়োজনীয় IP services বন্ধ করা
#purpose
প্রতিটা খোলা service = attack-এর একটা দরজা। Telnet ও FTP password plain text-এ পাঠায়।
#config
[[term title="Office-GW - services"]]
[rahman@Office-GW] > /ip service disable telnet,ftp,www,www-ssl,api,api-ssl
[rahman@Office-GW] > /ip service set winbox address=192.168.88.0/24
[rahman@Office-GW] > /ip service set ssh address=192.168.88.0/24
[rahman@Office-GW] > /ip service print
Flags: X - DISABLED
Columns: NAME, PORT, ADDRESS
#   NAME      PORT  ADDRESS
0 X telnet      23
1 X ftp         21
2 X www         80
3   ssh         22  192.168.88.0/24
4 X www-ssl    443
5 X api       8728
6   winbox    8291  192.168.88.0/24
7 X api-ssl   8729
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-f-services.svg" alt="Winbox IP Services list, winbox Available From 192.168.88.0/24" loading="lazy"><figcaption>Winbox: <strong>IP → Services</strong> → অপ্রয়োজনীয়গুলো select করে <strong>✗ (disable)</strong>, winbox-এ double-click → Available From।</figcaption></figure>
#explain
- `address=` (Winbox-এ *Available From*) → শুধু ঐ subnet থেকে connection নেবে।
- WebFig লাগলে শুধু `www-ssl` চালু রাখুন (certificate সহ)।
- চাইলে SSH port বদলানো যায় (`/ip service set ssh port=2222`), তবে আসল সুরক্ষা আসে firewall থেকে (Lab 8)।
#expected
শুধু winbox ও ssh চালু।

@step MAC server ও neighbor discovery শুধু LAN-এ
#purpose
Default-এ MAC-Winbox ও neighbor discovery সব interface-এ চলে, অর্থাৎ ISP-র দিক থেকেও কেউ router খুঁজে পেয়ে MAC login চেষ্টা করতে পারে।
#config
[[term title="Office-GW - interface lists and MAC server"]]
[rahman@Office-GW] > /interface list add name=LAN
[rahman@Office-GW] > /interface list add name=WAN
[rahman@Office-GW] > /interface list member add list=LAN interface=ether2
[rahman@Office-GW] > /interface list member add list=WAN interface=ether1
[rahman@Office-GW] > /tool mac-server set allowed-interface-list=LAN
[rahman@Office-GW] > /tool mac-server mac-winbox set allowed-interface-list=LAN
[rahman@Office-GW] > /ip neighbor discovery-settings set discover-interface-list=LAN
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-g-mac-server.svg" alt="Winbox Tools MAC Server, MAC WinBox allowed interface list LAN" loading="lazy"><figcaption>Winbox: <strong>Tools → MAC Server</strong> → MAC WinBox tab → Allowed Interface List <em>LAN</em>।</figcaption></figure>
#explain
- **Interface list** = interface-এর group, firewall ও অনেক setting-এ নাম দিয়ে ব্যবহার করা যায়। পরের lab-গুলোতে LAN/WAN list বারবার লাগবে।
- `/tool mac-server` = MAC Telnet, `mac-winbox` = MAC Winbox।
#expected
ether1-এর দিক থেকে Winbox Neighbors-এ router আর দেখা যাবে না।

@step Safe Mode ও configuration দেখা
#purpose
Remote থেকে firewall বা IP বদলাতে গিয়ে নিজেকে বের করে দেওয়া খুব সাধারণ ভুল। **Safe Mode** চালু থাকলে connection কেটে গেলে router নিজে থেকে সব পরিবর্তন undo করে।
#config
Terminal-এ **Ctrl+X** চাপলে Safe Mode চালু/বন্ধ হয়:
[[term title="Office-GW - Safe Mode and export"]]
[rahman@Office-GW] <SAFE> /ip address set [find address="192.168.88.1/24"] address=192.168.77.1/24
[rahman@Office-GW] <SAFE> /export compact
# 2026-11-01 10:45:12 by RouterOS 7.16
/interface list
add name=LAN
add name=WAN
/ip address
add address=192.168.77.1/24 comment="management / LAN" interface=ether2 network=192.168.77.0
/system identity
set name=Office-GW
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-01-h-safe-mode.svg" alt="Winbox Safe Mode button in the toolbar" loading="lazy"><figcaption>Winbox: উপরের <strong>Safe Mode</strong> button। চাপা থাকলে পরিবর্তন অস্থায়ী।</figcaption></figure>
উপরের IP পরিবর্তনে connection কেটে যাবে; প্রায় ৯ সেকেন্ড পরে router আগের IP (192.168.88.1) ফিরিয়ে আনবে।
#explain
- Safe Mode-এ ঠিকঠাক কাজ শেষ হলে আবার Ctrl+X (বা button) চাপুন, তখন পরিবর্তন স্থায়ী হয়।
- `/export compact` → শুধু default থেকে আলাদা setting দেখায়, পড়তে সহজ। `/export verbose` → সব।
- RouterOS-এ "save" বা "write memory" লাগে না; প্রতিটা command সঙ্গে সঙ্গে স্থায়ী হয় (Safe Mode ছাড়া)।
#expected
Connection কেটে গিয়ে আবার 192.168.88.1-এ login করা যায়।

@verify
[[term title="Office-GW - verification"]]
[rahman@Office-GW] > /system identity print
  name: Office-GW
[rahman@Office-GW] > /user print where disabled
Columns: NAME, GROUP
# NAME   GROUP
0 admin  full
[rahman@Office-GW] > /ip service print where !disabled
Columns: NAME, PORT, ADDRESS
# NAME    PORT  ADDRESS
3 ssh       22  192.168.88.0/24
6 winbox  8291  192.168.88.0/24
[rahman@Office-GW] > /tool mac-server print
  allowed-interface-list: LAN
[[/term]]
- Laptop থেকে `ssh rahman@192.168.88.1` কাজ করে।
- `admin` দিয়ে login চেষ্টা ব্যর্থ হয়।
- `telnet 192.168.88.1` → connection refused।

@trouble
Problem | Cause | Fix
Winbox Neighbors-এ router নেই | ভিন্ন port, firewall বা Windows firewall MNDP block করছে | Cable ether2-তে, Windows Firewall-এ Winbox allow, Refresh
MAC login "ERROR: could not connect" | mac-winbox অন্য interface list-এ সীমিত | Router-এর reset button ৫ সেকেন্ড চেপে reset বা ঠিক port-এ cable
নতুন user দিয়ে login হয় না | `address=` subnet-এর বাইরে থেকে login | Laptop-এর IP 192.168.88.x কিনা দেখুন
Password ভুলে গেছি | Password recover করা যায় না | Netinstall/reset (Lab 3), তারপর backup restore
Safe Mode-এ "too many changes" | অনেক বেশি পরিবর্তন জমা | ভাগে ভাগে Safe Mode on/off করুন

@summary
Blank router-এ MAC login দিয়ে ঢুকে reset করলাম, identity দিলাম, নিজের user তৈরি করে admin বন্ধ করলাম, management IP দিলাম, telnet/ftp/web/api বন্ধ করে winbox/ssh শুধু LAN-এ সীমিত করলাম, MAC server ও discovery LAN-এ আটকালাম এবং Safe Mode চেষ্টা করলাম। এটাই প্রতিটা MikroTik-এর প্রথম ১০ মিনিটের কাজ।

@outcomes
- Winbox দিয়ে MAC ও IP দুইভাবেই login করতে পারবেন
- Reset ও no-defaults-এর পার্থক্য বুঝবেন
- User, group ও allowed-address দিয়ে access নিয়ন্ত্রণ করতে পারবেন
- IP services ও MAC server hardening করতে পারবেন
- Safe Mode দিয়ে ঝুঁকিমুক্তভাবে remote পরিবর্তন করতে পারবেন

@practice
1. `monitor` নামে একটা group বানান যে শুধু `read,winbox` পারে; ঐ group-এ user বানিয়ে login করে কোনো setting বদলানোর চেষ্টা করুন।
2. SSH key দিয়ে login চালু করুন (`/user ssh-keys import`), তারপর password login বন্ধ করে দেখুন।
3. Safe Mode চালু রেখে ether2-এর IP মুছে দিন এবং দেখুন router কীভাবে নিজেকে ফিরিয়ে আনে।
4. `/system note set note="Office router - managed by IT"` দিয়ে login banner দিন।

@seo
description: MTCNA Lab 1 বাংলায়: Winbox MAC login, MikroTik reset no-defaults, identity, user group, IP services disable, MAC server interface list এবং Safe Mode – CLI ও Winbox step-by-step।
keywords: MTCNA lab bangla, MikroTik Winbox login, MikroTik reset configuration, MikroTik user group, IP services disable, MAC server, Safe Mode, RouterOS v7
LAB,
];
