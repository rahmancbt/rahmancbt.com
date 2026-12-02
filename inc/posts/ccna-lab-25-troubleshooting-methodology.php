<?php
return [
    'title'   => 'CCNA Lab 25: Network Troubleshooting Methodology – Ping, Traceroute, show/debug ও OSI Approach',
    'cat'     => 'ccna',
    'date'    => '2026-12-13',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-troubleshooting-methodology.svg',
    'summary' => 'গঠনমূলকভাবে সমস্যা সমাধান: একটা পদ্ধতি (OSI bottom-up/top-down), ping ও extended ping, traceroute, গুরুত্বপূর্ণ show command, interface/duplex/VLAN/route/ACL যাচাই এবং debug সতর্কতা – যেকোনো CCNA সমস্যা ধাপে ধাপে ধরা।',
    'lab'     => <<<'LAB'
@overview
সমস্যা এলোমেলোভাবে না খুঁজে **পদ্ধতি** মেনে খুঁজলে দ্রুত সমাধান হয়। OSI স্তর ধরে এগোনো সবচেয়ে কার্যকর।

@scenario
PC1 server-এ পৌঁছাতে পারছে না। আপনি স্তরে স্তরে (physical → data link → network → ...) পরীক্ষা করে কারণ বের করবেন।

@objectives
- Troubleshooting পদ্ধতি (bottom-up/top-down/divide)
- ping ও extended ping
- traceroute
- গুরুত্বপূর্ণ show command
- debug সতর্কতা

@requirements
- একটা multi-device network (PC, switch, router, server)

@topology
PC1 → SW1 → R1 → Server; কোথাও break আছে, খুঁজে বের করুন।

@table
Layer | পরীক্ষা
L1 physical | cable, interface up/up
L2 data link | VLAN, trunk, MAC, duplex
L3 network | IP, subnet, route, gateway
L4+ | ACL, port, service

@step পদ্ধতি নির্বাচন
#purpose
কোথা থেকে শুরু করব তা ঠিক করা।
#config
[[term title="approach"]]
! Bottom-up: L1 → L7 (physical সমস্যা সন্দেহ হলে)
! Top-down: L7 → L1 (app কাজ করে কিনা জানা থাকলে)
! Divide-and-conquer: মাঝ থেকে (L3) শুরু — প্রায়ই দ্রুত
[[/term]]
#explain
লক্ষণ অনুযায়ী পদ্ধতি: নতুন cabling → bottom-up; "ping হয়, app হয় না" → top-down।
#expected
একটা পরিষ্কার শুরু।

@step L1/L2 যাচাই
#purpose
Interface ও switching ঠিক আছে কিনা।
#config
[[term title="SW1/R1 - L1/L2"]]
SW1# show ip interface brief        ! up/up?
SW1# show interfaces status         ! connected, duplex, vlan
SW1# show interfaces gi0/1 | include duplex|rate|error
SW1# show vlan brief                ! port সঠিক VLAN-এ?
SW1# show interfaces trunk          ! trunk ও allowed VLAN
SW1# show mac address-table
[[/term]]
#explain
up/down → cable/shut; up/up কিন্তু duplex mismatch → error; ভুল VLAN বা trunk allowed list সাধারণ সমস্যা।
#expected
L1/L2 সমস্যা থাকলে ধরা পড়ে।

@step L3 যাচাই
#purpose
IP, route ও gateway।
#config
[[term title="R1 - L3"]]
R1# show ip interface brief
R1# show ip route               ! গন্তব্য network আছে?
R1# ping 10.0.0.10              ! router থেকে server?
R1# ping 10.0.0.10 source g0/0  ! extended ping (সঠিক source)
PC> ipconfig                    ! IP/gateway ঠিক?
PC> tracert 10.0.0.10           ! কোথায় আটকায়?
[[/term]]
#explain
- `show ip route` → গন্তব্যের route আছে কিনা।
- Extended ping নির্দিষ্ট source দিয়ে asymmetric/return-route সমস্যা ধরে।
- traceroute কোন hop-এ আটকায় দেখায়।
#expected
Routing/gateway সমস্যা চিহ্নিত।

@step ACL/service ও debug
#purpose
উপরের স্তরের ব্লক ধরা।
#config
[[term title="R1 - ACL/debug"]]
R1# show access-lists
R1# show ip interface g0/1 | include access list
! সতর্কতার সাথে debug (CPU-ভারী):
R1# debug ip icmp
R1# undebug all
[[/term]]
#explain
ACL ভুল করে বৈধ traffic আটকাতে পারে (`show access-lists` hit count দেখুন)। **debug production-এ সাবধানে** — CPU বাড়ায়; শেষে `undebug all`।
#expected
ACL/service সমস্যা ধরা।

@verify
[[term title="verify"]]
PC> ping 10.0.0.10        ! এখন সফল?
R1# show ip route | include 10.0.0.0
[[/term]]
**Lab সফল যদি:** স্তরে স্তরে এগিয়ে break-এর কারণ (VLAN/route/ACL ইত্যাদি) বের করে PC1→Server ঠিক করতে পারেন।

@trouble
Problem | সন্দেহ | যাচাই
ping গেলে না | gateway/route | show ip route, ipconfig
একই VLAN-এ পৌঁছায় না | VLAN/trunk | show vlan, show int trunk
মাঝেমধ্যে slow | duplex mismatch | show interfaces (errors)
কিছু service ব্লক | ACL | show access-lists

@summary
OSI-ভিত্তিক পদ্ধতি, ping/extended ping, traceroute, গুরুত্বপূর্ণ show command ও সতর্ক debug দিয়ে ধাপে ধাপে সমস্যা ধরা শিখলাম – যেকোনো CCNA troubleshooting-এর কাঠামো।

@outcomes
- একটা পদ্ধতি মেনে সমস্যা খুঁজতে পারবেন
- সঠিক show command ব্যবহার করবেন
- ACL/route/VLAN সমস্যা আলাদা করতে পারবেন

@practice
- একটা VLAN mismatch তৈরি করে ধরুন।
- একটা ভুল static route দিয়ে traceroute-এ দেখুন কোথায় আটকায়।
- একটা ACL দিয়ে ping আটকে `show access-lists` hit দেখুন।

@seo
description: CCNA Lab 25 বাংলায়: network troubleshooting methodology, OSI approach, ping/extended ping, traceroute, show command ও debug – Cisco সমস্যা সমাধান।
keywords: network troubleshooting ccna bangla, ping traceroute, show ip route, osi troubleshooting, debug cisco, ccna
LAB,
];
