<?php
return [
    'title'   => 'Digital Marketing Lab 12: E-commerce Marketing ও Remarketing – Product Feed, Meta Catalog, Merchant Center, Dynamic Ads ও Cart Recovery',
    'cat'     => 'marketing',
    'date'    => '2026-10-21',
    'level'   => 'Intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/dm-lab-12-ecommerce-remarketing.svg',
    'summary' => 'Online shop-এর জন্য পূর্ণ ব্যবস্থা: WooCommerce থেকে product feed, Meta Commerce Manager catalog ও content ID match, Google Merchant Center-এ free listing ও disapproval ঠিক করা, Advantage+ catalog (dynamic) retargeting ad, Google remarketing এবং email/WhatsApp দিয়ে abandoned cart recovery।',
    'lab'     => <<<'LAB'
@overview
E-commerce-এ প্রায় ৭০ % মানুষ cart-এ জিনিস রেখে চলে যায়। **Remarketing** তাদের ফিরিয়ে আনে – এবং **dynamic ad** প্রত্যেককে ঠিক সেই product দেখায় যেটা সে দেখেছিল। এর জন্য লাগে **product catalog/feed** এবং Pixel/GA4-এ product ID (Lab 5, 11)।

উপাদান | কাজ
Product feed | সব product-এর তালিকা (id, title, price, image, availability, link)
Meta catalog | Facebook/Instagram dynamic ad ও shop
Google Merchant Center | Google Shopping ad ও free listings
Content ID match | Pixel event-এর product id = catalog id
Retargeting audience | viewed/added to cart, not purchased
Cart recovery | email + WhatsApp reminder

@scenario
GreenLeaf-এর ১১২টা product। Cart abandonment বেশি, কোনো reminder নেই। লক্ষ্য: catalog ও Merchant Center চালু, dynamic retargeting-এ ROAS ৮x+, abandoned cart থেকে মাসে ৪০+ order।

@objectives
- WooCommerce/Shopify থেকে product feed
- Meta Commerce Manager catalog ও data source
- Pixel content_ids ও catalog match
- Google Merchant Center: setup, feed, disapproval সমাধান, free listings
- Advantage+ catalog ads (retargeting)
- Google remarketing (PMax/Display) ধারণা
- Abandoned cart email ও WhatsApp

@requirements
- Lab 5 (Pixel/CAPI), Lab 11 (GA4), Lab 10 (email)
- WooCommerce বা Shopify admin
- Product-এর মানসম্মত ছবি (সাদা/পরিষ্কার background, ৫০০px+)
- Return/refund ও shipping policy page

@topology
Product feed → Meta catalog → Merchant Center → Dynamic ads → Cart recovery।

@table
Feed field | উদাহরণ | নিয়ম
id | veg-tom-1 | Pixel-এর content_ids-এর সাথে হুবহু
title | Organic Tomato 1 kg – GreenLeaf | ব্র্যান্ড, পরিমাণ
price | 180.00 BDT | website-এর সাথে মিল
availability | in stock | stock-এর সাথে স্বয়ংক্রিয়
image_link | …/tomato-1kg.jpg | লেখা/watermark ছাড়া
link | …/product/organic-tomato | সঠিক product page
brand | GreenLeaf Organic | –

@step Product feed তৈরি
#purpose
সব product-এর হালনাগাদ তালিকা, যেটা Meta ও Google প্রতিদিন পড়বে।
#config
- WooCommerce: **Facebook for WooCommerce** (Meta catalog sync) ও **Google Listings & Ads** (Merchant Center sync) plugin; অথবা "Product Feed PRO" দিয়ে XML/CSV feed URL।
- Shopify: Facebook & Instagram app ও Google & YouTube app।
- Product-এর title/description পূর্ণ করুন; weight/size variant আলাদা id।
#explain
Feed-এর মান যত ভালো, ad তত ভালো। "Product 1"-এর মতো title দিলে কেউ click করে না, Google-ও কম দেখায়।
#expected
Feed URL বা app sync চালু।

@step Meta catalog ও content ID match
#purpose
Dynamic ad-এর জন্য catalog ও website event একে অপরকে চিনতে হবে।
#config
Commerce Manager → **Catalog → Data sources** → app/feed (daily schedule) → **Items**-এ issue দেখুন।
<figure class="lab-fig"><img src="/images/blog/marketing/dm12-a-catalog.svg" alt="Meta Commerce Manager catalog items with content ID, price, availability and issue, content ID match" loading="lazy"><figcaption>Catalog: একটা item-এ ছবির সমস্যা; Content ID match ৯৮ %।</figcaption></figure>
Catalog → **Events** → dataset (Pixel) connect → match rate দেখুন। Issue: ছোট ছবি, দাম অমিল, availability নেই – ঠিক করুন।
#explain
Match rate কম হলে Pixel-এর ViewContent/AddToCart-এ `content_ids` feed-এর id-এর সাথে মিলছে না (যেমন একটায় SKU, অন্যটায় product ID)।
#expected
Catalog-এ issue কম, match ৯০ %+।

@step Google Merchant Center ও free listings
#purpose
Google Shopping tab ও search-এ product দেখানো – free listings-এ বিনা খরচে।
#config
merchants.google.com → business info, website verify ও claim, shipping (Dhaka delivery charge/সময়), return policy → product source (plugin/feed) → **Products → Needs attention**।
<figure class="lab-fig"><img src="/images/blog/marketing/dm12-b-merchant-center.svg" alt="Google Merchant Center products needs attention with price mismatch, missing brand and promotional image issues" loading="lazy"><figcaption>Merchant Center: price mismatch, brand/GTIN নেই, ছবিতে লেখা – প্রতিটার সমাধান।</figcaption></figure>
#explain
- **Price mismatch** সবচেয়ে সাধারণ: feed পুরনো; daily sync দিন, sale price আলাদা field-এ।
- নিজের তৈরি পণ্যে GTIN না থাকলে `identifier_exists = no` এবং brand দিন।
- Website-এ contact, return policy, secure checkout না থাকলে "misrepresentation" suspension হতে পারে।
#expected
বেশিরভাগ product approved, free listings-এ click শুরু।

@step Advantage+ catalog retargeting ad
#purpose
যারা দেখেছে/cart-এ রেখেছে, তাদের ঠিক সেই product দেখানো।
#config
Ads Manager → **Sales** → Catalog চালু → catalog বাছাই → Ad set:
<figure class="lab-fig"><img src="/images/blog/marketing/dm12-c-retargeting.svg" alt="Ads Manager catalog ad set retarget products viewed or added to cart not purchased, dynamic ad copy" loading="lazy"><figcaption>Catalog ad set: Retarget products, rule ১৪ দিন, ad copy-তে {{product.name}} ও {{product.price}}।</figcaption></figure>
- Audience: **Retarget products** → viewed or added to cart, last 14 days, not purchased।
- Ad format: Carousel/collection, catalog থেকে; copy-তে `{{product.name}}`, `{{product.price}}`।
- Exclude: last 7 days purchasers; frequency বেশি হলে creative বদল।
- আলাদা campaign: **Broad audience** catalog ad = prospecting (নতুন মানুষকে তাদের পছন্দের product)।
#explain
Retargeting audience ছোট, তাই daily budget কম (৳300–500) কিন্তু ROAS সাধারণত সবচেয়ে বেশি।
#expected
Dynamic ad চালু।

@step Google remarketing
#purpose
Google ও YouTube-এও একই মানুষকে মনে করিয়ে দেওয়া।
#config
- GA4 audience: "Added to cart, no purchase, 14 days" (Admin → Audiences) → Google Ads-এ শেয়ার (link আছে Lab 11-এ)।
- **Performance Max** campaign + Merchant Center feed: Shopping, YouTube, Display, Gmail-এ স্বয়ংক্রিয়; audience signal হিসেবে এই audience।
- বা Display campaign-এ শুধু remarketing audience।
#explain
PMax নতুন ও পুরনো দুই ধরনের customer-কেই খোঁজে; শুধু retargeting চাইলে Display/Demand Gen-এ audience সীমিত রাখুন।
#expected
Google-এ remarketing চালু।

@step Abandoned cart recovery (email + WhatsApp)
#purpose
Ad ছাড়াই সবচেয়ে সস্তা পুনরুদ্ধার।
#config
- Email (Lab 10): WooCommerce/Shopify integration → **Abandoned cart journey**: ১ ঘণ্টা পরে "আপনার cart অপেক্ষা করছে" (ছবি + link), ২৪ ঘণ্টা পরে ছোট offer (free delivery)।
- WhatsApp: checkout-এ phone দিলে (এবং অনুমতি থাকলে) WhatsApp Business API/plugin দিয়ে reminder, অথবা team হাতে message।
<pre class="code"><code>আপনার cart-এ "Winter vegetable box" রয়ে গেছে 🥬
আজ রাত ১২টার মধ্যে order দিলে delivery ফ্রি।
এখানে এক click-এ শেষ করুন: https://greenleaforganic.example/cart?utm_source=whatsapp&amp;utm_medium=cart_recovery</code></pre>
#explain
দিনে একাধিক reminder বিরক্তিকর; ২টা যথেষ্ট। Recovery link-এ UTM দিন, যাতে GA4-এ ফল আলাদা দেখা যায়।
#expected
Cart recovery চালু, প্রথম সপ্তাহের recovered order গোনা।

@verify
- Feed sync daily, catalog-এ issue কম, content ID match ৯০ %+।
- Merchant Center-এ বেশিরভাগ product approved, free listings চালু।
- Catalog retargeting ও prospecting campaign চালু।
- Google remarketing audience/PMax চালু।
- Abandoned cart email ও WhatsApp reminder।

@trouble
Mistake | সমস্যা | সমাধান
Pixel id ≠ catalog id | dynamic ad ভুল/খালি product | content_ids ও feed id মিলান
Out-of-stock product-এ ad | রাগান্বিত customer | availability sync
ছবিতে "50 % OFF" লেখা | Merchant Center disapproval | পরিষ্কার product ছবি, offer আলাদা
Retargeting-এ ক্রেতা | টাকা নষ্ট | purchasers exclude
Policy page নেই | account suspension | shipping, return, contact page

@summary
Product feed বানিয়ে Meta catalog ও Merchant Center চালু করলাম, content ID match ও disapproval ঠিক করলাম, Advantage+ catalog retargeting ও Google remarketing চালালাম এবং email + WhatsApp দিয়ে abandoned cart recovery সাজালাম।

@outcomes
- Product feed ও catalog পরিচালনা করতে পারবেন
- Merchant Center-এর সমস্যা সমাধান করতে পারবেন
- Dynamic retargeting ad চালাতে পারবেন
- Cart recovery system বানাতে পারবেন

@practice
1. "Best sellers" product set বানিয়ে শুধু সেগুলো দিয়ে prospecting ad চালান।
2. Merchant Center-এ promotion ("Free delivery over ৳1,500") যোগ করুন।
3. Cart recovery-র আগে ও পরে ২ সপ্তাহের conversion rate তুলনা করুন।

@seo
description: Digital Marketing Lab 12 বাংলায়: e-commerce marketing, product feed, Meta catalog Commerce Manager, Google Merchant Center free listings, dynamic catalog retargeting ads, remarketing ও abandoned cart recovery – step-by-step।
keywords: ecommerce marketing bangla, facebook catalog ads, dynamic retargeting, google merchant center, remarketing, abandoned cart recovery, woocommerce marketing
LAB,
];
