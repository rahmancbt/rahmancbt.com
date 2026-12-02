<?php
return [
    'title'   => 'Windows Server Lab 20: DFS Namespaces ও Replication – একক \\\\company\\share Path',
    'cat'     => 'windows',
    'date'    => '2026-12-12',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/windows-server-lab-20-dfs.svg',
    'diagram' => false,
    'summary' => 'DFS দিয়ে একটা unified, redundant file access: DFS Namespace (domain-based) দিয়ে একক \\\\company\\data path, একাধিক folder target, DFS Replication (DFS-R) দিয়ে server-এর মধ্যে sync, referral ordering ও failover – একটা path, অনেক server।',
    'lab'     => <<<'LAB'
@overview
Share বাড়লে user-দের \\\\server1\\x, \\\\server2\\y মনে রাখা কঠিন এবং একটা server down হলে access বন্ধ। **DFS** একটা logical path দেয় এবং **DFS-R** copy sync রাখে।

@scenario
\\\\office.local\\data namespace-এ company share; HQ ও branch দুই server-এ folder target, DFS-R দিয়ে sync, এবং referral দিয়ে user কাছের server পায়।

@objectives
- DFS Namespace (domain-based)
- Folder ও folder target
- DFS Replication
- Referral ordering ও failover
- Verification

@requirements
- FS01 (HQ), FS02 (Branch), DC01
- DFS role

@topology
\\\\office.local\\data → \Projects → target FS01 ও FS02 (DFS-R sync)।

@step DFS Namespace
#purpose
একটা মনে রাখার মতো path।
#config
[[term title="FS01 - namespace"]]
PS C:\> Install-WindowsFeature FS-DFS-Namespace,FS-DFS-Replication -IncludeManagementTools
PS C:\> New-DfsnRoot -TargetPath "\\FS01\data" -Type DomainV2 -Path "\\office.local\data"
[[/term]]
#explain
**Domain-based** namespace (`\\domain\...`) multiple namespace server ও AD-integration দেয় (standalone `\\server\...` নয়)। User শুধু `\\office.local\data` জানে।
#expected
Namespace তৈরি।

@step Folder ও target
#purpose
এক folder-কে একাধিক server-এ map।
#config
[[term title="FS01 - folder targets"]]
PS C:\> New-DfsnFolder -Path "\\office.local\data\Projects" -TargetPath "\\FS01\Projects"
PS C:\> New-DfsnFolderTarget -Path "\\office.local\data\Projects" -TargetPath "\\FS02\Projects"
[[/term]]
#explain
`\data\Projects`-এর দুই target (FS01, FS02)। User এক path পায়; DFS তাকে একটা available/কাছের target-এ পাঠায় (referral)।
#expected
এক path, দুই target।

@step DFS Replication
#purpose
দুই target-এর content এক রাখা।
#config
[[term title="FS01 - DFS-R"]]
PS C:\> New-DfsReplicationGroup -GroupName "Projects-RG"
PS C:\> Add-DfsrMember -GroupName "Projects-RG" -ComputerName FS01,FS02
PS C:\> Add-DfsrConnection -GroupName "Projects-RG" -SourceComputerName FS01 -DestinationComputerName FS02
PS C:\> New-DfsReplicatedFolder -GroupName "Projects-RG" -FolderName "Projects"
PS C:\> Set-DfsrMembership -GroupName "Projects-RG" -FolderName "Projects" -ComputerName FS01 -ContentPath "C:\Projects" -PrimaryMember $true -Force
[[/term]]
#explain
DFS-R শুধু বদলানো block replicate করে (RDC) → WAN-সাশ্রয়ী। একটা primary member প্রথম sync-এর authoritative copy। **একই folder-এ DFS-R ও roaming/DB একসাথে নয়** (conflict)।
#expected
দুই server sync।

@step Referral ও failover
#purpose
User কাছের/available target পায়, একটা down হলে অন্যটি।
#config
[[term title="FS01 - referral"]]
PS C:\> Set-DfsnFolderTarget -Path "\\office.local\data\Projects" -TargetPath "\\FS02\Projects" -ReferralPriorityClass GlobalLow
# Namespace properties: "Exclude targets outside of client's site" (cost-aware)
[[/term]]
#explain
Referral ordering (site cost / priority) client-কে কাছের target-এ পাঠায়; target down হলে DFS পরের target দেয় (failover) — user-এর path বদলায় না।
#expected
Site-aware access ও failover।

@verify
[[term title="verify"]]
PS C:\> Get-DfsnFolderTarget -Path "\\office.local\data\Projects"
PS C:\> dfsrdiag ReplicationState
PS C:\> Get-DfsrBacklog -GroupName "Projects-RG" -FolderName "Projects" -SourceComputerName FS01 -DestinationComputerName FS02
[[/term]]
**Lab সফল যদি:** `\\office.local\data\Projects` খোলে, দুই server sync, একটা down হলেও access চলে।

@trouble
Problem | Possible Cause | Solution
Path খোলে না | namespace/target | DfsnFolderTarget, server online
Sync হয় না | DFS-R/backlog | dfsrdiag, firewall (RPC)
Conflict file | দুই পাশে একই file edit | last-writer, conflict folder
ভুল site target | referral | site cost, exclude outside site

@summary
DFS Namespace, folder target, DFS-R replication ও referral/failover দিয়ে একটা unified, redundant file access বানানো শিখলাম – এক path, অনেক server।

@outcomes
- DFS Namespace বানাতে পারবেন
- DFS-R দিয়ে sync করবেন
- Referral ও failover configure করবেন

@practice
- তৃতীয় target (FS03) যোগ করুন।
- FS01 down করে failover দেখুন।
- DFS-R backlog monitor করুন।

@seo
description: Windows Server Lab 20 বাংলায়: DFS Namespaces, folder target, DFS Replication (DFS-R), referral ও failover – unified redundant file access।
keywords: dfs namespace bangla, dfs replication, dfs-r, folder target, referral failover, file server
LAB,
];
