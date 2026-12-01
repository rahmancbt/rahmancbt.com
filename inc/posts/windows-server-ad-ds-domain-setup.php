<?php
return [
    'title'   => 'Windows Server Lab 1: Build an office domain with Active Directory',
    'cat'     => 'windows',
    'date'    => '2026-10-02',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows-server-ad-ds-domain-setup.svg',
    'summary' => 'The first job in almost every office IT project: promote a domain controller, create OUs, groups and users (also from a CSV file) and join staff PCs to the domain.',
    'body'    => <<<'HTML'
<p class="lead">When an office grows past ten PCs, managing local accounts on every machine becomes impossible. Active Directory gives every employee one username and password, lets IT reset passwords centrally and makes Group Policy possible. This is the exact setup I do for new offices, done in PowerShell so you can repeat it in minutes.</p>

<div class="table-wrap"><table>
  <tr><th>Item</th><th>Value</th></tr>
  <tr><td>Server</td><td>Windows Server 2022 or 2025, name DC01</td></tr>
  <tr><td>IP address</td><td>192.168.10.10/24, gateway 192.168.10.1</td></tr>
  <tr><td>Domain</td><td>office.local (NetBIOS name OFFICE)</td></tr>
</table></div>

<div class="tip"><strong>Naming tip:</strong> for a real company, use a subdomain of a domain you own, such as <code>ad.yourcompany.com</code>. <code>.local</code> is fine for labs but can clash with Apple devices and cannot get public certificates.</div>

<h2>Step 1: Prepare the server</h2>
<p>A domain controller must have a fixed IP address and must point DNS to itself. Run PowerShell as Administrator.</p>
[[term title="DC01 - name and static IP"]]
PS C:\> Rename-Computer -NewName DC01 -Restart
PS C:\> New-NetIPAddress -InterfaceAlias "Ethernet" -IPAddress 192.168.10.10 -PrefixLength 24 -DefaultGateway 192.168.10.1
PS C:\> Set-DnsClientServerAddress -InterfaceAlias "Ethernet" -ServerAddresses 127.0.0.1
PS C:\> Set-TimeZone -Id "Bangladesh Standard Time"
[[/term]]

<h2>Step 2: Install AD DS and create the forest</h2>
[[term title="DC01 - promote to domain controller"]]
PS C:\> Install-WindowsFeature AD-Domain-Services -IncludeManagementTools
Success Restart Needed Exit Code      Feature Result
------- -------------- ---------      --------------
True    No             Success        {Active Directory Domain Services, Group P...
PS C:\> Install-ADDSForest -DomainName "office.local" -DomainNetbiosName "OFFICE" -InstallDns -SafeModeAdministratorPassword (Read-Host -AsSecureString "DSRM password")
DSRM password: ************
The target server will be configured as a domain controller and restarted when this operation is complete.
Do you want to continue with this operation?
[Y] Yes  [A] Yes to All  [N] No  [L] No to All  [S] Suspend  [?] Help (default is "Y"): Y
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/01-sm-add-roles.svg" alt="GUI way, step 1: <strong>Server Manager → Manage → Add Roles and Features</strong>." loading="lazy"><figcaption>GUI way, step 1: <strong>Server Manager → Manage → Add Roles and Features</strong>.</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/02-adds-role.svg" alt="Step 2: tick <strong>Active Directory Domain Services</strong>, accept the management tools, then Next until Install." loading="lazy"><figcaption>Step 2: tick <strong>Active Directory Domain Services</strong>, accept the management tools, then Next until Install.</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/03-adds-new-forest.svg" alt="Step 3: click the yellow flag → <strong>Promote this server to a domain controller</strong> → <em>Add a new forest</em>, root domain <em>office.local</em>." loading="lazy"><figcaption>Step 3: click the yellow flag → <strong>Promote this server to a domain controller</strong> → <em>Add a new forest</em>, root domain <em>office.local</em>.</figcaption></figure>
<p>The server restarts. Log in as <code>OFFICE\Administrator</code>. Store the DSRM password safely; you need it to repair Active Directory.</p>

<h2>Step 3: OUs that match the company</h2>
<p>Organisational units hold users and computers so you can apply different policies to each department. Plan them around the company, for example one OU per office and a sub-OU per department.</p>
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

<h2>Step 4: Users and groups</h2>
<p>Give permissions to groups, never to individual users. When someone joins Accounts, you add them to one group and they get every share and printer they need.</p>
[[term title="DC01 - one user and a group"]]
PS C:\> New-ADGroup -Name "Accounts-Staff" -GroupScope Global -Path "OU=Accounts,OU=Dhaka Office,DC=office,DC=local"
PS C:\> New-ADUser -Name "Karim Hasan" -GivenName Karim -Surname Hasan -SamAccountName karim -UserPrincipalName karim@office.local -Department Accounts -Path "OU=Accounts,OU=Dhaka Office,DC=office,DC=local" -AccountPassword (Read-Host -AsSecureString "Password") -ChangePasswordAtLogon $true -Enabled $true
Password: **********
PS C:\> Add-ADGroupMember -Identity "Accounts-Staff" -Members karim
[[/term]]

<figure class="lab-fig"><img src="/images/blog/windows/04-aduc-new-user.svg" alt="GUI way: <strong>Tools → Active Directory Users and Computers</strong>, right-click the OU → <strong>New → User</strong>." loading="lazy"><figcaption>GUI way: <strong>Tools → Active Directory Users and Computers</strong>, right-click the OU → <strong>New → User</strong>.</figcaption></figure>
<h3>Create many users from a CSV file</h3>
<p>HR usually sends a staff list in Excel. Save it as <code>C:\staff.csv</code>:</p>
<pre class="code"><code>First,Last,User,Dept
Nusrat,Jahan,nusrat,HR
Tanvir,Ahmed,tanvir,Sales
Sadia,Islam,sadia,Accounts</code></pre>
[[term title="DC01 - bulk import"]]
PS C:\> $pw = Read-Host -AsSecureString "Temporary password"
Temporary password: **********
PS C:\> Import-Csv C:\staff.csv | ForEach-Object { New-ADUser -Name "$($_.First) $($_.Last)" -GivenName $_.First -Surname $_.Last -SamAccountName $_.User -UserPrincipalName "$($_.User)@office.local" -Department $_.Dept -Path "OU=$($_.Dept),OU=Dhaka Office,DC=office,DC=local" -AccountPassword $pw -ChangePasswordAtLogon $true -Enabled $true }
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | Select-Object Name, SamAccountName
Name         SamAccountName
----         --------------
Karim Hasan  karim
Nusrat Jahan nusrat
Tanvir Ahmed tanvir
Sadia Islam  sadia
[[/term]]

<h2>Step 5: Join PCs to the domain</h2>
<p>On each PC, point DNS to the domain controller (or let DHCP do it, see Lab 2), then join. Moving the computer object into the right OU means department policies apply to it.</p>
[[term title="PC-ACC01 - join the domain"]]
PS C:\> Set-DnsClientServerAddress -InterfaceAlias "Ethernet" -ServerAddresses 192.168.10.10
PS C:\> Add-Computer -DomainName office.local -OUPath "OU=Computers,OU=Dhaka Office,DC=office,DC=local" -Credential OFFICE\Administrator -Restart
[[/term]]

<h2>Verify</h2>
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
<p><code>dcdiag /q</code> prints nothing when everything passes, which is exactly what you want to see.</p>

<h2>Office checklist</h2>
<ul class="checklist">
  <li>Add a second domain controller as soon as the budget allows. One DC is a single point of failure.</li>
  <li>Never use the Administrator account daily. Create a named admin account for each IT person.</li>
  <li>Back up the system state of the DC with Windows Server Backup.</li>
</ul>
<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click. They can look slightly different between Windows Server 2019, 2022 and 2025.</p>
HTML,
];
