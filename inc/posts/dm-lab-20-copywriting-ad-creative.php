<?php
return [
    'title'   => 'Digital Marketing Lab 20: Copywriting ও Ad Creative Writing – AIDA, PAS, Hook ও Variation Testing',
    'cat'     => 'marketing',
    'date'    => '2026-12-02',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/dm-lab-20-copywriting-ad-creative.svg',
    'summary' => 'বিক্রয়ী copywriting-এর নিয়ম: এক পাঠক-এক সমস্যা, feature vs benefit, AIDA ও PAS framework, শক্তিশালী hook, CTA, এবং এক ad-এর একাধিক primary-text variation বানিয়ে data দিয়ে winner বেছে নেওয়া।',
    'lab'     => <<<'LAB'
@overview
Copywriting = শব্দ দিয়ে action করানো। ভালো creative ও বাজে creative-এর মধ্যে result-এর পার্থক্য কয়েকগুণ – একই budget-এ।

নীতি | মানে
এক পাঠক | একজনকে লিখুন, সবাইকে নয়
এক সমস্যা | একটা ব্যথায় focus
Benefit | feature নয়, ফল বিক্রি করুন
Proof | claim-এর সাথে প্রমাণ

@scenario
GreenLeaf-এর ad চলছে কিন্তু copy দুর্বল ("organic food store, order now")। আপনি framework দিয়ে শক্তিশালী copy লিখবেন এবং ৫টা hook variation বানিয়ে test করবেন।

@objectives
- পাঠক ও সমস্যা নির্ধারণ
- Feature → benefit
- AIDA ও PAS framework
- Hook ও CTA
- Variation ও testing

@requirements
- একটা product/offer
- Audience বোঝা (Lab 1 persona)
- Ads Manager (Lab 5) test করার জন্য

@topology
পাঠক + সমস্যা → framework (AIDA/PAS) → hook → ৫ variation → data → winner।

@table
Framework | ধাপ
AIDA | Attention → Interest → Desire → Action
PAS | Problem → Agitate → Solution
Hook | প্রথম লাইন (থামায়)
CTA | পরবর্তী কাজ স্পষ্ট

@step পাঠক, সমস্যা ও benefit
#purpose
সবার জন্য লেখা = কারো জন্য নয়।
#config
- Persona (Lab 1) থেকে একজন পাঠক বাছুন।
- তার একটা নির্দিষ্ট সমস্যা/আকাঙ্ক্ষা লিখুন।
- Feature → benefit: "pesticide-free (feature) → বাচ্চার জন্য নিরাপদ খাবার (benefit)"।
#explain
মানুষ feature কেনে না, ফল কেনে। "এতে আমার কী?" – প্রতিটি লাইনে এই প্রশ্নের উত্তর দিন।
#expected
পাঠক + সমস্যা + ৩টা benefit।

@step AIDA ও PAS
#purpose
Proven কাঠামো দ্রুত ভালো copy দেয়।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm20-a-formula.svg" alt="AIDA and PAS copywriting frameworks with examples" loading="lazy"><figcaption>AIDA ও PAS – দুটি কাঠামোয় একই offer।</figcaption></figure>
- **AIDA**: Attention (hook) → Interest → Desire (benefit+proof) → Action (CTA)।
- **PAS**: Problem → Agitate (ব্যথা বাড়ান) → Solution।
একই offer দুই framework-এ লিখুন।
#explain
PAS emotional/problem-aware audience-এ ভালো; AIDA general। Framework শুরুর পয়েন্ট – তারপর নিজের কণ্ঠে ঘষুন।
#expected
২টি framework-এ copy।

@step Hook ও CTA
#purpose
Hook না থামালে বাকি copy কেউ পড়ে না; CTA না থাকলে action হয় না।
#config
Hook ideas:
ধরন | উদাহরণ
Problem | "Still paying ৳420 per order?"
Question | "বাচ্চার খাবারে pesticide চান না?"
Social proof | "340+ families order weekly"
Bold claim | "4.1x ROAS in 90 days"
CTA স্পষ্ট ও একটাই: "Order my box", "Book free audit"।
#explain
Hook = প্রথম ৩–৫ শব্দ/সেকেন্ড। CTA-তে "Submit" নয়, ফল-কেন্দ্রিক কথা।
#expected
৫টা hook + ১টা CTA।

@step Variation ও testing
#purpose
Copy "লিখে" নয়, "test করে" জেতা যায়।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm20-b-ad-variations.svg" alt="five primary text ad variations to A/B test" loading="lazy"><figcaption>একই ছবি, ৫টা ভিন্ন hook/angle – data winner বাছে।</figcaption></figure>
একই image-এ ৫টা primary-text (angle: problem, benefit, social proof, offer, question)। Ads Manager-এ test (একবারে এক variable – Lab 5)। Metric: cost per result।
#explain
আপনার প্রিয় copy নয়, data-র winner জেতে। Winner-কে নতুন variation-এর বিরুদ্ধে আবার test করুন।
#expected
৫ variation test, একটা winner।

@verify
- পাঠক + সমস্যা + benefit লেখা।
- AIDA ও PAS copy তৈরি।
- ৫টা hook + স্পষ্ট CTA।
- Ads Manager-এ ৫ variation test।

@trouble
Mistake | সমস্যা | সমাধান
Feature-তালিকা | বিরক্তিকর | benefit-এ বদলান
সবার জন্য | দুর্বল | এক পাঠক
দুর্বল hook | কেউ পড়ে না | problem/question
Proof নেই | অবিশ্বাস | সংখ্যা/review

@summary
পাঠক ও সমস্যা নির্ধারণ, feature→benefit, AIDA/PAS framework, hook ও CTA এবং variation testing শিখলাম – একই budget-এ অনেক বেশি result আনা copywriting।

@outcomes
- Benefit-কেন্দ্রিক copy লিখতে পারবেন
- AIDA/PAS framework প্রয়োগ করতে পারবেন
- Ad variation test করে winner বের করবেন

@practice
1. একটা product-এর ৩টা feature-কে benefit-এ বদলান।
2. একই offer AIDA ও PAS-এ লিখুন।
3. ৫টা ভিন্ন hook লিখে একটা test plan বানান।

@seo
description: Digital Marketing Lab 20 বাংলায়: copywriting, AIDA ও PAS framework, hook, CTA, feature vs benefit ও ad variation testing – বিক্রয়ী ad creative writing।
keywords: copywriting bangla, aida pas framework, ad copy, hook writing, ad creative, feature benefit, a/b test copy
LAB,
];
