<?php
return [
    'title'   => 'MTCRE Lab 7: OSPF Single Area (RouterOS v7) – Instance, Area, Interface Template, ptp vs Broadcast, DR/BDR, Passive ও Cost',
    'cat'     => 'mtcre',
    'date'    => '2026-11-21',
    'level'   => 'Intermediate',
    'time'    => '70 min lab',
    'image'   => '/images/blog/mtcre-lab-07-ospf-single-area.svg',
    'summary' => 'চার router-এ RouterOS v7 OSPF: loopback router-id, instance/area/interface template, switch segment-এ DR/BDR নির্বাচন, ptp link, passive LAN, cost দিয়ে পথ বেছে নেওয়া, neighbor state, LSA ও route যাচাই এবং link failure-এ convergence।',
    'lab'     => <<<'LAB'
@overview
Static route ছোট network-এ চলে, কিন্তু router বাড়লে প্রতিটা পরিবর্তনে সব router-এ হাত দিতে হয়। **OSPF** (Open Shortest Path First) একটা link-state protocol: প্রতিটা router নিজের link-এর তথ্য (LSA) সবাইকে জানায়, সবাই একই map (LSDB) বানায় এবং Dijkstra (SPF) দিয়ে সবচেয়ে কম **cost**-এর পথ বের করে। Link নষ্ট হলে কয়েক সেকেন্ডে নতুন পথ।

RouterOS v7-এ OSPF সম্পূর্ণ নতুন: v6-এর `network` নেই, তার বদলে **instance → area → interface-template**।

v7 object | কাজ
instance | OSPF process, router-id, redistribute, originate-default
area | area-id ও ধরন (default, stub, nssa)
interface-template | কোন interface/network কোন area-তে, network type, cost, priority, passive, auth
neighbor / interface / lsa | অবস্থা দেখার menu (read-only)

@scenario
একটা campus network: R1 ও R2 core switch-এ (broadcast segment), R3 ও R4 দূরের building, তাদের মধ্যে fiber (point-to-point)। R3 ও R4-এর পেছনে user LAN। সব route OSPF দিয়ে শেখা হবে; link কাটলে নিজে থেকে বিকল্প পথ।

@objectives
- Loopback ও router-id
- v7 OSPF instance, backbone area
- Interface template: broadcast, ptp, passive
- DR/BDR election ও priority
- Cost দিয়ে পথ নিয়ন্ত্রণ, ECMP
- Neighbor state, interface, LSA ও route পড়া
- Failure ও convergence

@requirements
- চারটা MikroTik RouterOS v7 বা CHR + একটা switch (বা bridge) R1/R2-এর মধ্যে
- MTCRE Lab 1 (route selection), CCNA-র OSPF ধারণা থাকলে ভালো

@topology
R1 ether1 ও R2 ether1 core switch-এ (10.0.0.0/24)। R1 ether2 ↔ R3 ether1 (10.1.13.0/30), R2 ether2 ↔ R4 ether1 (10.1.24.0/30), R3 ether2 ↔ R4 ether2 (10.1.34.0/30)। R3 ও R4 ether5-এ LAN।

@table
Router | Router-ID (lo) | Interfaces | LAN
R1 | 10.255.0.1 | ether1 10.0.0.1/24 (core), ether2 10.1.13.1/30 | –
R2 | 10.255.0.2 | ether1 10.0.0.2/24 (core), ether2 10.1.24.1/30 | –
R3 | 10.255.0.3 | ether1 10.1.13.2/30, ether2 10.1.34.1/30 | ether5 192.168.3.1/24
R4 | 10.255.0.4 | ether1 10.1.24.2/30, ether2 10.1.34.2/30 | ether5 192.168.4.1/24

@step Loopback ও address
#purpose
Router-ID হিসেবে loopback ব্যবহার করলে কোনো physical link down হলেও ID বদলায় না; loopback-এ ping দিয়ে router-এর reachability পরীক্ষাও সহজ।
#config
[[term title="R1 - loopback and addresses"]]
[admin@R1] > /interface bridge add name=lo comment="loopback"
[admin@R1] > /ip address add address=10.255.0.1/32 interface=lo
[admin@R1] > /ip address add address=10.0.0.1/24 interface=ether1 comment="core switch"
[admin@R1] > /ip address add address=10.1.13.1/30 interface=ether2 comment="to R3"
[[/term]]
R2, R3, R4-এ table অনুযায়ী একইভাবে (R3/R4-এ ether5 LAN সহ)।
#explain
RouterOS-এ loopback = কোনো port ছাড়া bridge।
#expected
প্রতিটা router তার সরাসরি প্রতিবেশীকে ping করতে পারে।

@step OSPF instance ও backbone area
#purpose
OSPF process চালু এবং area 0।
#config
[[term title="R1 - instance and area"]]
[admin@R1] > /routing ospf instance add name=ospf-1 version=2 router-id=10.255.0.1
[admin@R1] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[[/term]]
বাকি router-এ নিজের router-id দিয়ে:
[[term title="R2, R3, R4 - instance and area"]]
[admin@R2] > /routing ospf instance add name=ospf-1 version=2 router-id=10.255.0.2
[admin@R2] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@R3] > /routing ospf instance add name=ospf-1 version=2 router-id=10.255.0.3
[admin@R3] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@R4] > /routing ospf instance add name=ospf-1 version=2 router-id=10.255.0.4
[admin@R4] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[[/term]]
#explain
- `version=2` = IPv4 (OSPFv3 IPv6-এর জন্য)।
- router-id হাতে না দিলে RouterOS `/routing id` থেকে নেয় (সাধারণত সবচেয়ে ছোট/প্রথম IP), যা অপ্রত্যাশিত হতে পারে।
#expected
প্রতিটা router-এ ospf-1 ও backbone।

