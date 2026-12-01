<?php
return [
    'title'   => 'Windows Server Lab 8: Backup ও Restore, Remote Desktop Services, Hyper-V এবং Hyper-V Replica',
    'cat'     => 'windows',
    'date'    => '2026-11-27',
    'level'   => 'Intermediate to advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/21-hyperv-virtual-switch.svg',
    'diagram' => false,
    'summary' => 'প্রতিরাতের server backup ও একটা file restore, RDS দিয়ে বাসা থেকে office app চালানো, Hyper-V-তে virtual switch ও VM তৈরি, এবং Hyper-V Replica দিয়ে দ্বিতীয় host-এ disaster recovery।',
    'lab'     => <<<'LAB'
@overview
চারটা technology ঠিক করে দেয় খারাপ দিনে office টিকে থাকবে কিনা: মুছে যাওয়া folder (**Backup**), বাসা থেকে কাজ (**RDS**), server-এর জায়গায় virtual machine (**Hyper-V**), আর server room-এ দুর্ঘটনা (**Hyper-V Replica**)। এই lab-এ চারটাই সম্পূর্ণ কাজ করার মতো করে বানাব।

@scenario
একটা ৮০ জনের company। (১) Accounts-এর কেউ ভুল করে salary file মুছে ফেলেছে, backup নেই। (২) Lockdown-এর মতো পরিস্থিতিতে staff বাসা থেকে accounting software চালাতে পারেনি। (৩) পুরনো physical server-গুলো একটা Hyper-V host-এ আনা হবে। (৪) Host নষ্ট হলে যেন ১৫ মিনিটের মধ্যে দ্বিতীয় host-এ server চালু করা যায়।

@objectives
- Windows Server Backup install, এখনই backup ও schedule করা
- Backup থেকে একটা file restore করা
- RDS session deployment, collection ও RemoteApp তৈরি করা
- Hyper-V install, virtual switch ও VM তৈরি করা
- Hyper-V Replica configure ও failover করা

@requirements
- FS01 (backup-এর জন্য), backup-এর জন্য আলাদা disk (E:)
- RDS01 server (domain member), RDS CAL (১২০ দিন grace period)
- দুটো Hyper-V host HV01, HV02 (nested virtualization বা physical), domain member
- Windows Server ISO

@topology
FS01 → E: backup disk। RDS01 → user-রা `https://rds01.office.local/RDWeb` দিয়ে app চালায়। HV01 (primary) → Hyper-V Replica → HV02 (replica)।

@table
Server | Role | Key setting
FS01 | Windows Server Backup | প্রতিরাত 9 PM, E: disk
RDS01 | Connection Broker, Web Access, Session Host, Licensing | Collection "Office Apps"
HV01 | Hyper-V primary | LAN-External switch, VM APP01
HV02 | Hyper-V replica server | Kerberos HTTP port 80, D:\Hyper-V\Replica

@step Windows Server Backup install ও প্রথম backup
#purpose
Backup ছাড়া কোনো file বা server নষ্ট হলে ফেরত আনার উপায় নেই। Backup-এর জন্য আলাদা disk ব্যবহার করুন।
#config
[[term title="FS01 - install and run a backup now"]]
PS C:\> Install-WindowsFeature Windows-Server-Backup
PS C:\> wbadmin start backup -backupTarget:E: -include:C:,D: -allCritical -systemState -vssFull -quiet
The backup operation successfully completed.
PS C:\> wbadmin get versions
Backup time: 12/1/2026 9:00 PM
Version identifier: 12/01/2026-15:00
Can recover: Volume(s), File(s), Application(s), Bare Metal Recovery, System State
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/20-wsb-schedule.svg" alt="Backup Schedule Wizard: once a day 9 PM" loading="lazy"><figcaption>Schedule: <strong>Tools → Windows Server Backup → Backup Schedule...</strong> → Full server → <strong>Once a day 9:00 PM</strong> → dedicated backup disk।</figcaption></figure>
#explain
- `-allCritical -systemState` → OS পুনরুদ্ধার (bare metal) করার মতো backup।
- `-vssFull` → application-consistent full backup।
- `wbadmin get versions` → কোন কোন backup version আছে।
#expected
"The backup operation successfully completed"।

@step Backup থেকে একটা file restore করা
#purpose
Backup-এর আসল পরীক্ষা হলো restore। আলাদা folder-এ restore করে check করে তারপর আসল জায়গায় copy।
#config
[[term title="FS01 - restore a single file"]]
PS C:\> wbadmin start recovery -version:12/01/2026-15:00 -itemType:File -items:D:\Shares\Accounts\salary-2026.xlsx -recoveryTarget:D:\Restore -quiet
Successfully recovered D:\Shares\Accounts\salary-2026.xlsx to D:\Restore\
[[/term]]
#explain
- `-version` → `wbadmin get versions` থেকে পাওয়া identifier।
- `-recoveryTarget` → অন্য folder-এ restore, আসল file overwrite নয়।
> tip: **3-2-1 নিয়ম**: data-র ৩টা copy, ২ ধরনের media-তে, ১টা off-site। Local backup + S3 (AWS Lab 3) এটা পূরণ করে।
#expected
D:\Restore-এ file।

@step Remote Desktop Services deploy করা
#purpose
Staff বাসা বা branch থেকে office-এর app (accounting, ERP) চালাবে, কিন্তু data server-এই থাকবে।
#config
<figure class="lab-fig"><img src="/images/blog/windows/23-rds-installation-type.svg" alt="Add Roles: Remote Desktop Services installation" loading="lazy"><figcaption>GUI: <strong>Add Roles and Features → Remote Desktop Services installation → Quick Start → Session-based desktop deployment</strong>।</figcaption></figure>
[[term title="RDS01 - session deployment, collection and RemoteApp"]]
PS C:\> Import-Module RemoteDesktop
PS C:\> New-RDSessionDeployment -ConnectionBroker rds01.office.local -WebAccessServer rds01.office.local -SessionHost rds01.office.local
PS C:\> New-RDSessionCollection -CollectionName "Office Apps" -SessionHost rds01.office.local -ConnectionBroker rds01.office.local -CollectionDescription "Accounting and office apps"
PS C:\> Set-RDSessionCollectionConfiguration -CollectionName "Office Apps" -UserGroup "OFFICE\Accounts-Staff" -ConnectionBroker rds01.office.local
PS C:\> New-RDRemoteApp -CollectionName "Office Apps" -DisplayName "Excel" -FilePath "C:\Program Files\Microsoft Office\root\Office16\EXCEL.EXE" -ConnectionBroker rds01.office.local
PS C:\> Add-RDServer -Server rds01.office.local -Role RDS-LICENSING -ConnectionBroker rds01.office.local
PS C:\> Set-RDLicenseConfiguration -LicenseServer rds01.office.local -Mode PerUser -ConnectionBroker rds01.office.local -Force
[[/term]]
#explain
- **Connection Broker** → user-কে সঠিক server-এ পাঠায়; **Web Access** → browser portal; **Session Host** → app চলে।
- Collection-এ শুধু Accounts-Staff।
- RemoteApp → পুরো desktop নয়, শুধু app-টা user-এর PC-তে window হিসেবে খোলে।
> warn: ১২০ দিনের grace period-এর পরে RDS CAL লাগবে। Port 3389 সরাসরি internet-এ খুলবেন না; বাইরে থেকে access-এর জন্য RD Gateway ও certificate ব্যবহার করুন।
#expected
User `https://rds01.office.local/RDWeb` খুলে Excel চালাতে পারবে।

@step Hyper-V install ও virtual switch তৈরি করা
#purpose
Virtual switch VM-গুলোকে network দেয়। **External** = আসল network, **Internal** = VM ও host, **Private** = শুধু VM-গুলোর মধ্যে (test lab)।
#config
[[term title="HV01 - Hyper-V and switches"]]
PS C:\> Install-WindowsFeature Hyper-V -IncludeManagementTools -Restart
PS C:\> New-VMSwitch -Name "LAN-External" -NetAdapterName "Ethernet0" -AllowManagementOS $true
PS C:\> New-VMSwitch -Name "Lab-Private" -SwitchType Private
PS C:\> Get-VMSwitch | Format-Table Name, SwitchType
Name         SwitchType
LAN-External External
Lab-Private  Private
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/21-hyperv-virtual-switch.svg" alt="Hyper-V Virtual Switch Manager: External network" loading="lazy"><figcaption>GUI: <strong>Hyper-V Manager → Virtual Switch Manager</strong> → External → adapter (বা Lab 7-এর team) → <em>Allow management operating system to share</em> tick।</figcaption></figure>
#explain
`-AllowManagementOS $true` → host নিজেও এই adapter দিয়ে network পায়; না দিলে host-এর network হারাবে।
#expected
দুটো switch।

@step Virtual machine তৈরি করা
#purpose
পুরনো physical server-এর কাজ একটা VM-এ চালানো।
#config
[[term title="HV01 - new VM"]]
PS C:\> New-VM -Name "APP01" -Generation 2 -MemoryStartupBytes 4GB -NewVHDPath "D:\Hyper-V\APP01\APP01.vhdx" -NewVHDSizeBytes 80GB -SwitchName "LAN-External"
PS C:\> Set-VMProcessor -VMName APP01 -Count 2
PS C:\> Set-VMMemory -VMName APP01 -DynamicMemoryEnabled $true -MinimumBytes 2GB -MaximumBytes 8GB
PS C:\> Add-VMDvdDrive -VMName APP01 -Path "D:\ISO\WindowsServer2022.iso"
PS C:\> Set-VMFirmware -VMName APP01 -FirstBootDevice (Get-VMDvdDrive -VMName APP01)
PS C:\> Start-VM -Name APP01
PS C:\> Get-VM | Format-Table Name, State, CPUUsage, Uptime
Name  State   CPUUsage Uptime
APP01 Running        3 00:02:11
[[/term]]
#explain
- `Generation 2` → UEFI, Secure Boot; আধুনিক OS-এর জন্য।
- Dynamic memory → প্রয়োজন অনুযায়ী 2–8 GB।
- ঝুঁকিপূর্ণ update-এর আগে `Checkpoint-VM -Name APP01 -SnapshotName "before-update"`; checkpoint backup নয়, কাজ শেষে মুছে দিন।
#expected
VM চালু হয়ে Windows setup শুরু হবে।

@step Hyper-V Replica configure করা
#purpose
VM-এর copy প্রতি কয়েক মিনিটে দ্বিতীয় host-এ যাবে; HV01 নষ্ট হলে HV02-তে চালু করা যাবে।
#config
**HV02 (replica server):**
<figure class="lab-fig"><img src="/images/blog/windows/22-hyperv-replica-server.svg" alt="Hyper-V Settings: Replication Configuration" loading="lazy"><figcaption><strong>Hyper-V Settings → Replication Configuration</strong>: Replica server enable, Kerberos (HTTP), শুধু hv01 allow।</figcaption></figure>
[[term title="HV02 - accept replication from HV01"]]
PS C:\> Set-VMReplicationServer -ReplicationEnabled $true -AllowedAuthenticationType Kerberos -KerberosAuthenticationPort 80 -ReplicationAllowedFromAnyServer $false
PS C:\> New-VMReplicationAuthorizationEntry -AllowedPrimaryServer hv01.office.local -ReplicaStorageLocation "D:\Hyper-V\Replica" -TrustGroup OFFICE
PS C:\> Enable-NetFirewallRule -DisplayName "Hyper-V Replica HTTP Listener (TCP-In)"
[[/term]]
**HV01 (primary):**
[[term title="HV01 - replicate APP01"]]
PS C:\> Enable-VMReplication -VMName APP01 -ReplicaServerName hv02.office.local -ReplicaServerPort 80 -AuthenticationType Kerberos -ReplicationFrequencySec 300 -RecoveryHistory 4
PS C:\> Start-VMInitialReplication -VMName APP01
[[/term]]
#explain
- Kerberos (HTTP) → একই domain-এ সহজ; ভিন্ন domain হলে certificate (HTTPS)।
- `ReplicationFrequencySec 300` → প্রতি ৫ মিনিটে পরিবর্তন পাঠায়।
- `RecoveryHistory 4` → ৪টা পুরনো recovery point।
#expected
Initial replication শেষে state "Replicating"।

@verify
[[term title="HV01 - replication health"]]
PS C:\> Measure-VMReplication -VMName APP01 | Format-Table Name, State, Health, LastReplicationTime
Name  State       Health LastReplicationTime
APP01 Replicating Normal 12/1/2026 2:45:10 PM
[[/term]]
Failover-এর তিন অবস্থা:

Situation | Where | Commands
Test (downtime ছাড়া) | HV02 | `Start-VMFailover -VMName APP01 -AsTest` → check → `Stop-VMFailover -VMName APP01`
Planned move | HV01 তারপর HV02 | `Stop-VM APP01`; `Start-VMFailover -VMName APP01 -Prepare`; HV02-তে `Start-VMFailover`, `Set-VMReplication -Reverse`, `Start-VM`
HV01 নষ্ট | HV02 | `Start-VMFailover -VMName APP01`; `Start-VM APP01`; `Complete-VMFailover -VMName APP01`

Checklist:
- Backup: `wbadmin get versions`-এ version আছে এবং restore হয়।
- RDS: RDWeb-এ Excel খোলে।
- Hyper-V: APP01 network পায়।
- Replica: Health **Normal** এবং test failover-এ VM চালু হয়।

**Lab সফল যদি:** চারটা অংশই প্রত্যাশামতো কাজ করে। প্রতি তিন মাসে test failover করে সময় লিখে রাখুন; সেটাই আপনার আসল recovery time।

@trouble
Problem | Possible Cause | Solution
Backup fail | Backup disk ভরা বা VSS error | Disk space; `vssadmin list writers`
RDWeb-এ app নেই | User collection group-এ নেই | `Set-RDSessionCollectionConfiguration -UserGroup`
VM-এর network নেই | ভুল switch বা Private switch | External switch দিন
Replication fail | Firewall rule বা authorization entry নেই | Firewall rule enable; primary server নাম মিলিয়ে দেখুন
Health Warning | Replication পিছিয়ে | Bandwidth/disk check; `Resume-VMReplication`

@summary
আমরা Windows Server Backup দিয়ে পূর্ণ backup ও schedule করেছি এবং একটা file restore করেছি; RDS দিয়ে Accounts-কে remote app দিয়েছি; Hyper-V-তে virtual switch ও VM বানিয়েছি; আর Hyper-V Replica দিয়ে দ্বিতীয় host-এ VM-এর copy রেখে তিন ধরনের failover শিখেছি।

@outcomes
- Windows Server Backup দিয়ে backup ও restore করতে পারবেন
- RDS session deployment ও RemoteApp publish করতে পারবেন
- Hyper-V-তে switch ও VM তৈরি ও manage করতে পারবেন
- Hyper-V Replica দিয়ে disaster recovery plan বানাতে পারবেন

@practice
- Bare metal recovery-র জন্য Windows Setup disk দিয়ে একটা VM restore করে দেখুন।
- RDS-এ পুরো desktop collection বানিয়ে পার্থক্য দেখুন।
- Replica-তে extended replication (তৃতীয় host) চালু করুন।

@seo
description: Windows Server Backup ও restore, Remote Desktop Services, Hyper-V virtual switch ও VM, Hyper-V Replica failover বাংলায় step-by-step। Disaster recovery lab।
keywords: Windows Server Backup, wbadmin restore, Remote Desktop Services, Hyper-V virtual switch, Hyper-V Replica, Windows Server বাংলা
LAB,
];
