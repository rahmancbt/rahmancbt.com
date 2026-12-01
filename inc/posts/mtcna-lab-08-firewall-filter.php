<?php
return [
    'title'   => 'MTCNA Lab 8: Firewall Filter – Connection Tracking, Input ও Forward Chain, Address List ও FastTrack',
    'cat'     => 'mtcna',
    'date'    => '2026-11-08',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcna-lab-08-firewall-filter.svg',
    'summary' => 'Router ও LAN রক্ষার জন্য পূর্ণ firewall: connection state, input chain (router রক্ষা), forward chain (LAN রক্ষা), admin address list, নির্দিষ্ট site/IP block, FastTrack এবং counter ও log দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
MikroTik firewall তিনটা মূল **chain**-এ কাজ করে:

Chain | কোন traffic | উদাহরণ
input | router-এর **নিজের দিকে** আসা | Winbox, SSH, DNS query, ping to router
forward | router-এর **ভেতর দিয়ে** যাওয়া | PC থেকে internet
output | router **নিজে পাঠানো** | router-এর NTP, DNS lookup

Rule-গুলো উপর থেকে নিচে পড়া হয়, **প্রথম match** জেতে। **Connection tracking** প্রতিটা connection-এর state মনে রাখে (new, established, related, invalid), তাই "উত্তর" traffic আলাদা করে খুলতে হয় না।

@scenario
Office-GW internet-এ যুক্ত। Log-এ দেখা যাচ্ছে বাইরে থেকে প্রতিদিন হাজার হাজার Winbox/SSH login চেষ্টা আর DNS query। চাহিদা:

- Internet থেকে router-এ কিছুই ঢুকবে না (ping ছাড়া)।
- শুধু admin PC-গুলো router manage করতে পারবে।
- LAN-এর PC internet-এ যাবে; বাইরে থেকে কেউ LAN-এ ঢুকবে না (port forward বাদে, Lab 9)।
- নির্দিষ্ট ক্ষতিকর IP block।
- পারফরম্যান্সের জন্য FastTrack।

@objectives
- Interface list (LAN/WAN) দিয়ে rule লেখা
- Connection state ব্যবহার
- Input chain: router রক্ষা
- Forward chain: LAN রক্ষা
- Address list (admins, blocked)
- FastTrack
- Counter, log ও rule order যাচাই

@requirements
- Lab 2-এর Office-GW (bridge-lan, ether1 WAN, NAT), interface list LAN = bridge-lan, WAN = ether1
- Admin PC 192.168.88.10 (DHCP static lease বা হাতে)
- বাইরের পরীক্ষার জন্য mobile data-র phone বা আরেকটা router
- **Safe Mode চালু রেখে কাজ করুন**

@topology
Internet → ether1 (WAN) → Office-GW → bridge-lan (LAN) → Admin PC ও staff PC।

@table
# | Chain | Match | Action | উদ্দেশ্য
0 | forward | established, related | fasttrack-connection | দ্রুত forwarding
1 | input | established, related, untracked | accept | উত্তর traffic
2 | input | invalid | drop | ভাঙা packet
3 | input | protocol icmp | accept | ping/PMTU
4 | input | src-address-list=admins, tcp 8291,22 | accept | management
5 | input | in-interface-list=LAN, udp/tcp 53, udp 67 | accept | DNS, DHCP
6 | input | everything else | drop | router রক্ষা
7 | forward | established, related, untracked | accept | উত্তর traffic
8 | forward | invalid | drop | ভাঙা packet
9 | forward | src-address-list=blocked বা dst | drop | ক্ষতিকর IP
10 | forward | in WAN, connection-nat-state=!dstnat | drop | বাইরে থেকে নতুন connection
11 | forward | in LAN out WAN | accept | internet

@step Interface list ও পুরনো rule পরিষ্কার
#purpose
Interface-এর নাম নয়, list দিয়ে rule লিখলে PPPoE বা দ্বিতীয় ISP যোগ করলেও rule বদলাতে হয় না।
#config
**Safe Mode চালু করুন (Ctrl+X)।**
[[term title="Office-GW - preparation"]]
[rahman@Office-GW] <SAFE> /interface list member print
Columns: LIST, INTERFACE
# LIST  INTERFACE
0 LAN   bridge-lan
1 WAN   ether1
[rahman@Office-GW] <SAFE> /ip firewall filter print
[rahman@Office-GW] <SAFE> /ip firewall filter remove [find]
[[/term]]
#explain
Lab 2-এর অস্থায়ী DNS-drop rule মুছে ফেলছি, কারণ নিচের input chain সেটা ঢেকে দেবে।
#expected
Filter rule খালি।

@step Admin address list
#purpose
Management শুধু নির্দিষ্ট IP থেকে। List-এ IP যোগ/বাদ দিলেই হয়, rule বদলাতে হয় না।
#config
[[term title="Office-GW - address lists"]]
[rahman@Office-GW] <SAFE> /ip firewall address-list add list=admins address=192.168.88.10 comment="Rahman PC"
[rahman@Office-GW] <SAFE> /ip firewall address-list add list=admins address=192.168.88.11 comment="IT laptop"
[rahman@Office-GW] <SAFE> /ip firewall address-list add list=blocked address=198.51.100.66 comment="malware C2 - reported"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-08-c-address-list.svg" alt="Winbox Firewall Address Lists tab, new entry in admins list" loading="lazy"><figcaption>Winbox: <strong>IP → Firewall → Address Lists → +</strong> → Name <em>admins</em>, Address → OK।</figcaption></figure>
#explain
Address list-এ single IP, subnet, range বা DNS নাম (যেমন `example.com`) রাখা যায়; DNS নাম হলে router নিজে IP আপডেট রাখে।
#expected
দুটো list: admins, blocked।

@step Input chain: router রক্ষা
#purpose
Router-এ কী কী ঢুকতে পারবে তা স্পষ্টভাবে বলা, বাকি সব বন্ধ।
#config
[[term title="Office-GW - input chain"]]
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input connection-state=established,related,untracked action=accept comment="input: accept established,related,untracked"
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input connection-state=invalid action=drop comment="input: drop invalid"
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input protocol=icmp action=accept comment="input: accept ICMP"
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input src-address-list=admins protocol=tcp dst-port=8291,22 action=accept comment="input: admins winbox/ssh"
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input in-interface-list=LAN protocol=udp dst-port=53,67 action=accept comment="input: LAN DNS + DHCP"
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input in-interface-list=LAN protocol=tcp dst-port=53 action=accept comment="input: LAN DNS tcp"
[rahman@Office-GW] <SAFE> /ip firewall filter add chain=input action=drop log=yes log-prefix="IN-DROP" comment="input: drop everything else"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-08-a-input-rule.svg" alt="Winbox new firewall rule chain input, connection state established related untracked" loading="lazy"><figcaption>Winbox: <strong>IP → Firewall → Filter Rules → +</strong> → Chain <em>input</em>, Connection State ✓established ✓related ✓untracked, <strong>Action</strong> tab → accept।</figcaption></figure>
এখন Admin PC থেকে নতুন Winbox session খুলে দেখুন কাজ করছে। তারপর Safe Mode বন্ধ করুন।
#explain
- প্রথম rule-এ বেশিরভাগ packet শেষ হয়, তাই CPU কম লাগে।
- শেষের drop rule-এ `log=yes` শুধু শুরুতে দিন; পরে বন্ধ করুন, নাহলে log ভরে যায়।
- Admin PC 192.168.88.10 ছাড়া অন্য PC থেকে Winbox এখন কাজ করবে না (MAC Winbox Lab 1-এ LAN-এ সীমিত, সেটা আলাদা)।
#expected
বাইরে থেকে router-এর port 8291, 22, 53 বন্ধ; LAN PC-র DNS ও DHCP চলে।

@step Forward chain: LAN রক্ষা
#purpose
Router-এর মধ্য দিয়ে কী যাবে তা নিয়ন্ত্রণ। মূল নিয়ম: ভেতর থেকে শুরু হওয়া connection অনুমোদিত, বাইরে থেকে নতুন connection বন্ধ (port-forward ছাড়া)।
#config
[[term title="Office-GW - forward chain"]]
[rahman@Office-GW] > /ip firewall filter add chain=forward connection-state=established,related,untracked action=accept comment="fwd: accept established,related,untracked"
[rahman@Office-GW] > /ip firewall filter add chain=forward connection-state=invalid action=drop comment="fwd: drop invalid"
[rahman@Office-GW] > /ip firewall filter add chain=forward dst-address-list=blocked action=drop comment="fwd: drop to blocked list"
[rahman@Office-GW] > /ip firewall filter add chain=forward src-address-list=blocked action=drop comment="fwd: drop from blocked list"
[rahman@Office-GW] > /ip firewall filter add chain=forward in-interface-list=WAN connection-state=new connection-nat-state=!dstnat action=drop comment="fwd: drop new from WAN not port-forwarded"
[rahman@Office-GW] > /ip firewall filter add chain=forward in-interface-list=LAN out-interface-list=WAN action=accept comment="fwd: LAN to internet"
[[/term]]
#explain
- `connection-nat-state=!dstnat` → Lab 9-এ যে port forward করব (dst-nat) সেগুলো ছাড়া বাইরের সব নতুন connection বন্ধ।
- শেষে forward-এ default policy accept; চাইলে শেষে `chain=forward action=drop` দিয়ে "whitelist" বানানো যায়, কিন্তু তখন সব প্রয়োজনীয় পথ আগে খুলতে হবে।
#expected
PC থেকে internet চলে, blocked IP-তে যাওয়া যায় না।

@step FastTrack যোগ করে উপরে সরানো
#purpose
FastTrack established connection-এর packet firewall/queue-র বেশিরভাগ ধাপ এড়িয়ে পাঠায়; ছোট router-এ throughput কয়েক গুণ বাড়ে।
#config
[[term title="Office-GW - fasttrack"]]
[rahman@Office-GW] > /ip firewall filter add chain=forward connection-state=established,related action=fasttrack-connection hw-offload=yes comment="fwd: fasttrack" place-before=0
[rahman@Office-GW] > /ip firewall filter print stats
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-08-b-rule-list.svg" alt="Winbox Firewall Filter Rules list with fasttrack, input and forward rules" loading="lazy"><figcaption>Winbox <strong>Filter Rules</strong>: rule-গুলো mouse দিয়ে টেনে ক্রম বদলানো যায়; Packets কলামে প্রতিটা rule-এর hit।</figcaption></figure>
#explain
- `place-before=0` → rule তালিকার একদম উপরে বসে।
- FastTrack-এর পরেও "accept established" rule লাগে, কারণ প্রতিটা connection-এর প্রথম কিছু packet সাধারণ পথে যায়।
- **সতর্কতা:** FastTrack করা traffic simple queue ও mangle এড়িয়ে যায়। Lab 10-এ queue দিলে fasttrack বন্ধ বা সীমিত করতে হবে।
#expected
Rule 0 fasttrack, তার bytes দ্রুত বাড়ে।

@step নির্দিষ্ট website block (TLS host)
#purpose
Office সময়ে কিছু site বন্ধ রাখার চাহিদা প্রায়ই আসে। HTTPS-এ website-এর নাম TLS handshake-এর SNI-তে দেখা যায়।
#config
[[term title="Office-GW - block a site"]]
[rahman@Office-GW] > /ip firewall filter add chain=forward in-interface-list=LAN protocol=tcp dst-port=443 tls-host=*tiktok.com action=reject reject-with=tcp-reset comment="block tiktok" place-before=[find comment="fwd: accept established,related,untracked"]
[[/term]]
#explain
- `tls-host` শুধু নতুন connection-এর প্রথম packet-এ কাজ করে, তাই established-accept-এর **আগে** বসাতে হয়।
- QUIC (UDP 443) দিয়ে browser bypass করতে পারে; সাথে `protocol=udp dst-port=443 action=drop` দিন।
- বড় পরিসরে DNS-ভিত্তিক filter (যেমন static DNS বা নিরাপদ DNS) বেশি কার্যকর।
#expected
PC-তে tiktok.com খোলে না।

@step বাইরে থেকে পরীক্ষা ও log দেখা
#purpose
প্রমাণ করা যে firewall কাজ করছে।
#config
Mobile data-র phone থেকে WAN IP-তে Winbox/SSH চেষ্টা করুন, তারপর:
[[term title="Office-GW - log and counters"]]
[rahman@Office-GW] > /log print where message~"IN-DROP"
nov/08 14:12:01 firewall,info IN-DROP input: in:ether1 out:(unknown 0), proto TCP (SYN), 37.111.200.9:51544->203.0.113.18:8291, len 60
[rahman@Office-GW] > /ip firewall filter print stats where chain=input
Columns: CHAIN, ACTION, BYTES, PACKETS
#  CHAIN  ACTION  BYTES      PACKETS
1  input  accept  9 821 330  88 213
2  input  drop    61 440     1 024
3  input  accept  24 960     312
4  input  accept  1 203 774  1 420
5  input  accept  2 309 112  25 110
6  input  drop    2 934 812  48 905
[rahman@Office-GW] > /ip firewall filter set [find comment="input: drop everything else"] log=no
[[/term]]
#explain
- Rule 6-এর packet = দরজায় ধাক্কা খাওয়া আক্রমণ।
- Counter শূন্য করতে `/ip firewall filter reset-counters-all`।
#expected
বাইরে থেকে Winbox connect হয় না, log-এ IN-DROP।

@verify
[[term title="Verification"]]
[rahman@Office-GW] > /ip firewall filter print where chain=input
[rahman@Office-GW] > /ip firewall connection print count-only
412
[rahman@Office-GW] > /ip firewall connection print where dst-address~":8291"
[[/term]]
- Admin PC থেকে Winbox চলে; অন্য LAN PC থেকে চলে না।
- LAN PC-তে internet, DNS, DHCP স্বাভাবিক।
- বাইরে থেকে nmap/port scan-এ শুধু ICMP সাড়া দেয়।

@trouble
Problem | Cause | Fix
নিজেকে lock out | admins list-এ নিজের IP নেই / Safe Mode বন্ধ | MAC Winbox দিয়ে ঢুকে rule disable; সবসময় Safe Mode
LAN-এ DNS কাজ করে না | input-এ LAN DNS accept নেই বা drop-এর পরে | Rule order ঠিক করুন
Internet ধীর হয়ে গেছে | FastTrack নেই, ছোট CPU | fasttrack rule উপরে
Queue কাজ করছে না | FastTrack queue এড়িয়ে যাচ্ছে | Lab 10 দেখুন, fasttrack সীমিত করুন
VPN/port forward বন্ধ হয়ে গেছে | input/forward-এ allow নেই | Lab 9, 12-এর rule যোগ করুন drop-এর আগে

@summary
Interface list ও address list বানিয়ে, connection state ব্যবহার করে input chain-এ router এবং forward chain-এ LAN রক্ষা করলাম, FastTrack দিয়ে গতি বাড়ালাম, TLS host দিয়ে site block করলাম এবং log ও counter দিয়ে যাচাই করলাম।

@outcomes
- Input, forward, output chain-এর পার্থক্য ব্যাখ্যা করতে পারবেন
- Connection state দিয়ে stateful firewall লিখতে পারবেন
- Address list দিয়ে management ও blocking পরিচালনা করতে পারবেন
- Rule order ও counter দিয়ে troubleshooting করতে পারবেন

@practice
1. SSH brute force ধরতে "port knocking" বা stage-ভিত্তিক address list (ssh_stage1 → blacklist, timeout 1d) বানান।
2. Raw table-এ bogon (যেমন 10.0.0.0/8 WAN থেকে) drop করে CPU বাঁচান।
3. Office সময়ের বাইরে (time=18h-9h) social media allow করার rule বানান।

@seo
description: MTCNA Lab 8 বাংলায়: MikroTik firewall filter input forward chain, connection tracking, address list, fasttrack, tls-host block ও log – RouterOS v7 Winbox ও CLI step-by-step।
keywords: MikroTik firewall, MikroTik input chain, forward chain, connection state, address list, fasttrack, tls-host block, MTCNA firewall lab bangla
LAB,
];
