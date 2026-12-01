<?php
return [
    'title'   => 'Digital Marketing Lab 15: Complete Digital Marketing Project ও Portfolio – ৯০ দিনের Campaign, Looker Studio Report ও Case Study',
    'cat'     => 'marketing',
    'date'    => '2026-10-24',
    'level'   => 'Intermediate',
    'time'    => '90 min lab',
    'image'   => '/images/blog/dm-lab-15-digital-marketing-project-portfolio.svg',
    'summary' => 'Course-এর final project: একটা বাস্তব business-এর জন্য audit থেকে শুরু করে ৯০ দিনের পূর্ণ campaign (tracking, content, Meta, Google, SEO, email), সাপ্তাহিক optimization, Looker Studio dashboard, ফলাফল বিশ্লেষণ এবং Fiverr/Upwork/LinkedIn-এর জন্য case study ও portfolio।',
    'lab'     => <<<'LAB'
@overview
Certificate-এর চেয়ে client বেশি বিশ্বাস করে **একটা বাস্তব project-এর ফল**। এই lab Lab 1–14 জোড়া দিয়ে একটা সম্পূর্ণ project: brief → audit → setup → campaign → optimization → report → case study।

সপ্তাহ | কাজ | কোন lab
১ | Brief, audit, persona, goal, plan | 1
২ | Tracking (Pixel/CAPI, GA4/GTM), Business Profile, brand kit | 3, 4, 5, 8, 11
৩–৪ | Content calendar, SEO page, email welcome, lead funnel | 2, 7, 9, 10
৩–১০ | Meta + Google campaign, A/B test, retargeting | 4–6, 12
প্রতি সপ্তাহ | Optimization + weekly report | 14
১১–১২ | Final report, case study, portfolio | 15

@scenario
GreenLeaf-এর ৯০ দিনের কাজ শেষ। এখন: dashboard দিয়ে ফল দেখানো, মালিকের কাছে final presentation, এবং অনুমতি নিয়ে case study বানিয়ে portfolio-তে রাখা। (নিজের practice project হলে পরিচিত কোনো business-এর জন্য ছোট budget-এ একই কাজ করুন।)

@objectives
- Project brief ও audit
- ৯০ দিনের project plan
- Weekly optimization routine
- Looker Studio dashboard (GA4 + ad data)
- ফলাফল বিশ্লেষণ ও সুপারিশ
- Case study লেখা
- Portfolio page ও platform-এ প্রকাশ

@requirements
- একটা বাস্তব business (নিজের/পরিচিত/volunteer) এবং লিখিত অনুমতি
- ৳১০,০০০–৩০,০০০ ad budget (client-এর)
- Lab 1–14-এর সব tool
- Looker Studio (free), Google Slides, portfolio-র জায়গা (Notion/Behance/নিজের website)

@topology
Brief & audit → Tracking & assets → Campaigns → Report → Case study।

@table
KPI | শুরু (আগস্ট) | লক্ষ্য | ফল (অক্টোবর)
Orders / month | 90 | 300 | 340
Cost per order | ৳420 | ৳150–200 | ৳215
ROAS | 2.5x | 6x | 4.1x (মোট), 9x (retargeting)
Organic sessions / month | 300 | 8,000 | 5,200
Email list | 0 | 3,000 | 3,450
Google reviews | 12 | 100 | 126

@step Brief ও audit
#purpose
শুরুর অবস্থা লিখে না রাখলে পরে উন্নতি প্রমাণ করা যায় না।
#config
Audit checklist (Google Doc):
- Tracking: Pixel, CAPI, GA4, key event আছে কি?
- Social: Page info, content মান, response time।
- Ads: account structure, objective, CPA, creative।
- Website: speed, mobile, checkout, SEO title/meta, index।
- Local: Business Profile, review।
- Email/CRM: list আছে কি, follow-up।
প্রতিটায় ১–৫ score ও screenshot (তারিখসহ)।
#explain
এই "before" screenshot-ই case study-র সবচেয়ে শক্তিশালী অংশ হবে।
#expected
Score-সহ audit report।

@step Project plan ও weekly routine
#purpose
৯০ দিনের কাজ সপ্তাহে ভাগ এবং প্রতিটা সপ্তাহে একই নিয়মে উন্নতি।
#config
Trello/Sheets-এ উপরের সপ্তাহ-ভিত্তিক plan। Weekly routine (প্রতি সোমবার ৯০ মিনিট):
1. Ads Manager ও Google Ads: CPA, ROAS, frequency, search terms।
2. GA4: source অনুযায়ী key event ও revenue।
3. Creative: সবচেয়ে খারাপটা বন্ধ, নতুন ১–২টা test।
4. Funnel: lead contact rate, cart recovery।
5. Report (Lab 14) ও পরের সপ্তাহের ৩টা কাজ।
#explain
একসাথে অনেক কিছু বদলাবেন না; প্রতি সপ্তাহে ১–৩টা পরিবর্তন, তার ফল লিখে রাখুন (change log)।
#expected
Plan ও change log sheet।

@step Looker Studio dashboard
#purpose
এক পাতায় সব channel-এর ফল, client যেকোনো সময় দেখতে পারে।
#config
lookerstudio.google.com → **Blank report** → Add data: **Google Analytics (GA4)**, **Google Ads**; Meta data-র জন্য Ads Manager থেকে weekly export Google Sheet-এ বা connector (Supermetrics ইত্যাদি)।
<figure class="lab-fig"><img src="/images/blog/marketing/dm15-a-dashboard.svg" alt="Looker Studio 90 day report with revenue, orders, ad spend, ROAS cards, orders per week chart and channel table" loading="lazy"><figcaption>Dashboard: উপরে KPI card (revenue, order, spend, ROAS), নিচে সপ্তাহভিত্তিক order ও channel table।</figcaption></figure>
Elements: scorecard (comparison: previous period), time series, table (session source/medium → key events, revenue), date range control। Share → client-কে "Viewer"।
#explain
ROAS-এর মতো হিসাব calculated field দিয়ে (Revenue ÷ Cost)। Data source-এর তারিখ ও time zone এক রাখুন।
#expected
Live dashboard link।

@step ফলাফল বিশ্লেষণ ও সুপারিশ
#purpose
শুধু সংখ্যা নয়, "কেন" ও "এরপর কী"।
#config
Final presentation (Google Slides, ১০ slide):
1. লক্ষ্য ও শুরুর অবস্থা
2. কী করেছি (timeline)
3. ফলাফল (table উপরে)
4. সবচেয়ে কার্যকর ৩টা কাজ (যেমন tracking fix, farm reel, retargeting)
5. যা কাজ করেনি ও শিক্ষা (যেমন carousel, broad YouTube)
6. লক্ষ্য পূরণ না হওয়া অংশের ব্যাখ্যা (ROAS 4.1x vs 6x – নতুন customer অর্জনের খরচ বেশি, কিন্তু repeat rate ২৫ % → CLV বেশি)
7. পরের ৯০ দিনের সুপারিশ ও budget
#explain
সৎভাবে ব্যর্থ অংশ দেখানো পেশাদারিত্বের লক্ষণ; client সেটা মনে রাখে এবং পরের contract দেয়।
#expected
Final presentation।

@step Case study লেখা
#purpose
Portfolio-র মূল উপাদান: Problem → Action → Result।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm15-b-case-study.svg" alt="Portfolio case study page with client, problem, actions, before and after results and testimonial" loading="lazy"><figcaption>Case study: client, সমস্যা, কী করেছি, আগে-পরে সংখ্যা ও testimonial।</figcaption></figure>
কাঠামো (৩০০–৫০০ শব্দ):
<pre class="code"><code>Title: Organic food shop – 90 → 340 orders/month in 90 days
Client & challenge: …
What I did: 1) tracking 2) offer & content 3) Meta + Google 4) SEO & local 5) email
Results: orders, cost/order, ROAS, organic traffic (with dates)
Screenshots: Ads Manager, GA4, Looker (private numbers hidden if needed)
Testimonial: 1–2 lines from the owner
Tools: Meta Ads, Google Ads, GA4, GTM, Canva, Mailchimp</code></pre>
#explain
- Client-এর লিখিত অনুমতি নিন; চাইলে নাম না দিয়ে "Dhaka-based organic food shop"।
- Screenshot-এ ব্যক্তিগত তথ্য (customer নাম/phone) অবশ্যই ঝাপসা করুন।
- সংখ্যা বাড়িয়ে লিখবেন না; client বা interviewer প্রমাণ চাইতে পারে।
#expected
প্রকাশযোগ্য case study।