@step Interface template: broadcast, ptp ও passive
#purpose
কোন interface-এ OSPF চলবে, কোন ধরনে, কত cost।
#config
[[term title="R1 - interface templates"]]
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=lo passive comment="router-id"
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether1 type=broadcast cost=10 comment="core switch"
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether2 type=ptp cost=10 comment="fiber to R3"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-07-a-template.svg" alt="Winbox OSPF Interface Templates new template ether2 type ptp cost 10" loading="lazy"><figcaption>Winbox: <strong>Routing → OSPF → Interface Templates → +</strong> → Interfaces, Area <em>backbone</em>, Type <em>ptp</em>, Cost → OK।</figcaption></figure>
[[term title="R2, R3, R4 - interface templates"]]
[admin@R2] > /routing ospf interface-template add area=backbone interfaces=lo passive
[admin@R2] > /routing ospf interface-template add area=backbone interfaces=ether1 type=broadcast cost=10
[admin@R2] > /routing ospf interface-template add area=backbone interfaces=ether2 type=ptp cost=10
[admin@R3] > /routing ospf interface-template add area=backbone interfaces=lo,ether5 passive comment="loopback + user LAN"
[admin@R3] > /routing ospf interface-template add area=backbone interfaces=ether1,ether2 type=ptp cost=10
[admin@R4] > /routing ospf interface-template add area=backbone interfaces=lo,ether5 passive
[admin@R4] > /routing ospf interface-template add area=backbone interfaces=ether1,ether2 type=ptp cost=10
[[/term]]
#explain
Network type | কখন | DR/BDR | Hello/Dead
broadcast | switch-এ অনেক router | হ্যাঁ | 10s/40s
ptp | দুই router-এর সরাসরি link | না, দ্রুত | 10s/40s
ptmp / nbma | multicast নেই এমন network (যেমন WireGuard) | না/হ্যাঁ | 30s/120s
- **passive** → network advertise হয় কিন্তু ঐ interface-এ hello যায় না; user LAN-এ কেউ নকল OSPF router লাগাতে পারে না।
- template-এ `interfaces=` না দিয়ে `networks=192.168.3.0/24` দিয়েও মেলানো যায় (v6-এর network-এর মতো)।
- **একই link-এর দুই দিকে network type একই হতে হবে।**
#expected
কিছু সেকেন্ডে neighbor তৈরি শুরু।

