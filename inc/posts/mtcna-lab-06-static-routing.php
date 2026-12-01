<?php
return [
    'title'   => 'MTCNA Lab 6: Static Routing – দুই Office-এর মধ্যে Route, Default Route, Distance ও Check-Gateway Failover',
    'cat'     => 'mtcna',
    'date'    => '2026-11-06',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcna-lab-06-static-routing.svg',
    'summary' => 'Head office ও branch router-এর মধ্যে fiber ও backup radio link। Static route দিয়ে দুই LAN যুক্ত করা, branch-এ default route, distance দিয়ে backup route এবং check-gateway দিয়ে স্বয়ংক্রিয় failover।',
    'lab'     => <<<'LAB'
@overview
Router এক network থেকে আরেক network-এ packet পাঠায় **routing table** দেখে। Directly connected network router নিজেই জানে; দূরের network-এর পথ হয় হাতে দিতে হয় (**static route**) অথবা OSPF/BGP-এর মতো protocol শেখায়। ছোট network-এ static route সবচেয়ে সহজ ও নির্ভরযোগ্য। MTCNA-তে route flags, gateway, distance ও check-gateway বোঝা জরুরি।

@scenario
Head office (R1) ও branch (R2)-এর মধ্যে একটা fiber link এবং একটা ধীর backup radio link আছে। Internet শুধু R1 দিয়ে। চাহিদা:

- দুই LAN একে অপরকে দেখবে।
- Branch-এর internet R1 হয়ে যাবে।
- Fiber কাটলে স্বয়ংক্রিয়ভাবে radio link ব্যবহার হবে, ফিরে এলে আবার fiber।

@objectives
- Routing table ও route flag পড়া
- Remote LAN-এর জন্য static route
- Default route (0.0.0.0/0)
- Distance দিয়ে primary/backup route
- `check-gateway=ping` দিয়ে failover
- Traceroute দিয়ে পথ যাচাই

@requirements
- দুটো MikroTik RouterOS v7 (বা CHR), Lab 1 baseline
- প্রতিটা router-এ একটা PC
- R1-এ internet (Lab 2-এর মতো ether1 + NAT)

@topology
R1 ether3 ↔ R2 ether3 (fiber, 10.0.12.0/30), R1 ether4 ↔ R2 ether4 (radio, 10.0.99.0/30)। R1 ether1 → internet। প্রতিটা router-এর ether2-এ LAN।

@table
Router | Interface | IP | Purpose
R1 | ether1 | 203.0.113.2/30 (gw .1) | Internet
R1 | ether2 | 192.168.10.1/24 | HQ LAN
R1 | ether3 | 10.0.12.1/30 | fiber to R2
R1 | ether4 | 10.0.99.1/30 | radio backup
R2 | ether2 | 192.168.20.1/24 | Branch LAN
R2 | ether3 | 10.0.12.2/30 | fiber to R1
R2 | ether4 | 10.0.99.2/30 | radio backup

@step IP address দেওয়া
#purpose
প্রতিটা link-এ /30 subnet (২টা ব্যবহারযোগ্য IP), LAN-এ /24।
#config
[[term title="R1 - addresses"]]
[admin@R1] > /ip address add address=192.168.10.1/24 interface=ether2 comment="HQ LAN"
[admin@R1] > /ip address add address=10.0.12.1/30 interface=ether3 comment="fiber to R2"
[admin@R1] > /ip address add address=10.0.99.1/30 interface=ether4 comment="radio to R2"
[[/term]]
[[term title="R2 - addresses"]]
[admin@R2] > /ip address add address=192.168.20.1/24 interface=ether2 comment="Branch LAN"
[admin@R2] > /ip address add address=10.0.12.2/30 interface=ether3 comment="fiber to R1"
[admin@R2] > /ip address add address=10.0.99.2/30 interface=ether4 comment="radio to R1"
[[/term]]
#explain
IP দেওয়ার সাথে সাথে **connected route** (DAC) তৈরি হয়। R1 এখনো 192.168.20.0/24 চেনে না।
#expected
R1 থেকে `ping 10.0.12.2` কাজ করে, কিন্তু `ping 192.168.20.1` "no route to host"।

@step Routing table পড়া
#purpose
Route flag বোঝা MikroTik troubleshooting-এর ভিত্তি।
#config
[[term title="R1 - routes before"]]
[admin@R1] > /ip route print
Flags: D - DYNAMIC; A - ACTIVE; c - CONNECT, s - STATIC
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS      GATEWAY       DISTANCE
0  As 0.0.0.0/0      203.0.113.1          1
  DAc 10.0.12.0/30   ether3               0
  DAc 10.0.99.0/30   ether4               0
  DAc 192.168.10.0/24 ether2              0
[[/term]]
#explain
Flag | মানে
D | dynamic (router নিজে তৈরি করেছে)
A | active, এই route ব্যবহার হচ্ছে
c | connected
s | static (হাতে দেওয়া)
d / o / b | DHCP / OSPF / BGP থেকে শেখা
X | disabled
- Distance কম = বেশি পছন্দ। Connected 0, static default 1, OSPF 110।
#expected
শুধু connected ও default route।

@step R1-এ branch LAN-এর route
#purpose
R1-কে বলা: 192.168.20.0/24-এ যেতে R2 (10.0.12.2)-কে দাও।
#config
[[term title="R1 - static route"]]
[admin@R1] > /ip route add dst-address=192.168.20.0/24 gateway=10.0.12.2 distance=1 check-gateway=ping comment="fiber"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-06-a-new-route.svg" alt="Winbox IP Routes, New Route dst 192.168.20.0/24 gateway 10.0.12.2" loading="lazy"><figcaption>Winbox: <strong>IP → Routes → +</strong> → Dst. Address, Gateway, Check Gateway <em>ping</em>, Distance <em>1</em> → OK।</figcaption></figure>
#explain
- **gateway** অবশ্যই এমন IP যা connected network-এ আছে (বা recursive, MTCRE-তে)।
- `check-gateway=ping` → প্রতি ১০ সেকেন্ডে gateway ping; পরপর ব্যর্থ হলে route inactive।
#expected
`/ip route print`-এ `As 192.168.20.0/24 10.0.12.2`।

@step R2-তে default route
#purpose
Branch-এর সব অজানা গন্তব্য (internet ও HQ LAN) R1-এ যাবে। আলাদা করে HQ LAN-এর route লাগবে না।
#config
[[term title="R2 - default route"]]
[admin@R2] > /ip route add dst-address=0.0.0.0/0 gateway=10.0.12.1 distance=1 check-gateway=ping comment="fiber"
[[/term]]
#explain
0.0.0.0/0 সবকিছুর সাথে মেলে কিন্তু সবচেয়ে ছোট prefix, তাই অন্য কোনো নির্দিষ্ট route না মিললেই এটা ব্যবহার হয় (longest prefix match)।
> tip: R1-এর NAT rule যদি `src-address=192.168.10.0/24` হয়, branch-এর internet-এর জন্য 192.168.20.0/24-ও যোগ করুন বা src-address বাদ দিন।
#expected
PC-BR থেকে `ping 192.168.10.10` ও `ping 8.8.8.8` কাজ করে।

@step Radio link-এ backup route (distance 2)
#purpose
একই গন্তব্যে দ্বিতীয় route কিন্তু বেশি distance; primary active থাকলে এটা অপেক্ষা করে।
#config
[[term title="R1 and R2 - backup routes"]]
[admin@R1] > /ip route add dst-address=192.168.20.0/24 gateway=10.0.99.2 distance=2 comment="radio backup"
[admin@R2] > /ip route add dst-address=0.0.0.0/0 gateway=10.0.99.1 distance=2 comment="radio backup"
[[/term]]
#explain
একই prefix-এর একাধিক route থাকলে **কম distance** জেতে। সমান হলে দুটোই active (ECMP, MTCRE Lab 1)।
#expected
`/ip route print`-এ backup route আছে কিন্তু A flag নেই।

@step Fiber কেটে failover পরীক্ষা
#purpose
check-gateway প্রমাণ করা। শুধু port down হলে route এমনিতেই যায়; কিন্তু fiber media converter-এর পরে কাটলে port up থাকে, তখন check-gateway-ই বাঁচায়।
#config
R1-এ ether3 disable না করে, R2-তে fiber-এর IP সরিয়ে "port up কিন্তু অন্য দিক মৃত" অবস্থা তৈরি করুন:
[[term title="Simulate a dead far end"]]
[admin@R2] > /ip address disable [find address="10.0.12.2/30"]
[admin@R1] > /ip route print where dst-address=192.168.20.0/24
Flags: A - ACTIVE; s - STATIC
Columns: DST-ADDRESS, GATEWAY, DISTANCE
   DST-ADDRESS      GATEWAY    DISTANCE
   s 192.168.20.0/24 10.0.12.2         1
  As 192.168.20.0/24 10.0.99.2         2
[admin@R1] > /tool traceroute 192.168.20.10 count=1
 # ADDRESS       LOSS  SENT  LAST
 1 10.0.99.2     0%       1  1.9ms
 2 192.168.20.10 0%       1  2.3ms
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-06-b-route-failover.svg" alt="Winbox Route List, fiber route unreachable, radio backup active" loading="lazy"><figcaption>Winbox <strong>Route List</strong>: fiber route-এর gateway <em>unreachable</em>, radio route (distance 2) active।</figcaption></figure>
এখন fiber ফিরিয়ে আনুন:
[[term title="Restore"]]
[admin@R2] > /ip address enable [find address="10.0.12.2/30"]
[[/term]]
#explain
check-gateway প্রায় ২০ সেকেন্ডে (২টা ব্যর্থ ping) route নামায়। দুই দিকেই check-gateway দিতে হবে, নাহলে ফেরার পথ ভুল থাকে।
#expected
Failover-এ কয়েকটা ping হারায়, তারপর radio দিয়ে চলে; ফিরে এলে আবার fiber।

@verify
[[term title="Verification"]]
[admin@R1] > /ip route print where dst-address=192.168.20.0/24
[admin@R2] > /ip route check 192.168.10.10
     status: ok
  interface: ether3
    nexthop: 10.0.12.1
[admin@R2] > /ping 192.168.10.10 count=3
[[/term]]
- PC-HQ ↔ PC-BR ping কাজ করে।
- PC-BR থেকে internet চলে।
- `/ip route check` দেখায় কোন interface ও nexthop ব্যবহার হবে।

@trouble
Problem | Cause | Fix
এক দিকে ping যায়, উত্তর আসে না | ফেরার route নেই | অন্য router-এও route/default route
Route আছে কিন্তু A flag নেই | gateway connected network-এ নেই বা unreachable | gateway IP ও subnet মিলিয়ে দেখুন
Branch-এর internet নেই, LAN চলে | R1-এর NAT branch subnet ধরে না | NAT-এ 192.168.20.0/24 যোগ
Failover হয় না | check-gateway নেই, port up | `check-gateway=ping` দিন
Fiber ফিরলেও radio ব্যবহার হয় | অন্য দিকে check-gateway নেই | দুই router-এই check-gateway

@summary
Connected ও static route বুঝলাম, R1-এ branch LAN-এর route ও R2-তে default route দিলাম, distance দিয়ে backup route এবং check-gateway দিয়ে স্বয়ংক্রিয় failover তৈরি করে পরীক্ষা করলাম।

@outcomes
- Routing table ও flags পড়তে পারবেন
- Static ও default route দিতে পারবেন
- Distance ও longest-prefix match ব্যাখ্যা করতে পারবেন
- check-gateway দিয়ে failover বানাতে পারবেন

@practice
1. R1-এ `192.168.20.0/24` route মুছে `192.168.0.0/16` দিয়ে দেখুন কাজ করে কিনা, কেন?
2. Blackhole route যোগ করুন: `/ip route add dst-address=10.66.0.0/16 blackhole` এবং traceroute দিয়ে ফল দেখুন।
3. তৃতীয় router যোগ করে তিন office-এর জন্য static route টেবিল বানান।

@seo
description: MTCNA Lab 6 বাংলায়: MikroTik static route, default route, distance, check-gateway ping failover, route flags ও traceroute – RouterOS v7 Winbox ও CLI।
keywords: MikroTik static route, MikroTik default route, check-gateway ping, route distance failover, MikroTik route flags, MTCNA routing lab bangla
LAB,
];