@step Portfolio প্রকাশ
#purpose
Client যেখানে খোঁজে সেখানেই কাজ দেখানো।
#config
- নিজের portfolio page (Notion/Behance/WordPress): ৩টা case study, service, contact।
- Upwork portfolio ও Specialized profile-এ case study (Lab 13)।
- Fiverr gig gallery-তে result ছবি।
- LinkedIn: Featured-এ case study, একটা post: "৯০ দিনে কী শিখলাম"।
- CV-তে সংখ্যাসহ এক লাইন: "Grew an organic food store from 90 to 340 orders/month (4.1x ROAS)"।
#explain
একটা ভালো case study দিয়ে শুরু করুন; প্রতিটা নতুন project-এর শেষে নতুন case study যোগ করার অভ্যাস করুন।
#expected
Portfolio live, সব platform-এ link।

@verify
- Audit report "before" screenshot-সহ।
- ৯০ দিনের plan ও change log।
- Looker Studio dashboard client-এর সাথে শেয়ার।
- Final presentation (ফল, শিক্ষা, সুপারিশ)।
- অনুমতিসহ case study ও portfolio live।

@trouble
Mistake | সমস্যা | সমাধান
"Before" data নেই | উন্নতি প্রমাণ করা যায় না | শুরুতেই audit ও screenshot
সব একসাথে বদলানো | কোনটা কাজ করল জানা যায় না | change log, ধাপে ধাপে
শুধু vanity metric (like, reach) | ব্যবসার ফল অস্পষ্ট | order, CPA, ROAS, revenue
অনুমতি ছাড়া client data প্রকাশ | বিশ্বাস ও আইনি সমস্যা | লিখিত অনুমতি, ঝাপসা
অতিরঞ্জিত ফল | ধরা পড়লে সুনাম শেষ | সত্য সংখ্যা, তারিখসহ

