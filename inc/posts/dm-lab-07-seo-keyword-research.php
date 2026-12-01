<?php
return [
    'title'   => 'Digital Marketing Lab 7: SEO, Keyword Research ও Website Optimization – Keyword Map, On-page SEO, Content ও Search Console',
    'cat'     => 'marketing',
    'date'    => '2026-10-16',
    'level'   => 'Beginner to intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/dm-lab-07-seo-keyword-research.svg',
    'summary' => 'Google Keyword Planner ও "People also ask" দিয়ে keyword research, search intent, keyword map (১ page = ১ topic), WordPress-এ title, H1-H2, meta description, slug, image alt ও internal link, helpful content লেখা এবং Search Console-এ performance দেখে page 2-এর keyword page 1-এ আনা।',
    'lab'     => <<<'LAB'
@overview
**SEO** (Search Engine Optimization) মানে Google-এর free result-এ উপরে আসা। Ad বন্ধ করলে ad-এর traffic বন্ধ; SEO-র traffic মাসের পর মাস আসে। তিনটা স্তম্ভ:

স্তম্ভ | কী
On-page | content, keyword, title, heading, internal link (এই lab)
Technical | speed, indexing, mobile, schema (Lab 8)
Off-page | backlink, review, brand mention (Lab 8)

Search intent | উদাহরণ | কোন page
Informational | "how to wash vegetables pesticide" | blog post
Commercial | "best organic shop dhaka" | comparison/category page
Transactional | "organic vegetables home delivery dhaka" | product/category page
Navigational | "greenleaf organic" | home page

@scenario
GreenLeaf-এর website-এর page title "Home", "Shop", blog নেই। Google থেকে মাসে ~৩০০ visit। লক্ষ্য: ৬ মাসে organic traffic মাসে ৮,০০০ এবং "organic vegetables dhaka"-র মতো buying keyword-এ প্রথম পাতায়।

@objectives
- Keyword research (Keyword Planner, Google suggest, People also ask, Search Console)
- Search intent বোঝা
- Keyword map
- On-page SEO (title, H1, meta, slug, alt, internal link)
- Helpful content ও E-E-A-T
- Search Console performance বিশ্লেষণ

@requirements
- WordPress website (Rank Math বা Yoast SEO plugin) বা যেকোনো CMS
- Google Ads account (Keyword Planner free ব্যবহার)
- Google Search Console verified (Lab 8-এ বিস্তারিত)
- Lab 1-এর persona

@topology
Keyword research → Keyword map → On-page SEO → Search Console → Improve।

@table
Page | Primary keyword | Intent
/organic-vegetables-dhaka | organic vegetables dhaka | Transactional
/organic-honey | organic honey price in bangladesh | Transactional
/blog/wash-vegetables-pesticide | how to wash vegetables pesticide | Informational
/blog/organic-vs-normal-vegetables | organic vs normal vegetables | Commercial
/ (home) | greenleaf organic, organic food shop dhaka | Navigational

@step Keyword research
#purpose
মানুষ আসলে কী শব্দে খোঁজে জানা; নিজের অনুমান নয়।
#config
1. Google Ads → **Tools → Keyword Planner → Discover new keywords** → seed: "organic vegetables", "organic food", location Bangladesh।
<figure class="lab-fig"><img src="/images/blog/marketing/dm07-a-keyword-planner.svg" alt="Google Keyword Planner keyword ideas with monthly searches, competition, top of page bid and intent" loading="lazy"><figcaption>Keyword Planner: search volume, competition ও bid; শেষ কলামে আমাদের লেখা intent।</figcaption></figure>
2. Google-এ seed লিখে **autocomplete** ও **People also ask**-এর প্রশ্নগুলো লিখে রাখুন।
3. প্রতিযোগী website কোন keyword-এ rank করে (Ubersuggest/Ahrefs-এর free অংশ)।
4. সব Google Sheet-এ: keyword, volume, intent, difficulty অনুমান।
#explain
- নতুন website-এ বড় keyword ("organic food") না ধরে **long-tail** ("organic vegetables home delivery dhaka") ধরুন: কম প্রতিযোগিতা, বেশি কেনার আগ্রহ।
- বাংলা keyword ("অর্গানিক সবজি") আলাদা page বা একই page-এ বাংলা অংশ।
#expected
৪০–৬০টা keyword-এর তালিকা।

@step Keyword map
#purpose
একই keyword-এ দুই page প্রতিযোগিতা করলে (cannibalization) দুটোই দুর্বল হয়।
#config
প্রতিটা page = একটা primary keyword + ৩–৫টা সম্পর্কিত keyword (উপরের table)। নতুন blog-এর তালিকা: "People also ask"-এর প্রশ্ন থেকে ১০টা topic।
#explain
Transactional keyword → product/category page, informational → blog। Blog থেকে product page-এ internal link দিয়ে "জ্ঞান → কেনা" পথ।
#expected
সম্পূর্ণ keyword map sheet।

@step On-page SEO
#purpose
Google ও পাঠক দুজনকেই স্পষ্ট বলা page কী নিয়ে।
#config
WordPress → Pages → edit → নিচে Rank Math/Yoast panel।
<figure class="lab-fig"><img src="/images/blog/marketing/dm07-b-onpage.svg" alt="WordPress page editor with headings outline and SEO plugin panel focus keyword, SEO title, slug, meta description and score" loading="lazy"><figcaption>On-page: H1/H2 কাঠামো, focus keyword, SEO title, slug ও meta description।</figcaption></figure>
Element | নিয়ম | উদাহরণ
SEO title | ৫০–৬০ অক্ষর, keyword শুরুতে, ব্র্যান্ড শেষে | Organic Vegetables Dhaka – 24h Delivery – GreenLeaf
Meta description | ১৫০–১৬০ অক্ষর, সুবিধা + CTA | Lab-tested organic vegetables delivered…
URL slug | ছোট, keyword, hyphen | /organic-vegetables-dhaka
H1 | একটাই, keyword সহ | Organic Vegetables Home Delivery in Dhaka
H2/H3 | প্রশ্ন ও বিষয় ভাগ | Why chemical-free? / Price list / FAQ
Image | ছোট file (WebP), বর্ণনামূলক alt | alt="organic tomato from GreenLeaf farm"
Internal link | ৩–৫টা প্রাসঙ্গিক page-এ | honey, fish, delivery areas
#explain
Plugin-এর score সহায়ক মাত্র; ১০০ score-এর পেছনে না ছুটে পাঠকের প্রশ্নের পূর্ণ উত্তর দিন। Keyword জোর করে বারবার বসানো (stuffing) ক্ষতিকর।
#expected
৫টা মূল page optimize।

@step Helpful content ও E-E-A-T
#purpose
Google এমন content উপরে আনে যেটা অভিজ্ঞতা ও বিশ্বাসযোগ্যতা দেখায়।
#config
প্রতিটা blog-এ:
- **Experience**: নিজের farm-এর ছবি, কৃষকের কথা, নিজের পরীক্ষা।
- **Expertise**: পুষ্টিবিদ/কৃষিবিদের review, তথ্যের উৎস।
- **Authoritativeness**: about page, team, পুরস্কার/প্রতিবেদন।
- **Trust**: ঠিকানা, phone, return policy, review, HTTPS।
- শুরুতেই সরাসরি উত্তর, তারপর বিস্তারিত; FAQ অংশ।
#explain
AI দিয়ে লেখা হুবহু content কম মূল্যবান; AI-কে outline-এর জন্য ব্যবহার করে নিজের অভিজ্ঞতা যোগ করুন।
#expected
২টা নতুন blog post প্রকাশ।

@step Search Console দিয়ে ফল মাপা ও উন্নতি
#purpose
কোন query-তে দেখাচ্ছে, কোথায় click কম, কোন page প্রায় প্রথম পাতায়।
#config
Search Console → **Performance → Search results** → ৩ মাস → Queries ও Pages।
<figure class="lab-fig"><img src="/images/blog/marketing/dm07-c-search-console.svg" alt="Google Search Console performance with clicks, impressions, CTR, average position and queries" loading="lazy"><figcaption>Search Console: "organic honey price in bangladesh" position 12.8 – page 2, উন্নতির সুযোগ।</figcaption></figure>
"Quick win" কৌশল:
1. Filter: position 8–20 এবং impressions বেশি।
2. ঐ page-এ content বাড়ান (দামের table, FAQ), title-এ keyword ঠিক করুন।
3. অন্য page থেকে internal link দিন।
4. **URL inspection → Request indexing**।
#explain
Impression বেশি কিন্তু CTR কম = title/description আকর্ষণীয় নয়; সেটা বদলান। ২–৪ সপ্তাহ পরে আবার দেখুন।
#expected
২–৩টা page-এর position উন্নতি।

@verify
- Keyword list ও keyword map তৈরি।
- ৫টা page-এ title, meta, H1, slug, alt, internal link ঠিক।
- ২টা helpful blog প্রকাশিত।
- Search Console-এ quick-win page চিহ্নিত ও উন্নত।

@trouble
Mistake | সমস্যা | সমাধান
বড় generic keyword | নতুন site rank করে না | long-tail, local
এক keyword-এ অনেক page | cannibalization | keyword map, merge/redirect
Copy-paste/AI content | rank হয় না, penalty ঝুঁকি | নিজস্ব অভিজ্ঞতা ও তথ্য
Title সব page-এ একই | Google বিভ্রান্ত | প্রতিটা page-এ unique title
ফল ১ সপ্তাহে চাওয়া | হতাশা | SEO-তে ৩–৬ মাস ধৈর্য

@summary
Keyword Planner ও Google-এর সূত্র দিয়ে keyword research, intent অনুযায়ী keyword map, WordPress-এ on-page SEO, helpful content ও E-E-A-T এবং Search Console দিয়ে quick-win উন্নতির পদ্ধতি শিখলাম।

@outcomes
- Keyword research ও intent বিশ্লেষণ করতে পারবেন
- Keyword map বানাতে পারবেন
- On-page SEO সঠিকভাবে করতে পারবেন
- Search Console দেখে SEO সিদ্ধান্ত নিতে পারবেন

@practice
1. "People also ask" থেকে ৫টা প্রশ্ন নিয়ে একটা FAQ section লিখুন।
2. প্রতিযোগীর প্রথম পাতার ৩টা page-এর heading কাঠামো তুলনা করে আপনার page উন্নত করুন।
3. Search Console-এর CTR কম এমন page-এর title দুইভাবে লিখে ৪ সপ্তাহ পর তুলনা করুন।

@seo
description: Digital Marketing Lab 7 বাংলায়: SEO keyword research, Google Keyword Planner, search intent, keyword map, on-page SEO WordPress Rank Math Yoast, E-E-A-T ও Google Search Console performance – step-by-step।
keywords: SEO bangla tutorial, keyword research bangla, on-page SEO, Google Search Console, Rank Math Yoast, search intent, SEO course bangladesh
LAB,
];
