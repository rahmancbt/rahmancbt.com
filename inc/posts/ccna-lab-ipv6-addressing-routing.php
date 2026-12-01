<?php
return [
    'title'   => 'CCNA Lab 11: IPv6 Addressing ও Static Routing – Global Unicast, Link-Local, EUI-64, SLAAC ও IPv6 Route',
    'cat'     => 'ccna',
    'date'    => '2026-09-23',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccna-lab-ipv6-addressing-routing.svg',
    'summary' => 'IPv6 address লেখা ও সংক্ষেপ করা, global unicast ও link-local, EUI-64 দিয়ে interface ID, router advertisement দিয়ে PC-র SLAAC, দুই router-এ IPv6 static ও default route, এবং show ipv6 command দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
IPv4-এর ৪৩০ কোটি address শেষ; ISP ও বড় network-এ **IPv6** চালু হচ্ছে, CCNA-তে এটা configure ও verify করতে হয়। IPv6 address **১২৮ bit**, ৮টা ভাগে (hextet) hex-এ লেখা।

বিষয় | IPv4 | IPv6
Address size | 32 bit | 128 bit
লেখা | 192.168.1.1 | 2001:db8:acad:1::1
LAN-এর সাধারণ prefix | /24 | /64
Broadcast | আছে | নেই (multicast)
Auto address | DHCP | SLAAC বা DHCPv6
Router-এ routing | ডিফল্ট চালু | `ipv6 unicast-routing` দিতে হয়

@scenario
ISP company-কে **2001:db8:acad::/48** দিয়েছে। দুই office (R1, R2), মাঝে serial link। PC-গুলো নিজে থেকে address নেবে (SLAAC)। দুই LAN একে অপরকে IPv6-এ ping করবে।

@objectives
- IPv6 address সংক্ষেপ করার নিয়ম
- Address type: global unicast, link-local, multicast, loopback
- Router-এ `ipv6 unicast-routing`
- Manual ও EUI-64 address
- Link-local address হাতে দেওয়া
- SLAAC দিয়ে PC-র address
- IPv6 static ও default route
- Verification command

@requirements
- Packet Tracer: ২টা router (2911/ISR), ২টা PC
- Lab 1–2 (subnetting ধারণা)

@topology
PC1 — G0/0 R1 S0/0/0 — S0/0/0 R2 G0/0 — PC2।

@table
Device | Interface | IPv6 Address | Link-local
R1 | G0/0 | 2001:db8:acad:1::1/64 | fe80::1
R1 | S0/0/0 | 2001:db8:acad:12::1/64 | fe80::1
R2 | G0/0 | 2001:db8:acad:2::/64 eui-64 | fe80::2
R2 | S0/0/0 | 2001:db8:acad:12::2/64 | fe80::2
PC1 | NIC | SLAAC 2001:db8:acad:1::/64 | auto
PC2 | NIC | SLAAC 2001:db8:acad:2::/64 | auto

@step IPv6 address লেখা ও সংক্ষেপ
#purpose
লম্বা address ভুল ছাড়া লেখা ও পড়া।
#config
দুই নিয়ম:
1. প্রতিটা hextet-এর শুরুর 0 বাদ দেওয়া যায়: `0db8` → `db8`, `0001` → `1`।
2. পরপর একাধিক শূন্য hextet একবার `::` দিয়ে লেখা যায় (পুরো address-এ শুধু একবার)।

Full | Compressed
2001:0db8:acad:0001:0000:0000:0000:0001 | 2001:db8:acad:1::1
fe80:0000:0000:0000:0000:0000:0000:0001 | fe80::1
2001:0db8:0000:0000:abcd:0000:0000:1234 | 2001:db8::abcd:0:0:1234
0000:…:0001 (সব শূন্য শেষে 1) | ::1 (loopback)
#explain
তৃতীয় উদাহরণে দুই জায়গায় শূন্য আছে, `::` একবারই ব্যবহার করা যায়, তাই প্রথম (বড়) গ্রুপে দিলাম।
#expected
যেকোনো address সংক্ষেপ ও পূর্ণরূপে লিখতে পারবেন।

@step Address type ও prefix ভাগ
#purpose
কোন address কোথায় ব্যবহার হয়।
#config
Type | Prefix | কাজ
Global unicast | 2000::/3 (2xxx, 3xxx) | internet-এ route হয় (public)
Link-local | fe80::/10 | শুধু একই link-এ; প্রতিটা IPv6 interface-এ বাধ্যতামূলক
Unique local | fc00::/7 (fdxx) | private-এর মতো
Multicast | ff00::/8 | ff02::1 সব node, ff02::2 সব router
Loopback | ::1/128 | নিজে
#explain
2001:db8:acad::/48 থেকে: প্রথম 48 bit = ISP-র দেওয়া, পরের 16 bit = subnet ID (:1:, :2:, :12:), শেষ 64 bit = interface ID। অর্থাৎ ৬৫,৫৩৬টা /64 subnet!
#expected
Global, link-local ও multicast চিনতে পারবেন।

@step R1-এ IPv6 routing ও manual address
#purpose
Router-কে IPv6 packet forward করতে দেওয়া এবং interface-এ address।
#config
[[term title="R1 - IPv6"]]
R1(config)# ipv6 unicast-routing
R1(config)# interface g0/0
R1(config-if)# ipv6 address 2001:db8:acad:1::1/64
R1(config-if)# ipv6 address fe80::1 link-local
R1(config-if)# no shutdown
R1(config-if)# interface s0/0/0
R1(config-if)# ipv6 address 2001:db8:acad:12::1/64
R1(config-if)# ipv6 address fe80::1 link-local
R1(config-if)# clock rate 128000
R1(config-if)# no shutdown
[[/term]]
#explain
- `ipv6 unicast-routing` না দিলে router IPv6 forward করে না এবং **Router Advertisement পাঠায় না**, ফলে PC SLAAC পায় না।
- Link-local নিজে থেকেও তৈরি হয় (EUI-64/random); হাতে fe80::1 দিলে পড়া ও gateway হিসেবে ব্যবহার সহজ। একই router-এর সব interface-এ একই link-local থাকতে পারে কারণ এটা link-এর বাইরে যায় না।
#expected
`show ipv6 interface brief`-এ দুই interface up।

@step R2-এ EUI-64 address
#purpose
EUI-64 interface-এর MAC থেকে interface ID বানায়: MAC-এর মাঝে FFFE বসায় এবং ৭ম bit উল্টায়।
#config
[[term title="R2 - EUI-64"]]
R2(config)# ipv6 unicast-routing
R2(config)# interface g0/0
R2(config-if)# ipv6 address 2001:db8:acad:2::/64 eui-64
R2(config-if)# ipv6 address fe80::2 link-local
R2(config-if)# no shutdown
R2(config-if)# interface s0/0/0
R2(config-if)# ipv6 address 2001:db8:acad:12::2/64
R2(config-if)# ipv6 address fe80::2 link-local
R2(config-if)# no shutdown
R2(config-if)# end
R2# show ipv6 interface brief
GigabitEthernet0/0     [up/up]
    FE80::2
    2001:DB8:ACAD:2:2E0:F7FF:FE5A:1201
Serial0/0/0            [up/up]
    FE80::2
    2001:DB8:ACAD:12::2
[[/term]]
#explain
MAC 00E0.F75A.1201 → 00E0:F7**FF:FE**5A:1201 → ৭ম bit উল্টে 00 → **02** → `2E0:F7FF:FE5A:1201`।
#expected
G0/0-এ EUI-64 address।

@step PC-তে SLAAC
#purpose
Router-এর RA (Router Advertisement) থেকে PC নিজে prefix নিয়ে address বানায়, gateway হয় router-এর link-local।
#config
Packet Tracer → PC1 → Desktop → IP Configuration → **IPv6 Configuration: Automatic**।
[[term title="PC1"]]
C:\> ipv6config
   Link-local IPv6 Address.........: FE80::2D0:BAFF:FE1C:9A01
   IPv6 Address....................: 2001:DB8:ACAD:1:2D0:BAFF:FE1C:9A01
   Default Gateway.................: FE80::1
C:\> ping 2001:db8:acad:1::1
Reply from 2001:DB8:ACAD:1::1: bytes=32 time<1ms TTL=255
[[/term]]
#explain
- Gateway link-local (FE80::1), global নয়; এটাই IPv6-এর স্বাভাবিক আচরণ।
- DNS server দিতে চাইলে stateless DHCPv6 বা RA-এর RDNSS (Packet Tracer-এ সীমিত)।
#expected
PC1 ও PC2 নিজের subnet-এর address ও gateway পায়।

@step IPv6 static ও default route
#purpose
দুই LAN-এর মধ্যে routing।
#config
[[term title="R1 and R2 - IPv6 routes"]]
R1(config)# ipv6 route 2001:db8:acad:2::/64 2001:db8:acad:12::2
R2(config)# ipv6 route ::/0 s0/0/0 fe80::1
R1# show ipv6 route static
S   2001:DB8:ACAD:2::/64 [1/0]
     via 2001:DB8:ACAD:12::2
[[/term]]
#explain
Next hop | উদাহরণ | মন্তব্য
Global address | 2001:db8:acad:12::2 | recursive lookup
Exit interface + link-local | s0/0/0 fe80::1 | link-local হলে interface দিতে হবেই
শুধু interface | s0/0/0 | শুধু point-to-point serial-এ
- `::/0` = IPv6 default route।
- Floating static: শেষে distance দিন, যেমন `... 5`।
#expected
PC1 থেকে PC2 ping হয়।

@verify
[[term title="Verification"]]
R1# show ipv6 interface g0/0
GigabitEthernet0/0 is up, line protocol is up
  IPv6 is enabled, link-local address is FE80::1
  Global unicast address(es):
    2001:DB8:ACAD:1::1, subnet is 2001:DB8:ACAD:1::/64
  Joined group address(es):
    FF02::1
    FF02::2
    FF02::1:FF00:1
R1# show ipv6 neighbors
IPv6 Address                              Age Link-layer Addr State Interface
FE80::2D0:BAFF:FE1C:9A01                    0 00d0.ba1c.9a01  REACH Gi0/0
R1# ping 2001:db8:acad:12::2
!!!!!
[[/term]]
[[term title="PC1 to PC2"]]
C:\> tracert 2001:db8:acad:2:20a:41ff:fe3b:7702
  1   0 ms   2001:DB8:ACAD:1::1
  2   1 ms   2001:DB8:ACAD:12::2
  3   1 ms   2001:DB8:ACAD:2:20A:41FF:FE3B:7702
[[/term]]
- FF02::2 group = router চিহ্নিত; FF02::1:FF00:1 = solicited-node multicast (ARP-এর বদলে NDP)।
- `show ipv6 neighbors` = IPv6-এর ARP table।

@trouble
Problem | Cause | Fix
PC global address পায় না | router-এ `ipv6 unicast-routing` নেই | global config-এ দিন
Link-local next hop দিয়ে route error | exit interface দেওয়া হয়নি | `ipv6 route ::/0 s0/0/0 fe80::1`
"% Invalid input" address-এ | `::` দুবার বা ভুল hex | সংক্ষেপ নিয়ম দেখুন
এক দিক ping হয় অন্য দিক না | ফেরার route নেই | অপর router-এও route
PC-র gateway খালি | RA আসে না, interface shutdown | `no shutdown`, `ipv6 nd ra suppress` নেই তো দেখুন

@summary
IPv6 address সংক্ষেপ ও type চিনলাম, router-এ unicast-routing চালু করে manual, link-local ও EUI-64 address দিলাম, PC-তে SLAAC দিয়ে address পেলাম, IPv6 static ও default route দিয়ে দুই LAN যুক্ত করে show ipv6 command দিয়ে যাচাই করলাম।

@outcomes
- IPv6 address সংক্ষেপ ও বিশ্লেষণ করতে পারবেন
- Global, link-local ও EUI-64 address configure করতে পারবেন
- SLAAC-এর কাজ ব্যাখ্যা করতে পারবেন
- IPv6 static/default route দিতে ও যাচাই করতে পারবেন

@practice
1. MAC 0060.2F3A.4B5C থেকে EUI-64 interface ID হাতে বের করুন। (উত্তর: 260:2FFF:FE3A:4B5C)
2. R1–R2 link-এ backup হিসেবে আরেকটা link দিয়ে floating IPv6 static route বানান।
3. দুই router-এ OSPFv3 চালান (CCNP Lab 4) এবং static route মুছে দিন।

@seo
description: CCNA Lab 11 বাংলায়: IPv6 address সংক্ষেপ, global unicast, link-local, EUI-64, SLAAC, ipv6 unicast-routing, IPv6 static ও default route – Cisco CLI step-by-step।
keywords: IPv6 bangla, CCNA IPv6 lab, EUI-64, SLAAC, IPv6 static route, link-local address, ipv6 unicast-routing, CCNA lab bangla
LAB,
];
