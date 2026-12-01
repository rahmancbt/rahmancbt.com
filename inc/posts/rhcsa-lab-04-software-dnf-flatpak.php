<?php
return [
    'title'   => 'RHCSA Lab 4: dnf Repository Configuration, Package Management ও Flatpak (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:04',
    'level'   => 'Beginner',
    'time'    => '30 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-04.svg',
    'diagram' => false,
    'summary' => 'Exam-এর মতো internet ছাড়া BaseOS ও AppStream repository হাতে configure করা, package খোঁজা, install ও remove, dnf history দিয়ে undo, এবং Flatpak দিয়ে application install।',
    'lab'     => <<<'LAB'
@overview
Exam machine-এ Red Hat subscription বা internet থাকে না। প্রথম দিকের task সাধারণত "এই repository-গুলো ব্যবহার করতে system configure করুন"। এটা ভুল হলে পরের সব install task fail করে, তাই এটা সবার আগে এবং সাবধানে করতে হয়।

@scenario
একটা isolated network-এর RHEL 9 server-এ internet নেই। Company-র ভেতরের একটা web server (content.example.com) RHEL-এর BaseOS ও AppStream repository রাখে। Admin-কে server-টা এই repository থেকে software install করার মতো করতে হবে, Apache ও SELinux tools install করতে হবে, আর একটা desktop app Flatpak দিয়ে দিতে হবে।

@objectives
- Repository file হাতে লেখা ও `dnf config-manager` ব্যবহার
- GPG check বোঝা
- Package search, provides, install, group install
- rpm query দিয়ে file ও package-এর সম্পর্ক বোঝা
- dnf history দিয়ে undo
- Flatpak remote যোগ ও app install

@requirements
- RHEL 9 server1
- Repository URL (exam-এ দেওয়া হয়; practice-এ RHEL ISO mount করে local repo বানাতে পারেন)
- Flatpak remote URL

@topology
server1 → HTTP → content.example.com (BaseOS, AppStream)। Flatpak remote (exam-এ local URL, practice-এ flathub)।

@table
Repository | URL | Content
BaseOS | http://content.example.com/rhel9/BaseOS | Core OS package
AppStream | http://content.example.com/rhel9/AppStream | Application, language, tool
Flatpak | flathub (বা exam-এর দেওয়া URL) | Desktop app

@step Repository file হাতে লেখা
#purpose
হাতে লেখা দ্রুত এবং প্রতিটা setting আপনার নিয়ন্ত্রণে।
#config
`/etc/yum.repos.d/rhcsa.repo`:
<pre class="code"><code>[BaseOS]
name=BaseOS
baseurl=http://content.example.com/rhel9/BaseOS
enabled=1
gpgcheck=0

[AppStream]
name=AppStream
baseurl=http://content.example.com/rhel9/AppStream
enabled=1
gpgcheck=0</code></pre>
#explain
- `[BaseOS]` → repository ID (space ছাড়া)।
- `baseurl` → repository-র ঠিকানা।
- `gpgcheck=0` → signature check বন্ধ। Task-এ GPG key URL দিলে `gpgcheck=1` ও `gpgkey=http://...` দিন।
#expected
File save হলে `dnf repolist`-এ দুটো repo।

@step dnf config-manager দিয়ে বিকল্প পদ্ধতি
#purpose
আরো দ্রুত পদ্ধতি; কিন্তু GPG বিষয়টা মনে রাখতে হয়।
#config
[[term title="server1 - repositories"]]
[root@server1 ~]# dnf config-manager --add-repo http://content.example.com/rhel9/BaseOS
Adding repo from: http://content.example.com/rhel9/BaseOS
[root@server1 ~]# dnf config-manager --add-repo http://content.example.com/rhel9/AppStream
[root@server1 ~]# dnf repolist
repo id                                                    repo name
content.example.com_rhel9_AppStream                        created by dnf config-manager from ...
content.example.com_rhel9_BaseOS                           created by dnf config-manager from ...
[[/term]]
#explain
এই পদ্ধতিতে তৈরি file-এ `gpgcheck` লাইন থাকে না, আর RHEL default-এ signature check করে।
> warn: Install-এ GPG error এলে /etc/yum.repos.d/-এর তৈরি file-গুলোতে `gpgcheck=0` যোগ করুন, অথবা `rpm --import <key-url>` দিয়ে key import করুন।
#expected
দুটো repo তালিকায়।

@step Package খোঁজা ও install করা
#purpose
কোন package কোন command দেয় তা জানা এবং দরকারি software install করা।
#config
[[term title="server1 - dnf basics"]]
[root@server1 ~]# dnf search tmux
tmux.x86_64 : A terminal multiplexer
[root@server1 ~]# dnf provides */semanage
policycoreutils-python-utils-3.6-2.1.el9.noarch : SELinux policy core python utilities
Filename    : /usr/sbin/semanage
[root@server1 ~]# dnf install -y httpd policycoreutils-python-utils
Complete!
[root@server1 ~]# dnf group list --hidden | grep -i "development"
   Development Tools
[root@server1 ~]# dnf group install -y "Development Tools"
[root@server1 ~]# rpm -qf /usr/sbin/httpd
httpd-2.4.62-1.el9.x86_64
[root@server1 ~]# rpm -qc httpd | head -3
/etc/httpd/conf.d/autoindex.conf
/etc/httpd/conf.d/userdir.conf
/etc/httpd/conf.d/welcome.conf
[[/term]]
#explain
- `dnf provides */semanage` → "এই command কোন package-এ?" (SELinux lab-এ লাগবে)।
- `group install` → একসাথে অনেক package।
- `rpm -qf` → file কোন package-এর; `rpm -qc` → package-এর config file।
#expected
httpd ও semanage install।

@step dnf history দিয়ে undo
#purpose
ভুল install বা update ফেরত নেওয়া।
#config
[[term title="server1 - dnf history"]]
[root@server1 ~]# dnf history
ID     | Command line                         | Date and time    | Action(s)      | Altered
     4 | group install -y Development Tools   | 2026-12-01 11:02 | Install        |   58
     3 | install -y httpd policycoreutils-... | 2026-12-01 10:58 | Install        |   12
[root@server1 ~]# dnf history undo 4 -y
Complete!
[[/term]]
#explain
`undo 4` → transaction 4-এ যা install হয়েছিল সব সরিয়ে দেয়।
#expected
Development Tools package সরে যাবে।

@step Flatpak দিয়ে application install
#purpose
RHEL 9 objective-এ Flatpak আছে। Flatpak app sandbox-এ চলে এবং **remote** থেকে আসে।
#config
[[term title="server1 - flatpak"]]
[root@server1 ~]# dnf install -y flatpak
[root@server1 ~]# flatpak remote-add --if-not-exists flathub https://dl.flathub.org/repo/flathub.flatpakrepo
[root@server1 ~]# flatpak remotes
Name    Options
flathub system
[root@server1 ~]# flatpak install -y flathub org.gnome.Calculator
Installation complete.
[root@server1 ~]# flatpak list --app
Name        Application ID          Version Branch Installation
Calculator  org.gnome.Calculator    47.1    stable system
[[/term]]
#explain
- `remote-add` → app-এর উৎস যোগ (exam-এ task-এ দেওয়া local URL)।
- Default system-wide; শুধু একজন user-এর জন্য `--user`।
#expected
`flatpak list`-এ Calculator।

@verify
[[term title="server1 - final check"]]
[root@server1 ~]# dnf repolist -q
[root@server1 ~]# rpm -q httpd policycoreutils-python-utils
httpd-2.4.62-1.el9.x86_64
policycoreutils-python-utils-3.6-2.1.el9.noarch
[root@server1 ~]# dnf install -y tree && tree --version
[[/term]]
**Lab সফল যদি:** repolist-এ দুটো repo, নতুন package GPG error ছাড়া install হয়, এবং flatpak app তালিকায়।

@trouble
Problem | Possible Cause | Solution
"Cannot download repomd.xml" | baseurl ভুল বা network নেই | Browser/curl দিয়ে URL check; network (Lab 7)
GPG check FAILED | gpgcheck চালু, key নেই | `gpgcheck=0` বা `rpm --import`
"No match for argument" | Package নাম ভুল বা AppStream নেই | `dnf search`; দুটো repo-ই আছে কিনা
Flatpak remote add fail | URL ভুল বা internet নেই | Exam-এর দেওয়া URL হুবহু লিখুন

@summary
আমরা হাতে ও config-manager দিয়ে BaseOS ও AppStream repository configure করেছি, GPG check বুঝেছি, package search/provides/install/group install এবং rpm query করেছি, dnf history দিয়ে undo করেছি এবং Flatpak remote যোগ করে app install করেছি।

@outcomes
- RHEL repository configure করতে পারবেন
- dnf ও rpm দিয়ে package manage করতে পারবেন
- Flatpak app install করতে পারবেন

@practice
- সব repo file মুছে আবার শূন্য থেকে configure করুন।
- `dig` command কোন package-এর খুঁজে install করুন।
- একজন user-এর জন্য (`--user`) Flatpak app install করুন।

@seo
description: RHCSA dnf repository ও package management বাংলায় step-by-step: yum.repos.d, dnf config-manager, gpgcheck, dnf provides, history undo ও Flatpak। RHEL 9 lab।
keywords: RHCSA dnf repository, yum repo configuration, dnf provides, Flatpak RHEL 9, rpm query, RHCSA বাংলা
LAB,
];
