<?php
return [
    'title'   => 'Digital Marketing Lab 10: Email Marketing ও Automation – List Building, Segment, Welcome Journey, Campaign ও Report',
    'cat'     => 'marketing',
    'date'    => '2026-10-19',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/dm-lab-10-email-marketing-automation.svg',
    'summary' => 'Mailchimp (বা যেকোনো email tool)-এ audience, double opt-in signup form ও lead magnet, tag দিয়ে segment, ৩-email welcome automation, campaign-এ subject line A/B test, deliverability-র নিয়ম (SPF, DKIM) এবং open, click ও order report।',
    'lab'     => <<<'LAB'
@overview
Email-এর list **আপনার নিজের** – algorithm বদলালেও হারায় না, এবং প্রতি order-এর খরচ সবচেয়ে কম। Retention (আবার কেনা) ও nurturing (lead → customer)-এর জন্য সেরা channel।

শব্দ | মানে
Audience/List | contact-এর ভাণ্ডার
Tag / Segment | ভাগ: lead, customer, honey buyer, এলাকা
Opt-in | অনুমতি নিয়ে যুক্ত (double opt-in = confirm email)
Automation / Journey | trigger-এর পরে স্বয়ংক্রিয় email ধারা
Campaign | একবারের newsletter/offer
Deliverability | email inbox-এ পৌঁছায় নাকি spam-এ

@scenario
GreenLeaf-এর ~২,৪০০ customer-এর email আছে (checkout থেকে), কিন্তু কখনো email পাঠানো হয়নি। নতুন lead-রাও (Lab 9) কোনো follow-up পায় না। লক্ষ্য: welcome automation দিয়ে lead-এর ১০ % প্রথম order, মাসিক campaign থেকে ৫০+ repeat order।

@objectives
- Email tool-এ audience ও import (অনুমতিসহ)
- Signup form, double opt-in, lead magnet
- Tag ও segment
- Domain authentication (SPF, DKIM, DMARC)
- Welcome journey (৩ email)
- Campaign ও subject A/B test
- Report পড়া

@requirements
- Mailchimp free account (বা Brevo, MailerLite – ধারণা একই)
- নিজের domain-এর email (info@…) ও DNS access
- Lab 9-এর lead magnet ("৭ দিনের organic meal plan" PDF)
- Lab 3-এর design

@topology
Signup form → Segments → Welcome journey → Campaign → Report।

@table
Item | Value
Audience | GreenLeaf customers
From | GreenLeaf Organic &lt;hello@greenleaforganic.example&gt;
Tags | lead, customer, honey, trial-box, এলাকা
Welcome journey | Email 1 → ২ দিন → Email 2 → order না হলে Email 3 (১০ % ছাড়, ৪৮ ঘণ্টা)
Campaign | মাসে ২টা: নতুন seasonal box, recipe + offer
Goal | Open 30 %+, click 3 %+, unsubscribe < 0.5 %

@step Audience, import ও tag
#purpose
সঠিক মানুষ, সঠিক অনুমতি, সঠিক ভাগ।
#config
Audience → **Add contacts → Import** (CSV: email, নাম, এলাকা) → status Subscribed শুধু যারা অনুমতি দিয়েছে → tag "customer"।
<figure class="lab-fig"><img src="/images/blog/marketing/dm10-a-audience.svg" alt="Email platform audience table with tags, source and status, signup form double opt-in and lead magnet" loading="lazy"><figcaption>Audience: tag দিয়ে ভাগ; signup form-এ double opt-in ও lead magnet।</figcaption></figure>
#explain
কেনা email list বা অনুমতি ছাড়া import করলে spam complaint বাড়ে, account বন্ধ হতে পারে। Checkout-এ "offer email পেতে চাই" checkbox রাখুন।
#expected
Contact-রা tag-সহ।

@step Signup form ও lead magnet
#purpose
Website ও social থেকে নতুন subscriber।
#config
1. Audience → **Signup forms → Embedded form** (website-এ) এবং **Landing page** (social-এ link)।
2. Field: email, নাম, এলাকা (dropdown)।
3. Double opt-in on; confirm-এর পরে automatically PDF পাঠানো (Email 1)।
4. Website-এর footer, blog-এর শেষে, ও exit-intent popup-এ form।
#explain
Double opt-in-এ ভুল/ভুয়া email ঢোকে না, list পরিষ্কার থাকে।
#expected
Form থেকে test subscriber যুক্ত হয়।

@step Domain authentication
#purpose
Gmail/Yahoo এখন authenticated না হলে bulk email spam-এ ফেলে।
#config
Mailchimp → **Website → Domains → Authenticate** → দেওয়া CNAME/TXT record DNS (cPanel → Zone Editor বা Cloudflare)-এ যোগ:
<pre class="code"><code>k2._domainkey   CNAME   dkim2.mcsv.net          (DKIM – উদাহরণ)
k3._domainkey   CNAME   dkim3.mcsv.net
_dmarc          TXT     "v=DMARC1; p=none; rua=mailto:dmarc@greenleaforganic.example"
@               TXT     "v=spf1 include:servers.mcsv.net ~all"   (প্রয়োজনে, একটাই SPF record রাখুন)</code></pre>
#explain
- নির্দিষ্ট record tool নিজে দেখায়; উপরেরটা শুধু ধরন বোঝাতে।
- একটা domain-এ SPF record একটাই থাকতে পারে; একাধিক service হলে `include:` জোড়া দিন।
- From address gmail.com না দিয়ে নিজের domain।
#expected
Domain "Authenticated"।

@step Welcome journey
#purpose
নতুন subscriber সবচেয়ে আগ্রহী থাকে প্রথম কয়েক দিনে; স্বয়ংক্রিয় ধারা সেই সময় কাজে লাগায়।
#config
**Automations → Customer journey → Welcome new contacts** (trigger: tag "lead" যুক্ত হলে)।
<figure class="lab-fig"><img src="/images/blog/marketing/dm10-b-automation.svg" alt="Email customer journey welcome series with trigger, three emails, wait and condition placed an order" loading="lazy"><figcaption>Welcome journey: trigger → Email 1 → ২ দিন → Email 2 → order হয়েছে? না হলে Email 3।</figcaption></figure>
Email | Subject | বিষয়বস্তু
1 (সাথে সাথে) | আপনার ৭ দিনের meal plan 🥗 | PDF, ছোট পরিচয়, WhatsApp link
2 (+২ দিন) | আমাদের সবজি কোথা থেকে আসে? | farm গল্প, lab report, review
3 (+২ দিন, order না হলে) | শুধু আপনার জন্য: প্রথম order-এ ১০ % ছাড় | code GREEN10, ৪৮ ঘণ্টা
#explain
Condition-এর জন্য e-commerce integration (WooCommerce/Shopify connect) লাগে, যাতে tool জানে কে order করেছে।
#expected
Journey active, test contact-এ email আসে।

@step Campaign ও subject A/B test
#purpose
নিয়মিত newsletter-এ repeat order।
#config
**Campaigns → Create → Email → A/B test**: variable **Subject line**:
- A: "শীতের সবজি এসে গেছে 🥬"
- B: "আপনার পরিবারের জন্য এই সপ্তাহের সেরা সবজি"
২০ % audience-এ test, ৪ ঘণ্টা পরে বেশি click-এর subject বাকিদের কাছে। Segment: tag customer, শেষ order ৩০+ দিন আগে।
Email কাঠামো: একটা উদ্দেশ্য, উপরে ছবি + headline, ছোট লেখা, একটা বড় button, নিচে unsubscribe ও ঠিকানা।
#explain
মাসে ২–৪টার বেশি promotional email বিরক্তি বাড়ায়। Mobile preview দেখে পাঠান (৭০ %+ mobile-এ খোলে)।
#expected
Campaign পাঠানো।

@step Report পড়া
#purpose
কোন email কাজ করছে, বিক্রি হচ্ছে কিনা।
#config
**Analytics → Reports** → campaign।
<figure class="lab-fig"><img src="/images/blog/marketing/dm10-c-report.svg" alt="Email campaign report with open rate, click rate, orders and unsubscribe, link click table" loading="lazy"><figcaption>Report: open 38 %, click 4.9 %, ৫৭টা order।</figcaption></figure>
Metric | কম হলে
Open rate | subject, sender নাম, পাঠানোর সময়, deliverability
Click rate | content, offer, button
Orders | landing page, দাম
Unsubscribe/spam | বেশি email, অপ্রাসঙ্গিক segment
#explain
Apple Mail privacy-র কারণে open rate কিছুটা বাড়িয়ে দেখায়; click ও order বেশি নির্ভরযোগ্য। Link-এ UTM দিলে GA4-এ email-এর বিক্রি দেখা যায়।
#expected
Campaign-এর ফল ও পরের শিক্ষা লেখা।

@verify
- Audience tag-সহ, শুধু অনুমতিপ্রাপ্ত contact।
- Signup form double opt-in, lead magnet পৌঁছায়।
- Domain authenticated।
- Welcome journey active।
- Campaign পাঠানো ও report বিশ্লেষণ।

@trouble
Mistake | সমস্যা | সমাধান
Email কেনা list-এ | spam, account suspend | শুধু opt-in
Gmail address থেকে bulk | spam folder | নিজের domain + DKIM
শুধু offer email | unsubscribe বাড়ে | মূল্যবান content + offer
Unsubscribe link লুকানো | আইনি সমস্যা, spam report | স্পষ্ট unsubscribe
সবাইকে একই email | কম click | segment

@summary
অনুমতিভিত্তিক audience, tag ও segment, double opt-in signup form ও lead magnet, domain authentication, ৩-email welcome journey, subject A/B test-সহ campaign এবং report বিশ্লেষণ শিখলাম।

@outcomes
- Email list তৈরি ও segment করতে পারবেন
- Deliverability-র মূল setup করতে পারবেন
- Welcome automation বানাতে পারবেন
- Campaign পাঠিয়ে ফল বিশ্লেষণ করতে পারবেন

@practice
1. Abandoned cart email (৩ ঘণ্টা ও ২৪ ঘণ্টা পরে) journey বানান (Lab 12-এ ব্যবহার)।
2. ৬০ দিন কেনেনি এমন customer-দের জন্য "We miss you" campaign লিখুন।
3. একই content দুই সময়ে পাঠিয়ে (সকাল ৯টা বনাম রাত ৯টা) click তুলনা করুন।

@seo
description: Digital Marketing Lab 10 বাংলায়: email marketing Mailchimp, audience tag segment, double opt-in signup form, SPF DKIM DMARC, welcome automation journey, subject line A/B test ও email report – step-by-step।
keywords: email marketing bangla, mailchimp tutorial bangla, email automation, welcome email series, SPF DKIM DMARC, email list building
LAB,
];
