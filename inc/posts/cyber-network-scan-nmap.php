<?php
return [
    'title'   => 'Cyber Security Lab 1: Audit your own network with Nmap',
    'cat'     => 'security',
    'date'    => '2026-10-11',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/cyber-network-scan-nmap.svg',
    'summary' => 'Find every device on your office network, list the open ports and services, and spot the risky ones (open databases, Telnet on cameras) before an attacker does.',
    'body'    => <<<'HTML'
<p class="lead">You cannot protect what you do not know about. The first step of every security audit I run is a network scan: which devices exist, which ports are open and which software versions are listening. Nmap is the standard free tool for this job.</p>

<div class="warn"><strong>Legal and ethical rule:</strong> only scan networks you own or have written permission to test. Scanning other people's networks can be illegal and will get your IP blocked. In this lab we scan our own lab network, 192.168.10.0/24.</div>

<h2>Install Nmap</h2>
<p>Nmap comes with Kali Linux. On Ubuntu use <code>sudo apt install nmap</code>; on Windows download the installer from nmap.org (it includes the Zenmap interface).</p>

<h2>Step 1: Discover live hosts</h2>
<p><code>-sn</code> is a ping sweep: it finds devices without scanning ports, which is fast and quiet.</p>
[[term title="Auditor laptop - host discovery"]]
$ sudo nmap -sn 192.168.10.0/24
Starting Nmap 7.94 ( https://nmap.org )
Nmap scan report for 192.168.10.1
Host is up (0.0018s latency).
MAC Address: 00:1A:2B:3C:4D:01 (Cisco Systems)
Nmap scan report for 192.168.10.20
Host is up (0.00041s latency).
MAC Address: 00:15:5D:0A:11:20 (Microsoft)
Nmap scan report for 192.168.10.40
Host is up (0.0032s latency).
MAC Address: 44:19:B6:7A:2C:90 (Hangzhou Hikvision Digital Technology)
Nmap done: 256 IP addresses (9 hosts up) scanned in 2.41 seconds
[[/term]]
<p>Compare the result with your inventory. Every device you cannot explain is a finding.</p>

<h2>Step 2: Ports and service versions on a server</h2>
<p><code>-sS</code> is a SYN scan, <code>-sV</code> detects software versions and <code>-p-</code> checks all 65,535 TCP ports instead of the top 1,000.</p>
[[term title="Auditor laptop - full TCP scan"]]
$ sudo nmap -sS -sV -p- --min-rate 1000 192.168.10.20
Nmap scan report for 192.168.10.20
Host is up (0.00038s latency).
Not shown: 65531 closed tcp ports (reset)
PORT     STATE SERVICE  VERSION
22/tcp   open  ssh      OpenSSH 8.9p1 Ubuntu 3ubuntu0.6
80/tcp   open  http     nginx 1.18.0
443/tcp  open  ssl/http nginx 1.18.0
3306/tcp open  mysql    MySQL 8.0.36
Service detection performed. Nmap done: 1 IP address (1 host up) scanned in 21.07 seconds
[[/term]]
<p><strong>Finding:</strong> MySQL (3306) is reachable from the whole LAN. A database should only accept connections from the application server. Fix it in the MySQL configuration (<code>bind-address = 127.0.0.1</code>) or with the server firewall (see Lab 2).</p>

<h2>Step 3: The usual weak spots: cameras and printers</h2>
[[term title="Auditor laptop - IP camera"]]
$ sudo nmap -sS -sV --top-ports 100 192.168.10.40
PORT    STATE SERVICE VERSION
23/tcp  open  telnet  BusyBox telnetd
80/tcp  open  http    Hikvision IP camera httpd
554/tcp open  rtsp    Hikvision 7513 POE IP camera rtspd
8000/tcp open http-alt
[[/term]]
<p><strong>Finding:</strong> Telnet sends passwords in clear text. Disable it in the camera settings, update the firmware, change the default password and move cameras to their own VLAN that cannot reach the internet or staff PCs.</p>

<h2>Step 4: Check TLS settings</h2>
<p>Nmap scripts (NSE) add checks. This one lists the TLS versions and ciphers a web server accepts:</p>
[[term title="Auditor laptop - TLS check"]]
$ nmap --script ssl-enum-ciphers -p 443 192.168.10.20
PORT    STATE SERVICE
443/tcp open  https
| ssl-enum-ciphers:
|   TLSv1.0:
|     ciphers:
|       TLS_RSA_WITH_AES_128_CBC_SHA (rsa 2048) - A
|   TLSv1.2:
|     ciphers:
|       TLS_ECDHE_RSA_WITH_AES_256_GCM_SHA384 (secp256r1) - A
|_  least strength: A
[[/term]]
<p><strong>Finding:</strong> TLS 1.0 is still enabled. Allow only TLS 1.2 and 1.3 in the nginx configuration.</p>

<h2>Step 5: Save the evidence</h2>
<p><code>-oA</code> writes normal, XML and grepable output, so you can attach the results to your report and compare them next month.</p>
[[term title="Auditor laptop - save results"]]
$ sudo nmap -sS -sV -oA office-scan-2026-10 192.168.10.0/24
$ ls office-scan-2026-10.*
office-scan-2026-10.gnmap  office-scan-2026-10.nmap  office-scan-2026-10.xml
[[/term]]

<h2>Turn findings into actions</h2>
<div class="table-wrap"><table>
  <tr><th>Finding</th><th>Risk</th><th>Fix</th></tr>
  <tr><td>Database port open to LAN</td><td>High</td><td>Bind to localhost or firewall it</td></tr>
  <tr><td>Telnet on camera</td><td>High</td><td>Disable Telnet, new password, camera VLAN</td></tr>
  <tr><td>TLS 1.0 enabled</td><td>Medium</td><td>TLS 1.2 and 1.3 only</td></tr>
  <tr><td>Unknown device</td><td>Unknown</td><td>Identify it or remove it</td></tr>
</table></div>
HTML,
];
