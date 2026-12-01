<?php
return [
    'title'   => 'MTCRE Lab 4: IPIP ও GRE Tunnel – IPsec Secret দিয়ে Encrypt, Keepalive, MTU ও Route',
    'cat'     => 'mtcre',
    'date'    => '2026-11-18',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcre-lab-04-ipip-gre-tunnels.svg',
    'summary' => 'Internet দিয়ে HQ ও branch-কে যুক্ত করার সবচেয়ে হালকা tunnel: IPIP ও GRE, এক লাইনের ipsec-secret দিয়ে encryption, keepalive দিয়ে tunnel-এর অবস্থা, MTU/MSS সমস্যা সমাধান এবং tunnel-এর উপর দিয়ে route।',
    'lab'     => <<<'LAB'
@overview
MTCRE-র tunnel অংশে শিখি কয়েক ধরনের tunnel যা দুই router-এর মধ্যে "virtual cable" তৈরি করে:

Tunnel | Layer | Header | Multicast (OSPF) | ব্যবহার
IPIP | 3 | 20 byte | না | সবচেয়ে হালকা, শুধু IPv4 unicast
GRE | 3 | 24 byte | হ্যাঁ | অন্য vendor-এর সাথে, OSPF চালাতে
EoIP | 2 | 42 byte | হ্যাঁ | দুই site একই LAN (Lab 5), MikroTik-only
WireGuard | 3 | 60 byte | না | আধুনিক encrypted VPN (Lab 6)

IPIP ও GRE নিজে encryption দেয় না। RouterOS-এ tunnel-এ `ipsec-secret` দিলে সে নিজে IPsec transport mode তৈরি করে tunnel-কে encrypt করে।

@scenario
HQ (WAN 203.0.113.2, LAN 192.168.10.0/24) ও Branch (WAN 198.51.100.2, LAN 192.168.20.0/24)। দুই দিকে static public IP। প্রথমে IPIP দিয়ে দ্রুত যুক্ত করব, তারপর GRE-তে বদলাব কারণ পরে tunnel-এর উপর OSPF চালানো হবে (Lab 7)।

@objectives
- IPIP tunnel ও tunnel address
- `ipsec-secret` দিয়ে encryption
- Tunnel-এর উপর static route
- Keepalive ও running অবস্থা
- MTU, fragmentation ও `clamp-tcp-mss`
- GRE tunnel (একই design)
- Firewall-এ tunnel protocol

@requirements
- দুটো MikroTik (RouterOS v7) public IP সহ, বা lab-এ মাঝখানে একটা "internet" router
- দুই দিকে LAN ও NAT (MTCNA Lab 2)
- MTCNA Lab 8-এর firewall (input-এ নির্দিষ্ট protocol খুলতে হবে)

@topology
HQ ether1 203.0.113.2 ↔ Internet ↔ Branch ether1 198.51.100.2। Tunnel subnet 172.16.0.0/30: HQ .1, Branch .2।

@table
Item | HQ | Branch
WAN | 203.0.113.2 | 198.51.100.2
LAN | 192.168.10.0/24 | 192.168.20.0/24
Tunnel name | ipip-branch / gre-branch | ipip-hq / gre-hq
Tunnel IP | 172.16.0.1/30 | 172.16.0.2/30
Route | 192.168.20.0/24 → 172.16.0.2 | 192.168.10.0/24 → 172.16.0.1
IPsec secret | Tunnel#Key-2026 | Tunnel#Key-2026

@step HQ-তে IPIP tunnel
#purpose
দুই public IP-র মধ্যে virtual point-to-point interface।
#config
[[term title="HQ - IPIP tunnel"]]
[admin@HQ] > /interface ipip add name=ipip-branch local-address=203.0.113.2 remote-address=198.51.100.2 ipsec-secret="Tunnel#Key-2026" keepalive=10s,10 clamp-tcp-mss=yes comment="to Branch"
[admin@HQ] > /ip address add address=172.16.0.1/30 interface=ipip-branch
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-04-a-ipip.svg" alt="Winbox Interfaces IP Tunnel tab, new IPIP tunnel with local remote address and IPsec secret" loading="lazy"><figcaption>Winbox: <strong>Interfaces → IP Tunnel → +</strong> → Name, Local Address, Remote Address, IPsec Secret, Keepalive → OK।</figcaption></figure>
#explain
- **local-address** দিলে router ঠিক ঐ IP থেকে tunnel পাঠায় (একাধিক WAN থাকলে জরুরি)।
- **ipsec-secret** → RouterOS dynamic IPsec peer, identity ও policy তৈরি করে (`/ip ipsec policy print`-এ D flag)। দুই দিকে একই secret।
- **keepalive=10s,10** → প্রতি ১০ সেকেন্ডে keepalive, ১০টা ফেরত না এলে interface "not running"।
#expected
`/interface print`-এ ipip-branch (এখনো R নয়, অন্য দিক বাকি)।

@step Branch-এ উল্টো দিক
#purpose
Tunnel-এর দুই প্রান্ত মিলতে হবে: local/remote উল্টো, secret একই।
#config
[[term title="Branch - IPIP tunnel"]]
[admin@Branch] > /interface ipip add name=ipip-hq local-address=198.51.100.2 remote-address=203.0.113.2 ipsec-secret="Tunnel#Key-2026" keepalive=10s,10 clamp-tcp-mss=yes comment="to HQ"
[admin@Branch] > /ip address add address=172.16.0.2/30 interface=ipip-hq
[admin@Branch] > /ping 172.16.0.1 count=3
  SEQ HOST         SIZE  TTL  TIME   STATUS
    0 172.16.0.1     56   64  12ms
    1 172.16.0.1     56   64  11ms
    2 172.16.0.1     56   64  11ms
[[/term]]
#explain
প্রথম কয়েক সেকেন্ড IPsec negotiation হয়, তাই প্রথম ping হারাতে পারে।
#expected
Tunnel-এর অন্য প্রান্ত ping হয়।

@step Firewall-এ tunnel ও IPsec অনুমতি
#purpose
MTCNA Lab 8-এর input chain সব বন্ধ রাখে। Tunnel packet router-এর দিকে আসে (input), তাই খুলতে হবে।
#config
[[term title="HQ and Branch - input rules (place before final drop)"]]
[admin@HQ] > /ip firewall filter add chain=input src-address=198.51.100.2 protocol=udp dst-port=500,4500 action=accept comment="IPsec from Branch" place-before=[find comment="input: drop everything else"]
[admin@HQ] > /ip firewall filter add chain=input src-address=198.51.100.2 protocol=ipsec-esp action=accept comment="ESP from Branch" place-before=[find comment="input: drop everything else"]
[admin@HQ] > /ip firewall filter add chain=input src-address=198.51.100.2 protocol=ipencap ipsec-policy=in,ipsec action=accept comment="IPIP inside IPsec" place-before=[find comment="input: drop everything else"]
[admin@HQ] > /ip firewall filter add chain=input src-address=198.51.100.2 protocol=gre ipsec-policy=in,ipsec action=accept comment="GRE inside IPsec" place-before=[find comment="input: drop everything else"]
[[/term]]
Branch-এ একই rule, `src-address=203.0.113.2` দিয়ে।
#explain
- IPIP-এর IP protocol 4 (`ipencap`), GRE 47 (`gre`)।
- `ipsec-policy=in,ipsec` → শুধু encrypted অবস্থায় এলে গ্রহণ; কেউ নকল unencrypted tunnel packet পাঠালে বাদ।
- Tunnel interface-কে LAN list-এ যোগ করুন যদি forward chain LAN list দিয়ে লেখা থাকে: `/interface list member add list=LAN interface=ipip-branch`।
#expected
Firewall থাকা অবস্থায়ও tunnel running।

@step Tunnel-এর উপর দিয়ে route
#purpose
দুই LAN একে অপরকে দেখবে।
#config
[[term title="HQ and Branch - routes"]]
[admin@HQ] > /ip route add dst-address=192.168.20.0/24 gateway=172.16.0.2 comment="Branch LAN via tunnel"
[admin@Branch] > /ip route add dst-address=192.168.10.0/24 gateway=172.16.0.1 comment="HQ LAN via tunnel"
[admin@Branch] > /ping 192.168.10.1 src-address=192.168.20.1 count=3
[[/term]]
#explain
- NAT-এর masquerade rule যদি শুধু `out-interface-list=WAN` দিয়ে হয়, tunnel traffic NAT হবে না, ঠিক আছে। কিন্তু পুরনো `out-interface=ether1` ছাড়া শর্তহীন masquerade থাকলে LAN-to-LAN-ও NAT হয়ে যাবে।
- Tunnel down হলে route inactive হয়, তখন traffic default route দিয়ে internet-এ চলে যেতে পারে (private IP হলে ফেলে দেওয়া হয়)। নিরাপত্তার জন্য blackhole: `/ip route add dst-address=192.168.20.0/24 blackhole distance=250`।
#expected
Branch PC থেকে HQ PC ping কাজ করে।

@step MTU ও MSS যাচাই
#purpose
Tunnel header + IPsec header যোগ হওয়ায় packet-এর জায়গা কমে। বড় packet ভেঙে যায় বা ফেলে দেওয়া হয়; লক্ষণ: ping চলে কিন্তু website/file share আটকে যায়।
#config
[[term title="HQ - MTU tests"]]
[admin@HQ] > /interface print detail where name=ipip-branch
 name="ipip-branch" mtu=auto actual-mtu=1418 local-address=203.0.113.2 remote-address=198.51.100.2
[admin@HQ] > /ping 192.168.20.1 size=1418 do-not-fragment count=2
  SEQ HOST          SIZE  TTL  TIME  STATUS
    0 192.168.20.1  1418   64  12ms
[admin@HQ] > /ping 192.168.20.1 size=1450 do-not-fragment count=2
  SEQ HOST          SIZE  TTL  TIME  STATUS
    0 192.168.20.1                   packet too large and cannot be fragmented
[[/term]]
#explain
- `actual-mtu` RouterOS নিজে হিসাব করে (1500 − IPIP 20 − IPsec overhead)।
- `clamp-tcp-mss=yes` TCP connection-এর MSS tunnel-এর MTU অনুযায়ী কমিয়ে দেয়, তাই web/SMB আটকায় না।
- UDP-ভিত্তিক বড় packet (কিছু VoIP/video) এর জন্য `allow-fast-path` ও MTU 1400 হাতে দেওয়া যায়।
#expected
1418 byte যায়, 1450 "too large"।

@step IPIP থেকে GRE-তে বদল
#purpose
GRE multicast বহন করে, তাই পরে tunnel-এর উপর OSPF চালাতে GRE লাগবে। এবং Cisco/অন্য vendor-এর সাথে GRE-ই প্রচলিত।
#config
[[term title="HQ and Branch - GRE"]]
[admin@HQ] > /interface ipip disable ipip-branch
[admin@HQ] > /interface gre add name=gre-branch local-address=203.0.113.2 remote-address=198.51.100.2 ipsec-secret="Tunnel#Key-2026" keepalive=10s,10 clamp-tcp-mss=yes
[admin@HQ] > /ip address set [find interface=ipip-branch] interface=gre-branch
[admin@Branch] > /interface ipip disable ipip-hq
[admin@Branch] > /interface gre add name=gre-hq local-address=198.51.100.2 remote-address=203.0.113.2 ipsec-secret="Tunnel#Key-2026" keepalive=10s,10 clamp-tcp-mss=yes
[admin@Branch] > /ip address set [find interface=ipip-hq] interface=gre-hq
[admin@HQ] > /interface gre print
Flags: R - RUNNING
Columns: NAME, MTU, ACTUAL-MTU, LOCAL-ADDRESS, REMOTE-ADDRESS
#   NAME        MTU   ACTUAL-MTU  LOCAL-ADDRESS  REMOTE-ADDRESS
0 R gre-branch  auto        1414  203.0.113.2    198.51.100.2
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-04-b-gre.svg" alt="Winbox Interfaces GRE Tunnel tab, gre-branch running with actual MTU" loading="lazy"><figcaption>Winbox: <strong>Interfaces → GRE Tunnel</strong>: R = running, Actual MTU GRE-এর বাড়তি header-এর কারণে আরও কম।</figcaption></figure>
#explain
- IP address শুধু নতুন interface-এ সরানো হলো, route gateway (172.16.0.x) একই থাকায় route বদলাতে হয়নি।
- Cisco-র সাথে GRE: Cisco-তে `tunnel source/destination` এবং IPsec আলাদা crypto map/profile লাগে; RouterOS-এর `ipsec-secret` শুধু RouterOS-RouterOS-এ সহজে কাজ করে।
#expected
gre-branch running, LAN-to-LAN ping চলে।

@verify
[[term title="Verification"]]
[admin@HQ] > /interface gre monitor gre-branch once
[admin@HQ] > /ip ipsec active-peers print
Columns: REMOTE-ADDRESS, STATE, PH2-TOTAL
# REMOTE-ADDRESS  STATE        PH2-TOTAL
0 198.51.100.2    established          1
[admin@HQ] > /ip ipsec installed-sa print count-only
2
[admin@HQ] > /tool traceroute 192.168.20.1 src-address=192.168.10.1
 # ADDRESS       LOSS  SENT  LAST
 1 192.168.20.1  0%       3  11.8ms
[[/term]]
- Traceroute-এ মাত্র ১ hop (tunnel অদৃশ্য)।
- IPsec peer established, SA আছে = traffic encrypted।
- Tunnel-এর অন্য প্রান্ত বন্ধ করলে ~১০০ সেকেন্ডে interface not running।

@trouble
Problem | Cause | Fix
Tunnel R হয় না | keepalive ফেরত আসে না: firewall বা remote/local ভুল | দুই দিকে IP উল্টো, input-এ ESP/UDP 500/4500/protocol 4 বা 47
IPsec peer "message 1 sent" এ আটকে | UDP 500 block বা secret আলাদা | Firewall, একই ipsec-secret
Ping চলে, website/SMB আটকে | MTU/MSS | clamp-tcp-mss=yes, MTU পরীক্ষা
একদিকে NAT-এর পেছনে router | IPIP/GRE NAT পার হয় না (NAT-T শুধু ESP-কে UDP-তে মোড়ে) | WireGuard বা L2TP/IPsec (Lab 6, MTCNA Lab 12)
LAN-to-LAN-এ source NAT হয়ে যাচ্ছে | শর্তহীন masquerade | out-interface-list=WAN

@summary
IPIP tunnel বানিয়ে ipsec-secret দিয়ে encrypt করলাম, keepalive, firewall, route ও MTU/MSS সমস্যা সামলালাম, তারপর একই design GRE-তে নিলাম যাতে পরে OSPF চালানো যায়।

@outcomes
- IPIP, GRE, EoIP, WireGuard-এর পার্থক্য বলতে পারবেন
- Encrypted IPIP/GRE tunnel বানাতে পারবেন
- Tunnel-এর MTU সমস্যা নির্ণয় ও সমাধান করতে পারবেন
- Tunnel-এর জন্য নিরাপদ firewall rule লিখতে পারবেন

@practice
1. Tunnel interface-এ /32 point-to-point address (MTCRE Lab 1) দিয়ে দেখুন।
2. GRE-এর উপর OSPF চালান (Lab 7-এর পরে) এবং static route মুছে দিন।
3. দ্বিতীয় branch যোগ করে hub-and-spoke GRE বানান।

@seo
description: MTCRE Lab 4 বাংলায়: MikroTik IPIP tunnel, GRE tunnel, ipsec-secret encryption, keepalive, MTU MSS clamp, firewall ও site-to-site route – RouterOS v7 Winbox ও CLI।
keywords: MikroTik IPIP tunnel, MikroTik GRE tunnel, ipsec-secret, GRE over IPsec MikroTik, tunnel MTU MSS, site to site MikroTik, MTCRE tunnel lab bangla
LAB,
];
