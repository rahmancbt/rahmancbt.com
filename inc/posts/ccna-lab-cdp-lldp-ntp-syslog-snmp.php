<?php
return [
    'title'   => 'CCNA Lab 14: Network Management – CDP, LLDP, NTP, Syslog ও SNMP Configuration',
    'cat'     => 'ccna',
    'date'    => '2026-09-26',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-cdp-lldp-ntp-syslog-snmp.svg',
    'summary' => 'CDP ও LLDP দিয়ে পাশের device খোঁজা ও নিরাপত্তার জন্য সীমিত করা, NTP দিয়ে সব device-এ সঠিক সময়, log-এ timestamp ও severity level, কেন্দ্রীয় syslog server এবং SNMP community দিয়ে monitoring।',
    'lab'     => <<<'LAB'
@overview
CCNA-র "IP Services" অংশে কয়েকটা ছোট কিন্তু প্রতিদিনের কাজে লাগা service আছে:

Service | প্রশ্ন | Port/Protocol
CDP | পাশে কোন Cisco device, কোন port-এ? | Layer 2 (Cisco)
LLDP | একই, কিন্তু সব vendor (IEEE 802.1AB) | Layer 2
NTP | সব device-এর সময় এক কিনা | UDP 123
Syslog | কী ঘটেছে, কখন, কত গুরুতর? | UDP 514
SNMP | CPU, interface, traffic monitoring | UDP 161/162

@scenario
নতুন network-এ IT admin-এর হাতে কোনো diagram নেই। তিনি CDP/LLDP দিয়ে map বানাবেন, R1-কে NTP master করবেন যাতে সব log-এর সময় মেলে, সব log server 10.0.0.100-এ পাঠাবেন এবং monitoring software-এর জন্য SNMP চালু করবেন। ISP-র দিকে CDP বন্ধ থাকবে।

@objectives
- CDP neighbors পড়া ও interface-এ বন্ধ করা
- LLDP চালু ও যাচাই
- NTP master ও client, authentication
- Log timestamp ও severity level
- Remote syslog
- SNMPv2c read-only community ও ACL
- SNMPv3 ধারণা

@requirements
- Packet Tracer: ১টা router, ১টা switch, ১টা server (Syslog ও SNMP service আছে), IP phone ঐচ্ছিক
- CCNA Lab 3 (basic config)

@topology
R1 G0/1 ↔ SW1 G0/1 (10.0.0.0/24)। SW1 Fa0/10 → Server 10.0.0.100, Fa0/5 → IP phone।

@table
Device | IP | Role
R1 | 10.0.0.1/24 | NTP master (stratum 3), syslog/SNMP client
SW1 | VLAN 1 10.0.0.2/24, gw 10.0.0.1 | NTP client
Server | 10.0.0.100 | Syslog + SNMP manager
Community | OFFICE-RO (RO), ACL 10 | শুধু 10.0.0.100

@step CDP দিয়ে neighbor খোঁজা
#purpose
Cable কোথায় গেছে না জেনেও পাশের device-এর নাম, model, port ও IP জানা।
#config
[[term title="SW1 - CDP"]]
SW1# show cdp neighbors
Capability Codes: R - Router, S - Switch, P - Phone
Device ID    Local Intrfce   Holdtme    Capability   Platform    Port ID
R1           Gig 0/1         162        R            ISR4331     Gig 0/1
IP-PHONE1    Fas 0/5         150        H P          IP Phone    Port 1
SW1# show cdp neighbors detail
Device ID: R1
  IP address: 10.0.0.1
Platform: cisco ISR4331,  Capabilities: Router
Interface: GigabitEthernet0/1,  Port ID (outgoing port): GigabitEthernet0/1
Version :
Cisco IOS XE Software, Version 16.09.04
[[/term]]
#explain
- CDP প্রতি 60 সেকেন্ডে advertisement পাঠায়, holdtime 180s।
- `detail` দেখায় IP ও IOS version, যা attacker-এর জন্যও মূল্যবান তথ্য।
#expected
R1 ও IP phone দেখা যায়।

@step CDP সীমিত করা
#purpose
ISP বা user-এর দিকে CDP পাঠানো নিরাপত্তা ঝুঁকি।
#config
[[term title="R1 - disable CDP on the WAN port"]]
R1(config)# interface g0/0
R1(config-if)# no cdp enable
R1(config-if)# exit
R1(config)# do show cdp interface g0/0
[[/term]]
#explain
- `no cdp enable` → শুধু ঐ interface; `no cdp run` → পুরো device।
- IP phone-এর জন্য CDP/LLDP লাগে (voice VLAN জানতে), তাই user port-এ সাবধানে বন্ধ করুন।
#expected
G0/0-এ CDP নেই।

@step LLDP চালু
#purpose
অন্য vendor (MikroTik, HP, Linux server)-এর সাথে একই তথ্য বিনিময়।
#config
[[term title="R1 and SW1 - LLDP"]]
R1(config)# lldp run
SW1(config)# lldp run
SW1(config)# interface fa0/10
SW1(config-if)# no lldp transmit
SW1(config-if)# end
SW1# show lldp neighbors
Device ID           Local Intf     Hold-time  Capability      Port ID
R1                  Gi0/1          120        R               Gi0/1
[[/term]]
#explain
- LLDP default-এ Cisco-তে বন্ধ (`lldp run` দিয়ে চালু)। Timer 30s, hold 120s।
- `lldp transmit` / `lldp receive` আলাদাভাবে interface-এ বন্ধ করা যায়।
#expected
LLDP neighbor-এ R1।

@step NTP master ও client
#purpose
Log, certificate ও authentication-এর জন্য সব device-এর সময় এক হওয়া জরুরি।
#config
[[term title="R1 - NTP master"]]
R1(config)# clock timezone BST 6
R1# clock set 10:00:00 26 Sep 2026
R1(config)# ntp master 3
R1(config)# ntp authentication-key 1 md5 Ntp#2026
R1(config)# ntp trusted-key 1
R1(config)# ntp authenticate
[[/term]]
[[term title="SW1 - NTP client"]]
SW1(config)# clock timezone BST 6
SW1(config)# ntp authentication-key 1 md5 Ntp#2026
SW1(config)# ntp trusted-key 1
SW1(config)# ntp authenticate
SW1(config)# ntp server 10.0.0.1 key 1
SW1(config)# end
SW1# show ntp status
Clock is synchronized, stratum 4, reference is 10.0.0.1
SW1# show ntp associations
  address         ref clock       st   when   poll reach  delay  offset   disp
*~10.0.0.1        127.127.1.1      3     14     64   377  1.204   0.311  0.172
[[/term]]
#explain
- `ntp master 3` → R1 নিজের clock-কে stratum 3 সময়ের উৎস হিসেবে দেয়। বাস্তবে R1 নিজে internet NTP server (`ntp server pool.ntp.org`) থেকে নেবে।
- Client-এর stratum = server + 1।
- `*` = এই server-এর সাথে synchronized।
- Sync হতে কয়েক মিনিট লাগতে পারে।
#expected
SW1 synchronized, stratum 4।

@step Log timestamp ও severity
#purpose
Log-এ তারিখ-সময় ও কোন স্তরের ঘটনা পাঠাব তা ঠিক করা।
#config
[[term title="R1 - logging basics"]]
R1(config)# service timestamps log datetime msec localtime show-timezone
R1(config)# logging buffered 16384 informational
R1(config)# logging console warnings
R1# show logging | include LINEPROTO
*Sep 26 10:12:44.311 BST: %LINEPROTO-5-UPDOWN: Line protocol on Interface GigabitEthernet0/1, changed state to up
[[/term]]
#explain
Level | Name | উদাহরণ
0 | emergencies | system unusable
1 | alerts | তাৎক্ষণিক ব্যবস্থা
2 | critical | hardware সমস্যা
3 | errors | interface error
4 | warnings | config warning
5 | notifications | interface up/down
6 | informational | ACL hit
7 | debugging | debug output
- একটা level দিলে সেটা ও তার চেয়ে গুরুতর (কম নম্বর) সব পাঠায়। মনে রাখার বাক্য: "Every Awesome Cisco Engineer Will Need Ice cream Daily"।
#expected
Log-এ সঠিক সময়।

@step Remote syslog server
#purpose
Router-এর buffer ছোট ও reboot-এ মুছে যায়; কেন্দ্রীয় server-এ log রাখা।
#config
Packet Tracer → Server → Services → **SYSLOG: On**।
[[term title="R1 and SW1 - remote syslog"]]
R1(config)# logging host 10.0.0.100
R1(config)# logging trap informational
R1(config)# logging source-interface g0/1
SW1(config)# logging host 10.0.0.100
SW1(config)# logging trap notifications
[[/term]]
#explain
`logging trap` = server-এ কোন level পর্যন্ত পাঠাবে। SW1-এ interface-এ `shutdown`/`no shutdown` করে server-এ message আসে কিনা দেখুন।
#expected
Server-এর syslog table-এ R1 ও SW1-এর message।

@step SNMP read-only community
#purpose
Monitoring software (PRTG, Zabbix, Cacti) interface traffic ও CPU পড়বে, কিন্তু config বদলাতে পারবে না।
#config
[[term title="R1 - SNMPv2c with ACL"]]
R1(config)# access-list 10 permit host 10.0.0.100
R1(config)# snmp-server community OFFICE-RO RO 10
R1(config)# snmp-server location Dhaka-Office-Rack1
R1(config)# snmp-server contact it@example.com
R1(config)# snmp-server host 10.0.0.100 version 2c OFFICE-RO
R1(config)# snmp-server enable traps
[[/term]]
#explain
- **RO** = read-only; **RW** কখনো public-এর মতো সহজ নামে দেবেন না।
- ACL 10 → শুধু server query করতে পারবে।
- v2c community plain text-এ যায়। নিরাপদ বিকল্প **SNMPv3** (authentication + encryption):
`snmp-server group ADMIN v3 priv` ও `snmp-server user monitor ADMIN v3 auth sha Auth#2026 priv aes 128 Priv#2026`।
- Packet Tracer-এ PC → Desktop → MIB Browser দিয়ে 10.0.0.1, community OFFICE-RO দিয়ে GET করুন।
#expected
MIB Browser-এ sysName = R1।

@verify
[[term title="Verification"]]
R1# show cdp neighbors
R1# show lldp neighbors
R1# show ntp status
Clock is synchronized, stratum 3, reference is 127.127.1.1
R1# show logging
Syslog logging: enabled
    Trap logging: level informational, 18 message lines logged
        Logging to 10.0.0.100  (udp port 514, audit disabled, link up)
R1# show snmp community
Community name: OFFICE-RO
Community Index: OFFICE-RO
Community SecurityName: OFFICE-RO
storage-type: nonvolatile        active access-list: 10
[[/term]]

@trouble
Problem | Cause | Fix
CDP neighbor নেই | interface-এ `no cdp enable` বা non-Cisco device | CDP চালু বা LLDP ব্যবহার
NTP "unsynchronized" | auth key অমিল, server reachable নয়, অপেক্ষা কম | key/trusted-key মিলান, ping, কয়েক মিনিট অপেক্ষা
Log-এ সময় ভুল | timezone/timestamps নেই | `clock timezone`, `service timestamps ... localtime`
Syslog server-এ কিছু আসে না | trap level কম, server service off | `logging trap informational`, server SYSLOG on
SNMP timeout | community বা ACL অমিল | community নাম, ACL-এ server IP

@summary
CDP ও LLDP দিয়ে topology খুঁজলাম ও WAN-এ বন্ধ করলাম, NTP master/client authentication সহ, log timestamp ও severity, কেন্দ্রীয় syslog এবং ACL-সহ SNMP read-only community configure করলাম।

@outcomes
- CDP/LLDP দিয়ে network map বানাতে পারবেন
- NTP hierarchy ও authentication configure করতে পারবেন
- Syslog severity level বুঝে remote logging করতে পারবেন
- নিরাপদভাবে SNMP চালু করতে পারবেন

@practice
1. শুধু CDP output থেকে একটা অজানা ৩-switch network-এর diagram আঁকুন।
2. SW1-কে R1-এর বদলে দুটো NTP server দিন (একটা `prefer`)।
3. ACL hit log (`access-list 101 deny ip any any log`) পাঠিয়ে syslog server-এ দেখুন।

@seo
description: CCNA Lab 14 বাংলায়: Cisco CDP ও LLDP neighbors, NTP master client authentication, syslog severity level ও remote logging, SNMPv2c community ACL ও SNMPv3 – CLI step-by-step।
keywords: CDP LLDP Cisco, NTP configuration Cisco, syslog severity levels, SNMP community Cisco, CCNA IP services lab, network management bangla, CCNA lab bangla
LAB,
];
