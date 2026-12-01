<?php
return [
    'title'   => 'CCNA Lab 9: Standard ও Extended ACL Configuration – Guest Network Security',
    'cat'     => 'ccna',
    'date'    => '2026-09-19',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-07-access-control-lists.svg',
    'summary' => 'Extended ACL দিয়ে guest Wi-Fi-কে staff ও server থেকে আলাদা রেখে শুধু internet দেওয়া, আর standard ACL দিয়ে শুধু admin PC-কে router-এ SSH করার অনুমতি দেওয়া।',
    'lab'     => <<<'LAB'
@overview
**ACL (Access Control List)** হলো router-এর built-in firewall rule। ACL দিয়ে ঠিক করা যায় কোন traffic যাবে আর কোনটা আটকাবে। **Standard ACL** শুধু source IP দেখে; **Extended ACL** source, destination, protocol ও port সব দেখে।

@scenario
একটা office-এ তিনটা network: Staff, Guest Wi-Fi আর Server। Management-এর দুটো চাহিদা:

- Guest-রা শুধু internet ব্যবহার করবে; staff PC বা server-এ ঢুকতে পারবে না।
- Router-এ শুধু IT admin-এর PC (192.168.10.50) থেকে SSH করা যাবে।

@objectives
- ACL কীভাবে top-to-bottom কাজ করে এবং implicit deny বোঝা
- Named extended ACL তৈরি ও interface-এ apply করা
- Standard ACL দিয়ে VTY (SSH) access সীমিত করা
- Sequence number দিয়ে ACL-এর মাঝে নতুন rule যোগ করা
- ACL hit count দিয়ে verify করা

@requirements
- Cisco Packet Tracer বা Cisco router (৪টা interface)
- Staff PC, Guest laptop, Server
- Lab 3 (SSH) ও Lab 8 (DHCP)-এর configuration থাকলে ভালো

@topology
R1-এর চার interface: G0/0 Staff, G0/1 Guest, G0/2 Server, G0/3 Internet।

@table
Interface | Network | Who | ACL
G0/0 | 192.168.10.0/24 | Staff (admin PC .50) | –
G0/1 | 192.168.20.0/24 | Guest Wi-Fi | GUEST-IN (inbound)
G0/2 | 192.168.100.0/24 | Servers | –
G0/3 | Public | Internet | –
VTY 0-4 | – | SSH to R1 | ADMIN-ONLY

@step ACL-এর নিয়ম বোঝা
#purpose
ভুল order বা ভুল জায়গায় ACL দিলে পুরো network বন্ধ হয়ে যেতে পারে, তাই আগে নিয়ম জানা জরুরি।
#config
- Rule উপর থেকে নিচে check হয়; **প্রথম match** হলেই সিদ্ধান্ত।
- প্রতিটা ACL-এর শেষে অদৃশ্য **deny any** থাকে।
- **Extended ACL** source-এর কাছে, **Standard ACL** destination-এর কাছে দেওয়া ভালো।
#explain
তাই প্রথমে নির্দিষ্ট (specific) rule, পরে সাধারণ rule লিখতে হয়।
#expected
এই নিয়ম মাথায় রেখে পরের step-এ ACL লিখব।

@step Guest-এর জন্য extended ACL তৈরি করা
#purpose
Guest network থেকে staff ও server-এ যাওয়া বন্ধ করে শুধু DNS, HTTP ও HTTPS অনুমতি দেওয়া।
#config
[[term title="R1 - GUEST-IN extended ACL"]]
R1(config)# ip access-list extended GUEST-IN
R1(config-ext-nacl)# remark Guests may only browse the internet
R1(config-ext-nacl)# permit udp any any eq bootps
R1(config-ext-nacl)# deny ip 192.168.20.0 0.0.0.255 192.168.10.0 0.0.0.255
R1(config-ext-nacl)# deny ip 192.168.20.0 0.0.0.255 192.168.100.0 0.0.0.255
R1(config-ext-nacl)# permit udp 192.168.20.0 0.0.0.255 any eq domain
R1(config-ext-nacl)# permit tcp 192.168.20.0 0.0.0.255 any eq www
R1(config-ext-nacl)# permit tcp 192.168.20.0 0.0.0.255 any eq 443
R1(config-ext-nacl)# deny ip any any log
R1(config-ext-nacl)# exit
[[/term]]
#explain
- `permit udp any any eq bootps` → guest যেন DHCP থেকে IP পায় (নাহলে implicit deny DHCP আটকে দেবে)।
- দুটো `deny` → guest থেকে staff ও server network বন্ধ।
- `eq domain` (DNS 53), `eq www` (80), `eq 443` → শুধু web browsing।
- `deny ip any any log` → বাকি সব বন্ধ এবং log হবে, troubleshooting-এ কাজে লাগে।
#expected
ACL তৈরি হবে, কিন্তু interface-এ না দেওয়া পর্যন্ত কাজ করবে না।

@step ACL interface-এ apply করা
#purpose
ACL তখনই কাজ করে যখন সঠিক interface ও সঠিক direction-এ apply করা হয়।
#config
[[term title="R1 - apply inbound"]]
R1(config)# interface g0/1
R1(config-if)# ip access-group GUEST-IN in
R1(config-if)# exit
[[/term]]
#explain
`in` মানে guest network থেকে router-এ **ঢোকার** সময় check হবে। Extended ACL source-এর কাছে, তাই guest interface-এ inbound।
#expected
Guest laptop থেকে staff PC ping fail, কিন্তু website খুলবে।

@step শুধু admin PC-কে SSH অনুমতি দেওয়া (standard ACL)
#purpose
Router-এ login শুধু IT admin-এর PC থেকে হওয়া উচিত। VTY line-এ standard ACL দিলে অন্য সব IP থেকে SSH বন্ধ।
#config
[[term title="R1 - ADMIN-ONLY on VTY lines"]]
R1(config)# ip access-list standard ADMIN-ONLY
R1(config-std-nacl)# permit host 192.168.10.50
R1(config-std-nacl)# deny any log
R1(config-std-nacl)# exit
R1(config)# line vty 0 4
R1(config-line)# access-class ADMIN-ONLY in
R1(config-line)# end
[[/term]]
#explain
- `permit host 192.168.10.50` → শুধু এই একটা IP।
- `access-class ... in` → VTY line-এ ACL দেওয়ার command (interface-এ `ip access-group`, VTY-তে `access-class`)।
> warn: Remote থেকে এটা করলে নিজেকে lock out করে ফেলতে পারেন। দ্বিতীয় session খোলা রেখে test করুন, তারপর save করুন।
#expected
Admin PC থেকে SSH হবে; অন্য PC থেকে "Connection refused"।

@step ACL-এর মাঝে নতুন rule যোগ করা
#purpose
Named ACL-এ sequence number থাকে, তাই পুরো ACL আবার না লিখেই মাঝে rule ঢোকানো যায়।
#config
[[term title="R1 - insert a rule"]]
R1(config)# ip access-list extended GUEST-IN
R1(config-ext-nacl)# 15 permit tcp 192.168.20.0 0.0.0.255 host 192.168.10.30 eq 9100
R1(config-ext-nacl)# end
[[/term]]
#explain
Sequence 15 → rule 10 আর 20-এর মাঝে বসবে, অর্থাৎ deny-এর আগে। এতে guest শুধু printer (192.168.10.30, port 9100) ব্যবহার করতে পারবে।
#expected
`show access-lists`-এ rule 15 দেখাবে।

@verify
[[term title="R1 - show access-lists"]]
R1# show access-lists
Standard IP access list ADMIN-ONLY
    10 permit 192.168.10.50 (2 matches)
    20 deny   any log (1 match)
Extended IP access list GUEST-IN
    10 permit udp any any eq bootps (6 matches)
    15 permit tcp 192.168.20.0 0.0.0.255 host 192.168.10.30 eq 9100
    20 deny ip 192.168.20.0 0.0.0.255 192.168.10.0 0.0.0.255 (14 matches)
    30 deny ip 192.168.20.0 0.0.0.255 192.168.100.0 0.0.0.255 (3 matches)
    40 permit udp 192.168.20.0 0.0.0.255 any eq domain (88 matches)
    50 permit tcp 192.168.20.0 0.0.0.255 any eq www (40 matches)
    60 permit tcp 192.168.20.0 0.0.0.255 any eq 443 (512 matches)
    70 deny ip any any log (9 matches)
R1# show ip interface g0/1 | include access list
  Inbound  access list is GUEST-IN
[[/term]]
Test করুন:
- Guest → staff PC ping: **fail** (rule 20-এর match বাড়বে)
- Guest → website: **সফল**
- Admin PC → SSH R1: **সফল**; অন্য PC → SSH: **refused**

**Lab সফল যদি:** উপরের চারটা test প্রত্যাশামতো ফল দেয়।

@trouble
Problem | Possible Cause | Solution
Guest কোনো website খুলতে পারে না | DNS অনুমতি নেই | `permit udp ... eq domain` যোগ করুন
Guest IP পায় না | DHCP (bootps) block | প্রথম rule-এ `permit udp any any eq bootps`
ACL কাজ করে না | ভুল direction বা interface | `show ip interface g0/1` দিয়ে check করুন
নিজেই SSH করতে পারছি না | ADMIN-ONLY-তে নিজের IP নেই | Console দিয়ে ঢুকে IP যোগ করুন

@summary
আমরা named extended ACL দিয়ে guest network থেকে staff ও server বন্ধ করে শুধু DHCP, DNS আর web অনুমতি দিয়েছি, এবং inbound apply করেছি। Standard ACL দিয়ে router management শুধু admin PC-তে সীমিত করেছি। Sequence number দিয়ে মাঝখানে rule যোগ করা ও hit count দিয়ে verify করাও শিখেছি।

@outcomes
- Standard ও extended ACL-এর পার্থক্য ও ব্যবহার বুঝবেন
- Named ACL তৈরি, edit ও apply করতে পারবেন
- VTY line-এ `access-class` দিয়ে management সুরক্ষিত করতে পারবেন
- ACL hit count দেখে troubleshooting করতে পারবেন

@practice
- Server network-এ শুধু staff network থেকে RDP (3389) অনুমতি দিন।
- Guest-দের অফিস সময়ের বাইরে internet বন্ধ করতে time-range ACL বানান।
- ACL থেকে rule 15 মুছে (`no 15`) দেখুন কী বদলায়।

@seo
description: Cisco standard ও extended ACL configuration বাংলায়: guest network security, named ACL, VTY access-class, sequence number ও verification। CCNA ACL lab।
keywords: Cisco ACL, extended ACL, standard ACL, CCNA ACL lab, access-class, network security বাংলা
LAB,
];
