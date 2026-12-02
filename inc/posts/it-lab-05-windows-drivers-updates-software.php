<?php
return [
    'title'   => 'IT Support Lab 5: Driver, Windows Update ও Essential Software – Install-এর পরের কাজ',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/it/it-lab-05-device-manager.svg',
    'diagram' => false,
    'summary' => 'Windows install-এর পরে Device Manager-এ missing driver খোঁজা ও install, Windows Update, essential software (browser, 7-Zip, PDF, VLC, antivirus, office) এবং winget/Ninite দিয়ে দ্রুত setup।',
    'lab'     => <<<'LAB'
@overview
Windows install শেষ মানেই PC ready নয়। **Driver** (hardware চালানোর software), **update** ও **essential software** না দিলে network, sound বা graphics কাজ নাও করতে পারে।

@scenario
Lab 4-এ install করা PC-তে Ethernet কাজ করছে না, sound নেই। Driver, update ও দরকারি software দিয়ে PC সম্পূর্ণ করবেন।

@objectives
- Device Manager-এ missing driver
- Driver install (maker site / Windows Update)
- Windows Update
- Essential software
- winget/Ninite দিয়ে bulk install

@requirements
- Lab 4-এর Windows PC
- Internet (driver আনতে; না থাকলে অন্য PC + USB)

@topology
Device Manager → driver; Windows Update; software install। (উপরের ছবি)

@table
দরকার | কী
Driver | chipset, LAN, Wi-Fi, graphics, audio
Update | security ও stability
Software | browser, 7-Zip, PDF reader, VLC, antivirus, office

@step Missing driver খোঁজা
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-05-device-manager.svg" alt="Device Manager showing missing drivers with yellow marks" loading="lazy"><figcaption>Device Manager: "Other devices"-এ হলুদ ! = driver নেই।</figcaption></figure>
Right-click Start → **Device Manager**। হলুদ "!" বা "Other devices" = driver নেই।
#explain
সবচেয়ে গুরুত্বপূর্ণ: **LAN/Wi-Fi driver** (নাহলে internet নেই, বাকি driver আনা যায় না) ও chipset driver।
#expected
কোন device-এর driver নেই তালিকা।

@step Driver install
#config
1. **Chipset + LAN driver** motherboard/laptop maker-এর support page থেকে (model নম্বর দিয়ে) নামিয়ে install।
2. LAN চালু হলে **Windows Update → Optional updates → Driver updates** বাকিগুলো দেয়।
3. Graphics: Intel/AMD/NVIDIA-র site থেকে সর্বশেষ।
#explain
Internet না থাকলে অন্য PC-তে LAN driver নামিয়ে USB-তে এনে install করুন (chicken-and-egg সমস্যা)। "Driver pack" software সুবিধাজনক কিন্তু bundled junk-এ সাবধান।
#expected
সব "!" চলে যায়।

@step Windows Update
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-05-windows-update.svg" alt="Windows Update settings with updates ready" loading="lazy"><figcaption>Settings → Windows Update → Download & install, restart।</figcaption></figure>
Settings → **Windows Update** → Check for updates → install → restart (কয়েকবার লাগতে পারে)।
#explain
Update security fix দেয়; প্রথম দিনেই করুন। Metered connection-এ (mobile data) update বন্ধ রাখা যায়।
#expected
"You're up to date"।

@step Essential software
#config
সাধারণ অফিস PC-র তালিকা: browser (Chrome/Firefox/Edge), **7-Zip**, PDF reader, **VLC**, antivirus (Lab 19), office suite, এবং প্রয়োজনে Zoom/Teams।
দ্রুত উপায় (**winget**):
[[term title="winget bulk install"]]
C:\> winget install 7zip.7zip VideoLAN.VLC Google.Chrome Adobe.Acrobat.Reader.64-bit
[[/term]]
বা **Ninite** (ninite.com) দিয়ে একটা installer-এ সব।
#explain
winget Windows-এ built-in; একসাথে অনেক software চুপচাপ install করে, time বাঁচে।
#expected
দরকারি software installed।

@verify
- Device Manager-এ কোনো "!" নেই।
- Windows up to date।
- Internet, sound, graphics কাজ করে।
- দরকারি software আছে।

@trouble
Problem | Fix
LAN driver নেই, internet নেই | অন্য PC + USB, বা USB Wi-Fi
Update আটকে | Update troubleshooter, `wuauserv` restart
Graphics driver crash | DDU দিয়ে পরিষ্কার করে নতুন
winget নেই | App Installer (Store) install

@summary
Device Manager-এ missing driver খুঁজে install করলাম, Windows update দিলাম এবং winget/Ninite দিয়ে essential software দিয়ে PC সম্পূর্ণ করলাম।

@outcomes
- Missing driver খুঁজে install করতে পারবেন
- Windows update পরিচালনা করতে পারবেন
- Software দ্রুত setup করতে পারবেন

@practice
1. winget দিয়ে ১০টা software-এর একটা install script বানান।
2. একটা laptop-এর সব driver maker site থেকে নামিয়ে install করুন।
3. পরের lab: dual boot Windows + Ubuntu।

@seo
description: IT Support Lab 5 বাংলায়: Windows driver install, Device Manager, Windows Update, essential software ও winget Ninite bulk install – install-পরবর্তী setup।
keywords: windows driver bangla, device manager, windows update, winget, ninite, essential software, IT support
LAB,
];
