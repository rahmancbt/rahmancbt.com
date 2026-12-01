<?php
return [
    'title'   => 'MikroTik Lab 1: শূন্য থেকে Office Router Setup – DHCP, NAT ও Firewall (RouterOS v7)',
    'cat'     => 'mikrotik',
    'date'    => '2026-10-23',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/mikrotik-basic-internet-setup.svg',
    'summary' => 'RouterOS v7-এ একটা MikroTik router-কে office-এর জন্য configure করা: admin password, LAN bridge, WAN DHCP client, DHCP server, DNS, NAT এবং router রক্ষার firewall।',
    'lab'     => <<<'LAB'
@overview
MikroTik router বাংলাদেশে office, ISP আর hotel-এ সবচেয়ে বেশি ব্যবহার হয়। কম দামে অনেক feature, কিন্তু ভুলভাবে configure করা MikroTik attacker-দের প্রিয় target। এই lab-এ blank configuration থেকে একটা নিরাপদ office router বানাব, ঠিক যেভাবে MTCNA course-এ শেখানো হয়।

@scenario
একটা ১৫ জনের office নতুন MikroTik hAP ac² কিনেছে। ISP DHCP দিয়ে WAN IP দেয়। IT admin চান: সব PC নিজে থেকে IP পাবে, internet চলবে, এবং internet থেকে কেউ router-এ ঢুকতে পারবে না।

@objectives
- Admin password ও router identity সেট করা
- LAN bridge তৈরি করে port যোগ করা
- WAN-এ DHCP client চালু করা
- LAN-এ DHCP server ও DNS cache চালু করা
- Masquerade NAT দিয়ে internet শেয়ার করা
- Input chain firewall দিয়ে router রক্ষা করা

@requirements
- MikroTik router (RouterOS v7) বা CHR VM
- Winbox (Windows) বা SSH/terminal
- ISP connection বা আরেকটা router যেটা DHCP দেয়
- ১–২টা PC/laptop

@topology
ether1 → ISP (WAN)। ether2–ether5 → bridge-lan → office switch → PC ও laptop।

@table
Interface | Use | IP Address | Notes
ether1 | WAN to ISP | DHCP client | ISP থেকে IP
bridge-lan (ether2–5) | LAN | 192.168.88.1/24 | Office gateway
DHCP pool | Office PCs | 192.168.88.100–200 | Lease 1 day
DNS | Router cache | 8.8.8.8, 1.1.1.1 | PC-রা 192.168.88.1 ব্যবহার করবে

@step Router identity ও admin password সেট করা
#purpose
Password ছাড়া MikroTik internet-এ যুক্ত করা সবচেয়ে বড় ভুল। নাম দিলে একাধিক router চেনা সহজ।
#config
Winbox দিয়ে MAC address-এ connect করে **New Terminal** খুলুন:
[[term title="MikroTik - identity and password"]]
[admin@MikroTik] > /system identity set name=Office-GW
[admin@Office-GW] > /user set admin password="Str0ng#Office2026"
[admin@Office-GW] > /user add name=rahman group=full password="An0ther#Pass"
[[/term]]
#explain
- `/system identity` → router-এর নাম, prompt-এ দেখায়।
- `/user set admin password=` → default admin-এর password।
- নিজের নামে আলাদা full user রাখা ভালো; পরে admin disable করা যায়।
#expected
Prompt `[admin@Office-GW] >` হবে।

@step LAN bridge তৈরি করে IP দেওয়া
#purpose
Bridge কয়েকটা port-কে একটা LAN বানায়, router-এর ভেতরে ছোট switch-এর মতো।
#config
[[term title="MikroTik - LAN bridge"]]
[admin@Office-GW] > /interface bridge add name=bridge-lan
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether2
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether3
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether4
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether5
[admin@Office-GW] > /ip address add address=192.168.88.1/24 interface=bridge-lan
[[/term]]
#explain
IP দেওয়া হয় bridge-এ, আলাদা port-এ নয়। Winbox-এ: **Bridge → + ** এবং **Bridge → Ports → +**।
#expected
`/ip address print`-এ 192.168.88.1/24 bridge-lan-এ।

@step WAN-এ DHCP client চালু করা
#purpose
ISP থেকে public/WAN IP, gateway আর DNS নেওয়ার জন্য।
#config
[[term title="MikroTik - WAN"]]
[admin@Office-GW] > /ip dhcp-client add interface=ether1 add-default-route=yes use-peer-dns=no disabled=no
[admin@Office-GW] > /ip dhcp-client print
# INTERFACE  USE-PEER-DNS  ADD-DEFAULT-ROUTE  STATUS  ADDRESS
0 ether1     no            yes                bound   203.0.113.18/24
[[/term]]
#explain
- `add-default-route=yes` → ISP gateway-তে default route নিজে থেকে।
- `use-peer-dns=no` → আমরা নিজের DNS (Google/Cloudflare) ব্যবহার করব।
- ISP static IP দিলে `/ip address add` + `/ip route add gateway=`; PPPoE হলে `/interface pppoe-client add`।
#expected
Status **bound** এবং একটা IP।

@step LAN-এ DHCP server ও DNS চালু করা
#purpose
PC-গুলো নিজে থেকে IP, gateway ও DNS পাবে; router DNS cache হিসেবে কাজ করবে।
#config
[[term title="MikroTik - DHCP server and DNS"]]
[admin@Office-GW] > /ip pool add name=lan-pool ranges=192.168.88.100-192.168.88.200
[admin@Office-GW] > /ip dhcp-server add name=lan-dhcp interface=bridge-lan address-pool=lan-pool lease-time=1d disabled=no
[admin@Office-GW] > /ip dhcp-server network add address=192.168.88.0/24 gateway=192.168.88.1 dns-server=192.168.88.1
[admin@Office-GW] > /ip dns set servers=8.8.8.8,1.1.1.1 allow-remote-requests=yes
[[/term]]
#explain
- `ip pool` → কোন range থেকে IP দেবে।
- `dhcp-server network` → PC-কে কোন gateway ও DNS দেবে।
- `allow-remote-requests=yes` → router LAN-এর DNS server। **এই কারণেই Step 6-এর firewall জরুরি**, নাহলে router internet-এর জন্য open DNS resolver হয়ে যাবে।
#expected
PC connect করলে 192.168.88.x IP পাবে।

@step NAT দিয়ে internet শেয়ার করা
#purpose
Private IP (192.168.88.x) internet-এ যায় না; masquerade সবাইকে WAN IP দিয়ে বের করে।
#config
[[term title="MikroTik - masquerade"]]
[admin@Office-GW] > /ip firewall nat add chain=srcnat out-interface=ether1 action=masquerade comment="LAN to internet"
[[/term]]
#explain
`masquerade` → WAN interface-এর বর্তমান IP ব্যবহার করে NAT (DHCP-তে IP বদলালেও কাজ করে)।
#expected
PC থেকে website খুলবে।

@step Router রক্ষার firewall দেওয়া
#purpose
**Input chain** = router-এর নিজের দিকে আসা traffic। LAN থেকে সব অনুমতি, internet থেকে শুধু reply আর ping; বাকি সব বন্ধ।
#config
[[term title="MikroTik - input firewall"]]
[admin@Office-GW] > /ip firewall filter add chain=input connection-state=established,related action=accept comment="accept established"
[admin@Office-GW] > /ip firewall filter add chain=input connection-state=invalid action=drop comment="drop invalid"
[admin@Office-GW] > /ip firewall filter add chain=input protocol=icmp action=accept comment="accept ping"
[admin@Office-GW] > /ip firewall filter add chain=input in-interface=bridge-lan action=accept comment="accept from LAN"
[admin@Office-GW] > /ip firewall filter add chain=input action=drop comment="drop everything else"
[admin@Office-GW] > /ip service disable telnet,ftp,www,api,api-ssl
[[/term]]
#explain
- Rule উপর থেকে নিচে পড়া হয়; শেষ rule বাকি সব drop করে।
- `established,related` → router নিজে যে connection শুরু করেছে তার reply।
- `/ip service disable` → Telnet, FTP, HTTP management বন্ধ; Winbox ও SSH থাকে।
#expected
Internet থেকে Winbox/SSH/DNS-এ ঢোকা যাবে না, LAN থেকে যাবে।

@verify
[[term title="MikroTik - checks"]]
[admin@Office-GW] > /ip address print
#   ADDRESS            NETWORK        INTERFACE
0   192.168.88.1/24    192.168.88.0   bridge-lan
1 D 203.0.113.18/24    203.0.113.0    ether1
[admin@Office-GW] > /ip dhcp-server lease print
# ADDRESS          MAC-ADDRESS        HOST-NAME   SERVER    STATUS
0 192.168.88.199   3C:52:82:1A:9F:10  PC-ACC01    lan-dhcp  bound
[admin@Office-GW] > /ping 8.8.8.8 count=3
    sent=3 received=3 packet-loss=0% min-rtt=4ms77us avg-rtt=4ms166us max-rtt=4ms320us
[[/term]]
- PC-তে `ipconfig` → 192.168.88.x, gateway 192.168.88.1।
- PC থেকে `nslookup google.com 192.168.88.1` → উত্তর আসবে।
- বাইরের network থেকে WAN IP-তে Winbox (8291) → connect হবে না।

**Lab সফল যদি:** PC IP পায়, internet চলে এবং বাইরে থেকে router-এ ঢোকা যায় না।

@trouble
Problem | Possible Cause | Solution
PC IP পায় না | DHCP server disabled বা ভুল interface | `/ip dhcp-server print`; interface=bridge-lan
IP আছে, internet নেই | NAT নেই বা default route নেই | masquerade ও `/ip route print` check
Website নাম খোলে না | DNS remote request বন্ধ | `allow-remote-requests=yes`
নিজেই lock out | Firewall-এ LAN accept rule-এর আগে drop | Winbox MAC দিয়ে ঢুকে rule order ঠিক করুন

@summary
আমরা একটা MikroTik-কে শূন্য থেকে office gateway বানিয়েছি: নিরাপদ password, LAN bridge, WAN DHCP client, DHCP server ও DNS, masquerade NAT এবং input firewall। অপ্রয়োজনীয় service বন্ধ করে router-কে internet attack থেকে রক্ষা করেছি।

@outcomes
- RouterOS v7-এ basic router configuration করতে পারবেন
- Bridge, DHCP server, DNS ও NAT বুঝবেন
- Input chain firewall দিয়ে MikroTik সুরক্ষিত করতে পারবেন
- Winbox ও terminal দুটোই ব্যবহার করতে পারবেন

@practice
- একটা printer-এর জন্য DHCP static lease বানান (`/ip dhcp-server lease make-static`)।
- `/export file=office-gw-backup` দিয়ে backup নিন এবং `/system package update install` দিয়ে update করুন।
- Guest-দের জন্য আলাদা bridge ও DHCP pool বানান।

@seo
description: MikroTik RouterOS v7 office router setup বাংলায় step-by-step: bridge, DHCP server, DNS, NAT masquerade ও firewall। MTCNA beginner lab।
keywords: MikroTik basic setup, RouterOS v7, MikroTik DHCP server, MikroTik NAT, MTCNA lab, MikroTik বাংলা
LAB,
];
