<?php
return [
    'title'   => 'Windows Server Lab 2: DHCP and DNS for an office network',
    'cat'     => 'windows',
    'date'    => '2026-10-05',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/windows-server-dhcp-dns-office.svg',
    'summary' => 'Move DHCP from the cheap ISP router to Windows Server, reserve addresses for printers, and give internal servers friendly names like erp.office.local.',
    'body'    => <<<'HTML'
<p class="lead">In many offices the ISP router hands out addresses and nobody knows which PC has which IP. Moving DHCP and DNS to the domain controller gives you one place to see every device, fixed addresses for printers and easy names for internal systems.</p>

<div class="table-wrap"><table>
  <tr><th>Item</th><th>Value</th></tr>
  <tr><td>DHCP and DNS server</td><td>DC01, 192.168.10.10</td></tr>
  <tr><td>Gateway</td><td>192.168.10.1</td></tr>
  <tr><td>DHCP range</td><td>192.168.10.100 – 192.168.10.200, 8-day lease</td></tr>
  <tr><td>Printer reservation</td><td>192.168.10.150</td></tr>
  <tr><td>ERP server</td><td>192.168.10.20, erp.office.local</td></tr>
</table></div>

<div class="warn"><strong>Before you start:</strong> switch off DHCP on the ISP router. Two DHCP servers on one network give random, broken settings to PCs.</div>

<h2>Step 1: Install and authorise DHCP</h2>
<p>In a domain, a Windows DHCP server only hands out addresses after it is authorised in Active Directory. This protects against rogue DHCP servers.</p>
[[term title="DC01 - install DHCP"]]
PS C:\> Install-WindowsFeature DHCP -IncludeManagementTools
PS C:\> netsh dhcp add securitygroups
PS C:\> Restart-Service dhcpserver
PS C:\> Add-DhcpServerInDC -DnsName dc01.office.local -IPAddress 192.168.10.10
PS C:\> Get-DhcpServerInDC
IPAddress            DnsName
---------            -------
192.168.10.10        dc01.office.local
[[/term]]

<h2>Step 2: Scope, options and a reservation</h2>
[[term title="DC01 - scope and reservation"]]
PS C:\> Add-DhcpServerv4Scope -Name "Office LAN" -StartRange 192.168.10.100 -EndRange 192.168.10.200 -SubnetMask 255.255.255.0 -LeaseDuration 8.00:00:00
PS C:\> Set-DhcpServerv4OptionValue -ScopeId 192.168.10.0 -Router 192.168.10.1 -DnsServer 192.168.10.10 -DnsDomain office.local
PS C:\> Add-DhcpServerv4Reservation -ScopeId 192.168.10.0 -IPAddress 192.168.10.150 -ClientId "00-15-5D-0A-1B-2C" -Name "Printer-Accounts" -Description "HP LaserJet, Accounts room"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/05-dhcp-new-scope.svg" alt="GUI way: <strong>Tools → DHCP</strong>, right-click <strong>IPv4 → New Scope...</strong> and enter the range." loading="lazy"><figcaption>GUI way: <strong>Tools → DHCP</strong>, right-click <strong>IPv4 → New Scope...</strong> and enter the range.</figcaption></figure>
<p>Reserve printers, IP phones and CCTV recorders instead of typing static IPs on each device. If you ever change the gateway or DNS, every device picks it up automatically.</p>

<h2>Step 3: DNS records for internal servers</h2>
<p>The forward zone office.local was created with the domain. Add a reverse zone so IP addresses resolve back to names, then add records.</p>
[[term title="DC01 - DNS zone and records"]]
PS C:\> Add-DnsServerPrimaryZone -NetworkId "192.168.10.0/24" -ReplicationScope Domain
PS C:\> Add-DnsServerResourceRecordA -ZoneName office.local -Name erp -IPv4Address 192.168.10.20 -CreatePtr
PS C:\> Add-DnsServerResourceRecordCName -ZoneName office.local -Name intranet -HostNameAlias erp.office.local
PS C:\> Set-DnsServerForwarder -IPAddress 8.8.8.8, 1.1.1.1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/06-dns-new-host.svg" alt="GUI way: <strong>Tools → DNS</strong>, right-click the zone <em>office.local</em> → <strong>New Host (A or AAAA)...</strong>" loading="lazy"><figcaption>GUI way: <strong>Tools → DNS</strong>, right-click the zone <em>office.local</em> → <strong>New Host (A or AAAA)...</strong></figcaption></figure>
<p>Forwarders send internet lookups to public DNS servers. Your server answers for office.local itself and forwards everything else.</p>

<h2>Step 4: Clean up old records</h2>
<p>Laptops change IP addresses and leave stale DNS records behind. Turn on scavenging so old records are removed automatically.</p>
[[term title="DC01 - DNS scavenging"]]
PS C:\> Set-DnsServerScavenging -ScavengingState $true -RefreshInterval 7.00:00:00 -NoRefreshInterval 7.00:00:00 -ScavengingInterval 7.00:00:00 -ApplyOnAllZones
[[/term]]

<h2>Verify from a client</h2>
[[term title="PC - renew and test names"]]
C:\> ipconfig /release
C:\> ipconfig /renew
C:\> ipconfig /all
   DHCP Server . . . . . . . . . . . : 192.168.10.10
   IPv4 Address. . . . . . . . . . . : 192.168.10.100(Preferred)
   DNS Servers . . . . . . . . . . . : 192.168.10.10
C:\> nslookup intranet
Server:  dc01.office.local
Address:  192.168.10.10

Name:    erp.office.local
Address:  192.168.10.20
Aliases:  intranet.office.local
[[/term]]
[[term title="DC01 - who has which address"]]
PS C:\> Get-DhcpServerv4Lease -ScopeId 192.168.10.0 | Select-Object IPAddress, HostName, AddressState
IPAddress       HostName                AddressState
---------       --------                ------------
192.168.10.100  PC-ACC01.office.local   Active
192.168.10.101  LT-SALES01.office.local Active
192.168.10.150  Printer-Accounts        ActiveReservation
[[/term]]

<h2>Office checklist</h2>
<ul class="checklist">
  <li>Keep about 20 percent of the scope free so new devices always get an address.</li>
  <li>For two DHCP servers, use <code>Add-DhcpServerv4Failover</code> instead of two separate scopes.</li>
  <li>Document every reservation with a clear name and description.</li>
</ul>
<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click. They can look slightly different between Windows Server 2019, 2022 and 2025.</p>
HTML,
];
