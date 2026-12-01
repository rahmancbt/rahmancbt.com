<?php
return [
    'title'   => 'Cyber Security Lab 18: IDS/IPS ও Network Detection – Suricata, Zeek ও Security Onion',
    'cat'     => 'security',
    'date'    => '2026-11-19',
    'level'   => 'Intermediate to advanced',
    'time'    => '70 min lab',
    'image'   => '/images/blog/sec-lab-18-ids-ips-network-detection.svg',
    'summary' => 'Network-level detection: Suricata signature IDS, Emerging Threats rule, নিজের custom rule, inline IPS mode (block), Zeek দিয়ে behaviour log, Security Onion দিয়ে সব একসাথে, এবং Lab 7/11-এর nmap/exploit traffic wire-এ ধরা ও alert থেকে PCAP-এ তদন্ত।',
    'lab'     => <<<'LAB'
@overview
SIEM (Lab 17) host log দেখে; **IDS/IPS** network traffic দেখে। **Suricata** signature দিয়ে জানা আক্রমণ ধরে (এবং IPS mode-এ block করে), **Zeek** traffic-এর আচরণ log করে (hunting-এর জন্য)। **Security Onion** এগুলো একসাথে প্যাকেজ করে।

| | IDS | IPS |
|---|---|---|
| অবস্থান | passive (SPAN/tap) | inline |
| কাজ | detect + alert | detect + **block** |
| ঝুঁকি | miss | false positive-এ legit block |

@scenario
Lab 5-এর lab-এ Suricata বসিয়ে Kali→Metasploitable আক্রমণ (nmap scan, exploit) wire-এ ধরব, তারপর IPS mode-এ block এবং Security Onion-এ তদন্ত।

@objectives
- Suricata install ও rule
- Emerging Threats ruleset
- Scan ও exploit detection
- Custom rule
- IPS (inline) mode
- Zeek behaviour log
- Security Onion overview
- Alert → PCAP তদন্ত

@requirements
- Lab 5-এর lab; Suricata-র জন্য mirror/host-only (সব traffic দেখতে)
- Security Onion ISO (ঐচ্ছিক, আলাদা VM 8+ GB)

@topology
Attacker → victim; tap/SPAN → Suricata/Zeek (Security Onion) → alert। (উপরের diagram)

@table
Tool | ভূমিকা
Suricata | signature IDS/IPS, alert
Zeek | protocol/behaviour log (conn, http, dns, files)
Security Onion | Suricata + Zeek + dashboards + hunt
ET Open | free community rules

@step Suricata install ও ruleset
#purpose
Signature IDS।
#config
[[term title="Install Suricata and rules"]]
$ sudo apt install suricata
$ sudo suricata-update                 # ET Open rules নামায়
$ sudo suricata-update list-sources
$ sudo nano /etc/suricata/suricata.yaml   # HOME_NET: 192.168.56.0/24, interface
$ sudo suricata -T -c /etc/suricata/suricata.yaml   # config test
$ sudo systemctl enable --now suricata
[[/term]]
#explain
`HOME_NET` আপনার protected network; `EXTERNAL_NET` বাকি। `suricata-update` Emerging Threats-এর হাজারো signature নামায়। IDS mode-এ Suricata interface listen করে (host-only-তে সব traffic দেখতে promiscuous)।
#expected
Suricata চলছে, rule loaded।

@step Scan ও exploit detection
#purpose
Lab 7/11-এর আক্রমণ ধরা।
#config
Kali থেকে চালান, তারপর:
[[term title="Trigger and read alerts"]]
$ sudo nmap -sS -sV -A 192.168.56.20       # (Kali)
$ sudo tail -f /var/log/suricata/fast.log
[Drop] ET SCAN Nmap Scripting Engine ... {TCP} 192.168.56.10 -> 192.168.56.20
$ cat /var/log/suricata/eve.json | jq 'select(.event_type=="alert") | .alert.signature'
[[/term]]
#explain
`fast.log` সংক্ষিপ্ত alert; `eve.json` সম্পূর্ণ (JSON, SIEM-এ feed করা যায়)। nmap scan "ET SCAN", exploit "ET EXPLOIT" signature fire করে।
#expected
Scan ও exploit alert।

@step Custom rule
#purpose
নিজের environment-এর নির্দিষ্ট detection।
#config
`/etc/suricata/rules/local.rules`:
<pre class="code"><code>alert tcp any any -&gt; $HOME_NET 22 (msg:"Possible SSH brute force"; \
  flow:to_server; threshold: type both, track by_src, count 10, seconds 60; \
  sid:1000001; rev:1;)
alert http any any -&gt; $HOME_NET any (msg:"Web shell cmd param"; \
  http.uri; content:"shell.php"; content:"cmd="; sid:1000002; rev:1;)</code></pre>
`suricata.yaml`-এ `local.rules` যোগ করে reload।
#explain
Rule গঠন: action, protocol, src→dst, (msg, content, threshold, sid)। `threshold` দিয়ে rate-ভিত্তিক (brute), `content` দিয়ে payload match। sid 1000000+ custom।
#expected
Custom rule fire করে।

@step IPS (inline) mode
#purpose
শুধু alert নয়, block।
#config
[[term title="Inline IPS with NFQUEUE"]]
$ sudo iptables -I FORWARD -j NFQUEUE --queue-num 0
$ sudo suricata -c /etc/suricata/suricata.yaml -q 0
# rule-এ "alert" → "drop"
drop tcp any any -> $HOME_NET 22 (msg:"Block SSH brute"; ... sid:1000001;)
[[/term]]
#explain
IPS mode-এ Suricata traffic-এর মাঝে বসে (`drop` action packet ফেলে দেয়)। ঝুঁকি: false positive-এ বৈধ traffic block। তাই প্রথমে IDS mode-এ tune করে, তারপর নির্বাচিত rule-এ IPS।
#expected
Drop rule-এ আক্রমণ block।

@step Zeek behaviour log
#purpose
Signature ছাড়া আচরণ log (hunting)।
#config
[[term title="Zeek logs"]]
$ sudo apt install zeek
$ sudo zeek -i eth0
$ ls *.log        # conn.log http.log dns.log files.log ssl.log notice.log
$ cat conn.log | zeek-cut id.orig_h id.resp_h id.resp_p service duration
[[/term]]
#explain
Zeek প্রতিটা connection, HTTP request, DNS query, downloaded file log করে – alert দেয় না, কিন্তু threat hunting-এর সোনার খনি (যেমন "কোন host rare external IP-তে long connection করছে" = C2)।
#expected
Zeek log তৈরি।

@step Security Onion ও তদন্ত
#purpose
সব একসাথে এবং alert → PCAP।
#config
<figure class="lab-fig"><img src="/images/blog/sec/sec-security-onion.svg" alt="Security Onion Suricata alerts with nmap scan, VSFTPD backdoor and successful admin alerts" loading="lazy"><figcaption>Security Onion: Suricata alert; "id check returned root" = exploit সফল।</figcaption></figure>
Security Onion (আলাদা VM): Suricata + Zeek + Elastic + Kibana + alert triage (SOC Console)। Alert-এ click করে সংশ্লিষ্ট **PCAP** দেখা যায় (packet-level প্রমাণ)।
#explain
"GPL ATTACK_RESPONSE id check returned root" alert = exploit কাজ করেছে (victim root output ফেরত দিয়েছে)। এটা IR trigger (Lab 19)। PCAP দিয়ে ঠিক কী হলো প্রমাণ।
#expected
Alert থেকে PCAP পর্যন্ত তদন্ত।

@verify
[[term title="Verify"]]
$ sudo suricata -T -c /etc/suricata/suricata.yaml
$ grep -c alert /var/log/suricata/fast.log
# scan + exploit চালিয়ে alert ও (IPS হলে) block নিশ্চিত
[[/term]]
- Scan, exploit ও custom rule alert তৈরি করে।
- IPS mode আক্রমণ block করে।
- Zeek behaviour log দেয়।
- Alert থেকে PCAP তদন্ত করা যায়।

@trouble
Problem | Cause | Fix
Alert আসে না | HOME_NET/interface ভুল, traffic দেখে না | yaml ঠিক, promiscuous/SPAN
suricata -T fail | rule syntax | error line ঠিক করুন
IPS সব block | aggressive rule | IDS-এ tune, নির্বাচিত drop
Zeek কিছু নেই | ভুল interface | -i সঠিক interface
Security Onion slow | কম RAM | 8+ GB, standalone

@summary
Suricata signature IDS install করে ET ruleset ও custom rule দিয়ে Lab 7/11-এর scan ও exploit traffic ধরলাম, IPS mode-এ block করলাম, Zeek দিয়ে behaviour log নিলাম, Security Onion-এ সব একসাথে এবং alert → PCAP তদন্ত করলাম – network detection-এর মূল।

@outcomes
- IDS ও IPS-এর পার্থক্য বুঝবেন
- Suricata rule পড়তে ও লিখতে পারবেন
- Zeek দিয়ে threat hunting করতে পারবেন
- Network alert তদন্ত করতে পারবেন

@practice
1. Lab 14-এর AD attack-এর (Kerberoast, SMB) traffic Suricata-তে ধরুন।
2. একটা false positive rule tune করুন।
3. Zeek conn.log থেকে "long duration external connection" (C2-এর মতো) খুঁজুন।

@seo
description: Cyber Security Lab 18 বাংলায়: IDS IPS network detection, Suricata signature rule, Emerging Threats, inline IPS block, Zeek behaviour log, Security Onion ও alert PCAP তদন্ত – blue team hands-on।
keywords: suricata bangla, IDS IPS, zeek, security onion, network detection, emerging threats rules, threat hunting, blue team
LAB,
];
