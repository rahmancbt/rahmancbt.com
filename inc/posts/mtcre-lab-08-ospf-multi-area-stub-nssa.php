<?php
return [
    'title'   => 'MTCRE Lab 8: Multi-Area OSPF – ABR, Area Range Summarization, Stub, Totally Stub ও NSSA',
    'cat'     => 'mtcre',
    'date'    => '2026-11-22',
    'level'   => 'Advanced',
    'time'    => '70 min lab',
    'image'   => '/images/blog/mtcre-lab-08-ospf-multi-area-stub-nssa.svg',
    'summary' => 'বড় network-কে area-তে ভাগ করা: CORE router ABR, branch area 1 stub (no-summaries), area 2 NSSA যেখানে branch নিজের static network আনে, area range দিয়ে summary, LSA type 1/2/3/5/7 পড়া এবং routing table কতটা ছোট হলো দেখা।',
    'lab'     => <<<'LAB'
@overview
এক area-তে সব router থাকলে প্রতিটা link পরিবর্তনে সব router SPF চালায়, এবং ছোট branch router-ও পুরো network-এর map রাখে। **Multi-area OSPF** network-কে area-তে ভাগ করে:

Router | ভূমিকা
Internal | একটা area-র ভেতরে
ABR (Area Border Router) | area 0 ও অন্য area-র মাঝে; summary তৈরি করে
ASBR | বাইরের route (static, BGP, connected) OSPF-এ আনে

LSA type | কে পাঠায় | কী থাকে | কোথায় যায়
1 Router | সব router | নিজের link | নিজের area
2 Network | DR | broadcast segment | নিজের area
3 Summary | ABR | অন্য area-র network | অন্য area-তে
5 External | ASBR | বাইরের route | সব normal area (stub/NSSA নয়)
7 NSSA external | NSSA-র ASBR | বাইরের route | শুধু NSSA, ABR type 5-এ বদলায়

Area type | Type 3 | Type 5 | Type 7 | Default route
default (normal) | হ্যাঁ | হ্যাঁ | না | না (নিজে না দিলে)
stub | হ্যাঁ | না | না | ABR দেয়
stub + no-summaries (totally stub) | না | না | না | ABR দেয়
nssa | হ্যাঁ | না | হ্যাঁ | ঐচ্ছিক

@scenario
CORE router data center (DC)-এর সাথে area 0-তে। দুটো branch:

- **BR-1**: ছোট router, শুধু HQ-তে যায়; অনেকগুলো LAN (10.1.0.0/16-এর ভেতরে)। এর routing table যতটা সম্ভব ছোট হবে → **totally stub**।
- **BR-2**: একটা partner network-এর সাথে static route (172.20.0.0/16) আছে যেটা OSPF-এ আনতে হবে, তবে বাইরের অন্য external route BR-2-এর দরকার নেই → **NSSA**।
- Area 0 শুধু 10.1.0.0/16 summary দেখবে, BR-1-এর আলাদা subnet নয়।

@objectives
- Area 1 (stub), area 2 (nssa) তৈরি
- ABR-এর interface template
- Totally stub (no-summaries) ও default-cost
- Area range দিয়ে summarization
- NSSA-তে static redistribution ও type 7 → 5 translation
- LSA database ও routing table তুলনা

@requirements
- চারটা MikroTik RouterOS v7/CHR: CORE, DC, BR-1, BR-2
- MTCRE Lab 7

@topology
CORE ether1 ↔ DC (area 0, 10.0.0.0/30), CORE ether2 ↔ BR-1 (area 1, 10.0.1.0/30), CORE ether3 ↔ BR-2 (area 2, 10.0.2.0/30)।

@table
Router | Router-ID | Area | Networks
CORE (ABR) | 10.255.0.1 | 0, 1, 2 | 10.0.0.0/30, 10.0.1.0/30, 10.0.2.0/30
DC | 10.255.0.10 | 0 | servers 10.0.50.0/24
BR-1 | 10.255.0.11 | 1 (stub, no-summaries) | LANs 10.1.1.0/24 … 10.1.4.0/24
BR-2 (ASBR) | 10.255.0.12 | 2 (nssa) | LAN 10.2.1.0/24, static 172.20.0.0/16 → partner

@step সব router-এ instance ও area 0
#purpose
Lab 7-এর মতো ভিত্তি; শুধু CORE ও DC area 0-তে।
#config
[[term title="CORE and DC - instance, backbone"]]
[admin@CORE] > /interface bridge add name=lo
[admin@CORE] > /ip address add address=10.255.0.1/32 interface=lo
[admin@CORE] > /routing ospf instance add name=ospf-1 router-id=10.255.0.1
[admin@CORE] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@CORE] > /routing ospf interface-template add area=backbone interfaces=lo passive
[admin@CORE] > /routing ospf interface-template add area=backbone interfaces=ether1 type=ptp
[admin@DC] > /routing ospf instance add name=ospf-1 router-id=10.255.0.10
[admin@DC] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@DC] > /routing ospf interface-template add area=backbone interfaces=ether1 type=ptp
[admin@DC] > /routing ospf interface-template add area=backbone networks=10.0.50.0/24 passive
[[/term]]
#explain
প্রতিটা non-backbone area অবশ্যই area 0-এর সাথে যুক্ত থাকবে (ABR দিয়ে)। নাহলে virtual link লাগে।
#expected
CORE–DC Full।

