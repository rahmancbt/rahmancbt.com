<?php
return [
    'title'   => 'Windows Server Lab 13: Advanced DNS – Zones, Forwarders, Conditional Forwarders, DNSSEC ও Scavenging',
    'cat'     => 'windows',
    'date'    => '2026-12-05',
    'level'   => 'Intermediate to advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows-server-lab-13-dns-advanced.svg',
    'diagram' => false,
    'summary' => 'AD DNS-কে production-ready করা: forward/reverse zone, forwarder ও conditional forwarder, secondary zone ও zone transfer, aging/scavenging দিয়ে পুরনো record পরিষ্কার, এবং DNSSEC signing – PowerShell ও GUI দুটোতেই।',
    'lab'     => <<<'LAB'
@overview
DNS না চললে AD, login, mail কিছুই চলে না। Lab 2-এর basic DNS-এর পরে এখানে forwarder, conditional forwarder, scavenging ও DNSSEC।

@scenario
office.local domain-এ internet resolution-এর জন্য forwarder, একটা partner domain-এর জন্য conditional forwarder, একটা secondary DNS, এবং stale record পরিষ্কারে scavenging সেট করবেন।

@objectives
- Forward/reverse zone
- Forwarder ও conditional forwarder
- Secondary zone ও transfer
- Aging/scavenging
- DNSSEC ধারণা

@requirements
- DC01 (AD-integrated DNS), একটা secondary DNS server
- Windows Server 2022

@topology
DC01 (primary) ⇄ DNS02 (secondary); DC01 → internet forwarder।

@table
Item | Value
Domain | office.local
Forwarder | 8.8.8.8, 1.1.1.1
Conditional | partner.com → 10.20.0.5
Scavenging | 7-day no-refresh/refresh

@step Forwarder ও conditional forwarder
#purpose
Internal DNS না জানা নাম কোথায় জিজ্ঞেস করবে।
#config
[[term title="DC01 - forwarders"]]
PS C:\> Set-DnsServerForwarder -IPAddress 8.8.8.8,1.1.1.1
PS C:\> Add-DnsServerConditionalForwarderZone -Name "partner.com" -MasterServers 10.20.0.5
PS C:\> Get-DnsServerForwarder
[[/term]]
#explain
- **Forwarder**: সব unknown query internet resolver-এ পাঠায়।
- **Conditional forwarder**: শুধু নির্দিষ্ট domain (partner.com) নির্দিষ্ট server-এ — partnership/hybrid-এ দরকারি।
#expected
Internet ও partner নাম resolve হয়।

@step Reverse zone ও records
#purpose
IP → নাম (PTR) ও পরিষ্কার record।
#config
[[term title="DC01 - reverse zone"]]
PS C:\> Add-DnsServerPrimaryZone -NetworkId "192.168.10.0/24" -ReplicationScope Domain
PS C:\> Add-DnsServerResourceRecordA -ZoneName office.local -Name erp -IPv4Address 192.168.10.20 -CreatePtr
[[/term]]
#explain
Reverse zone PTR record রাখে (mail, logging, troubleshooting-এ লাগে)। `-CreatePtr` A ও PTR একসাথে বানায়।
#expected
Forward ও reverse resolution।

@step Secondary zone ও transfer
#purpose
DNS redundancy।
#config
[[term title="DC01/DNS02 - secondary"]]
# DC01-এ transfer অনুমতি:
PS C:\> Set-DnsServerPrimaryZone -Name office.local -SecureSecondaries TransferToZone
# DNS02-এ secondary:
PS C:\> Add-DnsServerSecondaryZone -Name office.local -ZoneFile "office.local.dns" -MasterServers 192.168.10.10
[[/term]]
#explain
Secondary zone read-only copy রাখে; primary down হলেও resolution চলে। AD-integrated zone সব DC-তে এমনিতেই replicate হয় (secondary মূলত non-DC/partner-এর জন্য)।
#expected
Zone transfer সফল।

@step Scavenging ও DNSSEC
#purpose
Stale record পরিষ্কার ও DNS প্রমাণীকরণ।
#config
[[term title="DC01 - scavenging + dnssec"]]
PS C:\> Set-DnsServerScavenging -ScavengingState $true -RefreshInterval 7.00:00:00 -NoRefreshInterval 7.00:00:00 -ApplyOnAllZones
PS C:\> Set-DnsServerZoneAging office.local -Aging $true
# DNSSEC sign (GUI: DNS > zone > DNSSEC > Sign the Zone):
PS C:\> Invoke-DnsServerZoneSign -ZoneName office.local -SignWithDefault
[[/term]]
#explain
- **Scavenging** aging-সক্ষম dynamic record পুরনো হলে মুছে ফেলে (DHCP client বদলালে stale A record জমে)।
- **DNSSEC** zone signed করে — resolver cryptographically যাচাই করে (spoofing রোধ)।
#expected
Stale record মোছে, zone signed।

@verify
[[term title="verify"]]
PS C:\> Resolve-DnsName www.microsoft.com -Server 192.168.10.10
PS C:\> Resolve-DnsName erp.office.local
PS C:\> Get-DnsServerScavenging
[[/term]]
**Lab সফল যদি:** internal/external/partner সব resolve হয়, scavenging চালু, zone signed।

@trouble
Problem | Possible Cause | Solution
Internet resolve হয় না | forwarder/root hints | forwarder সেট, firewall UDP 53
Conditional কাজ করে না | master server ভুল | partner DNS IP মিলান
Scavenging মোছে না | aging off | zone ও server দুটোতেই aging
Zone transfer fail | SecureSecondaries | transfer অনুমতি দিন

@summary
Forwarder, conditional forwarder, reverse zone, secondary zone, scavenging ও DNSSEC configure করে একটা নির্ভরযোগ্য, পরিচ্ছন্ন ও নিরাপদ DNS infrastructure বানানো শিখলাম।

@outcomes
- Forwarder ও conditional forwarder সেট করতে পারবেন
- Scavenging দিয়ে DNS পরিষ্কার রাখবেন
- DNSSEC-এর উদ্দেশ্য বুঝবেন

@practice
- একটা দ্বিতীয় conditional forwarder যোগ করুন।
- একটা stale record বানিয়ে scavenging-এ মোছা দেখুন।
- reverse zone-এ PTR যাচাই করুন।

@seo
description: Windows Server Lab 13 বাংলায়: advanced DNS, forwarder, conditional forwarder, reverse/secondary zone, scavenging ও DNSSEC – PowerShell দিয়ে।
keywords: windows dns advanced bangla, conditional forwarder, dns scavenging, dnssec, secondary zone, powershell dns
LAB,
];
