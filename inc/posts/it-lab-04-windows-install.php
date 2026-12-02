<?php
return [
    'title'   => 'IT Support Lab 4: Windows 10/11 Clean Install – Partition, Install ও First Setup',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '50 min lab',
    'image'   => '/images/blog/it/it-lab-04-win-partition.svg',
    'diagram' => false,
    'summary' => 'Bootable USB থেকে Windows install: ভাষা/edition, partition (সঠিক drive বাছা, data drive বাঁচানো), install, এবং প্রথম setup (region, account – local বা Microsoft, privacy) – step-by-step।',
    'lab'     => <<<'LAB'
@overview
একটা clean Windows install IT support-এর সবচেয়ে প্রচলিত কাজ। সবচেয়ে ঝুঁকিপূর্ণ ধাপ: **সঠিক drive বাছা** (ভুল হলে data মুছে যায়)।

> warn: Install করলে ঐ drive-এর সব data মুছে যায়। আগে অবশ্যই backup (Lab 14)।

@scenario
Lab 3-এর Windows USB দিয়ে একটা PC-তে clean Windows 11 install করবেন, data drive (D:) বাঁচিয়ে।

@objectives
- USB থেকে boot ও installer
- Edition ও key
- Partition ও সঠিক drive
- Install
- First setup (OOBE)
- Local vs Microsoft account

@requirements
- Lab 2 (boot order), Lab 3 (USB)
- Windows license (বা পরে activate)

@topology
USB → Windows Setup → SSD-তে install → first setup। (উপরের ছবি)

@table
ধাপ | সিদ্ধান্ত
Edition | Home/Pro (Pro-তে BitLocker, RDP, domain)
Install location | SSD (Drive 0)
Account | Local (office) / Microsoft (sync)
Data drive | **format করবেন না**

@step Boot ও শুরু
#config
USB লাগিয়ে Lab 2-এর boot order/menu দিয়ে USB থেকে boot → Language/time/keyboard → **Install now** → key (বা "I don't have a key") → edition → "I accept" → **Custom: Install Windows only**।
#explain
"Upgrade" পুরনো file রাখে; clean install-এর জন্য **Custom**।
#expected
Partition screen।

@step Partition – সঠিক drive
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-04-win-partition.svg" alt="Windows Setup install location showing SSD and data drive" loading="lazy"><figcaption>SSD (Drive 0)-এ install; data drive (Drive 1) হাত দেবেন না।</figcaption></figure>
1. **Drive 0 (SSD)**-এর পুরনো partition (OS, EFI, Recovery) **Delete** → একটা Unallocated space।
2. **New** → Windows নিজে EFI/MSR/Recovery partition বানায় → **Next**।
#explain
Data drive (Drive 1, যেখানে file আছে) **কখনো delete/format নয়**। Drive নম্বর ও size দেখে নিশ্চিত হোন।
#expected
SSD-তে install শুরু।

@step Install ও first setup
#config
File copy হবে, কয়েকবার restart (এই সময় USB খুলে ফেলুন)। তারপর OOBE:
<figure class="lab-fig"><img src="/images/blog/it/it-lab-04-win-oobe.svg" alt="Windows first setup with region, account type and user name" loading="lazy"><figcaption>First setup: region, keyboard, account (local/Microsoft), privacy।</figcaption></figure>
Region → keyboard → network → **account**: shared office PC-তে **local account** (সহজ), ব্যক্তিগত হলে Microsoft account (sync, BitLocker key)। Privacy setting কমিয়ে দিন।
#explain
Windows 11 Home-এ local account লুকানো (internet বন্ধ করে বা OOBE\BYPASSNRO trick)। Pro-তে সরাসরি।
#expected
Desktop আসে।

@verify
- Windows boot হয়, desktop আসে।
- Data drive (D:) file-সহ অক্ষত।
- `winver`-এ সঠিক version।

@trouble
Problem | Fix
"Windows can't install on this drive" | GPT/MBR mismatch | Shift+F10 → diskpart → convert, বা BIOS mode
Data drive মুছে গেছে | ভুল drive format | backup থেকে (Lab 14), পরের বার সতর্ক
Install-এর পরে USB-তে ফিরে যায় | USB খোলা হয়নি বা boot order | USB খুলুন, SSD first
Activation নেই | key নেই | Settings → Activation

@summary
USB থেকে boot করে edition বেছে, সঠিক SSD-তে partition করে Windows install করলাম (data drive বাঁচিয়ে), এবং first setup-এ account ও privacy ঠিক করলাম।

@outcomes
- Clean Windows install করতে পারবেন
- Partition নিরাপদে পরিচালনা করতে পারবেন
- Local ও Microsoft account-এর পার্থক্য বুঝবেন

@practice
1. একটা VM-এ Windows install করে অনুশীলন করুন (ঝুঁকিহীন)।
2. Pro install করে local account সরাসরি দিন।
3. পরের lab: driver, update ও software।

@seo
description: IT Support Lab 4 বাংলায়: Windows 10/11 clean install, partition, সঠিক drive বাছা, install ও first setup account – step-by-step।
keywords: windows install bangla, clean install windows 11, partition, local account, windows setup, IT support lab
LAB,
];
