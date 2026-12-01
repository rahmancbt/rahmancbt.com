<?php
return [
    'title'   => 'CCNA Lab 16: Wireless LAN Controller – Dynamic Interface, WPA2-PSK WLAN ও Lightweight AP (GUI + CLI)',
    'cat'     => 'ccna',
    'date'    => '2026-09-28',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccna-lab-wlc-wpa2-wlan.svg',
    'summary' => 'CCNA-র wireless অংশ: switch-এ WLC-র জন্য trunk ও AP-র জন্য access port, WLC-তে VLAN 10-এর dynamic interface, Staff নামে WLAN, WPA2 + AES + PSK security, AP join, client connect এবং GUI ও AireOS CLI দুইভাবেই।',
    'lab'     => <<<'LAB'
@overview
বড় office-এ প্রতিটা AP আলাদা configure না করে একটা **WLC** (Wireless LAN Controller) থেকে সব AP চালানো হয়। **Lightweight AP** (LAP) চালু হয়ে WLC খোঁজে, **CAPWAP** tunnel তৈরি করে এবং WLC থেকে SSID, security, channel সব নেয়।

শব্দ | মানে
Management interface | WLC-র নিজের IP (AP এখানে join করে)
Dynamic interface | একটা client VLAN-এ WLC-র উপস্থিতি
WLAN | SSID + security + কোন interface (VLAN)
CAPWAP | AP ↔ WLC tunnel (UDP 5246 control, 5247 data)
Split-MAC | real-time কাজ AP-তে, management WLC-তে

CCNA exam-এ WLC **GUI দিয়ে WPA2-PSK WLAN** তৈরি করতে বলে। এখানে GUI-র প্রতিটা screen আর পাশাপাশি AireOS CLI দুটোই দেওয়া হলো।

@scenario
Office-এ দুটো AP, একটা WLC 2504। Staff-রা **Staff** SSID-তে WPA2 password দিয়ে যুক্ত হয়ে VLAN 10 (192.168.10.0/24)-এ address পাবে। AP ও WLC management VLAN 99 (192.168.99.0/24)।

@objectives
- Switch: WLC trunk ও AP access port
- DHCP pool: AP ও client-দের জন্য
- WLC dynamic interface (VLAN 10)
- WLAN তৈরি ও interface-এ বাঁধা
- WPA2 + AES + PSK security
- AP join ও client connect যাচাই
- WPA2-Personal বনাম Enterprise, WPA3 ধারণা

@requirements
- Packet Tracer: WLC-2504, ২টা LAP (3702i বা LAP-PT), multilayer switch (3650), laptop
- CCNA Lab 4 (VLAN/trunk), Lab 12 (SVI)
- WLC-র initial setup (management IP 192.168.99.10/24, gw .1) আগে থেকে করা

@topology
WLC port 1 → core switch G1/0/1 (trunk 10,99)। LAP1 G1/0/2, LAP2 G1/0/3 (access VLAN 99)। Client wireless।

@table
Item | VLAN | Address
Core switch SVI 99 | 99 | 192.168.99.1/24 (DHCP pool AP 192.168.99.100–150)
Core switch SVI 10 | 10 | 192.168.10.1/24 (DHCP pool STAFF .100–.200)
WLC management | 99 (untagged/native) | 192.168.99.10
WLC dynamic interface staff-vlan | 10 | 192.168.10.5
WLAN 1 | SSID Staff | WPA2 AES PSK `Staff#WiFi2026`

@step Core switch: VLAN, SVI, DHCP
#purpose
AP-রা VLAN 99-এ IP পাবে ও একই VLAN-এ WLC খুঁজে পাবে; client-রা VLAN 10-এ।
#config
[[term title="CoreSW - VLANs, SVIs and DHCP"]]
CoreSW(config)# vlan 10
CoreSW(config-vlan)# name STAFF
CoreSW(config-vlan)# vlan 99
CoreSW(config-vlan)# name WLAN-MGMT
CoreSW(config-vlan)# exit
CoreSW(config)# ip routing
CoreSW(config)# interface vlan 10
CoreSW(config-if)# ip address 192.168.10.1 255.255.255.0
CoreSW(config-if)# interface vlan 99
CoreSW(config-if)# ip address 192.168.99.1 255.255.255.0
CoreSW(config-if)# exit
CoreSW(config)# ip dhcp excluded-address 192.168.99.1 192.168.99.99
CoreSW(config)# ip dhcp pool AP-MGMT
CoreSW(dhcp-config)# network 192.168.99.0 255.255.255.0
CoreSW(dhcp-config)# default-router 192.168.99.1
CoreSW(dhcp-config)# ip dhcp pool STAFF
CoreSW(dhcp-config)# network 192.168.10.0 255.255.255.0
CoreSW(dhcp-config)# default-router 192.168.10.1
CoreSW(dhcp-config)# dns-server 8.8.8.8
[[/term]]
#explain
AP ও WLC একই VLAN-এ থাকলে AP broadcast দিয়ে WLC পায়। ভিন্ন subnet হলে DHCP **option 43** বা DNS নাম `CISCO-CAPWAP-CONTROLLER` লাগে।
#expected
দুই SVI ও দুই pool।

@step Switch port: WLC trunk, AP access
#purpose
WLC একাধিক VLAN বহন করে (trunk); lightweight AP শুধু management VLAN-এ (access), কারণ client traffic CAPWAP-এর ভেতরে WLC-তে যায়।
#config
[[term title="CoreSW - ports"]]
CoreSW(config)# interface g1/0/1
CoreSW(config-if)# description WLC port 1
CoreSW(config-if)# switchport mode trunk
CoreSW(config-if)# switchport trunk native vlan 99
CoreSW(config-if)# switchport trunk allowed vlan 10,99
CoreSW(config-if)# interface range g1/0/2 - 3
CoreSW(config-if-range)# description Lightweight AP
CoreSW(config-if-range)# switchport mode access
CoreSW(config-if-range)# switchport access vlan 99
CoreSW(config-if-range)# spanning-tree portfast
[[/term]]
#explain
- WLC management interface untagged (VLAN 0 on WLC), তাই native VLAN 99।
- Packet Tracer-এ AP-তে power adapter লাগাতে হয় (বাস্তবে PoE switch)।
- FlexConnect AP (branch-এ local switching) হলে AP port-ও trunk হয়।
#expected
`show interfaces trunk`-এ g1/0/1।

@step WLC: dynamic interface (VLAN 10)
#purpose
WLC-কে VLAN 10-এ একটা IP দেওয়া, যাতে Staff WLAN-এর client-দের ঐ VLAN-এ ছাড়তে পারে এবং DHCP relay করতে পারে।
#config
Admin PC থেকে browser-এ **https://192.168.99.10** → login → **CONTROLLER → Interfaces → New**।
<figure class="lab-fig"><img src="/images/blog/cisco/wlc-01-interface.svg" alt="Cisco WLC Controller Interfaces edit staff-vlan with VLAN 10, IP, gateway and DHCP server" loading="lazy"><figcaption>WLC GUI: <strong>CONTROLLER → Interfaces → New</strong> → নাম <em>staff-vlan</em>, VLAN 10 → IP, Netmask, Gateway, Port, Primary DHCP Server → <strong>Apply</strong>।</figcaption></figure>
একই কাজ WLC CLI-তে (console/SSH):
[[term title="WLC - dynamic interface (AireOS CLI)"]]
(Cisco Controller) > config interface create staff-vlan 10
(Cisco Controller) > config interface address dynamic-interface staff-vlan 192.168.10.5 255.255.255.0 192.168.10.1
(Cisco Controller) > config interface port staff-vlan 1
(Cisco Controller) > config interface dhcp dynamic-interface staff-vlan primary 192.168.10.1
(Cisco Controller) > show interface summary
Interface Name                   Port Vlan Id  IP Address      Type    Ap Mgr Guest
-------------------------------- ---- -------- --------------- ------- ------ -----
management                       1    untagged 192.168.99.10   Static  Yes    No
staff-vlan                       1    10       192.168.10.5    Dynamic No     No
virtual                          N/A  N/A      192.0.2.1       Static  No     No
[[/term]]
#explain
- Primary DHCP server = core switch SVI (যেখানে pool আছে); WLC client-এর DHCP সেখানে পাঠায়।
- `virtual` interface (192.0.2.1) web-auth ও DHCP relay-র জন্য, বদলানোর দরকার নেই।
#expected
staff-vlan Dynamic interface তৈরি।

@step WLAN তৈরি (General tab)
#purpose
SSID তৈরি করে VLAN 10-এর interface-এ বাঁধা।
#config
GUI: **WLANs → Create New → Go** → Type WLAN, Profile Name *Staff*, SSID *Staff*, ID 1 → Apply। তারপর General tab:
<figure class="lab-fig"><img src="/images/blog/cisco/wlc-02-wlan-general.svg" alt="Cisco WLC WLAN edit General tab, SSID Staff, status enabled, interface staff-vlan" loading="lazy"><figcaption>WLC GUI: <strong>WLANs → Edit 'Staff' → General</strong> → Status Enabled ✓, Interface <em>staff-vlan</em> → Apply।</figcaption></figure>
[[term title="WLC - WLAN (AireOS CLI)"]]
(Cisco Controller) > config wlan create 1 Staff Staff
(Cisco Controller) > config wlan interface 1 staff-vlan
[[/term]]
#explain
- Profile name = WLC-র ভেতরের নাম; SSID = client যা দেখে (সাধারণত একই)।
- WLAN-এ পরিবর্তন করতে আগে disable করতে হয় (`config wlan disable 1`)।
#expected
WLAN 1 তৈরি, interface staff-vlan।

@step WPA2 + AES + PSK security
#purpose
WPA2 Personal: সবাই একটা pre-shared key দিয়ে যুক্ত, AES (CCMP) encryption।
#config
GUI: **Security → Layer 2** tab।
<figure class="lab-fig"><img src="/images/blog/cisco/wlc-03-wlan-security.svg" alt="Cisco WLC WLAN Security tab, WPA+WPA2, WPA2 policy, AES, PSK and pre-shared key" loading="lazy"><figcaption>WLC GUI: <strong>Security → Layer 2</strong> → Layer 2 Security <em>WPA+WPA2</em>, WPA2 Policy ✓, AES ✓, Auth Key Mgmt <em>PSK</em>, Pre-Shared Key → Apply।</figcaption></figure>
[[term title="WLC - WPA2-PSK (AireOS CLI)"]]
(Cisco Controller) > config wlan security wpa enable 1
(Cisco Controller) > config wlan security wpa wpa2 enable 1
(Cisco Controller) > config wlan security wpa wpa2 ciphers aes enable 1
(Cisco Controller) > config wlan security wpa akm 802.1x disable 1
(Cisco Controller) > config wlan security wpa akm psk enable 1
(Cisco Controller) > config wlan security wpa akm psk set-key ascii Staff#WiFi2026 1
(Cisco Controller) > config wlan enable 1
(Cisco Controller) > save config
[[/term]]
#explain
Option | মানে
WPA2 + PSK | Personal: একটা shared password
WPA2 + 802.1X | Enterprise: প্রতিটা user-এর আলাদা login, RADIUS (Lab 15) দিয়ে
WPA3-SAE | নতুন Personal, offline password guessing প্রতিরোধ
TKIP | পুরনো, নিরাপদ নয় – বন্ধ রাখুন
- Default WLAN-এ 802.1X থাকে, তাই PSK চালুর সাথে 802.1X বন্ধ করলাম।
#expected
WLAN 1 Enabled, Security [WPA2][Auth(PSK)]।

@step AP join ও client connect
#purpose
AP WLC-তে যুক্ত হয়ে SSID প্রচার শুরু করবে, client যুক্ত হয়ে VLAN 10-এর IP পাবে।
#config
[[term title="WLC - APs and clients"]]
(Cisco Controller) > show ap summary
AP Name             Slots  AP Model              Ethernet MAC       Location    IP Address
LAP1                2      AIR-CAP3702I-A-K9     00:0d:bd:5a:11:01  default     192.168.99.100
LAP2                2      AIR-CAP3702I-A-K9     00:0d:bd:5a:11:02  default     192.168.99.101
(Cisco Controller) > show wlan summary
WLAN ID  WLAN Profile Name / SSID   Status    Interface Name
-------  -------------------------  --------  --------------
1        Staff / Staff              Enabled   staff-vlan
(Cisco Controller) > show client summary
MAC Address       AP Name       Slot Status        WLAN  Auth Protocol  Port
00:60:47:3a:9b:01 LAP1          1    Associated    1     Yes  802.11n(2.4 GHz) 1
[[/term]]
Laptop: Wireless → SSID **Staff** → WPA2-Personal, key → connect।
[[term title="Laptop"]]
C:\> ipconfig
   IPv4 Address......................: 192.168.10.100
   Default Gateway...................: 192.168.10.1
C:\> ping 192.168.10.1
Reply from 192.168.10.1: bytes=32 time=12ms TTL=255
[[/term]]
#explain
AP join হতে ১–২ মিনিট লাগে (DHCP → discovery → CAPWAP join → image/config)।
#expected
দুই AP joined, laptop VLAN 10-এর IP পায়।

@verify
- `show ap summary`: দুই AP WLC-তে।
- `show wlan 1`: Security WPA2, AES, PSK; Interface staff-vlan।
- Client 192.168.10.x, gateway 192.168.10.1, core switch-এর `show ip dhcp binding`-এ দেখা যায়।
- ভুল password দিলে client যুক্ত হয় না।

@trouble
Problem | Cause | Fix
AP join হয় না | AP IP পায়নি বা WLC অন্য subnet-এ | AP VLAN 99 DHCP, বা option 43
SSID দেখা যায় না | WLAN disabled বা AP joined নয় | `config wlan enable 1`, `show ap summary`
Client connect হয়, IP পায় না | dynamic interface-এর VLAN trunk-এ allowed নয়, DHCP server ভুল | trunk allowed 10, primary DHCP = SVI
Password ঠিক তবু ব্যর্থ | 802.1X চালু রয়ে গেছে | akm 802.1x disable, psk enable
GUI-তে পরিবর্তন সংরক্ষণ হয় না | Save Configuration দেওয়া হয়নি | উপরে Save Configuration বা `save config`

@summary
Switch-এ WLC trunk ও AP access port, AP ও client-এর DHCP, WLC-তে VLAN 10-এর dynamic interface, Staff WLAN এবং WPA2-AES-PSK security GUI ও CLI দুইভাবে configure করে AP join ও client connection যাচাই করলাম।

@outcomes
- WLC-ভিত্তিক wireless architecture (CAPWAP, split-MAC) ব্যাখ্যা করতে পারবেন
- WLC-তে interface ও WPA2-PSK WLAN তৈরি করতে পারবেন
- Wireless security বিকল্পগুলো তুলনা করতে পারবেন

@practice
1. VLAN 20-এর জন্য Guest WLAN বানান (আলাদা dynamic interface), শুধু internet access।
2. Staff WLAN-কে WPA2-Enterprise করুন: WLC → Security → AAA → RADIUS server (Lab 15-এর server)।
3. AP-কে ভিন্ন subnet-এ রেখে DHCP option 43 দিয়ে join করান।

@seo
description: CCNA Lab 16 বাংলায়: Cisco Wireless LAN Controller WLC GUI ও CLI, dynamic interface, WLAN তৈরি, WPA2 AES PSK security, lightweight AP CAPWAP join – Packet Tracer step-by-step।
keywords: Cisco WLC configuration, WPA2 PSK WLAN, CCNA wireless lab, dynamic interface WLC, CAPWAP lightweight AP, WLC GUI bangla, CCNA lab bangla
LAB,
];
