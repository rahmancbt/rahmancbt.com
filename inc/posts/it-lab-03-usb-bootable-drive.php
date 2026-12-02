<?php
return [
    'title'   => 'IT Support Lab 3: Bootable USB তৈরি – Rufus ও Ventoy দিয়ে Windows/Linux Installer',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '35 min lab',
    'image'   => '/images/blog/it/it-lab-03-rufus.svg',
    'diagram' => false,
    'summary' => 'ISO নামানো, Rufus দিয়ে bootable Windows USB (GPT/UEFI বনাম MBR/BIOS), Ventoy দিয়ে একাধিক ISO রাখা, এবং যাচাই – OS install করতে যা প্রথম লাগে।',
    'lab'     => <<<'LAB'
@overview
OS install করতে একটা **bootable USB** লাগে – ISO file-কে এমনভাবে USB-তে লেখা যাতে computer সেখান থেকে boot করে installer চালু করে। দুটো সহজ tool: **Rufus** (এক ISO) ও **Ventoy** (অনেক ISO copy করে রাখা)।

@scenario
আপনাকে কয়েকটা PC-তে Windows 11 ও Ubuntu install করতে হবে। একটা 32 GB pendrive দিয়ে bootable USB বানাবেন।

@objectives
- ISO নামানো
- Rufus দিয়ে Windows USB
- GPT/UEFI বনাম MBR/BIOS
- Ventoy দিয়ে multi-ISO
- যাচাই

@requirements
- 8 GB+ (Windows 11-এ 16 GB+) pendrive
- Windows 10/11 ISO (microsoft.com) বা Ubuntu ISO (ubuntu.com)
- Rufus (rufus.ie), Ventoy (ventoy.net)

@topology
PC → Rufus/Ventoy → USB (bootable)। (উপরের ছবি)

@table
Tool | কখন
Rufus | এক ISO, সবচেয়ে নির্ভরযোগ্য
Ventoy | একাধিক ISO, শুধু copy করলেই চলে
GPT + UEFI | আধুনিক PC
MBR + BIOS | পুরনো PC

@step ISO নামানো
#config
- Windows: microsoft.com/software-download → Media Creation Tool বা সরাসরি ISO।
- Ubuntu: ubuntu.com/download → Desktop ISO।
#explain
সবসময় **official source** থেকে ISO নিন; অন্য জায়গার ISO-তে malware থাকতে পারে।
#expected
ISO file প্রস্তুত।

@step Rufus দিয়ে Windows USB
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-03-rufus.svg" alt="Rufus making a bootable Windows USB with device, ISO, GPT and UEFI" loading="lazy"><figcaption>Rufus: Device (USB), Boot selection (ISO), Partition GPT, Target UEFI → START।</figcaption></figure>
1. Device: আপনার pendrive (**সতর্ক: সব মুছে যাবে**)।
2. Boot selection: ISO।
3. Partition scheme: **GPT**, Target: **UEFI** (আধুনিক PC); পুরনো PC-তে MBR + BIOS।
4. File system NTFS → **START**।
#explain
Rufus USB-র সব data মুছে ISO লেখে – আগে দরকারি file সরান। Secure Boot-এ সমস্যা হলে Lab 2-তে Disabled।
#expected
Bootable Windows USB।

@step Ventoy দিয়ে multi-ISO (বিকল্প)
#config
1. Ventoy download → USB-তে Ventoy install (একবার, USB মুছে যাবে)।
2. এরপর যত ISO (Windows, Ubuntu, rescue) চান **শুধু copy-paste** করুন Ventoy drive-এ।
3. Boot করলে Ventoy একটা menu দেখায়, ISO বাছুন।
#explain
Ventoy-তে বারবার flash করতে হয় না; নতুন OS = শুধু নতুন ISO copy। একটা USB-তে অনেক installer।
#expected
Ventoy USB-তে একাধিক ISO।

@verify
- USB-তে boot করলে installer আসে (Lab 2-এর boot order দিয়ে)।
- Rufus-এ "READY" সবুজ।

@trouble
Problem | Fix
USB boot হয় না | GPT/UEFI বা MBR/BIOS মিল, Secure Boot off, USB 2.0 port
"ISO too big" | বড় USB, NTFS
Windows 11 requirement | Rufus-এ TPM/Secure Boot bypass option
Ventoy ISO দেখায় না | ISO সরাসরি root-এ copy

@summary
Official ISO নামিয়ে Rufus দিয়ে bootable Windows USB (GPT/UEFI) ও Ventoy দিয়ে multi-ISO USB বানালাম – OS install-এর প্রথম ধাপ।

@outcomes
- Bootable USB বানাতে পারবেন
- GPT/UEFI ও MBR/BIOS বুঝবেন
- Ventoy দিয়ে একাধিক installer রাখতে পারবেন

@practice
1. একটা USB-তে Windows ও Ubuntu দুটো ISO Ventoy দিয়ে রাখুন।
2. পুরনো একটা PC-র জন্য MBR+BIOS USB বানান।
3. পরের lab: Windows install।

@seo
description: IT Support Lab 3 বাংলায়: bootable USB তৈরি, Rufus Windows USB, GPT UEFI vs MBR BIOS, Ventoy multi-ISO ও যাচাই – OS install প্রস্তুতি।
keywords: bootable USB bangla, rufus, ventoy, windows usb install, GPT UEFI MBR, IT support lab
LAB,
];
