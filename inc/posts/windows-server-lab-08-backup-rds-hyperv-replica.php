<?php
return [
    'title'   => 'Windows Server Lab 8: Backup and restore, Remote Desktop Services, Hyper-V and Hyper-V Replica',
    'cat'     => 'windows',
    'date'    => '2026-11-27',
    'level'   => 'Intermediate to advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/21-hyperv-virtual-switch.svg',
    'summary' => 'Schedule nightly server backups and restore a single file, publish desktops and apps with RDS, build virtual machines on Hyper-V with a proper virtual switch, and replicate them to a second host for disaster recovery.',
    'body'    => <<<'HTML'
<p class="lead">These four technologies decide whether an office survives a bad day: a deleted folder, staff working from home, a failed server, or a fire in the server room. Each part below is a complete, working setup.</p>

<h2>Part 1: Windows Server Backup</h2>
<p>Use a dedicated disk (or an iSCSI target) only for backups. Windows Server Backup keeps several versions on it automatically.</p>
[[term title="FS01 - install and run a backup now"]]
PS C:\> Install-WindowsFeature Windows-Server-Backup
PS C:\> wbadmin start backup -backupTarget:E: -include:C:,D: -allCritical -systemState -vssFull -quiet
wbadmin 1.0 - Backup command-line tool
Creating a backup of volume Data(D:), copied (100%).
The backup operation successfully completed.
PS C:\> wbadmin get versions
Backup time: 12/1/2026 9:00 PM
Backup target: Fixed Disk labeled Backup(E:)
Version identifier: 12/01/2026-15:00
Can recover: Volume(s), File(s), Application(s), Bare Metal Recovery, System State
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/20-wsb-schedule.svg" alt="Backup Schedule Wizard: once a day at 9:00 PM" loading="lazy"><figcaption>Schedule it: <strong>Tools → Windows Server Backup → Backup Schedule...</strong>, <em>Full server</em>, <strong>once a day at 9:00 PM</strong>, dedicated backup disk.</figcaption></figure>

<h3>Restore one file</h3>
<p>Restore to a separate folder first, check it, then copy it back. Never overwrite in place without checking.</p>
[[term title="FS01 - restore a single file"]]
PS C:\> wbadmin start recovery -version:12/01/2026-15:00 -itemType:File -items:D:\Shares\Accounts\salary-2026.xlsx -recoveryTarget:D:\Restore -quiet
Running a recovery operation for File(s).
Successfully recovered D:\Shares\Accounts\salary-2026.xlsx to D:\Restore\
[[/term]]
<div class="tip"><strong>3-2-1 rule:</strong> 3 copies of the data, on 2 different types of media, 1 of them off-site. The local backup disk plus a nightly copy to S3 (see AWS Lab 3) covers it.</div>

<h2>Part 2: Remote Desktop Services</h2>
<p>RDS lets staff run Windows desktops or single apps (accounting software, ERP) from home or a branch, while the data stays on the server.</p>
<figure class="lab-fig"><img src="/images/blog/windows/23-rds-installation-type.svg" alt="Add Roles and Features: Remote Desktop Services installation" loading="lazy"><figcaption>GUI way: <strong>Add Roles and Features → Remote Desktop Services installation → Quick Start → Session-based desktop deployment</strong>.</figcaption></figure>
[[term title="RDS01 - session deployment, collection and RemoteApp"]]
PS C:\> Import-Module RemoteDesktop
PS C:\> New-RDSessionDeployment -ConnectionBroker rds01.office.local -WebAccessServer rds01.office.local -SessionHost rds01.office.local
PS C:\> New-RDSessionCollection -CollectionName "Office Apps" -SessionHost rds01.office.local -ConnectionBroker rds01.office.local -CollectionDescription "Accounting and office apps"
PS C:\> Set-RDSessionCollectionConfiguration -CollectionName "Office Apps" -UserGroup "OFFICE\Accounts-Staff" -ConnectionBroker rds01.office.local
PS C:\> New-RDRemoteApp -CollectionName "Office Apps" -DisplayName "Excel" -FilePath "C:\Program Files\Microsoft Office\root\Office16\EXCEL.EXE" -ConnectionBroker rds01.office.local
PS C:\> Add-RDServer -Server rds01.office.local -Role RDS-LICENSING -ConnectionBroker rds01.office.local
PS C:\> Set-RDLicenseConfiguration -LicenseServer rds01.office.local -Mode PerUser -ConnectionBroker rds01.office.local -Force
[[/term]]
<p>Users open <code>https://rds01.office.local/RDWeb</code> and click the app. For access from outside the office, add an RD Gateway and a public certificate; never publish port 3389 directly to the internet.</p>
<div class="warn"><strong>Licensing:</strong> RDS needs RDS CALs (per user or per device) after the 120-day grace period. Activate the licensing server and install the CALs before the grace period ends.</div>

<h2>Part 3: Hyper-V and the virtual switch</h2>
[[term title="HV01 - install Hyper-V"]]
PS C:\> Install-WindowsFeature Hyper-V -IncludeManagementTools -Restart
[[/term]]
<p>Three switch types: <strong>External</strong> connects VMs to the real network, <strong>Internal</strong> connects VMs and the host only, <strong>Private</strong> connects VMs to each other only (good for test labs).</p>
[[term title="HV01 - virtual switches"]]
PS C:\> New-VMSwitch -Name "LAN-External" -NetAdapterName "Ethernet0" -AllowManagementOS $true
PS C:\> New-VMSwitch -Name "Lab-Private" -SwitchType Private
PS C:\> Get-VMSwitch | Format-Table Name, SwitchType, NetAdapterInterfaceDescription
Name         SwitchType NetAdapterInterfaceDescription
----         ---------- ------------------------------
LAN-External External   Intel(R) Ethernet Connection I219-LM
Lab-Private  Private
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/21-hyperv-virtual-switch.svg" alt="Hyper-V Virtual Switch Manager: external network switch" loading="lazy"><figcaption>GUI way: <strong>Hyper-V Manager → Virtual Switch Manager</strong>, choose <em>External</em>, pick the adapter (or the team from Lab 7), keep <em>Allow management operating system to share this network adapter</em>.</figcaption></figure>

<h3>Create a virtual machine</h3>
[[term title="HV01 - new VM"]]
PS C:\> New-VM -Name "APP01" -Generation 2 -MemoryStartupBytes 4GB -NewVHDPath "D:\Hyper-V\APP01\APP01.vhdx" -NewVHDSizeBytes 80GB -SwitchName "LAN-External"
PS C:\> Set-VMProcessor -VMName APP01 -Count 2
PS C:\> Set-VMMemory -VMName APP01 -DynamicMemoryEnabled $true -MinimumBytes 2GB -MaximumBytes 8GB
PS C:\> Add-VMDvdDrive -VMName APP01 -Path "D:\ISO\WindowsServer2022.iso"
PS C:\> Set-VMFirmware -VMName APP01 -FirstBootDevice (Get-VMDvdDrive -VMName APP01)
PS C:\> Start-VM -Name APP01
PS C:\> Get-VM | Format-Table Name, State, CPUUsage, MemoryAssigned, Uptime
Name  State   CPUUsage MemoryAssigned Uptime
----  -----   -------- -------------- ------
APP01 Running        3     4294967296 00:02:11
[[/term]]
<p>Before risky changes such as updates, take a checkpoint: <code>Checkpoint-VM -Name APP01 -SnapshotName "before-update"</code>. Checkpoints are not backups; delete them after the change is confirmed.</p>

<h2>Part 4: Hyper-V Replica and disaster recovery</h2>
<p>Replica copies a running VM to a second host every 30 seconds to 15 minutes. If HV01 dies, you start the copy on HV02.</p>
<h3>On the replica server (HV02)</h3>
<figure class="lab-fig"><img src="/images/blog/windows/22-hyperv-replica-server.svg" alt="Hyper-V Settings: enable as Replica server, Kerberos port 80, allow from hv01" loading="lazy"><figcaption><strong>Hyper-V Settings → Replication Configuration</strong>: enable as Replica server, Kerberos (HTTP), allow only <em>hv01.office.local</em>.</figcaption></figure>
[[term title="HV02 - accept replication from HV01"]]
PS C:\> Set-VMReplicationServer -ReplicationEnabled $true -AllowedAuthenticationType Kerberos -KerberosAuthenticationPort 80 -ReplicationAllowedFromAnyServer $false
PS C:\> New-VMReplicationAuthorizationEntry -AllowedPrimaryServer hv01.office.local -ReplicaStorageLocation "D:\Hyper-V\Replica" -TrustGroup OFFICE
PS C:\> Enable-NetFirewallRule -DisplayName "Hyper-V Replica HTTP Listener (TCP-In)"
[[/term]]
<h3>On the primary server (HV01)</h3>
[[term title="HV01 - replicate APP01"]]
PS C:\> Enable-VMReplication -VMName APP01 -ReplicaServerName hv02.office.local -ReplicaServerPort 80 -AuthenticationType Kerberos -ReplicationFrequencySec 300 -RecoveryHistory 4
PS C:\> Start-VMInitialReplication -VMName APP01
PS C:\> Measure-VMReplication -VMName APP01 | Format-Table Name, State, Health, LastReplicationTime
Name  State       Health LastReplicationTime
----  -----       ------ -------------------
APP01 Replicating Normal 12/1/2026 2:45:10 PM
[[/term]]

<h3>Test, planned and emergency failover</h3>
<div class="table-wrap"><table>
  <tr><th>Situation</th><th>Where</th><th>Commands</th></tr>
  <tr><td>Test (no downtime)</td><td>HV02</td><td><code>Start-VMFailover -VMName APP01 -AsTest</code>, check the test VM, then <code>Stop-VMFailover -VMName APP01</code></td></tr>
  <tr><td>Planned move</td><td>HV01, then HV02</td><td><code>Stop-VM APP01</code>, <code>Start-VMFailover -VMName APP01 -Prepare</code>; on HV02 <code>Start-VMFailover -VMName APP01</code>, <code>Set-VMReplication -VMName APP01 -Reverse</code>, <code>Start-VM APP01</code></td></tr>
  <tr><td>HV01 is dead</td><td>HV02</td><td><code>Start-VMFailover -VMName APP01</code>, <code>Start-VM APP01</code>, <code>Complete-VMFailover -VMName APP01</code></td></tr>
</table></div>
<p>Run a test failover every three months and write down how long it took. That number is your real recovery time.</p>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
