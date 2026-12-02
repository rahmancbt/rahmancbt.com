<?php
return [
    'title'   => 'CCNP Lab 26: IPv6 Routing – Dual-stack, Static, OSPFv3, EIGRP for IPv6 ও IPv6 ACL',
    'cat'     => 'ccnp',
    'date'    => '2026-12-20',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-ipv6-routing.svg',
    'summary' => 'Enterprise IPv6 routing: dual-stack addressing, IPv6 static/default route, OSPFv3 ও EIGRP for IPv6 (named mode), redistribution এবং IPv6 ACL/first-hop security ধারণা – IPv6 network দাঁড় করানো ও troubleshoot।',
    'lab'     => <<<'LAB'
@overview
IPv4 ফুরিয়ে আসছে; enterprise dual-stack-এ চলছে। IPv6 routing (static, OSPFv3, EIGRPv6) ও security CCNP-তে দরকারি।

@scenario
তিন router dual-stack; static, OSPFv3 ও EIGRP for IPv6 চালিয়ে route বিনিময় এবং IPv6 ACL দিয়ে নিয়ন্ত্রণ করবেন।

@objectives
- Dual-stack addressing
- IPv6 static/default
- OSPFv3
- EIGRP for IPv6
- IPv6 ACL ও FHS

@requirements
- তিন router (R1-R3), dual-stack LAN

@topology
R1 — R2 — R3; OSPFv3 ও EIGRPv6 segment; dual-stack LAN।

@step Dual-stack addressing
#purpose
IPv4 ও IPv6 একসাথে চালানো।
#config
[[term title="R1 - dual stack"]]
R1(config)# ipv6 unicast-routing
R1(config)# interface g0/0
R1(config-if)# ipv6 address 2001:db8:1::1/64
R1(config-if)# ipv6 address fe80::1 link-local
R1(config-if)# ip address 10.1.1.1 255.255.255.0
[[/term]]
#explain
- `ipv6 unicast-routing` না দিলে router IPv6 forward/route করে না।
- Interface-এ global + link-local (fe80::) দুটোই; link-local neighbor/next-hop-এ ব্যবহৃত।
#expected
Dual-stack interface।

@step IPv6 static ও default
#purpose
সহজ/edge routing।
#config
[[term title="R1 - static"]]
R1(config)# ipv6 route 2001:db8:3::/64 2001:db8:12::2
R1(config)# ipv6 route ::/0 g0/1 fe80::2
R1# show ipv6 route static
[[/term]]
#explain
IPv6 static next-hop global বা link-local (তখন exit-interface লাগে) হতে পারে। `::/0` default route।
#expected
Static/default route।

@step OSPFv3
#purpose
IPv6 dynamic routing (এবং address-family-তে IPv4-ও)।
#config
[[term title="R1 - OSPFv3"]]
R1(config)# router ospfv3 1
R1(config-router)# router-id 1.1.1.1
R1(config)# interface g0/0
R1(config-if)# ospfv3 1 ipv6 area 0
R1(config-if)# ospfv3 1 ipv4 area 0
[[/term]]
#explain
OSPFv3 interface-এ enable হয় (network statement নয়); address-family দিয়ে এক process-এ IPv4 ও IPv6 (Lab 4)। Router-id বাধ্যতামূলক (IPv6-এ auto না হলে)।
#expected
OSPFv3 neighbor ও route।

@step EIGRP for IPv6 ও ACL
#purpose
বিকল্প dynamic ও security।
#config
[[term title="R2 - EIGRPv6 + ACL"]]
R2(config)# router eigrp DUAL
R2(config-router)# address-family ipv6 unicast autonomous-system 100
R2(config-router-af)# af-interface g0/1
R2(config-router-af-interface)# no shutdown
! IPv6 ACL:
R2(config)# ipv6 access-list BLOCK-TELNET
R2(config-ipv6-acl)# deny tcp any any eq telnet
R2(config-ipv6-acl)# permit ipv6 any any
R2(config)# interface g0/1
R2(config-if)# ipv6 traffic-filter BLOCK-TELNET in
[[/term]]
#explain
- EIGRP named mode address-family দিয়ে IPv6।
- IPv6 ACL নামভিত্তিক; `ipv6 traffic-filter` দিয়ে প্রয়োগ। **IPv6 ACL-এ implicit permit থাকে** ND/NA-র জন্য (ভুলে block করবেন না)।
- FHS: RA Guard, DHCPv6 Guard, ND Inspection (rogue RA/DHCPv6 ঠেকায়)।
#expected
EIGRPv6 route, ACL কাজ করে।

@verify
[[term title="verify"]]
R1# show ipv6 route
R1# show ospfv3 neighbor
R2# show ipv6 eigrp neighbors
R1# ping 2001:db8:3::1
[[/term]]
**Lab সফল যদি:** dual-stack reachability, OSPFv3 ও EIGRPv6 route শেখে, IPv6 ACL নির্দিষ্ট traffic আটকায়।

@trouble
Problem | Possible Cause | Solution
IPv6 forward হয় না | unicast-routing বাদ | `ipv6 unicast-routing`
OSPFv3 neighbor নেই | router-id/area | router-id সেট, interface area
static next-hop fail | link-local without intf | exit-interface যোগ
ACL সব block | implicit deny | শেষে permit ও ND অনুমতি

@summary
Dual-stack addressing, IPv6 static/default, OSPFv3, EIGRP for IPv6 ও IPv6 ACL/FHS দিয়ে একটা IPv6 enterprise network দাঁড় করানো ও নিয়ন্ত্রণ শিখলাম।

@outcomes
- Dual-stack ও IPv6 routing configure করতে পারবেন
- OSPFv3 ও EIGRPv6 চালাতে পারবেন
- IPv6 ACL ও FHS প্রয়োগ করবেন

@practice
- OSPFv3 address-family দিয়ে IPv4+IPv6 এক process-এ চালান।
- একটা IPv6 default route redistribute করুন।
- RA Guard ধারণা একটা access switch-এ প্রয়োগ করুন।

@seo
description: CCNP Lab 26 বাংলায়: IPv6 routing, dual-stack, IPv6 static, OSPFv3, EIGRP for IPv6 ও IPv6 ACL/first-hop security – Cisco ENARSI IPv6।
keywords: ipv6 routing ccnp bangla, ospfv3, eigrp ipv6, dual stack, ipv6 acl, first hop security, enarsi
LAB,
];
