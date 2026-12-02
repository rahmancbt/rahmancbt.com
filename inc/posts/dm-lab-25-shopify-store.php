<?php
return [
    'title'   => 'Digital Marketing Lab 25: Shopify Store Setup ও Marketing – Products, Checkout, Apps ও Tracking',
    'cat'     => 'marketing',
    'date'    => '2026-12-02',
    'level'   => 'Intermediate',
    'time'    => '65 min lab',
    'image'   => '/images/blog/dm-lab-25-shopify-store.svg',
    'summary' => 'Shopify-তে একটা e-commerce store দাঁড় করানো: product, price, inventory, local payment (bKash/COD) ও shipping; fast ও trustworthy theme/checkout; marketing apps (review, upsell, abandoned cart); এবং Pixel/GA4 tracking – ad চালানোর আগে store-কে convert-ready করা।',
    'lab'     => <<<'LAB'
@overview
Shopify একটা hosted e-commerce platform – কম technical ঝামেলায় store চালানো যায়। Marketer হিসেবে store-কে convert-ready করা আপনার কাজ।

অংশ | কাজ
Products | নাম, দাম, ছবি, inventory
Checkout | payment (bKash/COD/card), কম field
Theme | fast, mobile, trust
Apps | review, upsell, cart recovery

@scenario
GreenLeaf online store Shopify-তে আনবে। আপনি product, checkout, theme ও marketing app সাজিয়ে Pixel/GA4 বসিয়ে store-কে ad-ready করবেন।

@objectives
- Product ও essentials
- Payment ও shipping (local)
- Theme ও checkout trust
- Marketing apps
- Pixel/GA4 tracking

@requirements
- Shopify account (trial/paid)
- Product তথ্য ও ছবি
- Lab 11–12 (tracking, catalog)

@topology
Store setup → products → checkout (bKash/COD) → theme+apps → Pixel/GA4 → ad-ready।

@table
Area | Setup
Product | title, price, inventory, images
Payment | bKash/card/COD
Shipping | Dhaka ৳60 / outside ৳120
Tracking | Meta Pixel+CAPI, GA4

@step Store ও product
#purpose
পরিষ্কার product page conversion-এর ভিত্তি।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm25-a-shopify.svg" alt="Shopify admin product price inventory payment shipping setup" loading="lazy"><figcaption>Product: title, price, inventory; payment ও shipping।</figcaption></figure>
Shopify admin → Products: title, ভালো ছবি, দাম, **inventory** track, description (benefit – Lab 20)। Settings → Payments (**bKash/card/COD**), Shipping (zone অনুযায়ী rate)।
#explain
Local payment (bKash, COD) না থাকলে বাংলাদেশে অনেক order হারায়। ছবি ও description-ই online-এ "salesperson"।
#expected
Product ও checkout essentials তৈরি।

@step Theme, checkout trust ও apps
#purpose
Fast, বিশ্বাসযোগ্য store বেশি বিক্রি করে।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm25-b-store.svg" alt="Shopify theme checkout and marketing apps setup table" loading="lazy"><figcaption>Theme, homepage, checkout, apps ও pixels।</figcaption></figure>
- Theme: fast, mobile-first, brand color/logo।
- Homepage: hero offer, bestseller, trust badge।
- Checkout: কম field, COD/bKash, trust seal।
- Apps: review, upsell/cross-sell, abandoned-cart email/SMS।
#explain
প্রতিটি অতিরিক্ত checkout field order হারায়। Review ও trust badge প্রথমবার আসা ক্রেতার দ্বিধা কমায়।
#expected
Fast, trusted store + marketing apps।

@step Tracking
#purpose
Ad চালানোর আগে measurement বসানো বাধ্যতামূলক।
#config
- **Meta Pixel + CAPI** (Lab 5)।
- **GA4** (Lab 11)।
- Catalog/feed (Lab 12) dynamic ads-এর জন্য।
- Key event: add to cart, begin checkout, purchase।
#explain
Tracking ছাড়া ad চালালে কোনটা কাজ করছে জানবেন না এবং optimization/retargeting অসম্ভব।
#expected
সব key event track হচ্ছে।

@verify
- Product + local payment + shipping কাজ করে।
- Checkout test order সফল।
- Review/upsell/cart app বসানো।
- Pixel/GA4-তে purchase event আসে।

@trouble
Mistake | সমস্যা | সমাধান
local payment নেই | order হারায় | bKash/COD যোগ
ধীর theme | bounce | fast theme, image optimize
Tracking ছাড়া ad | অন্ধ খরচ | Pixel/GA4 আগে
লম্বা checkout | drop | field কমান

@summary
Shopify store setup (product, local payment, shipping), fast/trusted theme ও checkout, marketing apps এবং Pixel/GA4 tracking শিখলাম – ad চালানোর আগে store-কে convert-ready করা।

@outcomes
- Shopify store সেটআপ করতে পারবেন
- Checkout ও trust optimize করবেন
- Tracking বসিয়ে ad-ready store বানাবেন

@practice
1. একটা product সম্পূর্ণ সেটআপ করুন (ছবি, দাম, benefit description)।
2. Checkout-এ bKash/COD ও একটা review app যোগ করুন।
3. Pixel/GA4 বসিয়ে একটা test purchase track করুন।

@seo
description: Digital Marketing Lab 25 বাংলায়: Shopify store setup, product, bKash/COD checkout, fast theme, marketing apps ও Pixel/GA4 tracking – e-commerce store convert-ready করা।
keywords: shopify bangla, shopify store setup, bkash cod checkout, shopify marketing apps, pixel ga4 shopify, ecommerce store
LAB,
];
