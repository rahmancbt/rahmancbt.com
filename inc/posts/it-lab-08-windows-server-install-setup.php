<?php
return [
    'title'   => 'IT Support Lab 8: Windows Server Install ও First Configuration – Rename, Static IP, Roles',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/it/it-lab-08-server-manager.svg',
    'diagram' => false,
    'summary' => 'Windows Server install (Desktop Experience), প্রথম কাজ (computer rename, static IP, time, update, Remote Desktop), Server Manager দিয়ে role যোগ করার পরিচিতি এবং Windows Server lab series-এর সাথে সংযোগ।',
    'lab'     => <<<'LAB'
@overview
**Windows Server** অফিসে Active Directory, file sharing, DHCP, print server-এর মতো কেন্দ্রীয় সেবা দেয়। এই lab-এ install ও প্রথম configuration; গভীর role-গুলো আলাদা Windows Server lab series-এ।

@scenario
একটা অফিসের জন্য নতুন server বসাবেন: install করে নাম, static IP, update ও প্রাথমিক setting ঠিক করবেন।

@objectives
- Server edition ও Desktop Experience
- Install
- Computer rename
- Static IP
- Time, update, Remote Desktop
- Server Manager ও role পরিচিতি

@requirements
- Windows Server ISO (Microsoft eval 180 দিন) → bootable USB (Lab 3)
- একটা PC/VM (2 GB+ RAM)

@topology
USB → Server install → first config → add roles। (উপরের ছবি)

@table
ধাপ | মান
Edition | Standard, **Desktop Experience** (GUI)
Name | SRV01
IP | 192.168.10.10 /24 static
Time | Dhaka
Roles | AD DS, DNS, DHCP, File (পরে)

@step Install
#config
Server USB থেকে boot → edition: **Standard (Desktop Experience)** (GUI; "Server Core" GUI ছাড়া) → Custom → disk → install → Administrator password (শক্ত) সেট।
#explain
Desktop Experience শেখার/ছোট অফিসের জন্য সহজ (GUI আছে)। Administrator password শক্ত না দিলে install আগায় না।
#expected
Server desktop, Administrator login।

@step প্রথম configuration
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-08-server-manager.svg" alt="Server Manager dashboard with computer name, static IP and add roles" loading="lazy"><figcaption>Server Manager → Local Server: rename, static IP, time, update, RDP।</figcaption></figure>
Server Manager → **Local Server**:
1. **Computer name**: WIN-xxxx থেকে SRV01 → restart।
2. **Ethernet**: static IP (192.168.10.10/24, gateway, DNS)।
3. **Time zone**: Dhaka।
4. **Windows Update** → install।
5. **Remote Desktop**: Enable (admins)।
#explain
Server-এ **static IP** বাধ্যতামূলক (client ও DNS নির্ভর করে)। Rename ও IP role যোগের আগে করুন।
#expected
SRV01, static IP, RDP চালু।

@step Role যোগের পরিচিতি
#config
Server Manager → **Add roles and features** → Role-based → server বাছুন → role:
Role | কাজ | কোন lab
AD DS | domain, user, group | Windows Server lab
DNS | নাম ↔ IP | ঐ series
DHCP | auto IP | ঐ series
File and Storage | shared folder (Lab 13-ও) | 
Print Services | print server (Lab 10-ও) |
#explain
এই lab শুধু ভিত্তি; প্রতিটা role-এর পূর্ণ setup Windows Server lab series-এ (AD domain, DHCP scope, GPO ইত্যাদি)।
#expected
Role যোগের প্রক্রিয়া জানা।

@verify
- SRV01 নামে, static IP।
- RDP দিয়ে connect করা যায়।
- Server up to date।

@trouble
Problem | Fix
RDP connect হয় না | firewall, RDP enabled, network
Static IP-তে internet নেই | gateway/DNS ভুল
Rename-এর পরে problem | restart, DNS
eval মেয়াদ | 180 দিন, rearm/rebuild

@summary
Windows Server (Desktop Experience) install করে rename, static IP, time, update ও Remote Desktop ঠিক করলাম এবং Server Manager দিয়ে role যোগের পরিচিতি নিলাম – server deployment-এর ভিত্তি।

@outcomes
- Windows Server install করতে পারবেন
- প্রথম configuration (name, IP, RDP) করতে পারবেন
- Role-গুলো ও তাদের কাজ জানবেন

@practice
1. একটা VM-এ Server install করে File and Storage role যোগ করুন।
2. দ্বিতীয় PC থেকে RDP করুন।
3. Windows Server lab series দিয়ে AD domain বানান।

@seo
description: IT Support Lab 8 বাংলায়: Windows Server install, Desktop Experience, computer rename, static IP, Remote Desktop ও Server Manager role পরিচিতি – server setup।
keywords: windows server install bangla, server manager, static IP server, add roles, remote desktop, IT support lab
LAB,
];
