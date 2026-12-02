<?php
return [
    'title'   => 'CCNP Lab 28: ENARSI/ENCOR Troubleshooting Capstone – Routing, Redistribution, Path Control ও Services',
    'cat'     => 'ccnp',
    'date'    => '2026-12-22',
    'level'   => 'Expert',
    'time'    => '90 min lab',
    'image'   => '/images/blog/ccnp-lab-troubleshooting-capstone.svg',
    'summary' => 'CCNP series-এর capstone: একটা multi-protocol network (OSPF + EIGRP + BGP, redistribution, FHRP, DHCP, ACL) যেখানে কয়েকটা fault লুকানো – একটা পদ্ধতিগত পন্থায় (verify → isolate → fix) প্রতিটি সমস্যা ধরে ঠিক করা, end-to-end reachability পর্যন্ত।',
    'lab'     => <<<'LAB'
@overview
এটি CCNP series-এর শেষ lab – আগের সব concept একটা network-এ, কয়েকটা ইচ্ছাকৃত fault সহ। লক্ষ্য: পদ্ধতি মেনে প্রতিটি ধরে ঠিক করা।

@scenario
Users একটা server ও internet-এ পৌঁছাতে পারছে না। Network-এ OSPF, EIGRP, BGP, redistribution, FHRP ও ACL আছে; কোথাও কয়েকটা ভুল। ধাপে ধাপে বের করুন।

@objectives
- পদ্ধতিগত troubleshooting
- Routing adjacency সমস্যা
- Redistribution/filtering সমস্যা
- Path control/FHRP সমস্যা
- Services (DHCP/ACL) সমস্যা

@requirements
- R1 (OSPF), R2 (redistribute), R3 (BGP/EIGRP), users, internet

@topology
Users → R1 (OSPF) → R2 (redistribute) → R3 (BGP/EIGRP) → Internet।

@step Baseline ও isolate
#purpose
সমস্যার সীমা নির্ধারণ।
#config
[[term title="baseline"]]
PC> ping gateway        ! L1-3 local ঠিক?
PC> ping 8.8.8.8         ! internet?
R1# show ip route        ! আশানুরূপ route আছে?
R1# traceroute 8.8.8.8   ! কোথায় আটকায়?
[[/term]]
#explain
আগে কোথায় ভাঙছে তা সীমিত করুন (local/LAN/WAN)। traceroute-এর শেষ সফল hop-ই সমস্যার এলাকা।
#expected
সমস্যার অঞ্চল চিহ্নিত।

@step Routing adjacency
#purpose
OSPF/EIGRP/BGP neighbor ঠিক আছে কিনা।
#config
[[term title="adjacency checks"]]
R1# show ip ospf neighbor          ! FULL?
R2# show ip eigrp neighbors
R3# show ip bgp summary            ! State/PfxRcd
! সাধারণ কারণ: mismatched area/AS, auth, timers, network statement, passive-interface
[[/term]]
#explain
Neighbor না থাকলে route শেখে না। OSPF: area/subnet/MTU/auth; EIGRP: AS/K-values/auth; BGP: AS/update-source/eBGP-multihop।
#expected
Adjacency সমস্যা ঠিক।

@step Redistribution ও filtering
#purpose
Route এক domain থেকে অন্যতে সঠিকভাবে যাচ্ছে কিনা।
#config
[[term title="redistribution checks"]]
R2# show ip route | include E1|E2|D EX
R2# show route-map
R2# show ip prefix-list
! কারণ: seed metric নেই (EIGRP), subnets বাদ (OSPF), filter route আটকেছে, tag loop
[[/term]]
#explain
Route redistribute না হলে: EIGRP seed metric বাদ, OSPF `subnets` বাদ, distribute-list/prefix-list ভুল করে block, বা tag deny ভুল prefix ধরেছে।
#expected
Redistribution ঠিক।

@step Path control, FHRP ও services
#purpose
সঠিক path, gateway redundancy ও DHCP/ACL।
#config
[[term title="path/fhrp/services checks"]]
R1# show standby brief           ! HSRP active/VIP ঠিক?
R1# show ip sla statistics       ! track/failover
R1# show ip access-lists         ! ACL ভুল করে block?
R1# show ip dhcp binding         ! client IP পাচ্ছে?
[[/term]]
#explain
- FHRP: দুই active/ভুল VIP/priority → gateway সমস্যা।
- ACL: hit count দেখে বৈধ traffic block কিনা।
- DHCP: helper/pool/exclude।
- Path: PBR/AD/metric suboptimal।
#expected
Path ও service সমস্যা ঠিক।

@verify
[[term title="final end-to-end"]]
PC> ipconfig            ! সঠিক IP/gateway/DNS
PC> ping 8.8.8.8         ! internet OK
PC> tracert server       ! optimal path
R1# show ip route        ! সব প্রত্যাশিত route
[[/term]]
**Lab সফল যদি:** সব fault ধরা পড়ে ও ঠিক হয়, users server ও internet-এ optimal path দিয়ে পৌঁছায়।

@trouble
Area | প্রথম যাচাই
No adjacency | area/AS/auth/timers
No redistributed route | seed metric/subnets/filter
Suboptimal/loop | AD/tag/metric
Gateway সমস্যা | HSRP state/VIP/track
Service ব্যর্থ | DHCP helper, ACL hit

@summary
একটা multi-protocol network-এ লুকানো fault গুলো পদ্ধতিগতভাবে (verify → isolate → fix) ধরে end-to-end reachability পর্যন্ত ঠিক করা শিখলাম – এটিই CCNP series-এর সমাপ্তি।

@outcomes
- গঠনমূলকভাবে জটিল network troubleshoot করতে পারবেন
- Routing, redistribution ও service সমস্যা আলাদা করতে পারবেন
- End-to-end connectivity যাচাই করবেন

@practice
- একটা neighbor auth ভেঙে ঠিক করুন।
- একটা redistribution filter ভুল দিয়ে route হারিয়ে ফেরান।
- পুরো CCNP 1–28 revise করে নিজের একটা troubleshooting checklist বানান।

@seo
description: CCNP Lab 28 বাংলায়: ENARSI/ENCOR troubleshooting capstone, routing adjacency, redistribution, path control, FHRP ও services – পদ্ধতিগত Cisco troubleshooting।
keywords: ccnp troubleshooting capstone bangla, enarsi encor, routing adjacency, redistribution troubleshooting, fhrp, systematic troubleshooting
LAB,
];
