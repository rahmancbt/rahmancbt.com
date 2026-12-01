<?php
return [
    'title'   => 'MikroTik Lab 4: OSPF ও eBGP Configuration – RouterOS v7 (CLI + Winbox Step-by-Step)',
    'cat'     => 'mikrotik',
    'date'    => '2026-12-01',
    'level'   => 'Intermediate to advanced',
    'time'    => '75 min lab',
    'image'   => '/images/blog/mikrotik-ospf-bgp-lab.svg',
    'summary' => 'Company-র তিনটা MikroTik router OSPF দিয়ে route শেয়ার করবে, edge router ISP-র সাথে eBGP চালাবে, এবং ISP-র default route OSPF দিয়ে সব branch-এ পৌঁছাবে। প্রতিটা step CLI ও Winbox দুইভাবেই।',
    'lab'     => <<<'LAB'
@overview
অনেক company ও ISP-র design এমন: ভেতরে **OSPF** (branch-গুলো নিজে থেকে একে অপরকে খুঁজে পায়) আর edge-এ **BGP** (company নিজের public IP block ISP-কে announce করে)। RouterOS v7-এ OSPF ও BGP সম্পূর্ণ নতুনভাবে লেখা হয়েছে। এই lab-এ প্রতিটা step terminal command ও Winbox screen দুইভাবে দেখানো হয়েছে।

> warn: এই lab শুধু RouterOS v7-এর জন্য। v6-এর `/routing ospf network` বা `/routing bgp peer` command v7-এ নেই। Version দেখুন: `/system resource print`।

@scenario
একটা company-র দুটো branch router (R1, R2) আর একটা edge router (R3)। Company-র নিজস্ব public block **198.51.100.0/24**। চাহিদা:

- Branch-গুলো একে অপরের LAN নিজে থেকে শিখবে, একটা link নষ্ট হলে অন্য পথে যাবে।
- Edge router ISP (AS 65002)-র সাথে eBGP চালিয়ে company-র block announce করবে।
- ISP শুধু default route পাঠাবে, যা OSPF দিয়ে সব branch-এ যাবে; branch-এ কোনো static route থাকবে না।

@objectives
- Loopback তৈরি করে router ID হিসেবে ব্যবহার করা
- v7 OSPF: instance, area ও interface template
- ptp link ও passive interface বোঝা
- BGP announcement-এর জন্য blackhole route ও address list
- Routing filter দিয়ে শুধু default route গ্রহণ
- eBGP connection ও `originate-default`

@requirements
- ৪টা MikroTik (RouterOS v7) বা CHR VM (GNS3/EVE-NG)
- Winbox 3.40+ বা Winbox 4
- MikroTik Lab 1 এবং OSPF/BGP-র মৌলিক ধারণা (CCNA Lab 7, CCNP Lab 2)

@topology
R1 ও R2 একে অপরের সাথে এবং R3-এর সাথে যুক্ত (triangle, OSPF area 0)। R3-এর ether1 ISP-র সাথে eBGP।

@table
Router | Loopback / Router ID | Interfaces | Role
R1 Branch-A | 1.1.1.1 | ether1 10.0.13.1/30 (R3), ether3 10.0.12.1/30 (R2), ether2 LAN 192.168.1.1/24 | OSPF
R2 Branch-B | 2.2.2.2 | ether1 10.0.23.1/30 (R3), ether3 10.0.12.2/30 (R1), ether2 LAN 192.168.2.1/24 | OSPF
R3 Edge | 3.3.3.3 | ether2 10.0.13.2/30, ether3 10.0.23.2/30, ether1 WAN 203.0.113.2/30 | OSPF + eBGP AS 65001
ISP | 9.9.9.9 | 203.0.113.1/30 | eBGP AS 65002

@step Identity, loopback ও address দেওয়া
#purpose
Loopback কোনো cable-এর উপর নির্ভর করে না, তাই কখনো down হয় না। এটাকে router ID হিসেবে ব্যবহার করলে ID স্থির থাকে। RouterOS-এ loopback = খালি bridge।
#config
[[term title="R1 - identity, loopback and addresses"]]
[admin@MikroTik] > /system identity set name=R1
[admin@R1] > /interface bridge add name=loopback
[admin@R1] > /ip address add address=1.1.1.1/32 interface=loopback
[admin@R1] > /ip address add address=10.0.13.1/30 interface=ether1 comment="to R3"
[admin@R1] > /ip address add address=10.0.12.1/30 interface=ether3 comment="to R2"
[admin@R1] > /ip address add address=192.168.1.1/24 interface=ether2 comment="Branch-A LAN"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/01-loopback-address.svg" alt="Winbox: IP, Addresses, add 1.1.1.1/32 on interface loopback" loading="lazy"><figcaption>Winbox: <strong>IP → Addresses → +</strong>, Address 1.1.1.1/32, Interface <em>loopback</em>, OK।</figcaption></figure>
R2 ও R3-তে table অনুযায়ী একইভাবে করুন।
#explain
`/32` → loopback-এ একটা মাত্র address।
#expected
`/ip address print`-এ সব address।

@step OSPF instance তৈরি করা
#purpose
v7 OSPF-এর তিন অংশ: **instance** (process ও router ID), **area**, **interface template**। প্রথমে instance।
#config
[[term title="R1 - OSPF instance"]]
[admin@R1] > /routing ospf instance add name=ospf-1 version=2 router-id=1.1.1.1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/02-ospf-instance.svg" alt="Winbox: Routing, OSPF, Instances, new instance" loading="lazy"><figcaption>Winbox: <strong>Routing → OSPF → Instances → +</strong>, Name <em>ospf-1</em>, Router ID <em>1.1.1.1</em>।</figcaption></figure>
#explain
`version=2` → IPv4-এর OSPFv2।
#expected
Instances tab-এ ospf-1।

@step Backbone area তৈরি করা
#purpose
সব router area 0 (backbone)-এ থাকবে।
#config
[[term title="R1 - area 0"]]
[admin@R1] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/03-ospf-area.svg" alt="Winbox: OSPF Areas tab, new area backbone" loading="lazy"><figcaption>Winbox: <strong>Areas → +</strong>, Name <em>backbone</em>, Instance <em>ospf-1</em>, Area ID <em>0.0.0.0</em>।</figcaption></figure>
#explain
Area ID 0.0.0.0 = area 0।
#expected
Areas tab-এ backbone।

@step Interface template দিয়ে network যোগ করা
#purpose
কোন interface/network OSPF-এ থাকবে তা template ঠিক করে। Router-to-router link **ptp** (DR election লাগে না, দ্রুত neighbor), loopback ও LAN **passive** (advertise হবে, কিন্তু hello যাবে না)।
#config
[[term title="R1 - interface templates"]]
[admin@R1] > /routing ospf interface-template add area=backbone networks=1.1.1.1/32 passive
[admin@R1] > /routing ospf interface-template add area=backbone networks=192.168.1.0/24 passive
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether1 networks=10.0.13.0/30 type=ptp cost=10
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether3 networks=10.0.12.0/30 type=ptp cost=10
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/04-ospf-interface-template.svg" alt="Winbox: OSPF Interface Templates, new template type ptp" loading="lazy"><figcaption>Winbox: <strong>Interface Templates → +</strong>, Networks <em>10.0.13.0/30</em>, Area <em>backbone</em>, Type <em>ptp</em>। Loopback ও LAN-এ <em>Passive</em> tick।</figcaption></figure>
R2 ও R3-তে নিজের address দিয়ে একইভাবে instance, area ও template দিন।
> warn: R3-এর WAN ether1 কখনো OSPF template-এ যোগ করবেন না; ISP-র সাথে শুধু BGP।
#explain
- `networks` → এই subnet-এর address থাকা interface OSPF-এ।
- `cost=10` → link-এর cost; ছোট cost-এর পথ পছন্দ হয়।
#expected
neighbor router configure হলে কয়েক সেকেন্ডে neighbor আসবে।

@step OSPF neighbor ও route check করা
#purpose
BGP-তে যাওয়ার আগে নিশ্চিত হওয়া যে ভেতরের routing ঠিক আছে।
#config
[[term title="R1 - neighbors and OSPF routes"]]
[admin@R1] > /routing ospf neighbor print
 0  D instance=ospf-1 area=backbone address=10.0.13.2 router-id=3.3.3.3 state="Full"
 1  D instance=ospf-1 area=backbone address=10.0.12.2 router-id=2.2.2.2 state="Full"
[admin@R1] > /ip route print where ospf
    DST-ADDRESS      GATEWAY           DISTANCE
DAo 2.2.2.2/32       10.0.12.2%ether3       110
DAo 3.3.3.3/32       10.0.13.2%ether1       110
DAo 192.168.2.0/24   10.0.12.2%ether3       110
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/05-ospf-neighbors.svg" alt="Winbox: OSPF Neighbors tab, state Full" loading="lazy"><figcaption>Winbox: <strong>Neighbors</strong> tab-এ দুই neighbor <em>Full</em>।</figcaption></figure>
#explain
`DAo` → Dynamic, Active, OSPF। Distance 110 = OSPF।
#expected
দুই neighbor Full; অন্য branch-এর LAN route দেখা যাচ্ছে।

@step BGP-র প্রস্তুতি: announce list ও input filter
#purpose
BGP শুধু সেই prefix announce করে যা routing table-এ আছে, তাই company block-এর জন্য **blackhole route** লাগে। Address list বলে কী announce হবে, আর input filter ISP থেকে শুধু default route নেয়।
#config
[[term title="R3 - announce list and input filter"]]
[admin@R3-Edge] > /ip address add address=203.0.113.2/30 interface=ether1 comment="WAN to ISP"
[admin@R3-Edge] > /ip route add dst-address=198.51.100.0/24 blackhole comment="our public block, for BGP"
[admin@R3-Edge] > /ip firewall address-list add list=bgp-networks address=198.51.100.0/24
[admin@R3-Edge] > /routing filter rule add chain=isp-in rule="if (dst == 0.0.0.0/0) { accept }"
[admin@R3-Edge] > /routing filter rule add chain=isp-in rule="reject"
[[/term]]
#explain
- `blackhole` route → prefix routing table-এ থাকে; ভেতরের নির্দিষ্ট subnet-এর route আরো specific বলে traffic ঠিক জায়গায় যায়।
- `routing filter rule` → v7-এর নতুন script-ধর্মী filter; প্রথম rule default route accept, দ্বিতীয়টা বাকি সব reject।
#expected
`/ip route print`-এ 198.51.100.0/24 blackhole।

@step eBGP connection তৈরি করা
#purpose
ISP-র সাথে BGP session চালু করে company block announce করা ও default route নেওয়া।
#config
[[term title="R3 - BGP connection to the ISP"]]
[admin@R3-Edge] > /routing bgp connection add name=to-ISP as=65001 router-id=3.3.3.3 remote.address=203.0.113.1 remote.as=65002 local.role=ebgp output.network=bgp-networks input.filter=isp-in
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/06-bgp-connection.svg" alt="Winbox: Routing, BGP, Connections, new connection" loading="lazy"><figcaption>Winbox: <strong>Routing → BGP → Connections → +</strong>। Remote address ও AS <em>Remote</em> tab-এ, Role <em>Local</em> tab-এ, Output Network ও Input Filter <em>Filter</em> tab-এ।</figcaption></figure>
Lab-এ ISP router-ও MikroTik; তার দিকে:
[[term title="ISP - BGP connection to the customer"]]
[admin@ISP] > /routing filter rule add chain=customer-in rule="if (dst in 198.51.100.0/24 && dst-len == 24) { accept }"
[admin@ISP] > /routing filter rule add chain=customer-in rule="reject"
[admin@ISP] > /routing bgp connection add name=to-customer as=65002 router-id=9.9.9.9 remote.address=203.0.113.2 remote.as=65001 local.role=ebgp output.default-originate=always input.filter=customer-in
[[/term]]
#explain
- `local.role=ebgp` → ভিন্ন AS-এর সাথে session।
- `output.network=bgp-networks` → address list-এর prefix announce।
- ISP-র `output.default-originate=always` → customer-কে default route পাঠায়।
#expected
কয়েক সেকেন্ডে session established।

@step Default route OSPF-এ পাঠানো ও NAT
#purpose
R3-এর BGP default route branch-গুলোকে OSPF দিয়ে জানাতে হবে। `if-installed` থাকলে BGP down হলে default route-ও সরে যায়, যা second exit থাকলে জরুরি।
#config
[[term title="R3 - default route into OSPF, and NAT"]]
[admin@R3-Edge] > /routing ospf instance set ospf-1 originate-default=if-installed
[admin@R3-Edge] > /ip firewall nat add chain=srcnat out-interface=ether1 src-address=192.168.0.0/16 action=src-nat to-addresses=198.51.100.1 comment="branches to internet"
[[/term]]
#explain
Branch-এর traffic company-র নিজের block-এর IP (198.51.100.1) হয়ে বের হবে, যার ফেরার পথ ISP এখন জানে।
#expected
R1 ও R2-এর routing table-এ OSPF default route আসবে।

@verify
**১. BGP session:**
[[term title="R3 - session and BGP routes"]]
[admin@R3-Edge] > /routing bgp session print
 0 E name="to-ISP-1"
     remote.address=203.0.113.1 .as=65002 .id=9.9.9.9
     local.role=ebgp .address=203.0.113.2 .as=65001 .id=3.3.3.3
     uptime=6m12s prefix-count=1
[admin@R3-Edge] > /ip route print where bgp
    DST-ADDRESS  GATEWAY      DISTANCE
DAb 0.0.0.0/0    203.0.113.1        20
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/07-bgp-session.svg" alt="Winbox: BGP Sessions, established, prefix count 1" loading="lazy"><figcaption>Winbox: <strong>Sessions</strong> tab-এ <em>Established</em> ও <em>Prefix Count 1</em>।</figcaption></figure>
**২. ISP-তে company block পৌঁছেছে কিনা:**
[[term title="ISP - the customer block arrived"]]
[admin@ISP] > /ip route print where bgp
    DST-ADDRESS       GATEWAY      DISTANCE
DAb 198.51.100.0/24   203.0.113.2        20
[[/term]]
**৩. Branch থেকে test:**
[[term title="R1 - default route and ping"]]
[admin@R1] > /ip route print where dst-address=0.0.0.0/0
    DST-ADDRESS  GATEWAY           DISTANCE
DAo 0.0.0.0/0    10.0.13.2%ether1       110
[admin@R1] > /ping 203.0.113.1 src-address=192.168.1.1 count=3
    sent=3 received=3 packet-loss=0%
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/08-route-list.svg" alt="Winbox: IP Routes on R1 with OSPF default route" loading="lazy"><figcaption>Winbox: R1-এর <strong>IP → Routes</strong>; <em>o</em> চিহ্ন = OSPF থেকে শেখা, default route-ও।</figcaption></figure>
**Lab সফল যদি:** BGP session established, ISP-তে 198.51.100.0/24, R1/R2-তে OSPF default route এবং branch থেকে ISP-তে ping সফল।

@trouble
Problem | Possible Cause | Solution
OSPF neighbor নেই | Area ID বা network type (ptp) দুই পাশে আলাদা | দুই পাশে একই area ও `type=ptp`
Neighbor ExStart-এ আটকে | দুই পাশে MTU আলাদা | MTU সমান করুন
BGP established হয় না | Ping হয় না, AS ভুল, বা firewall TCP 179 block | Connectivity, `remote.as` ও input firewall check
Prefix announce হয় না | Blackhole route নেই বা list-এর নাম ভুল | Route active কিনা ও `output.network` নাম মিলিয়ে দেখুন
Branch-এ default route নেই | `originate-default` নেই বা R3-এ BGP default নেই | `originate-default=if-installed` ও BGP route check

@summary
আমরা তিনটা MikroTik-এ loopback ও v7 OSPF (instance, area, ptp/passive interface template) দিয়ে ভেতরের routing তৈরি করেছি। Edge router-এ blackhole route, address list আর routing filter দিয়ে eBGP connection চালু করে company block announce করেছি এবং ISP-র default route নিয়েছি, যা `originate-default` দিয়ে OSPF-এর মাধ্যমে সব branch-এ পৌঁছেছে।

@outcomes
- RouterOS v7-এ OSPF configure ও troubleshoot করতে পারবেন
- v7 routing filter rule লিখতে পারবেন
- MikroTik-এ eBGP দিয়ে নিজের prefix announce করতে পারবেন
- OSPF ও BGP একসাথে ব্যবহার করে enterprise design বানাতে পারবেন
- CLI ও Winbox দুইভাবে configure করতে পারবেন

@practice
- R1–R2 link disable করে (`/interface disable ether3`) দেখুন route কীভাবে R3 হয়ে যায়।
- দ্বিতীয় ISP যোগ করে BGP local-preference দিয়ে primary/backup ঠিক করুন।
- OSPF-এ authentication (`auth=md5`) যোগ করুন।

@seo
description: MikroTik RouterOS v7 OSPF ও eBGP configuration বাংলায় CLI ও Winbox দিয়ে step-by-step: interface template, routing filter, originate-default। MikroTik MTCRE/MTCINE lab।
keywords: MikroTik OSPF v7, MikroTik BGP, RouterOS v7 routing, Winbox OSPF, MikroTik routing filter, MikroTik বাংলা
LAB,
];
