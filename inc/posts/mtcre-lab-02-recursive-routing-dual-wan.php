<?php
return [
    'title'   => 'MTCRE Lab 2: Recursive Routing দিয়ে Dual WAN Failover – Scope ও Target-Scope হাতে-কলমে',
    'cat'     => 'mtcre',
    'date'    => '2026-11-16',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcre-lab-02-recursive-routing-dual-wan.svg',
    'summary' => 'ISP-র gateway ping-এ সাড়া দিলেও internet বন্ধ থাকতে পারে। 8.8.8.8 ও 1.1.1.1-কে recursive gateway বানিয়ে check-gateway দিয়ে আসল internet পরীক্ষা, দুই ISP-তে NAT, blackhole সুরক্ষা এবং failover পরীক্ষা।',
    'lab'     => <<<'LAB'
@overview
MTCNA Lab 6-এ `check-gateway=ping` দিয়ে failover করেছিলাম, কিন্তু সেটা শুধু **ISP-র gateway** পরীক্ষা করে। বাস্তবে প্রায়ই ISP-র router চালু থাকে (gateway ping হয়) অথচ ISP-র upstream বন্ধ, internet নেই। সমাধান: gateway হিসেবে **দূরের একটা host** (যেমন 8.8.8.8) ব্যবহার করা, যেটা ISP-1-এর মধ্য দিয়েই পৌঁছায়। একে বলে **recursive routing**, কারণ router-কে gateway (8.8.8.8) খুঁজতে আরেকটা route দেখতে হয়।

এর জন্য বুঝতে হবে **scope** ও **target-scope** (Lab 1):
- Route-এর gateway খোঁজা হয় এমন route দিয়ে যার **scope ≤ এই route-এর target-scope**।
- Default static route: scope 30, target-scope 10 → gateway শুধু connected route (scope 10) দিয়ে খোঁজে।
- Recursive-এর জন্য default route-এ **target-scope=11**, আর host route (8.8.8.8/32)-এ **scope=10**।

@scenario
Office-GW-এ দুটো ISP: ISP-1 (fiber, primary) ও ISP-2 (backup)। মাঝে মাঝে ISP-1-এর gateway চালু থাকে কিন্তু internet থাকে না, আর office অন্ধকারে থাকে। চাহিদা: আসল internet না থাকলে ২০–৩০ সেকেন্ডের মধ্যে ISP-2-তে যাওয়া, ISP-1 ফিরে এলে আবার ফেরা।

@objectives
- দুই WAN-এর address ও NAT
- Host route-এ scope
- Recursive default route-এ target-scope ও check-gateway
- Blackhole দিয়ে check host ভুল পথে যাওয়া রোধ
- Failover ও failback পরীক্ষা
- Router নিজের traffic ও existing connection নিয়ে সতর্কতা

@requirements
- Office-GW (MTCNA labs), ether1 ISP-1, ether2 ISP-2, LAN bridge-lan 192.168.10.0/24
- Lab-এ দুই ISP simulate করতে দুটো MikroTik/CHR যাদের পেছনে internet বা 8.8.8.8/1.1.1.1-এর loopback
- MTCRE Lab 1

@topology
Office-GW ether1 → ISP-1 gateway 203.0.113.1 → … → 8.8.8.8। ether2 → ISP-2 gateway 198.51.100.1 → … → 1.1.1.1। LAN bridge-lan।

@table
Route | Dst | Gateway | Distance | Scope | Target-scope | Check
host-1 | 8.8.8.8/32 | 203.0.113.1 | 1 | 10 | 10 | –
host-2 | 1.1.1.1/32 | 198.51.100.1 | 1 | 10 | 10 | –
default-1 | 0.0.0.0/0 | 8.8.8.8 | 1 | 30 | 11 | ping
default-2 | 0.0.0.0/0 | 1.1.1.1 | 2 | 30 | 11 | ping
protect-1 | 8.8.8.8/32 | blackhole | 20 | – | – | –
protect-2 | 1.1.1.1/32 | blackhole | 20 | – | – | –

@step দুই WAN-এর address, list ও NAT
#purpose
দুটো ISP-র সাথে যুক্ত হওয়া এবং যেকোনো WAN দিয়ে বের হলে সেই WAN-এর IP দিয়ে NAT।
#config
[[term title="Office-GW - two WANs"]]
[admin@Office-GW] > /ip address add address=203.0.113.2/30 interface=ether1 comment="ISP-1"
[admin@Office-GW] > /ip address add address=198.51.100.2/30 interface=ether2 comment="ISP-2"
[admin@Office-GW] > /interface list member add list=WAN interface=ether2
[admin@Office-GW] > /ip firewall nat add chain=srcnat out-interface=ether1 action=masquerade comment="NAT ISP-1"
[admin@Office-GW] > /ip firewall nat add chain=srcnat out-interface=ether2 action=masquerade comment="NAT ISP-2"
[admin@Office-GW] > /ip dhcp-client print
[[/term]]
#explain
- প্রতিটা WAN-এর জন্য আলাদা masquerade, যাতে ISP বদলালে সঠিক IP ব্যবহার হয়।
- DHCP client থাকলে তার `add-default-route=no` করুন, নাহলে নিজে default route বসাবে।
#expected
দুই gateway ping হয়।

@step Check host-এর জন্য host route (scope 10)
#purpose
8.8.8.8 সবসময় ISP-1 দিয়ে এবং 1.1.1.1 সবসময় ISP-2 দিয়ে পৌঁছাবে।
#config
[[term title="Office-GW - host routes"]]
[admin@Office-GW] > /ip route add dst-address=8.8.8.8/32 gateway=203.0.113.1 scope=10 comment="check host ISP-1"
[admin@Office-GW] > /ip route add dst-address=1.1.1.1/32 gateway=198.51.100.1 scope=10 comment="check host ISP-2"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-02-a-host-route.svg" alt="Winbox New Route 8.8.8.8/32 via 203.0.113.1 with scope 10" loading="lazy"><figcaption>Winbox: <strong>IP → Routes → +</strong> → Dst. Address <em>8.8.8.8/32</em>, Gateway <em>203.0.113.1</em>, Scope <em>10</em> → OK।</figcaption></figure>
#explain
- scope=10 দেওয়ায় এই route এখন অন্য route-এর gateway resolve করতে পারবে, যাদের target-scope ≥ 10।
- এর ফলে office-এর কেউ 8.8.8.8 DNS ব্যবহার করলে সবসময় ISP-1 দিয়ে যাবে; DNS-এর জন্য অন্য server (যেমন 8.8.4.4) ব্যবহার করুন।
#expected
দুটো host route active।

@step Recursive default route
#purpose
Default route-এর gateway হবে 8.8.8.8 (সরাসরি connected নয়), router host route দেখে বুঝবে আসলে 203.0.113.1-এ পাঠাতে হবে।
#config
[[term title="Office-GW - recursive default routes"]]
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=8.8.8.8 target-scope=11 check-gateway=ping distance=1 comment="ISP-1 (checked via 8.8.8.8)"
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=1.1.1.1 target-scope=11 check-gateway=ping distance=2 comment="ISP-2 backup"
[admin@Office-GW] > /ip route print detail where dst-address=0.0.0.0/0
 0  As dst-address=0.0.0.0/0 gateway=8.8.8.8 immediate-gw=203.0.113.1%ether1
       check-gateway=ping distance=1 scope=30 target-scope=11
 1   s dst-address=0.0.0.0/0 gateway=1.1.1.1 immediate-gw=198.51.100.1%ether2
       check-gateway=ping distance=2 scope=30 target-scope=11
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-02-b-recursive-default.svg" alt="Winbox New Route 0.0.0.0/0 gateway 8.8.8.8, check gateway ping, target scope 11" loading="lazy"><figcaption>Winbox: <strong>IP → Routes → +</strong> → Dst <em>0.0.0.0/0</em>, Gateway <em>8.8.8.8</em>, Check Gateway <em>ping</em>, Distance, Target Scope <em>11</em>।</figcaption></figure>
#explain
- `target-scope=11` → gateway 8.8.8.8 খুঁজতে scope ≤ 11 route ব্যবহার করা যাবে, তাই host route (scope 10) পাওয়া যায়।
- **immediate-gw** দেখায় আসল next hop: 203.0.113.1%ether1।
- check-gateway এখন 8.8.8.8 ping করে, অর্থাৎ ISP-1-এর পুরো পথ পরীক্ষা হয়।
#expected
default-1 active, immediate-gw ISP-1।

@step Blackhole: check host যেন ভুল পথে না যায়
#purpose
ISP-1-এর link physically down হলে host route 8.8.8.8 inactive হয়, তখন 8.8.8.8 default route (ISP-2) দিয়ে পৌঁছে যায়, check সফল হয় এবং default-1 আবার active দেখায় (ভুল)! Blackhole এটা আটকায়।
#config
[[term title="Office-GW - protect check hosts"]]
[admin@Office-GW] > /ip route add dst-address=8.8.8.8/32 blackhole distance=20 comment="8.8.8.8 never via ISP-2"
[admin@Office-GW] > /ip route add dst-address=1.1.1.1/32 blackhole distance=20 comment="1.1.1.1 never via ISP-1"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcre-02-c-route-list.svg" alt="Winbox Route List with recursive default routes and blackhole protection" loading="lazy"><figcaption>Winbox <strong>Route List</strong>: "recursive via" gateway, distance 2 backup এবং distance 20 blackhole।</figcaption></figure>
#explain
Host route (distance 1) চালু থাকলে blackhole (20) কাজ করে না; host route চলে গেলে blackhole active হয় এবং 8.8.8.8-এ কিছুই যায় না, তাই check ব্যর্থ, default-1 inactive।
#expected
দুটো blackhole route inactive অবস্থায় অপেক্ষা করছে।

@step Failover পরীক্ষা
#purpose
তিন ধরনের ব্যর্থতা পরীক্ষা: link down, gateway চালু কিন্তু upstream নেই, এবং ফিরে আসা।
#config
ISP-1 router-এ upstream বন্ধ করুন (gateway 203.0.113.1 চালু থাকে) এবং দেখুন:
[[term title="Office-GW - failover"]]
[admin@Office-GW] > /ip route print where dst-address=0.0.0.0/0
Flags: A - ACTIVE; s - STATIC
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS  GATEWAY   DISTANCE
    s 0.0.0.0/0  8.8.8.8          1
   As 0.0.0.0/0  1.1.1.1          2
[admin@Office-GW] > /tool traceroute 9.9.9.9 count=1
 # ADDRESS       LOSS  SENT  LAST
 1 198.51.100.1  0%       1  1.8ms
[admin@Office-GW] > /log print where message~"gateway"
[[/term]]
#explain
- check-gateway প্রতি ১০ সেকেন্ডে ping করে, পরপর দুটো ব্যর্থ হলে (~20 সেকেন্ড) route inactive।
- **চলমান connection** NAT-এর কারণে পুরনো IP-তে আটকে থাকতে পারে। দ্রুত পরিষ্কার করতে: `/ip firewall connection remove [find]` (বা netwatch script দিয়ে)।
- ISP-1 ফিরে এলে 8.8.8.8 আবার সাড়া দেয়, default-1 নিজে থেকে active (failback)।
#expected
~20 সেকেন্ডে ISP-2-এ, ফিরে এলে ISP-1-এ।

@step অতিরিক্ত নির্ভরযোগ্যতা: দুই check host
#purpose
একটা public host (8.8.8.8) কোনো কারণে ping block করলে ভুল failover হতে পারে। দুটো host দিয়ে ECMP-ভিত্তিক check আরও নির্ভরযোগ্য।
#config
[[term title="Office-GW - second check host for ISP-1"]]
[admin@Office-GW] > /ip route add dst-address=208.67.222.222/32 gateway=203.0.113.1 scope=10 comment="2nd check host ISP-1"
[admin@Office-GW] > /ip route add dst-address=208.67.222.222/32 blackhole distance=20
[admin@Office-GW] > /ip route add dst-address=0.0.0.0/0 gateway=208.67.222.222 target-scope=11 check-gateway=ping distance=1 comment="ISP-1 (checked via OpenDNS)"
[[/term]]
#explain
এখন ISP-1-এর দুটো default route (দুই check host) ECMP-তে active; একটা host ব্যর্থ হলেও অন্যটা ISP-1 চালু রাখে, দুটোই ব্যর্থ হলে ISP-2।
#expected
ISP-1 দুটো route নিয়ে active।

@verify
[[term title="Verification"]]
[admin@Office-GW] > /ip route print where dst-address=0.0.0.0/0 or dst-address~"/32"
[admin@Office-GW] > /ip route check 9.9.9.9
[admin@Office-GW] > /ping 8.8.8.8 count=3
[[/term]]
- স্বাভাবিক অবস্থায় LAN-এর traffic ISP-1 দিয়ে (whatismyip-এ ISP-1-এর IP)।
- ISP-1-এর upstream বন্ধ করলে ~20 সেকেন্ডে ISP-2।
- ISP-1 link খুলে দিলেও blackhole-এর কারণে ভুল active দেখায় না।

@trouble
Problem | Cause | Fix
Default route "unreachable" | target-scope 10 (default) | target-scope=11, host route scope=10
ISP-1 link খুললেও failover হয় না | blackhole নেই; 8.8.8.8 ISP-2 দিয়ে পৌঁছে যাচ্ছে | blackhole distance 20
Failover হয়, কিন্তু কিছু app চলে না | পুরনো NAT connection | connection table পরিষ্কার
ভুল করে failover হয় | check host ping সীমিত/বন্ধ | দুটো check host, ভিন্ন provider
LAN-এর 8.8.8.8 DNS ISP-2-এ যায় না | host route সব traffic ISP-1-এ বাঁধে | DNS-এর জন্য অন্য server

@summary
Host route-এ scope=10 ও default route-এ target-scope=11 দিয়ে recursive gateway বানালাম, check-gateway দিয়ে আসল internet পরীক্ষা, blackhole দিয়ে ভুল সাফল্য রোধ এবং দুই check host দিয়ে নির্ভরযোগ্যতা বাড়ালাম। এটা Netwatch script ছাড়াই স্বয়ংক্রিয় dual-WAN failover।

@outcomes
- scope ও target-scope দিয়ে recursive route বানাতে পারবেন
- Dual WAN failover নির্ভরযোগ্যভাবে configure করতে পারবেন
- Failover-এর পরে connection-সংক্রান্ত সমস্যা বুঝবেন

@practice
1. ISP-2-এর জন্যও দ্বিতীয় check host যোগ করুন।
2. Netwatch দিয়ে failover হলে email/telegram পাঠান (MTCNA Lab 13)।
3. দুই ISP-তে একসাথে load balance (PCC) – পরের lab-এর policy routing দিয়ে চেষ্টা করুন।

@seo
description: MTCRE Lab 2 বাংলায়: MikroTik recursive routing dual WAN failover, scope target-scope, check-gateway 8.8.8.8, blackhole protection – RouterOS v7 Winbox ও CLI step-by-step।
keywords: MikroTik recursive routing, MikroTik dual WAN failover, scope target-scope, check-gateway, MikroTik two ISP, MTCRE lab bangla, RouterOS v7 failover
LAB,
];
