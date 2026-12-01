<?php
return [
    'title'   => 'Digital Marketing Lab 4: Meta Business Suite ও Ads Manager – Business Portfolio, Asset, Planner ও প্রথম Message Campaign',
    'cat'     => 'marketing',
    'date'    => '2026-10-13',
    'level'   => 'Beginner to intermediate',
    'time'    => '70 min lab',
    'image'   => '/images/blog/dm-lab-04-meta-business-suite-ads-manager.svg',
    'summary' => 'Boost বাদ দিয়ে professional পদ্ধতি: Meta business portfolio, Page-Instagram-Ad account-Pixel যুক্ত করা, team access, Planner-এ সপ্তাহের post schedule, Ads Manager-এর campaign-ad set-ad কাঠামো এবং WhatsApp message campaign চালু করা।',
    'lab'     => <<<'LAB'
@overview
"Boost post" সহজ, কিন্তু নিয়ন্ত্রণ কম। Professional-রা কাজ করেন **Meta Business Suite** (business portfolio, inbox, planner) ও **Ads Manager**-এ।

Ads Manager কাঠামো | কী ঠিক করে
Campaign | Objective (Awareness, Traffic, Engagement, Leads, App promotion, Sales)
Ad set | Audience, placement, budget, schedule, optimization
Ad | Creative (ছবি/ভিডিও), text, CTA, destination

@scenario
GreenLeaf-এর ad account মালিকের personal profile-এ, দুইজন staff মালিকের password দিয়ে login করে। আপনার কাজ: business portfolio-তে সব asset নিরাপদে আনা, staff-কে নিজস্ব role দেওয়া, সপ্তাহের post schedule করা এবং প্রথম **WhatsApp message campaign** (daily ৳700, ৭ দিন) চালানো।

@objectives
- Business portfolio তৈরি ও verify-র প্রস্তুতি
- Page, Instagram, ad account ও dataset (Pixel) যুক্ত করা
- People ও role (partial access)
- Two-factor authentication
- Planner-এ post schedule
- Campaign → ad set → ad কাঠামো
- Engagement (Messages) campaign তৈরি ও publish

@requirements
- Facebook personal account (2FA চালু) যেটা Page-এর admin
- Instagram professional account, WhatsApp Business number
- Payment method (international debit/credit card বা স্থানীয় বিকল্প)
- Lab 2–3-এর content

@topology
Business portfolio → People → Planner → Ads Manager (campaign → ad set → ad) → WhatsApp chats।

@table
Asset | নাম | Note
Business portfolio | GreenLeaf Organic | legal নাম ও ঠিকানা
Facebook Page | GreenLeaf Organic | –
Instagram | @greenleaforganic | Page-এর সাথে linked
Ad account | GreenLeaf - Ads BDT | Currency BDT, Time zone Asia/Dhaka
Dataset (Pixel) | GreenLeaf Website | Lab 5-এ ব্যবহার
People | Rahman (admin), Nadia (Page: content + messages; Ad account: advertiser) | –

@step Business portfolio তৈরি
#purpose
সব asset একটা company-র অধীনে; কেউ চাকরি ছাড়লেও asset হারায় না।
#config
1. business.facebook.com → **Create a business portfolio** → business-এর নাম, আপনার নাম, business email।
2. Settings → Business info: legal নাম, ঠিকানা, website, phone (পরে verification-এ লাগে)।
3. Security Centre: **Two-factor authentication: Everyone**।
#explain
একজন মানুষের সর্বোচ্চ কয়েকটা portfolio থাকতে পারে; client-এর portfolio client-এর নামে খুলুন এবং আপনাকে partner/employee হিসেবে access দিতে বলুন।
#expected
Portfolio তৈরি, 2FA বাধ্যতামূলক।

@step Asset যুক্ত করা ও ad account
#purpose
Page, Instagram, ad account ও dataset এক জায়গায়।
#config
Settings → **Accounts → Pages → Add** (নিজের Page হলে "Add a Page", client-এর হলে "Request access")। একইভাবে Instagram accounts, WhatsApp accounts। Ad accounts → **Create a new ad account**: নাম, **Time zone Asia/Dhaka, Currency BDT**। Data sources → Datasets → Add (Pixel, Lab 5)।
<figure class="lab-fig"><img src="/images/blog/marketing/dm04-a-business-settings.svg" alt="Meta Business portfolio settings with business assets list: page, ad account, Instagram and dataset" loading="lazy"><figcaption>Business portfolio settings: সব asset ও কার access আছে এক তালিকায়।</figcaption></figure>
#explain
Ad account-এর currency ও time zone পরে বদলানো যায় না; ভুল হলে নতুন account খুলতে হয়।
#expected
সব asset portfolio-তে।

@step People ও role
#purpose
Password শেয়ার নিষিদ্ধ; প্রত্যেকের নিজস্ব login ও শুধু প্রয়োজনীয় access।
#config
Settings → **People → Invite** → email → Business access: **Employee** → asset বাছাই:
- Nadia: Page – Content, Messages, Insights; Ad account – Manage campaigns (advertiser), payment নয়।
- Freelancer/agency: **Partners** দিয়ে তাদের business-কে asset share (কাজ শেষে remove করা সহজ)।
#explain
"Full control" কম মানুষকে দিন; কেউ ভুল করে বা account hack হলে ক্ষতি সীমিত থাকে।
#expected
প্রত্যেকের নিজস্ব role।

@step Planner-এ post schedule
#purpose
Lab 2–3-এর সপ্তাহের content একবারে Facebook ও Instagram-এ।
#config
Meta Business Suite → **Planner** (Content calendar) → **Create post**।
<figure class="lab-fig"><img src="/images/blog/marketing/dm04-b-planner.svg" alt="Meta Business Suite create post with Facebook and Instagram selected, media, text and schedule time" loading="lazy"><figcaption>Create post: FB + IG একসাথে, media, text, button, তারপর Schedule।</figcaption></figure>
1. Post to: Page + Instagram।
2. Media, text (Instagram-এর জন্য আলাদা caption দেওয়া যায়)।
3. Button: Send WhatsApp message।
4. Schedule: Insights অনুযায়ী সময় → **Schedule**।
#explain
Reel আলাদা **Create reel** থেকে; Planner-এ সব scheduled content দিন অনুযায়ী দেখা যায়।
#expected
৭ দিনের content scheduled।

@step প্রথম campaign: objective বাছাই
#purpose
Objective ঠিক করে Meta কাকে ad দেখাবে। GreenLeaf chat-এ বিক্রি করে, তাই শুরুতে Messages।
#config
Ads Manager (adsmanager.facebook.com) → সঠিক ad account → **+ Create** → objective।
<figure class="lab-fig"><img src="/images/blog/marketing/dm04-c-campaign-objective.svg" alt="Ads Manager create new campaign objective chooser with Engagement selected" loading="lazy"><figcaption>Objective: Engagement → পরের ধাপে conversion location "Messaging apps (WhatsApp)"।</figcaption></figure>
Campaign নাম নিয়ম: `ENG_MSG_WhatsApp_WinterBox_2026-10`।
#explain
Objective | কখন
Awareness | নতুন brand, শুধু reach
Traffic | blog/landing page visit (কেনার নিশ্চয়তা কম)
Engagement → Messages | chat-এ বিক্রি (local business)
Leads | form/phone call (Lab 9)
Sales | website purchase, Pixel data থাকলে (Lab 5)
#expected
Engagement campaign শুরু।

@step Ad set ও ad তৈরি করে publish
#purpose
কাকে, কোথায়, কত টাকায়, কী দেখাবেন।
#config
**Ad set**:
- Conversion location: **Messaging apps → WhatsApp** (number যুক্ত)।
- Budget: Daily ৳700; Schedule: ৭ দিন।
- Audience: Location Dhaka (+ ১০–১৫ km), Age 25–45, Advantage+ audience চালু (interest সূত্র হিসেবে "Organic food", "Parenting")।
- Placements: Advantage+ placements।
**Ad**:
- Identity: Page + Instagram।
- Format: Lab 3-এর farm reel; primary text (Hook-Value-CTA), headline "Lab-tested organic – delivered in 24h"।
- Message template: greeting + "Winter box-এর দাম জানতে চাই" quick reply।
- **Publish** → Review (সাধারণত কয়েক ঘণ্টা)।
#explain
প্রথম ৩–৪ দিন "learning phase"; বারবার edit করবেন না। মাপুন: **Cost per messaging conversation started** এবং কতগুলো chat order-এ রূপ নিল (inbox label দিয়ে গুনুন)।
#expected
Campaign Active, WhatsApp-এ chat আসা শুরু।

@verify
- Portfolio-তে সব asset ও people সঠিক role-এ, 2FA চালু।
- Ad account BDT ও Asia/Dhaka।
- ৭ দিনের post scheduled।
- Campaign Active; Ads Manager-এ Results = Messaging conversations started, cost per result দেখা যায়।

@trouble
Mistake | সমস্যা | সমাধান
Personal ad account ব্যবহার | access ও billing জটিল | Business portfolio-র ad account
Ad rejected | স্বাস্থ্য দাবি, before/after, অতিরঞ্জন | Advertising Standards মেনে text
Payment failed | card international নয় বা limit | অন্য card, prepaid funds (যেখানে আছে)
প্রতিদিন edit | learning phase reset | ৩–৪ দিন অপেক্ষা
শুধু message গোনা | order না হলে লাভ নেই | inbox label দিয়ে order গুনুন

@summary
Business portfolio বানিয়ে সব asset ও people role ঠিক করলাম, Planner-এ সপ্তাহের content schedule করলাম, Ads Manager-এর কাঠামো বুঝে WhatsApp Messages campaign তৈরি ও publish করলাম।

@outcomes
- Meta business portfolio নিরাপদে সেটআপ করতে পারবেন
- Team access ও partner share পরিচালনা করতে পারবেন
- Content schedule করতে পারবেন
- Objective অনুযায়ী campaign বানাতে পারবেন

@practice
1. একই budget-এ "Boost post" ও Ads Manager campaign ৫ দিন চালিয়ে cost per message তুলনা করুন।
2. Campaign, ad set, ad-এর naming convention লিখে দলের জন্য document বানান।
3. Inbox automation-এ ৩টা FAQ ও away message সেট করুন।

@seo
description: Digital Marketing Lab 4 বাংলায়: Meta Business Suite business portfolio, page ও ad account যুক্ত, team role, Planner-এ post schedule, Ads Manager campaign ad set ad এবং WhatsApp message campaign – step-by-step।
keywords: Meta Business Suite bangla, Facebook Ads Manager tutorial, business portfolio, WhatsApp message ads, facebook ads bangla, campaign ad set ad
LAB,
];
