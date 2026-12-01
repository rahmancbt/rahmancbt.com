<?php
return [
    'title'   => 'Digital Marketing Lab 9: Lead Generation ও Marketing Funnel – Lead Magnet, Landing Page, Instant Form, ১ ঘণ্টার Follow-up ও CRM Pipeline',
    'cat'     => 'marketing',
    'date'    => '2026-10-18',
    'level'   => 'Intermediate',
    'time'    => '70 min lab',
    'image'   => '/images/blog/dm-lab-09-lead-generation-funnel.svg',
    'summary' => 'ঠান্ডা audience থেকে customer: lead magnet ও offer, landing page কাঠামো, Meta Instant Form (higher intent), lead Google Sheet/CRM-এ আনা, ১ ঘণ্টার follow-up script, Trello pipeline এবং funnel report থেকে "leak" খুঁজে বের করা।',
    'lab'     => <<<'LAB'
@overview
সবাই প্রথমবারেই কেনে না, কিন্তু অনেকে **যোগাযোগের তথ্য দিতে** রাজি, যদি বিনিময়ে মূল্যবান কিছু পায়। এই প্রক্রিয়া **lead generation**; তারপর follow-up দিয়ে lead → customer।

Funnel ধাপ | GreenLeaf-এ
Attract | Reel/ad: "Free organic starter box"
Capture | Instant form বা landing page form
Nurture | ১ ঘণ্টার মধ্যে call/WhatsApp, email (Lab 10)
Convert | Trial box → প্রথম paid order
Measure | প্রতিটা ধাপের সংখ্যা ও খরচ

@scenario
GreenLeaf নতুন "Weekly vegetable box" subscription চালু করছে (৳1,450/সপ্তাহ)। লক্ষ্য: মাসে ৩০০ lead, ৮০+ নতুন subscriber, প্রতি subscriber খরচ ৳300-এর নিচে।

@objectives
- Lead magnet / offer বানানো
- Landing page-এর কাঠামো
- Meta Instant Form (higher intent) তৈরি
- Lead-কে sheet/CRM-এ আনা
- ১ ঘণ্টার follow-up script
- Trello pipeline
- Funnel report ও bottleneck বিশ্লেষণ

@requirements
- Lab 4–5-এর Ads Manager
- Website/landing page builder (WordPress + Elementor বা যেকোনো builder)
- Google Sheets, Trello (free)
- Privacy policy page

@topology
Lead magnet → Instant form → ১ ঘণ্টায় follow-up → CRM pipeline → Funnel report।

@table
Item | Value
Offer | প্রথম subscription order-এর সাথে free "starter box" (মধু + ২ রকম শাক)
Form type | Higher intent
Questions | নাম, phone, এলাকা, পরিবারের সদস্য সংখ্যা
Lead destination | Google Sheet (Zapier/Make বা Meta CRM integration) + Trello
Follow-up | ১ ঘণ্টার মধ্যে call, না ধরলে WhatsApp
KPI | Cost per lead, contact rate, lead → customer rate, cost per customer

@step Lead magnet ও offer
#purpose
মানুষ তথ্য দেয় যখন বিনিময় স্পষ্ট ও লোভনীয়।
#config
Lead magnet-এর ধরন:
ধরন | উদাহরণ | কখন ভালো
Free sample/trial | Free starter box | physical product
Discount | প্রথম order-এ ২০ % ছাড় | e-commerce
Guide/PDF | "৭ দিনের organic meal plan" | email list (Lab 10)
Free consultation | "পুষ্টিবিদের সাথে ১৫ মিনিট" | service business
Webinar/class | "নিরাপদ খাবার চেনা – live" | education
#explain
Offer persona-র সমস্যার সাথে সরাসরি যুক্ত হতে হবে; "লটারি" ধরনের offer শুধু অপ্রাসঙ্গিক lead আনে।
#expected
একটা স্পষ্ট offer বাক্য।

@step Landing page কাঠামো
#purpose
Website traffic থেকে lead নিতে একটা focused page, যেখানে একটাই কাজ: form পূরণ।
#config
Section | বিষয়বস্তু
Headline | "প্রতি সপ্তাহে lab-tested organic সবজি – প্রথম box-এর সাথে starter box ফ্রি"
Sub-headline + hero ছবি | box-এর আসল ছবি
৩টা সুবিধা | নিরাপদ, ২৪ ঘণ্টায় delivery, যেকোনো সময় বাতিল
Proof | lab report, ৩টা review, ছবি
Form (above the fold) | নাম, phone, এলাকা
FAQ | দাম, এলাকা, বাতিলের নিয়ম
CTA বারবার | "আমার free box চাই"
Menu নেই, শুধু একটা CTA; mobile-এ form উপরে। Thank-you page-এ Pixel/GA4 lead event (Lab 5, 11)।
#explain
Landing page-এ বেশি link = বেশি বিভ্রান্তি। Form-এ যত কম field, তত বেশি পূরণ; কিন্তু খুব কম হলে মান খারাপ।
#expected
Landing page প্রস্তুত।

@step Meta Instant Form
#purpose
Facebook/Instagram-এর ভেতরেই form, page load ছাড়া; mobile-এ সবচেয়ে সহজ।
#config
Ads Manager → **Leads** objective → Lead method **Instant forms** → Create form।
<figure class="lab-fig"><img src="/images/blog/marketing/dm09-a-instant-form.svg" alt="Meta Ads Manager instant form with higher intent type, intro, questions, custom question and privacy policy" loading="lazy"><figcaption>Instant form: Higher intent, custom question, privacy policy ও completion message।</figcaption></figure>
1. Form type **Higher intent** (submit-এর আগে review screen)।
2. Intro: offer স্পষ্ট।
3. Prefill: নাম, phone; custom: এলাকা (multiple choice), পরিবারের সদস্য।
4. Privacy policy link (বাধ্যতামূলক)।
5. Completion: "১ ঘণ্টার মধ্যে call করব" + WhatsApp button।
#explain
Multiple-choice প্রশ্ন lead-কে qualify করে (delivery এলাকার বাইরে হলে আগেই জানা যায়)। "More volume" সস্তা lead দেয় কিন্তু অনেক ভুল নম্বর।
#expected
Form published, campaign-এ যুক্ত।

@step Lead-কে sheet/CRM-এ আনা
#purpose
Lead Ads Manager-এ পড়ে থাকলে ঠান্ডা হয়ে যায়; দলের কাছে সাথে সাথে পৌঁছাতে হবে।
#config
বিকল্প (একটা বাছুন):
1. Meta Business Suite → **All tools → Leads Center**-এ সরাসরি দেখা ও status।
2. Ads Manager → Leads → **CRM integration** (HubSpot, Zoho ইত্যাদি)।
3. Zapier/Make: Facebook Lead Ads → Google Sheets → (WhatsApp/email notification)।
Sheet column: সময়, নাম, phone, এলাকা, source (ad name), status, call time, ফল।
#explain
"Lead এসেছে" notification phone-এ পেলে response time কয়েক মিনিটে নামানো যায়। Lead-এর ব্যক্তিগত তথ্য শুধু প্রয়োজনীয় মানুষের সাথে শেয়ার করুন।
#expected
নতুন lead ১ মিনিটের মধ্যে sheet-এ।

@step ১ ঘণ্টার follow-up ও pipeline
#purpose
গবেষণায় দেখা যায় দ্রুত যোগাযোগ করলে lead → customer হার অনেক বেশি।
#config
Call script:
<pre class="code"><code>আসসালামু আলাইকুম, আমি GreenLeaf Organic থেকে রাহমান। আপনি কিছুক্ষণ আগে free starter box-এর জন্য form দিয়েছিলেন।
১) আপনার বাসা কোন এলাকায়?  ২) সপ্তাহে কতজনের রান্না হয়?
→ box-এ কী থাকে বলুন, দাম, delivery দিন।
→ "কাল সকালে প্রথম box পাঠাই?"  (হ্যাঁ হলে ঠিকানা নিশ্চিত)
না ধরলে WhatsApp: "আপনার free starter box প্রস্তুত 😊 কোন দিন পাঠাব?"</code></pre>
Trello board: New lead → Contacted → Trial box sent → Customer (+ Lost কলাম, কারণ সহ)।
<figure class="lab-fig"><img src="/images/blog/marketing/dm09-b-crm-pipeline.svg" alt="Trello lead pipeline board with new lead, contacted, trial box sent and customer columns" loading="lazy"><figcaption>Pipeline: প্রতিটা lead একটা card; কেউ হারিয়ে যায় না।</figcaption></figure>
#explain
"Lost" কারণ লিখে রাখলে (দাম, এলাকা, ভুল নম্বর) পরে offer ও targeting ঠিক করা যায়।
#expected
প্রতিটা lead-এর status হালনাগাদ।

