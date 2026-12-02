<?php
return [
    'title'   => 'Windows Server Lab 25: Server Core, Security Hardening ও Monitoring – LAPS, Defender, Firewall ও Audit',
    'cat'     => 'windows',
    'date'    => '2026-12-17',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows-server-lab-25-core-hardening.svg',
    'diagram' => false,
    'summary' => 'Server-কে নিরাপদ করা ও রাখা: Server Core-এর কম attack surface, Windows LAPS দিয়ে rotated local admin password, Windows Defender ও firewall hardening, audit policy ও event forwarding, এবং security baseline – এটিই Windows Server series-এর সমাপ্তি।',
    'lab'     => <<<'LAB'
@overview
এটি Windows Server series-এর শেষ lab — একটা hardening ও monitoring checklist যা সব server-কে নিরাপদ ও observable রাখে।

@scenario
একটা Server Core deploy করে LAPS, Defender, firewall, audit policy ও log forwarding দিয়ে hardening করবেন।

@objectives
- Server Core সুবিধা
- Windows LAPS
- Defender ও firewall
- Audit policy
- Event forwarding ও baseline

@requirements
- একটা Server Core, DC01, একটা log collector
- Domain admin

@topology
Server Core → LAPS (rotated admin), firewall (least ports), audit → log/SIEM।

@step Server Core
#purpose
GUI ছাড়া = কম component = কম patch ও কম attack surface।
#config
[[term title="Server Core - basics"]]
PS C:\> sconfig          # text menu: hostname, domain, network, updates
PS C:\> Get-ComputerInfo -Property WindowsProductName,OsServerLevel
PS C:\> Install-WindowsFeature Web-Server   # role PowerShell/WAC দিয়ে
# manage: WAC, PowerShell remoting, RSAT (Lab 23)
[[/term]]
#explain
Server Core-এ Explorer/browser/অনেক service নেই — কম RAM, কম reboot, কম CVE। Remote-ই (WAC/remoting) manage করা হয়।
#expected
Server Core চলছে, remote-managed।

@step Windows LAPS
#purpose
প্রতিটি server-এ ভিন্ন, rotated local admin password।
#config
[[term title="LAPS"]]
PS C:\> Update-LapsADSchema          # একবার, schema admin
PS C:\> Set-LapsADComputerSelfPermission -Identity "OU=Servers,DC=office,DC=local"
# GPO: Computer > Policies > Admin Templates > System > LAPS:
#   Enable password backup to AD, complexity, 30-day rotation
PS C:\> Get-LapsADPassword -Identity Web01 -AsPlainText   # admin retrieve
[[/term]]
#explain
একই local admin password সব server-এ থাকলে একটা leak = সব compromised (lateral movement)। **LAPS** প্রতিটিতে আলাদা, নিয়মিত-rotated password AD-তে নিরাপদে রাখে; admin দরকারে retrieve করে।
#expected
Rotated, unique local admin।

@step Defender ও firewall
#purpose
Malware protection ও শুধু দরকারি port।
#config
[[term title="defender + firewall"]]
PS C:\> Get-MpComputerStatus | Select AMRunningMode,RealTimeProtectionEnabled
PS C:\> Set-MpPreference -MAPSReporting Advanced -SubmitSamplesConsent SendSafeSamples
# firewall: default deny inbound, শুধু দরকারি খুলুন
PS C:\> Set-NetFirewallProfile -Profile Domain,Private,Public -DefaultInboundAction Block
PS C:\> New-NetFirewallRule -DisplayName "HTTPS" -Direction Inbound -Protocol TCP -LocalPort 443 -Action Allow
[[/term]]
#explain
Defender real-time + cloud protection; firewall default-deny inbound করে শুধু service-এর port খুলুন (least exposure)। ASR rules আরও শক্ত করে।
#expected
Protected, minimal exposure।

@step Audit policy ও forwarding
#purpose
কী ঘটছে তা জানা ও কেন্দ্রীয়ভাবে রাখা।
#config
[[term title="audit + WEF"]]
PS C:\> auditpol /set /subcategory:"Logon" /success:enable /failure:enable
PS C:\> auditpol /set /subcategory:"Sensitive Privilege Use" /success:enable /failure:enable
# Windows Event Forwarding (WEF): collector-এ subscription, source-এ WinRM
PS C:\> wecutil qc        # collector
# GPO: source-কে collector-এ পাঠানোর subscription
[[/term]]
#explain
Audit policy গুরুত্বপূর্ণ ঘটনা (logon, privilege, object access) log করে; **WEF** সব server-এর log এক collector/SIEM-এ আনে — incident detection ও investigation-এর ভিত্তি।
#expected
Audited, কেন্দ্রীয় log।

@verify
[[term title="verify"]]
PS C:\> Get-MpComputerStatus | Select RealTimeProtectionEnabled
PS C:\> Get-NetFirewallProfile | Format-Table Name,DefaultInboundAction
PS C:\> auditpol /get /category:* | findstr /i "Logon"
PS C:\> Get-LapsADPassword -Identity Web01
[[/term]]
**Lab সফল যদি:** Server Core remote-managed, LAPS rotated password দেয়, firewall default-deny, Defender on, audit ও forwarding চলে।

@trouble
Problem | Possible Cause | Solution
LAPS password নেই | schema/permission/GPO | schema update, self-permission, GPO
Firewall সেবা ভাঙল | দরকারি port block | শুধু অপ্রয়োজনীয় block
Audit log নেই | policy/size | auditpol, log size বাড়ান
WEF-এ কিছু আসে না | WinRM/subscription | wecutil, source WinRM, GPO

@summary
Server Core, Windows LAPS, Defender ও firewall hardening, audit policy ও event forwarding দিয়ে server নিরাপদ ও observable করা শিখলাম – এটিই Windows Server series-এর সমাপ্তি।

@outcomes
- Server Core deploy ও manage করতে পারবেন
- LAPS ও hardening প্রয়োগ করবেন
- Audit ও log forwarding সেট করবেন

@practice
- একটা Server Core-এ IIS install ও firewall-এ শুধু 443 খুলুন।
- LAPS password rotate করে retrieve করুন।
- একটা failed-logon audit event collector-এ দেখুন।
- পুরো Windows Server Lab 1–25 revise করে নিজের একটা build+hardening checklist বানান।

@seo
description: Windows Server Lab 25 বাংলায়: Server Core, Windows LAPS, Defender, firewall hardening, audit policy ও event forwarding – Windows Server security ও monitoring।
keywords: server core bangla, windows laps, defender firewall hardening, audit policy, event forwarding, server security
LAB,
];
