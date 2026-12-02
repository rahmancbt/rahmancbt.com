<?php
return [
    'title'   => 'IT Support Lab 16: NVR/DVR Setup – Hard Disk, Recording Schedule, Motion ও Users',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/it/it-lab-16-nvr.svg',
    'diagram' => false,
    'summary' => 'NVR/DVR-এর প্রথম setup – HDD install ও format, date/time, network (IP), recording schedule (continuous/motion), motion detection, overwrite ও user/password – যাতে ২৪/৭ রেকর্ডিং ঠিকমতো চলে।',
    'lab'     => <<<'LAB'
@overview
Camera বসানোর পরে **NVR/DVR** সেট করতে হয় – না হলে রেকর্ডিং হয় না। এই lab-এ HDD, time, recording ও user।

@scenario
Lab 15-এর ৪ camera-র NVR-এ hard disk বসিয়ে format, সঠিক সময়, continuous+motion recording ও একটা নিরাপদ password দেবেন।

@objectives
- HDD install ও format
- Date/time ও network
- Recording schedule (continuous/motion)
- Motion detection
- Overwrite ও retention
- User/password

@requirements
- NVR/DVR (Lab 15)
- Surveillance HDD (WD Purple জাতীয়)
- Monitor, mouse

@topology
Camera → NVR → HDD-তে record; schedule ও motion ঠিক; user-password নিরাপদ। (উপরের ছবি)

@table
সেটিং | মান
HDD | surveillance-grade, format
Time | সঠিক, NTP
Record | continuous রাত, motion দিন (উদা.)
Overwrite | On (auto)
User | admin শক্ত password

@step HDD install ও format
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-16-nvr.svg" alt="NVR setup menu HDD format recording schedule" loading="lazy"><figcaption>NVR → Storage → HDD → Format।</figcaption></figure>
বিদ্যুৎ বন্ধ করে NVR খুলে HDD SATA+power-এ লাগান। চালু করুন → Menu → **Storage/HDD** → নতুন HDD দেখাবে "uninitialized" → **Format**।
#explain
**Surveillance HDD** (WD Purple ইত্যাদি) ২৪/৭ লেখার জন্য বানানো – সাধারণ desktop HDD দ্রুত নষ্ট হয়। Format না করলে record হবে না।
#expected
HDD "Normal", capacity দেখায়।

@step Date/time ও network
#config
Menu → System → **Date/Time**: সঠিক সময়, timezone, (internet থাকলে) NTP।
Menu → Network: NVR-কে static IP বা DHCP reservation; remote view-এর জন্য লাগবে (পরের lab)।
#explain
সঠিক সময় জরুরি – ঘটনা footage খুঁজতে timestamp লাগে। ভুল সময়ে footage আদালতে/তদন্তে দুর্বল।
#expected
সময় ঠিক, network যুক্ত।

@step Recording schedule ও motion
#config
Menu → **Record/Schedule** → প্রতিটি channel:
- পুরো দিন continuous, বা
- দিনে **motion**, রাতে continuous (জায়গা বাঁচে)।
Menu → **Motion Detection** → channel → area আঁকুন, sensitivity, "trigger record"।
#explain
Continuous সব রাখে (বেশি জায়গা)। Motion শুধু নড়াচড়ায় record (জায়গা বাঁচে, কিন্তু কিছু মিস হতে পারে)। মিশ্র schedule ব্যবহারিক।
#expected
Schedule অনুযায়ী record হয়।

@step Overwrite ও user
#config
Menu → Storage → **Overwrite: On** (HDD ভরলে পুরনো মুছে নতুন)।
Menu → System → **User**: default admin password **বদলান** (শক্ত); দরকারে শুধু-দেখা user।
#explain
Overwrite On না হলে HDD ভরলে record বন্ধ। Default password (admin/12345) হ্যাকের বড় ঝুঁকি – অবশ্যই বদলান।
#expected
Auto overwrite, নিরাপদ login।

@verify
- HDD-তে record হচ্ছে (timeline ভরছে)।
- Playback-এ আজকের footage দেখা যায়।
- Motion event চিহ্নিত হয়।
- Default password বদলানো।

@trouble
Problem | Fix
No record | HDD format/Normal?, schedule, overwrite
HDD detect নেই | SATA/power, surveillance HDD
সময় পিছিয়ে | NTP, battery (RTC)
Motion সারাক্ষণ | sensitivity কমান, area ঠিক করুন

@summary
NVR/DVR-এ HDD format, সঠিক time/network, continuous+motion schedule, overwrite ও নিরাপদ user সেট করলাম – ২৪/৭ নির্ভরযোগ্য রেকর্ডিং।

@outcomes
- NVR/DVR প্রথম setup করতে পারবেন
- Recording ও motion schedule দেবেন
- নিরাপদ password ও overwrite সেট করবেন

@practice
1. দিনে motion, রাতে continuous schedule বানান।
2. Playback থেকে একটা নির্দিষ্ট সময়ের footage বের করুন।
3. পরের lab: CCTV mobile remote view।

@seo
description: IT Support Lab 16 বাংলায়: NVR/DVR setup, HDD format, date/time, recording schedule, motion detection, overwrite ও user password – CCTV রেকর্ডিং।
keywords: nvr setup bangla, dvr hard disk format, recording schedule, motion detection cctv, cctv password, IT support lab
LAB,
];
