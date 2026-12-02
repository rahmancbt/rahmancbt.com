<?php
return [
    'title'   => 'IT Support Lab 1: Basic Computer – যন্ত্রাংশ চেনা, সংযোগ, প্রথমবার চালু ও POST',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/it/it-lab-01-basic-computer.svg',
    'diagram' => false,
    'summary' => 'একটা desktop computer-এর অংশগুলো চেনা (CPU case, monitor, keyboard, mouse, cable), সঠিকভাবে সংযোগ, প্রথমবার power on, POST screen পড়া এবং সাধারণ "চালু হয় না" সমস্যার প্রাথমিক সমাধান – IT support-এর একদম শুরু।',
    'lab'     => <<<'LAB'
@overview
IT support-এর কাজ শুরু হয় computer-এর অংশ চেনা ও সংযোগ দিয়ে। এই lab-এ একটা নতুন/পুরনো desktop বসানো, প্রথমবার চালু করা ও screen-এ কী আসে তা বোঝা শিখব।

> note: এই course-এর ছবিগুলো screen ও যন্ত্রের আঁকা illustration (আসল photo/screenshot নয়), লাল নম্বর = কোন ক্রমে কাজ। চাইলে নিজের তোলা photo দিয়ে একই নামে বদলে দিতে পারবেন।

@scenario
একটা office-এ নতুন desktop এসেছে: CPU case, monitor, keyboard, mouse, power cable। আপনাকে এটা জুড়ে চালু করতে হবে এবং নিশ্চিত হতে হবে যে hardware ঠিকঠাক।

@objectives
- Computer-এর প্রধান অংশ চেনা
- Cable ও port মেলানো
- নিরাপদে সংযোগ ও power on
- POST screen পড়া
- "চালু হয় না" সমস্যার প্রাথমিক check

@requirements
- একটা desktop (CPU case, monitor, keyboard, mouse)
- Power cable, video cable (HDMI/VGA/DisplayPort), (ঐচ্ছিক) LAN cable
- Multiplug/UPS

@topology
Monitor ← video cable → CPU case; keyboard/mouse (USB) → case; LAN → router। (উপরের ছবি)

@table
অংশ | কাজ
CPU case (tower) | motherboard, CPU, RAM, SSD/HDD, PSU
Monitor | output দেখা
Keyboard/mouse | input (USB)
PSU ও power cable | বিদ্যুৎ
Video cable | HDMI/DisplayPort/VGA

@step অংশ চেনা ও cable মেলানো
#config
- **CPU case**: পেছনে power socket, video port, USB port, LAN port।
- **Monitor**: power + একটা video port (HDMI/VGA/DisplayPort)।
- Video cable দুই প্রান্তের connector মিলিয়ে নিন (HDMI সবচেয়ে সাধারণ)।
#explain
Video cable **motherboard-এর port**-এ লাগান যদি আলাদা graphics card থাকে; graphics card থাকলে তার port-এ (নিচের দিকে)। ভুল port-এ "No signal" আসে।
#expected
কোন cable কোথায় যাবে জানা।

@step সংযোগ
#config
1. Monitor-এর video cable → case-এর video port।
2. Keyboard ও mouse → USB port।
3. (ঐচ্ছিক) LAN cable → case-এর LAN port → router।
4. Monitor ও case-এর power cable → multiplug/UPS (এখনো switch বন্ধ)।
#explain
সব সংযোগ দেওয়ার পরে power দিন (hot-plug ছাড়া)। UPS থাকলে বিদ্যুৎ গেলেও ঠিকভাবে বন্ধ করা যায়।
#expected
সব cable লাগানো, power এখনো বন্ধ।

@step প্রথমবার চালু ও POST
#config
Multiplug → monitor → case-এর power button চাপুন।
<figure class="lab-fig"><img src="/images/blog/it/it-lab-01-b-first-boot.svg" alt="POST screen showing CPU, memory and detected drives" loading="lazy"><figcaption>POST: CPU, RAM ও drive চেনা যাচ্ছে; DEL = BIOS, F12 = boot menu।</figcaption></figure>
#explain
**POST** (Power-On Self-Test) hardware পরীক্ষা করে: CPU, RAM-এর পরিমাণ, drive। এখানে OS না থাকলে "No bootable device" আসবে (স্বাভাবিক, Lab 4-এ Windows দেব)।
#expected
POST-এ RAM ও drive দেখা যায়।

@step "চালু হয় না" প্রাথমিক check
#config
লক্ষণ | প্রথম check
কিছুই হয় না | power cable, multiplug switch, PSU switch (I/O), socket
Fan চলে কিন্তু screen নেই | monitor power, video cable ঠিক port-এ, monitor input (HDMI/VGA) select
Beep code | RAM খুলে পরিষ্কার করে আবার বসান (reseat)
USB কাজ করে না | অন্য USB port
#explain
৮০ % "computer নষ্ট" আসলে loose cable বা ভুল monitor input। আগে সহজগুলো দেখুন।
#expected
সাধারণ সমস্যার প্রাথমিক সমাধান জানা।

@verify
- POST-এ সঠিক RAM ও drive।
- Keyboard-এর Num Lock light জ্বলে।
- Monitor-এ ছবি আসে।

@trouble
Problem | Fix
No signal | video cable ঠিক port, monitor input select
No bootable device | স্বাভাবিক (OS নেই), Lab 4
Beep বাজে | RAM reseat, চিপ পরিষ্কার
হঠাৎ বন্ধ | PSU/তাপ, fan চলছে কিনা

@summary
Computer-এর অংশ চিনে সঠিকভাবে সংযোগ দিয়ে প্রথমবার চালু করলাম, POST পড়লাম এবং "চালু হয় না" সমস্যার প্রাথমিক check শিখলাম।

@outcomes
- Computer-এর অংশ ও port চিনবেন
- নিরাপদে সংযোগ ও power on করতে পারবেন
- POST পড়তে পারবেন
- সাধারণ hardware সমস্যা নির্ণয় করতে পারবেন

@practice
1. একটা পুরনো PC খুলে RAM ও SSD চিনুন (static সাবধানে)।
2. Monitor-এর input menu থেকে HDMI/VGA switch করুন।
3. পরের lab: BIOS/UEFI setup ও boot order।

@seo
description: IT Support Lab 1 বাংলায়: basic computer parts, cable connection, প্রথমবার power on, POST screen পড়া ও "চালু হয় না" troubleshooting – IT support শুরু।
keywords: basic computer bangla, computer parts, POST screen, computer setup, IT support lab, computer hardware
LAB,
];
