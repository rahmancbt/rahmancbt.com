<?php
return [
    'title'   => 'CCNP Lab 21: OSPF Areas, LSA Types ও Filtering – Stub, NSSA, Totally Stubby ও Virtual Link',
    'cat'     => 'ccnp',
    'date'    => '2026-12-15',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-ospf-areas-lsa.svg',
    'summary' => 'ENARSI OSPF: LSA type (1-5, 7), area type (standard, stub, totally stubby, NSSA, totally NSSA), virtual link দিয়ে discontiguous area 0 মেরামত, এবং inter-area/external route filtering (area range, filter-list, distribute-list)।',
    'lab'     => <<<'LAB'
@overview
বড় OSPF-এ area ও LSA বোঝা জরুরি। বিশেষ area type edge router-এর LSA/route কমিয়ে stability ও resource বাঁচায়; virtual link ভাঙা backbone জোড়ে।

@scenario
Backbone area 0; একটা stub, একটা NSSA area। Area range দিয়ে summarize, filtering করবেন এবং virtual link বুঝবেন।

@objectives
- LSA type 1-5, 7
- Stub/totally stubby
- NSSA/totally NSSA
- Virtual link
- Inter-area ও external filtering

@requirements
- কয়েকটা router, multi-area OSPF

@topology
Area 0 (backbone) ⇄ ABR ⇄ Area 1 (stub), Area 2 (NSSA)।

@step LSA type
#purpose
কোন LSA কী বহন করে।
#config
[[term title="lsa types"]]
! Type 1 Router LSA     — area-এর ভেতরে router ও link
! Type 2 Network LSA    — multi-access segment (DR)
! Type 3 Summary LSA    — inter-area route (ABR)
! Type 4 ASBR Summary   — ASBR-এর পথ (ABR)
! Type 5 External LSA   — redistributed route (ASBR)
! Type 7 NSSA External  — NSSA-এর ভেতরে external (ABR type-7→5 করে)
R1# show ip ospf database
[[/term]]
#explain
Stub area type 5 (external) ঢুকতে দেয় না; totally stubby type 3-ও না (শুধু default)। NSSA external আনতে দেয় কিন্তু type 7 হিসেবে।
#expected
LSA type চেনা।

@step Stub ও totally stubby
#purpose
Edge area-তে LSA কমানো।
#config
[[term title="Area 1 - stub"]]
! সব router area 1-এ:
R?(config-router)# area 1 stub
! ABR-এ totally stubby:
ABR(config-router)# area 1 stub no-summary
[[/term]]
#explain
- **Stub**: type 5 বন্ধ, external-এর বদলে default।
- **Totally stubby** (`no-summary`): type 3+5 বন্ধ, শুধু default — edge router-এর table খুব ছোট। Area-এর **সব** router-এ `area X stub` দিতে হবে।
#expected
Area 1-এ কম route, default।

@step NSSA
#purpose
Stub area-তে কিছু external আনা দরকার হলে।
#config
[[term title="Area 2 - NSSA"]]
ABR(config-router)# area 2 nssa
! totally NSSA:
ABR(config-router)# area 2 nssa no-summary
! NSSA ASBR-এ default inject:
ASBR(config-router)# area 2 nssa default-information-originate
[[/term]]
#explain
NSSA stub-এর মতো কিন্তু নিজের external (type 7) আনতে পারে; ABR type 7→type 5 অনুবাদ করে backbone-এ দেয়। Totally NSSA type 3-ও বন্ধ করে।
#expected
NSSA external আনে, বাকি কমায়।

@step Virtual link ও filtering
#purpose
Discontiguous area 0 জোড়া ও route filtering।
#config
[[term title="virtual link + filter"]]
! Area 3 area 0 থেকে বিচ্ছিন্ন — area 1 দিয়ে virtual link:
ABR1(config-router)# area 1 virtual-link 3.3.3.3
ABR2(config-router)# area 1 virtual-link 1.1.1.1
! Inter-area summarization/filter:
ABR(config-router)# area 1 range 10.1.0.0 255.255.0.0
ABR(config-router)# area 1 filter-list prefix ONLY-LAN in
[[/term]]
#explain
- **Virtual link** transit area দিয়ে logically area 0 প্রসারিত করে (সব area 0-তে যুক্ত থাকা লাগে)।
- `area range` type 3 summarize; `filter-list prefix` inter-area route ফিল্টার করে।
#expected
Backbone অটুট, route নিয়ন্ত্রিত।

@verify
[[term title="verify"]]
R1# show ip ospf database
R1# show ip route ospf      (O IA, O*E2, N2 দেখুন)
ABR# show ip ospf virtual-links
[[/term]]
**Lab সফল যদি:** stub/NSSA area-তে সঠিক LSA/route, virtual link up, filtering প্রত্যাশিত route দেখায়।

@trouble
Problem | Possible Cause | Solution
Area stub হয় না | কিছু router-এ বাদ | area-র সব router-এ stub
NSSA external নেই | ABR translate | ABR NSSA, ASBR type-7
Virtual link down | transit area stub | transit area stub হতে পারে না
Summary ছড়ায় না | ভুল range | area range ও mask

@summary
LSA type, stub/totally stubby, NSSA/totally NSSA, virtual link ও inter-area/external filtering দিয়ে scalable, নিয়ন্ত্রিত multi-area OSPF বানানো শিখলাম।

@outcomes
- LSA ও area type বুঝবেন
- Edge area-তে route কমাতে পারবেন
- Virtual link ও filtering প্রয়োগ করবেন

@practice
- Area 1-কে stub থেকে totally stubby করে table-এর পার্থক্য দেখুন।
- একটা NSSA-তে external redistribute করে type 7→5 দেখুন।
- area range দিয়ে summarize করুন।

@seo
description: CCNP Lab 21 বাংলায়: OSPF LSA types, stub/totally stubby, NSSA, virtual link ও inter-area filtering – Cisco ENARSI OSPF।
keywords: ospf lsa types bangla, stub totally stubby nssa, virtual link, area range filter-list, enarsi ospf
LAB,
];
