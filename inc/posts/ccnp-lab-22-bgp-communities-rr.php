<?php
return [
    'title'   => 'CCNP Lab 22: BGP Communities, Route Reflector ও Path Manipulation',
    'cat'     => 'ccnp',
    'date'    => '2026-12-16',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-bgp-communities-rr.svg',
    'summary' => 'ENARSI/ENCOR BGP: iBGP full-mesh সমস্যা ও Route Reflector সমাধান, BGP community (no-export, no-advertise, custom) দিয়ে policy signaling, এবং path manipulation (weight, local-pref, AS-path prepend, MED) দিয়ে inbound/outbound traffic নিয়ন্ত্রণ।',
    'lab'     => <<<'LAB'
@overview
Lab 2/5-এ BGP basics করেছি; এখানে scale (Route Reflector), policy signaling (community) ও path control গভীরে।

@scenario
একটা AS-এ iBGP; full-mesh এড়াতে Route Reflector; edge-এ community tag করে inbound/outbound path নিয়ন্ত্রণ করবেন।

@objectives
- iBGP full-mesh ও RR
- BGP community
- Path attribute (weight, local-pref)
- AS-path prepend, MED
- Verification

@requirements
- কয়েকটা router, একাধিক AS/ISP

@topology
RR ⇄ Client1/Client2 (iBGP RR); Edge → Internet (community/path control)।

@step iBGP full-mesh ও Route Reflector
#purpose
iBGP learned route অন্য iBGP peer-এ advertise হয় না → full-mesh লাগে; RR তা সরল করে।
#config
[[term title="RR - route reflector"]]
RR(config)# router bgp 65000
RR(config-router)# neighbor 10.0.0.1 remote-as 65000
RR(config-router)# neighbor 10.0.0.1 route-reflector-client
RR(config-router)# neighbor 10.0.0.2 remote-as 65000
RR(config-router)# neighbor 10.0.0.2 route-reflector-client
[[/term]]
#explain
RR তার client-দের থেকে শেখা route অন্য client-দের reflect করে → full-mesh (n(n-1)/2 peer) লাগে না। Cluster-id ও originator-id loop ঠেকায়।
#expected
RR ছাড়াই client-রা পরস্পরের route পায়।

@step BGP community
#purpose
Route-এ tag দিয়ে policy signal করা।
#config
[[term title="Edge - community"]]
Edge(config)# ip bgp-community new-format
Edge(config)# route-map SET-COMM permit 10
Edge(config-route-map)# set community 65000:100 no-export
Edge(config)# router bgp 65000
Edge(config-router)# neighbor 10.0.0.9 route-map SET-COMM out
Edge(config-router)# neighbor 10.0.0.9 send-community
[[/term]]
#explain
- **Community** route-এর সাথে একটা tag; peer সেই tag দেখে policy নেয়।
- `no-export` → eBGP-তে ছড়াবে না; `no-advertise` → কোনো peer-এ নয়। Custom (65000:100) নিজের policy-তে।
- `send-community` না দিলে community যায় না।
#expected
Route-এ community tag।

@step Path manipulation
#purpose
কোন path দিয়ে traffic যাবে/আসবে নিয়ন্ত্রণ।
#config
[[term title="path control"]]
! Outbound (আমরা কোথা দিয়ে বের হব): weight (local), local-pref (AS-wide)
Edge(config-router)# neighbor 1.1.1.1 weight 200
Edge(config)# route-map LP permit 10
Edge(config-route-map)# set local-preference 200
! Inbound (অন্যে কোন path-এ আমাদের কাছে আসবে): AS-path prepend, MED
Edge(config)# route-map PREPEND permit 10
Edge(config-route-map)# set as-path prepend 65000 65000
Edge(config-route-map)# set metric 50
[[/term]]
#explain
BGP best-path order: Weight (বড়, local) → Local-Pref (বড়, AS-wide) → ... → AS-Path (ছোট) → MED (ছোট)। Outbound নিয়ন্ত্রণ weight/local-pref; inbound নিয়ন্ত্রণ prepend/MED (কম নিশ্চিত, কারণ remote-এর সিদ্ধান্ত)।
#expected
Traffic কাঙ্ক্ষিত path-এ।

@step Verification ও troubleshooting
#purpose
Best path কেন তা দেখা।
#config
[[term title="verify"]]
Edge# show ip bgp
Edge# show ip bgp 203.0.113.0
  ... community: 65000:100 no-export
  ... best, local pref 200
Edge# show ip bgp neighbors 1.1.1.1 advertised-routes
[[/term]]
#explain
`show ip bgp <prefix>` attribute ও best-path কারণ দেখায়; `advertised/received-routes` কী পাঠানো/পাওয়া যাচাই করে।
#expected
Attribute ও best path নিশ্চিত।

@verify
[[term title="verify"]]
RR# show ip bgp summary
Edge# show ip bgp 203.0.113.0 | include best|community|local
[[/term]]
**Lab সফল যদি:** RR দিয়ে iBGP scale হয়, community tag যায়, weight/local-pref/prepend অনুযায়ী path নির্বাচিত।

@trouble
Problem | Possible Cause | Solution
iBGP route নেই | full-mesh/RR নেই | RR client বা full-mesh
Community যায় না | send-community বাদ | `neighbor ... send-community`
Path বদলায় না | attribute order | weight>local-pref>...>AS-path>MED
Inbound কাজ করে না | remote সিদ্ধান্ত | prepend/MED (গ্যারান্টি নয়)

@summary
Route Reflector দিয়ে iBGP scale, community দিয়ে policy signaling এবং weight/local-pref/AS-path prepend/MED দিয়ে path manipulation শিখলাম – enterprise/SP BGP policy।

@outcomes
- Route Reflector configure করতে পারবেন
- Community দিয়ে policy দিতে পারবেন
- Inbound/outbound path নিয়ন্ত্রণ করবেন

@practice
- দুই ISP-তে local-pref দিয়ে primary/backup করুন।
- no-export community দিয়ে একটা route আটকান।
- AS-path prepend দিয়ে inbound path বদলান।

@seo
description: CCNP Lab 22 বাংলায়: BGP route reflector, community (no-export), weight, local-preference, AS-path prepend ও MED – Cisco BGP path manipulation (ENARSI)।
keywords: bgp route reflector bangla, bgp community, local preference weight, as-path prepend, med, bgp path manipulation
LAB,
];
