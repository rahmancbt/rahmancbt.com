<?php
return [
    'title'   => 'Windows Server Lab 3: Shared Folder, NTFS Permission ও Group Policy দিয়ে Drive Map',
    'cat'     => 'windows',
    'date'    => '2026-10-08',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows-server-file-share-gpo.svg',
    'summary' => 'শুধু Accounts department খুলতে পারবে এমন shared folder তৈরি, NTFS permission, Group Policy দিয়ে S: drive map, company password policy এবং shadow copy দিয়ে user-কে নিজে file restore করতে দেওয়া।',
    'lab'     => <<<'LAB'
@overview
"Accounts-এর জন্য একটা shared folder দরকার যেটা Sales দেখতে পাবে না", office IT-র সবচেয়ে সাধারণ অনুরোধগুলোর একটা। ঠিকভাবে করতে লাগে: share, NTFS permission, security group আর Group Policy drive map।

@scenario
Accounts department-এর salary ও invoice file একটা পেনড্রাইভে ঘুরে বেড়ায়, যা নিরাপদ নয়। Owner চান: Accounts staff একটা S: drive পাবে যেখানে তারা file রাখবে ও edit করবে; Sales বা HR সেই folder দেখতেও পাবে না; ভুল করে file মুছলে user নিজেই পুরনো version ফেরত আনতে পারবে।

@objectives
- SMB share তৈরি ও access-based enumeration চালু করা
- Share permission ও NTFS permission-এর পার্থক্য বোঝা
- NTFS permission দিয়ে শুধু Accounts-Staff-কে অনুমতি দেওয়া
- Group Policy Preferences দিয়ে S: drive map করা
- Domain password ও lockout policy সেট করা
- Shadow copy দিয়ে Previous Versions চালু করা

@requirements
- Lab 1-এর DC01 (office.local) ও Accounts-Staff group
- Server-এ D: data disk
- Domain-joined client PC, Accounts ও Sales user

@topology
DC01-এ D:\Shares\Accounts folder → share \\DC01\Accounts। GPO "Map Accounts Drive" Accounts OU-তে linked। Accounts staff S: drive পায়, Sales staff কিছুই পায় না।

@table
Item | Value | Purpose
Folder | D:\Shares\Accounts | Data
Share | \\DC01\Accounts | Network path
NTFS | Accounts-Staff: Modify | Read, write, delete
GPO | Map Accounts Drive | S: drive
Password policy | Min 10, complex, lockout 5 | Domain security

@step Folder ও SMB share তৈরি করা
#purpose
Network-এ folder-টা পৌঁছানোর জন্য share লাগে। **Access-based enumeration** চালু থাকলে যার অনুমতি নেই সে folder-টা দেখতেও পায় না।
#config
[[term title="DC01 - folder and SMB share"]]
PS C:\> New-Item -Path D:\Shares\Accounts -ItemType Directory
PS C:\> New-SmbShare -Name Accounts -Path D:\Shares\Accounts -FullAccess "OFFICE\Domain Admins" -ChangeAccess "OFFICE\Accounts-Staff" -FolderEnumerationMode AccessBased
Name     ScopeName Path               Description
----     --------- ----               -----------
Accounts *         D:\Shares\Accounts
[[/term]]
#explain
Windows দুই ধরনের permission check করে: **share** আর **NTFS**, এবং যেটা বেশি কঠোর সেটাই কার্যকর। প্রচলিত নিয়ম: share-এ বড় অনুমতি, আসল নিয়ন্ত্রণ NTFS-এ।
#expected
`Get-SmbShare`-এ Accounts।

@step NTFS permission দেওয়া
#purpose
Inherited permission-এ সাধারণত সব domain user থাকে। সেগুলো সরিয়ে শুধু প্রয়োজনীয় অনুমতি দিতে হবে।
#config
[[term title="DC01 - icacls"]]
PS C:\> icacls D:\Shares\Accounts /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Accounts-Staff:(OI)(CI)M"
Successfully processed 1 files; Failed processing 0 files
PS C:\> icacls D:\Shares\Accounts
D:\Shares\Accounts OFFICE\Domain Admins:(OI)(CI)(F)
                   NT AUTHORITY\SYSTEM:(OI)(CI)(F)
                   OFFICE\Accounts-Staff:(OI)(CI)(M)
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/07-folder-ntfs-permissions.svg" alt="Folder properties, Security tab, Modify for Accounts-Staff" loading="lazy"><figcaption>GUI: folder-এ right-click → <strong>Properties → Security</strong>, Accounts-Staff → <strong>Modify</strong>।</figcaption></figure>
#explain
- `/inheritance:r` → উপরের folder থেকে আসা permission সরানো।
- `F` = Full control, `M` = Modify (পড়া, লেখা, মোছা; কিন্তু permission বদলানো নয়)।
- `(OI)(CI)` → সব subfolder ও file-এ প্রযোজ্য।
#expected
শুধু তিনটা entry।

@step Group Policy দিয়ে S: drive map করা
#purpose
প্রতিটা PC-তে গিয়ে drive map করার বদলে GPO দিয়ে একবারেই সবার জন্য।
#config
[[term title="DC01 - create and link the GPO"]]
PS C:\> New-GPO -Name "Map Accounts Drive" | New-GPLink -Target "OU=Accounts,OU=Dhaka Office,DC=office,DC=local"
[[/term]]
তারপর GUI-তে:
1. **Group Policy Management** → "Map Accounts Drive"-এ right-click → **Edit**।
2. **User Configuration → Preferences → Windows Settings → Drive Maps**।
3. Right-click → **New → Mapped Drive**: Action *Update*, Location `\\DC01\Accounts`, Label *Accounts*, Drive *S:*, *Reconnect* tick।
4. **Common** tab → *Item-level targeting* → Security Group = OFFICE\Accounts-Staff।
<figure class="lab-fig"><img src="/images/blog/windows/08-gpo-drive-map.svg" alt="Group Policy Management Editor: Drive Maps, new mapped drive" loading="lazy"><figcaption>Group Policy Management Editor-এ Drive Map।</figcaption></figure>
#explain
Drive map হলো **Preference** (Policy নয়), তাই User Configuration → Preferences-এ। Item-level targeting দিলে শুধু ওই group-এর user drive পায়।
#expected
Accounts user login করলে S: drive দেখবে।

@step Company password ও lockout policy
#purpose
দুর্বল password আর সীমাহীন login চেষ্টা domain-এর বড় ঝুঁকি। Domain password policy Default Domain Policy-তে থাকে।
#config
[[term title="DC01 - password policy"]]
PS C:\> Set-ADDefaultDomainPasswordPolicy -Identity office.local -MinPasswordLength 10 -ComplexityEnabled $true -MaxPasswordAge 90.00:00:00 -PasswordHistoryCount 5 -LockoutThreshold 5 -LockoutDuration 00:15:00 -LockoutObservationWindow 00:15:00
PS C:\> Get-ADDefaultDomainPasswordPolicy
ComplexityEnabled           : True
LockoutThreshold            : 5
MaxPasswordAge              : 90.00:00:00
MinPasswordLength           : 10
[[/term]]
#explain
- কমপক্ষে ১০ অক্ষর, জটিল, ৯০ দিনে বদল, শেষ ৫টা password আবার নয়।
- ৫ বার ভুল হলে ১৫ মিনিট account lock।
#expected
নতুন policy দেখাবে।

@step Shadow copy দিয়ে Previous Versions
#purpose
ভুল করে মুছে ফেলা Excel file user নিজেই **Previous Versions** tab থেকে ফেরত আনতে পারবে, IT-কে call না করে।
#config
[[term title="DC01 - shadow copies on D:"]]
PS C:\> vssadmin add shadowstorage /for=D: /on=D: /maxsize=10%
Successfully added the shadow copy storage association
PS C:\> vssadmin create shadow /for=D:
Successfully created shadow copy for 'D:\'
[[/term]]
#explain
দ্বিতীয় command-টা Task Scheduler দিয়ে দিনে দুবার (দুপুর ১২টা ও বিকেল ৫টা) চালান, অথবা disk-এর **Configure Shadow Copies** window থেকে চালু করুন।
> warn: Shadow copy backup নয়; disk নষ্ট হলে shadow copy-ও যায়। আলাদা backup (Lab 8, AWS Lab 3) রাখুন।
#expected
File-এ right-click → Properties → **Previous Versions**-এ পুরনো version।

@verify
[[term title="PC-ACC01 - as user karim"]]
C:\> gpupdate /force
User Policy update has completed successfully.
C:\> gpresult /r /scope user
    Applied Group Policy Objects
        Map Accounts Drive
        Default Domain Policy
C:\> net use
OK           S:        \\DC01\Accounts           Microsoft Windows Network
[[/term]]
- **Accounts user:** S: drive আছে, file তৈরি ও edit করতে পারে।
- **Sales user:** S: drive নেই, এবং `\\DC01` খুললে Accounts folder দেখাই যায় না (access-based enumeration)।
- ৫ বার ভুল password দিলে account lock হয়।

**Lab সফল যদি:** শুধু Accounts staff S: drive পায় ও ব্যবহার করতে পারে, অন্যরা পারে না।

@trouble
Problem | Possible Cause | Solution
S: drive আসে না | GPO ভুল OU-তে linked বা targeting ভুল | `gpresult /r` দিয়ে check; user Accounts OU-তে কিনা
"Access is denied" | NTFS-এ group নেই বা user group-এ নেই | `whoami /groups`; group-এ যোগ করে logoff/logon
Sales-ও folder দেখে | Access-based enumeration বন্ধ | Share-এ `FolderEnumerationMode AccessBased`
Previous Versions খালি | Shadow copy তৈরি হয়নি | `vssadmin list shadows` দিয়ে check

@summary
আমরা Accounts-এর জন্য share তৈরি করে access-based enumeration চালু করেছি, NTFS permission দিয়ে শুধু Accounts-Staff-কে Modify অনুমতি দিয়েছি, GPO Preferences দিয়ে S: drive map করেছি, domain password ও lockout policy সেট করেছি এবং shadow copy দিয়ে user-দের নিজে file restore করার সুবিধা দিয়েছি।

@outcomes
- SMB share ও NTFS permission সঠিকভাবে configure করতে পারবেন
- Group Policy Preferences দিয়ে drive map করতে পারবেন
- Domain password policy সেট করতে পারবেন
- Shadow copy দিয়ে self-service restore চালু করতে পারবেন

@practice
- Sales-এর জন্য T: drive ও আলাদা share বানান।
- Manager-দের জন্য Fine-Grained Password Policy (আরো কঠোর) তৈরি করুন।
- একটা read-only "Policies" folder বানান যেটা সবাই পড়তে পারবে কিন্তু বদলাতে পারবে না।

@seo
description: Windows Server shared folder, NTFS permission, Group Policy drive map, password policy ও shadow copy বাংলায় step-by-step। Office file sharing lab।
keywords: Windows file share, NTFS permission, GPO drive map, Group Policy, shadow copy, Windows Server বাংলা
LAB,
];
