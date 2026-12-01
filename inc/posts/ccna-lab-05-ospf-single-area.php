<?php
return [
    'title'   => 'CCNA Lab 5: Single-Area OSPFv2 Configuration – তিন Router-এ Dynamic Routing',
    'cat'     => 'ccna',
    'date'    => '2026-09-13',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-05-ospf-single-area.svg',
    'summary' => 'তিনটা router-এ OSPF চালু করে সব network নিজে থেকে শেখানো, router ID সেট করা, LAN-কে passive interface করা এবং neighbor table ও OSPF route পড়া।',
    'lab'     => <<<'LAB'
@overview
**OSPF (Open Shortest Path First)** একটা dynamic routing protocol। Router-গুলো নিজেরাই একে অপরকে নিজেদের network জানায়, এবং কোনো link নষ্ট হলে কয়েক সেকেন্ডে নতুন পথ বের করে। Static route হাজারটা লেখার বদলে OSPF সব কাজ নিজে করে। CCNA exam-এ single-area OSPF গুরুত্বপূর্ণ topic।

@scenario
একটা company-র তিনটা branch, প্রতিটায় একটা router (**R1**, **R2**, **R3**) এবং সবগুলো একে অপরের সাথে যুক্ত (triangle)। Branch বাড়তে থাকায় static route হাতে লেখা সম্ভব নয়। IT team চায় router-গুলো নিজেরাই route শিখুক এবং একটা link নষ্ট হলে traffic নিজে থেকে অন্য পথে যাক।

@objectives
- OSPF process চালু করে router ID সেট করা
- `network` command ও wildcard mask দিয়ে interface OSPF-এ যোগ করা
- Interface-level OSPF configuration (`ip ospf 1 area 0`) শেখা
- LAN interface-কে passive করা
- Neighbor ও OSPF route verify করা
- Reference bandwidth ঠিক করে cost বাস্তবসম্মত করা

@requirements
- Cisco Packet Tracer বা ৩টা Cisco router
- ৩টা PC (প্রতিটা LAN-এ একটা)
- Static routing (Lab 4) ও wildcard mask-এর ধারণা

@topology
তিনটা router triangle আকারে যুক্ত; প্রতিটা router-এর নিজস্ব LAN আছে। সব interface OSPF **Area 0**-তে।

@table
Router | Router ID | LAN | Links
R1 | 1.1.1.1 | 192.168.1.0/24 (G0/0) | 10.0.12.0/30 (G0/1), 10.0.13.0/30 (G0/2)
R2 | 2.2.2.2 | 192.168.2.0/24 (G0/0) | 10.0.12.0/30 (G0/1), 10.0.23.0/30 (G0/2)
R3 | 3.3.3.3 | 192.168.3.0/24 (G0/0) | 10.0.13.0/30 (G0/1), 10.0.23.0/30 (G0/2)

@step সব interface-এ IP দেওয়া
#purpose
OSPF শুধু configured ও up interface-এই কাজ করে।
#config
Table অনুযায়ী প্রতিটা router-এর LAN ও link interface-এ IP দিয়ে `no shutdown` দিন (Lab 4-এর মতো)।
#explain
Link-গুলো /30 subnet; প্রতিটা LAN /24।
#expected
প্রতিটা router-এ `show ip interface brief`-এ ৩টা interface up/up।

@step R1-এ OSPF চালু করা (network command পদ্ধতি)
#purpose
OSPF process চালু করে কোন কোন network OSPF-এ থাকবে তা বলে দিতে হয়। Router ID হাতে দিলে troubleshooting সহজ হয়।
#config
[[term title="R1 - OSPF process 1"]]
R1(config)# router ospf 1
R1(config-router)# router-id 1.1.1.1
R1(config-router)# network 192.168.1.0 0.0.0.255 area 0
R1(config-router)# network 10.0.12.0 0.0.0.3 area 0
R1(config-router)# network 10.0.13.0 0.0.0.3 area 0
R1(config-router)# passive-interface g0/0
R1(config-router)# end
[[/term]]
#explain
- `router ospf 1` → OSPF process ID 1 (শুধু এই router-এর ভেতরে অর্থপূর্ণ, neighbor-এর সাথে মিল না হলেও চলে)।
- `router-id 1.1.1.1` → router-এর পরিচয়; না দিলে সবচেয়ে বড় IP নেয়, যা পরে বদলে যেতে পারে।
- `network ... 0.0.0.3 area 0` → wildcard mask subnet mask-এর উল্টো: /30 = `0.0.0.3`, /24 = `0.0.0.255`।
- `passive-interface g0/0` → LAN network advertise হবে, কিন্তু PC-র দিকে OSPF hello যাবে না (নিরাপদ ও পরিষ্কার)।
#expected
এখনো neighbor নেই, কারণ অন্য router-এ OSPF চালু হয়নি।

@step R2-এ OSPF চালু করা (interface পদ্ধতি)
#purpose
একই কাজ interface-এ সরাসরি করা যায়; এতে কোন interface OSPF-এ আছে তা পরিষ্কার দেখা যায়। দুই পদ্ধতিই exam-এ আসে।
#config
[[term title="R2 - OSPF on interfaces"]]
R2(config)# router ospf 1
R2(config-router)# router-id 2.2.2.2
R2(config-router)# passive-interface g0/0
R2(config-router)# exit
R2(config)# interface g0/0
R2(config-if)# ip ospf 1 area 0
R2(config-if)# interface g0/1
R2(config-if)# ip ospf 1 area 0
R2(config-if)# interface g0/2
R2(config-if)# ip ospf 1 area 0
R2(config-if)# end
%OSPF-5-ADJCHG: Process 1, Nbr 1.1.1.1 on GigabitEthernet0/1 from LOADING to FULL, Loading Done
[[/term]]
#explain
`ip ospf 1 area 0` → এই interface সরাসরি OSPF process 1, area 0-তে যোগ হলো।
#expected
R1-এর সাথে neighbor "FULL" হওয়ার log message আসবে।

@step R3-এ OSPF চালু করা
#purpose
তৃতীয় router যোগ হলে triangle সম্পূর্ণ হবে এবং প্রতিটা router দুটো পথ পাবে।
#config
[[term title="R3 - OSPF"]]
R3(config)# router ospf 1
R3(config-router)# router-id 3.3.3.3
R3(config-router)# network 192.168.3.0 0.0.0.255 area 0
R3(config-router)# network 10.0.13.0 0.0.0.3 area 0
R3(config-router)# network 10.0.23.0 0.0.0.3 area 0
R3(config-router)# passive-interface g0/0
R3(config-router)# end
%OSPF-5-ADJCHG: Process 1, Nbr 1.1.1.1 on GigabitEthernet0/1 from LOADING to FULL, Loading Done
%OSPF-5-ADJCHG: Process 1, Nbr 2.2.2.2 on GigabitEthernet0/2 from LOADING to FULL, Loading Done
[[/term]]
#explain
R3 দুই neighbor-এর সাথেই adjacency তৈরি করেছে।
#expected
দুটো "FULL" message।

@step Reference bandwidth ঠিক করা
#purpose
Default-এ OSPF 100 Mbps বা তার বেশি সব link-কে cost 1 ধরে, তাই 1 Gbps আর 10 Gbps একই মনে হয়। Reference bandwidth বাড়ালে দ্রুত link বেশি পছন্দ হবে।
#config
[[term title="সব router-এ"]]
R1(config)# router ospf 1
R1(config-router)# auto-cost reference-bandwidth 10000
% OSPF: Reference bandwidth is changed.
        Please ensure reference bandwidth is consistent across all routers.
[[/term]]
#explain
Cost = reference bandwidth ÷ interface bandwidth। 10000 Mbps দিলে 1 Gbps = cost 10, 10 Gbps = cost 1। সব router-এ একই মান দিতে হবে।
#expected
`show ip ospf interface brief`-এ Gigabit link-এর cost 10 দেখাবে।

@verify
**১. Neighbor table:** সব neighbor **FULL** হতে হবে।
[[term title="R1 - neighbors"]]
R1# show ip ospf neighbor
Neighbor ID     Pri   State           Dead Time   Address         Interface
2.2.2.2           1   FULL/DR         00:00:35    10.0.12.2       GigabitEthernet0/1
3.3.3.3           1   FULL/DR         00:00:33    10.0.13.2       GigabitEthernet0/2
[[/term]]
**২. OSPF route:** `O` চিহ্নের route-গুলো OSPF শিখেছে।
[[term title="R1 - OSPF routes"]]
R1# show ip route ospf
O        10.0.23.0/30 [110/2] via 10.0.13.2, 00:02:41, GigabitEthernet0/2
                      [110/2] via 10.0.12.2, 00:02:41, GigabitEthernet0/1
O     192.168.2.0/24 [110/2] via 10.0.12.2, 00:02:41, GigabitEthernet0/1
O     192.168.3.0/24 [110/2] via 10.0.13.2, 00:02:41, GigabitEthernet0/2
[[/term]]
`[110/2]` মানে AD 110 (OSPF) এবং cost 2। 10.0.23.0-এর দুটো সমান পথ আছে, তাই R1 load-balance করছে।

**৩. Failover test:** R1-এ `interface g0/1` → `shutdown` দিন। কয়েক সেকেন্ডে 192.168.2.0 route R3 (10.0.13.2) দিয়ে আসবে।

**Lab সফল যদি:** তিন LAN-এর সব PC একে অপরকে ping করতে পারে এবং একটা link বন্ধ করলেও connectivity থাকে।

@trouble
Problem | Possible Cause | Solution
Neighbor আসে না | Area number বা subnet mask মেলে না | দুই পাশে একই area ও subnet দিন
Neighbor INIT/2-WAY-এ আটকে | Hello/dead timer মেলে না | `show ip ospf interface` দিয়ে timer মিলিয়ে নিন
Neighbor নেই, সব ঠিক মনে হয় | Link interface ভুল করে passive | `no passive-interface g0/1`
Router ID duplicate log | দুই router-এর একই router-id | আলাদা router-id দিয়ে `clear ip ospf process`
LAN route নেই | LAN network OSPF-এ যোগ হয়নি | `network` বা `ip ospf 1 area 0` দিন

@summary
আমরা তিন router-এ OSPF process চালু করে router ID দিয়েছি, দুই পদ্ধতিতে (network command ও interface command) interface যোগ করেছি, LAN-কে passive করেছি এবং reference bandwidth ঠিক করেছি। Neighbor table ও routing table দিয়ে verify করেছি, এবং একটা link বন্ধ করে OSPF-এর automatic failover দেখেছি।

@outcomes
- Single-area OSPFv2 configure করতে পারবেন
- Wildcard mask হিসাব করতে পারবেন
- Router ID, passive interface ও cost-এর ভূমিকা বুঝবেন
- `show ip ospf neighbor` ও `show ip route ospf` পড়ে সমস্যা খুঁজে বের করতে পারবেন

@practice
- প্রতিটা router-এ একটা loopback যোগ করে OSPF-এ advertise করুন।
- R1–R2 link-এর cost 100 করে (`ip ospf cost 100`) traffic-এর পথ বদলান।
- R3-এ default route দিয়ে `default-information originate` ব্যবহার করে বাকি router-কে default route শেখান।

@seo
description: Cisco single-area OSPFv2 configuration বাংলায় step-by-step: router ID, wildcard mask, passive interface, reference bandwidth ও neighbor verification। CCNA OSPF lab।
keywords: OSPF configuration, CCNA OSPF lab, single area OSPF, wildcard mask, passive interface, OSPF বাংলা
LAB,
];
