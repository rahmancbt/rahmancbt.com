<?php
return [
    'title'   => 'Cyber Security Lab 6: Reconnaissance ও OSINT – Whois, DNS, Subdomain, theHarvester, Google Dork ও Shodan',
    'cat'     => 'security',
    'date'    => '2026-10-26',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/sec-lab-06-reconnaissance-osint.svg',
    'summary' => 'Pentest-এর প্রথম ধাপ (CEH): passive ও active recon – whois, dig/dnsrecon, subdomain enumeration (amass, crt.sh), theHarvester দিয়ে email/host, Google dork, Shodan, এবং সব কিছু একটা target profile-এ গুছিয়ে রাখা। শুধু অনুমতিপ্রাপ্ত/নিজের domain-এ।',
    'lab'     => <<<'LAB'
@overview
আক্রমণের আগে হামলাকারী **তথ্য জোগাড়** করে। Defender হিসেবেও জানা দরকার আপনার organisation সম্পর্কে বাইরে থেকে কী জানা যায়। দুই ধরন:

ধরন | কী | উদাহরণ
Passive (OSINT) | target-কে না ছুঁয়ে public source | whois, crt.sh, Google, Shodan, LinkedIn
Active | সরাসরি target-এর সাথে যোগাযোগ | DNS zone transfer, port scan (Lab 7)

> warn: Passive recon-ও শুধু অনুমতিপ্রাপ্ত scope বা নিজের domain-এ করুন। এই lab-এ নিজের domain (বা `scanme.nmap.org`-এর মতো অনুমোদিত test host) ব্যবহার করুন; এখানে `target.example` একটা placeholder।

@scenario
আপনি GreenLeaf-এর নিজস্ব domain-এর (authorised) external footprint map করছেন: কোন subdomain, কোন server, কোন email public, কোন service খোলা – attacker যা দেখবে।

@objectives
- Whois ও registration তথ্য
- DNS record (A, MX, NS, TXT, zone transfer চেষ্টা)
- Subdomain enumeration (passive ও active)
- theHarvester দিয়ে email/host/IP
- Google dork
- Shodan দিয়ে exposed service
- Target profile গোছানো

@requirements
- Lab 5-এর Kali (tool update-এর জন্য সাময়িক internet)
- নিজের/অনুমোদিত domain
- Shodan free account (ঐচ্ছিক)

@topology
Whois/DNS + subdomain + theHarvester + Shodan → target profile। (উপরের diagram)

@table
Source | Tool | কী পাই
Registration | whois | owner, registrar, dates
DNS | dig, dnsrecon | A, MX, NS, TXT, servers
Subdomains | amass, subfinder, crt.sh | dev, mail, vpn…
Emails/hosts | theHarvester | user@, hostnames
Exposed services | Shodan, Google dork | open ports, login pages

@step Whois ও registration
#purpose
Domain-এর মালিকানা, registrar, মেয়াদ, name server।
#config
[[term title="Whois"]]
$ whois target.example
Registrar: ...
Name Server: ns1.somehost.com
Creation Date: ...
$ whois 203.0.113.10          # IP → ISP/ASN, netblock
[[/term]]
#explain
IP-র whois দিয়ে ISP/cloud provider ও netblock জানা যায় (কোন range target-এর)। GDPR-এর পরে অনেক personal তথ্য লুকানো থাকে।
#expected
Registrar, name server, IP owner।

@step DNS enumeration
#purpose
কোন subdomain, mail server, text record (SPF/DKIM থেকেও তথ্য)।
#config
[[term title="DNS records"]]
$ dig target.example A +short
$ dig target.example MX +short
$ dig target.example TXT +short       # SPF, verification
$ dig NS target.example +short
$ dnsrecon -d target.example           # broad enumeration
$ dig axfr target.example @ns1.somehost.com    # zone transfer (usually refused)
[[/term]]
#explain
**Zone transfer (AXFR)** ঠিকভাবে configure করা server refuse করে; খোলা থাকলে পুরো DNS ফাঁস হয় (একটা misconfiguration finding)। TXT record-এ কখনো internal তথ্য (verification, tool নাম) থাকে।
#expected
A/MX/NS/TXT record; AXFR refused (নিরাপদ) বা dump (finding)।

@step Subdomain enumeration
#purpose
dev, staging, vpn, old – প্রায়ই দুর্বল subdomain-ই প্রবেশপথ।
#config
[[term title="Passive and active subdomains"]]
$ curl -s "https://crt.sh/?q=%25.target.example&output=json" | jq -r '.[].name_value' | sort -u
$ subfinder -d target.example -silent
$ amass enum -passive -d target.example
$ amass enum -active -d target.example -brute        # DNS brute (louder)
[[/term]]
#explain
- **crt.sh** certificate transparency log থেকে subdomain দেয় (কোনো scan ছাড়াই, pure passive)।
- Passive (subfinder, amass -passive) target-কে ছোঁয় না; active brute DNS query পাঠায় (scope-এ থাকতে হবে)।
#expected
Subdomain তালিকা (dev.target.example ইত্যাদি)।

@step theHarvester
#purpose
Email, host, IP এক tool-এ (recon automation)।
#config
[[term title="theHarvester"]]
$ theHarvester -d target.example -b bing,duckduckgo,crtsh -l 500
...
[*] Emails found: info@target.example, admin@target.example
[*] Hosts found: mail.target.example (203.0.113.11)
[[/term]]
#explain
Email naming pattern (first.last@) জানা থাকলে phishing (Lab 16) ও password spray (Lab 10)-এ কাজে লাগে। Public email list থেকে valid user guess করা যায়।
#expected
Email ও host তালিকা।

@step Google dork ও Shodan
#purpose
Search engine ও IoT search দিয়ে exposed জিনিস।
#config
Google dork (browser-এ):
<pre class="code"><code>site:target.example -www              # subdomain, pages
site:target.example filetype:pdf      # leaked documents
site:target.example intitle:"index of"   # open directory
site:target.example inurl:admin OR inurl:login</code></pre>
[[term title="Shodan"]]
$ shodan host 203.0.113.10
$ shodan search hostname:target.example port:22,443
[[/term]]
#explain
- Google dork index করা sensitive page/file খুঁজে বের করে (login page, backup, config)।
- **Shodan** internet-এ খোলা service scan করে রাখে; exposed RDP, database, camera ইত্যাদি দেখায় – scan না করেই।
#expected
Exposed page/service-এর তালিকা।

@step Target profile গোছানো
#purpose
সব তথ্য এক জায়গায়, পরের ধাপের (scan, exploit) জন্য।
#config
`recon-target.md`:
<pre class="code"><code># Target: target.example (authorised scope)
## Domains/subdomains:  www, mail, dev, vpn
## IP ranges:  203.0.113.0/24 (ISP X)
## Emails:  info@, admin@ (pattern first@)
## Exposed:  dev.target.example (login page), port 22 on 203.0.113.11
## Interesting:  "index of" at dev, PDF with internal names
## Next: active scan of in-scope IPs (Lab 7)</code></pre>
#explain
Attack surface = যত বেশি exposed subdomain/service, তত বড় ঝুঁকি। Defender হিসেবে এই তালিকা দিয়ে অপ্রয়োজনীয় জিনিস বন্ধ করুন।
#expected
পরিষ্কার target profile।

@verify
- Whois, DNS, subdomain, email ও exposed service সংগ্রহ।
- AXFR refused (বা finding হিসেবে নথিভুক্ত)।
- সব scope-এর মধ্যে এবং নথিভুক্ত।

@trouble
Problem | Cause | Fix
crt.sh খালি | নতুন domain/কম cert | subfinder, amass যোগ
theHarvester rate limit | বেশি query | কম source, API key
Shodan কিছু নেই | কম data বা internal IP | শুধু public IP
Zone transfer timeout | refused (ভালো) | অন্য NS চেষ্টা
scope নিয়ে সংশয় | অনুমতি অস্পষ্ট | করবেন না, লিখিত scope নিন

@summary
Passive ও active recon-এ whois, DNS, subdomain (crt.sh, amass), theHarvester, Google dork ও Shodan দিয়ে target-এর external footprint map করে একটা profile বানালাম – CEH methodology-র প্রথম ধাপ, শুধু অনুমোদিত scope-এ।

@outcomes
- Passive ও active recon-এর পার্থক্য বুঝবেন
- DNS ও subdomain enumeration করতে পারবেন
- OSINT tool ব্যবহার করতে পারবেন
- Attack surface map ও কমাতে পারবেন

@practice
1. নিজের domain-এর জন্য recon চালিয়ে কোন তথ্য public তা দেখুন ও কমান।
2. theHarvester-এর ফল থেকে একটা username list বানান (Lab 10-এর জন্য)।
3. Shodan-এ নিজের বাসার IP দেখুন কী exposed (router admin?)।

@seo
description: Cyber Security Lab 6 বাংলায়: reconnaissance OSINT, whois, DNS enumeration, subdomain crt.sh amass, theHarvester, Google dork, Shodan ও target profiling – CEH ethical hacking step-by-step।
keywords: reconnaissance bangla, OSINT, subdomain enumeration, theHarvester, google dork, shodan, DNS enumeration, CEH recon
LAB,
];
