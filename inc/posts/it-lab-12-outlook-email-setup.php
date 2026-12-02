<?php
return [
    'title'   => 'IT Support Lab 12: Outlook Email Setup – IMAP/POP, Office 365, Signature ও Backup (PST)',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/it/it-lab-12-outlook.svg',
    'diagram' => false,
    'summary' => 'Microsoft Outlook-এ email account যোগ – Office 365/Exchange, IMAP, POP; server setting, signature, auto-reply এবং PST দিয়ে mail backup/export – অফিসে সবচেয়ে চাওয়া email setup।',
    'lab'     => <<<'LAB'
@overview
অফিসে email মানে প্রায়ই **Outlook**। নতুন কর্মীর email যোগ করা, signature বানানো ও mail backup – ঘন ঘন IT support কাজ।

@scenario
নতুন কর্মীর অফিস email (Office 365 বা cPanel/IMAP) Outlook-এ যোগ করবেন, signature দেবেন এবং পুরনো mail PST-তে backup করবেন।

@objectives
- Account যোগ (O365, IMAP, POP)
- Server setting (IMAP/SMTP, port, SSL)
- Signature ও auto-reply
- PST export/backup
- মৌলিক সমস্যা

@requirements
- Outlook (Microsoft 365/2021)
- Email ও password, server তথ্য

@table
ধরন | আসা | যাওয়া
Office 365 | auto (Exchange) | auto
IMAP | imap.domain :993 SSL | smtp :465/587 SSL
POP | pop.domain :995 SSL | smtp :465/587 SSL

@step Account যোগ (সহজ পথ)
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-12-outlook.svg" alt="Outlook add account email server settings screen" loading="lazy"><figcaption>Outlook → Add account → email → password।</figcaption></figure>
File → **Add Account** → email লিখুন → Connect → password → অনেক সময় auto-detect (O365/Exchange) → Done।
#explain
Office 365/Gmail/Outlook.com প্রায়ই auto সেট হয়। শুধু email+password দিলেই চলে।
#expected
Inbox আসে, mail sync হয়।

@step Manual IMAP/POP
#config
Auto না হলে: Add Account → Advanced → **"Let me set up manually"** → IMAP:
- Incoming: imap.yourdomain.com, port 993, SSL/TLS
- Outgoing (SMTP): smtp.yourdomain.com, port 465 (SSL) বা 587 (STARTTLS)
- Username = পুরো email, password = mail password
#explain
**IMAP** server-এ mail রাখে (সব device-এ এক) – সুপারিশ। **POP** নামিয়ে নেয় (এক device)। cPanel email-এর setting hosting-এ থাকে।
#expected
Manual account কাজ করে।

@step Signature ও auto-reply
#config
File → Options → Mail → **Signatures** → New → নাম, পদবি, ফোন, লোগো; নতুন mail ও reply-তে সেট।
ছুটির সময়: File → **Automatic Replies** (Exchange/O365) বা rule দিয়ে।
#explain
Signature প্রতিষ্ঠানের পরিচয়। Auto-reply (Out of Office) শুধু Exchange/O365-তে; IMAP-এ server webmail/rule লাগে।
#expected
Signature যুক্ত, প্রয়োজনে auto-reply।

@step PST backup/export
#config
File → Open & Export → **Import/Export** → Export to a file → Outlook Data File (.pst) → account/folder বাছুন → "include subfolders" → একটা নিরাপদ জায়গায় save (password দিতে পারেন)।
Restore: Import from .pst।
#explain
PST পুরো mailbox-এর backup – PC বদল/বিদায়ী কর্মীর mail রাখতে। নিয়মিত backup রাখুন; PST external drive-এ।
#expected
.pst ফাইলে mail backup।

@verify
- Test mail পাঠান ও পান।
- Signature mail-এ আসে।
- .pst খুললে পুরনো mail দেখা যায়।

@trouble
Problem | Fix
Password চায় বারবার | app password (2FA), সঠিক server
পাঠানো যায় না | SMTP port/SSL, "outgoing needs auth"
sync ধীর | IMAP mail বেশি, "sync 1 month"
.pst বড় | archive, একাধিক PST

@summary
Outlook-এ Office 365/IMAP/POP account যোগ, server setting, signature, auto-reply ও PST backup শিখলাম – অফিসের email support সম্পূর্ণ।

@outcomes
- যেকোনো email Outlook-এ যোগ করতে পারবেন
- IMAP/SMTP server manually দিতে পারবেন
- Signature ও PST backup করবেন

@practice
1. একটা cPanel email IMAP দিয়ে Outlook-এ যোগ করুন।
2. পুরো mailbox PST-তে export করে অন্য PC-তে import করুন।
3. পরের lab: Office shared folder।

@seo
description: IT Support Lab 12 বাংলায়: Outlook email setup, IMAP/POP/Office 365 server setting, signature, auto-reply ও PST backup – অফিস email।
keywords: outlook setup bangla, imap smtp settings, office 365 outlook, pst backup, email signature, IT support lab
LAB,
];
