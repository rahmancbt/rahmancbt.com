<?php
return [
    'title'   => 'Cyber Security Lab 19: Incident Response ও Digital Forensics – Triage, Memory ও Disk Analysis, MITRE ATT&CK ও Timeline',
    'cat'     => 'security',
    'date'    => '2026-11-21',
    'level'   => 'Advanced',
    'time'    => '80 min lab',
    'image'   => '/images/blog/sec-lab-19-incident-response-forensics.svg',
    'summary' => 'একটা compromise-এর সম্পূর্ণ IR: NIST ধাপ (prepare, detect, contain, eradicate, recover), live triage, memory dump ও Volatility analysis, disk imaging ও Autopsy, log timeline, IoC, MITRE ATT&CK mapping এবং blameless postmortem। নিজের compromised lab VM-এ।',
    'lab'     => <<<'LAB'
@overview
Detection (Lab 17/18)-এর পরে alert সত্যি হলে **incident response**: দ্রুত থামানো, প্রমাণ সংগ্রহ, কী হয়েছে বের করা, ঠিক করা, শেখা। **Digital forensics** মেমরি ও disk থেকে প্রমাণ উদ্ধার করে।

NIST IR lifecycle:
1. **Preparation** – tool, playbook, log আগে থেকে
2. **Detection & Analysis** – alert, scope, severity
3. **Containment** – ছড়ানো বন্ধ (isolate)
4. **Eradication** – malware/backdoor সরানো
5. **Recovery** – পরিষ্কার backup থেকে ফেরা
6. **Lessons learned** – postmortem

@scenario
Lab 11-এ আপনি নিজের একটা lab VM compromise করেছেন (reverse shell, persistence)। এখন **blue team/IR analyst** হিসেবে সেটা তদন্ত করবেন – যেন আসল incident।

@objectives
- IR playbook ও order of volatility
- Live triage (process, network, persistence)
- Memory dump ও Volatility
- Disk image ও Autopsy
- Log timeline ও IoC
- MITRE ATT&CK mapping
- Postmortem report

> warn: শুধু নিজের compromised lab VM-এ। আসল incident-এ chain of custody ও আইনি প্রক্রিয়া আলাদা।

@requirements
- Lab 11-এর compromised VM (snapshot নিন আগে)
- Volatility 3, Autopsy/Sleuth Kit (Kali)
- memory dump tool (avml/LiME, বা VM-এর .vmem)

@topology
Alert → contain → memory (Volatility) + disk (Autopsy) → ATT&CK → report। (উপরের diagram)

@table
Artifact | tool | কী
Memory | Volatility 3 | process, network, injected code
Disk | Autopsy | file, deleted, timeline
Logs | grep, timeline | auth, web, Sysmon
Network | Zeek/PCAP (Lab 18) | C2
IoC | all | IP, hash, domain, file

@step Preparation ও order of volatility
#purpose
প্রমাণ সবচেয়ে অস্থির জিনিস আগে সংগ্রহ।
#config
Order of volatility (আগে → পরে): CPU/register → **RAM (memory)** → network state → running process → disk → logs → backup।
IR kit: Volatility, Autopsy, KAPE/triage script, hash tool, incident notes template, pristine USB।
#explain
Reboot/shutdown করলে RAM হারায় (reverse shell, in-memory malware, decryption key) – তাই **memory আগে dump**, তারপর disk। নিজের নোটে প্রতিটা command ও সময় লিখুন।
#expected
IR notes শুরু, order বোঝা।

@step Detection ও containment
#purpose
Alert যাচাই ও ছড়ানো বন্ধ।
#config
Lab 17/18-এর alert ("id check returned root", reverse shell) থেকে host চিহ্নিত।
[[term title="Containment (isolate, do not power off yet)"]]
# VM-এর network adapter disconnect (snapshot নিয়ে)
# অথবা host firewall: শুধু forensic workstation-এ allow
$ sudo iptables -A OUTPUT -d <c2-ip> -j DROP
[[/term]]
#explain
**Power off করবেন না** memory সংগ্রহের আগে। Network isolate করে C2 ও lateral movement বন্ধ, কিন্তু live memory রাখা। Scope: আর কোন host একই IoC?
#expected
Host isolated, memory এখনো live।

@step Live triage
#purpose
দ্রুত সন্দেহজনক কিছু।
#config
[[term title="Quick live triage (Linux)"]]
$ ps aux --sort=-%cpu | head
$ ss -tnp | grep -i estab            # suspicious outbound (port 4444?)
$ ls -la /tmp /dev/shm               # dropped files
$ crontab -l ; cat /etc/crontab      # persistence
$ last ; grep -i "accepted\|failed" /var/log/auth.log | tail
[[/term]]
#explain
Reverse shell (Lab 11) `/dev/tcp/.../4444`, dropped payload, cron/service persistence – live triage-এ এগুলো দ্রুত দেখা যায়। প্রতিটা finding note করুন।
#expected
সন্দেহজনক process/connection/persistence তালিকা।

@step Memory forensics (Volatility)
#purpose
RAM থেকে লুকানো প্রমাণ।
#config
[[term title="Capture and analyse memory"]]
$ sudo avml memory.raw                 # বা VM-এর .vmem ব্যবহার
$ vol -f memory.raw linux.pslist       # বা windows.pslist
$ vol -f memory.raw linux.pstree
$ vol -f memory.raw linux.bash         # bash history from memory
$ vol -f memory.raw windows.netscan | grep ESTABLISHED
[[/term]]
<figure class="lab-fig"><img src="/images/blog/sec/sec-volatility.svg" alt="Volatility memory analysis showing a PowerShell process with an established C2 connection on port 4444" loading="lazy"><figcaption>Volatility: PowerShell process-এর C2 connection ও base64 download cradle – disk-এ যা নেই।</figcaption></figure>
#explain
Memory দেখায় যা disk-এ নেই: চলমান malicious process, network connection, injected code, command line (encoded PowerShell), এমনকি crack করার key। Volatility plugin: pslist, netscan, malfind, cmdline, bash।
#expected
Malicious process ও C2 connection।

@step Disk forensics (Autopsy)
#purpose
File, deleted data, timeline।
#config
[[term title="Disk image and Autopsy"]]
$ sudo dd if=/dev/sdb of=disk.img bs=4M status=progress    # বা VM .vmdk
$ md5sum disk.img > disk.img.md5                            # integrity
# Autopsy GUI → New case → add disk.img → ingest modules
[[/term]]
Autopsy-তে: web server access log (shell.php?cmd=), uploaded web shell, modified binaries, deleted file recovery, file timeline।
#explain
Hash (md5/sha256) দিয়ে image-এর integrity প্রমাণ (আসল incident-এ chain of custody)। Autopsy timeline file-এর তৈরি/পরিবর্তন/access সময় দেখায় – আক্রমণের ক্রম বোঝায়।
#expected
Web shell, timeline, IoC।

@step Timeline, ATT&CK ও IoC
#purpose
সব প্রমাণ এক ছবিতে।
#config
Timeline (সময় অনুযায়ী):
<pre class="code"><code>10:12  nmap scan from 192.168.56.10          (T1046 Network scanning)
10:31  POST shell.php uploaded               (T1505.003 Web Shell)
10:33  reverse shell to .10:4444             (T1059 Command & Scripting)
10:40  LinPEAS run, SUID find                (T1068 / TA0004 Privesc)
10:44  /tmp/rootbash created (SUID)          (T1548 Abuse Elevation)
10:50  /etc/shadow accessed                  (T1003 Credential Dumping)</code></pre>
IoC: C2 IP 192.168.56.10:4444, file shell.php (hash), /tmp/rootbash, user-agent।
#explain
MITRE ATT&CK দিয়ে প্রতিটা ধাপ map করলে আক্রমণের গল্প ও coverage স্পষ্ট। IoC অন্য host খুঁজতে (threat hunting) ও block করতে ব্যবহার হয়।
#expected
সম্পূর্ণ timeline ও IoC তালিকা।

@step Eradication, recovery ও postmortem
#purpose
পরিষ্কার করা ও শেখা।
#config
- **Eradication**: web shell ও SUID backdoor সরানো, compromised credential reset, patch (upload/injection fix – Lab 8/9)।
- **Recovery**: পরিষ্কার backup/snapshot থেকে পুনর্নির্মাণ (compromised host-কে বিশ্বাস নয়; rebuild)।
- **Postmortem** (blameless): কী হয়েছিল, কীভাবে ঢুকল, কী কাজ করল/করেনি, কী উন্নত করব (detection, patching, least privilege)।
#explain
Compromised host "পরিষ্কার" করে বিশ্বাস করা যায় না (লুকানো persistence থাকতে পারে) – rebuild করুন। Postmortem দোষ খোঁজার জন্য নয়, উন্নতির জন্য।
#expected
Eradication/recovery পরিকল্পনা ও postmortem।

@verify
- Memory ও disk থেকে প্রমাণ উদ্ধার।
- Timeline ও IoC তৈরি।
- ATT&CK mapping করা।
- Postmortem লেখা।

@trouble
Problem | Cause | Fix
Memory dump fail | tool/permission | avml/LiME, VM .vmem
Volatility "no symbols" | profile/version | Vol3 auto, সঠিক OS
Autopsy slow | বড় image | targeted triage (KAPE)
powered off, RAM হারানো | তাড়াহুড়া | পরের বার memory আগে
অসম্পূর্ণ timeline | log missing | Lab 17-এর central log

@summary
NIST IR ধাপে একটা compromise তদন্ত করলাম: containment, live triage, Volatility দিয়ে memory forensics, Autopsy দিয়ে disk, log timeline ও IoC, MITRE ATT&CK mapping এবং blameless postmortem – detection থেকে পুনরুদ্ধার পর্যন্ত সম্পূর্ণ IR, নিজের lab-এ।

@outcomes
- IR lifecycle ও order of volatility বুঝবেন
- Memory ও disk forensics করতে পারবেন
- Timeline ও IoC বানাতে পারবেন
- ATT&CK mapping ও postmortem লিখতে পারবেন

@practice
1. Lab 12-এর Windows privesc-এর memory dump Volatility (windows plugins)-এ বিশ্লেষণ করুন।
2. IoC দিয়ে lab-এর অন্য host hunt করুন।
3. একটা ১-পাতার executive incident summary লিখুন।

@seo
description: Cyber Security Lab 19 বাংলায়: incident response NIST lifecycle, containment, memory forensics Volatility, disk Autopsy, timeline, IoC, MITRE ATT&CK ও postmortem – digital forensics নিজের lab-এ।
keywords: incident response bangla, digital forensics, volatility, autopsy, memory analysis, MITRE ATT&CK, IoC, forensic timeline
LAB,
];
