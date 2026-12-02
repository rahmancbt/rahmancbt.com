<?php
return [
    'title'   => 'CCNP Lab 27: Infrastructure Services ও Troubleshooting – DHCP, NTP, IP SLA Tracking ও PBR',
    'cat'     => 'ccnp',
    'date'    => '2026-12-21',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-infrastructure-services.svg',
    'summary' => 'ENARSI infrastructure services: IOS DHCP server/relay ও troubleshooting, NTP (authenticated, stratum), IP SLA + object tracking দিয়ে dual-ISP failover, এবং Policy-Based Routing (PBR) দিয়ে VLAN/source-ভিত্তিক path নির্বাচন।',
    'lab'     => <<<'LAB'
@overview
Routing ছাড়াও network চালাতে DHCP, NTP ও path control লাগে। ENARSI-তে এগুলো configure ও troubleshoot করা দরকার।

@scenario
R1 (edge) DHCP ও NTP দেয়, IP SLA দিয়ে dual-ISP failover করে, এবং PBR দিয়ে একটা VLAN-কে নির্দিষ্ট ISP দিয়ে পাঠায়।

@objectives
- DHCP server/relay ও troubleshooting
- NTP (auth, stratum)
- IP SLA + tracking failover
- PBR
- Verification

@requirements
- R1 (edge), দুই ISP, LAN (VLAN 10/20)

@topology
LAN → R1 → ISP-1 (primary, IP SLA track) / ISP-2 (backup); VLAN 20 → PBR → ISP-2।

@step DHCP ও troubleshooting
#purpose
Client IP ও সাধারণ DHCP সমস্যা।
#config
[[term title="R1 - dhcp"]]
R1(config)# ip dhcp excluded-address 10.10.10.1 10.10.10.10
R1(config)# ip dhcp pool LAN10
R1(dhcp-config)# network 10.10.10.0 255.255.255.0
R1(dhcp-config)# default-router 10.10.10.1
! relay (remote VLAN):
R1(config)# interface g0/2
R1(config-if)# ip helper-address 10.0.0.10
R1# show ip dhcp conflict
[[/term]]
#explain
সমস্যা: helper ভুল interface, pool/subnet mismatch, exclude না করা gateway, conflict (ping-based)। `debug ip dhcp server events` সাহায্য করে।
#expected
Client IP পায়, সমস্যা নির্ণয়।

@step NTP
#purpose
সঠিক, authenticated সময়।
#config
[[term title="R1 - ntp"]]
R1(config)# ntp authentication-key 1 md5 NtpKey1
R1(config)# ntp trusted-key 1
R1(config)# ntp server 203.0.113.9 key 1
R1(config)# ntp master 3
R1# show ntp status
R1# show ntp associations
[[/term]]
#explain
- Stratum সময়ের উৎস থেকে দূরত্ব; `ntp master 3` router-কে stratum-3 source করে।
- Authentication নকল NTP source ঠেকায়। সঠিক সময় log/cert/Kerberos-এ জরুরি।
#expected
Synchronized, authenticated NTP।

@step IP SLA + tracking failover
#purpose
Primary ISP down হলে backup-এ switch।
#config
[[term title="R1 - sla failover"]]
R1(config)# ip sla 1
R1(config-ip-sla)# icmp-echo 8.8.8.8 source-interface g0/0
R1(config)# ip sla schedule 1 life forever start-time now
R1(config)# track 1 ip sla 1 reachability
R1(config)# ip route 0.0.0.0 0.0.0.0 g0/0 10 track 1
R1(config)# ip route 0.0.0.0 0.0.0.0 g0/1 20
[[/term]]
#explain
Primary default route (AD 10) track-এর সাথে; IP SLA probe fail হলে track down → ঐ route সরে, backup (AD 20) সক্রিয়। Floating static + IP SLA = reachability-aware failover।
#expected
ISP-1 fail → ISP-2।

@step Policy-Based Routing (PBR)
#purpose
Destination নয়, source/VLAN-ভিত্তিক path।
#config
[[term title="R1 - PBR"]]
R1(config)# ip access-list extended VLAN20
R1(config-ext-nacl)# permit ip 10.20.20.0 0.0.0.255 any
R1(config)# route-map PBR permit 10
R1(config-route-map)# match ip address VLAN20
R1(config-route-map)# set ip next-hop 198.51.100.2
R1(config)# interface g0/2
R1(config-if)# ip policy route-map PBR
[[/term]]
#explain
PBR routing table উপেক্ষা করে নির্দিষ্ট traffic (VLAN 20) ভিন্ন ISP দিয়ে পাঠায় (source-based)। `set ip next-hop` বা `set interface`। Local PBR router-নিজস্ব traffic-এর জন্য।
#expected
VLAN 20 নির্দিষ্ট path দিয়ে।

@verify
[[term title="verify"]]
R1# show ip dhcp binding
R1# show ntp associations
R1# show track 1
R1# show route-map PBR
R1# show ip route 0.0.0.0
[[/term]]
**Lab সফল যদি:** DHCP দেয়, NTP sync, ISP-1 fail-এ backup নেয়, VLAN 20 PBR path ব্যবহার করে।

@trouble
Problem | Possible Cause | Solution
Relay IP পায় না | helper ভুল interface | client-মুখী interface-এ
NTP sync হয় না | key/firewall/stratum | key মিলান, UDP 123
Failover হয় না | track/AD ভুল | track route-এ, AD gap
PBR কাজ করে না | ACL/apply ভুল | match ACL, interface-এ policy

@summary
DHCP server/relay ও troubleshooting, authenticated NTP, IP SLA+tracking failover ও PBR configure করে enterprise infrastructure services শিখলাম।

@outcomes
- DHCP সমস্যা নির্ণয় ও সমাধান করতে পারবেন
- NTP ও failover সেট করবেন
- PBR দিয়ে path নিয়ন্ত্রণ করবেন

@practice
- IP SLA fail করিয়ে failover মাপুন।
- VLAN 10-কে ISP-1, VLAN 20-কে ISP-2 PBR দিন।
- NTP authentication mismatch তৈরি করে ধরুন।

@seo
description: CCNP Lab 27 বাংলায়: DHCP server/relay troubleshooting, NTP, IP SLA tracking failover ও Policy-Based Routing (PBR) – Cisco ENARSI infrastructure services।
keywords: ip sla failover bangla, pbr policy based routing, dhcp troubleshooting, ntp authentication, object tracking, enarsi
LAB,
];
