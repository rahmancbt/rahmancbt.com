<?php
return [
    'title'   => 'Digital Marketing Lab 11: Google Analytics 4, Google Tag Manager ও Conversion Tracking – Property, Stream, Tag, Trigger, Key Event ও Ads Link',
    'cat'     => 'marketing',
    'date'    => '2026-10-20',
    'level'   => 'Intermediate',
    'time'    => '80 min lab',
    'image'   => '/images/blog/dm-lab-11-ga4-gtm-conversion-tracking.svg',
    'summary' => 'GA4 property ও web stream, GTM container install, Google tag, form submit ও WhatsApp click-এর জন্য trigger ও GA4 event tag, Preview/Debug mode, key event (conversion) চিহ্নিত করা, e-commerce purchase event, Google Ads-এ import এবং UTM দিয়ে source report।',
    'lab'     => <<<'LAB'
@overview
"কোন channel থেকে বিক্রি আসছে?" – এর উত্তর tracking ছাড়া অনুমান। **GA4** website-এর সব আচরণ মাপে; **Google Tag Manager (GTM)** code না বদলে website-এ tag (GA4, Meta Pixel, Google Ads) বসানো ও নিয়ন্ত্রণের tool।

শব্দ | মানে
Property / Data stream | GA4-এর account ও website-এর সংযোগ (Measurement ID G-…)
Event | যেকোনো কাজ: page_view, click_whatsapp, purchase
Key event | ব্যবসার জন্য গুরুত্বপূর্ণ event (আগে "conversion")
Tag | কী পাঠাবে (GA4 event, Pixel)
Trigger | কখন পাঠাবে (form submit, button click)
Variable | কোন তথ্য (click URL, form ID)

@scenario
GreenLeaf-এর website-এ কোনো analytics নেই, Google Ads ও Meta "conversion" বলতে কী গুনছে কেউ জানে না। আপনার কাজ: GA4 + GTM বসানো, lead form submit, WhatsApp click ও purchase key event হিসেবে মাপা, Google Ads-এ import এবং সব campaign-এ UTM।

@objectives
- GA4 property ও web stream
- GTM container install
- Google tag (GA4 configuration) GTM দিয়ে
- Trigger ও GA4 event tag (generate_lead, click_whatsapp)
- Preview mode দিয়ে debug
- Key event চিহ্নিত
- E-commerce purchase event
- Google Ads link ও conversion import
- UTM ও traffic acquisition report

@requirements
- Google account, website admin
- WordPress-এ GTM plugin (যেমন "GTM4WP") বা theme-এ code বসানোর অনুমতি
- Lab 9-এর form, Lab 6-এর Google Ads account

@topology
GA4 property → GTM container → Tags & triggers → Key events → Google Ads / Meta।

@table
Item | Value
GA4 property | GreenLeaf Website · Asia/Dhaka · BDT
Measurement ID | G-AB12CD34EF (উদাহরণ)
GTM container | GTM-K7Q2X9 (উদাহরণ)
Events | generate_lead, click_whatsapp, purchase (value, currency)
Key events | generate_lead, purchase, click_whatsapp
Data retention | 14 months

@step GA4 property ও web stream
#purpose
Data জমা হওয়ার জায়গা।
#config
analytics.google.com → **Admin → Create → Property**: নাম, time zone **Asia/Dhaka**, currency **BDT** → business details → **Web** stream: URL, নাম।
<figure class="lab-fig"><img src="/images/blog/marketing/dm11-a-ga4-stream.svg" alt="Google Analytics 4 web stream details with measurement ID and enhanced measurement toggle" loading="lazy"><figcaption>Web stream: Measurement ID কপি করুন; Enhanced measurement চালু।</figcaption></figure>
Admin → Data settings → **Data retention: 14 months**।
#explain
Enhanced measurement নিজে page view, scroll, outbound click, site search, file download মাপে – code ছাড়া।
#expected
Measurement ID পাওয়া গেছে।

@step GTM container install
#purpose
একবার GTM বসালে পরে সব tag GTM থেকেই।
#config
tagmanager.google.com → Create account → container (Web) → দুটো code snippet। WordPress-এ GTM4WP plugin → container ID দিন (বা theme-এর `<head>` ও `<body>`-এর শুরুতে)।
<pre class="code"><code>&lt;!-- Google Tag Manager (head, as high as possible) --&gt;
&lt;script&gt;(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&amp;l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-K7Q2X9');&lt;/script&gt;</code></pre>
GTM → **Tags → New → Google Tag** → Tag ID = G-AB12CD34EF → Trigger **Initialization – All Pages** → Save।
#explain
GA4 code সরাসরি website-এ এবং GTM-এও দিলে page view দ্বিগুণ গোনা হবে; একটাই পদ্ধতি রাখুন।
#expected
GTM Preview-এ Google Tag fired।

@step Trigger ও GA4 event tag
#purpose
Lead form submit ও WhatsApp click মাপা।
#config
**Variables → Configure** → Built-in: Form ID, Click URL চালু।
**Triggers → New**:
- "Form – trial box": Form Submission, Some forms, Form ID equals trial-form।
- "Click – WhatsApp": Click – Just Links, Click URL contains wa.me।
**Tags → New → Google Analytics: GA4 Event**:
<figure class="lab-fig"><img src="/images/blog/marketing/dm11-b-gtm-tag.svg" alt="Google Tag Manager new tag GA4 event generate_lead with parameters and form submit trigger, Preview button" loading="lazy"><figcaption>GTM tag: GA4 Event "generate_lead", parameter form_name, trigger form submit; তারপর Preview।</figcaption></figure>
একইভাবে tag "click_whatsapp" (trigger Click – WhatsApp)।
#explain
- GA4-এর recommended event নাম (generate_lead, purchase, add_to_cart) ব্যবহার করলে report ও Ads integration সহজ।
- কিছু form (AJAX) "Form Submission" trigger-এ ধরা পড়ে না; তখন thank-you page view বা form plugin-এর dataLayer event দিয়ে trigger বানান।
#expected
Tag ও trigger তৈরি।

@step Preview mode দিয়ে debug ও publish
#purpose
Publish-এর আগে নিশ্চিত হওয়া যে tag ঠিক সময়ে fire হয়।
#config
GTM → **Preview** → website URL → নতুন tab-এ site + Tag Assistant। Form submit করুন, WhatsApp button click করুন → Tag Assistant-এ "Tags Fired"-এ দুটো event। GA4 → Admin → **DebugView**-এ event দেখা যায়। ঠিক থাকলে GTM → **Submit → Publish** (version নাম: "Lead + WhatsApp events")।
#explain
Publish না করলে শুধু আপনার preview-এ কাজ করে, আসল visitor-দের জন্য নয় – সবচেয়ে সাধারণ ভুল।
#expected
Live version published।

@step Key event ও e-commerce purchase
#purpose
কোন event ব্যবসার লক্ষ্য তা GA4-কে বলা; purchase-এ টাকার অঙ্ক।
#config
GA4 → **Admin → Events** (event আসার পরে) → generate_lead, purchase, click_whatsapp → **Mark as key event**।
<figure class="lab-fig"><img src="/images/blog/marketing/dm11-c-key-events.svg" alt="GA4 events list with generate_lead, purchase and click_whatsapp marked as key events" loading="lazy"><figcaption>Events: তিনটা key event চিহ্নিত।</figcaption></figure>
Purchase: WooCommerce/Shopify-র GA4 integration বা GTM4WP-এর e-commerce dataLayer → GA4 "purchase" event, parameter `transaction_id`, `value`, `currency=BDT`, `items`।
#explain
`transaction_id` থাকলে thank-you page reload-এ duplicate purchase গোনা হয় না।
#expected
Purchase-এ revenue দেখা যায় (Reports → Monetization)।

@step Google Ads link ও UTM report
#purpose
Ads platform যেন সঠিক বিক্রি দিয়ে optimize করে, আর আপনি জানেন কোন source কাজ করছে।
#config
1. GA4 → **Admin → Product links → Google Ads links → Link**।
2. Google Ads → **Goals → Conversions → Import → Google Analytics 4** → purchase, generate_lead।
3. Meta-র জন্য একই event Pixel/CAPI-তে (Lab 5); GTM-এ Meta Pixel tag-ও বসানো যায়।
4. সব ad, email, bio link-এ UTM (Lab 1)।
5. GA4 → **Reports → Acquisition → Traffic acquisition** → Session source/medium → key events ও revenue কলাম।
#explain
প্রতিটা platform নিজের কৃতিত্ব বেশি দাবি করে; GA4 নিরপেক্ষ তুলনার জায়গা (attribution model: data-driven)।
#expected
Google Ads-এ GA4 conversion "Recording", GA4-এ source অনুযায়ী বিক্রি।

@verify
- GA4 Realtime-এ নিজের visit দেখা যায়।
- GTM live version-এ Google tag, generate_lead ও click_whatsapp।
- DebugView-এ event, key event চিহ্নিত।
- Purchase-এ value/BDT, transaction_id।
- Google Ads-এ conversion imported; traffic acquisition report-এ UTM source।

@trouble
Mistake | সমস্যা | সমাধান
GTM publish ভুলে যাওয়া | কিছুই মাপা হয় না | Submit → Publish
GA4 দুই জায়গায় install | page view দ্বিগুণ | একটাই পদ্ধতি
Form trigger fire হয় না | AJAX form | thank-you page বা dataLayer event
Time zone/currency ভুল | রিপোর্টে গরমিল | Asia/Dhaka, BDT
UTM না দেওয়া | "(direct)/(none)" বেশি | সব link-এ UTM

@summary
GA4 property ও stream বানিয়ে GTM install করলাম, Google tag, trigger ও GA4 event tag দিয়ে lead ও WhatsApp click মাপলাম, Preview-এ debug করে publish করলাম, key event ও purchase value সেট করলাম, Google Ads-এ import এবং UTM দিয়ে source report দেখলাম।

@outcomes
- GA4 ও GTM setup করতে পারবেন
- Custom event ও trigger বানাতে পারবেন
- Tracking debug করতে পারবেন
- Conversion ads platform-এ পাঠাতে পারবেন
- Source অনুযায়ী বিক্রি বিশ্লেষণ করতে পারবেন

@practice
1. GTM দিয়ে "scroll 75 %" ও "phone number click" event বানান।
2. GA4 Explore-এ একটা funnel exploration বানান: view_item → add_to_cart → begin_checkout → purchase।
3. Looker Studio-তে GA4 connect করে source অনুযায়ী revenue chart (Lab 15)।

@seo
description: Digital Marketing Lab 11 বাংলায়: Google Analytics 4 setup, Google Tag Manager install, GA4 event tag trigger, preview debug, key event conversion, e-commerce purchase tracking, Google Ads import ও UTM – step-by-step।
keywords: GA4 bangla tutorial, google tag manager bangla, conversion tracking, GA4 key events, GTM trigger, ecommerce tracking, UTM parameters
LAB,
];
