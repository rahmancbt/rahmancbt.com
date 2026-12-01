<?php
return [
    'title'   => 'Cyber Security Lab 17: SIEM ও Log Monitoring (SOC Analyst) – Wazuh/ELK, Detection Rule, Alert Triage ও MITRE ATT&CK',
    'cat'     => 'security',
    'date'    => '2026-11-17',
    'level'   => 'Intermediate to advanced',
    'time'    => '75 min lab',
    'image'   => '/images/blog/sec-lab-17-siem-log-monitoring-soc.svg',
    'summary' => 'Blue team-এর কেন্দ্র: Wazuh (SIEM/XDR) server ও agent, endpoint/firewall log ship, brute force ও privilege-escalation detection, File Integrity Monitoring, Windows Sysmon, alert triage-এর SOC workflow, MITRE ATT&CK mapping এবং Lab 11/12/14-এর নিজের attack-কে log-এ ধরা।',
    'lab'     => <<<'LAB'
@overview
আগের lab-গুলো ছিল আক্রমণ (red); এখন **defence (blue)**। **SIEM** (Security Information and Event Management) সব device-এর log এক জায়গায় এনে rule দিয়ে আক্রমণ ধরে ও alert দেয়। **SOC analyst**-এর কাজ সেই alert triage করা। আমরা Wazuh (free, open) ব্যবহার করব।

SOC স্তর | কাজ
L1 analyst | alert triage, true/false positive, escalate
L2 analyst | গভীর তদন্ত, correlation
L3 / IR | incident handling (Lab 19)
Threat hunting | alert ছাড়াই anomaly খোঁজা

@scenario
Lab 5-এর lab-এ Wazuh server বসিয়ে Kali-র আক্রমণ (SSH brute, exploit, privesc) ধরব – অর্থাৎ নিজের red team action-কে blue team হিসেবে detect করব।

@objectives
- Wazuh server ও agent (Linux, Windows)
- Log ingestion ও decoder
- Brute force ও privesc detection rule
- File Integrity Monitoring (FIM)
- Windows Sysmon integration
- Alert triage workflow
- MITRE ATT&CK mapping
- Custom rule

@requirements
- Lab 5-এর lab + একটা অতিরিক্ত VM (Wazuh server, 4 GB) বা Metasploitable-এ agent
- Wazuh (all-in-one install), Sysmon (Windows)

@topology
Endpoints/servers (agent) → Wazuh SIEM → detection → SOC analyst। (উপরের diagram)

@table
Log source | কী ধরে
Linux auth.log | SSH brute force, sudo
Windows Security | 4625 (failed logon), 4688 (process)
Sysmon | process create, network, registry
Firewall/syslog | scan, denied
FIM | web shell upload, config change

@step Wazuh server ও agent
#purpose
Central log + detection platform।
#config
[[term title="Install Wazuh (all-in-one)"]]
$ curl -sO https://packages.wazuh.com/4.x/wazuh-install.sh
$ sudo bash wazuh-install.sh -a
# dashboard: https://<wazuh-ip>  (admin / generated password)
[[/term]]
[[term title="Deploy agent on an endpoint"]]
$ sudo WAZUH_MANAGER="<wazuh-ip>" apt install wazuh-agent
$ sudo systemctl enable --now wazuh-agent
[[/term]]
#explain
Wazuh = SIEM + XDR (endpoint + log)। Agent প্রতিটা host-এ বসে log, FIM, rootcheck পাঠায়। ELK (Elasticsearch, Logstash, Kibana) বিকল্প; Wazuh ভেতরে Elastic ব্যবহার করে।
#expected
Dashboard-এ agent "Active"।

@step Log ingestion যাচাই
#purpose
Event আসছে কিনা।
#config
<figure class="lab-fig"><img src="/images/blog/sec/sec-wazuh-dashboard.svg" alt="Wazuh security events dashboard with alerts, authentication failures and a brute force detection" loading="lazy"><figcaption>Wazuh Security events: level ও rule অনুযায়ী alert; rule 5720 = brute force।</figcaption></figure>
Dashboard → Security events → agent → event timeline। Decoder log থেকে field বের করে, rule সেই field-এ match করে।
#explain
প্রতিটা alert-এর **level** (0–15) থাকে; 12+ সাধারণত critical। Rule ID দিয়ে কোন detection fire করল বোঝা যায়।
#expected
Live event দেখা যায়।

@step Brute force ও privesc detection
#purpose
Lab 10/13-এর নিজের আক্রমণ ধরা।
#config
Kali থেকে Metasploitable-এ SSH brute (Lab 10) চালান, তারপর Wazuh-এ:
[[term title="Expected alerts"]]
Rule 5710: sshd: Attempt to login using a non-existent user
Rule 5712: sshd: brute force trying to get access (many failures)
Rule 5720: Multiple authentication failures
Rule 5402: sudo to ROOT executed
[[/term]]
#explain
Wazuh-এর built-in ruleset (OSSEC-ভিত্তিক) হাজারো detection দেয়। পরপর অনেক failed login → correlated brute-force alert (একটা high-level alert, হাজারটা নয়)। Lab 13-এর sudo/SUID-ও ধরা পড়ে।
#expected
Brute force alert (level 10+)।

@step File Integrity Monitoring
#purpose
Web shell upload (Lab 9) বা config পরিবর্তন ধরা।
#config
Agent config (`/var/ossec/etc/ossec.conf`):
<pre class="code"><code>&lt;syscheck&gt;
  &lt;directories check_all="yes" realtime="yes"&gt;/var/www/html&lt;/directories&gt;
  &lt;directories check_all="yes"&gt;/etc,/bin,/sbin&lt;/directories&gt;
&lt;/syscheck&gt;</code></pre>
Lab 9-এর shell.php upload করুন → FIM alert "File added to /var/www/html"।
#explain
FIM নতুন/পরিবর্তিত/মুছে যাওয়া file ধরে – web shell, backdoor, unauthorised config change detection-এর মূল। `realtime` তাৎক্ষণিক।
#expected
Web shell upload-এ FIM alert।

@step Windows Sysmon integration
#purpose
Windows-এ গভীর process/network visibility (Lab 12/14 ধরতে)।
#config
Windows agent-এ **Sysmon** (SwiftOnSecurity config) install করুন, Wazuh-কে Sysmon channel পড়তে বলুন:
<pre class="code"><code>&lt;localfile&gt;
  &lt;location&gt;Microsoft-Windows-Sysmon/Operational&lt;/location&gt;
  &lt;log_format&gt;eventchannel&lt;/log_format&gt;
&lt;/localfile&gt;</code></pre>
#explain
Sysmon default Windows log-এর চেয়ে অনেক বেশি দেখায়: process create (parent-child), network connection, registry, DLL load। Lab 12-এর privesc (service→cmd), Lab 14-এর suspicious process এতে ধরা পড়ে। Event 4625 (failed logon), 4769 (Kerberos TGS — Kerberoast), 4688 (process)।
#expected
Sysmon event Wazuh-এ।

@step Alert triage ও MITRE ATT&CK
#purpose
SOC analyst যেভাবে কাজ করে।
#config
Triage প্রশ্ন:
1. **কী?** rule, log, affected host।
2. **সত্যি নাকি false positive?** context (patch job নাকি attack?)।
3. **Scope?** একটা host নাকি অনেক, সফল হয়েছে কিনা।
4. **MITRE কোন technique?** (Wazuh ATT&CK tab)।
5. **Action?** block, escalate, IR (Lab 19)।
MITRE mapping উদাহরণ: brute force = **T1110**, valid account = T1078, privesc = TA0004, PowerShell = T1059.001।
#explain
MITRE ATT&CK আক্রমণের technique-এর অভিধান; alert-কে ATT&CK-এ map করলে pattern ও coverage বোঝা যায়। SOC-তে প্রতিটা alert একটা "ticket" – documented triage।
#expected
একটা alert-এর পূর্ণ triage নোট।

@step Custom detection rule
#purpose
নিজের environment-এর জন্য rule।
#config
`/var/ossec/etc/rules/local_rules.xml`:
<pre class="code"><code>&lt;group name="local,"&gt;
  &lt;rule id="100100" level="12"&gt;
    &lt;if_sid&gt;5712&lt;/if_sid&gt;
    &lt;description&gt;SSH brute force on critical server web01&lt;/description&gt;
    &lt;field name="srcip"&gt;\.&lt;/field&gt;
  &lt;/rule&gt;
&lt;/group&gt;</code></pre>
`systemctl restart wazuh-manager`।
#explain
Built-in rule-এর উপর নিজের rule (level বাড়ানো, নির্দিষ্ট server, নির্দিষ্ট pattern)। Active response দিয়ে auto-block (firewall-drop) করা যায়।
#expected
Custom rule fire করে।

@verify
[[term title="Verify"]]
# Dashboard → Security events → filter rule.level >= 10
# Kali থেকে brute + exploit চালিয়ে alert আসে কিনা দেখুন
[[/term]]
- Agent active, log আসছে।
- নিজের brute/exploit/upload alert তৈরি করে।
- FIM ও Sysmon কাজ করে।
- Triage ও ATT&CK mapping করা।

@trouble
Problem | Cause | Fix
Agent "Disconnected" | network/port 1514-1515 | SG/firewall, manager IP
Alert আসে না | log source/decoder নেই | localfile config, log path
False positive বেশি | tuning নেই | rule exclude/tune
Sysmon log নেই | channel config | eventchannel location
Dashboard slow | কম RAM | Wazuh 4 GB+

@summary
Wazuh SIEM ও agent বসিয়ে Linux/Windows log, Sysmon ও FIM ingest করলাম, নিজের red-team আক্রমণ (brute, exploit, privesc, web shell) blue team হিসেবে detect করলাম, SOC triage workflow ও MITRE ATT&CK mapping শিখলাম এবং custom rule বানালাম।

@outcomes
- SIEM-এর কাজ ও SOC workflow বুঝবেন
- Log ship ও detection rule configure করতে পারবেন
- Alert triage ও ATT&CK mapping করতে পারবেন
- FIM ও Sysmon দিয়ে visibility বাড়াতে পারবেন

@practice
1. Lab 14-এর Kerberoast করে Event 4769 anomaly rule বানান।
2. Active response দিয়ে brute-force IP auto-block করুন।
3. একটা false positive tune করে rule exclude লিখুন।

@seo
description: Cyber Security Lab 17 বাংলায়: SIEM log monitoring SOC analyst, Wazuh ELK, detection rule, brute force privesc alert, File Integrity Monitoring, Sysmon, alert triage ও MITRE ATT&CK – blue team hands-on।
keywords: SIEM bangla, wazuh, SOC analyst, log monitoring, detection rule, MITRE ATT&CK, sysmon, file integrity monitoring, blue team
LAB,
];
