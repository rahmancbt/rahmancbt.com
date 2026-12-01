<?php
return [
    'title'   => 'Windows Server Lab 4: Shared printers and OU management',
    'cat'     => 'windows',
    'date'    => '2026-11-23',
    'level'   => 'Beginner to intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows/09-print-management-deploy.svg',
    'summary' => 'Run a print server, share and publish office printers, push them to the right department with Group Policy, and keep Active Directory tidy with a clean OU design and delegated helpdesk rights.',
    'body'    => <<<'HTML'
<p class="lead">"My printer disappeared" and "please reset my password" are the two most common helpdesk calls in any office. A print server with Group Policy deployment solves the first; a clean OU structure with delegated rights lets a junior helpdesk person solve the second without being a Domain Admin.</p>

<div class="table-wrap"><table>
  <tr><th>Item</th><th>Value</th></tr>
  <tr><td>Print server</td><td>DC01 (in a bigger office, a separate PRINT01)</td></tr>
  <tr><td>Accounts printer</td><td>HP LaserJet, 192.168.10.150 (DHCP reservation from Lab 2)</td></tr>
  <tr><td>HR printer</td><td>Canon colour, 192.168.10.151</td></tr>
  <tr><td>Helpdesk group</td><td>OFFICE\HR-Helpdesk</td></tr>
</table></div>

<h2>Part 1: Print server</h2>
<h3>Step 1: Install the role</h3>
[[term title="DC01 - print server role"]]
PS C:\> Install-WindowsFeature Print-Server -IncludeManagementTools
Success Restart Needed Exit Code      Feature Result
------- -------------- ---------      --------------
True    No             Success        {Print and Document Services, Print Server...
[[/term]]

<h3>Step 2: Driver, port and printer</h3>
<p>Download the printer's universal driver, extract it, and add it to the driver store first. Then create a TCP/IP port and the printer. <code>-Published</code> lists it in Active Directory so users can search for it.</p>
[[term title="DC01 - add a shared printer"]]
PS C:\> pnputil /add-driver C:\Drivers\HP-UPD\*.inf /install
Driver package added successfully.
PS C:\> Add-PrinterDriver -Name "HP Universal Printing PCL 6"
PS C:\> Add-PrinterPort -Name "IP_192.168.10.150" -PrinterHostAddress "192.168.10.150"
PS C:\> Add-Printer -Name "HP-LaserJet-Accounts" -DriverName "HP Universal Printing PCL 6" -PortName "IP_192.168.10.150" -Shared -ShareName "HP-Accounts" -Published -Location "Dhaka Office/Accounts room"
PS C:\> Get-Printer | Format-Table Name, ShareName, Shared, Published, PortName
Name                 ShareName   Shared Published PortName
----                 ---------   ------ --------- --------
HP-LaserJet-Accounts HP-Accounts   True      True IP_192.168.10.150
Canon-Color-HR       Canon-HR      True      True IP_192.168.10.151
[[/term]]

<h3>Step 3: Push the printer to the department</h3>
<p>Instead of visiting every PC, deploy the printer with Group Policy. Everybody in the Accounts OU gets it automatically at next logon.</p>
<figure class="lab-fig"><img src="/images/blog/windows/09-print-management-deploy.svg" alt="Print Management: right-click printer, Deploy with Group Policy" loading="lazy"><figcaption><strong>Tools → Print Management → Print Servers → DC01 → Printers</strong>, right-click the printer → <strong>Deploy with Group Policy...</strong></figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/10-deploy-printer-gpo.svg" alt="Deploy with Group Policy dialog: choose GPO, per user, Add, OK" loading="lazy"><figcaption>Browse to a GPO linked to the Accounts OU, tick <strong>per user</strong>, click <strong>Add</strong>, then <strong>OK</strong>.</figcaption></figure>
<p>On one PC you can also connect by hand, which is handy for testing:</p>
[[term title="PC-ACC01 - connect and test"]]
PS C:\> Add-Printer -ConnectionName "\\DC01\HP-Accounts"
PS C:\> Get-Printer | Where-Object Type -eq Connection | Select-Object Name
Name
----
\\DC01\HP-Accounts
PS C:\> Get-PrintJob -ComputerName DC01 -PrinterName "HP-LaserJet-Accounts"
Id    ComputerName    PrinterName            DocumentName       SubmittedTime        JobStatus
--    ------------    -----------            ------------       -------------        ---------
4     DC01            HP-LaserJet-Accounts   Invoice-1123.pdf   12/1/2026 9:31:02 AM Printing
[[/term]]

<h3>When a print job is stuck</h3>
<p>The classic fix for a frozen queue is to clear the spooler folder:</p>
[[term title="DC01 - clear a stuck queue"]]
PS C:\> Stop-Service Spooler -Force
PS C:\> Remove-Item C:\Windows\System32\spool\PRINTERS\* -Force
PS C:\> Start-Service Spooler
PS C:\> Get-Service Spooler
Status   Name               DisplayName
------   ----               -----------
Running  Spooler            Print Spooler
[[/term]]

<h2>Part 2: OU management</h2>
<h3>Design rules that keep AD tidy</h3>
<ul class="checklist">
  <li>Build OUs by <strong>location, then type</strong> (users, computers, groups), so Group Policy can target each.</li>
  <li>Keep the default <em>Users</em> and <em>Computers</em> containers empty; you cannot link GPOs to them.</li>
  <li>Leave <em>Protect from accidental deletion</em> switched on.</li>
</ul>

<h3>Step 4: Send new objects to the right OU automatically</h3>
<p>By default, newly joined PCs land in the <em>Computers</em> container, where no policy applies. Redirect them:</p>
[[term title="DC01 - redirect default containers"]]
PS C:\> redircmp "OU=Computers,OU=Dhaka Office,DC=office,DC=local"
Redirection was successful.
PS C:\> redirusr "OU=Users,OU=Dhaka Office,DC=office,DC=local"
Redirection was successful.
[[/term]]

<h3>Step 5: Move and update objects in bulk</h3>
[[term title="DC01 - bulk OU work"]]
PS C:\> Get-ADComputer -Filter 'Name -like "PC-ACC*"' -SearchBase "CN=Computers,DC=office,DC=local" | Move-ADObject -TargetPath "OU=Computers,OU=Dhaka Office,DC=office,DC=local"
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Accounts,OU=Dhaka Office,DC=office,DC=local" | Set-ADUser -Department "Accounts" -Office "Dhaka"
PS C:\> Get-ADOrganizationalUnit -Filter * -Properties ProtectedFromAccidentalDeletion | Format-Table Name, ProtectedFromAccidentalDeletion
Name                ProtectedFromAccidentalDeletion
----                -------------------------------
Domain Controllers                             False
Dhaka Office                                    True
Accounts                                        True
HR                                              True
[[/term]]

<h3>Step 6: Delegate password resets to the helpdesk</h3>
<figure class="lab-fig"><img src="/images/blog/windows/11-ou-delegation.svg" alt="Delegation of Control Wizard with reset password task ticked" loading="lazy"><figcaption>Right-click the OU → <strong>Delegate Control...</strong>, add <em>HR-Helpdesk</em>, tick <strong>Reset user passwords...</strong> and <strong>Read all user information</strong>.</figcaption></figure>
<p>The same delegation from the command line, which is easy to repeat for every office:</p>
[[term title="DC01 - dsacls delegation"]]
PS C:\> New-ADGroup -Name "HR-Helpdesk" -GroupScope Global -Path "OU=HR,OU=Dhaka Office,DC=office,DC=local"
PS C:\> dsacls "OU=Dhaka Office,DC=office,DC=local" /I:S /G "OFFICE\HR-Helpdesk:CA;Reset Password;user"
PS C:\> dsacls "OU=Dhaka Office,DC=office,DC=local" /I:S /G "OFFICE\HR-Helpdesk:RPWP;pwdLastSet;user"
PS C:\> dsacls "OU=Dhaka Office,DC=office,DC=local" /I:S /G "OFFICE\HR-Helpdesk:RPWP;lockoutTime;user"
The command completed successfully
[[/term]]
<p>The third line lets the helpdesk unlock locked-out accounts too. Test it by logging in as a helpdesk member and running <code>Set-ADAccountPassword karim -Reset</code>; trying to delete a user must fail with "Access is denied".</p>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
