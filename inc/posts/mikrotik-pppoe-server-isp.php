<?php
return [
    'title'   => 'MikroTik Lab 2: Local ISP-এর জন্য PPPoE Server Configuration',
    'cat'     => 'mikrotik',
    'date'    => '2026-10-26',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mikrotik-pppoe-server-isp.svg',
    'summary' => 'Local ISP-র মতো PPPoE server চালানো: speed package profile, প্রতিটা customer-এর account, NAT, কে online আছে দেখা এবং বকেয়া bill-এ customer-কে slow package-এ সরানো।',
    'lab'     => <<<'LAB'
@overview
বাংলাদেশের বেশিরভাগ local ISP আর building internet provider MikroTik **PPPoE server** ব্যবহার করে। প্রতিটা customer-এর router username/password দিয়ে login করে, একটা speed package পায় এবং online list-এ দেখা যায়। এই lab-এ পুরো setup ও দৈনন্দিন কাজ শিখব।

@scenario
একটা এলাকার ISP ১০০০ customer-কে 5 Mbps ও 10 Mbps package দেয়। Owner চান প্রতিটা customer-এর আলাদা account থাকবে, একজনের login দিয়ে দুজন চালাতে পারবে না, এবং bill বকেয়া হলে customer-কে খুব slow speed-এ রাখা যাবে যাতে payment page খুলতে পারে।

@objectives
- PPPoE customer-দের জন্য IP pool তৈরি করা
- Speed package অনুযায়ী PPP profile বানানো
- PPPoE server চালু করা
- Customer account (PPP secret) তৈরি করা
- NAT দেওয়া ও online customer দেখা
- Package পরিবর্তন ও session disconnect করা

@requirements
- MikroTik router (CCR/RB4011/hEX) বা CHR, RouterOS v7
- Upstream internet connection
- Test-এর জন্য ১–২টা MikroTik বা TP-Link router (PPPoE client)
- MikroTik Lab 1-এর ধারণা

@topology
Upstream → **ether1** → PPPoE server → **ether3** → access switch/OLT → customer router (client001, client002...)।

@table
Item | Value | Notes
Upstream | ether1 | Internet
Customer side | ether3 | PPPoE service "ISP"
Server address | 10.10.0.1 | সব customer-এর gateway
Customer pool | 10.10.0.2 – 10.10.3.254 | প্রায় ১০০০ customer
Packages | 5M, 10M, expired (64k) | PPP profile

@step Customer-দের জন্য IP pool তৈরি করা
#purpose
প্রতিটা customer login করলে এই pool থেকে একটা IP পাবে।
#config
[[term title="MikroTik - pool"]]
[admin@ISP-PPPoE] > /ip pool add name=pppoe-pool ranges=10.10.0.2-10.10.3.254
[[/term]]
#explain
10.10.0.0/22 = ১০২২টা usable IP; ভবিষ্যতে বাড়াতে চাইলে বড় range দিন।
#expected
`/ip pool print`-এ pppoe-pool।

@step Speed package profile তৈরি করা
#purpose
Profile-এ package-এর সব common setting থাকে (gateway, pool, DNS, speed)। Customer-কে শুধু profile দিলেই হয়।
#config
[[term title="MikroTik - PPP profiles"]]
[admin@ISP-PPPoE] > /ppp profile add name=5M local-address=10.10.0.1 remote-address=pppoe-pool dns-server=8.8.8.8,1.1.1.1 rate-limit=5M/5M only-one=yes
[admin@ISP-PPPoE] > /ppp profile add name=10M local-address=10.10.0.1 remote-address=pppoe-pool dns-server=8.8.8.8,1.1.1.1 rate-limit=10M/10M only-one=yes
[admin@ISP-PPPoE] > /ppp profile add name=expired local-address=10.10.0.1 remote-address=pppoe-pool rate-limit=64k/64k only-one=yes
[[/term]]
#explain
- `local-address` → server-এর IP (customer-এর gateway)।
- `remote-address=pppoe-pool` → customer-এর IP।
- `rate-limit=5M/5M` → customer-এর দিক থেকে upload/download।
- `only-one=yes` → একই login দিয়ে একসাথে দুটো session নয়।
- `expired` → বকেয়া customer-এর জন্য 64 kbps।
#expected
`/ppp profile print`-এ তিনটা profile।

@step PPPoE server চালু করা
#purpose
ether3-এ PPPoE service চালু হলে customer router-গুলো এই server খুঁজে পাবে।
#config
[[term title="MikroTik - PPPoE server"]]
[admin@ISP-PPPoE] > /interface pppoe-server server add service-name=ISP interface=ether3 default-profile=5M authentication=pap,chap,mschap2 one-session-per-host=yes max-mtu=1480 max-mru=1480 disabled=no
[[/term]]
#explain
- `service-name=ISP` → service-এর নাম।
- `authentication` → বিভিন্ন router-এর সাথে compatible থাকতে তিনটা।
- `max-mtu=1480` → PPPoE header-এর জায়গা রাখে; নাহলে কিছু website খোলে, কিছু আটকে যায়।
#expected
`/interface pppoe-server server print`-এ server enabled।

@step Customer account তৈরি করা
#purpose
প্রতিটা customer-এর আলাদা username/password ও package।
#config
[[term title="MikroTik - PPP secrets"]]
[admin@ISP-PPPoE] > /ppp secret add name=client001 password=Kx7!pq21 service=pppoe profile=5M comment="Rahim, House 12, Flat 3B, 01700000001"
[admin@ISP-PPPoE] > /ppp secret add name=client002 password=Mz4@tt98 service=pppoe profile=10M comment="Office, Road 5, 01800000002"
[admin@ISP-PPPoE] > /ppp secret add name=client003 password=Qa9#lp33 service=pppoe profile=5M comment="Karim, House 7, 01900000003"
[[/term]]
#explain
`comment`-এ নাম, ঠিকানা আর ফোন নম্বর রাখুন; customer call দিলে সাথে সাথে খুঁজে পাবেন।
#expected
Customer router-এ PPPoE username/password দিলে connect হবে।

@step NAT দেওয়া
#purpose
Customer-দের private IP (10.10.x.x) internet-এ যেতে masquerade লাগে।
#config
[[term title="MikroTik - NAT for customers"]]
[admin@ISP-PPPoE] > /ip firewall nat add chain=srcnat src-address=10.10.0.0/22 out-interface=ether1 action=masquerade comment="PPPoE customers"
[[/term]]
#explain
Public IP block থাকলে customer-দের public IP দিয়ে NAT ছাড়াও চালানো যায়।
#expected
Customer-রা internet পাবে।

@step দৈনন্দিন কাজ: package পরিবর্তন ও disconnect
#purpose
Bill বকেয়া হলে slow package, payment হলে আগের package। Profile বদলের পরে session reconnect করতে হয়।
#config
[[term title="MikroTik - change a customer's package"]]
[admin@ISP-PPPoE] > /ppp secret set client003 profile=expired
[admin@ISP-PPPoE] > /ppp active remove [find name=client003]
[admin@ISP-PPPoE] > /ppp secret set client003 profile=10M
[admin@ISP-PPPoE] > /ppp active remove [find name=client003]
[[/term]]
#explain
`/ppp active remove` → বর্তমান session কেটে দেয়; customer router নিজে থেকে আবার connect করে নতুন profile পায়।
#expected
Customer-এর speed নতুন package অনুযায়ী হবে।

@verify
[[term title="MikroTik - active sessions"]]
[admin@ISP-PPPoE] > /ppp active print
# NAME       SERVICE  CALLER-ID          ADDRESS     UPTIME
0 client001  pppoe    E4:C3:2A:11:5B:01  10.10.0.2   2d4h12m
1 client002  pppoe    50:D4:F7:9C:02:7E  10.10.0.3   18h3m5s
[admin@ISP-PPPoE] > /interface pppoe-server print
# NAME                USER       MTU   CLIENT-ADDRESS     UPTIME
0 <pppoe-client001>   client001  1480  E4:C3:2A:11:5B:01  2d4h12m
[[/term]]
- `/ppp active print` → কে online, কোন IP, কতক্ষণ।
- Customer-এর দিক থেকে speedtest → package-এর কাছাকাছি speed।
- Same login দুই router-এ দিলে দ্বিতীয়টা connect হবে না (`only-one`)।

**Lab সফল যদি:** Test client connect হয়, সঠিক speed পায় এবং profile বদলালে speed বদলায়।

@trouble
Problem | Possible Cause | Solution
Client connect হয় না | Service name বা authentication মেলে না | Client-এ service-name খালি রাখুন বা "ISP" দিন
Connect হয় কিন্তু internet নেই | NAT বা upstream route নেই | NAT rule ও `/ip route print`
কিছু site খোলে না | MTU সমস্যা | max-mtu/mru 1480, প্রয়োজনে TCP MSS clamp
Speed limit কাজ করে না | FastTrack queue bypass করছে | FastTrack rule disable করুন

@summary
আমরা customer pool, তিনটা speed profile, PPPoE server, customer account আর NAT তৈরি করেছি। কে online তা দেখা, package বদলানো এবং session disconnect করা শিখেছি, যা একটা local ISP-র প্রতিদিনের কাজ।

@outcomes
- MikroTik PPPoE server configure করতে পারবেন
- PPP profile দিয়ে speed package বানাতে পারবেন
- Customer account ও session manage করতে পারবেন
- ISP-র সাধারণ সমস্যা troubleshoot করতে পারবেন

@practice
- `/system scheduler` দিয়ে প্রতিদিন রাতে `/system backup save` চালান।
- একটা 20M package তৈরি করে burst (`rate-limit=20M/20M 25M/25M ...`) যোগ করুন।
- RADIUS server (যেমন billing software) দিয়ে authentication-এর ধারণা নিন।

@seo
description: MikroTik PPPoE server configuration বাংলায় step-by-step: PPP profile, speed package, customer secret, NAT ও ISP management। MikroTik ISP lab।
keywords: MikroTik PPPoE server, PPP profile, ISP MikroTik, rate limit, MikroTik ISP setup, MikroTik বাংলা
LAB,
];
