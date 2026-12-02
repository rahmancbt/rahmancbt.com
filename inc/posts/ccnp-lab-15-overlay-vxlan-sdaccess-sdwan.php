<?php
return [
    'title'   => 'CCNP Lab 15: Overlay ও WAN Architecture – VXLAN, SD-Access ও SD-WAN Overview',
    'cat'     => 'ccnp',
    'date'    => '2026-12-09',
    'level'   => 'Advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccnp-lab-overlay-vxlan-sdaccess-sdwan.svg',
    'summary' => 'আধুনিক enterprise fabric: underlay vs overlay, VXLAN encapsulation ও VTEP, Cisco SD-Access (fabric, LISP control plane, DNA Center) এবং SD-WAN (vManage/vSmart/vBond/vEdge, OMP, policy) – ENCOR architecture domain।',
    'lab'     => <<<'LAB'
@overview
Traditional network scale করা কঠিন। **Overlay fabric** (VXLAN) underlay-র উপরে logical network বানায়; SD-Access ও SD-WAN controller দিয়ে policy-driven।

@scenario
আপনি underlay/overlay, VXLAN, SD-Access ও SD-WAN-এর ভূমিকা বুঝবেন (এটা মূলত architecture/concept lab)।

@objectives
- Underlay vs overlay
- VXLAN ও VTEP
- SD-Access (fabric, LISP, DNA-C)
- SD-WAN (component, OMP)
- কখন কোনটা

@requirements
- ধারণা + (ঐচ্ছিক) DevNet sandbox

@topology
Underlay (transport) → VXLAN overlay (VTEP ↔ VTEP) → controller (DNA-C/vManage)।

@table
বিষয় | সারাংশ
Underlay | আসল IP transport (routing)
Overlay | VXLAN tunnel (VNI দিয়ে segment)
SD-Access | campus fabric (LISP + VXLAN + DNA-C)
SD-WAN | branch WAN (vManage + OMP)

@step Underlay vs overlay
#purpose
দুই স্তরের ধারণা।
#config
[[term title="concept"]]
! Underlay: physical/routed network (OSPF/IS-IS), packet পৌঁছানোর কাজ
! Overlay: underlay-র উপরে logical tunnel (VXLAN) — segmentation, mobility
! VNI (VXLAN Network Identifier): 24-bit → ~16M segment (VLAN-এর 4094 সীমা পেরিয়ে)
[[/term]]
#explain
Underlay শুধু reachability দেয়; overlay user segmentation ও policy দেয়। দুটো আলাদা রাখায় scale ও নমনীয়তা বাড়ে।
#expected
দুই স্তর স্পষ্ট।

@step VXLAN ও VTEP
#purpose
Overlay encapsulation বোঝা।
#config
[[term title="vxlan"]]
! VXLAN: original Ethernet frame → UDP (port 4789) দিয়ে encapsulate
! VTEP (VXLAN Tunnel Endpoint): encapsulate/decapsulate করে (switch/router)
! VNI সেই segment চেনায়; VTEP-রা underlay দিয়ে যুক্ত
[[/term]]
#explain
VTEP L2 frame-কে L3 UDP-তে মুড়ে underlay দিয়ে পাঠায়; অন্য প্রান্তের VTEP খুলে দেয় → L2 segment L3 network-এর উপরে প্রসারিত।
#expected
VXLAN data plane বোঝা।

@step SD-Access
#purpose
Campus fabric কীভাবে কাজ করে।
#config
[[term title="sd-access"]]
! Control plane: LISP (endpoint ↔ location mapping)
! Data plane: VXLAN
! Policy: SGT (Scalable Group Tag) দিয়ে micro-segmentation
! Management: Cisco DNA Center (automation + assurance)
! Roles: Edge node, Border node, Control plane node
[[/term]]
#explain
SD-Access campus-কে একটা fabric বানায়: DNA-C থেকে policy, LISP দিয়ে host খোঁজা, VXLAN দিয়ে ট্রান্সপোর্ট, SGT দিয়ে user-ভিত্তিক নিরাপত্তা (IP নয়)।
#expected
SD-Access উপাদান জানা।

@step SD-WAN
#purpose
Branch WAN-এর আধুনিক সমাধান।
#config
[[term title="sd-wan"]]
! vManage  → management/GUI
! vSmart   → control plane (OMP policy বিতরণ)
! vBond    → orchestrator (device onboard, NAT traversal)
! vEdge/cEdge → data plane (branch router)
! OMP: route/policy বিতরণ; application-aware routing (link quality দেখে path)
[[/term]]
#explain
SD-WAN একাধিক transport (MPLS, internet, LTE) একসাথে ব্যবহার করে, কেন্দ্রীয় policy (vManage) ও application-aware routing দিয়ে branch connectivity সহজ ও নির্ভরযোগ্য করে।
#expected
SD-WAN component ও OMP বোঝা।

@verify
[[term title="check understanding"]]
! VNI কত bit? (24) · VXLAN UDP port? (4789)
! SD-Access control plane? (LISP) · data plane? (VXLAN)
! SD-WAN control plane controller? (vSmart) · management? (vManage)
[[/term]]
**Lab সফল যদি:** underlay/overlay, VXLAN/VTEP, SD-Access ও SD-WAN-এর উপাদান ও ভূমিকা ব্যাখ্যা করতে পারেন।

@trouble
বিষয় | বিভ্রান্তি | স্পষ্টতা
VLAN vs VNI | সীমা | VLAN 4094, VNI ~16M
SD-Access vs SD-WAN | কোথায় | Access=campus, WAN=branch
LISP | কী করে | endpoint location mapping (control)
Overlay | কেন | segmentation + mobility

@summary
Underlay/overlay, VXLAN/VTEP, SD-Access (LISP+VXLAN+DNA-C+SGT) ও SD-WAN (vManage/vSmart/vBond/vEdge, OMP) – আধুনিক enterprise architecture-এর ধারণা শিখলাম।

@outcomes
- Underlay ও overlay আলাদা করতে পারবেন
- VXLAN/VTEP ব্যাখ্যা করবেন
- SD-Access ও SD-WAN-এর উপাদান জানবেন

@practice
- একটা VXLAN frame-এর header আঁকুন।
- SD-Access-এর তিন node role ব্যাখ্যা করুন।
- SD-WAN-এর চার component-এর কাজ লিখুন।

@seo
description: CCNP Lab 15 বাংলায়: underlay/overlay, VXLAN ও VTEP, Cisco SD-Access (LISP, DNA Center) ও SD-WAN (vManage, OMP) – ENCOR architecture।
keywords: vxlan ccnp bangla, sd-access, sd-wan, vtep, lisp, overlay underlay, encor architecture
LAB,
];
