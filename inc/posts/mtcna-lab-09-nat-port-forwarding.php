<?php
return [
    'title'   => 'MTCNA Lab 9: NAT – Masquerade vs Src-NAT, Port Forwarding (CCTV DVR ও Web Server) ও Hairpin NAT',
    'cat'     => 'mtcna',
    'date'    => '2026-11-09',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcna-lab-09-nat-port-forwarding.svg',
    'summary' => 'Static public IP-তে src-nat, CCTV DVR ও web server-এর জন্য dst-nat port forwarding, firewall-এ dstnat অনুমতি, office-এর ভেতর থেকে public IP দিয়ে ঢোকার hairpin NAT এবং connection table দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
**NAT** (Network Address Translation) packet-এর address বদলায়। MikroTik-এ দুটো chain:

Chain | কখন | কী বদলায় | ব্যবহার
srcnat | packet router থেকে বের হওয়ার আগে | source address | LAN-কে internet দেওয়া (masquerade/src-nat)
dstnat | packet router-এ ঢোকার পরপরই | destination address | port forwarding (বাইরে থেকে ভেতরের server)

Lab 2-এ masquerade দিয়েছিলাম। এখন office-এর static public IP, CCTV DVR ও web server বাইরে থেকে দেখানো শিখব।

@scenario
ISP office-কে একটা static block দিয়েছে: **203.0.113.10/29** (gateway 203.0.113.9)। চাহিদা:

- সব staff 203.0.113.10 দিয়ে internet-এ যাবে।
- মালিক phone থেকে **203.0.113.10:8000**-এ CCTV দেখবেন (DVR 192.168.88.50:8000)।
- Company website **203.0.113.10:80/443** → web server 192.168.88.60।
- Office-এর ভেতর থেকেও কেউ 203.0.113.10 দিয়ে CCTV খুললে কাজ করবে (hairpin)।

@objectives
- Masquerade ও src-nat-এর পার্থক্য
- Static IP-তে src-nat
- dst-nat দিয়ে port forwarding (port বদলানো সহ)
- Firewall-এ dstnat connection অনুমতি
- Hairpin NAT
- Connection table পড়া

@requirements
- Lab 8-এর firewall-সহ Office-GW (forward chain-এ `connection-nat-state=!dstnat` rule)
- LAN-এ একটা server বা PC যাতে web server/অন্য service চলে (পরীক্ষার জন্য)
- বাইরে থেকে পরীক্ষার জন্য mobile data

@topology
Internet → ether1 203.0.113.10/29 → Office-GW → bridge-lan 192.168.88.0/24 → DVR .50, Web server .60, PC-রা।

@table
Service | Public | Private | Protocol
Internet (all LAN) | 203.0.113.10 | 192.168.88.0/24 | src-nat
CCTV DVR | 203.0.113.10:8000 | 192.168.88.50:8000 | tcp
DVR mobile app | 203.0.113.10:37777 | 192.168.88.50:37777 | tcp
Web server | 203.0.113.10:80, 443 | 192.168.88.60:80, 443 | tcp
SSH to server (port changed) | 203.0.113.10:2222 | 192.168.88.60:22 | tcp

@step Static IP-তে src-nat
#purpose
Masquerade প্রতিটা packet-এ interface-এর IP খোঁজে, IP বদলালে connection পরিষ্কার করে; dynamic IP-তে এটা দরকার। Static IP-তে `src-nat` একটু হালকা ও নির্দিষ্ট।
#config
[[term title="Office-GW - static WAN and src-nat"]]
[rahman@Office-GW] > /ip dhcp-client disable [find interface=ether1]
[rahman@Office-GW] > /ip address add address=203.0.113.10/29 interface=ether1 comment="ISP static"
[rahman@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=203.0.113.9
[rahman@Office-GW] > /ip firewall nat set [find comment="LAN to internet"] action=src-nat to-addresses=203.0.113.10
[rahman@Office-GW] > /ip firewall nat print
Columns: CHAIN, ACTION, SRC-ADDRESS, OUT-INTERFACE-LIST, TO-ADDRESSES
# CHAIN   ACTION   SRC-ADDRESS      OUT-INTERFACE-LIST  TO-ADDRESSES
0 srcnat  src-nat  192.168.88.0/24  WAN                 203.0.113.10
[[/term]]
#explain
Type | কখন ব্যবহার
masquerade | DHCP/PPPoE WAN, IP বদলায়
src-nat to-addresses= | static IP; একাধিক public IP থাকলে নির্দিষ্ট PC-কে নির্দিষ্ট IP দেওয়া যায়
netmap | পুরো subnet 1:1 map (যেমন 192.168.88.0/29 ↔ 203.0.113.8/29)
#expected
`whatismyip` site-এ 203.0.113.10 দেখায়।

@step CCTV DVR-এর জন্য dst-nat
#purpose
বাইরে থেকে 203.0.113.10:8000-এ আসা connection-এর destination বদলে DVR-এ পাঠানো।
#config
[[term title="Office-GW - port forward DVR"]]
[rahman@Office-GW] > /ip firewall nat add chain=dstnat dst-address=203.0.113.10 protocol=tcp dst-port=8000 action=dst-nat to-addresses=192.168.88.50 to-ports=8000 comment="DVR web"
[rahman@Office-GW] > /ip firewall nat add chain=dstnat dst-address=203.0.113.10 protocol=tcp dst-port=37777 action=dst-nat to-addresses=192.168.88.50 to-ports=37777 comment="DVR app"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-09-a-dstnat.svg" alt="Winbox Firewall NAT new dstnat rule to DVR 192.168.88.50 port 8000" loading="lazy"><figcaption>Winbox: <strong>IP → Firewall → NAT → +</strong> → Chain <em>dstnat</em>, Dst. Address, Protocol <em>tcp</em>, Dst. Port; <strong>Action</strong> tab → dst-nat, To Addresses, To Ports।</figcaption></figure>
#explain
- `dst-address=203.0.113.10` দেওয়া জরুরি; নাহলে LAN থেকে যেকোনো site-এর port 8000-এ যাওয়া traffic-ও DVR-এ চলে যাবে।
- Dynamic IP-তে `dst-address` না দিয়ে `in-interface-list=WAN` দিন (তখন hairpin-এর জন্য আলাদা কৌশল লাগে, নিচে)।
- DVR-এর gateway অবশ্যই 192.168.88.1 হতে হবে, নাহলে উত্তর অন্য পথে যায়।
#expected
Mobile data থেকে http://203.0.113.10:8000 DVR login page খোলে।

@step Web server ও port বদলানো (2222 → 22)
#purpose
একসাথে কয়েকটা port, এবং বাইরের port আলাদা রেখে ভেতরের standard port ব্যবহার (SSH-এ bot কম আসে)।
#config
[[term title="Office-GW - port forward web and SSH"]]
[rahman@Office-GW] > /ip firewall nat add chain=dstnat dst-address=203.0.113.10 protocol=tcp dst-port=80,443 action=dst-nat to-addresses=192.168.88.60 comment="web server"
[rahman@Office-GW] > /ip firewall nat add chain=dstnat dst-address=203.0.113.10 protocol=tcp dst-port=2222 src-address-list=admins-remote action=dst-nat to-addresses=192.168.88.60 to-ports=22 comment="ssh to web server"
[rahman@Office-GW] > /ip firewall address-list add list=admins-remote address=37.111.200.0/24 comment="Rahman home ISP"
[[/term]]
#explain
- `to-ports` না দিলে মূল port-ই থাকে (80→80, 443→443)।
- SSH শুধু নির্দিষ্ট বাইরের IP থেকে (`src-address-list`) — port forward-এও নিরাপত্তা ভুলবেন না।
#expected
http://203.0.113.10 website দেখায়।

@step Firewall-এ dstnat অনুমতি যাচাই
#purpose
NAT শুধু address বদলায়; packet যেতে দেবে কিনা firewall ঠিক করে।
#config
[[term title="Office-GW - forward rule check"]]
[rahman@Office-GW] > /ip firewall filter print where chain=forward
Columns: CHAIN, ACTION, CONNECTION-STATE, CONNECTION-NAT-STATE, IN-INTERFACE-LIST
#  CHAIN    ACTION                CONNECTION-STATE              CONNECTION-NAT-STATE  IN-INTERFACE-LIST
0  forward  fasttrack-connection  established,related
7  forward  accept                established,related,untracked
8  forward  drop                  invalid
11 forward  drop                  new                           !dstnat               WAN
[[/term]]
#explain
Lab 8-এর rule 11 বলে: WAN থেকে নতুন connection drop, **যদি না সেটা dstnat হয়ে থাকে**। তাই port forward আলাদা accept rule ছাড়াই চলে, অথচ অন্য সব বন্ধ।
> tip: নিরাপত্তা আরও কঠোর করতে চাইলে `!dstnat` drop-এর বদলে প্রতিটা server-এর জন্য নির্দিষ্ট accept rule দিন, তারপর সব drop।
#expected
শুধু forward করা port বাইরে থেকে খোলা।

@step Hairpin NAT: ভেতর থেকে public IP দিয়ে ঢোকা
#purpose
Office-এর PC থেকে 203.0.113.10:8000 খুললে packet DVR-এ যায় কিন্তু DVR সরাসরি PC-কে উত্তর দেয় (একই LAN), PC সেই উত্তর চেনে না। Hairpin NAT source-ও বদলে router-এর মধ্য দিয়ে উত্তর ফেরায়।
#config
[[term title="Office-GW - hairpin NAT"]]
[rahman@Office-GW] > /ip firewall nat add chain=srcnat src-address=192.168.88.0/24 dst-address=192.168.88.0/24 out-interface=bridge-lan action=masquerade comment="hairpin NAT" place-before=0
[[/term]]
#explain
- Rule-টা বলে: LAN থেকে LAN-এ যাওয়া traffic যা router দিয়ে যাচ্ছে (কারণ dst-nat হয়েছে), তার source router-এর IP দিয়ে বদলাও।
- বিকল্প: DNS static entry দিয়ে ভেতরে `cctv.office.com` → 192.168.88.50 (split DNS), তখন hairpin লাগে না।
#expected
Office PC থেকে http://203.0.113.10:8000 খোলে।

@step Connection table দিয়ে যাচাই
#purpose
NAT ঠিকমতো হচ্ছে কিনা, কে কোথায় যুক্ত, দেখা।
#config
[[term title="Office-GW - connections"]]
[rahman@Office-GW] > /ip firewall connection print where dst-address~":8000"
Flags: S - SEEN-REPLY; A - ASSURED; C - CONFIRMED; d - DSTNAT; s - SRCNAT
Columns: PROTOCOL, SRC-ADDRESS, DST-ADDRESS, REPLY-SRC-ADDRESS, TCP-STATE
     PROTOCOL  SRC-ADDRESS         DST-ADDRESS        REPLY-SRC-ADDRESS   TCP-STATE
0 SACd tcp     37.111.200.9:51544  203.0.113.10:8000  192.168.88.50:8000  established
[rahman@Office-GW] > /ip firewall nat print stats
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-09-b-connections.svg" alt="Winbox Firewall Connections tab showing dstnat connection to DVR" loading="lazy"><figcaption>Winbox: <strong>IP → Firewall → Connections</strong>: d flag = dstnat, Reply Src. = আসল server।</figcaption></figure>
#explain
- **reply-src-address** দেখায় NAT-এর পরে আসল server কে।
- NAT stats-এ প্রতিটা rule-এর packet সংখ্যা দেখে বোঝা যায় rule match হচ্ছে কিনা।
#expected
Phone-এর connection d flag-সহ দেখা যায়।

@verify
[[term title="Verification"]]
[rahman@Office-GW] > /ip firewall nat print
Columns: CHAIN, ACTION, PROTOCOL, DST-PORT, TO-ADDRESSES, TO-PORTS, COMMENT
# CHAIN   ACTION      PROTOCOL  DST-PORT  TO-ADDRESSES   TO-PORTS  COMMENT
0 srcnat  masquerade                                              hairpin NAT
1 srcnat  src-nat                         203.0.113.10            LAN to internet
2 dstnat  dst-nat     tcp       8000      192.168.88.50  8000      DVR web
3 dstnat  dst-nat     tcp       37777     192.168.88.50  37777     DVR app
4 dstnat  dst-nat     tcp       80,443    192.168.88.60            web server
5 dstnat  dst-nat     tcp       2222      192.168.88.60  22        ssh to web server
[[/term]]
- বাইরে থেকে 8000, 37777, 80, 443 খোলা; 8291 বন্ধ।
- ভেতর থেকেও public IP দিয়ে DVR খোলে।
- Online port checker-এ শুধু forward করা port open।

@trouble
Problem | Cause | Fix
বাইরে থেকে খোলে না, counter 0 | ISP CGNAT (WAN IP private 100.64.x.x) বা ISP port block | ISP থেকে public IP নিন; WAN IP মিলিয়ে দেখুন
Counter বাড়ে কিন্তু খোলে না | Server-এর gateway ভুল বা server firewall | Server-এর gateway 192.168.88.1, Windows firewall allow
ভেতর থেকে public IP দিয়ে খোলে না | Hairpin নেই | Hairpin rule বা split DNS
LAN-এর সব port 80 traffic server-এ যাচ্ছে | dstnat rule-এ dst-address/in-interface নেই | `dst-address=203.0.113.10` দিন
Port forward বন্ধ হয়ে গেল firewall দেওয়ার পরে | forward chain-এ dstnat অনুমতি নেই | `connection-nat-state=!dstnat` drop rule বা explicit accept

@summary
Static IP-তে src-nat, DVR, web ও SSH-এর জন্য dst-nat (port বদলানো সহ), firewall-এ dstnat অনুমতি, hairpin NAT এবং connection table দিয়ে যাচাই শিখলাম।

@outcomes
- srcnat ও dstnat chain-এর কাজ ব্যাখ্যা করতে পারবেন
- নিরাপদ port forwarding করতে পারবেন
- Hairpin NAT ও split DNS-এর পার্থক্য বুঝবেন
- NAT সমস্যা connection table দিয়ে নির্ণয় করতে পারবেন

@practice
1. /29 block-এর দ্বিতীয় IP 203.0.113.11 শুধু web server-এর জন্য রাখুন: ঐ IP-তে dst-nat এবং server-এর outgoing src-nat ঐ IP দিয়ে।
2. Dynamic IP-তে port forward + DDNS (`/ip cloud set ddns-enabled=yes`) দিয়ে নাম ব্যবহার করুন।
3. `netmap` দিয়ে একটা lab subnet পুরোটা আরেক subnet-এ map করুন।

@seo
description: MTCNA Lab 9 বাংলায়: MikroTik NAT masquerade vs src-nat, dst-nat port forwarding CCTV DVR ও web server, hairpin NAT, connection table – RouterOS v7 Winbox ও CLI।
keywords: MikroTik port forwarding, MikroTik dst-nat, MikroTik hairpin NAT, masquerade vs src-nat, CCTV DVR port forward MikroTik, MTCNA NAT lab bangla
LAB,
];
