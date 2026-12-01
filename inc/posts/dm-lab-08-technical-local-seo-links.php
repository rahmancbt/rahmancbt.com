<?php
return [
    'title'   => 'Digital Marketing Lab 8: Technical SEO, Local SEO ও Link Building – Core Web Vitals, Sitemap, Robots, Schema, Google Business Profile ও Backlink',
    'cat'     => 'marketing',
    'date'    => '2026-10-17',
    'level'   => 'Intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/dm-lab-08-technical-local-seo-links.svg',
    'summary' => 'PageSpeed Insights দিয়ে LCP, INP, CLS ঠিক করা, Search Console-এ sitemap ও page indexing, robots.txt, LocalBusiness ও Product schema, Google Business Profile সাজানো ও review, NAP consistency এবং নিরাপদ local backlink পাওয়ার উপায়।',
    'lab'     => <<<'LAB'
@overview
সবচেয়ে ভালো content-ও rank করে না যদি Google page খুঁজে না পায় (indexing), page ধীর হয় (speed), বা কেউ সেটাকে বিশ্বাসযোগ্য না বলে (link, review)। Local business-এর জন্য **Google Business Profile** (Maps-এ দেখা) প্রায়ই website-এর চেয়েও বেশি customer আনে।

Core Web Vital | মাপে | ভালো
LCP (Largest Contentful Paint) | সবচেয়ে বড় অংশ কত দ্রুত দেখা যায় | < 2.5 s
INP (Interaction to Next Paint) | click-এর পরে কত দ্রুত সাড়া | < 200 ms
CLS (Cumulative Layout Shift) | লোড হতে হতে জিনিস সরে যায় কিনা | < 0.1

@scenario
GreenLeaf-এর website mobile-এ ৭ সেকেন্ডে খোলে, ১১২টা product-এর অর্ধেক Google-এ index হয়নি, Maps-এ shop খুঁজে পাওয়া যায় না। লক্ষ্য: speed ঠিক, সব গুরুত্বপূর্ণ page index, Google Business Profile ও local link।

@objectives
- PageSpeed Insights ও Core Web Vitals
- Image, cache ও plugin optimization
- Search Console: property, sitemap, page indexing, URL inspection
- robots.txt ও noindex
- Schema markup (LocalBusiness, Product, FAQ)
- Google Business Profile ও review
- NAP consistency ও local citation
- Link building-এর নিরাপদ পদ্ধতি

@requirements
- Website admin (WordPress) ও hosting/cPanel access
- Google Search Console (domain বা URL-prefix property)
- Business-এর ঠিকানা/service area, phone
- Lab 7

@topology
Core Web Vitals → Sitemap & robots → Schema → Business Profile → Backlinks।

@table
Item | Value
Sitemap | /sitemap_index.xml (Rank Math/Yoast নিজে বানায়)
robots.txt | admin, cart, checkout বাদ; sitemap উল্লেখ
Schema | LocalBusiness (GroceryStore), Product, FAQPage
GBP category | Organic food store (+ Grocery delivery service)
NAP | GreenLeaf Organic · House 12, Road 5, Dhanmondi, Dhaka · +880 1700-000000

@step Speed পরীক্ষা ও Core Web Vitals
#purpose
ধীর page-এ মানুষ চলে যায়, Google-ও কম পছন্দ করে।
#config
pagespeed.web.dev → website URL → **Mobile** report।
<figure class="lab-fig"><img src="/images/blog/marketing/dm08-a-pagespeed.svg" alt="PageSpeed Insights mobile report with performance score 41 and LCP, INP, CLS values and fixes" loading="lazy"><figcaption>PageSpeed (আগে): Performance 41, LCP ৬.৮ s – সবচেয়ে বড় সমস্যা hero image।</figcaption></figure>
সমাধান:
1. Image: WebP, সঠিক মাপ (hero ≤ 200 KB), lazy-load (প্রথম ছবি ছাড়া)।
2. Cache plugin (LiteSpeed Cache/WP Rocket) ও hosting-এর cache; CSS/JS minify।
3. অপ্রয়োজনীয় plugin ও বড় slider সরানো।
4. ছবি/banner-এ width ও height দেওয়া (CLS)।
5. CDN (Cloudflare free)।
#explain
Lab data (PageSpeed) সাথে সাথে বদলায়; Search Console-এর **Core Web Vitals** report আসল user data, ২৮ দিন পরে আপডেট।
#expected
Mobile performance ৭০+ ও LCP < 2.5 s।

@step Sitemap ও indexing
#purpose
Google-কে সব গুরুত্বপূর্ণ page-এর তালিকা দেওয়া এবং কেন কিছু page index হচ্ছে না জানা।
#config
Search Console → **Sitemaps** → URL দিন → Submit।
<figure class="lab-fig"><img src="/images/blog/marketing/dm08-b-sitemaps.svg" alt="Google Search Console sitemaps page submit sitemap_index.xml with success status" loading="lazy"><figcaption>Sitemap submit: Status Success, discovered pages দেখা যায়।</figcaption></figure>
তারপর **Pages** (Page indexing) report: "Crawled – currently not indexed", "Duplicate without canonical", "Blocked by robots.txt" কারণগুলো দেখুন। গুরুত্বপূর্ণ page → **URL inspection → Request indexing**।
#explain
Thin page (প্রায় খালি product description), duplicate (একই product-এর কয়েকটা URL) index হয় না। প্রতিটা product-এ নিজস্ব ১০০+ শব্দের বর্ণনা দিন।
#expected
Sitemap success, গুরুত্বপূর্ণ page indexed।

@step robots.txt ও noindex
#purpose
Google-এর সময় গুরুত্বপূর্ণ page-এ খরচ হোক; cart/checkout/admin নয়।
#config
<pre class="code"><code>User-agent: *
Disallow: /wp-admin/
Allow: /wp-admin/admin-ajax.php
Disallow: /cart/
Disallow: /checkout/
Disallow: /my-account/
Disallow: /*?add-to-cart=

Sitemap: https://greenleaforganic.example/sitemap_index.xml</code></pre>
Thank-you page, tag archive, internal search result-এ SEO plugin থেকে **noindex**।
#explain
robots.txt "crawl করো না" বলে, index থেকে মুছে না। Index থেকে বাদ দিতে noindex লাগে (এবং সেই page robots-এ block করা যাবে না, নাহলে Google noindex দেখতেই পায় না)।
#expected
`/robots.txt` খুললে উপরের নিয়ম।

@step Schema markup
#purpose
Google-কে structured ভাবে জানানো: এটা একটা store, এর ঠিকানা, rating, product-এর দাম – যাতে rich result (তারকা, দাম) দেখায়।
#config
Rank Math/Yoast: Local SEO/Schema settings-এ business type, ঠিকানা, সময়; WooCommerce product schema plugin নিজে দেয়। হাতে দিলে (home page):
<pre class="code"><code>&lt;script type="application/ld+json"&gt;
{
  "@context": "https://schema.org",
  "@type": "GroceryStore",
  "name": "GreenLeaf Organic",
  "url": "https://greenleaforganic.example",
  "telephone": "+8801700000000",
  "address": {"@type": "PostalAddress", "streetAddress": "House 12, Road 5, Dhanmondi",
              "addressLocality": "Dhaka", "addressCountry": "BD"},
  "openingHours": "Sa-Th 09:00-21:00",
  "areaServed": ["Dhanmondi", "Mirpur", "Uttara"]
}
&lt;/script&gt;</code></pre>
যাচাই: **search.google.com/test/rich-results** ও validator.schema.org।
#explain
Schema-তে এমন কিছু দেবেন না যা page-এ নেই (যেমন নকল review) – manual action-এর ঝুঁকি।
#expected
Rich Results Test-এ valid।

@step Google Business Profile ও review
#purpose
"organic food shop near me" ও Maps-এ দেখা – local customer-এর সবচেয়ে বড় উৎস।
#config
business.google.com → profile তৈরি/claim → verify (video/phone/postcard) → সাজানো।
<figure class="lab-fig"><img src="/images/blog/marketing/dm08-c-business-profile.svg" alt="Google Business Profile edit form with category, hours, phone, website, service area and rating" loading="lazy"><figcaption>Business Profile: সঠিক category, service area, সময়, phone, website এবং review।</figcaption></figure>
1. Primary category সবচেয়ে নির্দিষ্ট, secondary ১–২টা।
2. Delivery business হলে **service area**, দোকান থাকলে ঠিকানা।
3. ১০+ আসল ছবি (দোকান, পণ্য, দল), products/services, সপ্তাহে ১টা update post।
4. Review: delivery-র পরে review link পাঠান; **প্রতিটা review-এর উত্তর** দিন (খারাপগুলোও ভদ্রভাবে)।
#explain
টাকা দিয়ে review কেনা বা customer-কে উপহার দিয়ে ৫★ চাওয়া Google নিষিদ্ধ; profile suspend হতে পারে।
#expected
Verified profile, ১০+ ছবি, review-র উত্তর।

@step NAP consistency ও link building
#purpose
Google বিভিন্ন website-এ একই নাম-ঠিকানা-phone (NAP) দেখলে business-কে বিশ্বাস করে; ভালো link authority বাড়ায়।
#config
- একই NAP সব জায়গায়: website footer, Facebook, GBP, local directory (bdbusinessdirectory ধরনের), Bing Places।
- নিরাপদ link-এর উৎস:
উৎস | উদাহরণ
Local press/blog | "Dhaka-র ৫টা নিরাপদ খাবারের shop" প্রতিবেদন
Partnership | পুষ্টিবিদ, gym, school-এর resource page
Guest post | স্বাস্থ্য/রান্নার blog-এ মানসম্মত লেখা
নিজের data | "Dhaka-র বাজারের সবজিতে কীটনাশক পরীক্ষা" প্রতিবেদন – মানুষ link দেয়
Sponsorship | local event, charity
#explain
Link কেনা, PBN, spam comment link Google-এর নীতির বিরুদ্ধে; penalty-তে পুরো website হারাতে পারেন। Link-এর সংখ্যা নয়, প্রাসঙ্গিকতা ও মান গুরুত্বপূর্ণ।
#expected
৫টা citation আপডেট, ২টা link সুযোগের তালিকা।

@verify
- PageSpeed mobile ৭০+, LCP < 2.5 s।
- Sitemap success, গুরুত্বপূর্ণ page indexed।
- robots.txt সঠিক, অপ্রয়োজনীয় page noindex।
- Schema valid।
- Google Business Profile verified, review-র উত্তর।
- NAP সব জায়গায় এক।

@trouble
Mistake | সমস্যা | সমাধান
বড় PNG ছবি | ধীর page | WebP, সঠিক মাপ
robots.txt-এ পুরো site block (Disallow: /) | site Google থেকে অদৃশ্য | robots.txt সাবধানে পরীক্ষা
Product-এ একই description | duplicate/thin | প্রতিটায় নিজস্ব লেখা
GBP-তে keyword-ভরা নাম | suspend | আসল business নাম
Link কেনা | penalty | মানসম্মত outreach

@summary
PageSpeed দিয়ে Core Web Vitals ঠিক করলাম, sitemap ও indexing সমস্যা দেখলাম, robots.txt ও noindex, schema markup, Google Business Profile ও review, NAP consistency এবং নিরাপদ link building শিখলাম।

@outcomes
- Technical SEO audit করতে পারবেন
- Indexing সমস্যা নির্ণয় করতে পারবেন
- Schema যোগ ও যাচাই করতে পারবেন
- Local SEO ও Business Profile পরিচালনা করতে পারবেন
- নিরাপদ link building plan বানাতে পারবেন

@practice
1. কোনো local business-এর website-এর ১-পাতার technical SEO audit লিখুন (speed, index, schema, GBP)।
2. FAQ schema যোগ করে Rich Results Test-এ যাচাই করুন।
3. ১০টা local link সুযোগের তালিকা বানিয়ে outreach email লিখুন।

@seo
description: Digital Marketing Lab 8 বাংলায়: technical SEO, Core Web Vitals PageSpeed, sitemap indexing Search Console, robots.txt, schema markup, Google Business Profile local SEO, NAP ও link building – step-by-step।
keywords: technical SEO bangla, local SEO, Google Business Profile, core web vitals, schema markup, robots.txt sitemap, link building bangla
LAB,
];
