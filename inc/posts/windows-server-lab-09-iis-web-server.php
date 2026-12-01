<?php
return [
    'title'   => 'Windows Server Lab 9: IIS web server and application hosting',
    'cat'     => 'windows',
    'date'    => '2026-11-28',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows/24-iis-add-website.svg',
    'summary' => 'Install IIS, host an intranet site with its own application pool and host name, add HTTPS, turn on Windows sign-in for staff, and host an ASP.NET Core application.',
    'body'    => <<<'HTML'
<p class="lead">Many offices run an intranet, a time-attendance system or an in-house ERP on IIS. This lab builds an intranet site the right way: its own folder, its own application pool, a friendly name, HTTPS and Windows sign-in, so staff open it without typing a password.</p>

<h2>Step 1: Install IIS</h2>
[[term title="WEB01 - install IIS"]]
PS C:\> Install-WindowsFeature Web-Server, Web-Asp-Net45, Web-Windows-Auth, Web-Mgmt-Console -IncludeManagementTools
Success Restart Needed Exit Code      Feature Result
------- -------------- ---------      --------------
True    No             Success        {ASP.NET 4.8, Web Server (IIS), Windows Au...
PS C:\> Invoke-WebRequest http://localhost -UseBasicParsing | Select-Object StatusCode
StatusCode
----------
       200
[[/term]]

<h2>Step 2: Site folder, application pool and website</h2>
<p>Every site gets its own application pool, so a crash in one application does not stop the others.</p>
[[term title="WEB01 - create the intranet site"]]
PS C:\> New-Item C:\inetpub\intranet -ItemType Directory | Out-Null
PS C:\> Set-Content C:\inetpub\intranet\index.html "<h1>Office Intranet</h1><p>Welcome to the Dhaka office portal.</p>"
PS C:\> Import-Module WebAdministration
PS C:\> New-WebAppPool -Name "intranet"
PS C:\> New-Website -Name "intranet" -PhysicalPath "C:\inetpub\intranet" -Port 80 -HostHeader "intranet.office.local" -ApplicationPool "intranet"
Name             ID   State      Physical Path                  Bindings
----             --   -----      -------------                  --------
intranet         2    Started    C:\inetpub\intranet            http *:80:intranet.office.local
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/24-iis-add-website.svg" alt="IIS Manager: Add Website with site name, path and host name" loading="lazy"><figcaption>GUI way: <strong>IIS Manager → Sites → Add Website...</strong>, enter name, physical path and host name.</figcaption></figure>
<p>Add the name to DNS on the domain controller so every PC can find it:</p>
[[term title="DC01 - DNS record"]]
PS C:\> Add-DnsServerResourceRecordA -ZoneName office.local -Name intranet -IPv4Address 192.168.10.40
[[/term]]

<h2>Step 3: HTTPS</h2>
<p>In production use a certificate from your internal CA (Active Directory Certificate Services) or a public CA. For the lab, a self-signed certificate is enough.</p>
[[term title="WEB01 - certificate and HTTPS binding"]]
PS C:\> $cert = New-SelfSignedCertificate -DnsName "intranet.office.local" -CertStoreLocation Cert:\LocalMachine\My
PS C:\> New-WebBinding -Name "intranet" -Protocol https -Port 443 -HostHeader "intranet.office.local" -SslFlags 1
PS C:\> (Get-WebBinding -Name "intranet" -Protocol https).AddSslCertificate($cert.Thumbprint, "my")
PS C:\> Get-WebBinding -Name intranet | Format-Table protocol, bindingInformation, sslFlags
protocol bindingInformation               sslFlags
-------- ------------------               --------
http     *:80:intranet.office.local              0
https    *:443:intranet.office.local             1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/25-iis-https-binding.svg" alt="IIS Edit Site Binding: https, host name, SNI and SSL certificate" loading="lazy"><figcaption>GUI way: site → <strong>Bindings... → Add</strong>, type <em>https</em>, host name, tick <em>Require Server Name Indication</em>, choose the certificate.</figcaption></figure>
<p>Then redirect HTTP to HTTPS with the URL Rewrite module, or simply remove the port 80 binding for an internal site.</p>

<h2>Step 4: Windows sign-in for staff</h2>
<p>Turn off anonymous access and turn on Windows authentication: domain users are signed in automatically with their PC login.</p>
[[term title="WEB01 - Windows authentication"]]
PS C:\> Set-WebConfigurationProperty -Filter /system.webServer/security/authentication/anonymousAuthentication -Name enabled -Value false -PSPath IIS:\ -Location "intranet"
PS C:\> Set-WebConfigurationProperty -Filter /system.webServer/security/authentication/windowsAuthentication -Name enabled -Value true -PSPath IIS:\ -Location "intranet"
[[/term]]
<p>Add <code>https://intranet.office.local</code> to the <em>Local intranet</em> zone by Group Policy (Site to Zone Assignment List) so browsers send the login silently.</p>
[[term title="PC-ACC01 - test as a domain user"]]
PS C:\> Invoke-WebRequest https://intranet.office.local -UseDefaultCredentials -UseBasicParsing | Select-Object StatusCode, StatusDescription
StatusCode StatusDescription
---------- -----------------
       200 OK
[[/term]]

<h2>Step 5: Host an ASP.NET Core application</h2>
<p>Install the <strong>.NET Hosting Bundle</strong> for your app's .NET version on the server, then create an application pool with <em>No Managed Code</em> (the .NET Core runtime runs the app, not the classic .NET Framework).</p>
[[term title="WEB01 - ERP app under the intranet site"]]
PS C:\> New-WebAppPool -Name "erp"
PS C:\> Set-ItemProperty IIS:\AppPools\erp -Name managedRuntimeVersion -Value ""
PS C:\> New-WebApplication -Site "intranet" -Name "erp" -PhysicalPath "C:\inetpub\apps\erp" -ApplicationPool "erp"
PS C:\> Restart-WebAppPool -Name "erp"
[[/term]]
<p>The app is now at <code>https://intranet.office.local/erp</code>. Give the folder read access to the pool identity: <code>icacls C:\inetpub\apps\erp /grant "IIS AppPool\erp:(OI)(CI)RX"</code>.</p>

<h2>Where to look when it breaks</h2>
[[term title="WEB01 - IIS logs"]]
PS C:\> Get-Content C:\inetpub\logs\LogFiles\W3SVC2\u_ex261201.log -Tail 3
2026-12-01 09:40:12 192.168.10.40 GET /erp/ - 443 OFFICE\karim 192.168.10.104 Mozilla/5.0 - 200 0 0 46
2026-12-01 09:40:15 192.168.10.40 GET /erp/api/stock - 443 OFFICE\karim 192.168.10.104 Mozilla/5.0 - 500 0 0 812
2026-12-01 09:41:02 192.168.10.40 GET /reports - 443 - 192.168.10.120 Mozilla/5.0 - 401 2 5 1
[[/term]]
<div class="table-wrap"><table>
  <tr><th>Status</th><th>Meaning</th><th>Usual fix</th></tr>
  <tr><td>401</td><td>Not signed in</td><td>Check authentication settings and the intranet zone</td></tr>
  <tr><td>403</td><td>Forbidden</td><td>NTFS permission for the app pool identity</td></tr>
  <tr><td>500 / 500.30</td><td>The application crashed</td><td>Application Event Log; missing Hosting Bundle</td></tr>
  <tr><td>503</td><td>App pool stopped</td><td>Start the pool; check its identity password</td></tr>
</table></div>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
