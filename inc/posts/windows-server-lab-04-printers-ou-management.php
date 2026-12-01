<?php
return [
    'title'   => 'Windows Server Lab 4: Print Server, Printer Share ও OU Management (Delegation সহ)',
    'cat'     => 'windows',
    'date'    => '2026-11-23',
    'level'   => 'Beginner to intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows/09-print-management-deploy.svg',
    'diagram' => false,
    'summary' => 'Print server চালু করে office printer share ও AD-তে publish করা, Group Policy দিয়ে department-কে printer দেওয়া, আটকে থাকা print queue ঠিক করা, আর OU গুছিয়ে helpdesk-কে শুধু password reset-এর অধিকার দেওয়া।',
    'lab'     => <<<'LAB'
@overview
"আমার printer চলে গেছে" আর "আমার password reset করে দিন", যেকোনো office-এর helpdesk-এর সবচেয়ে বেশি আসা দুটো অনুরোধ। **Print server** ও Group Policy deployment প্রথম সমস্যা সমাধান করে। গোছানো **OU structure** আর **delegation** দিয়ে junior helpdesk কর্মী Domain Admin না হয়েও password reset করতে পারে।

@scenario
Office-এ দুটো network printer (Accounts-এর HP, HR-এর Canon)। এখন প্রতিটা PC-তে আলাদা driver install করা হয়, আর নতুন PC এলে printer যোগ করতে IT-কে যেতে হয়। এছাড়া HR-এর একজন helpdesk কর্মী password reset করতে পারেন না, সব কাজ IT admin-কে করতে হয়। লক্ষ্য: printer কেন্দ্রীয়ভাবে manage করা ও কাজ ভাগ করে দেওয়া।

@objectives
- Print Server role install করা
- Driver, TCP/IP port ও shared printer তৈরি করা
- Group Policy দিয়ে department-কে printer deploy করা
- আটকে থাকা print spooler ঠিক করা
- নতুন computer/user সঠিক OU-তে পাঠানো (redircmp/redirusr)
- Delegation দিয়ে helpdesk-কে password reset অধিকার দেওয়া

@requirements
- Lab 1-এর DC01 (office.local) ও OU structure
- Network printer (বা lab-এ printer simulate করতে যেকোনো IP)
- Printer-এর universal driver (যেমন HP Universal Print Driver)
- Domain-joined client PC

@topology
DC01 print server হিসেবে কাজ করবে। Printer-গুলো network-এ নিজস্ব IP-তে। Client PC-গুলো DC01-এর shared printer ব্যবহার করবে।

@table
Item | Value | Notes
Print server | DC01 (বড় office-এ আলাদা PRINT01) | Print Server role
Accounts printer | HP LaserJet, 192.168.10.150 | Share: HP-Accounts
HR printer | Canon colour, 192.168.10.151 | Share: Canon-HR
Helpdesk group | OFFICE\HR-Helpdesk | Password reset অধিকার
OU | Dhaka Office → Accounts, HR, Sales, Computers | Lab 1 থেকে

@step Print Server role install করা
#purpose
Print server-এ সব driver ও print queue এক জায়গায় থাকে; PC-তে আলাদা driver লাগে না।
#config
[[term title="DC01 - print server role"]]
PS C:\> Install-WindowsFeature Print-Server -IncludeManagementTools
Success Restart Needed Exit Code      Feature Result
------- -------------- ---------      --------------
True    No             Success        {Print and Document Services, Print Server...
[[/term]]
#explain
`-IncludeManagementTools` → **Print Management** console-ও install হয়।
#expected
Tools menu-তে Print Management।

@step Driver, port ও shared printer তৈরি করা
#purpose
Printer যোগ করতে তিনটা জিনিস লাগে: driver, printer-এর IP-র TCP/IP port, আর printer object। `-Published` দিলে AD-তে খোঁজা যায়।
#config
[[term title="DC01 - add a shared printer"]]
PS C:\> pnputil /add-driver C:\Drivers\HP-UPD\*.inf /install
Driver package added successfully.
PS C:\> Add-PrinterDriver -Name "HP Universal Printing PCL 6"
PS C:\> Add-PrinterPort -Name "IP_192.168.10.150" -PrinterHostAddress "192.168.10.150"
PS C:\> Add-Printer -Name "HP-LaserJet-Accounts" -DriverName "HP Universal Printing PCL 6" -PortName "IP_192.168.10.150" -Shared -ShareName "HP-Accounts" -Published -Location "Dhaka Office/Accounts room"
PS C:\> Get-Printer | Format-Table Name, ShareName, Shared, Published, PortName
Name                 ShareName   Shared Published PortName
HP-LaserJet-Accounts HP-Accounts   True      True IP_192.168.10.150
[[/term]]
#explain
- `pnputil /add-driver` → driver driver-store-এ যোগ করে।
- `Add-PrinterDriver` → print server-এ driver install।
- `Add-PrinterPort` → printer-এর IP দিয়ে port।
- `-Shared -ShareName` → network-এ share; `-Location` → user-রা খুঁজতে সুবিধা।
#expected
Printer share ও publish হয়েছে।

@step Group Policy দিয়ে printer deploy করা
#purpose
Accounts OU-র সব user login করলেই printer পাবে; কোনো PC-তে যেতে হবে না।
#config
<figure class="lab-fig"><img src="/images/blog/windows/09-print-management-deploy.svg" alt="Print Management: Deploy with Group Policy" loading="lazy"><figcaption><strong>Tools → Print Management → Print Servers → DC01 → Printers</strong>, printer-এ right-click → <strong>Deploy with Group Policy...</strong></figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/10-deploy-printer-gpo.svg" alt="Deploy with Group Policy: choose GPO, per user, Add, OK" loading="lazy"><figcaption>Accounts OU-তে linked GPO বেছে নিন, <strong>per user</strong> tick, <strong>Add</strong>, তারপর <strong>OK</strong>।</figcaption></figure>
Test-এর জন্য একটা PC-তে হাতে connect করা যায়:
[[term title="PC-ACC01 - connect and test"]]
PS C:\> Add-Printer -ConnectionName "\\DC01\HP-Accounts"
PS C:\> Get-Printer | Where-Object Type -eq Connection | Select-Object Name
Name
----
\\DC01\HP-Accounts
[[/term]]
#explain
**Per user** → user যে PC-তেই login করুক printer পাবে। **Per machine** → ওই PC-র সব user পাবে।
#expected
Accounts user login করলে printer দেখাবে।

@step আটকে থাকা print queue ঠিক করা
#purpose
"Print দিলে কিছুই হয় না, queue-তে আটকে আছে", খুব সাধারণ সমস্যা। Spooler folder খালি করলে ঠিক হয়।
#config
[[term title="DC01 - clear a stuck queue"]]
PS C:\> Get-PrintJob -PrinterName "HP-LaserJet-Accounts"
PS C:\> Stop-Service Spooler -Force
PS C:\> Remove-Item C:\Windows\System32\spool\PRINTERS\* -Force
PS C:\> Start-Service Spooler
PS C:\> Get-Service Spooler
Status   Name               DisplayName
------   ----               -----------
Running  Spooler            Print Spooler
[[/term]]
#explain
Spooler service বন্ধ করে job file মুছে আবার চালু। এতে সব pending job মুছে যায়, তাই user-দের আবার print দিতে বলুন।
#expected
Queue খালি এবং নতুন print কাজ করে।

@step নতুন computer ও user সঠিক OU-তে পাঠানো
#purpose
Default-এ নতুন join হওয়া PC "Computers" container-এ যায়, যেখানে GPO link করা যায় না। Redirect করলে নিজে থেকে সঠিক OU-তে যাবে।
#config
[[term title="DC01 - redirect default containers"]]
PS C:\> redircmp "OU=Computers,OU=Dhaka Office,DC=office,DC=local"
Redirection was successful.
PS C:\> redirusr "OU=Users,OU=Dhaka Office,DC=office,DC=local"
Redirection was successful.
PS C:\> Get-ADComputer -Filter 'Name -like "PC-ACC*"' -SearchBase "CN=Computers,DC=office,DC=local" | Move-ADObject -TargetPath "OU=Computers,OU=Dhaka Office,DC=office,DC=local"
[[/term]]
#explain
- `redirusr` চালানোর আগে "Users" OU তৈরি করে নিন।
- `Move-ADObject` → আগে থেকে থাকা PC-গুলো একসাথে সরানো।
#expected
নতুন PC join করলে সরাসরি Dhaka Office\Computers OU-তে যাবে।

@step Helpdesk-কে password reset অধিকার দেওয়া (delegation)
#purpose
Helpdesk-কে Domain Admin বানানো বিপজ্জনক। Delegation দিয়ে শুধু নির্দিষ্ট কাজের অধিকার দেওয়া হয় (least privilege)।
#config
<figure class="lab-fig"><img src="/images/blog/windows/11-ou-delegation.svg" alt="Delegation of Control Wizard: reset passwords" loading="lazy"><figcaption>OU-তে right-click → <strong>Delegate Control...</strong> → HR-Helpdesk → <strong>Reset user passwords...</strong> ও <strong>Read all user information</strong>।</figcaption></figure>
একই কাজ command দিয়ে (প্রতিটা office-এ repeat করা সহজ):
[[term title="DC01 - dsacls delegation"]]
PS C:\> New-ADGroup -Name "HR-Helpdesk" -GroupScope Global -Path "OU=HR,OU=Dhaka Office,DC=office,DC=local"
PS C:\> dsacls "OU=Dhaka Office,DC=office,DC=local" /I:S /G "OFFICE\HR-Helpdesk:CA;Reset Password;user"
PS C:\> dsacls "OU=Dhaka Office,DC=office,DC=local" /I:S /G "OFFICE\HR-Helpdesk:RPWP;pwdLastSet;user"
PS C:\> dsacls "OU=Dhaka Office,DC=office,DC=local" /I:S /G "OFFICE\HR-Helpdesk:RPWP;lockoutTime;user"
The command completed successfully
[[/term]]
#explain
- `CA;Reset Password` → password reset।
- `pwdLastSet` → "next logon-এ password বদলাতে হবে" set করা।
- `lockoutTime` → locked account unlock করা।
- `/I:S` → শুধু user object-এ (sub-object) প্রযোজ্য।
#expected
Helpdesk password reset করতে পারবে, কিন্তু user মুছতে পারবে না।

@verify
[[term title="DC01 - checks"]]
PS C:\> Get-Printer -ComputerName DC01 | Format-Table Name, ShareName, PrinterStatus
Name                 ShareName   PrinterStatus
HP-LaserJet-Accounts HP-Accounts Normal
PS C:\> Get-ADOrganizationalUnit -Filter * -Properties ProtectedFromAccidentalDeletion | Format-Table Name, ProtectedFromAccidentalDeletion
Name                ProtectedFromAccidentalDeletion
Dhaka Office                                    True
Accounts                                        True
[[/term]]
Test:
- Accounts user login → printer নিজে থেকে আসে, test page print হয়।
- Helpdesk user দিয়ে `Set-ADAccountPassword karim -Reset` → সফল।
- Helpdesk user দিয়ে `Remove-ADUser karim` → "Access is denied"।

**Lab সফল যদি:** Printer GPO দিয়ে আসে এবং helpdesk শুধু অনুমোদিত কাজ করতে পারে।

@trouble
Problem | Possible Cause | Solution
Printer GPO দিয়ে আসে না | GPO ভুল OU-তে বা user সেই OU-তে নেই | `gpresult /r`; GPO link check
Driver install-এ error | Driver package ভুল architecture | 64-bit universal driver ব্যবহার করুন
Print queue বারবার আটকে | Driver সমস্যা বা বড় job | Spooler clear, driver update
Helpdesk reset করতে পারে না | Delegation ভুল OU-তে | `dsacls` দিয়ে সঠিক OU-তে আবার দিন

@summary
আমরা DC01-এ print server চালু করে driver, port ও shared printer তৈরি করেছি, Group Policy দিয়ে department-কে printer দিয়েছি এবং আটকে থাকা queue ঠিক করা শিখেছি। OU গুছিয়ে নতুন object সঠিক OU-তে পাঠিয়েছি এবং delegation দিয়ে helpdesk-কে শুধু password reset ও unlock-এর অধিকার দিয়েছি।

@outcomes
- Windows print server manage করতে পারবেন
- GPO দিয়ে printer deploy করতে পারবেন
- OU design ও bulk OU কাজ করতে পারবেন
- Least privilege মেনে AD delegation করতে পারবেন

@practice
- HR printer-এর জন্য আলাদা GPO বানিয়ে HR OU-তে deploy করুন।
- Printer-এ শুধু Accounts-Staff-কে print অনুমতি দিন (Security tab)।
- Helpdesk-কে Sales OU-তে user তৈরি করার অধিকার দিন।

@seo
description: Windows Server print server, printer share, GPO printer deployment, OU management ও AD delegation বাংলায় step-by-step। Office IT lab।
keywords: Windows print server, deploy printer GPO, OU management, AD delegation, dsacls, Windows Server বাংলা
LAB,
];
