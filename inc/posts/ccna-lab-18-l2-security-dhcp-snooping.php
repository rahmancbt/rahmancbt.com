<?php
return [
    'title'   => 'CCNA Lab 18: Layer 2 Security – DHCP Snooping, Dynamic ARP Inspection ও BPDU Guard',
    'cat'     => 'ccna',
    'date'    => '2026-12-06',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-l2-security-dhcp-snooping.svg',
    'summary' => 'Switch-স্তরের আক্রমণ ঠেকানো: DHCP snooping দিয়ে rogue DHCP ও starvation আটকানো (trusted/untrusted port), Dynamic ARP Inspection দিয়ে ARP spoofing রোধ, এবং BPDU guard/PortFast দিয়ে rogue switch আটকানো।',
    'lab'     => <<<'LAB'
@overview
Attacker প্রায়ই Layer 2-তে আঘাত করে: নকল DHCP server, ARP spoofing, বা rogue switch দিয়ে STP ভাঙা। DHCP snooping, DAI ও BPDU guard এগুলো ঠেকায়।

@scenario
SW1-এ শুধু G0/1 (আসল DHCP server) trusted; বাকি port untrusted। DAI DHCP snooping binding ব্যবহার করে ARP যাচাই করবে; access port-এ BPDU guard।

@objectives
- DHCP snooping (trusted/untrusted, rate-limit)
- Snooping binding table
- Dynamic ARP Inspection
- PortFast + BPDU guard
- Verification

@requirements
- Cisco switch, একটা DHCP server, PC
- VLAN 10

@topology
SW1: G0/1 → DHCP (trusted); Fa0/2 → PC (untrusted); Fa0/3 → rogue (blocked)।

@table
Feature | Protects against
DHCP snooping | rogue DHCP, starvation
DAI | ARP spoofing / MITM
BPDU guard | rogue switch / STP attack

@step DHCP snooping
#purpose
শুধু trusted port থেকে DHCP reply মানা হয়।
#config
[[term title="SW1 - dhcp snooping"]]
SW1(config)# ip dhcp snooping
SW1(config)# ip dhcp snooping vlan 10
SW1(config)# interface g0/1
SW1(config-if)# ip dhcp snooping trust
SW1(config)# interface fa0/2
SW1(config-if)# ip dhcp snooping limit rate 10
SW1(config)# no ip dhcp snooping information option
[[/term]]
#explain
- Default সব port **untrusted**; শুধু আসল server-এর port `trust`।
- `limit rate` → DHCP starvation (অনেক request) ঠেকায়।
- untrusted port থেকে আসা server reply (rogue) drop হয়।
#expected
Rogue DHCP reply drop।

@step Snooping binding ও DAI
#purpose
DAI binding table দেখে ARP যাচাই করে spoofing আটকায়।
#config
[[term title="SW1 - DAI"]]
SW1# show ip dhcp snooping binding
MacAddress        IpAddress     Lease  Type          VLAN Interface
AA:BB:...:11      192.168.10.10 86400  dhcp-snooping 10   Fa0/2
SW1(config)# ip arp inspection vlan 10
SW1(config)# interface g0/1
SW1(config-if)# ip arp inspection trust
[[/term]]
#explain
DAI untrusted port-এর ARP packet binding table-এর বিরুদ্ধে যাচাই করে; না মিললে drop। Server/uplink port trust।
#expected
Spoofed ARP drop, বৈধ ARP পাস।

@step BPDU guard
#purpose
Access port-এ কেউ switch লাগালে port বন্ধ।
#config
[[term title="SW1 - portfast + bpduguard"]]
SW1(config)# interface range fa0/2 - 24
SW1(config-if-range)# spanning-tree portfast
SW1(config-if-range)# spanning-tree bpduguard enable
! global default:
SW1(config)# spanning-tree portfast default
SW1(config)# spanning-tree portfast bpduguard default
[[/term]]
#explain
PortFast access port দ্রুত forwarding-এ আনে; কোনো BPDU এলে (switch যুক্ত হলে) BPDU guard port err-disable করে।
#expected
Access port-এ switch লাগালে err-disabled।

@verify
[[term title="SW1 - verify"]]
SW1# show ip dhcp snooping
SW1# show ip arp inspection vlan 10
SW1# show spanning-tree summary | include BPDU
[[/term]]
**Lab সফল যদি:** rogue DHCP ও spoofed ARP drop হয় এবং access port-এ switch লাগালে বন্ধ হয়।

@trouble
Problem | Possible Cause | Solution
বৈধ client-ও IP পায় না | server port untrusted | server port `trust`
DAI সব ARP ফেলে | binding নেই/static | DHCP দিয়ে lease, বা ARP ACL
BPDU guard বৈধ switch আটকায় | uplink-এ portfast | uplink-এ portfast দেবেন না
option 82 drop | information option | `no ip dhcp snooping information option`

@summary
DHCP snooping, Dynamic ARP Inspection ও BPDU guard/PortFast দিয়ে rogue DHCP, ARP spoofing ও rogue switch আক্রমণ ঠেকানো শিখলাম – Layer 2 security।

@outcomes
- DHCP snooping ও trusted port সেট করতে পারবেন
- DAI দিয়ে ARP spoofing ঠেকাবেন
- BPDU guard দিয়ে access port রক্ষা করবেন

@practice
- rogue DHCP সিমুলেট করে drop দেখুন।
- একটা untrusted port-এ static binding যোগ করুন।
- uplink-এ ভুল করে portfast দিলে কী হয় দেখুন।

@seo
description: CCNA Lab 18 বাংলায়: DHCP snooping, Dynamic ARP Inspection (DAI) ও BPDU guard/PortFast দিয়ে Layer 2 security – rogue DHCP ও ARP spoofing রোধ।
keywords: dhcp snooping bangla, dynamic arp inspection, bpdu guard, portfast, layer 2 security, ccna
LAB,
];
