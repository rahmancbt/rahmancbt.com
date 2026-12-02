<?php
return [
    'title'   => 'Windows Server Lab 21: Storage Spaces ও iSCSI – Pool, Virtual Disk, Tiering এবং iSCSI Target',
    'cat'     => 'windows',
    'date'    => '2026-12-13',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/windows-server-lab-21-storage-iscsi.svg',
    'diagram' => false,
    'summary' => 'Software-defined storage: Storage Spaces দিয়ে storage pool, virtual disk (mirror/parity), resiliency ও SSD/HDD tiering; এবং iSCSI Target server বানিয়ে অন্য server-কে network block storage দেওয়া (initiator) – cluster/DB-র জন্য shared storage।',
    'lab'     => <<<'LAB'
@overview
RAID controller ছাড়াই Windows **Storage Spaces** দিয়ে flexible, resilient storage বানানো যায়; **iSCSI** দিয়ে সেই storage network-এ অন্য server-কে block device হিসেবে দেওয়া যায় (cluster/DB-তে দরকারি)।

@scenario
Storage01-এ কয়েকটা disk দিয়ে pool ও mirror virtual disk বানাবেন, tiering দেবেন এবং একটা iSCSI target তৈরি করে app server-কে attach করবেন।

@objectives
- Storage pool
- Virtual disk ও resiliency
- Tiering (SSD/HDD)
- iSCSI target
- iSCSI initiator

@requirements
- Storage01 (কয়েকটা disk), App server
- File and Storage Services

@topology
Disks → Storage pool → virtual disk/volume; iSCSI target → App server (initiator)।

@step Storage pool
#purpose
কয়েকটা physical disk একত্রে।
#config
[[term title="Storage01 - pool"]]
PS C:\> Get-PhysicalDisk -CanPool $true
PS C:\> New-StoragePool -FriendlyName "Pool1" -StorageSubSystemFriendlyName (Get-StorageSubSystem).FriendlyName -PhysicalDisks (Get-PhysicalDisk -CanPool $true)
[[/term]]
#explain
Pool unallocated disk-দের একত্রে নেয়; তার উপরে virtual disk বানানো হয়। হার্ডওয়্যার RAID লাগে না (JBOD/HBA)।
#expected
Pool তৈরি।

@step Virtual disk ও resiliency
#purpose
Redundancy (disk fail-এ data টেকে)।
#config
[[term title="Storage01 - virtual disk"]]
PS C:\> New-VirtualDisk -StoragePoolFriendlyName "Pool1" -FriendlyName "Data" -ResiliencySettingName Mirror -Size 100GB -ProvisioningType Thin
PS C:\> Get-VirtualDisk Data | Get-Disk | Initialize-Disk -PartitionStyle GPT -PassThru | New-Partition -AssignDriveLetter -UseMaximumSize | Format-Volume -FileSystem NTFS
[[/term]]
#explain
- **Mirror** (RAID1/10 মতো) দ্রুত ও fault-tolerant; **Parity** (RAID5 মতো) জায়গা-সাশ্রয়ী কিন্তু ধীর।
- Thin provisioning প্রয়োজন অনুযায়ী জায়গা নেয়।
#expected
Resilient volume।

@step Tiering
#purpose
Hot data SSD-তে, cold data HDD-তে — গতি + জায়গা।
#config
[[term title="Storage01 - tiering"]]
PS C:\> $ssd = New-StorageTier -StoragePoolFriendlyName Pool1 -FriendlyName SSDTier -MediaType SSD
PS C:\> $hdd = New-StorageTier -StoragePoolFriendlyName Pool1 -FriendlyName HDDTier -MediaType HDD
PS C:\> New-VirtualDisk -StoragePoolFriendlyName Pool1 -FriendlyName Tiered -StorageTiers $ssd,$hdd -StorageTierSizes 20GB,80GB -ResiliencySettingName Mirror
[[/term]]
#explain
Storage tiering ঘন-ব্যবহৃত (hot) data SSD-তে রাখে, বাকি HDD-তে — খরচ কমিয়ে performance দেয় (scheduled optimization ডেটা সরায়)।
#expected
Tiered virtual disk।

@step iSCSI target ও initiator
#purpose
Network দিয়ে block storage শেয়ার।
#config
[[term title="iSCSI target + initiator"]]
# Storage01 (target):
PS C:\> Install-WindowsFeature FS-iSCSITarget-Server
PS C:\> New-IscsiVirtualDisk -Path "E:\LUN1.vhdx" -Size 50GB
PS C:\> New-IscsiServerTarget -TargetName "appdata" -InitiatorIds "IQN:iqn.1991-05.com.microsoft:appserver"
PS C:\> Add-IscsiVirtualDiskTargetMapping -TargetName "appdata" -Path "E:\LUN1.vhdx"
# App server (initiator):
PS C:\> Start-Service msiscsi ; Set-Service msiscsi -StartupType Automatic
PS C:\> New-IscsiTargetPortal -TargetPortalAddress 192.168.10.40
PS C:\> Connect-IscsiTarget -NodeAddress (Get-IscsiTarget).NodeAddress
[[/term]]
#explain
iSCSI target একটা VHDX-কে LUN হিসেবে network-এ দেয়; initiator (app server) সেটা local disk-এর মতো দেখে (cluster shared storage, DB-তে ব্যবহার)। IQN দিয়ে access নিয়ন্ত্রণ।
#expected
App server network disk পায়।

@verify
[[term title="verify"]]
PS C:\> Get-StoragePool ; Get-VirtualDisk
PS C:\> Get-IscsiServerTarget | Format-Table TargetName,Status
# app server-এ: Get-Disk  → iSCSI disk online
[[/term]]
**Lab সফল যদি:** resilient/tiered volume কাজ করে এবং app server iSCSI LUN-কে local disk হিসেবে পায়।

@trouble
Problem | Possible Cause | Solution
Disk pool-এ আসে না | CanPool false | disk খালি/offline, reset
iSCSI connect হয় না | IQN/portal/firewall | IQN মিলান, port 3260, msiscsi
Tiering optimize হয় না | schedule | Optimize-Volume / task
Mirror slow | disk type | SSD tier / cache

@summary
Storage Spaces (pool, virtual disk, resiliency, tiering) ও iSCSI target/initiator দিয়ে software-defined ও network block storage বানানো শিখলাম – flexible, resilient, cluster-ready storage।

@outcomes
- Storage pool ও virtual disk বানাতে পারবেন
- Tiering configure করবেন
- iSCSI target/initiator সেট করবেন

@practice
- একটা parity virtual disk বানিয়ে mirror-এর সাথে তুলনা করুন।
- একটা disk fail সিমুলেট করে repair করুন।
- দুই server-কে একই iSCSI LUN দিন (cluster prep)।

@seo
description: Windows Server Lab 21 বাংলায়: Storage Spaces, storage pool, virtual disk, tiering ও iSCSI target/initiator – software-defined ও network storage।
keywords: storage spaces bangla, iscsi target windows, virtual disk mirror parity, storage tiering, iscsi initiator, shared storage
LAB,
];
