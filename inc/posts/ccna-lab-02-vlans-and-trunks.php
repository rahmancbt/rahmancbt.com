<?php
return [
    'title'   => 'CCNA Lab 4: Cisco VLAN ও 802.1Q Trunk Configuration (দুই Switch, Step-by-Step)',
    'cat'     => 'ccna',
    'date'    => '2026-09-04',
    'level'   => 'Beginner',
    'time'    => '35 min lab',
    'image'   => '/images/blog/ccna-lab-02-vlans-and-trunks.svg',
    'summary' => 'একটা office network-কে Sales আর Accounts VLAN-এ ভাগ করা, দুই switch-এর মধ্যে 802.1Q trunk তৈরি করা এবং প্রতিটা department যেন শুধু নিজের traffic দেখে তা verify করা।',
    'lab'     => <<<'LAB'
@overview
**VLAN (Virtual LAN)** দিয়ে একটা physical switch-কে কয়েকটা আলাদা switch-এর মতো ভাগ করা যায়। প্রতিটা department নিজের VLAN-এ থাকলে এক department-এর broadcast বা virus অন্য department-এ যায় না। দুই switch-এর মধ্যে সব VLAN-এর traffic একটা link দিয়ে পাঠাতে **trunk** লাগে।

এই lab-এ আপনি VLAN তৈরি, port assign, 802.1Q trunk আর native VLAN configure করা শিখবেন।

@scenario
একটা office-এর দুই তলায় দুটো switch (**SW1**, **SW2**)। দুই তলাতেই Sales ও Accounts-এর লোক বসে। Management চায়:

- Sales আর Accounts-এর computer আলাদা network-এ থাকবে (security ও performance-এর জন্য)।
- একই department-এর লোক দুই তলায় থাকলেও একে অপরের সাথে কথা বলতে পারবে।
- দুই switch-এর মধ্যে শুধু একটা cable থাকবে।

@objectives
- Switch-এ VLAN তৈরি ও নাম দেওয়া
- Access port-কে নির্দিষ্ট VLAN-এ assign করা
- দুই switch-এর মধ্যে 802.1Q trunk তৈরি করা
- Native VLAN পরিবর্তন করা ও allowed VLAN সীমিত করা
- VLAN isolation test করা

@requirements
- Cisco Packet Tracer অথবা দুটো Catalyst 2960 switch
- ৪টা PC
- Straight-through cable (PC-switch) ও crossover/auto-MDIX link (switch-switch)
- CCNA Lab 3-এর basic CLI জ্ঞান

@topology
SW1 আর SW2 **Gi0/1** port দিয়ে trunk link-এ যুক্ত। প্রতিটা switch-এর **Fa0/1**-এ Sales PC আর **Fa0/2**-এ Accounts PC।

Device | Role | Connection
SW1 | ১ম তলার access switch | Gi0/1 → SW2 (trunk), Fa0/1 → PC1, Fa0/2 → PC2
SW2 | ২য় তলার access switch | Gi0/1 → SW1 (trunk), Fa0/1 → PC3, Fa0/2 → PC4

@table
Device | Interface | IP Address | Subnet Mask | VLAN | Role
PC1 | NIC → SW1 Fa0/1 | 192.168.10.11 | 255.255.255.0 | 10 SALES | Sales user
PC2 | NIC → SW1 Fa0/2 | 192.168.20.11 | 255.255.255.0 | 20 ACCOUNTS | Accounts user
PC3 | NIC → SW2 Fa0/1 | 192.168.10.12 | 255.255.255.0 | 10 SALES | Sales user
PC4 | NIC → SW2 Fa0/2 | 192.168.20.12 | 255.255.255.0 | 20 ACCOUNTS | Accounts user
SW1/SW2 | Gi0/1 | – | – | Trunk, native 99 | Inter-switch link

@step VLAN তৈরি করা (দুই switch-এই)
#purpose
Port-কে কোনো VLAN-এ দেওয়ার আগে VLAN-টা switch-এ থাকতে হবে। দুই switch-এ একই VLAN number থাকতে হবে, নাহলে trunk সেই VLAN-এর traffic বহন করবে না।
#config
[[term title="SW1 - create VLANs (SW2-তেও একই)"]]
SW1# configure terminal
SW1(config)# vlan 10
SW1(config-vlan)# name SALES
SW1(config-vlan)# vlan 20
SW1(config-vlan)# name ACCOUNTS
SW1(config-vlan)# vlan 99
SW1(config-vlan)# name NATIVE
SW1(config-vlan)# exit
[[/term]]
#explain
- `vlan 10` → VLAN 10 তৈরি করে এবং VLAN config mode-এ ঢোকে।
- `name SALES` → VLAN-এর নাম; troubleshooting-এ চেনা সহজ।
- VLAN 99 আমরা **native VLAN** হিসেবে ব্যবহার করব, যাতে untagged traffic default VLAN 1-এ না যায় (security best practice)।
#expected
`show vlan brief`-এ VLAN 10, 20, 99 "active" দেখাবে।

@step PC port-গুলোকে access port বানিয়ে VLAN-এ দেওয়া
#purpose
PC-র port কোন VLAN-এ থাকবে তা ঠিক করে দিতে হয়। `switchport mode access` দিলে port নিজে থেকে trunk হতে পারে না, যা একটা security সুবিধা।
#config
[[term title="SW1 - access ports (SW2-তেও একই)"]]
SW1(config)# interface fa0/1
SW1(config-if)# description PC1 Sales
SW1(config-if)# switchport mode access
SW1(config-if)# switchport access vlan 10
SW1(config-if)# interface fa0/2
SW1(config-if)# description PC2 Accounts
SW1(config-if)# switchport mode access
SW1(config-if)# switchport access vlan 20
SW1(config-if)# exit
[[/term]]
#explain
- `switchport mode access` → port শুধু একটা VLAN বহন করবে।
- `switchport access vlan 10` → port-টা VLAN 10-এ।
- অনেক port একসাথে করতে `interface range fa0/1 - 10` ব্যবহার করা যায়।
#expected
`show vlan brief`-এ Fa0/1 VLAN 10-এর নিচে, Fa0/2 VLAN 20-এর নিচে দেখাবে।

@step দুই switch-এর মধ্যে 802.1Q trunk তৈরি করা
#purpose
Trunk একটা link দিয়ে অনেক VLAN-এর traffic পাঠায়; প্রতিটা frame-এ VLAN tag লাগিয়ে দেয় যাতে অন্য switch বুঝতে পারে frame-টা কোন VLAN-এর।
#config
[[term title="SW1 - trunk (SW2-তেও একই)"]]
SW1(config)# interface g0/1
SW1(config-if)# description Trunk to SW2
SW1(config-if)# switchport mode trunk
SW1(config-if)# switchport trunk native vlan 99
SW1(config-if)# switchport trunk allowed vlan 10,20,99
SW1(config-if)# switchport nonegotiate
SW1(config-if)# end
SW1# write memory
[[/term]]
#explain
- `switchport mode trunk` → port-টা trunk; 2960 switch-এ সবসময় 802.1Q।
- `native vlan 99` → untagged frame VLAN 99-এ যাবে। দুই পাশে একই native VLAN হতে হবে।
- `allowed vlan 10,20,99` → শুধু দরকারি VLAN trunk দিয়ে যাবে।
- `nonegotiate` → DTP negotiation বন্ধ; VLAN hopping attack কমায়।
> tip: 3560/3650 switch-এ আগে `switchport trunk encapsulation dot1q` দিতে হয়, নাহলে `switchport mode trunk` কাজ করবে না।
#expected
`show interfaces trunk`-এ Gi0/1 "trunking" এবং native vlan 99 দেখাবে।

@step PC-তে IP address দেওয়া
#purpose
একই VLAN-এর PC-গুলো একই subnet-এ থাকতে হবে, তবেই তারা সরাসরি কথা বলতে পারে।
#config
Packet Tracer-এ PC → **Desktop → IP Configuration**-এ table অনুযায়ী IP ও subnet mask দিন। (Gateway এখন লাগবে না; Lab 5-এ লাগবে।)
#explain
VLAN 10 = 192.168.10.0/24 আর VLAN 20 = 192.168.20.0/24। প্রতিটা VLAN আলাদা subnet, এটাই নিয়ম।
#expected
প্রতিটা PC-র `ipconfig`-এ সঠিক IP দেখাবে।

@verify
**১. VLAN ও port check:**
[[term title="SW1 - show vlan brief"]]
SW1# show vlan brief
VLAN Name                             Status    Ports
---- -------------------------------- --------- -------------------------------
1    default                          active    Fa0/3, Fa0/4, Fa0/5, Fa0/6
10   SALES                            active    Fa0/1
20   ACCOUNTS                         active    Fa0/2
99   NATIVE                           active
[[/term]]
**২. Trunk check:**
[[term title="SW1 - show interfaces trunk"]]
SW1# show interfaces trunk
Port        Mode             Encapsulation  Status        Native vlan
Gi0/1       on               802.1q         trunking      99

Port        Vlans allowed on trunk
Gi0/1       10,20,99
[[/term]]
**৩. Ping test:** একই VLAN-এ ping সফল হবে, অন্য VLAN-এ ব্যর্থ হবে।
[[term title="PC1 - ping test"]]
C:\> ping 192.168.10.12
Reply from 192.168.10.12: bytes=32 time<1ms TTL=128
C:\> ping 192.168.20.11
Request timed out.
[[/term]]
**Lab সফল যদি:** PC1 ↔ PC3 এবং PC2 ↔ PC4 ping হয়, কিন্তু Sales থেকে Accounts-এ ping না হয়।

@trouble
Problem | Possible Cause | Solution
একই VLAN-এ দুই switch-এর PC ping হয় না | VLAN শুধু এক switch-এ তৈরি | দুই switch-এই `vlan 10` তৈরি করুন
Trunk "trunking" দেখায় না | এক পাশে access mode | দুই পাশেই `switchport mode trunk`
"Native VLAN mismatch" log | দুই পাশে আলাদা native VLAN | দুই পাশে `native vlan 99`
PC কোনো VLAN-এ নেই | Port এখনো VLAN 1-এ | `switchport access vlan` দিয়ে check করুন `show vlan brief`

@summary
আমরা দুটো switch-এ Sales (VLAN 10) ও Accounts (VLAN 20) তৈরি করেছি, PC port-গুলো access mode-এ সঠিক VLAN-এ দিয়েছি, এবং দুই switch-এর মধ্যে native VLAN 99 সহ 802.1Q trunk বানিয়েছি। Test-এ দেখেছি একই VLAN-এর PC দুই তলা থেকেও কথা বলে, কিন্তু আলাদা VLAN-এর PC পারে না। VLAN-এর মধ্যে communication-এর জন্য router লাগে, যা Lab 5-এ করব।

@outcomes
- VLAN তৈরি, নামকরণ ও port assign করতে পারবেন
- Access port আর trunk port-এর পার্থক্য বুঝবেন
- 802.1Q trunk, native VLAN ও allowed VLAN configure করতে পারবেন
- VLAN সমস্যা `show vlan brief` ও `show interfaces trunk` দিয়ে খুঁজে বের করতে পারবেন

@practice
- VLAN 30 (HR) তৈরি করে দুই switch-এর Fa0/3-এ দিন এবং দুই তলার HR PC-র মধ্যে ping করুন।
- Trunk থেকে VLAN 20 সরিয়ে দিন (`allowed vlan remove 20`) এবং কী হয় দেখুন।
- Unused port Fa0/10–24 একটা VLAN 999-এ রেখে shutdown করুন।

@seo
description: Cisco switch-এ VLAN ও 802.1Q trunk configuration বাংলায় step-by-step: VLAN তৈরি, access port, native VLAN, allowed VLAN ও verification। CCNA Packet Tracer lab।
keywords: CCNA VLAN lab, Cisco trunk configuration, 802.1Q, native VLAN, Packet Tracer VLAN, VLAN বাংলা
LAB,
];
