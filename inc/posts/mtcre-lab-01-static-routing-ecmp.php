<?php
return [
    'title'   => 'MTCRE Lab 1: Static Routing গভীরে – /32 Point-to-Point Address, Longest Prefix, Distance, ECMP ও Blackhole',
    'cat'     => 'mtcre',
    'date'    => '2026-11-15',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/mtcre-lab-01-static-routing-ecmp.svg',
    'summary' => 'চার router-এর diamond topology-তে /32 point-to-point addressing, route selection-এর নিয়ম (longest prefix → distance), দুই সমান পথে ECMP load sharing, summary ও blackhole route, এবং gateway, scope ও routing table detail পড়া।',
    'lab'     => <<<'LAB'
@overview
**MTCRE** (MikroTik Certified Routing Engineer) শুরু হয় static routing-কে গভীরভাবে বোঝা দিয়ে। MTCNA-তে route দিতে শিখেছি; এখন শিখব router **কীভাবে সিদ্ধান্ত নেয়**:

1. **Longest prefix match**: গন্তব্যের সাথে সবচেয়ে নির্দিষ্ট (বড় /prefix) route জেতে।
2. একই prefix-এর একাধিক route থাকলে **কম distance** জেতে।
3. Prefix ও distance সমান হলে সবগুলো active = **ECMP** (Equal Cost Multi-Path)।
4. Route active হতে gateway reachable হতে হবে (scope/target-scope, Lab 2)।

এছাড়া **/32 point-to-point addressing** দিয়ে link-এ IP বাঁচানো MTCRE-র একটা নির্দিষ্ট বিষয়।

@scenario
একটা company-র চারটা site: R1 (head office, LAN 192.168.1.0/24), R4 (data center, চারটা server subnet 172.16.1–4.0/24)। R1 থেকে R4-এ দুটো পথ: R2 হয়ে ও R3 হয়ে, দুটোই সমান গতির। চাহিদা:

- Link-গুলোতে /30-এর বদলে /32 address দিয়ে subnet বাঁচানো।
- R1 থেকে data center-এ দুই পথে load sharing (ECMP)।
- 172.16.3.0/24 (backup server) সবসময় R3 দিয়ে যাবে।
- Data center-এ ব্যবহার হয় না এমন 172.16.x.x address-এর traffic loop না করে ফেলে দেওয়া।

@objectives
- /32 point-to-point address কনফিগার
- Static route ও summary route
- Longest prefix match প্রমাণ
- ECMP ও এর আচরণ
- Blackhole/unreachable route
- `/ip route print detail` ও `/ip route check` পড়া

@requirements
- চারটা MikroTik RouterOS v7 বা CHR (GNS3/EVE-NG-তে সহজ)
- MTCNA-র static routing জ্ঞান (MTCNA Lab 6)

@topology
R1 ↔ R2 ↔ R4 এবং R1 ↔ R3 ↔ R4 (diamond)। R1-এর ether5-এ LAN, R4-এ loopback bridge-এ চারটা /24।

@table
Link | Side A | Side B
R1–R2 | R1 ether1 10.0.0.1/32 → net 10.0.0.2 | R2 ether1 10.0.0.2/32 → net 10.0.0.1
R1–R3 | R1 ether2 10.0.0.5/32 → net 10.0.0.6 | R3 ether1 10.0.0.6/32 → net 10.0.0.5
R2–R4 | R2 ether2 10.0.0.9/32 → net 10.0.0.10 | R4 ether1 10.0.0.10/32 → net 10.0.0.9
R3–R4 | R3 ether2 10.0.0.13/32 → net 10.0.0.14 | R4 ether2 10.0.0.14/32 → net 10.0.0.13
R1 LAN | 192.168.1.1/24 ether5 |
R4 servers | 172.16.1.1/24 … 172.16.4.1/24 on bridge `lo` |

@step /32 point-to-point address
#purpose
প্রতিটা link-এ /30 মানে ৪টা IP খরচ (network, broadcast সহ)। /32 address-এ `network=` দিয়ে অন্য প্রান্ত বলে দিলে link-এ মাত্র ২টা IP লাগে, এবং router সেই প্রান্তের জন্য একটা host route বানায়।
#config
[[term title="R1 - point-to-point addresses"]]
[admin@R1] > /system identity set name=R1
[admin@R1] > /ip address add address=10.0.0.1/32 network=10.0.0.2 interface=ether1 comment="to R2"
[admin@R1] > /ip address add address=10.0.0.5/32 network=10.0.0.6 interface=ether2 comment="to R3"
[admin@R1] > /ip address add address=192.168.1.1/24 interface=ether5 comment="HQ LAN"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-01-a-ptp-address.svg" alt="Winbox IP Addresses new address 10.0.0.1/32 with network 10.0.0.2" loading="lazy"><figcaption>Winbox: <strong>IP → Addresses → +</strong> → Address <em>10.0.0.1/32</em>, Network <em>10.0.0.2</em> (অন্য প্রান্ত), Interface → OK।</figcaption></figure>
বাকি router-এ table অনুযায়ী:
[[term title="R2, R3, R4 - addresses"]]
[admin@R2] > /ip address add address=10.0.0.2/32 network=10.0.0.1 interface=ether1
[admin@R2] > /ip address add address=10.0.0.9/32 network=10.0.0.10 interface=ether2
[admin@R3] > /ip address add address=10.0.0.6/32 network=10.0.0.5 interface=ether1
[admin@R3] > /ip address add address=10.0.0.13/32 network=10.0.0.14 interface=ether2
[admin@R4] > /ip address add address=10.0.0.10/32 network=10.0.0.9 interface=ether1
[admin@R4] > /ip address add address=10.0.0.14/32 network=10.0.0.13 interface=ether2
[admin@R4] > /interface bridge add name=lo
[admin@R4] > :for i from=1 to=4 do={ /ip address add address=("172.16." . $i . ".1/24") interface=lo }
[[/term]]
#explain
- Connected route হবে `10.0.0.2/32 → ether1` (DAC)।
- দুই প্রান্তে একই পদ্ধতি দিতে হবে; একদিকে /30 অন্যদিকে /32 দিলেও কাজ করে, কিন্তু পরিষ্কার নয়।
- R4-এ `lo` bridge-এ server subnet-গুলো simulate করলাম (`:for` loop)।
#expected
R1 থেকে `ping 10.0.0.2` ও `ping 10.0.0.6` কাজ করে।

@step Route: R2, R3 ও R4
#purpose
মাঝের router ও data center যেন দুই দিকের network চেনে।
#config
[[term title="R2, R3, R4 - static routes"]]
[admin@R2] > /ip route add dst-address=192.168.1.0/24 gateway=10.0.0.1
[admin@R2] > /ip route add dst-address=172.16.0.0/16 gateway=10.0.0.10
[admin@R3] > /ip route add dst-address=192.168.1.0/24 gateway=10.0.0.5
[admin@R3] > /ip route add dst-address=172.16.0.0/16 gateway=10.0.0.14
[admin@R4] > /ip route add dst-address=192.168.1.0/24 gateway=10.0.0.9
[admin@R4] > /ip route add dst-address=192.168.1.0/24 gateway=10.0.0.13
[[/term]]
#explain
- R2/R3-এ 172.16.0.0/16 = **summary route**: চারটা /24-এর জন্য একটা route।
- R4-এ HQ LAN-এর জন্য দুটো সমান route = ECMP (ফেরার পথেও দুই link)।
#expected
প্রতিটা router-এর `/ip route print`-এ route active।

@step R1-এ ECMP ও longest prefix route
#purpose
Data center-এ দুই পথে load sharing, কিন্তু backup server subnet নির্দিষ্ট পথে।
#config
[[term title="R1 - ECMP and a more specific route"]]
[admin@R1] > /ip route add dst-address=172.16.0.0/16 gateway=10.0.0.2 distance=1 comment="DC via R2"
[admin@R1] > /ip route add dst-address=172.16.0.0/16 gateway=10.0.0.6 distance=1 comment="DC via R3"
[admin@R1] > /ip route add dst-address=172.16.3.0/24 gateway=10.0.0.6 comment="backup server always via R3"
[admin@R1] > /ip route print where dst-address~"172.16"
Flags: A - ACTIVE; s - STATIC, + - ECMP
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS    GATEWAY   DISTANCE
As+ 172.16.0.0/16  10.0.0.2         1
As+ 172.16.0.0/16  10.0.0.6         1
As  172.16.3.0/24  10.0.0.6         1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-01-b-ecmp.svg" alt="Winbox Route List showing two active ECMP routes and a more specific /24" loading="lazy"><figcaption>Winbox <strong>Route List</strong>: 172.16.0.0/16-এর দুটো active route (ECMP) এবং /24 আলাদা।</figcaption></figure>
#explain
- `+` flag = ECMP; RouterOS v7 প্রতিটা **connection** (src/dst address ও port-এর hash) একটা পথে পাঠায়, তাই একটা download দুই link-এ ভাগ হয় না, কিন্তু অনেক connection দুই দিকে ছড়ায়।
- 172.16.3.10-এ যাওয়া packet-এর জন্য /24 ও /16 দুটোই মেলে; /24 বেশি নির্দিষ্ট তাই জেতে, distance দেখাই হয় না।
#expected
তিনটা route active, দুটো ECMP।

@step Route selection যাচাই
#purpose
নির্দিষ্ট গন্তব্যের জন্য router কোন route ব্যবহার করবে, প্রমাণ।
#config
[[term title="R1 - route check"]]
[admin@R1] > /ip route check 172.16.3.10
     status: ok
  interface: ether2
    nexthop: 10.0.0.6
[admin@R1] > /tool traceroute 172.16.1.1 src-address=192.168.1.1 count=1
 # ADDRESS    LOSS  SENT  LAST
 1 10.0.0.2   0%       1  0.9ms
 2 172.16.1.1 0%       1  1.6ms
[admin@R1] > /tool traceroute 172.16.2.1 src-address=192.168.1.1 count=1
 # ADDRESS    LOSS  SENT  LAST
 1 10.0.0.6   0%       1  0.8ms
 2 172.16.2.1 0%       1  1.4ms
[[/term]]
#explain
ECMP-র কারণে ভিন্ন গন্তব্য ভিন্ন পথে যেতে পারে (hash-এর উপর নির্ভর করে)। 172.16.3.x সবসময় R3।
#expected
172.16.3.10 → ether2/10.0.0.6।

@step Route detail: distance, scope, target-scope
#purpose
MTCRE-তে route-এর লুকানো বৈশিষ্ট্যগুলো জানা জরুরি, পরের lab-এ recursive routing এর উপর নির্ভর করে।
#config
[[term title="R1 - route detail"]]
[admin@R1] > /ip route print detail where dst-address=172.16.3.0/24
Flags: D - dynamic; X - disabled, I - inactive, A - active; s - static
 0  As dst-address=172.16.3.0/24 routing-table=main pref-src="" gateway=10.0.0.6
       immediate-gw=10.0.0.6%ether2 distance=1 scope=30 target-scope=10
       suppress-hw-offload=no comment="backup server always via R3"
[[/term]]
#explain
Field | মানে
immediate-gw | আসল next hop ও interface (recursive হলে আলাদা হয়)
distance | একই prefix-এ পছন্দ, 1–254 (255 = ব্যবহার হয় না)
scope | এই route অন্য route-এর gateway resolve করতে কতটা "কাছে" (static default 30, connected 10)
target-scope | এই route-এর gateway খুঁজতে সর্বোচ্চ কোন scope-এর route ব্যবহার করা যাবে (default 10 = শুধু connected)
pref-src | router নিজে packet পাঠালে কোন source IP
- নিয়ম: route A-র gateway resolve হয় route B দিয়ে, যদি **B.scope ≤ A.target-scope**। Default-এ static route-এর gateway শুধু connected (scope 10) দিয়ে resolve হয়।
#expected
immediate-gw 10.0.0.6%ether2।

@step Blackhole ও failover
#purpose
R4-এ 172.16.0.0/16-এর যে অংশ ব্যবহার হয় না (যেমন 172.16.200.5) সেখানে packet এলে R4 default route থাকলে সেটা ফেরত পাঠাতে পারে, যা loop তৈরি করে। Blackhole সেটা নীরবে ফেলে দেয়।
#config
[[term title="R4 - blackhole summary"]]
[admin@R4] > /ip route add dst-address=172.16.0.0/16 blackhole distance=254 comment="drop unused DC space"
[admin@R1] > /ping 172.16.200.5 count=2
[admin@R1] > /interface ethernet disable ether1
[admin@R1] > /ip route print where dst-address=172.16.0.0/16
Flags: I - INACTIVE; A - ACTIVE; s - STATIC
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS    GATEWAY   DISTANCE
Is  172.16.0.0/16  10.0.0.2         1
As  172.16.0.0/16  10.0.0.6         1
[admin@R1] > /interface ethernet enable ether1
[[/term]]
#explain
- Blackhole-এর distance 254, তাই ব্যবহৃত /24 (connected, distance 0) সবসময় জেতে; শুধু অব্যবহৃত অংশ blackhole-এ পড়ে।
- R1-এ link নামলে সেই ECMP পথ inactive হয়, অন্যটা একাই চলে। তবে link up থাকলেও অন্য প্রান্ত মৃত হলে ধরতে `check-gateway=ping` লাগবে।
#expected
172.16.200.5 ping নীরবে ব্যর্থ (loop নেই); ether1 বন্ধ করলে সব R3 দিয়ে।

@verify
[[term title="Verification"]]
[admin@R1] > /ip route print
[admin@R1] > /ping 172.16.4.1 src-address=192.168.1.1 count=3
[admin@R4] > /ip route print where dst-address=192.168.1.0/24
[admin@R1] > /ip route check 172.16.1.1
[[/term]]
- সব link /32 address দিয়ে চলছে।
- R1-এর DC route দুটো ECMP, /24 নির্দিষ্ট পথে।
- একটা link বন্ধ করলেও DC-তে পৌঁছানো যায়।

@trouble
Problem | Cause | Fix
/32 link-এ ping হয় না | `network=` ভুল বা এক প্রান্তে নেই | দুই প্রান্তে network = অন্য প্রান্তের IP
Route inactive (I) | gateway connected route দিয়ে resolve হয় না | gateway ঠিক, অথবা target-scope (Lab 2)
ECMP-তে সব traffic এক link-এ | একটাই বড় connection | স্বাভাবিক; per-connection hash
Traceroute-এ loop দেখা যায় | ফেরার route ভুল বা default route-এ ফেরত | blackhole summary, দুই দিকের route মিলিয়ে দেখুন
একদিকে link মৃত কিন্তু route active | port up কিন্তু far end মৃত | check-gateway=ping বা BFD

@summary
/32 point-to-point address, summary route, longest-prefix ও distance-এর নিয়ম, ECMP, route detail-এর scope/target-scope এবং blackhole দিয়ে loop প্রতিরোধ শিখলাম। এটাই MTCRE-র বাকি lab-এর (recursive routing, PBR, OSPF) ভিত্তি।

@outcomes
- Route selection-এর ক্রম ব্যাখ্যা করতে পারবেন
- /32 point-to-point addressing করতে পারবেন
- ECMP ও এর সীমাবদ্ধতা বুঝবেন
- scope/target-scope পড়তে পারবেন
- Blackhole দিয়ে routing loop রোধ করতে পারবেন

@practice
1. R1-এ দুটো ECMP route-এর একটার distance 2 করে দেখুন কী বদলায়।
2. R1-এ `pref-src=192.168.1.1` দিয়ে route দিন এবং router থেকে ping-এর source দেখুন।
3. R2–R4 link-এ /31 address (10.0.0.8/31, 10.0.0.9/31) দিয়ে দেখুন RouterOS কীভাবে আচরণ করে।

@seo
description: MTCRE Lab 1 বাংলায়: MikroTik point-to-point /32 address, longest prefix match, route distance, ECMP load sharing, scope target-scope ও blackhole route – RouterOS v7 Winbox ও CLI।
keywords: MTCRE lab bangla, MikroTik ECMP, MikroTik /32 point to point, longest prefix match, route scope target-scope, blackhole route MikroTik, RouterOS v7 static routing
LAB,
];
