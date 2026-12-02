<?php
return [
    'title'   => 'CCNA Lab 26: Capstone Review – VLAN, Trunk, Inter-VLAN, OSPF, DHCP, NAT ও ACL একসাথে',
    'cat'     => 'ccna',
    'date'    => '2026-12-14',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/ccna-lab-capstone-review.svg',
    'summary' => 'পুরো CCNA একসাথে: VLAN ও 802.1Q trunk, L3 switch দিয়ে inter-VLAN routing ও DHCP, edge router-এ OSPF, NAT/PAT ও ACL, SSH ও port security – একটা ছোট enterprise network শূন্য থেকে দাঁড় করিয়ে end-to-end যাচাই।',
    'lab'     => <<<'LAB'
@overview
এটি CCNA series-এর capstone – আগের সব lab-এর feature একটা network-এ জুড়ে একটা সম্পূর্ণ, কাজ-করা enterprise বানানো।

@scenario
একটা অফিস: দুই VLAN (Sales 10, Accounts 20), একটা core L3 switch যা rout করে ও DHCP দেয়, একটা edge router যা OSPF চালায়, internet-এ NAT করে এবং ACL দিয়ে নিয়ন্ত্রণ করে।

@objectives
- VLAN, trunk, inter-VLAN (SVI)
- DHCP (L3 switch)
- OSPF (switch ↔ router)
- NAT/PAT (internet)
- ACL ও SSH/port security

@requirements
- Edge router R1, L3 switch DSW1, access switch ASW1/2, PC, internet
- আগের সব lab-এর ধারণা

@topology
PC → ASW → DSW1 (SVI, DHCP, OSPF) → R1 (OSPF, NAT, ACL) → Internet।

@table
Item | Value
VLAN 10 | Sales 192.168.10.0/24
VLAN 20 | Accounts 192.168.20.0/24
R1-DSW link | 10.0.0.0/30 (OSPF area 0)
NAT | PAT on R1 G0/1 (internet)

@step VLAN, trunk ও inter-VLAN (DSW1)
#purpose
Segment তৈরি ও তাদের মধ্যে routing।
#config
[[term title="DSW1 - vlan + SVI"]]
DSW1(config)# vlan 10
DSW1(config)# vlan 20
DSW1(config)# interface range gi1/0/1 - 2
DSW1(config-if-range)# switchport trunk encapsulation dot1q
DSW1(config-if-range)# switchport mode trunk
DSW1(config)# ip routing
DSW1(config)# interface vlan 10
DSW1(config-if)# ip address 192.168.10.1 255.255.255.0
DSW1(config)# interface vlan 20
DSW1(config-if)# ip address 192.168.20.1 255.255.255.0
[[/term]]
#explain
`ip routing` + SVI → L3 switch VLAN-এর মধ্যে rout করে (router-on-a-stick লাগে না)।
#expected
দুই VLAN পরস্পর ping করে।

@step DHCP (DSW1)
#purpose
Client-দের auto IP।
#config
[[term title="DSW1 - dhcp"]]
DSW1(config)# ip dhcp excluded-address 192.168.10.1 192.168.10.10
DSW1(config)# ip dhcp pool SALES
DSW1(dhcp-config)# network 192.168.10.0 255.255.255.0
DSW1(dhcp-config)# default-router 192.168.10.1
DSW1(dhcp-config)# dns-server 8.8.8.8
[[/term]]
#explain
L3 switch নিজে DHCP দিতে পারে; প্রতি VLAN-এর জন্য pool।
#expected
PC DHCP-তে IP পায়।

@step OSPF (DSW1 ↔ R1)
#purpose
LAN subnet-গুলো R1-কে জানানো ও default পাওয়া।
#config
[[term title="OSPF"]]
DSW1(config)# interface gi1/0/24
DSW1(config-if)# no switchport
DSW1(config-if)# ip address 10.0.0.2 255.255.255.252
DSW1(config)# router ospf 1
DSW1(config-router)# network 192.168.10.0 0.0.0.255 area 0
DSW1(config-router)# network 192.168.20.0 0.0.0.255 area 0
DSW1(config-router)# network 10.0.0.0 0.0.0.3 area 0
DSW1(config-router)# passive-interface default
DSW1(config-router)# no passive-interface gi1/0/24
! R1:
R1(config)# router ospf 1
R1(config-router)# network 10.0.0.0 0.0.0.3 area 0
R1(config-router)# default-information originate
[[/term]]
#explain
DSW1 LAN route OSPF-এ দেয়; R1 default route ছড়ায় → LAN internet-এর পথ পায়।
#expected
R1-এ LAN route, DSW1-এ default route।

@step NAT/PAT ও ACL/SSH
#purpose
Internet access, নিরাপত্তা ও secure management।
#config
[[term title="R1 - NAT + ACL + SSH"]]
R1(config)# interface g0/0
R1(config-if)# ip nat inside
R1(config)# interface g0/1
R1(config-if)# ip nat outside
R1(config)# access-list 1 permit 192.168.0.0 0.0.255.255
R1(config)# ip nat inside source list 1 interface g0/1 overload
! ACL: Accounts-কে Sales-এ যেতে না দেওয়া (উদাহরণ)
R1(config)# ip access-list extended ACCT-LIMIT
R1(config-ext-nacl)# deny ip 192.168.20.0 0.0.0.255 192.168.10.0 0.0.0.255
R1(config-ext-nacl)# permit ip any any
! SSH:
R1(config)# ip domain-name office.local
R1(config)# crypto key generate rsa modulus 2048
R1(config)# line vty 0 4
R1(config-line)# transport input ssh
R1(config-line)# login local
[[/term]]
#explain
PAT অনেক private IP-কে এক public IP-তে অনুবাদ করে; ACL traffic নিয়ন্ত্রণ; SSH নিরাপদ management।
#expected
LAN internet পায়, ACL কাজ করে, SSH দিয়ে R1-এ login।

@verify
[[term title="end-to-end verify"]]
PC(Sales)> ipconfig            ! DHCP IP
PC(Sales)> ping 8.8.8.8        ! internet (NAT)
R1# show ip nat translations
R1# show ip route ospf
DSW1# show ip route | include O\*
[[/term]]
**Lab সফল যদি:** দুই VLAN-এর PC DHCP পায়, পরস্পর ও internet-এ পৌঁছায় (ACL অনুযায়ী), OSPF route শেখে ও SSH কাজ করে।

@trouble
Problem | সন্দেহ | সমাধান
Inter-VLAN হয় না | ip routing/SVI | `ip routing`, SVI up
Internet যায় না | NAT/default | NAT inside/outside, default route
LAN route নেই R1-এ | OSPF network/area | network statement মিলান
SSH হয় না | key/vty | rsa key, transport input ssh

@summary
VLAN/trunk, inter-VLAN (SVI), DHCP, OSPF, NAT/PAT, ACL ও SSH একসাথে জুড়ে একটা সম্পূর্ণ enterprise network দাঁড় করিয়ে end-to-end যাচাই করলাম – এটিই CCNA series-এর সমাপ্তি।

@outcomes
- একাধিক feature এক network-এ জুড়তে পারবেন
- End-to-end connectivity যাচাই করবেন
- বাস্তব enterprise topology বানাতে পারবেন

@practice
- VLAN 30 (IT) যোগ করে rout ও DHCP দিন।
- Guest VLAN-কে ACL দিয়ে internal সব block করুন।
- R1-এ port security ও NTP যোগ করুন (Lab 14, 17)।

@seo
description: CCNA Lab 26 বাংলায়: capstone — VLAN, trunk, inter-VLAN SVI, DHCP, OSPF, NAT/PAT, ACL ও SSH একসাথে একটা enterprise network – সম্পূর্ণ CCNA review।
keywords: ccna capstone bangla, vlan trunk inter-vlan, ospf nat acl, l3 switch dhcp, enterprise network, ccna review
LAB,
];
