<?php
return [
    'title'   => 'Digital Marketing Lab 18: WhatsApp Business ও Messenger Marketing – Catalog, Chatbot ও Click-to-Chat Ads',
    'cat'     => 'marketing',
    'date'    => '2026-12-02',
    'level'   => 'Beginner to intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/dm-lab-18-whatsapp-messenger.svg',
    'summary' => 'WhatsApp Business সেটআপ (profile, catalog, greeting/away, quick replies), একটা welcome+order chatbot flow, Messenger auto-reply, এবং "Click to WhatsApp" Meta ads দিয়ে সরাসরি chat-এ lead আনা – conversational marketing যা chat-এ sale বন্ধ করে।',
    'lab'     => <<<'LAB'
@overview
বাংলাদেশসহ অনেক দেশে ক্রেতা call/form নয়, **chat**-এ কিনতে চায়। WhatsApp ও Messenger তাই সরাসরি sales channel।

Channel | শক্তি
WhatsApp Business | catalog, auto-reply, 1-to-1 বিশ্বাস
Messenger | Facebook page-এর সাথে যুক্ত, bot
Click-to-WhatsApp ads | ad → সরাসরি chat → order

> warn: শুধু যারা যোগাযোগ করেছে/অনুমতি দিয়েছে তাদের message করুন। অযাচিত bulk message spam ও number ban-এর কারণ।

@scenario
GreenLeaf-এর বেশিরভাগ order WhatsApp-এ আসে কিন্তু দেরিতে reply হয়। আপনি business profile, catalog, একটা order chatbot flow এবং click-to-WhatsApp ad সাজাবেন যাতে দ্রুত ও গুছিয়ে order হয়।

@objectives
- WhatsApp Business profile ও catalog
- Greeting, away, quick replies
- Welcome+order chatbot flow
- Messenger auto-reply
- Click-to-WhatsApp ads
- Human handover

@requirements
- WhatsApp Business app (বা API, বড় হলে)
- একটা Facebook Page (Messenger-এর জন্য)
- Meta Ads access (Lab 4–5)

@topology
Ad / post → click-to-WhatsApp → auto greeting + menu → order flow → tag lead → human confirm।

@table
Setup | মান
Profile | নাম, category, hours, address, catalog
Greeting | নতুন chat-এ auto welcome
Away | off-hours auto message
Quick replies | /price /location /order

@step WhatsApp Business profile ও catalog
#purpose
Profile ও catalog business-কে বিশ্বাসযোগ্য করে ও order সহজ করে।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm18-a-wa-business.svg" alt="WhatsApp Business profile catalog greeting and away message setup" loading="lazy"><figcaption>Business profile, catalog ও greeting/away message।</figcaption></figure>
WhatsApp Business → Settings → **Business tools**:
- Profile: নাম, category, hours, address, website।
- **Catalog**: product (নাম, দাম, ছবি, link)।
- **Greeting message** (নতুন chat) ও **Away message** (off-hours)।
- **Quick replies**: /price, /location, /order।
#explain
Catalog থাকলে ক্রেতা app ছেড়ে না গিয়ে product দেখে order দিতে পারে। Greeting দ্রুত প্রথম উত্তর নিশ্চিত করে।
#expected
পূর্ণ business profile ও catalog।

@step Chatbot/auto flow
#purpose
Repetitive প্রশ্নের দ্রুত উত্তর ও order সংগ্রহ স্বয়ংক্রিয় করা।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm18-b-wa-flow.svg" alt="WhatsApp welcome and order chatbot flow" loading="lazy"><figcaption>Welcome → menu → order নেওয়া → lead tag → human confirm।</figcaption></figure>
Flow:
1. Trigger: "Hi"/ad click।
2. Auto greeting + menu (1 Order · 2 Price · 3 Location)।
3. "1 Order" → catalog link + নাম/ঠিকানা সংগ্রহ।
4. Lead tag → team-কে notify (human confirm)।
#explain
Bot কথা শুরু করে, মানুষ order নিশ্চিত করে – এই handover গুরুত্বপূর্ণ (ভুল/দাম-দর)। ছোট business-এ WhatsApp Business app-এর tool যথেষ্ট; বড় হলে API + chatbot tool।
#expected
একটা কাজ-করা order flow।

@step Messenger auto-reply
#purpose
Facebook page-এর message-ও দ্রুত সামলানো।
#config
Meta Business Suite → Inbox → **Automations**:
- Instant reply (greeting)।
- FAQ auto-answer (price, delivery)।
- Away message।
- Keyword → reply।
#explain
Page-এ ad চালালে message বাড়ে; auto-reply প্রথম উত্তর দেয়, তারপর মানুষ ধরে। Response rate ভালো থাকলে page-এর trust বাড়ে।
#expected
Messenger auto-reply চালু।

@step Click-to-WhatsApp ads
#purpose
Ad থেকে সরাসরি chat-এ high-intent lead আনা।
#config
Ads Manager → objective **Engagement/Leads** → "Click to WhatsApp" (বা Messenger) → ad দেখে মানুষ সরাসরি chat খোলে।
- Ad-এ স্পষ্ট offer + "Message us to order"।
- Chat-এ auto greeting + menu ধরে নেয়।
#explain
Form-এর চেয়ে chat-এ conversion বেশি হতে পারে (সরাসরি কথা, বিশ্বাস)। Ad → chat → order – পুরো পথ মসৃণ রাখুন।
#expected
Click-to-WhatsApp campaign chat-এ lead আনছে।

@verify
- Business profile + catalog সম্পূর্ণ।
- Greeting/away/quick replies কাজ করে।
- Order flow test করলে সঠিক ধাপ আসে।
- Click-to-WhatsApp ad chat খোলে।

@trouble
Mistake | সমস্যা | সমাধান
সব bot, human নেই | order হারায় | handover রাখুন
Bulk message | ban | শুধু opted-in
দেরিতে reply | lead ঠান্ডা | auto greeting + দ্রুত team
অস্পষ্ট ad | বাজে chat | offer + CTA স্পষ্ট

@summary
WhatsApp Business profile/catalog, auto greeting/away, order chatbot flow, Messenger auto-reply ও click-to-WhatsApp ads শিখলাম – chat-এ lead এনে chat-এ sale বন্ধ করার conversational marketing।

@outcomes
- WhatsApp Business সম্পূর্ণ সেটআপ করতে পারবেন
- Order chatbot flow বানাতে পারবেন
- Click-to-WhatsApp ad দিয়ে lead আনতে পারবেন

@practice
1. নিজের business-এর জন্য greeting + away + ৩টা quick reply লিখুন।
2. একটা ৫-ধাপের order flow আঁকুন (human handover সহ)।
3. একটা click-to-WhatsApp ad-এর copy লিখুন।

@seo
description: Digital Marketing Lab 18 বাংলায়: WhatsApp Business catalog, greeting/away, order chatbot flow, Messenger auto-reply ও click-to-WhatsApp ads – conversational marketing।
keywords: whatsapp business bangla, whatsapp catalog, chatbot flow, messenger marketing, click to whatsapp ads, conversational marketing
LAB,
];
