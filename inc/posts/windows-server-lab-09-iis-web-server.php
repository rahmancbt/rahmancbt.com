<?php
return [
    'title'   => 'Windows Server Lab 9: IIS Web Server Installation, HTTPS ও Application Hosting',
    'cat'     => 'windows',
    'date'    => '2026-11-28',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows/24-iis-add-website.svg',
    'diagram' => false,
    'summary' => 'IIS install করে নিজস্ব application pool ও host name সহ intranet site বানানো, HTTPS যোগ, staff-এর জন্য Windows login দিয়ে auto sign-in এবং ASP.NET Core app host করা।',
    'lab'     => <<<'LAB'
@overview
অনেক office intranet, attendance system বা নিজস্ব ERP **IIS (Internet Information Services)**-এ চালায়। এই lab-এ intranet site সঠিকভাবে বানাব: নিজস্ব folder, নিজস্ব application pool, সহজ নাম, HTTPS, আর Windows authentication, যাতে staff password না দিয়েই ঢুকতে পারে।

@scenario
Company-র HR একটা intranet portal চায় যেখানে notice ও form থাকবে, এবং IT team-এর বানানো একটা ছোট ERP app (.NET) host করতে হবে। শর্ত: সবাই `https://intranet.office.local` দিয়ে খুলবে, শুধু domain user-রাই ঢুকতে পারবে, আর আলাদা login লাগবে না।

@objectives
- IIS ও প্রয়োজনীয় feature install করা
- Application pool সহ website তৈরি করা
- DNS record দিয়ে সহজ নাম দেওয়া
- Certificate ও HTTPS binding যোগ করা
- Windows authentication চালু করা
- ASP.NET Core application host করা এবং log পড়া

@requirements
- Windows Server (WEB01, 192.168.10.40), domain member
- Lab 1–2-এর DC01 (DNS-এর জন্য)
- .NET Hosting Bundle (app-এর .NET version অনুযায়ী)
- Domain-joined client PC

@topology
Client PC → DNS (DC01) intranet.office.local → WEB01 IIS → site "intranet" (C:\inetpub\intranet) ও app "erp"।

@table
Item | Value | Purpose
Web server | WEB01, 192.168.10.40 | IIS
Site | intranet, C:\inetpub\intranet | Intranet portal
Application pool | intranet, erp (No Managed Code) | আলাদা process
Bindings | http :80, https :443 host intranet.office.local | Access
Authentication | Windows (anonymous off) | Auto sign-in

@step IIS install করা
#purpose
Web server role ও দরকারি feature (ASP.NET, Windows auth, management console) install করা।
#config
[[term title="WEB01 - install IIS"]]
PS C:\> Install-WindowsFeature Web-Server, Web-Asp-Net45, Web-Windows-Auth, Web-Mgmt-Console -IncludeManagementTools
Success Restart Needed Exit Code      Feature Result
True    No             Success        {ASP.NET 4.8, Web Server (IIS), Windows Au...
PS C:\> Invoke-WebRequest http://localhost -UseBasicParsing | Select-Object StatusCode
StatusCode
       200
[[/term]]
#explain
`Web-Windows-Auth` না থাকলে পরে Windows authentication চালু করা যাবে না।
#expected
`http://localhost`-এ IIS default page (200)।

@step Application pool ও website তৈরি করা
#purpose
প্রতিটা site-এর আলাদা application pool থাকলে একটা app crash করলে অন্যটা বন্ধ হয় না।
#config
[[term title="WEB01 - create the intranet site"]]
PS C:\> New-Item C:\inetpub\intranet -ItemType Directory | Out-Null
PS C:\> Set-Content C:\inetpub\intranet\index.html "<h1>Office Intranet</h1><p>Welcome to the Dhaka office portal.</p>"
PS C:\> Import-Module WebAdministration
PS C:\> New-WebAppPool -Name "intranet"
PS C:\> New-Website -Name "intranet" -PhysicalPath "C:\inetpub\intranet" -Port 80 -HostHeader "intranet.office.local" -ApplicationPool "intranet"
Name             ID   State      Physical Path                  Bindings
intranet         2    Started    C:\inetpub\intranet            http *:80:intranet.office.local
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/24-iis-add-website.svg" alt="IIS Manager: Add Website" loading="lazy"><figcaption>GUI: <strong>IIS Manager → Sites → Add Website...</strong></figcaption></figure>
#explain
`-HostHeader` → একই IP ও port-এ একাধিক site চালানো যায়; browser কোন নাম চাইছে তা দিয়ে IIS site আলাদা করে।
#expected
Site "Started"।

@step DNS record দেওয়া
#purpose
সব PC যেন `intranet.office.local` নাম চিনতে পারে।
#config
[[term title="DC01 - DNS record"]]
PS C:\> Add-DnsServerResourceRecordA -ZoneName office.local -Name intranet -IPv4Address 192.168.10.40
[[/term]]
#explain
Lab 2-এ intranet CNAME বানানো থাকলে আগে সেটা মুছুন (`Remove-DnsServerResourceRecord`), কারণ একই নামে A আর CNAME থাকতে পারে না।
#expected
PC-তে `nslookup intranet.office.local` → 192.168.10.40।

@step HTTPS যোগ করা
#purpose
Login ও data encrypt করা। Production-এ internal CA (AD CS) বা public CA-র certificate; lab-এ self-signed।
#config
[[term title="WEB01 - certificate and HTTPS binding"]]
PS C:\> $cert = New-SelfSignedCertificate -DnsName "intranet.office.local" -CertStoreLocation Cert:\LocalMachine\My
PS C:\> New-WebBinding -Name "intranet" -Protocol https -Port 443 -HostHeader "intranet.office.local" -SslFlags 1
PS C:\> (Get-WebBinding -Name "intranet" -Protocol https).AddSslCertificate($cert.Thumbprint, "my")
PS C:\> Get-WebBinding -Name intranet | Format-Table protocol, bindingInformation, sslFlags
protocol bindingInformation               sslFlags
http     *:80:intranet.office.local              0
https    *:443:intranet.office.local             1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/25-iis-https-binding.svg" alt="IIS Edit Site Binding: https with SNI and certificate" loading="lazy"><figcaption>GUI: site → <strong>Bindings... → Add</strong> → https, host name, <em>Require Server Name Indication</em>, certificate।</figcaption></figure>
#explain
- `-SslFlags 1` → SNI চালু; একাধিক HTTPS site একই IP-তে।
- Self-signed certificate browser-এ warning দেখায়; domain-এ internal CA দিলে সব PC নিজে থেকে বিশ্বাস করে।
#expected
`https://intranet.office.local` খোলে (lab-এ warning সহ)।

@step Windows authentication চালু করা
#purpose
Domain user-রা নিজের PC login দিয়েই site-এ ঢুকবে; বাইরের কেউ ঢুকতে পারবে না।
#config
[[term title="WEB01 - Windows authentication"]]
PS C:\> Set-WebConfigurationProperty -Filter /system.webServer/security/authentication/anonymousAuthentication -Name enabled -Value false -PSPath IIS:\ -Location "intranet"
PS C:\> Set-WebConfigurationProperty -Filter /system.webServer/security/authentication/windowsAuthentication -Name enabled -Value true -PSPath IIS:\ -Location "intranet"
[[/term]]
#explain
Browser যেন password না চেয়ে নিজে login পাঠায়, তাই GPO দিয়ে site-টা **Local intranet zone**-এ রাখুন (Site to Zone Assignment List)।
#expected
Domain PC থেকে site খুললে কোনো login prompt আসবে না।

@step ASP.NET Core application host করা
#purpose
IT team-এর ERP app intranet-এর নিচে `/erp` path-এ চালানো।
#config
প্রথমে server-এ app-এর .NET version-এর **Hosting Bundle** install করুন, তারপর:
[[term title="WEB01 - ERP app under the intranet site"]]
PS C:\> New-WebAppPool -Name "erp"
PS C:\> Set-ItemProperty IIS:\AppPools\erp -Name managedRuntimeVersion -Value ""
PS C:\> New-WebApplication -Site "intranet" -Name "erp" -PhysicalPath "C:\inetpub\apps\erp" -ApplicationPool "erp"
PS C:\> icacls C:\inetpub\apps\erp /grant "IIS AppPool\erp:(OI)(CI)RX"
PS C:\> Restart-WebAppPool -Name "erp"
[[/term]]
#explain
- `managedRuntimeVersion ""` → **No Managed Code**; .NET Core runtime নিজে app চালায়।
- `IIS AppPool\erp` → pool-এর নিজস্ব identity; folder পড়ার অনুমতি দিতে হয়।
#expected
`https://intranet.office.local/erp` খোলে।

@verify
[[term title="PC-ACC01 - test as a domain user"]]
PS C:\> Invoke-WebRequest https://intranet.office.local -UseDefaultCredentials -UseBasicParsing | Select-Object StatusCode, StatusDescription
StatusCode StatusDescription
       200 OK
[[/term]]
[[term title="WEB01 - IIS logs"]]
PS C:\> Get-Content C:\inetpub\logs\LogFiles\W3SVC2\u_ex261201.log -Tail 3
2026-12-01 09:40:12 192.168.10.40 GET /erp/ - 443 OFFICE\karim 192.168.10.104 Mozilla/5.0 - 200 0 0 46
2026-12-01 09:40:15 192.168.10.40 GET /erp/api/stock - 443 OFFICE\karim 192.168.10.104 Mozilla/5.0 - 500 0 0 812
2026-12-01 09:41:02 192.168.10.40 GET /reports - 443 - 192.168.10.120 Mozilla/5.0 - 401 2 5 1
[[/term]]
Log-এ username (OFFICE\karim) দেখা মানে Windows authentication কাজ করছে। Status code-এর অর্থ:

Status | Meaning | Usual fix
401 | Sign-in হয়নি | Authentication setting ও intranet zone
403 | Forbidden | App pool identity-র NTFS permission
500 / 500.30 | Application crash | Application Event Log, Hosting Bundle
503 | App pool বন্ধ | Pool চালু করুন; identity password

**Lab সফল যদি:** Domain user HTTPS-এ login ছাড়াই site ও /erp খুলতে পারে।

@trouble
Problem | Possible Cause | Solution
Site খোলে না, অন্য site খোলে | Host header বা DNS ভুল | Binding host name ও DNS record মিলিয়ে দেখুন
বারবার login চায় | Site intranet zone-এ নেই | GPO দিয়ে Local intranet zone
500.30 error | Hosting Bundle নেই বা version মেলে না | সঠিক Hosting Bundle install করে IIS restart
503 Service Unavailable | App pool stopped | `Start-WebAppPool`; Event Viewer দেখুন

@summary
আমরা IIS install করে আলাদা application pool সহ intranet site বানিয়েছি, DNS দিয়ে নাম দিয়েছি, HTTPS binding যোগ করেছি, Windows authentication চালু করেছি, ASP.NET Core app `/erp`-এ host করেছি এবং IIS log পড়ে status code বুঝেছি।

@outcomes
- IIS site ও application pool configure করতে পারবেন
- HTTPS binding ও certificate ব্যবহার করতে পারবেন
- Windows authentication দিয়ে intranet সুরক্ষিত করতে পারবেন
- .NET app host ও IIS log দিয়ে troubleshoot করতে পারবেন

@practice
- URL Rewrite install করে HTTP থেকে HTTPS-এ redirect দিন।
- AD CS থেকে certificate নিয়ে self-signed বদলে দিন।
- `/erp`-এ শুধু Accounts-Staff group-কে অনুমতি দিন (Authorization Rules)।

@seo
description: Windows Server IIS web server setup বাংলায় step-by-step: site, application pool, HTTPS binding, Windows authentication, ASP.NET Core hosting ও IIS log।
keywords: IIS installation, IIS HTTPS binding, Windows authentication IIS, ASP.NET Core hosting, IIS application pool, Windows Server বাংলা
LAB,
];
