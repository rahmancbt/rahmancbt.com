<?php
return [
    'title'   => 'Windows Server Lab 5: File server, department shares and mapped drives',
    'cat'     => 'windows',
    'date'    => '2026-11-24',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows/12-new-share-profile.svg',
    'summary' => 'Build a dedicated file server: a data disk, one share per department, personal H: drives, quotas, blocked file types, mapped drives by Group Policy and the daily "who has this file open" checks.',
    'body'    => <<<'HTML'
<p class="lead">Lab 3 created one share on the domain controller. A real office of 30 to 300 people needs a proper file server: separate from the DC, one share per department, a personal drive for everyone, limits so one user cannot fill the disk, and no movies or setup files on the company server.</p>

<div class="table-wrap"><table>
  <tr><th>Drive letter</th><th>Share</th><th>Who</th></tr>
  <tr><td>S:</td><td>\\FS01\Accounts</td><td>Accounts-Staff (Modify)</td></tr>
  <tr><td>T:</td><td>\\FS01\Sales</td><td>Sales-Staff (Modify)</td></tr>
  <tr><td>P:</td><td>\\FS01\Public</td><td>Domain Users (Modify)</td></tr>
  <tr><td>H:</td><td>\\FS01\Users$\&lt;username&gt;</td><td>Each user, own folder only</td></tr>
</table></div>

<h2>Step 1: Roles and the data disk</h2>
[[term title="FS01 - roles and disk"]]
PS C:\> Install-WindowsFeature FS-FileServer, FS-Resource-Manager -IncludeManagementTools
PS C:\> Get-Disk | Where-Object PartitionStyle -eq 'RAW' | Initialize-Disk -PartitionStyle GPT -PassThru | New-Partition -DriveLetter D -UseMaximumSize | Format-Volume -FileSystem NTFS -NewFileSystemLabel "Data" -Confirm:$false
DriveLetter FriendlyName FileSystemType DriveType HealthStatus SizeRemaining   Size
----------- ------------ -------------- --------- ------------ -------------   ----
D           Data         NTFS           Fixed     Healthy          499.8 GB 500 GB
[[/term]]

<h2>Step 2: Department shares in one loop</h2>
<p>One loop creates the folder, the share and the NTFS permissions for each department. Share permission is Full Control for authenticated users; NTFS does the real control.</p>
[[term title="FS01 - create department shares"]]
PS C:\> $depts = "Accounts","Sales","HR","Public"
PS C:\> foreach ($d in $depts) { New-Item "D:\Shares\$d" -ItemType Directory | Out-Null; New-SmbShare -Name $d -Path "D:\Shares\$d" -FullAccess "NT AUTHORITY\Authenticated Users" -FolderEnumerationMode AccessBased -EncryptData $true | Out-Null }
PS C:\> icacls D:\Shares\Accounts /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Accounts-Staff:(OI)(CI)M"
PS C:\> icacls D:\Shares\Sales /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Sales-Staff:(OI)(CI)M"
PS C:\> icacls D:\Shares\Public /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Domain Users:(OI)(CI)M"
PS C:\> Get-SmbShare | Where-Object Path -like "D:\*" | Format-Table Name, Path, FolderEnumerationMode, EncryptData
Name     Path               FolderEnumerationMode EncryptData
----     ----               --------------------- -----------
Accounts D:\Shares\Accounts           AccessBased        True
HR       D:\Shares\HR                 AccessBased        True
Public   D:\Shares\Public             AccessBased        True
Sales    D:\Shares\Sales              AccessBased        True
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/12-new-share-profile.svg" alt="New Share Wizard: SMB Share - Advanced profile" loading="lazy"><figcaption>GUI way: <strong>Server Manager → File and Storage Services → Shares → TASKS → New Share...</strong> and choose <em>SMB Share - Advanced</em>.</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/13-share-settings.svg" alt="New Share Wizard settings: access-based enumeration and encrypt data access" loading="lazy"><figcaption>On <em>Other Settings</em>, tick <strong>Enable access-based enumeration</strong> and <strong>Encrypt data access</strong>.</figcaption></figure>

<h2>Step 3: Personal H: drives</h2>
<p>The hidden share <code>Users$</code> (the $ hides it from browsing) holds one folder per person. Each user gets Full Control on their own folder only.</p>
[[term title="FS01 - home folders"]]
PS C:\> New-Item D:\Shares\Users -ItemType Directory | Out-Null
PS C:\> New-SmbShare -Name 'Users$' -Path D:\Shares\Users -FullAccess "NT AUTHORITY\Authenticated Users" -FolderEnumerationMode AccessBased
PS C:\> icacls D:\Shares\Users /inheritance:r /grant "OFFICE\Domain Admins:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "OFFICE\Domain Users:(RX)"
PS C:\> Get-ADUser -Filter * -SearchBase "OU=Dhaka Office,DC=office,DC=local" | ForEach-Object { $p = "D:\Shares\Users\$($_.SamAccountName)"; New-Item $p -ItemType Directory -Force | Out-Null; icacls $p /grant "OFFICE\$($_.SamAccountName):(OI)(CI)F" | Out-Null; Set-ADUser $_ -HomeDrive "H:" -HomeDirectory "\\FS01\Users$\$($_.SamAccountName)" }
[[/term]]

<h2>Step 4: Quotas and blocked file types</h2>
<p>File Server Resource Manager stops one person from filling the disk and keeps movies, music and setup files off the server.</p>
[[term title="FS01 - FSRM quotas and file screens"]]
PS C:\> New-FsrmQuota -Path D:\Shares\Accounts -Size 20GB -Description "Accounts department"
PS C:\> New-FsrmQuota -Path D:\Shares\Sales -Size 20GB -Description "Sales department"
PS C:\> New-FsrmAutoQuota -Path D:\Shares\Users -Template "5 GB Limit"
PS C:\> New-FsrmFileScreen -Path D:\Shares -Template "Block Audio and Video Files"
PS C:\> New-FsrmFileScreen -Path D:\Shares\Public -Template "Block Executable Files"
PS C:\> Get-FsrmQuota | Format-Table Path, @{n='Used GB';e={[math]::Round($_.Usage/1GB,1)}}, @{n='Limit GB';e={$_.Size/1GB}}
Path               Used GB Limit GB
----               ------- --------
D:\Shares\Accounts     7.6       20
D:\Shares\Sales       14.2       20
D:\Shares\Users\karim  1.1        5
[[/term]]
<figure class="lab-fig"><img src="/images/blog/windows/14-fsrm-quotas.svg" alt="File Server Resource Manager quotas list" loading="lazy"><figcaption><strong>Tools → File Server Resource Manager → Quota Management → Quotas</strong>. The auto-apply quota gives every new home folder 5 GB.</figcaption></figure>

<h2>Step 5: Map the drives with Group Policy</h2>
<p>Create one GPO, "Drive Maps", linked to the Dhaka Office users OU. Add one mapped drive per row of the table at the top (see the picture in Lab 3) and use <em>item-level targeting</em> on the security group, so each user only gets the drives of their own department. The H: drive appears automatically from the home folder setting in step 3.</p>
[[term title="PC-ACC01 - check as user karim"]]
C:\> gpupdate /force
User Policy update has completed successfully.
C:\> net use
Status       Local     Remote                    Network
-------------------------------------------------------------------------------
OK           H:        \\FS01\Users$\karim       Microsoft Windows Network
OK           P:        \\FS01\Public             Microsoft Windows Network
OK           S:        \\FS01\Accounts           Microsoft Windows Network
[[/term]]

<h2>Daily work: who has this file open?</h2>
<p>"Excel says the file is locked by another user." Find and close the open handle:</p>
[[term title="FS01 - open files and sessions"]]
PS C:\> Get-SmbOpenFile | Where-Object Path -like "*salary*" | Format-Table ClientUserName, ClientComputerName, Path
ClientUserName ClientComputerName Path
-------------- ------------------ ----
OFFICE\sadia   192.168.10.104     D:\Shares\Accounts\salary-2026.xlsx
PS C:\> Get-SmbOpenFile | Where-Object Path -like "*salary-2026*" | Close-SmbOpenFile -Force
PS C:\> Get-SmbSession | Measure-Object | Select-Object Count
Count
-----
   27
[[/term]]

<ul class="checklist">
  <li>Keep shadow copies on D: (Lab 3) and a real backup (Lab 8).</li>
  <li>Review quota reports monthly before a department hits its limit.</li>
  <li>Never give "Everyone: Full Control" on NTFS, even on Public.</li>
</ul>

<p class="muted">Screens in this post are drawn illustrations of the Windows Server tools, made to show where to click.</p>
HTML,
];
