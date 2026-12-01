<?php
return [
    'title'   => 'Windows Server Lab 2: Office Network-এর জন্য DHCP ও DNS Server Configuration',
    'cat'     => 'windows',
    'date'    => '2026-10-05',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/windows-server-dhcp-dns-office.svg',
    'summary' => 'ISP router-এর বদলে Windows Server থেকে DHCP দেওয়া, printer-এর জন্য reservation, internal server-এর জন্য erp.office.local-এর মতো সহজ নাম, forwarder ও scavenging।',
    'lab'     => <<<'LAB'
@overview
অনেক office-এ ISP router IP দেয় এবং কেউ জানে না কোন PC কোন IP পেয়েছে। DHCP ও DNS domain controller-এ নিলে এক জায়গায় সব device দেখা যায়, printer-এর IP স্থির থাকে, আর internal system সহজ নামে খোলা যায়।

@scenario
Lab 1-এর office.local domain চালু আছে। সমস্যা: printer-এর IP মাঝে মাঝে বদলে যায় এবং সবার print বন্ধ হয়; staff ERP server-এ ঢুকতে IP মনে রাখে (192.168.10.20)। IT admin চান DC01-এ DHCP চালু করে printer-কে fixed IP দিতে এবং ERP-কে **erp.office.local** নামে খুলতে।

@objectives
- DHCP role install ও Active Directory-তে authorize করা
- DHCP scope, option ও reservation তৈরি করা
- DNS reverse zone, A record ও CNAME তৈরি করা
- DNS forwarder সেট করা
- DNS scavenging চালু করা
- Client থেকে verify করা

@requirements
- Lab 1-এর DC01 (office.local)
- Client PC domain-joined
- Printer বা অন্য device (reservation-এর জন্য MAC address)
> warn: শুরু করার আগে ISP router-এর DHCP বন্ধ করুন। এক network-এ দুটো DHCP server থাকলে PC-গুলো এলোমেলো, ভুল setting পায়।

@topology
DC01 (DHCP + DNS), gateway router, ERP server, printer ও PC সবাই office switch-এ, একই LAN 192.168.10.0/24-এ।

@table
Item | Value | Notes
DHCP ও DNS server | DC01, 192.168.10.10 | Domain controller
Gateway | 192.168.10.1 | Router
DHCP range | 192.168.10.100 – 192.168.10.200 | 8 দিনের lease
Printer reservation | 192.168.10.150 | MAC 00-15-5D-0A-1B-2C
ERP server | 192.168.10.20 | erp.office.local, alias intranet

@step DHCP install ও authorize করা
#purpose
Domain-এ Windows DHCP server কাজ শুরু করে শুধু AD-তে **authorize** হলে; এতে অননুমোদিত (rogue) DHCP server আটকায়।
#config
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
#explain
- `netsh dhcp add securitygroups` → DHCP Administrators ও Users group তৈরি করে।
- `Add-DhcpServerInDC` → AD-তে authorize।
#expected
`Get-DhcpServerInDC`-এ DC01।

@step Scope, option ও reservation তৈরি করা
#purpose
Scope ঠিক করে কোন range থেকে IP যাবে; option দিয়ে gateway ও DNS; reservation দিয়ে printer সবসময় একই IP পায়।
#config
[[term title="DC01 - scope and reservation"]]
PS C:\> Add-DhcpServerv4Scope -Name "Office LAN" -StartRange 192.168.10.100 -EndRange 192.168.10.200 -SubnetMask 255.255.255.0 -LeaseDuration 8.00:00:00
PS C:\> Set-DhcpServerv4OptionValue -ScopeId 192.168.10.0 -Router 192.168.10.1 -DnsServer 192.168.10.10 -DnsDomain office.local
PS C:\> Add-DhcpServerv4Reservation -ScopeId 192.168.10.0 -IPAddress 192.168.10.150 -ClientId "00-15-5D-0A-1B-2C" -Name "Printer-Accounts" -Description "HP LaserJet, Accounts room"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/05-dhcp-new-scope.svg" alt="DHCP console: New Scope Wizard, IP address range" loading="lazy"><figcaption>GUI: <strong>Tools → DHCP</strong>, <strong>IPv4</strong>-এ right-click → <strong>New Scope...</strong></figcaption></figure>
#explain
- `LeaseDuration 8.00:00:00` → ৮ দিন।
- `-DnsServer 192.168.10.10` → PC-গুলো DC-কে DNS হিসেবে পাবে, domain join ও login-এর জন্য জরুরি।
- Reservation → printer-এ static IP না দিয়ে DHCP-তেই fixed IP; gateway বদলালেও printer নিজে থেকে নতুন setting পাবে।
#expected
Scope active এবং reservation তালিকায়।

@step DNS reverse zone ও record তৈরি করা
#purpose
Forward zone (office.local) domain-এর সাথেই তৈরি হয়েছে। Reverse zone IP থেকে নাম বের করে (troubleshooting-এ কাজে লাগে)। A record দিয়ে ERP-র নাম, CNAME দিয়ে বিকল্প নাম।
#config
[[term title="DC01 - DNS zone and records"]]
PS C:\> Add-DnsServerPrimaryZone -NetworkId "192.168.10.0/24" -ReplicationScope Domain
PS C:\> Add-DnsServerResourceRecordA -ZoneName office.local -Name erp -IPv4Address 192.168.10.20 -CreatePtr
PS C:\> Add-DnsServerResourceRecordCName -ZoneName office.local -Name intranet -HostNameAlias erp.office.local
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/06-dns-new-host.svg" alt="DNS Manager: New Host record" loading="lazy"><figcaption>GUI: <strong>Tools → DNS</strong>, zone <em>office.local</em>-এ right-click → <strong>New Host (A or AAAA)...</strong></figcaption></figure>
#explain
- `-CreatePtr` → reverse zone-এ PTR record একসাথে।
- CNAME `intranet` → erp.office.local-এর alias।
#expected
DNS Manager-এ erp (Host A) ও intranet (Alias)।

@step DNS forwarder সেট করা
#purpose
DC office.local-এর প্রশ্নের উত্তর নিজে দেয়; google.com-এর মতো internet নাম public DNS-এ forward করে।
#config
[[term title="DC01 - forwarders"]]
PS C:\> Set-DnsServerForwarder -IPAddress 8.8.8.8, 1.1.1.1
[[/term]]
#explain
Forwarder না থাকলেও root hints দিয়ে কাজ করে, কিন্তু forwarder দ্রুত ও নির্ভরযোগ্য।
#expected
PC থেকে internet site খুলবে।

@step DNS scavenging চালু করা
#purpose
Laptop-এর IP বদলালে পুরনো DNS record থেকে যায়; scavenging নিজে থেকে পুরনো record মুছে দেয়।
#config
[[term title="DC01 - DNS scavenging"]]
PS C:\> Set-DnsServerScavenging -ScavengingState $true -RefreshInterval 7.00:00:00 -NoRefreshInterval 7.00:00:00 -ScavengingInterval 7.00:00:00 -ApplyOnAllZones
[[/term]]
#explain
DHCP lease (৮ দিন)-এর সাথে মিলিয়ে ৭+৭ দিন; এর বেশি পুরনো dynamic record মুছবে।
#expected
Zone properties → Aging-এ scavenging চালু।

@verify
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
192.168.10.100  PC-ACC01.office.local   Active
192.168.10.150  Printer-Accounts        ActiveReservation
[[/term]]
**Lab সফল যদি:** PC DC01 থেকে IP পায়, printer 192.168.10.150 পায় এবং `intranet` নামে ERP খোলে।

@trouble
Problem | Possible Cause | Solution
PC IP পায় না | DHCP authorize হয়নি বা scope inactive | `Get-DhcpServerInDC`; scope activate
PC ISP router-এর IP পায় | Router-এর DHCP এখনো চালু | Router-এর DHCP বন্ধ করুন
Printer reservation পায় না | MAC address ভুল | Printer-এর config page থেকে MAC মিলিয়ে নিন
Internet নাম resolve হয় না | Forwarder বা internet নেই | Forwarder ও DC-র gateway check

@summary
আমরা DC01-এ DHCP install ও authorize করে scope, gateway/DNS option ও printer reservation দিয়েছি। DNS-এ reverse zone, A record, CNAME, forwarder আর scavenging সেট করেছি। এখন সব device এক জায়গা থেকে দেখা যায় এবং internal system সহজ নামে খোলে।

@outcomes
- Windows DHCP server configure ও authorize করতে পারবেন
- Scope option ও reservation ব্যবহার করতে পারবেন
- DNS zone ও record manage করতে পারবেন
- DHCP/DNS সমস্যা `ipconfig /all` ও `nslookup` দিয়ে ধরতে পারবেন

@practice
- দ্বিতীয় DC-তে `Add-DhcpServerv4Failover` দিয়ে DHCP failover বানান।
- Guest VLAN-এর জন্য আলাদা scope তৈরি করুন (router-এ DHCP relay লাগবে)।
- `mail` নামে একটা MX record যোগ করুন।

@seo
description: Windows Server DHCP ও DNS configuration বাংলায় step-by-step: scope, reservation, authorize, A record, CNAME, forwarder ও scavenging। Office network lab।
keywords: Windows Server DHCP, Windows DNS server, DHCP reservation, DNS forwarder, Windows Server বাংলা, office network
LAB,
];
