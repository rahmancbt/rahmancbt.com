<?php
return [
    'title'   => 'Cyber Security Lab 2: ৩০ মিনিটে Linux Server Hardening (SSH Key, UFW, Fail2ban)',
    'cat'     => 'security',
    'date'    => '2026-10-14',
    'level'   => 'Intermediate',
    'time'    => '30 min lab',
    'image'   => '/images/blog/cyber-linux-server-hardening.svg',
    'summary' => 'নতুন Ubuntu server-এ password-এর বদলে SSH key, UFW firewall দিয়ে অপ্রয়োজনীয় port বন্ধ, fail2ban দিয়ে brute-force ban এবং automatic security update চালু করা।',
    'lab'     => <<<'LAB'
@overview
Internet-এ নতুন server চালু হলে কয়েক মিনিটের মধ্যেই password guess করার চেষ্টা শুরু হয়। পাঁচটা সহজ step বেশিরভাগ automated attack বন্ধ করে দেয়। এই lab-এ একটা Ubuntu server-কে ধাপে ধাপে **harden** করব।

> warn: SSH ও firewall বদলানোর সময় বর্তমান SSH session খোলা রাখুন এবং দ্বিতীয় window থেকে test করুন। ভুল হলে প্রথম session দিয়ে ঠিক করতে পারবেন।

@scenario
একটা company নতুন Ubuntu 24.04 web server (**web01**, public IP 203.0.113.50) চালু করেছে। এক দিনের মধ্যে log-এ শত শত ব্যর্থ login দেখা গেছে। Owner চান server নিরাপদ হোক, কিন্তু website ও admin access চালু থাকুক।

@objectives
- SSH key-based login চালু করা
- Root login ও password login বন্ধ করা
- UFW firewall দিয়ে শুধু প্রয়োজনীয় port খোলা
- Fail2ban দিয়ে brute-force IP ban করা
- Automatic security update চালু করা

@requirements
- Ubuntu 22.04/24.04 server (VM বা cloud)
- Admin laptop (Linux/macOS/Windows 10+ OpenSSH)
- sudo অধিকারসহ user `admin`

@topology
Admin laptop internet দিয়ে server-এ SSH করে। Attacker-রাও internet থেকে চেষ্টা করে। Server-এর সামনে UFW host firewall।

@table
Item | Value | Purpose
Server | web01, 203.0.113.50 | Ubuntu 24.04 web server
Admin user | admin | sudo সহ
Allowed ports | 22 (SSH), 80, 443 (web) | বাকি সব বন্ধ
Protection | SSH key, UFW, fail2ban, unattended-upgrades | Hardening

@step SSH key তৈরি করে server-এ copy করা
#purpose
SSH key password-এর চেয়ে অনেক শক্তিশালী; guess করা সম্ভব নয়। Private key থাকে আপনার laptop-এ, public key server-এ।
#config
[[term title="Your laptop - create and copy the key"]]
user@laptop:~$ ssh-keygen -t ed25519 -C "admin@office"
Your identification has been saved in /home/user/.ssh/id_ed25519
user@laptop:~$ ssh-copy-id admin@203.0.113.50
Number of key(s) added: 1
user@laptop:~$ ssh admin@203.0.113.50
admin@web01:~$
[[/term]]
#explain
- `ssh-keygen -t ed25519` → আধুনিক, ছোট ও নিরাপদ key। Passphrase দিলে key চুরি হলেও ব্যবহার করা কঠিন।
- `ssh-copy-id` → public key server-এর `~/.ssh/authorized_keys`-এ যোগ করে।
#expected
এখন password ছাড়াই login হবে।

@step SSH server lock down করা
#purpose
Root login আর password login বন্ধ করলে brute-force attack অর্থহীন হয়ে যায়।
#config
`/etc/ssh/sshd_config.d/10-hardening.conf` file-এ লিখুন:
<pre class="code"><code>PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
MaxAuthTries 3
LoginGraceTime 30
AllowUsers admin</code></pre>
[[term title="web01 - apply SSH settings"]]
admin@web01:~$ sudo nano /etc/ssh/sshd_config.d/10-hardening.conf
admin@web01:~$ sudo sshd -t
admin@web01:~$ sudo systemctl reload ssh
admin@web01:~$ sudo sshd -T | grep -E 'passwordauthentication|permitrootlogin'
permitrootlogin no
passwordauthentication no
[[/term]]
#explain
- আলাদা file-এ setting রাখলে system update-এ overwrite হয় না।
- `AllowUsers admin` → শুধু admin login করতে পারবে।
- `sshd -t` → configuration test; error থাকলে reload করবেন না।
#expected
`sshd -T` output-এ দুটোই "no"।

@step UFW firewall চালু করা
#purpose
Default-এ সব incoming বন্ধ রেখে শুধু server-এর কাজের port খোলা। SSH আগে allow করতে হবে, নাহলে নিজেই lock out হবেন।
#config
[[term title="web01 - UFW"]]
admin@web01:~$ sudo ufw default deny incoming
admin@web01:~$ sudo ufw default allow outgoing
admin@web01:~$ sudo ufw allow OpenSSH
admin@web01:~$ sudo ufw allow 'Nginx Full'
admin@web01:~$ sudo ufw enable
Firewall is active and enabled on system startup
admin@web01:~$ sudo ufw status numbered
     To                         Action      From
[ 1] OpenSSH                    ALLOW IN    Anywhere
[ 2] Nginx Full                 ALLOW IN    Anywhere
[[/term]]
#explain
- `Nginx Full` → port 80 ও 443।
- Office-এর fixed IP থাকলে আরো ভালো: `sudo ufw allow from 198.51.100.25 to any port 22` দিয়ে শুধু office থেকে SSH।
#expected
Status "active"; শুধু দুটো rule।

@step Fail2ban দিয়ে brute-force ban করা
#purpose
বারবার ভুল login করা IP-কে fail2ban নিজে থেকে block করে।
#config
[[term title="web01 - fail2ban"]]
admin@web01:~$ sudo apt install -y fail2ban
admin@web01:~$ sudo systemctl enable --now fail2ban
admin@web01:~$ sudo fail2ban-client status sshd
Status for the jail: sshd
|- Filter
|  |- Currently failed: 2
|  `- Total failed:     47
`- Actions
   |- Currently banned: 3
   `- Banned IP list:   45.148.10.7 185.220.101.4 92.118.39.12
[[/term]]
#explain
Ubuntu-তে install করলেই `sshd` jail চালু থাকে। Default: ১০ মিনিটে ৫ বার ভুল হলে ১০ মিনিট ban। `/etc/fail2ban/jail.local`-এ সময় বাড়ানো যায়।
#expected
কিছু সময় পরে banned IP-র তালিকা দেখাবে।

@step Automatic security update চালু করা
#purpose
বেশিরভাগ hack হয় পুরনো, patch না করা software-এর কারণে।
#config
[[term title="web01 - unattended upgrades"]]
admin@web01:~$ sudo apt install -y unattended-upgrades
admin@web01:~$ sudo dpkg-reconfigure -plow unattended-upgrades
admin@web01:~$ cat /etc/apt/apt.conf.d/20auto-upgrades
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
[[/term]]
#explain
দুটো মান "1" মানে প্রতিদিন package list update ও security patch install।
#expected
File-এ দুটো লাইন "1"।

@verify
[[term title="web01 - what is listening"]]
admin@web01:~$ sudo ss -tulpn | grep LISTEN
tcp   LISTEN 0  511   0.0.0.0:80     0.0.0.0:*  users:(("nginx",pid=812,fd=6))
tcp   LISTEN 0  4096  0.0.0.0:22     0.0.0.0:*  users:(("sshd",pid=644,fd=3))
tcp   LISTEN 0  511   0.0.0.0:443    0.0.0.0:*  users:(("nginx",pid=812,fd=7))
[[/term]]
Test checklist:
- নতুন window থেকে `ssh admin@203.0.113.50` → key দিয়ে login হবে।
- `ssh root@203.0.113.50` → "Permission denied"।
- Key ছাড়া অন্য computer থেকে login → "Permission denied (publickey)"।
- বাইরে থেকে `nmap 203.0.113.50` → শুধু 22, 80, 443 open।

**Lab সফল যদি:** সব test প্রত্যাশামতো এবং fail2ban-এ ban দেখা যায়।

@trouble
Problem | Possible Cause | Solution
SSH থেকে lock out | Key copy হয়নি বা firewall-এ SSH নেই | Cloud console দিয়ে ঢুকে `ufw allow OpenSSH`
"sshd -t" error | Config-এ টাইপো | File ঠিক করে আবার test
Website খোলে না | UFW-এ 80/443 নেই | `ufw allow 'Nginx Full'`
নিজের IP ban হয়েছে | ভুল key দিয়ে বারবার চেষ্টা | `fail2ban-client set sshd unbanip <IP>`

@summary
আমরা SSH key login চালু করে root ও password login বন্ধ করেছি, UFW দিয়ে শুধু 22, 80, 443 খোলা রেখেছি, fail2ban দিয়ে brute-force attacker ban করেছি এবং automatic security update চালু করেছি। এই পাঁচটা কাজ প্রতিটা Linux server-এর ন্যূনতম security baseline।

@outcomes
- SSH key তৈরি ও key-based login configure করতে পারবেন
- sshd hardening setting প্রয়োগ করতে পারবেন
- UFW firewall rule লিখতে পারবেন
- Fail2ban ও unattended-upgrades দিয়ে server রক্ষা করতে পারবেন

@practice
- SSH port 22 থেকে 2222-এ বদলান (UFW ও SELinux/AppArmor মাথায় রেখে)।
- Fail2ban-এ ban time ২৪ ঘণ্টা করুন।
- Lynis (`sudo apt install lynis && sudo lynis audit system`) চালিয়ে hardening score দেখুন।

@seo
description: Ubuntu Linux server hardening বাংলায় step-by-step: SSH key login, root login বন্ধ, UFW firewall, fail2ban ও automatic update। Cyber security lab।
keywords: Linux server hardening, SSH key, UFW firewall, fail2ban, Ubuntu security, Linux security বাংলা
LAB,
];
