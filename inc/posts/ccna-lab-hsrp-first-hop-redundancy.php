<?php
return [
    'title'   => 'CCNA Lab 13: HSRP – First Hop Redundancy, Virtual Gateway, Priority, Preempt ও Failover',
    'cat'     => 'ccna',
    'date'    => '2026-09-25',
    'level'   => 'Intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-hsrp-first-hop-redundancy.svg',
    'summary' => 'দুই router-কে একটা virtual gateway 192.168.1.254-এ জোড়া: HSRP version 2, active/standby নির্বাচন priority ও preempt দিয়ে, virtual MAC, active router বন্ধ করে failover এবং HSRP, VRRP ও GLBP-র তুলনা।',
    'lab'     => <<<'LAB'
@overview
প্রতিটা PC-তে একটাই default gateway থাকে। সেই router নষ্ট হলে সবাই বিচ্ছিন্ন, যদিও পাশে আরেকটা router চালু। **FHRP** (First Hop Redundancy Protocol) একাধিক router-কে একটা **virtual IP ও virtual MAC** শেয়ার করতে দেয়; PC সেই virtual IP-কে gateway দেয়।

Protocol | Standard | Role names | Load balancing | Virtual MAC
HSRP | Cisco | Active / Standby | প্রতি group একটা active | 0000.0c07.acXX (v1), 0000.0c9f.fXXX (v2)
VRRP | Open (RFC) | Master / Backup | প্রতি group একটা master | 0000.5e00.01XX
GLBP | Cisco | AVG / AVF | হ্যাঁ, একই group-এ | 0007.b400.XXYY

@scenario
Office LAN 192.168.1.0/24। R1 ও R2 দুটোই ISP-তে যুক্ত। স্বাভাবিক অবস্থায় R1 gateway (দ্রুত link), R1 নষ্ট হলে R2। R1 ফিরে এলে আবার R1।

@objectives
- HSRP version 2 group configure
- Virtual IP ও virtual MAC বোঝা
- Priority ও preempt দিয়ে active নির্বাচন
- `show standby` পড়া
- Failover ও failback পরীক্ষা
- HSRP timer ও authentication (ঐচ্ছিক)

@requirements
- Packet Tracer: ২টা router, ১টা switch, ২টা PC (ISP অংশ ঐচ্ছিক)
- CCNA Lab 3 (basic config), Lab 6 (routing)

@topology
R1 G0/1 ও R2 G0/1 → SW1 → PC-রা। R1 G0/0 ও R2 G0/0 → ISP।

@table
Device | Interface | IP | HSRP group 1
R1 | G0/1 | 192.168.1.1/24 | priority 150, preempt (Active)
R2 | G0/1 | 192.168.1.2/24 | priority 100 (Standby)
Virtual | – | 192.168.1.254 | virtual MAC 0000.0c9f.f001
PCs | NIC | 192.168.1.10–20 | gateway 192.168.1.254

@step দুই router-এ আসল IP
#purpose
HSRP hello আসল interface IP থেকে যায়।
#config
[[term title="R1 and R2 - LAN addresses"]]
R1(config)# interface g0/1
R1(config-if)# ip address 192.168.1.1 255.255.255.0
R1(config-if)# no shutdown
R2(config)# interface g0/1
R2(config-if)# ip address 192.168.1.2 255.255.255.0
R2(config-if)# no shutdown
[[/term]]
#explain
WAN দিক (G0/0) ও default route প্রতিটা router-এ আলাদাভাবে configure করুন (Lab 6/8)।
#expected
R1 থেকে 192.168.1.2 ping হয়।

@step R1-এ HSRP (active হবে)
#purpose
Virtual gateway তৈরি, বেশি priority ও preempt দিয়ে।
#config
[[term title="R1 - HSRP"]]
R1(config)# interface g0/1
R1(config-if)# standby version 2
R1(config-if)# standby 1 ip 192.168.1.254
R1(config-if)# standby 1 priority 150
R1(config-if)# standby 1 preempt
R1(config-if)# standby 1 name LAN-GW
[[/term]]
#explain
- Group নম্বর (1) দুই router-এ একই।
- Priority default 100; বেশি = active। সমান হলে বড় interface IP জেতে।
- **preempt** ছাড়া বেশি priority-র router পরে চালু হলেও active হবে না।
- Version 2-এ group 0–4095 এবং millisecond timer; দুই দিকে একই version লাগে।
#expected
`%HSRP-6-STATECHANGE: GigabitEthernet0/1 Grp 1 state Standby -> Active`।

@step R2-এ HSRP (standby)
#purpose
একই group, default priority।
#config
[[term title="R2 - HSRP"]]
R2(config)# interface g0/1
R2(config-if)# standby version 2
R2(config-if)# standby 1 ip 192.168.1.254
R2(config-if)# standby 1 preempt
R2(config-if)# end
R2# show standby brief
                     P indicates configured to preempt.
                     |
Interface   Grp  Pri P State   Active          Standby         Virtual IP
Gi0/1       1    100 P Standby 192.168.1.1     local           192.168.1.254
[[/term]]
#explain
R2-তে preempt দিলে R1 না থাকার সময় R2 active থাকবে, আর R1 ফিরে এলে R1 (150) preempt করে নেবে।
#expected
R1 Active, R2 Standby।

@step PC-তে virtual gateway
#purpose
PC-গুলো কোনো একটা router নয়, virtual IP-কে gateway হিসেবে দেবে।
#config
PC → IP Configuration → Gateway **192.168.1.254**। DHCP হলে pool-এ `default-router 192.168.1.254`।
[[term title="PC1"]]
C:\> ping 192.168.1.254
Reply from 192.168.1.254: bytes=32 time<1ms TTL=255
C:\> arp -a
  Internet Address      Physical Address      Type
  192.168.1.254         0000.0c9f.f001        dynamic
[[/term]]
#explain
Virtual MAC (v2) = 0000.0c9f.f + group (hex, ৩ ঘর) → group 1 = **0000.0c9f.f001**। Failover হলেও এই MAC একই থাকে, তাই PC-র ARP বদলাতে হয় না।
#expected
PC-র ARP-এ virtual MAC।

@step Failover ও failback
#purpose
প্রমাণ যে active router নষ্ট হলে network চলে।
#config
PC1 থেকে `ping -t 8.8.8.8` (বা দূরের কোনো address) চালু রাখুন, তারপর R1-এর G0/1 বন্ধ করুন:
[[term title="Failover test"]]
R1(config)# interface g0/1
R1(config-if)# shutdown
R2#
%HSRP-6-STATECHANGE: GigabitEthernet0/1 Grp 1 state Standby -> Active
R1(config-if)# no shutdown
R1#
%HSRP-6-STATECHANGE: GigabitEthernet0/1 Grp 1 state Speak -> Active
[[/term]]
#explain
- Default hello 3s, hold 10s: active নীরব হওয়ার ~১০ সেকেন্ডে standby active হয়। দ্রুত করতে `standby 1 timers msec 200 msec 750`।
- R1 ফিরে এলে preempt থাকায় আবার Active (Speak → Active)।
- শুধু LAN interface-এর failure HSRP দেখে; WAN/ISP নষ্ট হলে active router বদলাতে **tracking** লাগে (CCNP Lab 7)।
#expected
কয়েকটা ping হারিয়ে চলতে থাকে; failback স্বয়ংক্রিয়।

@step Authentication (ঐচ্ছিক)
#purpose
LAN-এ কেউ বেশি priority-র নকল HSRP router লাগিয়ে gateway দখল না করতে পারে।
#config
[[term title="R1 and R2 - HSRP MD5 authentication"]]
R1(config-if)# standby 1 authentication md5 key-string Hsrp#2026
R2(config-if)# standby 1 authentication md5 key-string Hsrp#2026
[[/term]]
#explain
দুই দিকে একই key; না মিললে দুই router-ই নিজেকে active ভাববে।
#expected
Authentication-এর পরে আগের মতো Active/Standby।

@verify
[[term title="Verification"]]
R1# show standby
GigabitEthernet0/1 - Group 1 (version 2)
  State is Active
    2 state changes, last state change 00:01:12
  Virtual IP address is 192.168.1.254
  Active virtual MAC address is 0000.0c9f.f001 (MAC In Use)
  Hello time 3 sec, hold time 10 sec
  Preemption enabled
  Active router is local
  Standby router is 192.168.1.2, priority 100 (expires in 9.024 sec)
  Priority 150 (configured 150)
  Group name is "LAN-GW" (cfgd)
[[/term]]
- R1 Active, R2 Standby, virtual MAC 0000.0c9f.f001।
- R1-এর LAN বন্ধ করলে R2 Active, PC চলে।

@trouble
Problem | Cause | Fix
দুটোই Active | hello পৌঁছায় না (ভিন্ন VLAN), version বা auth অমিল | একই VLAN, `standby version 2` দুই দিকে, একই key
বেশি priority হলেও Active হয় না | preempt নেই | `standby 1 preempt`
PC-র internet নেই failover-এর পরে | R2-এর default route/NAT নেই | R2-কে স্বাধীন gateway হিসেবে পূর্ণ configure
Virtual IP ping হয় না | virtual IP ভুল subnet-এ | interface-এর subnet-এর ভেতরের IP
ISP নষ্ট কিন্তু R1-ই Active | tracking নেই | IP SLA + track (CCNP Lab 7)

@summary
দুই router-এ HSRPv2 group 1 দিয়ে virtual gateway 192.168.1.254 বানালাম, priority ও preempt দিয়ে R1-কে active করলাম, virtual MAC দেখলাম, failover ও failback পরীক্ষা করলাম এবং MD5 authentication দিলাম।

@outcomes
- FHRP-এর প্রয়োজন ও HSRP/VRRP/GLBP তুলনা বলতে পারবেন
- HSRP configure ও verify করতে পারবেন
- Priority, preempt ও timer-এর প্রভাব বুঝবেন

@practice
1. দুটো HSRP group বানান (group 1 R1 active, group 2 R2 active), অর্ধেক PC-কে .254, অর্ধেককে .253 gateway দিন (load sharing)।
2. একই lab VRRP দিয়ে করুন (`vrrp 1 ip 192.168.1.254`) এবং command-এর পার্থক্য লিখুন।
3. Hello/hold timer কমিয়ে failover সময় মাপুন।

@seo
description: CCNA Lab 13 বাংলায়: HSRP version 2 configuration, virtual IP ও virtual MAC, priority preempt, show standby, failover পরীক্ষা এবং HSRP vs VRRP vs GLBP – Cisco CLI।
keywords: HSRP bangla, CCNA HSRP lab, first hop redundancy, standby preempt priority, virtual MAC 0000.0c9f, VRRP GLBP, CCNA lab bangla
LAB,
];
