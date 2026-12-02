<?php
return [
    'title'   => 'Windows Server Lab 23: Windows Admin Center, PowerShell Remoting ও JEA',
    'cat'     => 'windows',
    'date'    => '2026-12-15',
    'level'   => 'Intermediate to advanced',
    'time'    => '50 min lab',
    'image'   => '/images/blog/windows-server-lab-23-admin-center-remoting.svg',
    'diagram' => false,
    'summary' => 'Server-দের কেন্দ্রীয়, নিরাপদ পরিচালনা: Windows Admin Center (WAC) gateway দিয়ে browser থেকে সব server; PowerShell remoting (WinRM, sessions, Invoke-Command) দিয়ে bulk administration; এবং Just Enough Administration (JEA) দিয়ে limited, audited delegated access।',
    'lab'     => <<<'LAB'
@overview
অনেক server (Server Core সহ) GUI ছাড়া — এগুলো কেন্দ্রীয়ভাবে চালাতে WAC, PowerShell remoting ও (নিরাপদ delegation-এ) JEA লাগে।

@scenario
একটা WAC gateway বসিয়ে browser থেকে সব server manage করবেন, PowerShell remoting দিয়ে একসাথে কমান্ড চালাবেন এবং helpdesk-কে JEA দিয়ে শুধু service restart করার সীমিত access দেবেন।

@objectives
- Windows Admin Center install
- PowerShell remoting (WinRM)
- Invoke-Command (bulk)
- JEA (role capability, session config)
- Verification

@requirements
- একটা gateway server/admin PC, কয়েকটা managed server (Core সহ)
- Domain

@topology
Admin → WAC gateway (HTTPS) → managed servers (WinRM); JEA endpoint।

@step Windows Admin Center
#purpose
Browser থেকে GUI-হীন server-ও manage।
#config
[[term title="gateway - WAC"]]
# WindowsAdminCenter installer (msi) চালান, port 443
# https://gateway → Add > Server Connection > server যোগ
# Tools: Overview, Roles, Services, Files, Updates, PowerShell, Registry ...
[[/term]]
#explain
WAC একটা agentless, browser-based console — Server Core, cluster, এমনকি Azure-ও এক জায়গা থেকে। প্রতিটি server-এ RDP না করে সব tool।
#expected
WAC থেকে server manage।

@step PowerShell remoting
#purpose
একসাথে অনেক server-এ কমান্ড।
#config
[[term title="remoting"]]
# managed server-এ (সাধারণত domain-এ enabled):
PS C:\> Enable-PSRemoting -Force
# admin থেকে:
PS C:\> $s = New-PSSession -ComputerName FS01,FS02,Web01
PS C:\> Invoke-Command -Session $s -ScriptBlock { Get-Service W32Time | Restart-Service }
PS C:\> Invoke-Command -ComputerName Web01 -ScriptBlock { Get-NetIPConfiguration }
PS C:\> Enter-PSSession -ComputerName FS01   # interactive
[[/term]]
#explain
WinRM (5985/5986) দিয়ে remoting। `Invoke-Command` একসাথে বহু server-এ (fan-out); `Enter-PSSession` একটা-তে interactive। Server Core manage করার মূল উপায়।
#expected
Bulk ও interactive remote management।

@step JEA
#purpose
সীমিত, audited delegated access (full admin নয়)।
#config
[[term title="JEA - role + session config"]]
PS C:\> New-Item -Path "C:\JEA\Roles" -ItemType Directory -Force
PS C:\> New-PSRoleCapabilityFile -Path "C:\JEA\Roles\HelpdeskRole.psrc" -VisibleCmdlets 'Restart-Service','Get-Service'
PS C:\> New-PSSessionConfigurationFile -Path "C:\JEA\Helpdesk.pssc" -SessionType RestrictedRemoteServer -RunAsVirtualAccount -RoleDefinitions @{ 'OFFICE\Helpdesk' = @{ RoleCapabilities = 'HelpdeskRole' } }
PS C:\> Register-PSSessionConfiguration -Name "Helpdesk" -Path "C:\JEA\Helpdesk.pssc" -Force
[[/term]]
#explain
**JEA** একটা constrained endpoint দেয় যেখানে helpdesk শুধু allowed cmdlet (service restart) চালাতে পারে, virtual account দিয়ে (তাদের নিজের admin লাগে না), এবং সব কাজ logged — least privilege।
#expected
Helpdesk সীমিত, audited access পায়।

@verify
[[term title="verify"]]
PS C:\> Test-WSMan -ComputerName FS01
PS C:\> Get-PSSessionConfiguration -Name Helpdesk
# helpdesk user: Enter-PSSession -ComputerName FS01 -ConfigurationName Helpdesk
#   Restart-Service কাজ করে, কিন্তু Stop-Computer ব্লকড
[[/term]]
**Lab সফল যদি:** WAC থেকে server চলে, remoting bulk কমান্ড চালায়, JEA helpdesk-কে শুধু allowed কাজ দেয়।

@trouble
Problem | Possible Cause | Solution
Remoting fail | WinRM/firewall | Enable-PSRemoting, TrustedHosts (workgroup)
WAC connect হয় না | cert/port/credential | 443, gateway cert, delegated creds
JEA সব block | role capability | VisibleCmdlets ঠিক করুন
JEA audit নেই | transcript | session config-এ TranscriptDirectory

@summary
Windows Admin Center, PowerShell remoting (Invoke-Command/sessions) ও JEA দিয়ে কেন্দ্রীয়, scalable ও least-privilege server administration শিখলাম।

@outcomes
- WAC দিয়ে server manage করতে পারবেন
- Remoting দিয়ে bulk কাজ করবেন
- JEA দিয়ে নিরাপদে delegate করবেন

@practice
- Invoke-Command দিয়ে ৩ server-এ একসাথে update status নিন।
- একটা JEA role বানিয়ে helpdesk-কে শুধু print spooler restart দিন।
- WAC-এ একটা Server Core manage করুন।

@seo
description: Windows Server Lab 23 বাংলায়: Windows Admin Center, PowerShell remoting (WinRM, Invoke-Command) ও JEA (Just Enough Administration) – কেন্দ্রীয় server management।
keywords: windows admin center bangla, powershell remoting, invoke-command, jea, winrm, server core management
LAB,
];
