<?php
return [
    'title'   => 'Windows Server Lab 1: Active Directory Domain Setup – Domain Controller, OU, User ও Domain Join',
    'cat'     => 'windows',
    'date'    => '2026-10-02',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows-server-ad-ds-domain-setup.svg',
    'summary' => 'Office IT-র প্রথম কাজ: Windows Server-কে Domain Controller বানানো, OU, group ও user তৈরি (CSV থেকে একসাথে অনেক user), এবং staff PC domain-এ join করা, PowerShell ও GUI দুইভাবেই।',
    'lab'     => <<<'LAB'
@overview
Office-এ PC ১০টার বেশি হলে প্রতিটা PC-তে আলাদা local account manage করা অসম্ভব। **Active Directory Domain Services (AD DS)** দিয়ে প্রত্যেক কর্মী একটা username/password দিয়ে যেকোনো PC-তে login করে, IT এক জায়গা থেকে password reset করে, আর Group Policy ব্যবহার করা যায়। এই lab-এ নতুন office-এর জন্য domain তৈরি করব।

@scenario
Dhaka-র একটা company-তে ৩০ জন কর্মী (Accounts, HR, Sales)। এখন প্রতিটা PC-তে আলাদা account, কেউ চাকরি ছাড়লে সব PC-তে গিয়ে account মুছতে হয়। Owner চান centralized login ও management। IT admin একটা Windows Server দিয়ে **office.local** domain বানাবেন।

@objectives
- Server-এ static IP ও DNS সেট করা
- AD DS role install করে নতুন forest তৈরি করা
- Department অনুযায়ী OU structure বানানো
- Group ও user তৈরি করা (একটা করে ও CSV থেকে bulk)
- Staff PC domain-এ join করা
- Domain controller-এর health check করা

@requirements
- Windows Server 2022 বা 2025 (VM-এ চলবে), কমপক্ষে 4 GB RAM
- Windows 10/11 Pro client PC (Home edition domain join করতে পারে না)
- VMware Workstation, Hyper-V বা VirtualBox
- Server ও PC একই network-এ

@topology
DC01 (Domain Controller + DNS) এবং তিনটা client PC একই LAN 192.168.10.0/24-এ। সব PC-র DNS হবে DC01।

@table
Device | Role | IP Address | Subnet Mask | Gateway | DNS
DC01 | Domain Controller, DNS | 192.168.10.10 | 255.255.255.0 | 192.168.10.1 | 127.0.0.1
PC-ACC01 | Accounts PC | DHCP বা 192.168.10.101 | 255.255.255.0 | 192.168.10.1 | 192.168.10.10
PC-HR01 | HR PC | DHCP | 255.255.255.0 | 192.168.10.1 | 192.168.10.10
Domain | office.local (NetBIOS: OFFICE) | – | – | – | –

@step Server-এর নাম, static IP ও DNS সেট করা
#purpose
Domain controller-এর IP কখনো বদলানো যাবে না, কারণ সব PC তাকে DNS server হিসেবে খোঁজে। DC নিজেকেই DNS হিসেবে ব্যবহার করে।
#config
[[term title="DC01 - name and static IP"]]
PS C:\> Rename-Computer -NewName DC01 -Restart
PS C:\> New-NetIPAddress -InterfaceAlias "Ethernet" -IPAddress 192.168.10.10 -PrefixLength 24 -DefaultGateway 192.168.10.1
PS C:\> Set-DnsClientServerAddress -InterfaceAlias "Ethernet" -ServerAddresses 127.0.0.1
PS C:\> Set-TimeZone -Id "Bangladesh Standard Time"
[[/term]]
#explain
- PowerShell **Run as Administrator** দিয়ে চালান।
- `Rename-Computer` → domain তৈরির **আগে** নাম ঠিক করুন; পরে বদলানো ঝামেলা।
- `New-NetIPAddress` → static IP, `/24` = 255.255.255.0।
- DNS `127.0.0.1` → DC নিজেই DNS server হবে।
#expected
Restart-এর পরে `ipconfig`-এ 192.168.10.10।

@step AD DS role install করে নতুন forest তৈরি করা
#purpose
Server-কে domain controller বানানো। নতুন company-র জন্য "new forest" তৈরি হয়, সাথে DNS-ও install হয়।
#config
[[term title="DC01 - promote to domain controller"]]
PS C:\> Install-WindowsFeature AD-Domain-Services -IncludeManagementTools
Success Restart Needed Exit Code      Feature Result
------- -------------- ---------      --------------
True    No             Success        {Active Directory Domain Services, Group P...
PS C:\> Install-ADDSForest -DomainName "office.local" -DomainNetbiosName "OFFICE" -InstallDns -SafeModeAdministratorPassword (Read-Host -AsSecureString "DSRM password")
DSRM password: ************
The target server will be configured as a domain controller and restarted when this operation is complete.
[Y] Yes  [A] Yes to All  [N] No  [L] No to All  [S] Suspend  [?] Help (default is "Y"): Y
[[/term]]
**GUI পদ্ধতি:**
<figure class="lab-fig"><img src="/images/blog/windows/01-sm-add-roles.svg" alt="Server Manager: Manage, Add Roles and Features" loading="lazy"><figcaption><strong>Server Manager → Manage → Add Roles and Features</strong></figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/02-adds-role.svg" alt="Select Active Directory Domain Services role" loading="lazy"><figcaption><strong>Active Directory Domain Services</strong> tick দিয়ে management tools সহ Install।</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/03-adds-new-forest.svg" alt="Deployment Configuration: Add a new forest office.local" loading="lazy"><figcaption>হলুদ flag → <strong>Promote this server to a domain controller → Add a new forest</strong>, Root domain <em>office.local</em>।</figcaption></figure>
#explain
- `Install-WindowsFeature` → role install (এখনো DC নয়)।
- `Install-ADDSForest` → নতুন forest ও domain তৈরি করে DC বানায়।
- **DSRM password** → Directory Services Restore Mode-এর password; AD repair-এ লাগে, নিরাপদে লিখে রাখুন।
> tip: Real company-তে নিজের domain-এর subdomain (যেমন `ad.yourcompany.com`) ব্যবহার করা ভালো; `.local` lab-এর জন্য ঠিক আছে।
#expected
Server restart হবে; তারপর `OFFICE\Administrator` দিয়ে login করুন।

@step Department অনুযায়ী OU তৈরি করা
#purpose
OU (Organizational Unit) হলো folder-এর মতো, যেখানে user ও computer রাখা হয়। আলাদা OU-তে আলাদা Group Policy দেওয়া যায়।
#config
[[term title="DC01 - organisational units"]]
PS C:\> New-ADOrganizationalUnit -Name "Dhaka Office" -Path "DC=office,DC=local"
PS C:\> "Accounts","HR","Sales","Computers" | ForEach-Object { New-ADOrganizationalUnit -Name $_ -Path "OU=Dhaka Office,DC=office,DC=local" }
PS C:\> Get-ADOrganizationalUnit -Filter * | Select-Object Name
Name
----
Domain Controllers
Dhaka Office
Accounts
HR
Sales
Computers
[[/term]]
#explain
- `-Path "DC=office,DC=local"` → domain-এর root-এ OU।
- `ForEach-Object` → একসাথে চারটা sub-OU।
#expected
Active Directory Users and Computers-এ Dhaka Office-এর নিচে চারটা OU।

@step Group ও user তৈরি করা
#purpose
Permission সবসময় **group**-কে দিন, ব্যক্তিকে নয়। নতুন কর্মী এলে শুধু group-এ যোগ করলেই সব অনুমতি পাবে।
#config
[[term title="DC01 - one user and a group"]]
PS C:\> New-ADGroup -Name "Accounts-Staff" -GroupScope Global -Path "OU=Accounts,OU=Dhaka Office,DC=office,DC=local"
PS C:\> New-ADUser -Name "Karim Hasan" -GivenName Karim -Surname Hasan -SamAccountName karim -UserPrincipalName karim@office.local -Department Accounts -Path "OU=Accounts,OU=Dhaka Office,DC=office,DC=local" -AccountPassword (Read-Host -AsSecureString "Password") -ChangePasswordAtLogon $true -Enabled $true
PS C:\> Add-ADGroupMember -Identity "Accounts-Staff" -Members karim
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/04-aduc-new-user.svg" alt="ADUC: New Object - User" loading="lazy"><figcaption>GUI: <strong>Tools → Active Directory Users and Computers</strong>, OU-তে right-click → <strong>New → User</strong>।</figcaption></figure>
#explain
- `SamAccountName` → login নাম (karim)।
- `ChangePasswordAtLogon $true` → প্রথম login-এ user নিজের password দেবে।
#expected
Accounts OU-তে Karim Hasan ও Accounts-Staff group।

@step CSV থেকে একসাথে অনেক user তৈরি করা
#purpose
HR সাধারণত Excel-এ staff list দেয়; একটা একটা করে user বানানো সময়সাপেক্ষ ও ভুলপ্রবণ।
#config
`C:\staff.csv` (Excel থেকে CSV হিসেবে save):
<pre class="code"><code>First,Last,User,Dept
Nusrat,Jahan,nusrat,HR
Tanvir,Ahmed,tanvir,Sales
Sadia,Islam,sadia,Accounts</code></pre>
[[term title="DC01 - bulk import"]]
PS C:\> $pw = Read-Host -AsSecureString "Temporary password"
PS C:\> Import-Csv C:\staff.csv | ForEach-Object { New-ADUser -Name "$($_.First) $($_.Last)" -GivenName $_.First -Surname $_.Last -SamAccountName $_.User -UserPrincipalName "$($_.User)@office.local" -Department $_.Dept -Path "OU=$($_.Dept),OU=Dhaka Office,DC=office,DC=local" -AccountPassword $pw -ChangePasswordAtLogon $true -Enabled $true }
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | Select-Object Name, SamAccountName
Name         SamAccountName
----         --------------
Karim Hasan  karim
Nusrat Jahan nusrat
Tanvir Ahmed tanvir
Sadia Islam  sadia
[[/term]]
#explain
`Import-Csv` প্রতিটা লাইন পড়ে, `$_.Dept` দিয়ে user সঠিক department OU-তে যায়।
#expected
সব user নিজ নিজ OU-তে।

@step Client PC domain-এ join করা
#purpose
PC domain-এ যুক্ত হলে কর্মীরা domain account দিয়ে login করবে এবং Group Policy প্রয়োগ হবে।
#config
[[term title="PC-ACC01 - join the domain"]]
PS C:\> Set-DnsClientServerAddress -InterfaceAlias "Ethernet" -ServerAddresses 192.168.10.10
PS C:\> Add-Computer -DomainName office.local -OUPath "OU=Computers,OU=Dhaka Office,DC=office,DC=local" -Credential OFFICE\Administrator -Restart
[[/term]]
#explain
- PC-র DNS **অবশ্যই** DC01 হতে হবে, নাহলে domain খুঁজে পাবে না (সবচেয়ে সাধারণ ভুল)।
- `-OUPath` → computer সরাসরি Computers OU-তে যাবে।
- GUI: System → About → **Domain or workgroup** → Change → Domain: office.local।
#expected
Restart-এর পরে login screen-এ "Sign in to: OFFICE"; `OFFICE\karim` দিয়ে login।

@verify
[[term title="DC01 - health checks"]]
PS C:\> Get-ADComputer -Filter * | Select-Object Name
Name
----
DC01
PC-ACC01
PS C:\> dcdiag /test:Advertising /test:DNS /q
PS C:\> Get-Service adws, kdc, netlogon, dns | Select-Object Name, Status
Name     Status
----     ------
adws    Running
dns     Running
kdc     Running
netlogon Running
[[/term]]
- `dcdiag /q` কিছু না দেখালে মানে সব test pass।
- PC-তে `whoami` → `office\karim`।
- PC-তে `nltest /dsgetdc:office.local` → DC01 দেখাবে।

**Lab সফল যদি:** PC domain-এ joined, domain user login করতে পারে এবং dcdiag কোনো error দেখায় না।

@trouble
Problem | Possible Cause | Solution
"An Active Directory Domain Controller could not be contacted" | PC-র DNS DC01 নয় | PC-র DNS 192.168.10.10 দিন
Domain join option নেই | Windows Home edition | Pro/Enterprise edition লাগবে
Promote-এর সময় error | Static IP নেই বা নাম পরে বদলানো | Static IP দিয়ে আবার চেষ্টা করুন
User login করতে পারে না | Account disabled বা password policy | `Enable-ADAccount`, password জটিলতা check

@summary
আমরা Windows Server-কে static IP দিয়ে DC01 নাম দিয়েছি, AD DS install করে office.local forest তৈরি করেছি, department অনুযায়ী OU, group ও user (CSV থেকে bulk) বানিয়েছি এবং client PC domain-এ join করেছি। Health check দিয়ে domain controller-এর অবস্থা verify করেছি।

@outcomes
- Domain Controller install ও configure করতে পারবেন
- OU design করে user ও group manage করতে পারবেন
- PowerShell দিয়ে bulk user তৈরি করতে পারবেন
- PC domain join ও domain সমস্যা troubleshoot করতে পারবেন

@practice
- দ্বিতীয় server (DC02) যোগ করে additional domain controller বানান।
- `Set-ADAccountPassword` দিয়ে একজন user-এর password reset করুন।
- নিষ্ক্রিয় user খুঁজতে `Search-ADAccount -AccountInactive -TimeSpan 90` চালান।

@seo
description: Windows Server Active Directory domain setup বাংলায় step-by-step: domain controller, OU, user, CSV bulk import ও domain join, PowerShell ও GUI দিয়ে।
keywords: Active Directory setup, Windows Server domain controller, AD DS install, OU user creation, domain join, Windows Server বাংলা
LAB,
];
