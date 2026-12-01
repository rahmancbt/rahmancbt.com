<?php
return [
    'title'   => 'Digital Marketing Lab 1: Digital Marketing Fundamentals ও Freelancing – Persona, Goal, Funnel, KPI ও Career Path',
    'cat'     => 'marketing',
    'date'    => '2026-10-10',
    'level'   => 'Beginner',
    'time'    => '60 min lab',
    'image'   => '/images/blog/dm-lab-01-fundamentals-freelancing.svg',
    'summary' => 'Course-এর পুরো 15টা lab একটা বাস্তব ধাঁচের business (GreenLeaf Organic) নিয়ে। প্রথম lab-এ customer persona, SMART goal, marketing funnel, channel ও KPI plan, budget এবং digital marketing-এ career ও freelancing-এর পথ – Google Sheets-এ step-by-step।',
    'lab'     => <<<'LAB'
@overview
Digital marketing মানে শুধু Facebook boost নয়। এটা একটা **system**: কাকে বিক্রি করব (persona) → কী অর্জন করতে চাই (goal) → মানুষ কোন পথে কিনতে আসে (funnel) → কোন channel কোন ধাপে কাজ করবে → কী মাপব (KPI)। এই plan ছাড়া ad-এ টাকা খরচ মানে অন্ধকারে ঢিল।

এই course-এর **15টা lab একটাই case study** ধরে এগোবে, যাতে শেষে আপনার হাতে একটা সম্পূর্ণ portfolio project থাকে:

Case study | তথ্য
Business | **GreenLeaf Organic** (কাল্পনিক উদাহরণ) – Dhaka-র organic সবজি, মাছ ও মধুর online shop
বিক্রি হয় | Website + Facebook/WhatsApp, cash on delivery
বর্তমান অবস্থা | মাসে ~90 order, শুধু post boost করে, কোনো tracking নেই
আপনার ভূমিকা | Digital marketer (freelancer/agency)

> note: সব ছবি tool-গুলোর screen দেখে আঁকা illustration, আসল screenshot নয়। লাল নম্বর = কোন ক্রমে কাজ করবেন। Tool-এর menu মাঝে মাঝে বদলায়; নাম মিলিয়ে খুঁজে নিন।

@scenario
GreenLeaf-এর মালিক বলছেন: "মাসে লাখ টাকা boost করি, কিন্তু order বাড়ে না।" প্রথম meeting-এর পরে আপনাকে ৯০ দিনের একটা marketing plan দিতে হবে: কার জন্য, কী লক্ষ্য, কোন channel-এ কত বাজেট এবং কীভাবে ফল মাপা হবে। একই সাথে নিজের career plan: এই skill দিয়ে agency job না freelancing।

@objectives
- Marketing funnel (AIDA / TOFU-MOFU-BOFU) বোঝা
- Customer persona তৈরি
- SMART goal লেখা
- Channel ও funnel stage মিলিয়ে plan
- KPI, CPA, ROAS, conversion rate হিসাব
- 90-day budget plan
- Digital marketing career path ও freelancing-এর বাস্তবতা

@requirements
- Google account (Google Sheets)
- একটা ছোট business-এর তথ্য (নিজের/পরিচিত/এই case study)
- Calculator, ৬০ মিনিট সময়

@topology
Persona → SMART goal → Funnel → Channels & KPIs → Budget → Career path। (উপরের diagram)

@table
Term | মানে | GreenLeaf উদাহরণ
Persona | আদর্শ customer-এর কাল্পনিক কিন্তু data-ভিত্তিক বর্ণনা | Busy Mother Nadia, 28–40
SMART goal | Specific, Measurable, Achievable, Relevant, Time-bound | 90 দিনে মাসে 300 order, CPA < ৳150
CPA | Cost per acquisition = ad খরচ ÷ order | ৳35,000 ÷ 300 = ৳117
ROAS | Return on ad spend = revenue ÷ ad খরচ | ৳4,20,000 ÷ ৳35,000 = 12x
Conversion rate | Order ÷ visitor | 300 ÷ 8,000 = 3.75 %
AOV | Average order value | ৳1,400
CLV | Customer lifetime value | ৳1,400 × 5 order = ৳7,000

@step Marketing funnel বোঝা
#purpose
প্রত্যেক মানুষ প্রথম দেখাতেই কেনে না। কোন ধাপে কী content/ad লাগে তা না জানলে সবাইকে "Order now" বলে টাকা নষ্ট হয়।
#config
Stage | মানুষের মনে | Content/channel | মাপকাঠি
Awareness (TOFU) | "সবজিতে কেমিক্যাল? জানতাম না" | Reel, educational post, YouTube | Reach, video views
Consideration (MOFU) | "কোথা থেকে নিরাপদ খাবার পাব?" | Blog, lab report, review, retargeting | Website visit, engagement
Conversion (BOFU) | "এখনই order দিই" | Offer, search ad, WhatsApp | Order, CPA
Retention | "আবার নেব, বন্ধুকে বলব" | Email, WhatsApp, loyalty | Repeat rate, CLV
#explain
GreenLeaf শুধু BOFU ("order now") boost করছিল; অপরিচিত মানুষ সেখানে কেনে না, তাই খরচ বেশি।
#expected
প্রতিটা stage-এর জন্য একটা করে content idea লিখতে পারবেন।

@step Customer persona তৈরি
#purpose
"সবাই আমার customer" মানে কেউ না। একজন নির্দিষ্ট মানুষের জন্য লিখলে message ধারালো হয়।
#config
1. Google Sheets → নতুন file "GreenLeaf - Marketing Plan"।
2. Sheet 1-এ দুই column: Question, Answer।
3. মালিক, ৫ জন পুরনো customer ও comment/inbox পড়ে উত্তর লিখুন।
<figure class="lab-fig"><img src="/images/blog/marketing/dm01-a-persona.svg" alt="Google Sheets customer persona table for an organic food shop" loading="lazy"><figcaption>Persona sheet: সবচেয়ে গুরুত্বপূর্ণ সারি "What makes her buy" – এটাই ad-এর মূল কথা।</figcaption></figure>
#explain
- Data কোথা থেকে: Facebook Page Insights-এর audience (বয়স, এলাকা), পুরনো order-এর ঠিকানা, inbox-এ বারবার আসা প্রশ্ন।
- **Objection** জানা জরুরি ("দাম বেশি", "আসলেই organic?") – এর উত্তর content-এ দিতে হবে (lab report, farm visit)।
#expected
১টা পূর্ণ persona, যার পছন্দ, সমস্যা ও objection স্পষ্ট।

@step SMART goal লেখা
#purpose
"Sales বাড়াতে চাই" মাপা যায় না। SMART goal দিলে ৯০ দিন পরে সফল কিনা বলা যায়।
#config
খারাপ goal | SMART goal
বেশি order চাই | ৩১ ডিসেম্বরের মধ্যে website + WhatsApp-এ মাসে 300 order
Facebook-এ popular হতে চাই | ৯০ দিনে Page-এ 3,000 নতুন follower, reel-এ গড় 10K reach
কম খরচে ad | Cost per order ৳150-এর নিচে, ROAS কমপক্ষে 6x
#explain
Achievable কিনা হিসাব করুন: বর্তমান 90 order থেকে 300 মানে ৩.৩ গুণ – ৯০ দিনে কঠিন কিন্তু tracking + ঠিক channel দিয়ে সম্ভব। অবাস্তব goal দলের মনোবল ভাঙে।
#expected
২–৩টা SMART goal, প্রতিটার সংখ্যা ও তারিখ সহ।

@step Channel, KPI ও budget plan
#purpose
কোন stage-এ কোন channel, কী মাপবেন ও কত খরচ – এক পাতায়।
#config
Sheet 2 "Plan": column Funnel stage, Channel, KPI, Target/month, Budget।
<figure class="lab-fig"><img src="/images/blog/marketing/dm01-b-kpi-plan.svg" alt="Google Sheets 90 day marketing plan with funnel stage, channel, KPI, target and budget" loading="lazy"><figcaption>Plan sheet: Conversion stage-এ সবচেয়ে বেশি budget, কারণ লক্ষ্য order।</figcaption></figure>
হিসাব যাচাই:
- 300 order × AOV ৳1,400 = ৳4,20,000 revenue।
- Ad budget (awareness + conversion) ৳50,000 → ROAS ≈ 8.4x।
- Target CPA ৳150 → 300 order-এর জন্য conversion budget সর্বোচ্চ ৳45,000।
#explain
- নতুন business-এ budget-এর ~৬০–৭০ % conversion/retargeting-এ, বাকিটা awareness-এ রাখা সাধারণ নিয়ম।
- SEO ও email সময় নেয় কিন্তু দীর্ঘমেয়াদে সবচেয়ে সস্তা order দেয় (Lab 7, 10)।
#expected
সংখ্যা মিলে যায় এমন একটা budget table।

@step Measurement plan: কী, কোথায়, কীভাবে মাপব
#purpose
Plan বানানোর দিনই ঠিক করুন কোন tool-এ কোন সংখ্যা দেখবেন; পরে tracking ছাড়া দাবি প্রমাণ করা যায় না।
#config
KPI | Tool | কোন lab-এ setup
Reach, engagement | Meta Business Suite Insights | Lab 2, 4
Website session, source | Google Analytics 4 | Lab 11
Order, lead (conversion) | Meta Pixel + GA4 key event | Lab 5, 11
Search ranking, click | Search Console | Lab 7
Email open/click | Mailchimp report | Lab 10
সব link-এ **UTM** দিন, যাতে GA4-এ source বোঝা যায়:
<pre class="code"><code>https://greenleaforganic.example/winter-box?utm_source=facebook&amp;utm_medium=paid_social&amp;utm_campaign=winter_box_nov</code></pre>
#explain
Google-এর "Campaign URL Builder" দিয়ে UTM বানানো যায়। Naming নিয়ম ঠিক রাখুন (ছোট হাতের অক্ষর, underscore)।
#expected
প্রতিটা KPI-র পাশে tool লেখা measurement plan।

@step Digital marketing career ও freelancing পথ
#purpose
এই skill দিয়ে আয়ের কয়েকটা পথ আছে; শুরুতেই একটা বেছে নিলে শেখা ও portfolio কেন্দ্রীভূত হয়।
#config
পথ | কাজ | শুরু করতে যা লাগে
Agency / in-house job | দলের সাথে বড় client | CV + ২–৩টা project
Local freelancer | দেশের shop/clinic/school-এর page ও ad | ১টা local case study, referral
Marketplace freelancer | Fiverr/Upwork-এ বিদেশি client | niche skill, English, portfolio (Lab 13–14)
Specialist | শুধু tracking (GA4/GTM), শুধু SEO বা শুধু Meta ads | গভীর দক্ষতা, certificate
নিজের business/affiliate | নিজের product বা commission | budget ও ধৈর্য
#explain
- শুরুতে "সব পারি" না বলে একটা **niche** বাছুন, যেমন "e-commerce shop-এর Meta ads + tracking"।
- Google Ads, Google Analytics ও Meta Blueprint-এর free certificate profile-কে বিশ্বাসযোগ্য করে।
- বাস্তবতা: প্রথম আয় আসতে সাধারণত ২–৬ মাস লাগে; local client দিয়ে শুরু করে review ও case study জমান।
#expected
নিজের জন্য একটা পথ ও niche লিখে রাখা।

@verify
- Persona sheet-এ সব প্রশ্নের উত্তর আছে।
- SMART goal-এ সংখ্যা ও তারিখ আছে।
- Plan sheet-এ revenue, budget, CPA, ROAS হিসাব মেলে।
- Measurement plan-এ প্রতিটা KPI-র tool লেখা।
- নিজের career path ও niche এক লাইনে লেখা।

@trouble
Mistake | কেন সমস্যা | সমাধান
"সবাই আমার customer" | message দুর্বল, ad খরচ বেশি | ১–২টা persona
শুধু "Order now" ad | ঠান্ডা audience কেনে না | funnel অনুযায়ী content
Goal-এ সংখ্যা নেই | সফলতা মাপা যায় না | SMART
Budget হিসাব ছাড়া | মাঝপথে টাকা শেষ | CPA × order = budget
Tracking পরে করব | কোন ad কাজ করছে জানা যায় না | শুরু থেকেই UTM + Pixel + GA4

@summary
Funnel বুঝে GreenLeaf-এর জন্য persona, SMART goal, channel-KPI-budget plan ও measurement plan বানালাম এবং নিজের digital marketing career path বেছে নিলাম। পরের ১৪টা lab এই plan বাস্তবায়ন করবে।

@outcomes
- Marketing funnel ব্যাখ্যা করতে পারবেন
- Persona ও SMART goal লিখতে পারবেন
- CPA, ROAS, CLV হিসাব করতে পারবেন
- ৯০ দিনের channel ও budget plan বানাতে পারবেন
- নিজের career niche বেছে নিতে পারবেন

@practice
1. পরিচিত একটা ছোট business (salon, coaching center) নিয়ে একই plan বানান।
2. GreenLeaf-এর জন্য দ্বিতীয় persona ("Health-conscious young professional") লিখুন।
3. যদি CPA ৳250 হয়, একই budget-এ কত order আসবে? Goal পূরণে কী বদলাবেন?

@seo
description: Digital Marketing Lab 1 বাংলায়: marketing funnel, customer persona, SMART goal, channel KPI budget plan, CPA ROAS CLV হিসাব, UTM ও digital marketing freelancing career path – Google Sheets step-by-step।
keywords: digital marketing bangla, marketing funnel, customer persona, SMART goal, KPI CPA ROAS, digital marketing freelancing, digital marketing course bangladesh
LAB,
];