@step Area 1 totally stub (CORE ও BR-1)
#purpose
BR-1 কোনো external বা অন্য area-র আলাদা route পাবে না, শুধু একটা default route।
#config
[[term title="CORE - area 1"]]
[admin@CORE] > /routing ospf area add name=area1 area-id=0.0.0.1 instance=ospf-1 type=stub no-summaries default-cost=10
[admin@CORE] > /routing ospf interface-template add area=area1 interfaces=ether2 type=ptp
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-08-a-area-stub.svg" alt="Winbox OSPF Areas new area 0.0.0.1 type stub with No Summaries" loading="lazy"><figcaption>Winbox: <strong>OSPF → Areas → +</strong> → Area ID <em>0.0.0.1</em>, Type <em>stub</em>, No Summaries ✓ (শুধু ABR-এ) → OK।</figcaption></figure>
[[term title="BR-1 - area 1"]]
[admin@BR-1] > /routing ospf instance add name=ospf-1 router-id=10.255.0.11
[admin@BR-1] > /routing ospf area add name=area1 area-id=0.0.0.1 instance=ospf-1 type=stub
[admin@BR-1] > /routing ospf interface-template add area=area1 interfaces=ether1 type=ptp
[admin@BR-1] > /routing ospf interface-template add area=area1 networks=10.1.0.0/16 passive
[[/term]]
#explain
- Area type (stub) দুই দিকে মিলতে হবে, নাহলে hello-র flag মেলে না, neighbor হয় না।
- `no-summaries` শুধু ABR-এ দরকার; এটা type 3-ও বন্ধ করে, শুধু default route পাঠায় = totally stub।
- `default-cost` = ABR যে default route দেয় তার cost।
#expected
BR-1 neighbor Full।

@step Area 2 NSSA ও BR-2-এর static redistribution
#purpose
BR-2 partner-এর static route OSPF-এ আনবে (ASBR), কিন্তু area 2 বাইরের অন্য external route পাবে না।
#config
[[term title="CORE - area 2"]]
[admin@CORE] > /routing ospf area add name=area2 area-id=0.0.0.2 instance=ospf-1 type=nssa
[admin@CORE] > /routing ospf interface-template add area=area2 interfaces=ether3 type=ptp
[[/term]]
[[term title="BR-2 - NSSA and redistribute static"]]
[admin@BR-2] > /routing ospf instance add name=ospf-1 router-id=10.255.0.12 redistribute=static
[admin@BR-2] > /routing ospf area add name=area2 area-id=0.0.0.2 instance=ospf-1 type=nssa
[admin@BR-2] > /routing ospf interface-template add area=area2 interfaces=ether1 type=ptp
[admin@BR-2] > /routing ospf interface-template add area=area2 networks=10.2.1.0/24 passive
[admin@BR-2] > /ip route add dst-address=172.20.0.0/16 gateway=10.2.1.254 comment="partner network"
[[/term]]
#explain
- NSSA-তে external route type 7 হিসেবে আসে; ABR (CORE) সেটা type 5-এ অনুবাদ করে area 0-তে পাঠায়।
- `redistribute=static` সব static route আনে; শুধু নির্দিষ্টটা আনতে routing filter (Lab 9)।
#expected
CORE-এর route table-এ 172.20.0.0/16 (OSPF external)।

