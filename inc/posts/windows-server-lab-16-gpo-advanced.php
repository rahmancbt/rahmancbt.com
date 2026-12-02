<?php
return [
    'title'   => 'Windows Server Lab 16: Advanced Group Policy – Preferences, Loopback, WMI Filter ও Security Filtering',
    'cat'     => 'windows',
    'date'    => '2026-12-08',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/windows-server-lab-16-gpo-advanced.svg',
    'diagram' => false,
    'summary' => 'GPO-কে নিখুঁতভাবে target করা: Group Policy Preferences (mapped drive, printer, registry, item-level targeting), loopback processing (kiosk/RDS), WMI filter (OS/model অনুযায়ী), security filtering ও delegation, এবং gpresult দিয়ে troubleshooting।',
    'lab'     => <<<'LAB'
@overview
Basic GPO (Lab 3/6)-এর পরে এখানে precise targeting — কে, কোথায়, কোন শর্তে policy পাবে। ভুল হলে ঠিক মানুষ policy পায় না বা ভুল মানুষ পায়।

@scenario
Mapped drive ও printer preferences (item-level targeting), একটা kiosk PC-তে loopback, শুধু laptop-এ একটা policy (WMI), এবং security filtering দিয়ে নির্দিষ্ট group।

@objectives
- Group Policy Preferences
- Item-level targeting
- Loopback processing
- WMI filter
- Security filtering ও gpresult

@requirements
- DC01, GPMC
- কয়েকটা OU, group, PC/laptop

@topology
DC01 GPO → OU/group/WMI অনুযায়ী client।

@step Group Policy Preferences
#purpose
Login script ছাড়াই drive/printer/registry বিতরণ।
#config
[[term title="GPMC - preferences (steps)"]]
# GPMC > GPO > User Config > Preferences > Windows Settings > Drive Maps:
#   Action: Update, Location \\DC01\Accounts, Drive S:
# Preferences > Control Panel > Printers: Shared Printer \\PS01\HP-Acct
# Preferences > Windows Settings > Registry: নির্দিষ্ট value
[[/term]]
#explain
Preferences enforced নয় (user বদলাতে পারে, Update প্রতি refresh-এ ফিরিয়ে দেয়); login script-এর চেয়ে নমনীয় ও manageable।
#expected
Drive/printer auto-যুক্ত।

@step Item-level targeting
#purpose
এক preference, কিন্তু শর্ত অনুযায়ী ভিন্ন মানুষ।
#config
[[term title="item-level targeting"]]
# প্রতিটি preference item > Common tab > Item-level targeting > Targeting Editor:
#   Security Group = Accounts  → S: drive শুধু Accounts-এ
#   Operating System = Windows 11 → নির্দিষ্ট setting
#   Site / IP range / Computer name ইত্যাদি AND/OR
[[/term]]
#explain
Item-level targeting দিয়ে একটা GPO-র ভেতরেই group/OS/site/time অনুযায়ী আলাদা আচরণ — কম GPO, বেশি নিয়ন্ত্রণ।
#expected
শর্ত-ভিত্তিক preference।

@step Loopback ও WMI filter
#purpose
Shared/kiosk PC-তে user policy ও hardware-ভিত্তিক scope।
#config
[[term title="loopback + WMI"]]
# Loopback (kiosk/RDS): Computer Config > Admin Templates > System > Group Policy >
#   "Configure user Group Policy loopback processing mode" = Merge (বা Replace)
# WMI filter (শুধু laptop):
PS C:\> # GPMC > WMI Filters > New:
# SELECT * FROM Win32_ComputerSystem WHERE PCSystemType = 2
[[/term]]
#explain
- **Loopback** → user যেই হোক, computer-এর OU-র user policy প্রয়োগ হয় (kiosk, lab, RDS-এ দরকারি)। Merge user+computer, Replace শুধু computer।
- **WMI filter** → query true হলেই GPO প্রযোজ্য (OS, chassis, RAM অনুযায়ী)।
#expected
Loopback ও WMI scope কাজ করে।

@step Security filtering ও gpresult
#purpose
নির্দিষ্ট group-কেই দেওয়া ও troubleshooting।
#config
[[term title="security filtering + gpresult"]]
# GPMC > GPO > Scope > Security Filtering: Authenticated Users সরিয়ে "Accounts" group
# (Delegation-এ Authenticated Users-কে Read দিন, নইলে apply হবে না - 2016+ MS16-072)
PS C:\> gpresult /r
PS C:\> gpresult /h C:\gp.html
[[/term]]
#explain
Security filtering GPO শুধু নির্দিষ্ট group-এ প্রয়োগ করে। `gpresult /r` কোন GPO প্রযোজ্য/বাদ ও কেন দেখায় — troubleshooting-এর মূল।
#expected
সঠিক group-এ GPO, gpresult নিশ্চিত।

@verify
[[term title="verify"]]
PS C:\> gpupdate /force
PS C:\> gpresult /scope user /r
# S: drive, printer, loopback setting ঠিক জায়গায়?
[[/term]]
**Lab সফল যদি:** preference ঠিক group/OS-এ আসে, kiosk-এ loopback কাজ করে, security filtering প্রত্যাশিত user-এ সীমিত।

@trouble
Problem | Possible Cause | Solution
Filtered GPO apply হয় না | Auth Users Read নেই | Delegation-এ Read দিন
Preference আসে না | targeting/Update | item-level ও action দেখুন
Kiosk-এ user policy নেই | loopback নেই | loopback Merge/Replace
WMI filter সবাইকে বাদ | query ভুল | WBEMTest-এ query যাচাই

@summary
GPO Preferences, item-level targeting, loopback, WMI filter, security filtering ও gpresult দিয়ে GPO-কে নিখুঁতভাবে target ও troubleshoot করা শিখলাম।

@outcomes
- Preferences ও item-level targeting ব্যবহার করতে পারবেন
- Loopback ও WMI filter প্রয়োগ করবেন
- gpresult দিয়ে GPO troubleshoot করবেন

@practice
- একটা printer শুধু "Sales" group-কে item-level targeting দিয়ে দিন।
- একটা RDS server-এ loopback Replace দিন।
- gpresult /h report পড়ে denied GPO খুঁজুন।

@seo
description: Windows Server Lab 16 বাংলায়: Group Policy Preferences, item-level targeting, loopback processing, WMI filter, security filtering ও gpresult – advanced GPO।
keywords: group policy preferences bangla, item level targeting, loopback processing, wmi filter, security filtering, gpresult
LAB,
];
