<?php
return [
    'title'   => 'CCNP Lab 1: Multi-Area OSPF, Route Summarization ও Totally Stubby Area',
    'cat'     => 'ccnp',
    'date'    => '2026-09-25',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-09-ospf-multi-area.svg',
    'summary' => 'তিনটা OSPF area design করা, ABR-এ চারটা network-কে একটা summary route বানানো এবং branch area-কে totally stubby করে শুধু একটা default route দেওয়া।',
    'lab'     => <<<'LAB'
@overview
বড় OSPF network-কে কয়েকটা **area**-তে ভাগ করা হয়, যাতে এক branch-এর পরিবর্তনে পুরো company-র router recalculate না করে। Area-র সীমানার router হলো **ABR (Area Border Router)**। এই lab-এ ABR-এ **summarization** আর branch-এ **totally stubby area** configure করব, যা CCNP ENCOR exam ও বড় enterprise-এ গুরুত্বপূর্ণ।

@scenario
একটা company-র head office (Area 0) দুটো region-এর সাথে যুক্ত। Area 1-এ R1-এর চারটা network (172.16.0.0–172.16.3.0/24) আছে, যেগুলো মাঝে মাঝে up/down হয়। Area 2-তে একটা ছোট branch router (R4) আছে যার memory কম এবং internet-এ যাওয়ার একটাই পথ। লক্ষ্য:

- Area 1-এর চারটা route বাকি network-এ একটা summary route হিসেবে যাবে।
- R4-এর routing table যত সম্ভব ছোট থাকবে।

@objectives
- Multi-area OSPF design ও ABR-এর ভূমিকা বোঝা
- Loopback-কে /24 হিসেবে advertise করা (network type point-to-point)
- ABR-এ `area range` দিয়ে summarization
- Totally stubby area configure করা
- O, O IA ও default route পড়া

@requirements
- Cisco Packet Tracer / CML / GNS3 বা ৪টা Cisco router
- Single-area OSPF (CCNA Lab 7)-এর পূর্ণ ধারণা
- Subnetting ও summarization হিসাব

@topology
R1 (Area 1) — R2 (ABR, Area 1 ও 0) — R3 (ABR, Area 0 ও 2) — R4 (Area 2, branch)।

@table
Router | Role | Areas | Router ID | Links
R1 | Internal router | 1 | 1.1.1.1 | G0/0 10.0.12.1/30, Lo0–Lo3 172.16.0–3.1/24
R2 | ABR | 1, 0 | 2.2.2.2 | 10.0.12.2/30 (Area 1), 10.0.23.1/30 (Area 0)
R3 | ABR | 0, 2 | 3.3.3.3 | 10.0.23.2/30 (Area 0), 10.0.34.1/30 (Area 2)
R4 | Branch router | 2 | 4.4.4.4 | 10.0.34.2/30, LAN 192.168.4.1/24

@step R1-এ Area 1 ও loopback network তৈরি করা
#purpose
Loopback দিয়ে চারটা LAN simulate করব। Default-এ OSPF loopback-কে /32 host route হিসেবে advertise করে; বাস্তব /24 দেখাতে network type point-to-point দিতে হয়।
#config
[[term title="R1 - area 1"]]
R1(config)# router ospf 1
R1(config-router)# router-id 1.1.1.1
R1(config-router)# exit
R1(config)# interface loopback 0
R1(config-if)# ip address 172.16.0.1 255.255.255.0
R1(config-if)# ip ospf network point-to-point
R1(config-if)# ip ospf 1 area 1
R1(config-if)# interface loopback 1
R1(config-if)# ip address 172.16.1.1 255.255.255.0
R1(config-if)# ip ospf network point-to-point
R1(config-if)# ip ospf 1 area 1
R1(config-if)# interface g0/0
R1(config-if)# ip address 10.0.12.1 255.255.255.252
R1(config-if)# ip ospf 1 area 1
[[/term]]
Loopback 2 (172.16.2.1/24) আর Loopback 3 (172.16.3.1/24)-এ একই ভাবে করুন।
#explain
- `ip ospf network point-to-point` → loopback-এর আসল subnet mask advertise হবে।
- `ip ospf 1 area 1` → interface Area 1-এ।
#expected
R1-এর সব interface Area 1-এ; neighbor R2 এলে FULL হবে।

@step R2 (ABR)-এ summary route তৈরি করা
#purpose
172.16.0.0/24 থেকে 172.16.3.0/24 = চারটা network = একটা **172.16.0.0/22**। Summary দিলে এই চারটার কোনোটা flap করলেও Area 0-র router-গুলো জানবে না, ফলে CPU ও bandwidth বাঁচে।
#config
[[term title="R2 - ABR and summary"]]
R2(config)# router ospf 1
R2(config-router)# router-id 2.2.2.2
R2(config-router)# network 10.0.12.0 0.0.0.3 area 1
R2(config-router)# network 10.0.23.0 0.0.0.3 area 0
R2(config-router)# area 1 range 172.16.0.0 255.255.252.0
R2(config-router)# end
[[/term]]
#explain
- R2-এর এক interface Area 1-এ, অন্যটা Area 0-তে, তাই R2 হলো ABR।
- `area 1 range ...` → Area 1-এর route Area 0-তে পাঠানোর সময় summary করে। Summarization শুধু ABR (বা ASBR)-এ হয়।
#expected
R3-এর routing table-এ চারটার বদলে একটা 172.16.0.0/22 route আসবে।

@step R3 ও R4-এ totally stubby area তৈরি করা
#purpose
R4-এর বাইরে যাওয়ার একটাই পথ (R3), তাই পুরো company-র route জানার দরকার নেই। **Totally stubby** area-তে ABR শুধু একটা default route পাঠায়।
#config
[[term title="R3 - ABR for area 2"]]
R3(config)# router ospf 1
R3(config-router)# router-id 3.3.3.3
R3(config-router)# network 10.0.23.0 0.0.0.3 area 0
R3(config-router)# network 10.0.34.0 0.0.0.3 area 2
R3(config-router)# area 2 stub no-summary
R3(config-router)# end
[[/term]]
[[term title="R4 - branch router"]]
R4(config)# router ospf 1
R4(config-router)# router-id 4.4.4.4
R4(config-router)# network 10.0.34.0 0.0.0.3 area 2
R4(config-router)# network 192.168.4.0 0.0.0.255 area 2
R4(config-router)# passive-interface g0/1
R4(config-router)# area 2 stub
R4(config-router)# end
[[/term]]
#explain
- `area 2 stub` → area-র **সব router-এ** দিতে হবে; hello packet-এ stub flag মিলতে হয়।
- `no-summary` → শুধু ABR (R3)-এ; inter-area route-ও বন্ধ করে, শুধু default route যায়। এটাই **totally** stubby।
#expected
R3–R4 neighbor FULL হবে।

@verify
**১. R3-এ summary route:**
[[term title="R3 - inter-area routes"]]
R3# show ip route ospf
O IA     10.0.12.0/30 [110/2] via 10.0.23.1, 00:03:12, GigabitEthernet0/0
O IA     172.16.0.0 [110/3] via 10.0.23.1, 00:03:12, GigabitEthernet0/0
O     192.168.4.0/24 [110/2] via 10.0.34.2, 00:01:40, GigabitEthernet0/1
[[/term]]
`O IA` = inter-area route। চারটার বদলে একটা 172.16.0.0/22।

**২. R4-এ শুধু default route:**
[[term title="R4 - only a default route"]]
R4# show ip route ospf
Gateway of last resort is 10.0.34.1 to network 0.0.0.0

O*IA  0.0.0.0/0 [110/2] via 10.0.34.1, 00:01:02, GigabitEthernet0/0
R4# show ip ospf | include Area|stub
    Area 2
        It is a stub area
[[/term]]
**৩. Reachability:** R4-এর LAN থেকে 172.16.1.1 ping করুন, সফল হবে (default route দিয়ে)।

**Lab সফল যদি:** R3-এ একটা /22 summary, R4-এ শুধু একটা OSPF default route এবং সব network-এ ping সফল।

@trouble
Problem | Possible Cause | Solution
R3–R4 neighbor আসে না | Stub flag শুধু এক পাশে | দুই router-এই `area 2 stub`
Summary দেখা যায় না | `area range` ABR ছাড়া অন্য router-এ | R2 (ABR)-এ দিন
R4-এ সব route দেখায় | `no-summary` দেওয়া হয়নি | R3-এ `area 2 stub no-summary`
Loopback /32 হিসেবে দেখায় | Network type loopback | `ip ospf network point-to-point`
Area 1 isolated | Area 0-র সাথে যুক্ত নয় | প্রতিটা area-কে Area 0-তে যুক্ত রাখুন

@summary
আমরা তিনটা OSPF area তৈরি করেছি, R2-কে ABR হিসেবে ব্যবহার করে Area 1-এর চারটা network একটা /22-এ summarize করেছি, এবং Area 2-কে totally stubby বানিয়ে R4-এর routing table একটা default route-এ নামিয়ে এনেছি।

@outcomes
- Multi-area OSPF design ও LSA ধারণা প্রয়োগ করতে পারবেন
- ABR-এ inter-area summarization করতে পারবেন
- Stub, totally stubby area configure করতে পারবেন
- O, O IA, O*IA route-এর অর্থ বুঝবেন

@practice
- Area 2-কে NSSA বানিয়ে R4-এ একটা static route redistribute করুন।
- Area 1-এর summary-তে `not-advertise` দিয়ে route লুকিয়ে দেখুন।
- OSPF MD5 বা SHA authentication যোগ করুন Area 0-তে।

@seo
description: Multi-area OSPF, ABR route summarization ও totally stubby area configuration বাংলায় step-by-step। CCNP ENCOR OSPF lab।
keywords: multi-area OSPF, OSPF summarization, totally stubby area, ABR, CCNP ENCOR lab, OSPF বাংলা
LAB,
];
