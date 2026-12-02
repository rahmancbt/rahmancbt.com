<?php
return [
    'title'   => 'Windows Server Lab 22: Failover Clustering ও High Availability – Quorum, CSV ও Clustered Role',
    'cat'     => 'windows',
    'date'    => '2026-12-14',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows-server-lab-22-failover-cluster.svg',
    'diagram' => false,
    'summary' => 'দুই node দিয়ে failover cluster: prerequisite ও validation, cluster তৈরি, quorum ও witness, Cluster Shared Volume (CSV), একটা highly available role (file server) এবং planned/unplanned failover test – একটা server fail করলেও সেবা চালু।',
    'lab'     => <<<'LAB'
@overview
গুরুত্বপূর্ণ সেবা (file, SQL, Hyper-V) একটা server-এ থাকলে সেটা fail করলে সব বন্ধ। **Failover cluster** কয়েকটা node-কে এক করে — একটা fail করলে role অন্যটিতে চলে যায়।

@scenario
Node1/Node2 ও shared storage (Lab 21-এর iSCSI) দিয়ে cluster বানিয়ে একটা highly available file server role চালু করবেন এবং failover test করবেন।

@objectives
- Prerequisite ও validation
- Cluster তৈরি
- Quorum ও witness
- CSV
- Clustered role ও failover

@requirements
- Node1, Node2 (একই domain, patch), shared storage (iSCSI LUN)
- Failover Clustering feature

@topology
Node1 + Node2 → shared storage (CSV, witness); client → \\\\Cluster\\share।

@step Prerequisite ও validation
#purpose
Cluster-এর আগে সব ঠিক আছে কিনা Microsoft-এর test।
#config
[[term title="Node1 - validate"]]
PS C:\> Install-WindowsFeature Failover-Clustering -IncludeManagementTools  # দুই node-এ
PS C:\> Test-Cluster -Node Node1,Node2
# report দেখুন: network, storage, inventory সব Passed
[[/term]]
#explain
`Test-Cluster` network, storage, OS version, time sync সব যাচাই করে। সব node একই patch level ও domain-এ হতে হবে। Validation pass না হলে cluster support পাওয়া যায় না।
#expected
Validation passed।

@step Cluster তৈরি ও quorum
#purpose
Cluster বানানো ও split-brain রোধ।
#config
[[term title="Node1 - create cluster"]]
PS C:\> New-Cluster -Name "Cluster1" -Node Node1,Node2 -StaticAddress 192.168.10.50
# Quorum witness (2-node-এ জরুরি):
PS C:\> Set-ClusterQuorum -Cluster Cluster1 -FileShareWitness "\\DC01\Witness"
# বা disk/cloud witness
[[/term]]
#explain
**Quorum** cluster-কে majority vote দিয়ে চালু রাখে (split-brain রোধ)। 2-node even — তাই একটা **witness** (file share/disk/cloud) যোগ করে odd vote বানাতে হয়, নইলে একটা node গেলে পুরো cluster down।
#expected
Cluster up, quorum সহ।

@step CSV
#purpose
সব node একসাথে একই volume পড়তে/লিখতে পারে।
#config
[[term title="Node1 - CSV"]]
PS C:\> Get-ClusterAvailableDisk | Add-ClusterDisk
PS C:\> Add-ClusterSharedVolume -Name "Cluster Disk 1"
# এখন C:\ClusterStorage\Volume1 সব node-এ দেখা যায়
[[/term]]
#explain
**CSV** একই LUN-কে সব node-এ simultaneously accessible করে (`C:\ClusterStorage\`) — Hyper-V/SOFS-এ VM/share যেকোনো node থেকে চলে, failover দ্রুত হয়।
#expected
CSV সব node-এ।

@step Clustered role ও failover
#purpose
HA সেবা ও fail হলে সরে যাওয়া test।
#config
[[term title="Node1 - HA file server + failover"]]
PS C:\> Add-ClusterFileServerRole -Storage "Cluster Disk 1" -Name "FS-HA" -StaticAddress 192.168.10.51
# planned failover:
PS C:\> Move-ClusterGroup -Name "FS-HA" -Node Node2
# unplanned (test): Node1 shutdown → role Node2-তে চলে যায়
PS C:\> Get-ClusterGroup
[[/term]]
#explain
Clustered file server role একটা virtual name+IP (\\\\FS-HA\\...) পায় যা active node-এ চলে। Node fail করলে role দ্রুত অন্য node-এ move হয় — client কয়েক সেকেন্ডে পুনঃসংযুক্ত। Planned (`Move-ClusterGroup`) ও unplanned (shutdown) দুটোই test করুন।
#expected
Failover-এ সেবা টেকে।

@verify
[[term title="verify"]]
PS C:\> Get-Cluster | Format-List Name,QuorumType
PS C:\> Get-ClusterNode | Format-Table Name,State
PS C:\> Get-ClusterGroup ; Get-ClusterSharedVolume
# client-এ \\FS-HA\share খুলে, active node shutdown করে access টেকে কিনা
[[/term]]
**Lab সফল যদি:** cluster up, CSV accessible, একটা node fail করলেও \\\\FS-HA\\share চালু থাকে।

@trouble
Problem | Possible Cause | Solution
Validation fail | network/storage/patch | report-এর warning ঠিক করুন
এক node গেলে cluster down | quorum/witness নেই | witness যোগ করুন
CSV offline | storage/connectivity | disk, iSCSI, path
Failover slow/fail | role/storage dependency | dependency ও network

@summary
Validation, cluster তৈরি, quorum/witness, CSV, highly available role ও failover test করে Windows failover clustering ও high availability শিখলাম – সেবা-ধারাবাহিকতা।

@outcomes
- Failover cluster বানাতে পারবেন
- Quorum ও CSV configure করবেন
- HA role ও failover test করবেন

@practice
- quorum witness মুছে একটা node fail করে আচরণ দেখুন, তারপর witness ফেরান।
- একটা role manually move করে client reconnect মাপুন।
- একটা দ্বিতীয় clustered role (generic) যোগ করুন।

@seo
description: Windows Server Lab 22 বাংলায়: failover clustering, validation, quorum/witness, Cluster Shared Volume (CSV), HA file server role ও failover – high availability।
keywords: failover cluster bangla, quorum witness, cluster shared volume csv, high availability, clustered role, windows cluster
LAB,
];