@step ABR-এ area range দিয়ে summary
#purpose
BR-1-এর চারটা /24 area 0-তে একটা /16 হিসেবে যাবে। কোনো BR-1 LAN flap করলে area 0-এর router-রা জানবেই না।
#config
[[term title="CORE - area range"]]
[admin@CORE] > /routing ospf area range add area=area1 prefix=10.1.0.0/16 advertise=yes
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-08-b-area-range.svg" alt="Winbox OSPF Area Ranges new range 10.1.0.0/16 for area1" loading="lazy"><figcaption>Winbox: <strong>OSPF → Area Ranges → +</strong> → Area <em>area1</em>, Prefix <em>10.1.0.0/16</em>, Advertise ✓ → OK।</figcaption></figure>
#explain
- Area range শুধু ABR-এ এবং শুধু **ঐ area-র ভেতরের** (type 1/2) route summarize করে অন্য area-তে পাঠায়।
- `advertise=no` দিলে range-এর ভেতরের network অন্য area-তে লুকানো থাকে (filtering)।
- External route (type 5/7) summarize করতে NSSA ABR-এ বা ASBR-এ আলাদা কৌশল লাগে।
- CORE নিজের জন্য summary-র blackhole route রাখে যাতে অব্যবহৃত অংশে loop না হয়।
#expected
DC-তে 10.1.0.0/16 একটা route, আলাদা /24 নয়।

@step LSA database পড়া
#purpose
কোন area-তে কোন LSA আছে, প্রত্যাশা মিলছে কিনা।
#config
[[term title="CORE - LSA database"]]
[admin@CORE] > /routing ospf lsa print where type!=router
Columns: AREA, TYPE, ID, ORIGINATOR, AGE
# AREA      TYPE             ID          ORIGINATOR   AGE
0 backbone  summary-network  10.1.0.0    10.255.0.1   301
1 backbone  summary-network  10.2.1.0    10.255.0.1   301
2 area1     summary-network  0.0.0.0     10.255.0.1   301
3 area2     summary-network  10.0.50.0   10.255.0.1   300
4 area2     nssa-external    172.20.0.0  10.255.0.12  220
5           external         172.20.0.0  10.255.0.1   219
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-08-c-lsa.svg" alt="Winbox OSPF LSA tab with summary, nssa-external and external LSAs" loading="lazy"><figcaption>Winbox: <strong>OSPF → LSA</strong>: area1-এ শুধু default summary, area2-তে type 7, backbone-এ অনুবাদ করা type 5।</figcaption></figure>
#explain
- area1-এ type 3 শুধু 0.0.0.0 (default) = totally stub কাজ করছে।
- nssa-external (originator BR-2) → external (originator CORE) = translation।
- External LSA-র area খালি কারণ type 5 পুরো AS-এ ছড়ায়।
#expected
উপরের মতো LSA।

@step Routing table তুলনা
#purpose
Multi-area-র সুবিধা চোখে দেখা: branch-এর table ছোট।
#config
[[term title="BR-1, BR-2, DC - routes"]]
[admin@BR-1] > /ip route print where ospf
Columns: DST-ADDRESS, GATEWAY, DISTANCE
     DST-ADDRESS  GATEWAY          DISTANCE
DAo  0.0.0.0/0    10.0.1.1%ether1       110
[admin@BR-2] > /ip route print where ospf
     DST-ADDRESS    GATEWAY          DISTANCE
