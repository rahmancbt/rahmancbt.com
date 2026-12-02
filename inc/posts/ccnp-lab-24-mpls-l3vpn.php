<?php
return [
    'title'   => 'CCNP Lab 24: MPLS ও L3VPN Fundamentals – LDP, VRF, MP-BGP VPNv4 ও PE-CE Routing',
    'cat'     => 'ccnp',
    'date'    => '2026-12-18',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-mpls-l3vpn.svg',
    'summary' => 'Service provider MPLS L3VPN: label switching ও LDP, PE-এ VRF (RD/RT), MP-BGP দিয়ে VPNv4 route বিতরণ, PE-CE routing (eBGP/OSPF/static) এবং overlapping customer address support – ENARSI/SP মূল ধারণা ও configuration।',
    'lab'     => <<<'LAB'
@overview
Service provider একই core দিয়ে বহু customer-কে আলাদা (private) connectivity দেয় — **MPLS L3VPN**। Label switching + VRF + MP-BGP মিলে এটা হয়।

@scenario
P core LDP চালায়; PE-তে customer VRF; MP-BGP দিয়ে VPNv4 route বিতরণ; PE-CE-তে eBGP — দুই site একটা private network পায়।

@objectives
- MPLS label ও LDP
- VRF (RD, RT)
- MP-BGP VPNv4
- PE-CE routing
- Verification

@requirements
- PE1, P, PE2, CE1, CE2 (SP topology)

@topology
CE1 — PE1 == P == PE2 — CE2; core MPLS, overlay MP-BGP VPNv4।

@step MPLS ও LDP
#purpose
Core label দিয়ে forward করে (IP lookup নয়)।
#config
[[term title="P/PE - LDP"]]
P(config)# ip cef
P(config)# interface g0/0
P(config-if)# mpls ip
P(config)# mpls label protocol ldp
! core IGP (OSPF) loopback সহ, তারপর LDP label বিনিময়
P# show mpls ldp neighbor
P# show mpls forwarding-table
[[/term]]
#explain
LDP প্রতিটি IGP prefix-এর জন্য label বিনিময় করে; packet core-এ label দিয়ে swap হয়ে যায় (দ্রুত, scalable)। CEF বাধ্যতামূলক।
#expected
LDP neighbor up, label table।

@step VRF (RD ও RT)
#purpose
PE-তে প্রতি customer আলাদা routing table।
#config
[[term title="PE1 - vrf"]]
PE1(config)# vrf definition CUST-A
PE1(config-vrf)# rd 65000:100
PE1(config-vrf)# route-target export 65000:100
PE1(config-vrf)# route-target import 65000:100
PE1(config-vrf)# address-family ipv4
PE1(config)# interface g0/1
PE1(config-if)# vrf forwarding CUST-A
PE1(config-if)# ip address 10.1.1.1 255.255.255.0
[[/term]]
#explain
- **RD** (route distinguisher) customer route-কে unique করে (overlapping IP support)।
- **RT** (route target) কোন VRF-এ import/export হবে নিয়ন্ত্রণ করে (VPN topology — full-mesh/hub-spoke)।
#expected
CUST-A VRF ও interface।

@step MP-BGP VPNv4
#purpose
PE-দের মধ্যে customer route বিতরণ।
#config
[[term title="PE1 - mp-bgp"]]
PE1(config)# router bgp 65000
PE1(config-router)# neighbor 2.2.2.2 remote-as 65000
PE1(config-router)# neighbor 2.2.2.2 update-source loopback0
PE1(config-router)# address-family vpnv4
PE1(config-router-af)# neighbor 2.2.2.2 activate
PE1(config-router-af)# neighbor 2.2.2.2 send-community extended
PE1(config-router)# address-family ipv4 vrf CUST-A
PE1(config-router-af)# redistribute connected
[[/term]]
#explain
PE-রা iBGP VPNv4 peer (loopback); customer route RD সহ VPNv4 হিসেবে বিনিময় হয়, RT অনুযায়ী দূরের PE-র সঠিক VRF-এ বসে। `send-community extended` (RT) বাধ্যতামূলক।
#expected
Remote customer route VRF-এ।

@step PE-CE routing
#purpose
Customer router-এর সাথে route বিনিময়।
#config
[[term title="PE1 - PE-CE eBGP"]]
PE1(config-router)# address-family ipv4 vrf CUST-A
PE1(config-router-af)# neighbor 10.1.1.2 remote-as 65100
PE1(config-router-af)# neighbor 10.1.1.2 activate
! CE1: router bgp 65100, neighbor 10.1.1.1 remote-as 65000
[[/term]]
#explain
PE-CE-তে eBGP/OSPF/static — customer route PE-র VRF-এ ঢোকে, MP-BGP দিয়ে অন্য site-এ যায়। দুই site একটা private L3VPN পায়।
#expected
CE1 ↔ CE2 reachability।

@verify
[[term title="verify"]]
PE1# show ip route vrf CUST-A
PE1# show bgp vpnv4 unicast all
PE1# show mpls forwarding-table
CE1# ping 10.2.2.2    (remote site)
[[/term]]
**Lab সফল যদি:** core label switch করে, VPNv4 route আদান-প্রদান হয়, দুই customer site (overlapping IP-ও) পরস্পর পৌঁছায়।

@trouble
Problem | Possible Cause | Solution
LDP neighbor নেই | mpls ip/IGP | loopback IGP + mpls ip
VPNv4 route নেই | RT/activate | import/export RT, activate, send-community extended
VRF route নেই | redistribute/PE-CE | address-family vrf-এ redistribute
ping fail | end-to-end label | forwarding-table, PE-CE route

@summary
MPLS/LDP label switching, VRF (RD/RT), MP-BGP VPNv4 ও PE-CE routing দিয়ে একটা MPLS L3VPN বানানো শিখলাম – service provider-এর মূল প্রযুক্তি।

@outcomes
- MPLS/LDP বুঝবেন ও configure করবেন
- VRF ও RD/RT ব্যবহার করবেন
- MP-BGP L3VPN দাঁড় করাবেন

@practice
- দ্বিতীয় customer (overlapping 10.1.1.0/24) যোগ করুন।
- hub-and-spoke VPN RT দিয়ে বানান।
- PE-CE-তে OSPF ব্যবহার করে দেখুন।

@seo
description: CCNP Lab 24 বাংলায়: MPLS L3VPN, LDP, VRF (RD/RT), MP-BGP VPNv4 ও PE-CE routing – Cisco service provider L3VPN fundamentals।
keywords: mpls l3vpn bangla, ldp, vrf rd rt, mp-bgp vpnv4, pe-ce routing, service provider
LAB,
];
