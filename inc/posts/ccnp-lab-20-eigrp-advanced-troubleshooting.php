<?php
return [
    'title'   => 'CCNP Lab 20: Advanced EIGRP ও Troubleshooting – Stub, SIA, Summarization, Load Balancing ও Authentication',
    'cat'     => 'ccnp',
    'date'    => '2026-12-14',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-eigrp-advanced-troubleshooting.svg',
    'summary' => 'ENARSI EIGRP: EIGRP stub দিয়ে query boundary, Stuck-In-Active (SIA) কারণ ও সমাধান, manual summarization, variance দিয়ে unequal-cost load balancing, MD5/key-chain authentication এবং neighbor/route troubleshooting।',
    'lab'     => <<<'LAB'
@overview
Lab 3-এ EIGRP named mode করেছি; এখানে scale ও stability — stub, SIA, summarization, unequal load balance ও troubleshooting।

@scenario
Hub-spoke EIGRP; spoke-কে stub করে query সীমিত করবেন, summarization করবেন, variance দিয়ে load balance করবেন এবং SIA সমস্যা বুঝবেন।

@objectives
- EIGRP stub ও query scoping
- SIA কারণ ও সমাধান
- Manual summarization
- Variance (unequal load balance)
- Authentication ও troubleshooting

@requirements
- তিন router (hub R1, R2, stub R3)

@topology
R1 (hub) ⇄ R2, R1 ⇄ R3 (stub); AS 100।

@step EIGRP stub ও query
#purpose
Spoke-এ অপ্রয়োজনীয় query ঠেকিয়ে convergence ও SIA ঝুঁকি কমানো।
#config
[[term title="R3 - stub"]]
R3(config)# router eigrp 100
R3(config-router)# eigrp stub connected summary
! R1 R3-কে stub হিসেবে দেখে — R3-কে query করবে না
[[/term]]
#explain
Stub router শুধু নির্দিষ্ট route advertise করে এবং **query পায় না** → SIA ঝুঁকি ও query domain ছোট হয় (hub-spoke-এ গুরুত্বপূর্ণ)।
#expected
R3 stub, query boundary।

@step SIA বোঝা ও ঠেকানো
#purpose
Stuck-In-Active সবচেয়ে সাধারণ EIGRP সমস্যা।
#config
[[term title="SIA"]]
! Route active হয় (feasible successor নেই), query যায়; reply না এলে SIA
! কারণ: দূর/ধীর link, বড় query domain, একমুখী link, CPU
! সমাধান: summarization, stub, SIA timer, link ঠিক করা
R1# show ip eigrp topology active
[[/term]]
#explain
Feasible successor না থাকলে route active হয়ে query পাঠায়; reply না পেলে **SIA** → neighbor down। Query domain ছোট রাখা (stub/summary) মূল প্রতিকার।
#expected
SIA কারণ বোঝা।

@step Summarization
#purpose
Route table ছোট ও query boundary তৈরি।
#config
[[term title="R1 - summary"]]
R1(config)# interface g0/1
R1(config-if)# ip summary-address eigrp 100 10.1.0.0 255.255.0.0
[[/term]]
#explain
Manual summary interface-এ দেওয়া হয় (OSPF-এর মতো ABR-এ নয়)। Summary query boundary তৈরি করে — summary-র ভেতরের flap পেছনে query পাঠায় না।
#expected
Summarized route, ছোট query domain।

@step Variance ও authentication
#purpose
Unequal-cost load balance ও নিরাপত্তা।
#config
[[term title="R1 - variance + auth"]]
R1(config-router)# variance 2
R1(config-router)# maximum-paths 4
! authentication (key-chain):
R1(config)# key chain EIGRP-KEY
R1(config-keychain)# key 1
R1(config-keychain-key)# key-string EigrpKey1
R1(config)# interface g0/1
R1(config-if)# ip authentication mode eigrp 100 md5
R1(config-if)# ip authentication key-chain eigrp 100 EIGRP-KEY
[[/term]]
#explain
- **variance N** → feasible distance-এর N গুণ পর্যন্ত path load balance (feasible successor হতে হবে)।
- Authentication key-chain দিয়ে neighbor যাচাই; দুই পাশে একই key।
#expected
Unequal load balance ও auth।

@verify
[[term title="verify"]]
R1# show ip eigrp neighbors
R1# show ip eigrp topology
R1# show ip route eigrp
R1# show ip protocols | include stub|variance
[[/term]]
**Lab সফল যদি:** R3 stub (query পায় না), summary কাজ করে, variance দিয়ে একাধিক path, auth-এ neighbor up।

@trouble
Problem | Possible Cause | Solution
Neighbor up হয় না | K-value/AS/auth mismatch | AS, K-values, key মিলান
SIA → neighbor flap | বড় query domain | stub + summarization
Load balance হয় না | feasible successor নেই | variance + FS শর্ত
Route নেই | summary/filter | summary ও distribute-list দেখুন

@summary
EIGRP stub, SIA কারণ ও প্রতিকার, summarization, variance load balancing ও authentication এবং troubleshooting শিখলাম – scalable, stable EIGRP।

@outcomes
- Stub ও summarization দিয়ে query সীমিত করতে পারবেন
- SIA নির্ণয় ও প্রতিকার করবেন
- Variance দিয়ে load balance করবেন

@practice
- R3-কে `eigrp stub connected` করে query আচরণ দেখুন।
- একটা link ধীর করে SIA সিমুলেট করুন।
- variance 3 দিয়ে path সংখ্যা দেখুন।

@seo
description: CCNP Lab 20 বাংলায়: advanced EIGRP, stub, SIA, summarization, variance load balancing, authentication ও troubleshooting – Cisco ENARSI EIGRP।
keywords: eigrp stub bangla, stuck in active sia, eigrp summarization, variance load balancing, eigrp authentication, enarsi
LAB,
];
