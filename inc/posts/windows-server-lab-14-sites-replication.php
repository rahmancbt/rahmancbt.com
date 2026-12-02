<?php
return [
    'title'   => 'Windows Server Lab 14: AD Sites, Replication ও RODC – Subnet, Site Link ও Branch Office',
    'cat'     => 'windows',
    'date'    => '2026-12-06',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/windows-server-lab-14-sites-replication.svg',
    'diagram' => false,
    'summary' => 'Multi-site AD: site ও subnet তৈরি, site link ও replication schedule/cost, inter-site vs intra-site replication, একটা branch-এ Read-Only Domain Controller (RODC) deploy এবং replication যাচাই (repadmin) – WAN-এ দক্ষ, নিরাপদ AD।',
    'lab'     => <<<'LAB'
@overview
একাধিক office-এ AD থাকলে replication traffic ও authentication path নিয়ন্ত্রণ দরকার। Site, subnet ও RODC দিয়ে branch দক্ষ ও নিরাপদ করা যায়।

@scenario
HQ-তে দুই DC, একটা branch। Site/subnet বানিয়ে branch user HQ নয়, কাছের DC-তে authenticate করবে; branch-এ RODC দেবেন।

@objectives
- Site ও subnet তৈরি
- Site link ও cost/schedule
- Intra vs inter-site replication
- RODC deploy
- repadmin দিয়ে যাচাই

@requirements
- DC01, DC02 (HQ), একটা branch server (RODC হবে)
- দুই subnet

@topology
Site HQ (DC01, DC02) ⇄ WAN ⇄ Site Branch (RODC)।

@step Site ও subnet
#purpose
Client কোন site-এ তা subnet দিয়ে ঠিক হয়; সঠিক site-এর DC-তে authenticate করে।
#config
[[term title="DC01 - sites"]]
PS C:\> New-ADReplicationSite -Name "Branch"
PS C:\> New-ADReplicationSubnet -Name "192.168.20.0/24" -Site "Branch"
PS C:\> New-ADReplicationSubnet -Name "192.168.10.0/24" -Site "Default-First-Site-Name"
[[/term]]
#explain
Subnet → site mapping client-কে কাছের DC-তে পাঠায় (WAN-এ HQ DC নয়)। GUI: Active Directory Sites and Services।
#expected
Site ও subnet তৈরি।

@step Site link ও replication
#purpose
Inter-site replication-এর path, cost ও সময়।
#config
[[term title="DC01 - site link"]]
PS C:\> New-ADReplicationSiteLink -Name "HQ-Branch" -SitesIncluded "Default-First-Site-Name","Branch" -Cost 100 -ReplicationFrequencyInMinutes 60
[[/term]]
#explain
- **Cost** কম = পছন্দের path (একাধিক link থাকলে)।
- **Frequency** inter-site replication কত ঘন ঘন (WAN বাঁচাতে)।
- Intra-site replication দ্রুত (প্রায় সাথে সাথে, compress নয়); inter-site scheduled ও compressed।
#expected
Site link ও schedule।

@step RODC deploy
#purpose
Branch-এ নিরাপদ (read-only) DC — চুরি হলেও password ঝুঁকি কম।
#config
[[term title="branch - RODC"]]
PS C:\> Install-WindowsFeature AD-Domain-Services -IncludeManagementTools
PS C:\> Install-ADDSDomainController -DomainName office.local -SiteName "Branch" -ReadOnlyReplica -Credential (Get-Credential) -InstallDns
# Password Replication Policy: শুধু branch user-এর password cache
[[/term]]
#explain
**RODC** read-only AD copy রাখে; by default কোনো password cache করে না (PRP দিয়ে শুধু branch user allow)। Branch-এ physical security কম হলে আদর্শ।
#expected
Branch-এ RODC।

@step Replication যাচাই
#purpose
সব DC sync আছে কিনা।
#config
[[term title="verify replication"]]
PS C:\> repadmin /replsummary
PS C:\> repadmin /showrepl
PS C:\> Get-ADReplicationPartnerMetadata -Target "DC01" | Format-Table Partner,LastReplicationSuccess
PS C:\> dcdiag /test:replications
[[/term]]
#explain
`repadmin /replsummary` সব partner-এর শেষ সফল replication দেখায়; fail হলে error। `dcdiag` DC health যাচাই।
#expected
সব replication সফল।

@verify
[[term title="verify"]]
PS C:\> nltest /dsgetsite        # client কোন site-এ
PS C:\> Get-ADDomainController -Filter * | Format-Table Name,Site,IsReadOnly
[[/term]]
**Lab সফল যদি:** branch client কাছের DC-তে authenticate করে, replication সফল, RODC read-only।

@trouble
Problem | Possible Cause | Solution
Client ভুল DC | subnet mapping নেই | subnet-কে site-এ assign
Replication fail | DNS/firewall/time | dcdiag, DNS, time sync
RODC password cache | PRP | PRP-তে branch user allow
Inter-site slow | cost/schedule | cost ও frequency tune

@summary
Site/subnet, site link cost/schedule, intra vs inter-site replication ও RODC deploy করে multi-site AD দক্ষ ও নিরাপদ করা এবং repadmin দিয়ে যাচাই শিখলাম।

@outcomes
- Site ও subnet configure করতে পারবেন
- Replication নিয়ন্ত্রণ করবেন
- RODC deploy করতে পারবেন

@practice
- একটা দ্বিতীয় branch site যোগ করুন।
- site link cost বদলে path পরিবর্তন দেখুন।
- repadmin দিয়ে একটা replication force করুন (`repadmin /syncall`)।

@seo
description: Windows Server Lab 14 বাংলায়: AD Sites and Services, subnet, site link, replication, RODC ও repadmin – multi-site Active Directory।
keywords: ad sites replication bangla, rodc, site link cost, repadmin, intersite replication, active directory
LAB,
];
