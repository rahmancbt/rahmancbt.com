<?php
return [
    'title'   => 'Digital Marketing Lab 16: TikTok Marketing ও TikTok Ads – Business Account, Organic Reach ও Ads Manager',
    'cat'     => 'marketing',
    'date'    => '2026-12-02',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/dm-lab-16-tiktok-marketing-ads.svg',
    'summary' => 'TikTok-এ business account সেটআপ, profile optimization, organic reach-এর নিয়ম (hook, trend, sound, retention), এবং TikTok Ads Manager দিয়ে প্রথম campaign (objective, audience, budget, in-feed/Spark ad) – একটা brand-এর জন্য সম্পূর্ণ TikTok workflow।',
    'lab'     => <<<'LAB'
@overview
TikTok এখন শুধু নাচ-গান নয় – এটা একটা শক্তিশালী marketing ও sales channel, বিশেষ করে তরুণ দর্শকের কাছে।

Dik | Organic (free) | TikTok Ads (paid)
কীভাবে | ভালো video → algorithm reach | budget → নির্দিষ্ট audience
সুবিধা | fee নেই, viral সম্ভব | দ্রুত, নিয়ন্ত্রিত, measurable
চ্যালেঞ্জ | নিয়মিত content লাগে | শিখতে ও টাকা লাগে

> warn: সত্য তথ্যে নিজের business account ব্যবহার করুন। নকল engagement কেনা, অন্যের video নিজের বলে চালানো বা বিভ্রান্তিকর claim – policy ভঙ্গ এবং account ঝুঁকিতে পড়ে।

@scenario
GreenLeaf Organic (Lab 1–15-এর brand) TikTok-এ আসতে চায়। লক্ষ্য: business account, সপ্তাহে ৩–৫টা short video, এবং একটা ছোট budget-এর TikTok Ads campaign যা WhatsApp order আনে।

@objectives
- Business account ও profile optimization
- Short video-র গঠন (hook → value → CTA)
- Organic reach-এর factor (retention, trend, sound)
- TikTok Ads Manager campaign গঠন
- In-feed vs Spark Ad
- Result পড়া

@requirements
- একটা phone + TikTok app
- Lab 21-এর মতো basic video edit (CapCut)
- Ads-এর জন্য payment method ও TikTok Ads Manager account

@topology
Business account → organic short video → reach → TikTok Ads → conversion (payment/WhatsApp)।

@table
Item | উদাহরণ
Account | Business · Food & Beverage
Bio | "Fresh organic food, Dhaka · Order on WhatsApp 👇"
Video length | 15–30s, 9:16
Ad objective | Product sales / Lead generation
Daily budget | ৳700 শুরু

@step Business account ও profile
#purpose
Business account analytics, website link ও Ads Manager-এর সুবিধা দেয়।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm16-a-tiktok-profile.svg" alt="TikTok switch to business account and optimise profile bio and link" loading="lazy"><figcaption>Settings → Manage account → **Switch to Business Account**; bio-তে কী করেন + CTA + link।</figcaption></figure>
Settings → **Switch to Business Account** → category (Food & Beverage)। Profile: পরিষ্কার নাম, ছবি/লোগো, ২ লাইনের bio (কী + CTA), এবং link (wa.me/… বা website)।
#explain
Bio-তে "কী পাবে + কী করবে" স্পষ্ট রাখুন। Link-এ সরাসরি WhatsApp order নিলে conversion সহজ হয়।
#expected
Optimized business profile।

@step Short video-র গঠন
#purpose
TikTok retention দেখে reach দেয় – প্রথম ২ সেকেন্ডই সব।
#config
প্রতিটি video: **Hook (0-2s)** → সমস্যা/কৌতূহল → ১-২-৩ value → **CTA**।
- Vertical 9:16, মুখ/হাত/product দেখা।
- On-screen caption (sound ছাড়াও বোঝা যায়)।
- Trending sound/format ব্যবহার করুন।
#explain
Polished বিজ্ঞাপনের চেয়ে native, সৎ, দ্রুত video ভালো চলে। Hook দুর্বল হলে কেউ থামবে না।
#expected
একটা ১৫–৩০s video তৈরি।

@step Organic reach বাড়ানো
#purpose
Algorithm-কে বোঝানো যে মানুষ আপনার video পছন্দ করছে।
#config
গুরুত্বপূর্ণ factor:
Factor | কী করবেন
Retention | শুরুতেই hook, ছোট রাখুন
Rewatch/Save | দরকারি tip, recipe
Comment | প্রশ্ন জিজ্ঞাসা করুন, reply দিন
Trend/Sound | trending sound-এ নিজের twist
Consistency | সপ্তাহে ৩–৫টা
#explain
Hashtag কম গুরুত্বপূর্ণ; retention ও watch-time বেশি। Niche-এ থাকুন যাতে algorithm সঠিক দর্শক দেয়।
#expected
Reach ও watch-time বাড়ছে।

@step TikTok Ads campaign
#purpose
Organic-এর বাইরে নির্দিষ্ট দর্শকের কাছে দ্রুত পৌঁছানো।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm16-b-tiktok-ads.svg" alt="TikTok Ads Manager campaign objective audience budget and ad format" loading="lazy"><figcaption>TikTok Ads Manager: objective → audience → budget → in-feed/Spark ad।</figcaption></figure>
TikTok Ads Manager → **Create campaign**:
1. Objective: Product sales / Lead generation।
2. Ad group: audience (BD, বয়স, interest: organic food), placement TikTok, daily budget ৳700, optimization = complete payment/lead।
3. Ad: **In-feed video** (9:16) বা **Spark Ad** (organic video boost)।
#explain
Spark Ad আপনার ভালো-চলা organic video-কে ad বানায় – সবচেয়ে native ও কার্যকর। শুরুতে ছোট budget, data দেখে scale।
#expected
Campaign live, conversion tracking সহ।

@verify
- Business account + optimized profile।
- অন্তত ৩টা video, hook + caption + CTA সহ।
- Analytics-এ watch-time/reach দেখা যায়।
- একটা TikTok Ads campaign চালু।

@trouble
Mistake | সমস্যা | সমাধান
দুর্বল hook | কেউ থামে না | প্রথম লাইনে কৌতূহল/সমস্যা
খুব বড় video | drop-off | ১৫–৩০s
Repost (watermark) | reach কমে | native export (Lab 21)
Broad ad audience | বাজে result | interest + behaviour দিয়ে narrow

@summary
Business account ও profile optimize, short video-র সঠিক গঠন, organic reach-এর factor এবং TikTok Ads Manager দিয়ে in-feed/Spark campaign শিখলাম – একটা brand-এর সম্পূর্ণ TikTok কৌশল।

@outcomes
- TikTok business account সেটআপ করতে পারবেন
- Retention-ভিত্তিক short video বানাতে পারবেন
- TikTok Ads campaign চালাতে পারবেন

@practice
1. ৩টা video-র জন্য ৩টা আলাদা hook লিখুন।
2. একটা ভালো organic video Spark Ad হিসেবে ৩ দিন boost করুন।
3. Lab 21 (CapCut) দিয়ে video edit করুন।

@seo
description: Digital Marketing Lab 16 বাংলায়: TikTok business account, profile optimization, short video hook, organic reach ও TikTok Ads Manager campaign (in-feed, Spark Ad) – brand-এর TikTok marketing।
keywords: tiktok marketing bangla, tiktok ads, spark ad, tiktok business account, short video hook, tiktok ads manager
LAB,
];
