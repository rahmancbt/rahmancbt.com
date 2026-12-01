<?php
return [
    'title'   => 'Windows Server Lab 11: Multi-domain and forest trusts, AD disaster recovery, PowerShell automation and performance monitoring',
    'cat'     => 'windows',
    'date'    => '2026-11-30',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/28-new-forest-trust.svg',
    'summary' => 'Add a child domain for a second city, trust a partner company forest, recover deleted users with the AD Recycle Bin, automate daily admin work with scheduled PowerShell, and measure server performance before users complain.',
    'body'    => <<<'HTML'
<p class="lead">As a company grows it opens branches, merges with partners and runs more servers than one person can check by hand. This lab covers the skills that separate a senior Windows admin from a junior one.</p>

<h2>Part 1: A child domain for the Chattogram office</h2>
<p>A child domain (ctg.office.local) shares the forest, schema and Global Catalog with office.local, but has its own administrators and password policy. Run this on the new server CTG-DC01, with its DNS pointing to DC01.</p>
[[term title="CTG-DC01 - new child domain"]]
PS C:\> Install-WindowsFeature AD-Domain-Services -IncludeManagementTools
PS C:\> Install-ADDSDomain -NewDomainName "ctg" -ParentDomainName "office.local" -DomainType ChildDomain -InstallDns -Credential (Get-Credential OFFICE\Administrator) -SafeModeAdministratorPassword (Read-Host -AsSecureString "DSRM password")
[[/term]]
[[term title="DC01 - check the forest"]]
PS C:\> Get-ADForest | Select-Object Name, Domains, ForestMode
Name         Domains                              ForestMode
----         -------                              ----------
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

<h2>Part 2: Forest trust with a partner company</h2>
<p>A trust lets users of partner.local open shares in office.local (when you grant them permission) without a second account. First, each side must resolve the other's DNS names:</p>
[[term title="DC01 - conditional forwarder and trust check"]]
PS C:\> Add-DnsServerConditionalForwarderZone -Name "partner.local" -MasterServers 10.20.0.10 -ReplicationScope Forest
PS C:\> Resolve-DnsName -Type SRV _ldap._tcp.dc._msdcs.partner.local | Select-Object NameTarget
NameTarget
----------
pdc01.partner.local
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/28-new-forest-trust.svg" alt="New Trust Wizard: Forest trust selected" loading="lazy"><figcaption><strong>Active Directory Domains and Trusts</strong> → right-click <em>office.local</em> → <strong>Properties → Trusts → New Trust...</strong>, choose <strong>Forest trust</strong>, two-way, forest-wide authentication (or selective for tighter control).</figcaption></figure>
[[term title="DC01 - verify the trust"]]
PS C:\> Get-ADTrust -Filter * | Format-Table Name, Direction, ForestTransitive, SelectiveAuthentication
Name          Direction     ForestTransitive SelectiveAuthentication
----          ---------     ---------------- -----------------------
partner.local BiDirectional             True                   False
C:\> netdom trust office.local /domain:partner.local /verify
The trust between office.local and partner.local has been successfully verified
[[/term]]

<h2>Part 3: Active Directory disaster recovery</h2>
<h3>Recycle Bin: undo an accidental delete</h3>
<p>Turn this on once; it cannot be turned off and it costs nothing.</p>
[[term title="DC01 - enable and use the AD Recycle Bin"]]
PS C:\> Enable-ADOptionalFeature 'Recycle Bin Feature' -Scope ForestOrConfigurationSet -Target office.local -Confirm:$false
PS C:\> Get-ADObject -Filter 'samAccountName -eq "karim"' -IncludeDeletedObjects | Format-Table Name, Deleted
Name                                              Deleted
----                                              -------
Karim Hasan DEL:5e1b3c4a-8f7d-4c2b-9a61-0f2e7d1c9b33   True
PS C:\> Get-ADObject -Filter 'samAccountName -eq "karim"' -IncludeDeletedObjects | Restore-ADObject
PS C:\> Get-ADUser karim | Select-Object Name, Enabled, DistinguishedName
Name        Enabled DistinguishedName
----        ------- -----------------
Karim Hasan    True CN=Karim Hasan,OU=Accounts,OU=Dhaka Office,DC=office,DC=local
[[/term]]
<p>The user comes back with group memberships and password intact.</p>
<h3>System state backup of every domain controller</h3>
[[term title="DC01 - system state backup"]]
PS C:\> wbadmin start systemstatebackup -backupTarget:E: -quiet
The backup of the system state successfully completed.
[[/term]]
<div class="tip"><strong>If a DC dies:</strong> with two or more DCs you rarely restore one. Build a new server, promote it, and if the dead DC held FSMO roles, seize them with <code>Move-ADDirectoryServerOperationMasterRole -Identity DC02 -OperationMasterRole PDCEmulator,RIDMaster,InfrastructureMaster -Force</code>, then clean up the old DC's metadata in Active Directory Users and Computers. Restore from backup only when the whole domain is lost.</div>

<h2>Part 4: PowerShell automation</h2>
<p>A daily report of risky accounts, saved to a file and run by Task Scheduler. Save as <code>C:\Scripts\AD-Report.ps1</code>:</p>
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
--------  --------         -----
\         AD-Daily-Report  Ready
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/30-task-scheduler-script.svg" alt="Task Scheduler with the AD-Daily-Report task" loading="lazy"><figcaption>The task in <strong>Task Scheduler → Task Scheduler Library</strong>. Select it and click <strong>Run</strong> to test.</figcaption></figure>
<p>Check many servers at once with PowerShell remoting, for example free disk space on every server:</p>
[[term title="DC01 - disk space on all servers"]]
PS C:\> $servers = (Get-ADComputer -Filter 'OperatingSystem -like "*Server*"').Name
PS C:\> Invoke-Command -ComputerName $servers -ScriptBlock { Get-Volume -DriveLetter C, D -ErrorAction SilentlyContinue | Select-Object DriveLetter, @{n='FreeGB';e={[math]::Round($_.SizeRemaining/1GB)}} } | Sort-Object FreeGB | Format-Table PSComputerName, DriveLetter, FreeGB
PSComputerName DriveLetter FreeGB
-------------- ----------- ------
FS01                     D     41
DC01                     C     58
WEB01                    C     73
[[/term]]

<h2>Part 5: Performance monitoring</h2>
<p>Know what "normal" looks like, so you can prove what is wrong when users say the server is slow.</p>
[[term title="FS01 - live counters"]]
PS C:\> Get-Counter '\Processor(_Total)\% Processor Time','\Memory\Available MBytes','\PhysicalDisk(_Total)\Avg. Disk sec/Transfer' -SampleInterval 5 -MaxSamples 1
Timestamp                 CounterSamples
---------                 --------------
12/1/2026 11:02:15 AM     \\fs01\processor(_total)\% processor time :
                          23.4
                          \\fs01\memory\available mbytes :
                          5120
                          \\fs01\physicaldisk(_total)\avg. disk sec/transfer :
                          0.004
[[/term]]
<div class="table-wrap"><table>
  <tr><th>Counter</th><th>Healthy</th><th>Investigate when</th></tr>
  <tr><td>% Processor Time</td><td>below 70%</td><td>above 85% for several minutes</td></tr>
  <tr><td>Available MBytes</td><td>above 10% of RAM</td><td>below 500 MB</td></tr>
  <tr><td>Avg. Disk sec/Transfer</td><td>below 0.010 (10 ms)</td><td>above 0.025 (25 ms)</td></tr>
  <tr><td>Network Interface Bytes Total/sec</td><td>below 60% of link speed</td><td>constantly above 80%</td></tr>
</table></div>
<p>Record a baseline for a week with a data collector set:</p>
[[term title="FS01 - baseline collector"]]
C:\> logman create counter ServerBaseline -c "\Processor(_Total)\% Processor Time" "\Memory\Available MBytes" "\PhysicalDisk(_Total)\Avg. Disk sec/Transfer" "\Network Interface(*)\Bytes Total/sec" -si 00:01:00 -o C:\PerfLogs\ServerBaseline -f bincirc -max 500
The command completed successfully.
C:\> logman start ServerBaseline
The command completed successfully.
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/29-performance-monitor.svg" alt="Performance Monitor graph with processor, memory and disk counters" loading="lazy"><figcaption>Open the log in <strong>Performance Monitor</strong> to see the graph; compare busy days with the baseline.</figcaption></figure>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
