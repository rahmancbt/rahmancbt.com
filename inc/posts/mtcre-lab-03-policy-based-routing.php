<?php
return [
    'title'   => 'MTCRE Lab 3: Policy-Based Routing – Routing Table, Mangle Routing Mark, Routing Rule ও PCC Load Balance',
    'cat'     => 'mtcre',
    'date'    => '2026-11-17',
    'level'   => 'Intermediate to advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/mtcre-lab-03-policy-based-routing.svg',
    'summary' => 'গন্তব্য নয়, উৎস দেখে পথ ঠিক করা: Accounts department ISP-2 দিয়ে, বাকিরা ISP-1 দিয়ে। RouterOS v7-এ routing table, mangle mark-routing, routing rule, local network বাদ রাখা, fallback এবং PCC দিয়ে দুই ISP-তে load balance।',
    'lab'     => <<<'LAB'
@overview
সাধারণ routing শুধু **destination** দেখে। **Policy-Based Routing (PBR)** অন্য কিছুর ভিত্তিতে পথ বাছে: source address, port, interface, এমনকি connection। RouterOS v7-এ PBR-এর তিনটা অংশ:

অংশ | কাজ
Routing table (`/routing table`) | আলাদা route-এর সেট, যেমন `via-isp2`
Mangle `mark-routing` | packet-এ routing mark লাগায় = কোন table দেখবে
Routing rule (`/routing rule`) | সহজ শর্তে (src/dst/interface) table বেছে দেয়, mangle ছাড়াই

> warn: RouterOS v7-এ mark-routing ব্যবহারের আগে **routing table তৈরি করতে হবে** (`fib` সহ), v6-এর মতো আপনাআপনি হয় না।

@scenario
Lab 2-এর Office-GW-এ দুই ISP। চাহিদা:

- **Accounts** (192.168.20.0/24): ব্যাংকিং site তাদের IP whitelist করে, তাই সবসময় ISP-2-এর IP দিয়ে বের হবে। ISP-2 বন্ধ হলে ISP-1।
- **Staff** (192.168.10.0/24): ISP-1 (main table)।
- **CCTV NVR VLAN** (192.168.30.0/24): ISP-2 দিয়ে cloud upload, routing rule দিয়ে।
- ভেতরের network-এর মধ্যে traffic (LAN ↔ LAN) কোনো mark পাবে না।
- পরে: দুই ISP-তে load balance (PCC)।

@objectives
- Routing table তৈরি
- Table-এ default route
- Mangle দিয়ে routing mark
- Local subnet ও router-এর নিজের traffic বাদ দেওয়া
- Routing rule (lookup ও lookup-only-in-table)
- PCC দিয়ে connection-ভিত্তিক load balance
- যাচাই: route check, traceroute, connection table

@requirements
- MTCRE Lab 2-এর dual WAN Office-GW (দুই NAT, recursive route)
- LAN-এ তিনটা subnet (VLAN বা আলাদা port): 192.168.10.0/24, .20.0/24, .30.0/24
- MTCNA Lab 8 firewall জ্ঞান

@topology
Office-GW: ether1 ISP-1 (203.0.113.1), ether2 ISP-2 (198.51.100.1)। Staff 192.168.10.0/24, Accounts 192.168.20.0/24, CCTV 192.168.30.0/24।

@table
Source | Method | Table | Result
192.168.10.0/24 Staff | – | main | ISP-1 (failover ISP-2)
192.168.20.0/24 Accounts | mangle mark-routing | via-isp2 | ISP-2, ISP-2 down হলে ISP-1
192.168.30.0/24 CCTV | routing rule lookup | via-isp2 | ISP-2
LAN ↔ LAN | address-list local-nets | main | সরাসরি
PCC (ঐচ্ছিক) | mangle per-connection-classifier | via-isp1 / via-isp2 | ভাগাভাগি

@step Routing table তৈরি
#purpose
ISP-2-কে default হিসেবে রাখা একটা আলাদা table।
#config
[[term title="Office-GW - routing table"]]
[admin@Office-GW] > /routing table add name=via-isp2 fib comment="Accounts and CCTV"
[admin@Office-GW] > /routing table print
Flags: D - DYNAMIC; X - DISABLED, I - INACTIVE; U - USED
Columns: NAME, FIB
#    NAME      FIB
0 D  main      yes
1    via-isp2  yes
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-03-a-routing-table.svg" alt="Winbox Routing Tables, new table via-isp2 with FIB" loading="lazy"><figcaption>Winbox: <strong>Routing → Tables → +</strong> → Name <em>via-isp2</em>, FIB ✓ → OK।</figcaption></figure>
#explain
`fib` = table-টা আসল forwarding-এ ব্যবহার হবে। fib ছাড়া table শুধু BGP/filter-এর জন্য।
#expected
via-isp2 table।

@step নতুন table-এ default route (fallback সহ)
#purpose
via-isp2 table-এর প্রধান পথ ISP-2, সেটা না থাকলে ISP-1।
#config
[[term title="Office-GW - routes in via-isp2"]]
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=198.51.100.1 routing-table=via-isp2 check-gateway=ping distance=1 comment="Accounts via ISP-2"
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=203.0.113.1 routing-table=via-isp2 distance=2 comment="Accounts fallback ISP-1"
[admin@Office-GW] > /ip route print where routing-table=via-isp2
Flags: A - ACTIVE; s - STATIC
Columns: DST-ADDRESS, GATEWAY, DISTANCE, ROUTING-TABLE
    DST-ADDRESS  GATEWAY       DISTANCE  ROUTING-TABLE
As  0.0.0.0/0    198.51.100.1         1  via-isp2
 s  0.0.0.0/0    203.0.113.1          2  via-isp2
[[/term]]
#explain
- একটা table-এ connected route থাকে না, শুধু যা দেন। তাই gateway অবশ্যই এমন হবে যা main-এর connected route দিয়ে resolve হয় (RouterOS এটা main থেকে খোঁজে)।
- Recursive check চাইলে Lab 2-এর মতো 1.1.1.1 gateway ব্যবহার করতে পারেন।
#expected
via-isp2-এ ISP-2 active।

@step Local network-এর address list
#purpose
LAN থেকে LAN-এ (যেমন Accounts থেকে Staff-এর printer) traffic-এ mark লাগলে সেটা ISP-2-এ চলে যাবে। তাই ভেতরের গন্তব্য বাদ দিতে হবে।
#config
[[term title="Office-GW - local networks"]]
[admin@Office-GW] > /ip firewall address-list add list=local-nets address=192.168.0.0/16
[admin@Office-GW] > /ip firewall address-list add list=local-nets address=10.0.0.0/8
[admin@Office-GW] > /ip firewall address-list add list=local-nets address=172.16.0.0/12
[[/term]]
#explain
VPN subnet (যেমন 10.99.0.0/24) থাকলে সেটাও local-nets-এ পড়ে, তাই VPN traffic-ও ঠিক থাকবে।
#expected
local-nets list তৈরি।

@step Mangle দিয়ে Accounts-এর routing mark
#purpose
Accounts-এর internet-গামী প্রতিটা packet-এ `via-isp2` mark।
#config
[[term title="Office-GW - mangle mark-routing"]]
[admin@Office-GW] > /ip firewall mangle add chain=prerouting src-address=192.168.20.0/24 dst-address-list=!local-nets action=mark-routing new-routing-mark=via-isp2 passthrough=no comment="Accounts via ISP-2"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-03-b-mangle.svg" alt="Winbox Firewall Mangle new rule prerouting mark routing via-isp2" loading="lazy"><figcaption>Winbox: <strong>IP → Firewall → Mangle → +</strong> → Chain <em>prerouting</em>, Src. Address, Dst. Address List <em>! local-nets</em>; <strong>Action</strong> → mark routing, New Routing Mark <em>via-isp2</em>, Passthrough ✗।</figcaption></figure>
#explain
- **prerouting** chain-এ mark দিতে হয়, কারণ routing সিদ্ধান্ত prerouting-এর পরেই হয়।
- `passthrough=no` → এই packet-এর জন্য আর mangle rule দেখবে না।
- **FastTrack সতর্কতা:** fasttrack করা connection mangle এড়ায়। হয় fasttrack বন্ধ রাখুন, অথবা fasttrack rule-এ `connection-mark=no-mark` দিয়ে শুধু mark-বিহীন connection fasttrack করুন (তখন connection mark ব্যবহার করতে হবে, PCC step দেখুন)।
#expected
Mangle rule-এর counter বাড়ে যখন Accounts PC browse করে।

@step Routing rule দিয়ে CCTV (mangle ছাড়া)
#purpose
শুধু source subnet-এর ভিত্তিতে সিদ্ধান্ত হলে routing rule সহজ এবং firewall-এর CPU লাগে না।
#config
[[term title="Office-GW - routing rules"]]
[admin@Office-GW] > /routing rule add dst-address=192.168.0.0/16 action=lookup-only-in-table table=main comment="local traffic stays in main"
[admin@Office-GW] > /routing rule add src-address=192.168.30.0/24 action=lookup table=via-isp2 comment="CCTV via ISP-2"
[admin@Office-GW] > /routing rule print
Columns: SRC-ADDRESS, DST-ADDRESS, ACTION, TABLE
# SRC-ADDRESS      DST-ADDRESS     ACTION                 TABLE
0                  192.168.0.0/16  lookup-only-in-table   main
1 192.168.30.0/24                  lookup                 via-isp2
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-03-c-routing-rule.svg" alt="Winbox Routing Rules new rule src 192.168.30.0/24 action lookup table via-isp2" loading="lazy"><figcaption>Winbox: <strong>Routing → Rules → +</strong> → Src. Address, Action <em>lookup</em>, Table <em>via-isp2</em> → OK।</figcaption></figure>
#explain
Action | অর্থ
lookup | এই table দেখো; route না পেলে main-এ ফিরে যাও
lookup-only-in-table | শুধু এই table; না পেলে drop
drop / unreachable | packet ফেলে দাও
- Rule উপর থেকে নিচে; local-এর rule প্রথমে রাখায় CCTV → LAN traffic main-এ থাকে।
#expected
CCTV subnet-এর internet ISP-2 দিয়ে।

@step যাচাই
#purpose
প্রতিটা subnet সঠিক ISP দিয়ে যাচ্ছে প্রমাণ।
#config
[[term title="Office-GW - verification of PBR"]]
[admin@Office-GW] > /ip route check 9.9.9.9 routing-table=via-isp2
     status: ok
  interface: ether2
    nexthop: 198.51.100.1
[admin@Office-GW] > /ip firewall mangle print stats
[admin@Office-GW] > /ip firewall connection print where src-address~"192.168.20."
[[/term]]
Accounts PC-তে:
[[term title="Accounts PC"]]
C:\> curl ifconfig.me
198.51.100.2
C:\> tracert -d -h 2 9.9.9.9
  1    <1 ms    <1 ms    <1 ms  192.168.20.1
  2     2 ms     1 ms     2 ms  198.51.100.1
[[/term]]
#explain
Staff PC-তে `curl ifconfig.me` → 203.0.113.2 (ISP-1)।
#expected
Accounts ও CCTV → ISP-2, Staff → ISP-1।

@step PCC দিয়ে দুই ISP-তে load balance (ঐচ্ছিক)
#purpose
Staff-দের traffic দুই ISP-তে ভাগ করা। PCC (Per Connection Classifier) প্রতিটা connection-কে hash করে নির্দিষ্ট ভাগে ফেলে; একই connection সবসময় একই ISP-তে, তাই HTTPS/banking ভাঙে না।
#config
[[term title="Office-GW - PCC load balancing"]]
[admin@Office-GW] > /routing table add name=via-isp1 fib
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=203.0.113.1 routing-table=via-isp1 check-gateway=ping
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=198.51.100.1 routing-table=via-isp1 distance=2
[admin@Office-GW] > /ip firewall mangle add chain=prerouting in-interface=ether1 connection-mark=no-mark action=mark-connection new-connection-mark=isp1-conn passthrough=yes
[admin@Office-GW] > /ip firewall mangle add chain=prerouting in-interface=ether2 connection-mark=no-mark action=mark-connection new-connection-mark=isp2-conn passthrough=yes
[admin@Office-GW] > /ip firewall mangle add chain=prerouting src-address=192.168.10.0/24 dst-address-list=!local-nets connection-mark=no-mark per-connection-classifier=both-addresses-and-ports:2/0 action=mark-connection new-connection-mark=isp1-conn passthrough=yes
[admin@Office-GW] > /ip firewall mangle add chain=prerouting src-address=192.168.10.0/24 dst-address-list=!local-nets connection-mark=no-mark per-connection-classifier=both-addresses-and-ports:2/1 action=mark-connection new-connection-mark=isp2-conn passthrough=yes
[admin@Office-GW] > /ip firewall mangle add chain=prerouting src-address=192.168.10.0/24 connection-mark=isp1-conn action=mark-routing new-routing-mark=via-isp1 passthrough=no
[admin@Office-GW] > /ip firewall mangle add chain=prerouting src-address=192.168.10.0/24 connection-mark=isp2-conn action=mark-routing new-routing-mark=via-isp2 passthrough=no
[admin@Office-GW] > /ip firewall mangle add chain=output connection-mark=isp1-conn action=mark-routing new-routing-mark=via-isp1 passthrough=no
[admin@Office-GW] > /ip firewall mangle add chain=output connection-mark=isp2-conn action=mark-routing new-routing-mark=via-isp2 passthrough=no
[[/term]]
#explain
- প্রথম দুই rule: বাইরে থেকে কোনো ISP দিয়ে আসা connection (যেমন port forward, VPN) সেই ISP দিয়েই ফেরত যাবে।
- `both-addresses-and-ports:2/0` ও `2/1` → hash-এর ভাগ ২টা, ভাগশেষ 0 → ISP-1, 1 → ISP-2। ISP-1 দ্বিগুণ গতির হলে `3/0`, `3/1` → ISP-1, `3/2` → ISP-2।
- Banking site দুই IP দেখে session ভাঙলে classifier `both-addresses` বা `src-address` ব্যবহার করুন।
- এক connection এক ISP-তেই থাকে, তাই একটা download দুই ISP-র গতি পায় না; মোট throughput বাড়ে।
#expected
Torch-এ দুই WAN-এ প্রায় সমান traffic।

@verify
[[term title="Verification"]]
[admin@Office-GW] > /routing rule print
[admin@Office-GW] > /ip route print where routing-table!=main
[admin@Office-GW] > /ip firewall mangle print stats
[admin@Office-GW] > /tool torch interface=ether2 duration=5s
[[/term]]
- Accounts ও CCTV ISP-2-এর IP দেখায়; ISP-2 cable খুললে ISP-1-এ যায়।
- Accounts থেকে Staff-এর printer চলে (local traffic mark পায় না)।
- PCC চালু করলে Staff-এর traffic দুই WAN-এ ভাগ হয়।

@trouble
Problem | Cause | Fix
Mark দিলেও traffic ISP-1-এ | v7-এ routing table নেই বা fib নেই | `/routing table add name=... fib`
Accounts printer/LAN দেখে না | local traffic-ও mark হচ্ছে | `dst-address-list=!local-nets`
কিছু connection মাঝে কেটে যায় | FastTrack mangle এড়াচ্ছে | fasttrack-এ connection-mark=no-mark বা বন্ধ
Port forward ISP-2-এ কাজ করে না | উত্তর ISP-1 দিয়ে যাচ্ছে | in-interface দিয়ে connection mark (PCC step-এর প্রথম দুই rule)
ISP-2 down হলে Accounts বন্ধ | table-এ fallback নেই | via-isp2-এ distance 2 ISP-1 route

@summary
Routing table, mangle mark-routing, routing rule ও local-nets exception দিয়ে department-ভিত্তিক ISP নির্বাচন বানালাম, fallback রাখলাম এবং PCC দিয়ে connection-ভিত্তিক load balance শিখলাম।

@outcomes
- RouterOS v7-এ PBR-এর তিন উপাদান ব্যবহার করতে পারবেন
- Mangle ও routing rule-এর মধ্যে সঠিকটা বাছতে পারবেন
- PCC load balancing ও তার সীমাবদ্ধতা বুঝবেন
- PBR-এর সাধারণ ভুল (local traffic, fasttrack, ফেরার পথ) এড়াতে পারবেন

@practice
1. শুধু YouTube/Facebook-এর traffic ISP-2-এ পাঠান (address-list-এ DNS নাম দিয়ে, dst-address-list mangle)।
2. PCC-তে ISP-1:ISP-2 = 2:1 অনুপাত বানান।
3. Mangle-এর বদলে শুধু routing rule দিয়ে Accounts-কে ISP-2-এ পাঠান এবং দুই পদ্ধতির CPU তুলনা করুন (`/tool profile`)।

@seo
description: MTCRE Lab 3 বাংলায়: MikroTik policy based routing RouterOS v7, routing table fib, mangle mark-routing, routing rule, PCC load balance dual WAN – Winbox ও CLI step-by-step।
keywords: MikroTik policy based routing, RouterOS v7 routing table, mark-routing, routing rule MikroTik, PCC load balancing, dual WAN MikroTik, MTCRE PBR lab bangla
LAB,
];
