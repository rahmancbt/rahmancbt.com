<?php
return [
    'title'   => 'IT Support Lab 15: CCTV Camera Setup – Camera, Cabling, Power ও Positioning',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/it/it-lab-15-cctv.svg',
    'diagram' => false,
    'summary' => 'CCTV-র ধরন (analog/HD-TVI vs IP/PoE), camera বসানো ও angle, cabling (coax+power vs Cat6 PoE), power (adapter/PoE switch) এবং camera-কে DVR/NVR-এ যুক্ত করা – একটা ছোট অফিস/দোকানের CCTV।',
    'lab'     => <<<'LAB'
@overview
নিরাপত্তায় **CCTV** খুব চাওয়া একটা কাজ। এই lab-এ camera, তার, power ও বসানো; পরের দুটি lab-এ NVR/DVR setup ও mobile remote view।

@scenario
একটা ছোট অফিস/দোকানে ৪টা camera বসাবেন: gate, counter, store room, corridor – cabling ও power সহ, তারপর recorder-এ যুক্ত।

@objectives
- Analog (HD-TVI/AHD) vs IP (PoE) পার্থক্য
- Camera type ও placement
- Cabling (coax/BNC বা Cat6)
- Power (adapter / PoE switch)
- Recorder-এ যুক্ত করা

@requirements
- 4 camera (IP/PoE সুপারিশ)
- NVR/DVR (পরের lab)
- Cable (Cat6 বা coax), connector, power
- Monitor, basic tools

@topology
Camera → cable → (PoE switch/power) → NVR/DVR → monitor। IP হলে Cat6 একটাই তার data+power। (উপরের ছবি)

@table
ধরন | তার | power | recorder
Analog HD-TVI/AHD | coax (BNC) + DC | আলাদা adapter | DVR
IP | Cat6 | **PoE** (একই তার) | NVR

@step Planning ও placement
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-15-cctv.svg" alt="CCTV camera placement cabling to NVR layout" loading="lazy"><figcaption>Camera placement: entry, counter, store, corridor; তার NVR-এ।</figcaption></figure>
- Entry/gate: মুখ দেখা যায় এমন উচ্চতা (~2.5–3 m), আলোর দিকে নয় (backlight এড়ান)।
- Counter/cash: উপর থেকে হাত ও মুখ।
- জরুরি জায়গা cover, blind spot কম।
- Cable route ও recorder-এর জায়গা (ventilated, নিরাপদ) ঠিক করুন।
#explain
সূর্য/আলোর দিকে ক্যামেরা দিলে silhouette হয়। IR night vision-এর সামনে কাচ/জাল reflection দেয় – এড়ান।
#expected
Placement plan ঠিক।

@step Cabling
#config
**IP/PoE (সুপারিশ)**: প্রতিটি camera → একটা **Cat6** → PoE switch/NVR-এর PoE port। একই তার data+power।
**Analog**: coax (BNC video) + DC power (বা Siamese cable), camera → DVR।
Cable দেয়াল/conduit দিয়ে পরিপাটি; বাইরের অংশ UV/water-proof।
#explain
PoE আলাদা power line লাগে না – সহজ ও পরিচ্ছন্ন; Cat6-এ 100 m পর্যন্ত। দূরত্ব বেশি হলে PoE extender।
#expected
সব camera তারে যুক্ত।

@step Power
#config
- **PoE**: NVR-এর PoE port বা PoE switch থেকে (power+data একসাথে)।
- **Analog/DC**: প্রতিটি camera-তে 12V adapter বা central power box।
- UPS: recorder ও switch-এ – বিদ্যুৎ গেলেও কিছুক্ষণ চলে।
#explain
PoE switch-এর মোট watt camera-দের চাহিদার বেশি হতে হবে। UPS না থাকলে power cut-এ recording বন্ধ – ঘটনা মিস।
#expected
সব camera-তে power।

@step Recorder-এ যুক্ত
#config
- **NVR (IP)**: camera PoE port-এ লাগালে NVR নিজে detect করে (plug-and-play)। না হলে NVR menu → Add camera → IP/scan।
- **DVR (analog)**: coax BNC → DVR-এর BNC port; channel-এ দেখা যায়।
- Monitor NVR/DVR-এর HDMI-তে → সব channel live।
#explain
NVR PoE মডেলে সংযোগ স্বয়ংক্রিয়। বিস্তারিত NVR config পরের lab-এ (hard disk, recording, motion)।
#expected
সব camera recorder-এ live দেখায়।

@verify
- প্রতিটি camera monitor-এ পরিষ্কার live।
- রাতে IR night vision আসে।
- Angle-এ জরুরি জায়গা cover।

@trouble
Problem | Fix
No image | cable/connector, power, port
ছবি কাঁপে/noise | coax মান, ground loop, connector
PoE camera off | switch watt, Cat6 ঠিক, port
রাতে সাদা ঝাপসা | IR সামনে কাচ/দেয়াল reflection

@summary
CCTV-র ধরন, camera placement, cabling (PoE Cat6 বা coax), power ও recorder-এ যুক্ত করা শিখলাম – একটা ছোট অফিস/দোকানের CCTV বসানোর ভিত্তি।

@outcomes
- Camera planning ও বসাতে পারবেন
- PoE/analog cabling ও power করবেন
- Camera recorder-এ যুক্ত করবেন

@practice
1. ৪ camera-র জন্য একটা placement ও cable plan আঁকুন।
2. একটা PoE camera NVR-এ plug-and-play যুক্ত করুন।
3. পরের lab: NVR/DVR setup।

@seo
description: IT Support Lab 15 বাংলায়: CCTV camera setup, IP vs analog, PoE Cat6 cabling, power, placement ও NVR/DVR-এ যুক্ত করা – অফিস/দোকান CCTV।
keywords: cctv setup bangla, ip camera poe, cctv cabling, camera placement, nvr dvr connect, IT support lab
LAB,
];
