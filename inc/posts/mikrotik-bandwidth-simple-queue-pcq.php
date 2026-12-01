<?php
return [
    'title'   => 'MikroTik Lab 3: Simple Queue ও PCQ দিয়ে Bandwidth Control',
    'cat'     => 'mikrotik',
    'date'    => '2026-10-29',
    'level'   => 'Intermediate',
    'time'    => '35 min lab',
    'image'   => '/images/blog/mikrotik-bandwidth-simple-queue-pcq.svg',
    'summary' => 'একজনের download যেন পুরো office-এর internet ধীর না করে: Simple Queue দিয়ে নির্দিষ্ট PC-র limit, আর PCQ দিয়ে সবার মধ্যে সমানভাবে bandwidth ভাগ করা।',
    'lab'     => <<<'LAB'
@overview
"Internet slow" অভিযোগের বেশিরভাগ কারণ একজন বড় download বা video streaming করে পুরো line দখল করে। MikroTik-এর **Simple Queue** একটা address বা network-এর speed সীমিত করে; **PCQ (Per Connection Queue)** active সব user-এর মধ্যে bandwidth নিজে থেকে সমান ভাগ করে।

@scenario
একটা office-এর internet line 100 Mbps download, 40 Mbps upload। Accounts-এর একটা PC বড় file sync করে line ভরে ফেলে। Guest Wi-Fi-ও অনেক bandwidth নেয়। Management চায়: Accounts PC-র নির্দিষ্ট limit, guest-রা সর্বোচ্চ 20 Mbps, আর staff-এর মধ্যে fair share।

@objectives
- Simple Queue-এর upload/download format বোঝা
- একটা PC-র জন্য fixed limit দেওয়া
- PCQ queue type তৈরি করা
- Network-এর জন্য PCQ queue দিয়ে fair sharing করা
- Torch দিয়ে কে bandwidth ব্যবহার করছে খুঁজে বের করা

@requirements
- MikroTik router (RouterOS v7), Lab 1-এর মতো configured
- Staff LAN ও guest LAN (আলাদা subnet)
- Test-এর জন্য ২–৩টা PC ও speedtest

@topology
Internet ← ether1 ← Office-GW → Staff LAN (192.168.88.0/24), Guest Wi-Fi (192.168.90.0/24), Accounts PC (192.168.88.50)।

@table
Who | Address | Rule | Queue type
Internet line | ether1 | 40M up / 100M down | –
Accounts PC | 192.168.88.50 | Fixed 5M up / 10M down | default
Guest Wi-Fi | 192.168.90.0/24 | Max 10M / 20M, fair | PCQ
Staff LAN | 192.168.88.0/24 | Max 40M / 100M, fair | PCQ

@step Simple Queue-এর নিয়ম বোঝা
#purpose
ভুল order বা উল্টো upload/download দিলে limit উল্টো কাজ করে।
#config
- `max-limit=5M/10M` = **upload/download** (target-এর দিক থেকে)।
- Queue উপর থেকে নিচে check হয়; **প্রথম match** জেতে।
- তাই নির্দিষ্ট (একটা PC) queue উপরে, সাধারণ (পুরো LAN) queue নিচে।
#explain
Accounts PC staff LAN-এর অংশ; তার queue staff queue-এর আগে না থাকলে staff queue-ই তার উপর প্রয়োগ হবে।
#expected
এই order মেনে পরের step-গুলো লিখব।

@step একটা PC-র জন্য fixed limit
#purpose
Accounts PC যেন কখনো 10 Mbps-এর বেশি download না করে।
#config
[[term title="MikroTik - Simple Queue for one PC"]]
[admin@Office-GW] > /queue simple add name=Accounts-PC target=192.168.88.50/32 max-limit=5M/10M comment="Accounts PC fixed limit"
[[/term]]
#explain
`target=192.168.88.50/32` → শুধু এই একটা IP।
#expected
ওই PC-তে speedtest-এ download প্রায় 10 Mbps।

@step PCQ queue type তৈরি করা
#purpose
PCQ প্রতিটা user-এর জন্য নিজে থেকে sub-queue বানায়। Download-এর জন্য destination address, upload-এর জন্য source address দিয়ে আলাদা করা হয়।
#config
[[term title="MikroTik - PCQ types"]]
[admin@Office-GW] > /queue type add name=pcq-download kind=pcq pcq-rate=0 pcq-classifier=dst-address
[admin@Office-GW] > /queue type add name=pcq-upload kind=pcq pcq-rate=0 pcq-classifier=src-address
[[/term]]
#explain
`pcq-rate=0` → user প্রতি নির্দিষ্ট cap নেই; মোট bandwidth active user-দের মধ্যে সমান ভাগ। (`pcq-rate=5M` দিলে প্রতি user সর্বোচ্চ 5M।)
#expected
`/queue type print`-এ দুটো নতুন type।

@step Guest ও staff-এর জন্য PCQ queue
#purpose
Guest-এর মোট সর্বোচ্চ সীমা আর staff-এর মধ্যে fair share।
#config
[[term title="MikroTik - PCQ queues"]]
[admin@Office-GW] > /queue simple add name=Guest-WiFi target=192.168.90.0/24 max-limit=10M/20M queue=pcq-upload/pcq-download comment="Guests: capped and fair"
[admin@Office-GW] > /queue simple add name=Staff-LAN target=192.168.88.0/24 max-limit=40M/100M queue=pcq-upload/pcq-download comment="Staff: fair share of the line"
[[/term]]
#explain
৩ জন staff online থাকলে প্রত্যেকে ~33 Mbps; একজন চলে গেলে বাকি দুজন 50 Mbps করে, নিজে থেকেই।
#expected
একসাথে কয়েকটা PC-তে speedtest দিলে speed প্রায় সমান ভাগ হবে।

@step FastTrack সমস্যা এড়ানো
#purpose
Default MikroTik configuration-এ **FastTrack** rule থাকে; FastTrack-করা connection Simple Queue bypass করে, ফলে limit কাজ করে না বলে মনে হয়।
#config
[[term title="MikroTik - disable FastTrack"]]
[admin@Office-GW] > /ip firewall filter print where action=fasttrack-connection
[admin@Office-GW] > /ip firewall filter disable [find action=fasttrack-connection]
[[/term]]
#explain
FastTrack CPU বাঁচায়, কিন্তু queue-এর সাথে একসাথে কাজ করে না। শক্তিশালী router-এ queue ব্যবহার করলে FastTrack বন্ধ রাখুন।
#expected
এখন queue limit ঠিকভাবে প্রয়োগ হবে।

@verify
[[term title="MikroTik - queue status"]]
[admin@Office-GW] > /queue simple print stats where name=Accounts-PC
 0 name="Accounts-PC" rate=1.2Mbps/9.8Mbps total-rate=0bps packet-rate=210/870
[admin@Office-GW] > /tool torch interface=bridge-lan src-address=0.0.0.0/0
SRC-ADDRESS        TX        RX         TX-PACKETS  RX-PACKETS
192.168.88.112     1.1Mbps   48.6Mbps   1 905       4 210
192.168.88.50      310kbps   9.7Mbps    401         860
[[/term]]
- **Queue stats:** Accounts-PC-র rate কখনো 10 Mbps পার হয় না।
- **Torch:** কোন IP কত bandwidth নিচ্ছে লাইভ দেখায়; 192.168.88.112 বেশি নিচ্ছে, DHCP lease থেকে কোন PC খুঁজে বের করুন।
- Winbox-এ **Queues** window-তে সবুজ/হলুদ/লাল bar দিয়ে load দেখা যায়।

**Lab সফল যদি:** Accounts PC 10M-এ সীমিত, guest 20M-এর বেশি নয়, staff-এর মধ্যে fair share।

@trouble
Problem | Possible Cause | Solution
Limit কাজ করে না | FastTrack চালু | FastTrack rule disable
Upload/download উল্টো | max-limit-এর order ভুল | `upload/download` হিসেবে লিখুন
নির্দিষ্ট PC-র limit প্রয়োগ হয় না | উপরে network queue | Queue order বদলান (`move`)
Router CPU বেশি | অনেক queue, ছোট router | Queue tree বা শক্তিশালী router

@summary
আমরা Simple Queue দিয়ে একটা PC-র fixed limit, PCQ type বানিয়ে guest ও staff-এর মধ্যে fair sharing, এবং FastTrack সমস্যা সমাধান করেছি। Torch দিয়ে কে কত bandwidth নিচ্ছে তাও দেখেছি।

@outcomes
- Simple Queue ও PCQ দিয়ে bandwidth management করতে পারবেন
- Queue order ও FastTrack-এর প্রভাব বুঝবেন
- Torch দিয়ে bandwidth সমস্যা খুঁজে বের করতে পারবেন

@practice
- রাত ১০টা থেকে সকাল ৮টা পর্যন্ত guest limit বাড়াতে queue-এ `time` যোগ করুন।
- প্রতি staff-কে সর্বোচ্চ 15M দিতে `pcq-rate=15M` ব্যবহার করুন।
- Mangle + Queue Tree দিয়ে YouTube-এর traffic আলাদা limit দেওয়ার চেষ্টা করুন।

@seo
description: MikroTik bandwidth control বাংলায় step-by-step: Simple Queue, PCQ fair sharing, FastTrack সমস্যা ও Torch দিয়ে monitoring। MikroTik queue lab।
keywords: MikroTik Simple Queue, MikroTik PCQ, bandwidth management, MikroTik queue, Torch, MikroTik বাংলা
LAB,
];
