<?php
return [
    'title'   => 'CCNP Lab 11: VLAN Trunking ও EtherChannel – DTP, VTP, LACP ও Layer 3 Port-Channel',
    'cat'     => 'ccnp',
    'date'    => '2026-12-05',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-vlan-trunk-etherchannel.svg',
    'summary' => 'Enterprise campus Layer 2: 802.1Q trunk ও DTP mode, VTP vs manual VLAN, একাধিক link নিয়ে EtherChannel (LACP/PAgP), Layer 3 EtherChannel এবং load-balancing – redundant, high-bandwidth switch backbone।',
    'lab'     => <<<'LAB'
@overview
Campus-এ switch-গুলোর মধ্যে একটা link যথেষ্ট নয় (bandwidth ও redundancy)। EtherChannel কয়েকটা link-কে একটা logical link বানায়; trunk VLAN বহন করে।

@scenario
দুই distribution switch (DSW1/2) ও দুই access switch। DSW-দের মধ্যে Layer 3 EtherChannel, access-এর সাথে LACP bundle এবং trunk।

@objectives
- 802.1Q trunk ও DTP
- VTP ধারণা ও manual VLAN
- LACP EtherChannel
- Layer 3 EtherChannel
- Load-balancing ও verification

@requirements
- দুই L3 switch (DSW1/2), দুই access switch
- CML/Packet Tracer

@topology
DSW1 ⇄ DSW2 (L3 Po1); DSW ⇄ ASW (Po2/Po3 trunk); ASW1 ⇄ ASW2 (802.1Q)।

@table
Link | Type
DSW1-DSW2 | L3 EtherChannel (LACP), /30
DSW-ASW | L2 EtherChannel trunk
VLAN | 10, 20, 99

@step Trunk ও DTP
#purpose
Trunk একাধিক VLAN বহন করে; DTP mode ঠিক না হলে trunk আসে না।
#config
[[term title="ASW1 - trunk"]]
ASW1(config)# interface range gi0/1 - 2
ASW1(config-if-range)# switchport trunk encapsulation dot1q
ASW1(config-if-range)# switchport mode trunk
ASW1(config-if-range)# switchport trunk allowed vlan 10,20,99
ASW1(config-if-range)# switchport nonegotiate
[[/term]]
#explain
- `mode trunk` + `nonegotiate` → DTP বন্ধ (নিরাপদ, নির্দিষ্ট)।
- `allowed vlan` → শুধু দরকারি VLAN (pruning)।
- Access port-এ DTP বন্ধ রাখা security best practice।
#expected
Trunk up, নির্দিষ্ট VLAN allowed।

@step VTP vs manual
#purpose
VLAN একাধিক switch-এ কীভাবে ছড়ায়।
#config
[[term title="VTP consideration"]]
DSW1(config)# vtp mode transparent
DSW1(config)# vtp domain CAMPUS
! transparent → নিজের VLAN রাখে, forward করে, কিন্তু sync করে না
! Server/Client mode VLAN auto sync করে (ঝুঁকি: নতুন switch DB মুছে দিতে পারে)
[[/term]]
#explain
VTP VLAN সারা domain-এ ছড়ায় কিন্তু ভুল config DB মুছতে পারে। অনেকে **transparent/off** রেখে manual VLAN রাখে (নিরাপদ)।
#expected
VLAN নিয়ন্ত্রিতভাবে বিতরণ।

@step L2 EtherChannel (LACP)
#purpose
কয়েকটা link এক logical trunk – bandwidth + redundancy।
#config
[[term title="DSW1 - LACP to ASW"]]
DSW1(config)# interface range gi1/0/3 - 4
DSW1(config-if-range)# switchport trunk encapsulation dot1q
DSW1(config-if-range)# switchport mode trunk
DSW1(config-if-range)# channel-group 2 mode active
DSW1(config)# interface port-channel 2
DSW1(config-if)# switchport mode trunk
! ASW side: channel-group 2 mode active (বা passive)
[[/term]]
#explain
- LACP mode: active/active বা active/passive = চলে; passive/passive = চলে না।
- EtherChannel-এর দুই পাশে speed/duplex/allowed-VLAN একই হতে হবে, নইলে bundle হয় না।
#expected
Po2 up, সব member active।

@step Layer 3 EtherChannel
#purpose
Routed link-এও bundle (distribution-এর মধ্যে)।
#config
[[term title="DSW1 - L3 EtherChannel"]]
DSW1(config)# interface range gi1/0/1 - 2
DSW1(config-if-range)# no switchport
DSW1(config-if-range)# channel-group 1 mode active
DSW1(config)# interface port-channel 1
DSW1(config-if)# no switchport
DSW1(config-if)# ip address 10.0.0.1 255.255.255.252
DSW1(config)# port-channel load-balance src-dst-ip
[[/term]]
#explain
- `no switchport` → routed; port-channel-এ IP।
- Load-balance algorithm (src-dst-ip) নির্ধারণ করে কোন flow কোন physical link-এ।
#expected
L3 Po1 up, routing চলে।

@verify
[[term title="verify"]]
DSW1# show etherchannel summary
Flags: P - bundled, I - stand-alone
1      Po1(RU)   LACP   Gi1/0/1(P) Gi1/0/2(P)
DSW1# show interfaces port-channel 1
DSW1# show spanning-tree | include Po
[[/term]]
**Lab সফল যদি:** Po bundle হয় (P flag), trunk VLAN বহন করে, L3 Po routing করে।

@trouble
Problem | Possible Cause | Solution
EtherChannel bundle হয় না | config mismatch | দুই পাশে speed/duplex/VLAN মিলান
LACP passive/passive | কেউ শুরু করে না | অন্তত একপাশে active
STP এক link block | channel হয়নি | channel-group মিলান
Trunk down | encapsulation/DTP | dot1q + mode trunk

@summary
802.1Q trunk ও DTP, VTP ধারণা, LACP L2 ও L3 EtherChannel এবং load-balancing configure করে একটা redundant, high-bandwidth campus backbone বানানো শিখলাম।

@outcomes
- Trunk ও DTP নিরাপদভাবে সেট করতে পারবেন
- LACP EtherChannel বানাতে পারবেন
- Layer 3 EtherChannel configure করবেন

@practice
- একটা member interface shut করে redundancy দেখুন।
- load-balance algorithm বদলে দেখুন।
- passive/passive দিয়ে bundle না হওয়া যাচাই করুন।

@seo
description: CCNP Lab 11 বাংলায়: 802.1Q trunk, DTP, VTP, LACP EtherChannel ও Layer 3 port-channel – Cisco campus Layer 2 redundancy।
keywords: etherchannel ccnp bangla, lacp, layer 3 etherchannel, 802.1q trunk, vtp, port-channel load balance
LAB,
];
