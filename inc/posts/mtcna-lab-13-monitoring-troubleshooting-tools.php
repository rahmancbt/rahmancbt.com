<?php
return [
    'title'   => 'MTCNA Lab 13: Monitoring ও Troubleshooting Tools – Ping, Traceroute, Torch, Graphing, SNMP, Syslog, Netwatch, Bandwidth Test ও Supout',
    'cat'     => 'mtcna',
    'date'    => '2026-11-13',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcna-lab-13-monitoring-troubleshooting-tools.svg',
    'summary' => 'MTCNA-র শেষ module: কে bandwidth খাচ্ছে Torch দিয়ে ধরা, ping/traceroute, interface graph, SNMP ও remote syslog, ISP down হলে Netwatch alert ও email, router-to-router bandwidth test, এবং MikroTik support-এর জন্য supout.rif।',
    'lab'     => <<<'LAB'
@overview
Network চালু করাই শেষ নয়; সমস্যা হলে দ্রুত কারণ খুঁজে পাওয়া একজন administrator-এর আসল দক্ষতা। RouterOS-এ নিজস্ব অনেক tool আছে, বাইরের software ছাড়াই। এই lab MTCNA-র "RouterOS tools" module কভার করে।

Tool | প্রশ্নের উত্তর
Ping / Traceroute | পৌঁছানো যায় কি? কোথায় আটকে?
Torch | এই মুহূর্তে কে কত bandwidth নিচ্ছে?
Interface monitor | link-এর গতি, error
Graphing | গত দিন/সপ্তাহের traffic কেমন?
SNMP | বাইরের monitoring software (Zabbix, PRTG, The Dude)
Logging / Syslog | কী ঘটেছে, কখন?
Netwatch | host down হলে script চালাও
Bandwidth Test | দুই router-এর মধ্যে link কত গতি দেয়?
Profile | CPU কে খাচ্ছে?
Supout.rif | MikroTik support-এর জন্য পূর্ণ diagnostic

@scenario
সোমবার সকালে অভিযোগ: "internet খুব ধীর"। আর মাঝে মাঝে ISP পুরো বন্ধ হয়, কেউ টেরও পায় না। IT admin চান সমস্যা তাৎক্ষণিক ধরতে এবং ভবিষ্যতে স্বয়ংক্রিয় সতর্কবার্তা পেতে।

@objectives
- Ping ও traceroute-এর বিকল্পসহ ব্যবহার
- Torch দিয়ে top talker খোঁজা
- Interface monitor-traffic
- Graphing চালু করে web-এ দেখা
- SNMP v2c/v3 ও remote syslog
- Email সেটআপ ও Netwatch alert
- Bandwidth test
- Profile ও supout.rif

@requirements
- Lab 2–10-এর Office-GW
- LAN-এ একটা syslog/SNMP server (lab-এ Windows-এ Kiwi Syslog বা Linux rsyslog; ঐচ্ছিক)
- দ্বিতীয় MikroTik (bandwidth test-এর জন্য, ঐচ্ছিক)
- একটা email account যেটা SMTP দেয় (Gmail app password ইত্যাদি)

@topology
Office-GW → internet (netwatch 8.8.8.8)। LAN-এ 192.168.88.5 syslog/SNMP server, staff PC-রা।

@table
Setting | Value
Syslog server | 192.168.88.5 UDP 514
SNMP community | office-ro (read-only), শুধু 192.168.88.5 থেকে
Graphing | ether1, bridge-lan; allowed 192.168.88.0/24
Netwatch | 8.8.8.8 প্রতি 10s, down → log + email
Email | smtp.gmail.com:587 TLS
Bandwidth test server | চালু, শুধু LAN থেকে

@step Ping ও traceroute
#purpose
প্রথম প্রশ্ন সবসময়: কোথায় পর্যন্ত পৌঁছায়?
#config
[[term title="Office-GW - ping and traceroute"]]
[rahman@Office-GW] > /ping 8.8.8.8 count=5 size=1400
  SEQ HOST          SIZE  TTL  TIME   STATUS
    0 8.8.8.8       1400  117  24ms
    1 8.8.8.8       1400  117  23ms
    sent=5 received=5 packet-loss=0% min-rtt=23ms avg-rtt=23ms max-rtt=25ms
[rahman@Office-GW] > /ping 192.168.88.253 src-address=192.168.88.1 count=3
[rahman@Office-GW] > /tool traceroute 8.8.8.8 count=3
 # ADDRESS          LOSS  SENT  LAST    AVG     BEST    WORST
 1 203.0.113.1      0%       3  1.2ms   1.3     1.1     1.5
 2 10.255.10.1      0%       3  3.8ms   4       3.6     4.4
 3 72.14.217.11     0%       3  22.1ms  22.4    21.9    23
 4 8.8.8.8          0%       3  23ms    23.2    22.8    23.6
[[/term]]
#explain
- `size=1400` → বড় packet দিয়ে MTU সমস্যা ধরা।
- `src-address=` → নির্দিষ্ট interface থেকে পাঠানো (VPN/route পরীক্ষায় জরুরি)।
- Traceroute-এ কোন hop থেকে loss শুরু, সেটাই সমস্যার জায়গা (তবে মাঝের router ICMP সীমিত করলেও loss দেখায়; শেষ hop-এ loss না থাকলে চিন্তা নেই)।
#expected
ISP gateway ও 8.8.8.8 পর্যন্ত পথ দেখা যায়।

@step Torch: কে bandwidth নিচ্ছে
#purpose
"Internet ধীর" অভিযোগের ৮০% কারণ একজন বড় download/upload করছে। Torch সেকেন্ডে সেকেন্ডে address ও port-ভিত্তিক traffic দেখায়।
#config
[[term title="Office-GW - torch"]]
[rahman@Office-GW] > /tool torch interface=bridge-lan src-address=0.0.0.0/0 port=any
 SRC-ADDRESS      DST-ADDRESS      TX-RATE    RX-RATE
 142.250.193.78   192.168.88.253   38.4Mbps   1.2Mbps
 157.240.7.35     192.168.88.254   4.1Mbps    220kbps
 20.190.160.4     192.168.88.10    640kbps    80kbps
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-13-a-torch.svg" alt="Winbox Tools Torch running on ether1 with top talkers" loading="lazy"><figcaption>Winbox: <strong>Tools → Torch</strong> → Interface, Collect: Src./Dst. Address, Port → <strong>Start</strong>।</figcaption></figure>
#explain
- bridge-lan-এ TX = router থেকে PC-র দিকে (download)। ether1-এ উল্টো।
- পাওয়া IP দিয়ে DHCP lease-এ host name দেখে বোঝা যায় কার PC। তারপর Lab 10-এর মতো queue।
- `/interface monitor-traffic ether1` → interface-এর মোট গতি; `/interface ethernet monitor ether1` → link speed ও duplex।
#expected
192.168.88.253 প্রায় 38 Mbps download করছে।

@step Graphing চালু
#purpose
অতীতের traffic দেখা: "গতকাল দুপুরে কি link পূর্ণ ছিল?"
#config
[[term title="Office-GW - graphing"]]
[rahman@Office-GW] > /tool graphing interface add interface=ether1 allow-address=192.168.88.0/24 store-on-disk=yes
[rahman@Office-GW] > /tool graphing interface add interface=bridge-lan allow-address=192.168.88.0/24
[rahman@Office-GW] > /tool graphing resource add allow-address=192.168.88.0/24
[rahman@Office-GW] > /tool graphing queue add simple-queue=total allow-address=192.168.88.0/24
[[/term]]
#explain
- Graph দেখা যায় `http://192.168.88.1/graphs/` (www service চালু থাকতে হবে, শুধু LAN থেকে) অথবা Winbox-এ **Tools → Graphing** → interface-এ double-click।
- Daily (5 min), weekly, monthly, yearly graph স্বয়ংক্রিয়।
- Lab 1-এ www বন্ধ করেছিলাম; graph-এর জন্য `www` শুধু 192.168.88.0/24-এ চালু করুন বা Winbox ব্যবহার করুন।
#expected
কয়েক মিনিট পরে graph-এ data।

@step Remote syslog ও SNMP
#purpose
Router-এর memory log reboot-এ মুছে যায় এবং ছোট। বাইরের syslog server-এ রাখলে ঘটনা পরেও পাওয়া যায়। SNMP দিয়ে monitoring software (The Dude, Zabbix, PRTG) router-এর traffic, CPU, interface status নেয়।
#config
[[term title="Office-GW - syslog"]]
[rahman@Office-GW] > /system logging action add name=syslog target=remote remote=192.168.88.5 remote-port=514 bsd-syslog=yes
[rahman@Office-GW] > /system logging add topics=info action=syslog
[rahman@Office-GW] > /system logging add topics=warning action=syslog
[rahman@Office-GW] > /system logging add topics=error action=syslog
[rahman@Office-GW] > /system logging add topics=account action=syslog
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-13-c-logging.svg" alt="Winbox System Logging Actions, new remote action" loading="lazy"><figcaption>Winbox: <strong>System → Logging → Actions → +</strong> → Type <em>remote</em>, Remote Address; তারপর <strong>Rules</strong> tab-এ topic + action।</figcaption></figure>
[[term title="Office-GW - SNMP"]]
[rahman@Office-GW] > /snmp community set [find default=yes] disabled=yes
[rahman@Office-GW] > /snmp community add name=office-ro addresses=192.168.88.5/32 read-access=yes write-access=no
[rahman@Office-GW] > /snmp set enabled=yes contact="IT - Rahman" location="Office, Dhaka" trap-version=2
[[/term]]
#explain
- `account` topic → কে কখন login করল (নিরাপত্তা audit)।
- Default `public` community বন্ধ করা জরুরি।
- নিরাপত্তা বেশি চাইলে SNMPv3: `/snmp community add name=v3user security=private authentication-protocol=SHA1 encryption-protocol=AES authentication-password=... encryption-password=...`।
- Firewall input-এ 192.168.88.5 থেকে UDP 161 খুলুন (Lab 8-এ LAN-এর জন্য শুধু DNS/DHCP খোলা)।
#expected
Syslog server-এ router-এর log আসে; SNMP walk কাজ করে।

@step Email সেটআপ ও Netwatch alert
#purpose
ISP down হলে, বা কোনো server বন্ধ হলে, সাথে সাথে জানা।
#config
[[term title="Office-GW - email"]]
[rahman@Office-GW] > /tool e-mail set server=smtp.gmail.com port=587 tls=starttls from="office-gw@example.com" user="office-gw@example.com" password="app-password-here"
[rahman@Office-GW] > /tool e-mail send to="it@example.com" subject="Test from Office-GW" body="Email works"
[[/term]]
[[term title="Office-GW - netwatch"]]
[rahman@Office-GW] > /tool netwatch add host=8.8.8.8 type=icmp interval=10s timeout=1s comment="ISP check" up-script=":log info \"ISP UP\"; /tool e-mail send to=\"it@example.com\" subject=\"ISP UP\" body=\"Internet is back\"" down-script=":log error \"ISP DOWN\""
[rahman@Office-GW] > /tool netwatch add host=192.168.88.20 type=icmp interval=30s comment="printer" down-script=":log warning \"Printer offline\""
[rahman@Office-GW] > /tool netwatch print
Columns: HOST, TYPE, INTERVAL, STATUS, SINCE
# HOST           TYPE  INTERVAL  STATUS  SINCE
0 8.8.8.8        icmp  10s       up      2026-11-13 09:12:40
1 192.168.88.20  icmp  30s       up      2026-11-13 09:12:42
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-13-b-netwatch.svg" alt="Winbox Tools Netwatch new host 8.8.8.8 with down script" loading="lazy"><figcaption>Winbox: <strong>Tools → Netwatch → +</strong> → Host, Type <em>icmp</em>, Interval; <strong>Up/Down</strong> tab-এ script।</figcaption></figure>
#explain
- ISP down থাকলে email যাবে না, তাই down-এ শুধু log; **up** হলে email পাঠাই ("এতক্ষণ বন্ধ ছিল")।
- Gmail-এ সাধারণ password নয়, **App Password** লাগে।
- v7 netwatch `type=tcp-conn` (port খোলা কিনা) ও `http-get`-ও পরীক্ষা করতে পারে।
#expected
ISP cable খুললে log-এ "ISP DOWN", লাগালে email।

@step Bandwidth test
#purpose
দুই router-এর মধ্যে (যেমন wireless link বা VPN) আসল গতি মাপা।
#config
[[term title="Bandwidth test between routers"]]
[rahman@Office-GW] > /tool bandwidth-server set enabled=yes authenticate=yes allocate-udp-ports-from=2000
[admin@Store-R] > /tool bandwidth-test address=192.168.88.1 user=rahman password="Rbt#Office-2026!" protocol=tcp direction=both duration=15s
                status: done testing
              duration: 15s
            tx-current: 92.4Mbps
  tx-10-second-average: 91.8Mbps
            rx-current: 88.1Mbps
  rx-10-second-average: 87.6Mbps
[[/term]]
#explain
- Bandwidth test router-এর CPU ব্যবহার করে; দুর্বল router নিজেই bottleneck হতে পারে। Router-এর **মধ্য দিয়ে** গতি মাপতে PC-তে iperf3 ভালো।
- Test শেষে server বন্ধ রাখুন বা firewall-এ শুধু LAN থেকে TCP 2000 খোলা রাখুন।
#expected
Link-এর বাস্তব গতি জানা।

@step CPU profile ও supout.rif
#purpose
Router ধীর হলে CPU কোন কাজে ব্যস্ত দেখা; জটিল সমস্যায় MikroTik support-এ পাঠানোর file।
#config
[[term title="Office-GW - profile and supout"]]
[rahman@Office-GW] > /tool profile duration=10s
NAME          CPU  USAGE
firewall      all  31.5%
networking    all  12.0%
queuing       all  9.5%
winbox        all  2.0%
idle          all  41.0%
[rahman@Office-GW] > /system sup-output name=office-gw-supout
[rahman@Office-GW] > /file print where name~"supout"
[[/term]]
#explain
- Firewall বেশি হলে: rule order (established উপরে), FastTrack, raw table ব্যবহার।
- `supout.rif` MikroTik-এর support-এ (support@mikrotik.com বা help.mikrotik.com) পাঠানো হয়; এতে সম্পূর্ণ config থাকে, বাইরের কাউকে দেবেন না।
#expected
CPU-র বিভাজন দেখা যায়; supout file তৈরি।

@verify
[[term title="Verification"]]
[rahman@Office-GW] > /system logging print where action=syslog
[rahman@Office-GW] > /snmp print
[rahman@Office-GW] > /tool netwatch print
[rahman@Office-GW] > /tool graphing interface print
[[/term]]
- Syslog server-এ router-এর login event আসে।
- Netwatch ISP down/up ধরে, email আসে।
- Graph-এ দিনের traffic দেখা যায়।

@trouble
Problem | Cause | Fix
Email যায় না | Gmail সাধারণ password, port/TLS ভুল | App password, port 587 starttls; `/log print where topics~"e-mail"`
Syslog আসে না | Server firewall বা ভুল port | Server-এ UDP 514 খোলা, `bsd-syslog`
SNMP timeout | community/address মেলে না বা firewall | community-র addresses, input-এ UDP 161
Graph খালি | allow-address-এ নিজের IP নেই, www বন্ধ | allow-address, Winbox থেকে দেখুন
Netwatch flap করে | timeout খুব কম | timeout 1s→2s, `interval` বাড়ান

@summary
Ping/traceroute দিয়ে পথ, Torch দিয়ে top talker, graphing দিয়ে ইতিহাস, syslog ও SNMP দিয়ে কেন্দ্রীয় monitoring, email + Netwatch দিয়ে alert, bandwidth test দিয়ে link-এর গতি এবং profile ও supout দিয়ে গভীর diagnostic করলাম। এর মাধ্যমে MTCNA course-এর সব module-এর lab শেষ।

@outcomes
- "Internet ধীর" অভিযোগ কয়েক মিনিটে নির্ণয় করতে পারবেন
- Router-কে কেন্দ্রীয় monitoring-এ যুক্ত করতে পারবেন
- স্বয়ংক্রিয় alert তৈরি করতে পারবেন
- MikroTik support-এর জন্য প্রয়োজনীয় তথ্য দিতে পারবেন

@practice
1. Netwatch দিয়ে ISP-1 down হলে NAT/route বদলানো script লিখুন (তারপর MTCRE Lab 2-এর recursive routing-এর সাথে তুলনা করুন)।
2. The Dude server install করে Office-GW ও Store-R-এর map বানান।
3. প্রতি সপ্তাহে `/export` email করার scheduler + script লিখুন।

@seo
description: MTCNA Lab 13 বাংলায়: MikroTik Torch, ping, traceroute, graphing, SNMP, remote syslog, email, Netwatch alert, bandwidth test, profile ও supout.rif – Winbox ও CLI step-by-step।
keywords: MikroTik Torch, MikroTik Netwatch, MikroTik graphing, MikroTik SNMP, MikroTik syslog, MikroTik bandwidth test, supout.rif, MTCNA tools lab bangla
LAB,
];