DAo  0.0.0.0/0      10.0.2.1%ether1       110
DAo  10.0.0.0/30    10.0.2.1%ether1       110
DAo  10.0.50.0/24   10.0.2.1%ether1       110
DAo  10.1.0.0/16    10.0.2.1%ether1       110
[admin@DC] > /ip route print where ospf
     DST-ADDRESS    GATEWAY          DISTANCE
DAo  10.1.0.0/16    10.0.0.1%ether1       110
DAo  10.2.1.0/24    10.0.0.1%ether1       110
DAo  172.20.0.0/16  10.0.0.1%ether1       110
[[/term]]
#explain
- BR-1: শুধু একটা default route (totally stub)।
- BR-2: অন্য area-র route আছে (type 3), কিন্তু external নেই। RouterOS-এ NSSA ABR default route দেয় কিনা `nssa-translate`/originate-default setting-এর উপর নির্ভর করে; না দিলে NSSA-তে internet route আলাদা করে দিতে হয় (Lab 9-এর originate-default)।
- DC: সব কিছু দেখে, কিন্তু BR-1-এর একটাই summary।
#expected
উপরের মতো ছোট table।

@verify
[[term title="Verification"]]
[admin@CORE] > /routing ospf neighbor print
[admin@CORE] > /routing ospf area print
Columns: NAME, AREA-ID, TYPE, NO-SUMMARIES
# NAME      AREA-ID  TYPE     NO-SUMMARIES
0 backbone  0.0.0.0  default
1 area1     0.0.0.1  stub     yes
2 area2     0.0.0.2  nssa
[admin@DC] > /ping 10.1.3.1 count=3
[admin@BR-1] > /ping 172.20.0.1 count=3
[[/term]]
- সব neighbor Full; area type মিলছে।
- DC থেকে BR-1-এর যেকোনো LAN, BR-1 থেকে partner network (default route দিয়ে) পৌঁছায়।
- BR-1-এর একটা LAN disable করলে DC-র route table বদলায় না (summary)।

@trouble
Problem | Cause | Fix
Stub area-তে neighbor হয় না | একদিকে stub, অন্যদিকে default | দুই দিকে একই type
Totally stub-এ সব summary দেখা যাচ্ছে | no-summaries non-ABR-এ দেওয়া বা ABR-এ নেই | ABR-এর area-তে no-summaries
NSSA-র external area 0-তে নেই | ABR translate করছে না | CORE-এর area2 type nssa, translator role দেখুন
Summary-র পরে কিছু subnet অদৃশ্য | range-এর বাইরে subnet | range সঠিক, বা আলাদা range
Area 0-এর সাথে যুক্ত না এমন area | design ভুল | area 0-এর সাথে ABR, বা virtual link

@summary
CORE-কে ABR বানিয়ে area 1 totally stub ও area 2 NSSA করলাম, BR-2 থেকে static route NSSA দিয়ে আনলাম, area range দিয়ে summarization করলাম এবং LSA database ও routing table দিয়ে প্রতিটা area type-এর প্রভাব প্রমাণ করলাম।

@outcomes
- ABR, ASBR ও area type ব্যাখ্যা করতে পারবেন
- LSA type 1/2/3/5/7 চিনতে পারবেন
- Stub/totally stub/NSSA configure করতে পারবেন
- Area range দিয়ে summarization করতে পারবেন

@practice
1. BR-1 area থেকে `no-summaries` সরিয়ে (শুধু stub) route table-এর পার্থক্য দেখুন।
2. area range-এ `advertise=no` দিয়ে BR-1-এর network লুকিয়ে দেখুন।
3. একটা area 3 বানান যেটা area 0-এর সাথে সরাসরি যুক্ত নয়, এবং virtual link দিয়ে ঠিক করুন।

@seo
description: MTCRE Lab 8 বাংলায়: MikroTik multi-area OSPF, ABR, area range summarization, stub totally stub NSSA, LSA type 3 5 7 – RouterOS v7 Winbox ও CLI step-by-step।
keywords: MikroTik multi area OSPF, OSPF stub area MikroTik, OSPF NSSA, area range summarization, LSA types, RouterOS v7 OSPF ABR, MTCRE OSPF lab bangla
LAB,
];
