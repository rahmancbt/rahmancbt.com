<?php
return [
    'title'   => 'MTCRE Lab 9: OSPF Redistribution, Default Route Origination, Routing Filter ও Authentication (RouterOS v7)',
    'cat'     => 'mtcre',
    'date'    => '2026-11-23',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/mtcre-lab-09-ospf-redistribution-filters-auth.svg',
    'summary' => 'Edge router থেকে internet default route OSPF-এ দেওয়া (originate-default if-installed), connected ও static route redistribute, v7 routing filter দিয়ে lab network বাদ, metric ও type বদল, in-filter এবং SHA-256 authentication দিয়ে নকল OSPF router আটকানো।',
    'lab'     => <<<'LAB'
@overview
OSPF শুধু interface template-এর network জানে। বাইরের route (static, connected, BGP) আনতে লাগে **redistribution**; কোনগুলো আসবে/যাবে তা ঠিক করে **routing filter**। আর কেউ যেন LAN-এ নিজের router লাগিয়ে ভুল route ঢোকাতে না পারে, সেজন্য **authentication**।

RouterOS v7-এ routing filter একটা ছোট script ভাষা:

<pre class="code"><code>if (dst in 172.31.0.0/16) { reject; }
if (protocol static) { set ospf-ext-metric 50; set ospf-ext-type type1; accept; }
accept;</code></pre>

Instance setting | কাজ
redistribute | কোন ধরনের route OSPF-এ আনবে (connected, static, bgp, …)
originate-default | default route দেবে কিনা: never / always / if-installed
out-filter-chain | OSPF-এ পাঠানোর আগে filter
in-filter-chain | OSPF থেকে শেখা route routing table-এ বসানোর আগে filter

@scenario
তিন router একই area 0-তে: EDGE (ISP-র সাথে static default route), R1 (মাঝে), R2 (branch)। চাহিদা:

- EDGE internet-এর default route সবাইকে দেবে, কিন্তু শুধু যখন EDGE-এর নিজের ISP route active।
- R2-এর অনেক connected network আছে যেগুলো template-এ নেই; সেগুলো OSPF-এ আসবে, **কিন্তু lab network 172.31.0.0/16 নয়**।
- R2-এর একটা static route (partner) বেশি metric নিয়ে যাবে যাতে অন্য পথ থাকলে সেটা পছন্দ হয়।
- R1 কোনো /32 host route routing table-এ বসাবে না (in-filter অনুশীলন)।
- সব OSPF link-এ SHA-256 authentication।

@objectives
- originate-default if-installed
- redistribute connected/static
- Routing filter chain: reject, accept, set metric/type
- out-filter-chain ও in-filter-chain
- OSPF authentication (key, key-id)
- External route type E1/E2 বোঝা
- যাচাই: LSA, route, filter

@requirements
- তিনটা MikroTik RouterOS v7/CHR
- MTCRE Lab 7

@topology
ISP ↔ EDGE ether1 (203.0.113.0/30)। EDGE ether2 ↔ R1 ether1 (10.0.12.0/30), R1 ether2 ↔ R2 ether1 (10.0.23.0/30)। R2-এ connected: 192.168.2.0/24 (LAN), 192.168.22.0/24 (WiFi), 172.31.0.0/24 (lab); static 172.20.0.0/16।

@table
Router | Router-ID | OSPF role | Notes
EDGE | 10.255.0.9 | originate-default if-installed | default → 203.0.113.1
R1 | 10.255.0.1 | in-filter `ospf-in` (no /32 host routes) | transit
R2 | 10.255.0.2 | redistribute connected,static; out-filter `ospf-out` | lab 172.31.0.0/24 বাদ
All links | – | auth sha256, key-id 1 | key `Ospf#Area0-Key`

@step Basic OSPF (তিন router)
#purpose
Lab 7-এর মতো ভিত্তি, auth ছাড়া; আগে কাজ করছে নিশ্চিত হই, তারপর এক এক করে feature।
#config
[[term title="EDGE, R1, R2 - base OSPF"]]
[admin@EDGE] > /routing ospf instance add name=ospf-1 router-id=10.255.0.9
[admin@EDGE] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@EDGE] > /routing ospf interface-template add area=backbone interfaces=ether2 type=ptp
[admin@EDGE] > /ip route add dst-address=0.0.0.0/0 gateway=203.0.113.1 check-gateway=ping comment="ISP"
[admin@R1] > /routing ospf instance add name=ospf-1 router-id=10.255.0.1
[admin@R1] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether1,ether2 type=ptp
[admin@R2] > /routing ospf instance add name=ospf-1 router-id=10.255.0.2
[admin@R2] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@R2] > /routing ospf interface-template add area=backbone interfaces=ether1 type=ptp
[[/term]]
#explain
লক্ষ করুন R2-এর LAN-গুলো template-এ নেই; সেগুলো redistribution দিয়ে আসবে।
#expected
EDGE–R1–R2 neighbor Full।

