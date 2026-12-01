<?php
return [
    'title'   => 'CCNP Lab 2: eBGP Configuration – তিনটা Autonomous System-এর মধ্যে BGP Peering',
    'cat'     => 'ccnp',
    'date'    => '2026-09-28',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-10-ebgp-peering.svg',
    'summary' => 'তিনটা AS-এর মধ্যে eBGP session তৈরি করা, নিজের network advertise করা, BGP table পড়া এবং prefix-list দিয়ে company-কে transit AS হওয়া থেকে আটকানো।',
    'lab'     => <<<'LAB'
@overview
**BGP (Border Gateway Protocol)** হলো internet-এর routing protocol। দুটো ISP বা নিজের public IP block থাকা company-কে BGP চালাতে হয়। আলাদা company বা ISP-র (আলাদা AS) মধ্যে BGP-কে **eBGP** বলে। এই lab-এ eBGP session তৈরি, advertise ও filter শিখব।

@scenario
একটা company (AS 65001) একটা ISP (AS 65002)-এর সাথে যুক্ত; একই ISP-তে আরেকটা company (AS 65003) আছে। দুই company-র LAN একে অপরকে ISP-র মাধ্যমে reach করবে। Company-র security team চায় company যেন ভুল করেও অন্যদের route ISP-তে advertise না করে (transit AS না হয়)।

@objectives
- eBGP neighbor তৈরি করা
- `network` command দিয়ে prefix advertise করা
- `show ip bgp summary` ও BGP table পড়া
- AS-path বোঝা
- Prefix-list দিয়ে outbound filter করা

@requirements
- Cisco Packet Tracer / CML / GNS3 বা ৩টা Cisco router
- IP routing ও OSPF-এর ধারণা
- Public AS-এর বদলে private AS number (64512–65534) ব্যবহার

@topology
R1 (AS 65001) — R2 (AS 65002, ISP) — R3 (AS 65003)। R1 আর R3-এর নিজস্ব LAN আছে।

@table
Router | AS | Interface IP | Advertises | Neighbor
R1 | 65001 | 10.0.12.1/30, LAN 192.168.1.1/24 | 192.168.1.0/24 | 10.0.12.2 (AS 65002)
R2 | 65002 | 10.0.12.2/30, 10.0.23.1/30 | – | 10.0.12.1, 10.0.23.2
R3 | 65003 | 10.0.23.2/30, LAN 192.168.3.1/24 | 192.168.3.0/24 | 10.0.23.1 (AS 65002)

@step R1-এ eBGP চালু করা
#purpose
BGP নিজে থেকে neighbor খোঁজে না; প্রতিটা neighbor-এর IP আর AS হাতে দিতে হয়। `network` command দিয়ে কোন prefix advertise হবে তা বলা হয়।
#config
[[term title="R1 - AS 65001"]]
R1(config)# router bgp 65001
R1(config-router)# bgp router-id 1.1.1.1
R1(config-router)# bgp log-neighbor-changes
R1(config-router)# neighbor 10.0.12.2 remote-as 65002
R1(config-router)# neighbor 10.0.12.2 description ISP-A
R1(config-router)# network 192.168.1.0 mask 255.255.255.0
R1(config-router)# end
[[/term]]
#explain
- `router bgp 65001` → নিজের AS number।
- `neighbor ... remote-as 65002` → neighbor-এর AS ভিন্ন, তাই এটা eBGP।
- `network ... mask ...` → এই prefix routing table-এ **একই mask-এ** থাকলেই advertise হয়।
#expected
R2 configure না হওয়া পর্যন্ত session "Active" থাকবে।

@step R2 (ISP) ও R3 configure করা
#purpose
দুই পাশ configure হলে TCP port 179-এ session তৈরি হয়।
#config
[[term title="R2 - AS 65002"]]
R2(config)# router bgp 65002
R2(config-router)# bgp router-id 2.2.2.2
R2(config-router)# neighbor 10.0.12.1 remote-as 65001
R2(config-router)# neighbor 10.0.23.2 remote-as 65003
R2(config-router)# end
%BGP-5-ADJCHANGE: neighbor 10.0.12.1 Up
[[/term]]
[[term title="R3 - AS 65003"]]
R3(config)# router bgp 65003
R3(config-router)# bgp router-id 3.3.3.3
R3(config-router)# neighbor 10.0.23.1 remote-as 65002
R3(config-router)# network 192.168.3.0 mask 255.255.255.0
R3(config-router)# end
%BGP-5-ADJCHANGE: neighbor 10.0.23.1 Up
[[/term]]
#explain
`ADJCHANGE ... Up` মানে BGP session established।
#expected
সব session Up; R1 ও R3 একে অপরের LAN শিখবে।

@step Prefix-list দিয়ে outbound filter করা
#purpose
দুই ISP থাকা company যা শেখে সব advertise করলে দুই ISP-র মধ্যে traffic company-র উপর দিয়ে যেতে পারে (**transit AS**)। শুধু নিজের prefix advertise করা best practice।
#config
[[term title="R1 - outbound prefix-list"]]
R1(config)# ip prefix-list OUR-NETS seq 5 permit 192.168.1.0/24
R1(config)# router bgp 65001
R1(config-router)# neighbor 10.0.12.2 prefix-list OUR-NETS out
R1(config-router)# end
R1# clear ip bgp 10.0.12.2 soft out
[[/term]]
#explain
- `ip prefix-list OUR-NETS` → শুধু 192.168.1.0/24 অনুমতি; বাকি সব implicit deny।
- `prefix-list ... out` → ISP-কে পাঠানোর সময় filter।
- `clear ip bgp ... soft out` → session না ভেঙে নতুন policy প্রয়োগ।
#expected
ISP-কে শুধু 192.168.1.0/24 পাঠানো হবে।

@verify
**১. Session status:**
[[term title="R1 - BGP summary"]]
R1# show ip bgp summary
BGP router identifier 1.1.1.1, local AS number 65001
Neighbor        V           AS MsgRcvd MsgSent   TblVer  InQ OutQ Up/Down  State/PfxRcd
10.0.12.2       4        65002      12      11        3    0    0 00:05:21        1
[[/term]]
শেষ column-এ **সংখ্যা** (1) মানে session up এবং ১টা prefix পাওয়া গেছে। "Idle" বা "Active" লেখা থাকলে session down।

**২. BGP table ও AS-path:**
[[term title="R1 - BGP table"]]
R1# show ip bgp
     Network          Next Hop            Metric LocPrf Weight Path
 *>   192.168.1.0      0.0.0.0                  0         32768 i
 *>   192.168.3.0      10.0.12.2                              0 65002 65003 i
R1# ping 192.168.3.1 source 192.168.1.1
!!!!!
[[/term]]
`*>` = valid ও best। Path `65002 65003` মানে route AS 65003 থেকে 65002 হয়ে এসেছে। নিজের AS path-এ থাকলে router route reject করে (loop prevention)।

**৩. ISP-কে কী পাঠাচ্ছি:**
[[term title="R1 - advertised routes"]]
R1# show ip bgp neighbors 10.0.12.2 advertised-routes
 *>   192.168.1.0      0.0.0.0                  0         32768 i
Total number of prefixes 1
[[/term]]
**Lab সফল যদি:** দুই LAN-এর মধ্যে ping হয় এবং R1 শুধু নিজের prefix advertise করে।

@trouble
Problem | Possible Cause | Solution
State "Active"/"Idle" | Neighbor IP-তে ping হয় না বা AS ভুল | Connectivity ও `remote-as` check করুন
Prefix advertise হয় না | Routing table-এ exact prefix নেই | Interface/static route দিয়ে prefix আনুন; mask মিলিয়ে নিন
Route আসে কিন্তু ping হয় না | Source IP ভুল (link IP থেকে ping) | `ping ... source 192.168.1.1`
Filter কাজ করে না | Policy প্রয়োগ হয়নি | `clear ip bgp <neighbor> soft out`

@summary
আমরা তিনটা AS-এর মধ্যে eBGP session তৈরি করেছি, `network` command দিয়ে LAN advertise করেছি, BGP summary ও BGP table পড়ে AS-path বুঝেছি, এবং prefix-list দিয়ে outbound filter করে company-কে transit AS হওয়া থেকে রক্ষা করেছি।

@outcomes
- eBGP neighbor configure ও troubleshoot করতে পারবেন
- BGP table, best path ও AS-path পড়তে পারবেন
- Prefix-list দিয়ে BGP route filter করতে পারবেন
- Soft reset দিয়ে policy প্রয়োগ করতে পারবেন

@practice
- R1-এ ISP থেকে শুধু default route নেওয়ার inbound filter দিন।
- R1-এ local-preference দিয়ে দ্বিতীয় ISP থাকলে কোনটা primary হবে ঠিক করুন।
- Loopback দিয়ে eBGP multihop session তৈরি করুন।

@seo
description: Cisco eBGP configuration বাংলায় step-by-step: BGP neighbor, network advertise, AS-path, BGP table ও prefix-list filter। CCNP BGP lab।
keywords: eBGP configuration, Cisco BGP lab, BGP prefix-list, AS path, CCNP BGP, BGP বাংলা
LAB,
];
