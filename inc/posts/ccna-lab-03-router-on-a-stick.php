<?php
return [
    'title'   => 'CCNA Lab 5: Inter-VLAN Routing – Router-on-a-Stick Configuration (Step-by-Step)',
    'cat'     => 'ccna',
    'date'    => '2026-09-07',
    'level'   => 'Beginner to intermediate',
    'time'    => '30 min lab',
    'image'   => '/images/blog/ccna-lab-03-router-on-a-stick.svg',
    'summary' => 'একটা router port-এ sub-interface তৈরি করে VLAN 10 আর VLAN 20-এর মধ্যে communication চালু করা, এবং layer 3 switch দিয়ে একই কাজ কীভাবে হয় তা দেখা।',
    'lab'     => <<<'LAB'
@overview
VLAN আলাদা রাখে, কিন্তু বাস্তবে Sales-এর লোকেরও Accounts-এর shared printer বা server লাগে। VLAN-এর মধ্যে traffic পাঠাতে **routing** লাগে। **Router-on-a-stick** পদ্ধতিতে router-এর একটা physical port-কে কয়েকটা **sub-interface**-এ ভাগ করা হয়, প্রতিটা VLAN-এর জন্য একটা।

@scenario
Lab 4-এর office-এ Sales (VLAN 10) আর Accounts (VLAN 20) আলাদা আছে। এখন Accounts-এর printer Sales-কেও ব্যবহার করতে হবে। Office-এর একটাই router (**R1**) আছে, যার একটা port free। নতুন router না কিনে এই এক port দিয়েই দুই VLAN-এর routing করতে হবে।

@objectives
- Switch থেকে router পর্যন্ত trunk তৈরি করা
- Router-এ 802.1Q sub-interface তৈরি করা
- প্রতিটা VLAN-এর gateway IP সেট করা
- VLAN-এর মধ্যে ping ও traceroute দিয়ে routing verify করা
- Layer 3 switch-এ SVI দিয়ে একই কাজ বোঝা

@requirements
- Cisco Packet Tracer বা real router (ISR) + Catalyst 2960 switch
- ২টা PC
- Lab 4-এর VLAN 10, 20, 99 আগে থেকে তৈরি

@topology
R1-এর **G0/0** port switch-এর **Gi0/1**-এ trunk হিসেবে যুক্ত। PC1 (VLAN 10) Fa0/1-এ আর PC2 (VLAN 20) Fa0/2-এ।

@table
Device | Interface | IP Address | Subnet Mask | Gateway | Role
R1 | G0/0.10 | 192.168.10.1 | 255.255.255.0 | – | VLAN 10 gateway
R1 | G0/0.20 | 192.168.20.1 | 255.255.255.0 | – | VLAN 20 gateway
R1 | G0/0.99 | – | – | – | Native VLAN
PC1 | NIC | 192.168.10.10 | 255.255.255.0 | 192.168.10.1 | Sales PC
PC2 | NIC | 192.168.20.10 | 255.255.255.0 | 192.168.20.1 | Accounts PC

@step Switch-এর router-মুখী port-কে trunk করা
#purpose
Router-কে সব VLAN-এর traffic পেতে হবে, তাই switch আর router-এর মধ্যের link trunk হতে হবে।
#config
[[term title="SW1 - trunk to R1"]]
SW1(config)# interface g0/1
SW1(config-if)# description Trunk to R1
SW1(config-if)# switchport mode trunk
SW1(config-if)# switchport trunk native vlan 99
SW1(config-if)# switchport trunk allowed vlan 10,20,99
SW1(config-if)# end
[[/term]]
#explain
Trunk প্রতিটা frame-এ VLAN tag লাগায়, ফলে router বুঝতে পারে কোন frame কোন sub-interface-এ যাবে।
#expected
`show interfaces trunk`-এ Gi0/1 trunking দেখাবে।

@step Router-এর physical interface চালু করা
#purpose
Sub-interface কাজ করার জন্য মূল physical interface "up" থাকতে হবে। মূল interface-এ কোনো IP দেবেন না।
#config
[[term title="R1 - physical interface"]]
R1# configure terminal
R1(config)# interface g0/0
R1(config-if)# no shutdown
R1(config-if)# exit
[[/term]]
#explain
`no shutdown` শুধু physical port-এ দিলেই সব sub-interface চালু হয়।
#expected
`%LINK-5-CHANGED: Interface GigabitEthernet0/0, changed state to up`

@step প্রতিটা VLAN-এর জন্য sub-interface তৈরি করা
#purpose
প্রতিটা sub-interface একটা VLAN-এর **default gateway** হিসেবে কাজ করবে।
#config
[[term title="R1 - sub-interfaces"]]
R1(config)# interface g0/0.10
R1(config-subif)# description Gateway VLAN 10 Sales
R1(config-subif)# encapsulation dot1Q 10
R1(config-subif)# ip address 192.168.10.1 255.255.255.0
R1(config-subif)# interface g0/0.20
R1(config-subif)# description Gateway VLAN 20 Accounts
R1(config-subif)# encapsulation dot1Q 20
R1(config-subif)# ip address 192.168.20.1 255.255.255.0
R1(config-subif)# interface g0/0.99
R1(config-subif)# encapsulation dot1Q 99 native
R1(config-subif)# end
R1# copy running-config startup-config
[[/term]]
#explain
- `interface g0/0.10` → g0/0-এর sub-interface ".10" (নম্বর যেকোনো হতে পারে, তবে VLAN নম্বর দিলে বোঝা সহজ)।
- `encapsulation dot1Q 10` → এই sub-interface VLAN 10-এর tag-যুক্ত frame নেবে। **এটাই আসল বিষয়**, sub-interface নম্বর নয়।
- `ip address` → ওই VLAN-এর PC-দের gateway।
- `dot1Q 99 native` → native VLAN-এর untagged frame।
#expected
`show ip interface brief`-এ G0/0.10 ও G0/0.20 "up up" দেখাবে।

@step PC-তে সঠিক default gateway দেওয়া
#purpose
অন্য subnet-এ পাঠাতে PC নিজের gateway-এ packet পাঠায়। ভুল gateway মানে inter-VLAN traffic হবে না।
#config
PC1: gateway **192.168.10.1**, PC2: gateway **192.168.20.1** (Desktop → IP Configuration)।
#explain
প্রতিটা VLAN-এর gateway হলো router-এর সেই VLAN-এর sub-interface IP।
#expected
`ipconfig`-এ Default Gateway সঠিক দেখাবে।

@step (Optional) Layer 3 switch দিয়ে একই কাজ
#purpose
বড় office-এ core switch নিজেই VLAN-এর মধ্যে routing করে (hardware-এ, অনেক দ্রুত)। এটা জানা জরুরি।
#config
[[term title="Core switch - SVIs"]]
CORE(config)# ip routing
CORE(config)# interface vlan 10
CORE(config-if)# ip address 192.168.10.1 255.255.255.0
CORE(config-if)# no shutdown
CORE(config-if)# interface vlan 20
CORE(config-if)# ip address 192.168.20.1 255.255.255.0
CORE(config-if)# no shutdown
[[/term]]
#explain
- `ip routing` → layer 3 switch-এ routing চালু করে।
- `interface vlan 10` → VLAN 10-এর জন্য virtual gateway (SVI)।
#expected
একই PC configuration দিয়ে VLAN-এর মধ্যে ping হবে, router ছাড়াই।

@verify
**১. Sub-interface ও connected route:**
[[term title="R1 - interfaces and routes"]]
R1# show ip interface brief
Interface              IP-Address      OK? Method Status                Protocol
GigabitEthernet0/0     unassigned      YES unset  up                    up
GigabitEthernet0/0.10  192.168.10.1    YES manual up                    up
GigabitEthernet0/0.20  192.168.20.1    YES manual up                    up
GigabitEthernet0/0.99  unassigned      YES unset  up                    up
R1# show ip route connected
C        192.168.10.0/24 is directly connected, GigabitEthernet0/0.10
C        192.168.20.0/24 is directly connected, GigabitEthernet0/0.20
[[/term]]
**২. PC1 থেকে PC2-তে traceroute:** প্রথম hop হিসেবে router দেখালে বুঝবেন routing হচ্ছে।
[[term title="PC1 - tracert"]]
C:\> tracert -d 192.168.20.10
  1    <1 ms    <1 ms    <1 ms  192.168.10.1
  2     1 ms    <1 ms    <1 ms  192.168.20.10
Trace complete.
[[/term]]
**Lab সফল যদি:** PC1 থেকে PC2 ping সফল হয় এবং traceroute-এ 192.168.10.1 প্রথম hop হয়।

@trouble
Problem | Possible Cause | Solution
Inter-VLAN ping হয় না | PC-র gateway ভুল | PC1 → 192.168.10.1, PC2 → 192.168.20.1
Sub-interface down | Physical g0/0 shutdown | `interface g0/0` → `no shutdown`
একটা VLAN কাজ করে, অন্যটা না | `encapsulation dot1Q` নম্বর ভুল | VLAN নম্বরের সাথে মিলিয়ে দিন
কোনো VLAN-ই কাজ করে না | Switch port access mode-এ | Switch-এর g0/1-এ `switchport mode trunk`

@summary
আমরা switch থেকে router পর্যন্ত trunk তৈরি করেছি এবং R1-এর একটা port-কে VLAN 10, 20 ও native 99-এর sub-interface-এ ভাগ করেছি। প্রতিটা sub-interface সেই VLAN-এর gateway। এতে Sales আর Accounts নিয়ন্ত্রিতভাবে একে অপরের সাথে কথা বলতে পারছে। Layer 3 switch-এ SVI দিয়ে একই কাজ কীভাবে হয় তাও দেখেছি।

@outcomes
- Router-on-a-stick design বুঝবেন এবং configure করতে পারবেন
- 802.1Q sub-interface ও `encapsulation dot1Q` ব্যবহার করতে পারবেন
- Layer 3 switch-এ SVI দিয়ে inter-VLAN routing করতে পারবেন
- Traceroute দিয়ে routing path verify করতে পারবেন

@practice
- VLAN 30 (HR, 192.168.30.0/24) যোগ করে R1-এ নতুন sub-interface দিন।
- R1-এ DHCP pool বানিয়ে প্রতিটা VLAN-এর PC-কে auto IP দিন (Lab 8 দেখুন)।
- একই topology layer 3 switch দিয়ে বানিয়ে দুটো পদ্ধতির পার্থক্য লিখুন।

@seo
description: Router-on-a-stick দিয়ে Cisco inter-VLAN routing বাংলায় step-by-step: sub-interface, encapsulation dot1Q, trunk ও layer 3 switch SVI। CCNA lab।
keywords: router on a stick, inter-VLAN routing, Cisco sub-interface, dot1Q, CCNA lab, Layer 3 switch SVI
LAB,
];
