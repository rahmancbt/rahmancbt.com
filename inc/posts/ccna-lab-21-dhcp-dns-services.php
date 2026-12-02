<?php
return [
    'title'   => 'CCNA Lab 21: DHCP ও DNS Services on IOS – DHCP Pool, Relay ও DNS Client',
    'cat'     => 'ccna',
    'date'    => '2026-12-09',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-dhcp-dns-services.svg',
    'summary' => 'IOS router-কে DHCP server বানানো (pool, excluded-address, option), অন্য subnet-এ DHCP relay (ip helper-address), lease যাচাই এবং DNS client/name resolution – IP services-এর মূল configuration।',
    'lab'     => <<<'LAB'
@overview
Client-দের IP স্বয়ংক্রিয়ভাবে দিতে DHCP ও নাম থেকে IP পেতে DNS লাগে। IOS router দুটোই করতে পারে বা central server-এ relay করতে পারে।

@scenario
R1 LAN 10-এর জন্য DHCP server; LAN 20-এর request R1 একটা central DHCP server-এ relay করবে; DNS resolution সেট করবেন।

@objectives
- IOS DHCP pool ও excluded address
- DHCP option (DNS, gateway, domain)
- DHCP relay (ip helper-address)
- Lease যাচাই
- DNS client

@requirements
- Router R1, switch, PC, central DHCP server (relay-র জন্য)

@topology
R1 G0/0 → VLAN10 (DHCP server); G0/1 → VLAN20 (relay → 10.0.0.10)।

@table
Pool | Value
LAN10 network | 192.168.10.0/24
excluded | .1-.10
default-router | 192.168.10.1
dns-server | 8.8.8.8

@step IOS DHCP server
#purpose
Router নিজেই subnet-এর জন্য IP বিলায়।
#config
[[term title="R1 - dhcp pool"]]
R1(config)# ip dhcp excluded-address 192.168.10.1 192.168.10.10
R1(config)# ip dhcp pool LAN10
R1(dhcp-config)# network 192.168.10.0 255.255.255.0
R1(dhcp-config)# default-router 192.168.10.1
R1(dhcp-config)# dns-server 8.8.8.8
R1(dhcp-config)# domain-name rahmancbt.local
R1(dhcp-config)# lease 2
[[/term]]
#explain
- `excluded-address` → static/gateway IP যাতে বিলানো না হয়।
- `default-router`, `dns-server` → client-কে option হিসেবে যায়।
- `lease 2` → ২ দিন।
#expected
LAN10 PC DHCP-তে IP পায়।

@step DHCP relay
#purpose
DHCP broadcast router পার হয় না; relay তা unicast করে central server-এ পাঠায়।
#config
[[term title="R1 - relay"]]
R1(config)# interface g0/1
R1(config-if)# ip helper-address 10.0.0.10
[[/term]]
#explain
`ip helper-address` client-মুখী interface-এ দিন; এটা DHCP (ও কয়েকটা UDP) broadcast-কে ঐ server-এ forward করে। Server-এ VLAN20-এর scope থাকতে হবে।
#expected
LAN20 PC central server থেকে IP পায়।

@step Lease যাচাই
#purpose
কে কোন IP পেয়েছে দেখা।
#config
[[term title="R1 - bindings"]]
R1# show ip dhcp binding
IP address       Client-ID/MAC      Lease expiration      Type
192.168.10.11    00xx.xxxx.xxxx     Dec 10 2026 10:00 AM  Automatic
R1# show ip dhcp pool LAN10
[[/term]]
#explain
Binding table active lease দেখায়; conflict হলে `show ip dhcp conflict`।
#expected
Active lease তালিকায়।

@step DNS client ও resolution
#purpose
নাম থেকে IP – router ও client-এর জন্য।
#config
[[term title="R1 - dns"]]
R1(config)# ip domain-lookup
R1(config)# ip name-server 8.8.8.8
R1(config)# ip domain-name rahmancbt.local
! static mapping:
R1(config)# ip host server1 10.0.0.10
R1# ping server1
[[/term]]
#explain
`ip name-server` DNS server সেট করে; `ip host` static নাম। `no ip domain-lookup` থাকলে typo-তে router hang এড়ায় (lab-এ সুবিধাজনক)।
#expected
নাম দিয়ে ping হয়।

@verify
[[term title="verify"]]
R1# show ip dhcp binding
R1# show running-config | section dhcp
PC> ipconfig /all   (DHCP থেকে IP, DNS, gateway)
[[/term]]
**Lab সফল যদি:** দুই LAN-ই (server ও relay) DHCP IP পায় এবং নাম resolve হয়।

@trouble
Problem | Possible Cause | Solution
PC IP পায় না (local) | network/exclude ভুল | pool network মিলান
Relay LAN IP পায় না | helper ভুল interface | client-মুখী interface-এ helper
Conflict | static IP overlap | exclude করুন
নাম resolve হয় না | name-server/lookup | `ip name-server`, `ip domain-lookup`

@summary
IOS DHCP pool, excluded address, option, DHCP relay (ip helper-address), lease যাচাই ও DNS client configure করা শিখলাম – IP services-এর মূল।

@outcomes
- Router-কে DHCP server বানাতে পারবেন
- অন্য subnet-এ DHCP relay করবেন
- DNS resolution সেট করবেন

@practice
- LAN20-এর জন্য R1-এ দ্বিতীয় pool বানান (relay ছাড়া)।
- একটা static binding (reservation) যোগ করুন।
- `no ip domain-lookup` দিয়ে typo আচরণ দেখুন।

@seo
description: CCNA Lab 21 বাংলায়: IOS DHCP server pool, excluded address, DHCP relay (ip helper-address), lease binding ও DNS client – Cisco IP services।
keywords: ios dhcp bangla, ip helper-address, dhcp relay, dhcp pool cisco, dns client ios, ccna ip services
LAB,
];
