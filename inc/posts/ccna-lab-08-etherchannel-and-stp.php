<?php
return [
    'title'   => 'CCNA Lab 10: EtherChannel (LACP) ও Rapid PVST+ Configuration – Redundant Switch Network',
    'cat'     => 'ccna',
    'date'    => '2026-09-22',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-08-etherchannel-and-stp.svg',
    'summary' => 'দুটো link-কে LACP দিয়ে একটা logical link বানানো, spanning-tree root bridge ইচ্ছামতো ঠিক করা এবং PortFast ও BPDU Guard দিয়ে access port সুরক্ষিত করা।',
    'lab'     => <<<'LAB'
@overview
Redundant link থাকলে একটা cable নষ্ট হলেও network চলে, কিন্তু redundant link থেকে **loop** তৈরি হয়। **Spanning Tree Protocol (STP)** loop বন্ধ করে, আর **EtherChannel** একাধিক link-কে একটা logical link বানিয়ে সব bandwidth ব্যবহার করে।

@scenario
একটা office-এর core-এ দুটো distribution switch (**DSW1**, **DSW2**) আর নিচে একটা access switch (**ASW1**)। DSW1 ও DSW2-এর মাঝে দুটো cable আছে, কিন্তু STP একটা block করে রেখেছে, ফলে অর্ধেক bandwidth নষ্ট। তাছাড়া একবার এক staff বাসার router লাগিয়ে পুরো network loop-এ বন্ধ করে দিয়েছিল। IT team চায় এই দুই সমস্যার সমাধান।

@objectives
- LACP দিয়ে EtherChannel (Port-channel) তৈরি করা
- Rapid PVST+ চালু করা
- Root bridge ও secondary root নির্ধারণ করা
- Access port-এ PortFast ও BPDU Guard দেওয়া
- EtherChannel ও STP verify করা

@requirements
- Cisco Packet Tracer বা ২টা layer 3 switch (3560/3650) + ১টা 2960
- ২টা PC
- VLAN ও trunk (Lab 4)-এর ধারণা

@topology
DSW1 ও DSW2 **Gi0/1–2** দুই link দিয়ে Port-channel 1-এ যুক্ত। দুটোই Gi0/3 দিয়ে ASW1-এর Gi0/1 ও Gi0/2-তে trunk। PC দুটো ASW1-এ।

@table
Device | Interface | Connected to | Configuration | Role
DSW1 | Gi0/1–2 | DSW2 Gi0/1–2 | Po1, LACP, trunk | Root bridge VLAN 10, 20
DSW2 | Gi0/1–2 | DSW1 Gi0/1–2 | Po1, LACP, trunk | Secondary root
DSW1 | Gi0/3 | ASW1 Gi0/1 | Trunk | Uplink
DSW2 | Gi0/3 | ASW1 Gi0/2 | Trunk | Backup uplink
ASW1 | Fa0/1–24 | PCs | Access, PortFast, BPDU Guard | Access switch

@step DSW1 ও DSW2-এর মধ্যে EtherChannel তৈরি করা
#purpose
দুই link-কে একটা logical link বানালে STP কোনোটাই block করে না, bandwidth দ্বিগুণ হয় এবং একটা cable নষ্ট হলেও link চলে।
#config
[[term title="DSW1 - Port-channel 1 (DSW2-তেও একই)"]]
DSW1(config)# interface range g0/1 - 2
DSW1(config-if-range)# description Link to DSW2
DSW1(config-if-range)# channel-group 1 mode active
Creating a port-channel interface Port-channel 1
DSW1(config-if-range)# exit
DSW1(config)# interface port-channel 1
DSW1(config-if)# switchport trunk encapsulation dot1q
DSW1(config-if)# switchport mode trunk
DSW1(config-if)# switchport trunk allowed vlan 10,20,99
DSW1(config-if)# exit
[[/term]]
#explain
- `channel-group 1 mode active` → LACP active mode; switch নিজে negotiate শুরু করে।
- LACP mode: `active` বা `passive`। দুই পাশে কমপক্ষে একটা `active` লাগে।
- Trunk setting `interface port-channel 1`-এ দিলে member port-গুলোতে নিজে থেকেই যায়।
- সব member port-এর speed, duplex, VLAN setting একই হতে হবে।
#expected
`show etherchannel summary`-এ Po1(SU) এবং দুই port (P)।

@step Rapid PVST+ চালু করে root bridge ঠিক করা
#purpose
STP-তে root bridge হলো network-এর কেন্দ্র। পুরনো বা দুর্বল switch যেন ভুল করে root না হয়, তাই হাতে ঠিক করে দিতে হয়। Rapid PVST+ পুরনো STP থেকে অনেক দ্রুত (১ সেকেন্ডের মতো) failover করে।
#config
[[term title="DSW1 and DSW2 - root bridge"]]
DSW1(config)# spanning-tree mode rapid-pvst
DSW1(config)# spanning-tree vlan 10,20 root primary
DSW2(config)# spanning-tree mode rapid-pvst
DSW2(config)# spanning-tree vlan 10,20 root secondary
[[/term]]
#explain
- `root primary` → priority কমিয়ে (24576 + VLAN) এই switch-কে root বানায়।
- `root secondary` → priority 28672; root নষ্ট হলে এটা root হবে।
#expected
`show spanning-tree vlan 10`-এ DSW1-এ "This bridge is the root"।

@step Access switch-এ PortFast ও BPDU Guard দেওয়া
#purpose
**PortFast** PC-কে সাথে সাথে network-এ ঢুকতে দেয় (STP-র ৩০ সেকেন্ড অপেক্ষা ছাড়া)। **BPDU Guard** কেউ port-এ switch বা router লাগালে port বন্ধ করে দেয়, loop আটকায়।
#config
[[term title="ASW1 - PortFast and BPDU Guard"]]
ASW1(config)# spanning-tree mode rapid-pvst
ASW1(config)# interface range fa0/1 - 24
ASW1(config-if-range)# switchport mode access
ASW1(config-if-range)# spanning-tree portfast
%Warning: portfast should only be enabled on ports connected to a single host.
ASW1(config-if-range)# spanning-tree bpduguard enable
ASW1(config-if-range)# exit
ASW1(config)# errdisable recovery cause bpduguard
ASW1(config)# errdisable recovery interval 300
[[/term]]
#explain
- PortFast শুধু PC-র port-এ; switch-to-switch link-এ কখনো নয়।
- BPDU Guard port-এ BPDU পেলে port **err-disabled** করে।
- `errdisable recovery ... 300` → ৫ মিনিট পরে port নিজে থেকে আবার চালু হবে।
#expected
Warning message আসবে (স্বাভাবিক)। PC লাগালে সাথে সাথে link সবুজ হবে।

@verify
**১. EtherChannel:**
[[term title="DSW1 - EtherChannel"]]
DSW1# show etherchannel summary
Flags:  D - down        P - bundled in port-channel
        S - Layer2      U - in use
Group  Port-channel  Protocol    Ports
------+-------------+-----------+-----------------------------------------------
1      Po1(SU)         LACP      Gi0/1(P)    Gi0/2(P)
[[/term]]
`SU` = Layer 2, in use; `P` = bundle-এ যুক্ত।

**২. Root bridge:**
[[term title="DSW1 - root"]]
DSW1# show spanning-tree vlan 10
VLAN0010
  Spanning tree enabled protocol rstp
  Root ID    Priority    24586
             This bridge is the root
[[/term]]
**৩. Access switch-এর port role:**
[[term title="ASW1 - port roles"]]
ASW1# show spanning-tree vlan 10
Interface           Role Sts Cost      Prio.Nbr Type
Gi0/1               Root FWD 4         128.25   P2p
Gi0/2               Altn BLK 4         128.26   P2p
Fa0/1               Desg FWD 19        128.1    P2p Edge
[[/term]]
Gi0/2 **Altn BLK** মানে backup path, Gi0/1 নষ্ট হলে সাথে সাথে চালু হবে। Fa0/1-এ **Edge** মানে PortFast কাজ করছে।

**Lab সফল যদি:** Po1-এ দুই port bundled, DSW1 root, এবং ASW1-এর একটা port-এ switch লাগালে port err-disabled হয়।

@trouble
Problem | Possible Cause | Solution
Port-channel তৈরি হয় না | এক পাশে `active`, অন্য পাশে `on` | দুই পাশেই LACP (`active`/`passive`)
Member port suspended (s) | VLAN বা native VLAN মেলে না | সব member-এ একই setting
ভুল switch root | Priority দেওয়া হয়নি | `spanning-tree vlan 10,20 root primary`
PC port err-disabled | BPDU Guard switch পেয়েছে | ভুল device সরিয়ে `shutdown`/`no shutdown`

@summary
আমরা DSW1 ও DSW2-এর মধ্যে LACP EtherChannel বানিয়ে দুই link একসাথে ব্যবহার করেছি, Rapid PVST+ চালু করে DSW1-কে root ও DSW2-কে secondary root বানিয়েছি, এবং access port-এ PortFast ও BPDU Guard দিয়ে loop থেকে network সুরক্ষিত করেছি।

@outcomes
- LACP দিয়ে EtherChannel configure ও troubleshoot করতে পারবেন
- STP root bridge নির্বাচন নিয়ন্ত্রণ করতে পারবেন
- PortFast, BPDU Guard ও err-disable recovery ব্যবহার করতে পারবেন
- STP port role (Root, Designated, Alternate) পড়তে পারবেন

@practice
- DSW1 বন্ধ করে দেখুন DSW2 কত দ্রুত root হয় এবং ASW1-এর Gi0/2 forwarding হয়।
- VLAN 20-এর root DSW2 বানিয়ে load sharing করুন।
- PAgP (`mode desirable`) দিয়ে EtherChannel বানিয়ে LACP-র সাথে তুলনা করুন।

@seo
description: Cisco EtherChannel LACP ও Rapid PVST+ configuration বাংলায়: port-channel, root bridge, PortFast, BPDU Guard ও verification। CCNA switching lab।
keywords: EtherChannel LACP, Rapid PVST, spanning tree root bridge, PortFast BPDU Guard, CCNA switching lab, Cisco বাংলা
LAB,
];
