<?php
return [
    'title'   => 'CCNP Lab 4: OSPFv3 Address Families – একটা Process-এ IPv4 ও IPv6 Routing, Multi-Area, Passive ও Summarization',
    'cat'     => 'ccnp',
    'date'    => '2026-09-30',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-ospfv3-address-families.svg',
    'summary' => 'Dual-stack network-এ আলাদা OSPFv2 ও OSPFv3 চালানোর বদলে একটা OSPFv3 process-এ IPv4 ও IPv6 address-family: interface-এ area, link-local transport, ABR-এ area range, passive interface, default route এবং show ospfv3 দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
IPv6-এর জন্য OSPF-এর version 3 (**OSPFv3**)। আধুনিক IOS-এ OSPFv3 **address family** (AF) সমর্থন করে: একই process-এ `ipv4 unicast` ও `ipv6 unicast` দুটো AF, তাই dual-stack network-এ একটাই routing protocol configuration।

বিষয় | OSPFv2 | OSPFv3
Address family | শুধু IPv4 | IPv6, এবং AF দিয়ে IPv4-ও
চালু করা | network statement বা interface | শুধু interface-এ
Neighbor address | interface IPv4 | link-local IPv6 (IPv4 AF-এও)
LSA | Type 1–7 | নতুন Type 8 (Link), Type 9 (Intra-area prefix)
Authentication | OSPF নিজে | IPsec (AH/ESP) বা নতুন auth trailer

@scenario
একটা company dual-stack-এ যাচ্ছে। R1 (HQ, area 0), R2 (ABR), R3 (branch, area 1)। IPv4 ও IPv6 দুটোই OSPF দিয়ে শেখা হবে, এক configuration-এ। Branch-এর prefix ABR-এ summarize হবে, LAN interface-এ hello যাবে না, R1 default route দেবে।

@objectives
- Dual-stack address
- `router ospfv3` ও দুই address-family
- Interface-এ `ospfv3 1 ipv4/ipv6 area`
- Link-local transport বোঝা
- AF-এ passive-interface ও default-information originate
- ABR-এ IPv4 ও IPv6 area range
- `show ospfv3` command

@requirements
- CML/GNS3-এ ৩টা IOSv/CSR1000v (Packet Tracer-এ AF সমর্থন সীমিত)
- CCNA Lab 11 (IPv6), CCNP Lab 1 (multi-area OSPF)

@topology
LAN1 — R1 G0/1 — G0/1 R2 G0/2 — G0/2 R3 — LAN3।

@table
Router | Interface | IPv4 | IPv6 | Area
R1 | G0/0 (LAN1) | 10.1.1.1/24 | 2001:db8:1::1/64 | 0
R1 | G0/1 | 10.0.12.1/30 | 2001:db8:12::1/64 | 0
R2 | G0/1 | 10.0.12.2/30 | 2001:db8:12::2/64 | 0
R2 | G0/2 | 10.0.23.1/30 | 2001:db8:23::1/64 | 1
R3 | G0/2 | 10.0.23.2/30 | 2001:db8:23::2/64 | 1
R3 | G0/0 (LAN3) | 10.3.3.1/24 | 2001:db8:3::1/64 | 1
R3 | Lo1 | 10.3.4.1/24 | 2001:db8:3:4::1/64 | 1

@step Dual-stack address ও IPv6 routing
#purpose
প্রতিটা interface-এ IPv4 ও IPv6 দুটোই।
#config
[[term title="R1 - dual stack"]]
R1(config)# ipv6 unicast-routing
R1(config)# interface g0/0
R1(config-if)# ip address 10.1.1.1 255.255.255.0
R1(config-if)# ipv6 address 2001:db8:1::1/64
R1(config-if)# no shutdown
R1(config-if)# interface g0/1
R1(config-if)# ip address 10.0.12.1 255.255.255.252
R1(config-if)# ipv6 address 2001:db8:12::1/64
R1(config-if)# no shutdown
[[/term]]
R2 ও R3-এ table অনুযায়ী (R3-এ loopback 1 সহ)।
#explain
OSPFv3 IPv4 AF-এও neighbor link-local IPv6 দিয়ে কথা বলে, তাই **প্রতিটা OSPF interface-এ IPv6 চালু থাকতে হবে** (`ipv6 address` বা অন্তত `ipv6 enable`)।
#expected
সব link-এ IPv4 ও IPv6 ping।

@step OSPFv3 process ও address families
#purpose
একটা process, দুটো AF।
#config
[[term title="R1 - OSPFv3 process"]]
R1(config)# router ospfv3 1
R1(config-router)# router-id 1.1.1.1
R1(config-router)# address-family ipv4 unicast
R1(config-router-af)# passive-interface g0/0
R1(config-router-af)# exit-address-family
R1(config-router)# address-family ipv6 unicast
R1(config-router-af)# passive-interface g0/0
R1(config-router-af)# exit-address-family
[[/term]]
R2 (2.2.2.2) ও R3 (3.3.3.3)-এ একই, R3-এ passive g0/0 ও lo1।
#explain
- Router-ID ৩২-bit (IPv4-এর মতো দেখতে); router-এ কোনো IPv4 না থাকলে হাতে দিতেই হবে।
- Passive interface প্রতিটা AF-এ আলাদা।
#expected
Process তৈরি, এখনো কোনো interface নেই।

@step Interface-এ দুই AF চালু
#purpose
OSPFv3-এ network statement নেই; interface-এ area বলে দিতে হয়।
#config
[[term title="R1, R2, R3 - interface AF"]]
R1(config)# interface range g0/0 - 1
R1(config-if-range)# ospfv3 1 ipv4 area 0
R1(config-if-range)# ospfv3 1 ipv6 area 0
R2(config)# interface g0/1
R2(config-if)# ospfv3 1 ipv4 area 0
R2(config-if)# ospfv3 1 ipv6 area 0
R2(config-if)# interface g0/2
R2(config-if)# ospfv3 1 ipv4 area 1
R2(config-if)# ospfv3 1 ipv6 area 1
R3(config)# interface range g0/0 , g0/2 , lo1
R3(config-if-range)# ospfv3 1 ipv4 area 1
R3(config-if-range)# ospfv3 1 ipv6 area 1
R3(config-if-range)# exit
R3(config)# interface lo1
R3(config-if)# ospfv3 network point-to-point
[[/term]]
#explain
- R2-এর দুই interface ভিন্ন area-তে → R2 ABR, দুই AF-এর জন্যই।
- Loopback-এর আসল /24 ও /64 advertise করতে network type point-to-point (CCNP Lab 1-এর মতো)।
#expected
প্রতিটা AF-এ আলাদা adjacency তৈরি।

@step Neighbor ও route যাচাই
#purpose
দুই AF-এর neighbor ও route আলাদাভাবে দেখা।
#config
[[term title="R2 - neighbors"]]
R2# show ospfv3 neighbor
          OSPFv3 1 address-family ipv4 (router-id 2.2.2.2)
Neighbor ID     Pri   State           Dead Time   Interface ID    Interface
1.1.1.1           1   FULL/DR         00:00:36    3               GigabitEthernet0/1
3.3.3.3           1   FULL/BDR        00:00:35    4               GigabitEthernet0/2
          OSPFv3 1 address-family ipv6 (router-id 2.2.2.2)
Neighbor ID     Pri   State           Dead Time   Interface ID    Interface
1.1.1.1           1   FULL/DR         00:00:38    3               GigabitEthernet0/1
3.3.3.3           1   FULL/BDR        00:00:31    4               GigabitEthernet0/2
[[/term]]
[[term title="R1 - routes from both families"]]
R1# show ip route ospfv3
O IA     10.0.23.0/30 [110/2] via 10.0.12.2, GigabitEthernet0/1
O IA     10.3.3.0/24 [110/3] via 10.0.12.2, GigabitEthernet0/1
O IA     10.3.4.0/24 [110/3] via 10.0.12.2, GigabitEthernet0/1
R1# show ipv6 route ospf
OI  2001:DB8:3::/64 [110/3]
     via FE80::2, GigabitEthernet0/1
OI  2001:DB8:3:4::/64 [110/3]
     via FE80::2, GigabitEthernet0/1
OI  2001:DB8:23::/64 [110/2]
     via FE80::2, GigabitEthernet0/1
[[/term]]
#explain
- IPv6 route-এর next hop link-local (FE80::2), IPv4 route-এর next hop IPv4 (10.0.12.2)।
- O IA / OI = inter-area (ABR-এর type 3 / inter-area-prefix LSA)।
#expected
দুই AF-এর সব remote network।

@step ABR-এ summarization
#purpose
Area 1-এর দুটো LAN দুই AF-এই একটা summary হিসেবে area 0-তে।
#config
[[term title="R2 - area range per AF"]]
R2(config)# router ospfv3 1
R2(config-router)# address-family ipv4 unicast
R2(config-router-af)# area 1 range 10.3.0.0 255.255.248.0
R2(config-router-af)# exit-address-family
R2(config-router)# address-family ipv6 unicast
R2(config-router-af)# area 1 range 2001:db8:3::/48
R2(config-router-af)# exit-address-family
R1# show ipv6 route ospf | include 2001:DB8:3
OI  2001:DB8:3::/48 [110/3]
[[/term]]
#explain
- 10.3.3.0/24 ও 10.3.4.0/24 দুটোই 10.3.0.0/21-এর ভেতরে (10.3.0.0–10.3.7.255)।
- 2001:db8:3::/64 ও 2001:db8:3:4::/64 দুটোই 2001:db8:3::/48-এর ভেতরে।
- link subnet 10.0.23.0/30 summary-র বাইরে, আলাদা থাকে।
#expected
R1-এ একটা IPv4 /21 ও একটা IPv6 /48।

@step R1 থেকে default route
#purpose
R1 internet edge; দুই AF-এ default route দেবে।
#config
[[term title="R1 - default route origination"]]
R1(config)# ip route 0.0.0.0 0.0.0.0 null0
R1(config)# ipv6 route ::/0 null0
R1(config)# router ospfv3 1
R1(config-router)# address-family ipv4 unicast
R1(config-router-af)# default-information originate
R1(config-router-af)# exit-address-family
R1(config-router)# address-family ipv6 unicast
R1(config-router-af)# default-information originate
R1(config-router-af)# end
R3# show ipv6 route ::/0
OE2 ::/0 [110/1], tag 1
     via FE80::1, GigabitEthernet0/2
[[/term]]
#explain
Lab-এ Null0-তে default route বানিয়ে originate করলাম (বাস্তবে ISP-র দিকে)। `always` keyword দিলে নিজের default না থাকলেও পাঠায় (সাবধানে)।
#expected
R3-এ দুই AF-এর default route।

@verify
[[term title="Verification"]]
R2# show ospfv3 ipv4 interface brief
Interface    PID   Area            AF         Cost  State Nbrs F/C
Gi0/1        1     0               ipv4       1     BDR   1/1
Gi0/2        1     1               ipv4       1     DR    1/1
R2# show ospfv3 ipv6 database inter-area prefix
R3# ping 10.1.1.1 source g0/0
!!!!!
R3# ping 2001:db8:1::1 source g0/0
!!!!!
[[/term]]

@trouble
Problem | Cause | Fix
IPv4 AF-এ neighbor হয় না | interface-এ IPv6 চালু নেই | `ipv6 enable` বা IPv6 address
"OSPFv3: Router-ID not configured" | router-এ IPv4 নেই | `router-id` হাতে দিন
IPv6 route-এর next hop global নয় | স্বাভাবিক, link-local ব্যবহার হয় | চিন্তার কিছু নেই
Summary কাজ করে না | ভুল AF-এ area range দেওয়া | প্রতিটা AF-এ আলাদা range
Loopback /32 বা /128 হিসেবে আসে | network type loopback | `ospfv3 network point-to-point`

@summary
Dual-stack address দিয়ে একটা OSPFv3 process-এ IPv4 ও IPv6 address-family চালালাম, interface-এ area বসালাম, link-local-ভিত্তিক adjacency দেখলাম, ABR-এ দুই AF-এর summary, passive interface ও default route originate করলাম।

@outcomes
- OSPFv2 ও OSPFv3-এর পার্থক্য বলতে পারবেন
- OSPFv3 address family দিয়ে dual-stack routing configure করতে পারবেন
- প্রতিটা AF-এর জন্য আলাদা summary ও default route দিতে পারবেন

@practice
1. Area 1-কে দুই AF-এ totally stubby বানান।
2. OSPFv3 authentication: interface-এ `ospfv3 authentication ipsec spi 256 sha1 <40-hex-key>`।
3. Classic `ipv6 router ospf 1` ব্যবহার করে শুধু IPv6-এর জন্য একই lab করে পার্থক্য লিখুন।

@seo
description: CCNP Lab 4 বাংলায়: OSPFv3 address families IPv4 ও IPv6 একসাথে, router ospfv3, interface area, link-local neighbor, area range summarization, default-information originate – Cisco CLI।
keywords: OSPFv3 address family, OSPFv3 IPv4 IPv6, dual stack OSPF, router ospfv3 Cisco, OSPFv3 summarization, ENCOR OSPF lab, CCNP lab bangla
LAB,
];