@step EDGE থেকে default route (if-installed)
#purpose
সব router internet-এর পথ OSPF থেকে শিখবে; ISP down হলে default route-ও OSPF থেকে উঠে যাবে, অন্য exit (থাকলে) কাজ করবে।
#config
[[term title="EDGE - originate default"]]
[admin@EDGE] > /routing ospf instance set ospf-1 originate-default=if-installed
[admin@R2] > /ip route print where dst-address=0.0.0.0/0
Columns: DST-ADDRESS, GATEWAY, DISTANCE
     DST-ADDRESS  GATEWAY           DISTANCE
DAo  0.0.0.0/0    10.0.23.1%ether1       110
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-09-a-instance.svg" alt="Winbox OSPF Instance with originate default if-installed, redistribute and out filter chain" loading="lazy"><figcaption>Winbox: <strong>OSPF → Instances</strong> → ospf-1 → Originate Default <em>if-installed</em> (EDGE), Redistribute ও Out Filter Chain (R2)।</figcaption></figure>
#explain
Value | আচরণ
never | default দেয় না (default)
if-installed | নিজের routing table-এ active default থাকলে দেয়
always | সবসময় দেয় (ঝুঁকি: ISP down হলেও traffic EDGE-এ এসে আটকাবে)
- এটা type 5 external LSA (0.0.0.0) হিসেবে যায়।
#expected
R1 ও R2-তে `DAo 0.0.0.0/0`; EDGE-এর ISP route disable করলে উধাও।

@step R2-এ routing filter তৈরি
#purpose
Redistribute চালুর **আগে** filter বানানো, যাতে এক মুহূর্তের জন্যও lab network ছড়িয়ে না পড়ে।
#config
[[term title="R2 - out filter chain"]]
[admin@R2] > /routing filter rule add chain=ospf-out rule="if (dst in 172.31.0.0/16) { reject; }" comment="never advertise the lab"
[admin@R2] > /routing filter rule add chain=ospf-out rule="if (protocol static) { set ospf-ext-metric 50; set ospf-ext-type type1; accept; }" comment="partner route: E1, metric 50"
[admin@R2] > /routing filter rule add chain=ospf-out rule="accept;" comment="everything else"
[admin@R2] > /routing filter rule print
Columns: CHAIN, RULE
# CHAIN     RULE
0 ospf-out  if (dst in 172.31.0.0/16) { reject; }
1 ospf-out  if (protocol static) { set ospf-ext-metric 50; set ospf-ext-type type1; accept; }
2 ospf-out  accept;
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-09-b-filter.svg" alt="Winbox Routing Filters new rule in chain ospf-out rejecting 172.31.0.0/16" loading="lazy"><figcaption>Winbox: <strong>Routing → Filters → Rules → +</strong> → Chain <em>ospf-out</em>, Rule → OK।</figcaption></figure>
#explain
- Rule-গুলো ক্রমানুসারে; `reject`/`accept` হলে সেখানেই শেষ। কোনো rule-এ সিদ্ধান্ত না হলে route **reject** হয়, তাই শেষে `accept;`।
- `dst in 172.31.0.0/16` → এই prefix-এর ভেতরের সব (172.31.0.0/24-ও)।
- **E1 vs E2**: E2 (default) metric পথে বাড়ে না, সবখানে 20/50 একই; E1-এ পথের cost যোগ হয়, তাই একাধিক ASBR থাকলে কাছেরটা পছন্দ হয়।
#expected
Filter chain তৈরি।

