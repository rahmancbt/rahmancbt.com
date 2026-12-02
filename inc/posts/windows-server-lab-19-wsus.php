<?php
return [
    'title'   => 'Windows Server Lab 19: WSUS – Windows Update Management, Group ও Approval',
    'cat'     => 'windows',
    'date'    => '2026-12-11',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows-server-lab-19-wsus.svg',
    'diagram' => false,
    'summary' => 'Windows Server Update Services: WSUS install ও sync (product/classification), computer group (pilot/production), GPO দিয়ে client-কে WSUS-এ পাঠানো, approval workflow (pilot আগে), এবং report – bandwidth বাঁচিয়ে নিয়ন্ত্রিত update।',
    'lab'     => <<<'LAB'
@overview
প্রতিটা PC আলাদা করে Microsoft থেকে update নামালে bandwidth নষ্ট ও অনিয়ন্ত্রিত। **WSUS** কেন্দ্রীয়ভাবে update এনে, test করে, নিয়ন্ত্রিতভাবে বিলায়।

@scenario
WSUS01 Microsoft থেকে sync করবে; একটা pilot group-এ আগে approve করে test, তারপর production-এ — GPO দিয়ে client WSUS-এ পাঠিয়ে।

@objectives
- WSUS install ও sync
- Product ও classification
- Computer group
- GPO (client targeting)
- Approval ও report

@requirements
- WSUS01 (disk জায়গা বেশি), DC01, কিছু client

@topology
Microsoft Update → WSUS01 → (approve) pilot → production।

@step WSUS install ও sync
#purpose
Update source ও কী কী আনবে।
#config
[[term title="WSUS01 - install"]]
PS C:\> Install-WindowsFeature UpdateServices -IncludeManagementTools
PS C:\> & "C:\Program Files\Update Services\Tools\wsusutil.exe" postinstall CONTENT_DIR=D:\WSUS
# wsus console: Products and Classifications:
#   Products: Windows 11, Windows Server 2022
#   Classifications: Critical, Security, Definition Updates (Feature Updates সাবধানে)
#   Sync schedule: দৈনিক
[[/term]]
#explain
Post-install-এ content directory (অনেক GB) দিন। শুধু দরকারি product/classification বাছুন — নইলে বিশাল download। Sync metadata (+content) আনে।
#expected
WSUS synced।

@step Computer group ও GPO
#purpose
Client-কে WSUS-এ পাঠানো ও phased rollout।
#config
[[term title="GPO - point to WSUS"]]
# WSUS console > Computers: "Pilot" ও "Production" group
# Client-side targeting enable (Options)
# GPO: Computer > Admin Templates > Windows Components > Windows Update:
#   "Specify intranet Microsoft update service location" = http://WSUS01:8530
#   "Enable client-side targeting" = Pilot (বা Production)
PS C:\> gpupdate /force ; wuauclt /reportnow   # বা Start-Service wuauserv
[[/term]]
#explain
GPO client-কে WSUS-এর দিকে পাঠায় এবং **client-side targeting** দিয়ে নিজে নিজে সঠিক group-এ বসে — admin হাতে সরাতে হয় না।
#expected
Client WSUS console-এ group-সহ আসে।

@step Approval workflow
#purpose
Test করে তবে production-এ — ভাঙা update থেকে রক্ষা।
#config
[[term title="WSUS - approve"]]
# console > Updates: নতুন security update
#   right-click > Approve > Pilot = Install
# pilot-এ কয়েকদিন test, সব ঠিক থাকলে:
#   Approve > Production = Install
# খারাপ update: Decline / Approve for Removal
[[/term]]
#explain
Pilot group-এ আগে approve → কয়েকদিন test → production। এই phased approach একটা খারাপ patch পুরো অফিসকে ভাঙা থেকে বাঁচায়।
#expected
Phased, নিয়ন্ত্রিত rollout।

@step Report
#purpose
কে update পেয়েছে, কে fail।
#config
[[term title="WSUS - report"]]
# console > Reports > Update Status / Computer Status
# (Report Viewer runtime লাগে)
PS C:\> Get-WsusComputer | Format-Table FullDomainName, LastSyncTime, LastReportedStatusTime
[[/term]]
#explain
Report compliance দেখায় — কোন machine pending/failed/needed। Fail হলে ঐ client-এ troubleshoot (wuauclt/SoftwareDistribution reset)।
#expected
Compliance report।

@verify
[[term title="verify"]]
PS C:\> Get-WsusServer | Get-WsusComputer | Group-Object -Property # status
# client-এ: Settings > Windows Update → "managed by your organization"
[[/term]]
**Lab সফল যদি:** client WSUS থেকে update পায়, pilot আগে, production পরে, report compliance দেখায়।

@trouble
Problem | Possible Cause | Solution
Client আসে না | GPO/targeting | WSUS URL, client-side targeting, wuauclt
Disk ভরে যায় | সব product/class | শুধু দরকারি, cleanup wizard
Update install হয় না | approval/group | সঠিক group-এ Install approve
Report খালি | Report Viewer | runtime install, reportnow

@summary
WSUS install/sync, product/classification, computer group, GPO targeting ও approval workflow দিয়ে bandwidth-সাশ্রয়ী, নিয়ন্ত্রিত ও নিরাপদ Windows update management শিখলাম।

@outcomes
- WSUS সেটআপ ও sync করতে পারবেন
- Phased approval করবেন
- Update compliance report করবেন

@practice
- একটা auto-approval rule (শুধু Definition Updates) বানান।
- WSUS cleanup wizard চালান।
- একটা fail-করা client troubleshoot করুন।

@seo
description: Windows Server Lab 19 বাংলায়: WSUS install, sync, computer group, GPO client targeting, approval workflow ও report – Windows update management।
keywords: wsus bangla, windows update management, wsus gpo, client side targeting, update approval, patch management
LAB,
];
