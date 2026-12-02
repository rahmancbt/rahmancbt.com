<?php
return [
    'title'   => 'IT Support Lab 11: Printer ও Scanner Troubleshooting – Stuck Queue, Offline, Scan Setup',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/it/it-lab-11-print-queue.svg',
    'diagram' => false,
    'summary' => 'Printer-এর সাধারণ সমস্যা ঠিক করা – stuck print queue (spooler), printer offline, driver, paper jam; এবং scanner setup/scan (Windows Scan, scan to PDF, scan to folder/email)।',
    'lab'     => <<<'LAB'
@overview
Printer কাজ না করা – অফিসের #১ সমস্যা। এই lab-এ queue, spooler, offline, driver ঠিক করা এবং scanner দিয়ে scan ও PDF বানানো শিখবেন।

@scenario
একটা অফিসে print আটকে আছে, আরেকটা printer "offline", আর একটা multifunction printer দিয়ে কাগজ scan করে PDF বানাতে হবে।

@objectives
- Stuck queue ও print spooler
- Printer offline সমাধান
- Driver পুনঃস্থাপন
- Paper jam
- Scanner setup ও scan to PDF/folder

@requirements
- Windows PC, একটা printer/scanner (MFP)

@topology
Print → spool → printer। আটকালে spooler ও queue পরিষ্কার। Scan: কাগজ → scanner → PDF/image। (উপরের ছবি)

@table
সমস্যা | সমাধান
Queue আটকে | spooler restart, queue clear
Offline | "Use Printer Offline" বন্ধ, cable/network
খারাপ print | driver reinstall
Scan | Windows Scan / নির্মাতার app

@step Stuck queue ও spooler
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-11-print-queue.svg" alt="print queue stuck documents and spooler service restart" loading="lazy"><figcaption>Queue আটকে – spooler restart করে পরিষ্কার।</figcaption></figure>
Printer queue খুলে document বাতিল করুন। না গেলে, admin Command Prompt:
[[term title="Reset spooler"]]
C:\> net stop spooler
C:\> del /Q /F %systemroot%\System32\spool\PRINTERS\*
C:\> net start spooler
[[/term]]
#explain
Spooler print job সামলায়। আটকানো job spooler বন্ধ করে ঐ folder খালি করে মুছে আবার চালু করলে queue পরিষ্কার হয়।
#expected
Queue খালি, নতুন print যায়।

@step Printer offline
#config
1. Printer ও cable/Wi-Fi, power দেখুন।
2. Settings → printer → **"Use Printer Offline"** টিক তুলে দিন।
3. Network printer: IP ping করুন; printer restart।
4. Default printer ঠিক আছে কিনা।
#explain
"Offline" প্রায়ই network hiccup-এর পরে আটকে থাকে; cable/Wi-Fi ঠিক হলে uncheck করলেই চলে।
#expected
Printer "Ready"।

@step Driver reinstall ও jam
#config
খারাপ/garbled print: Settings → printer → Remove → নির্মাতার নতুন driver install।
Paper jam: printer বন্ধ → আটকানো কাগজ টেনে বের করুন (ছেঁড়া টুকরো নয়) → tray/roller দেখুন → চালু।
#explain
পুরনো/ভুল driver garbled output দেয়; সঠিক model+OS driver লাগান। Jam-এ কাগজ টানুন print-direction-এ, উল্টো নয়।
#expected
পরিষ্কার print, jam মুক্ত।

@step Scanner setup ও scan
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-10-add-printer.svg" alt="windows scan app scanning to PDF" loading="lazy"><figcaption>Windows Scan / নির্মাতার app দিয়ে scan to PDF।</figcaption></figure>
1. MFP USB/network-এ, driver ইনস্টল।
2. **Windows Scan** app (Store) বা নির্মাতার app খুলুন।
3. Source (Flatbed/Feeder), color, resolution (300 dpi), **file type PDF**।
4. Preview → Scan → folder-এ save।
5. একাধিক পাতা: feeder + "multiple pages to one PDF"।
#explain
300 dpi নথির জন্য যথেষ্ট। Scan to folder/email MFP panel থেকেও (network share/SMTP) করা যায় – বড় অফিসে কাজে লাগে।
#expected
কাগজ scan হয়ে PDF তৈরি।

@verify
- Stuck print মুছে নতুন print যায়।
- Offline printer "Ready" হয়।
- Scan করা PDF খোলে ও পড়া যায়।

@trouble
Problem | Fix
Spooler আবার আটকে | পুরনো driver সরান, একটা job বড় কিনা
Scan app নেই | Windows Scan install, নির্মাতার software
Scan ফাঁকা/কালো | lid বন্ধ, source ঠিক, glass পরিষ্কার
Feeder টানে না | roller পরিষ্কার, কাগজ সোজা

@summary
Print spooler reset, offline ও driver সমস্যা এবং scanner setup/scan to PDF শিখলাম – printer-scanner সংক্রান্ত বেশিরভাগ support কল এতেই সমাধান।

@outcomes
- Stuck/offline printer ঠিক করতে পারবেন
- Driver পুনঃস্থাপন করবেন
- Scan করে PDF বানাতে পারবেন

@practice
1. ইচ্ছে করে একটা print আটকে spooler reset করুন।
2. একটা multi-page document feeder দিয়ে এক PDF-এ scan করুন।
3. পরের lab: Outlook email setup।

@seo
description: IT Support Lab 11 বাংলায়: print spooler reset, printer offline ঠিক, driver reinstall, paper jam ও scanner setup/scan to PDF – printer troubleshooting।
keywords: print spooler reset bangla, printer offline fix, scan to pdf, scanner setup, printer troubleshooting, IT support lab
LAB,
];
