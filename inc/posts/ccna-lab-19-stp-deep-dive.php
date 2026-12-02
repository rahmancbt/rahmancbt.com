<?php
return [
    'title'   => 'CCNA Lab 19: Spanning Tree Deep Dive – Root Bridge, Port Role, RSTP ও Load Balancing',
    'cat'     => 'ccna',
    'date'    => '2026-12-07',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccna-lab-stp-deep-dive.svg',
    'summary' => 'STP গভীরে: root bridge election (priority/MAC), port role ও state, root bridge নির্দিষ্ট করা (priority/root primary), Rapid PVST+, path cost দিয়ে load balancing এবং PortFast/BPDU guard – loop-free, দ্রুত-converge switch network।',
    'lab'     => <<<'LAB'
@overview
Redundant switch-এ loop ভয়ানক (broadcast storm)। **STP** loop ভাঙে একটা গাছ বানিয়ে; কিন্তু default root প্রায়ই ভুল switch হয়। এখানে root নিয়ন্ত্রণ, RSTP ও load balancing।

@scenario
তিন switch redundant-ভাবে যুক্ত। SW1-কে root বানাবেন, RSTP চালাবেন, VLAN-ভিত্তিক path cost দিয়ে load balance করবেন এবং access port protect করবেন।

@objectives
- Root bridge election বোঝা
- Root নির্দিষ্ট করা
- Port role/state
- Rapid PVST+
- Path cost দিয়ে load balancing

@requirements
- তিন Cisco switch (SW1-3), redundant link
- VLAN 10, 20

@topology
SW1 (root) ⇄ SW2, SW1 ⇄ SW3, SW2 ⇄ SW3 (একটা port blocked)।

@table
Item | Value
Root | SW1 (priority 24576)
Mode | rapid-pvst
VLAN 10 | path via SW1-SW2
VLAN 20 | path via SW1-SW3 (load balance)

@step Root bridge election বোঝা
#purpose
কে root তা bridge ID (priority + MAC) ঠিক করে – সবচেয়ে ছোট জেতে।
#config
[[term title="SW1 - default root check"]]
SW1# show spanning-tree vlan 10
Root ID    Priority    32778
           Address     00xx.xxxx.xxxx
! default priority 32768 + VLAN id; সবচেয়ে ছোট MAC জেতে
[[/term]]
#explain
Bridge ID = priority (default 32768) + sys-id-ext (VLAN) + MAC। সবাই default হলে সবচেয়ে পুরনো (ছোট MAC) switch root – সাধারণত অবাঞ্ছিত।
#expected
বর্তমান root কে দেখা যায়।

@step Root নির্দিষ্ট ও RSTP
#purpose
Core switch-কে root বানানো ও দ্রুত convergence।
#config
[[term title="SW1 - set root + rapid-pvst"]]
SW1(config)# spanning-tree mode rapid-pvst
SW1(config)# spanning-tree vlan 10,20 priority 24576
! অথবা:
SW1(config)# spanning-tree vlan 10 root primary
SW1(config)# spanning-tree vlan 20 root secondary
[[/term]]
#explain
- `priority 24576` (4096-এর গুণিতক) default-এর চেয়ে ছোট → root।
- `root primary` নিজে হিসাব করে ছোট priority বসায়।
- **Rapid PVST+** (802.1w) দ্রুত converge (সেকেন্ডে, ৫০s নয়)।
#expected
SW1 root, RSTP চালু।

@step Port role ও state
#purpose
কোন port forward/block তা বোঝা।
#config
[[term title="SW2 - port roles"]]
SW2# show spanning-tree vlan 10
Interface  Role Sts Cost  Prio.Nbr
Gi0/1      Root FWD 4     128.1
Gi0/2      Altn BLK 4     128.2
[[/term]]
#explain
Role: Root (root-এর দিকে), Designated (segment-এর দিকে), Alternate (backup, blocked)। State RSTP-তে: Discarding/Learning/Forwarding।
#expected
একটি redundant port blocked (loop-free)।

@step Path cost দিয়ে load balancing
#purpose
সব VLAN এক path-এ না পাঠিয়ে ভাগ করা।
#config
[[term title="SW2 - per-VLAN cost"]]
SW2(config)# interface gi0/2
SW2(config-if)# spanning-tree vlan 20 cost 3
! VLAN 20 এখন এই port দিয়ে (কম cost), VLAN 10 অন্য path
SW2(config)# interface range fa0/1 - 24
SW2(config-if-range)# spanning-tree portfast
SW2(config-if-range)# spanning-tree bpduguard enable
[[/term]]
#explain
Per-VLAN cost কমিয়ে ঐ VLAN-এর traffic নির্দিষ্ট link-এ আনা যায় → দুই link-ই কাজে লাগে (PVST+ এর সুবিধা)।
#expected
VLAN 10 ও 20 ভিন্ন path, দুই link ব্যবহৃত।

@verify
[[term title="verify"]]
SW1# show spanning-tree vlan 10 | include Root ID|This bridge
SW2# show spanning-tree vlan 10,20 | include Role|Interface
[[/term]]
**Lab সফল যদি:** SW1 সব VLAN-এ root, redundant port blocked, VLAN-ভিত্তিক load balance ও দ্রুত convergence।

@trouble
Problem | Possible Cause | Solution
ভুল switch root | default priority | priority/root primary
Convergence ধীর | PVST (not rapid) | `spanning-tree mode rapid-pvst`
Load balance হয় না | সব VLAN এক cost | per-VLAN cost বদলান
Access port down | BPDU guard | বৈধ switch-এ portfast দেবেন না

@summary
Root bridge election, root নির্দিষ্ট করা, RSTP, port role/state ও per-VLAN path cost দিয়ে load balancing এবং PortFast/BPDU guard শিখলাম – loop-free, দ্রুত ও সুষম switch network।

@outcomes
- Root bridge নিয়ন্ত্রণ করতে পারবেন
- RSTP চালাতে পারবেন
- Path cost দিয়ে load balance করবেন

@practice
- SW1 fail করে secondary root নিন।
- VLAN 20-এর root SW1 থেকে বদলে দেখুন।
- `show spanning-tree root` দিয়ে সব VLAN-এর root দেখুন।

@seo
description: CCNA Lab 19 বাংলায়: Spanning Tree deep dive, root bridge election, root primary, Rapid PVST+, port role/state ও per-VLAN load balancing – Cisco STP।
keywords: spanning tree ccna bangla, root bridge, rapid pvst, stp port roles, stp load balancing, bpdu guard
LAB,
];
