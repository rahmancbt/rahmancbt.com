<?php
return [
    'title'   => 'CCNP Lab 14: Enterprise Wireless – WLC, CAPWAP, AP Mode, WLAN Security ও Roaming',
    'cat'     => 'ccnp',
    'date'    => '2026-12-08',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-wireless-wlc-encor.svg',
    'summary' => 'ENCOR wireless: AP mode (local, FlexConnect, monitor, sniffer), CAPWAP tunnel, WLC-এ WLAN তৈরি (interface/VLAN mapping), security (WPA2/WPA3-Enterprise, 802.1X/PSK), এবং roaming (intra/inter-controller) ধারণা।',
    'lab'     => <<<'LAB'
@overview
Enterprise wireless-এ AP গুলো একটা **WLC** (controller) থেকে নিয়ন্ত্রিত হয় CAPWAP tunnel দিয়ে। WLC WLAN, security ও roaming সামলায়।

@scenario
একটা WLC-তে একটা corporate WLAN (WPA2-Enterprise) ও একটা guest WLAN বানাবেন, AP mode বুঝবেন এবং roaming ধারণা নেবেন।

@objectives
- Split-MAC ও CAPWAP
- AP mode
- WLC interface ও WLAN
- WLAN security
- Roaming ধারণা

@requirements
- WLC, lightweight AP (LAP), L3 switch, RADIUS/ISE (802.1X-এর জন্য)

@topology
WLC ⇄ Core switch ⇄ AP (CAPWAP); client → WPA2-Enterprise WLAN।

@table
Element | উদাহরণ
Mgmt interface | 192.168.99.10
Corp WLAN | VLAN 10, WPA2-Enterprise
Guest WLAN | VLAN 60, web auth
AP mode | local (default)

@step Split-MAC ও CAPWAP
#purpose
Controller-based wireless কীভাবে কাজ করে বোঝা।
#config
[[term title="concept"]]
! Split-MAC: real-time (beacon, ACK) → AP; management (auth, roaming) → WLC
! CAPWAP: AP ↔ WLC এর মধ্যে control (UDP 5246) + data (UDP 5247) tunnel
! AP boot → DHCP option 43 / DNS দিয়ে WLC খুঁজে join করে
[[/term]]
#explain
Lightweight AP নিজে সিদ্ধান্ত নেয় না; WLC কেন্দ্রীয়ভাবে config, security ও roaming সামলায়। CAPWAP সব AP traffic WLC-তে আনে (local mode)।
#expected
Architecture স্পষ্ট।

@step AP mode
#purpose
AP-র ভূমিকা অনুযায়ী mode।
#config
[[term title="AP modes"]]
! Local       → default, data WLC-তে tunnel (HQ)
! FlexConnect → branch, data locally switch (WAN down-ও কাজ করে)
! Monitor     → শুধু scan (IDS/rogue)
! Sniffer     → packet capture
! Bridge/Mesh → point-to-point / mesh
[[/term]]
#explain
Branch-এ FlexConnect ভালো (WAN down হলেও local switching চলে)। Local mode HQ-তে সব data WLC-তে আনে।
#expected
Mode-গুলোর কাজ জানা।

@step WLC interface ও WLAN
#purpose
WLAN-কে VLAN-এ map করা।
#config
[[term title="WLC - WLAN (GUI steps)"]]
! CONTROLLER > Interfaces > New: corp (VLAN 10), guest (VLAN 60)
! WLANs > Create New:
!   Profile/SSID: CORP
!   General > Interface/Interface Group: corp (VLAN 10)
!   Status: Enabled
! Guest WLAN → interface guest (VLAN 60)
[[/term]]
#explain
প্রতিটি WLAN একটা dynamic interface/VLAN-এ map হয় → wireless client ঐ VLAN-এ বসে। SSID broadcast on/off।
#expected
দুই WLAN তৈরি ও VLAN-এ mapped।

@step WLAN security ও roaming
#purpose
নিরাপত্তা ও নড়াচড়ায় সংযোগ অটুট।
#config
[[term title="WLC - security & roaming"]]
! CORP WLAN > Security > Layer 2:
!   WPA2/WPA3 + 802.1X (AAA/RADIUS: ISE)  — enterprise
! GUEST WLAN > Security:
!   WPA2-PSK অথবা Layer 3 Web Auth (captive portal)
! Roaming:
!   Intra-controller: একই WLC-র AP-দের মধ্যে (দ্রুত)
!   Inter-controller: L2 (same subnet) / L3 (mobility tunnel)
[[/term]]
#explain
- **Enterprise (802.1X)** প্রতি user credential (RADIUS); **PSK** একটা shared password।
- Roaming-এ client এক AP থেকে অন্যতে গেলে session টেকে; L3 roaming-এ mobility tunnel IP ধরে রাখে।
#expected
Secure WLAN, seamless roaming।

@verify
[[term title="verify"]]
! WLC: MONITOR > Clients (associated, VLAN, security)
! WLC CLI:
(WLC) > show wlan summary
(WLC) > show ap summary
(WLC) > show client summary
[[/term]]
**Lab সফল যদি:** AP WLC-তে join করে, client সঠিক VLAN-এ WPA2-Enterprise দিয়ে যুক্ত হয়, roaming-এ সংযোগ টেকে।

@trouble
Problem | Possible Cause | Solution
AP join করে না | WLC discovery (DHCP opt 43/DNS) | option 43 বা DNS CISCO-CAPWAP-CONTROLLER
Client auth fail | RADIUS/802.1X | ISE shared secret, EAP method
ভুল VLAN পায় | WLAN interface mapping | WLAN-কে সঠিক interface-এ
Roaming drop | mobility group | controller গুলো mobility group-এ

@summary
CAPWAP ও split-MAC, AP mode, WLC interface/WLAN, WPA2/WPA3 security ও roaming ধারণা শিখলাম – enterprise wireless deployment-এর মূল।

@outcomes
- Controller-based wireless বুঝবেন
- WLAN ও security configure করতে পারবেন
- AP mode ও roaming ব্যাখ্যা করবেন

@practice
- একটা guest WLAN-এ web auth চালু করুন।
- FlexConnect mode-এ branch AP-র সুবিধা ব্যাখ্যা করুন।
- intra vs inter-controller roaming আঁকুন।

@seo
description: CCNP Lab 14 বাংলায়: enterprise wireless, WLC, CAPWAP, AP mode, WLAN security (WPA2/WPA3-Enterprise, 802.1X) ও roaming – Cisco ENCOR wireless।
keywords: wlc ccnp bangla, capwap, ap mode flexconnect, wlan security wpa2 enterprise, wireless roaming, encor wireless
LAB,
];
