<?php
return [
    'title'   => 'CCNA Lab 2: Subnetting ও VLSM Design – একটা /24 থেকে বিভিন্ন আকারের Subnet, Router-এ Configure ও যাচাই',
    'cat'     => 'ccna',
    'date'    => '2026-08-28',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccna-lab-subnetting-vlsm.svg',
    'summary' => 'Fixed-length subnetting (একটা /24-কে চারটা /26), তারপর VLSM: 100, 50, 20 host-এর LAN আর দুটো point-to-point link একটা 192.168.50.0/24 থেকে, বড় থেকে ছোট ক্রমে। তিন router-এ configure করে static route দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
Lab 1-এ একটা address-এর network বের করেছি। এখন উল্টো কাজ: **প্রয়োজন থেকে subnet design**। দুই পদ্ধতি:

পদ্ধতি | কীভাবে | সমস্যা
FLSM (fixed length) | সব subnet একই আকার | ২ host-এর link-এও ৬২টা address নষ্ট
VLSM (variable length) | প্রতিটা subnet প্রয়োজনমতো আকার | একটু বেশি হিসাব, কিন্তু address বাঁচে

CCNA exam-এ "এতগুলো host-এর জন্য কোন mask?" আর "পরের subnet কোথা থেকে শুরু?" প্রশ্ন প্রায় নিশ্চিত।

@scenario
Company পেয়েছে শুধু **192.168.50.0/24**। প্রয়োজন:

- Staff LAN: 100 host (R1)
- Accounts LAN: 50 host (R1)
- Servers LAN: 20 host (R2)
- R1–R2 link: 2 host
- R1–R3 link: 2 host

সব কিছু এই একটা /24-এর মধ্যে, ভবিষ্যতের জন্য কিছু জায়গা রেখে।

@objectives
- Host সংখ্যা থেকে prefix বেছে নেওয়া
- Block size ও subnet boundary
- FLSM দিয়ে /24 → চারটা /26
- VLSM design (বড় থেকে ছোট)
- Router-এ VLSM address ও static route
- Overlap এড়ানো ও যাচাই

@requirements
- Lab 1 (binary, mask, network/broadcast)
- Packet Tracer: ৩টা router, ২টা switch, PC/server
- কাগজ-কলম

@topology
R1 (Staff ও Accounts LAN) — R2 (Servers LAN) ও R1 — R3 (point-to-point, R3-এ loopback)।

@table
Subnet | Hosts needed | Prefix | Network | Usable range | Broadcast
Staff | 100 | /25 | 192.168.50.0 | .1 – .126 | .127
Accounts | 50 | /26 | 192.168.50.128 | .129 – .190 | .191
Servers | 20 | /27 | 192.168.50.192 | .193 – .222 | .223
(free) | – | /28 + /29 | 192.168.50.224 | ভবিষ্যতের জন্য | .247
R1–R2 | 2 | /30 | 192.168.50.248 | .249 – .250 | .251
R1–R3 | 2 | /30 | 192.168.50.252 | .253 – .254 | .255

@step Host সংখ্যা থেকে prefix বেছে নেওয়া
#purpose
প্রতিটা subnet-এর জন্য সবচেয়ে ছোট block যেটায় host + network + broadcast আঁটে।
#config
নিয়ম: 2^h − 2 ≥ প্রয়োজনীয় host, যেখানে h = host bit; prefix = 32 − h।

Need | h (host bits) | 2^h − 2 | Prefix | Block size
100 | 7 | 126 | /25 | 128
50 | 6 | 62 | /26 | 64
20 | 5 | 30 | /27 | 32
2 | 2 | 2 | /30 | 4
#explain
- 100-এর জন্য /26 (62) যথেষ্ট নয়, তাই /25।
- ভবিষ্যতে বাড়বে জানা থাকলে এক ধাপ বড় নিন।
- Router link-এ /31 (RFC 3021) আধুনিক router-এ চলে, CCNA-তে /30-ই প্রচলিত।
#expected
প্রতিটা subnet-এর prefix ঠিক।

@step প্রথমে FLSM: /24 → চারটা /26
#purpose
সব subnet সমান হলে হিসাব সহজ; ধারণা পরিষ্কার করার জন্য আগে এটা।
#config
<figure class="lab-fig"><img src="/images/blog/cisco/ccna-subnet-blocks.svg" alt="192.168.10.0/24 split into four /26 subnets with network, hosts and broadcast" loading="lazy"><figcaption>২টা bit ধার নিলে 2² = 4 subnet, প্রতিটা 64 address; শুরু 0, 64, 128, 192।</figcaption></figure>
#explain
- Subnet সংখ্যা = 2^(ধার করা bit)। /24 থেকে /26 = ২ bit ধার = ৪ subnet।
- এই design-এ আমাদের 100-host Staff আঁটবে না (সর্বোচ্চ 62), আর /30 link-এ ৬০টা address নষ্ট। তাই VLSM।
#expected
FLSM-এর সীমাবদ্ধতা স্পষ্ট।

@step VLSM design: বড় থেকে ছোট
#purpose
সবচেয়ে বড় subnet প্রথমে বসালে প্রতিটা block নিজের boundary-তে পড়ে এবং overlap হয় না।
#config
<figure class="lab-fig"><img src="/images/blog/cisco/ccna-vlsm-plan.svg" alt="VLSM plan of 192.168.50.0/24 into /25, /26, /27 and two /30 subnets" loading="lazy"><figcaption>192.168.50.0/24-এর VLSM plan: Staff /25 → Accounts /26 → Servers /27 → খালি → দুটো /30 শেষে।</figcaption></figure>

1. Staff /25: শুরু **.0**, block 128 → .0–.127। পরের শুরু .128।
2. Accounts /26: **.128**, block 64 → .128–.191। পরের .192।
3. Servers /27: **.192**, block 32 → .192–.223। পরের .224।
4. দুটো link (/30) সবশেষে রাখলাম **.248** ও **.252**, মাঝখানে .224–.247 ভবিষ্যতের জন্য খালি।
#explain
- নিয়ম: প্রতিটা subnet-এর শুরু তার block size-এর গুণিতক হতে হবে। /27 (32) .192-তে শুরু হতে পারে (192 = 6×32), কিন্তু .200-তে নয়।
- ছোট subnet আগে বসালে পরে বড়টার জন্য aligned জায়গা পাওয়া যায় না।
#expected
উপরের table-এর মতো plan, কোনো overlap নেই।

@step R1-এ address
#purpose
Plan অনুযায়ী router-এ বসানো।
#config
[[term title="R1 - VLSM addresses"]]
R1(config)# interface g0/0
R1(config-if)# description Staff 192.168.50.0/25
R1(config-if)# ip address 192.168.50.1 255.255.255.128
R1(config-if)# no shutdown
R1(config-if)# interface g0/1
R1(config-if)# description Accounts 192.168.50.128/26
R1(config-if)# ip address 192.168.50.129 255.255.255.192
R1(config-if)# no shutdown
R1(config-if)# interface s0/0/0
R1(config-if)# description to R2 192.168.50.248/30
R1(config-if)# ip address 192.168.50.249 255.255.255.252
R1(config-if)# no shutdown
R1(config-if)# interface s0/0/1
R1(config-if)# description to R3 192.168.50.252/30
R1(config-if)# ip address 192.168.50.253 255.255.255.252
R1(config-if)# no shutdown
[[/term]]
#explain
প্রতিটা interface-এ description-এ subnet লিখে রাখুন; পরে troubleshooting অনেক সহজ।
#expected
চারটা interface up।

@step R2 ও R3-এ address এবং static route
#purpose
দূরের subnet-এ পৌঁছানোর জন্য route (Lab 6-এ বিস্তারিত)।
#config
[[term title="R2 - addresses and default route"]]
R2(config)# interface g0/0
R2(config-if)# description Servers 192.168.50.192/27
R2(config-if)# ip address 192.168.50.193 255.255.255.224
R2(config-if)# no shutdown
R2(config-if)# interface s0/0/0
R2(config-if)# ip address 192.168.50.250 255.255.255.252
R2(config-if)# no shutdown
R2(config-if)# exit
R2(config)# ip route 0.0.0.0 0.0.0.0 192.168.50.249
[[/term]]
[[term title="R3 and R1 - routes"]]
R3(config)# interface s0/0/0
R3(config-if)# ip address 192.168.50.254 255.255.255.252
R3(config-if)# no shutdown
R3(config-if)# exit
R3(config)# ip route 0.0.0.0 0.0.0.0 192.168.50.253
R1(config)# ip route 192.168.50.192 255.255.255.224 192.168.50.250
[[/term]]
#explain
- R2/R3-এর একটাই পথ, তাই default route।
- R1-কে Servers /27-এর route দিতে হলো; mask অবশ্যই /27-এর (255.255.255.224)।
#expected
R1-এর routing table-এ সব subnet।

@step Routing table-এ VLSM দেখা
#purpose
Router কীভাবে একই /24-এর ভিন্ন mask-এর subnet দেখায়।
#config
[[term title="R1 - routing table"]]
R1# show ip route
      192.168.50.0/24 is variably subnetted, 9 subnets, 5 masks
C        192.168.50.0/25 is directly connected, GigabitEthernet0/0
L        192.168.50.1/32 is directly connected, GigabitEthernet0/0
C        192.168.50.128/26 is directly connected, GigabitEthernet0/1
L        192.168.50.129/32 is directly connected, GigabitEthernet0/1
S        192.168.50.192/27 [1/0] via 192.168.50.250
C        192.168.50.248/30 is directly connected, Serial0/0/0
L        192.168.50.249/32 is directly connected, Serial0/0/0
C        192.168.50.252/30 is directly connected, Serial0/0/1
L        192.168.50.253/32 is directly connected, Serial0/0/1
[[/term]]
#explain
"variably subnetted, 9 subnets, 5 masks" = VLSM কাজ করছে (/25, /26, /27, /30, /32)।
#expected
উপরের মতো table।

@step Overlap ভুল ইচ্ছে করে তৈরি
#purpose
সবচেয়ে সাধারণ VLSM ভুল: subnet ভুল জায়গা থেকে শুরু করা।
#config
[[term title="R2 - overlapping subnet attempt"]]
R2(config)# interface g0/1
R2(config-if)# ip address 192.168.50.200 255.255.255.192
% 192.168.50.192 overlaps with GigabitEthernet0/0
R2(config-if)# ip address 192.168.50.225 255.255.255.240
R2(config-if)# no shutdown
[[/term]]
#explain
- 192.168.50.200/26-এর network = .192 (block 64), যা Servers-এর সাথে মেলে → overlap।
- .224/28 (free অংশ) ঠিক আছে: .224–.239। (R1-এ এর route যোগ করতে ভুলবেন না।)
#expected
IOS overlap ধরে ফেলে; free block ব্যবহার করলে কাজ করে।

@verify
[[term title="Verification"]]
R1# show ip interface brief
R1# ping 192.168.50.193
!!!!!
R3# ping 192.168.50.193
!!!!!
R3# traceroute 192.168.50.193
  1 192.168.50.253 4 msec
  2 192.168.50.250 8 msec
  3 192.168.50.193 8 msec
[[/term]]
- Staff ও Accounts PC Servers-এর server ping করতে পারে।
- R3 থেকে R1 হয়ে Servers পর্যন্ত পথ।

@trouble
Problem | Cause | Fix
"overlaps with" | subnet boundary ভুল বা আগেরটার সাথে মেলে | block size-এর গুণিতকে শুরু করুন
"Bad mask" | network/broadcast address interface-এ | usable address দিন
route আছে কিন্তু ping যায় না | route-এ mask ভুল (যেমন /24 দেওয়া) | subnet-এর সঠিক mask
বড় subnet আঁটছে না | ছোট subnet আগে বসানো | বড় থেকে ছোট ক্রমে নতুন করে design
host কম পড়ছে | 2^h − 2 ভুলে network/broadcast গোনা হয়নি | এক ধাপ বড় prefix

@summary
Host প্রয়োজন থেকে prefix বেছে নিলাম, FLSM-এর সীমাবদ্ধতা দেখলাম, বড় থেকে ছোট ক্রমে VLSM plan করে একটা /24-এ পাঁচটা subnet বসালাম, তিন router-এ configure করে routing table-এ "variably subnetted" দেখলাম এবং overlap ভুল চিনলাম।

@outcomes
- প্রয়োজন অনুযায়ী subnet mask বেছে নিতে পারবেন
- FLSM ও VLSM design করতে পারবেন
- Subnet boundary ও overlap নির্ণয় করতে পারবেন
- VLSM address router-এ configure ও যাচাই করতে পারবেন

@practice
1. 172.16.0.0/22 থেকে design করুন: 300, 120, 60, 10 host ও তিনটা /30 link। (ইঙ্গিত: 300-এর জন্য /23)
2. 192.168.50.224/27 (free অংশ) থেকে 12 host-এর একটা LAN ও একটা /30 link বের করুন।
3. R1-এ Staff ও Accounts-কে একটা summary route-এ প্রকাশ করা যায়? (192.168.50.0/24 থেকে কোন অংশ?) ব্যাখ্যা করুন।

@seo
description: CCNA Lab 2 বাংলায়: subnetting ও VLSM design, host সংখ্যা থেকে subnet mask, block size, /25 /26 /27 /30 উদাহরণ, Cisco router configuration ও overlap troubleshooting।
keywords: VLSM bangla, subnetting practice, CCNA subnetting lab, block size magic number, subnet mask for hosts, variably subnetted, CCNA lab bangla
LAB,
];
