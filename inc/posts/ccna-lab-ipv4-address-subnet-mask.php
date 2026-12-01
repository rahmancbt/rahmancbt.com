<?php
return [
    'title'   => 'CCNA Lab 1: IPv4 Address ও Subnet Mask – Binary, Network, Broadcast, Host Range হাতে-কলমে',
    'cat'     => 'ccna',
    'date'    => '2026-08-26',
    'level'   => 'Beginner',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccna-lab-ipv4-address-subnet-mask.svg',
    'summary' => 'CCNA-র ভিত্তি: IPv4 address কী, binary-তে রূপান্তর, subnet mask ও /prefix, AND করে network address বের করা, broadcast ও usable host range, private address, এবং Cisco router ও PC-তে configure করে ভুল subnet mask-এর সমস্যা নিজের চোখে দেখা।',
    'lab'     => <<<'LAB'
@overview
Network-এর প্রতিটা device-এর একটা ঠিকানা লাগে: **IPv4 address**। কিন্তু ঠিকানার সাথে **subnet mask** না থাকলে device বুঝতে পারে না কোন address তার নিজের network-এ (সরাসরি পাঠাবে) আর কোনটা বাইরে (gateway/router-এ পাঠাবে)। CCNA exam-এর একটা বড় অংশ এবং বাস্তব troubleshooting-এর অর্ধেক সমস্যা এখান থেকেই আসে।

এই lab-এ খাতা-কলমে হিসাব করব, তারপর Cisco router ও PC-তে configure করে প্রমাণ করব হিসাব ঠিক।

@scenario
একটা ছোট office-এ ISP থেকে **192.168.10.0/24** block পাওয়া গেছে। Office-এ দুটো department, প্রতিটায় ৫০টার কম device। IT admin network-টা দুই ভাগে (দুটো /26) ভাগ করে router R1-এর দুটো port-এ দেবেন:

- Sales: 192.168.10.0/26 (R1 G0/0)
- Accounts: 192.168.10.64/26 (R1 G0/1)

তারপর দেখাবেন একটা PC-তে ভুল subnet mask দিলে কী হয়।

@objectives
- IPv4 address-এর গঠন (৪টা octet, ৩২ bit) বোঝা
- Decimal ↔ binary রূপান্তর
- Subnet mask, prefix length (/26) ও wildcard বোঝা
- AND করে network address বের করা
- Broadcast, first/last host ও host সংখ্যা হিসাব
- Private ও বিশেষ address চেনা
- Cisco router ও PC-তে IP দিয়ে যাচাই
- ভুল mask-এর লক্ষণ চেনা

@requirements
- Cisco Packet Tracer (বা GNS3/CML), ১টা router, ২টা switch, ৪টা PC
- কাগজ-কলম (হিসাব নিজে করুন, তারপর মিলিয়ে দেখুন)
- Windows calculator-এর Programmer mode (binary যাচাইয়ের জন্য, ঐচ্ছিক)

@topology
R1 G0/0 → SW1 → PC1, PC2 (Sales)। R1 G0/1 → SW2 → PC3, PC4 (Accounts)।

@table
Device | Interface | IP Address | Subnet Mask | Gateway
R1 | G0/0 | 192.168.10.1 | 255.255.255.192 (/26) | –
R1 | G0/1 | 192.168.10.65 | 255.255.255.192 (/26) | –
PC1 | NIC | 192.168.10.10 | 255.255.255.192 | 192.168.10.1
PC2 | NIC | 192.168.10.62 | 255.255.255.192 | 192.168.10.1
PC3 | NIC | 192.168.10.70 | 255.255.255.192 | 192.168.10.65
PC4 | NIC | 192.168.10.126 | 255.255.255.192 | 192.168.10.65

@step IPv4 address-এর গঠন ও binary
#purpose
Computer address দেখে binary-তে। Subnet বুঝতে হলে প্রতিটা octet-কে ৮টা bit হিসেবে দেখতে শিখতে হবে।
#config
একটা IPv4 address = ৩২ bit, ৮ bit করে ৪ ভাগ (**octet**), প্রতিটা 0–255।

Bit position | 128 | 64 | 32 | 16 | 8 | 4 | 2 | 1
192 | 1 | 1 | 0 | 0 | 0 | 0 | 0 | 0
168 | 1 | 0 | 1 | 0 | 1 | 0 | 0 | 0
10 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0
75 | 0 | 1 | 0 | 0 | 1 | 0 | 1 | 1

পদ্ধতি (75-এর উদাহরণ): বাঁ দিক থেকে প্রতিটা মান বসানো যায় কিনা দেখুন। 128 বড় → 0; 64 বসে (বাকি 11) → 1; 32 → 0; 16 → 0; 8 বসে (বাকি 3) → 1; 4 → 0; 2 বসে (বাকি 1) → 1; 1 → 1। ফল **01001011**।
#explain
- 192.168.10.75 = `11000000.10101000.00001010.01001011`।
- Subnet mask-এ যে মানগুলো আসে সেগুলো মুখস্থ রাখুন: 128, 192, 224, 240, 248, 252, 254, 255 (বাঁ দিক থেকে পরপর 1)।
#expected
যেকোনো octet ১০ সেকেন্ডে binary-তে লিখতে পারবেন।

@step Subnet mask ও prefix (/26)
#purpose
Mask বলে দেয় address-এর কোন অংশ **network** আর কোন অংশ **host**।
#config
Prefix | Mask | Host bits | Total addresses | Usable hosts
/24 | 255.255.255.0 | 8 | 256 | 254
/25 | 255.255.255.128 | 7 | 128 | 126
/26 | 255.255.255.192 | 6 | 64 | 62
/27 | 255.255.255.224 | 5 | 32 | 30
/28 | 255.255.255.240 | 4 | 16 | 14
/29 | 255.255.255.248 | 3 | 8 | 6
/30 | 255.255.255.252 | 2 | 4 | 2
/32 | 255.255.255.255 | 0 | 1 | host route
- **/26** মানে প্রথম ২৬টা bit 1 (network), শেষ ৬টা 0 (host)।
- Usable host = 2^host bits − 2 (network ও broadcast বাদ)।
- **Wildcard mask** = 255.255.255.255 − mask; /26-এর wildcard 0.0.0.63 (OSPF ও ACL-এ লাগে)।
#explain
Mask-এ 1 ও 0 মিশে থাকে না: সব 1 বাঁ দিকে, সব 0 ডান দিকে। 255.255.255.200-এর মতো mask অবৈধ।
#expected
Prefix দেখে mask ও host সংখ্যা বলতে পারবেন।

@step AND করে network, broadcast ও host range বের করা
#purpose
Router ও PC ঠিক এই হিসাব করেই ঠিক করে কোন address নিজের network-এ।
#config
<figure class="lab-fig"><img src="/images/blog/cisco/ccna-ipv4-binary-and.svg" alt="IP address 192.168.10.75 AND subnet mask /26 in binary gives network 192.168.10.64" loading="lazy"><figcaption>192.168.10.75/26: network bit (নীল) একই রাখুন, host bit (হলুদ) সব 0 = network, সব 1 = broadcast।</figcaption></figure>

1. IP ও mask-কে binary-তে লিখুন।
2. প্রতিটা bit AND করুন (1 AND 1 = 1, বাকি সব 0) → **network address** = 192.168.10.64।
3. Host bit সব 1 করলে → **broadcast** = 192.168.10.127।
4. Network + 1 = **first host** .65; broadcast − 1 = **last host** .126।

দ্রুত পদ্ধতি (magic number): শেষ octet-এর mask 192 → block size = 256 − 192 = **64**। Subnet শুরু হয় 0, 64, 128, 192-তে। 75 পড়ে 64–127 ব্লকে।
#explain
একই পদ্ধতিতে নিজে করুন (উত্তর Practice-এর শেষে):
- 10.1.1.200/27
- 172.16.45.14/20
- 192.168.1.130/25
#expected
192.168.10.75/26 → network .64, broadcast .127, hosts .65–.126, 62 জন।

@step Private ও বিশেষ address
#purpose
কোন address office-এ ব্যবহার করা যায়, কোনটা internet-এ, কোনটা কখনো host-এ দেওয়া যায় না।
#config
Range | ব্যবহার
10.0.0.0/8 | Private (বড় company)
172.16.0.0/12 (172.16–172.31) | Private
192.168.0.0/16 | Private (office/home)
127.0.0.0/8 | Loopback (নিজের কাছে, 127.0.0.1)
169.254.0.0/16 | APIPA: DHCP না পেলে Windows নিজে দেয়
100.64.0.0/10 | ISP-র CGNAT
224.0.0.0/4 | Multicast (OSPF 224.0.0.5)
0.0.0.0 / 255.255.255.255 | "এই network" / সবার কাছে broadcast
#explain
- Private address internet-এ route হয় না; NAT দিয়ে public IP-তে রূপান্তর লাগে (CCNA Lab 8)।
- পুরনো class ধারণা (A: 1–126, B: 128–191, C: 192–223) exam-এ আসে, কিন্তু আজকের network-এ CIDR (/prefix) ব্যবহার হয়।
#expected
PC-তে 169.254.x.x দেখলেই বুঝবেন DHCP পায়নি।

@step R1-এ দুই subnet configure
#purpose
হিসাব করা subnet router-এর interface-এ বসানো।
#config
[[term title="R1 - interface addresses"]]
Router> enable
Router# configure terminal
Router(config)# hostname R1
R1(config)# interface g0/0
R1(config-if)# description Sales LAN 192.168.10.0/26
R1(config-if)# ip address 192.168.10.1 255.255.255.192
R1(config-if)# no shutdown
R1(config-if)# interface g0/1
R1(config-if)# description Accounts LAN 192.168.10.64/26
R1(config-if)# ip address 192.168.10.65 255.255.255.192
R1(config-if)# no shutdown
R1(config-if)# end
R1# show ip interface brief
Interface              IP-Address      OK? Method Status                Protocol
GigabitEthernet0/0     192.168.10.1    YES manual up                    up
GigabitEthernet0/1     192.168.10.65   YES manual up                    up
[[/term]]
#explain
- Cisco-তে mask dotted decimal-এ লিখতে হয় (IOS-এ interface-এ /26 লেখা যায় না)।
- একই router-এর দুই interface একই subnet-এ দেওয়া যায় না: চেষ্টা করলে "% 192.168.10.64 overlaps with GigabitEthernet0/0"।
#expected
দুটো interface up/up।

@step Routing table ও PC configuration
#purpose
Router নিজের subnet দুটো connected route হিসেবে চেনে কিনা দেখা, তারপর PC-তে IP।
#config
[[term title="R1 - routing table"]]
R1# show ip route connected
      192.168.10.0/24 is variably subnetted, 4 subnets, 2 masks
C        192.168.10.0/26 is directly connected, GigabitEthernet0/0
L        192.168.10.1/32 is directly connected, GigabitEthernet0/0
C        192.168.10.64/26 is directly connected, GigabitEthernet0/1
L        192.168.10.65/32 is directly connected, GigabitEthernet0/1
[[/term]]
Packet Tracer-এ প্রতিটা PC → **Desktop → IP Configuration** → table অনুযায়ী IP, mask, gateway। তারপর:
[[term title="PC1"]]
C:\> ipconfig
   IPv4 Address......................: 192.168.10.10
   Subnet Mask.......................: 255.255.255.192
   Default Gateway...................: 192.168.10.1
C:\> ping 192.168.10.62
Reply from 192.168.10.62: bytes=32 time<1ms TTL=128
C:\> ping 192.168.10.126
Reply from 192.168.10.126: bytes=32 time<1ms TTL=127
[[/term]]
#explain
- **C** = connected network, **L** = router-এর নিজের address (/32)।
- PC1 → PC2: একই subnet, তাই সরাসরি (TTL 128)। PC1 → PC4: আলাদা subnet, gateway হয়ে (TTL 127, router একবার কমিয়েছে)।
#expected
চারটা PC সবাই সবাইকে ping করতে পারে।

@step ভুল subnet mask-এর সমস্যা তৈরি ও সমাধান
#purpose
বাস্তবে সবচেয়ে সাধারণ ভুল: কেউ PC-তে 255.255.255.0 বসিয়ে দেয়। লক্ষণ চিনতে শিখুন।
#config
PC1-এর mask বদলে **255.255.255.0** করুন (gateway একই রাখুন), তারপর:
[[term title="PC1 with the wrong mask"]]
C:\> ping 192.168.10.62
Reply from 192.168.10.62: bytes=32 time<1ms TTL=128
C:\> ping 192.168.10.70
Request timed out.
Request timed out.
C:\> arp -a
  Internet Address      Physical Address      Type
  192.168.10.70         (incomplete)
[[/term]]
#explain
- PC1 ভাবছে 192.168.10.0/24 পুরোটা তার network, তাই .70-কে **সরাসরি** ARP করে খোঁজে, gateway-তে পাঠায় না। কিন্তু .70 অন্য segment-এ, ARP উত্তর আসে না।
- একই subnet-এর .62 কাজ করছে, তাই সমস্যা লুকিয়ে থাকে: "কিছু কাজ করে, কিছু করে না" = mask সন্দেহ করুন।
- সমাধান: mask 255.255.255.192 ফেরত দিন।
#expected
সঠিক mask-এ আবার সব ping কাজ করে।

@verify
[[term title="Verification"]]
R1# show ip interface g0/1
GigabitEthernet0/1 is up, line protocol is up
  Internet address is 192.168.10.65/26
  Broadcast address is 255.255.255.255
R1# show running-config | include ip address
 ip address 192.168.10.1 255.255.255.192
 ip address 192.168.10.65 255.255.255.192
R1# ping 192.168.10.126
!!!!!
[[/term]]
- PC1/PC2 Sales subnet-এ, PC3/PC4 Accounts subnet-এ।
- দুই subnet-এর মধ্যে router দিয়ে যোগাযোগ।
- ভুল mask-এর লক্ষণ ও সমাধান জানা।

@trouble
Problem | Cause | Fix
"% ... overlaps with ..." | একই subnet দুই interface-এ | আলাদা subnet দিন
"Bad mask /xx for address" | network বা broadcast address host-এ দেওয়া (যেমন 192.168.10.64/26) | usable range-এর address দিন
একই subnet-এ ping হয়, অন্য subnet-এ না | PC-তে gateway নেই/ভুল, বা mask ভুল | ipconfig দিয়ে gateway ও mask মিলিয়ে দেখুন
PC 169.254.x.x | DHCP নেই, static দেওয়া হয়নি | static IP দিন বা DHCP (Lab 8)
Interface down/down | `no shutdown` নেই বা cable | `no shutdown`, cable

@summary
IPv4-এর ৩২ bit গঠন, binary রূপান্তর, subnet mask ও prefix, AND করে network/broadcast/host range, private address, Cisco router-এ দুই /26 subnet configure এবং ভুল mask-এর লক্ষণ হাতে-কলমে শিখলাম।

@outcomes
- যেকোনো IP/prefix থেকে network, broadcast, host range বের করতে পারবেন
- Mask, prefix ও wildcard পরস্পর রূপান্তর করতে পারবেন
- Cisco interface ও PC-তে সঠিক address দিতে পারবেন
- ভুল subnet mask-এর সমস্যা দ্রুত চিনতে পারবেন

@practice
1. Step 3-এর তিনটা প্রশ্নের উত্তর মিলিয়ে নিন: **10.1.1.200/27** → network 10.1.1.192, broadcast .223, hosts .193–.222; **172.16.45.14/20** → network 172.16.32.0, broadcast 172.16.47.255; **192.168.1.130/25** → network 192.168.1.128, broadcast .255, 126 host।
2. 192.168.10.0/24-কে আটটা /27-এ ভাগ করে প্রতিটার network ও broadcast লিখুন।
3. R1-এর G0/1-এ 192.168.10.127/26 দেওয়ার চেষ্টা করুন এবং error message ব্যাখ্যা করুন।
4. পরের lab-এ VLSM: আলাদা আকারের subnet।

@seo
description: CCNA Lab 1 বাংলায়: IPv4 address ও subnet mask, binary conversion, prefix /26, network broadcast host range হিসাব, private IP, Cisco router configuration ও ভুল subnet mask troubleshooting।
keywords: IPv4 subnet mask bangla, subnetting CCNA, network address broadcast address, binary IP address, prefix length, private IP address, CCNA lab bangla, Cisco ip address
LAB,
];
