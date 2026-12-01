<?php
return [
    'title'   => 'Cyber Security Lab 3: Cisco Switch-এ LAN Attack বন্ধ করা – Port Security, DHCP Snooping ও DAI',
    'cat'     => 'security',
    'date'    => '2026-10-17',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/cyber-switch-port-security.svg',
    'summary' => 'Port security দিয়ে অচেনা device আটকানো, DHCP snooping দিয়ে rogue DHCP server বন্ধ করা এবং Dynamic ARP Inspection দিয়ে ARP spoofing (man-in-the-middle) attack ঠেকানো।',
    'lab'     => <<<'LAB'
@overview
Office network-এর বেশিরভাগ attack শুরু হয় কেউ কিছু plug করার মাধ্যমে: fake DHCP server চালানো laptop, ARP table নষ্ট করার tool, বা বাসা থেকে আনা router। Cisco switch-এর তিনটা feature এগুলো বন্ধ করে: **Port Security**, **DHCP Snooping** আর **Dynamic ARP Inspection (DAI)**।

@scenario
একটা office-এ একদিন হঠাৎ অনেকের internet বন্ধ হয়ে গেল। তদন্তে দেখা গেল এক visitor-এর laptop নিজেকে DHCP server বানিয়ে ভুল gateway দিচ্ছিল। আরেকবার কেউ ARP spoofing দিয়ে staff-এর traffic পড়ার চেষ্টা করেছিল। IT admin-কে switch-এ এমন ব্যবস্থা নিতে হবে যাতে এগুলো আর না ঘটে।

@objectives
- Port security দিয়ে port-এ MAC সংখ্যা সীমিত করা
- DHCP snooping দিয়ে শুধু বিশ্বস্ত port থেকে DHCP অনুমতি দেওয়া
- DAI দিয়ে ভুয়া ARP reply আটকানো
- Unused port বন্ধ করা
- Violation ও drop counter পড়া

@requirements
- Cisco Catalyst 2960 বা Packet Tracer (DAI-এর জন্য real switch বা CML ভালো)
- Router (DHCP server হিসেবে, CCNA Lab 8)
- কয়েকটা PC ও একটা "rogue" laptop
- VLAN 10, 20 configured

@topology
R1 (DHCP server) switch-এর Gi0/1 uplink-এ (trusted)। Staff PC-গুলো Fa0/1–20-এ (untrusted)। Rogue laptop একটা staff port-এ।

@table
Port | Connected device | Trust | Security
Gi0/1 | R1 / DHCP server | Trusted | DHCP snooping trust, ARP trust
Fa0/1–20 | Staff PC | Untrusted | Port security max 2, sticky, DHCP rate limit
Fa0/21–24 | Unused | – | VLAN 999, shutdown
VLAN 10, 20 | Staff networks | – | DHCP snooping + DAI

@step Port security দিয়ে অচেনা device আটকানো
#purpose
প্রতিটা port-এ কতগুলো এবং কোন MAC address থাকতে পারবে তা সীমিত করলে MAC flooding attack আর অচেনা device বন্ধ হয়।
#config
[[term title="SW1 - port security"]]
SW1(config)# interface range fa0/1 - 20
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 10
SW1(config-if-range)# switchport port-security
SW1(config-if-range)# switchport port-security maximum 2
SW1(config-if-range)# switchport port-security mac-address sticky
SW1(config-if-range)# switchport port-security violation restrict
SW1(config-if-range)# exit
[[/term]]
#explain
- `maximum 2` → একটা PC আর একটা IP phone।
- `mac-address sticky` → প্রথম যে MAC আসে তা নিজে থেকে শিখে configuration-এ রাখে।
- `violation restrict` → অতিরিক্ত device-এর traffic drop ও log করে, port চালু থাকে। `shutdown` mode port পুরো বন্ধ করে দেয়।
#expected
`show port-security`-এ প্রতিটা port Max 2 দেখাবে।

@step DHCP snooping চালু করা
#purpose
শুধু router-এর দিকের port (trusted) থেকে DHCP offer আসতে পারবে। অন্য port থেকে আসা DHCP offer (rogue DHCP) switch ফেলে দেবে। DHCP snooping কোন IP কোন MAC-এর কোন port-এ, তার একটা table-ও বানায়, যা DAI ব্যবহার করে।
#config
[[term title="SW1 - DHCP snooping"]]
SW1(config)# ip dhcp snooping
SW1(config)# ip dhcp snooping vlan 10,20
SW1(config)# no ip dhcp snooping information option
SW1(config)# interface g0/1
SW1(config-if)# description Uplink to R1 - trusted
SW1(config-if)# ip dhcp snooping trust
SW1(config-if)# exit
SW1(config)# interface range fa0/1 - 20
SW1(config-if-range)# ip dhcp snooping limit rate 15
SW1(config-if-range)# exit
[[/term]]
#explain
- `ip dhcp snooping vlan 10,20` → এই VLAN-এ snooping সক্রিয়।
- `no ... information option` → option 82 বন্ধ; নাহলে অনেক DHCP server request reject করে।
- `trust` → শুধু uplink বিশ্বস্ত।
- `limit rate 15` → প্রতি সেকেন্ডে ১৫টার বেশি DHCP packet হলে port বন্ধ (DHCP starvation attack ঠেকায়)।
#expected
PC-গুলো স্বাভাবিকভাবে IP পাবে; rogue laptop-এর DHCP offer কেউ পাবে না।

@step Dynamic ARP Inspection (DAI) চালু করা
#purpose
ARP spoofing-এ attacker নিজেকে gateway দাবি করে। DAI প্রতিটা ARP reply DHCP snooping table-এর সাথে মিলিয়ে দেখে; না মিললে drop করে।
#config
[[term title="SW1 - DAI"]]
SW1(config)# ip arp inspection vlan 10,20
SW1(config)# interface g0/1
SW1(config-if)# ip arp inspection trust
SW1(config-if)# exit
[[/term]]
#explain
Uplink trusted, কারণ router-এর ARP যাচাই করার দরকার নেই।
> warn: Static IP-র device (printer, server) snooping table-এ থাকে না, তাই DAI তাদের ARP drop করবে। তাদের DHCP reservation দিন বা ARP ACL বানান।
#expected
স্বাভাবিক PC-র traffic চলবে; spoofed ARP drop হবে।

@step Unused port বন্ধ করা
#purpose
খালি port দিয়ে কেউ অনুমতি ছাড়া network-এ ঢুকতে না পারে।
#config
[[term title="SW1 - unused ports"]]
SW1(config)# vlan 999
SW1(config-vlan)# name UNUSED
SW1(config-vlan)# exit
SW1(config)# interface range fa0/21 - 24
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 999
SW1(config-if-range)# shutdown
SW1(config-if-range)# end
SW1# write memory
[[/term]]
#explain
অব্যবহৃত port একটা "dead" VLAN-এ রেখে বন্ধ করা হলো, ভুল করে চালু হলেও কোনো network পাবে না।
#expected
Port-গুলো "administratively down"।

@verify
[[term title="SW1 - verification"]]
SW1# show port-security
Secure Port  MaxSecureAddr  CurrentAddr  SecurityViolation  Security Action
      Fa0/1              2            1                  0         Restrict
      Fa0/3              2            1                 14         Restrict
SW1# show ip dhcp snooping binding
MacAddress          IpAddress        Lease(sec)  Type           VLAN  Interface
00:50:56:A1:12:01   192.168.10.101   86211       dhcp-snooping   10    FastEthernet0/1
SW1# show ip arp inspection statistics vlan 10
 Vlan      Forwarded        Dropped     DHCP Drops      ACL Drops
   10           1532             23             23              0
[[/term]]
- **Port security:** Fa0/3-এ 14টা violation মানে ওই port-এ অতিরিক্ত device লাগানো হয়েছে।
- **DHCP snooping:** binding table-এ শুধু বৈধ PC।
- **DAI:** 23টা ARP drop, অর্থাৎ spoofing চেষ্টা আটকানো হয়েছে।

**Test:** Rogue laptop-এ DHCP server চালান; অন্য PC `ipconfig /renew` করলে router থেকেই IP পাবে।

**Lab সফল যদি:** Rogue DHCP ও ARP spoofing ব্যর্থ হয় এবং বৈধ user-দের কোনো সমস্যা না হয়।

@trouble
Problem | Possible Cause | Solution
কোনো PC IP পায় না | Uplink trusted নয় | Gi0/1-এ `ip dhcp snooping trust`
DHCP request reject হয় | Option 82 | `no ip dhcp snooping information option`
Printer কাজ করে না | Static IP, DAI drop করছে | DHCP reservation বা ARP ACL
Port err-disabled | Violation mode shutdown বা rate limit | `shutdown`/`no shutdown`, কারণ খুঁজুন

@summary
আমরা port security দিয়ে প্রতিটা port-এ device সংখ্যা সীমিত করেছি, DHCP snooping দিয়ে rogue DHCP server বন্ধ করেছি, DAI দিয়ে ARP spoofing আটকেছি এবং unused port বন্ধ করেছি। এই layer 2 security feature-গুলো প্রতিটা enterprise access switch-এ থাকা উচিত।

@outcomes
- Port security configure ও violation পড়তে পারবেন
- DHCP snooping-এর trusted/untrusted ধারণা প্রয়োগ করতে পারবেন
- DAI দিয়ে ARP spoofing ঠেকাতে পারবেন
- Layer 2 attack ও তার প্রতিরোধ ব্যাখ্যা করতে পারবেন

@practice
- একটা port-এ violation mode `shutdown` দিয়ে test করে err-disable recovery চালু করুন।
- Printer-এর জন্য ARP ACL বানিয়ে DAI-তে যোগ করুন।
- IP Source Guard (`ip verify source`) চালু করে পার্থক্য দেখুন।

@seo
description: Cisco switch security বাংলায় step-by-step: port security, DHCP snooping, Dynamic ARP Inspection ও unused port shutdown। Layer 2 attack prevention lab।
keywords: port security Cisco, DHCP snooping, Dynamic ARP Inspection, ARP spoofing, layer 2 security, CCNA security বাংলা
LAB,
];
