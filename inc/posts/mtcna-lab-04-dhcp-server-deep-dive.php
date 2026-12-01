<?php
return [
    'title'   => 'MTCNA Lab 4: DHCP Server Deep Dive – Leases, Static Lease, DHCP Options, ARP Reply-only ও Rogue DHCP Alert',
    'cat'     => 'mtcna',
    'date'    => '2026-11-04',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/mtcna-lab-04-dhcp-server-deep-dive.svg',
    'summary' => 'Printer-কে স্থায়ী IP (static lease), IP phone-এর জন্য DHCP option 66, অজানা device আটকাতে ARP reply-only, অন্য কেউ DHCP server চালালে alert, এবং আরেকটা router-এ DHCP client – CLI ও Winbox-এ।',
    'lab'     => <<<'LAB'
@overview
Lab 2-এ wizard দিয়ে DHCP server চালু করেছিলাম। বাস্তব office-এ আরও কিছু লাগে: printer ও server-এর স্থায়ী IP, IP phone-এর জন্য বিশেষ option, অনুমতি ছাড়া device আটকানো, আর কেউ ভুল করে home router লাগিয়ে দিলে (rogue DHCP) সাথে সাথে জানা। MTCNA-র DHCP module এগুলোই কভার করে।

@scenario
Office-GW-এর LAN-এ একটা HP printer, কয়েকটা Yealink IP phone আর staff PC আছে। চাহিদা:

- Printer সবসময় **192.168.88.20** পাবে (PC-গুলোতে এই IP দিয়ে printer যোগ করা)।
- IP phone-রা TFTP server **192.168.88.5** থেকে config নেবে (DHCP option 66)।
- শুধু DHCP থেকে IP নেওয়া device কাজ করবে, কেউ হাতে IP বসালে router তাকে চিনবে না।
- অন্য কোনো DHCP server দেখা দিলে log-এ সতর্কবার্তা।

@objectives
- Lease table পড়া ও **Make Static**
- নির্দিষ্ট MAC-এ নির্দিষ্ট IP (static lease)
- DHCP option তৈরি ও network-এ যুক্ত করা
- `add-arp` + `arp=reply-only` দিয়ে IP spoofing বন্ধ
- DHCP alert দিয়ে rogue DHCP server ধরা
- RouterOS-এ DHCP client ও lease renew

@requirements
- Lab 2-এর Office-GW (bridge-lan, dhcp-lan)
- একটা printer বা যেকোনো device (lab-এ PC দিয়েও চলবে)
- ঐচ্ছিক: rogue DHCP পরীক্ষার জন্য একটা home router

@topology
Office-GW bridge-lan → LAN switch → Printer, IP phone, Staff PC।

@table
Device | MAC | IP | Method
Office-GW | – | 192.168.88.1 | gateway, DHCP server
TFTP / provisioning server | – | 192.168.88.5 | static (pool-এর বাইরে)
HP printer | 3C:52:82:1A:9F:01 | 192.168.88.20 | static lease
IP phones | 00:15:65:xx | dynamic | option 66 = 192.168.88.5
Staff PCs | various | 192.168.88.100–254 | dynamic

@step Pool ছোট করে static-এর জন্য জায়গা রাখা
#purpose
Static lease pool-এর বাইরে রাখলে কখনো সংঘর্ষ হয় না। .2–.99 রাখব server/printer-এর জন্য।
#config
[[term title="Office-GW - pool"]]
[rahman@Office-GW] > /ip pool set dhcp-lan ranges=192.168.88.100-192.168.88.254
[rahman@Office-GW] > /ip pool print
Columns: NAME, RANGES
# NAME      RANGES
0 dhcp-lan  192.168.88.100-192.168.88.254
[[/term]]
#explain
Pool বদলালে পুরনো lease মুছে যায় না; তারা মেয়াদ শেষে নতুন range থেকে IP পাবে।
#expected
Pool .100–.254।

@step Lease table ও Make Static
#purpose
কোন device কোন IP পেয়েছে দেখা, এবং যেটার IP স্থায়ী করা দরকার সেটা এক click-এ static করা।
#config
[[term title="Office-GW - leases"]]
[rahman@Office-GW] > /ip dhcp-server lease print
Flags: D - DYNAMIC
Columns: ADDRESS, MAC-ADDRESS, HOST-NAME, SERVER, STATUS, EXPIRES-AFTER
#   ADDRESS          MAC-ADDRESS        HOST-NAME    SERVER    STATUS  EXPIRES-AFTER
0 D 192.168.88.254   3C:52:82:1A:9F:01  HP-LaserJet  dhcp-lan  bound   23h41m
1 D 192.168.88.253   B4:2E:99:0C:44:7E  ACC-PC01     dhcp-lan  bound   23h12m
2 D 192.168.88.252   00:15:65:AB:CD:10  SIP-T31P     dhcp-lan  bound   22h58m
[rahman@Office-GW] > /ip dhcp-server lease make-static [find mac-address=3C:52:82:1A:9F:01]
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-04-a-leases.svg" alt="Winbox DHCP Server Leases tab, Make Static button" loading="lazy"><figcaption>Winbox: <strong>IP → DHCP Server → Leases</strong> → printer-এর lease select → <strong>Make Static</strong>।</figcaption></figure>
#explain
`D` flag চলে যায়; এখন lease মেয়াদ শেষ হলেও IP অন্য কাউকে দেওয়া হবে না।
#expected
Printer-এর lease-এর পাশে D নেই।

@step Static lease-এর IP বদলে .20 করা
#purpose
Printer-কে মনে রাখার মতো ঠিকানা দেওয়া।
#config
[[term title="Office-GW - static lease"]]
[rahman@Office-GW] > /ip dhcp-server lease set [find mac-address=3C:52:82:1A:9F:01] address=192.168.88.20 comment="HP printer - accounts"
[rahman@Office-GW] > /ip dhcp-server lease add mac-address=00:11:32:AA:BB:CC address=192.168.88.21 server=dhcp-lan comment="NAS"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-04-b-static-lease.svg" alt="Winbox DHCP Lease dialog, Address 192.168.88.20" loading="lazy"><figcaption>Winbox: lease-এ double-click → Address <em>192.168.88.20</em>, Server <em>dhcp-lan</em>, Comment → OK।</figcaption></figure>
Printer-এ নতুন IP নিতে printer restart করুন (বা তার lease মেয়াদ শেষ হতে দিন)।
#explain
- নতুন device-এর জন্য আগেই lease তৈরি করা যায় (দ্বিতীয় command), MAC জানা থাকলে।
- Comment দিলে পরে বোঝা যায় কোন IP কার।
#expected
Printer 192.168.88.20 পায়, `ping 192.168.88.20` কাজ করে।

@step IP phone-এর জন্য DHCP option 66
#purpose
IP phone boot হওয়ার সময় DHCP থেকে জানতে চায় কোন TFTP/provisioning server থেকে config নেবে। এটা option 66।
#config
[[term title="Office-GW - DHCP option"]]
[rahman@Office-GW] > /ip dhcp-server option add name=tftp-phones code=66 value="'192.168.88.5'"
[rahman@Office-GW] > /ip dhcp-server option sets add name=phones options=tftp-phones
[rahman@Office-GW] > /ip dhcp-server network set [find address=192.168.88.0/24] dhcp-option-set=phones
[rahman@Office-GW] > /ip dhcp-server option print
Columns: NAME, CODE, VALUE, RAW-VALUE
# NAME         CODE  VALUE           RAW-VALUE
0 tftp-phones    66  '192.168.88.5'  3139322e3136382e38382e35
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-04-c-option.svg" alt="Winbox DHCP Server Options tab, new option code 66" loading="lazy"><figcaption>Winbox: <strong>DHCP Server → Options → +</strong> → Name, Code <em>66</em>, Value <em>'192.168.88.5'</em> (single quote সহ)।</figcaption></figure>
#explain
- Value-তে single quote (`'...'`) মানে string। Option 66 একটা string, তাই IP-কে text হিসেবে পাঠাতে হয়।
- IP address-ধরনের option (যেমন option 42 NTP) hex-এ দেওয়া নিরাপদ: `value=0xC0A85801` (= 192.168.88.1)।
- শুধু কিছু device-কে option দিতে চাইলে lease-এ `dhcp-option=tftp-phones` দিন, network-এ নয়।
#expected
Phone reboot-এর পরে provisioning server-এর log-এ request দেখা যায়।

@step ARP reply-only: শুধু DHCP client কাজ করবে
#purpose
কেউ হাতে IP বসিয়ে (বা অন্য PC-র IP চুরি করে) network-এ ঢুকতে চাইলে router তাকে উত্তর দেবে না। Router শুধু সেই device-দের চিনবে যাদের DHCP lease আছে।
#config
ক্রম গুরুত্বপূর্ণ: **প্রথমে add-arp, তারপর reply-only**।
[[term title="Office-GW - ARP reply-only"]]
[rahman@Office-GW] > /ip dhcp-server set dhcp-lan add-arp=yes
[rahman@Office-GW] > /ip arp add address=192.168.88.5 mac-address=00:0C:29:5E:00:05 interface=bridge-lan comment="TFTP server - static IP"
[rahman@Office-GW] > /interface bridge set bridge-lan arp=reply-only
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-04-d-arp-reply-only.svg" alt="Winbox bridge-lan interface ARP reply-only" loading="lazy"><figcaption>Winbox: <strong>Bridge</strong> → bridge-lan-এ double-click → ARP <em>reply-only</em> → OK।</figcaption></figure>
#explain
- `add-arp=yes` → প্রতিটা lease-এর জন্য router নিজে ARP entry বানায়।
- `arp=reply-only` → router আর নিজে ARP শিখবে না; শুধু ARP table-এর entry-দের সাথেই কথা বলবে।
- Static IP-র server/device-এর জন্য হাতে ARP entry দিতে হবে (দ্বিতীয় command)।
> warn: যে PC দিয়ে Winbox চালাচ্ছেন তার DHCP lease বা static ARP না থাকলে নিজেই আটকে যাবেন। Safe Mode ব্যবহার করুন।
#expected
DHCP-র PC কাজ করে; হাতে 192.168.88.77 বসানো PC router-কে ping করতে পারে না।

@step Rogue DHCP server alert
#purpose
কেউ home router LAN port-এ লাগালে সেটা ভুল IP বিলাতে শুরু করে এবং অর্ধেক office-এর internet বন্ধ হয়ে যায়। DHCP alert এমন server ধরতে পারে।
#config
[[term title="Office-GW - DHCP alert"]]
[rahman@Office-GW] > /interface bridge print proplist=name,mac-address
Columns: NAME, MAC-ADDRESS
# NAME        MAC-ADDRESS
0 bridge-lan  D4:CA:6D:2E:11:4B
[rahman@Office-GW] > /ip dhcp-server alert add interface=bridge-lan valid-server=D4:CA:6D:2E:11:4B alert-timeout=1h on-alert=":log warning \"ROGUE DHCP on bridge-lan\""
[rahman@Office-GW] > /log print where message~"ROGUE"
nov/04 11:20:31 dhcp,warning ROGUE DHCP on bridge-lan
nov/04 11:20:31 dhcp,critical,error dhcp alert on bridge-lan: discovered unknown dhcp server, mac 70:4F:57:10:20:30, ip 192.168.0.1
[[/term]]
#explain
- `valid-server` = নিজের DHCP server-এর MAC; অন্য কোনো MAC থেকে offer এলে alert।
- Log-এর MAC দিয়ে bridge host table-এ (`/interface bridge host print where mac-address=...`) খুঁজলে কোন port-এ লাগানো আছে বোঝা যায়।
- Managed switch-এ DHCP snooping দিলে rogue server পুরোপুরি আটকানো যায়।
#expected
Home router লাগালে কয়েক সেকেন্ডে log-এ warning।

@step অন্য router-এ DHCP client ও renew
#purpose
Branch বা lab router-কে Office-GW থেকে IP নিতে দেখা, এবং lease release/renew চর্চা।
#config
[[term title="Lab-R2 - DHCP client"]]
[admin@Lab-R2] > /ip dhcp-client add interface=ether1 add-default-route=yes
[admin@Lab-R2] > /ip dhcp-client print detail
 0   interface=ether1 add-default-route=yes default-route-distance=1 use-peer-dns=yes
     status=bound address=192.168.88.251/24 gateway=192.168.88.1 dhcp-server=192.168.88.1
     primary-dns=192.168.88.1 expires-after=23h59m
[admin@Lab-R2] > /ip dhcp-client release 0
[admin@Lab-R2] > /ip dhcp-client renew 0
[[/term]]
#explain
- `default-route-distance` → দুটো WAN থাকলে কোনটা আগে।
- `script=` দিয়ে IP বদলালে কিছু চালানো যায় (যেমন DDNS আপডেট)।
#expected
Lab-R2 192.168.88.x পায়, Office-GW-এর lease table-এ দেখা যায়।

@verify
[[term title="Office-GW - verification"]]
[rahman@Office-GW] > /ip dhcp-server lease print where !dynamic
Columns: ADDRESS, MAC-ADDRESS, STATUS, COMMENT
# ADDRESS        MAC-ADDRESS        STATUS  COMMENT
0 192.168.88.20  3C:52:82:1A:9F:01  bound   HP printer - accounts
1 192.168.88.21  00:11:32:AA:BB:CC  waiting NAS
[rahman@Office-GW] > /ip arp print where interface=bridge-lan
Flags: D - DYNAMIC; C - COMPLETE
Columns: ADDRESS, MAC-ADDRESS, INTERFACE
#    ADDRESS          MAC-ADDRESS        INTERFACE
0 DC 192.168.88.20    3C:52:82:1A:9F:01  bridge-lan
1 DC 192.168.88.253   B4:2E:99:0C:44:7E  bridge-lan
2  C 192.168.88.5     00:0C:29:5E:00:05  bridge-lan
[rahman@Office-GW] > /interface bridge print proplist=name,arp
[[/term]]

@trouble
Problem | Cause | Fix
Static lease দিয়েছি কিন্তু device পুরনো IP রাখছে | Device lease renew করেনি | Device restart, বা `ipconfig /release` + `/renew`
reply-only-র পরে সবাই offline | add-arp চালুর আগে reply-only দেওয়া | `arp=enabled` ফিরিয়ে আগে add-arp=yes, সবাই renew করার পরে reply-only
Option 66 phone নেয় না | Value-তে quote নেই, বা option set network-এ নেই | `value="'IP'"`, `dhcp-option-set=phones`
"offering lease ... without success" log | Client-এর কাছে offer পৌঁছায় না, VLAN/loop সমস্যা | Bridge/port, cable, STP দেখুন
DHCP alert সবসময় বাজে | valid-server-এ ভুল MAC | bridge-lan-এর MAC দিন, port-এর নয়

@summary
Pool ছোট করে static-এর জায়গা রাখলাম, Make Static ও static lease দিয়ে printer-কে স্থায়ী IP দিলাম, option 66 দিয়ে IP phone provisioning, add-arp + reply-only দিয়ে হাতে বসানো IP আটকালাম এবং DHCP alert দিয়ে rogue server ধরার ব্যবস্থা করলাম।

@outcomes
- Lease table পড়ে static lease বানাতে পারবেন
- যেকোনো DHCP option (string বা hex) তৈরি করতে পারবেন
- ARP reply-only-এর সুবিধা ও ঝুঁকি বুঝবেন
- Rogue DHCP সমস্যা নির্ণয় করতে পারবেন

@practice
1. Option 42 (NTP) hex-এ তৈরি করে router-কে NTP server বানিয়ে PC-তে দিন।
2. Lease time 10 মিনিট করে দেখুন lease কতবার renew হয় (`/log` এ dhcp topic চালু করে)।
3. একটা guest network-এ (Lab 2 practice) `lease-script` দিয়ে প্রতিটা নতুন device-এর নাম log করুন।

@seo
description: MTCNA Lab 4 বাংলায়: MikroTik DHCP static lease, make static, DHCP option 66, add-arp ও ARP reply-only, rogue DHCP alert এবং DHCP client – Winbox ও CLI।
keywords: MikroTik DHCP static lease, MikroTik DHCP option 66, ARP reply-only MikroTik, rogue DHCP alert, MikroTik DHCP client, MTCNA DHCP lab bangla
LAB,
];
