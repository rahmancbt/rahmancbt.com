<?php
return [
    'title'   => 'Windows Server Lab 3: Shared folders, NTFS permissions and Group Policy',
    'cat'     => 'windows',
    'date'    => '2026-10-08',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows-server-file-share-gpo.svg',
    'summary' => 'Create a department share that only the right people can open, map it as the S: drive with Group Policy, enforce a password policy and let users restore deleted files themselves.',
    'body'    => <<<'HTML'
<p class="lead">"Accounts needs a shared folder that Sales cannot see" is one of the most common requests an office IT person gets. Done properly, it takes a share, NTFS permissions, a group and a Group Policy drive map. Here is the full job.</p>

<h2>Share permissions and NTFS permissions</h2>
<p>Windows checks two sets of permissions and applies the stricter one. The clean, standard approach is: share permission <em>Full Control</em> for authenticated users (or at least Change for the department) and do the real control with <strong>NTFS</strong> permissions on the folder.</p>

<h2>Step 1: Create the folder and the share</h2>
<p>Access-based enumeration hides folders that a user cannot open, so Sales staff do not even see the Accounts folder.</p>
[[term title="DC01 - folder and SMB share"]]
PS C:\> New-Item -Path D:\Shares\Accounts -ItemType Directory
PS C:\> New-SmbShare -Name Accounts -Path D:\Shares\Accounts -FullAccess "OFFICE\Domain Admins" -ChangeAccess "OFFICE\Accounts-Staff" -FolderEnumerationMode AccessBased
Name     ScopeName Path               Description
----     --------- ----               -----------
Accounts *         D:\Shares\Accounts
[[/term]]

<h2>Step 2: NTFS permissions</h2>
<p>Remove inherited permissions (which usually include all domain users), then grant exactly what is needed. <code>M</code> is Modify: read, write and delete, but not change permissions. <code>(OI)(CI)</code> makes it apply to all subfolders and files.</p>
[[term title="DC01 - icacls"]]
PS C:\> icacls D:\Shares\Accounts /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Accounts-Staff:(OI)(CI)M"
processed file: D:\Shares\Accounts
Successfully processed 1 files; Failed processing 0 files
PS C:\> icacls D:\Shares\Accounts
D:\Shares\Accounts OFFICE\Domain Admins:(OI)(CI)(F)
                   NT AUTHORITY\SYSTEM:(OI)(CI)(F)
                   OFFICE\Accounts-Staff:(OI)(CI)(M)
[[/term]]

<figure class="lab-fig"><img src="/images/blog/windows/07-folder-ntfs-permissions.svg" alt="GUI way: right-click the folder → <strong>Properties → Security</strong>, select <em>Accounts-Staff</em>, tick <strong>Modify</strong>." loading="lazy"><figcaption>GUI way: right-click the folder → <strong>Properties → Security</strong>, select <em>Accounts-Staff</em>, tick <strong>Modify</strong>.</figcaption></figure>
<h2>Step 3: Map the S: drive with Group Policy</h2>
<p>Create the GPO and link it to the Accounts OU from PowerShell:</p>
[[term title="DC01 - create and link the GPO"]]
PS C:\> New-GPO -Name "Map Accounts Drive" | New-GPLink -Target "OU=Accounts,OU=Dhaka Office,DC=office,DC=local"
[[/term]]
<p>Drive maps are a Group Policy Preference, which is set in the Group Policy Management console:</p>
<ol>
  <li>Open <strong>Group Policy Management</strong>, right-click <em>Map Accounts Drive</em> and choose <strong>Edit</strong>.</li>
  <li>Go to <strong>User Configuration → Preferences → Windows Settings → Drive Maps</strong>.</li>
  <li>Right-click, <strong>New → Mapped Drive</strong>. Action: <em>Update</em>. Location: <code>\\DC01\Accounts</code>. Label: <em>Accounts</em>. Drive letter: <em>S:</em>. Tick <em>Reconnect</em>.</li>
  <li>On the <strong>Common</strong> tab, tick <em>Item-level targeting</em> and target the security group <em>OFFICE\Accounts-Staff</em>, so the drive only appears for that team.</li>
</ol>

<figure class="lab-fig"><img src="/images/blog/windows/08-gpo-drive-map.svg" alt="The drive map in the Group Policy Management Editor: <strong>User Configuration → Preferences → Windows Settings → Drive Maps</strong>." loading="lazy"><figcaption>The drive map in the Group Policy Management Editor: <strong>User Configuration → Preferences → Windows Settings → Drive Maps</strong>.</figcaption></figure>
<h2>Step 4: Company password and lockout policy</h2>
<p>The domain-wide password policy lives in the Default Domain Policy. These settings follow common guidance: long passwords, lockout after repeated failures.</p>
[[term title="DC01 - password policy"]]
PS C:\> Set-ADDefaultDomainPasswordPolicy -Identity office.local -MinPasswordLength 10 -ComplexityEnabled $true -MaxPasswordAge 90.00:00:00 -PasswordHistoryCount 5 -LockoutThreshold 5 -LockoutDuration 00:15:00 -LockoutObservationWindow 00:15:00
PS C:\> Get-ADDefaultDomainPasswordPolicy
ComplexityEnabled           : True
LockoutDuration             : 00:15:00
LockoutObservationWindow    : 00:15:00
LockoutThreshold            : 5
MaxPasswordAge              : 90.00:00:00
MinPasswordLength           : 10
PasswordHistoryCount        : 5
[[/term]]

<h2>Step 5: Let users restore their own files</h2>
<p>Shadow copies give users the <em>Previous Versions</em> tab, so an accidentally deleted Excel file can be restored without calling IT.</p>
[[term title="DC01 - shadow copies on D:"]]
PS C:\> vssadmin add shadowstorage /for=D: /on=D: /maxsize=10%
Successfully added the shadow copy storage association
PS C:\> vssadmin create shadow /for=D:
Successfully created shadow copy for 'D:\'
[[/term]]
<p>Schedule the second command twice a day (for example 12:00 and 17:00) with Task Scheduler, or enable it from the disk's <em>Configure Shadow Copies</em> window.</p>

<h2>Verify on a staff PC</h2>
[[term title="PC-ACC01 - as user karim"]]
C:\> gpupdate /force
Updating policy...
Computer Policy update has completed successfully.
User Policy update has completed successfully.
C:\> gpresult /r /scope user
    Applied Group Policy Objects
    -----------------------------
        Map Accounts Drive
        Default Domain Policy
C:\> net use
Status       Local     Remote                    Network
-------------------------------------------------------------------------------
OK           S:        \\DC01\Accounts           Microsoft Windows Network
[[/term]]
<p>Log in as a Sales user: there is no S: drive, and <code>\\DC01</code> does not even list the Accounts folder.</p>

<h2>Office checklist</h2>
<ul class="checklist">
  <li>Grant permissions to groups only, never to single users.</li>
  <li>Keep shares on a separate data disk, not on C:.</li>
  <li>Shadow copies are not a backup. Also copy the data off the server (see the AWS S3 backup lab).</li>
</ul>
<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click. They can look slightly different between Windows Server 2019, 2022 and 2025.</p>
HTML,
];