@summary
Audit থেকে শুরু করে ৯০ দিনের পূর্ণ project plan ও weekly optimization, Looker Studio dashboard, ফলাফল বিশ্লেষণ ও presentation, অনুমতিসহ case study এবং বিভিন্ন platform-এ portfolio প্রকাশ – এর মাধ্যমে digital marketing course-এর সব ১৫টা lab সম্পূর্ণ।

@outcomes
- একটা business-এর জন্য end-to-end digital marketing project চালাতে পারবেন
- Dashboard ও report দিয়ে ফল উপস্থাপন করতে পারবেন
- বিশ্বাসযোগ্য case study ও portfolio বানাতে পারবেন
- Freelancing ও চাকরির জন্য প্রমাণসহ নিজেকে উপস্থাপন করতে পারবেন

@practice
1. পরিচিত একটা business-এর জন্য ৩০ দিনের mini project করে case study লিখুন।
2. Looker Studio-তে Meta-র data Google Sheet দিয়ে যুক্ত করে সব channel এক chart-এ।
3. Case study-কে ১ মিনিটের video walkthrough বানিয়ে LinkedIn-এ post করুন।

@seo
description: Digital Marketing Lab 15 বাংলায়: complete digital marketing project, marketing audit, 90 day plan, weekly optimization, Looker Studio dashboard, client presentation, case study ও portfolio – step-by-step।
keywords: digital marketing project, digital marketing portfolio, case study bangla, looker studio dashboard, marketing audit, freelancing portfolio, digital marketing course bangladesh
LAB,
];