@step Funnel report ও leak খোঁজা
#purpose
কোন ধাপে মানুষ সবচেয়ে বেশি হারাচ্ছে, সেখানেই প্রথমে কাজ।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm09-c-funnel-numbers.svg" alt="Google Sheets funnel report with reach, form opens, leads, contacted and customers with rates and costs" loading="lazy"><figcaption>Funnel report: lead থেকে contact হার মাত্র ৪১ % – এটাই সবচেয়ে বড় leak।</figcaption></figure>
ধাপ | কম হলে কী বদলাবেন
Reach → click | creative/hook, audience
Click → lead | form/landing page, offer
Lead → contacted | response time, call সময়, WhatsApp
Contacted → trial | script, দাম, offer
Trial → customer | পণ্যের মান, delivery, follow-up
#explain
বেশিরভাগ business ad বাড়িয়ে সমস্যা সমাধান করতে চায়; অথচ follow-up ঠিক করলেই একই ad খরচে customer দ্বিগুণ হতে পারে।
#expected
একটা নির্দিষ্ট leak ও তার সমাধান লেখা।

@verify
- Offer ও landing page প্রস্তুত।
- Instant form (higher intent) চালু।
- Lead real-time sheet/CRM-এ আসে।
- Follow-up script ও Trello pipeline চালু।
- Funnel report-এ প্রতিটা ধাপের হার ও খরচ।

