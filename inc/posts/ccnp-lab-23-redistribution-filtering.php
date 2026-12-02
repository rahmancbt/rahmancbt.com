<?php
return [
    'title'   => 'CCNP Lab 23: Route Redistribution ও Filtering – Prefix-list, Distribute-list, Route-map ও Administrative Distance',
    'cat'     => 'ccnp',
    'date'    => '2026-12-17',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-redistribution-filtering.svg',
    'summary' => 'ENARSI redistribution গভীরে: মাল্টিপয়েন্ট redistribution-এ routing loop/suboptimal path কারণ, route tag দিয়ে loop প্রতিরোধ, prefix-list/distribute-list/route-map দিয়ে filtering, এবং administrative distance manipulation দিয়ে path control।',
    'lab'     => <<<'LAB'
@overview
দুই routing domain জুড়তে redistribution লাগে; কিন্তু দুই জায়গায় (multipoint) করলে loop ও suboptimal path হয়। Tag, filter ও AD দিয়ে তা নিয়ন্ত্রণ।

@scenario
OSPF ও EIGRP domain দুটো ASBR দিয়ে জোড়া। Tag ও filter দিয়ে loop ঠেকাবেন এবং prefix-list/route-map দিয়ে route নিয়ন্ত্রণ করবেন।

@objectives
- Redistribution ও seed metric
- Multipoint loop কারণ
- Route tag দিয়ে প্রতিরোধ
- Prefix-list/distribute-list/route-map
- AD manipulation

@requirements
- R1 (OSPF), R2/ASBR, R3 (EIGRP)

@topology
OSPF domain ⇄ ASBR (route-map/prefix-list) ⇄ EIGRP domain।

@step Redistribution ও seed metric
#purpose
এক protocol-এর route অন্যতে আনা, সঠিক metric সহ।
#config
[[term title="ASBR - redistribute"]]
ASBR(config)# router ospf 1
ASBR(config-router)# redistribute eigrp 100 subnets metric-type 1
ASBR(config)# router eigrp 100
ASBR(config-router)# redistribute ospf 1 metric 1000000 100 255 1 1500
[[/term]]
#explain
- EIGRP-তে redistribute করতে **seed metric** (bw delay rel load mtu) দিতে হয়, নইলে route বিলায় না।
- OSPF-এ `subnets` বাধ্যতামূলক (নইলে শুধু classful); `metric-type 1` cost যোগ করে।
#expected
Route দুই দিকে redistribute।

@step Multipoint loop ও tag
#purpose
দুই ASBR-এ redistribution-এর loop/feedback ঠেকানো।
#config
[[term title="ASBR - tag to prevent loop"]]
ASBR(config)# route-map OSPF-TO-EIGRP permit 10
ASBR(config-route-map)# set tag 100
ASBR(config)# route-map EIGRP-TO-OSPF deny 10
ASBR(config-route-map)# match tag 100
ASBR(config-route-map)# route-map EIGRP-TO-OSPF permit 20
! redistribute-এ route-map যুক্ত করুন
[[/term]]
#explain
এক দিকে redistribute করার সময় tag 100 দিন; উল্টো দিকে ঐ tag-যুক্ত route আবার ফেরত redistribute করবেন না (deny) → loop প্রতিরোধ। Multipoint redistribution-এ tag আদর্শ পদ্ধতি।
#expected
Feedback loop বন্ধ।

@step Filtering (prefix-list/distribute-list)
#purpose
কোন route redistribute/advertise হবে নিয়ন্ত্রণ।
#config
[[term title="filter"]]
ASBR(config)# ip prefix-list ONLY-LAN seq 5 permit 10.1.0.0/16 le 24
ASBR(config)# route-map OSPF-TO-EIGRP permit 10
ASBR(config-route-map)# match ip address prefix-list ONLY-LAN
! distribute-list দিয়ে inbound/outbound:
ASBR(config-router)# distribute-list prefix ONLY-LAN out
[[/term]]
#explain
- **prefix-list** network+mask range (`le`/`ge`) দিয়ে নির্দিষ্ট; ACL-এর চেয়ে ভালো।
- route-map-এ `match` করে শুধু ঐগুলো redistribute; distribute-list protocol-এর advertise ফিল্টার করে।
#expected
শুধু কাঙ্ক্ষিত route।

@step AD manipulation
#purpose
Suboptimal path বা redistribution path ঠিক করা।
#config
[[term title="ASBR - distance"]]
ASBR(config)# router ospf 1
ASBR(config-router)# distance 125 0.0.0.0 255.255.255.255 ONLY-LAN
! বা EIGRP external AD (default 170) বদলানো
ASBR(config)# router eigrp 100
ASBR(config-router)# distance eigrp 90 171
[[/term]]
#explain
AD ঠিক করে কোন protocol-এর route বিশ্বাস করবে (ছোট AD জেতে)। Mutual redistribution-এ suboptimal/feedback হলে AD দিয়ে আসল path পছন্দ করানো যায়।
#expected
সঠিক path নির্বাচিত।

@verify
[[term title="verify"]]
R1# show ip route | include E1|E2|EX
R1# traceroute 172.16.1.1
ASBR# show route-map
ASBR# show ip ospf database external
[[/term]]
**Lab সফল যদি:** দুই domain-এর route পরস্পর পৌঁছায়, কোনো loop/suboptimal নেই, filter প্রত্যাশিত route দেখায়।

@trouble
Problem | Possible Cause | Solution
EIGRP route বিলায় না | seed metric নেই | `metric bw delay ...`
Routing loop | multipoint feedback | tag + deny
সব route যায় | filter নেই | prefix-list + route-map
Suboptimal path | AD | distance দিয়ে ঠিক করুন

@summary
Redistribution, seed metric, multipoint loop প্রতিরোধ (tag), prefix-list/distribute-list/route-map filtering ও AD manipulation শিখলাম – নিরাপদ, নিয়ন্ত্রিত route redistribution।

@outcomes
- দুই protocol-এর মধ্যে redistribute করতে পারবেন
- Loop ঠেকাতে tag ব্যবহার করবেন
- Filter ও AD দিয়ে path নিয়ন্ত্রণ করবেন

@practice
- একটা prefix-list দিয়ে শুধু /24 redistribute করুন।
- tag না দিয়ে multipoint loop তৈরি করে দেখুন, তারপর ঠিক করুন।
- AD বদলে path switch করান।

@seo
description: CCNP Lab 23 বাংলায়: route redistribution, seed metric, route tag দিয়ে loop প্রতিরোধ, prefix-list/distribute-list/route-map filtering ও administrative distance – Cisco ENARSI।
keywords: route redistribution bangla, route tag loop, prefix-list distribute-list, route-map, administrative distance, enarsi
LAB,
];
