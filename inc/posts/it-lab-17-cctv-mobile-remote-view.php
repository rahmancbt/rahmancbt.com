<?php
return [
    'title'   => 'IT Support Lab 17: CCTV Mobile Remote View – P2P App, QR Scan ও Live দেখা',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/it/it-lab-17-remote.svg',
    'diagram' => false,
    'summary' => 'NVR/DVR-কে মোবাইল থেকে যেকোনো জায়গা থেকে দেখা – P2P/cloud app (Hik-Connect, gDMSS, iVMS ইত্যাদি), QR scan করে device যোগ, live ও playback; এবং নিরাপত্তা (শক্ত password, port exposure এড়ানো)।',
    'lab'     => <<<'LAB'
@overview
মালিক চান দোকান/অফিস যেকোনো জায়গা থেকে মোবাইলে দেখতে। আধুনিক NVR/DVR **P2P/cloud** দিয়ে সহজে তা করা যায় – port forwarding ছাড়াই।

@scenario
Lab 16-এর NVR-কে মালিকের ফোনে যোগ করবেন যাতে বাসা/বাইরে থেকে live ও পুরনো footage দেখা যায় – নিরাপদভাবে।

@objectives
- P2P/cloud কী
- NVR-এ P2P enable
- মোবাইল app ও QR scan
- Live ও playback
- নিরাপত্তা

@requirements
- Internet-যুক্ত NVR/DVR (Lab 16)
- নির্মাতার app (Hik-Connect, gDMSS/DMSS, iVMS-4500, বা ব্র্যান্ড অনুযায়ী)
- Smartphone

@topology
NVR → internet (P2P cloud) → মোবাইল app → যেকোনো জায়গা থেকে live/playback। (উপরের ছবি)

@table
ধাপ | কাজ
NVR | P2P/cloud On, internet
App | ব্র্যান্ডের app install
Add | QR/serial scan
View | live, playback, notification

@step NVR-এ P2P ও internet
#config
NVR Menu → Network → নিশ্চিত করুন internet আছে (gateway/DNS, "online")।
Menu → **Platform Access / P2P / Cloud** → Enable → status **Online** হওয়া চাই → একটা **QR code/serial** দেখাবে।
#explain
P2P NVR-কে নির্মাতার cloud-এর সাথে যুক্ত করে, তাই router-এ port forward করতে হয় না (সহজ ও তুলনামূলক নিরাপদ)।
#expected
P2P "Online", QR আছে।

@step মোবাইল app ও device যোগ
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-17-remote.svg" alt="mobile CCTV app scanning NVR QR code remote view" loading="lazy"><figcaption>App খুলে NVR-এর QR scan করে device যোগ।</figcaption></figure>
1. ব্র্যান্ডের app install করে account বানান (Hik-Connect/DMSS ইত্যাদি)।
2. Add device → **Scan QR** → NVR-এর P2P QR scan (বা serial টাইপ)।
3. NVR-এর admin password দিন, device channel-গুলো আসবে।
#explain
ব্র্যান্ড ও app মিলতে হবে (Hikvision→Hik-Connect, Dahua→DMSS)। সাধারণ NVR হলে হয়তো জেনেরিক app (XMEye জাতীয়)।
#expected
NVR app-এ যুক্ত।

@step Live ও playback
#config
- App-এ device খুলুন → **Live** (সব channel/grid)।
- **Playback** → তারিখ/সময় → পুরনো footage।
- Motion **notification** চালু করলে alert আসে।
#explain
Live 4G/Wi-Fi দুইয়েই চলে (data খরচ হয়)। "Fluent/SD" stream data বাঁচায়, "HD" বেশি নেয়।
#expected
ফোনে live ও পুরনো footage।

@step নিরাপত্তা
#config
- NVR-এর **default password বদলান** (Lab 16)।
- Port forward **এড়িয়ে** P2P ব্যবহার করুন; বাধ্য হলে non-default port + শক্ত password।
- App account-এ 2FA, firmware update।
#explain
Internet-এ খোলা default-password NVR সহজ target (botnet, উঁকি)। P2P + শক্ত password + update – মূল সুরক্ষা।
#expected
নিরাপদ remote access।

@verify
- মোবাইল data (Wi-Fi বন্ধ) দিয়ে live দেখা যায়।
- Playback-এ গতকালের footage আসে।
- Motion notification পৌঁছায়।

@trouble
Problem | Fix
P2P Offline | internet, gateway/DNS, time, firmware
QR scan কাজ করে না | serial টাইপ, আলো, সঠিক app
Live loads না | stream "fluent", bandwidth
Password ভুল | NVR admin password reset

@summary
P2P/cloud দিয়ে NVR-কে মোবাইল app-এ যোগ করে (QR scan) যেকোনো জায়গা থেকে live ও playback এবং নিরাপত্তা শিখলাম – মালিকের সবচেয়ে চাওয়া CCTV feature।

@outcomes
- NVR-এ P2P enable করতে পারবেন
- মোবাইল app-এ device যোগ করবেন
- নিরাপদে remote view সেট করবেন

@practice
1. Wi-Fi বন্ধ করে mobile data-তে live দেখুন।
2. Motion notification চালু করে একটা alert পান।
3. পরের lab: CCTV footage pendrive-এ copy।

@seo
description: IT Support Lab 17 বাংলায়: CCTV mobile remote view, P2P/cloud, QR scan দিয়ে NVR যোগ, live ও playback এবং নিরাপত্তা – যেকোনো জায়গা থেকে CCTV।
keywords: cctv mobile view bangla, p2p nvr, hik-connect dmss, remote cctv, qr add device, IT support lab
LAB,
];
