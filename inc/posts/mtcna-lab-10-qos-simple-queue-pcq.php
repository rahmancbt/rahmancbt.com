<?php
return [
    'title'   => 'MTCNA Lab 10: QoS – Simple Queue, Burst, PCQ, Parent Queue ও Time-based Limit',
    'cat'     => 'mtcna',
    'date'    => '2026-11-10',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcna-lab-10-qos-simple-queue-pcq.svg',
    'summary' => '50 Mbps internet ভাগ করা: একজনের নির্দিষ্ট limit, ছোট download দ্রুত শেষ করার burst, PCQ দিয়ে সবার সমান ভাগ, department-ভিত্তিক parent/child queue, guest-দের প্রতি জনে 2 Mbps এবং অফিস সময় অনুযায়ী limit।',
    'lab'     => <<<'LAB'
@overview
Bandwidth কম কিন্তু user অনেক: একজন বড় file download করলে বাকিদের video call আটকে যায়। MikroTik-এ **queue** দিয়ে bandwidth নিয়ন্ত্রণ করা হয়। MTCNA-তে শেখানো হয় **simple queue** (সবচেয়ে সহজ, target IP ভিত্তিক), **burst**, এবং **PCQ** (Per Connection Queue) যা প্রতিটা IP-কে আলাদা সমান ভাগ দেয়।

> warn: Lab 8-এর **FastTrack** করা traffic simple queue এড়িয়ে যায়। এই lab-এর আগে fasttrack rule disable করুন বা queue-যুক্ত subnet বাদ দিন।

@scenario
Office internet 50 Mbps (download ও upload)। চাহিদা:

- MD-র PC (192.168.88.10): 10 Mbps down / 5 Mbps up, তবে web page দ্রুত খোলার জন্য ছোট burst 20 Mbps।
- Accounts department (192.168.88.0/26): মোট 20 Mbps, ভেতরে সবাই সমান ভাগ।
- Staff (192.168.88.64/26): বাকিটা PCQ দিয়ে সমান ভাগ।
- Guest Wi-Fi (192.168.89.0/24): প্রত্যেকে সর্বোচ্চ 2 Mbps।
- অফিস সময়ের বাইরে (সন্ধ্যা ৬টার পরে) guest limit 5 Mbps।

@objectives
- Max limit, limit-at ও target বোঝা
- Simple queue তৈরি
- Burst limit/threshold/time হিসাব
- PCQ queue type তৈরি
- Parent ও child queue
- Time-based queue
- Torch ও queue statistics দিয়ে যাচাই

@requirements
- Lab 8-এর Office-GW (fasttrack disable করা), Lab 7-এর guest network (ঐচ্ছিক)
- ২–৩টা PC, speedtest বা বড় file download

@topology
Internet (50 Mbps) → ether1 → Office-GW → Accounts /26, Staff /26, Guests 192.168.89.0/24।

@table
Queue | Target | Max limit (up/down) | Type
total | 192.168.88.0/24, 192.168.89.0/24 | 50M/50M | parent
md-pc | 192.168.88.10 | 5M/10M, burst 8M/20M | default-small
accounts | 192.168.88.0/26 | 10M/20M | parent
accounts-pcq | 192.168.88.0/26 | – | pcq-up / pcq-down
staff | 192.168.88.64/26 | – | pcq-up / pcq-down
guests | 192.168.89.0/24 | – | pcq 1M/2M per IP

@step FastTrack সামলানো
#purpose
FastTrack চালু থাকলে queue প্রায় কাজই করে না।
#config
[[term title="Office-GW - disable fasttrack"]]
[rahman@Office-GW] > /ip firewall filter disable [find action=fasttrack-connection]
[rahman@Office-GW] > /ip firewall connection remove [find]
[[/term]]
#explain
পুরনো connection মুছে দিলে সব নতুন করে queue-র মধ্য দিয়ে যাবে। (বড় network-এ queue tree + mangle দিয়ে fasttrack রাখা যায়, MTCRE/MTCTCE বিষয়।)
#expected
`/ip firewall filter print where action=fasttrack-connection` → X (disabled)।

@step একজন user-এর simple queue ও burst
#purpose
MD-র PC-কে নির্দিষ্ট limit, তবে web page বা ছোট file-এর সময় বেশি গতি।
#config
[[term title="Office-GW - simple queue with burst"]]
[rahman@Office-GW] > /queue simple add name=md-pc target=192.168.88.10/32 max-limit=5M/10M burst-limit=8M/20M burst-threshold=4M/8M burst-time=16s/16s comment="MD"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-10-a-simple-queue.svg" alt="Winbox Queues Simple Queues new queue with target, max limit and burst" loading="lazy"><figcaption>Winbox: <strong>Queues → Simple Queues → +</strong> → Target, Max Limit, Burst Limit, Burst Threshold, Burst Time → OK।</figcaption></figure>
#explain
- লেখার ক্রম **upload/download** (target-এর দিক থেকে)।
- Burst কাজ করে: গত **burst-time** সময়ের গড় গতি **burst-threshold**-এর নিচে থাকলে user **burst-limit** পর্যন্ত পায়। গড় threshold ছাড়ালে max-limit-এ নেমে আসে।
- উদাহরণ: download-এ গড় 8M-এর নিচে থাকলে 20M পর্যন্ত; বড় download-এ কয়েক সেকেন্ড পরে 10M।
- নিয়ম: burst-threshold < max-limit < burst-limit।
#expected
Speedtest-এ শুরুতে প্রায় 20M, তারপর 10M।

@step PCQ queue type তৈরি
#purpose
একটা queue-তে অনেক user হলে PCQ প্রতিটা IP-র জন্য আলাদা sub-queue বানিয়ে সমান ভাগ দেয়। Rate 0 দিলে যত বেশি user, প্রত্যেকে তত কম, কিন্তু সবাই সমান।
#config
[[term title="Office-GW - PCQ types"]]
[rahman@Office-GW] > /queue type add name=pcq-down kind=pcq pcq-classifier=dst-address pcq-rate=0
[rahman@Office-GW] > /queue type add name=pcq-up kind=pcq pcq-classifier=src-address pcq-rate=0
[rahman@Office-GW] > /queue type add name=pcq-down-2M kind=pcq pcq-classifier=dst-address pcq-rate=2M
[rahman@Office-GW] > /queue type add name=pcq-up-1M kind=pcq pcq-classifier=src-address pcq-rate=1M
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-10-b-pcq-type.svg" alt="Winbox Queue Types new pcq type with rate 2M and dst address classifier" loading="lazy"><figcaption>Winbox: <strong>Queues → Queue Types → +</strong> → Kind <em>pcq</em>, Rate, Classifier <em>Dst. Address</em> (download) → OK।</figcaption></figure>
#explain
- Download-এ user = **destination** (packet PC-র দিকে যাচ্ছে), upload-এ user = **source**।
- `pcq-rate=2M` → প্রত্যেকে সর্বোচ্চ 2M, যত user-ই থাকুক।
- RouterOS-এ আগে থেকে `pcq-download-default` ও `pcq-upload-default` আছে, সেগুলোও ব্যবহার করা যায়।
#expected
Queue Types-এ চারটা নতুন pcq type।

@step মোট parent queue ও department child queue
#purpose
Parent queue পুরো link-এর সীমা ঠিক করে, child queue-গুলো তার ভেতরে ভাগ পায়। Accounts-এর মোট 20M, তার ভেতরে PCQ।
#config
[[term title="Office-GW - parent and child queues"]]
[rahman@Office-GW] > /queue simple add name=total target=192.168.88.0/24,192.168.89.0/24 max-limit=50M/50M comment="ISP link"
[rahman@Office-GW] > /queue simple set md-pc parent=total
[rahman@Office-GW] > /queue simple add name=accounts parent=total target=192.168.88.0/26 limit-at=5M/10M max-limit=10M/20M
[rahman@Office-GW] > /queue simple add name=accounts-pcq parent=accounts target=192.168.88.0/26 queue=pcq-up/pcq-down
[rahman@Office-GW] > /queue simple add name=staff parent=total target=192.168.88.64/26 limit-at=10M/20M max-limit=50M/50M queue=pcq-up/pcq-down
[rahman@Office-GW] > /queue simple add name=guests parent=total target=192.168.89.0/24 max-limit=10M/20M queue=pcq-up-1M/pcq-down-2M
[[/term]]
#explain
- **limit-at** = নিশ্চিত গতি (যখন ভিড়), **max-limit** = সর্বোচ্চ (link ফাঁকা থাকলে)।
- Simple queue-গুলো **উপর থেকে নিচে** মেলে। md-pc (একটা IP) অবশ্যই accounts/staff-এর উপরে থাকবে; Winbox-এ টেনে ক্রম বদলান বা `place-before`।
- Parent-এর max-limit-এ link-এর আসল গতির ~90–95% দিন, যাতে ISP-র দিকে queue না জমে।
#expected
Queue list-এ total → md-pc, accounts → accounts-pcq, staff, guests।

@step Time-based limit (অফিস সময়ের বাইরে guest-কে বেশি)
#purpose
সন্ধ্যার পরে office খালি, তখন guest-রা বেশি গতি পেতে পারে।
#config
[[term title="Office-GW - time-based queue"]]
[rahman@Office-GW] > /queue type add name=pcq-down-5M kind=pcq pcq-classifier=dst-address pcq-rate=5M
[rahman@Office-GW] > /queue simple add name=guests-evening parent=total target=192.168.89.0/24 max-limit=20M/40M queue=pcq-up-1M/pcq-down-5M time=18h-23h59m,sun,mon,tue,wed,thu,fri,sat place-before=guests
[[/term]]
#explain
- `time=` এর বাইরে queue নিষ্ক্রিয়, তখন নিচের `guests` queue match করে।
- Router-এর সময় ঠিক না থাকলে (Lab 2 NTP) এটা ভুল সময়ে কাজ করবে।
#expected
সন্ধ্যা ৬টার পরে guest প্রতি জনে 5M পায়।

@step Queue list ও Torch দিয়ে যাচাই
#purpose
Queue কাজ করছে কিনা, কে কত ব্যবহার করছে দেখা।
#config
[[term title="Office-GW - queue statistics"]]
[rahman@Office-GW] > /queue simple print stats
Columns: NAME, RATE, PACKET-RATE, QUEUED-BYTES, DROPPED
#  NAME            RATE                PACKET-RATE  QUEUED-BYTES  DROPPED
0  total           1.1Mbps/38.6Mbps    410/3 220    0/91 024      0/1 202
1  md-pc           420kbps/9.8Mbps     88/820       0/30 280      0/412
2  accounts        300kbps/12.1Mbps    61/1 004     0/0           0/0
3  accounts-pcq    300kbps/12.1Mbps    61/1 004     0/0           0/0
4  staff           310kbps/10.7Mbps    150/900      0/12 000      0/88
6  guests          90kbps/5.9Mbps      40/492       0/0           0/0
[rahman@Office-GW] > /queue simple print stats where name=md-pc
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-10-c-queue-list.svg" alt="Winbox Simple Queues list with live rate per queue" loading="lazy"><figcaption>Winbox <strong>Simple Queues</strong>: রং সবুজ = limit-এর নিচে, হলুদ = কাছাকাছি, লাল = limit-এ। Queue-তে double-click → <strong>Traffic</strong> tab-এ live graph।</figcaption></figure>
#explain
- **Dropped** বাড়লে queue সক্রিয়ভাবে গতি কমাচ্ছে, এটা স্বাভাবিক।
- কোন IP বেশি ব্যবহার করছে জানতে **Tools → Torch** (Lab 13)।
#expected
md-pc 10M-এর আশেপাশে আটকে থাকে, total 50M ছাড়ায় না।

@verify
[[term title="Verification"]]
[rahman@Office-GW] > /queue simple print
[rahman@Office-GW] > /queue tree print
[rahman@Office-GW] > /tool bandwidth-test address=192.168.88.10 direction=receive duration=10s
[[/term]]
- MD-র PC-তে speedtest: শুরুতে ~20M, তারপর ~10M।
- Accounts-এর দুটো PC একসাথে download করলে প্রত্যেকে ~10M (মোট 20M)।
- দুটো guest phone-এ প্রত্যেকে ~2M।

@trouble
Problem | Cause | Fix
Queue-তে rate 0, limit কাজ করে না | FastTrack চালু | fasttrack disable, connection remove
সব traffic প্রথম queue-তে পড়ছে | বড় target (যেমন /24) একক IP queue-র উপরে | ছোট/নির্দিষ্ট queue উপরে সরান
Upload/download উল্টো | ক্রম ভুল (target-এর দৃষ্টিতে up/down) | max-limit=UP/DOWN
PCQ-তে সবাই সমান পায় না | classifier ভুল (download-এ src) | download dst-address, upload src-address
Router CPU 100% | অনেক simple queue (হাজারের বেশি) | PCQ বা queue tree ব্যবহার

@summary
FastTrack সামলে simple queue, burst, PCQ type, parent/child queue এবং সময়-ভিত্তিক queue দিয়ে 50 Mbps link ন্যায্যভাবে ভাগ করলাম এবং statistics দিয়ে যাচাই করলাম।

@outcomes
- max-limit, limit-at, burst ব্যাখ্যা ও হিসাব করতে পারবেন
- PCQ দিয়ে ন্যায্য bandwidth বণ্টন করতে পারবেন
- Department-ভিত্তিক parent/child queue বানাতে পারবেন
- Queue সমস্যা statistics দিয়ে ধরতে পারবেন

@practice
1. Burst-এর হিসাব করুন: max 2M, burst 4M, threshold 1.5M, time 8s হলে user কত সেকেন্ড burst পাবে? MikroTik wiki-র সূত্র দিয়ে মিলিয়ে দেখুন।
2. `priority=1` দিয়ে VoIP server-এর queue বানিয়ে দেখুন ভিড়ের সময় call-এর মান কেমন।
3. PPPoE (Lab 11)-এ profile rate-limit কীভাবে dynamic simple queue বানায় দেখুন।

@seo
description: MTCNA Lab 10 বাংলায়: MikroTik simple queue, burst limit threshold time, PCQ queue type, parent child queue, time-based bandwidth limit ও queue statistics – Winbox ও CLI।
keywords: MikroTik simple queue, MikroTik PCQ, burst limit MikroTik, MikroTik bandwidth control, parent queue, MikroTik QoS bangla, MTCNA queue lab
LAB,
];
