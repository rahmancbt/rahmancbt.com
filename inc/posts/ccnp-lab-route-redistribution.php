<?php
return [
    'title'   => 'CCNP Lab 6: OSPF ও EIGRP-এর মধ্যে Mutual Redistribution – Seed Metric, Route-Map, Tag ও Routing Loop প্রতিরোধ',
    'cat'     => 'ccnp',
    'date'    => '2026-10-02',
    'level'   => 'Advanced',
    'time'    => '70 min lab',
    'image'   => '/images/blog/ccnp-lab-route-redistribution.svg',
    'summary' => 'দুই company merge হয়েছে: একটা OSPF, একটা EIGRP। দুটো boundary router-এ দুই দিকে redistribution, seed metric, subnets keyword, route tag দিয়ে route যেন ফিরে না আসে, administrative distance-এর সমস্যা, suboptimal routing দেখা ও ঠিক করা।',
    'lab'     => <<<'LAB'
@overview
একাধিক routing protocol একসাথে থাকে merger, migration বা vendor পার্থক্যের কারণে। **Redistribution** এক protocol-এর route আরেকটায় দেয়। একটা boundary router হলে সহজ, কিন্তু redundancy-র জন্য **দুটো** boundary router হলে route এক দিক দিয়ে গিয়ে অন্য দিক দিয়ে ফিরে আসতে পারে: **routing loop** বা **suboptimal routing**।

বিষয় | মনে রাখার কথা
Seed metric | EIGRP-তে redistribute করতে metric দিতে হয় (নাহলে infinite); OSPF default 20 (E2)
`subnets` | পুরনো IOS-এ OSPF-এ classless subnet আনতে লাগে (নতুন IOS-এ default)
Administrative distance | OSPF 110, EIGRP internal 90, **EIGRP external 170**, OSPF external 110
Tag | route-এ চিহ্ন; যেখান থেকে এসেছে সেখানে ফেরত পাঠানো বন্ধ করতে

@scenario
Company A-র network OSPF area 0 (R1), Company B-র EIGRP AS 100 (R4)। R2 ও R3 দুটোই দুই protocol চালায় এবং দুই দিকে redistribute করবে (একটা নষ্ট হলেও যোগাযোগ থাকে)। লক্ষ্য: পূর্ণ reachability, কোনো loop নেই, route নিজের উৎসে ফিরে যাবে না।

@objectives
- OSPF ও EIGRP domain তৈরি
- EIGRP → OSPF redistribution (metric-type, subnets)
- OSPF → EIGRP redistribution (seed metric)
- দুই boundary router-এ সমস্যা দেখা (AD ও feedback)
- Route-map + tag দিয়ে loop প্রতিরোধ
- Distance বদলে suboptimal routing ঠিক করা
- Verification

@requirements
- CML/GNS3-এ ৪টা router
- CCNA Lab 7 (OSPF), CCNP Lab 3 (EIGRP)

@topology
R1 ↔ R2, R1 ↔ R3 (OSPF area 0)। R2 ↔ R4, R3 ↔ R4 (EIGRP AS 100)।

@table
Router | Domain | Links | Test prefixes
R1 | OSPF | 10.0.12.1/30 (R2), 10.0.13.1/30 (R3) | Lo1 172.16.1.1/24
R2 | OSPF + EIGRP | 10.0.12.2, 10.0.24.1/30 (R4) | boundary
R3 | OSPF + EIGRP | 10.0.13.2, 10.0.34.1/30 (R4) | boundary
R4 | EIGRP | 10.0.24.2, 10.0.34.2 | Lo1 192.168.4.1/24, Lo2 192.168.44.1/24

@step দুই domain আলাদাভাবে চালানো
#purpose
Redistribution-এর আগে প্রতিটা protocol নিজের ভেতরে ঠিক আছে কিনা।
#config
[[term title="OSPF side (R1, R2, R3)"]]
R1(config)# router ospf 1
R1(config-router)# router-id 1.1.1.1
R1(config-router)# network 10.0.12.0 0.0.0.3 area 0
R1(config-router)# network 10.0.13.0 0.0.0.3 area 0
R1(config-router)# network 172.16.1.0 0.0.0.255 area 0
R2(config)# router ospf 1
R2(config-router)# network 10.0.12.0 0.0.0.3 area 0
R3(config)# router ospf 1
R3(config-router)# network 10.0.13.0 0.0.0.3 area 0
[[/term]]
[[term title="EIGRP side (R2, R3, R4)"]]
R4(config)# router eigrp 100
R4(config-router)# network 10.0.24.0 0.0.0.3
R4(config-router)# network 10.0.34.0 0.0.0.3
R4(config-router)# network 192.168.4.0
R4(config-router)# network 192.168.44.0
R2(config)# router eigrp 100
R2(config-router)# network 10.0.24.0 0.0.0.3
R3(config)# router eigrp 100
R3(config-router)# network 10.0.34.0 0.0.0.3
[[/term]]
#explain
R1-এর loopback-এ `ip ospf network point-to-point` দিন যাতে /24 advertise হয়। এখনো R1 R4-এর network জানে না।
#expected
R1 OSPF-এর সব, R4 EIGRP-এর সব route জানে; একে অপরেরটা নয়।

@step R2-এ দুই দিকে redistribution
#purpose
প্রথমে একটা boundary router দিয়ে শুরু।
#config
[[term title="R2 - mutual redistribution"]]
R2(config)# router ospf 1
R2(config-router)# redistribute eigrp 100 subnets metric 50 metric-type 1
R2(config-router)# exit
R2(config)# router eigrp 100
R2(config-router)# redistribute ospf 1 metric 100000 100 255 1 1500
R2(config-router)# end
R1# show ip route ospf | include E1
O E1     192.168.4.0/24 [110/51] via 10.0.12.2, GigabitEthernet0/1
O E1     192.168.44.0/24 [110/51] via 10.0.12.2, GigabitEthernet0/1
[[/term]]
#explain
- EIGRP seed metric: bandwidth (kbps) delay (10 µs) reliability load MTU → `100000 100 255 1 1500`। না দিলে route EIGRP-তে আসে না।
- `metric-type 1` (E1) → OSPF-এর ভেতরের cost যোগ হয়, দুই boundary থাকলে কাছেরটা পছন্দ হয়; E2-তে cost সব জায়গায় একই।
#expected
R1-এ O E1 route, R4-এ D EX route।

@step R3-এ redistribution এবং সমস্যা দেখা
#purpose
দ্বিতীয় boundary যোগ করলে কী হয়।
#config
[[term title="R3 - mutual redistribution"]]
R3(config)# router ospf 1
R3(config-router)# redistribute eigrp 100 subnets metric 50 metric-type 1
R3(config-router)# exit
R3(config)# router eigrp 100
R3(config-router)# redistribute ospf 1 metric 100000 100 255 1 1500
R3(config-router)# end
R3# show ip route 192.168.4.0
Routing entry for 192.168.4.0/24
  Known via "ospf 1", distance 110, metric 52, type extern 1
  * 10.0.13.1, via GigabitEthernet0/0
[[/term]]
#explain
- R3 192.168.4.0 দুই জায়গা থেকে জানে: EIGRP internal (AD 90) সরাসরি R4 থেকে, আবার OSPF E1 (AD 110) R2 থেকে R1 হয়ে। এখানে EIGRP internal (90) জেতা উচিত। কিন্তু R4 থেকে redistribute হওয়া route যদি **EIGRP external (170)** হয় (যেমন R4 নিজে অন্য কিছু থেকে redistribute করলে), OSPF (110) জিতবে এবং R3 R4-এর route-এর জন্য R1–R2 ঘুরে যাবে = **suboptimal**, এবং খারাপ ক্ষেত্রে loop।
- উল্টো দিকে: R1-এর 172.16.1.0 R2 দিয়ে EIGRP-তে ঢুকে (D EX, AD 170) R3-এ আসে, R3 সেটা আবার OSPF-এ redistribute করতে পারে (feedback)।
- এই lab-এ উদাহরণের output ভিন্ন হতে পারে; মূল কথা: দুই boundary-তে route কোন protocol থেকে শিখল তা নিয়ন্ত্রণে রাখতে হবে।
#expected
`show ip route`-এ কিছু route অপ্রত্যাশিত পথে।

@step Tag দিয়ে feedback বন্ধ
#purpose
প্রতিটা boundary redistribute করার সময় route-এ tag বসাবে, আর উল্টো দিকে redistribute করার সময় সেই tag-যুক্ত route বাদ দেবে।
#config
[[term title="R2 and R3 - tag based filtering"]]
R2(config)# route-map EIGRP-TO-OSPF deny 10
R2(config-route-map)# match tag 110
R2(config-route-map)# route-map EIGRP-TO-OSPF permit 20
R2(config-route-map)# set tag 90
R2(config-route-map)# exit
R2(config)# route-map OSPF-TO-EIGRP deny 10
R2(config-route-map)# match tag 90
R2(config-route-map)# route-map OSPF-TO-EIGRP permit 20
R2(config-route-map)# set tag 110
R2(config-route-map)# exit
R2(config)# router ospf 1
R2(config-router)# redistribute eigrp 100 subnets metric 50 metric-type 1 route-map EIGRP-TO-OSPF
R2(config-router)# router eigrp 100
R2(config-router)# redistribute ospf 1 metric 100000 100 255 1 1500 route-map OSPF-TO-EIGRP
[[/term]]
R3-এ হুবহু একই route-map ও redistribute command।
#explain
- EIGRP থেকে OSPF-এ যাওয়া route পায় **tag 90**। অন্য boundary সেটা OSPF থেকে EIGRP-তে নেওয়ার সময় tag 90 দেখে বাদ দেয় → যে route EIGRP থেকে এসেছে সে EIGRP-তে ফেরে না।
- একইভাবে OSPF-এর route tag 110 পায় এবং OSPF-এ ফেরে না।
- Tag সংখ্যা যেকোনো হতে পারে; AD-এর সংখ্যা মনে রাখার সুবিধার জন্য 90/110।
#expected
R1-এর `show ip ospf database external`-এ কোনো 172.16.1.0 external LSA নেই।

@step Distance দিয়ে পছন্দ ঠিক রাখা
#purpose
Boundary router-এ নিজের domain-এর route সবসময় নিজের protocol দিয়ে শিখুক।
#config
[[term title="R2 and R3 - external distance"]]
R2(config)# router ospf 1
R2(config-router)# distance ospf external 171
R3(config)# router ospf 1
R3(config-router)# distance ospf external 171
[[/term]]
#explain
OSPF external (redistributed, যার মধ্যে R4-এর route আছে) এখন AD 171, যা EIGRP external (170)-এর চেয়েও বেশি; তাই R2/R3 R4-এর network সবসময় EIGRP দিয়ে সরাসরি শিখবে। (আরেকটা পদ্ধতি: `distance 255 <neighbor> <wildcard> <acl>` দিয়ে নির্দিষ্ট route উপেক্ষা।)
#expected
R3-এর `show ip route 192.168.4.0` → EIGRP via 10.0.34.2।

@verify
[[term title="Verification"]]
R1# show ip route | include E1
O E1     192.168.4.0/24 [110/51] via 10.0.12.2, GigabitEthernet0/1
                        [110/51] via 10.0.13.2, GigabitEthernet0/2
O E1     192.168.44.0/24 [110/51] via 10.0.12.2, GigabitEthernet0/1
                         [110/51] via 10.0.13.2, GigabitEthernet0/2
R4# show ip route eigrp | include EX
D EX     172.16.1.0/24 [170/26112] via 10.0.24.1, GigabitEthernet0/1
                       [170/26112] via 10.0.34.1, GigabitEthernet0/2
R2# show ip ospf database external | include Tag
        External Route Tag: 90
R4# traceroute 172.16.1.1 source lo1
  1 10.0.24.1 2 msec
  2 10.0.12.1 3 msec
[[/term]]
- R1 দুই boundary দিয়ে ECMP-তে EIGRP route পায়।
- R4 দুই boundary দিয়ে OSPF route পায়।
- R2 বন্ধ করলেও R3 দিয়ে সব যোগাযোগ চলে।
- কোনো traceroute loop নেই।

@trouble
Problem | Cause | Fix
EIGRP-তে redistributed route নেই | seed metric নেই | `metric` বা `default-metric`
OSPF-এ শুধু classful route | `subnets` নেই (পুরনো IOS) | `subnets` keyword
Route flap বা TTL exceeded traceroute | feedback loop | tag + route-map deny
Boundary router অন্য domain ঘুরে যায় | AD (OSPF ext 110 < EIGRP ext 170) | `distance ospf external` বা filter
Connected link আসে না | redistribute connected দরকার বা network statement নেই | link subnet network-এ যুক্ত করুন

@summary
দুই domain আলাদাভাবে চালিয়ে দুই boundary router-এ mutual redistribution করলাম, seed metric ও E1/E2 বুঝলাম, AD ও feedback-এর সমস্যা দেখে route tag ও route-map দিয়ে loop প্রতিরোধ করলাম এবং distance দিয়ে boundary-তে সঠিক পথ নিশ্চিত করলাম।

@outcomes
- Redistribution-এর metric ও AD-সংক্রান্ত নিয়ম ব্যাখ্যা করতে পারবেন
- Multi-point mutual redistribution নিরাপদে configure করতে পারবেন
- Route tag, route-map ও distance দিয়ে loop ও suboptimal routing ঠিক করতে পারবেন

@practice
1. Tag ছাড়া একই lab চালিয়ে `debug ip routing` দিয়ে flap দেখুন (lab-এ!)।
2. R4-এর শুধু 192.168.4.0/24 OSPF-এ পাঠান, 192.168.44.0 নয় (prefix-list + route-map)।
3. EIGRP-এর বদলে RIP দিয়ে করে metric-এর পার্থক্য দেখুন।

@seo
description: CCNP Lab 6 বাংলায়: OSPF EIGRP mutual redistribution, seed metric, E1 E2, administrative distance, route tag route-map দিয়ে routing loop প্রতিরোধ ও suboptimal routing – Cisco CLI।
keywords: route redistribution OSPF EIGRP, mutual redistribution, route tag route-map, redistribution loop, administrative distance, ENARSI redistribution lab, CCNP lab bangla
LAB,
];
