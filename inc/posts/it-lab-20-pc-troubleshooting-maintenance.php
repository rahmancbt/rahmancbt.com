<?php
return [
    'title'   => 'IT Support Lab 20: PC Troubleshooting ও Maintenance – Slow PC, No Boot, Cleanup ও Health',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/it/it-lab-20-taskmgr.svg',
    'diagram' => false,
    'summary' => 'অফিস PC সমস্যার ধাপে ধাপে সমাধান – ধীর PC (Task Manager, startup, disk), boot না হওয়া, blue screen, no display; এবং maintenance (disk cleanup, update, temp, SSD, hardware পরিষ্কার) – একটা সম্পূর্ণ IT support checklist।',
    'lab'     => <<<'LAB'
@overview
এটি IT Support series-এর শেষ lab – একটা **troubleshooting ও maintenance** checklist যা আগের সব lab-কে একসুতোয় বাঁধে।

@scenario
একটা অফিস PC খুব ধীর ও মাঝে মাঝে চালু হয় না। ধাপে ধাপে নির্ণয় করে ঠিক করবেন এবং নিয়মিত maintenance শেখাবেন।

@objectives
- Troubleshooting পদ্ধতি
- ধীর PC (Task Manager, startup, disk/RAM)
- Boot/no display সমস্যা
- Blue screen
- Maintenance (cleanup, update, temp, SSD)
- Hardware পরিষ্কার

@requirements
- Windows PC
- মৌলিক tools (screwdriver, blower)

@topology
লক্ষণ → নির্ণয় (software/hardware) → সমাধান → maintenance → নথি। (উপরের ছবি)

@table
সমস্যা | প্রথম দেখা
ধীর | Task Manager (CPU/RAM/disk), startup
No boot | power, cable, RAM, boot order
No display | monitor cable, RAM, GPU
Blue screen | driver, RAM, update

@step Troubleshooting পদ্ধতি
#config
1. **লক্ষণ** জানুন (কখন, কী করলে)।
2. সহজ ও বিনামূল্যের জিনিস আগে (cable, restart, update)।
3. **একবারে একটা** বদল, তারপর পরীক্ষা।
4. Software না hardware – আলাদা করুন।
5. **নথি** করুন কী করলেন।
#explain
গোছানো পদ্ধতি সময় বাঁচায়। restart অনেক সমস্যা মেটায়; একসাথে অনেক বদল করলে আসল কারণ বোঝা যায় না।
#expected
একটা পরিষ্কার পদ্ধতি।

@step ধীর PC
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-20-taskmgr.svg" alt="Task Manager performance CPU memory disk usage" loading="lazy"><figcaption>Task Manager → Processes/Performance: কী resource খাচ্ছে।</figcaption></figure>
- **Task Manager** (Ctrl+Shift+Esc) → Processes: CPU/Memory/**Disk** বেশি খাওয়া process।
- Startup tab → অপ্রয়োজনীয় **disable**।
- Disk প্রায় ভর্তি? → cleanup; HDD হলে **SSD** বড় উন্নতি।
- RAM কম (100%)? → বাড়ান।
- Malware? → Lab 19।
#explain
ধীরতার সবচেয়ে বড় কারণ: পুরনো HDD, কম RAM, বেশি startup program, malware। Disk 100% প্রায়ই HDD-তে; SSD নাটকীয় পার্থক্য আনে।
#expected
কারণ শনাক্ত ও গতি বৃদ্ধি।

@step Boot/display ও blue screen
#config
**No boot/display**:
- Power, monitor cable (HDMI), power button আলো।
- RAM খুলে পুনরায় বসান (reseat), এক stick-এ চেষ্টা।
- Boot order (USB আগে থাকলে), BIOS reset।
**Blue screen (BSOD)**:
- error code নোট করুন।
- সম্প্রতি কী বদল (driver/update)? → undo/rollback।
- `sfc /scannow`, memory diagnostic, driver update।
#explain
No display প্রায়ই RAM/cable/monitor; reseat অনেক সময় ঠিক করে। BSOD সাধারণত driver/RAM; error code দিয়ে কারণ খোঁজা যায়।
#expected
Boot/display ঠিক, BSOD কমে।

@step Maintenance checklist
#config
[[term title="দরকারি কমান্ড"]]
C:\> sfc /scannow
C:\> DISM /Online /Cleanup-Image /RestoreHealth
C:\> cleanmgr
C:\> chkdsk C: /f
[[/term]]
- **Disk Cleanup**/Storage Sense → temp, Recycle Bin।
- Windows ও driver **update**।
- Startup পাতলা, অপ্রয়োজনীয় software uninstall।
- Antivirus scan (Lab 19), backup (Lab 14)।
- **Hardware**: blower দিয়ে ধুলো, fan, thermal (গরম হলে)।
#explain
নিয়মিত maintenance সমস্যা আগেই ঠেকায়। ধুলো তাপ বাড়িয়ে PC ধীর/বন্ধ করে – বছরে অন্তত একবার ভেতর পরিষ্কার।
#expected
PC দ্রুত, ঠান্ডা ও স্থিতিশীল।

@verify
- Task Manager-এ resource স্বাভাবিক।
- PC ঠিকমতো boot ও display করে।
- Cleanup-এ জায়গা ফিরেছে, update সম্পন্ন।

@trouble
Problem | Fix
এখনও ধীর | SSD/RAM upgrade, Windows reset
Random বন্ধ | তাপ (ধুলো/fan), PSU, RAM
Update fail | DISM/SFC, জায়গা, Update troubleshooter
Boot loop | Startup Repair, last known good, reinstall

@summary
ধাপে ধাপে PC troubleshooting (ধীর, boot, display, BSOD) ও নিয়মিত maintenance (cleanup, update, SSD, hardware পরিষ্কার) শিখলাম – IT Support series-এর সম্পূর্ণ সমাপ্তি।

@outcomes
- গোছানো পদ্ধতিতে PC সমস্যা সমাধান করবেন
- ধীর/boot/display সমস্যা ঠিক করবেন
- নিয়মিত maintenance দিয়ে PC ভালো রাখবেন

@practice
1. একটা PC-র startup পাতলা করে boot time মাপুন (আগে/পরে)।
2. sfc /scannow ও Disk Cleanup চালান।
3. পুরো IT Support series revise করে নিজের একটা service checklist বানান।

@seo
description: IT Support Lab 20 বাংলায়: PC troubleshooting (ধীর, no boot, BSOD), Task Manager, sfc/DISM, disk cleanup, SSD ও hardware maintenance – সম্পূর্ণ checklist।
keywords: pc troubleshooting bangla, slow pc fix, task manager, sfc scannow, pc maintenance, no boot, IT support lab
LAB,
];
