<?php
return [
    'title'   => 'CCNP Lab 18: Device ও Control-Plane Security – CoPP, AAA/TACACS+, 802.1X ও Hardening',
    'cat'     => 'ccnp',
    'date'    => '2026-12-12',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-security-copp-dot1x.svg',
    'summary' => 'Infrastructure security: device hardening, AAA দিয়ে TACACS+ (command authorization), Control Plane Policing (CoPP) দিয়ে router CPU রক্ষা, এবং 802.1X port-based authentication (supplicant/authenticator/RADIUS) – enterprise access ও management নিরাপত্তা।',
    'lab'     => <<<'LAB'
@overview
Attacker device-এর control plane (CPU) বা management-এ আঘাত করে, বা অননুমোদিত ভাবে port-এ যুক্ত হয়। AAA, CoPP ও 802.1X এগুলো ঠেকায়।

@scenario
R1-এ AAA/TACACS+ দিয়ে কেন্দ্রীয় login ও command authorization, CoPP দিয়ে control plane রক্ষা; SW1-এ 802.1X দিয়ে port authentication।

@objectives
- Device hardening
- AAA + TACACS+
- Command authorization
- CoPP
- 802.1X

@requirements
- R1, SW1, TACACS+/RADIUS (ISE), supplicant PC

@topology
Admin → AAA (TACACS+); SW1 802.1X → RADIUS; R1 CoPP।

@table
Feature | কাজ
AAA/TACACS+ | কেন্দ্রীয় login, per-command authz
CoPP | control plane CPU protection
802.1X | port-এ user auth

@step Device hardening
#purpose
সহজ আক্রমণ-তল কমানো।
#config
[[term title="R1 - hardening"]]
R1(config)# service password-encryption
R1(config)# enable secret <strong>
R1(config)# no ip http server
R1(config)# ip ssh version 2
R1(config)# line vty 0 4
R1(config-line)# transport input ssh
R1(config-line)# exec-timeout 5 0
R1(config)# login block-for 60 attempts 3 within 30
[[/term]]
#explain
Unused service বন্ধ, SSH only, timeout, brute-force rate-limit — basic hardening।
#expected
Management surface কমে।

@step AAA + TACACS+ ও authorization
#purpose
কেন্দ্রীয় login ও কে কোন command চালাতে পারবে।
#config
[[term title="R1 - aaa tacacs+"]]
R1(config)# aaa new-model
R1(config)# tacacs server ISE
R1(config-server-tacacs)# address ipv4 10.0.0.50
R1(config-server-tacacs)# key TacacsKey1
R1(config)# aaa authentication login default group tacacs+ local
R1(config)# aaa authorization exec default group tacacs+ local
R1(config)# aaa authorization commands 15 default group tacacs+ local
R1(config)# aaa accounting commands 15 default start-stop group tacacs+
[[/term]]
#explain
- **TACACS+** per-command authorization দেয় (RADIUS দেয় না) — তাই device admin-এ TACACS+।
- `local` fallback → server down হলে local account দিয়ে ঢোকা যায় (lockout রোধ)।
#expected
কেন্দ্রীয় login ও command control।

@step Control Plane Policing (CoPP)
#purpose
Router CPU-তে আসা traffic rate-limit করা।
#config
[[term title="R1 - CoPP"]]
R1(config)# ip access-list extended COPP-SSH
R1(config-ext-nacl)# permit tcp any any eq 22
R1(config)# class-map CM-SSH
R1(config-cmap)# match access-group name COPP-SSH
R1(config)# policy-map COPP
R1(config-pmap)# class CM-SSH
R1(config-pmap-c)# police 100000 conform-action transmit exceed-action drop
R1(config)# control-plane
R1(config-cp)# service-policy input COPP
[[/term]]
#explain
CoPP control plane-মুখী traffic (SSH, routing, ICMP, ARP) rate-limit/মানচিত্র করে — DoS-এ CPU বাঁচায়। class-default সাবধানে (routing protocol drop করবেন না)।
#expected
Control plane সুরক্ষিত।

@step 802.1X
#purpose
Switch port-এ যুক্ত হওয়ার আগে user authenticate।
#config
[[term title="SW1 - dot1x"]]
SW1(config)# aaa new-model
SW1(config)# aaa authentication dot1x default group radius
SW1(config)# dot1x system-auth-control
SW1(config)# radius server ISE
SW1(config-radius-server)# address ipv4 10.0.0.50 auth-port 1812
SW1(config-radius-server)# key RadKey1
SW1(config)# interface gi0/5
SW1(config-if)# switchport mode access
SW1(config-if)# authentication port-control auto
SW1(config-if)# dot1x pae authenticator
[[/term]]
#explain
- তিন ভূমিকা: **supplicant** (PC), **authenticator** (switch), **auth server** (RADIUS/ISE)।
- Auth না হলে port শুধু EAP পাস করে; সফলে সঠিক VLAN। 802.1X-এর জন্য RADIUS (TACACS+ নয়)।
#expected
Authenticated PC-ই network পায়।

@verify
[[term title="verify"]]
R1# show aaa servers | include TACACS
R1# show policy-map control-plane
SW1# show authentication sessions interface gi0/5
SW1# show dot1x all
[[/term]]
**Lab সফল যদি:** TACACS+ login ও command authz কাজ করে, CoPP control plane rate-limit করে, 802.1X unauthenticated port আটকায়।

@trouble
Problem | Possible Cause | Solution
TACACS down → lockout | local fallback নেই | `... group tacacs+ local`
CoPP routing ভাঙে | protocol drop | class-default conservative
802.1X সবাই fail | RADIUS key/EAP | ISE shared secret, method
command authz সব deny | ISE policy | shell profile/privilege

@summary
Device hardening, AAA/TACACS+ (command authorization), CoPP ও 802.1X configure করে device, control plane ও access নিরাপত্তা শিখলাম।

@outcomes
- TACACS+ দিয়ে কেন্দ্রীয় admin control করতে পারবেন
- CoPP দিয়ে control plane রক্ষা করবেন
- 802.1X port security প্রয়োগ করবেন

@practice
- একটা read-only admin role (privilege) authz করুন।
- CoPP-তে ICMP class যোগ করুন।
- 802.1X-এ guest/auth-fail VLAN দিন।

@seo
description: CCNP Lab 18 বাংলায়: device hardening, AAA/TACACS+ command authorization, CoPP ও 802.1X – Cisco infrastructure ও control-plane security।
keywords: tacacs+ ccnp bangla, copp control plane policing, 802.1x, aaa authorization, device hardening, cisco security
LAB,
];