@step R2-এ redistribution চালু
#purpose
Connected ও static route OSPF-এ আনা, filter দিয়ে।
#config
[[term title="R2 - redistribute"]]
[admin@R2] > /ip route add dst-address=172.20.0.0/16 gateway=192.168.2.254 comment="partner"
[admin@R2] > /routing ospf instance set ospf-1 redistribute=connected,static out-filter-chain=ospf-out
[admin@R1] > /ip route print where ospf
Columns: DST-ADDRESS, GATEWAY, DISTANCE
     DST-ADDRESS      GATEWAY           DISTANCE
DAo  0.0.0.0/0        10.0.12.1%ether1       110
DAo  172.20.0.0/16    10.0.23.2%ether2       110
DAo  192.168.2.0/24   10.0.23.2%ether2       110
DAo  192.168.22.0/24  10.0.23.2%ether2       110
[[/term]]
#explain
- R1-এ 172.31.0.0/24 নেই = filter কাজ করছে।
- Connected redistribute করা route type 5 external হয় (template-এ দেওয়া network হলে internal, type 1)। Internal সবসময় external-এর চেয়ে পছন্দ।
- `/routing ospf lsa print where type=external` দিয়ে R2-এর external LSA ও তাদের metric দেখুন।
#expected
LAN ও partner route আছে, lab নেই।

@step R1-এ in-filter (routing table-এ বসার আগে)
#purpose
In-filter LSA ঠেকায় না (LSDB সবার একই থাকে), শুধু নিজের routing table-এ কী বসবে তা নিয়ন্ত্রণ করে।
#config
[[term title="R1 - in filter"]]
[admin@R1] > /routing filter rule add chain=ospf-in rule="if (dst-len == 32) { reject; }" comment="no host routes"
[admin@R1] > /routing filter rule add chain=ospf-in rule="accept;"
[admin@R1] > /routing ospf instance set ospf-1 in-filter-chain=ospf-in
[[/term]]
#explain
- OSPF link-state, তাই filter দিয়ে **অন্য router-এর** কাছে route লুকানো যায় না (area range/area type বা ASBR-এর out-filter দিয়ে হয়)। In-filter শুধু local সিদ্ধান্ত; ভুলভাবে ব্যবহার করলে routing black hole তৈরি হতে পারে।
- `dst-len` = prefix length।
#expected
R1-এর routing table-এ কোনো /32 OSPF route নেই।

@step OSPF authentication (SHA-256)
#purpose
LAN-এ কেউ নিজের MikroTik লাগিয়ে OSPF চালালে (ভুল বা আক্রমণ) সে default route বা ভুল network ঢুকিয়ে দিতে পারে। Authentication থাকলে key ছাড়া কেউ neighbor হতে পারবে না।
#config
প্রতিটা link-এর দুই প্রান্তে একসাথে দিন (নাহলে neighbor পড়ে যাবে):
[[term title="EDGE, R1, R2 - authentication"]]
[admin@EDGE] > /routing ospf interface-template set [find interfaces=ether2] auth=sha256 auth-key="Ospf#Area0-Key" auth-id=1
[admin@R1] > /routing ospf interface-template set [find] auth=sha256 auth-key="Ospf#Area0-Key" auth-id=1
[admin@R2] > /routing ospf interface-template set [find interfaces=ether1] auth=sha256 auth-key="Ospf#Area0-Key" auth-id=1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-09-c-auth.svg" alt="Winbox OSPF Interface Template Authentication tab with sha256, key and key ID" loading="lazy"><figcaption>Winbox: Interface Template → <strong>Authentication</strong> tab → Auth. <em>sha256</em>, Auth. Key, Auth. ID → OK।</figcaption></figure>
#explain
- v7 সমর্থন করে: simple (plain text, ব্যবহার করবেন না), md5, sha1, sha256, sha384, sha512।
- **auth-id** (key ID) দুই প্রান্তে একই হতে হবে; key বদলানোর সময় নতুন id ব্যবহার করে ধাপে ধাপে বদলানো যায়।
- Passive interface-এ authentication লাগে না (hello যায় না)।
#expected
কয়েক সেকেন্ড পরে neighbor আবার Full।

