<?php
return [
    'title'   => 'Windows Server Lab 6: Security policies: no software installs, no USB drives, no deleting data',
    'cat'     => 'windows',
    'date'    => '2026-11-25',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows/15-gpo-block-usb.svg',
    'summary' => 'Lock down office PCs with Group Policy: block USB storage, stop users installing software with AppLocker, prevent staff deleting company files, and audit who deletes what.',
    'body'    => <<<'HTML'
<p class="lead">Owners often ask for three things: "staff must not install software", "no pen drives" and "nobody can take or delete company data". All three can be enforced centrally with Group Policy and NTFS permissions, without visiting a single PC.</p>

<div class="warn"><strong>Test first.</strong> Link these GPOs to a test OU with two PCs before applying them to the whole office. A wrong AppLocker rule can stop programs people need. Keep IT staff PCs in a separate OU.</div>

<h2>Step 1: Create and link the GPO</h2>
[[term title="DC01 - workstation security GPO"]]
PS C:\> New-GPO -Name "Workstation Security" -Comment "USB, AppLocker, installer" | New-GPLink -Target "OU=Computers,OU=Dhaka Office,DC=office,DC=local"
DisplayName      : Workstation Security
Enabled          : True
Enforced         : False
Target           : OU=Computers,OU=Dhaka Office,DC=office,DC=local
[[/term]]

<h2>Step 2: No USB pen drives</h2>
<p>The setting <em>All Removable Storage classes: Deny all access</em> blocks USB drives, memory cards and phones in storage mode. Keyboards, mice and printers keep working.</p>
[[term title="DC01 - block removable storage"]]
PS C:\> Set-GPRegistryValue -Name "Workstation Security" -Key "HKLM\Software\Policies\Microsoft\Windows\RemovableStorageDevices" -ValueName "Deny_All" -Type DWord -Value 1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/15-gpo-block-usb.svg" alt="Group Policy editor: Removable Storage Access, Deny all access enabled" loading="lazy"><figcaption>GUI path: <strong>Computer Configuration → Policies → Administrative Templates → System → Removable Storage Access</strong> → <em>All Removable Storage classes: Deny all access</em> → <strong>Enabled</strong>.</figcaption></figure>
<p>Need to allow one company-approved encrypted USB? Put that PC or user in a separate OU without this GPO, or use <em>Device Installation Restrictions</em> with the device ID.</p>

<h2>Step 3: No software installation</h2>
<p>Standard users already cannot install most programs that need admin rights, but many apps (browsers, chat tools, games) install into the user profile. Two layers stop them:</p>
<ol>
  <li><strong>Windows Installer</strong> blocked for non-managed apps.</li>
  <li><strong>AppLocker</strong> rules: programs may only run from <em>Program Files</em> and <em>Windows</em>. Anything in Downloads, Desktop or AppData is blocked.</li>
</ol>
[[term title="DC01 - installer policy"]]
PS C:\> Set-GPRegistryValue -Name "Workstation Security" -Key "HKLM\Software\Policies\Microsoft\Windows\Installer" -ValueName "DisableMSI" -Type DWord -Value 1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/16-applocker-default-rules.svg" alt="AppLocker Executable Rules with default rules" loading="lazy"><figcaption><strong>Computer Configuration → Policies → Windows Settings → Security Settings → Application Control Policies → AppLocker</strong>. Right-click each rule type → <strong>Create Default Rules</strong>, then in AppLocker properties set enforcement to <em>Enforce rules</em>.</figcaption></figure>
<p>AppLocker only works when the <strong>Application Identity</strong> service runs. In the same GPO go to <em>Computer Configuration → Policies → Windows Settings → Security Settings → System Services → Application Identity</em> and set it to <strong>Automatic</strong>.</p>

<h3>Bonus: block the command prompt and registry editor for users</h3>
<p>These are user settings, so put them in a GPO linked to the users OU:</p>
[[term title="DC01 - user restrictions GPO"]]
PS C:\> New-GPO -Name "User Restrictions" | New-GPLink -Target "OU=Users,OU=Dhaka Office,DC=office,DC=local"
PS C:\> Set-GPRegistryValue -Name "User Restrictions" -Key "HKCU\Software\Policies\Microsoft\Windows\System" -ValueName "DisableCMD" -Type DWord -Value 2
PS C:\> Set-GPRegistryValue -Name "User Restrictions" -Key "HKCU\Software\Microsoft\Windows\CurrentVersion\Policies\System" -ValueName "DisableRegistryTools" -Type DWord -Value 1
[[/term]]

<h2>Step 4: No deleting company data</h2>
<p>Give staff permission to create and edit files but not to delete them. Use <em>advanced</em> NTFS permissions instead of "Modify".</p>
[[term title="FS01 - create and edit, but not delete"]]
PS C:\> icacls D:\Shares\Accounts /remove:g "OFFICE\Accounts-Staff"
PS C:\> icacls D:\Shares\Accounts /grant "OFFICE\Accounts-Staff:(OI)(CI)(RX,W)"
processed file: D:\Shares\Accounts
Successfully processed 1 files; Failed processing 0 files
PS C:\> icacls D:\Shares\Accounts
D:\Shares\Accounts OFFICE\Domain Admins:(OI)(CI)(F)
                   NT AUTHORITY\SYSTEM:(OI)(CI)(F)
                   OFFICE\Accounts-Staff:(OI)(CI)(RX,W)
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/17-ntfs-no-delete.svg" alt="Advanced permission entry without Delete and Delete subfolders and files" loading="lazy"><figcaption>GUI way: <strong>Properties → Security → Advanced → Edit</strong> the entry and untick <strong>Delete</strong> and <strong>Delete subfolders and files</strong>.</figcaption></figure>
<p>With USB blocked as well, staff cannot copy files out to a pen drive either. To stop uploads to personal Gmail or cloud storage, add web filtering on the firewall (see the FortiGate lab).</p>

<h2>Step 5: Audit who deletes what</h2>
<p>Turn on object access auditing in the Default Domain Controllers policy or a server GPO: <em>Computer Configuration → Policies → Windows Settings → Security Settings → Advanced Audit Policy → Object Access → Audit File System</em>: Success and Failure. Then add an auditing entry on the folder:</p>
[[term title="FS01 - audit deletes on the Accounts folder"]]
PS C:\> $acl = Get-Acl D:\Shares\Accounts -Audit
PS C:\> $rule = New-Object System.Security.AccessControl.FileSystemAuditRule("Everyone","Delete,DeleteSubdirectoriesAndFiles","ContainerInherit,ObjectInherit","None","Success,Failure")
PS C:\> $acl.AddAuditRule($rule); Set-Acl D:\Shares\Accounts $acl
PS C:\> Get-WinEvent -FilterHashtable @{LogName='Security'; Id=4660} -MaxEvents 3 | Format-Table TimeCreated, Message -Wrap
TimeCreated          Message
-----------          -------
12/1/2026 4:12:51 PM An object was deleted. Subject: Account Name: tanvir ...
[[/term]]

<h2>Step 6: Check on a PC</h2>
[[term title="PC-ACC01 - verify policies"]]
C:\> gpupdate /force
Computer Policy update has completed successfully.
C:\> gpresult /r /scope computer
    Applied Group Policy Objects
    -----------------------------
        Workstation Security
        Default Domain Policy
C:\> gpresult /h C:\Temp\gp-report.html
[[/term]]
<p>Insert a pen drive: Windows shows "Access is denied". Try to run a setup file from Downloads: "This app has been blocked by your system administrator."</p>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
