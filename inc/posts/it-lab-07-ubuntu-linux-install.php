<?php
return [
    'title'   => 'IT Support Lab 7: Ubuntu Linux Install ও Basics – Desktop Setup, Update, Software ও Terminal',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/it/it-lab-07-ubuntu-install.svg',
    'diagram' => false,
    'summary' => 'Ubuntu desktop clean install (erase disk), প্রথম setup, update (apt), software (Software Center ও apt), কিছু মৌলিক terminal command এবং Windows vs Linux পার্থক্য – IT support-এ Linux desktop চালানো।',
    'lab'     => <<<'LAB'
@overview
অনেক অফিস, server ও developer **Linux** ব্যবহার করে। **Ubuntu** সবচেয়ে জনপ্রিয় desktop Linux – সহজ, free, নিরাপদ। IT support-এ Ubuntu install ও basic চালানো জানা দরকার।

@scenario
একটা PC-তে শুধু Ubuntu install করে (Windows ছাড়া) একটা অফিস workstation বানাবেন।

@objectives
- Ubuntu clean install
- First setup
- apt update/upgrade
- Software install (GUI ও terminal)
- মৌলিক terminal command
- Windows vs Linux পার্থক্য

@requirements
- Ubuntu bootable USB (Lab 3)
- একটা PC (data backup যদি data থাকে)

@topology
USB → Ubuntu installer → desktop → update/software। (উপরের ছবি)

@table
কাজ | Ubuntu
Install | GUI installer
Software | Software Center / apt
Update | apt বা Software Updater
Admin | sudo
File manager | Files (Nautilus)

@step Install
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-07-ubuntu-install.svg" alt="Ubuntu installer installation type erase disk" loading="lazy"><figcaption>"Erase disk and install Ubuntu" (Linux-only machine)।</figcaption></figure>
USB থেকে boot → Install Ubuntu → keyboard → "Normal installation" + "Download updates" + "third-party drivers" → **Erase disk and install Ubuntu** (পুরো PC Linux) → timezone → নাম, computer নাম, username, password → Install → restart, USB খুলুন।
#explain
Dual boot চাইলে "Install alongside" (Lab 6)। Username ও password মনে রাখুন – sudo-তে লাগবে।
#expected
Ubuntu desktop।

@step First setup ও update
#config
[[term title="Update everything"]]
$ sudo apt update
$ sudo apt upgrade -y
[[/term]]
GUI-তে: Software Updater নিজে জানায়। Settings-এ online account, timezone, night light।
#explain
`apt update` package তালিকা হালনাগাদ করে, `apt upgrade` আসল update install করে। `sudo` = admin (Windows-এর "Run as administrator")।
#expected
System up to date।

@step Software install
#config
GUI: **Software Center** → খুঁজে Install (Chrome, VLC, GIMP)।
Terminal:
[[term title="Install software"]]
$ sudo apt install -y vlc gimp libreoffice
$ sudo snap install chromium
[[/term]]
#explain
apt (Debian package) ও snap/flatpak (sandboxed) – দুই ধরনের package। বেশিরভাগ software apt-এ পাওয়া যায়।
#expected
দরকারি software।

@step মৌলিক terminal command
#config
[[term title="Basics"]]
$ pwd                 # কোথায় আছি
$ ls -la              # file তালিকা
$ cd /home/office     # folder-এ যাওয়া
$ cp file1 file2      # copy
$ mv old new          # move/rename
$ sudo apt install x  # install
$ df -h               # disk জায়গা
$ ip a                # network
[[/term]]
#explain
Terminal Linux-এর শক্তি; অনেক কাজ GUI-র চেয়ে দ্রুত। `man <command>` দিয়ে help।
#expected
মৌলিক command জানা।

@step Windows vs Linux
#config
বিষয় | Windows | Ubuntu
Admin | Administrator | sudo
Software | .exe / Store | apt / Software Center
Drive | C:, D: | /, /home (একটা tree)
Path | `\` | `/`
Antivirus | দরকার | কম দরকার (তবু সতর্কতা)
#explain
Linux-এ সব একটা "/" tree-তে; drive letter নেই। File permission (user/group/other) নিরাপত্তার মূল।
#expected
দুই OS-এর পার্থক্য বোঝা।

@verify
- Ubuntu boot ও desktop কাজ করে।
- `apt` দিয়ে software install হয়।
- Internet, sound কাজ করে।

@trouble
Problem | Fix
Wi-Fi নেই | third-party driver, `sudo apt install` firmware
sudo password ভুল | typing-এ password দেখা যায় না (স্বাভাবিক)
Software Center খালি | `sudo apt update`, snap store
Dual boot time ভুল | Lab 6-এর timedatectl

@summary
Ubuntu clean install করে update, software (GUI ও apt) ও মৌলিক terminal command শিখলাম এবং Windows-এর সাথে পার্থক্য বুঝলাম।

@outcomes
- Ubuntu install ও setup করতে পারবেন
- apt দিয়ে update ও software install করবেন
- মৌলিক terminal চালাতে পারবেন

@practice
1. Terminal দিয়ে একটা folder-এ file তৈরি, copy ও মুছুন।
2. একটা server-এর জন্য Ubuntu Server (GUI ছাড়া) install করে দেখুন।
3. পরের lab: Windows Server install।

@seo
description: IT Support Lab 7 বাংলায়: Ubuntu Linux install, first setup, apt update, software install, মৌলিক terminal command ও Windows vs Linux – IT support desktop।
keywords: ubuntu install bangla, linux basics, apt update, ubuntu terminal, linux vs windows, IT support lab
LAB,
];