@step Neighbor ও DR/BDR
#purpose
Adjacency তৈরি হয়েছে কিনা, এবং core switch-এ কে DR।
#config
[[term title="R1 - neighbors"]]
[admin@R1] > /routing ospf neighbor print
Columns: INSTANCE, AREA, ADDRESS, ROUTER-ID, STATE, STATE-CHANGES
# INSTANCE  AREA      ADDRESS    ROUTER-ID   STATE  STATE-CHANGES
0 ospf-1    backbone  10.0.0.2   10.255.0.2  Full               5
1 ospf-1    backbone  10.1.13.2  10.255.0.3  Full               5
[admin@R1] > /routing ospf interface print
Columns: ADDRESS, AREA, STATE, NETWORK-TYPE, COST, PRIORITY, DR, BDR
# ADDRESS           AREA      STATE    NETWORK-TYPE  COST  PRIORITY  DR        BDR
0 10.0.0.1%ether1   backbone  bdr      broadcast       10       128  10.0.0.2  10.0.0.1
1 10.1.13.1%ether2  backbone  ptp      ptp             10       128
2 10.255.0.1%lo     backbone  passive  broadcast        1       128
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-07-b-neighbors.svg" alt="Winbox OSPF Neighbors tab showing Full state with DR and ptp" loading="lazy"><figcaption>Winbox: <strong>Routing → OSPF → Neighbors</strong>: State <em>Full</em> = সম্পূর্ণ adjacency।</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-07-c-interfaces.svg" alt="Winbox OSPF Interfaces tab showing bdr, ptp and passive states" loading="lazy"><figcaption>Winbox: <strong>OSPF → Interfaces</strong>: ether1 <em>bdr</em>, ether2 <em>ptp</em>, lo <em>passive</em>।</figcaption></figure>
#explain
- State-এর ক্রম: Down → Init → 2-Way → ExStart → Exchange → Loading → **Full**।
- Broadcast segment-এ DR = সবচেয়ে বেশি priority, সমান হলে বড় router-id। এখানে R2 (10.255.0.2) DR, R1 BDR।
- R1-কে DR বানাতে: `/routing ospf interface-template set [find interfaces=ether1] priority=200` — কিন্তু DR election **preemptive নয়**; নতুন priority কাজে লাগাতে ঐ segment-এর adjacency reset করতে হয় (interface disable/enable)।
- Priority 0 = কখনো DR/BDR হবে না।
#expected
R1-এর দুই neighbor Full।

@step OSPF route ও ECMP
#purpose
সব network OSPF দিয়ে শেখা হয়েছে কিনা।
#config
[[term title="R1 - OSPF routes"]]
[admin@R1] > /ip route print where ospf
Flags: D - DYNAMIC; A - ACTIVE; o - OSPF, + - ECMP
Columns: DST-ADDRESS, GATEWAY, DISTANCE
     DST-ADDRESS      GATEWAY            DISTANCE
DAo  10.1.24.0/30     10.0.0.2%ether1         110
DAo+ 10.1.34.0/30     10.1.13.2%ether2        110
DAo+ 10.1.34.0/30     10.0.0.2%ether1         110
DAo  10.255.0.2/32    10.0.0.2%ether1         110
DAo  10.255.0.3/32    10.1.13.2%ether2        110
DAo  10.255.0.4/32    10.0.0.2%ether1         110
DAo  192.168.3.0/24   10.1.13.2%ether2        110
DAo+ 192.168.4.0/24   10.0.0.2%ether1         110
DAo+ 192.168.4.0/24   10.1.13.2%ether2        110
[[/term]]
#explain
- 192.168.4.0/24-এ দুই পথ: R2 হয়ে (10+10+passive 10) ও R3 হয়ে (10+10+10) — cost সমান, তাই ECMP (`+`)।
- OSPF route-এর distance 110 (static 1 থাকলে static জিতবে)।
#expected
সব remote network o flag-সহ।

@step Cost দিয়ে পথ নিয়ন্ত্রণ
#purpose
R1 থেকে R4-এর LAN-এ শুধু core (R2) দিয়ে যাক, R3-এর fiber backup থাকুক।
#config
[[term title="R1 - raise cost on the R3 link"]]
[admin@R1] > /routing ospf interface-template set [find interfaces=ether2] cost=50
[admin@R1] > /ip route print where dst-address=192.168.4.0/24
Columns: DST-ADDRESS, GATEWAY, DISTANCE
     DST-ADDRESS     GATEWAY          DISTANCE
DAo  192.168.4.0/24  10.0.0.2%ether1       110
[admin@R1] > /routing ospf lsa print where type=router
[[/term]]
#explain
- Cost **বাইরে যাওয়ার** দিকে গোনা হয়: R1-এর ether2-এর cost শুধু R1 থেকে বের হওয়া traffic-কে প্রভাবিত করে। ফেরার পথ বদলাতে R3/R4-এর cost বদলাতে হবে।
- RouterOS-এ cost হাতে দিতে হয় (Cisco-র মতো bandwidth থেকে স্বয়ংক্রিয় নয়); সব link-এ সমান 10 দিয়ে শুরু করে প্রয়োজনমতো বদলান।
#expected
192.168.4.0/24 এখন শুধু ether1 দিয়ে।

