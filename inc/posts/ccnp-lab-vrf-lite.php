<?php
return [
    'title'   => 'CCNP Lab 8: VRF-Lite – একই Router-এ দুই Customer-এর আলাদা Routing Table, Overlapping IP ও Per-VRF OSPF',
    'cat'     => 'ccnp',
    'date'    => '2026-10-04',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-vrf-lite.svg',
    'summary' => 'Data center বা ISP-র মতো একই router-এ দুই customer (RED ও BLUE) যাদের IP address একই: vrf definition, interface-এ vrf forwarding, dot1Q subinterface দিয়ে দুই router-এর মধ্যে আলাদা VRF link, per-VRF static ও OSPF, এবং show/ping vrf দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
**VRF** (Virtual Routing and Forwarding) একটা physical router-কে কয়েকটা virtual router-এ ভাগ করে; প্রতিটার নিজস্ব routing table, interface ও routing process। MPLS ছাড়া শুধু VRF ব্যবহার = **VRF-Lite**। ENCOR outline-এ "Configure and verify VRF" সরাসরি আছে।

ব্যবহার | উদাহরণ
Multi-tenant | একই building-এ দুই company
নিরাপত্তা বিভাজন | Guest/IoT network-কে corporate থেকে সম্পূর্ণ আলাদা
Management VRF | device management traffic আলাদা table-এ
Overlapping IP | merger-এর পরে দুই company-ই 10.1.1.0/24 ব্যবহার করে

@scenario
একটা service provider-এর দুটো router (PE1, PE2) দুই শহরে। দুই customer RED ও BLUE, দুজনের site A-তে **10.1.1.0/24** আর site B-তে **10.2.2.0/24**, অর্থাৎ পুরোপুরি একই address। একই physical link (PE1–PE2) দিয়ে দুজনের traffic যাবে, কিন্তু কেউ অন্যকে দেখবে না।

@objectives
- VRF তৈরি (`vrf definition`)
- Interface-কে VRF-এ দেওয়া
- 802.1Q subinterface দিয়ে প্রতি VRF আলাদা link
- Per-VRF static route
- Per-VRF OSPF process
- VRF-aware ping, traceroute, show
- Global table থেকে পৃথকতা প্রমাণ

@requirements
- CML/GNS3-এ ২টা IOSv/CSR (PE) + ৪টা PC বা router (customer)
- CCNA Lab 5 (subinterface), Lab 7 (OSPF)

@topology
RED-A ও BLUE-A → PE1 (G0/1, G0/2)। PE1 G0/0 ↔ PE2 G0/0 (dot1Q trunk: .100 RED, .200 BLUE)। PE2 (G0/1, G0/2) → RED-B ও BLUE-B।

@table
Router | Interface | VRF | IP
PE1 | G0/1 | RED | 10.1.1.1/24 (RED-A gateway)
PE1 | G0/2 | BLUE | 10.1.1.1/24 (BLUE-A gateway)
PE1 | G0/0.100 | RED | 172.31.100.1/30
PE1 | G0/0.200 | BLUE | 172.31.100.1/30
PE2 | G0/0.100 | RED | 172.31.100.2/30
PE2 | G0/0.200 | BLUE | 172.31.100.2/30
PE2 | G0/1 | RED | 10.2.2.1/24
PE2 | G0/2 | BLUE | 10.2.2.1/24

@step VRF তৈরি
#purpose
দুটো আলাদা routing table।
#config
[[term title="PE1 and PE2 - VRFs"]]
PE1(config)# vrf definition RED
PE1(config-vrf)# description Customer RED
PE1(config-vrf)# address-family ipv4
PE1(config-vrf-af)# exit-address-family
PE1(config-vrf)# vrf definition BLUE
PE1(config-vrf)# description Customer BLUE
PE1(config-vrf)# address-family ipv4
PE1(config-vrf-af)# exit-address-family
[[/term]]
PE2-তে হুবহু একই।
#explain
- `vrf definition` নতুন multi-AF syntax (IPv4 ও IPv6 দুটোই); পুরনো `ip vrf RED` শুধু IPv4।
- VRF-Lite-এ route distinguisher (RD) লাগে না; MPLS L3VPN-এ লাগে।
#expected
`show vrf`-এ RED ও BLUE।

@step Customer interface VRF-এ
#purpose
Interface VRF-এ গেলে তার connected route ঐ VRF-এর table-এ যায়।
#config
[[term title="PE1 - customer-facing interfaces"]]
PE1(config)# interface g0/1
PE1(config-if)# vrf forwarding RED
PE1(config-if)# ip address 10.1.1.1 255.255.255.0
PE1(config-if)# no shutdown
PE1(config-if)# interface g0/2
PE1(config-if)# vrf forwarding BLUE
PE1(config-if)# ip address 10.1.1.1 255.255.255.0
PE1(config-if)# no shutdown
[[/term]]
#explain
- **একই IP (10.1.1.1/24) দুটো interface-এ** দেওয়া গেল, কারণ ভিন্ন VRF; global table-এ এটা "overlaps" error দিত।
- `vrf forwarding` দিলে interface-এর আগের IP মুছে যায়, তাই আগে VRF, পরে IP।
#expected
দুই interface up, একই IP।

@step PE1–PE2 link: VRF প্রতি একটা subinterface
#purpose
একটা physical cable-এ দুই VRF-এর আলাদা Layer 3 link।
#config
[[term title="PE1 - dot1Q subinterfaces"]]
PE1(config)# interface g0/0
PE1(config-if)# no shutdown
PE1(config-if)# interface g0/0.100
PE1(config-subif)# encapsulation dot1Q 100
PE1(config-subif)# vrf forwarding RED
PE1(config-subif)# ip address 172.31.100.1 255.255.255.252
PE1(config-subif)# interface g0/0.200
PE1(config-subif)# encapsulation dot1Q 200
PE1(config-subif)# vrf forwarding BLUE
PE1(config-subif)# ip address 172.31.100.1 255.255.255.252
[[/term]]
PE2-তে .2 দিয়ে একই, এবং G0/1 (RED) ও G0/2 (BLUE)-এ 10.2.2.1/24।
#explain
VLAN tag 100 ও 200 traffic আলাদা রাখে; প্রতিটা subinterface নিজের VRF-এ। মাঝে switch থাকলে ঐ port trunk হবে।
#expected
`ping vrf RED 172.31.100.2` সফল।

@step Per-VRF static route (BLUE)
#purpose
BLUE-এর জন্য সহজ static routing।
#config
[[term title="PE1 and PE2 - VRF static routes"]]
PE1(config)# ip route vrf BLUE 10.2.2.0 255.255.255.0 172.31.100.2
PE2(config)# ip route vrf BLUE 10.1.1.0 255.255.255.0 172.31.100.1
[[/term]]
#explain
`vrf BLUE` না লিখলে route global table-এ যায় এবং কাজ করে না।
#expected
`show ip route vrf BLUE static`-এ route।

@step Per-VRF OSPF (RED)
#purpose
RED customer dynamic routing চায়; প্রতিটা VRF-এর জন্য আলাদা OSPF process।
#config
[[term title="PE1 and PE2 - OSPF in VRF RED"]]
PE1(config)# router ospf 10 vrf RED
PE1(config-router)# router-id 1.1.1.10
PE1(config-router)# network 10.1.1.0 0.0.0.255 area 0
PE1(config-router)# network 172.31.100.0 0.0.0.3 area 0
PE1(config-router)# passive-interface g0/1
PE2(config)# router ospf 10 vrf RED
PE2(config-router)# router-id 2.2.2.10
PE2(config-router)# network 10.2.2.0 0.0.0.255 area 0
PE2(config-router)# network 172.31.100.0 0.0.0.3 area 0
PE2(config-router)# passive-interface g0/1
[[/term]]
#explain
- একই network statement (172.31.100.0) BLUE-এর subinterface-কেও মেলে, কিন্তু process RED VRF-এর, তাই শুধু RED interface-এ OSPF চলে।
- Router-ID প্রতিটা process-এ আলাদা দিন।
- MPLS PE হিসেবে কিছু IOS VRF OSPF-এর LSA-তে DN bit চেক করে; শুধু VRF-Lite-এ সমস্যা হলে `capability vrf-lite` দিন।
#expected
`show ip ospf vrf RED neighbor` (বা `show ip ospf 10 neighbor`) FULL।

@verify
[[term title="PE1 - verification"]]
PE1# show vrf
  Name                             Default RD            Protocols   Interfaces
  BLUE                             <not set>             ipv4        Gi0/2
                                                                     Gi0/0.200
  RED                              <not set>             ipv4        Gi0/1
                                                                     Gi0/0.100
PE1# show ip route vrf RED
Routing Table: RED
C        10.1.1.0/24 is directly connected, GigabitEthernet0/1
O        10.2.2.0/24 [110/2] via 172.31.100.2, 00:03:10, GigabitEthernet0/0.100
C        172.31.100.0/30 is directly connected, GigabitEthernet0/0.100
PE1# show ip route vrf BLUE
Routing Table: BLUE
C        10.1.1.0/24 is directly connected, GigabitEthernet0/2
S        10.2.2.0/24 [1/0] via 172.31.100.2
PE1# show ip route
Gateway of last resort is not set
PE1# ping vrf RED 10.2.2.1 source g0/1
!!!!!
PE1# ping 10.2.2.1
.....
[[/term]]
- RED-A থেকে RED-B, BLUE-A থেকে BLUE-B ping হয়।
- RED থেকে BLUE-এ কোনো পথ নেই, global table খালি।
- VRF ছাড়া `ping` ব্যর্থ = পৃথকতা প্রমাণ।

@trouble
Problem | Cause | Fix
`vrf forwarding`-এর পরে IP নেই | VRF দিলে IP মুছে যায় | IP আবার দিন
Ping কাজ করে না | `vrf` keyword ছাড়া ping/route | `ping vrf RED ...`, `ip route vrf ...`
OSPF neighbor নেই | process global-এ, VRF নয় | `router ospf 10 vrf RED`
Subinterface-এ traffic যায় না | encapsulation VLAN মেলে না | দুই দিকে একই dot1Q ID
Shared server-এ দুই VRF-কে যেতে দিতে হবে | VRF পৃথক | route leaking (static `global` বা BGP import/export)

@summary
দুটো VRF বানিয়ে একই IP দুই customer interface-এ দিলাম, dot1Q subinterface দিয়ে এক link-এ দুই VRF-এর আলাদা path, BLUE-তে static ও RED-তে per-VRF OSPF চালালাম এবং VRF-aware command দিয়ে সম্পূর্ণ পৃথকতা যাচাই করলাম।

@outcomes
- VRF-এর ধারণা ও ব্যবহার ব্যাখ্যা করতে পারবেন
- VRF-Lite configure করতে পারবেন (static ও OSPF)
- VRF-সংক্রান্ত সমস্যা `vrf` keyword-সহ command দিয়ে নির্ণয় করতে পারবেন

@practice
1. Management VRF বানিয়ে SSH শুধু সেই VRF থেকে (`ip ssh source-interface`, VTY `vrf-also`)।
2. একটা shared DNS server-এ দুই VRF-কে যেতে দিন static route leaking দিয়ে (overlap থাকলে NAT লাগবে কেন, ব্যাখ্যা করুন)।
3. IPv6 address-family যোগ করে RED-এ dual-stack।

@seo
description: CCNP Lab 8 বাংলায়: Cisco VRF-Lite configuration, vrf definition, vrf forwarding, overlapping IP address, dot1Q subinterface, per-VRF static route ও OSPF, show ip route vrf – CLI step-by-step।
keywords: VRF Lite Cisco, vrf definition, vrf forwarding, overlapping IP VRF, OSPF VRF, ENCOR VRF lab, CCNP lab bangla
LAB,
];
