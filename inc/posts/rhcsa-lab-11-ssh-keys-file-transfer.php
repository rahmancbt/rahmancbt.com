<?php
return [
    'title'   => 'RHCSA Lab 11: SSH, Key-based Login ও Secure File Transfer – ssh, scp, rsync ও sshd Hardening',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:11',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-11.svg',
    'diagram' => false,
    'summary' => 'OpenSSH দিয়ে নিরাপদ remote access: ssh-keygen ও ssh-copy-id দিয়ে password-ছাড়া login, scp ও rsync দিয়ে file transfer, এবং sshd_config-এ PasswordAuthentication/PermitRootLogin hardening – EX200-এর "securely transfer files" ও "ssh key" objective।',
    'lab'     => <<<'LAB'
@overview
RHCSA exam-এ প্রায় প্রতিটা task remote machine-এ হয়; SSH key login ও file transfer না জানলে কাজ ধীর ও অনিরাপদ হয়।

@scenario
server1 থেকে server2-তে student user-এর জন্য password ছাড়া key login চালু করুন, কিছু file scp ও rsync দিয়ে পাঠান, এবং sshd hardening করুন।

@objectives
- SSH key তৈরি ও copy
- Password ছাড়া login যাচাই
- scp দিয়ে file transfer
- rsync দিয়ে directory sync
- sshd_config hardening

@requirements
- RHEL 9 server1 ও server2
- দুই machine-এ student user ও network (Lab 7)

@topology
server1 (172.25.250.10) → SSH/22 → server2 (172.25.250.11)।

@table
Item | Value
Key type | ed25519
Target user | student@server2
Transfer | scp (file), rsync (directory)
Hardening | PasswordAuthentication no, PermitRootLogin prohibit-password

@step SSH key তৈরি ও copy
#purpose
Key login password-এর চেয়ে নিরাপদ ও script-এ ব্যবহারযোগ্য।
#config
[[term title="server1 - key setup"]]
[student@server1 ~]$ ssh-keygen -t ed25519 -N '' -f ~/.ssh/id_ed25519
Your identification has been saved in /home/student/.ssh/id_ed25519
[student@server1 ~]$ ssh-copy-id student@server2
Number of key(s) added: 1
[student@server1 ~]$ ssh student@server2 hostname
server2.lab.example.com
[[/term]]
#explain
- `-N ''` → passphrase ছাড়া (lab)।
- `ssh-copy-id` public key-কে server2-এর `~/.ssh/authorized_keys`-এ বসায়।
#expected
Password ছাড়া server2-এর hostname আসে।

@step scp দিয়ে file transfer
#purpose
একক file দ্রুত ও নিরাপদে পাঠানো।
#config
[[term title="server1 - scp"]]
[student@server1 ~]$ scp /etc/hostname student@server2:/tmp/
hostname                            100%   24     0.1KB/s   00:00
[student@server1 ~]$ scp student@server2:/etc/redhat-release ./
redhat-release                      100%   52     0.2KB/s   00:00
[[/term]]
#explain
`scp source dest`; remote পাশ `user@host:/path`। Directory-র জন্য `-r`।
#expected
File দুই দিকেই copy হয়।

@step rsync দিয়ে directory sync
#purpose
বড় directory efficiently sync (শুধু পরিবর্তন পাঠায়)।
#config
[[term title="server1 - rsync"]]
[student@server1 ~]$ rsync -av /etc/ssh/ student@server2:/tmp/ssh-backup/
sending incremental file list
ssh_config
sshd_config
...
[student@server1 ~]$ rsync -av --delete ~/data/ student@server2:/backup/data/
[[/term]]
#explain
- `-a` → archive (permission, time রাখে); `-v` → verbose।
- `--delete` → source-এ নেই এমন file destination থেকেও মোছে (মিরর)।
#expected
Directory server2-তে sync।

@step sshd hardening
#purpose
Password login ও root login বন্ধ করে নিরাপত্তা বাড়ানো।
#config
[[term title="server2 - sshd config"]]
[root@server2 ~]# vi /etc/ssh/sshd_config.d/50-hardening.conf
PasswordAuthentication no
PermitRootLogin prohibit-password
[root@server2 ~]# sshd -t
[root@server2 ~]# systemctl reload sshd
[[/term]]
#explain
- RHEL 9-এ `/etc/ssh/sshd_config.d/*.conf` drop-in ফাইল পড়ে (মূল ফাইল না বদলে এখানে লিখুন)।
- `sshd -t` → config syntax যাচাই।
- `PermitRootLogin prohibit-password` → root শুধু key দিয়ে।
#expected
Reload-এর পরে password login বন্ধ, key কাজ করে।

@verify
[[term title="server1 - verify"]]
[student@server1 ~]$ ssh student@server2 'whoami; cat /tmp/hostname'
student
server1.lab.example.com
[student@server1 ~]$ ssh -o PasswordAuthentication=yes student@server2 true
# password চাইবে না; key দিয়ে ঢুকবে
[[/term]]
**Lab সফল যদি:** key দিয়ে login হয়, scp/rsync কাজ করে, password login বন্ধ।

@trouble
Problem | Possible Cause | Solution
Permission denied (publickey) | authorized_keys permission ভুল | `chmod 700 ~/.ssh; chmod 600 authorized_keys`
ssh-copy-id fail | password login আগেই বন্ধ | প্রথমে key copy, পরে hardening
rsync: command not found | server2-তে rsync নেই | `dnf install -y rsync`
Reload-এর পরে lock out | ভুল config + key নেই | console থেকে ঠিক করুন

@summary
ssh-keygen/ssh-copy-id দিয়ে key login, scp ও rsync দিয়ে file transfer এবং sshd_config drop-in দিয়ে hardening করলাম – নিরাপদ remote administration।

@outcomes
- SSH key login সেট করতে পারবেন
- scp/rsync দিয়ে নিরাপদে file পাঠাতে পারবেন
- sshd hardening করতে পারবেন

@practice
- natasha-র জন্য server1→server2 key login বানান।
- `rsync --delete` দিয়ে একটা mirror বানিয়ে পরীক্ষা করুন।
- root-এর password login বন্ধ করে key দিয়ে যাচাই করুন।

@seo
description: RHCSA Lab 11 বাংলায়: SSH key login (ssh-keygen, ssh-copy-id), scp, rsync file transfer ও sshd_config hardening – RHEL 9 EX200 secure access।
keywords: ssh key rhcsa bangla, ssh-copy-id, scp rsync, sshd_config hardening, rhel 9 ssh, ex200
LAB,
];
