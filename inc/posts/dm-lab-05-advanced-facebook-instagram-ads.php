<?php
return [
    'title'   => 'Digital Marketing Lab 5: Advanced Facebook ও Instagram Ads – Pixel + Conversions API, Custom ও Lookalike Audience, A/B Test ও Scaling',
    'cat'     => 'marketing',
    'date'    => '2026-10-14',
    'level'   => 'Intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/dm-lab-05-advanced-facebook-instagram-ads.svg',
    'summary' => 'Website-এ Meta Pixel ও Conversions API, standard event (ViewContent, AddToCart, Purchase) যাচাই, website visitor ও cart abandoner custom audience, buyer থেকে 1% lookalike, Sales campaign, creative A/B test এবং নিরাপদে scale করার নিয়ম।',
    'lab'     => <<<'LAB'
@overview
Message campaign (Lab 4) শুরুতে ভালো, কিন্তু বড় হতে হলে Meta-কে জানাতে হবে **কে আসলে কিনছে**। সেটা করে **Pixel** (browser থেকে) ও **Conversions API – CAPI** (server থেকে)। এই data দিয়ে:
- **Sales** objective-এ Meta ক্রেতার মতো মানুষ খোঁজে,
- **Custom audience**-এ পুরনো visitor/cart abandoner-কে আবার দেখানো যায়,
- **Lookalike**-এ ক্রেতাদের মতো নতুন মানুষ পাওয়া যায়।

@scenario
GreenLeaf-এর WooCommerce website আছে। Ad চলছে কিন্তু কোন ad থেকে কত বিক্রি জানা যায় না। আপনার কাজ: Pixel + CAPI বসানো, event যাচাই, audience তৈরি, Sales campaign-এ দুটো creative A/B test এবং জয়ী creative scale করা।

@objectives
- Dataset (Pixel) তৈরি ও website-এ যুক্ত
- Conversions API ও deduplication
- Standard event ও Test events
- Aggregated/conversion setup ও domain verification
- Custom audience (website, engagement, customer list)
- Lookalike audience
- Sales campaign, A/B test, scaling

@requirements
- Lab 4-এর business portfolio ও ad account
- Website (WordPress/WooCommerce বা Shopify) admin access
- কমপক্ষে কয়েক সপ্তাহের traffic
- Meta Pixel Helper (Chrome extension)

@topology
Pixel + CAPI → Events → Audiences → A/B test → Winner → Scale।

@table
Event | কখন fire হবে | Value
PageView | প্রতিটা page | –
ViewContent | product page | product id, price
AddToCart | cart-এ যোগ | product id, price
InitiateCheckout | checkout শুরু | cart value
Purchase | order সম্পন্ন (thank-you page) | value, currency BDT, order id
Lead | form submit (Lab 9) | –

@step Dataset তৈরি ও website-এ যুক্ত
#purpose
Website-এর কাজ Meta-কে জানানো।
#config
1. Events Manager → **Connect data sources → Web** → নাম "GreenLeaf Website"।
2. WooCommerce: Meta-র official **Facebook for WooCommerce** plugin → connect → Pixel ও CAPI দুটোই on। Shopify: **Facebook & Instagram** app → Data sharing: Maximum।
3. Plugin ছাড়া হলে Google Tag Manager দিয়ে (Lab 11) বা base code `<head>`-এ।
4. Business settings → **Brand safety → Domains → Add** → DNS TXT বা meta tag দিয়ে domain verify।
#explain
Plugin সাধারণত সব standard event (value সহ) ও CAPI নিজে পাঠায়, হাতে code লাগে না। iOS privacy পরিবর্তনের পরে CAPI ছাড়া অনেক purchase হারিয়ে যায়।
#expected
Pixel Helper-এ PageView সবুজ।

@step Event যাচাই ও match quality
#purpose
ভুল বা দ্বিগুণ event = ভুল optimization।
#config
Events Manager → dataset → **Test events** → website খুলে product দেখুন, cart-এ যোগ, test order।
<figure class="lab-fig"><img src="/images/blog/marketing/dm05-a-events-manager.svg" alt="Meta Events Manager overview with PageView, ViewContent, AddToCart, Purchase and Lead events, event match quality" loading="lazy"><figcaption>Events Manager: Purchase browser ও server দুই দিক থেকে আসছে, deduplication OK।</figcaption></figure>
#explain
- **Deduplication**: browser ও server একই purchase পাঠালে একই `event_id` থাকলে Meta একবার গোনে।
- **Event match quality**: email, phone (hash করা) পাঠালে ক্রেতা মেলানো সহজ, score বাড়ে।
- Purchase-এ `value` ও `currency=BDT` না থাকলে ROAS দেখা যায় না।
#expected
সব event Active, Purchase-এ value আছে।

@step Custom audience
#purpose
যারা আগেই আগ্রহ দেখিয়েছে তাদের কাছে আবার যাওয়া সবচেয়ে সস্তা বিক্রি।
#config
Ads Manager → **Audiences → Create audience → Custom audience**।
<figure class="lab-fig"><img src="/images/blog/marketing/dm05-b-audiences.svg" alt="Ads Manager custom audience from website AddToCart not Purchase 14 days, then lookalike 1 percent Bangladesh" loading="lazy"><figcaption>Custom audience: AddToCart কিন্তু Purchase নয়, ১৪ দিন; তারপর buyer থেকে 1 % lookalike।</figcaption></figure>
তৈরি করুন:
Audience | Source | Retention
WEB - All visitors | Website, all visitors | 30 দিন
WEB - Cart 14d - no purchase | AddToCart, exclude Purchase | 14 দিন
ENG - IG/FB engaged | Instagram + Page engagement | 90 দিন
VID - Reel 50 % viewers | Video views | 30 দিন
CUST - Buyers list | Customer list (phone/email, অনুমতি সহ) | –
#explain
Customer list upload করার আগে customer-এর তথ্য ব্যবহারের অনুমতি (privacy policy) থাকতে হবে; Meta data hash করে মেলায়।
#expected
৫টা custom audience (size কম হলে কয়েক দিন অপেক্ষা)।

@step Lookalike audience
#purpose
ক্রেতাদের মতো নতুন মানুষ খোঁজা।
#config
Create audience → **Lookalike** → Source: Purchasers 180 দিন (বা customer list) → Location: Bangladesh → Size **1 %**।
#explain
- Source-এ কমপক্ষে ১০০ জন হলে ভালো; বেশি মানসম্মত source (ক্রেতা) > বেশি সংখ্যক source (সব visitor)।
- আজকাল Advantage+ audience প্রায়ই lookalike-এর মতোই ভালো কাজ করে; lookalike-কে "suggestion" হিসেবে দিয়ে A/B test করুন।
#expected
1 % lookalike (~১০ লাখ মানুষ)।

@step Sales campaign ও A/B test
#purpose
কোন creative বেশি সস্তায় বিক্রি আনে, অনুমান নয় – পরীক্ষা।
#config
1. Create → **Sales** → Conversion location Website → Event **Purchase** → dataset GreenLeaf Website।
2. Ad set: Dhaka, 25–45, Advantage+ audience; retargeting আলাদা ad set-এ (Cart 14d)।
3. Ad: A = farm reel, B = "5 signs" carousel। বাকি সব এক।
4. Campaign-এ **A/B test** (বা Experiments) → variable: **Creative** → ৭ দিন, প্রতিটায় ৳5,000।
<figure class="lab-fig"><img src="/images/blog/marketing/dm05-c-ab-results.svg" alt="Ads Manager A/B test results comparing reel and carousel by CTR, CPC, purchases and cost per purchase" loading="lazy"><figcaption>ফল: reel-এর cost per purchase ৳122 বনাম carousel ৳227 – reel জয়ী (95 % confidence)।</figcaption></figure>
#explain
এক test-এ একটাই জিনিস বদলান (creative বা audience বা copy)। প্রতিটা দিকে কমপক্ষে ~৫০ conversion না হলে সিদ্ধান্ত দুর্বল।
#expected
জয়ী creative চিহ্নিত।

@step নিরাপদে scale করা
#purpose
জয়ী ad-এ বেশি টাকা দেওয়া, কিন্তু performance না ভেঙে।
#config
- **Vertical scaling**: budget প্রতি ২–৩ দিনে ২০–৩০ % বাড়ান।
- **Horizontal scaling**: জয়ী creative-এর নতুন variation (নতুন hook, অন্য দৃশ্য) নতুন ad হিসেবে।
- Campaign budget (Advantage campaign budget) দিলে Meta ভালো ad set-এ বেশি দেয়।
- সপ্তাহে একবার creative fatigue দেখুন: frequency > ৩ এবং CTR কমছে = নতুন creative দরকার।
#explain
হঠাৎ budget দ্বিগুণ করলে learning phase আবার শুরু হয় এবং cost বাড়ে।
#expected
CPA ধরে রেখে budget বাড়ানো।

@verify
- Pixel Helper ও Test events-এ সব event, Purchase-এ value/BDT।
- Deduplication OK, match quality ৬+।
- ৫টা custom ও ১টা lookalike audience।
- A/B test সম্পন্ন, জয়ী creative scale হচ্ছে।
- Ads Manager-এ Purchases ও Purchase ROAS column দেখা যায়।

@trouble
Mistake | সমস্যা | সমাধান
Purchase দুইবার গোনা | ROAS ভুয়া বেশি | event_id deduplication, plugin-এ একটাই source
Purchase-এ value নেই | ROAS দেখা যায় না | value + currency পাঠান
Retargeting-এ ক্রেতারাও | টাকা নষ্ট, বিরক্তি | Purchase exclude
একসাথে অনেক কিছু test | কারণ বোঝা যায় না | এক variable
Budget হঠাৎ ৩ গুণ | CPA বেড়ে যায় | ২০–৩০ % ধাপে

@summary
Pixel ও CAPI বসিয়ে event যাচাই করলাম, website/engagement/customer-ভিত্তিক custom audience ও 1 % lookalike বানালাম, Sales campaign-এ creative A/B test চালিয়ে জয়ী ad বের করলাম এবং নিরাপদ scaling নিয়ম শিখলাম।

@outcomes
- Pixel ও Conversions API setup ও যাচাই করতে পারবেন
- Custom ও lookalike audience বানাতে পারবেন
- A/B test পরিকল্পনা ও বিশ্লেষণ করতে পারবেন
- ROAS ধরে রেখে scale করতে পারবেন

@practice
1. Ads Manager-এ custom column বানান: Spend, Purchases, Cost per purchase, Purchase ROAS, CTR, Frequency।
2. Audience A/B test: Advantage+ audience বনাম 1 % lookalike।
3. Retargeting ad-এ "free delivery আজ রাত পর্যন্ত" offer দিয়ে cart abandoner-দের CPA মাপুন।

@seo
description: Digital Marketing Lab 5 বাংলায়: Meta Pixel ও Conversions API, events manager, custom audience, lookalike audience, Sales campaign, A/B test ও facebook ads scaling – step-by-step।
keywords: facebook pixel bangla, conversions API, custom audience, lookalike audience, facebook ads A/B test, ads scaling, advanced facebook ads course
LAB,
];
