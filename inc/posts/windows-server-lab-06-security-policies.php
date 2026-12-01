<?php
return [
    'title'   => 'Windows Server Lab 6: Group Policy Security – Software Install বন্ধ, Pendrive বন্ধ, Data Delete বন্ধ',
    'cat'     => 'windows',
    'date'    => '2026-11-25',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows/15-gpo-block-usb.svg',
    'diagram' => false,
    'summary' => 'Group Policy দিয়ে office PC lock down: USB storage বন্ধ, AppLocker দিয়ে software install বন্ধ, NTFS দিয়ে company file মোছা বন্ধ, এবং কে কী delete করল তার audit।',
    'lab'     => <<<'LAB'
@overview
Company owner-রা প্রায় তিনটা জিনিস চান: "staff software install করতে পারবে না", "pendrive চলবে না", আর "কেউ company data নিতে বা মুছতে পারবে না"। তিনটাই **Group Policy** ও **NTFS permission** দিয়ে কেন্দ্র থেকে প্রয়োগ করা যায়, কোনো PC-তে না গিয়েই।

> warn: আগে ২টা PC-র একটা test OU-তে GPO link করে test করুন। ভুল AppLocker rule দরকারি software বন্ধ করে দিতে পারে। IT staff-এর PC আলাদা OU-তে রাখুন।

@scenario
একটা accounting firm-এ client-এর গোপন financial data থাকে। সম্প্রতি একজন কর্মী pendrive-এ data নিয়ে চলে গেছে, আরেকজন অনুমতি ছাড়া software install করে virus এনেছে, এবং একটা গুরুত্বপূর্ণ folder কেউ মুছে দিয়েছে কিন্তু কে তা জানা যায়নি। Management কঠোর নিয়ম চায়।

@objectives
- Security GPO তৈরি ও computer OU-তে link করা
- Removable storage (USB) বন্ধ করা
- Windows Installer ও AppLocker দিয়ে software install বন্ধ করা
- User-দের CMD ও registry editor বন্ধ করা
- NTFS advanced permission দিয়ে delete বন্ধ করা
- File delete audit চালু করা

@requirements
- Lab 1–5-এর domain, file server ও OU
- Windows 10/11 **Enterprise বা Education** client (AppLocker enforce-এর জন্য; Pro-তে শুধু USB/Installer policy কাজ করে)
- Test OU ও test user

@topology
DC01-এ GPO তৈরি হয় → Dhaka Office\Computers ও Users OU-তে link → client PC-তে প্রয়োগ। File server FS01-এ NTFS ও audit।

@table
Policy | Type | Linked to | Effect
Workstation Security | Computer GPO | Dhaka Office\Computers | USB বন্ধ, AppLocker, Installer
User Restrictions | User GPO | Dhaka Office\Users | CMD ও regedit বন্ধ
NTFS (RX,W) | Folder permission | D:\Shares\Accounts | Create/edit হবে, delete নয়
Audit File System | Audit policy | FS01 | Delete event 4660/4663

@step Security GPO তৈরি ও link করা
#purpose
সব computer setting এক GPO-তে রাখলে manage করা সহজ।
#config
[[term title="DC01 - workstation security GPO"]]
PS C:\> New-GPO -Name "Workstation Security" -Comment "USB, AppLocker, installer" | New-GPLink -Target "OU=Computers,OU=Dhaka Office,DC=office,DC=local"
DisplayName      : Workstation Security
Enabled          : True
Target           : OU=Computers,OU=Dhaka Office,DC=office,DC=local
[[/term]]
#explain
Computer setting computer OU-তে, user setting user OU-তে link করতে হয়।
#expected
GPO তৈরি ও link।

@step USB pendrive বন্ধ করা
#purpose
Pendrive দিয়ে data চুরি আর virus আসা দুটোই বন্ধ। Keyboard, mouse, printer চলবে।
#config
[[term title="DC01 - block removable storage"]]
PS C:\> Set-GPRegistryValue -Name "Workstation Security" -Key "HKLM\Software\Policies\Microsoft\Windows\RemovableStorageDevices" -ValueName "Deny_All" -Type DWord -Value 1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/15-gpo-block-usb.svg" alt="GPO: Removable Storage Access, deny all access enabled" loading="lazy"><figcaption>GUI: <strong>Computer Configuration → Policies → Administrative Templates → System → Removable Storage Access</strong> → <em>All Removable Storage classes: Deny all access</em> → <strong>Enabled</strong>।</figcaption></figure>
#explain
এই setting USB drive, memory card আর storage mode-এর phone বন্ধ করে। Company-র অনুমোদিত encrypted USB লাগলে ওই PC আলাদা OU-তে রাখুন।
#expected
Pendrive লাগালে "Access is denied"।

@step Software install বন্ধ করা (Installer + AppLocker)
#purpose
Standard user admin অধিকার ছাড়া বেশিরভাগ software install করতে পারে না, কিন্তু অনেক app (browser, chat tool, game) user profile-এ install হয়। দুটো layer এগুলো আটকায়।
#config
[[term title="DC01 - installer policy"]]
PS C:\> Set-GPRegistryValue -Name "Workstation Security" -Key "HKLM\Software\Policies\Microsoft\Windows\Installer" -ValueName "DisableMSI" -Type DWord -Value 1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/16-applocker-default-rules.svg" alt="AppLocker Executable Rules, Create Default Rules" loading="lazy"><figcaption><strong>Computer Configuration → Policies → Windows Settings → Security Settings → Application Control Policies → AppLocker</strong>। প্রতিটা rule type-এ right-click → <strong>Create Default Rules</strong>; AppLocker properties-এ enforcement <em>Enforce rules</em>।</figcaption></figure>
একই GPO-তে **System Services → Application Identity** → **Automatic**।
#explain
- `DisableMSI = 1` → managed নয় এমন MSI install বন্ধ।
- AppLocker default rule → program শুধু **Program Files** ও **Windows** folder থেকে চলবে; Downloads, Desktop, AppData থেকে নয়। Admin-রা সব চালাতে পারে।
- **Application Identity** service না চললে AppLocker কাজ করে না।
#expected
Downloads থেকে setup চালালে "This app has been blocked by your system administrator"।

@step User-দের CMD ও Registry Editor বন্ধ করা
#purpose
CMD ও regedit দিয়ে অনেক restriction এড়ানো যায়; সাধারণ user-দের এগুলো লাগে না।
#config
[[term title="DC01 - user restrictions GPO"]]
PS C:\> New-GPO -Name "User Restrictions" | New-GPLink -Target "OU=Users,OU=Dhaka Office,DC=office,DC=local"
PS C:\> Set-GPRegistryValue -Name "User Restrictions" -Key "HKCU\Software\Policies\Microsoft\Windows\System" -ValueName "DisableCMD" -Type DWord -Value 2
PS C:\> Set-GPRegistryValue -Name "User Restrictions" -Key "HKCU\Software\Microsoft\Windows\CurrentVersion\Policies\System" -ValueName "DisableRegistryTools" -Type DWord -Value 1
[[/term]]
#explain
`DisableCMD = 2` → command prompt বন্ধ, কিন্তু login script চলবে। এগুলো **user** setting, তাই user OU-তে link।
#expected
User CMD খুললে "The command prompt has been disabled by your administrator"।

@step Company file মোছা বন্ধ করা (NTFS)
#purpose
Staff file তৈরি ও edit করতে পারবে, কিন্তু মুছতে পারবে না।
#config
[[term title="FS01 - create and edit, but not delete"]]
PS C:\> icacls D:\Shares\Accounts /remove:g "OFFICE\Accounts-Staff"
PS C:\> icacls D:\Shares\Accounts /grant "OFFICE\Accounts-Staff:(OI)(CI)(RX,W)"
Successfully processed 1 files; Failed processing 0 files
PS C:\> icacls D:\Shares\Accounts
D:\Shares\Accounts OFFICE\Domain Admins:(OI)(CI)(F)
                   NT AUTHORITY\SYSTEM:(OI)(CI)(F)
                   OFFICE\Accounts-Staff:(OI)(CI)(RX,W)
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/17-ntfs-no-delete.svg" alt="Advanced permission entry without Delete" loading="lazy"><figcaption>GUI: <strong>Properties → Security → Advanced → Edit</strong>, <strong>Delete</strong> ও <strong>Delete subfolders and files</strong> untick।</figcaption></figure>
#explain
- `RX` = read ও execute, `W` = write (create/edit); Delete নেই।
- USB বন্ধ থাকায় file বাইরে copy-ও হবে না। Gmail/cloud-এ upload বন্ধ করতে firewall-এ web filter দিন (FortiGate lab)।
#expected
User file মুছতে চাইলে "You need permission to perform this action"।

@step কে কী delete করল তার audit
#purpose
কোনো file হারালে কে, কখন মুছেছে তা জানা।
#config
GPO-তে: **Computer Configuration → Policies → Windows Settings → Security Settings → Advanced Audit Policy → Object Access → Audit File System** → Success ও Failure। তারপর folder-এ audit entry:
[[term title="FS01 - audit deletes on the Accounts folder"]]
PS C:\> $acl = Get-Acl D:\Shares\Accounts -Audit
PS C:\> $rule = New-Object System.Security.AccessControl.FileSystemAuditRule("Everyone","Delete,DeleteSubdirectoriesAndFiles","ContainerInherit,ObjectInherit","None","Success,Failure")
PS C:\> $acl.AddAuditRule($rule); Set-Acl D:\Shares\Accounts $acl
PS C:\> Get-WinEvent -FilterHashtable @{LogName='Security'; Id=4660} -MaxEvents 3 | Format-Table TimeCreated, Message -Wrap
TimeCreated          Message
12/1/2026 4:12:51 PM An object was deleted. Subject: Account Name: tanvir ...
[[/term]]
#explain
Event **4660** = object deleted, **4663** = object accessed; Account Name-এ কে করেছে।
#expected
Delete হলে Security log-এ event।

@verify
[[term title="PC-ACC01 - verify policies"]]
C:\> gpupdate /force
Computer Policy update has completed successfully.
C:\> gpresult /r /scope computer
    Applied Group Policy Objects
        Workstation Security
        Default Domain Policy
C:\> gpresult /h C:\Temp\gp-report.html
[[/term]]
Test checklist:
- Pendrive লাগান → "Access is denied"।
- Downloads থেকে setup চালান → blocked।
- CMD খুলুন → disabled message।
- S: drive-এ file edit → হবে; delete → হবে না।
- Admin হিসেবে delete করুন → Security log-এ 4660।

**Lab সফল যদি:** সব test প্রত্যাশামতো এবং IT admin-এর কাজে কোনো বাধা নেই।

@trouble
Problem | Possible Cause | Solution
AppLocker কাজ করে না | Application Identity service বন্ধ বা Pro edition | Service Automatic; Enterprise/Education
দরকারি software block | App user profile-এ install হয় | Publisher rule দিয়ে ওই app allow করুন
USB policy প্রয়োগ হয় না | GPO computer OU-তে নেই | `gpresult /r /scope computer`
Audit event নেই | Audit policy বা folder SACL নেই | দুটোই দিতে হবে

@summary
আমরা Workstation Security GPO দিয়ে USB storage ও unmanaged install বন্ধ করেছি, AppLocker default rule দিয়ে শুধু Program Files ও Windows থেকে program চালানো সীমিত করেছি, user-দের CMD ও regedit বন্ধ করেছি, NTFS দিয়ে delete বন্ধ করেছি এবং file delete audit চালু করেছি।

@outcomes
- Group Policy দিয়ে endpoint security প্রয়োগ করতে পারবেন
- AppLocker rule তৈরি ও troubleshoot করতে পারবেন
- NTFS advanced permission ব্যবহার করতে পারবেন
- File access audit চালু করে event খুঁজতে পারবেন

@practice
- AppLocker-এ শুধু একটা নির্দিষ্ট app (যেমন Zoom) publisher rule দিয়ে allow করুন।
- USB policy থেকে একটা "USB-Allowed" group বাদ রাখার ব্যবস্থা করুন।
- Screen lock: ১০ মিনিট inactivity-তে lock হওয়ার policy দিন।

@seo
description: Windows Group Policy security বাংলায় step-by-step: USB block, AppLocker, software install বন্ধ, CMD disable, NTFS no-delete ও file audit। Office security lab।
keywords: Group Policy USB block, AppLocker, disable software install, NTFS permission, file audit, Windows security বাংলা
LAB,
];
