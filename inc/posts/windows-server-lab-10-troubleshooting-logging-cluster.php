<?php
return [
    'title'   => 'Windows Server Lab 10: Network Troubleshooting, Event Viewer, SIEM ও Failover Clustering',
    'cat'     => 'windows',
    'date'    => '2026-11-29',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/27-failover-cluster-roles.svg',
    'diagram' => false,
    'summary' => 'Network সমস্যা ধাপে ধাপে খোঁজার পদ্ধতি, প্রতিটা admin-এর জানা দরকার এমন security event, SIEM-এ log পাঠানো, এবং দুই node-এর failover cluster যাতে maintenance-এর সময়ও file server চলে।',
    'lab'     => <<<'LAB'
@overview
User বললেন "server কাজ করছে না"। দক্ষ admin প্রতিবার একই ক্রমে check করে, অনুমান না করে log পড়ে, আর server এমনভাবে design করে যাতে একটা নষ্ট হলেও office চলে। এই lab-এ তিনটাই: **troubleshooting পদ্ধতি**, **Event Viewer ও SIEM**, আর **Failover Clustering**।

@scenario
একটা company-তে প্রায়ই সমস্যা: কেউ file server-এ যেতে পারে না, কারো account বারবার lock হয়, log-এ হাজার হাজার failed login। আবার file server-এ Windows update দিলে সবাই ১ ঘণ্টা কাজ করতে পারে না। IT manager চান দ্রুত কারণ খোঁজার পদ্ধতি, কেন্দ্রীয় log আর এমন file server যা update-এর সময়ও চলে।

@objectives
- Layer অনুযায়ী network troubleshooting করা
- Domain-সংক্রান্ত সমস্যা (DC, secure channel, time) check করা
- গুরুত্বপূর্ণ security event ID চেনা ও PowerShell দিয়ে খোঁজা
- Windows Event Forwarding বা Wazuh দিয়ে SIEM-এ log পাঠানো
- দুই node-এর failover cluster ও clustered file server বানানো
- Maintenance-এর জন্য role move ও node drain করা

@requirements
- Lab 1–9-এর domain ও server
- LOG01 (collector) বা Wazuh manager
- NODE1, NODE2 (Windows Server) ও shared storage (iSCSI target বা SAN)
- File share witness-এর জন্য একটা share

@topology
Client → switch → DC01, FS-Cluster (NODE1 + NODE2 + shared disk)। সব server-এর log → LOG01/Wazuh।

@table
Item | Value | Purpose
Nodes | NODE1 192.168.10.51, NODE2 192.168.10.52 | Cluster node
Cluster | FS-CLUSTER, 192.168.10.60 | Cluster management
File server role | FS-Files, 192.168.10.61 | User-রা এটায় connect করে
Witness | \\DC01\Witness$ | Quorum
SIEM | LOG01 বা Wazuh 192.168.10.60 | Central log

@step Network troubleshooting: নিচ থেকে উপরে
#purpose
প্রতিটা command একটা প্রশ্নের উত্তর দেয়; নিচের layer ঠিক না হলে উপরে দেখার মানে নেই।
#config
[[term title="PC-ACC01 - the troubleshooting order"]]
C:\> ipconfig /all
   IPv4 Address. . . . . . . . . . . : 192.168.10.104(Preferred)
   Default Gateway . . . . . . . . . : 192.168.10.1
   DNS Servers . . . . . . . . . . . : 192.168.10.10
C:\> ping 192.168.10.1
Reply from 192.168.10.1: bytes=32 time<1ms TTL=255
PS C:\> Resolve-DnsName fs01.office.local
Name                Type   TTL   Section    IPAddress
fs01.office.local   A      1200  Answer     192.168.10.30
PS C:\> Test-NetConnection fs01.office.local -Port 445
RemoteAddress    : 192.168.10.30
RemotePort       : 445
TcpTestSucceeded : True
[[/term]]
#explain
If this fails | The problem is
169.254.x.x IP | DHCP পায়নি: cable, switch port, VLAN বা DHCP server
Gateway ping fail | Local network: cable, switch, VLAN, IP setting
Resolve-DnsName fail | DNS: PC-র DNS ভুল বা record নেই
Port test fail | Firewall বা server-এ service বন্ধ
#expected
প্রথম যে test fail করে, সমস্যা সেখানেই।

@step Domain সমস্যা check করা
#purpose
Domain login সমস্যার তিনটা সাধারণ কারণ: DC খুঁজে না পাওয়া, PC-র secure channel ভাঙা, আর সময়ের পার্থক্য।
#config
[[term title="PC-ACC01 - domain checks"]]
C:\> nltest /dsgetdc:office.local
           DC: \\DC01.office.local
      Address: \\192.168.10.10
PS C:\> Test-ComputerSecureChannel
True
C:\> w32tm /query /status
Source: DC01.office.local
Last Successful Sync Time: 12/1/2026 9:58:12 AM
[[/term]]
#explain
- `nltest /dsgetdc` → PC কোন DC খুঁজে পাচ্ছে।
- Secure channel False হলে ("trust relationship failed"): `Test-ComputerSecureChannel -Repair -Credential OFFICE\admin`।
- PC-র ঘড়ি ৫ মিনিটের বেশি আলাদা হলে Kerberos login fail করে।
#expected
DC পাওয়া যায়, True, এবং সময় DC থেকে sync।

@step Event Viewer: গুরুত্বপূর্ণ event খোঁজা
#purpose
Log পড়লে অনুমান ছাড়াই বোঝা যায় কী ঘটেছে: কে lock হলো, কে password guess করছে।
#config
<figure class="lab-fig"><img src="/images/blog/windows/26-event-viewer-security.svg" alt="Event Viewer Security log with 4625 events" loading="lazy"><figcaption><strong>Event Viewer → Windows Logs → Security → Filter Current Log...</strong></figcaption></figure>
[[term title="DC01 - lockouts and failed logons"]]
PS C:\> Get-WinEvent -FilterHashtable @{LogName='Security'; Id=4740} -MaxEvents 5 | ForEach-Object { [pscustomobject]@{Time=$_.TimeCreated; User=$_.Properties[0].Value; Computer=$_.Properties[1].Value} }
Time                 User   Computer
12/1/2026 9:14:05 AM nusrat LT-HR02
PS C:\> Get-WinEvent -FilterHashtable @{LogName='Security'; Id=4625; StartTime=(Get-Date).AddHours(-24)} | ForEach-Object { $_.Properties[19].Value } | Group-Object | Sort-Object Count -Descending | Select-Object -First 3 Count, Name
Count Name
  212 185.220.101.4
   14 192.168.10.118
[[/term]]
#explain
Event ID | Meaning
4624 / 4625 | সফল / ব্যর্থ logon
4740 | Account locked out (DC-তে)
4720 / 4726 | User তৈরি / মুছে ফেলা
4728 / 4732 | Security group-এ member যোগ
1102 | Security log মুছে ফেলা হয়েছে (সবসময় তদন্ত করুন)

একটা public IP থেকে ২১২টা failed login মানে কিছু internet-এ খোলা (প্রায়ই RDP)। Port বন্ধ করুন, RD Gateway ব্যবহার করুন।
#expected
Lock হওয়ার উৎস (LT-HR02) ও attacker IP পাওয়া গেছে।

@step SIEM-এ log পাঠানো
#purpose
প্রতিটা server-এর log ভরে গেলে পুরনো মুছে যায়, আর attacker log মুছে দিতে পারে। SIEM কেন্দ্রীয়ভাবে log রাখে ও alert দেয়।
#config
**Option A: Windows Event Forwarding (built-in)**
[[term title="Collector LOG01 and every source server"]]
C:\> wecutil qc /q
C:\> winrm quickconfig -quiet
WinRM service is already running on this machine.
[[/term]]
তারপর LOG01-এ: Event Viewer → **Subscriptions → Create Subscription** → Source computer initiated → domain computers group → উপরের event ID-গুলো।

**Option B: Wazuh agent (open-source SIEM)**
[[term title="DC01 - install the Wazuh agent"]]
C:\> msiexec /i wazuh-agent.msi /q WAZUH_MANAGER="192.168.10.60" WAZUH_AGENT_GROUP="windows-servers"
C:\> NET START WazuhSvc
The Wazuh service was started successfully.
[[/term]]
#explain
- `wecutil qc` → collector-এ Event Collector service চালু; `winrm quickconfig` → source-এ WinRM।
- Wazuh-এ brute force, নতুন admin, log clear-এর জন্য তৈরি rule থাকে।
#expected
LOG01-এর Forwarded Events বা Wazuh dashboard-এ DC01-এর event।

@step Failover cluster তৈরি করা
#purpose
দুই node-এ shared disk; file server role এক node-এ চলে। Node নষ্ট হলে বা update দিলে role কয়েক সেকেন্ডে অন্য node-এ চলে যায়।
#config
[[term title="NODE1 - build the cluster"]]
PS C:\> Invoke-Command -ComputerName NODE1,NODE2 -ScriptBlock { Install-WindowsFeature Failover-Clustering, FS-FileServer -IncludeManagementTools }
PS C:\> Test-Cluster -Node NODE1,NODE2
Test Result:
HadUnselectedTests, ClusterConditionallyApproved
PS C:\> New-Cluster -Name FS-CLUSTER -Node NODE1,NODE2 -StaticAddress 192.168.10.60
PS C:\> Set-ClusterQuorum -FileShareWitness \\DC01\Witness$
PS C:\> Add-ClusterFileServerRole -Name FS-Files -Storage "Cluster Disk 1" -StaticAddress 192.168.10.61
[[/term]]
#explain
- `Test-Cluster` → validation report; warning থাকলে ঠিক করুন, নাহলে Microsoft support করে না।
- **Quorum witness** → দুই node-এর cluster-এ তৃতীয় "vote", যাতে একটা node বন্ধ হলেও cluster চলে।
- User-রা `\\FS-Files\...` ব্যবহার করবে, node-এর নাম নয়।
#expected
Failover Cluster Manager-এ FS-Files role Running।

@step Maintenance-এর জন্য role move ও node drain
#purpose
Update-এর আগে role অন্য node-এ সরিয়ে node pause করলে user কিছু টের পায় না।
#config
<figure class="lab-fig"><img src="/images/blog/windows/27-failover-cluster-roles.svg" alt="Failover Cluster Manager: Roles, Move" loading="lazy"><figcaption><strong>Failover Cluster Manager → Roles</strong> → FS-Files → <strong>Move → Select Node</strong></figcaption></figure>
[[term title="NODE1 - move, drain and resume"]]
PS C:\> Move-ClusterGroup -Name FS-Files -Node NODE2
Name     OwnerNode State
FS-Files NODE2     Online
PS C:\> Suspend-ClusterNode -Name NODE1 -Drain
PS C:\> Get-ClusterNode | Format-Table Name, State
Name  State
NODE1 Paused
NODE2 Up
PS C:\> Resume-ClusterNode -Name NODE1 -Failback Immediate
[[/term]]
#explain
`-Drain` → node-এর সব role সরিয়ে pause; এরপর update ও restart। `Resume -Failback` → role আবার ফিরিয়ে আনা।
#expected
FS-Files NODE2-তে Online; user-দের share চলতে থাকে।

@verify
- Troubleshooting order দিয়ে একটা ইচ্ছাকৃত সমস্যা (PC-র DNS ভুল) খুঁজে বের করুন।
- একটা test user-কে ৫ বার ভুল password দিয়ে lock করুন এবং 4740 event খুঁজুন।
- SIEM-এ সেই event দেখা যায় কিনা দেখুন।
- একটা PC থেকে `\\FS-Files\Accounts`-এ file খোলা রেখে NODE1 হঠাৎ বন্ধ করুন; কয়েক সেকেন্ডে NODE2 role নেবে।

**Lab সফল যদি:** সমস্যার কারণ ক্রমানুসারে বের হয়, event SIEM-এ যায়, এবং node বন্ধ হলেও file share চলে।

@trouble
Problem | Possible Cause | Solution
"Trust relationship failed" | PC-র secure channel ভাঙা | `Test-ComputerSecureChannel -Repair`
Random Kerberos error | সময়ের পার্থক্য | `w32tm /resync`; DC-র time source check
Forwarded Events খালি | WinRM বা subscription permission | Source-এ WinRM; Event Log Readers group-এ collector
Cluster validation fail | Storage দুই node-এ দেখা যায় না | iSCSI দুই node-এ connect; disk online করুন
Role move fail | Disk বা IP resource fail | Cluster Events দেখুন; resource dependency check

@summary
আমরা নিচ থেকে উপরে network troubleshooting আর domain check শিখেছি, Event Viewer ও PowerShell দিয়ে lockout ও brute-force খুঁজেছি, Event Forwarding বা Wazuh দিয়ে log কেন্দ্রীয় করেছি, এবং দুই node-এর failover cluster বানিয়ে maintenance-এর সময় role move ও drain করেছি।

@outcomes
- ধাপে ধাপে network ও domain সমস্যা সমাধান করতে পারবেন
- গুরুত্বপূর্ণ Windows security event চিনতে ও খুঁজতে পারবেন
- SIEM-এ log পাঠানো configure করতে পারবেন
- Failover cluster তৈরি ও maintenance করতে পারবেন

@practice
- একটা custom view বানান যেখানে 4625, 4740, 1102 একসাথে দেখা যায়।
- Wazuh-এ একটা alert তৈরি করুন: Domain Admins-এ নতুন member যোগ হলে।
- Cluster-এ Cluster-Aware Updating (CAU) চালু করুন।

@seo
description: Windows Server network troubleshooting, Event Viewer security event, SIEM (Event Forwarding, Wazuh) ও Failover Clustering বাংলায় step-by-step। Advanced lab।
keywords: Windows troubleshooting, Event Viewer event ID 4625 4740, Windows Event Forwarding, Wazuh, Failover Cluster, Windows Server বাংলা
LAB,
];
