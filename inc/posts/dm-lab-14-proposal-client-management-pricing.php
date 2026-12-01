<?php
return [
    'title'   => 'Digital Marketing Lab 14: Proposal Writing, Client Management ও Pricing – Winning Proposal, Milestone, Package, Contract, Onboarding ও Weekly Report',
    'cat'     => 'marketing',
    'date'    => '2026-10-23',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/dm-lab-14-proposal-client-management-pricing.svg',
    'summary' => 'Job পড়ে client-এর আসল সমস্যা ধরা, hook-plan-proof-question কাঠামোয় proposal, milestone ও fixed/hourly বাছাই, local retainer package ও hourly cost হিসাব, scope ও contract, onboarding checklist, Trello client board, weekly report এবং কঠিন client সামলানো।',
    'lab'     => <<<'LAB'
@overview
Skill থাকলেই কাজ আসে না; **proposal** client-কে বোঝায় আপনি তার সমস্যা বুঝেছেন, **pricing** ঠিক করে কাজটা লাভজনক কিনা, আর **client management** ঠিক করে client আবার আসবে কিনা।

@scenario
Upwork-এ একটা job: "Facebook ads for a skincare Shopify store (US), budget $300"। Client-এর store-এ Pixel purchase event নেই। একই সময়ে GreenLeaf আপনাকে মাসিক retainer-এ রাখতে চায়। আপনার কাজ: জেতার মতো proposal, সঠিক দাম, এবং দুই client-এর জন্য পরিষ্কার কাজের ব্যবস্থা।

@objectives
- Job post বিশ্লেষণ
- Proposal কাঠামো (hook, plan, proof, question)
- Milestone ও payment type
- Pricing: hourly cost, package, value-based
- Scope, contract ও boundary
- Onboarding checklist
- Client board ও weekly report
- Scope creep ও কঠিন পরিস্থিতি

@requirements
- Lab 13-এর profile
- Portfolio/case study PDF (Lab 15)
- Google Sheets, Trello, Google Docs

@topology
Read the job → Proposal → Pricing → Client board → Weekly report।

@table
Item | Value
Proposal দৈর্ঘ্য | ১২০–২০০ শব্দ, প্রথম ২ লাইনে hook
Payment | Fixed price, milestone ভাগ
Local retainer | Starter ৳15,000 · Growth ৳30,000 · Performance ৳50,000 / মাস
Ad spend | client নিজে দেয়, fee-র বাইরে
Report | প্রতি বৃহস্পতিবার, ৫ লাইন + ৩টা সংখ্যা
Revision | package অনুযায়ী ২টা

@step Job পড়ে আসল সমস্যা ধরা
#purpose
Client যা লিখেছে আর যা দরকার তা প্রায়ই আলাদা; সেটা ধরতে পারলেই proposal আলাদা হয়।
#config
Job post থেকে লিখুন: business কী, লক্ষ্য কী (sale/lead), কী চেষ্টা করেছে, budget, সময়, কোন শব্দে জোর দিয়েছে। পারলে তাদের website/Page ২ মিনিট দেখুন (Pixel Helper, ad library)।
#explain
উদাহরণ: client "more sales" চায়, কিন্তু Pixel-এ Purchase নেই → আসল সমস্যা tracking। এটা proposal-এর hook।
#expected
৩ লাইনের সমস্যা-বিশ্লেষণ।

@step Proposal লেখা
#purpose
Client ৫০টা proposal-এর প্রথম ২ লাইন পড়ে সিদ্ধান্ত নেয়।
#config
কাঠামো:
1. **Hook** – তাদের নির্দিষ্ট সমস্যা (আপনার পরিচয় নয়)।
2. **Plan** – ৩ ধাপে কী করবেন।
3. **Proof** – অনুরূপ ফল (সংখ্যা + screenshot)।
4. **Question** – একটা বুদ্ধিদীপ্ত প্রশ্ন (উত্তর দিতে client reply করে)।
<figure class="lab-fig"><img src="/images/blog/marketing/dm14-a-proposal.svg" alt="Upwork submit a proposal with cover letter, payment by milestone, milestones and attachment" loading="lazy"><figcaption>Proposal: hook (Pixel Purchase নেই), ৩-ধাপ plan, প্রমাণ, প্রশ্ন; milestone ভাগ ও case study সংযুক্ত।</figcaption></figure>
<pre class="code"><code>Hi Sarah – I checked your store: the Pixel fires PageView but not Purchase, so Meta
cannot optimise for sales yet.

Plan: (1) fix Purchase + Conversions API (2) test 3 UGC-style creatives
(3) weekly report with cost per purchase.

Similar result: organic food store, 4.1x ROAS in 90 days (case study attached).

Quick question: what cost per purchase would make ads profitable for you?
– Rahman</code></pre>
#explain
"Dear Sir, I am an expert with 5 years…" দিয়ে শুরু করা proposal কেউ পড়ে না। প্রতিটা proposal আলাদা; template শুধু কাঠামো।
#expected
১৫০ শব্দের নির্দিষ্ট proposal।

@step Milestone ও payment type
#purpose
দুই পক্ষের ঝুঁকি কমানো।
#config
ধরন | কখন
Fixed price + milestone | স্পষ্ট deliverable (setup, audit)
Hourly | চলমান ad management, পরিবর্তনশীল কাজ
Retainer (মাসিক) | দীর্ঘমেয়াদি client
Milestone উদাহরণ: (১) Tracking fix + audit – $80, ৩ দিন; (২) Campaign setup + ৩ creative – $220, ৭ দিন। কাজ শুরুর আগে milestone **funded** কিনা নিশ্চিত করুন।
#explain
Upwork-এ fixed price-এ escrow funded না হলে কাজ শুরু করবেন না; hourly-তে work diary/tracker নিয়ম মানুন।
#expected
Milestone-সহ offer।

@step Pricing হিসাব
#purpose
কম দাম = burnout, বেশি দাম = কাজ নেই; হিসাব করে দাম।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm14-b-pricing.svg" alt="Google Sheets monthly retainer pricing packages with includes, hours and price, hourly cost check" loading="lazy"><figcaption>Local retainer package: প্রতিটার কাজ ও ঘণ্টা; নিচে hourly cost যাচাই।</figcaption></figure>
1. মাসিক প্রয়োজন (বেতন লক্ষ্য + tools + tax) ÷ billable ঘণ্টা = সর্বনিম্ন hourly rate।
2. প্রতিটা package-এর কাজের ঘণ্টা অনুমান × rate = দাম।
3. Value-based: client-এর লাভ বড় হলে (যেমন মাসে ১০ লাখ বিক্রি বাড়ানো) দাম ফলের সাথে যুক্ত (base fee + performance bonus)।
4. Ad spend সবসময় client-এর, fee-র বাইরে, client-এর নিজের card-এ।
#explain
"Ad spend-এর ১০ %" মডেলও প্রচলিত, তবে ছোট budget-এ কম আয়; minimum fee রাখুন।
#expected
তিন package-এর মূল্য তালিকা।

@step Scope, contract ও onboarding
#purpose
শুরুর আগে লিখিত চুক্তি = পরে ঝগড়া কম।
#config
Scope document (Google Docs): deliverable, কী **নেই** (যেমন website development), revision সংখ্যা, response time (২৪ ঘণ্টা কর্মদিবসে), payment সময়, বাতিলের নিয়ম।
Onboarding checklist:
- Business portfolio-তে partner access (password নয়), Google Ads/GA4 access।
- Brand asset (logo, রং, ছবি), আগের ফল, প্রতিযোগী।
- লক্ষ্য ও KPI লিখিত (CPA, ROAS)।
- Kick-off call-এর notes client-কে email।
#explain
Client-এর account সবসময় client-এর নামে; আপনি partner। কাজ শেষে access ফেরত দিতে সহজ, বিশ্বাস বাড়ে।
#expected
Signed/approved scope ও access।

@step Client board ও weekly report
#purpose
Client যেন জিজ্ঞেস না করে "update কী?"।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm14-c-client-board.svg" alt="Trello client board with to do, in progress, client review and done columns" loading="lazy"><figcaption>Client board: কাজ কোথায় আছে client নিজে দেখে; Client review কলামে অনুমোদনের অপেক্ষা।</figcaption></figure>
Weekly report (বৃহস্পতিবার):
<pre class="code"><code>GreenLeaf – Week 2 (Nov 1–7)
Results: 86 orders (+18 %), cost/order ৳212 (target ৳200), ROAS 6.4x
What worked: farm reel retargeting – ৳141/order
What we changed: paused carousel B (৳310/order), added 2 new hooks
Next week: launch winter box offer, test lookalike 1 %
Need from you: 10 new product photos by Sunday</code></pre>
#explain
খারাপ সপ্তাহেও সৎ report + পরিকল্পনা বিশ্বাস বাড়ায়; লুকানো হলে client চলে যায়।
#expected
Board ও প্রথম report পাঠানো।

@step Scope creep ও কঠিন client
#purpose
অতিরিক্ত কাজ বিনা পয়সায় করতে করতে project লোকসানে যায়।
#config
পরিস্থিতি | উত্তর
"আর একটা ছোট কাজ…" | "অবশ্যই – এটা scope-এর বাইরে, আলাদা milestone $X দিয়ে করে দিচ্ছি"
প্রতিদিন ফল চায় | "Learning phase ৪–৫ দিন; বৃহস্পতিবার পূর্ণ report দেব"
Payment দেরি | কাজ থামানো নিয়ম scope-এ; ভদ্র reminder
অবাস্তব লক্ষ্য | data দেখিয়ে বাস্তব লক্ষ্য, লিখিত
#explain
"না" বলা নয়, "হ্যাঁ, এই দামে/সময়ে" বলা। সব গুরুত্বপূর্ণ সিদ্ধান্ত লিখিতভাবে (message/email)।
#expected
নিজের ৫টা standard উত্তর তৈরি।

@verify
- একটা job-এর সমস্যা বিশ্লেষণ ও নির্দিষ্ট proposal।
- Milestone-সহ offer।
- Package মূল্য তালিকা ও hourly হিসাব।
- Scope document ও onboarding checklist।
- Client board ও weekly report template।

@trouble
Mistake | সমস্যা | সমাধান
Generic copy-paste proposal | reply নেই | প্রতিটায় নির্দিষ্ট hook
Unfunded milestone-এ কাজ | টাকা না পাওয়ার ঝুঁকি | funded হলে শুরু
Ad spend নিজের card-এ | নগদ ঝুঁকি, বিরোধ | client-এর card
Scope লিখিত নেই | সীমাহীন কাজ | scope document
শুধু ভালো খবর report | বিশ্বাস হারানো | সৎ report + plan

@summary
Job বিশ্লেষণ করে hook-plan-proof-question proposal লিখলাম, milestone ও payment type বাছলাম, hourly cost ও package দিয়ে pricing করলাম, scope ও onboarding, client board ও weekly report বানালাম এবং scope creep সামলানোর উত্তর তৈরি করলাম।

@outcomes
- জেতার মতো proposal লিখতে পারবেন
- লাভজনক দাম নির্ধারণ করতে পারবেন
- পেশাদারভাবে client onboarding ও reporting করতে পারবেন
- Scope creep ও কঠিন পরিস্থিতি সামলাতে পারবেন

@practice
1. Upwork-এর ৩টা ভিন্ন job-এর জন্য proposal লিখে বন্ধুকে দিয়ে "client" হিসেবে পড়ান।
2. নিজের hourly rate হিসাব করে ৩টা Fiverr package-এর দাম যাচাই করুন।
3. GreenLeaf-এর জন্য মাসিক report-এর ১-পাতার template বানান।

@seo
description: Digital Marketing Lab 14 বাংলায়: Upwork proposal writing template, milestone, freelancing pricing package hourly rate, scope contract, client onboarding, Trello board, weekly report ও scope creep – step-by-step।
keywords: upwork proposal bangla, freelancing pricing, client management, scope creep, weekly client report, retainer package, digital marketing agency
LAB,
];
