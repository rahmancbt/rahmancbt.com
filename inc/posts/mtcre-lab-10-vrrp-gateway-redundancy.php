<?php
return [
    'title'   => 'MTCRE Lab 10: VRRP Gateway Redundancy – দুই Router, এক Gateway IP, Priority, Preemption, DHCP ও ISP Tracking',
    'cat'     => 'mtcre',
    'date'    => '2026-11-24',
    'level'   => 'Intermediate to advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcre-lab-10-vrrp-gateway-redundancy.svg',
    'summary' => 'Office-এর gateway যেন কখনো single point of failure না হয়: দুই MikroTik-এ VRRP v3, virtual IP 192.168.10.1, master/backup priority, preemption, master হলে DHCP server চালু করার script, ISP নষ্ট হলে Netwatch দিয়ে priority কমানো এবং failover পরীক্ষা।',
    'lab'     => <<<'LAB'
@overview
সব PC-র gateway একটা router হলে সেই router reboot/নষ্ট হলে পুরো office বন্ধ। **VRRP** (Virtual Router Redundancy Protocol) দুই বা ততোধিক router-কে একটা **virtual IP** ও **virtual MAC** শেয়ার করতে দেয়। যে router **master** সে virtual IP-র মালিক; master নীরব হলে (~৩ × advertisement interval) backup master হয়ে যায়। PC-গুলো কিছুই টের পায় না, কারণ তাদের gateway IP ও MAC একই থাকে।

শব্দ | মানে
VRID | virtual router-এর নম্বর (1–255), দুই router-এ একই
Priority | 1–254, বেশি = master হওয়ার অগ্রাধিকার (255 = address owner)
Preemption | বেশি priority-র router ফিরে এলে আবার master হবে কিনা
Advertisement interval | master কত ঘন ঘন "আমি আছি" বলে (default 1s)
Virtual MAC | `00:00:5E:00:01:<VRID>`

@scenario
Office LAN 192.168.10.0/24, সব PC-র gateway 192.168.10.1। দুটো router: GW-A (ISP-1) ও GW-B (ISP-2)। চাহিদা:

- স্বাভাবিক অবস্থায় GW-A master।
- GW-A বন্ধ বা LAN cable খুললে GW-B কয়েক সেকেন্ডে gateway হবে।
- GW-A-র ISP নষ্ট হলে (router চালু থাকলেও) GW-B master হবে।
- DHCP server শুধু master-এ চলবে।

@objectives
- প্রতিটা router-এ আসল IP ও VRRP interface
- VRRP v3, VRID, priority, preemption
- Virtual IP যোগ
- on-master / on-backup script দিয়ে DHCP
- Netwatch দিয়ে ISP tracking
- Failover ও failback পরীক্ষা

@requirements
- দুটো MikroTik RouterOS v7, প্রতিটার নিজস্ব WAN (বা lab-এ একই upstream)
- LAN switch, একটা PC
- MTCNA Lab 2 (DHCP, NAT), Lab 13 (Netwatch)

@topology
GW-A ether2 ও GW-B ether2 একই LAN switch-এ (bridge-lan)। GW-A ether1 → ISP-1, GW-B ether1 → ISP-2। PC-রা switch-এ, gateway 192.168.10.1।

@table
Item | GW-A | GW-B
Real LAN IP | 192.168.10.2/24 | 192.168.10.3/24
VRRP interface | vrrp-lan (vrid 10) | vrrp-lan (vrid 10)
Priority | 200 | 100
Virtual IP | 192.168.10.1/32 | 192.168.10.1/32
Preemption | yes | yes
DHCP server | master হলে চালু | master হলে চালু
WAN | ISP-1 (NAT) | ISP-2 (NAT)

@step প্রতিটা router-এ আসল LAN IP
#purpose
VRRP advertisement ও management-এর জন্য প্রতিটা router-এর নিজস্ব IP লাগে।
#config
[[term title="GW-A and GW-B - real addresses"]]
[admin@GW-A] > /interface bridge add name=bridge-lan
[admin@GW-A] > /interface bridge port add bridge=bridge-lan interface=ether2
[admin@GW-A] > /ip address add address=192.168.10.2/24 interface=bridge-lan
[admin@GW-B] > /interface bridge add name=bridge-lan
[admin@GW-B] > /interface bridge port add bridge=bridge-lan interface=ether2
[admin@GW-B] > /ip address add address=192.168.10.3/24 interface=bridge-lan
[admin@GW-A] > /ping 192.168.10.3 count=2
[[/term]]
#explain
দুই router-এর WAN, NAT (`out-interface=ether1 masquerade`) ও DNS MTCNA Lab 2-এর মতো আলাদাভাবে করা থাকবে।
#expected
GW-A ও GW-B একে অপরকে ping করতে পারে।

@step GW-A-তে VRRP interface (master)
#purpose
Virtual router তৈরি, বেশি priority দিয়ে।
#config
[[term title="GW-A - VRRP"]]
[admin@GW-A] > /interface vrrp add name=vrrp-lan interface=bridge-lan vrid=10 priority=200 interval=1s preemption-mode=yes version=3 comment="LAN gateway"
[admin@GW-A] > /ip address add address=192.168.10.1/32 interface=vrrp-lan comment="virtual gateway IP"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-10-a-vrrp.svg" alt="Winbox Interfaces VRRP tab new VRRP interface with VRID 10 priority 200" loading="lazy"><figcaption>Winbox: <strong>Interfaces → VRRP → +</strong> → Interface <em>bridge-lan</em>, VRID <em>10</em>, Priority <em>200</em>, Preemption ✓, Version <em>3</em> → OK। তারপর <strong>IP → Addresses</strong>-এ 192.168.10.1/32 vrrp-lan-এ।</figcaption></figure>
#explain
- Virtual IP **/32** হিসেবে VRRP interface-এ; subnet route আসল IP (192.168.10.2/24) থেকে আসে।
- `version=3` (RFC 5798) IPv4/IPv6 দুটোই; দুই router-এ একই version হতে হবে।
- VRRP v2-তে authentication ছিল, v3-তে নেই; নিরাপত্তার জন্য LAN-এ বাইরের VRRP (protocol 112) ঠেকানো যায় bridge filter দিয়ে।
#expected
GW-A-তে vrrp-lan **master** (R flag)।

@step GW-B-তে VRRP (backup)
#purpose
একই VRID ও virtual IP, কম priority।
#config
[[term title="GW-B - VRRP"]]
[admin@GW-B] > /interface vrrp add name=vrrp-lan interface=bridge-lan vrid=10 priority=100 interval=1s preemption-mode=yes version=3
[admin@GW-B] > /ip address add address=192.168.10.1/32 interface=vrrp-lan
[admin@GW-B] > /interface vrrp print
Flags: X - DISABLED; R - RUNNING; M - MASTER; B - BACKUP
Columns: NAME, INTERFACE, VRID, PRIORITY, INTERVAL, VERSION
#    NAME      INTERFACE   VRID  PRIORITY  INTERVAL  VERSION
0  B vrrp-lan  bridge-lan    10       100  1s              3
[[/term]]
#explain
Backup অবস্থায় VRRP interface running নয়, তাই virtual IP সক্রিয় নয় (দুই জায়গায় একই IP সংঘর্ষ হয় না)।
#expected
GW-B backup (B), GW-A master (M)।

@step DHCP: শুধু master-এ
#purpose
দুই router-এ DHCP চালু থাকলে একই IP দুইজনকে দেওয়ার ঝুঁকি। Master হলে চালু, backup হলে বন্ধ।
#config
[[term title="GW-A and GW-B - DHCP following VRRP"]]
[admin@GW-A] > /ip pool add name=lan-pool ranges=192.168.10.100-192.168.10.250
[admin@GW-A] > /ip dhcp-server add name=lan-dhcp interface=bridge-lan address-pool=lan-pool lease-time=8h disabled=yes
[admin@GW-A] > /ip dhcp-server network add address=192.168.10.0/24 gateway=192.168.10.1 dns-server=192.168.10.1
[admin@GW-A] > /interface vrrp set vrrp-lan on-master="/ip dhcp-server enable lan-dhcp" on-backup="/ip dhcp-server disable lan-dhcp"
[[/term]]
GW-B-তে একই চারটা command। তারপর GW-A-তে একবার:
[[term title="GW-A - start DHCP now"]]
[admin@GW-A] > /ip dhcp-server enable lan-dhcp
[admin@GW-A] > /ip dns set allow-remote-requests=yes servers=8.8.8.8,1.1.1.1
[[/term]]
#explain
- Gateway ও DNS হিসেবে **virtual IP** (192.168.10.1) দিন, আসল IP নয়।
- দুই router-এর pool একই রাখা যায় কারণ একসাথে একটাই চলে; তবে master বদলের পরে নতুন DHCP server পুরনো lease জানে না, তাই lease conflict এড়াতে `conflict-detection=yes` (default) সাহায্য করে। বিকল্প: দুই router-এ pool ভাগ করা (.100–.175 ও .176–.250) এবং দুটোই চালু রাখা।
#expected
শুধু master-এর DHCP server চালু।

@step Netwatch দিয়ে ISP tracking
#purpose
GW-A চালু কিন্তু ISP-1 নষ্ট হলে VRRP এমনিতে টের পায় না (LAN-এ advertisement চলছে)। Netwatch ISP পরীক্ষা করে priority কমিয়ে GW-B-কে master বানায়।
#config
[[term title="GW-A - track ISP-1"]]
[admin@GW-A] > /ip route add dst-address=8.8.4.4/32 gateway=203.0.113.1 comment="track host via ISP-1"
[admin@GW-A] > /tool netwatch add host=8.8.4.4 type=icmp interval=5s timeout=1s comment="ISP-1 track" down-script="/interface vrrp set vrrp-lan priority=50" up-script="/interface vrrp set vrrp-lan priority=200"
[[/term]]
#explain
- Track host-এর জন্য host route যাতে check সবসময় ISP-1 দিয়েই হয় (MTCRE Lab 2-এর ধারণা)।
- Priority 50 < GW-B-র 100, এবং preemption চালু, তাই GW-B master হয়। ISP ফিরে এলে 200, GW-A আবার master।
#expected
ISP-1 নষ্ট হলে ~৫–১০ সেকেন্ডে GW-B master।

@step Failover পরীক্ষা
#purpose
তিন ধরনের ঘটনা: router বন্ধ, LAN cable, ISP নষ্ট।
#config
PC থেকে লম্বা ping চালু রাখুন, তারপর GW-A বন্ধ করুন:
[[term title="Office PC"]]
C:\> ping -t 8.8.8.8
Reply from 8.8.8.8: bytes=32 time=24ms TTL=117
Request timed out.
Request timed out.
Reply from 8.8.8.8: bytes=32 time=31ms TTL=117
C:\> arp -a 192.168.10.1
  192.168.10.1          00-00-5e-00-01-0a     dynamic
[[/term]]
[[term title="GW-B - now master"]]
[admin@GW-B] > /interface vrrp print
Flags: R - RUNNING; M - MASTER
#    NAME      INTERFACE   VRID  PRIORITY
0 RM vrrp-lan  bridge-lan    10       100
[admin@GW-B] > /ip dhcp-server print
[admin@GW-B] > /log print where topics~"vrrp"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-10-b-state.svg" alt="Winbox VRRP on GW-B showing master state" loading="lazy"><figcaption>Winbox (GW-B): <strong>Interfaces → VRRP</strong>: State <em>master</em>।</figcaption></figure>
#explain
- ২–৩টা ping হারায় (৩ × 1s interval + ISP-2-তে নতুন NAT)।
- PC-র ARP-এ gateway MAC = virtual MAC 00:00:5E:00:01:**0A** (VRID 10 = 0x0A), তাই failover-এ PC-কে ARP বদলাতে হয় না।
- চলমান TCP connection (যেমন download) ভেঙে যাবে কারণ ISP ও NAT IP বদলেছে; নতুন connection স্বাভাবিক চলবে।
- GW-A চালু হলে preemption-এর কারণে আবার master।
#expected
অল্প বিরতিতে internet চলে, gateway IP বদলায় না।

@verify
[[term title="Verification"]]
[admin@GW-A] > /interface vrrp monitor vrrp-lan once
            state: master
  master-address: 192.168.10.2
   own-preference: 200
[admin@GW-B] > /interface vrrp monitor vrrp-lan once
            state: backup
  master-address: 192.168.10.2
[admin@GW-A] > /tool netwatch print
[[/term]]
- স্বাভাবিক অবস্থায় GW-A master, GW-B backup।
- GW-A বন্ধ / LAN cable খোলা / ISP-1 নষ্ট — তিন ক্ষেত্রেই GW-B master।
- সব সময় শুধু একটা DHCP server চালু।

@trouble
Problem | Cause | Fix
দুই router-ই master | একে অপরের advertisement পায় না (ভিন্ন VLAN/switch, firewall protocol 112) | একই LAN, input-এ `protocol=vrrp` accept
GW-A ফিরে এলে master হয় না | preemption-mode=no | preemption চালু, বা ইচ্ছাকৃত হলে রেখে দিন
Failover-এর পরে internet নেই | GW-B-র NAT/route নেই | GW-B আলাদা gateway হিসেবে পূর্ণ configured কিনা পরীক্ষা
PC IP পায় না failover-এর পরে | DHCP script কাজ করেনি | on-master script, `/log print where topics~"script"`
Version mismatch | এক দিকে v2, অন্য দিকে v3 | দুই দিকে version=3

@summary
দুই router-এ আসল IP, একই VRID-এ VRRP v3, priority ও preemption দিয়ে master/backup ঠিক করলাম, virtual IP /32 যোগ করলাম, on-master/on-backup script দিয়ে DHCP নিয়ন্ত্রণ, Netwatch দিয়ে ISP tracking এবং তিন ধরনের failover পরীক্ষা করলাম। এর মাধ্যমে MTCRE course-এর সব মূল module-এর lab শেষ।

@outcomes
- VRRP-র master election ও virtual MAC ব্যাখ্যা করতে পারবেন
- MikroTik-এ redundant gateway বানাতে পারবেন
- VRRP-র সাথে DHCP ও ISP tracking সমন্বয় করতে পারবেন
- Failover-এর প্রভাব (ARP, NAT, connection) বুঝবেন

@practice
1. দ্বিতীয় VRRP group (VRID 20, gateway 192.168.10.254) বানান যেখানে GW-B master, এবং অর্ধেক PC-কে সেই gateway দিন (load sharing)।
2. Interval 100ms করে failover সময় মাপুন।
3. VRRP-র সাথে recursive dual-WAN (MTCRE Lab 2) একসাথে চালান।

@seo
description: MTCRE Lab 10 বাংলায়: MikroTik VRRP v3 gateway redundancy, VRID priority preemption, virtual IP, on-master DHCP script, netwatch ISP tracking ও failover – RouterOS v7 Winbox ও CLI।
keywords: MikroTik VRRP, VRRP gateway redundancy, VRRP priority preemption, virtual MAC, VRRP DHCP script, MikroTik high availability, MTCRE VRRP lab bangla
LAB,
];
