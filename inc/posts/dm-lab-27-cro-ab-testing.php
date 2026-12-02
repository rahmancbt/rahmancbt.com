<?php
return [
    'title'   => 'Digital Marketing Lab 27: Conversion Rate Optimization (CRO) ও A/B Testing – Leak, Hypothesis, Test ও Significance',
    'cat'     => 'marketing',
    'date'    => '2026-12-02',
    'level'   => 'Intermediate to advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/dm-lab-27-cro-ab-testing.svg',
    'summary' => 'CRO দিয়ে একই traffic থেকে বেশি conversion: heatmap/recording দিয়ে leak খোঁজা, একটা স্পষ্ট hypothesis, A/B test (এক variable) চালানো, statistical significance বোঝা, winner ship করা – প্রতি ad click সস্তা করার স্থায়ী পদ্ধতি।',
    'lab'     => <<<'LAB'
@overview
CRO মানে traffic না বাড়িয়ে **conversion rate** বাড়ানো। ২% থেকে ৩% মানে একই খরচে ৫০% বেশি sale।

ধাপ | মানে
Find leak | কোথায় মানুষ ছেড়ে যায়
Hypothesis | "যদি X বদলাই, Y বাড়বে কারণ Z"
A/B test | A vs B, এক variable
Significance | ফলাফল বিশ্বাসযোগ্য কিনা

@scenario
GreenLeaf-এর landing page-এ অনেক traffic কিন্তু কম order। আপনি leak খুঁজে একটা A/B test চালিয়ে conversion বাড়াবেন।

@objectives
- CRO ও conversion rate
- Leak খোঁজা (heatmap/recording/funnel)
- Hypothesis লেখা
- A/B test চালানো
- Significance ও winner

@requirements
- একটা page/funnel + traffic
- Heatmap/recording tool
- GA4 funnel (Lab 11)

@topology
Data → leak → hypothesis → A/B test → significance → ship winner → কম cost/conversion।

@table
Check | সম্ভাব্য fix
ধীর page | image/cache
দুর্বল headline | promise + test
বেশি form field | কমান
trust নেই | review/guarantee

@step Leak খোঁজা
#purpose
অনুমান নয়, data দেখে ঠিক করুন কোথায় সমস্যা।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm27-b-cro.svg" alt="CRO checklist where conversion leaks happen and fixes" loading="lazy"><figcaption>CRO checklist: কোথায় conversion leak ও তার fix।</figcaption></figure>
- GA4 funnel: কোন ধাপে drop (view → cart → checkout → purchase)।
- Heatmap/scroll/recording: মানুষ কোথায় থামে/ছাড়ে।
- Checklist: speed, headline, form, trust, CTA, mobile।
#explain
সবচেয়ে বড় drop-এর ধাপে কাজ করলে সবচেয়ে বেশি লাভ। Mobile আলাদা দেখুন (প্রায়ই সেখানেই leak)।
#expected
১–২টা নির্দিষ্ট leak।

@step Hypothesis
#purpose
Random বদল নয় – একটা যুক্তিসঙ্গত পরীক্ষা।
#config
Format: "যদি [headline-কে benefit-কেন্দ্রিক করি], তবে [conversion বাড়বে] কারণ [মানুষ দ্রুত মূল্য বুঝবে]।"
একবারে একটা পরিবর্তন।
#explain
একসাথে অনেক বদলালে কোনটা কাজ করল বোঝা যায় না। একটা স্পষ্ট hypothesis = একটা শেখা।
#expected
একটা testable hypothesis।

@step A/B test ও significance
#purpose
আপনার মত নয়, data winner ঠিক করে।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm27-a-ab-test.svg" alt="A/B test headline and CTA with uplift and significance" loading="lazy"><figcaption>A (control) vs B (test); uplift, confidence ও sample দেখে winner।</figcaption></figure>
- A (control) vs B (এক পরিবর্তন)।
- Traffic সমানভাবে ভাগ।
- যথেষ্ট sample ও সময় (অন্তত ১ সপ্তাহ/শত শত conversion)।
- **Significance ≥ 95%** হলে বিশ্বাসযোগ্য।
#explain
কম sample-এ "winner" ঘোষণা ভুল – random ওঠানামা হতে পারে। Confidence না পেলে আরও চালান।
#expected
Significant winner বা "no difference"।

@step Ship ও পুনরাবৃত্তি
#purpose
CRO চলমান – ছোট জয় জমে বড় হয়।
#config
- Winner live করুন।
- নতুন hypothesis-এর বিরুদ্ধে আবার test।
- শেখা documented রাখুন।
#explain
প্রতিটি +১% conversion প্রতিটি ad click সস্তা করে – স্থায়ীভাবে। এটা একবারের নয়, অভ্যাস।
#expected
Winner ship + পরবর্তী test।

@verify
- Data থেকে leak চিহ্নিত।
- একটা পরিষ্কার hypothesis।
- A/B test চালু, এক variable।
- Significance দেখে সিদ্ধান্ত।

@trouble
Mistake | সমস্যা | সমাধান
অনুমানে বদল | এলোমেলো | data-ভিত্তিক
অনেক variable | অস্পষ্ট | একটা করে
কম sample | ভুল winner | significance পর্যন্ত চালান
একবার করে থামা | growth থামে | চলমান test

@summary
Leak খোঁজা, hypothesis, A/B test, significance ও winner ship শিখলাম – একই traffic থেকে বেশি conversion এনে প্রতিটি ad click সস্তা করার CRO পদ্ধতি।

@outcomes
- Data দিয়ে conversion leak খুঁজতে পারবেন
- Hypothesis-ভিত্তিক A/B test চালাবেন
- Significance বুঝে winner ship করবেন

@practice
1. আপনার page-এর ৩টা সম্ভাব্য leak তালিকা করুন।
2. একটা হেডলাইন A/B test-এর hypothesis লিখুন।
3. একটা GA4 funnel বানিয়ে drop ধাপ বের করুন।

@seo
description: Digital Marketing Lab 27 বাংলায়: CRO ও A/B testing, conversion leak খোঁজা, hypothesis, significance ও winner ship – conversion rate optimization।
keywords: cro bangla, a/b testing, conversion rate optimization, ab test significance, landing page optimization, heatmap
LAB,
];