@step Failure ও convergence
#purpose
OSPF-এর আসল মূল্য: link নষ্ট হলে নিজে থেকে বিকল্প।
#config
R4-এ লম্বা ping চালু রেখে R2–R4 cable খুলুন:
[[term title="R3 LAN PC to R4 LAN"]]
C:\> ping -t 192.168.4.10
Reply from 192.168.4.10: bytes=32 time=1ms TTL=126
Request timed out.
Reply from 192.168.4.10: bytes=32 time=1ms TTL=126
[[/term]]
[[term title="R1 - after the failure"]]
[admin@R1] > /ip route print where dst-address=192.168.4.0/24
Columns: DST-ADDRESS, GATEWAY, DISTANCE
     DST-ADDRESS     GATEWAY           DISTANCE
DAo  192.168.4.0/24  10.1.13.2%ether2       110
[admin@R1] > /log print where topics~"ospf"
[[/term]]
#explain
- Physical link down হলে প্রায় সঙ্গে সঙ্গে convergence। কিন্তু মাঝে media converter/switch থাকলে port up থাকে, তখন dead interval (40s) পর্যন্ত লাগে।
- দ্রুত সনাক্তকরণে **BFD** (`/routing bfd configuration` + template-এ `use-bfd=yes`) বা কম hello/dead (যেমন 1s/4s)।
#expected
১–২টা ping হারিয়ে বিকল্প পথে; cable লাগালে আগের পথে।

@verify
[[term title="Verification"]]
[admin@R1] > /routing ospf neighbor print
[admin@R1] > /routing ospf lsa print
Columns: AREA, TYPE, ID, ORIGINATOR, AGE
# AREA      TYPE     ID          ORIGINATOR  AGE
0 backbone  router   10.255.0.1  10.255.0.1  312
1 backbone  router   10.255.0.2  10.255.0.2  305
2 backbone  router   10.255.0.3  10.255.0.3  300
3 backbone  router   10.255.0.4  10.255.0.4  298
4 backbone  network  10.0.0.2    10.255.0.2  305
[admin@R3] > /ping 192.168.4.1 src-address=192.168.3.1 count=3
[admin@R3] > /tool traceroute 10.255.0.2
[[/term]]
- প্রতিটা router-এর LSA (type 1) এবং DR-এর network LSA (type 2) সবার কাছে একই।
- সব loopback ও LAN পরস্পর reachable।

@trouble
Problem | Cause | Fix
Neighbor দেখা যায় না | interface template-এ নেই, passive, বা firewall OSPF (protocol 89) block | template দেখুন; input-এ `protocol=ospf` accept
Init / 2-Way-এ আটকে | এক দিকে multicast পৌঁছায় না, network type mismatch | দুই দিকে একই type
ExStart/Exchange-এ আটকে | MTU mismatch | দুই দিকে একই MTU, বা template-এ `mtu-ignore` (সতর্কভাবে)
Neighbor Full কিন্তু route নেই | network passive/template-এ নেই, বা area আলাদা | LAN template, একই area-id
Router-ID duplicate | একই ID দুই router-এ | loopback/instance router-id আলাদা

@summary
Loopback router-id, v7-এর instance/area/template দিয়ে চার router-এ OSPF চালালাম, broadcast-এ DR/BDR ও ptp-এর পার্থক্য দেখলাম, passive দিয়ে LAN রক্ষা করলাম, ECMP ও cost দিয়ে পথ নিয়ন্ত্রণ এবং link failure-এ convergence যাচাই করলাম।

@outcomes
- RouterOS v7-এ OSPF configure ও troubleshoot করতে পারবেন
- Network type, DR/BDR ও passive interface ব্যাখ্যা করতে পারবেন
- Cost ও ECMP দিয়ে traffic engineering করতে পারবেন
- Neighbor state থেকে সমস্যা চিহ্নিত করতে পারবেন

@practice
1. Lab 4-এর GRE tunnel-এর উপর OSPF চালিয়ে HQ ও branch-এর static route মুছে দিন।
2. BFD চালু করে convergence সময় মাপুন।
3. Core switch segment-এ R1-কে DR বানান (priority + reset) এবং LSA type 2-এর originator বদল দেখুন।

@seo
description: MTCRE Lab 7 বাংলায়: MikroTik OSPF RouterOS v7 instance area interface-template, ptp vs broadcast, DR BDR, passive interface, cost, ECMP, neighbor state ও convergence – Winbox ও CLI।
keywords: MikroTik OSPF v7, RouterOS OSPF interface template, OSPF DR BDR MikroTik, OSPF ptp, OSPF passive, OSPF cost, MTCRE OSPF lab bangla
LAB,
];
