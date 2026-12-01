<?php
return [
    'title'   => 'MTCNA Lab 7: Wireless – RouterOS v7 WiFi দিয়ে Access Point, WPA2/WPA3, Guest SSID, Access List ও Station Link',
    'cat'     => 'mtcna',
    'date'    => '2026-11-07',
    'level'   => 'Beginner to intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/mtcna-lab-07-wireless-ap-station.svg',
    'summary' => 'RouterOS v7-এর নতুন WiFi menu দিয়ে 2.4 GHz ও 5 GHz access point, security profile, channel, bridge-এ যুক্ত করা, আলাদা Guest SSID, দুর্বল signal ও নির্দিষ্ট MAC আটকানো access list এবং দ্বিতীয় router-কে station হিসেবে যুক্ত করা।',
    'lab'     => <<<'LAB'
@overview
MTCNA-র wireless module-এ শিখি MikroTik কীভাবে access point (AP) ও client (station) হিসেবে কাজ করে। RouterOS v7-এ ac/ax router-গুলোর জন্য নতুন **WiFi** menu (`/interface wifi`, package `wifi-qcom` বা `wifi-qcom-ac`) এসেছে; পুরনো `/interface wireless` এখনো কিছু model-এ আছে। ধারণা একই: **configuration** (mode, SSID, country) + **security** + **channel** profile বানিয়ে interface-এ লাগানো।

@scenario
Office-GW (hAP ac²)-এ staff-দের জন্য **Office-WiFi** (2.4 + 5 GHz), অতিথিদের জন্য আলাদা **Guest** SSID যাদের office LAN দেখা যাবে না। পাশের দোকানের (Store) router office Wi-Fi-তে station হিসেবে যুক্ত হয়ে internet নেবে। দূর থেকে খুব দুর্বল signal-এ যুক্ত হওয়া device আটকানো হবে।

@objectives
- WiFi package ও radio চেনা
- Security, channel ও configuration profile তৈরি
- wifi1/wifi2-তে configuration লাগানো এবং bridge-এ যুক্ত করা
- আলাদা subnet-সহ Guest virtual AP
- Access list: MAC block ও signal-range
- Registration table পড়া
- দ্বিতীয় router-এ station mode

@requirements
- WiFi-সহ MikroTik (hAP ac², hAP ax², cAP ইত্যাদি), RouterOS v7.13+ ও wifi package
- Lab 2-এর bridge-lan, DHCP, NAT
- Station-এর জন্য দ্বিতীয় wireless MikroTik (ঐচ্ছিক)
- Laptop/phone

@topology
Office-GW wifi1 (2.4 GHz) ও wifi2 (5 GHz): Office-WiFi → bridge-lan। wifi-guest (wifi1-এর virtual) → bridge-guest 192.168.89.0/24। Store-R wifi1 station হিসেবে Office-WiFi-তে।

@table
Profile/Interface | Setting | Value
office-sec | authentication | wpa2-psk, wpa3-psk
ch-2g | band / width / frequency | 2ghz-n / 20mhz / 2412,2437,2462
ch-5g | band / width | 5ghz-ac / 20/40/80mhz
office-cfg | mode / SSID / country | ap / Office-WiFi / Bangladesh
wifi-guest | SSID / network | Guest / 192.168.89.1/24
Store-R wifi1 | mode | station (DHCP client, NAT)

@step WiFi package ও radio চেনা
#purpose
কোন driver/package চলছে জানা জরুরি, কারণ menu ও command আলাদা।
#config
[[term title="Office-GW - WiFi radios"]]
[rahman@Office-GW] > /system package print
Columns: NAME, VERSION
# NAME          VERSION
0 routeros      7.16
1 wifi-qcom-ac  7.16
[rahman@Office-GW] > /interface wifi radio print
Columns: RADIO-MAC, INTERFACE, BANDS
# RADIO-MAC          INTERFACE  BANDS
0 D4:CA:6D:2E:11:50  wifi1      2ghz-b/g/n
1 D4:CA:6D:2E:11:51  wifi2      5ghz-a/n/ac
[[/term]]
#explain
`wireless` package থাকলে `/interface wireless` ব্যবহার হবে (security-profiles, mode=ap-bridge)। এই lab v7 WiFi-এর জন্য; পুরনো menu-র equivalent command শেষে টেবিলে দেওয়া আছে।
#expected
দুটো radio: wifi1 2.4 GHz, wifi2 5 GHz।

@step Security profile
#purpose
Password ও encryption একবার বানিয়ে সব SSID-তে ব্যবহার।
#config
[[term title="Office-GW - security"]]
[rahman@Office-GW] > /interface wifi security add name=office-sec authentication-types=wpa2-psk,wpa3-psk passphrase="Office#WiFi-2026" management-protection=allowed
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-07-a-security.svg" alt="Winbox WiFi Security tab, new security profile wpa2 wpa3" loading="lazy"><figcaption>Winbox: <strong>WiFi → Security → +</strong> → Name, Authentication Types <em>wpa2-psk, wpa3-psk</em>, Passphrase → OK।</figcaption></figure>
#explain
- WPA2+WPA3 একসাথে → নতুন device WPA3, পুরনো WPA2 দিয়ে যুক্ত হবে।
- WEP/WPA1 কখনো নয়; কয়েক মিনিটে ভাঙা যায়।
#expected
Security tab-এ office-sec।

@step Channel ও configuration profile
#purpose
Channel profile ঠিক করে কোন band, কত চওড়া, কোন frequency। Configuration profile সব একত্র করে।
#config
[[term title="Office-GW - channel and configuration"]]
[rahman@Office-GW] > /interface wifi channel add name=ch-2g band=2ghz-n width=20mhz frequency=2412,2437,2462
[rahman@Office-GW] > /interface wifi channel add name=ch-5g band=5ghz-ac width=20/40/80mhz
[rahman@Office-GW] > /interface wifi configuration add name=office-cfg mode=ap ssid=Office-WiFi country=Bangladesh security=office-sec channel=ch-2g
[rahman@Office-GW] > /interface wifi configuration add name=office-cfg-5g mode=ap ssid=Office-WiFi country=Bangladesh security=office-sec channel=ch-5g
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-07-b-configuration.svg" alt="Winbox WiFi Configurations, new configuration mode ap, SSID, country, security" loading="lazy"><figcaption>Winbox: <strong>WiFi → Configurations → +</strong> → Mode <em>ap</em>, SSID, Country <em>Bangladesh</em>, Security, Channel → OK।</figcaption></figure>
#explain
- 2.4 GHz-এ শুধু 1, 6, 11 (2412/2437/2462) non-overlapping; width 20 MHz রাখুন।
- **Country** দেশের আইনি power ও channel মেনে চলে; ভুল দিলে আইন ভঙ্গ ও interference।
- 5 GHz-এ দুই band-এ একই SSID দিলে device নিজে ভালো band বেছে নেয়।
#expected
দুটো configuration তৈরি।

@step Interface-এ লাগিয়ে bridge-এ যুক্ত করা
#purpose
Radio চালু করা এবং wireless client-দের wired LAN-এর একই network-এ আনা।
#config
[[term title="Office-GW - enable APs"]]
[rahman@Office-GW] > /interface wifi set wifi1 configuration=office-cfg disabled=no
[rahman@Office-GW] > /interface wifi set wifi2 configuration=office-cfg-5g disabled=no
[rahman@Office-GW] > /interface bridge port add bridge=bridge-lan interface=wifi1
[rahman@Office-GW] > /interface bridge port add bridge=bridge-lan interface=wifi2
[rahman@Office-GW] > /interface wifi print
Flags: R - RUNNING; B - BOUND
Columns: NAME, CONFIGURATION.SSID, CHANNEL
#    NAME   CONFIGURATION.SSID  CHANNEL
0 RB wifi1  Office-WiFi         2437/n/Ce
1 RB wifi2  Office-WiFi         5180/ac/Ceee
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-07-c-interface.svg" alt="Winbox WiFi interface wifi1, configuration office-cfg" loading="lazy"><figcaption>Winbox: <strong>WiFi</strong> tab → wifi1-এ double-click → Configuration <em>office-cfg</em>, Disabled ✗ → OK। তারপর <strong>Bridge → Ports → +</strong> wifi1/wifi2।</figcaption></figure>
#explain
- R = running (beacon পাঠাচ্ছে), B = bridge-এর port।
- Channel-এর "2437/n/Ce" মানে 2437 MHz, 802.11n, 20 MHz।
- Lab 1-এ interface list LAN-এ bridge-lan আছে, তাই wireless client-রাও LAN rule পায়।
#expected
Phone-এ Office-WiFi দেখা যায়, যুক্ত হলে 192.168.88.x IP পায়।

@step Guest SSID (virtual AP) আলাদা network-এ
#purpose
অতিথিরা internet পাবে কিন্তু office-এর PC, printer, NAS দেখবে না।
#config
[[term title="Office-GW - guest network"]]
[rahman@Office-GW] > /interface wifi add name=wifi-guest master-interface=wifi1 configuration.mode=ap configuration.ssid=Guest security.authentication-types=wpa2-psk security.passphrase="Guest#2026" disabled=no
[rahman@Office-GW] > /interface bridge add name=bridge-guest
[rahman@Office-GW] > /interface bridge port add bridge=bridge-guest interface=wifi-guest
[rahman@Office-GW] > /ip address add address=192.168.89.1/24 interface=bridge-guest
[rahman@Office-GW] > /ip pool add name=guest-pool ranges=192.168.89.10-192.168.89.250
[rahman@Office-GW] > /ip dhcp-server add name=guest-dhcp interface=bridge-guest address-pool=guest-pool lease-time=2h
[rahman@Office-GW] > /ip dhcp-server network add address=192.168.89.0/24 gateway=192.168.89.1 dns-server=192.168.89.1
[rahman@Office-GW] > /ip firewall filter add chain=forward in-interface=bridge-guest out-interface=bridge-lan action=drop comment="guest cannot reach office LAN"
[rahman@Office-GW] > /ip firewall nat add chain=srcnat src-address=192.168.89.0/24 out-interface-list=WAN action=masquerade comment="guest to internet"
[rahman@Office-GW] > /interface wifi set wifi-guest datapath.client-isolation=yes
[[/term]]
#explain
- Virtual AP একই radio-তে আরেকটা SSID; একই channel ব্যবহার করে।
- `client-isolation=yes` → guest-রা একে অপরকেও দেখবে না।
- Lab 10-এ guest-দের জন্য bandwidth limit দেব।
#expected
Guest-এ যুক্ত phone 192.168.89.x পায়, internet চলে, 192.168.88.20 (printer) ping হয় না।

@step Access list: MAC block ও দুর্বল signal আটকানো
#purpose
চুরি যাওয়া laptop বা অবাঞ্ছিত device আটকানো, এবং দূর থেকে -80 dBm-এর চেয়ে দুর্বল client যারা পুরো network ধীর করে তাদের বাদ দেওয়া।
#config
[[term title="Office-GW - access list"]]
[rahman@Office-GW] > /interface wifi access-list add mac-address=9E:11:52:A0:7D:33 action=reject comment="lost phone - blocked"
[rahman@Office-GW] > /interface wifi access-list add signal-range=-120..-80 action=reject comment="too far away"
[rahman@Office-GW] > /interface wifi access-list print
[[/term]]
#explain
- Access list উপর থেকে নিচে পড়া হয়; প্রথম match প্রয়োগ হয়। কিছু না মিললে connect করতে দেয়।
- MAC filtering দুর্বল নিরাপত্তা (MAC বদলানো যায়); আসল নিরাপত্তা হলো শক্ত password বা WPA2-Enterprise।
#expected
Block করা phone যুক্ত হতে পারে না।

@step Registration table: কে যুক্ত আছে
#purpose
কোন client কোন band-এ, কতো signal, কত সময় ধরে, দেখা।
#config
[[term title="Office-GW - registration table"]]
[rahman@Office-GW] > /interface wifi registration-table print
Columns: INTERFACE, SSID, MAC-ADDRESS, UPTIME, SIGNAL
# INTERFACE   SSID         MAC-ADDRESS        UPTIME   SIGNAL
0 wifi1       Office-WiFi  6A:3F:22:10:9B:01  14m2s    -58
1 wifi2       Office-WiFi  B4:2E:99:7C:00:5A  1h2m44s  -49
2 wifi-guest  Guest        9E:11:52:A0:7D:34  3m12s    -71
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-07-d-registration.svg" alt="Winbox WiFi Registration tab with connected clients and signal" loading="lazy"><figcaption>Winbox: <strong>WiFi → Registration</strong>: প্রতিটা client-এর signal ও uptime।</figcaption></figure>
#explain
Signal (dBm) | মান
-30 থেকে -55 | চমৎকার
-56 থেকে -67 | ভালো (video call ঠিক চলে)
-68 থেকে -75 | মোটামুটি
-76-এর নিচে | দুর্বল, ধীর ও বিচ্ছিন্ন
#expected
সব client ও তাদের signal দেখা যায়।

@step Store-R-কে station হিসেবে যুক্ত করা
#purpose
পাশের দোকানের router office Wi-Fi-কে "ISP" হিসেবে ব্যবহার করবে (wireless WAN)।
#config
[[term title="Store-R - station"]]
[admin@Store-R] > /interface wifi security add name=to-office authentication-types=wpa2-psk,wpa3-psk passphrase="Office#WiFi-2026"
[admin@Store-R] > /interface wifi configuration add name=sta-cfg mode=station ssid=Office-WiFi country=Bangladesh security=to-office
[admin@Store-R] > /interface wifi set wifi1 configuration=sta-cfg disabled=no
[admin@Store-R] > /ip dhcp-client add interface=wifi1 add-default-route=yes
[admin@Store-R] > /ip firewall nat add chain=srcnat out-interface=wifi1 action=masquerade
[admin@Store-R] > /interface wifi monitor wifi1 once
              state: running station
               ssid: Office-WiFi
      authenticated: yes
             signal: -62
[[/term]]
#explain
- সাধারণ station mode bridge করা যায় না (802.11-এ একটা MAC); তাই Store-R routing + NAT করে।
- উভয় দিকে MikroTik হলে `mode=station-bridge` ব্যবহার করে Layer 2 bridge করা যায়।
#expected
Store-R-এর `/ip dhcp-client print` → bound 192.168.88.x; Store-R থেকে internet চলে।

@verify
[[term title="Verification"]]
[rahman@Office-GW] > /interface wifi print
[rahman@Office-GW] > /interface wifi registration-table print count-only
3
[rahman@Office-GW] > /ip dhcp-server lease print where server=guest-dhcp
[admin@Store-R] > /ping 8.8.8.8 count=3
[[/term]]
- Office-WiFi-তে client LAN-এর IP পায়, printer দেখতে পায়।
- Guest client internet পায়, LAN পায় না।
- Store-R station হিসেবে যুক্ত, internet চলে।

পুরনো `wireless` package-এর equivalent command:
v7 WiFi | Legacy wireless
/interface wifi security | /interface wireless security-profiles
configuration.mode=ap | mode=ap-bridge
/interface wifi access-list | /interface wireless access-list
/interface wifi registration-table | /interface wireless registration-table

@trouble
Problem | Cause | Fix
SSID দেখা যায় না | interface disabled বা country/channel ভুল | `/interface wifi print`, disabled=no, country ঠিক
Connect হয়, IP পায় না | wifi interface bridge-এ নেই | Bridge port যোগ, অথবা guest-এ DHCP server
"wrong password" কিন্তু password ঠিক | Client WPA3 সমর্থন করে না | authentication-types-এ wpa2-psk রাখুন
খুব ধীর 2.4 GHz | পাশের network একই channel, 40 MHz width | ফাঁকা channel (1/6/11), width 20mhz; `/interface wifi scan wifi1`
Station connect হয় না | country আলাদা বা signal দুর্বল | একই country, antenna দিক ঠিক, `/interface wifi monitor`

@summary
WiFi radio চিনলাম, security, channel ও configuration profile বানালাম, দুই band-এ Office-WiFi bridge-lan-এ দিলাম, client isolation-সহ আলাদা Guest network, access list দিয়ে MAC ও দুর্বল signal আটকালাম, registration table পড়লাম এবং আরেকটা router-কে station হিসেবে যুক্ত করলাম।

@outcomes
- RouterOS v7 WiFi profile-ভিত্তিক configuration করতে পারবেন
- নিরাপদ AP ও আলাদা guest network বানাতে পারবেন
- Access list ও registration table ব্যবহার করতে পারবেন
- Station mode দিয়ে wireless WAN link তৈরি করতে পারবেন

@practice
1. `/interface wifi scan wifi1` দিয়ে আশেপাশের network দেখে সবচেয়ে ফাঁকা channel বাছুন।
2. Guest SSID শুধু সকাল ৯টা থেকে সন্ধ্যা ৬টা চালু রাখতে scheduler লিখুন।
3. দুই দিকে MikroTik দিয়ে `station-bridge` mode-এ Store-R-কে office LAN-এর অংশ বানান।

@seo
description: MTCNA Lab 7 বাংলায়: RouterOS v7 WiFi access point, WPA2/WPA3 security, channel, guest SSID client isolation, access list, registration table ও station mode – Winbox ও CLI।
keywords: MikroTik WiFi v7, MikroTik access point, MikroTik guest WiFi, wifi-qcom-ac, MikroTik access list, MikroTik station mode, MTCNA wireless lab bangla
LAB,
];
