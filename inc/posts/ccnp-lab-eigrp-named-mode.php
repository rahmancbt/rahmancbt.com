<?php
return [
    'title'   => 'CCNP Lab 3: EIGRP Named Mode – Successor, Feasible Successor, Variance, Summarization, Stub ও Authentication',
    'cat'     => 'ccnp',
    'date'    => '2026-09-29',
    'level'   => 'Advanced',
    'time'    => '70 min lab',
    'image'   => '/images/blog/ccnp-lab-eigrp-named-mode.svg',
    'summary' => 'চার router-এ EIGRP named mode: address-family, af-interface ও passive, wide metric, topology table থেকে successor ও feasible successor বের করা, feasibility condition, variance দিয়ে unequal-cost load balancing, summary route, stub router ও SHA-256 authentication।',
    'lab'     => <<<'LAB'
@overview
**EIGRP** Cisco-র advanced distance-vector protocol, ENARSI ও ENCOR দুই exam-এই আছে। মূল ধারণা **DUAL** algorithm:

শব্দ | মানে
Feasible Distance (FD) | এই router থেকে গন্তব্যের মোট সর্বনিম্ন metric
Reported/Advertised Distance (RD) | neighbor থেকে গন্তব্যের metric (neighbor যা জানায়)
Successor | সবচেয়ে কম FD-র পথ (routing table-এ যায়)
Feasible Successor (FS) | backup পথ যার **RD < successor-এর FD** (loop-free নিশ্চিত)
Feasibility condition | উপরের শর্ত; FS থাকলে successor নষ্ট হলে সঙ্গে সঙ্গে switch, query লাগে না

**Named mode** (`router eigrp NAME`) সব setting এক জায়গায় রাখে এবং 64-bit **wide metric** ব্যবহার করে, যা 10G+ link আলাদা করতে পারে।

@scenario
R1 (HQ) থেকে R4 (branch, চারটা LAN 10.4.0.0–10.4.3.0/24) পর্যন্ত দুই পথ: R2 হয়ে (সব 1 Gbps) এবং R3 হয়ে (R1–R3 100 Mbps, R3–R4 1 Gbps)। চাহিদা:

- মূল পথ R2, R3 backup যা তাৎক্ষণিক কাজ করবে (feasible successor)।
- চাইলে দুই পথে অনুপাতে load balance (variance)।
- R4 শুধু একটা summary 10.4.0.0/22 পাঠাবে, এবং stub হবে যাতে query তার কাছে না যায়।
- Neighbor authentication।

@objectives
- EIGRP named mode ও address-family
- af-interface default ও passive
- Neighbor, topology table ও route পড়া
- Successor ও feasible successor নির্ণয়
- Bandwidth/delay দিয়ে metric প্রভাবিত করা
- Variance ও maximum-paths
- Summary-address ও stub
- HMAC-SHA-256 authentication

@requirements
- CML/GNS3/EVE-NG-তে ৪টা IOSv/CSR (Packet Tracer-এ named mode সীমিত)
- CCNA routing ধারণা

@topology
R1 G0/1 ↔ R2 (10.0.12.0/30), R2 ↔ R4 (10.0.24.0/30), R1 G0/2 ↔ R3 (10.0.13.0/30, 100 Mbps), R3 ↔ R4 (10.0.34.0/30)। R4-এ Loopback 0–3 = 10.4.0–3.1/24।

@table
Router | Router-ID | Links | Note
R1 | 1.1.1.1 | 10.0.12.1, 10.0.13.1 (bandwidth 100000) | HQ
R2 | 2.2.2.2 | 10.0.12.2, 10.0.24.1 | fast path
R3 | 3.3.3.3 | 10.0.13.2 (bandwidth 100000), 10.0.34.1 | backup path
R4 | 4.4.4.4 | 10.0.24.2, 10.0.34.2, Lo0–3 10.4.x.1/24 | stub, summary 10.4.0.0/22

@step IP address ও slow link-এর bandwidth
#purpose
Virtual lab-এ সব interface সাধারণত 1 Gbps দেখায়; R1–R3-কে 100 Mbps হিসেবে দেখাতে bandwidth দিই (EIGRP metric এটা ব্যবহার করে)।
#config
[[term title="R1 and R3 - slow link"]]
R1(config)# interface g0/2
R1(config-if)# ip address 10.0.13.1 255.255.255.252
R1(config-if)# bandwidth 100000
R1(config-if)# no shutdown
R3(config)# interface g0/1
R3(config-if)# ip address 10.0.13.2 255.255.255.252
R3(config-if)# bandwidth 100000
R3(config-if)# no shutdown
[[/term]]
বাকি interface ও R4-এর loopback table অনুযায়ী।
#explain
`bandwidth` (kbps) শুধু routing metric ও QoS হিসাবে প্রভাব ফেলে, আসল গতি বদলায় না। Path selection বদলাতে Cisco **delay** বদলানো পছন্দ করে, কারণ bandwidth অন্য feature-ও প্রভাবিত করে।
#expected
সব directly connected ping হয়।

@step EIGRP named mode
#purpose
এক জায়গায় পুরো EIGRP configuration।
#config
[[term title="R1 - EIGRP named mode"]]
R1(config)# router eigrp CORP
R1(config-router)# address-family ipv4 unicast autonomous-system 100
R1(config-router-af)# eigrp router-id 1.1.1.1
R1(config-router-af)# network 10.0.12.0 0.0.0.3
R1(config-router-af)# network 10.0.13.0 0.0.0.3
R1(config-router-af)# af-interface default
R1(config-router-af-interface)# passive-interface
R1(config-router-af-interface)# exit-af-interface
R1(config-router-af)# af-interface g0/1
R1(config-router-af-interface)# no passive-interface
R1(config-router-af-interface)# exit-af-interface
R1(config-router-af)# af-interface g0/2
R1(config-router-af-interface)# no passive-interface
R1(config-router-af-interface)# exit-af-interface
[[/term]]
R2, R3, R4-এ একই structure (নিজের router-id ও network; R4-এ `network 10.4.0.0 0.0.3.255` সহ)।
#explain
- নাম (CORP) শুধু local; **AS নম্বর (100)** neighbor-দের মিলতে হবে।
- `af-interface default` → সব interface-এর default; প্রথমে সব passive, শুধু link-গুলো active = নিরাপদ পদ্ধতি।
- K-value (default K1=K3=1) সব router-এ এক হতে হবে।
#expected
Neighbor তৈরি হয়।

@step Neighbor ও topology table
#purpose
Successor ও feasible successor খুঁজে বের করা।
#config
[[term title="R1 - topology"]]
R1# show eigrp address-family ipv4 neighbors
EIGRP-IPv4 VR(CORP) Address-Family Neighbors for AS(100)
H   Address        Interface   Hold Uptime   SRTT   RTO  Q  Seq
                               (sec)         (ms)       Cnt Num
1   10.0.13.2      Gi0/2         13 00:04:21    2   100  0  14
0   10.0.12.2      Gi0/1         11 00:04:30    1   100  0  18
R1# show ip eigrp topology 10.4.0.0/24
EIGRP-IPv4 VR(CORP) Topology Entry for AS(100)/ID(1.1.1.1) for 10.4.0.0/24
  State is Passive, Query origin flag is 1, 1 Successor(s), FD is 2228224
  Descriptor Blocks:
  10.0.12.2 (GigabitEthernet0/1), from 10.0.12.2, Send flag is 0x0
      Composite metric is (2228224/1572864), route is Internal
  10.0.13.2 (GigabitEthernet0/2), from 10.0.13.2, Send flag is 0x0
      Composite metric is (7798784/1572864), route is Internal
[[/term]]
#explain
- প্রতিটা পথ: (**FD via that neighbor** / **RD**)।
- Successor: R2, FD 2228224।
- R3 পথ: RD 1572864 < successor FD 2228224 → **feasibility condition পূরণ** → R3 feasible successor (`show ip eigrp topology`-এ দুটো entry)।
- আপনার lab-এর সংখ্যা ভিন্ন হতে পারে (platform ও delay অনুযায়ী); তুলনার নিয়মটাই গুরুত্বপূর্ণ।
#expected
R2 successor, R3 feasible successor।

@step Failover: query ছাড়া তাৎক্ষণিক switch
#purpose
FS-এর মূল্য প্রমাণ।
#config
[[term title="R1 - debug and failure"]]
R1# debug eigrp fsm
R2(config)# interface g0/1
R2(config-if)# shutdown
R1#
DUAL: Find FS for dest 10.4.0.0/24. FD is 2228224, RD is 2228224
DUAL: 10.0.13.2 metric 7798784/1572864 found Dmin is 7798784
DUAL: Succ is 10.0.13.2
R1# undebug all
[[/term]]
#explain
FS থাকায় R1 route **Passive** থেকে Active-এ যায় না, কোনো query পাঠায় না; মিলিসেকেন্ডে নতুন successor। FS না থাকলে Active হয়ে query পাঠাত (বড় network-এ "stuck-in-active" ঝুঁকি)।
#expected
Route R3 দিয়ে সঙ্গে সঙ্গে চলে আসে।

@step Variance দিয়ে unequal-cost load balancing
#purpose
EIGRP-ই একমাত্র IGP যে ভিন্ন metric-এর পথে অনুপাতে traffic ভাগ করতে পারে।
#config
R2-এর interface আবার `no shutdown` করুন, তারপর:
[[term title="R1 - variance"]]
R1(config)# router eigrp CORP
R1(config-router)# address-family ipv4 unicast autonomous-system 100
R1(config-router-af)# topology base
R1(config-router-af-topology)# variance 4
R1(config-router-af-topology)# maximum-paths 4
R1(config-router-af-topology)# end
R1# show ip route 10.4.0.0
  Known via "eigrp 100", distance 90, metric 17408
  Routing Descriptor Blocks:
  * 10.0.12.2, from 10.0.12.2, via GigabitEthernet0/1
      Route metric is 17408, traffic share count is 4
    10.0.13.2, from 10.0.13.2, via GigabitEthernet0/2
      Route metric is 60928, traffic share count is 1
[[/term]]
#explain
- variance N → যে পথের FD ≤ N × successor FD **এবং যেটা feasible successor**, সেটাও routing table-এ যায়। 7798784 / 2228224 ≈ 3.5 → variance 4।
- Traffic share 4:1 → দ্রুত পথে বেশি।
- routing table-এ দেখানো metric (17408) হলো wide metric-কে RIB-এর ৩২-bit-এ scale করা মান (`metric rib-scale`)।
#expected
দুটো পথ, অনুপাতে।

@step R4-এ summary ও stub
#purpose
R4-এর চারটা /24 বাইরে একটা /22, এবং R4 transit হবে না ও query পাবে না।
#config
[[term title="R4 - summary and stub"]]
R4(config)# router eigrp CORP
R4(config-router)# address-family ipv4 unicast autonomous-system 100
R4(config-router-af)# af-interface g0/1
R4(config-router-af-interface)# summary-address 10.4.0.0 255.255.252.0
R4(config-router-af-interface)# exit-af-interface
R4(config-router-af)# af-interface g0/2
R4(config-router-af-interface)# summary-address 10.4.0.0 255.255.252.0
R4(config-router-af-interface)# exit-af-interface
R4(config-router-af)# eigrp stub connected summary
R4(config-router-af)# end
R1# show ip route eigrp | include 10.4
D        10.4.0.0/22 [90/17408] via 10.0.12.2, 00:00:12, GigabitEthernet0/1
[[/term]]
#explain
- Summary interface-ভিত্তিক: যে interface দিয়ে পাঠাবে সেখানে দিতে হয়।
- R4 নিজের table-এ `10.4.0.0/22 → Null0` বসায় (loop prevention)।
- **Stub**: R4 শুধু connected ও summary advertise করবে; R2–R3-এর মধ্যে R4 দিয়ে transit হবে না, এবং অন্য router R4-কে query পাঠাবে না।
#expected
R1-এ একটা /22 route।

@step Authentication (HMAC-SHA-256)
#purpose
অচেনা router EIGRP neighbor হয়ে route ঢোকাতে না পারে।
#config
[[term title="All routers - authentication"]]
R1(config)# router eigrp CORP
R1(config-router)# address-family ipv4 unicast autonomous-system 100
R1(config-router-af)# af-interface default
R1(config-router-af-interface)# authentication mode hmac-sha-256 Eigrp#Corp-2026
R1(config-router-af-interface)# end
[[/term]]
#explain
- Named mode-এ SHA-256 সরাসরি password দিয়ে; MD5-এর জন্য key chain লাগে (`authentication mode md5` + `authentication key-chain`)।
- সব router-এ একই password না দিলে neighbor পড়ে যাবে; এক এক link-এ দুই দিকে দিন।
#expected
Neighbor আবার up।

@verify
[[term title="Verification"]]
R1# show eigrp address-family ipv4 neighbors detail
R1# show ip eigrp topology all-links
R1# show ip protocols
  Routing Protocol is "eigrp 100"
    EIGRP-IPv4 VR(CORP) Address-Family Protocol for AS(100)
      Metric weight K1=1, K2=0, K3=1, K4=0, K5=0 K6=0
      Router-ID: 1.1.1.1
      Topology : 0 (base)
        Distance: internal 90 external 170
        Maximum path: 4
        Maximum hopcount 100
        Maximum metric variance 4
R4# show eigrp address-family ipv4 neighbors detail | include Stub
[[/term]]
- R1-এ 10.4.0.0/22 দুই পথে (variance 4)।
- R2 link নষ্ট হলে query ছাড়াই R3।
- R4 stub, অন্য router-এর `show ... neighbors detail`-এ "Stub Peer Advertising (CONNECTED SUMMARY) Routes"।

@trouble
Problem | Cause | Fix
Neighbor হয় না | AS নম্বর, K-value, subnet বা auth অমিল; interface passive | `show ip protocols`, af-interface no passive
Feasible successor নেই | backup পথের RD ≥ successor FD | delay/bandwidth design দেখুন
Variance দিলেও এক পথ | পথটা FS নয় বা variance কম | FS শর্ত ও FD অনুপাত দেখুন
Summary-র পরে কিছু LAN unreachable | summary ভুল range | /22 = .0–.3 কিনা হিসাব
Stuck in Active | query-র উত্তর আসে না বড় network-এ | stub, summary দিয়ে query সীমিত

@summary
EIGRP named mode-এ address-family ও af-interface দিয়ে চার router configure করলাম, topology table থেকে successor ও feasible successor নির্ণয় করলাম, FS-এর তাৎক্ষণিক failover দেখলাম, variance দিয়ে unequal-cost load balancing, R4-এ summary ও stub, এবং SHA-256 authentication দিলাম।

@outcomes
- DUAL-এর FD, RD, successor, FS ব্যাখ্যা করতে পারবেন
- EIGRP named mode configure ও verify করতে পারবেন
- Variance, summary ও stub দিয়ে design উন্নত করতে পারবেন

@practice
1. R1–R3 link-এ `delay` বাড়িয়ে দেখুন কখন R3 আর feasible successor থাকে না।
2. R4-এ `eigrp stub receive-only` দিয়ে পার্থক্য দেখুন।
3. একই topology classic mode (`router eigrp 100`)-এ করে command তুলনা করুন।

@seo
description: CCNP Lab 3 বাংলায়: EIGRP named mode address-family, feasible distance reported distance, successor feasible successor, variance unequal cost load balancing, summary, stub ও authentication – Cisco CLI।
keywords: EIGRP named mode, feasible successor, EIGRP variance, EIGRP stub, EIGRP summary address, ENARSI EIGRP lab, CCNP lab bangla
LAB,
];
