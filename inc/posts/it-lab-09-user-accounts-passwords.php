<?php
return [
    'title'   => 'IT Support Lab 9: User Account ও Password – Create, Change, Reset ও Remove (Windows)',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/it/it-lab-09-accounts.svg',
    'diagram' => false,
    'summary' => 'Windows-এ local user account তৈরি, password দেওয়া/বদলানো/রিসেট/মুছে ফেলা – Settings, netplwiz, Computer Management ও command line (net user) দিয়ে; standard vs admin, ভুলে যাওয়া password।',
    'lab'     => <<<'LAB'
@overview
প্রতিটা PC-তে user account থাকে। IT support-এ নতুন কর্মীর account খোলা, password বদলানো বা রিসেট, বিদায়ী কর্মীর account মুছে ফেলা – নিত্য কাজ।

@scenario
অফিসের একটা PC-তে নতুন কর্মীর account বানাবেন, একজনের ভুলে যাওয়া password রিসেট করবেন এবং একজন বিদায়ী কর্মীর account মুছবেন।

@objectives
- Standard vs Administrator
- Account তৈরি (Settings, Computer Management, net user)
- Password দেওয়া/বদলানো/রিসেট
- Account মুছে ফেলা
- ভুলে যাওয়া password

@requirements
- Windows 10/11 PC
- একটা Administrator account

@topology
Admin account → নতুন account তৈরি → password → প্রয়োজনে রিসেট/মুছা। (উপরের ছবি)

@table
কাজ | টুল
Create | Settings / Computer Management / net user
Change password | Ctrl+Alt+Del বা Settings
Reset password | admin-এর Computer Management / net user
Remove | Settings / net user /delete

@step Account তৈরি
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-09-accounts.svg" alt="Windows Settings accounts other users add account" loading="lazy"><figcaption>Settings → Accounts → Other users → Add account।</figcaption></figure>
**Settings** → Accounts → Other users → Add account → "I don't have this person's sign-in" → "Add a user without a Microsoft account" → নাম, password, security question → **standard user** (default)।
Admin করতে: ঐ account → Change account type → Administrator।
#explain
**Standard** = সাধারণ কাজ (নিরাপদ)। **Administrator** = সব বদলাতে পারে। অফিসের কর্মীকে standard দিন; admin শুধু IT-র।
#expected
নতুন account login করতে পারে।

@step Command line-এ (দ্রুত)
#config
Admin Command Prompt:
[[term title="net user"]]
C:\> net user rahim P@ssw0rd1 /add
C:\> net localgroup administrators rahim /add
C:\> net user
[[/term]]
<figure class="lab-fig"><img src="/images/blog/it/it-lab-09-password-cmd.svg" alt="net user command creating account and setting password" loading="lazy"><figcaption>net user দিয়ে account তৈরি ও password।</figcaption></figure>
#explain
`net user X pass /add` account বানায়; `/delete` মুছে; group-এ যোগ করলে admin হয়। দ্রুত ও scriptable।
#expected
Command line-এ account ব্যবস্থাপনা।

@step Password বদল ও রিসেট
#config
নিজের password: **Ctrl+Alt+Del → Change a password**।
অন্যের ভুলে যাওয়া password (admin হিসেবে): Computer Management → Local Users and Groups → Users → ঐ user → **Set Password**।
বা: `net user rahim NewP@ss1`
#explain
Admin অন্য local account-এর password রিসেট করতে পারে। তবে EFS-encrypted file তখন খুলবে না (ডেটা হারাতে পারে) – তাই সতর্কতা।
#expected
Password বদল/রিসেট।

@step Account মুছে ফেলা
#config
Settings → Accounts → Other users → ঐ account → **Remove** (data সহ মুছবে – সতর্ক)।
বা: `net user karim /delete`
#explain
মুছলে ঐ user-এর profile (Desktop, Documents) যেতে পারে – আগে দরকারি data অন্য জায়গায় copy করুন।
#expected
বিদায়ী কর্মীর account মুছে ফেলা।

@verify
- নতুন account login করে।
- রিসেট করা password কাজ করে।
- মুছে ফেলা account আর তালিকায় নেই।

@trouble
Problem | Fix
"password requirement" | বড়/ছোট হাতের অক্ষর, সংখ্যা মিলান
Standard user install পারে না | admin credential চায় (স্বাভাবিক)
Admin account-ও ভুলে গেছে | password reset disk, বা Windows reset (data যায়)
Account মুছলে data | profile folder আগে backup

@summary
Windows local account তৈরি (Settings, net user), password দেওয়া/বদলানো/রিসেট এবং account মুছে ফেলা শিখলাম এবং standard vs admin পার্থক্য বুঝলাম – অফিস PC ব্যবস্থাপনার মূল কাজ।

@outcomes
- User account তৈরি, বদল ও মুছতে পারবেন
- Password রিসেট করতে পারবেন
- Standard ও admin সঠিকভাবে দেবেন

@practice
1. একটা standard account বানিয়ে software install করে দেখুন admin চায় কিনা।
2. net user দিয়ে একটা account বানিয়ে আবার delete করুন।
3. পরের lab: Printer setup।

@seo
description: IT Support Lab 9 বাংলায়: Windows user account তৈরি, password change/reset/remove, net user, standard vs admin – অফিস PC account ব্যবস্থাপনা।
keywords: windows user account bangla, reset password windows, net user, create user, remove account, IT support lab
LAB,
];
