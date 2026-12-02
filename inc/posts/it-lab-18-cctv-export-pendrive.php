<?php
return [
    'title'   => 'IT Support Lab 18: CCTV Footage Export – Pendrive-এ Video Copy ও Player',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/it/it-lab-18-export.svg',
    'diagram' => false,
    'summary' => 'NVR/DVR থেকে নির্দিষ্ট সময়ের footage USB pendrive-এ export করা – সময় বেছে backup, format (native/.dav/.264 vs MP4/AVI), সাথের player, এবং থানায়/মালিককে দেওয়ার জন্য ঠিকভাবে clip বানানো।',
    'lab'     => <<<'LAB'
@overview
কোনো ঘটনা ঘটলে নির্দিষ্ট সময়ের footage **pendrive-এ** বের করে মালিক/থানাকে দিতে হয় – খুব সাধারণ ও জরুরি CCTV কাজ।

@scenario
গতকাল দুপুর ১টা–১টা৩০-এর gate camera-র footage pendrive-এ export করে একটা computer-এ চালিয়ে দেখবেন।

@objectives
- সময় বেছে footage খোঁজা
- USB-তে export
- Format ও player
- একাধিক camera/clip
- সততা (edit না করা)

@requirements
- NVR/DVR (recording সহ)
- একটা খালি USB pendrive (FAT32/exFAT)
- একটা computer

@topology
NVR playback → সময় বাছাই → clip → USB export → PC-তে player দিয়ে দেখা। (উপরের ছবি)

@table
ধাপ | কাজ
Find | playback → channel → date/time
Export | clip mark → USB → backup
Format | native (.dav/.264) + player, বা MP4
Verify | PC-তে চালিয়ে দেখা

@step Footage খোঁজা
#config
NVR Menu → **Playback** → channel (gate) → তারিখ (গতকাল) → timeline-এ ১টা–১টা৩০ → চালিয়ে ঘটনা নিশ্চিত করুন।
#explain
Timeline-এর রঙে record ধরন বোঝায় (continuous/motion/alarm)। সঠিক camera ও সময় নিশ্চিত করে তবেই export – না হলে ভুল clip যায়।
#expected
দরকারি অংশ শনাক্ত।

@step USB-তে export
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-18-export.svg" alt="NVR backup export footage to USB pendrive time range" loading="lazy"><figcaption>Playback → start/end time mark → Backup → USB।</figcaption></figure>
1. খালি USB NVR-এর USB port-এ লাগান।
2. Playback-এ **start time** ও **end time** mark (scissors/clip), বা Menu → **Backup/Export** → channel, date, time range।
3. USB device বাছুন → **Backup** → শেষ হওয়া পর্যন্ত অপেক্ষা।
#explain
USB FAT32-এ 4GB-এর বড় ফাইল যায় না – লম্বা footage হলে exFAT বা কয়েক ভাগে। Export চলাকালে USB খুলবেন না।
#expected
Footage USB-তে।

@step Format ও player
#config
- অনেক NVR native format (**.dav/.264/.h264**) দেয় + সাথে নির্মাতার **player** (USB-তে copy হয়)।
- বিকল্প থাকলে **MP4** বেছে নিন – যেকোনো PC-তে চলে।
- PC-তে USB লাগিয়ে player/VLC দিয়ে চালান।
#explain
Native format সাধারণ player-এ চলে না – তাই সাথের player দিন বা MP4-এ export করুন। থানায় দিলে MP4 সুবিধাজনক।
#expected
PC-তে clip চলে।

@step সততা ও হস্তান্তর
#config
- **Original timestamp** সহ export; edit/crop করে বিভ্রান্ত করবেন না।
- একাধিক camera লাগলে প্রতিটির আলাদা clip।
- একটা log: কী সময়, কোন camera, কে নিয়েছে।
#explain
Footage প্রমাণ হতে পারে – timestamp ও মূল রূপ অটুট রাখুন। পরিবর্তন করলে বিশ্বাসযোগ্যতা নষ্ট।
#expected
পরিষ্কার, নির্ভরযোগ্য clip হস্তান্তর।

@verify
- USB-তে ফাইল আছে ও আকার যুক্তিসঙ্গত।
- PC-তে player/VLC-তে চলে।
- Timestamp ও সঠিক ঘটনা দেখা যায়।

@trouble
Problem | Fix
USB detect নেই | FAT32/exFAT, অন্য port, ছোট USB
Export আটকে/fail | USB জায়গা, 4GB সীমা, re-plug
Clip চলে না | native format → সাথের player/VLC, MP4
সময় মেলে না | NVR time ঠিক করুন (Lab 16)

@summary
NVR/DVR থেকে সময় বেছে footage USB-তে export, format ও player এবং সততার সাথে clip হস্তান্তর শিখলাম – ঘটনা-পরবর্তী সবচেয়ে সাধারণ CCTV অনুরোধ।

@outcomes
- নির্দিষ্ট সময়ের footage বের করতে পারবেন
- USB-তে ঠিক format-এ export করবেন
- নির্ভরযোগ্যভাবে clip হস্তান্তর করবেন

@practice
1. দুই camera-র একই সময়ের clip আলাদা export করুন।
2. Native clip সাথের player দিয়ে চালিয়ে দেখুন।
3. পরের lab: Antivirus ও malware removal।

@seo
description: IT Support Lab 18 বাংলায়: CCTV footage USB pendrive-এ export, সময় বেছে backup, .dav/MP4 format ও player – ঘটনার video বের করা।
keywords: cctv footage export bangla, nvr backup usb, dvr video pendrive, dav mp4 player, cctv clip, IT support lab
LAB,
];
