<?php
return [
    'title'   => 'IT Support Lab 6: Dual Boot Windows + Ubuntu – Partition, Install ও GRUB Boot Menu',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/it/it-lab-06-dual-boot.svg',
    'diagram' => false,
    'summary' => 'একই PC-তে Windows ও Ubuntu: Windows partition shrink করে জায়গা বানানো, Ubuntu "Install alongside", GRUB boot menu, এবং সঠিক ক্রম (আগে Windows, পরে Ubuntu) ও সমস্যা সমাধান।',
    'lab'     => <<<'LAB'
@overview
**Dual boot**-এ একই computer-এ দুটো OS থাকে; boot-এর সময় **GRUB** menu থেকে Windows বা Ubuntu বাছা যায়। Developer, student ও যারা দুটোই দরকার তাদের জন্য।

> warn: Partition পরিবর্তনের আগে **backup** (Lab 14)। নিয়ম: **আগে Windows, পরে Ubuntu**।

@scenario
Lab 4-এ Windows-যুক্ত PC-তে Ubuntu যোগ করে dual boot বানাবেন।

@objectives
- Partition ও free space
- Windows shrink
- Ubuntu "Install alongside"
- GRUB boot menu
- Fast Startup বন্ধ
- সমস্যা সমাধান

@requirements
- Windows-যুক্ত PC (Lab 4)
- Ubuntu bootable USB (Lab 3)
- Backup

@topology
এক SSD: Windows + Ubuntu + swap; boot-এ GRUB। (উপরের ছবি)

@table
ধাপ | মান
Windows | ~140 GB (C:)
Ubuntu | ~90 GB
Swap | ~RAM সমান
Boot | GRUB menu

@step প্রস্তুতি: Fast Startup ও shrink
#config
1. Windows-এ **Fast Startup বন্ধ**: Control Panel → Power Options → "Choose what the power buttons do" → uncheck Fast startup।
2. **Disk Management** (diskmgmt.msc) → C: drive → **Shrink Volume** → ~90 GB free করুন।
3. BIOS-এ Secure Boot (Ubuntu signed, সাধারণত চলে) ও Fast Boot (off)।
#explain
Fast Startup চালু থাকলে Windows partition "locked" থাকে, Ubuntu থেকে নিরাপদে access করা যায় না এবং dual boot-এ সমস্যা হয়।
#expected
Unallocated ~90 GB।

@step Ubuntu "Install alongside"
#config
Ubuntu USB থেকে boot → Try/Install → Installation type:
<figure class="lab-fig"><img src="/images/blog/it/it-lab-07-ubuntu-install.svg" alt="Ubuntu installation type with install alongside option" loading="lazy"><figcaption>"Install Ubuntu alongside Windows Boot Manager" বাছুন (dual boot)।</figcaption></figure>
"**Install Ubuntu alongside Windows Boot Manager**" → slider দিয়ে Ubuntu-র জায়গা → Install। (Advanced চাইলে "Something else" দিয়ে manual: /, /home, swap।)
#explain
"Alongside" Ubuntu নিজে free space-এ partition বানায় ও GRUB-এ Windows যোগ করে – সবচেয়ে সহজ ও নিরাপদ।
#expected
Ubuntu install, Windows অক্ষত।

@step GRUB boot menu
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-06-grub.svg" alt="GRUB boot menu with Ubuntu and Windows Boot Manager" loading="lazy"><figcaption>GRUB: Ubuntu বা Windows Boot Manager বাছুন।</figcaption></figure>
Restart করলে GRUB menu: Ubuntu (default), Windows Boot Manager। ↑↓ দিয়ে বাছুন।
#explain
GRUB-এর default/timeout বদলাতে Ubuntu-তে `/etc/default/grub` edit করে `sudo update-grub`।
#expected
দুটো OS-ই boot হয়।

@verify
- GRUB-এ দুটো OS।
- Windows ও Ubuntu দুটোই চালু হয়।
- Windows-এর data অক্ষত।

@trouble
Problem | Fix
GRUB আসে না, সরাসরি Windows | BIOS boot order-এ ubuntu/GRUB আগে; boot-repair
Windows partition locked | Fast Startup off, Windows ঠিকভাবে shutdown
Time ভুল (dual boot) | Ubuntu-তে `timedatectl set-local-rtc 1`
Ubuntu install পরে Windows নেই | Windows আগে install করা উচিত ছিল; GRUB-এ os-prober, update-grub

@summary
Fast Startup বন্ধ করে Windows shrink করলাম, Ubuntu "Install alongside" দিয়ে dual boot বানালাম এবং GRUB menu থেকে দুটো OS চালানো শিখলাম।

@outcomes
- Dual boot setup করতে পারবেন
- Partition নিরাপদে shrink করতে পারবেন
- GRUB বুঝবেন ও সমস্যা সমাধান করবেন

@practice
1. GRUB-এর default OS ও timeout বদলান।
2. "Something else" দিয়ে manual partition করুন।
3. পরের lab: Ubuntu-only install ও basics।

@seo
description: IT Support Lab 6 বাংলায়: dual boot Windows Ubuntu, partition shrink, install alongside, GRUB boot menu, Fast Startup ও troubleshooting – step-by-step।
keywords: dual boot bangla, windows ubuntu dual boot, GRUB, partition shrink, install alongside, IT support lab
LAB,
];
