<?php
return [
    'title'   => 'MTCNA Lab 2: Small Office Internet Setup – Bridge, DHCP Client, DHCP Server, DNS, NAT ও NTP',
    'cat'     => 'mtcna',
    'date'    => '2026-11-02',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcna-lab-02-internet-access-setup.svg',
    'summary' => 'Lab 1-এর secure router-কে internet gateway বানানো: LAN bridge, WAN DHCP client (static ও PPPoE বিকল্পসহ), DHCP Setup wizard, DNS cache, masquerade NAT এবং NTP time sync – CLI ও Winbox-এ।',
    'lab'     => <<<'LAB'
@overview
MTCNA-র প্রথম module-এর দ্বিতীয় অংশ: router-কে internet-এর সাথে যুক্ত করে LAN-কে internet দেওয়া। এখানে পাঁচটা building block শিখব যা প্রায় প্রতিটা MikroTik deployment-এ লাগে: **bridge, DHCP client, DHCP server, DNS, NAT**। শেষে NTP দিয়ে সঠিক সময় সেট করব, কারণ log ও certificate-এর জন্য সঠিক সময় জরুরি।

@scenario
Lab 1-এর Office-GW এখন office-এ বসানো হবে। ISP ether1-এ DHCP দিয়ে IP দেয়। ether2–ether5-এ office switch, PC ও printer থাকবে। সব device নিজে থেকে IP পাবে এবং internet চলবে।

@objectives
- bridge-lan তৈরি করে ether2–ether5 যোগ করা, management IP bridge-এ সরানো
- WAN-এ DHCP client (এবং static IP / PPPoE client বিকল্প)
- DHCP Setup wizard দিয়ে DHCP server
- DNS cache চালু করা
- Masquerade NAT
- Time zone ও NTP client

@requirements
- Lab 1 শেষ করা router (identity, user, interface list LAN/WAN)
- ISP connection বা আরেকটা router যেটা DHCP দেয় (lab-এ home router-ও চলবে)
- ১–২টা PC

@topology
ether1 → ISP। ether2–ether5 → bridge-lan → office switch → PC/laptop।

@table
Interface | Role | Address | Interface list
ether1 | WAN | DHCP client | WAN
bridge-lan (ether2–5) | LAN | 192.168.88.1/24 | LAN
DHCP pool | Clients | 192.168.88.10–192.168.88.254 | lease 1d
DNS | Router cache | upstream 8.8.8.8, 1.1.1.1 | clients use 192.168.88.1
NTP | Time | bd.pool.ntp.org, time.google.com | Asia/Dhaka

@step LAN bridge তৈরি ও port যোগ
#purpose
Bridge কয়েকটা port-কে একটা Layer 2 network বানায়, ঠিক switch-এর মতো। IP দেওয়া হয় bridge-এ, আলাদা port-এ নয়।
#config
**Safe Mode চালু করুন** (Ctrl+X), কারণ আমরা management IP সরাব।
[[term title="Office-GW - bridge-lan"]]
[rahman@Office-GW] <SAFE> /interface bridge add name=bridge-lan comment="Office LAN"
[rahman@Office-GW] <SAFE> /interface bridge port add bridge=bridge-lan interface=ether2
[rahman@Office-GW] <SAFE> /interface bridge port add bridge=bridge-lan interface=ether3
[rahman@Office-GW] <SAFE> /interface bridge port add bridge=bridge-lan interface=ether4
[rahman@Office-GW] <SAFE> /interface bridge port add bridge=bridge-lan interface=ether5
[rahman@Office-GW] <SAFE> /ip address set [find address="192.168.88.1/24"] interface=bridge-lan
[rahman@Office-GW] <SAFE> /interface list member set [find interface=ether2] interface=bridge-lan
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-02-a-bridge-port.svg" alt="Winbox Bridge Ports tab, New Bridge Port ether4 to bridge-lan" loading="lazy"><figcaption>Winbox: <strong>Bridge → Bridge tab → +</strong> (Name bridge-lan), তারপর <strong>Ports → +</strong> → Interface, Bridge → OK। প্রতিটা port-এর জন্য একবার।</figcaption></figure>
Connection ঠিক থাকলে Safe Mode বন্ধ করুন (Ctrl+X)।
#explain
- Hardware Offload (H flag) থাকলে switch chip নিজেই frame পাঠায়, CPU-তে চাপ পড়ে না।
- IP port থেকে bridge-এ সরানো হলো; নাহলে ether2 bridge-এর সদস্য হওয়ার পর IP কাজ করত না।
- LAN interface list-এ এখন ether2-এর জায়গায় bridge-lan।
#expected
`/interface bridge port print`-এ চারটা port, H flag সহ।

@step WAN-এ DHCP client
#purpose
ISP থেকে WAN IP, default gateway ও (চাইলে) DNS নেওয়া।
#config
[[term title="Office-GW - WAN DHCP client"]]
[rahman@Office-GW] > /ip dhcp-client add interface=ether1 use-peer-dns=no use-peer-ntp=no add-default-route=yes comment="ISP"
[rahman@Office-GW] > /ip dhcp-client print
Columns: INTERFACE, USE-PEER-DNS, ADD-DEFAULT-ROUTE, STATUS, ADDRESS
# INTERFACE  USE-PEER-DNS  ADD-DEFAULT-ROUTE  STATUS  ADDRESS
0 ether1     no            yes                bound   203.0.113.18/24
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-02-b-dhcp-client.svg" alt="Winbox IP DHCP Client, New DHCP Client on ether1" loading="lazy"><figcaption>Winbox: <strong>IP → DHCP Client → +</strong> → Interface <em>ether1</em>, Use Peer DNS ✗, Add Default Route <em>yes</em> → OK।</figcaption></figure>
ISP যদি **static IP** বা **PPPoE** দেয়, তাহলে DHCP client-এর বদলে:
[[term title="Office-GW - alternatives (choose one)"]]
[rahman@Office-GW] > /ip address add address=203.0.113.18/29 interface=ether1
[rahman@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=203.0.113.17
[rahman@Office-GW] > /interface pppoe-client add name=pppoe-isp interface=ether1 user=office123 password=isppass add-default-route=yes use-peer-dns=no disabled=no
[[/term]]
#explain
- `add-default-route=yes` → ISP-র gateway-তে 0.0.0.0/0 route নিজে বসে।
- `use-peer-dns=no` → আমরা নিজের DNS ঠিক করব।
- PPPoE ব্যবহার করলে NAT-এর out-interface হবে `pppoe-isp`, আর WAN list-এ pppoe-isp যোগ করতে হবে।
#expected
Status **bound**, `/ip route print`-এ `DAd 0.0.0.0/0` route।

@step DHCP Setup wizard দিয়ে DHCP server
#purpose
PC-গুলো নিজে থেকে IP, gateway ও DNS পাবে। Winbox-এর wizard ৬টা প্রশ্নে pool, server ও network তিনটাই তৈরি করে।
#config
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-02-c-dhcp-setup.svg" alt="Winbox IP DHCP Server, DHCP Setup wizard on bridge-lan" loading="lazy"><figcaption>Winbox: <strong>IP → DHCP Server → DHCP Setup</strong> → Interface <em>bridge-lan</em> → Next … শেষ পর্যন্ত।</figcaption></figure>
CLI-তে একই কাজ (wizard যা তৈরি করে):
[[term title="Office-GW - DHCP server"]]
[rahman@Office-GW] > /ip pool add name=dhcp-lan ranges=192.168.88.10-192.168.88.254
[rahman@Office-GW] > /ip dhcp-server add name=dhcp-lan interface=bridge-lan address-pool=dhcp-lan lease-time=1d
[rahman@Office-GW] > /ip dhcp-server network add address=192.168.88.0/24 gateway=192.168.88.1 dns-server=192.168.88.1 comment="Office LAN"
[[/term]]
#explain
- **pool** → কোন range থেকে IP দেবে (.2–.9 রাখলাম printer/server-এর static IP-র জন্য)।
- **dhcp-server** → কোন interface-এ চলবে।
- **network** → client-কে কী gateway, DNS, domain দেবে।
- Wizard-এ "DHCP Relay" প্রশ্ন এলে 0.0.0.0 রাখুন।
#expected
`/ip dhcp-server print`-এ dhcp-lan, interface bridge-lan।

@step DNS cache চালু
#purpose
Router নিজে DNS query cache করবে, ফলে website দ্রুত খুলবে এবং upstream DNS বদলাতে চাইলে শুধু router-এ বদলালেই হবে।
#config
[[term title="Office-GW - DNS"]]
[rahman@Office-GW] > /ip dns set servers=8.8.8.8,1.1.1.1 allow-remote-requests=yes cache-size=4096KiB
[rahman@Office-GW] > /ip dns static add name=router.lan address=192.168.88.1
[rahman@Office-GW] > /ip dns print
                      servers: 8.8.8.8,1.1.1.1
        allow-remote-requests: yes
                   cache-size: 4096KiB
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-02-d-dns.svg" alt="Winbox IP DNS settings, servers and Allow Remote Requests" loading="lazy"><figcaption>Winbox: <strong>IP → DNS</strong> → Servers, <em>Allow Remote Requests</em> ✓ → OK।</figcaption></figure>
#explain
- `allow-remote-requests=yes` → LAN-এর PC router-কে DNS server হিসেবে ব্যবহার করতে পারবে।
- **সতর্কতা:** এটা চালু করলে WAN থেকেও port 53 খোলা থাকে যতক্ষণ না firewall দিই। Lab 8-এ input firewall দিয়ে বন্ধ করব; ততক্ষণ নিচের quick rule দিন:
[[term title="Office-GW - temporary DNS protection"]]
[rahman@Office-GW] > /ip firewall filter add chain=input in-interface-list=WAN protocol=udp dst-port=53 action=drop comment="no open resolver"
[rahman@Office-GW] > /ip firewall filter add chain=input in-interface-list=WAN protocol=tcp dst-port=53 action=drop
[[/term]]
- DNS static entry → local নাম (router.lan, nas.lan) দেওয়া যায়।
#expected
Router থেকে `:resolve google.com` IP ফেরত দেয়।

@step Masquerade NAT দিয়ে internet শেয়ার
#purpose
LAN-এর private address (192.168.88.x) internet-এ route হয় না। Masquerade প্রতিটা packet-এর source WAN IP দিয়ে বদলে দেয়।
#config
[[term title="Office-GW - NAT"]]
[rahman@Office-GW] > /ip firewall nat add chain=srcnat src-address=192.168.88.0/24 out-interface-list=WAN action=masquerade comment="LAN to internet"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-02-e-nat.svg" alt="Winbox IP Firewall NAT, new srcnat masquerade rule" loading="lazy"><figcaption>Winbox: <strong>IP → Firewall → NAT → +</strong> → Chain <em>srcnat</em>, Out. Interface (বা Out. Interface List WAN), <strong>Action</strong> tab → <em>masquerade</em>।</figcaption></figure>
#explain
- `out-interface-list=WAN` → পরে PPPoE বা দ্বিতীয় ISP যোগ হলেও rule একই থাকবে।
- Static public IP থাকলে masquerade-এর বদলে `action=src-nat to-addresses=203.0.113.18` একটু দ্রুত (Lab 9)।
#expected
PC থেকে `ping 8.8.8.8` ও website কাজ করে।

@step Time zone ও NTP
#purpose
Log-এর সময়, scheduler, certificate ও VPN সঠিক সময়ের উপর নির্ভর করে। বেশিরভাগ RouterBOARD-এ battery-backed clock নেই, তাই reboot-এ সময় হারায়।
#config
[[term title="Office-GW - clock and NTP"]]
[rahman@Office-GW] > /system clock set time-zone-name=Asia/Dhaka
[rahman@Office-GW] > /system ntp client set enabled=yes servers=bd.pool.ntp.org,time.google.com
[rahman@Office-GW] > /system ntp client print
      enabled: yes
         mode: unicast
      servers: bd.pool.ntp.org,time.google.com
       status: synchronized
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-02-f-ntp.svg" alt="Winbox System NTP Client, Enabled and servers" loading="lazy"><figcaption>Winbox: <strong>System → NTP Client</strong> → Enabled ✓, Servers → OK। Time zone: <strong>System → Clock</strong>।</figcaption></figure>
#explain
- v7-এ NTP client নাম দিয়ে server নিতে পারে (DNS কাজ করলে)।
- চাইলে router-কে LAN-এর NTP server বানানো যায়: `/system ntp server set enabled=yes`।
#expected
`/system clock print`-এ সঠিক বাংলাদেশ সময়।

@verify
[[term title="Office-GW - verification"]]
[rahman@Office-GW] > /ip route print
Flags: D - DYNAMIC; A - ACTIVE; c - CONNECT, d - DHCP
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS      GATEWAY       DISTANCE
DAd 0.0.0.0/0        203.0.113.1          1
DAc 192.168.88.0/24  bridge-lan           0
DAc 203.0.113.0/24   ether1               0
[rahman@Office-GW] > /ip dhcp-server lease print
Columns: ADDRESS, MAC-ADDRESS, HOST-NAME, SERVER, STATUS
# ADDRESS          MAC-ADDRESS        HOST-NAME  SERVER    STATUS
0 192.168.88.254   B4:2E:99:0C:44:7E  ACC-PC01   dhcp-lan  bound
[rahman@Office-GW] > /tool traceroute 8.8.8.8 count=1
[[/term]]
PC-তে:
[[term title="Office PC"]]
C:\> ipconfig
   IPv4 Address. . . . . . . . . . . : 192.168.88.254
   Default Gateway . . . . . . . . . : 192.168.88.1
C:\> nslookup google.com
Server:  router.lan
Address:  192.168.88.1
[[/term]]

@trouble
Problem | Cause | Fix
DHCP client "searching..." | ISP cable/port ভুল, ISP MAC binding | Cable দেখুন, ISP-কে নতুন MAC জানান বা `/interface ethernet set ether1 mac-address=` পুরনো MAC
PC IP পায় না (169.254.x.x) | DHCP server ভুল interface-এ বা port bridge-এ নেই | `/interface bridge port print`, server interface bridge-lan কিনা
IP পায় কিন্তু internet নেই | NAT rule নেই বা out-interface ভুল | NAT rule-এর counters দেখুন (`/ip firewall nat print stats`)
Ping 8.8.8.8 হয়, website খোলে না | DNS | `/ip dns print`, allow-remote-requests=yes, PC-র DNS 192.168.88.1
Router-এর নিজের internet নেই | default route নেই | DHCP client-এ add-default-route=yes

@summary
Bridge দিয়ে LAN বানালাম, WAN-এ DHCP client দিলাম (static/PPPoE বিকল্পসহ), wizard দিয়ে DHCP server, DNS cache, masquerade NAT এবং NTP দিয়ে সঠিক সময়। এখন office-এর সব PC internet পায়। পরের lab-এ router-এর রক্ষণাবেক্ষণ: upgrade ও backup।

@outcomes
- Bridge ও bridge port configure করতে পারবেন
- DHCP/static/PPPoE তিন ধরনের WAN সেট করতে পারবেন
- DHCP server-এর pool, server, network-এর সম্পর্ক বুঝবেন
- DNS cache ও open resolver ঝুঁকি বুঝবেন
- Masquerade NAT ও NTP configure করতে পারবেন

@practice
1. DHCP network-এ `domain=office.lan` যোগ করে PC-তে `ipconfig /all` দিয়ে দেখুন।
2. ether5-কে bridge থেকে বের করে আলাদা guest network 192.168.99.0/24 বানান (নিজস্ব DHCP সহ)।
3. ISP-র DHCP বন্ধ করে static IP দিয়ে একই internet চালান।
4. `/ip dns cache print` দেখে কোন site সবচেয়ে বেশি resolve হচ্ছে বের করুন।

@seo
description: MTCNA Lab 2 বাংলায়: MikroTik bridge, DHCP client, DHCP Setup wizard, DNS allow remote requests, masquerade NAT ও NTP client – RouterOS v7 CLI ও Winbox step-by-step।
keywords: MTCNA lab 2, MikroTik internet setup, MikroTik DHCP server, MikroTik NAT masquerade, MikroTik DNS, MikroTik NTP, MikroTik bridge, Winbox bangla
LAB,
];
