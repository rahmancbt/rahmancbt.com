<?php
return [
    'title'   => 'CCNA Lab 24: IOS Device Management – IOS Backup/Upgrade, Config Backup/Restore ও Password Recovery',
    'cat'     => 'ccna',
    'date'    => '2026-12-12',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-ios-device-management.svg',
    'summary' => 'Router/switch রক্ষণাবেক্ষণ: IOS image ও configuration TFTP-তে backup, নতুন IOS flash-এ copy ও boot system, startup/running config ব্যবস্থাপনা, এবং config register দিয়ে password recovery – দৈনন্দিন ও জরুরি কাজ।',
    'lab'     => <<<'LAB'
@overview
Device fail/upgrade/password-ভুলে যাওয়া বাস্তব ঘটনা। IOS ও config backup, upgrade এবং recovery জানা admin-এর মৌলিক দায়িত্ব।

@scenario
R1-এর config ও IOS TFTP server-এ backup নেবেন, নতুন IOS দিয়ে boot করবেন এবং ভুলে যাওয়া enable password recover করবেন।

@objectives
- Config backup/restore (TFTP)
- IOS image backup ও upgrade
- boot system ও config register
- Password recovery
- Verification

@requirements
- Router R1, TFTP server (10.0.0.100), console access

@topology
R1 ⇄ TFTP server (10.0.0.100); console cable password recovery-র জন্য।

@table
Task | Command
Config backup | copy running-config tftp
IOS backup | copy flash: tftp
IOS upgrade | copy tftp flash: + boot system
Password recovery | config register 0x2142

@step Config backup ও restore
#purpose
Config হারালে দ্রুত ফেরানো।
#config
[[term title="R1 - config backup"]]
R1# copy running-config tftp:
Address or name of remote host []? 10.0.0.100
Destination filename [r1-confg]? R1-backup.cfg
!!  [OK]
! restore:
R1# copy tftp: running-config
! নিয়মিত: copy running-config startup-config  (বা write memory)
[[/term]]
#explain
`copy run tftp` config server-এ রাখে; restore উল্টো। `copy run start` reboot-এ টিকে থাকার জন্য বাধ্যতামূলক।
#expected
Config server-এ ও ফেরত আসে।

@step IOS image backup
#purpose
Upgrade-এর আগে/দুর্ঘটনার জন্য পুরনো IOS রাখা।
#config
[[term title="R1 - ios backup"]]
R1# show flash:
R1# copy flash: tftp:
Source filename []? c2900-universalk9-mz.SPA.157-3.M.bin
Address or name of remote host []? 10.0.0.100
!!!!!!  [OK - 85000000 bytes]
[[/term]]
#explain
`show flash:` image নাম/জায়গা দেখায়। Upgrade fail করলে এই backup দিয়ে ফেরা যায়।
#expected
IOS image server-এ।

@step IOS upgrade ও boot system
#purpose
নতুন IOS install ও boot order ঠিক করা।
#config
[[term title="R1 - upgrade"]]
R1# copy tftp: flash:
Source filename []? c2900-universalk9-mz.SPA.159-3.M.bin
Destination filename? [same]
!!!!!  [OK]
R1(config)# boot system flash:c2900-universalk9-mz.SPA.159-3.M.bin
R1# copy run start
R1# reload
R1# show version | include image|Version
[[/term]]
#explain
নতুন image copy করে `boot system` দিয়ে কোন image দিয়ে boot হবে বলে দিন; না দিলে flash-এর প্রথম valid image। Reboot-এর পরে `show version` যাচাই।
#expected
নতুন IOS-এ boot।

@step Password recovery
#purpose
enable/console password ভুলে গেলে access ফেরানো।
#config
[[term title="R1 - password recovery"]]
! Reload → boot-এ Ctrl+Break → rommon
rommon 1 > confreg 0x2142      ! startup-config উপেক্ষা
rommon 2 > reset
! boot-এর পরে (config ছাড়া):
Router> enable
Router# copy startup-config running-config
R1(config)# enable secret NewPass1
R1(config)# config-register 0x2102   ! স্বাভাবিক boot
R1# copy run start
[[/term]]
#explain
- `0x2142` startup-config বাইপাস করে (তাই পুরনো password লাগে না)।
- তারপর startup-config load করে password বদলে `0x2102`-এ ফেরান – নইলে পরের reboot-এও config উপেক্ষা হবে।
#expected
নতুন password-এ access, config অটুট।

@verify
[[term title="verify"]]
R1# show version | include register
Configuration register is 0x2102
R1# show flash: | include bin
R1# show boot
[[/term]]
**Lab সফল যদি:** config/IOS backup আছে, নতুন IOS-এ boot এবং password recovery-র পরে config register 0x2102।

@trouble
Problem | Possible Cause | Solution
copy tftp fail | network/ACL/room | ping TFTP, flash জায়গা
নতুন IOS boot হয় না | boot system ভুল | নাম মিলান, register 0x2102
Recovery-র পরে config নেই | startup copy করেননি | `copy start run` আগে
Reboot-এ আবার config নেই | register 0x2142 রয়ে গেছে | `config-register 0x2102`

@summary
TFTP-তে config ও IOS backup, IOS upgrade ও boot system, এবং config register দিয়ে password recovery শিখলাম – device রক্ষণাবেক্ষণ ও জরুরি পুনরুদ্ধার।

@outcomes
- Config ও IOS backup/restore করতে পারবেন
- IOS upgrade করতে পারবেন
- Password recovery করতে পারবেন

@practice
- R1-এর config একটা descriptive নামে backup নিন।
- `show boot`/`boot system` দিয়ে boot order যাচাই করুন।
- একটা lab router-এ password recovery অনুশীলন করুন।

@seo
description: CCNA Lab 24 বাংলায়: IOS image ও config backup/restore (TFTP), IOS upgrade, boot system ও config register দিয়ে password recovery – Cisco device management।
keywords: ios backup bangla, copy tftp flash, ios upgrade, boot system, config register 0x2142, password recovery cisco
LAB,
];