@step ভুল key দিয়ে পরীক্ষা
#purpose
প্রমাণ করা যে authentication আসলেই রক্ষা করছে।
#config
[[term title="R2 - wrong key test"]]
[admin@R2] > /routing ospf interface-template set [find interfaces=ether1] auth-key="wrong-key"
[admin@R1] > /routing ospf neighbor print
[admin@R1] > /log print where topics~"ospf"
nov/23 15:10:02 route,ospf,error ospf-1 { version: 2 router-id: 10.255.0.1 } packet auth failed from 10.0.23.2
[admin@R2] > /routing ospf interface-template set [find interfaces=ether1] auth-key="Ospf#Area0-Key"
[[/term]]
#explain
Dead interval (40s) পরে R2 neighbor list থেকে চলে যায়, তার route-গুলোও। Key ঠিক করলে ফিরে আসে।
#expected
ভুল key-তে adjacency নেই, log-এ auth failed।

@verify
[[term title="Verification"]]
[admin@R1] > /routing ospf neighbor print
[admin@R1] > /routing ospf lsa print where type=external
Columns: AREA, TYPE, ID, ORIGINATOR, AGE
# AREA  TYPE      ID            ORIGINATOR  AGE
0       external  0.0.0.0       10.255.0.9  120
1       external  172.20.0.0    10.255.0.2  95
2       external  192.168.2.0   10.255.0.2  95
3       external  192.168.22.0  10.255.0.2  95
[admin@R1] > /routing ospf lsa print detail where id=172.20.0.0
[admin@EDGE] > /ip route disable [find comment="ISP"]
[admin@R2] > /ip route print where dst-address=0.0.0.0/0
[admin@EDGE] > /ip route enable [find comment="ISP"]
[[/term]]
- 172.31.0.0 কোথাও নেই।
- 172.20.0.0 external LSA-র detail-এ type1 ও metric 50।
- EDGE-এর ISP route বন্ধ করলে R2-এর default route উধাও।
- সব neighbor authentication সহ Full।

@trouble
Problem | Cause | Fix
Redistribute করেছি কিন্তু কিছু আসে না | out-filter-chain-এ শেষে accept নেই | chain-এর শেষে `accept;`
Filter syntax error | v7 ভাষার নিয়ম (`;`, বন্ধনী) | MikroTik help-এর filter উদাহরণ মিলিয়ে দেখুন
Default route কখনো আসে না | if-installed কিন্তু EDGE-এ default inactive | EDGE-এর static default route active কিনা
Auth দেওয়ার পরে neighbor নেই | key/auth-id/auth type অমিল | দুই প্রান্তে হুবহু একই
অপ্রত্যাশিত route redistribute হচ্ছে | `redistribute=connected` সব connected আনে | filter বা নির্দিষ্ট interface template ব্যবহার

@summary
EDGE থেকে if-installed default route দিলাম, R2-এর connected/static route filter দিয়ে redistribute করলাম (lab network বাদ, partner route E1 metric 50), R1-এ in-filter দিয়ে local route নিয়ন্ত্রণ শিখলাম এবং SHA-256 authentication দিয়ে OSPF নিরাপদ করলাম।

@outcomes
- Redistribution ও originate-default ব্যবহার করতে পারবেন
- RouterOS v7 routing filter লিখতে পারবেন
- E1 ও E2 external route-এর পার্থক্য বুঝবেন
- OSPF authentication ও key rotation করতে পারবেন

@practice
1. দ্বিতীয় EDGE router যোগ করে দুটোই default originate করুক; E1/E2 ও metric দিয়ে primary/backup ঠিক করুন।
2. `if (dst in 192.168.0.0/16 && dst-len > 24) { reject; }` দিয়ে ছোট subnet ঠেকান।
3. Auth key বদলান কোনো downtime ছাড়াই (নতুন auth-id ব্যবহার করে)।

@seo
description: MTCRE Lab 9 বাংলায়: MikroTik OSPF redistribute connected static, originate-default if-installed, RouterOS v7 routing filter, E1 E2, in/out filter chain, OSPF SHA256 authentication – Winbox ও CLI।
keywords: MikroTik OSPF redistribution, originate-default, RouterOS v7 routing filter, OSPF authentication MikroTik, OSPF E1 E2, out-filter-chain, MTCRE OSPF lab bangla
LAB,
];
