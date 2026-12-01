<?php
return [
    'title'   => 'MTCRE Lab 5: EoIP Tunnel – দুই Site-কে একই Layer 2 LAN বানানো, Bridge, MTU ও VLAN over EoIP',
    'cat'     => 'mtcre',
    'date'    => '2026-11-19',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcre-lab-05-eoip-layer2-tunnel.svg',
    'summary' => 'Warehouse-এর PC-গুলো HQ-র একই subnet ও DHCP server ব্যবহার করবে: EoIP tunnel (tunnel-id, ipsec-secret), bridge-এ যোগ, MTU 1500 ও fragmentation, broadcast নিয়ন্ত্রণ এবং একাধিক VLAN tunnel-এর উপর দিয়ে নেওয়া।',
    'lab'     => <<<'LAB'
@overview
**EoIP** (Ethernet over IP) MikroTik-এর নিজস্ব tunnel যা পুরো **Ethernet frame** (Layer 2) বহন করে। EoIP interface-কে bridge-এ যোগ করলে দুই দূরের site একটাই switch-এর মতো আচরণ করে: একই subnet, একই DHCP, এমনকি broadcast-নির্ভর software (পুরনো billing/POS, CCTV discovery) কাজ করে।

বৈশিষ্ট্য | EoIP
Layer | 2 (MAC frame)
Protocol | GRE (IP protocol 47), MikroTik extension
অন্য প্রান্ত | শুধু MikroTik
প্রতিটা tunnel আলাদা চেনা | `tunnel-id` (দুই প্রান্তে একই)
Encryption | `ipsec-secret` (IPIP/GRE-এর মতো)

> warn: Layer 2 মানে broadcast-ও যায়। বড় network-এ বা ধীর link-এ EoIP-এর বদলে routing (Lab 4/6) ভালো। EoIP তখনই, যখন সত্যিই একই subnet লাগে।

@scenario
HQ-র LAN 192.168.10.0/24, DHCP server HQ-GW-এ। নতুন warehouse ২ কিমি দূরে; সেখানে inventory software আছে যেটা HQ-র server-কে broadcast দিয়ে খোঁজে। চাহিদা: warehouse-এর PC-রা HQ-র DHCP থেকে 192.168.10.x পাবে এবং server খুঁজে পাবে। পরে CCTV VLAN (VLAN 30)-ও একইভাবে নিতে হবে।

@objectives
- EoIP tunnel ও tunnel-id
- ipsec-secret দিয়ে encryption
- EoIP-কে bridge-এ যোগ
- MTU 1500 রাখা ও fragmentation
- Warehouse router-এ IP ছাড়া bridge
- Bridge host table দিয়ে যাচাই
- VLAN over EoIP

@requirements
- দুটো MikroTik RouterOS v7 public IP সহ (HQ 203.0.113.2, Warehouse 198.51.100.2)
- HQ-GW-এ bridge-lan + DHCP server 192.168.10.0/24 (MTCNA Lab 2)
- Warehouse-এ একটা PC
- Firewall: GRE ও IPsec খোলা (Lab 4)

@topology
HQ ether1 203.0.113.2 ↔ Internet ↔ Warehouse ether1 198.51.100.2। দুই দিকে bridge-lan-এ EoIP interface যুক্ত। HQ PC 192.168.10.20, Warehouse PC DHCP থেকে 192.168.10.150।

@table
Item | HQ | Warehouse
WAN | 203.0.113.2 | 198.51.100.2
EoIP name | eoip-warehouse | eoip-hq
tunnel-id | 100 | 100
MTU | 1500 | 1500
Bridge | bridge-lan (192.168.10.1/24, DHCP) | bridge-lan (IP নেই; management আলাদা)
VLAN 30 (CCTV) | vlan30 on bridge, 192.168.30.1/24 | access port ether5

@step HQ-তে EoIP tunnel
#purpose
HQ থেকে warehouse-এর দিকে Layer 2 tunnel।
#config
[[term title="HQ - EoIP"]]
[admin@HQ] > /interface eoip add name=eoip-warehouse local-address=203.0.113.2 remote-address=198.51.100.2 tunnel-id=100 mtu=1500 ipsec-secret="Eoip#Key-2026" keepalive=10s,10 comment="L2 to Warehouse"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-05-a-eoip.svg" alt="Winbox Interfaces EoIP Tunnel tab, new EoIP with tunnel ID 100 and IPsec secret" loading="lazy"><figcaption>Winbox: <strong>Interfaces → EoIP Tunnel → +</strong> → Name, MTU <em>1500</em>, Local/Remote Address, Tunnel ID <em>100</em>, IPsec Secret → OK।</figcaption></figure>
#explain
- **tunnel-id** দুই প্রান্তে একই হতে হবে; একই দুই router-এর মধ্যে একাধিক EoIP থাকলে প্রত্যেকটার আলাদা id।
- EoIP interface-এর নিজস্ব MAC address থাকে (random), ঠিক একটা Ethernet port-এর মতো।
- **mtu=1500** দিলাম যাতে PC-র সাধারণ 1500 byte frame না ভেঙে যায়; tunnel-এর বাইরের packet বড় হবে এবং router নিজে fragment করবে (step 4)।
#expected
EoIP interface তৈরি।

@step Warehouse-এ উল্টো দিক
#purpose
Tunnel সম্পূর্ণ করা।
#config
[[term title="Warehouse - EoIP"]]
[admin@Warehouse] > /interface eoip add name=eoip-hq local-address=198.51.100.2 remote-address=203.0.113.2 tunnel-id=100 mtu=1500 ipsec-secret="Eoip#Key-2026" keepalive=10s,10 comment="L2 to HQ"
[admin@Warehouse] > /interface eoip print
Flags: R - RUNNING
Columns: NAME, MTU, ACTUAL-MTU, LOCAL-ADDRESS, REMOTE-ADDRESS, TUNNEL-ID
#   NAME     MTU   ACTUAL-MTU  LOCAL-ADDRESS  REMOTE-ADDRESS  TUNNEL-ID
0 R eoip-hq  1500        1500  198.51.100.2   203.0.113.2           100
[[/term]]
#explain
R flag আসতে keepalive ও IPsec negotiation-এর কয়েক সেকেন্ড লাগে। Firewall-এ Lab 4-এর মতো UDP 500/4500, ESP এবং GRE (`ipsec-policy=in,ipsec`) খোলা থাকতে হবে।
#expected
দুই দিকে R (running)।

@step EoIP-কে bridge-এ যোগ
#purpose
এখানেই জাদু: tunnel একটা bridge port, তাই warehouse-এর port-গুলো HQ-র LAN-এর অংশ।
#config
[[term title="HQ - bridge port"]]
[admin@HQ] > /interface bridge port add bridge=bridge-lan interface=eoip-warehouse comment="Warehouse via EoIP"
[[/term]]
[[term title="Warehouse - bridge with no IP"]]
[admin@Warehouse] > /interface bridge add name=bridge-lan protocol-mode=rstp
[admin@Warehouse] > /interface bridge port add bridge=bridge-lan interface=eoip-hq
[admin@Warehouse] > /interface bridge port add bridge=bridge-lan interface=ether2
[admin@Warehouse] > /interface bridge port add bridge=bridge-lan interface=ether3
[admin@Warehouse] > /ip dhcp-server print
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-05-b-bridge-port.svg" alt="Winbox Bridge Hosts tab, warehouse PC MAC learned on EoIP tunnel" loading="lazy"><figcaption>Winbox (HQ): <strong>Bridge → Hosts</strong>: warehouse PC-র MAC <em>eoip-warehouse</em> port-এ শেখা।</figcaption></figure>
#explain
- Warehouse router-এ **কোনো DHCP server চালাবেন না**; HQ-র DHCP পুরো bridge-এ কাজ করবে।
- Warehouse router manage করতে চাইলে bridge-lan-এ একটা static IP (যেমন 192.168.10.2) দিন; default gateway 192.168.10.1।
- RSTP চালু রাখুন: ভুল করে দ্বিতীয় পথ (যেমন দ্বিতীয় EoIP) তৈরি হলে loop থামাবে।
#expected
Warehouse PC 192.168.10.x পায়, gateway 192.168.10.1।

@step MTU ও fragmentation
#purpose
PC-র 1500 byte frame + Ethernet header + EoIP/GRE header + IPsec > internet-এর 1500। RouterOS বাইরের packet fragment করে পাঠায়; অন্য দিক জোড়া দেয়।
#config
[[term title="Warehouse PC - large ping"]]
C:\> ping 192.168.10.20 -l 1472 -f
Reply from 192.168.10.20: bytes=1472 time=14ms TTL=128
C:\> ping 192.168.10.20 -l 1473 -f
Packet needs to be fragmented but DF set.
[[/term]]
#explain
- 1472 + 28 (IP+ICMP) = 1500: PC-র পূর্ণ MTU tunnel পার হচ্ছে, অর্থাৎ router fragment করছে।
- Fragmentation-এ CPU ও কিছু latency লাগে। Throughput কম হলে বিকল্প: tunnel MTU 1500 রেখে WAN-এ বড় MTU (jumbo, যদি ISP দেয়), বা TCP-র জন্য bridge-এ MSS clamp (`/interface bridge settings set use-ip-firewall=yes` + mangle change-mss)।
- কিছু ISP fragment ফেলে দেয়; তখন EoIP-এর MTU কমাতে হয় এবং LAN-এর সব device-এর MTU কমানো কঠিন, তাই EoIP-এর সীমাবদ্ধতা মনে রাখুন।
#expected
1472 byte DF ping সফল।

@step Broadcast ও ARP নিয়ন্ত্রণ
#purpose
Internet link-এর গতি LAN-এর চেয়ে কম; অপ্রয়োজনীয় broadcast/multicast আটকে link বাঁচানো।
#config
[[term title="HQ - limit broadcast on the tunnel"]]
[admin@HQ] > /interface bridge settings set use-ip-firewall=no
[admin@HQ] > /interface bridge filter add chain=forward out-interface=eoip-warehouse mac-protocol=ipv6 action=drop comment="no IPv6 multicast to warehouse"
[admin@HQ] > /interface bridge filter add chain=forward out-interface=eoip-warehouse dst-mac-address=01:00:5E:00:00:00/FF:FF:FF:80:00:00 action=drop comment="no IPv4 multicast (mDNS/SSDP) to warehouse"
[admin@HQ] > /interface bridge port set [find interface=eoip-warehouse] horizon=1
[[/term]]
#explain
- **bridge filter** Layer 2-তে frame বাছাই করে; শুধু প্রয়োজনীয় traffic পাঠান। (Inventory software যদি multicast ব্যবহার করে, সেটা আটকাবেন না।)
- **horizon**: একই horizon মানের port-গুলোর মধ্যে frame forward হয় না। একাধিক warehouse EoIP থাকলে সবাইকে horizon=1 দিলে warehouse-রা একে অপরের broadcast পায় না এবং loop হয় না।
- Bridge filter থাকলে hardware offload প্রভাবিত হতে পারে; ছোট router-এ CPU দেখুন।
#expected
Tunnel-এর idle traffic কমে যায় (Torch দিয়ে দেখুন)।

@step VLAN over EoIP (CCTV VLAN 30)
#purpose
একটা EoIP দিয়েই একাধিক VLAN নেওয়া যায়, কারণ এটা পূর্ণ Ethernet frame বহন করে, VLAN tag সহ।
#config
HQ-তে bridge-এ VLAN filtering ছাড়া সহজ পদ্ধতি: আলাদা EoIP + আলাদা bridge। কিন্তু একটা tunnel দিয়ে tag-সহ নেওয়ার জন্য:
[[term title="HQ - VLAN 30 over the same EoIP"]]
[admin@HQ] > /interface vlan add name=vlan30-wh interface=eoip-warehouse vlan-id=30
[admin@HQ] > /interface bridge add name=bridge-cctv
[admin@HQ] > /interface bridge port add bridge=bridge-cctv interface=vlan30-wh
[admin@HQ] > /ip address add address=192.168.30.1/24 interface=bridge-cctv
[[/term]]
[[term title="Warehouse - VLAN 30 access port"]]
[admin@Warehouse] > /interface vlan add name=vlan30-hq interface=eoip-hq vlan-id=30
[admin@Warehouse] > /interface bridge add name=bridge-cctv
[admin@Warehouse] > /interface bridge port add bridge=bridge-cctv interface=vlan30-hq
[admin@Warehouse] > /interface bridge port add bridge=bridge-cctv interface=ether5 comment="CCTV camera"
[[/term]]
#explain
- EoIP interface-এর উপর VLAN interface বানালে tag-যুক্ত frame সেই VLAN-এ যায়; tag ছাড়া frame bridge-lan-এ।
- বড় design-এ bridge VLAN filtering (MTCSWE বিষয়) ব্যবহার করে EoIP-কে trunk port বানানো হয়।
#expected
Warehouse-এর ether5-এর camera 192.168.30.x subnet-এ, HQ-র NVR থেকে দেখা যায়।

@verify
[[term title="Verification"]]
[admin@HQ] > /interface bridge host print where on-interface=eoip-warehouse
Flags: D - DYNAMIC
Columns: MAC-ADDRESS, ON-INTERFACE, BRIDGE
   MAC-ADDRESS        ON-INTERFACE    BRIDGE
D  00:0C:29:5E:A1:77  eoip-warehouse  bridge-lan
[admin@HQ] > /ip dhcp-server lease print where address~"192.168.10.15"
[admin@HQ] > /interface monitor-traffic eoip-warehouse once
[[/term]]
- Warehouse PC HQ-র DHCP থেকে IP পায়।
- Warehouse PC HQ server-কে নাম/broadcast দিয়ে খুঁজে পায়।
- `arp -a`-তে HQ PC-র MAC সরাসরি দেখা যায় (একই LAN)।

@trouble
Problem | Cause | Fix
Tunnel R কিন্তু PC IP পায় না | EoIP bridge port নয় বা warehouse-এ দ্বিতীয় DHCP | দুই দিকে bridge port; warehouse DHCP বন্ধ
অনেক EoIP-তে loop/storm | দুটো পথ, RSTP নেই | RSTP, horizon, single path
বড় file copy খুব ধীর | fragmentation, CPU | CPU দেখুন, MTU/MSS, routing-এ বদল বিবেচনা
Running হয় না | tunnel-id আলাদা বা firewall GRE block | একই id, GRE + IPsec allow
NAT-এর পেছনের site | EoIP NAT পার হয় না | দুই দিকে public IP, বা WireGuard-এর উপর EoIP

@summary
Encrypted EoIP tunnel বানিয়ে দুই site-এর bridge-এ যোগ করলাম, warehouse HQ-র DHCP পেল, MTU/fragmentation যাচাই করলাম, bridge filter ও horizon দিয়ে broadcast নিয়ন্ত্রণ করলাম এবং একই tunnel দিয়ে CCTV VLAN নিলাম।

@outcomes
- Layer 2 ও Layer 3 tunnel-এর পার্থক্য ও কখন কোনটা বলতে পারবেন
- EoIP-কে bridge-এর সাথে ব্যবহার করতে পারবেন
- MTU ও broadcast সমস্যা নিয়ন্ত্রণ করতে পারবেন
- VLAN tag tunnel দিয়ে পাঠাতে পারবেন

@practice
1. দ্বিতীয় warehouse যোগ করুন (tunnel-id 101) এবং horizon দিয়ে warehouse-দের আলাদা রাখুন।
2. WireGuard tunnel (Lab 6)-এর উপর EoIP চালান, যাতে NAT-এর পেছনের site-ও কাজ করে।
3. Torch দিয়ে tunnel-এর broadcast traffic মাপুন filter দেওয়ার আগে ও পরে।

@seo
description: MTCRE Lab 5 বাংলায়: MikroTik EoIP tunnel, tunnel-id, ipsec-secret, bridge over EoIP, MTU fragmentation, horizon, bridge filter ও VLAN over EoIP – RouterOS v7 Winbox ও CLI।
keywords: MikroTik EoIP, EoIP tunnel bridge, layer 2 tunnel MikroTik, EoIP MTU, VLAN over EoIP, bridge horizon, MTCRE EoIP lab bangla
LAB,
];
