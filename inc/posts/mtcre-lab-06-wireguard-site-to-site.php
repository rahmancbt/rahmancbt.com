<?php
return [
    'title'   => 'MTCRE Lab 6: WireGuard Site-to-Site VPN – Key, Peer, Allowed Address, NAT-এর পেছনের Branch ও Route',
    'cat'     => 'mtcre',
    'date'    => '2026-11-20',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mtcre-lab-06-wireguard-site-to-site.svg',
    'summary' => 'RouterOS v7-এর WireGuard দিয়ে HQ ও branch-এর মধ্যে দ্রুত ও নিরাপদ VPN: interface ও key, peer, allowed-address-এর ভূমিকা, dynamic IP/CGNAT-এর পেছনের branch থেকে persistent keepalive, firewall, route এবং laptop-এর জন্য road warrior peer।',
    'lab'     => <<<'LAB'
@overview
**WireGuard** RouterOS v7-এ যুক্ত আধুনিক VPN। IPsec-এর তুলনায় configuration অনেক ছোট, গতি বেশি, এবং NAT/CGNAT-এর পেছন থেকেও সহজে কাজ করে (শুধু UDP)। ধারণা SSH key-র মতো: প্রতিটা প্রান্তের একটা **private key** (গোপন) ও **public key** (অন্যকে দেওয়া)।

শব্দ | মানে
Interface | স্থানীয় WireGuard endpoint: private key + listen port
Peer | অন্য প্রান্ত: তার public key, কোথায় পাওয়া যাবে (endpoint), এবং কোন address তার দিক থেকে আসতে/যেতে পারবে
Allowed address | "crypto-routing": এই peer-এর কাছ থেকে কোন source গ্রহণ করব এবং কোন destination তার কাছে পাঠাব
Persistent keepalive | NAT-এর পেছনের peer নিয়মিত packet পাঠিয়ে NAT mapping খোলা রাখে

@scenario
HQ-র static public IP 203.0.113.2, LAN 192.168.10.0/24। Branch ISP থেকে private IP পায় (CGNAT), তাই HQ branch-এ connection শুরু করতে পারে না। Branch LAN 192.168.20.0/24। এছাড়া IT admin-এর laptop থেকেও WireGuard দিয়ে HQ-তে ঢোকা দরকার।

@objectives
- WireGuard interface ও key
- Tunnel address
- Peer ও allowed-address
- NAT-এর পেছনের branch: endpoint ও persistent keepalive
- Firewall ও route
- Road warrior (laptop/phone) peer
- Handshake ও traffic যাচাই

@requirements
- দুটো MikroTik RouterOS **v7.x** (WireGuard v7-এ নতুন)
- HQ-তে public IP; branch-এ যেকোনো internet (NAT হলেও চলবে)
- ঐচ্ছিক: laptop-এ WireGuard app (wireguard.com)

@topology
HQ (203.0.113.2, UDP 13231 খোলা) ↔ Internet ↔ Branch (CGNAT-এর পেছনে)। Tunnel subnet 10.255.255.0/24: HQ .1, Branch .2, Laptop .10।

@table
Item | HQ | Branch | Laptop
Interface | wg-s2s, listen 13231 | wg-s2s | WireGuard app
Tunnel IP | 10.255.255.1/24 | 10.255.255.2/24 | 10.255.255.10/32
Peer endpoint | – (branch NAT-এর পেছনে) | 203.0.113.2:13231 | 203.0.113.2:13231
Allowed address (HQ-তে) | – | 10.255.255.2/32, 192.168.20.0/24 | 10.255.255.10/32
Allowed address (Branch-এ) | 10.255.255.1/32, 192.168.10.0/24 | – | –
Keepalive | – | 25s | 25s

@step দুই দিকে WireGuard interface
#purpose
Interface তৈরি করলে RouterOS নিজে key pair বানায়।
#config
[[term title="HQ - WireGuard interface"]]
[admin@HQ] > /interface wireguard add name=wg-s2s listen-port=13231 mtu=1420 comment="site-to-site"
[admin@HQ] > /ip address add address=10.255.255.1/24 interface=wg-s2s
[admin@HQ] > /interface wireguard print
Flags: R - RUNNING
Columns: NAME, MTU, LISTEN-PORT, PUBLIC-KEY
#   NAME    MTU   LISTEN-PORT  PUBLIC-KEY
0 R wg-s2s  1420        13231  hQ7c1mZ3qL0aXc8cP0d9rZ2s3m1wq5yJ0KxQ3Tgk9Y=
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-06-a-wg-interface.svg" alt="Winbox WireGuard new interface with listen port and generated public key" loading="lazy"><figcaption>Winbox: <strong>WireGuard → +</strong> → Name, Listen Port → OK। Public Key কপি করুন।</figcaption></figure>
[[term title="Branch - WireGuard interface"]]
[admin@Branch] > /interface wireguard add name=wg-s2s listen-port=13231 mtu=1420
[admin@Branch] > /ip address add address=10.255.255.2/24 interface=wg-s2s
[admin@Branch] > /interface wireguard print proplist=name,public-key
Columns: NAME, PUBLIC-KEY
# NAME    PUBLIC-KEY
0 wg-s2s  Br4nch9Kx1vT0mE7uR3oP5qW8zA6sD2fG4hJ1kL2pQ=
[[/term]]
#explain
- Public key copy-paste করে অন্য router-এ দেবেন। **Private key কখনো শেয়ার নয়** (`/interface wireguard print detail` তে দেখা যায়, export-এ show-sensitive ছাড়া লুকানো)।
- MTU 1420 = 1500 − WireGuard overhead (IPv6 underlay-এর জন্যও নিরাপদ)।
#expected
দুই দিকে interface ও public key।

@step HQ-তে branch peer
#purpose
HQ-কে জানানো: এই public key-র peer branch, এবং তার পেছনে 192.168.20.0/24।
#config
[[term title="HQ - peer for Branch"]]
[admin@HQ] > /interface wireguard peers add name=branch interface=wg-s2s public-key="Br4nch9Kx1vT0mE7uR3oP5qW8zA6sD2fG4hJ1kL2pQ=" allowed-address=10.255.255.2/32,192.168.20.0/24 comment="Branch router (behind CGNAT)"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-06-b-wg-peer.svg" alt="Winbox WireGuard Peers new peer with public key and allowed address" loading="lazy"><figcaption>Winbox: <strong>WireGuard → Peers → +</strong> → Interface, Public Key (branch-এর), Allowed Address → OK। Endpoint খালি, কারণ branch NAT-এর পেছনে।</figcaption></figure>
#explain
- Endpoint খালি: HQ জানে না branch কোথায়; branch প্রথম packet পাঠালে HQ তার বর্তমান IP:port শিখে নেয়।
- **allowed-address** দুই কাজ করে: (১) এই peer থেকে আসা packet-এর source এই range-এ না হলে ফেলে দেয়; (২) এই range-এর destination এই peer-এ পাঠায়। একই range দুই peer-এ দেওয়া যাবে না।
#expected
Peer তৈরি, last-handshake এখনো নেই।

@step Branch-এ HQ peer (endpoint ও keepalive)
#purpose
Branch HQ-কে খুঁজে নিয়ে tunnel শুরু করবে এবং NAT mapping খোলা রাখবে।
#config
[[term title="Branch - peer for HQ"]]
[admin@Branch] > /interface wireguard peers add name=hq interface=wg-s2s public-key="hQ7c1mZ3qL0aXc8cP0d9rZ2s3m1wq5yJ0KxQ3Tgk9Y=" endpoint-address=203.0.113.2 endpoint-port=13231 allowed-address=10.255.255.1/32,192.168.10.0/24 persistent-keepalive=25s comment="HQ"
[[/term]]
#explain
- `persistent-keepalive=25s` → প্রতি ২৫ সেকেন্ডে ছোট packet; ISP-র NAT table থেকে mapping মুছে যাওয়া রোধ করে। NAT-এর পেছনের দিকে এটা অবশ্যই দিন।
- HQ-র IP dynamic হলে `endpoint-address`-এ DDNS নাম (যেমন `xxxx.sn.mynetname.net`, `/ip cloud`) দেওয়া যায়।
#expected
কয়েক সেকেন্ডে handshake।

@step Firewall: UDP port ও tunnel traffic
#purpose
HQ-তে বাইরে থেকে UDP 13231 আসতে দিতে হবে; tunnel থেকে আসা traffic LAN-এ forward করতে হবে।
#config
[[term title="HQ - firewall"]]
[admin@HQ] > /ip firewall filter add chain=input protocol=udp dst-port=13231 action=accept comment="input: WireGuard" place-before=[find comment="input: drop everything else"]
[admin@HQ] > /interface list member add list=LAN interface=wg-s2s
[[/term]]
#explain
- Branch-এ input rule লাগে না (সে নিজে connection শুরু করে, উত্তর established হিসেবে আসে)।
- wg-s2s-কে LAN list-এ দিলে MTCNA Lab 8-এর forward rule (LAN → …) ও input DNS rule tunnel-এর জন্যও কাজ করে। বেশি নিয়ন্ত্রণ চাইলে আলাদা `VPN` list বানিয়ে নির্দিষ্ট rule লিখুন।
- NAT rule `out-interface-list=WAN` হলে tunnel traffic NAT হয় না, ঠিক যা চাই।
#expected
Branch থেকে `ping 10.255.255.1` কাজ করে।

@step দুই দিকের LAN route
#purpose
WireGuard নিজে route যোগ করে না (allowed-address শুধু crypto-routing); routing table-এ route দিতে হবে।
#config
[[term title="HQ and Branch - routes"]]
[admin@HQ] > /ip route add dst-address=192.168.20.0/24 gateway=wg-s2s comment="Branch LAN via WireGuard"
[admin@Branch] > /ip route add dst-address=192.168.10.0/24 gateway=wg-s2s comment="HQ LAN via WireGuard"
[admin@Branch] > /ping 192.168.10.1 src-address=192.168.20.1 count=3
[[/term]]
#explain
- `gateway=wg-s2s` (interface) দিলেই চলে, কারণ WireGuard নিজে allowed-address দেখে কোন peer-এ যাবে ঠিক করে।
- বড় network-এ tunnel-এর উপর OSPF চালানো যায় না সরাসরি (WireGuard multicast নেয় না) — উপায়: OSPF-এ `type=ptmp` + static neighbor, বা WireGuard-এর উপর GRE/EoIP।
#expected
দুই LAN-এর PC একে অপরকে ping করতে পারে।

@step Road warrior: laptop peer
#purpose
IT admin বাসা থেকে laptop দিয়ে HQ-তে।
#config
Laptop-এর WireGuard app-এ **Add empty tunnel** → app একটা key pair বানায়। Config:
<pre class="code"><code>[Interface]
PrivateKey = (app generated)
Address = 10.255.255.10/32
DNS = 192.168.10.1

[Peer]
PublicKey = hQ7c1mZ3qL0aXc8cP0d9rZ2s3m1wq5yJ0KxQ3Tgk9Y=
Endpoint = 203.0.113.2:13231
AllowedIPs = 10.255.255.0/24, 192.168.10.0/24
PersistentKeepalive = 25</code></pre>
HQ-তে laptop-এর public key দিয়ে peer:
[[term title="HQ - laptop peer"]]
[admin@HQ] > /interface wireguard peers add name=rahman-laptop interface=wg-s2s public-key="L4pt0pPubKeyXyZ0aB1cD2eF3gH4iJ5kL6mN7oP8qR=" allowed-address=10.255.255.10/32 comment="Rahman laptop"
[[/term]]
#explain
- Laptop-এ `AllowedIPs` = যে network-গুলো VPN দিয়ে যাবে (split tunnel)। সব traffic চাইলে `0.0.0.0/0`।
- Phone-এ QR code দিয়ে config import করা যায়; নতুন RouterOS v7 version-এ peer-এর client-address/client-endpoint পূরণ করলে Winbox থেকেই client config ও QR দেখানো যায়।
#expected
Laptop connect হলে HQ file server-এ ঢোকা যায়।

@verify
[[term title="HQ - verification"]]
[admin@HQ] > /interface wireguard peers print
Columns: NAME, INTERFACE, CURRENT-ENDPOINT-ADDRESS, CURRENT-ENDPOINT-PORT, ALLOWED-ADDRESS, LAST-HANDSHAKE, RX, TX
# NAME           INTERFACE  CURRENT-ENDPOINT-ADDRESS  CURRENT-ENDPOINT-PORT  ALLOWED-ADDRESS                  LAST-HANDSHAKE  RX       TX
0 branch         wg-s2s     100.64.12.40              51820                  10.255.255.2/32,192.168.20.0/24  18s             12.4MiB  48.0MiB
1 rahman-laptop  wg-s2s     37.111.200.9              60211                  10.255.255.10/32                 1m2s            2.1MiB   9.8MiB
[admin@HQ] > /ip route print where gateway=wg-s2s
[admin@HQ] > /tool traceroute 192.168.20.10 src-address=192.168.10.1
[[/term]]
- **last-handshake** ২ মিনিটের কম = tunnel জীবিত।
- current-endpoint দেখায় branch আসলে কোন (CGNAT) IP থেকে আসছে।
- দুই LAN ও laptop সব জায়গায় পৌঁছায়।

@trouble
Problem | Cause | Fix
Handshake হয় না | public key ভুল (নিজের key অন্য দিকে দেওয়া) বা UDP 13231 বন্ধ | key মিলিয়ে দেখুন, HQ input rule, ISP UDP block?
Handshake হয় কিন্তু ping যায় না | allowed-address-এ tunnel IP নেই | দুই দিকে অন্য প্রান্তের /32 tunnel IP যোগ
LAN-to-LAN যায় না | route নেই বা allowed-address-এ LAN নেই | route + allowed-address দুটোই
কিছুক্ষণ পরে branch বিচ্ছিন্ন | NAT timeout | branch-এ persistent-keepalive=25s
দুই peer-এ একই subnet | allowed-address overlap | প্রতিটা peer-এ আলাদা range

@summary
WireGuard interface ও key বানালাম, HQ-তে endpoint ছাড়া branch peer এবং branch-এ endpoint + keepalive দিয়ে CGNAT-এর পেছন থেকে tunnel চালু করলাম, firewall, route ও laptop road warrior peer যোগ করে handshake ও traffic যাচাই করলাম।

@outcomes
- WireGuard-এর key, peer ও allowed-address ব্যাখ্যা করতে পারবেন
- NAT/CGNAT-এর পেছনের site যুক্ত করতে পারবেন
- Site-to-site ও road warrior দুই ধরনের WireGuard configure করতে পারবেন

@practice
1. দ্বিতীয় branch যোগ করে branch-to-branch traffic HQ হয়ে চালান (allowed-address ও route চিন্তা করে)।
2. WireGuard-এর উপর GRE বানিয়ে OSPF চালান (Lab 7)।
3. Laptop-এ `AllowedIPs = 0.0.0.0/0` দিয়ে সব traffic HQ দিয়ে চালান; HQ-তে NAT-এ 10.255.255.0/24 যোগ করতে হবে।

@seo
description: MTCRE Lab 6 বাংলায়: MikroTik WireGuard site-to-site VPN, public private key, peer allowed-address, CGNAT persistent keepalive, firewall, route ও road warrior – RouterOS v7 Winbox ও CLI।
keywords: MikroTik WireGuard, WireGuard site to site MikroTik, allowed-address, persistent keepalive, WireGuard CGNAT, RouterOS v7 VPN, MTCRE WireGuard lab bangla
LAB,
];
