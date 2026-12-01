<?php
return [
    'title'   => 'Windows Server Lab 7: NIC teaming for load balancing and failover',
    'cat'     => 'windows',
    'date'    => '2026-11-26',
    'level'   => 'Intermediate',
    'time'    => '35 min lab',
    'image'   => '/images/blog/windows/19-new-nic-team.svg',
    'summary' => 'Join two network cards into one team so the server survives a cable or switch-port failure and shares traffic across both links, plus Switch Embedded Teaming for Hyper-V hosts.',
    'body'    => <<<'HTML'
<p class="lead">A file server or Hyper-V host with one network cable is one loose plug away from stopping the whole office. NIC teaming combines two or more adapters into one logical adapter: if one link fails, traffic moves to the other in about a second, and while both work the load is shared.</p>

<h2>Which teaming mode?</h2>
<div class="table-wrap"><table>
  <tr><th>Mode</th><th>Switch configuration</th><th>Use when</th></tr>
  <tr><td>Switch Independent</td><td>None</td><td>Most offices; adapters can go to two different switches</td></tr>
  <tr><td>LACP</td><td>EtherChannel/LACP on the switch</td><td>Both adapters on one switch (or a stack) and you want the switch to balance incoming traffic too</td></tr>
  <tr><td>Static</td><td>Static port-channel</td><td>Old switches without LACP</td></tr>
</table></div>
<p>Load balancing <strong>Dynamic</strong> is the recommended choice for almost every case.</p>

<div class="warn"><strong>Hyper-V hosts:</strong> on Windows Server 2022 and 2025, the classic LBFO team cannot be used for a Hyper-V virtual switch. Use <strong>Switch Embedded Teaming (SET)</strong>, shown in Part 2. LBFO teaming is still fine for normal servers.</div>

<h2>Part 1: LBFO team on a file server</h2>
<figure class="lab-fig"><img src="/images/blog/windows/18-local-server-nic-teaming.svg" alt="Server Manager Local Server with NIC Teaming Disabled link" loading="lazy"><figcaption>GUI way: <strong>Server Manager → Local Server</strong>, click <strong>Disabled</strong> next to <em>NIC Teaming</em>, then <strong>TASKS → New Team</strong>.</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/19-new-nic-team.svg" alt="New team dialog: team name, two adapters, Switch Independent, Dynamic" loading="lazy"><figcaption>Name the team, tick the two adapters, open <em>Additional properties</em> and choose <strong>Switch Independent</strong> and <strong>Dynamic</strong>.</figcaption></figure>
<p>The PowerShell way:</p>
[[term title="FS01 - create the team"]]
PS C:\> Get-NetAdapter | Format-Table Name, InterfaceDescription, Status, LinkSpeed
Name      InterfaceDescription                    Status LinkSpeed
----      --------------------                    ------ ---------
Ethernet0 Intel(R) Ethernet Connection I219-LM    Up     1 Gbps
Ethernet1 Intel(R) I210 Gigabit Network Connection Up     1 Gbps
PS C:\> New-NetLbfoTeam -Name "Team-LAN" -TeamMembers "Ethernet0","Ethernet1" -TeamingMode SwitchIndependent -LoadBalancingAlgorithm Dynamic -Confirm:$false
Name                   : Team-LAN
Members                : {Ethernet1, Ethernet0}
TeamingMode            : SwitchIndependent
LoadBalancingAlgorithm : Dynamic
Status                 : Up
[[/term]]
<p>The team appears as a new adapter called <em>Team-LAN</em>. Move the IP settings onto it:</p>
[[term title="FS01 - IP on the team"]]
PS C:\> New-NetIPAddress -InterfaceAlias "Team-LAN" -IPAddress 192.168.10.30 -PrefixLength 24 -DefaultGateway 192.168.10.1
PS C:\> Set-DnsClientServerAddress -InterfaceAlias "Team-LAN" -ServerAddresses 192.168.10.10
PS C:\> Get-NetLbfoTeamMember | Format-Table Name, Team, AdministrativeMode, OperationalStatus
Name      Team     AdministrativeMode OperationalStatus
----      ----     ------------------ -----------------
Ethernet0 Team-LAN Active             Active
Ethernet1 Team-LAN Active             Active
[[/term]]

<h3>LACP mode: configure the switch too</h3>
<p>If you choose <code>-TeamingMode Lacp</code>, both switch ports must be in an LACP port-channel (see CCNA Lab 8):</p>
[[term title="Cisco switch - LACP for the server"]]
SW1(config)# interface range g1/0/10 - 11
SW1(config-if-range)# description FS01 team
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 10
SW1(config-if-range)# channel-group 10 mode active
SW1(config-if-range)# end
[[/term]]

<h2>Test the failover</h2>
<p>Start a continuous ping from a PC, then pull one cable (or disable one adapter). You should lose at most one reply.</p>
[[term title="FS01 - simulate a cable failure"]]
PS C:\> Disable-NetAdapter -Name "Ethernet0" -Confirm:$false
PS C:\> Get-NetLbfoTeam | Format-Table Name, Status
Name     Status
----     ------
Team-LAN Degraded
PS C:\> Enable-NetAdapter -Name "Ethernet0"
[[/term]]
[[term title="PC-ACC01 - ping during the test"]]
C:\> ping -t 192.168.10.30
Reply from 192.168.10.30: bytes=32 time<1ms TTL=128
Reply from 192.168.10.30: bytes=32 time<1ms TTL=128
Request timed out.
Reply from 192.168.10.30: bytes=32 time<1ms TTL=128
Reply from 192.168.10.30: bytes=32 time<1ms TTL=128
[[/term]]
<p><em>Degraded</em> means the team still works with one member. Monitor this status: a degraded team gives no warning to users, so nobody notices until the second cable fails.</p>

<h2>Part 2: Switch Embedded Teaming on a Hyper-V host</h2>
<p>SET builds the team inside the Hyper-V virtual switch. All physical adapters must be the same model and speed.</p>
[[term title="HV01 - SET switch"]]
PS C:\> New-VMSwitch -Name "SET-Switch" -NetAdapterName "Ethernet0","Ethernet1" -EnableEmbeddedTeaming $true -AllowManagementOS $true
PS C:\> Set-VMSwitchTeam -Name "SET-Switch" -LoadBalancingAlgorithm Dynamic
PS C:\> Get-VMSwitchTeam -Name "SET-Switch" | Format-List Name, NetAdapterInterfaceDescription, TeamingMode, LoadBalancingAlgorithm
Name                           : SET-Switch
NetAdapterInterfaceDescription : {Intel(R) Ethernet 10G 2P X710, Intel(R) Ethernet 10G 2P X710 #2}
TeamingMode                    : SwitchIndependent
LoadBalancingAlgorithm         : Dynamic
[[/term]]

<ul class="checklist">
  <li>Connect team members to two different switches when you can; then a whole switch can fail.</li>
  <li>One team does not make one connection faster: a single file copy still uses one link. Many users together use both.</li>
  <li>Document which switch port each adapter uses.</li>
</ul>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
