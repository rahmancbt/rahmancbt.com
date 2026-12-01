<?php
return [
    'title'   => 'Cyber Security Lab 4: FortiGate Firewall Policy, Web Filter ও IPS Configuration (CLI)',
    'cat'     => 'security',
    'date'    => '2026-10-20',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/cyber-fortigate-policy-webfilter-ips.svg',
    'summary' => 'FortiGate-এ CLI দিয়ে WAN/LAN interface, default route, address object, NAT সহ staff internet policy এবং antivirus, web filter, IPS ও application control security profile যোগ করা।',
    'lab'     => <<<'LAB'
@overview
শুধু "LAN থেকে internet allow" লেখা firewall policy খুব কম কিছু থামায়। **FortiGate**-এ একই policy-তে **security profile** (antivirus, web filter, IPS, application control) যোগ করলে malware site, phishing আর পরিচিত attack আটকানো যায়। এটা Fortinet NSE 4 / FortiGate Administrator exam-এর মূল বিষয়।

@scenario
একটা office নতুন FortiGate firewall কিনেছে। ISP থেকে public IP 203.0.113.2/30। Office-এর চাহিদা:

- Staff শুধু web browsing (DNS, HTTP, HTTPS) করতে পারবে।
- Malware ও phishing website বন্ধ থাকবে।
- পরিচিত attack (IPS) আর virus আটকাবে।
- সব traffic log থাকবে।

@objectives
- FortiGate interface ও management access configure করা
- Static default route দেওয়া
- Address object তৈরি করা
- NAT সহ firewall policy তৈরি করা
- Security profile (AV, web filter, IPS, app control) যোগ করা
- Ping, policy ও packet sniffer দিয়ে verify করা

@requirements
- FortiGate (hardware বা FortiGate VM, FortiOS 7.x)
- FortiGuard license (web filter ও IPS signature-এর জন্য); lab-এ evaluation চলবে
- Console বা SSH access, staff PC
- Basic NAT ও routing ধারণা

@topology
Staff PC → LAN switch → FortiGate **port2** (LAN) → FortiGate **port1** (WAN) → ISP/Internet।

@table
Device | Interface | IP Address | Subnet Mask | Gateway | Role
FortiGate | port1 (WAN) | 203.0.113.2 | 255.255.255.252 | 203.0.113.1 | Internet
FortiGate | port2 (LAN) | 192.168.10.1 | 255.255.255.0 | – | Staff gateway
Staff PC | NIC | 192.168.10.x (DHCP) | 255.255.255.0 | 192.168.10.1 | User

@step Interface configure করা
#purpose
WAN ও LAN interface-এ IP দেওয়া এবং কোন interface দিয়ে firewall manage করা যাবে তা ঠিক করা। WAN-এ HTTPS/SSH management খোলা রাখা বড় ঝুঁকি।
#config
[[term title="FortiGate - interfaces"]]
FGT # config system interface
FGT (interface) # edit port1
FGT (port1) # set alias WAN
FGT (port1) # set mode static
FGT (port1) # set ip 203.0.113.2 255.255.255.252
FGT (port1) # set allowaccess ping
FGT (port1) # set role wan
FGT (port1) # next
FGT (interface) # edit port2
FGT (port2) # set alias LAN
FGT (port2) # set ip 192.168.10.1 255.255.255.0
FGT (port2) # set allowaccess ping https ssh
FGT (port2) # set role lan
FGT (port2) # next
FGT (interface) # end
[[/term]]
#explain
- `config system interface` → interface setting-এ ঢোকা; `edit` দিয়ে নির্দিষ্ট port।
- `set allowaccess` → ওই interface-এ কোন management protocol চলবে। WAN-এ শুধু ping।
- `next` → এই object save করে পরেরটায়; `end` → সব save করে বেরিয়ে আসা।
#expected
`get system interface physical`-এ দুই port-এর IP দেখাবে।

@step Default route দেওয়া
#purpose
Internet-এর সব traffic ISP gateway-তে পাঠাতে।
#config
[[term title="FortiGate - static route"]]
FGT # config router static
FGT (static) # edit 1
new entry '1' added
FGT (1) # set gateway 203.0.113.1
FGT (1) # set device "port1"
FGT (1) # next
FGT (static) # end
[[/term]]
#explain
Destination না দিলে default 0.0.0.0/0, অর্থাৎ default route।
#expected
`get router info routing-table all`-এ "S* 0.0.0.0/0 via 203.0.113.1"।

@step Staff network-এর address object তৈরি করা
#purpose
Policy-তে সরাসরি subnet না লিখে নামযুক্ত object ব্যবহার করলে পরিবর্তন সহজ ও policy পড়তে সুবিধা।
#config
[[term title="FortiGate - address object"]]
FGT # config firewall address
FGT (address) # edit "LAN-Staff"
new entry 'LAN-Staff' added
FGT (LAN-Staff) # set subnet 192.168.10.0 255.255.255.0
FGT (LAN-Staff) # next
FGT (address) # end
[[/term]]
#explain
`LAN-Staff` object এখন যেকোনো policy-তে ব্যবহার করা যাবে।
#expected
GUI-তে Policy & Objects → Addresses-এ LAN-Staff দেখাবে।

@step Security profile সহ firewall policy তৈরি করা
#purpose
Policy ঠিক করে কে, কোথায়, কোন service-এ যেতে পারবে; security profile traffic-এর ভেতরে malware ও attack খোঁজে।
#config
[[term title="FortiGate - staff internet policy"]]
FGT # config firewall policy
FGT (policy) # edit 1
new entry '1' added
FGT (1) # set name "Staff-to-Internet"
FGT (1) # set srcintf "port2"
FGT (1) # set dstintf "port1"
FGT (1) # set srcaddr "LAN-Staff"
FGT (1) # set dstaddr "all"
FGT (1) # set action accept
FGT (1) # set schedule "always"
FGT (1) # set service "DNS" "HTTP" "HTTPS"
FGT (1) # set nat enable
FGT (1) # set ssl-ssh-profile "certificate-inspection"
FGT (1) # set av-profile "default"
FGT (1) # set webfilter-profile "default"
FGT (1) # set ips-sensor "default"
FGT (1) # set application-list "default"
FGT (1) # set logtraffic all
FGT (1) # next
FGT (policy) # end
[[/term]]
#explain
- `srcintf/dstintf` → LAN থেকে WAN।
- `service` → শুধু DNS, HTTP, HTTPS; `ALL` দেবেন না।
- `nat enable` → staff-এর private IP WAN IP-তে translate হবে।
- `certificate-inspection` → HTTPS decrypt না করেই কোন site যাচ্ছে তা দেখে, web filter-এর জন্য যথেষ্ট।
- `av/webfilter/ips/application` → চারটা security profile।
- `logtraffic all` → সব session log।
#expected
Staff PC থেকে website খুলবে; malware/phishing category-র site block page দেখাবে।

@verify
[[term title="FortiGate - checks"]]
FGT # execute ping 8.8.8.8
64 bytes from 8.8.8.8: icmp_seq=0 ttl=117 time=4.1 ms
FGT # show firewall policy 1
config firewall policy
    edit 1
        set name "Staff-to-Internet"
        set action accept
        set nat enable
    next
end
FGT # diagnose sniffer packet port1 'host 8.8.8.8 and icmp' 4 4
2.105 port1 out 203.0.113.2 -> 8.8.8.8: icmp: echo request
2.109 port1 in 8.8.8.8 -> 203.0.113.2: icmp: echo reply
[[/term]]
- **Firewall থেকে ping 8.8.8.8:** route ঠিক আছে কিনা।
- **Sniffer:** staff PC থেকে ping করলে port1-এ source 203.0.113.2 দেখাবে, অর্থাৎ NAT কাজ করছে।
- **Web filter test:** staff PC থেকে Fortinet-এর test URL বা কোনো blocked category খুলুন; block page আসবে।
- **Log:** Log & Report → Security Events → Web Filter-এ blocked entry।

**Lab সফল যদি:** Staff browsing করতে পারে, blocked site বন্ধ থাকে এবং log-এ event দেখা যায়।

@trouble
Problem | Possible Cause | Solution
Staff internet পায় না | NAT disable বা route নেই | Policy-তে `set nat enable`; static route check
Website খোলে, কিন্তু নাম resolve হয় না | DNS service policy-তে নেই | `service` তালিকায় DNS যোগ করুন
Web filter কাজ করে না | FortiGuard license/connectivity নেই | `diagnose debug rating` দিয়ে FortiGuard check
GUI-তে ঢুকতে পারছি না | LAN-এ https allowaccess নেই | port2-এ `set allowaccess ping https ssh`
Packet drop কেন বুঝছি না | কোন policy match করছে অজানা | `diagnose debug flow` দিয়ে trace করুন

@summary
আমরা FortiGate-এ WAN ও LAN interface, default route আর address object তৈরি করে একটা Staff-to-Internet policy বানিয়েছি, যেখানে শুধু প্রয়োজনীয় service, NAT এবং antivirus, web filter, IPS ও application control চালু আছে। Ping, sniffer ও log দিয়ে সব verify করেছি।

@outcomes
- FortiGate CLI-তে interface, route ও object configure করতে পারবেন
- NAT সহ firewall policy তৈরি করতে পারবেন
- Security profile প্রয়োগ ও তাদের কাজ বুঝবেন
- Sniffer ও debug flow দিয়ে troubleshooting করতে পারবেন

@practice
- Guest-দের জন্য আলাদা VLAN interface ও policy বানান, যেখানে শুধু web আর অফিস সময়ে schedule।
- Web filter profile-এ Social Networking category block করুন।
- ভেতরের web server-এর জন্য VIP (port forward) ও inbound policy তৈরি করুন।

@seo
description: FortiGate firewall policy, NAT, web filter, IPS ও antivirus configuration বাংলায় CLI দিয়ে step-by-step। Fortinet NSE 4 / FortiGate lab।
keywords: FortiGate configuration, FortiGate firewall policy, web filter, IPS, NSE 4 lab, Fortinet বাংলা
LAB,
];
