<?php
return [
    'title'   => 'CCNP Lab 13: FHRP – HSRP, VRRP ও GLBP, Tracking এবং Load Sharing',
    'cat'     => 'ccnp',
    'date'    => '2026-12-07',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-fhrp-hsrp-vrrp-glbp.svg',
    'summary' => 'Gateway redundancy গভীরে: HSRP (priority, preempt, interface/object tracking, version 2, authentication), VRRP (open standard) ও GLBP (সত্যিকারের load sharing) – একটা gateway fail করলেও seamless connectivity।',
    'lab'     => <<<'LAB'
@overview
Host-এ একটা default gateway; সেই router fail করলে পুরো LAN বিচ্ছিন্ন। **FHRP** একটা virtual gateway দেয় যা router-দের মধ্যে ভাগ হয়।

@scenario
R1/R2 একটা virtual gateway দেয়। HSRP দিয়ে active/standby, uplink track করে failover; তারপর VRRP ও GLBP দেখবেন।

@objectives
- HSRP (priority, preempt, version)
- Interface ও object tracking
- HSRP authentication
- VRRP
- GLBP load sharing

@requirements
- দুই router (R1/R2), একটা switch, users
- দুটো uplink (WAN)

@topology
R1 (active) + R2 (standby) → virtual IP 10.1.1.254; users gw .254।

@table
Protocol | বৈশিষ্ট্য
HSRP | Cisco, active/standby, VIP
VRRP | open standard (RFC)
GLBP | Cisco, একাধিক active (load share)

@step HSRP ও priority/preempt
#purpose
Active router নির্বাচন ও ফেরত আসার আচরণ।
#config
[[term title="R1 - HSRP"]]
R1(config)# interface g0/0
R1(config-if)# ip address 10.1.1.1 255.255.255.0
R1(config-if)# standby version 2
R1(config-if)# standby 1 ip 10.1.1.254
R1(config-if)# standby 1 priority 150
R1(config-if)# standby 1 preempt
! R2: priority 100 (default), preempt
[[/term]]
#explain
- VIP (10.1.1.254) host-দের gateway।
- বড় priority active; `preempt` → বেশি priority ফিরলে আবার active হয়।
- Version 2 বেশি group ও IPv6 support করে।
#expected
R1 active, R2 standby।

@step Interface/object tracking
#purpose
Uplink fail করলে active role ছেড়ে দেওয়া।
#config
[[term title="R1 - tracking"]]
R1(config)# track 1 interface g0/1 line-protocol
R1(config)# interface g0/0
R1(config-if)# standby 1 track 1 decrement 60
! অথবা IP SLA object track (reachability):
R1(config)# ip sla 1
R1(config-ip-sla)# icmp-echo 8.8.8.8
R1(config)# ip sla schedule 1 life forever start-time now
R1(config)# track 2 ip sla 1 reachability
[[/term]]
#explain
Uplink down হলে priority 60 কমে (150→90); R2 (100) active হয় → traffic ভালো path-এ। IP SLA track শুধু interface নয়, আসল reachability দেখে।
#expected
Uplink fail → failover।

@step HSRP authentication
#purpose
নকল HSRP router আটকানো।
#config
[[term title="R1 - auth"]]
R1(config-if)# standby 1 authentication md5 key-string HsrpKey1
[[/term]]
#explain
দুই পাশে একই key; না মিললে আলাদা active (দুই active সমস্যা)।
#expected
Auth সহ HSRP।

@step VRRP ও GLBP
#purpose
Standard ও load-sharing বিকল্প।
#config
[[term title="VRRP / GLBP"]]
! VRRP (open standard):
R1(config-if)# vrrp 1 ip 10.1.1.254
R1(config-if)# vrrp 1 priority 150
! GLBP (load share — একাধিক router একসাথে forward):
R1(config-if)# glbp 1 ip 10.1.1.254
R1(config-if)# glbp 1 priority 150
R1(config-if)# glbp 1 load-balancing round-robin
[[/term]]
#explain
- VRRP HSRP-র মতো কিন্তু open standard (multi-vendor)।
- **GLBP** একটা AVG একাধিক router-এর MAC বিলায় → সব router একসাথে forward করে (সত্যিকারের load share)।
#expected
VRRP/GLBP কাজ করে।

@verify
[[term title="verify"]]
R1# show standby brief
Interface Grp Pri P State   Active      Standby     Virtual IP
Gi0/0     1   150 P Active  local       10.1.1.2    10.1.1.254
R1# show glbp brief
[[/term]]
**Lab সফল যদি:** R1 active, uplink fail-এ R2 নেয়, VIP সবসময় পৌঁছায়; GLBP-তে দুই router forward করে।

@trouble
Problem | Possible Cause | Solution
দুই active | auth/version mismatch | key ও version মিলান
Preempt কাজ করে না | preempt বাদ | `standby 1 preempt`
Failover হয় না | track/decrement ভুল | decrement > priority gap
VIP ping হয় না | VIP subnet ভুল | interface subnet মিলান

@summary
HSRP (priority, preempt, tracking, auth), VRRP ও GLBP configure করে gateway redundancy ও load sharing শিখলাম – LAN-এর জন্য seamless first-hop availability।

@outcomes
- HSRP active/standby ও tracking সেট করতে পারবেন
- VRRP ও GLBP-র পার্থক্য বুঝবেন
- Uplink-aware failover বানাবেন

@practice
- HSRP track IP SLA দিয়ে ISP down সিমুলেট করুন।
- VRRP-তে failover মাপুন।
- GLBP round-robin-এ দুই router-এর forwarding দেখুন।

@seo
description: CCNP Lab 13 বাংলায়: HSRP, VRRP ও GLBP, priority, preempt, interface/IP SLA tracking, authentication ও load sharing – Cisco first-hop redundancy।
keywords: hsrp vrrp glbp bangla, fhrp ccnp, hsrp tracking, ip sla track, glbp load balancing, gateway redundancy
LAB,
];
