<?php
return [
    'title'   => 'MTCNA Lab 11: PPP ও PPPoE – IP Pool, Profile (Speed Package), Secret, PPPoE Server ও Customer Router',
    'cat'     => 'mtcna',
    'date'    => '2026-11-11',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcna-lab-11-ppp-pppoe-server-client.svg',
    'summary' => 'ছোট ISP-র মতো PPPoE: IP pool, 10M ও 20M package-এর PPP profile, প্রতিটা customer-এর secret, PPPoE server, customer-এর MikroTik-এ PPPoE client, active connection, NAT এবং মেয়াদ শেষ হলে user disable।',
    'lab'     => <<<'LAB'
@overview
**PPP** (Point-to-Point Protocol) দুই প্রান্তের মধ্যে login, address ও compression ঠিক করে। **PPPoE** হলো Ethernet-এর উপর PPP, বাংলাদেশের প্রায় সব local ISP (broadband/fiber) এটা ব্যবহার করে। MTCNA-র tunnels module-এ PPP-র building block শিখি:

Building block | কাজ
IP pool | customer-দের দেওয়ার address range
PPP profile | package: local/remote address, DNS, speed limit
PPP secret | customer-এর username, password, profile
PPPoE server | কোন interface-এ service চলবে
Active connections | এখন কারা online

@scenario
"Rahman Net" নামে একটা ছোট ISP। Access switch ether3-এ, upstream ether1-এ। দুটো package: **10M** ও **20M**। প্রথম দুই customer: cust-001 (10M) ও cust-002 (20M)। Customer-দের বাসায় MikroTik hAP থাকবে।

@objectives
- IP pool তৈরি
- Speed limit-সহ PPP profile
- PPP secret (customer account)
- PPPoE server
- Customer router-এ PPPoE client
- Active connection, dynamic queue ও NAT
- Customer disable/enable

@requirements
- ISP router: MikroTik RouterOS v7 (Lab 2-এর মতো ether1-এ internet)
- Customer router: দ্বিতীয় MikroTik (বা Windows PPPoE dial-up)
- Access switch বা সরাসরি cable

@topology
ISP-PPPoE ether1 → upstream internet। ether3 → access switch → Cust-001 ও Cust-002 router-এর ether1 (WAN)।

@table
Item | Value
PPPoE interface | ether3 (কোনো IP লাগবে না)
Gateway (local-address) | 10.20.0.1
Pool pppoe-pool | 10.20.0.2–10.20.0.254
Profile pkg-10M | rate-limit 10M/10M, only-one yes
Profile pkg-20M | rate-limit 20M/20M, only-one yes
DNS to customers | 10.20.0.1 (router DNS cache)
cust-001 | pkg-10M
cust-002 | pkg-20M

@step IP pool তৈরি
#purpose
PPPoE customer-রা কোন range থেকে IP পাবে।
#config
[[term title="ISP-PPPoE - pool"]]
[admin@ISP-PPPoE] > /ip pool add name=pppoe-pool ranges=10.20.0.2-10.20.0.254
[[/term]]
#explain
বড় ISP-তে একাধিক pool `next-pool` দিয়ে জোড়া যায়। Public IP চাওয়া customer-দের জন্য আলাদা pool বা secret-এ নির্দিষ্ট remote-address।
#expected
`/ip pool print`-এ pppoe-pool।

@step Package হিসেবে PPP profile
#purpose
একই package-এর সব customer-এর setting একবারে; package বদলালে শুধু profile বদলাই।
#config
[[term title="ISP-PPPoE - profiles"]]
[admin@ISP-PPPoE] > /ppp profile add name=pkg-10M local-address=10.20.0.1 remote-address=pppoe-pool dns-server=10.20.0.1 rate-limit=10M/10M only-one=yes change-tcp-mss=yes
[admin@ISP-PPPoE] > /ppp profile add name=pkg-20M local-address=10.20.0.1 remote-address=pppoe-pool dns-server=10.20.0.1 rate-limit=20M/20M only-one=yes change-tcp-mss=yes
[admin@ISP-PPPoE] > /ip dns set allow-remote-requests=yes servers=8.8.8.8,1.1.1.1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-11-a-profile.svg" alt="Winbox PPP Profiles, new profile with local and remote address and rate limit" loading="lazy"><figcaption>Winbox: <strong>PPP → Profiles → +</strong> → Local Address, Remote Address (pool), DNS; <strong>Limits</strong> tab → Rate Limit, Only One।</figcaption></figure>
#explain
- **local-address** = PPP link-এ router-এর দিকের IP (সব customer-এর gateway)।
- **rate-limit** rx/tx = router-এর দৃষ্টিতে, অর্থাৎ customer-এর **upload/download**।
- **only-one=yes** → এক username দিয়ে একসাথে একটাই login।
- `change-tcp-mss` → PPPoE-র ছোট MTU-তে website আটকে যাওয়া সমস্যা ঠেকায়।
#expected
Profiles-এ দুটো package।

@step Customer account (secret)
#purpose
প্রতিটা customer-এর username ও password।
#config
[[term title="ISP-PPPoE - secrets"]]
[admin@ISP-PPPoE] > /ppp secret add name=cust-001 password="c001#Pass" service=pppoe profile=pkg-10M comment="Karim - House 12, Road 5"
[admin@ISP-PPPoE] > /ppp secret add name=cust-002 password="c002#Pass" service=pppoe profile=pkg-20M comment="Nadia - House 3, Road 7"
[admin@ISP-PPPoE] > /ppp secret add name=cust-003 password="c003#Pass" service=pppoe profile=pkg-10M remote-address=10.20.1.50 comment="needs fixed IP for DVR"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-11-b-secret.svg" alt="Winbox PPP Secrets, new secret with service pppoe and profile" loading="lazy"><figcaption>Winbox: <strong>PPP → Secrets → +</strong> → Name, Password, Service <em>pppoe</em>, Profile → OK।</figcaption></figure>
#explain
- `service=pppoe` → এই account শুধু PPPoE-তে চলবে (L2TP/SSTP-তে নয়)।
- নির্দিষ্ট IP লাগলে secret-এ `remote-address`।
- শত শত customer হলে RADIUS (User Manager বা billing software) ব্যবহার হয়।
#expected
Secrets-এ তিনটা account।

@step PPPoE server চালু
#purpose
ether3-এ PPPoE service শুরু।
#config
[[term title="ISP-PPPoE - PPPoE server"]]
[admin@ISP-PPPoE] > /interface pppoe-server server add service-name=rahman-net interface=ether3 default-profile=pkg-10M one-session-per-host=yes max-mtu=1480 max-mru=1480 authentication=mschap2,chap disabled=no
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-11-c-pppoe-server.svg" alt="Winbox PPP PPPoE Servers, new PPPoE service on ether3" loading="lazy"><figcaption>Winbox: <strong>PPP → PPPoE Servers → +</strong> → Service Name, Interface <em>ether3</em>, Default Profile, One Session Per Host ✓ → OK।</figcaption></figure>
#explain
- PPPoE interface-এ IP দেওয়ার দরকার নেই; PPPoE Layer 2-তে discovery করে।
- `authentication`-এ pap রাখবেন না (password plain text)।
- নিরাপত্তার জন্য access switch-এ customer port isolation দিন, যাতে customer-রা একে অপরকে Layer 2-এ না দেখে।
#expected
PPPoE Servers-এ rahman-net, ether3।

@step NAT ও firewall
#purpose
Customer-দের private IP internet-এ যেতে NAT লাগবে (CGNAT)।
#config
[[term title="ISP-PPPoE - NAT"]]
[admin@ISP-PPPoE] > /ip firewall nat add chain=srcnat src-address=10.20.0.0/16 out-interface=ether1 action=masquerade comment="PPPoE customers"
[admin@ISP-PPPoE] > /ip firewall filter add chain=input in-interface=ether3 action=drop comment="no direct access from access network"
[[/term]]
#explain
- PPPoE customer-দের traffic আসে dynamic `<pppoe-cust-001>` interface দিয়ে, ether3 দিয়ে নয়; তাই দ্বিতীয় rule শুধু PPPoE-র বাইরের (যেমন কেউ static IP বসিয়ে) চেষ্টা আটকায়।
- Interface list-এ dynamic PPPoE interface যোগ করতে profile-এ `interface-list=CUSTOMERS` দিন।
#expected
NAT rule তৈরি।

@step Customer router-এ PPPoE client
#purpose
Customer-এর বাসার router ISP-তে login করবে।
#config
[[term title="Cust-001 - PPPoE client"]]
[admin@Cust-001] > /interface pppoe-client add name=pppoe-isp interface=ether1 user=cust-001 password="c001#Pass" service-name=rahman-net add-default-route=yes use-peer-dns=yes disabled=no
[admin@Cust-001] > /interface pppoe-client monitor pppoe-isp once
         status: connected
         uptime: 21s
      encoding:
   service-name: rahman-net
         ac-name: ISP-PPPoE
          mtu: 1480
   local-address: 10.20.0.254
  remote-address: 10.20.0.1
[admin@Cust-001] > /ip firewall nat add chain=srcnat out-interface=pppoe-isp action=masquerade
[[/term]]
#explain
- Customer router-এর LAN-এ নিজস্ব DHCP (Lab 2); NAT out-interface এখন `pppoe-isp`।
- Windows-এ: Settings → Network → Dial-up → Broadband (PPPoE)।
#expected
Status **connected**, customer-এর internet চলে।

@step Active connection, dynamic queue ও customer disable
#purpose
কে online, কত গতিতে, এবং বিল না দিলে বন্ধ করা।
#config
[[term title="ISP-PPPoE - active users"]]
[admin@ISP-PPPoE] > /ppp active print
Columns: NAME, SERVICE, CALLER-ID, ADDRESS, UPTIME
# NAME      SERVICE  CALLER-ID          ADDRESS      UPTIME
0 cust-001  pppoe    48:A9:8A:10:22:33  10.20.0.254  21m40s
1 cust-002  pppoe    64:D1:54:AA:01:02  10.20.0.253  3m5s
[admin@ISP-PPPoE] > /queue simple print where dynamic
Columns: NAME, TARGET, MAX-LIMIT
#   NAME              TARGET            MAX-LIMIT
0 D <pppoe-cust-001>  <pppoe-cust-001>  10M/10M
1 D <pppoe-cust-002>  <pppoe-cust-002>  20M/20M
[admin@ISP-PPPoE] > /ppp secret disable cust-002
[admin@ISP-PPPoE] > /ppp active remove [find name=cust-002]
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-11-d-active.svg" alt="Winbox PPP Active Connections list" loading="lazy"><figcaption>Winbox: <strong>PPP → Active Connections</strong>: Caller ID = customer-এর router MAC।</figcaption></figure>
#explain
- Profile-এর rate-limit প্রতিটা session-এর জন্য dynamic simple queue বানায়।
- Secret disable করলে নতুন login হবে না; চলমান session `active remove` দিয়ে কাটতে হয়।
- Package বদল: `/ppp secret set cust-001 profile=pkg-20M` তারপর active remove (পুনরায় login-এ নতুন গতি)।
#expected
cust-002 আর login করতে পারে না।

@verify
[[term title="Verification"]]
[admin@ISP-PPPoE] > /interface pppoe-server print
[admin@ISP-PPPoE] > /ppp active print count-only
1
[admin@ISP-PPPoE] > /log print where topics~"pppoe"
nov/11 10:02:11 pppoe,ppp,info <pppoe-cust-001>: authenticated
nov/11 10:02:11 pppoe,ppp,info <pppoe-cust-001>: connected
[admin@Cust-001] > /tool bandwidth-test address=10.20.0.1 direction=receive duration=10s
[[/term]]
- cust-001-এর speedtest ~10M।
- Disabled customer login ব্যর্থ, log-এ "authentication failed"।

@trouble
Problem | Cause | Fix
Client "searching for AC" | ভুল interface, VLAN বা server disabled | server interface ether3, cable/switch, service-name মিল
"authentication failed" | username/password ভুল, secret disabled, service ভুল | secret দেখুন, service=pppoe
Login হয়, কিছু site খোলে না | MTU/MSS সমস্যা | profile-এ change-tcp-mss=yes, MTU 1480
একই user দুই জায়গা থেকে | only-one নেই | profile-এ only-one=yes
Speed limit কাজ করে না | fasttrack | fasttrack disable বা PPPoE subnet বাদ

@summary
Pool, package profile, customer secret, PPPoE server, NAT, customer router-এ PPPoE client, active connection ও dynamic queue দেখে customer disable করা পর্যন্ত একটা ছোট ISP-র পুরো PPPoE প্রবাহ তৈরি করলাম।

@outcomes
- PPP-র pool, profile, secret, server-এর সম্পর্ক বুঝবেন
- PPPoE server ও client configure করতে পারবেন
- Package ও customer ব্যবস্থাপনা করতে পারবেন
- PPPoE login সমস্যা log দিয়ে নির্ণয় করতে পারবেন

@practice
1. Profile-এ `on-up` script দিয়ে customer login হলে log-এ লিখুন।
2. বকেয়া customer-দের জন্য একটা "expired" profile বানান যা শুধু একটা payment page-এ যেতে দেয় (address-list + dst-nat)।
3. User Manager package install করে RADIUS দিয়ে PPPoE authentication করুন।

@seo
description: MTCNA Lab 11 বাংলায়: MikroTik PPPoE server, IP pool, PPP profile rate limit, PPP secret, PPPoE client, active connections ও customer disable – ISP-র জন্য Winbox ও CLI।
keywords: MikroTik PPPoE server, PPP profile rate limit, PPP secret, PPPoE client MikroTik, local ISP MikroTik bangla, MTCNA PPP lab
LAB,
];
