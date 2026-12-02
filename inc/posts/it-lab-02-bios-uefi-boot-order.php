<?php
return [
    'title'   => 'IT Support Lab 2: BIOS/UEFI Setup – Boot Order, Secure Boot, SATA Mode ও Save',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '35 min lab',
    'image'   => '/images/blog/it/it-lab-02-boot-order.svg',
    'diagram' => false,
    'summary' => 'BIOS/UEFI-তে ঢোকা, boot order বদলানো (USB first দিয়ে install, পরে SSD first), Secure Boot ও Fast Boot, SATA mode (AHCI), time/date, এবং F10 দিয়ে save – OS install ও troubleshooting-এর জন্য অপরিহার্য।',
    'lab'     => <<<'LAB'
@overview
**BIOS/UEFI** হলো motherboard-এর firmware যা OS চালুর আগে hardware ঠিক করে। IT support-এ সবচেয়ে বেশি লাগে **boot order** বদলানো (USB থেকে install করতে) এবং কিছু setting (Secure Boot, SATA mode)।

@scenario
Lab 3-এ বানানো Windows USB থেকে install করতে হলে computer-কে আগে USB থেকে boot করাতে হবে, install শেষে আবার SSD থেকে।

@objectives
- BIOS/UEFI-তে ঢোকা
- Boot order বদলানো
- Boot menu (one-time)
- Secure Boot ও Fast Boot
- SATA mode (AHCI)
- Time/date ও save

@requirements
- একটা computer
- (Lab 3-এর) bootable USB

@topology
Power on → DEL/F2 → BIOS → Boot tab। (উপরের ছবি)

@table
Setting | মান | কেন
Boot Option #1 | USB (install-এর সময়) / SSD (পরে) | কোথা থেকে boot
Secure Boot | Disabled (কিছু USB-র জন্য) | boot-এর নিরাপত্তা
Fast Boot | Disabled (USB দেখতে) | দ্রুত boot
SATA Mode | AHCI | SSD/HDD mode

@step BIOS/UEFI-তে ঢোকা
#config
Power on-এর সাথে সাথে বারবার **DEL** বা **F2** (brand অনুযায়ী F1/F10/Esc) চাপুন। POST screen-এ লেখা থাকে ("Press DEL to enter SETUP")।
#explain
Laptop-এ প্রায়ই F2 বা একটা বিশেষ button। Windows থেকেও: Settings → Recovery → Advanced startup → UEFI Firmware Settings।
#expected
BIOS/UEFI screen।

@step Boot order বদলানো
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-02-boot-order.svg" alt="UEFI BIOS boot order with USB first" loading="lazy"><figcaption>Boot: USB Flash Drive #1 (install), পরে SSD #1।</figcaption></figure>
**Boot** tab → Boot Option #1-এ USB বাছুন → F10 save।
#explain
**One-time boot menu** (F12/F11/Esc) আরও সহজ: BIOS-এ permanent না বদলে ঐবারের জন্য USB বাছা যায়।
#expected
USB প্রথমে।

@step Secure Boot, SATA ও time
#config
- **Secure Boot**: কিছু Linux/পুরনো USB না boot হলে Disabled করুন (Windows 11-এ পরে চালু করা ভালো)।
- **SATA Mode**: AHCI (NVMe/SSD-র জন্য; পুরনো IDE নয়)।
- **Fast Boot**: Disabled রাখলে USB সহজে দেখা যায়।
- **Date/Time** ঠিক করুন।
#explain
SATA mode OS install-এর পরে বদলালে Windows boot না-ও করতে পারে; আগে ঠিক করুন।
#expected
Setting ঠিক।

@step Save ও exit
#config
**F10** → Save & Exit → Yes। Computer restart হবে।
#explain
Save না করলে পরিবর্তন থাকবে না। Install শেষে আবার BIOS-এ গিয়ে SSD-কে #1 করুন (নাহলে USB খুলে ফেললেই হয়)।
#expected
Setting সংরক্ষিত।

@verify
- Boot order-এ আপনার পছন্দ।
- Time/date সঠিক।
- USB লাগালে সেখান থেকে boot হয়।

@trouble
Problem | Fix
BIOS-এ ঢুকতে পারি না | সঠিক key, Fast Boot off, Windows Advanced startup
USB boot হয় না | Secure Boot off, USB 2.0 port, সঠিক Rufus mode (Lab 3)
Windows boot হারায় | SATA mode বদলানো | আগের mode-এ ফিরুন
BIOS reset করতে চাই | Load Defaults, বা CMOS battery

@summary
BIOS/UEFI-তে ঢুকে boot order, Secure Boot, SATA mode ও time ঠিক করে F10 দিয়ে save করলাম – OS install ও boot troubleshooting-এর ভিত্তি।

@outcomes
- BIOS/UEFI-তে ঢুকতে ও navigate করতে পারবেন
- Boot order ও boot menu ব্যবহার করতে পারবেন
- গুরুত্বপূর্ণ setting বুঝবেন

@practice
1. One-time boot menu (F12) দিয়ে USB থেকে boot করুন।
2. Load Optimized Defaults দিয়ে BIOS reset করুন।
3. পরের lab: bootable USB তৈরি।

@seo
description: IT Support Lab 2 বাংলায়: BIOS UEFI setup, boot order, boot menu, Secure Boot, SATA mode AHCI ও save – OS install-এর প্রস্তুতি।
keywords: BIOS UEFI bangla, boot order, boot menu, secure boot, SATA AHCI, computer BIOS setup, IT support
LAB,
];
