<?php
return [
    'title'   => 'CCNP Lab 7: IP SLA, Object Tracking ও Policy-Based Routing – Dual ISP Failover, HSRP Tracking ও VLAN-ভিত্তিক Path',
    'cat'     => 'ccnp',
    'date'    => '2026-10-03',
    'level'   => 'Advanced',
    'time'    => '65 min lab',
    'image'   => '/images/blog/ccnp-lab-ip-sla-tracking-pbr.svg',
    'summary' => 'ISP-র gateway চালু থাকলেও internet বন্ধ হলে ধরতে IP SLA ping, track object দিয়ে default route সরানো, দুই ISP-তে route-map NAT, HSRP priority tracking, এবং PBR দিয়ে VLAN 20-কে ISP-2-তে পাঠানো (verify-availability সহ)।',
    'lab'     => <<<'LAB'
@overview
Floating static route (CCNA Lab 6) শুধু interface down হলে কাজ করে। বাস্তবে ISP-র modem/router চালু থাকে কিন্তু upstream বন্ধ, interface up থাকে, traffic কালো গর্তে পড়ে। সমাধান:

Feature | কাজ
IP SLA | নিয়মিত probe পাঠায় (ICMP, TCP, HTTP, jitter…) এবং ফল মাপে
Track object | SLA-র ফল (বা interface/route অবস্থা) থেকে Up/Down অবস্থা
Static route `track` | track Down হলে route table থেকে সরে যায়
HSRP `track` | track Down হলে priority কমিয়ে standby-কে active করে
PBR (route-map) | destination নয়, source/অন্য শর্তে next hop বেছে নেয়

@scenario
R1 office-এর edge router। G0/1 → ISP-1 (primary), G0/2 → ISP-2 (backup)। LAN-এ VLAN 10 (Staff) ও VLAN 20 (CCTV/backup upload)। চাহিদা:

- সব traffic ISP-1 দিয়ে; ISP-1-এর **internet** বন্ধ হলে (শুধু link নয়) ISP-2।
- VLAN 20-এর traffic সবসময় ISP-2 দিয়ে, যাতে ISP-1-এর bandwidth বাঁচে; ISP-2 বন্ধ হলে স্বাভাবিক routing।
- LAN-এ R2 HSRP standby (CCNA Lab 13); R1-এর ISP-1 নষ্ট হলে R2 active হবে।

@objectives
- IP SLA ICMP echo ও schedule
- Track object, delay
- Tracked default route ও floating backup
- Probe host route দিয়ে false recovery রোধ
- দুই ISP-তে route-map NAT
- HSRP track decrement
- PBR ও `set ip next-hop verify-availability`
- Verification ও debug

@requirements
- CML/GNS3-এ R1 + দুটো ISP router (8.8.8.8 ও 1.1.1.1 loopback দিয়ে "internet") + switch/PC
- CCNA Lab 6, 8, 13

@topology
LAN (G0/0.10, G0/0.20) — R1 — G0/1 ISP-1 (100.64.1.1) / G0/2 ISP-2 (100.64.2.1)।

@table
Item | Value
ISP-1 link | R1 G0/1 100.64.1.2/30, gw 100.64.1.1
ISP-2 link | R1 G0/2 100.64.2.2/30, gw 100.64.2.1
VLAN 10 | G0/0.10 192.168.10.2/24, HSRP VIP .1
VLAN 20 | G0/0.20 192.168.20.2/24, HSRP VIP .1
SLA 1 / track 1 | ping 8.8.8.8 via ISP-1 every 5s
SLA 2 / track 2 | ping 1.1.1.1 via ISP-2 every 5s

@step IP SLA probe
#purpose
ISP-1-এর মধ্য দিয়ে দূরের একটা host নিয়মিত ping।
#config
[[term title="R1 - IP SLA"]]
R1(config)# ip sla 1
R1(config-ip-sla)# icmp-echo 8.8.8.8 source-interface g0/1
R1(config-ip-sla-echo)# frequency 5
R1(config-ip-sla-echo)# timeout 1000
R1(config-ip-sla-echo)# exit
R1(config)# ip sla schedule 1 life forever start-time now
R1(config)# ip sla 2
R1(config-ip-sla)# icmp-echo 1.1.1.1 source-interface g0/2
R1(config-ip-sla-echo)# frequency 5
R1(config-ip-sla-echo)# exit
R1(config)# ip sla schedule 2 life forever start-time now
[[/term]]
#explain
- `frequency 5` → প্রতি ৫ সেকেন্ড; `timeout 1000` → ১ সেকেন্ডে উত্তর না এলে ব্যর্থ।
- Schedule না দিলে SLA চলে না (সাধারণ ভুল)।
#expected
`show ip sla statistics 1` → Return code OK।

@step Probe-এর জন্য host route
#purpose
ISP-1 নষ্ট হয়ে default route ISP-2-তে গেলে 8.8.8.8-এর probe-ও ISP-2 দিয়ে সফল হবে এবং track ভুল করে Up হবে। Probe-কে সবসময় ISP-1-এ বাঁধতে হবে।
#config
[[term title="R1 - probe host routes"]]
R1(config)# ip route 8.8.8.8 255.255.255.255 100.64.1.1
R1(config)# ip route 1.1.1.1 255.255.255.255 100.64.2.1
[[/term]]
#explain
একই কারণে MikroTik-এ blackhole (MTCRE Lab 2) দিয়েছিলাম; Cisco-তে `source-interface` + host route যথেষ্ট, কারণ host route সবসময় ঐ next hop-এ যায়।
#expected
দুই host route।

@step Track object ও tracked default route
#purpose
SLA-র ফলকে route-এর সাথে যুক্ত করা।
#config
[[term title="R1 - track and routes"]]
R1(config)# track 1 ip sla 1 reachability
R1(config-track)# delay down 10 up 30
R1(config-track)# track 2 ip sla 2 reachability
R1(config-track)# exit
R1(config)# ip route 0.0.0.0 0.0.0.0 100.64.1.1 track 1
R1(config)# ip route 0.0.0.0 0.0.0.0 100.64.2.1 10
[[/term]]
#explain
- `delay down 10` → ১০ সেকেন্ড ব্যর্থ থাকলে তবেই Down (একটা হারানো ping-এ flap নয়); `up 30` → ফিরে এলে ৩০ সেকেন্ড স্থিতিশীল থাকলে Up।
- দ্বিতীয় route distance 10 = floating backup।
#expected
`show ip route static`-এ ISP-1 default active।

@step দুই ISP-র জন্য route-map NAT
#purpose
Traffic যে ISP দিয়ে বের হবে, তার interface IP দিয়ে NAT; নাহলে ISP-2 দিয়ে ISP-1-এর IP-তে source হয়ে packet ফেলে দেওয়া হবে।
#config
[[term title="R1 - NAT per ISP"]]
R1(config)# access-list 10 permit 192.168.0.0 0.0.255.255
R1(config)# route-map NAT-ISP1 permit 10
R1(config-route-map)# match ip address 10
R1(config-route-map)# match interface g0/1
R1(config-route-map)# route-map NAT-ISP2 permit 10
R1(config-route-map)# match ip address 10
R1(config-route-map)# match interface g0/2
R1(config-route-map)# exit
R1(config)# ip nat inside source route-map NAT-ISP1 interface g0/1 overload
R1(config)# ip nat inside source route-map NAT-ISP2 interface g0/2 overload
R1(config)# interface range g0/0.10 , g0/0.20
R1(config-subif)# ip nat inside
R1(config-subif)# interface range g0/1 - 2
R1(config-if-range)# ip nat outside
[[/term]]
#explain
`match interface` = egress interface; তাই একই ACL দুটো route-map-এ, কিন্তু বের হওয়ার interface অনুযায়ী ভিন্ন NAT।
#expected
`show ip nat translations`-এ ISP-1-এর IP।

@step HSRP-এ track
#purpose
R1-এর ISP-1 নষ্ট হলে LAN-এর gateway role R2-তে সরানো (R2-এর নিজের ভালো ISP থাকলে)।
#config
[[term title="R1 - HSRP tracking"]]
R1(config)# interface g0/0.10
R1(config-subif)# standby 10 ip 192.168.10.1
R1(config-subif)# standby 10 priority 150
R1(config-subif)# standby 10 preempt
R1(config-subif)# standby 10 track 1 decrement 60
[[/term]]
#explain
Track 1 Down → priority 150 − 60 = 90 < R2-র 100 → R2 active (R2-তে preempt থাকতে হবে)। ISP-1 ফিরে এলে 150, R1 আবার active।
#expected
`show standby` → "Track object 1 state Up decrement 60"।

@step PBR: VLAN 20 ISP-2 দিয়ে
#purpose
Destination একই হলেও source অনুযায়ী ভিন্ন পথ।
#config
[[term title="R1 - policy-based routing"]]
R1(config)# ip access-list extended VLAN20-INTERNET
R1(config-ext-nacl)# deny ip 192.168.20.0 0.0.0.255 192.168.0.0 0.0.255.255
R1(config-ext-nacl)# permit ip 192.168.20.0 0.0.0.255 any
R1(config-ext-nacl)# exit
R1(config)# route-map PBR-VLAN20 permit 10
R1(config-route-map)# match ip address VLAN20-INTERNET
R1(config-route-map)# set ip next-hop verify-availability 100.64.2.1 10 track 2
R1(config-route-map)# exit
R1(config)# interface g0/0.20
R1(config-subif)# ip policy route-map PBR-VLAN20
[[/term]]
#explain
- ACL-এর deny অংশ: VLAN 20 থেকে অন্য LAN-এ যাওয়া traffic PBR-এ পড়বে না (route-map-এ "deny" মানে এখানে স্বাভাবিক routing)।
- `verify-availability ... track 2` → ISP-2 (track 2) Down থাকলে next hop বাদ, packet স্বাভাবিক routing table (ISP-1) দিয়ে যায়।
- PBR **ingress interface**-এ দিতে হয় (packet যেখানে ঢোকে)। Router-এর নিজের traffic-এর জন্য `ip local policy route-map`।
#expected
VLAN 20 PC-র traceroute প্রথম hop-এর পরে 100.64.2.1।

@step Failover পরীক্ষা
#purpose
ISP-1-এর upstream বন্ধ করে (interface up রেখে) সব প্রমাণ করা।
#config
ISP-1 router-এ 8.8.8.8 loopback shutdown করুন:
[[term title="R1 - during ISP-1 failure"]]
R1#
%TRACK-6-STATE: 1 ip sla 1 reachability Up -> Down
%HSRP-5-STATECHANGE: GigabitEthernet0/0.10 Grp 10 state Active -> Speak
R1# show ip route static | include 0.0.0.0
S*    0.0.0.0/0 [10/0] via 100.64.2.1
R1# show track 1
Track 1
  IP SLA 1 reachability
  Reachability is Down
    2 changes, last change 00:00:21
  Delay up 30 secs, down 10 secs
  Tracked by:
    Static IP Routing 0
    HSRP GigabitEthernet0/0.10 10
[[/term]]
#explain
১০ সেকেন্ড পরে Down, backup route active, HSRP role R2-তে। Loopback ফিরিয়ে দিলে ৩০ সেকেন্ড পরে Up ও সব আগের মতো।
#expected
Internet চলতে থাকে ISP-2 দিয়ে।

@verify
[[term title="Verification"]]
R1# show ip sla statistics 1
IPSLAs Latest Operation Statistics
IPSLA operation id: 1
        Latest RTT: 12 milliseconds
Latest operation return code: OK
Number of successes: 184
Number of failures: 2
R1# show route-map PBR-VLAN20
route-map PBR-VLAN20, permit, sequence 10
  Match clauses:
    ip address (access-lists): VLAN20-INTERNET
  Set clauses:
    ip next-hop verify-availability 100.64.2.1 10 track 2  [up]
  Policy routing matches: 1520 packets, 210344 bytes
R1# show ip policy
Interface      Route map
Gi0/0.20       PBR-VLAN20
R1# debug ip policy
[[/term]]

@trouble
Problem | Cause | Fix
Track সবসময় Down | SLA schedule নেই বা source interface ভুল | `ip sla schedule`, ping manual
ISP-1 নষ্ট হলেও track Up | probe ISP-2 দিয়ে যাচ্ছে | probe host route ISP-1-এ
Failover-এর পরে internet নেই | NAT এখনো ISP-1-এর IP | route-map NAT with match interface
PBR কাজ করে না | ভুল interface-এ (egress-এ দেওয়া) | ingress subinterface-এ `ip policy`
VLAN 20 অন্য LAN দেখতে পায় না | PBR internal traffic-ও ISP-2-তে পাঠাচ্ছে | ACL-এ internal deny

@summary
IP SLA ping ও track দিয়ে আসল internet পরীক্ষা, tracked default route ও floating backup, probe host route, route-map NAT, HSRP track decrement এবং verify-availability-সহ PBR দিয়ে dual-ISP edge বানালাম ও failover পরীক্ষা করলাম।

@outcomes
- IP SLA ও track object configure ও পড়তে পারবেন
- Static route ও HSRP-কে track-এর সাথে যুক্ত করতে পারবেন
- PBR দিয়ে source-ভিত্তিক routing করতে পারবেন
- Dual-ISP NAT ঠিকভাবে করতে পারবেন

@practice
1. ICMP-এর বদলে `http get` বা `tcp-connect` SLA দিয়ে একটা web server পরীক্ষা করুন।
2. Boolean track (`track 3 list boolean and`) দিয়ে দুই host-ই ব্যর্থ হলে তবেই failover।
3. EEM applet দিয়ে track Down হলে syslog/email message পাঠান।

@seo
description: CCNP Lab 7 বাংলায়: Cisco IP SLA icmp-echo, track object, tracked static route dual ISP failover, route-map NAT, HSRP track decrement ও policy based routing verify-availability – CLI step-by-step।
keywords: IP SLA Cisco, object tracking, tracked static route, dual ISP failover Cisco, policy based routing PBR, HSRP tracking, ENARSI lab, CCNP lab bangla
LAB,
];
