<?php
return [
    'title'   => 'Windows Server Lab 12: Hybrid Active Directory with Microsoft Entra ID, plus infrastructure design and troubleshooting',
    'cat'     => 'windows',
    'date'    => '2026-12-01',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/31-entra-connect-sign-in.svg',
    'summary' => 'Connect on-premises Active Directory to Microsoft Entra ID so staff use one account for Windows and Microsoft 365, then design a complete office server infrastructure and troubleshoot it with a proven checklist.',
    'body'    => <<<'HTML'
<p class="lead">Most companies now use Microsoft 365. Hybrid identity means each person has one account: they log in to their office PC with it, and the same username and password open Outlook, Teams and OneDrive. This lab connects the office.local domain from the earlier labs to Microsoft Entra ID (formerly Azure AD).</p>

<h2>Part 1: Prepare Active Directory</h2>
<p>Users need a sign-in name in a domain you have verified in Microsoft 365, such as <code>karim@rahmancbt.com</code>. A <code>.local</code> name cannot be used in the cloud, so add a UPN suffix.</p>
[[term title="DC01 - UPN suffix and user names"]]
PS C:\> Get-ADForest | Set-ADForest -UPNSuffixes @{Add="rahmancbt.com"}
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | ForEach-Object { Set-ADUser $_ -UserPrincipalName "$($_.SamAccountName)@rahmancbt.com" }
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | Select-Object -First 3 SamAccountName, UserPrincipalName
SamAccountName UserPrincipalName
-------------- -----------------
karim          karim@rahmancbt.com
nusrat         nusrat@rahmancbt.com
tanvir         tanvir@rahmancbt.com
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/32-upn-suffix.svg" alt="AD Domains and Trusts: add alternative UPN suffix" loading="lazy"><figcaption>GUI way: <strong>Active Directory Domains and Trusts</strong> → right-click the top item → <strong>Properties → UPN Suffixes</strong> → Add.</figcaption></figure>
<p>Also fill in the <em>mail</em> attribute and clean duplicate or invalid values before syncing; Microsoft's free <strong>IdFix</strong> tool finds them.</p>

<h2>Part 2: Install Microsoft Entra Connect Sync</h2>
<p>Install it on a member server (SYNC01), not on a domain controller if you can avoid it. You need a Global Administrator (or Hybrid Identity Administrator) account in Entra and an Enterprise Admin account in AD.</p>
<figure class="lab-fig"><img src="/images/blog/windows/31-entra-connect-sign-in.svg" alt="Entra Connect Sync: Password Hash Synchronization and single sign-on" loading="lazy"><figcaption>Choose <strong>Customize</strong>, then <strong>Password Hash Synchronization</strong> and <strong>Enable single sign-on</strong>. On <em>Domain/OU Filtering</em> select only the OUs with real staff.</figcaption></figure>
<div class="tip"><strong>Cloud Sync or Connect Sync?</strong> Microsoft also offers <em>Entra Cloud Sync</em>, a lighter agent managed from the portal. It suits simple single-forest offices; Connect Sync supports more advanced scenarios such as device writeback and complex filtering.</div>

<h2>Part 3: Run and check synchronisation</h2>
[[term title="SYNC01 - sync cycle"]]
PS C:\> Import-Module ADSync
PS C:\> Get-ADSyncScheduler | Select-Object SyncCycleEnabled, CurrentlyEffectiveSyncCycleInterval, NextSyncCycleStartTimeInUTC
SyncCycleEnabled CurrentlyEffectiveSyncCycleInterval NextSyncCycleStartTimeInUTC
---------------- ----------------------------------- ---------------------------
            True 00:30:00                            12/1/2026 6:30:00 AM
PS C:\> Start-ADSyncSyncCycle -PolicyType Delta
Result
------
Success
[[/term]]
<p>Changes sync every 30 minutes; <code>-PolicyType Delta</code> pushes them now. Check the users arrived in the cloud with Microsoft Graph PowerShell:</p>
[[term title="Admin PC - check synced users"]]
PS C:\> Install-Module Microsoft.Graph.Users -Scope CurrentUser
PS C:\> Connect-MgGraph -Scopes "User.Read.All"
Welcome to Microsoft Graph!
PS C:\> Get-MgUser -Filter "onPremisesSyncEnabled eq true" -ConsistencyLevel eventual -CountVariable n -All | Select-Object DisplayName, UserPrincipalName
DisplayName  UserPrincipalName
-----------  -----------------
Karim Hasan  karim@rahmancbt.com
Nusrat Jahan nusrat@rahmancbt.com
Tanvir Ahmed tanvir@rahmancbt.com
[[/term]]

<h2>Part 4: Hybrid join the PCs</h2>
<p>In Entra Connect, run <em>Configure device options → Microsoft Entra hybrid join</em>, select Windows 10 or later devices and the forest. After the next sync and a PC restart, check on the PC:</p>
[[term title="PC-ACC01 - device state"]]
C:\> dsregcmd /status
+----------------------------------------------------------------------+
| Device State                                                         |
+----------------------------------------------------------------------+
             AzureAdJoined : YES
          EnterpriseJoined : NO
              DomainJoined : YES
                DomainName : OFFICE
[[/term]]
<p>Hybrid-joined PCs can be managed by Intune and used in Conditional Access rules, for example "Microsoft 365 only from company PCs or with MFA".</p>

<h2>Part 5: Designing an office infrastructure</h2>
<p>A tested design for an office of about 50 to 150 people, built from the labs in this series:</p>
<div class="table-wrap"><table>
  <tr><th>Server</th><th>Roles</th><th>Lab</th></tr>
  <tr><td>DC01, DC02</td><td>AD DS, DNS, DHCP failover; two DCs on different hosts</td><td>1, 2</td></tr>
  <tr><td>FS01</td><td>File server, FSRM, shadow copies, print server</td><td>4, 5</td></tr>
  <tr><td>HV01, HV02</td><td>Hyper-V hosts with SET teaming and Hyper-V Replica</td><td>7, 8</td></tr>
  <tr><td>RDS01</td><td>Remote Desktop for remote staff and the accounting app</td><td>8</td></tr>
  <tr><td>WEB01</td><td>IIS: intranet and in-house apps</td><td>9</td></tr>
  <tr><td>LOG01</td><td>Event forwarding or SIEM collector</td><td>10</td></tr>
  <tr><td>SYNC01</td><td>Entra Connect Sync</td><td>12</td></tr>
  <tr><td>BACKUP</td><td>Nightly backups + off-site copy (S3)</td><td>8, AWS 3</td></tr>
</table></div>
<ul class="checklist">
  <li><strong>Separate roles:</strong> nothing extra on domain controllers.</li>
  <li><strong>No single point of failure</strong> for identity, storage or the network (two DCs, teamed NICs, two hosts).</li>
  <li><strong>Network segments:</strong> servers, staff, guests, cameras and printers on separate VLANs with ACLs.</li>
  <li><strong>Least privilege:</strong> named admin accounts, delegated helpdesk rights, Domain Admins used only when needed.</li>
  <li><strong>3-2-1 backups</strong> and a tested restore every quarter.</li>
  <li><strong>Documentation:</strong> IP plan, passwords in a password manager, a diagram that matches reality.</li>
</ul>

<h2>Part 6: The troubleshooting checklist</h2>
<p>When "nothing works", these commands find the cause in minutes. Run them in this order on the domain controller:</p>
[[term title="DC01 - health check in order"]]
C:\> dcdiag /q
C:\> repadmin /replsummary
Source DSA          largest delta    fails/total %%   error
 DC01                      05m:01s    0 /   5    0
 DC02                      04m:47s    0 /   5    0
PS C:\> Get-Service adws, kdc, netlogon, dns, dhcpserver, w32time | Format-Table Name, Status
Name       Status
----       ------
adws       Running
dhcpserver Running
dns        Running
kdc        Running
netlogon   Running
w32time    Running
C:\> w32tm /monitor /domain:office.local
DC01.office.local[192.168.10.10:123]:
    ICMP: 0ms delay
    NTP: +0.0000000s offset from DC01.office.local
PS C:\> Get-Volume | Where-Object DriveLetter | Format-Table DriveLetter, @{n='FreeGB';e={[math]::Round($_.SizeRemaining/1GB)}}
DriveLetter FreeGB
----------- ------
C               58
[[/term]]
<div class="table-wrap"><table>
  <tr><th>Symptom</th><th>First check</th></tr>
  <tr><td>Users cannot log in, "domain not available"</td><td>PC DNS points to the DC? <code>nltest /dsgetdc</code></td></tr>
  <tr><td>Changes on one DC do not appear on the other</td><td><code>repadmin /replsummary</code>, firewall between sites</td></tr>
  <tr><td>Kerberos errors, random login failures</td><td>Time: <code>w32tm /monitor</code> (more than 5 minutes difference breaks Kerberos)</td></tr>
  <tr><td>Group Policy not applying</td><td><code>gpresult /h</code>, object in the right OU, <code>dcdiag /test:sysvolcheck</code></td></tr>
  <tr><td>Microsoft 365 password not updated</td><td>Entra Connect: <code>Start-ADSyncSyncCycle</code>, Synchronization Service Manager errors</td></tr>
</table></div>

<p class="muted">Screens in this post are drawn illustrations of the Windows and Microsoft Entra tools, made to show where to click. Microsoft renames products often; the names here are current at the time of writing.</p>
HTML,
];
