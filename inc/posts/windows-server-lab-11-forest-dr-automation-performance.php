<?php
return [
    'title'   => 'Windows Server Lab 11: Multi-Domain ও Forest Trust, AD Disaster Recovery, PowerShell Automation ও Performance Monitoring',
    'cat'     => 'windows',
    'date'    => '2026-11-30',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/28-new-forest-trust.svg',
    'diagram' => false,
    'summary' => 'দ্বিতীয় শহরের জন্য child domain, partner company-র সাথে forest trust, AD Recycle Bin দিয়ে মুছে যাওয়া user ফেরত, scheduled PowerShell দিয়ে দৈনিক কাজ automation, এবং user অভিযোগের আগেই server performance মাপা।',
    'lab'     => <<<'LAB'
@overview
Company বড় হলে branch খোলে, অন্য company-র সাথে কাজ করে, আর server এত বেশি হয় যে একজন হাতে সব check করতে পারে না। এই lab senior Windows admin-এর চারটা দক্ষতা শেখায়: **multi-domain ও trust**, **AD disaster recovery**, **PowerShell automation**, আর **performance monitoring**।

@scenario
office.local company Chattogram-এ নতুন branch খুলেছে, যেখানে নিজস্ব IT admin থাকবে। একটা partner company (partner.local)-র staff-কে কিছু shared folder-এ access দিতে হবে। গত মাসে কেউ ভুল করে একজন manager-এর account মুছে দিয়েছিল, এবং ফেরত আনতে সারাদিন লেগেছে। IT manager প্রতিদিন সকালে নিষ্ক্রিয় ও locked account-এর report চান, এবং "server slow" অভিযোগের সত্যতা প্রমাণ করতে চান।

@objectives
- Child domain (ctg.office.local) তৈরি ও replication check করা
- Conditional forwarder ও forest trust তৈরি করা
- AD Recycle Bin চালু করে deleted user restore করা
- System state backup ও FSMO seize-এর ধারণা
- PowerShell script লিখে Task Scheduler-এ চালানো
- Performance counter দিয়ে baseline তৈরি করা

@requirements
- Lab 1-এর DC01 (office.local)
- নতুন server CTG-DC01 (DNS DC01-এর দিকে)
- Partner forest partner.local-এর DC (10.20.0.10), network connectivity
- Backup disk (E:)

@topology
office.local forest: DC01 (root) ও CTG-DC01 (child ctg.office.local)। partner.local আলাদা forest, forest trust দিয়ে যুক্ত।

@table
Item | Value | Purpose
Root domain | office.local (DC01) | Head office
Child domain | ctg.office.local (CTG-DC01) | Chattogram branch
Partner forest | partner.local (pdc01, 10.20.0.10) | Forest trust
Report script | C:\Scripts\AD-Report.ps1 | প্রতিদিন সকাল ৭টা
Baseline | logman "ServerBaseline" | ১ মিনিট অন্তর counter

@step Chattogram-এর জন্য child domain তৈরি করা
#purpose
Child domain একই forest, schema ও Global Catalog শেয়ার করে, কিন্তু নিজস্ব admin ও password policy রাখতে পারে।
#config
[[term title="CTG-DC01 - new child domain"]]
PS C:\> Install-WindowsFeature AD-Domain-Services -IncludeManagementTools
PS C:\> Install-ADDSDomain -NewDomainName "ctg" -ParentDomainName "office.local" -DomainType ChildDomain -InstallDns -Credential (Get-Credential OFFICE\Administrator) -SafeModeAdministratorPassword (Read-Host -AsSecureString "DSRM password")
[[/term]]
#explain
- `-NewDomainName "ctg"` + parent → পূর্ণ নাম ctg.office.local।
- Parent domain-এর Enterprise Admin credential লাগে।
#expected
Restart-এর পরে CTG-DC01 child domain-এর DC।

@step Forest ও replication check করা
#purpose
নতুন domain ঠিকমতো যুক্ত হয়েছে এবং DC-গুলো একে অপরের সাথে data sync করছে কিনা নিশ্চিত হওয়া।
#config
[[term title="DC01 - check the forest"]]
PS C:\> Get-ADForest | Select-Object Name, Domains, ForestMode
Name         Domains                              ForestMode
office.local {ctg.office.local, office.local}     Windows2016Forest
C:\> netdom query fsmo
Schema master               DC01.office.local
Domain naming master        DC01.office.local
PDC                         DC01.office.local
RID pool manager            DC01.office.local
Infrastructure master       DC01.office.local
C:\> repadmin /replsummary
Source DSA          largest delta    fails/total %%   error
 CTG-DC01                  04m:12s    0 /   5    0
 DC01                      03m:58s    0 /   5    0
[[/term]]
#explain
- **FSMO** → পাঁচটা বিশেষ role; কোন DC কোনটা ধরে আছে জানা জরুরি।
- `repadmin /replsummary` → fails 0 মানে replication ঠিক।
#expected
দুই domain forest-এ এবং কোনো replication error নেই।

@step Partner company-র সাথে forest trust
#purpose
Trust থাকলে partner.local-এর user-কে আলাদা account ছাড়াই office.local-এর share-এ অনুমতি দেওয়া যায়। প্রথমে দুই পাশ একে অপরের DNS নাম চিনতে হবে।
#config
[[term title="DC01 - conditional forwarder"]]
PS C:\> Add-DnsServerConditionalForwarderZone -Name "partner.local" -MasterServers 10.20.0.10 -ReplicationScope Forest
PS C:\> Resolve-DnsName -Type SRV _ldap._tcp.dc._msdcs.partner.local | Select-Object NameTarget
NameTarget
pdc01.partner.local
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/28-new-forest-trust.svg" alt="New Trust Wizard: Forest trust" loading="lazy"><figcaption><strong>Active Directory Domains and Trusts</strong> → office.local-এ right-click → <strong>Properties → Trusts → New Trust...</strong> → <strong>Forest trust</strong>, two-way।</figcaption></figure>
#explain
- Conditional forwarder → partner.local-এর প্রশ্ন সরাসরি partner-এর DNS-এ যায় (partner-ও office.local-এর জন্য একই কাজ করবে)।
- Forest trust → transitive; দুই forest-এর সব domain একে অপরকে বিশ্বাস করে। কড়া নিয়ন্ত্রণের জন্য **Selective authentication** ব্যবহার করুন।
#expected
Trust তৈরি হবে।

@step AD Recycle Bin দিয়ে মুছে যাওয়া user ফেরত আনা
#purpose
Recycle Bin চালু থাকলে মুছে যাওয়া user group membership ও password সহ মিনিটে ফেরত আসে। একবার চালু করলে আর বন্ধ করা যায় না, কোনো খরচও নেই।
#config
[[term title="DC01 - enable and use the AD Recycle Bin"]]
PS C:\> Enable-ADOptionalFeature 'Recycle Bin Feature' -Scope ForestOrConfigurationSet -Target office.local -Confirm:$false
PS C:\> Get-ADObject -Filter 'samAccountName -eq "karim"' -IncludeDeletedObjects | Format-Table Name, Deleted
Name                                              Deleted
Karim Hasan DEL:5e1b3c4a-8f7d-4c2b-9a61-0f2e7d1c9b33   True
PS C:\> Get-ADObject -Filter 'samAccountName -eq "karim"' -IncludeDeletedObjects | Restore-ADObject
PS C:\> Get-ADUser karim | Select-Object Name, Enabled, DistinguishedName
Name        Enabled DistinguishedName
Karim Hasan    True CN=Karim Hasan,OU=Accounts,OU=Dhaka Office,DC=office,DC=local
[[/term]]
#explain
`-IncludeDeletedObjects` → মুছে যাওয়া object-ও খোঁজে; `Restore-ADObject` → আগের OU-তে ফেরত।
#expected
User আগের OU-তে, enabled, group সহ।

@step System state backup ও DC নষ্ট হলে করণীয়
#purpose
পুরো domain হারালে system state backup থেকে restore লাগে। একটা DC নষ্ট হলে সাধারণত নতুন DC বানানোই দ্রুত।
#config
[[term title="DC01 - system state backup"]]
PS C:\> wbadmin start systemstatebackup -backupTarget:E: -quiet
The backup of the system state successfully completed.
[[/term]]
#explain
নষ্ট DC FSMO role ধরে থাকলে অন্য DC-তে seize করুন:
`Move-ADDirectoryServerOperationMasterRole -Identity DC02 -OperationMasterRole PDCEmulator,RIDMaster,InfrastructureMaster -Force`, তারপর পুরনো DC-র metadata মুছুন।
#expected
Backup সফল।

@step PowerShell দিয়ে দৈনিক report automation
#purpose
প্রতিদিন হাতে নিষ্ক্রিয়, locked আর "password never expires" account খোঁজা সময় নষ্ট; script ও Task Scheduler এটা নিজে করবে।
#config
`C:\Scripts\AD-Report.ps1`:
<pre class="code"><code># AD-Report.ps1 - daily account health report
$date   = Get-Date -Format 'yyyy-MM-dd'
$out    = "C:\Reports\AD-Report-$date.csv"
$base   = 'OU=Dhaka Office,DC=office,DC=local'

$inactive = Search-ADAccount -AccountInactive -TimeSpan 90.00:00:00 -UsersOnly -SearchBase $base |
            Where-Object Enabled | Select-Object Name, SamAccountName, LastLogonDate, @{n='Issue';e={'Inactive 90 days'}}
$locked   = Search-ADAccount -LockedOut -SearchBase $base |
            Select-Object Name, SamAccountName, LastLogonDate, @{n='Issue';e={'Locked out'}}
$neverExp = Get-ADUser -Filter 'PasswordNeverExpires -eq $true -and Enabled -eq $true' -SearchBase $base -Properties LastLogonDate |
            Select-Object Name, SamAccountName, LastLogonDate, @{n='Issue';e={'Password never expires'}}

$inactive + $locked + $neverExp | Export-Csv $out -NoTypeInformation -Encoding UTF8
"Report written: $out ($(($inactive + $locked + $neverExp).Count) issues)"</code></pre>
[[term title="DC01 - run it and schedule it"]]
PS C:\> C:\Scripts\AD-Report.ps1
Report written: C:\Reports\AD-Report-2026-12-01.csv (4 issues)
PS C:\> $action  = New-ScheduledTaskAction -Execute "powershell.exe" -Argument "-NoProfile -ExecutionPolicy Bypass -File C:\Scripts\AD-Report.ps1"
PS C:\> $trigger = New-ScheduledTaskTrigger -Daily -At 7am
PS C:\> Register-ScheduledTask -TaskName "AD-Daily-Report" -Action $action -Trigger $trigger -User "SYSTEM" -RunLevel Highest
TaskPath  TaskName         State
\         AD-Daily-Report  Ready
PS C:\> $servers = (Get-ADComputer -Filter 'OperatingSystem -like "*Server*"').Name
PS C:\> Invoke-Command -ComputerName $servers -ScriptBlock { Get-Volume -DriveLetter C, D -ErrorAction SilentlyContinue | Select-Object DriveLetter, @{n='FreeGB';e={[math]::Round($_.SizeRemaining/1GB)}} } | Sort-Object FreeGB | Format-Table PSComputerName, DriveLetter, FreeGB
PSComputerName DriveLetter FreeGB
FS01                     D     41
DC01                     C     58
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/30-task-scheduler-script.svg" alt="Task Scheduler: AD-Daily-Report task" loading="lazy"><figcaption><strong>Task Scheduler Library</strong>-এ task; select করে <strong>Run</strong> দিয়ে test।</figcaption></figure>
#explain
- `Search-ADAccount` → নিষ্ক্রিয় বা locked account খোঁজে।
- `Register-ScheduledTask` → SYSTEM হিসেবে প্রতিদিন ৭টায়।
- `Invoke-Command` → PowerShell remoting দিয়ে একসাথে সব server-এ command।
#expected
C:\Reports-এ প্রতিদিন CSV এবং সব server-এর free space তালিকা।

@step Performance monitoring ও baseline
#purpose
"Normal" কেমন তা জানলে "server slow" অভিযোগের সত্যতা প্রমাণ করা যায়।
#config
[[term title="FS01 - live counters and baseline"]]
PS C:\> Get-Counter '\Processor(_Total)\% Processor Time','\Memory\Available MBytes','\PhysicalDisk(_Total)\Avg. Disk sec/Transfer' -SampleInterval 5 -MaxSamples 1
Timestamp                 CounterSamples
12/1/2026 11:02:15 AM     \\fs01\processor(_total)\% processor time :
                          23.4
                          \\fs01\memory\available mbytes :
                          5120
C:\> logman create counter ServerBaseline -c "\Processor(_Total)\% Processor Time" "\Memory\Available MBytes" "\PhysicalDisk(_Total)\Avg. Disk sec/Transfer" "\Network Interface(*)\Bytes Total/sec" -si 00:01:00 -o C:\PerfLogs\ServerBaseline -f bincirc -max 500
The command completed successfully.
C:\> logman start ServerBaseline
The command completed successfully.
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/29-performance-monitor.svg" alt="Performance Monitor graph" loading="lazy"><figcaption>Log ফাইল <strong>Performance Monitor</strong>-এ খুলে graph দেখুন।</figcaption></figure>
#explain
Counter | Healthy | Investigate when
% Processor Time | 70%-এর নিচে | কয়েক মিনিট 85%-এর বেশি
Available MBytes | RAM-এর 10%-এর বেশি | 500 MB-এর কম
Avg. Disk sec/Transfer | 0.010 (10 ms)-এর নিচে | 0.025 (25 ms)-এর বেশি
Network Bytes Total/sec | Link-এর 60%-এর নিচে | সবসময় 80%-এর বেশি
#expected
এক সপ্তাহের baseline data।

@verify
- `repadmin /replsummary` → কোনো fail নেই।
- `Get-ADTrust -Filter *` ও `netdom trust office.local /domain:partner.local /verify` → trust verified।
- একটা test user মুছে Recycle Bin থেকে restore।
- Task Scheduler-এ AD-Daily-Report "Last Run Result: The operation completed successfully"।
- `logman query ServerBaseline` → Status Running।

[[term title="DC01 - verify the trust"]]
PS C:\> Get-ADTrust -Filter * | Format-Table Name, Direction, ForestTransitive
Name          Direction     ForestTransitive
partner.local BiDirectional             True
C:\> netdom trust office.local /domain:partner.local /verify
The trust between office.local and partner.local has been successfully verified
[[/term]]

**Lab সফল যদি:** উপরের সব check সফল।

@trouble
Problem | Possible Cause | Solution
Child domain তৈরি fail | DNS parent খুঁজে পায় না | CTG-DC01-এর DNS DC01-এ দিন
Trust wizard partner খুঁজে পায় না | Conditional forwarder নেই | দুই পাশেই forwarder দিন
Restore-ADObject fail | Recycle Bin চালুর আগে মুছেছে | Authoritative restore (system state) লাগবে
Script task চলে না | Execution policy বা path | `-ExecutionPolicy Bypass` ও full path
Remoting fail | WinRM বন্ধ | `Enable-PSRemoting` বা GPO

@summary
আমরা child domain ও forest trust দিয়ে multi-domain পরিবেশ বানিয়েছি, AD Recycle Bin ও system state backup দিয়ে AD disaster recovery প্রস্তুত করেছি, PowerShell script ও Task Scheduler দিয়ে দৈনিক report ও remote check automate করেছি, এবং performance counter দিয়ে server-এর baseline তৈরি করেছি।

@outcomes
- Child domain ও forest trust configure করতে পারবেন
- AD Recycle Bin ও FSMO recovery বুঝবেন
- PowerShell দিয়ে admin কাজ automate করতে পারবেন
- Performance counter পড়ে server সমস্যা প্রমাণ করতে পারবেন

@practice
- Script-এ ৯০ দিন নিষ্ক্রিয় user নিজে থেকে disable করার অংশ যোগ করুন (আগে report, তারপর action)।
- Trust-এ selective authentication চালু করে একটা server-এ "Allowed to Authenticate" দিন।
- CPU 85%-এর বেশি হলে alert দেওয়ার Data Collector Set alert তৈরি করুন।

@seo
description: Windows Server child domain, forest trust, AD Recycle Bin, PowerShell automation, Task Scheduler ও performance monitoring বাংলায় step-by-step। Advanced Windows lab।
keywords: forest trust, child domain, AD Recycle Bin, PowerShell automation, performance monitor, Windows Server বাংলা
LAB,
];
