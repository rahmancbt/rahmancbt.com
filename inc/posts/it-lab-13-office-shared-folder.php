<?php
return [
    'title'   => 'IT Support Lab 13: Office Shared Folder – File Sharing, Permission ও Mapped Drive',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/it/it-lab-13-shared-folder.svg',
    'diagram' => false,
    'summary' => 'অফিসের PC-তে shared folder বানানো, share ও NTFS permission (read/write), অন্য PC থেকে \\\\PC\\folder access, mapped network drive (Z:) এবং password-protected sharing – অফিসে ফাইল আদান-প্রদান।',
    'lab'     => <<<'LAB'
@overview
অফিসে সবাই যেন একটা জায়গায় ফাইল রাখতে/নিতে পারে – তার জন্য **shared folder**। Permission ঠিকমতো দিলে নিরাপদে ফাইল ভাগ করা যায়।

@scenario
একটা PC-কে "file server" বানিয়ে একটা shared folder দেবেন: Accounts team write করবে, বাকিরা শুধু read; সবার PC-তে Z: drive হিসেবে map করবেন।

@objectives
- Folder share করা
- Share vs NTFS permission
- \\\\PC\\folder access
- Mapped drive (Z:)
- Password-protected sharing

@requirements
- দুই/বেশি Windows PC একই network/workgroup-এ
- একটা host PC

@topology
Host PC → shared folder → network → client PC-রা access → Z: map। (উপরের ছবি)

@table
বিষয় | মান
Share নাম | Office$ (বা Office)
Permission | Accounts: Change, Others: Read
Access | \\\\HOSTPC\\Office
Map | Z: → \\\\HOSTPC\\Office

@step Folder share
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-13-share-dialog.svg" alt="windows folder sharing permissions dialog" loading="lazy"><figcaption>Folder → Properties → Sharing → Advanced Sharing → Permissions।</figcaption></figure>
Host PC-তে folder বানান (C:\Office)। Right-click → Properties → **Sharing** → Advanced Sharing → "Share this folder" → নাম → **Permissions**।
Network discovery ও File sharing: Control Panel → Network and Sharing → Advanced sharing settings → On।
#explain
Folder নামের শেষে `$` দিলে (Office$) share "hidden" – browse-এ দেখায় না, তবে path জানলে access হয়।
#expected
Folder shared।

@step Share vs NTFS permission
#config
**Share permission** (Sharing tab): Everyone → Read বা Change।
**NTFS permission** (Security tab): group/user → Read বা Modify।
দুটোর মধ্যে **কম (more restrictive)** টা প্রযোজ্য। নিয়ম: Share = Everyone Full, আসল নিয়ন্ত্রণ NTFS-এ (Accounts=Modify, Staff=Read)।
#explain
দুই স্তর: Share (network থেকে) ও NTFS (ফাইল স্তর)। NTFS দিয়ে নিয়ন্ত্রণ করা সহজ ও নিরাপদ।
#expected
Accounts লিখতে পারে, বাকিরা শুধু পড়ে।

@step অন্য PC থেকে access
#config
Client PC → File Explorer address bar:
[[term title="Access share"]]
\\HOSTPC\Office
[[/term]]
password-protected হলে host PC-র একটা user+password চাইবে।
#explain
`\\ComputerName\ShareName` – network path (UNC)। IP দিয়েও: `\\192.168.1.10\Office`।
#expected
Shared folder খোলে।

@step Mapped drive (Z:)
#config
File Explorer → This PC → **Map network drive** → Z: → `\\HOSTPC\Office` → "Reconnect at sign-in" → (ভিন্ন credential হলে) → Finish।
[[term title="বা command line"]]
C:\> net use Z: \\HOSTPC\Office /persistent:yes
[[/term]]
#explain
Mapped drive প্রতিবার path টাইপ না করে Z: হিসেবে দেখায় – ব্যবহারকারীর জন্য সহজ। GPO দিয়ে পুরো অফিসে auto-map করা যায়।
#expected
Z: drive খুললেই shared folder।

@verify
- Client Z: drive দেখে ও খোলে।
- Accounts ফাইল save করতে পারে, Staff পারে না (read-only)।
- Password-protected হলে credential চায়।

@trouble
Problem | Fix
Access denied | NTFS/Share permission, user ঠিক
Share দেখায় না | network discovery on, firewall, একই subnet
Credential বারবার | Credential Manager-এ save
Map হারায় | "reconnect at sign-in", persistent

@summary
Shared folder, share ও NTFS permission, UNC path, mapped drive ও password-protected sharing শিখলাম – অফিসে নিরাপদে ফাইল ভাগাভাগি।

@outcomes
- Folder share ও permission দিতে পারবেন
- Network থেকে access ও drive map করবেন
- নিরাপদে অফিসে ফাইল ভাগ করবেন

@practice
1. দুই group (Accounts=Modify, Staff=Read) বানিয়ে permission দিন।
2. net use দিয়ে drive map করে persistent যাচাই করুন।
3. পরের lab: Backup ও data recovery।

@seo
description: IT Support Lab 13 বাংলায়: Windows shared folder, share ও NTFS permission, UNC path, mapped network drive (Z:) ও password sharing – অফিস file sharing।
keywords: shared folder windows bangla, map network drive, ntfs permission, file sharing office, net use, IT support lab
LAB,
];
