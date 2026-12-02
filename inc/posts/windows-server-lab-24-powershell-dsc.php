<?php
return [
    'title'   => 'Windows Server Lab 24: PowerShell Desired State Configuration (DSC) – Config as Code',
    'cat'     => 'windows',
    'date'    => '2026-12-16',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/windows-server-lab-24-powershell-dsc.svg',
    'diagram' => false,
    'summary' => 'Server configuration-কে code হিসেবে লেখা ও enforce করা: DSC configuration script → MOF compile, resource (WindowsFeature, File, Service), push mode দিয়ে apply, drift detection ও auto-correction (ApplyAndAutoCorrect), এবং pull server ধারণা – consistent, repeatable server build।',
    'lab'     => <<<'LAB'
@overview
হাতে server configure করলে প্রতিটা আলাদা হয় ও সময়ের সাথে "drift" করে। **DSC** কাঙ্ক্ষিত অবস্থা code-এ লেখে এবং server-কে সেই অবস্থায় রাখে — নিজে থেকে ঠিক করে।

@scenario
একটা DSC configuration লিখে কয়েকটা web server-এ IIS + firewall + file নিশ্চিত করবেন, drift তৈরি করে auto-correction দেখবেন এবং pull server ধারণা নেবেন।

@objectives
- DSC configuration ও MOF
- DSC resources
- Push mode apply
- Drift detection ও auto-correct
- Pull server ধারণা

@requirements
- Author PC, কয়েকটা target server
- WMF 5.1 (built-in)

@topology
Author (.ps1 → MOF) → target server (LCM apply/enforce)।

@step DSC configuration ও MOF
#purpose
কাঙ্ক্ষিত অবস্থা declaratively লেখা।
#config
[[term title="author - configuration"]]
PS C:\> # WebServerConfig.ps1
Configuration WebServerConfig {
    Import-DscResource -ModuleName PSDesiredStateConfiguration
    Node "Web01","Web02" {
        WindowsFeature IIS { Ensure = "Present"; Name = "Web-Server" }
        File SiteFolder { Ensure = "Present"; Type = "Directory"; DestinationPath = "C:\inetpub\app" }
        Service W3SVC { Name = "W3SVC"; State = "Running"; DependsOn = "[WindowsFeature]IIS" }
    }
}
PS C:\> WebServerConfig -OutputPath C:\DSC
[[/term]]
#explain
Configuration function প্রতি node-এর জন্য **resource** (কী থাকবে) declare করে; compile করলে প্রতি node-এর একটা **MOF** file তৈরি হয় (কাঙ্ক্ষিত অবস্থার বর্ণনা)।
#expected
প্রতি node-এর MOF।

@step Push mode apply
#purpose
MOF target-এ প্রয়োগ।
#config
[[term title="apply"]]
PS C:\> Start-DscConfiguration -Path C:\DSC -Wait -Verbose -Force
PS C:\> Get-DscConfiguration          # বর্তমান অবস্থা
PS C:\> Test-DscConfiguration         # desired-এর সাথে মিলছে? (True/False)
[[/term]]
#explain
Push mode-এ admin MOF target-এ পাঠায়; target-এর **LCM** (Local Configuration Manager) সেটা প্রয়োগ করে (IIS install, folder তৈরি, service চালু)। Idempotent — আগে থেকে ঠিক থাকলে কিছু করে না।
#expected
Server কাঙ্ক্ষিত অবস্থায়।

@step Drift detection ও auto-correct
#purpose
কেউ হাতে বদলালে নিজে ঠিক করা।
#config
[[term title="LCM auto-correct"]]
PS C:\> # LCM config
[DSCLocalConfigurationManager()]
Configuration LCMConfig {
    Node "Web01" { Settings { ConfigurationMode = "ApplyAndAutoCorrect"; ConfigurationModeFrequencyMins = 15 } }
}
PS C:\> LCMConfig -OutputPath C:\LCM
PS C:\> Set-DscLocalConfigurationManager -Path C:\LCM
# কেউ W3SVC বন্ধ করলে ১৫ মিনিটে LCM আবার চালু করে
[[/term]]
#explain
`ApplyAndAutoCorrect` mode LCM-কে নিয়মিত check করায় এবং drift (কেউ IIS সরালো/service বন্ধ করল) নিজে ঠিক করে — server সবসময় compliant থাকে।
#expected
Drift auto-corrected।

@step Pull server ধারণা
#purpose
Scale-এ কেন্দ্রীয় configuration বিতরণ।
#config
[[term title="pull model (concept)"]]
# Push: admin প্রতিটি node-এ MOF পাঠায় (ছোট পরিসরে)
# Pull: target নিজে একটা pull server (HTTP/SMB) থেকে MOF + module টেনে নেয়
#   - নতুন node auto configure, বড় scale, reporting
#   - আধুনিকে: Azure Automation DSC / Azure Machine Configuration
[[/term]]
#explain
Push ছোট পরিসরে; **pull** scale-এ ভালো — node নিজে pull server থেকে config ও module নেয়, নতুন server নিজে নিজে configure হয়। বড় environment-এ Azure Automation DSC/Machine Configuration।
#expected
দুই model-এর পার্থক্য জানা।

@verify
[[term title="verify"]]
PS C:\> Test-DscConfiguration -Detailed    # InDesiredState: True
PS C:\> Get-DscLocalConfigurationManager | Format-List ConfigurationMode,RefreshMode
# Web01-এ W3SVC বন্ধ করে ১৫ মিনিট পরে আবার Running দেখুন
[[/term]]
**Lab সফল যদি:** target server MOF অনুযায়ী configured, Test-DscConfiguration True, এবং drift auto-correct হয়।

@trouble
Problem | Possible Cause | Solution
Apply fail | resource/module নেই | Install-Module, Import-DscResource
Test False | drift/ভুল config | Start-DscConfiguration আবার
Auto-correct হয় না | LCM mode | ApplyAndAutoCorrect সেট
Pull node configure হয় না | registration/thumbprint | pull URL ও registration key

@summary
DSC configuration ও MOF, resource, push apply, drift auto-correction ও pull model দিয়ে configuration-as-code ও consistent, self-healing server build শিখলাম।

@outcomes
- DSC configuration লিখে apply করতে পারবেন
- Drift auto-correction সেট করবেন
- Push vs pull বুঝবেন

@practice
- একটা config-এ একটা registry ও local user resource যোগ করুন।
- একটা server-এ drift তৈরি করে auto-correct দেখুন।
- Test-DscConfiguration দিয়ে compliance report করুন।

@seo
description: Windows Server Lab 24 বাংলায়: PowerShell DSC, configuration as code, MOF, resource, push apply, drift auto-correction ও pull server – consistent server build।
keywords: powershell dsc bangla, desired state configuration, mof, drift auto correct, configuration as code, pull server
LAB,
];
