<?php
return [
    'title'   => 'Cyber Security Lab 1: Nmap দিয়ে নিজের Office Network Audit (Step-by-Step)',
    'cat'     => 'security',
    'date'    => '2026-10-11',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/cyber-network-scan-nmap.svg',
    'summary' => 'Nmap দিয়ে office network-এর সব device খুঁজে বের করা, open port ও service version দেখা এবং ঝুঁকিপূর্ণ বিষয় (open database, camera-তে Telnet, পুরনো TLS) চিহ্নিত করে report বানানো।',
    'lab'     => <<<'LAB'
@overview
যা জানেন না তা রক্ষা করতে পারবেন না। প্রতিটা security audit শুরু হয় network scan দিয়ে: কোন device আছে, কোন port খোলা, কোন software চলছে। **Nmap** হলো এই কাজের সবচেয়ে জনপ্রিয় free tool। এই lab-এ নিজের network scan করে findings report বানানো শিখব।

> warn: শুধু নিজের network বা লিখিত অনুমতি আছে এমন network scan করবেন। অন্যের network scan করা অপরাধ হতে পারে।

@scenario
একটা office-এর owner জানতে চান network কতটা নিরাপদ। IT admin-কে বলা হয়েছে আক্রমণকারীর আগেই দুর্বলতা খুঁজে বের করতে: অজানা device, অপ্রয়োজনীয় open port, পুরনো protocol। Network: 192.168.10.0/24।

@objectives
- Ping sweep দিয়ে live host খুঁজে বের করা
- SYN scan ও service version detection করা
- IoT device (camera)-র দুর্বলতা চিহ্নিত করা
- NSE script দিয়ে TLS configuration check করা
- Scan result save করে finding report বানানো

@requirements
- Kali Linux বা Ubuntu (`sudo apt install nmap`) অথবা Windows-এ Nmap/Zenmap
- Scan করার অনুমতি থাকা lab network
- TCP/UDP port ও common service (SSH 22, HTTP 80, HTTPS 443)-এর ধারণা

@topology
Auditor laptop office switch-এ যুক্ত। একই LAN-এ router, web server আর IP camera আছে।

@table
Device | IP Address | Role | Expected ports
Router | 192.168.10.1 | Gateway | 22, 443 (management)
Web server | 192.168.10.20 | Company website | 22, 80, 443
IP camera | 192.168.10.40 | CCTV | 80, 554
Auditor laptop | 192.168.10.50 | Nmap scanner | –

@step Live host খুঁজে বের করা (ping sweep)
#purpose
প্রথমে জানতে হবে network-এ কতগুলো device চালু আছে। Inventory-র সাথে না মিললে সেটাই প্রথম finding।
#config
[[term title="Auditor laptop - host discovery"]]
$ sudo nmap -sn 192.168.10.0/24
Starting Nmap 7.94 ( https://nmap.org )
Nmap scan report for 192.168.10.1
Host is up (0.0018s latency).
MAC Address: 00:1A:2B:3C:4D:01 (Cisco Systems)
Nmap scan report for 192.168.10.20
Host is up (0.00041s latency).
Nmap scan report for 192.168.10.40
Host is up (0.0032s latency).
MAC Address: 44:19:B6:7A:2C:90 (Hangzhou Hikvision Digital Technology)
Nmap done: 256 IP addresses (9 hosts up) scanned in 2.41 seconds
[[/term]]
#explain
- `-sn` → শুধু host discovery, port scan নয়; দ্রুত ও কম শব্দ।
- `sudo` দিলে Nmap ARP ব্যবহার করে, MAC address ও vendor দেখায় (Cisco, Hikvision)।
#expected
চালু device-এর তালিকা। ৯টা host up।

@step Server-এর সব port ও service version দেখা
#purpose
কোন service চলছে এবং কোন version, তা জানলে পুরনো বা অপ্রয়োজনীয় service খুঁজে পাওয়া যায়।
#config
[[term title="Auditor laptop - full TCP scan"]]
$ sudo nmap -sS -sV -p- --min-rate 1000 192.168.10.20
PORT     STATE SERVICE  VERSION
22/tcp   open  ssh      OpenSSH 8.9p1 Ubuntu 3ubuntu0.6
80/tcp   open  http     nginx 1.18.0
443/tcp  open  ssl/http nginx 1.18.0
3306/tcp open  mysql    MySQL 8.0.36
[[/term]]
#explain
- `-sS` → SYN scan (half-open), দ্রুত।
- `-sV` → service version detect করে।
- `-p-` → ৬৫৫৩৫টা port সব; default শুধু top 1000।
- `--min-rate 1000` → প্রতি সেকেন্ডে কমপক্ষে ১০০০ packet, scan দ্রুত।
#expected
**Finding:** MySQL (3306) পুরো LAN-এ খোলা। Database শুধু application server বা localhost থেকে access হওয়া উচিত।

@step IP camera scan করা
#purpose
Camera, printer, DVR-এর মতো IoT device সবচেয়ে বেশি দুর্বল থাকে (default password, Telnet, পুরনো firmware)।
#config
[[term title="Auditor laptop - IP camera"]]
$ sudo nmap -sS -sV --top-ports 100 192.168.10.40
PORT    STATE SERVICE VERSION
23/tcp  open  telnet  BusyBox telnetd
80/tcp  open  http    Hikvision IP camera httpd
554/tcp open  rtsp    Hikvision 7513 POE IP camera rtspd
[[/term]]
#explain
`--top-ports 100` → সবচেয়ে common ১০০টা port। Telnet (23) password plain text-এ পাঠায়।
#expected
**Finding:** Camera-তে Telnet চালু; বন্ধ করতে হবে, firmware update ও password বদলাতে হবে।

@step TLS configuration check করা (NSE script)
#purpose
পুরনো TLS 1.0/1.1 দুর্বল; আধুনিক browser ও compliance standard এগুলো নিষিদ্ধ করে।
#config
[[term title="Auditor laptop - TLS check"]]
$ nmap --script ssl-enum-ciphers -p 443 192.168.10.20
| ssl-enum-ciphers:
|   TLSv1.0:
|     ciphers:
|       TLS_RSA_WITH_AES_128_CBC_SHA (rsa 2048) - A
|   TLSv1.2:
|     ciphers:
|       TLS_ECDHE_RSA_WITH_AES_256_GCM_SHA384 (secp256r1) - A
[[/term]]
#explain
`--script ssl-enum-ciphers` → Nmap Scripting Engine-এর script, server কোন TLS version ও cipher গ্রহণ করে তা দেখায়।
#expected
**Finding:** TLS 1.0 চালু; nginx-এ শুধু TLS 1.2 ও 1.3 রাখতে হবে।

@step Result save করে report বানানো
#purpose
Evidence হিসেবে result রাখা এবং পরের মাসের scan-এর সাথে তুলনা করার জন্য।
#config
[[term title="Auditor laptop - save results"]]
$ sudo nmap -sS -sV -oA office-scan-2026-10 192.168.10.0/24
$ ls office-scan-2026-10.*
office-scan-2026-10.gnmap  office-scan-2026-10.nmap  office-scan-2026-10.xml
[[/term]]
#explain
`-oA` → তিন format-এ save: normal (.nmap), grepable (.gnmap), XML (.xml, report tool-এ import করা যায়)।
#expected
তিনটা file তৈরি হবে।

@verify
Finding-গুলো এভাবে report-এ সাজান:

Finding | Risk | Fix
Database port LAN-এ খোলা | High | MySQL `bind-address = 127.0.0.1` বা firewall
Camera-তে Telnet | High | Telnet বন্ধ, নতুন password, আলাদা camera VLAN
TLS 1.0 চালু | Medium | শুধু TLS 1.2 ও 1.3
অজানা device | Unknown | Identify করুন অথবা সরিয়ে দিন

Fix করার পরে আবার scan করুন। যেমন MySQL ঠিক করার পরে `sudo nmap -p 3306 192.168.10.20` চালালে **closed** বা **filtered** দেখাবে।

**Lab সফল যদি:** সব device-এর তালিকা, open port ও কমপক্ষে তিনটা risk সহ একটা report তৈরি হয় এবং fix-এর পরে re-scan-এ পরিবর্তন দেখা যায়।

@trouble
Problem | Possible Cause | Solution
সব host "down" দেখায় | Host firewall ICMP block করে | `-Pn` দিয়ে discovery skip করুন
MAC address দেখায় না | sudo ছাড়া চালানো বা অন্য subnet | `sudo` দিন; একই LAN থেকে scan করুন
Scan খুব ধীর | `-p-` সব port, ধীর network | `--min-rate` বা `--top-ports` ব্যবহার করুন
Version "unknown" | Service banner লুকানো | `-sV --version-intensity 9`

@summary
আমরা Nmap দিয়ে live host খুঁজেছি, server-এর সব port ও version দেখেছি, camera-র Telnet আর server-এর open MySQL ও পুরনো TLS-এর মতো ঝুঁকি চিহ্নিত করেছি, এবং result save করে risk অনুযায়ী report বানিয়েছি।

@outcomes
- Nmap দিয়ে host discovery ও port scan করতে পারবেন
- Service version ও NSE script ব্যবহার করতে পারবেন
- Scan result থেকে security risk চিহ্নিত ও অগ্রাধিকার দিতে পারবেন
- Professional audit report-এর ভিত্তি তৈরি করতে পারবেন

@practice
- `sudo nmap -sU --top-ports 20` দিয়ে UDP scan করুন।
- `nmap --script vuln` চালিয়ে ফলাফল বিশ্লেষণ করুন (শুধু নিজের lab-এ)।
- দুই মাসের scan XML `ndiff` দিয়ে তুলনা করুন।

@seo
description: Nmap দিয়ে network security audit বাংলায় step-by-step: host discovery, port scan, service version, NSE TLS check ও report। Cyber security lab।
keywords: Nmap tutorial, network scanning, port scan, cyber security lab, Nmap বাংলা, security audit
LAB,
];