@trouble
Mistake | সমস্যা | সমাধান
শুধু cost per lead দেখা | সস্তা কিন্তু ভুয়া lead | cost per customer দেখুন
Lead-এ ২৪ ঘণ্টা পরে call | মনে নেই, আগ্রহ নেই | ১ ঘণ্টা, notification
Privacy policy নেই | form reject | privacy page
অনেক প্রশ্ন | form পূরণ কম | ৩–৪টা প্রশ্ন
Lost কারণ না লেখা | একই ভুল | কারণ কলাম

@summary
Lead magnet ও offer বানিয়ে landing page ও Meta Instant Form (higher intent) তৈরি করলাম, lead real-time sheet/CRM-এ আনলাম, ১ ঘণ্টার follow-up script ও Trello pipeline চালালাম এবং funnel report থেকে সবচেয়ে বড় leak খুঁজলাম।

@outcomes
- আকর্ষণীয় lead magnet ও offer ডিজাইন করতে পারবেন
- Landing page ও instant form বানাতে পারবেন
- Lead management ও follow-up system চালাতে পারবেন
- Funnel বিশ্লেষণ করে উন্নতি করতে পারবেন

@practice
1. একই offer-এ Instant form বনাম landing page ৭ দিন চালিয়ে cost per customer তুলনা করুন।
2. Lost lead-দের জন্য ১৪ দিন পরে একটা "second chance" WhatsApp message লিখুন।
3. একটা coaching center-এর জন্য free class lead funnel ডিজাইন করুন।

@seo
description: Digital Marketing Lab 9 বাংলায়: lead generation, lead magnet, landing page structure, Facebook instant form higher intent, lead CRM Google Sheets, follow-up script, Trello pipeline ও funnel analysis – step-by-step।
keywords: lead generation bangla, facebook lead ads, instant form, marketing funnel, landing page, CRM pipeline, lead follow up
LAB,
];
