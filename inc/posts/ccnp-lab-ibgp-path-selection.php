<?php
return [
    'title'   => 'CCNP Lab 5: iBGP ও BGP Path Selection – Next-Hop-Self, Weight, Local Preference, AS-Path Prepend ও MED (Dual ISP)',
    'cat'     => 'ccnp',
    'date'    => '2026-10-01',
    'level'   => 'Advanced',
    'time'    => '75 min lab',
    'image'   => '/images/blog/ccnp-lab-ibgp-path-selection.svg',
    'summary' => 'দুই ISP-তে যুক্ত company: দুই edge router-এর মধ্যে iBGP ও next-hop-self, নিজের prefix advertise, route-map দিয়ে local preference (outbound traffic ISP-A দিয়ে), weight, AS-path prepend দিয়ে inbound traffic নিয়ন্ত্রণ, MED-এর ভূমিকা এবং BGP best path algorithm।',
    'lab'     => <<<'LAB'
@overview
CCNP Lab 2-এ তিন AS-এর মধ্যে eBGP দেখেছি। বাস্তব enterprise-এ company-র নিজের AS ও public prefix থাকে, দুই ISP-তে যুক্ত (**multihoming**)। তখন প্রশ্ন দুটো:

দিক | প্রশ্ন | Tool
Outbound | আমাদের traffic কোন ISP দিয়ে বের হবে? | Weight (শুধু ঐ router), **Local Preference** (পুরো AS)
Inbound | internet আমাদের কাছে কোন ISP দিয়ে আসবে? | **AS-path prepend**, MED (একই neighbor AS হলে), more-specific prefix

BGP best path-এর ক্রম (মুখস্থ: "We Love Oranges AS Oranges Mean Pure Refreshment"):

# | Attribute | পছন্দ
1 | Weight (Cisco) | বেশি
2 | Local Preference | বেশি (default 100)
3 | Locally originated | নিজের তৈরি
4 | AS-path length | ছোট
5 | Origin | IGP < EGP < incomplete
6 | MED | কম
7 | eBGP over iBGP | eBGP
8 | IGP metric to next hop | কম
9 | Oldest eBGP / lowest router-ID | tie-breaker

@scenario
Company AS 65001, prefix **198.51.100.0/24**। CE1 → ISP-A (AS 64500, দ্রুত fiber, primary), CE2 → ISP-B (AS 64600, backup)। চাহিদা:

- সব outbound traffic ISP-A দিয়ে; ISP-A নষ্ট হলে ISP-B।
- Internet থেকে আসা traffic-ও ISP-A দিয়ে আসা উচিত।
- CE1 ও CE2 একে অপরের শেখা route জানবে (iBGP)।

@objectives
- eBGP দুই ISP-তে ও CE1–CE2 iBGP
- next-hop-self
- নিজের prefix advertise (network + Null0)
- Route-map দিয়ে local preference
- Weight-এর প্রভাব
- AS-path prepend দিয়ে inbound নিয়ন্ত্রণ
- MED কখন কাজ করে
- `show ip bgp` দিয়ে best path বিশ্লেষণ

@requirements
- CML/GNS3-এ ৪টা IOSv/CSR
- CCNP Lab 2 (eBGP)

@topology
CE1 ↔ ISP-A, CE2 ↔ ISP-B, CE1 ↔ CE2 (iBGP), ISP-A ↔ ISP-B (internet core)।

@table
Link / Prefix | Address | Note
CE1–ISP-A | 100.64.1.2 / 100.64.1.1 (/30) | eBGP 65001–64500
CE2–ISP-B | 100.64.2.2 / 100.64.2.1 (/30) | eBGP 65001–64600
CE1–CE2 | 10.0.12.1 / 10.0.12.2 (/30) | iBGP AS 65001
ISP-A–ISP-B | 100.64.3.1 / 100.64.3.2 (/30) | eBGP 64500–64600
Company prefix | 198.51.100.0/24 | CE1 ও CE2 দুটোই advertise
Internet test prefixes | 203.0.113.0/24 (ISP-A Lo0), 192.0.2.0/24 (ISP-B Lo0) | –

@step ISP-দের মধ্যে BGP (internet simulation)
#purpose
দুই ISP একে অপরের prefix জানে, তাই প্রতিটা prefix company-তে দুই পথে আসবে।
#config
[[term title="ISP-A and ISP-B"]]
ISP-A(config)# router bgp 64500
ISP-A(config-router)# neighbor 100.64.1.2 remote-as 65001
ISP-A(config-router)# neighbor 100.64.3.2 remote-as 64600
ISP-A(config-router)# network 203.0.113.0 mask 255.255.255.0
ISP-B(config)# router bgp 64600
ISP-B(config-router)# neighbor 100.64.2.2 remote-as 65001
ISP-B(config-router)# neighbor 100.64.3.1 remote-as 64500
ISP-B(config-router)# network 192.0.2.0 mask 255.255.255.0
[[/term]]
#explain
ISP-দের loopback-এ 203.0.113.1/24 ও 192.0.2.1/24 আগে থেকে দিন; `network` statement-এর prefix routing table-এ হুবহু থাকতে হয়।
#expected
ISP-A ও ISP-B-র মধ্যে Established।

@step CE1 ও CE2: eBGP, iBGP, next-hop-self
#purpose
Company-র দুই router নিজেদের ISP ও একে অপরের সাথে।
#config
[[term title="CE1"]]
CE1(config)# ip route 198.51.100.0 255.255.255.0 null0
CE1(config)# router bgp 65001
CE1(config-router)# bgp router-id 1.1.1.1
CE1(config-router)# neighbor 100.64.1.1 remote-as 64500
CE1(config-router)# neighbor 10.0.12.2 remote-as 65001
CE1(config-router)# neighbor 10.0.12.2 next-hop-self
CE1(config-router)# network 198.51.100.0 mask 255.255.255.0
[[/term]]
[[term title="CE2"]]
CE2(config)# ip route 198.51.100.0 255.255.255.0 null0
CE2(config)# router bgp 65001
CE2(config-router)# bgp router-id 2.2.2.2
CE2(config-router)# neighbor 100.64.2.1 remote-as 64600
CE2(config-router)# neighbor 10.0.12.1 remote-as 65001
CE2(config-router)# neighbor 10.0.12.1 next-hop-self
CE2(config-router)# network 198.51.100.0 mask 255.255.255.0
[[/term]]
#explain
- Null0 static route: prefix-টা সবসময় table-এ থাকে, তাই BGP advertise করতে পারে (আসল LAN-গুলো ভেতরে আরও নির্দিষ্ট route দিয়ে আছে)।
- **next-hop-self**: eBGP route iBGP-তে পাঠানোর সময় next hop বদলায় না (যেমন 100.64.1.1), যা CE2 চেনে না। next-hop-self দিলে next hop হয় CE1-এর নিজের IP।
- বড় network-এ iBGP loopback দিয়ে (`update-source Loopback0`) ও IGP দিয়ে loopback reachable রাখা হয়।
#expected
প্রতিটা CE-তে দুটো neighbor Established।

@step Default best path দেখা
#purpose
কিছু না বদলালে BGP কোনটা বেছে নেয় এবং কেন।
#config
[[term title="CE2 - BGP table"]]
CE2# show ip bgp
     Network          Next Hop            Metric LocPrf Weight Path
 *>  192.0.2.0        100.64.2.1               0             0 64600 i
 * i                  10.0.12.1                0    100      0 64500 64600 i
 *>  198.51.100.0     0.0.0.0                  0         32768 i
 * i                  10.0.12.1                0    100      0 i
 *   203.0.113.0      100.64.2.1                             0 64600 64500 i
 *>i                  10.0.12.1                0    100      0 64500 i
[[/term]]
#explain
- 192.0.2.0: CE2-র সরাসরি পথ AS-path 1 hop, CE1 হয়ে 2 hop → ISP-B। এটা চাহিদার বিপরীত (আমরা সব ISP-A দিয়ে চাই)।
- 203.0.113.0: CE1 হয়ে (AS-path 1) ভালো → ISP-A।
- নিজের prefix-এর weight 32768 (locally originated)।
#expected
প্রতিটা prefix-এর best (`>`) বোঝা যায়।

@step Local preference: সব outbound ISP-A দিয়ে
#purpose
CE1 ISP-A থেকে আসা সব route-এ local preference 200 দেবে; iBGP দিয়ে CE2-ও জানবে, পুরো AS ISP-A পছন্দ করবে।
#config
[[term title="CE1 - local preference"]]
CE1(config)# route-map FROM-ISP-A permit 10
CE1(config-route-map)# set local-preference 200
CE1(config-route-map)# exit
CE1(config)# router bgp 65001
CE1(config-router)# neighbor 100.64.1.1 route-map FROM-ISP-A in
CE1(config-router)# end
CE1# clear ip bgp 100.64.1.1 soft in
CE2# show ip bgp 192.0.2.0
BGP routing table entry for 192.0.2.0/24
Paths: (2 available, best #2, table default)
  64600
    100.64.2.1 from 100.64.2.1 (100.64.3.2)
      Origin IGP, metric 0, localpref 100, valid, external
  64500 64600
    10.0.12.1 from 10.0.12.1 (1.1.1.1)
      Origin IGP, metric 0, localpref 200, valid, internal, best
[[/term]]
#explain
- Local preference (ধাপ ২) AS-path length (ধাপ ৪)-এর আগে দেখা হয়, তাই লম্বা পথ হলেও ISP-A জেতে।
- `soft in` → session না ভেঙে policy আবার প্রয়োগ।
- ISP-A নষ্ট হলে localpref 200-র route চলে যায়, ISP-B-র (100) route ব্যবহার হয় = স্বয়ংক্রিয় failover।
#expected
CE2-তেও সব best path CE1 (ISP-A) দিয়ে।

@step Weight: শুধু একটা router-এর সিদ্ধান্ত
#purpose
Weight local preference-এর আগে আসে কিন্তু router-এর বাইরে যায় না।
#config
[[term title="CE2 - weight (test then remove)"]]
CE2(config)# router bgp 65001
CE2(config-router)# neighbor 100.64.2.1 weight 500
CE2(config-router)# end
CE2# clear ip bgp 100.64.2.1 soft in
CE2# show ip bgp 192.0.2.0 | include best
      Origin IGP, metric 0, localpref 100, weight 500, valid, external, best
CE2(config)# router bgp 65001
CE2(config-router)# no neighbor 100.64.2.1 weight 500
[[/term]]
#explain
Weight 500 দেওয়ায় শুধু CE2 নিজে ISP-B পছন্দ করল (local pref 200 থাকলেও); CE1-এর সিদ্ধান্ত বদলায়নি। পরীক্ষার পরে মুছে দিলাম, কারণ আমাদের policy পুরো AS-এ ISP-A।
#expected
Weight-এর প্রভাব ও সীমা বোঝা।

@step AS-path prepend: inbound traffic ISP-A দিয়ে
#purpose
Internet-এর অন্য router-রা কোন পথে আমাদের কাছে আসবে সেটা আমরা সরাসরি নিয়ন্ত্রণ করতে পারি না; ISP-B দিয়ে পাঠানো announcement-এ AS-path লম্বা করে সেটাকে কম আকর্ষণীয় করি।
#config
[[term title="CE2 - prepend toward ISP-B"]]
CE2(config)# route-map TO-ISP-B permit 10
CE2(config-route-map)# set as-path prepend 65001 65001 65001
CE2(config-route-map)# exit
CE2(config)# router bgp 65001
CE2(config-router)# neighbor 100.64.2.1 route-map TO-ISP-B out
CE2(config-router)# end
CE2# clear ip bgp 100.64.2.1 soft out
ISP-B# show ip bgp 198.51.100.0
Paths: (2 available, best #1)
  64500 65001
    100.64.3.1 from 100.64.3.1
      Origin IGP, localpref 100, valid, external, best
  65001 65001 65001 65001
    100.64.2.2 from 100.64.2.2
      Origin IGP, localpref 100, valid, external
[[/term]]
#explain
- ISP-B এখন company-তে পৌঁছাতে ISP-A হয়ে যাবে (AS-path 2 বনাম 4)।
- নিজের AS নম্বরই prepend করবেন; অন্যের AS দিলে loop prevention-এ সমস্যা।
- **MED**: একই neighbor AS-এ দুটো link থাকলে (যেমন দুটোই ISP-A) কম MED দিয়ে বলা যায় কোন link দিয়ে আসুক (`set metric 50`)। ভিন্ন AS-এর মধ্যে MED default-এ তুলনা হয় না।
- ISP-রা অনেক সময় BGP **community** দিয়ে তাদের ভেতরে local-pref নিয়ন্ত্রণের সুযোগ দেয়, prepend-এর চেয়ে কার্যকর।
#expected
ISP-B-র best path ISP-A হয়ে।

@verify
[[term title="Verification"]]
CE1# show ip bgp summary
Neighbor        V    AS MsgRcvd MsgSent   TblVer  InQ OutQ Up/Down  State/PfxRcd
10.0.12.2       4 65001      42      45       12    0    0 00:25:10        3
100.64.1.1      4 64500      38      40       12    0    0 00:25:30        2
CE2# show ip route bgp
B     192.0.2.0/24 [200/0] via 10.0.12.1, 00:05:12
B     203.0.113.0/24 [200/0] via 10.0.12.1, 00:05:12
CE1(config)# interface g0/1
CE1(config-if)# shutdown
CE2# show ip route bgp
B     192.0.2.0/24 [20/0] via 100.64.2.1, 00:00:04
B     203.0.113.0/24 [20/0] via 100.64.2.1, 00:00:04
[[/term]]
- স্বাভাবিক অবস্থায় CE2-ও ISP-A (CE1) দিয়ে বের হয় (AD 200 = iBGP)।
- ISP-A link বন্ধ করলে CE2 নিজের ISP-B (AD 20 = eBGP) ব্যবহার করে।

@trouble
Problem | Cause | Fix
iBGP route আছে কিন্তু `>` নেই | next hop unreachable | `next-hop-self` বা IGP-তে next hop
Local pref কাজ করে না | route-map neighbor-এ in দিকে নেই বা clear করা হয়নি | `neighbor ... route-map X in`, `clear ip bgp * soft`
নিজের prefix advertise হয় না | routing table-এ হুবহু prefix নেই | Null0 static বা সঠিক mask
Prepend দেখা যায় না | out route-map বা soft out নেই | `route-map ... out`, `clear ... soft out`
iBGP-তে শেখা route আরেক iBGP-তে যায় না | iBGP split horizon | full mesh বা route reflector

@summary
দুই ISP-তে eBGP ও CE1–CE2 iBGP (next-hop-self) দিয়ে multihoming বানালাম, default best path বিশ্লেষণ করলাম, local preference দিয়ে outbound traffic ISP-A-তে, weight-এর local প্রভাব দেখলাম, AS-path prepend দিয়ে inbound traffic নিয়ন্ত্রণ করলাম এবং failover যাচাই করলাম।

@outcomes
- BGP best path algorithm ক্রমানুসারে প্রয়োগ করতে পারবেন
- iBGP ও next-hop-self configure করতে পারবেন
- Outbound ও inbound traffic engineering করতে পারবেন

@practice
1. CE1-এ prefix-list দিয়ে শুধু নিজের /24 ISP-তে পাঠান (transit AS হওয়া রোধ): `ip prefix-list OWN permit 198.51.100.0/24` + `neighbor ... prefix-list OWN out`।
2. দুটো /25 more-specific শুধু ISP-A-তে পাঠিয়ে inbound নিয়ন্ত্রণ করুন।
3. তৃতীয় iBGP router যোগ করে route reflector (`neighbor x route-reflector-client`) বানান।

@seo
description: CCNP Lab 5 বাংলায়: iBGP next-hop-self, BGP best path selection, weight, local preference route-map, AS-path prepend, MED এবং dual ISP multihoming failover – Cisco CLI step-by-step।
keywords: BGP path selection, BGP local preference, AS path prepend, iBGP next-hop-self, BGP weight MED, dual ISP BGP, ENARSI BGP lab, CCNP lab bangla
LAB,
];
