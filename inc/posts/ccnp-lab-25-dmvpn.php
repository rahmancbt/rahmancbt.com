<?php
return [
    'title'   => 'CCNP Lab 25: DMVPN – mGRE, NHRP, IPsec ও Spoke-to-Spoke Tunnel',
    'cat'     => 'ccnp',
    'date'    => '2026-12-19',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-dmvpn.svg',
    'summary' => 'Scalable VPN: DMVPN দিয়ে hub-and-spoke overlay — mGRE tunnel, NHRP (next-hop resolution), IPsec protection এবং Phase 1/2/3 (dynamic spoke-to-spoke) — অনেক branch-কে কম config-এ নিরাপদে যুক্ত করা।',
    'lab'     => <<<'LAB'
@overview
অনেক branch-কে আলাদা site-to-site VPN দিয়ে জোড়া কষ্টকর। **DMVPN** একটা hub + dynamic spoke tunnel দিয়ে scale করে — নতুন spoke-এ hub-এর config বদলায় না।

@scenario
একটা hub ও দুই spoke internet দিয়ে যুক্ত। mGRE + NHRP + IPsec দিয়ে overlay বানিয়ে spoke-to-spoke dynamic tunnel চালু করবেন।

@objectives
- mGRE tunnel
- NHRP (NHS/NHC)
- IPsec protection
- Routing over DMVPN
- Phase 1/2/3

@requirements
- Hub, Spoke1, Spoke2, internet (public IP)

@topology
Hub (static public IP) + Spoke1/2 (dynamic) → mGRE overlay 172.16.0.0/24।

@step mGRE tunnel (hub)
#purpose
একটা multipoint tunnel দিয়ে সব spoke-কে ধরা।
#config
[[term title="Hub - mGRE"]]
Hub(config)# interface tunnel0
Hub(config-if)# ip address 172.16.0.1 255.255.255.0
Hub(config-if)# tunnel source g0/0
Hub(config-if)# tunnel mode gre multipoint
Hub(config-if)# ip nhrp network-id 1
Hub(config-if)# ip nhrp map multicast dynamic
[[/term]]
#explain
mGRE একটা interface দিয়ে বহু endpoint-এ tunnel দেয় (প্রতি spoke-এ আলাদা tunnel লাগে না)। `map multicast dynamic` → routing protocol multicast spoke-দের পাঠায়।
#expected
Hub tunnel up।

@step NHRP (spoke registration)
#purpose
Spoke-এর dynamic public IP hub-এ register করা।
#config
[[term title="Spoke1 - NHRP"]]
Spoke1(config)# interface tunnel0
Spoke1(config-if)# ip address 172.16.0.11 255.255.255.0
Spoke1(config-if)# tunnel source g0/0
Spoke1(config-if)# tunnel mode gre multipoint
Spoke1(config-if)# ip nhrp network-id 1
Spoke1(config-if)# ip nhrp nhs 172.16.0.1 nbma 203.0.113.1 multicast
[[/term]]
#explain
**NHRP** overlay IP (172.16.0.x) ↔ real public (NBMA) IP mapping রাখে। Spoke নিজেকে hub (NHS)-এ register করে; spoke-to-spoke-এর সময় NHRP দিয়ে peer-এর public IP resolve হয়।
#expected
Spoke hub-এ registered।

@step IPsec protection
#purpose
Tunnel traffic encrypt করা।
#config
[[term title="IPsec profile"]]
R(config)# crypto ikev2 keyring ... / crypto isakmp key DmvpnKey address 0.0.0.0
R(config)# crypto ipsec transform-set TS esp-aes esp-sha-hmac
R(config)# crypto ipsec profile DMVPN-PROF
R(config-ipsec-profile)# set transform-set TS
R(config)# interface tunnel0
R(config-if)# tunnel protection ipsec profile DMVPN-PROF
[[/term]]
#explain
`tunnel protection ipsec profile` mGRE tunnel-কে encrypt করে (wildcard key যেকোনো spoke মানে)। Hub ও সব spoke-এ একই profile।
#expected
Encrypted DMVPN।

@step Routing ও Phase 3
#purpose
LAN route বিনিময় ও dynamic spoke-to-spoke।
#config
[[term title="routing + phase 3"]]
! EIGRP over tunnel (hub):
Hub(config)# router eigrp 100
Hub(config-router)# network 172.16.0.0 0.0.0.255
Hub(config-router)# network 10.0.0.0
! hub tunnel-এ (spoke-to-spoke optimal):
Hub(config-if)# no ip split-horizon eigrp 100
Hub(config-if)# ip nhrp redirect        ! Phase 3
Spoke1(config-if)# ip nhrp shortcut     ! Phase 3
[[/term]]
#explain
- Hub-এ split-horizon বন্ধ (নইলে spoke-এর route অন্য spoke-এ যায় না)।
- **Phase 3**: `nhrp redirect` (hub) + `nhrp shortcut` (spoke) → dynamic direct spoke-to-spoke tunnel (hub হয়ে নয়) → optimal ও scalable।
#expected
Spoke-to-spoke direct tunnel।

@verify
[[term title="verify"]]
Hub# show dmvpn
Hub# show ip nhrp
Spoke1# show crypto ipsec sa | include encaps|decaps
Spoke1# ping 10.2.2.2    (other spoke LAN → direct tunnel তৈরি হয়)
[[/term]]
**Lab সফল যদি:** spoke hub-এ register করে, encrypted tunnel ওঠে, routing চলে এবং spoke-to-spoke traffic direct tunnel বানায়।

@trouble
Problem | Possible Cause | Solution
Spoke register হয় না | NHS/NBMA ভুল | nhs IP + nbma public IP
Route এক spoke-এ | split-horizon | hub tunnel-এ বন্ধ
IPsec down | key/transform mismatch | সব node-এ একই
Spoke-to-spoke hub দিয়ে | Phase 1/2 | redirect+shortcut (Phase 3)

@summary
mGRE, NHRP, IPsec ও Phase 3 (redirect/shortcut) দিয়ে একটা scalable DMVPN বানিয়ে dynamic spoke-to-spoke connectivity শিখলাম।

@outcomes
- mGRE + NHRP tunnel বানাতে পারবেন
- IPsec দিয়ে রক্ষা করবেন
- Phase 3 spoke-to-spoke চালু করবেন

@practice
- তৃতীয় spoke যোগ করুন (hub config না বদলে)।
- hub down করে spoke-to-spoke established tunnel টেকে কিনা দেখুন।
- `show dmvpn detail` বিশ্লেষণ করুন।

@seo
description: CCNP Lab 25 বাংলায়: DMVPN, mGRE, NHRP, IPsec ও Phase 3 spoke-to-spoke – Cisco scalable VPN (ENARSI/ENCOR)।
keywords: dmvpn bangla, mgre nhrp, ipsec tunnel protection, dmvpn phase 3, spoke to spoke, scalable vpn
LAB,
];
