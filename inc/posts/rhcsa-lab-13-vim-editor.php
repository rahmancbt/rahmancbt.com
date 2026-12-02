<?php
return [
    'title'   => 'RHCSA Lab 13: vim Editor Essentials – Edit, Search, Replace ও Save (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:13',
    'level'   => 'Beginner',
    'time'    => '35 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-13.svg',
    'diagram' => false,
    'summary' => 'Exam-এ config file সম্পাদনা মানে প্রায়ই vim: mode (normal/insert/command), navigation, edit, search ও replace, একাধিক file, এবং নিরাপদে save/quit – দ্রুত ও নির্ভুল সম্পাদনার মৌলিক দক্ষতা।',
    'lab'     => <<<'LAB'
@overview
RHCSA পুরোটা command line; config file বদলাতে একটা editor লাগে এবং সর্বত্র থাকে **vim**। দ্রুত হলে পুরো exam-এ সময় বাঁচে।

@scenario
server1-এ কয়েকটা file vim দিয়ে সম্পাদনা করবেন: লাইন যোগ, শব্দ বদল, search/replace ও save।

@objectives
- vim-এর তিন mode
- Navigation ও edit
- Search ও replace
- একাধিক file/buffer
- নিরাপদ save/quit

@requirements
- RHEL 9 server1 (vim-enhanced)

@topology
Normal ⇄ Insert ⇄ Command-line mode।

@table
Key | কাজ
i / a / o | insert শুরু
Esc | normal mode
:w / :q / :wq | save / quit
/text, :%s/// | search / replace

@step Mode ও navigation
#purpose
vim mode-ভিত্তিক; mode না বুঝলে সব গোলমাল।
#config
[[term title="server1 - open & move"]]
[root@server1 ~]# vim /root/notes.txt
# Normal mode (শুরু): h j k l দিয়ে move, gg উপরে, G নিচে
# i = insert, Esc = normal-এ ফেরা
[[/term]]
#explain
- **Normal**: command/navigation; **Insert**: লেখা; **Command-line** (`:`): save/quit/replace।
- Esc সবসময় normal-এ ফেরায়।
#expected
File খোলে, move করা যায়।

@step Edit (insert, delete, copy)
#purpose
দ্রুত লাইন যোগ/মোছা/কপি।
#config
[[term title="server1 - edit keys"]]
# i=cursor-এ, a=পরে, o=নিচে নতুন লাইন
# dd=লাইন মোছা, yy=লাইন copy, p=paste
# u=undo, Ctrl-r=redo, x=অক্ষর মোছা
[[/term]]
#explain
Normal mode-এ এই key গুলো; সংখ্যা দিয়ে গুণ: `3dd` তিন লাইন মোছে।
#expected
Edit দ্রুত হয়।

@step Search ও replace
#purpose
বড় file-এ নির্দিষ্ট শব্দ খুঁজে বদলানো – config-এ খুব দরকার।
#config
[[term title="server1 - search/replace"]]
# /SELINUX  → খোঁজা, n=পরের, N=আগের
# :%s/disabled/enforcing/g   → পুরো file-এ replace
# :%s/old/new/gc             → প্রতিবার জিজ্ঞেস করে (confirm)
# :set number                → লাইন নম্বর
[[/term]]
#explain
`:%s/old/new/g` → g=প্রতি লাইনে সব; c যোগ করলে confirm চায়। Range `:10,20s/...`।
#expected
শব্দ বদলায়।

@step একাধিক file ও save/quit
#purpose
Exam-এ কয়েকটা file একসাথে দরকার হয়।
#config
[[term title="server1 - files & save"]]
# :w        → save
# :wq / ZZ  → save & quit
# :q!       → বদল বাতিল করে quit
# :e /etc/hosts  → অন্য file খোলা
# vim file1 file2 ; :n পরের file, :prev আগের
[[/term]]
#explain
- `:q!` → ভুল হলে বদল না রেখে বেরোনো (নিরাপদ)।
- পরিবর্তন থাকলে `:q` কাজ করবে না; `:wq` বা `:q!`।
#expected
File ঠিকভাবে save/quit হয়।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# cat /root/notes.txt
# আপনার সম্পাদিত লেখা দেখা যাবে
[[/term]]
**Lab সফল যদি:** vim দিয়ে file সম্পাদনা, replace ও save ঠিকভাবে করতে পারেন।

@trouble
Problem | Possible Cause | Solution
টাইপ করলে অদ্ভুত আচরণ | normal mode-এ আছেন | `i` দিয়ে insert
বের হতে পারছি না | unsaved change | `:wq` বা `:q!`
replace হয় না | range/g বাদ | `:%s/old/new/g`
vim নেই (শুধু vi) | minimal install | `dnf install -y vim-enhanced`

@summary
vim-এর mode, navigation, edit, search/replace, একাধিক file ও নিরাপদ save/quit শিখলাম – command line-এ দ্রুত config সম্পাদনার ভিত্তি।

@outcomes
- vim-এর তিন mode ব্যবহার করতে পারবেন
- Search ও replace করতে পারবেন
- নিরাপদে save/quit করতে পারবেন

@practice
- /etc/motd-তে ৩ লাইন লেখা যোগ করুন ও save করুন।
- একটা copy file-এ `:%s/.../.../g` দিয়ে একটা শব্দ বদলান।
- `:q!` দিয়ে বদল বাতিল করে বেরোন।

@seo
description: RHCSA Lab 13 বাংলায়: vim editor mode, navigation, edit, search/replace ও save/quit – RHEL 9 command line file editing।
keywords: vim bangla, vim rhcsa, vim search replace, vim save quit, rhel 9 editor, ex200
LAB,
];
