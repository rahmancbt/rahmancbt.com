<?php
return [
    'title'   => 'Windows Server Lab 15: Fine-Grained Password Policy ও Account Lockout (PSO)',
    'cat'     => 'windows',
    'date'    => '2026-12-07',
    'level'   => 'Intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/windows-server-lab-15-fine-grained-password.svg',
    'diagram' => false,
    'summary' => 'এক domain-এ একাধিক password policy: Password Settings Object (PSO) দিয়ে admin-দের কড়া ও সাধারণ user-দের স্বাভাবিক policy, precedence, group-এ assign, lockout এবং যাচাই – default domain policy-র সীমা ছাড়িয়ে।',
    'lab'     => <<<'LAB'
@overview
আগে পুরো domain-এ একটাই password policy চলত। **Fine-grained password policy (PSO)** দিয়ে এখন group/user অনুযায়ী আলাদা নিয়ম দেওয়া যায় — admin কড়া, user স্বাভাবিক।

@scenario
office.local-এ admin-দের ১৪-অক্ষর ৩০-দিনের policy ও সাধারণ user-দের ৮-অক্ষর ৯০-দিনের policy দেবেন এবং lockout সেট করবেন।

@objectives
- PSO তৈরি
- Group-এ assign
- Precedence
- Lockout setting
- কার উপর কোনটা যাচাই

@requirements
- DC01 (domain functional level 2008+)
- দুটো group: Admins, Staff

@topology
DC01 → PSO (Admins strict) + PSO (Staff standard)।

@step Admin PSO তৈরি
#purpose
Privileged account-এ কড়া নিয়ম।
#config
[[term title="DC01 - admin PSO"]]
PS C:\> New-ADFineGrainedPasswordPolicy -Name "Admin-PSO" -Precedence 10 `
  -MinPasswordLength 14 -MaxPasswordAge "30.00:00:00" -PasswordHistoryCount 24 `
  -ComplexityEnabled $true -LockoutThreshold 3 -LockoutDuration "0.00:30:00" `
  -LockoutObservationWindow "0.00:30:00"
[[/term]]
#explain
PSO password length/age/history/complexity ও lockout একসাথে ঠিক করে। **Precedence** কম = বেশি অগ্রাধিকার (একাধিক PSO মিললে)।
#expected
Admin-PSO তৈরি।

@step Staff PSO ও assign
#purpose
সাধারণ user-এর জন্য আলাদা, কম কড়া।
#config
[[term title="DC01 - staff PSO + assign"]]
PS C:\> New-ADFineGrainedPasswordPolicy -Name "Staff-PSO" -Precedence 20 `
  -MinPasswordLength 8 -MaxPasswordAge "90.00:00:00" -ComplexityEnabled $true `
  -LockoutThreshold 5 -LockoutDuration "0.00:15:00" -LockoutObservationWindow "0.00:15:00"
PS C:\> Add-ADFineGrainedPasswordPolicySubject "Admin-PSO" -Subjects "Domain Admins"
PS C:\> Add-ADFineGrainedPasswordPolicySubject "Staff-PSO" -Subjects "Staff"
[[/term]]
#explain
PSO **group বা user**-এ assign হয় (OU-তে নয়)। একটা user একাধিক PSO পেলে সবচেয়ে কম precedence-এর টা প্রযোজ্য; সরাসরি user-এ assign group-কে ছাড়িয়ে যায়।
#expected
Group-ভিত্তিক policy।

@step Precedence ও resultant policy
#purpose
কার উপর কোন PSO প্রযোজ্য নিশ্চিত করা।
#config
[[term title="DC01 - resultant PSO"]]
PS C:\> Get-ADUserResultantPasswordPolicy -Identity adminuser
PS C:\> Get-ADUserResultantPasswordPolicy -Identity staffuser
[[/term]]
#explain
`Get-ADUserResultantPasswordPolicy` একজন user-এর আসল effective policy দেখায় (সব PSO ও precedence হিসাব করে)। PSO না থাকলে Default Domain Policy।
#expected
সঠিক effective policy।

@verify
[[term title="verify"]]
PS C:\> Get-ADFineGrainedPasswordPolicy -Filter * | Format-Table Name,Precedence,MinPasswordLength,LockoutThreshold
# একটা admin account-এ ছোট password দিয়ে reject দেখুন
[[/term]]
**Lab সফল যদি:** admin-এ ১৪-অক্ষর বাধ্যতামূলক, staff-এ ৮, lockout কাজ করে, resultant policy সঠিক।

@trouble
Problem | Possible Cause | Solution
PSO কাজ করে না | OU-তে assign | group/user-এ assign
দুই PSO conflict | precedence | কম precedence জেতে
Functional level | পুরনো | 2008+ domain level
Lockout হয় না | threshold 0 | threshold > 0

@summary
PSO দিয়ে admin ও user-এর জন্য আলাদা password policy, precedence, group assignment, lockout ও resultant policy যাচাই শিখলাম – fine-grained password control।

@outcomes
- PSO তৈরি ও assign করতে পারবেন
- Precedence বুঝবেন
- Effective policy যাচাই করবেন

@practice
- একটা service-account PSO (দীর্ঘ, non-expiring) বানান।
- দুই PSO একই user-এ দিয়ে precedence test করুন।
- একটা account lock করে unlock করুন।

@seo
description: Windows Server Lab 15 বাংলায়: fine-grained password policy (PSO), precedence, group assignment, account lockout ও resultant policy – Active Directory।
keywords: fine grained password policy bangla, pso, account lockout, password settings object, resultant policy, active directory
LAB,
];
