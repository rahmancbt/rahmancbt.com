<?php
return [
    'title'   => 'MTCNA Lab 3: RouterOS Upgrade, RouterBOARD Firmware, Backup/Export, Restore ও Netinstall',
    'cat'     => 'mtcna',
    'date'    => '2026-11-03',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcna-lab-03-upgrade-backup-netinstall.svg',
    'summary' => 'Router-এর রক্ষণাবেক্ষণ: version ও resource দেখা, package upgrade, RouterBOARD firmware upgrade, binary backup ও export script, PC-তে কপি, restore, Netinstall দিয়ে router পুনর্গঠন এবং license level বোঝা।',
    'lab'     => <<<'LAB'
@overview
একটা router configure করা যতটা গুরুত্বপূর্ণ, সেটাকে **আপডেট রাখা** আর **নষ্ট হলে দ্রুত ফিরিয়ে আনা** ততটাই। MTCNA-র এই অংশে শিখব RouterOS কীভাবে upgrade হয়, firmware আলাদা কেন, backup আর export-এর পার্থক্য কী, এবং router সম্পূর্ণ "brick" হলে Netinstall দিয়ে কীভাবে বাঁচাবেন।

@scenario
Office-GW চলছে RouterOS 7.15.3-এ। নতুন stable 7.16 এসেছে, যাতে security fix আছে। IT admin upgrade করার আগে backup নেবেন, upgrade করবেন, firmware মিলাবেন এবং একটা পরীক্ষামূলক router-এ Netinstall চর্চা করবেন।

@objectives
- `/system resource` ও `/system routerboard` পড়া
- Update channel বুঝে package upgrade
- RouterBOARD firmware upgrade
- Binary backup ও `/export` script-এর পার্থক্য
- Backup PC-তে নেওয়া ও restore
- Netinstall দিয়ে RouterOS নতুন করে install
- License level (0–6) ও CHR license

@requirements
- Lab 2-এর internet-যুক্ত Office-GW
- Winbox ও Windows PC
- Netinstall-এর জন্য: mikrotik.com/download থেকে Netinstall ও router-এর architecture-এর (arm/mipsbe/arm64…) `.npk` package
- একটা অতিরিক্ত পরীক্ষামূলক router (Netinstall step-এর জন্য)

@topology
Admin laptop ether2-এ, router ether1 দিয়ে internet থেকে update নামাবে। Netinstall-এর সময় laptop সরাসরি router-এর ether1 (boot port)-এ যুক্ত হবে।

@table
Item | Before | After | Where
RouterOS | 7.15.3 | 7.16 | System → Packages
Firmware | 7.15.3 | 7.16 | System → RouterBOARD
Backup file | – | office-gw-2026-12-01.backup | Files (তারপর PC)
Export script | – | office-gw-2026-12-01.rsc | Files (তারপর PC)
Netinstall PC IP | – | 192.168.88.50/24 | laptop Ethernet

@step Version ও resource দেখা
#purpose
Upgrade-এর আগে জানতে হবে কোন version, কোন architecture, কতটা জায়গা ফাঁকা।
#config
[[term title="Office-GW - resources"]]
[rahman@Office-GW] > /system resource print
                   uptime: 3d4h22m10s
                  version: 7.15.3 (stable)
              free-memory: 196.2MiB
             total-memory: 256.0MiB
                      cpu: ARM
                cpu-count: 4
                 cpu-load: 3%
           free-hdd-space: 2.1MiB
         total-hdd-space: 16.0MiB
        architecture-name: arm
               board-name: hAP ac^2
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-03-a-resources.svg" alt="Winbox System Resources window" loading="lazy"><figcaption>Winbox: <strong>System → Resources</strong>: Version, Free HDD Space, Board Name।</figcaption></figure>
#explain
- **architecture-name** → Netinstall-এ কোন package লাগবে (arm, arm64, mipsbe, mmips, tile, x86)।
- **free-hdd-space** কম হলে (16 MB flash-এ) upgrade-এর আগে পুরনো file মুছুন।
#expected
Version ও board জানা গেল।

@step Upgrade-এর আগে backup ও export
#purpose
Upgrade-এ সমস্যা হলে ফিরে যাওয়ার পথ রাখা। দুই ধরনের backup আছে, দুটোই নিন।
#config
[[term title="Office-GW - backup and export"]]
[rahman@Office-GW] > /system backup save name=office-gw-2026-12-01 password="Bkp#2026"
Saving system configuration
Configuration backup saved
[rahman@Office-GW] > /export show-sensitive file=office-gw-2026-12-01
[rahman@Office-GW] > /file print
Columns: NAME, TYPE, SIZE
# NAME                              TYPE    SIZE
0 office-gw-2026-12-01.backup       backup  31.4KiB
1 office-gw-2026-12-01.rsc          script  6.2KiB
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-03-d-backup.svg" alt="Winbox Files, Backup button and dialog" loading="lazy"><figcaption>Winbox: <strong>Files → Backup</strong> → Name, Password → Backup। তারপর file দুটো mouse দিয়ে টেনে Windows desktop-এ ফেলুন।</figcaption></figure>
#explain
Type | কী থাকে | কোথায় restore করা যায়
`.backup` (binary) | সব কিছু, user password ও MAC address সহ | শুধু একই model/একই router-এ
`.rsc` (export) | পড়া যায় এমন command script | যেকোনো router-এ (প্রয়োজনমতো edit করে)
- `show-sensitive` ছাড়া export-এ password ও key থাকে না।
- Backup file router-এর flash-এ থাকলে router নষ্ট হলে সেটাও যায়, তাই PC/cloud-এ রাখুন।
> warn: `.backup` অন্য router-এ restore করলে MAC address-ও কপি হয়, network-এ conflict হতে পারে।
#expected
দুটো file PC-তে কপি হয়েছে।

@step RouterOS package upgrade
#purpose
নতুন version-এ bug ও security fix থাকে। Update channel ঠিক করে কোন ধরনের release পাবেন।
#config
[[term title="Office-GW - upgrade"]]
[rahman@Office-GW] > /system package update set channel=stable
[rahman@Office-GW] > /system package update check-for-updates
            channel: stable
  installed-version: 7.15.3
     latest-version: 7.16
             status: New version is available
[rahman@Office-GW] > /system package update install
             status: Downloaded, rebooting...
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-03-b-packages.svg" alt="Winbox System Packages, Check For Updates dialog" loading="lazy"><figcaption>Winbox: <strong>System → Packages → Check For Updates</strong> → Channel <em>stable</em> → <strong>Download&amp;Install</strong>।</figcaption></figure>
#explain
Channel | ব্যবহার
long-term | সবচেয়ে স্থির, ISP ও critical router
stable | সাধারণ office (প্রস্তাবিত)
testing | নতুন feature চেষ্টা, production নয়
development | শুধু lab
- Internet না থাকলে: mikrotik.com থেকে `.npk` নামিয়ে **Files**-এ টেনে দিন, তারপর reboot।
#expected
Reboot-এর পরে `/system resource print`-এ 7.16।

@step RouterBOARD firmware upgrade
#purpose
RouterOS (software) আর RouterBOOT (firmware/bootloader) আলাদা। RouterOS upgrade হলেও firmware নিজে থেকে বদলায় না, যদি না auto-upgrade চালু থাকে।
#config
[[term title="Office-GW - firmware"]]
[rahman@Office-GW] > /system routerboard print
       routerboard: yes
             model: RBD52G-5HacD2HnD
  current-firmware: 7.15.3
  upgrade-firmware: 7.16
[rahman@Office-GW] > /system routerboard upgrade
Do you really want to upgrade firmware? [y/n]
y
[rahman@Office-GW] > /system reboot
[rahman@Office-GW] > /system routerboard settings set auto-upgrade=yes
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-03-c-routerboard.svg" alt="Winbox System RouterBOARD, current and upgrade firmware" loading="lazy"><figcaption>Winbox: <strong>System → RouterBOARD → Upgrade</strong>, তারপর <strong>System → Reboot</strong>।</figcaption></figure>
#explain
- `auto-upgrade=yes` → ভবিষ্যতে RouterOS upgrade-এর পরের reboot-এ firmware-ও আপডেট হবে (তবু দ্বিতীয় reboot লাগে)।
- CHR (virtual) router-এ RouterBOARD menu নেই।
#expected
Current Firmware = Upgrade Firmware = 7.16।

@step Restore: backup load ও script import
#purpose
ভুল config বা নতুন router-এ পুরনো setting ফেরত আনা।
#config
একই router-এ binary backup:
[[term title="Office-GW - restore backup"]]
[rahman@Office-GW] > /system backup load name=office-gw-2026-12-01.backup password="Bkp#2026"
Restore and reboot? [y/N]:
y
[[/term]]
নতুন/অন্য router-এ export script (প্রথমে no-defaults reset, তারপর file আপলোড):
[[term title="New-Router - import script"]]
[admin@MikroTik] > /system reset-configuration no-defaults=yes skip-backup=yes run-after-reset=office-gw-2026-12-01.rsc
[admin@MikroTik] > /import file-name=office-gw-2026-12-01.rsc verbose=yes
[[/term]]
#explain
- `run-after-reset=` → reset-এর পর খালি router-এ script চালায়, সবচেয়ে পরিষ্কার পদ্ধতি।
- `verbose=yes` → কোন লাইনে error হলো দেখায়। অন্য model-এ interface নাম (wlan1/wifi1) আলাদা হলে script edit করুন।
#expected
Router আগের config-এ ফিরে আসে।

@step Netinstall দিয়ে RouterOS নতুন করে install
#purpose
Router boot না হলে, password হারালে বা package নষ্ট হলে Netinstall হলো শেষ ভরসা। এটা network boot (BOOTP/TFTP) দিয়ে নতুন RouterOS লেখে।
#config
1. Laptop-এর Ethernet-এ static IP **192.168.88.50/24** দিন, Windows firewall সাময়িক বন্ধ করুন।
2. **Netinstall** (Administrator হিসেবে) চালান → **Net booting** → *Boot Server enabled* ✓, Client IP **192.168.88.60**।
3. Router বন্ধ করুন, laptop-কে router-এর **ether1** (boot port)-এ cable দিন।
4. Router-এর **reset button চেপে ধরে** power দিন, ~১৫–২০ সেকেন্ড পর্যন্ত ধরে রাখুন যতক্ষণ না Netinstall list-এ router দেখা যায়।
5. List-এ router select → **Browse** দিয়ে `routeros-7.16-arm.npk` (ও `wifi-qcom-ac-7.16-arm.npk`) বাছুন।
6. *Keep old configuration* লাগলে ✓ (password হারালে ✗), তারপর **Install**।
7. "Installation finished" এলে router reboot হবে; Winbox-এ MAC দিয়ে ঢুকুন।
#explain
Netinstall field | মানে
Client IP | install-এর সময় router যে অস্থায়ী IP পাবে
Keep old configuration | config রেখে শুধু software নতুন
Apply default config | factory default config বসাবে
Configure script | install-এর পরে একটা .rsc চালাবে (অনেক router একসাথে prepare করতে)
- Linux-এ `netinstall-cli` আছে: `netinstall-cli -r -a 192.168.88.60 routeros-7.16-arm.npk`।
> tip: License key Netinstall-এ হারায় না, এটা hardware-এর সাথে বাঁধা।
#expected
Router নতুন RouterOS নিয়ে boot হয়।

@step License level বোঝা
#purpose
প্রতিটা RouterBOARD একটা license level নিয়ে আসে যা কিছু feature-এর সংখ্যা সীমিত করে।
#config
[[term title="Office-GW - license"]]
[rahman@Office-GW] > /system license print
  software-id: 7ABC-DE12
        level: 4
     features:
[[/term]]
#explain
Level | Wireless AP | Tunnels | PPPoE | Hotspot users | সাধারণ ব্যবহার
0 (demo) | না | 1 | 1 | 1 | 24 ঘণ্টা trial (x86)
1 (free) | না | 1 | 1 | 1 | lab
3 | শুধু station | 200 | 200 | 1 | CPE
4 | হ্যাঁ | 200 | 200 | 200 | office router (hAP)
5 | হ্যাঁ | unlimited | 500 | 500 | ছোট ISP
6 | হ্যাঁ | unlimited | unlimited | unlimited | বড় ISP
- **CHR** (cloud/virtual) আলাদা license: free (1 Mbps), p1 (1 Gbps), p10, unlimited।
#expected
নিজের router-এর level জানা।

@verify
[[term title="Office-GW - after upgrade"]]
[rahman@Office-GW] > /system package print
Columns: NAME, VERSION
# NAME          VERSION
0 routeros      7.16
1 wifi-qcom-ac  7.16
[rahman@Office-GW] > /system routerboard print
  current-firmware: 7.16
  upgrade-firmware: 7.16
[rahman@Office-GW] > /log print where message~"upgrade"
[[/term]]
- PC-র backup folder-এ `.backup` ও `.rsc` দুটোই আছে।
- পরীক্ষামূলক router Netinstall-এর পরে চালু হয়েছে।

@trouble
Problem | Cause | Fix
"not enough space" | 16 MB flash ভরা | পুরনো file, log, graph মুছুন; `/system package disable` অপ্রয়োজনীয় package
Upgrade-এর পরে WiFi নেই | wifi package upgrade হয়নি বা মুছে গেছে | একই version-এর wifi-qcom-ac .npk আপলোড করে reboot
Netinstall router দেখায় না | ভুল port, firewall, বা reset button কম সময় | ether1 ব্যবহার, Windows firewall off, button ২০ সেকেন্ড
Backup load error "wrong password" | encrypted backup | সঠিক password, না থাকলে .rsc ব্যবহার
Import-এ "expected end of command" | অন্য version/model-এর syntax | `verbose=yes` দিয়ে লাইন খুঁজে edit

@summary
Resource ও version পড়লাম, backup ও export নিয়ে PC-তে রাখলাম, stable channel থেকে RouterOS upgrade, firmware upgrade, তারপর restore, Netinstall ও license level শিখলাম। নিয়ম: **প্রতিটা বড় পরিবর্তনের আগে backup + export, এবং সেগুলো router-এর বাইরে রাখুন।**

@outcomes
- RouterOS ও RouterBOOT firmware আলাদাভাবে upgrade করতে পারবেন
- Backup ও export-এর পার্থক্য বুঝে সঠিকটা ব্যবহার করবেন
- Netinstall দিয়ে যেকোনো router উদ্ধার করতে পারবেন
- License level দেখে router বাছাই করতে পারবেন

@practice
1. Scheduler দিয়ে প্রতি রাত ২টায় `/export file=auto-export` চালান এবং email-এ পাঠান (Lab 13-এ email)।
2. `long-term` channel-এ downgrade করে দেখুন (`/system package update set channel=long-term` তারপর *Download* + `/system package downgrade`)।
3. একটা `.rsc` থেকে identity ও IP বদলে দ্বিতীয় router configure করুন।

@seo
description: MTCNA Lab 3 বাংলায়: MikroTik RouterOS upgrade, RouterBOARD firmware, backup vs export, restore, Netinstall step-by-step এবং license level – Winbox ও CLI।
keywords: MikroTik upgrade, RouterOS update channel, RouterBOARD firmware upgrade, MikroTik backup export, MikroTik Netinstall bangla, MikroTik license level, MTCNA lab
LAB,
];
