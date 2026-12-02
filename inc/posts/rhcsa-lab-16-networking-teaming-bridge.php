<?php
return [
    'title'   => 'RHCSA Lab 16: Advanced Networking – nmcli Bond/Team, Bridge ও Static Route (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:16',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-16.svg',
    'diagram' => false,
    'summary' => 'nmcli দিয়ে আরও গভীর networking: দুটো interface নিয়ে bond (active-backup) তৈরি ও IP, bridge তৈরি (VM/container-এর জন্য), static route যোগ, এবং /etc/hosts ও DNS resolution – redundant ও সংগঠিত network।',
    'lab'     => <<<'LAB'
@overview
Lab 7-এ static IP করেছি; এখানে একাধিক link নিয়ে **bond** (redundancy), **bridge** (VM/container) ও **static route** – production ও exam উভয়েই দরকারি।

@scenario
server1-এ দুই NIC নিয়ে active-backup bond বানিয়ে IP দেবেন, একটা bridge তৈরি করবেন এবং একটা নির্দিষ্ট network-এর জন্য static route যোগ করবেন।

@objectives
- nmcli দিয়ে bond তৈরি ও slave যোগ
- Bond-এ IP ও failover যাচাই
- Bridge তৈরি
- Static route যোগ
- Name resolution

@requirements
- RHEL 9 server1, দুই অতিরিক্ত NIC (ens8, ens9)

@topology
ens8 + ens9 → bond0 (active-backup) → IP 192.168.10.5/24; bridge br0।

@table
Item | Value
Bond | bond0, mode active-backup
Slaves | ens8, ens9
Bond IP | 192.168.10.5/24
Route | 10.8.0.0/24 via 192.168.10.254

@step Bond তৈরি ও slave যোগ
#purpose
একটা NIC fail করলে অন্যটি ধরে নেয় – redundancy।
#config
[[term title="server1 - bond"]]
[root@server1 ~]# nmcli con add type bond con-name bond0 ifname bond0 bond.options "mode=active-backup,miimon=100"
[root@server1 ~]# nmcli con add type ethernet con-name bond0-p1 ifname ens8 master bond0
[root@server1 ~]# nmcli con add type ethernet con-name bond0-p2 ifname ens9 master bond0
[root@server1 ~]# nmcli con mod bond0 ipv4.addresses 192.168.10.5/24 ipv4.method manual
[root@server1 ~]# nmcli con up bond0
[[/term]]
#explain
- `mode=active-backup` → একটা active, একটা standby; `miimon=100` → ১০০ms-এ link check।
- Slave গুলো `master bond0` দিয়ে যোগ।
#expected
bond0-এ IP, দুই slave যুক্ত।

@step Failover যাচাই
#purpose
Redundancy সত্যিই কাজ করে কিনা দেখা।
#config
[[term title="server1 - bond state"]]
[root@server1 ~]# cat /proc/net/bonding/bond0 | grep -E "Active Slave|MII Status"
Currently Active Slave: ens8
MII Status: up
[root@server1 ~]# nmcli device disconnect ens8
[root@server1 ~]# cat /proc/net/bonding/bond0 | grep "Active Slave"
Currently Active Slave: ens9
[[/term]]
#explain
Active slave বন্ধ করলে অন্যটিতে চলে যায় – connection টেকে।
#expected
Active slave বদলায়, ping টেকে।

@step Bridge তৈরি
#purpose
VM/container-কে physical network-এ যুক্ত করতে bridge লাগে।
#config
[[term title="server1 - bridge"]]
[root@server1 ~]# nmcli con add type bridge con-name br0 ifname br0 ipv4.method manual ipv4.addresses 192.168.20.5/24
[root@server1 ~]# nmcli con add type ethernet con-name br0-port ifname ens10 master br0
[root@server1 ~]# nmcli con up br0
[root@server1 ~]# ip -br addr show br0
br0   UP   192.168.20.5/24
[[/term]]
#explain
Bridge একটা software switch; port যোগ করলে ঐ segment-এ যুক্ত হয়।
#expected
br0 তৈরি ও up।

@step Static route
#purpose
নির্দিষ্ট network-এ যাওয়ার আলাদা path।
#config
[[term title="server1 - static route"]]
[root@server1 ~]# nmcli con mod bond0 +ipv4.routes "10.8.0.0/24 192.168.10.254"
[root@server1 ~]# nmcli con up bond0
[root@server1 ~]# ip route | grep 10.8.0.0
10.8.0.0/24 via 192.168.10.254 dev bond0
[[/term]]
#explain
`+ipv4.routes "network gateway"` connection-এ স্থায়ী route যোগ করে (reboot-safe)।
#expected
Route table-এ নতুন entry।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# nmcli -t -f NAME,DEVICE,STATE con show --active
[root@server1 ~]# ip -br addr | grep -E "bond0|br0"
[[/term]]
**Lab সফল যদি:** bond failover করে, bridge up, static route থাকে – reboot-এর পরেও।

@trouble
Problem | Possible Cause | Solution
Bond-এ IP নেই | slave-এ IP দিয়েছেন | IP শুধু bond0-এ
Failover হয় না | miimon বাদ | bond.options-এ miimon=100
Bridge-এ traffic নেই | port যোগ হয়নি | ethernet master br0
Route reboot-এ নেই | ip route add (temporary) | nmcli +ipv4.routes

@summary
nmcli দিয়ে active-backup bond, failover, bridge ও static route শিখলাম – redundant ও সংগঠিত Linux networking।

@outcomes
- Bond তৈরি ও failover যাচাই করতে পারবেন
- Bridge বানাতে পারবেন
- Persistent static route দিতে পারবেন

@practice
- bond mode `balance-rr` দিয়ে পার্থক্য দেখুন।
- br0-তে দ্বিতীয় port যোগ করুন।
- একটা default route (`0.0.0.0/0`) nmcli দিয়ে দিন।

@seo
description: RHCSA Lab 16 বাংলায়: nmcli bond (active-backup), failover, bridge ও static route – RHEL 9 advanced networking।
keywords: nmcli bond bangla, network teaming rhel 9, bridge nmcli, static route, rhcsa networking, ex200
LAB,
];
