<?php
return [
    'title'   => 'CCNA Lab 8: Cisco Router-এ DHCP Server ও NAT/PAT Configuration',
    'cat'     => 'ccna',
    'date'    => '2026-09-16',
    'level'   => 'Intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-06-dhcp-and-nat-pat.svg',
    'summary' => 'Router থেকে PC-গুলোকে automatic IP দেওয়া, PAT দিয়ে পুরো office-কে একটা public IP-তে internet দেওয়া এবং port forward দিয়ে ভেতরের web server internet-এ publish করা।',
    'lab'     => <<<'LAB'
@overview
প্রায় প্রতিটা ছোট office router তিনটা কাজ করে: **DHCP** দিয়ে PC-গুলোকে IP দেয়, **PAT (NAT overload)** দিয়ে সবাইকে একটা public IP-তে internet দেয়, আর **static NAT / port forward** দিয়ে ভেতরের server বাইরে publish করে। এই lab-এ তিনটাই Cisco router-এ করব।

@scenario
একটা office-এর ISP একটাই public IP (203.0.113.2) দিয়েছে। Office-এ ৩০টা PC আর একটা company web server আছে। IT admin চান:

- PC-গুলো নিজে থেকে IP পাবে, কাউকে হাতে IP দিতে হবে না।
- সব PC একটা public IP দিয়ে internet ব্যবহার করবে।
- বাইরের মানুষ public IP-তে গেলে company-র web server খুলবে।

@objectives
- DHCP excluded address ও DHCP pool তৈরি করা
- NAT inside ও outside interface চিহ্নিত করা
- ACL ও `overload` দিয়ে PAT configure করা
- Static NAT দিয়ে port forward করা
- DHCP binding ও NAT translation verify করা

@requirements
- Cisco Packet Tracer বা Cisco router + switch
- ২টা PC (DHCP client) ও ১টা server (static IP)
- ISP simulate করতে আরেকটা router বা cloud
- ACL-এর মৌলিক ধারণা

@topology
PC আর web server switch-এ, switch R1-এর G0/0 (inside)-এ। R1-এর G0/1 (outside) ISP-তে যুক্ত।

@table
Device | Interface | IP Address | Subnet Mask | Gateway | Role
R1 | G0/0 (inside) | 192.168.10.1 | 255.255.255.0 | – | LAN gateway, DHCP server
R1 | G0/1 (outside) | 203.0.113.2 | 255.255.255.252 | 203.0.113.1 | Public IP
Web server | NIC | 192.168.10.5 | 255.255.255.0 | 192.168.10.1 | Static IP
PC1, PC2 | NIC | DHCP (192.168.10.21–254) | 255.255.255.0 | 192.168.10.1 | Users

@step DHCP excluded address ও pool তৈরি করা
#purpose
Server, printer ইত্যাদির জন্য রাখা IP যেন DHCP অন্য কাউকে না দেয়, তাই আগে exclude করতে হয়। তারপর pool-এ gateway, DNS আর lease time দেওয়া হয়।
#config
[[term title="R1 - DHCP server"]]
R1(config)# ip dhcp excluded-address 192.168.10.1 192.168.10.20
R1(config)# ip dhcp pool LAN
R1(dhcp-config)# network 192.168.10.0 255.255.255.0
R1(dhcp-config)# default-router 192.168.10.1
R1(dhcp-config)# dns-server 8.8.8.8 1.1.1.1
R1(dhcp-config)# domain-name office.local
R1(dhcp-config)# lease 7
R1(dhcp-config)# exit
[[/term]]
#explain
- `excluded-address 192.168.10.1 192.168.10.20` → .1–.20 DHCP দেবে না (router, server, printer-এর জন্য)।
- `ip dhcp pool LAN` → LAN নামে একটা pool।
- `network` → কোন subnet থেকে IP দেবে।
- `default-router` → PC-র gateway, `dns-server` → DNS, `lease 7` → ৭ দিনের lease।
#expected
PC-তে DHCP চালু করলে 192.168.10.21 বা তার পরের IP পাবে।

@step Inside ও outside interface চিহ্নিত করা
#purpose
Router-কে জানাতে হয় কোন দিক private (inside) আর কোন দিক public (outside), তবেই NAT ঠিকভাবে address বদলায়।
#config
[[term title="R1 - NAT interfaces"]]
R1(config)# interface g0/0
R1(config-if)# ip address 192.168.10.1 255.255.255.0
R1(config-if)# ip nat inside
R1(config-if)# no shutdown
R1(config-if)# interface g0/1
R1(config-if)# ip address 203.0.113.2 255.255.255.252
R1(config-if)# ip nat outside
R1(config-if)# no shutdown
R1(config-if)# exit
R1(config)# ip route 0.0.0.0 0.0.0.0 203.0.113.1
[[/term]]
#explain
- `ip nat inside/outside` → NAT-এর দিক নির্ধারণ।
- Default route ISP-র gateway-তে, যাতে internet traffic বাইরে যায়।
#expected
Interface দুটো up থাকবে।

@step PAT (NAT overload) configure করা
#purpose
একটা public IP দিয়ে হাজারো connection চালাতে PAT প্রতিটা connection-কে আলাদা port number দেয়।
#config
[[term title="R1 - PAT"]]
R1(config)# access-list 1 permit 192.168.10.0 0.0.0.255
R1(config)# ip nat inside source list 1 interface g0/1 overload
[[/term]]
#explain
- `access-list 1` → কোন inside address translate হবে (পুরো LAN)।
- `interface g0/1` → G0/1-এর public IP ব্যবহার হবে।
- `overload` → এটাই PAT; সব PC একই public IP শেয়ার করবে।
#expected
PC থেকে internet (ISP-র address) ping হবে।

@step Web server-এর জন্য port forward (static NAT)
#purpose
বাইরের লোক 203.0.113.2:80-এ এলে request ভেতরের 192.168.10.5:80-এ যেতে হবে।
#config
[[term title="R1 - port forward TCP 80"]]
R1(config)# ip nat inside source static tcp 192.168.10.5 80 interface g0/1 80
R1(config)# end
R1# copy running-config startup-config
[[/term]]
#explain
`static tcp 192.168.10.5 80 interface g0/1 80` → public IP-র TCP 80 সবসময় server-এর TCP 80-এ যাবে। HTTPS-এর জন্য 443 দিয়ে আরেকটা লাইন দিন।
#expected
বাইরের device থেকে http://203.0.113.2 খুললে company web page দেখাবে।

@verify
**১. PC IP পেয়েছে কিনা:**
[[term title="PC1 and R1 - DHCP check"]]
C:\> ipconfig /renew
C:\> ipconfig
   IPv4 Address. . . . . . . . . . . : 192.168.10.21
   Default Gateway . . . . . . . . . : 192.168.10.1
R1# show ip dhcp binding
IP address      Client-ID/              Lease expiration        Type       State
192.168.10.21   0100.50b6.1a2b.3c       Dec 08 2026 10:15 AM    Automatic  Active
[[/term]]
**২. NAT translation দেখুন:**
[[term title="R1 - NAT translations"]]
R1# show ip nat translations
Pro  Inside global      Inside local       Outside local      Outside global
icmp 203.0.113.2:1      192.168.10.21:1    8.8.8.8:1          8.8.8.8:1
tcp  203.0.113.2:80     192.168.10.5:80    ---                ---
R1# show ip nat statistics
Total active translations: 2 (1 static, 1 dynamic; 2 extended)
[[/term]]
**Inside local** = আসল private IP, **Inside global** = বাইরে যেটা দেখা যায়। সব PC 203.0.113.2 হিসেবে দেখা যায়, আলাদা port দিয়ে।

**Lab সফল যদি:** PC-গুলো DHCP থেকে IP পায়, internet-এ ping হয় এবং বাইরে থেকে web server খোলে।

@trouble
Problem | Possible Cause | Solution
PC 169.254.x.x IP পায় | DHCP pool-এর network ভুল বা interface down | `show ip dhcp pool` ও interface check করুন
Internet নেই, translation খালি | inside/outside উল্টো | `ip nat inside` G0/0-এ, `outside` G0/1-এ
কিছুই translate হয় না | ACL LAN subnet-এর সাথে মেলে না | `access-list 1 permit 192.168.10.0 0.0.0.255`
Server বাইরে থেকে খোলে না | Server-এর gateway ভুল | Server-এর gateway 192.168.10.1
ISP-তে যায় না | Default route নেই | `ip route 0.0.0.0 0.0.0.0 203.0.113.1`

@summary
আমরা R1-কে DHCP server বানিয়ে excluded range, gateway, DNS আর lease দিয়েছি। Inside/outside চিহ্নিত করে ACL ও overload দিয়ে PAT চালু করেছি, ফলে পুরো office একটা public IP দিয়ে internet পাচ্ছে। শেষে static NAT দিয়ে web server-এর port 80 বাইরে publish করেছি।

@outcomes
- Cisco router-এ DHCP server configure করতে পারবেন
- NAT, PAT আর static NAT-এর পার্থক্য বুঝবেন
- Port forward দিয়ে internal server publish করতে পারবেন
- `show ip nat translations` ও `show ip dhcp binding` দিয়ে verify করতে পারবেন

@practice
- একটা printer-এর MAC দিয়ে DHCP reservation (`host` + `client-identifier`) তৈরি করুন।
- HTTPS (443)-এর জন্য দ্বিতীয় port forward যোগ করুন।
- দ্বিতীয় VLAN-এর জন্য আরেকটা DHCP pool বানান।

@seo
description: Cisco router-এ DHCP server, NAT, PAT (NAT overload) ও port forwarding configuration বাংলায় step-by-step। CCNA lab with verification।
keywords: Cisco DHCP configuration, NAT PAT CCNA, NAT overload, port forwarding Cisco, CCNA lab, Packet Tracer NAT
LAB,
];
