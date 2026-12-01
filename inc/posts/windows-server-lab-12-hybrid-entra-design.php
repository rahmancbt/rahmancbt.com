<?php
return [
    'title'   => 'Windows Server Lab 12: Hybrid Active Directory ও Microsoft Entra ID Integration, Infrastructure Design ও Troubleshooting',
    'cat'     => 'windows',
    'date'    => '2026-12-01',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/windows/31-entra-connect-sign-in.svg',
    'diagram' => false,
    'summary' => 'On-premises Active Directory-কে Microsoft Entra ID-র সাথে যুক্ত করে Windows ও Microsoft 365-এ একই account, তারপর একটা পূর্ণ office server infrastructure design এবং প্রমাণিত checklist দিয়ে troubleshooting।',
    'lab'     => <<<'LAB'
@overview
বেশিরভাগ company এখন **Microsoft 365** ব্যবহার করে। **Hybrid identity** মানে প্রত্যেক কর্মীর একটাই account: office PC-তে login আর Outlook, Teams, OneDrive একই username ও password দিয়ে। এই lab-এ আগের labs-এর office.local domain-কে **Microsoft Entra ID** (আগে Azure AD)-র সাথে যুক্ত করব, তারপর পুরো infrastructure design ও troubleshooting checklist দেখব।

@scenario
Company Microsoft 365 কিনেছে (domain rahmancbt.com verified)। এখন কর্মীদের দুটো password: একটা PC-র, একটা email-এর। প্রায়ই password ভুলে যায়, helpdesk-এর চাপ বাড়ে। IT manager চান একটা password, এবং ভবিষ্যতে PC-গুলো Intune দিয়ে manage করা।

@objectives
- UPN suffix যোগ করে user-দের cloud-ready করা
- Microsoft Entra Connect Sync install ও configure করা
- Sync cycle চালানো ও cloud-এ user verify করা
- PC-গুলো Microsoft Entra hybrid join করা
- পূর্ণ office infrastructure design বোঝা
- Domain troubleshooting checklist প্রয়োগ করা

@requirements
- Lab 1-এর office.local domain
- Microsoft 365 / Entra ID tenant, verified domain (যেমন rahmancbt.com)
- Global Administrator বা Hybrid Identity Administrator (cloud) ও Enterprise Admin (AD)
- SYNC01 member server (DC-তে না রাখা ভালো)
- Microsoft IdFix tool (data পরিষ্কারের জন্য)

@topology
office.local AD (DC01, DC02) → SYNC01 (Entra Connect Sync) → Microsoft Entra ID → Microsoft 365। Hybrid-joined PC দুই জায়গাতেই registered।

@table
Item | Value | Purpose
On-prem domain | office.local | Existing AD
Cloud domain | rahmancbt.com | Microsoft 365 sign-in
UPN | username@rahmancbt.com | উভয় জায়গায় একই login
Sync server | SYNC01 | Entra Connect Sync
Sign-in method | Password Hash Synchronization + SSO | সহজ ও নির্ভরযোগ্য

@step UPN suffix যোগ করে user প্রস্তুত করা
#purpose
`.local` নাম cloud-এ ব্যবহার করা যায় না। User-দের sign-in নাম verified domain-এ (karim@rahmancbt.com) হতে হবে।
#config
[[term title="DC01 - UPN suffix and user names"]]
PS C:\> Get-ADForest | Set-ADForest -UPNSuffixes @{Add="rahmancbt.com"}
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | ForEach-Object { Set-ADUser $_ -UserPrincipalName "$($_.SamAccountName)@rahmancbt.com" }
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | Select-Object -First 3 SamAccountName, UserPrincipalName
SamAccountName UserPrincipalName
karim          karim@rahmancbt.com
nusrat         nusrat@rahmancbt.com
tanvir         tanvir@rahmancbt.com
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/32-upn-suffix.svg" alt="AD Domains and Trusts: UPN Suffixes, Add" loading="lazy"><figcaption>GUI: <strong>Active Directory Domains and Trusts</strong> → উপরের item-এ right-click → <strong>Properties → UPN Suffixes</strong> → Add।</figcaption></figure>
#explain
- UPN suffix → AD-তে বিকল্প login domain।
- `mail` attribute-ও পূরণ করুন এবং **IdFix** দিয়ে duplicate ও ভুল value খুঁজে ঠিক করুন।
#expected
সব user-এর UPN @rahmancbt.com।

@step Microsoft Entra Connect Sync install করা
#purpose
Entra Connect on-premises user cloud-এ copy (sync) করে এবং password hash পাঠায়, যাতে একই password কাজ করে।
#config
1. SYNC01-এ Microsoft Entra Connect Sync download করে install।
2. **Customize** বেছে নিন (Express নয়, যাতে OU filtering করা যায়)।
3. **User sign-in:** Password Hash Synchronization + **Enable single sign-on**।
4. Cloud admin ও AD Enterprise Admin দিয়ে connect।
5. **Domain/OU Filtering:** শুধু আসল staff-এর OU (Dhaka Office)।
<figure class="lab-fig"><img src="/images/blog/windows/31-entra-connect-sign-in.svg" alt="Entra Connect Sync: Password Hash Synchronization" loading="lazy"><figcaption>User sign-in page: <strong>Password Hash Synchronization</strong> ও <strong>Enable single sign-on</strong>।</figcaption></figure>
#explain
- **Password Hash Sync** সবচেয়ে সহজ ও resilient: office internet বা DC বন্ধ থাকলেও Microsoft 365 login চলে।
- Service account, test account বা disabled account sync না করতে OU filtering।
> tip: সহজ single-forest office-এর জন্য হালকা **Entra Cloud Sync** agent-ও আছে, portal থেকে manage হয়। জটিল সুবিধা (device writeback, জটিল filtering) লাগলে Connect Sync।
#expected
Configuration শেষে প্রথম sync নিজে থেকে চলবে।

@step Sync চালানো ও cloud-এ verify করা
#purpose
পরিবর্তন প্রতি ৩০ মিনিটে sync হয়; জরুরি হলে হাতে চালানো যায়। Cloud-এ user এসেছে কিনা নিশ্চিত হওয়া।
#config
[[term title="SYNC01 - sync cycle"]]
PS C:\> Import-Module ADSync
PS C:\> Get-ADSyncScheduler | Select-Object SyncCycleEnabled, CurrentlyEffectiveSyncCycleInterval
SyncCycleEnabled CurrentlyEffectiveSyncCycleInterval
            True 00:30:00
PS C:\> Start-ADSyncSyncCycle -PolicyType Delta
Result
Success
[[/term]]
[[term title="Admin PC - check synced users"]]
PS C:\> Install-Module Microsoft.Graph.Users -Scope CurrentUser
PS C:\> Connect-MgGraph -Scopes "User.Read.All"
Welcome to Microsoft Graph!
PS C:\> Get-MgUser -Filter "onPremisesSyncEnabled eq true" -ConsistencyLevel eventual -CountVariable n -All | Select-Object DisplayName, UserPrincipalName
DisplayName  UserPrincipalName
Karim Hasan  karim@rahmancbt.com
Nusrat Jahan nusrat@rahmancbt.com
[[/term]]
#explain
- `-PolicyType Delta` → শুধু পরিবর্তন; `Initial` → সব আবার।
- `onPremisesSyncEnabled eq true` → AD থেকে sync হওয়া user।
#expected
Cloud-এ AD-র user, এবং তারা একই password দিয়ে Microsoft 365-এ login করতে পারে।

@step PC-গুলো Microsoft Entra hybrid join করা
#purpose
Hybrid-joined PC Intune দিয়ে manage করা যায় এবং Conditional Access-এ "company PC" হিসেবে চেনা যায়।
#config
Entra Connect-এ **Configure device options → Microsoft Entra hybrid join** → Windows 10 বা নতুন → forest বেছে নিন। পরের sync ও PC restart-এর পরে PC-তে:
[[term title="PC-ACC01 - device state"]]
C:\> dsregcmd /status
+----------------------------------------------------------------------+
| Device State                                                         |
+----------------------------------------------------------------------+
             AzureAdJoined : YES
          EnterpriseJoined : NO
              DomainJoined : YES
                DomainName : OFFICE
[[/term]]
#explain
`AzureAdJoined : YES` আর `DomainJoined : YES` দুটোই মানে hybrid joined।
#expected
Entra admin center → Devices-এ PC "Microsoft Entra hybrid joined"।

@step Office infrastructure design
#purpose
এই series-এর সব lab মিলিয়ে ৫০–১৫০ জনের office-এর একটা প্রমাণিত design।
#config
Server | Roles | Lab
DC01, DC02 | AD DS, DNS, DHCP failover; দুই DC আলাদা host-এ | 1, 2
FS01 | File server, FSRM, shadow copy, print server | 4, 5
HV01, HV02 | Hyper-V host, SET teaming, Hyper-V Replica | 7, 8
RDS01 | Remote staff ও accounting app | 8
WEB01 | IIS: intranet ও নিজস্ব app | 9
LOG01 | Event forwarding / SIEM | 10
SYNC01 | Entra Connect Sync | 12
BACKUP | প্রতিরাতের backup + off-site (S3) | 8, AWS 3
#explain
Design-এর নিয়ম:
- **Role আলাদা:** DC-তে অতিরিক্ত কিছু নয়।
- **Single point of failure নয়:** দুই DC, teamed NIC, দুই host।
- **Network segment:** server, staff, guest, camera, printer আলাদা VLAN ও ACL।
- **Least privilege:** নামযুক্ত admin account, delegated helpdesk, Domain Admins শুধু দরকারে।
- **3-2-1 backup** ও প্রতি তিন মাসে restore test।
- **Documentation:** IP plan, password manager-এ password, বাস্তবের সাথে মেলে এমন diagram।
#expected
নিজের office-এর জন্য এই table অনুযায়ী একটা plan লিখতে পারবেন।

@step Domain troubleshooting checklist
#purpose
"কিছুই কাজ করছে না" অবস্থায় এই ক্রমে check করলে কয়েক মিনিটে কারণ পাওয়া যায়।
#config
[[term title="DC01 - health check in order"]]
C:\> dcdiag /q
C:\> repadmin /replsummary
Source DSA          largest delta    fails/total %%   error
 DC01                      05m:01s    0 /   5    0
 DC02                      04m:47s    0 /   5    0
PS C:\> Get-Service adws, kdc, netlogon, dns, dhcpserver, w32time | Format-Table Name, Status
Name       Status
adws       Running
dhcpserver Running
dns        Running
kdc        Running
netlogon   Running
w32time    Running
C:\> w32tm /monitor /domain:office.local
DC01.office.local[192.168.10.10:123]:
    NTP: +0.0000000s offset from DC01.office.local
[[/term]]
#explain
Symptom | First check
"Domain not available" | PC-র DNS DC-তে? `nltest /dsgetdc`
এক DC-র পরিবর্তন অন্যটায় নেই | `repadmin /replsummary`, site-এর মধ্যে firewall
Random login fail, Kerberos error | সময়: `w32tm /monitor` (৫ মিনিটের বেশি পার্থক্য নয়)
Group Policy apply হয় না | `gpresult /h`, object সঠিক OU-তে, `dcdiag /test:sysvolcheck`
Microsoft 365 password পুরনো | Entra Connect: `Start-ADSyncSyncCycle`, Synchronization Service Manager
#expected
`dcdiag /q` কিছু না দেখালে DC সুস্থ।

@verify
- `Get-MgUser` দিয়ে synced user দেখা যায় এবং তারা নিজের AD password দিয়ে office.com-এ login করে।
- AD-তে password বদলালে ২ মিনিটের মধ্যে cloud-এ নতুন password কাজ করে।
- `dsregcmd /status`-এ AzureAdJoined ও DomainJoined দুটোই YES।
- Troubleshooting checklist-এর সব command কোনো error দেখায় না।

**Lab সফল যদি:** একটা account দিয়ে Windows ও Microsoft 365 দুই জায়গায় login হয় এবং PC hybrid joined।

@trouble
Problem | Possible Cause | Solution
User cloud-এ যায় না | OU filtering-এ OU নেই বা IdFix error | Filtering ও Synchronization Service Manager-এর error দেখুন
Cloud-এ user@tenant.onmicrosoft.com দেখায় | UPN suffix verified domain নয় | UPN ঠিক করে sync
Password cloud-এ কাজ করে না | Password hash sync বন্ধ | Entra Connect-এ PHS চালু করে full sync
PC hybrid join হয় না | SCP configure হয়নি বা PC sync OU-তে নেই | Device options আবার চালান; computer OU filtering-এ যোগ

@summary
আমরা UPN suffix দিয়ে user-দের cloud-ready করেছি, Microsoft Entra Connect Sync-এ password hash sync ও SSO দিয়ে AD ও Entra ID যুক্ত করেছি, sync verify করেছি, PC hybrid join করেছি, এবং এই series-এর সব lab মিলিয়ে একটা office infrastructure design ও domain troubleshooting checklist তৈরি করেছি।

@outcomes
- Hybrid identity (AD + Entra ID) configure করতে পারবেন
- Entra Connect Sync manage ও troubleshoot করতে পারবেন
- Hybrid device join verify করতে পারবেন
- পূর্ণ office server infrastructure design করতে পারবেন
- ক্রমানুসারে domain সমস্যা সমাধান করতে পারবেন

@practice
- Entra ID-তে সব user-এর জন্য MFA চালু করে Conditional Access policy বানান।
- Self-service password reset (SSPR) ও password writeback চালু করুন।
- নিজের office-এর জন্য design table পূরণ করে IP plan লিখুন।

@seo
description: Hybrid Active Directory ও Microsoft Entra ID integration বাংলায় step-by-step: UPN suffix, Entra Connect Sync, password hash sync, hybrid join, infrastructure design ও troubleshooting।
keywords: Microsoft Entra Connect, hybrid identity, Azure AD Connect, password hash sync, hybrid join, Windows Server বাংলা
LAB,
];
