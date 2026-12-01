<?php
return [
    'title'   => 'Digital Marketing Lab 6: Google Ads ও YouTube Advertising – Search Campaign, Keyword Match Type, Responsive Search Ad ও Video Campaign',
    'cat'     => 'marketing',
    'date'    => '2026-10-15',
    'level'   => 'Intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/dm-lab-06-google-ads-youtube.svg',
    'summary' => 'যারা Google-এ "organic vegetables delivery dhaka" খুঁজছে তাদের সামনে ad: conversion goal, Search campaign, ad group ও keyword match type, negative keyword, responsive search ad, asset, bidding, YouTube skippable in-stream campaign এবং search terms report দিয়ে optimize।',
    'lab'     => <<<'LAB'
@overview
Facebook ad মানুষকে **বাধা দিয়ে** দেখায়; Google Search ad দেখায় **যখন মানুষ নিজেই খুঁজছে** – তাই কেনার আগ্রহ সবচেয়ে বেশি। YouTube ad আবার awareness ও consideration-এর জন্য।

Google Ads কাঠামো | কী
Account | billing, conversion goal
Campaign | type (Search, PMax, Display, Shopping, Video), budget, location, bidding
Ad group | একটা বিষয়ের keyword + ad
Keyword | কোন search-এ দেখাবে (match type)
Ad | headline, description, URL, asset

Match type | লেখা | মানে
Broad | organic vegetables | সম্পর্কিত সব search (Smart Bidding-এর সাথে)
Phrase | "organic vegetables" | এই অর্থ ধারণ করে এমন search
Exact | [organic vegetable delivery] | একই অর্থের search
Negative | -free | এই শব্দ থাকলে দেখাবে না

@scenario
GreenLeaf Dhaka-তে delivery দেয়। লক্ষ্য: Google-এ কেনার উদ্দেশ্যে খোঁজা মানুষের কাছ থেকে order, CPA ৳200-এর নিচে, daily budget ৳800। পাশাপাশি recipe video দিয়ে YouTube-এ ব্র্যান্ড পরিচিতি।

@objectives
- Google Ads account ও conversion goal
- Search campaign settings
- Ad group ও keyword match type
- Negative keyword
- Responsive search ad (RSA) ও asset
- Bidding strategy
- YouTube video campaign
- Search terms report দিয়ে optimization

@requirements
- Google account, Google Ads account (billing: card)
- Website ও landing page
- GA4 key event বা Google Ads conversion tag (Lab 11-এ পূর্ণ; এখানে মূল ধারণা)
- YouTube channel-এ uploaded video
- Lab 7-এর keyword research থাকলে ভালো

@topology
Conversion goal → Keywords → Search ads → YouTube → Optimise (search terms)।

@table
Setting | Value
Campaign | SRCH - Organic vegetables - Dhaka
Goal | Purchases (website)
Network | Search only (Display partners off)
Location | Dhaka (presence: people in or regularly in)
Language | English, Bengali
Budget | ৳800/day
Bidding | শুরুতে Maximize clicks (CPC cap) → ৩০ conversion পরে Maximize conversions / tCPA ৳200
Ad groups | Organic vegetables, Organic honey, Brand (GreenLeaf)

@step Conversion goal প্রস্তুত
#purpose
Google-কে না জানালে সে click আনে, বিক্রি নয়।
#config
Google Ads → **Goals → Conversions → New conversion action → Website** → Purchase (value ব্যবহার করুন), অথবা GA4-এর purchase key event **import** (Lab 11-এ link)। Phone call ও WhatsApp click-ও secondary conversion হিসেবে।
#explain
Primary conversion-এই bidding optimize হয়; secondary শুধু report-এ।
#expected
Purchase conversion "Recording conversions"।

@step Search campaign তৈরি
#purpose
সঠিক objective ও type।
#config
**+ New campaign → Sales → Search**।
<figure class="lab-fig"><img src="/images/blog/marketing/dm06-a-new-campaign.svg" alt="Google Ads new campaign choose objective Sales and campaign type Search with conversion goal" loading="lazy"><figcaption>Objective Sales → type Search → conversion goal Purchases।</figcaption></figure>
Settings: Networks – **Display Network off**; Location – Dhaka, *Presence* option; Language; Budget ৳800; Bidding – শুরুতে Maximize clicks (max CPC ৳25)।
#explain
Search campaign-এ Display Network চালু থাকলে অপ্রাসঙ্গিক website-এ ad দেখিয়ে budget খায়। Location "interest" নয়, "presence" – নাহলে বিদেশে থাকা মানুষও দেখে।
#expected
Campaign settings সম্পূর্ণ।

@step Ad group, keyword ও negative keyword
#purpose
প্রতিটা ad group এক বিষয়ে, যাতে ad ও landing page খুব প্রাসঙ্গিক হয় (Quality Score বাড়ে, CPC কমে)।
#config
Ad group "Organic vegetables": phrase ও exact keyword (Lab 7-এর তালিকা)। Campaign-level negative keyword list: free, job, recipe pdf, wholesale, seed, how to grow।
#explain
Quality Score (১–১০) = expected CTR + ad relevance + landing page experience। বেশি হলে একই position-এ কম খরচ।
#expected
তিনটা ad group, প্রতিটায় ৫–১৫ keyword।

@step Responsive search ad ও asset
#purpose
Google headline/description মিলিয়ে সেরা combination দেখায়।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm06-b-rsa.svg" alt="Google Ads keyword list with match types and responsive search ad headlines, ad strength and budget" loading="lazy"><figcaption>RSA: keyword-এর পাশে headline ও description; Ad strength "Good" → আরও headline দিলে "Excellent"।</figcaption></figure>
- ১০–১৫টা headline (৩০ অক্ষর): keyword, প্রমাণ, offer, CTA ("Order on WhatsApp Today")।
- ৪টা description (৯০ অক্ষর)।
- Final URL = নির্দিষ্ট category page, home page নয়।
- **Assets**: sitelinks (Honey, Fish, Delivery areas), callouts ("Cash on delivery"), call asset, image asset, location।
#explain
সব headline একই কথা বললে Ad strength কম। Pin শুধু প্রয়োজনে (যেমন brand নাম)।
#expected
Ad strength Good/Excellent।

@step YouTube video campaign
#purpose
Recipe/farm video দিয়ে awareness, retargeting audience তৈরি।
#config
New campaign → **Awareness and consideration → Video** (বা Video views)।
<figure class="lab-fig"><img src="/images/blog/marketing/dm06-c-youtube.svg" alt="Google Ads video campaign skippable in-stream with YouTube video, bidding target CPV and audience" loading="lazy"><figcaption>Video campaign: YouTube video, Skippable in-stream, Target CPV, audience।</figcaption></figure>
Format | কখন
Skippable in-stream | সাধারণ পছন্দ; ৩০ সেকেন্ড দেখলে/click করলে খরচ
In-feed | search/related video-র পাশে thumbnail
Shorts | 9:16 ছোট video
Bumper (6s) | শুধু মনে করিয়ে দেওয়া
#explain
প্রথম ৫ সেকেন্ডে brand ও hook দেখান; skip করলেও brand চোখে পড়ে এবং খরচ হয় না।
#expected
Video campaign চালু, video viewers audience তৈরি হচ্ছে।

@step Search terms report দিয়ে optimization
#purpose
মানুষ আসলে কী লিখে ad দেখেছে, দেখে টাকা নষ্ট বন্ধ।
#config
Campaign → **Insights and reports → Search terms** (৭ দিন পরে)।
Search term | সিদ্ধান্ত
organic vegetables home delivery dhaka | ভালো → exact keyword যোগ
organic vegetable seed price | অপ্রাসঙ্গিক → negative "seed"
greenleaf organic | brand → Brand ad group
how to grow organic vegetables | তথ্য খোঁজা → negative "how to grow" (blog-এর জন্য SEO)
#explain
সপ্তাহে একবার এই কাজ করলে প্রথম মাসে CPA প্রায়ই ২০–৪০ % কমে। ৩০+ conversion হলে bidding বদলে Maximize conversions / Target CPA।
#expected
Negative list আপডেট, ভালো term keyword হিসেবে।

@verify
- Conversion action recording।
- Search campaign: Display off, presence location, ৩টা ad group।
- RSA-এর Ad strength Good+, asset যুক্ত।
- Video campaign চালু।
- Search terms review করে negative যোগ।

@trouble
Mistake | সমস্যা | সমাধান
শুধু broad keyword ও manual bid | অপ্রাসঙ্গিক click | phrase/exact + negative, বা broad শুধু Smart Bidding-এর সাথে
Home page-এ সব ad | relevance কম | নির্দিষ্ট landing page
Conversion tracking নেই | Google বিক্রি চেনে না | Lab 11, GA4 import
প্রথম দিনেই tCPA | data নেই, delivery কম | আগে click/conversion জমান
Video-র শুরুতে লম্বা intro | skip, brand দেখে না | প্রথম ৫ সেকেন্ডে hook + brand

@summary
Conversion goal ঠিক করে Search campaign, ad group, match type ও negative keyword, responsive search ad ও asset, YouTube skippable campaign এবং search terms report দিয়ে optimization-এর পূর্ণ প্রক্রিয়া শিখলাম।

@outcomes
- Google Ads-এর কাঠামো ও match type ব্যাখ্যা করতে পারবেন
- Search campaign ও RSA তৈরি করতে পারবেন
- YouTube video campaign চালাতে পারবেন
- Search terms দেখে campaign উন্নত করতে পারবেন

@practice
1. Brand campaign আলাদা বানিয়ে (খুব কম CPC) প্রতিযোগীর brand-এ ad দেখানো হচ্ছে কিনা দেখুন।
2. Ad schedule দিয়ে রাত ১২–৭টা bid কমান।
3. Performance Max ও Search-এর একই budget-এ ২ সপ্তাহের তুলনা লিখুন।

@seo
description: Digital Marketing Lab 6 বাংলায়: Google Ads search campaign, keyword match type, negative keyword, responsive search ad, asset, bidding strategy, YouTube video ads ও search terms optimization – step-by-step।
keywords: google ads bangla, google search ads tutorial, keyword match type, responsive search ads, youtube ads bangla, google ads course bangladesh
LAB,
];
