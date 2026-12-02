<?php
return [
    'title'   => 'IT Support Lab 14: Backup ও Data Recovery – File History, Image Backup ও Deleted File Recovery',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/it/it-lab-14-backup.svg',
    'diagram' => false,
    'summary' => 'Data হারানো ঠেকাতে backup – File History, system image, cloud (OneDrive/Google Drive), 3-2-1 নিয়ম; এবং মুছে যাওয়া/হারানো ফাইল উদ্ধার (Recycle Bin, Recuva, Previous Versions) – অফিস data নিরাপত্তা।',
    'lab'     => <<<'LAB'
@overview
Data হারালে অফিস থেমে যায়। প্রতিরোধ = **backup**; দুর্ঘটনা হলে = **recovery**। IT support-এ দুটোই জানা জরুরি।

@scenario
অফিসের একটা PC-তে নিয়মিত backup চালু করবেন (File History + cloud), একটা system image রাখবেন এবং ভুলে মুছে ফেলা একটা জরুরি ফাইল উদ্ধার করবেন।

@objectives
- 3-2-1 backup নিয়ম
- File History
- System image
- Cloud (OneDrive/Drive)
- Deleted file recovery (Recuva, Previous Versions)

@requirements
- Windows PC
- একটা external drive
- (ঐচ্ছিক) Recuva

@topology
Data → File History (external) + Cloud + system image। হারালে → Recycle Bin/Previous Versions/Recuva। (উপরের ছবি)

@table
স্তর | টুল
File backup | File History / cloud
Full system | System image
Off-site | Cloud / external off-site
Recovery | Recycle Bin, Previous Versions, Recuva

@step 3-2-1 ও File History
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-14-backup.svg" alt="file history backup to external drive and cloud 3-2-1" loading="lazy"><figcaption>3-2-1: ৩ কপি, ২ media, ১ off-site।</figcaption></figure>
**3-2-1**: ডেটার ৩টি কপি, ২ ধরনের media, ১টি off-site।
External drive লাগান → Settings → (Control Panel) **File History** → drive বাছুন → On → folder ও কত ঘন ঘন সেট।
#explain
File History নিয়মিত আপনার Documents/Desktop/Pictures external drive-এ রাখে এবং পুরনো version-ও রাখে (ভুল edit undo করা যায়)।
#expected
File History চালু, backup হচ্ছে।

@step System image ও cloud
#config
System image: Control Panel → Backup and Restore (Windows 7) → **Create a system image** → external drive।
Cloud: **OneDrive**/Google Drive sync — Documents/Desktop folder cloud-এ।
#explain
System image পুরো OS+software-এর ছবি – crash হলে দ্রুত ফেরানো যায়। Cloud off-site কপি (আগুন/চুরি/ransomware থেকেও বাঁচায়)।
#expected
Image + cloud কপি।

@step Deleted file recovery
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-14-recuva.svg" alt="recuva recovering deleted files scan results" loading="lazy"><figcaption>Recuva দিয়ে মুছে যাওয়া ফাইল scan ও recover।</figcaption></figure>
1. **Recycle Bin** দেখুন → Restore।
2. Folder → right-click → **Restore previous versions** (File History/restore point থেকে)।
3. একদম মুছে গেলে **Recuva**: drive scan → deep scan → ফাইল বাছুন → **অন্য drive-এ** recover।
#explain
মুছে যাওয়া ফাইল disk-এ রয়ে যায় যতক্ষণ না overwrite হয় – তাই সাথে সাথে থামুন, কম লিখুন। Recover **অন্য** drive-এ করুন (একই drive-এ করলে overwrite হতে পারে)।
#expected
হারানো ফাইল ফিরে আসে।

@step Verify ও routine
#config
- Backup থেকে একটা ফাইল **restore করে পরীক্ষা** করুন (test না করলে backup বিশ্বাস নেই)।
- Schedule: দৈনিক File History, সাপ্তাহিক image, continuous cloud।
#explain
"Untested backup = no backup"। মাঝে মাঝে restore করে দেখুন। Ransomware-এর জন্য অন্তত একটা off-line/off-site কপি।
#expected
Restore কাজ করে।

@verify
- File History backup আছে ও restore হয়।
- Cloud-এ ফাইল sync।
- Recuva/Previous Versions দিয়ে মুছে যাওয়া ফাইল ফেরে।

@trouble
Problem | Fix
File History off | drive যুক্ত?, জায়গা আছে?
Image fail | disk জায়গা, target drive
Recuva পায় না | overwrite হয়ে গেছে, deep scan
Cloud sync থামে | login, জায়গা, internet

@summary
3-2-1 নিয়ম, File History, system image, cloud backup এবং Recycle Bin/Previous Versions/Recuva দিয়ে recovery শিখলাম – অফিস data নিরাপত্তার সম্পূর্ণ চক্র।

@outcomes
- নিয়মিত backup সেট করতে পারবেন
- System image ও cloud কপি রাখবেন
- মুছে যাওয়া ফাইল উদ্ধার করবেন

@practice
1. File History চালু করে একটা ফাইল পুরনো version থেকে restore করুন।
2. একটা test ফাইল মুছে Recuva দিয়ে অন্য drive-এ ফেরান।
3. পরের lab: CCTV camera setup।

@seo
description: IT Support Lab 14 বাংলায়: backup (File History, system image, cloud), 3-2-1 নিয়ম ও deleted file recovery (Recuva, Previous Versions) – data নিরাপত্তা।
keywords: backup windows bangla, file history, system image, recuva recover, 3-2-1 backup, data recovery, IT support lab
LAB,
];
