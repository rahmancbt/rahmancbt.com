<?php
return [
    'title'   => 'CCNA Lab 12: Layer 3 Switch দিয়ে Inter-VLAN Routing (SVI) ও DHCP Relay (ip helper-address)',
    'cat'     => 'ccna',
    'date'    => '2026-09-24',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccna-lab-l3-switch-dhcp-relay.svg',
    'summary' => 'Router-on-a-stick-এর বদলে multilayer switch-এ SVI দিয়ে VLAN-এর মধ্যে wire-speed routing, ip routing, routed port, এবং আলাদা VLAN-এ থাকা কেন্দ্রীয় DHCP server থেকে ip helper-address দিয়ে সব VLAN-এ IP দেওয়া।',
    'lab'     => <<<'LAB'
@overview
CCNA Lab 5-এ router-on-a-stick দিয়ে VLAN-এর মধ্যে routing করেছিলাম: সব traffic একটা router port দিয়ে যায়, ফলে bottleneck। বাস্তব office/campus-এ distribution layer-এ থাকে **multilayer (Layer 3) switch**: প্রতিটা VLAN-এর জন্য একটা **SVI** (Switch Virtual Interface) এবং hardware-এ routing।

DHCP broadcast router/L3 switch পার হয় না। কেন্দ্রীয় DHCP server অন্য VLAN-এ থাকলে **DHCP relay** (`ip helper-address`) broadcast-কে unicast করে server-এ পাঠায়।

@scenario
Office-এ Sales (VLAN 10) ও Accounts (VLAN 20)। Server room-এ একটা Windows/Linux DHCP server (VLAN 99, 10.99.0.10) সব VLAN-এ address দেয়। DSW1 (3650/3560) সব VLAN-এর gateway, ASW1 access switch।

@objectives
- L3 switch-এ VLAN ও SVI
- `ip routing` চালু করা
- Access switch-এর সাথে trunk
- Routed port (`no switchport`) uplink
- DHCP server-এ প্রতিটা VLAN-এর scope
- `ip helper-address` দিয়ে relay
- যাচাই: show ip route, DHCP binding, ping

@requirements
- Packet Tracer: ১টা 3650/3560 multilayer switch, ১টা 2960, ১টা server, ২টা PC
- CCNA Lab 4 (VLAN/trunk) ও Lab 5 (router-on-a-stick)

@topology
DSW1 G1/0/1 trunk → ASW1 → PC Sales (VLAN 10, Fa0/1), PC Accounts (VLAN 20, Fa0/2)। DSW1 G1/0/24 → DHCP server (VLAN 99)।

@table
VLAN | Name | SVI (gateway) | DHCP pool on server
10 | SALES | 192.168.10.1/24 | 192.168.10.100–200
20 | ACCOUNTS | 192.168.20.1/24 | 192.168.20.100–200
99 | SERVERS | 10.99.0.1/24 | server static 10.99.0.10

@step DSW1-এ VLAN ও ip routing
#purpose
L3 switch-এ default-এ routing বন্ধ থাকে।
#config
[[term title="DSW1 - VLANs and routing"]]
Switch(config)# hostname DSW1
DSW1(config)# vlan 10
DSW1(config-vlan)# name SALES
DSW1(config-vlan)# vlan 20
DSW1(config-vlan)# name ACCOUNTS
DSW1(config-vlan)# vlan 99
DSW1(config-vlan)# name SERVERS
DSW1(config-vlan)# exit
DSW1(config)# ip routing
[[/term]]
#explain
`ip routing` ছাড়া SVI-গুলোতে IP থাকলেও switch এক VLAN থেকে অন্য VLAN-এ packet পাঠাবে না।
#expected
`show vlan brief`-এ তিনটা VLAN।

@step SVI তৈরি (VLAN-এর gateway)
#purpose
প্রতিটা VLAN-এর জন্য একটা virtual Layer 3 interface।
#config
[[term title="DSW1 - SVIs"]]
DSW1(config)# interface vlan 10
DSW1(config-if)# ip address 192.168.10.1 255.255.255.0
DSW1(config-if)# no shutdown
DSW1(config-if)# interface vlan 20
DSW1(config-if)# ip address 192.168.20.1 255.255.255.0
DSW1(config-if)# no shutdown
DSW1(config-if)# interface vlan 99
DSW1(config-if)# ip address 10.99.0.1 255.255.255.0
DSW1(config-if)# no shutdown
[[/term]]
#explain
SVI তখনই up/up হয় যখন ঐ VLAN-এ অন্তত একটা active port (access বা trunk) আছে এবং VLAN database-এ VLAN আছে।
#expected
Port যুক্ত হলে SVI up/up।

@step Trunk ও server port
#purpose
ASW1-এর সাথে VLAN 10, 20 বহন এবং server-কে VLAN 99-এ রাখা।
#config
[[term title="DSW1 - trunk and server port"]]
DSW1(config)# interface g1/0/1
DSW1(config-if)# switchport mode trunk
DSW1(config-if)# switchport trunk allowed vlan 10,20
DSW1(config-if)# interface g1/0/24
DSW1(config-if)# switchport mode access
DSW1(config-if)# switchport access vlan 99
DSW1(config-if)# spanning-tree portfast
[[/term]]
[[term title="ASW1 - access and trunk"]]
ASW1(config)# vlan 10
ASW1(config-vlan)# vlan 20
ASW1(config-vlan)# exit
ASW1(config)# interface g0/1
ASW1(config-if)# switchport mode trunk
ASW1(config-if)# interface fa0/1
ASW1(config-if)# switchport mode access
ASW1(config-if)# switchport access vlan 10
ASW1(config-if)# interface fa0/2
ASW1(config-if)# switchport mode access
ASW1(config-if)# switchport access vlan 20
[[/term]]
#explain
3650-এ trunk-এ encapsulation আপনাআপনি 802.1Q। পুরনো 3560-এ আগে `switchport trunk encapsulation dot1q` দিতে হয়।
#expected
`show interfaces trunk`-এ VLAN 10,20 forwarding।

@step DHCP server-এ scope
#purpose
একটা server সব VLAN-এর address দেবে; প্রতিটা VLAN-এর জন্য আলাদা pool, সঠিক gateway সহ।
#config
Packet Tracer → Server → Services → DHCP → On। Server-এর নিজের IP 10.99.0.10/24, gateway 10.99.0.1। তারপর দুটো pool:

Pool | Default gateway | DNS | Start IP | Mask | Max users
SALES | 192.168.10.1 | 10.99.0.10 | 192.168.10.100 | 255.255.255.0 | 100
ACCOUNTS | 192.168.20.1 | 10.99.0.10 | 192.168.20.100 | 255.255.255.0 | 100
#explain
- Server জানে কোন pool দেবে relay agent-এর **giaddr** (যে SVI থেকে request এসেছে, যেমন 192.168.10.1) দেখে।
- Server-এর gateway দেওয়া জরুরি, নাহলে উত্তর অন্য subnet-এ ফেরত যাবে না।
#expected
দুটো pool তৈরি।

@step ip helper-address দিয়ে DHCP relay
#purpose
PC-র DHCP Discover (broadcast) SVI-তে আটকে যায়; helper-address সেটাকে server-এ unicast করে।
#config
[[term title="DSW1 - DHCP relay"]]
DSW1(config)# interface vlan 10
DSW1(config-if)# ip helper-address 10.99.0.10
DSW1(config-if)# interface vlan 20
DSW1(config-if)# ip helper-address 10.99.0.10
DSW1(config-if)# end
[[/term]]
#explain
- Helper শুধু **client-এর VLAN-এর SVI-তে**, server-এর VLAN-এ নয়।
- `ip helper-address` DHCP ছাড়াও কিছু UDP broadcast (TFTP, DNS, NetBIOS ইত্যাদি) forward করে।
#expected
PC-তে DHCP চালু করলে সঠিক VLAN-এর address পায়।

@step Routed port (ঐচ্ছিক uplink)
#purpose
DSW1 থেকে core router/firewall-এ uplink সাধারণত switchport নয়, routed port।
#config
[[term title="DSW1 - routed uplink and default route"]]
DSW1(config)# interface g1/0/23
DSW1(config-if)# no switchport
DSW1(config-if)# ip address 10.0.0.2 255.255.255.252
DSW1(config-if)# exit
DSW1(config)# ip route 0.0.0.0 0.0.0.0 10.0.0.1
[[/term]]
#explain
`no switchport` port-টাকে router interface বানায়; কোনো VLAN-এর অংশ নয়, STP-ও চলে না।
#expected
DSW1-এর default route internet router-এর দিকে।

@verify
[[term title="DSW1 - verification"]]
DSW1# show ip route
Gateway of last resort is 10.0.0.1 to network 0.0.0.0
C        10.99.0.0/24 is directly connected, Vlan99
C        192.168.10.0/24 is directly connected, Vlan10
C        192.168.20.0/24 is directly connected, Vlan20
S*    0.0.0.0/0 [1/0] via 10.0.0.1
DSW1# show ip interface brief | include Vlan
Vlan10                 192.168.10.1    YES manual up                    up
Vlan20                 192.168.20.1    YES manual up                    up
Vlan99                 10.99.0.1       YES manual up                    up
DSW1# show running-config interface vlan 10
interface Vlan10
 ip address 192.168.10.1 255.255.255.0
 ip helper-address 10.99.0.10
[[/term]]
[[term title="PC Sales"]]
C:\> ipconfig
   IPv4 Address......................: 192.168.10.100
   Default Gateway...................: 192.168.10.1
C:\> ping 192.168.20.100
Reply from 192.168.20.100: bytes=32 time<1ms TTL=127
[[/term]]

@trouble
Problem | Cause | Fix
SVI down/down | VLAN নেই বা ঐ VLAN-এ active port নেই | VLAN তৈরি, trunk/access port up
VLAN-এর মধ্যে ping যায় না | `ip routing` নেই বা PC-র gateway ভুল | `ip routing`, gateway = SVI IP
PC 169.254.x.x পায় | helper নেই, server-এর gateway নেই, pool নেই | SVI-তে helper, server gateway 10.99.0.1
ভুল subnet-এর IP পায় | pool-এর gateway/নাম ভুল | pool-এর default gateway SVI-র সাথে মিলান
Trunk হয় না 3560-এ | encapsulation দেওয়া হয়নি | `switchport trunk encapsulation dot1q`

@summary
L3 switch-এ VLAN, `ip routing` ও SVI দিয়ে inter-VLAN routing করলাম, trunk ও server port দিলাম, একটা কেন্দ্রীয় DHCP server-এ প্রতিটা VLAN-এর pool বানিয়ে `ip helper-address` দিয়ে relay করলাম এবং routed uplink ও default route দিলাম।

@outcomes
- Router-on-a-stick ও SVI-ভিত্তিক routing-এর তুলনা করতে পারবেন
- Multilayer switch-এ SVI, routed port ও ip routing configure করতে পারবেন
- DHCP relay কীভাবে কাজ করে ব্যাখ্যা ও configure করতে পারবেন

@practice
1. VLAN 30 (GUEST) যোগ করুন: SVI, helper, DHCP pool এবং ACL দিয়ে GUEST থেকে অন্য VLAN-এ যাওয়া বন্ধ (Lab 9)।
2. Server বন্ধ রেখে PC-র DHCP চেষ্টা করুন, তারপর `debug ip dhcp server packet` (router-এ DHCP হলে) দিয়ে প্রক্রিয়া দেখুন।
3. DSW1-এ DHCP server (`ip dhcp pool`) চালিয়ে relay-ছাড়া design-এর সাথে তুলনা করুন।

@seo
description: CCNA Lab 12 বাংলায়: Layer 3 switch SVI inter-VLAN routing, ip routing, routed port, DHCP relay ip helper-address ও কেন্দ্রীয় DHCP server – Cisco CLI step-by-step।
keywords: SVI inter-VLAN routing, Layer 3 switch Cisco, ip helper-address, DHCP relay CCNA, routed port no switchport, multilayer switch bangla, CCNA lab bangla
LAB,
];
