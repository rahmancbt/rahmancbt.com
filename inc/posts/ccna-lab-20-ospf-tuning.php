<?php
return [
    'title'   => 'CCNA Lab 20: OSPF Tuning – DR/BDR, Cost, Passive Interface, Default Route ও MD5 Authentication',
    'cat'     => 'ccna',
    'date'    => '2026-12-08',
    'level'   => 'Intermediate to advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccna-lab-ospf-tuning.svg',
    'summary' => 'Single-area OSPF-কে production-ready করা: DR/BDR election নিয়ন্ত্রণ (priority), reference-bandwidth ও interface cost, passive-interface, default-route injection (default-information originate), hello/dead timer এবং MD5 authentication।',
    'lab'     => <<<'LAB'
@overview
Lab 7-এ OSPF চালু করেছি; বাস্তবে DR নির্বাচন, cost, নিরাপত্তা ও default route tuning দরকার – এটাই OSPF-কে নির্ভরযোগ্য করে।

@scenario
তিন router OSPF area 0-তে। R1-কে DR, সঠিক cost, LAN port passive, R1 থেকে internet-এর default route, এবং MD5 auth সেট করবেন।

@objectives
- DR/BDR election ও priority
- reference-bandwidth ও cost
- passive-interface
- default-route injection
- MD5 authentication

@requirements
- তিন router (R1-R3), একটা internet link R1-এ
- Lab 7-এর OSPF ধারণা

@topology
R1-R2-R3 area 0; R1 → Internet (default route source)।

@table
Setting | Value
reference-bw | 10000 (10 Gbps)
R1 priority | 255 (DR)
Passive | LAN interfaces
Default | default-information originate
Auth | MD5 key 1

@step DR/BDR election
#purpose
Multi-access segment-এ DR/BDR adjacency কমায়; কে DR তা নিয়ন্ত্রণ দরকার।
#config
[[term title="R1 - DR priority"]]
R1(config)# interface g0/0
R1(config-if)# ip ospf priority 255
! R2:
R2(config-if)# ip ospf priority 100
! R3 (never DR):
R3(config-if)# ip ospf priority 0
[[/term]]
#explain
সবচেয়ে বড় priority DR; সমান হলে সবচেয়ে বড় router-id। priority 0 → কখনো DR/BDR নয়। Election non-preemptive – বদলের পরে OSPF clear/interface bounce লাগতে পারে।
#expected
R1 DR, R2 BDR।

@step Reference bandwidth ও cost
#purpose
Default reference (100 Mbps) আধুনিক link আলাদা করতে পারে না – সব ≥100M একই cost পায়।
#config
[[term title="R1 - cost"]]
R1(config)# router ospf 1
R1(config-router)# auto-cost reference-bandwidth 10000
R1(config)# interface g0/1
R1(config-if)# ip ospf cost 50
[[/term]]
#explain
- Cost = reference-bw ÷ interface-bw। reference 10000 (10 Gbps) দিলে 1G, 10G আলাদা cost পায়।
- **সব router-এ একই reference** দিন, নইলে হিসাব গোলমাল।
- Manual `ip ospf cost` নির্দিষ্ট path পছন্দ করায়।
#expected
সঠিক, সামঞ্জস্যপূর্ণ cost।

@step Passive interface ও default route
#purpose
LAN-এ OSPF hello না পাঠানো (নিরাপত্তা/অপচয় রোধ) এবং internet-এর default ছড়ানো।
#config
[[term title="R1 - passive + default"]]
R1(config)# router ospf 1
R1(config-router)# passive-interface g0/2
! সব passive করে শুধু uplink active:
R1(config-router)# passive-interface default
R1(config-router)# no passive-interface g0/0
! internet default:
R1(config)# ip route 0.0.0.0 0.0.0.0 g0/3
R1(config-router)# default-information originate
[[/term]]
#explain
- Passive interface ঐ interface-এ hello বন্ধ করে কিন্তু network advertise রাখে।
- `default-information originate` static default-কে OSPF-এ ঢুকিয়ে বাকি router-কে internet-এর পথ দেয়।
#expected
R2/R3-এ OSPF default route (O*E2)।

@step MD5 authentication
#purpose
নকল OSPF neighbor আটকানো।
#config
[[term title="R1 - MD5 auth"]]
R1(config)# interface g0/0
R1(config-if)# ip ospf authentication message-digest
R1(config-if)# ip ospf message-digest-key 1 md5 CcnaKey1
! area-wide বিকল্প:
R1(config-router)# area 0 authentication message-digest
[[/term]]
#explain
দুই পাশে একই key-id ও password দরকার; না মিললে adjacency হয় না। Key নিরাপদে রাখুন।
#expected
Auth সহ adjacency।

@verify
[[term title="verify"]]
R1# show ip ospf neighbor
R1# show ip ospf interface g0/0 | include State|Cost|Priority
R2# show ip route ospf | include O\*E2
[[/term]]
**Lab সফল যদি:** R1 DR, cost সামঞ্জস্যপূর্ণ, passive ঠিক, R2/R3-এ default route, MD5 auth-এ neighbor up।

@trouble
Problem | Possible Cause | Solution
Neighbor stuck 2-WAY | দুটোই priority 0 | অন্তত একটায় priority > 0
সব link একই cost | default reference-bw | সব router-এ reference বাড়ান
Default route ছড়ায় না | static default নেই | আগে static, তারপর originate
Adjacency ভাঙে | auth mismatch | key-id/password মিলান

@summary
DR/BDR priority, reference-bandwidth ও cost, passive-interface, default-route injection ও MD5 authentication দিয়ে OSPF-কে production-ready করা শিখলাম।

@outcomes
- DR/BDR নিয়ন্ত্রণ করতে পারবেন
- Cost দিয়ে path নির্বাচন করবেন
- Default route ছড়াতে ও OSPF auth দিতে পারবেন

@practice
- R2-কে DR বানিয়ে আবার R1-এ ফেরান।
- একটা path-এ cost বাড়িয়ে traffic সরান।
- auth key ভুল দিয়ে adjacency ভাঙা দেখুন।

@seo
description: CCNA Lab 20 বাংলায়: OSPF tuning, DR/BDR priority, reference-bandwidth, cost, passive-interface, default-information originate ও MD5 authentication – Cisco OSPF।
keywords: ospf tuning ccna bangla, dr bdr priority, ospf cost, passive interface, default-information originate, ospf md5
LAB,
];
