<?php
return [
    'title'   => 'CCNP Lab 16: Network Assurance ও Monitoring – NetFlow, SPAN/ERSPAN, IP SLA, SNMP ও Syslog',
    'cat'     => 'ccnp',
    'date'    => '2026-12-10',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-network-assurance.svg',
    'summary' => 'Network দেখা ও মাপা: Flexible NetFlow (flow record/exporter/monitor), SPAN/RSPAN/ERSPAN দিয়ে traffic capture, IP SLA দিয়ে path monitoring, SNMPv3 ও Syslog দিয়ে কেন্দ্রীয় telemetry – ENCOR assurance domain।',
    'lab'     => <<<'LAB'
@overview
সমস্যা আগে ধরতে ও সমাধানে network-এর ভেতরটা দেখা দরকার। NetFlow কে-কার সাথে কথা বলছে, SPAN packet দেখায়, IP SLA path মাপে, SNMP/Syslog অবস্থা জানায়।

@scenario
R1/SW1-এ Flexible NetFlow দিয়ে flow export, SPAN দিয়ে analyzer-এ traffic, IP SLA দিয়ে reachability এবং SNMP/Syslog দিয়ে কেন্দ্রীয় monitoring সেট করবেন।

@objectives
- Flexible NetFlow
- SPAN/RSPAN/ERSPAN
- IP SLA
- SNMPv3
- Syslog

@requirements
- R1, SW1, collector/analyzer server

@topology
R1 (NetFlow, IP SLA) + SW1 (SPAN) → Collector (NetFlow/SNMP/Syslog), Analyzer (SPAN dest)।

@step Flexible NetFlow
#purpose
কোন traffic কত, কার থেকে কার কাছে।
#config
[[term title="R1 - flexible netflow"]]
R1(config)# flow record FR1
R1(config-flow-record)# match ipv4 source address
R1(config-flow-record)# match ipv4 destination address
R1(config-flow-record)# match transport destination-port
R1(config-flow-record)# collect counter bytes
R1(config)# flow exporter FE1
R1(config-flow-exporter)# destination 10.0.0.100
R1(config-flow-exporter)# transport udp 2055
R1(config)# flow monitor FM1
R1(config-flow-monitor)# record FR1
R1(config-flow-monitor)# exporter FE1
R1(config)# interface g0/0
R1(config-if)# ip flow monitor FM1 input
[[/term]]
#explain
- **record** = কী match/collect; **exporter** = কোথায় পাঠাবে; **monitor** = record+exporter, interface-এ লাগে।
- `show flow monitor FM1 cache` top talker দেখায়।
#expected
Collector-এ flow আসে।

@step SPAN/RSPAN/ERSPAN
#purpose
নির্দিষ্ট port-এর traffic copy করে analyzer-এ।
#config
[[term title="SW1 - SPAN"]]
SW1(config)# monitor session 1 source interface gi0/1 both
SW1(config)# monitor session 1 destination interface gi0/24
! RSPAN: VLAN দিয়ে remote switch-এ
! ERSPAN: GRE দিয়ে L3 পেরিয়ে remote analyzer-এ
[[/term]]
#explain
- **SPAN** একই switch-এ; **RSPAN** special VLAN দিয়ে অন্য switch-এ; **ERSPAN** GRE দিয়ে L3 পেরিয়ে।
- Troubleshooting/IDS-এ packet capture-এর মূল উপায়।
#expected
Analyzer-এ copied traffic।

@step IP SLA
#purpose
Path/service availability ক্রমাগত মাপা।
#config
[[term title="R1 - ip sla"]]
R1(config)# ip sla 10
R1(config-ip-sla)# icmp-echo 8.8.8.8 source-interface g0/1
R1(config-ip-sla)# frequency 10
R1(config)# ip sla schedule 10 life forever start-time now
R1(config)# track 1 ip sla 10 reachability
[[/term]]
#explain
IP SLA periodically probe পাঠায় (ICMP/HTTP/UDP jitter); track object দিয়ে FHRP/PBR/route-কে trigger করা যায় (Lab 13, 27)।
#expected
SLA চলে, reachability track হয়।

@step SNMPv3 ও Syslog
#purpose
কেন্দ্রীয়ভাবে অবস্থা ও ঘটনা জানা।
#config
[[term title="R1 - snmpv3 + syslog"]]
R1(config)# snmp-server group NETADMIN v3 priv
R1(config)# snmp-server user mon NETADMIN v3 auth sha AuthPass123 priv aes 128 PrivPass123
R1(config)# snmp-server host 10.0.0.100 version 3 priv mon
R1(config)# logging host 10.0.0.100
R1(config)# logging trap informational
R1(config)# service timestamps log datetime msec
[[/term]]
#explain
- **SNMPv3** auth+priv (encrypt) — v2c-এর চেয়ে নিরাপদ।
- Syslog severity 0-7; `informational`(6) পর্যন্ত পাঠায়। Timestamp জরুরি।
#expected
Collector-এ SNMP ও syslog।

@verify
[[term title="verify"]]
R1# show flow monitor FM1 cache
SW1# show monitor session 1
R1# show ip sla statistics 10
R1# show logging | include host
[[/term]]
**Lab সফল যদি:** NetFlow top talker দেখায়, SPAN analyzer-এ traffic যায়, IP SLA probe চলে, SNMP/Syslog collector-এ পৌঁছায়।

@trouble
Problem | Possible Cause | Solution
Flow export হয় না | exporter destination/port | collector IP ও UDP port
SPAN dest-এ কিছু নেই | source/dest ভুল | session source/dest মিলান
SNMPv3 fail | auth/priv mismatch | user/group ও password মিলান
Syslog নেই | logging host/trap | host ও severity

@summary
Flexible NetFlow, SPAN/RSPAN/ERSPAN, IP SLA, SNMPv3 ও Syslog configure করে network-এর ভেতরটা দেখা ও মাপা শিখলাম – assurance ও দ্রুত troubleshooting।

@outcomes
- NetFlow দিয়ে traffic বিশ্লেষণ করতে পারবেন
- SPAN দিয়ে capture করবেন
- IP SLA, SNMP ও Syslog সেট করবেন

@practice
- NetFlow cache-এ top talker বের করুন।
- একটা ERSPAN session আঁকুন।
- IP SLA jitter (UDP) probe যোগ করুন।

@seo
description: CCNP Lab 16 বাংলায়: Flexible NetFlow, SPAN/RSPAN/ERSPAN, IP SLA, SNMPv3 ও Syslog – Cisco network assurance ও monitoring (ENCOR)।
keywords: netflow ccnp bangla, span rspan erspan, ip sla, snmpv3, syslog, network assurance encor
LAB,
];
