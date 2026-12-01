<?php
return [
    'title'   => 'MTCNA Lab 5: Bridging ও RSTP – Hardware Offload, দুই Switch-এর মধ্যে Loop ও Root Bridge নির্বাচন',
    'cat'     => 'mtcna',
    'date'    => '2026-11-05',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/mtcna-lab-05-bridging-rstp.svg',
    'summary' => 'দুটো MikroTik-কে switch হিসেবে ব্যবহার করে দুই cable-এ যুক্ত করা, RSTP কীভাবে loop বন্ধ করে, root bridge বেছে নেওয়া, port role পড়া, host table এবং একটা port bridge থেকে আলাদা করা।',
    'lab'     => <<<'LAB'
@overview
RouterOS-এ **bridge** হলো software switch; আধুনিক RouterBOARD-এ এটা switch chip-এ hardware offload হয়ে wire-speed চলে। দুটো switch-এর মধ্যে redundancy-র জন্য দুটো cable দিলে **loop** তৈরি হয় এবং broadcast storm-এ পুরো network বন্ধ হয়ে যায়। **RSTP** (Rapid Spanning Tree) একটা link বন্ধ রেখে loop আটকায় এবং মূল link নষ্ট হলে ১–২ সেকেন্ডে বিকল্প চালু করে।

@scenario
অফিসের দুই তলায় দুটো hEX router switch হিসেবে কাজ করছে (SW-A নিচতলা, SW-B উপরতলা)। দুই তলার মধ্যে দুটো cable (ether4–ether4, ether5–ether5) টানা হয়েছে যাতে একটা কাটলেও network চলে। SW-A হবে root bridge কারণ server room সেখানে।

@objectives
- RSTP mode-এ bridge তৈরি ও port যোগ (hardware offload সহ)
- Bridge-এ management IP দেওয়া
- দুই link-এর loop RSTP কীভাবে বন্ধ করে দেখা
- Priority দিয়ে root bridge নির্ধারণ
- Port role (root, designated, alternate) ও state পড়া
- Bridge host table (MAC table) পড়া
- Edge port ও BPDU guard

@requirements
- দুটো MikroTik (hEX/hAP/CRS) RouterOS v7, Lab 1-এর মতো baseline
- ৪টা Ethernet cable, ২টা PC
- PC-A ও PC-B-তে 192.168.50.11 ও .12 /24

@topology
SW-A ether4 ↔ SW-B ether4 (link 1), SW-A ether5 ↔ SW-B ether5 (link 2)। PC-A SW-A-র ether2-এ, PC-B SW-B-র ether2-এ।

@table
Device | Bridge | Priority | Management IP | Ports
SW-A | bridge1 (RSTP) | 0x1000 (root) | 192.168.50.1/24 | ether2–ether5
SW-B | bridge1 (RSTP) | 0x8000 (default) | 192.168.50.2/24 | ether2–ether5
PC-A | – | – | 192.168.50.11/24 | SW-A ether2
PC-B | – | – | 192.168.50.12/24 | SW-B ether2

@step SW-A-তে RSTP bridge ও root priority
#purpose
Bridge তৈরি করার সময়ই protocol mode RSTP দেওয়া এবং SW-A-কে কম priority (=বেশি অগ্রাধিকার) দিয়ে root বানানো।
#config
[[term title="SW-A - bridge"]]
[admin@SW-A] > /interface bridge add name=bridge1 protocol-mode=rstp priority=0x1000 comment="floor switch"
[admin@SW-A] > /interface bridge port add bridge=bridge1 interface=ether2 edge=yes
[admin@SW-A] > /interface bridge port add bridge=bridge1 interface=ether3 edge=yes
[admin@SW-A] > /interface bridge port add bridge=bridge1 interface=ether4
[admin@SW-A] > /interface bridge port add bridge=bridge1 interface=ether5
[admin@SW-A] > /ip address add address=192.168.50.1/24 interface=bridge1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-05-a-new-bridge.svg" alt="Winbox Bridge new interface, STP tab, protocol mode RSTP, priority 1000" loading="lazy"><figcaption>Winbox: <strong>Bridge → +</strong> → Name <em>bridge1</em>, <strong>STP</strong> tab → Protocol Mode <em>RSTP</em>, Priority <em>1000</em> → OK।</figcaption></figure>
#explain
- Priority hex-এ লেখা হয়, ৪০৯৬-এর গুণিতক (0x1000 = 4096)। ছোট মান = root হওয়ার সম্ভাবনা বেশি। Default 0x8000 (32768)।
- `edge=yes` → এই port-এ শুধু PC থাকবে, তাই সঙ্গে সঙ্গে forwarding-এ যাবে।
- Port-এ IP দেওয়া যাবে না, bridge-এ দিন।
#expected
`/interface bridge print`-এ bridge1, protocol rstp।

@step SW-B-তে একই bridge (default priority)
#purpose
দ্বিতীয় switch একই ভাবে, শুধু priority default।
#config
[[term title="SW-B - bridge"]]
[admin@SW-B] > /interface bridge add name=bridge1 protocol-mode=rstp
[admin@SW-B] > :foreach i in={"ether2";"ether3"} do={ /interface bridge port add bridge=bridge1 interface=$i edge=yes }
[admin@SW-B] > /interface bridge port add bridge=bridge1 interface=ether4
[admin@SW-B] > /interface bridge port add bridge=bridge1 interface=ether5
[admin@SW-B] > /ip address add address=192.168.50.2/24 interface=bridge1
[[/term]]
#explain
`:foreach` দিয়ে একসাথে কয়েকটা port যোগ করা যায়, অনেক port-এ সময় বাঁচে।
#expected
দুটো cable লাগানোর পরেও network স্বাভাবিক থাকে, broadcast storm হয় না।

@step Port role দেখে loop কীভাবে বন্ধ হলো বোঝা
#purpose
RSTP প্রতিটা port-কে একটা role দেয়। Root bridge থেকে দূরের switch-এ একটা uplink root port, অন্যটা alternate (blocked)।
#config
[[term title="SW-B - port roles"]]
[admin@SW-B] > /interface bridge port print proplist=interface,role,root-path-cost,status
Columns: INTERFACE, ROLE, ROOT-PATH-COST, STATUS
#  INTERFACE  ROLE             ROOT-PATH-COST  STATUS
0  ether2     designated-port                  in-bridge
1  ether3     designated-port                  in-bridge
2  ether4     root-port                    10  in-bridge
3  ether5     alternate-port               10  in-bridge
[admin@SW-B] > /interface bridge monitor bridge1
                  state: enabled
    current-mac-address: 48:A9:8A:10:22:33
            root-bridge: no
         root-bridge-id: 0x1000.D4:CA:6D:2E:11:4B
         root-path-cost: 10
              root-port: ether4
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-05-b-port-roles.svg" alt="Winbox Bridge Ports on SW-B showing root port and alternate port" loading="lazy"><figcaption>Winbox: <strong>Bridge → Ports</strong> → Role কলাম: ether4 <em>root port</em>, ether5 <em>alternate port / discarding</em>।</figcaption></figure>
#explain
Role | মানে | Forwarding?
root port | root bridge-এর দিকে সবচেয়ে ভালো পথ | হ্যাঁ
designated port | ঐ segment-এ root-এর দিকে থেকে পাঠায় | হ্যাঁ
alternate port | root-এ যাওয়ার বিকল্প পথ, backup | না (discarding)
backup port | একই segment-এ আরেকটা port | না
- সমান cost হলে নিচের port number (ether4) জেতে।
#expected
SW-B-তে ঠিক একটা alternate port।

@step Failover পরীক্ষা
#purpose
প্রমাণ করা যে একটা cable কাটলে network চলতে থাকে।
#config
PC-A থেকে PC-B-তে লম্বা ping চালু রাখুন, তারপর ether4 cable খুলে দিন:
[[term title="PC-A"]]
C:\> ping -t 192.168.50.12
Reply from 192.168.50.12: bytes=32 time<1ms TTL=128
Reply from 192.168.50.12: bytes=32 time<1ms TTL=128
Request timed out.
Reply from 192.168.50.12: bytes=32 time<1ms TTL=128
[[/term]]
[[term title="SW-B - after unplugging ether4"]]
[admin@SW-B] > /interface bridge port print proplist=interface,role
Columns: INTERFACE, ROLE
#  INTERFACE  ROLE
2  ether4     disabled-port
3  ether5     root-port
[admin@SW-B] > /log print where topics~"stp"
[[/term]]
#explain
RSTP-তে alternate port প্রায় সঙ্গে সঙ্গে root port হয় (১টা ping হারায়)। পুরনো STP-তে ৩০–৫০ সেকেন্ড লাগত।
#expected
১–২টা ping হারিয়ে network আবার চলে; cable ফেরত দিলে ether4 আবার root port।

@step Bridge host table পড়া
#purpose
কোন MAC কোন port-এ, সেটা জানা troubleshooting-এর মূল কাজ (যেমন rogue device খোঁজা)।
#config
[[term title="SW-A - hosts"]]
[admin@SW-A] > /interface bridge host print where !local
Flags: D - DYNAMIC; H - HW-OFFLOAD
Columns: MAC-ADDRESS, ON-INTERFACE, BRIDGE, AGE
     MAC-ADDRESS        ON-INTERFACE  BRIDGE   AGE
DH   B4:2E:99:0C:44:7E  ether2        bridge1  12s
DH   B4:2E:99:0C:51:20  ether4        bridge1  4s
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-05-c-hosts.svg" alt="Winbox Bridge Hosts tab, MAC addresses per port" loading="lazy"><figcaption>Winbox: <strong>Bridge → Hosts</strong>: প্রতিটা MAC কোন port-এ শেখা হয়েছে।</figcaption></figure>
#explain
PC-B-র MAC SW-A-তে ether4-এ শেখা, কারণ সে SW-B হয়ে আসছে। ether5 blocked তাই সেখানে কোনো MAC নেই।
#expected
প্রতিটা PC-র MAC সঠিক port-এ।

@step BPDU guard ও hardware offload যাচাই
#purpose
User-এর port-এ কেউ আরেকটা switch লাগিয়ে loop বা root দখল করতে না পারে।
#config
[[term title="SW-A - edge port protection"]]
[admin@SW-A] > /interface bridge port set [find interface=ether2] bpdu-guard=yes
[admin@SW-A] > /interface bridge port set [find interface=ether3] bpdu-guard=yes
[admin@SW-A] > /interface bridge port print proplist=interface,hw,edge,bpdu-guard
Columns: INTERFACE, HW, EDGE, BPDU-GUARD
#  INTERFACE  HW   EDGE  BPDU-GUARD
0  ether2     yes  yes   yes
1  ether3     yes  yes   yes
2  ether4     yes  auto  no
3  ether5     yes  auto  no
[[/term]]
#explain
- `bpdu-guard=yes` → ঐ port-এ BPDU এলে port disable হয় ও log হয়।
- HW `yes` এবং host table-এ H flag মানে switch chip forwarding করছে। কিছু feature (যেমন bridge firewall, কিছু model-এ VLAN filtering) hardware offload বন্ধ করে দেয়।
#expected
User port-এ BPDU guard চালু।

@step একটা port bridge থেকে আলাদা করা
#purpose
কখনো একটা port আলাদা network-এর জন্য দরকার (যেমন uplink বা guest)। Port bridge থেকে সরালে সেটা আলাদা Layer 3 interface হয়।
#config
[[term title="SW-A - separate ether3"]]
[admin@SW-A] > /interface bridge port remove [find interface=ether3]
[admin@SW-A] > /ip address add address=10.10.10.1/24 interface=ether3 comment="isolated test port"
[[/term]]
#explain
এখন ether3 আলাদা subnet, bridge1-এর broadcast সেখানে যায় না। Router হিসেবে দুই subnet-এর মধ্যে routing করতে পারে।
#expected
ether3-এ লাগানো PC আর 192.168.50.x-এর broadcast domain-এ নেই।

@verify
[[term title="Verification"]]
[admin@SW-A] > /interface bridge monitor bridge1
            root-bridge: yes
         root-bridge-id: 0x1000.D4:CA:6D:2E:11:4B
[admin@SW-B] > /interface bridge port print where role=alternate-port
Columns: INTERFACE, ROLE
#  INTERFACE  ROLE
3  ether5     alternate-port
[[/term]]
- SW-A root, SW-B-তে একটা alternate port।
- একটা cable খুললে ping ১ সেকেন্ডের মধ্যে ফেরে।
- `/interface bridge host print`-এ প্রতিটা PC সঠিক port-এ।

@trouble
Problem | Cause | Fix
দুটো cable লাগাতেই network বন্ধ | Bridge protocol-mode=none | দুই দিকেই `protocol-mode=rstp`
ভুল switch root হয়েছে | Priority সমান, MAC ছোট যার সে root | SW-A-তে priority 0x1000
Port বারবার disable হয় | bpdu-guard port-এ switch লাগানো | Uplink port-এ bpdu-guard বন্ধ
Bridge ধীর, CPU বেশি | HW offload নেই | `/interface bridge port print` HW কলাম; offload বন্ধ করা feature খুঁজুন
Failover-এ ৩০ সেকেন্ড লাগে | এক দিকে STP, অন্য দিকে RSTP বা edge ভুল | দুই দিকে RSTP; uplink-এ edge=auto/no

@summary
RSTP bridge বানালাম, root priority দিলাম, দুই cable-এর loop RSTP alternate port দিয়ে বন্ধ করল, cable খুলে ১ সেকেন্ডের failover দেখলাম, host table পড়লাম, edge port-এ BPDU guard দিলাম এবং একটা port আলাদা করলাম।

@outcomes
- Bridge, port, edge, hardware offload configure করতে পারবেন
- RSTP root election ও port role ব্যাখ্যা করতে পারবেন
- MAC table দিয়ে device খুঁজতে পারবেন
- Loop থেকে network রক্ষা করতে পারবেন

@practice
1. SW-B-র priority 0x0000 করে দেখুন root বদলায় কিনা, এবং role কীভাবে বদলায়।
2. ether5-এর `path-cost=5` দিয়ে দেখুন কোন link root port হয়।
3. দুই bridge-এই `protocol-mode=none` দিয়ে (lab-এ!) broadcast storm দেখুন, তারপর RSTP ফিরিয়ে দিন।

@seo
description: MTCNA Lab 5 বাংলায়: MikroTik bridge RSTP, root bridge priority, port role, alternate port failover, bridge host table, BPDU guard ও hardware offload – Winbox ও CLI।
keywords: MikroTik bridge, MikroTik RSTP, root bridge priority, alternate port, bridge host table, BPDU guard MikroTik, hardware offload, MTCNA bridging lab
LAB,
];
