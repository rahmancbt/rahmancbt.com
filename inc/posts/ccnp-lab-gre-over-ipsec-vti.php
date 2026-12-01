<?php
return [
    'title'   => 'CCNP Lab 9: GRE over IPsec – Tunnel Protection Profile, IKEv1 Policy, Tunnel-এর উপর OSPF ও Recursive Routing এড়ানো',
    'cat'     => 'ccnp',
    'date'    => '2026-10-05',
    'level'   => 'Advanced',
    'time'    => '65 min lab',
    'image'   => '/images/blog/ccnp-lab-gre-over-ipsec-vti.svg',
    'summary' => 'HQ ও Branch-এর মধ্যে GRE tunnel, IPsec profile দিয়ে encryption (tunnel protection), ISAKMP policy ও pre-shared key, transport mode, MTU/MSS, tunnel-এর উপর OSPF, recursive routing সমস্যা এবং crypto SA দিয়ে যাচাই; শেষে static VTI-র সাথে তুলনা।',
    'lab'     => <<<'LAB'
@overview
**GRE** যেকোনো protocol (multicast সহ, তাই OSPF/EIGRP) বহন করে কিন্তু encryption নেই। **IPsec** encryption দেয় কিন্তু পুরনো crypto-map পদ্ধতিতে multicast বহন করে না। দুটো একসাথে = **GRE over IPsec**: routing protocol চলে, সব traffic encrypted। আধুনিক Cisco পদ্ধতি: tunnel interface-এ `tunnel protection ipsec profile`।

শব্দ | মানে
IKE Phase 1 (ISAKMP SA) | দুই router নিরাপদ management channel বানায়: encryption, hash, auth, DH group
IKE Phase 2 (IPsec SA) | আসল data encrypt করার নিয়ম: transform set (ESP-AES, SHA)
Transport mode | GRE packet-এর উপর শুধু ESP header (GRE নিজেই নতুন IP header দেয়)
Tunnel protection | tunnel interface-এ IPsec profile, crypto map লাগে না

@scenario
HQ (WAN 203.0.113.2, LAN 10.10.0.0/24) ও Branch (WAN 198.51.100.2, LAN 10.20.0.0/24) internet দিয়ে যুক্ত। চাহিদা: দুই LAN-এর মধ্যে সব traffic encrypted, এবং route OSPF দিয়ে শেখা হবে যাতে নতুন LAN যোগ করলে হাতে route লাগে না।

@objectives
- WAN default route ও reachability
- GRE tunnel (source/destination)
- ISAKMP policy ও pre-shared key
- Transform set ও IPsec profile (transport mode)
- Tunnel protection
- MTU ও TCP MSS
- Tunnel-এর উপর OSPF, recursive routing এড়ানো
- `show crypto` দিয়ে যাচাই

@requirements
- CML/GNS3-এ ৩টা router (HQ, Branch, Internet) security license-সহ IOSv/CSR
- CCNA Lab 7 (OSPF), CCNP Lab 1

@topology
HQ G0/1 203.0.113.2 ↔ INET ↔ Branch G0/1 198.51.100.2। Tunnel0 172.16.0.0/30।

@table
Item | HQ | Branch
WAN | G0/1 203.0.113.2/30, gw .1 | G0/1 198.51.100.2/30, gw .1
LAN | G0/0 10.10.0.1/24 | G0/0 10.20.0.1/24
Tunnel0 | 172.16.0.1/30 | 172.16.0.2/30
Tunnel source / destination | G0/1 / 198.51.100.2 | G0/1 / 203.0.113.2
IKE | AES-256, SHA-256, PSK, DH 14 | same
IPsec | esp-aes 256 esp-sha256-hmac, transport | same

@step WAN reachability
#purpose
Tunnel-এর দুই প্রান্ত internet দিয়ে একে অপরকে পায় কিনা আগে নিশ্চিত।
#config
[[term title="HQ and Branch - default routes"]]
HQ(config)# ip route 0.0.0.0 0.0.0.0 203.0.113.1
Branch(config)# ip route 0.0.0.0 0.0.0.0 198.51.100.1
HQ# ping 198.51.100.2 source g0/1
!!!!!
[[/term]]
#explain
WAN-এর public IP কখনো OSPF-এ দেবেন না (step 6-এ কারণ)।
#expected
দুই WAN IP পরস্পর ping।

@step GRE tunnel (এখনো encryption ছাড়া)
#purpose
প্রথমে tunnel কাজ করছে নিশ্চিত, তারপর encryption, যাতে সমস্যা আলাদা করা যায়।
#config
[[term title="HQ - Tunnel0"]]
HQ(config)# interface tunnel 0
HQ(config-if)# ip address 172.16.0.1 255.255.255.252
HQ(config-if)# tunnel source g0/1
HQ(config-if)# tunnel destination 198.51.100.2
HQ(config-if)# ip mtu 1400
HQ(config-if)# ip tcp adjust-mss 1360
HQ(config-if)# keepalive 10 3
[[/term]]
Branch-এ 172.16.0.2, tunnel destination 203.0.113.2।
#explain
- Default tunnel mode GRE IP।
- `ip mtu 1400` ও `adjust-mss 1360`: GRE (24 byte) + ESP (~50–70 byte) header-এর জায়গা রেখে fragmentation এড়ানো।
- Keepalive দিলে অন্য প্রান্ত মৃত হলে tunnel line protocol down হয়।
#expected
`ping 172.16.0.2` সফল (এখনো plain text)।

@step IKE Phase 1: ISAKMP policy ও key
#purpose
দুই router কীভাবে পরস্পরকে চিনবে ও key বিনিময় করবে।
#config
[[term title="HQ - ISAKMP"]]
HQ(config)# crypto isakmp policy 10
HQ(config-isakmp)# encryption aes 256
HQ(config-isakmp)# hash sha256
HQ(config-isakmp)# authentication pre-share
HQ(config-isakmp)# group 14
HQ(config-isakmp)# lifetime 86400
HQ(config-isakmp)# exit
HQ(config)# crypto isakmp key Gre#Ipsec-2026 address 198.51.100.2
[[/term]]
Branch-এ একই policy, key-এর address 203.0.113.2।
#explain
- দুই দিকে অন্তত একটা policy পুরোপুরি মিলতে হবে (encryption, hash, auth, group; lifetime ছোটটা নেয়)।
- DH group 14 (2048-bit)-এর নিচে (1, 2, 5) ব্যবহার করবেন না।
- নতুন design-এ IKEv2 (`crypto ikev2 proposal/policy/keyring/profile`) প্রস্তাবিত; ধারণা একই।
#expected
Policy তৈরি।

@step IKE Phase 2: transform set ও IPsec profile
#purpose
Data কোন algorithm-এ encrypt হবে, এবং সেটা tunnel-এ প্রয়োগের profile।
#config
[[term title="HQ and Branch - IPsec profile"]]
HQ(config)# crypto ipsec transform-set TS-AES256 esp-aes 256 esp-sha256-hmac
HQ(cfg-crypto-trans)# mode transport
HQ(cfg-crypto-trans)# exit
HQ(config)# crypto ipsec profile GRE-PROTECT
HQ(ipsec-profile)# set transform-set TS-AES256
HQ(ipsec-profile)# exit
[[/term]]
Branch-এ হুবহু একই।
#explain
- **Transport mode**: GRE packet-এর outer IP header (203.0.113.2 → 198.51.100.2) ইতিমধ্যে আছে, তাই আরেকটা IP header (tunnel mode) অপ্রয়োজনীয়; ২০ byte বাঁচে।
- Profile-এ crypto ACL লাগে না; tunnel-এর সব traffic encrypt হয়।
#expected
`show crypto ipsec transform-set`-এ TS-AES256।

@step Tunnel protection
#purpose
Tunnel interface-এ IPsec যুক্ত করা।
#config
[[term title="HQ and Branch - protect the tunnel"]]
HQ(config)# interface tunnel 0
HQ(config-if)# tunnel protection ipsec profile GRE-PROTECT
Branch(config)# interface tunnel 0
Branch(config-if)# tunnel protection ipsec profile GRE-PROTECT
HQ#
%CRYPTO-6-ISAKMP_ON_OFF: ISAKMP is ON
[[/term]]
#explain
এক দিকে দেওয়ার পরে অন্য দিকে দেওয়া পর্যন্ত tunnel কাজ করবে না (একদিকে encrypted, অন্যদিকে plain)। Maintenance window-এ দুই দিকে প্রায় একসাথে দিন।
#expected
Tunnel ping আবার কাজ করে, এবার encrypted।

@step Tunnel-এর উপর OSPF ও recursive routing এড়ানো
#purpose
LAN route OSPF দিয়ে tunnel-এর মধ্যে শেখা।
#config
[[term title="HQ and Branch - OSPF over the tunnel"]]
HQ(config)# router ospf 1
HQ(config-router)# router-id 1.1.1.1
HQ(config-router)# network 172.16.0.0 0.0.0.3 area 0
HQ(config-router)# network 10.10.0.0 0.0.0.255 area 0
HQ(config-router)# passive-interface g0/0
Branch(config)# router ospf 1
Branch(config-router)# router-id 2.2.2.2
Branch(config-router)# network 172.16.0.0 0.0.0.3 area 0
Branch(config-router)# network 10.20.0.0 0.0.0.255 area 0
Branch(config-router)# passive-interface g0/0
[[/term]]
#explain
- GRE multicast বহন করে, তাই OSPF hello (224.0.0.5) tunnel দিয়ে যায়।
- Tunnel interface-এর OSPF network type default point-to-point → DR/BDR নেই।
- **Recursive routing**: যদি WAN subnet বা tunnel destination OSPF দিয়ে **tunnel-এর ভেতর দিয়ে** শেখা হয়, router tunnel destination-এ পৌঁছাতে tunnel-ই ব্যবহার করতে চায় → `%TUN-5-RECURDOWN: Tunnel0 temporarily disabled due to recursive routing`। তাই WAN network OSPF-এ দেবেন না, এবং destination-এর জন্য static/default route রাখুন।
#expected
`show ip ospf neighbor` → FULL/ - on Tunnel0।

@verify
[[term title="HQ - verification"]]
HQ# show crypto isakmp sa
IPv4 Crypto ISAKMP SA
dst             src             state          conn-id status
198.51.100.2    203.0.113.2     QM_IDLE           1001 ACTIVE
HQ# show crypto ipsec sa | include encaps|decaps|mode
    #pkts encaps: 1284, #pkts encrypt: 1284, #pkts digest: 1284
    #pkts decaps: 1279, #pkts decrypt: 1279, #pkts verify: 1279
        in use settings ={Transport, }
HQ# show ip route ospf
O        10.20.0.0/24 [110/1001] via 172.16.0.2, 00:04:12, Tunnel0
HQ# show interface tunnel 0 | include Tunnel protection|line protocol
Tunnel0 is up, line protocol is up
  Tunnel protection via IPSec (profile "GRE-PROTECT")
HQ# ping 10.20.0.1 source g0/0
!!!!!
[[/term]]
- ISAKMP SA **QM_IDLE** = Phase 1 সম্পূর্ণ।
- encaps/decaps বাড়ছে = traffic encrypt হচ্ছে।
- Branch LAN route OSPF দিয়ে Tunnel0-এ।

**Static VTI-র সাথে তুলনা:** একই কাজ GRE ছাড়া সরাসরি IPsec tunnel দিয়ে: Tunnel0-এ `tunnel mode ipsec ipv4` + একই `tunnel protection` (তখন transform set-এ tunnel mode)। VTI-তে GRE header নেই (overhead কম) এবং routing protocol চলে, কিন্তু শুধু IP বহন করে।

@trouble
Problem | Cause | Fix
ISAKMP SA MM_NO_STATE | Phase 1 policy বা key অমিল, UDP 500 block | দুই দিকের policy, `crypto isakmp key ... address`
SA আছে কিন্তু decaps 0 | অন্য দিকে tunnel protection নেই বা transform set অমিল | দুই দিকে profile ও transform set
%TUN-5-RECURDOWN | tunnel destination tunnel দিয়েই শেখা | WAN subnet OSPF থেকে বাদ, static route
বড় file transfer আটকে যায় | MTU/fragmentation | `ip mtu 1400`, `ip tcp adjust-mss 1360`
NAT-এর পেছনের branch | ESP NAT পার হয় না | NAT-T (UDP 4500) স্বয়ংক্রিয়, firewall-এ UDP 4500 খুলুন

@summary
WAN reachability নিশ্চিত করে GRE tunnel বানালাম, ISAKMP policy ও PSK, transport mode transform set ও IPsec profile দিয়ে tunnel protection করলাম, MTU/MSS ঠিক করলাম, tunnel-এর উপর OSPF চালালাম, recursive routing এড়ালাম এবং crypto SA দিয়ে encryption প্রমাণ করলাম।

@outcomes
- GRE, IPsec ও GRE-over-IPsec-এর পার্থক্য ব্যাখ্যা করতে পারবেন
- IKE Phase 1/2 ও tunnel protection configure করতে পারবেন
- Tunnel-এর উপর routing protocol ও recursive routing সমস্যা সামলাতে পারবেন

@practice
1. একই lab IKEv2 দিয়ে করুন (`crypto ikev2 keyring`, `crypto ikev2 profile`, `set ikev2-profile`)।
2. দ্বিতীয় branch যোগ করে DMVPN Phase 2 (mGRE + NHRP) দিয়ে দুই branch-কে সরাসরি যুক্ত করুন।
3. Static VTI (`tunnel mode ipsec ipv4`) দিয়ে একই topology করে overhead তুলনা করুন।

@seo
description: CCNP Lab 9 বাংলায়: Cisco GRE over IPsec tunnel protection, ISAKMP policy pre-shared key, transform set transport mode, IPsec profile, OSPF over GRE, recursive routing ও show crypto SA – CLI।
keywords: GRE over IPsec Cisco, tunnel protection ipsec profile, ISAKMP policy, transform set, OSPF over GRE, recursive routing tunnel, ENCOR VPN lab, CCNP lab bangla
LAB,
];
