<?php
return [
    'title'   => 'Windows Server Lab 10: Network troubleshooting, Event Viewer, SIEM and failover clustering',
    'cat'     => 'windows',
    'date'    => '2026-11-29',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/27-failover-cluster-roles.svg',
    'summary' => 'A step-by-step method for network problems, the security events every admin must know, forwarding logs to a SIEM, and a two-node failover cluster that keeps the file server running during maintenance.',
    'body'    => <<<'HTML'
<p class="lead">When a user says "the server is not working", the fastest admins follow the same order every time, read the logs instead of guessing, and design servers so one failure does not stop the office. This lab covers all three.</p>

<h2>Part 1: Network troubleshooting, layer by layer</h2>
<p>Work from the bottom up. Each command answers one question.</p>
[[term title="PC-ACC01 - the troubleshooting order"]]
C:\> ipconfig /all
   IPv4 Address. . . . . . . . . . . : 192.168.10.104(Preferred)
   Default Gateway . . . . . . . . . : 192.168.10.1
   DNS Servers . . . . . . . . . . . : 192.168.10.10
C:\> ping 192.168.10.1
Reply from 192.168.10.1: bytes=32 time<1ms TTL=255
PS C:\> Resolve-DnsName fs01.office.local
Name                Type   TTL   Section    IPAddress
----                ----   ---   -------    ---------
fs01.office.local   A      1200  Answer     192.168.10.30
PS C:\> Test-NetConnection fs01.office.local -Port 445
ComputerName     : fs01.office.local
RemoteAddress    : 192.168.10.30
RemotePort       : 445
TcpTestSucceeded : True
[[/term]]
<div class="table-wrap"><table>
  <tr><th>If this fails</th><th>The problem is</th></tr>
  <tr><td>ipconfig shows 169.254.x.x</td><td>No DHCP: cable, switch port, VLAN or DHCP server</td></tr>
  <tr><td>Ping to gateway</td><td>Local network: cable, switch, VLAN, IP settings</td></tr>
  <tr><td>Resolve-DnsName</td><td>DNS: wrong DNS server on the PC, or missing record</td></tr>
  <tr><td>Test-NetConnection port</td><td>Firewall, or the service is stopped on the server</td></tr>
</table></div>

<h3>Domain-specific checks</h3>
[[term title="PC-ACC01 - domain and trust checks"]]
C:\> nltest /dsgetdc:office.local
           DC: \\DC01.office.local
      Address: \\192.168.10.10
The command completed successfully
PS C:\> Test-ComputerSecureChannel
True
C:\> w32tm /query /status
Source: DC01.office.local
Last Successful Sync Time: 12/1/2026 9:58:12 AM
[[/term]]
<p>If <code>Test-ComputerSecureChannel</code> returns False ("the trust relationship between this workstation and the primary domain failed"), repair it with <code>Test-ComputerSecureChannel -Repair -Credential OFFICE\admin</code>. If the PC clock is more than 5 minutes off, Kerberos logons fail: fix time first.</p>

<h2>Part 2: Event Viewer: the events that matter</h2>
<figure class="lab-fig"><img src="/images/blog/windows/26-event-viewer-security.svg" alt="Event Viewer Security log with failed logon events 4625" loading="lazy"><figcaption><strong>Event Viewer → Windows Logs → Security → Filter Current Log...</strong> and enter the event IDs you need.</figcaption></figure>
<div class="table-wrap"><table>
  <tr><th>Event ID</th><th>Meaning</th></tr>
  <tr><td>4624 / 4625</td><td>Successful / failed logon</td></tr>
  <tr><td>4740</td><td>Account locked out (on the domain controller)</td></tr>
  <tr><td>4720 / 4726</td><td>User account created / deleted</td></tr>
  <tr><td>4728 / 4732</td><td>Member added to a security group</td></tr>
  <tr><td>4663 / 4660</td><td>File accessed / deleted (with auditing on)</td></tr>
  <tr><td>1102</td><td>Security log cleared: always investigate</td></tr>
</table></div>
<p>Find which computer keeps locking a user out, and which addresses are guessing passwords:</p>
[[term title="DC01 - lockouts and failed logons"]]
PS C:\> Get-WinEvent -FilterHashtable @{LogName='Security'; Id=4740} -MaxEvents 5 | ForEach-Object { [pscustomobject]@{Time=$_.TimeCreated; User=$_.Properties[0].Value; Computer=$_.Properties[1].Value} }
Time                 User   Computer
----                 ----   --------
12/1/2026 9:14:05 AM nusrat LT-HR02
PS C:\> Get-WinEvent -FilterHashtable @{LogName='Security'; Id=4625; StartTime=(Get-Date).AddHours(-24)} | ForEach-Object { $_.Properties[19].Value } | Group-Object | Sort-Object Count -Descending | Select-Object -First 3 Count, Name
Count Name
----- ----
  212 185.220.101.4
   14 192.168.10.118
    3 192.168.10.104
[[/term]]
<p>212 failures from one public address means something is exposed to the internet (often RDP). Close the port; publish RDS only through an RD Gateway.</p>

<h2>Part 3: Send logs to a SIEM</h2>
<p>Logs on each server are deleted when the log fills up, and an attacker can clear them. A SIEM collects them centrally, keeps them and raises alerts. Two common options:</p>
<h3>Option A: Windows Event Forwarding (built in)</h3>
[[term title="Collector LOG01 and every source server"]]
C:\> wecutil qc /q
C:\> winrm quickconfig -quiet
WinRM service is already running on this machine.
WinRM is already set up for remote management on this computer.
[[/term]]
<p>Then on LOG01: <em>Event Viewer → Subscriptions → Create Subscription</em>, source computer initiated, choose the domain computers group and the event IDs from the table above.</p>
<h3>Option B: Wazuh agent (open-source SIEM)</h3>
[[term title="DC01 - install the Wazuh agent"]]
C:\> msiexec /i wazuh-agent.msi /q WAZUH_MANAGER="192.168.10.60" WAZUH_AGENT_GROUP="windows-servers"
C:\> NET START WazuhSvc
The Wazuh service was started successfully.
[[/term]]
<p>The agent ships Security, System and Application logs to the Wazuh manager, which already has rules for brute force, new admin accounts and log clearing.</p>

<h2>Part 4: Windows Server Failover Clustering</h2>
<p>Two servers (nodes) share storage. The file server role runs on one node; if it fails or you patch it, the role moves to the other node in seconds.</p>
<div class="table-wrap"><table>
  <tr><th>Item</th><th>Value</th></tr>
  <tr><td>Nodes</td><td>NODE1 192.168.10.51, NODE2 192.168.10.52</td></tr>
  <tr><td>Shared storage</td><td>iSCSI or SAN disk visible to both nodes</td></tr>
  <tr><td>Cluster name / IP</td><td>FS-CLUSTER, 192.168.10.60</td></tr>
  <tr><td>File server role</td><td>FS-Files, 192.168.10.61</td></tr>
  <tr><td>Witness</td><td>File share \\DC01\Witness$</td></tr>
</table></div>
[[term title="NODE1 - build the cluster"]]
PS C:\> Invoke-Command -ComputerName NODE1,NODE2 -ScriptBlock { Install-WindowsFeature Failover-Clustering, FS-FileServer -IncludeManagementTools }
PS C:\> Test-Cluster -Node NODE1,NODE2
Test Result:
HadUnselectedTests, ClusterConditionallyApproved
Test report file path: C:\Users\admin\AppData\Local\Temp\Validation Report 2026.12.01 At 10.20.13.htm
PS C:\> New-Cluster -Name FS-CLUSTER -Node NODE1,NODE2 -StaticAddress 192.168.10.60
Name
----
FS-CLUSTER
PS C:\> Set-ClusterQuorum -FileShareWitness \\DC01\Witness$
PS C:\> Add-ClusterFileServerRole -Name FS-Files -Storage "Cluster Disk 1" -StaticAddress 192.168.10.61
[[/term]]
<p>Read the validation report before going further; warnings about storage or networks must be fixed for a supported cluster.</p>

<h3>Move the role for maintenance</h3>
<figure class="lab-fig"><img src="/images/blog/windows/27-failover-cluster-roles.svg" alt="Failover Cluster Manager: Roles, FS-Files, Move" loading="lazy"><figcaption><strong>Failover Cluster Manager → Roles</strong>, select <em>FS-Files</em> → <strong>Move → Select Node</strong>.</figcaption></figure>
[[term title="NODE1 - move, drain and check"]]
PS C:\> Move-ClusterGroup -Name FS-Files -Node NODE2
Name     OwnerNode State
----     --------- -----
FS-Files NODE2     Online
PS C:\> Suspend-ClusterNode -Name NODE1 -Drain
PS C:\> Get-ClusterNode | Format-Table Name, State
Name  State
----  -----
NODE1 Paused
NODE2 Up
PS C:\> Resume-ClusterNode -Name NODE1 -Failback Immediate
[[/term]]
<p>Users connect to <code>\\FS-Files\Accounts</code>, never to a node name, so they do not notice the move.</p>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
