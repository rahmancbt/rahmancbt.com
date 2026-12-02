<?php
return [
    'title'   => 'CCNP Lab 12: Advanced STP – RPVST+, MST, Root/Loop Guard, BPDU Guard/Filter ও UDLD',
    'cat'     => 'ccnp',
    'date'    => '2026-12-06',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-stp-advanced.svg',
    'summary' => 'Enterprise STP stability: Rapid PVST+ vs MST (region, instance), root bridge নিয়ন্ত্রণ, এবং protection features – root guard, loop guard, BPDU guard/filter, UDLD – যাতে একটা ভুল switch বা unidirectional link পুরো network না ফেলে।',
    'lab'     => <<<'LAB'
@overview
বড় network-এ STP-র stability গুরুত্বপূর্ণ। MST অনেক VLAN-কে কম instance-এ ভাগ করে; guard features অপ্রত্যাশিত BPDU/loop ঠেকায়।

@scenario
একটা MST region-এ তিন switch; root নিয়ন্ত্রণ করবেন এবং root guard, loop guard, BPDU guard ও UDLD দিয়ে রক্ষা করবেন।

@objectives
- RPVST+ vs MST
- MST region ও instance
- Root নিয়ন্ত্রণ
- Root/loop guard
- BPDU guard/filter, UDLD

@requirements
- তিন switch, redundant link, VLAN 10/20/30/40

@topology
Root (MST0) ⇄ SW2 (root guard), SW3 (loop guard); edge port BPDU guard।

@table
Feature | কাজ
MST | অনেক VLAN → কম instance
Root guard | downstream switch root হতে পারবে না
Loop guard | BPDU হারালে block রাখে
UDLD | unidirectional link ধরে

@step RPVST+ vs MST
#purpose
Scale-এ instance সংখ্যা কমানো।
#config
[[term title="SW1 - MST"]]
SW1(config)# spanning-tree mode mst
SW1(config)# spanning-tree mst configuration
SW1(config-mst)# name CAMPUS
SW1(config-mst)# revision 1
SW1(config-mst)# instance 1 vlan 10,20
SW1(config-mst)# instance 2 vlan 30,40
[[/term]]
#explain
- RPVST+ প্রতি VLAN-এ আলাদা instance (অনেক VLAN = অনেক CPU)।
- MST একাধিক VLAN-কে এক instance-এ মেলায়। **Region-এর নাম, revision ও VLAN-instance mapping সব switch-এ একই হতে হবে**।
#expected
MST region তৈরি।

@step Root নিয়ন্ত্রণ
#purpose
Core switch-কে প্রতিটি instance-এর root করা।
#config
[[term title="SW1 - root"]]
SW1(config)# spanning-tree mst 0 priority 0
SW1(config)# spanning-tree mst 1 priority 4096
SW1(config)# spanning-tree mst 2 priority 4096
[[/term]]
#explain
প্রতিটি MST instance-এ আলাদা root দিয়ে load balance; priority 0 = নিশ্চিত root।
#expected
SW1 root।

@step Root ও loop guard
#purpose
অবাঞ্ছিত root পরিবর্তন ও link হারালে loop ঠেকানো।
#config
[[term title="guards"]]
! Root guard: downstream port, superior BPDU এলে root-inconsistent (block)
SW1(config)# interface gi0/2
SW1(config-if)# spanning-tree guard root
! Loop guard: BPDU হারালে forward না করে block রাখে
SW2(config)# interface gi0/1
SW2(config-if)# spanning-tree guard loop
[[/term]]
#explain
- **Root guard** access/downstream port-এ: কেউ ভালো BPDU পাঠালে port block (root দখল আটকায়)।
- **Loop guard** blocking port-এ: BPDU থামলে (unidirectional) forward না করে loop ঠেকায়।
#expected
Guard inconsistency-তে port block।

@step BPDU guard/filter ও UDLD
#purpose
Edge port রক্ষা ও unidirectional link ধরা।
#config
[[term title="edge + udld"]]
SW1(config)# spanning-tree portfast edge default
SW1(config)# spanning-tree portfast bpduguard default
! BPDU filter (সতর্ক): edge-এ BPDU পাঠানো/নেওয়া বন্ধ
SW1(config)# udld enable
! fiber-এ aggressive:
SW1(config-if)# udld port aggressive
[[/term]]
#explain
- **BPDU guard** edge-এ BPDU এলে err-disable (rogue switch আটকায়)।
- **UDLD** fiber-এ একমুখী হয়ে গেলে ধরে (loop/blackhole ঠেকায়)।
- BPDU filter সতর্কতার সাথে (ভুল করলে loop হতে পারে)।
#expected
Edge সুরক্ষিত, UDLD সক্রিয়।

@verify
[[term title="verify"]]
SW1# show spanning-tree mst configuration
SW1# show spanning-tree mst 0
SW1# show spanning-tree inconsistentports
SW1# show udld neighbors
[[/term]]
**Lab সফল যদি:** MST region মিলে, SW1 root, guard গুলো inconsistency-তে port block করে।

@trouble
Problem | Possible Cause | Solution
MST region আলাদা | name/revision/map ভিন্ন | তিনটাই মিলান
Root guard সব block | uplink-এ ভুল করে | downstream port-এ দিন
Loop guard বৈধ port block | BPDU সত্যি হারাচ্ছে | link/UDLD দেখুন
Edge err-disable | বৈধ switch | portfast edge সরান

@summary
MST region/instance, root নিয়ন্ত্রণ এবং root/loop guard, BPDU guard/filter ও UDLD দিয়ে একটা স্থিতিশীল, সুরক্ষিত STP backbone বানানো শিখলাম।

@outcomes
- MST configure করতে পারবেন
- Root নিয়ন্ত্রণ করবেন
- STP protection features প্রয়োগ করবেন

@practice
- দুই instance-এ আলাদা root দিয়ে load balance করুন।
- একটা edge port-এ switch লাগিয়ে BPDU guard দেখুন।
- root guard inconsistency তৈরি করে recover করুন।

@seo
description: CCNP Lab 12 বাংলায়: MST region/instance, RPVST+, root guard, loop guard, BPDU guard/filter ও UDLD – Cisco advanced spanning tree।
keywords: mst ccnp bangla, rpvst, root guard loop guard, bpdu guard filter, udld, spanning tree protection
LAB,
];
