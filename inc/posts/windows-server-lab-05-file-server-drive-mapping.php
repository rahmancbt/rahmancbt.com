<?php
return [
    'title'   => 'Windows Server Lab 5: File Server, Department Share, Home Drive ও Drive Mapping',
    'cat'     => 'windows',
    'date'    => '2026-11-24',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows/12-new-share-profile.svg',
    'diagram' => false,
    'summary' => 'আলাদা file server বানানো: data disk, প্রতিটা department-এর share, সবার personal H: drive, FSRM quota ও file screen, Group Policy drive map এবং কে কোন file খুলে রেখেছে দেখা।',
    'lab'     => <<<'LAB'
@overview
Lab 3-এ DC-তে একটা share বানিয়েছিলাম। ৩০–৩০০ জনের office-এ আলাদা **file server** দরকার: DC থেকে আলাদা, প্রতিটা department-এর share, প্রত্যেকের নিজস্ব drive, একজন যেন disk ভরে না ফেলে তার limit, এবং server-এ movie বা setup file রাখা নিষেধ।

@scenario
একটা company-র ১২০ জন কর্মী। DC-র disk প্রায় ভরা, কারণ সবাই সবকিছু DC-র share-এ রাখে, এমনকি movie-ও। Management একটা নতুন server **FS01** কিনেছে এবং চায়: department অনুযায়ী আলাদা drive, প্রত্যেকের personal drive, size limit আর অপ্রয়োজনীয় file block।

@objectives
- File server role ও FSRM install করা
- নতুন data disk initialize ও format করা
- এক loop-এ department share ও NTFS permission তৈরি করা
- প্রত্যেক user-এর H: home drive বানানো
- FSRM দিয়ে quota ও file screen দেওয়া
- GPO দিয়ে drive map এবং open file manage করা

@requirements
- Windows Server 2022/2025, domain-joined (FS01), ২য় disk (D:)
- Lab 1-এর domain ও department group (Accounts-Staff, Sales-Staff)
- Client PC

@topology
FS01 (192.168.10.30) domain member server। PC-গুলো `\\FS01\...` share ব্যবহার করে; GPO drive map দেয়।

@table
Drive letter | Share | Who | Permission
S: | \\FS01\Accounts | Accounts-Staff | Modify
T: | \\FS01\Sales | Sales-Staff | Modify
P: | \\FS01\Public | Domain Users | Modify
H: | \\FS01\Users$\username | প্রত্যেক user | নিজের folder-এ Full

@step Role install ও data disk তৈরি করা
#purpose
User data OS disk (C:)-এ রাখা উচিত নয়; আলাদা disk-এ রাখলে backup, quota ও recovery সহজ।
#config
[[term title="FS01 - roles and disk"]]
PS C:\> Install-WindowsFeature FS-FileServer, FS-Resource-Manager -IncludeManagementTools
PS C:\> Get-Disk | Where-Object PartitionStyle -eq 'RAW' | Initialize-Disk -PartitionStyle GPT -PassThru | New-Partition -DriveLetter D -UseMaximumSize | Format-Volume -FileSystem NTFS -NewFileSystemLabel "Data" -Confirm:$false
DriveLetter FriendlyName FileSystemType DriveType HealthStatus SizeRemaining   Size
D           Data         NTFS           Fixed     Healthy          499.8 GB 500 GB
[[/term]]
#explain
- `FS-Resource-Manager` → FSRM (quota ও file screen)।
- Pipeline: নতুন RAW disk → GPT initialize → partition D: → NTFS format।
#expected
D: drive "Data" নামে।

@step এক loop-এ department share তৈরি করা
#purpose
প্রতিটা department-এর জন্য folder, share ও permission হাতে করলে সময় লাগে ও ভুল হয়; loop দিয়ে একবারে।
#config
[[term title="FS01 - create department shares"]]
PS C:\> $depts = "Accounts","Sales","HR","Public"
PS C:\> foreach ($d in $depts) { New-Item "D:\Shares\$d" -ItemType Directory | Out-Null; New-SmbShare -Name $d -Path "D:\Shares\$d" -FullAccess "NT AUTHORITY\Authenticated Users" -FolderEnumerationMode AccessBased -EncryptData $true | Out-Null }
PS C:\> icacls D:\Shares\Accounts /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Accounts-Staff:(OI)(CI)M"
PS C:\> icacls D:\Shares\Sales /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Sales-Staff:(OI)(CI)M"
PS C:\> icacls D:\Shares\Public /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Domain Users:(OI)(CI)M"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/12-new-share-profile.svg" alt="New Share Wizard: SMB Share - Advanced" loading="lazy"><figcaption>GUI: <strong>Server Manager → File and Storage Services → Shares → TASKS → New Share...</strong> → <em>SMB Share - Advanced</em>।</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/13-share-settings.svg" alt="New Share Wizard: access-based enumeration, encrypt data access" loading="lazy"><figcaption><em>Other Settings</em>-এ <strong>access-based enumeration</strong> ও <strong>Encrypt data access</strong> tick।</figcaption></figure>
#explain
- Share permission সবার জন্য (Authenticated Users), আসল নিয়ন্ত্রণ NTFS-এ।
- `-EncryptData $true` → SMB 3 encryption; network-এ data লুকানো থাকে।
- HR folder-এর NTFS একইভাবে HR-Staff-কে দিন।
#expected
`Get-SmbShare`-এ চারটা share।

@step প্রত্যেক user-এর H: home drive
#purpose
প্রত্যেকের নিজস্ব জায়গা, যা শুধু সে আর admin দেখতে পারবে; PC নষ্ট হলেও file হারায় না।
#config
[[term title="FS01 - home folders"]]
PS C:\> New-Item D:\Shares\Users -ItemType Directory | Out-Null
PS C:\> New-SmbShare -Name 'Users$' -Path D:\Shares\Users -FullAccess "NT AUTHORITY\Authenticated Users" -FolderEnumerationMode AccessBased
PS C:\> icacls D:\Shares\Users /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Domain Users:(RX)"
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | ForEach-Object { $p = "D:\Shares\Users\$($_.SamAccountName)"; New-Item $p -ItemType Directory -Force | Out-Null; icacls $p /grant "OFFICE\$($_.SamAccountName):(OI)(CI)F" | Out-Null; Set-ADUser $_ -HomeDrive "H:" -HomeDirectory "\\FS01\Users$\$($_.SamAccountName)" }
[[/term]]
#explain
- `Users$` → `$` থাকলে share browse-এ লুকানো থাকে।
- Root-এ Domain Users শুধু `(RX)` (নিজের folder পর্যন্ত যেতে পারবে), নিজের folder-এ Full।
- `Set-ADUser -HomeDrive H:` → login-এ নিজে থেকে H: map।
#expected
প্রত্যেক user-এর নামে folder এবং AD profile-এ home drive।

@step FSRM দিয়ে quota ও file screen
#purpose
একজন user যেন disk ভরে না ফেলে (quota), আর server-এ movie, গান বা exe রাখা না যায় (file screen)।
#config
[[term title="FS01 - FSRM quotas and file screens"]]
PS C:\> New-FsrmQuota -Path D:\Shares\Accounts -Size 20GB -Description "Accounts department"
PS C:\> New-FsrmQuota -Path D:\Shares\Sales -Size 20GB -Description "Sales department"
PS C:\> New-FsrmAutoQuota -Path D:\Shares\Users -Template "5 GB Limit"
PS C:\> New-FsrmFileScreen -Path D:\Shares -Template "Block Audio and Video Files"
PS C:\> New-FsrmFileScreen -Path D:\Shares\Public -Template "Block Executable Files"
PS C:\> Get-FsrmQuota | Format-Table Path, @{n='Used GB';e={[math]::Round($_.Usage/1GB,1)}}, @{n='Limit GB';e={$_.Size/1GB}}
Path               Used GB Limit GB
D:\Shares\Accounts     7.6       20
D:\Shares\Sales       14.2       20
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/14-fsrm-quotas.svg" alt="File Server Resource Manager quotas" loading="lazy"><figcaption><strong>Tools → File Server Resource Manager → Quota Management → Quotas</strong></figcaption></figure>
#explain
- Hard quota → limit-এর বেশি লেখা যাবে না।
- `New-FsrmAutoQuota` → Users-এর নিচে নতুন প্রতিটা folder নিজে থেকে 5 GB limit পাবে।
- File screen template-গুলো FSRM-এ আগে থেকে থাকে।
#expected
Quota তালিকায় ব্যবহার ও limit।

@step GPO দিয়ে drive map ও open file manage
#purpose
User যেন নিজের department-এর drive নিজে থেকে পায়; আর "file অন্য কেউ খুলে রেখেছে" সমস্যা সমাধান।
#config
একটা "Drive Maps" GPO বানিয়ে users OU-তে link করুন এবং table-এর প্রতিটা drive যোগ করুন, প্রতিটায় security group দিয়ে **item-level targeting** (Lab 3-এর পদ্ধতি)। H: drive আগের step থেকেই আসবে।
[[term title="FS01 - open files and sessions"]]
PS C:\> Get-SmbOpenFile | Where-Object Path -like "*salary*" | Format-Table ClientUserName, ClientComputerName, Path
ClientUserName ClientComputerName Path
OFFICE\sadia   192.168.10.104     D:\Shares\Accounts\salary-2026.xlsx
PS C:\> Get-SmbOpenFile | Where-Object Path -like "*salary-2026*" | Close-SmbOpenFile -Force
PS C:\> Get-SmbSession | Measure-Object | Select-Object Count
Count
   27
[[/term]]
#explain
- `Get-SmbOpenFile` → কে কোন file খুলে রেখেছে।
- `Close-SmbOpenFile` → lock ছাড়ানো (user-এর unsaved কাজ হারাতে পারে, আগে জানিয়ে দিন)।
#expected
Locked file মুক্ত হবে।

@verify
[[term title="PC-ACC01 - check as user karim"]]
C:\> gpupdate /force
C:\> net use
OK           H:        \\FS01\Users$\karim       Microsoft Windows Network
OK           P:        \\FS01\Public             Microsoft Windows Network
OK           S:        \\FS01\Accounts           Microsoft Windows Network
[[/term]]
- Accounts user: H:, P:, S: আছে; T: (Sales) নেই।
- S:-এ একটা .mp4 file copy → **blocked**।
- H:-এ 5 GB-এর বেশি → "not enough space"।

**Lab সফল যদি:** প্রত্যেক user সঠিক drive পায়, quota ও file screen কাজ করে।

@trouble
Problem | Possible Cause | Solution
H: drive আসে না | HomeDirectory path ভুল বা folder permission নেই | AD profile ও folder-এর NTFS check
Share-এ "Access denied" | User group-এ নেই | Group-এ যোগ করে logoff/logon
File screen কাজ করে না | FSRM service বন্ধ | `Get-Service SrmSvc`
Quota ভুল দেখায় | Auto quota নতুন folder-এ প্রয়োগ হয়নি | `Update-FsrmAutoQuota` বা folder আবার তৈরি

@summary
আমরা FS01-এ আলাদা data disk, loop দিয়ে department share ও NTFS permission, প্রত্যেকের H: home drive, FSRM quota ও file screen, GPO drive map এবং open file management সেট করেছি। এটা একটা সম্পূর্ণ office file server।

@outcomes
- Dedicated file server design ও configure করতে পারবেন
- PowerShell দিয়ে bulk share ও permission তৈরি করতে পারবেন
- Home drive ও FSRM (quota, file screen) ব্যবহার করতে পারবেন
- Open file ও session manage করতে পারবেন

@practice
- FSRM-এ quota 85% হলে admin-কে email যাওয়ার notification দিন।
- DFS Namespace (`\\office.local\Shares`) বানিয়ে server নাম লুকান।
- Monthly storage report schedule করুন।

@seo
description: Windows file server setup বাংলায় step-by-step: department share, home drive, FSRM quota, file screen, GPO drive mapping ও open file management।
keywords: Windows file server, FSRM quota, file screen, home drive, drive mapping GPO, Windows Server বাংলা
LAB,
];
