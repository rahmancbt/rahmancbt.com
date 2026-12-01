<?php
return [
    'title'   => 'CCNA Lab 4: Static Route, Default Route ও Floating Static Route Configuration',
    'cat'     => 'ccna',
    'date'    => '2026-09-10',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-04-static-and-default-routes.svg',
    'summary' => 'তিনটা router-এর মধ্যে হাতে route দেওয়া, ISP-র দিকে default route পাঠানো এবং main link বন্ধ হলে নিজে থেকে চালু হওয়া backup (floating static) route তৈরি করা।',
    'lab'     => <<<'LAB'
@overview
Router নিজের সাথে সরাসরি যুক্ত network চেনে। দূরের network-এ পৌঁছাতে তাকে route শেখাতে হয়। **Static route** হলো admin-এর হাতে লেখা route। ছোট branch office, ISP-র দিকে **default route** আর backup link-এর **floating static route**, এগুলো real network-এ প্রতিদিন ব্যবহার হয়।

@scenario
একটা company-র দুটো office router (**R1**, **R2**) আর একটা ISP router (**R3**)। R1 থেকে internet-এ যাওয়ার মূল পথ R2 হয়ে। একটা সস্তা backup link R1 থেকে সরাসরি R3-তে আছে। Management চায়: main link নষ্ট হলে internet যেন নিজে থেকেই backup link দিয়ে চলে।

@objectives
- Static route দিয়ে দূরের LAN-এ পৌঁছানো
- Default route (0.0.0.0/0) দিয়ে internet traffic পাঠানো
- Return route-এর গুরুত্ব বোঝা
- Administrative distance দিয়ে floating static route তৈরি করা
- Failover test করা

@requirements
- Cisco Packet Tracer বা ৩টা Cisco router (প্রতিটায় কমপক্ষে ৩টা interface)
- ২টা PC
- Basic IP addressing ও subnetting (/30, /24) জ্ঞান

@topology
R1–R2–R3 হলো main path। R1–R3 সরাসরি link হলো backup। R3-এর Loopback0 (8.8.8.8) internet-কে simulate করে।

@table
Device | Interface | IP Address | Subnet Mask | Connected to | Role
R1 | G0/0 | 192.168.1.1 | 255.255.255.0 | PC-A LAN | LAN A gateway
R1 | G0/1 | 10.0.12.1 | 255.255.255.252 | R2 | Main link
R1 | G0/2 | 10.0.13.1 | 255.255.255.252 | R3 | Backup link
R2 | G0/0 | 192.168.2.1 | 255.255.255.0 | PC-B LAN | LAN B gateway
R2 | G0/1 | 10.0.12.2 | 255.255.255.252 | R1 | Main link
R2 | G0/2 | 10.0.23.1 | 255.255.255.252 | R3 | To ISP
R3 | G0/2 | 10.0.23.2 | 255.255.255.252 | R2 | ISP
R3 | G0/1 | 10.0.13.2 | 255.255.255.252 | R1 | ISP backup
R3 | Lo0 | 8.8.8.8 | 255.255.255.255 | – | "Internet"
PC-A | NIC | 192.168.1.10 | 255.255.255.0 | gateway 192.168.1.1 | User
PC-B | NIC | 192.168.2.10 | 255.255.255.0 | gateway 192.168.2.1 | User

@step সব interface-এ IP দেওয়া
#purpose
Routing-এর আগে প্রতিটা link-এ সঠিক IP থাকতে হবে; next-hop সবসময় directly connected subnet-এ থাকে।
#config
Table অনুযায়ী প্রতিটা router-এর interface-এ IP দিন, যেমন:
[[term title="R1 - interfaces"]]
R1(config)# interface g0/0
R1(config-if)# ip address 192.168.1.1 255.255.255.0
R1(config-if)# no shutdown
R1(config-if)# interface g0/1
R1(config-if)# ip address 10.0.12.1 255.255.255.252
R1(config-if)# no shutdown
R1(config-if)# interface g0/2
R1(config-if)# ip address 10.0.13.1 255.255.255.252
R1(config-if)# no shutdown
[[/term]]
#explain
/30 (255.255.255.252) subnet-এ শুধু ২টা usable IP, router-to-router link-এর জন্য উপযুক্ত।
#expected
`show ip interface brief`-এ সব interface up/up।

@step R1-এ static ও default route দেওয়া
#purpose
R1 জানে না 192.168.2.0 বা internet কোথায়। আমরা বলে দেব: "এগুলোর জন্য R2 (10.0.12.2)-কে পাঠাও"।
#config
[[term title="R1 - static and default routes"]]
R1(config)# ip route 192.168.2.0 255.255.255.0 10.0.12.2
R1(config)# ip route 0.0.0.0 0.0.0.0 10.0.12.2
[[/term]]
#explain
- `ip route <network> <mask> <next-hop>` → নির্দিষ্ট network-এর পথ।
- `0.0.0.0 0.0.0.0` → **default route**: যে destination-এর জন্য অন্য কোনো route নেই, সব এখানে যাবে (internet)।
#expected
`show ip route`-এ "S 192.168.2.0" আর "S* 0.0.0.0/0" দেখাবে এবং "Gateway of last resort is 10.0.12.2"।

@step R2 ও R3-এ return route দেওয়া
#purpose
Ping শুধু যাওয়া নয়, reply ফেরাও লাগে। প্রতিটা router-এর ফেরার পথ না থাকলে ping fail করবে। এটা নতুনদের সবচেয়ে সাধারণ ভুল।
#config
[[term title="R2 and R3 - return routes"]]
R2(config)# ip route 192.168.1.0 255.255.255.0 10.0.12.1
R2(config)# ip route 0.0.0.0 0.0.0.0 10.0.23.2
R3(config)# interface loopback 0
R3(config-if)# ip address 8.8.8.8 255.255.255.255
R3(config-if)# exit
R3(config)# ip route 192.168.0.0 255.255.252.0 10.0.23.1
R3(config)# ip route 10.0.12.0 255.255.255.252 10.0.23.1
[[/term]]
#explain
- R3-এ `192.168.0.0 255.255.252.0` হলো **summary route**: 192.168.0.0 থেকে 192.168.3.255 পর্যন্ত (LAN A ও LAN B দুটোই) একটা route-এ।
- Loopback-এর IP সবসময় up থাকে, তাই internet simulate করতে ভালো।
#expected
PC-A থেকে PC-B এবং 8.8.8.8-এ ping সফল হবে।

@step Floating static route (backup) তৈরি করা
#purpose
Main route-এর **administrative distance (AD)** 1। Backup route-এ বড় AD (200) দিলে সেটা routing table-এ লুকিয়ে থাকে, main route চলে গেলেই সক্রিয় হয়।
#config
[[term title="R1 - floating default route"]]
R1(config)# ip route 0.0.0.0 0.0.0.0 10.0.13.2 200
[[/term]]
#explain
- শেষের `200` হলো AD। Router একই prefix-এর জন্য কম AD-র route পছন্দ করে।
- Floating route কাজ করে শুধু **একই prefix**-এর জন্য। ভিন্ন prefix হলে router সবসময় longest match বেছে নেয়, AD যাই হোক।
#expected
এখন `show ip route`-এ backup route **দেখাবে না** (কারণ main route সক্রিয়)। এটাই সঠিক।

@step Failover test করা
#purpose
Backup সত্যিই কাজ করে কিনা নিশ্চিত হওয়া।
#config
[[term title="R1 - failover test"]]
R1(config)# interface g0/1
R1(config-if)# shutdown
R1(config-if)# end
R1# show ip route static
Gateway of last resort is 10.0.13.2 to network 0.0.0.0

S*    0.0.0.0/0 [200/0] via 10.0.13.2
R1# ping 8.8.8.8
!!!!!
Success rate is 100 percent (5/5), round-trip min/avg/max = 1/1/2 ms
[[/term]]
#explain
Main link বন্ধ হতেই AD 1-এর route চলে গেছে, তাই AD 200-এর backup route `[200/0]` সক্রিয় হয়েছে।
#expected
Ping 8.8.8.8 সফল। Test শেষে `no shutdown` দিয়ে link আবার চালু করুন; main route ফিরে আসবে।

@verify
[[term title="R1 - normal state"]]
R1# show ip route static
Gateway of last resort is 10.0.12.2 to network 0.0.0.0

S*    0.0.0.0/0 [1/0] via 10.0.12.2
S     192.168.2.0/24 [1/0] via 10.0.12.2
R1# traceroute 8.8.8.8 source g0/0
  1 10.0.12.2 1 msec 0 msec 1 msec
  2 10.0.23.2 1 msec 1 msec 0 msec
[[/term]]
- **Normal অবস্থায়:** traceroute R2 (10.0.12.2) হয়ে যায়।
- **Main link down:** default route `[200/0] via 10.0.13.2` হয়ে যায় এবং 8.8.8.8 ping হয়।
- **Link up করলে:** আবার `[1/0] via 10.0.12.2` ফিরে আসে।

> warn: Floating static route শুধু interface down হলে কাজ করে। দূরে সমস্যা হলে (link up কিন্তু ISP নষ্ট) route বদলায় না, আর ফেরার পথও নিজে বদলায় না। Production-এ IP SLA + `track` অথবা OSPF (Lab 5) ব্যবহার করা হয়।

@trouble
Problem | Possible Cause | Solution
Ping যায় কিন্তু reply আসে না | Far-end router-এ return route নেই | R2/R3-এ return route দিন
"% Invalid next hop address" | Next-hop directly connected নয় | নিজের subnet-এর neighbour IP দিন
Backup route কখনো সক্রিয় হয় না | AD main route-এর সমান বা কম | AD 200 দিন, prefix main route-এর সমান রাখুন
দুই link-এ traffic ভাগ হয়ে যায় | দুই route-এর AD সমান | Backup-এ বেশি AD দিন

@summary
আমরা তিনটা router-এ static route, default route আর summary route দিয়ে পূর্ণ connectivity তৈরি করেছি। Return route কেন লাগে তা দেখেছি। তারপর AD 200 দিয়ে floating static route বানিয়ে main link বন্ধ করে failover test করেছি।

@outcomes
- Static, default ও summary route লিখতে পারবেন
- Administrative distance বুঝে route-এর অগ্রাধিকার ঠিক করতে পারবেন
- Floating static route দিয়ে backup link বানাতে পারবেন
- `show ip route` পড়ে routing সমস্যা ধরতে পারবেন

@practice
- R2-তে LAN B-র জন্য backup route দিন যা R3 হয়ে যায়, AD 210 দিয়ে।
- R3-এর summary route সরিয়ে দুটো আলাদা /24 route দিন এবং table-এর পার্থক্য দেখুন।
- `ip sla` আর `track` দিয়ে 8.8.8.8 ping-এর উপর নির্ভরশীল default route বানানোর চেষ্টা করুন।

@seo
description: Cisco static route, default route ও floating static route configuration বাংলায়: administrative distance, return route, summary route ও failover test। CCNA lab।
keywords: static route CCNA, default route Cisco, floating static route, administrative distance, CCNA routing lab, Packet Tracer
LAB,
];
