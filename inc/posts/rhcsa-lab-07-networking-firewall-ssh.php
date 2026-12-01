<?php
return [
    'title'   => 'RHCSA Lab 7: nmcli দিয়ে Static IP, Hostname, chrony Time Sync, firewalld ও SSH Key',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:07',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-07.svg',
    'diagram' => false,
    'summary' => 'nmcli দিয়ে static IPv4, gateway ও DNS; hostname; chrony দিয়ে NTP client; firewalld-এ service, port ও rich rule; এবং SSH key দিয়ে password ছাড়া login।',
    'lab'     => <<<'LAB'
@overview
Exam-এ প্রায়ই একটা machine network ছাড়া শুরু হয়, এবং console থেকে configure করতে হয়। Repository, NFS, container, পরের সব task network-এর উপর নির্ভর করে, তাই এটা সাধারণত প্রথমে করা হয়।

@scenario
নতুন server1-এর network এখন DHCP-তে, প্রতিবার IP বদলায়। Admin-কে fixed IP, সঠিক hostname, company-র time server থেকে সময়, web service-এর জন্য firewall খোলা, শুধু server2 থেকে SSH, এবং server2-তে password ছাড়া key login চালু করতে হবে।

@objectives
- `nmcli` দিয়ে static IP, gateway, DNS সেট করা
- Hostname ও /etc/hosts সেট করা
- chrony দিয়ে NTP client বানানো
- firewalld-এ service, port ও rich rule যোগ করা
- SSH key তৈরি ও copy করা

@requirements
- RHEL 9 server1 ও server2, console access
- NTP server (classroom.example.com বা যেকোনো NTP server)

@topology
server1 (172.25.250.10) ও server2 (172.25.250.11) একই subnet; gateway ও DNS 172.25.250.254।

@table
Setting | Value
IP / prefix | 172.25.250.10/24
Gateway | 172.25.250.254
DNS | 172.25.250.254
Hostname | server1.lab.example.com
NTP server | classroom.example.com
Firewall | http, 82/tcp, SSH শুধু 172.25.250.11 থেকে

@step nmcli দিয়ে static IP
#purpose
Server-এর IP স্থির না থাকলে অন্য machine তাকে খুঁজে পায় না। nmcli দিয়ে দেওয়া setting reboot-এর পরেও থাকে।
#config
[[term title="server1 - nmcli"]]
[root@server1 ~]# nmcli device status
DEVICE  TYPE      STATE                   CONNECTION
ens3    ethernet  connected               ens3
[root@server1 ~]# nmcli con mod ens3 ipv4.method manual ipv4.addresses 172.25.250.10/24 ipv4.gateway 172.25.250.254 ipv4.dns 172.25.250.254 connection.autoconnect yes
[root@server1 ~]# nmcli con up ens3
Connection successfully activated (D-Bus active path: /org/freedesktop/NetworkManager/ActiveConnection/3)
[root@server1 ~]# ip -4 addr show ens3 | grep inet
    inet 172.25.250.10/24 brd 172.25.250.255 scope global noprefixroute ens3
[[/term]]
#explain
- `nmcli con mod <connection>` → connection profile বদলায়; `con up` দিলে প্রয়োগ হয়।
- `ipv4.method manual` → static।
- SSH দিয়ে করলে IP বদলানোর সময় session কাটে; console থেকে করুন। সহজ বিকল্প: text menu `nmtui`।
#expected
ens3-এ 172.25.250.10/24।

@step Hostname ও name resolution
#purpose
সঠিক hostname exam-এ check হয়; /etc/hosts দিয়ে DNS ছাড়াই নাম চেনা যায়।
#config
[[term title="server1 - hostname"]]
[root@server1 ~]# hostnamectl set-hostname server1.lab.example.com
[root@server1 ~]# hostname
server1.lab.example.com
[root@server1 ~]# echo '172.25.250.11 server2.lab.example.com server2' >> /etc/hosts
[root@server1 ~]# ping -c 2 server2
64 bytes from server2.lab.example.com (172.25.250.11): icmp_seq=1 ttl=64 time=0.412 ms
[[/term]]
#explain
`hostnamectl` → স্থায়ী hostname (/etc/hostname)।
#expected
নাম দিয়ে server2 ping হয়।

@step chrony দিয়ে time sync
#purpose
সঠিক সময় log, certificate ও authentication-এর জন্য জরুরি। Exam task: "classroom.example.com-এর NTP client বানান"।
#config
[[term title="server1 - chrony"]]
[root@server1 ~]# sed -i 's/^pool .*/server classroom.example.com iburst/' /etc/chrony.conf
[root@server1 ~]# grep ^server /etc/chrony.conf
server classroom.example.com iburst
[root@server1 ~]# systemctl enable chronyd && systemctl restart chronyd
[root@server1 ~]# chronyc sources
MS Name/IP address         Stratum Poll Reach LastRx Last sample
^* classroom.example.com         8   6   377    23    +12us[  +15us] +/-  210us
[root@server1 ~]# timedatectl set-timezone Asia/Dhaka
[[/term]]
#explain
- `iburst` → শুরুতে দ্রুত sync।
- `^*` → এই source নির্বাচিত ও synchronised।
#expected
chronyc-তে `^*` চিহ্ন।

@step firewalld-এ service, port ও rich rule
#purpose
শুধু দরকারি service খোলা রাখা। প্রতিটা পরিবর্তনে `--permanent` না দিলে reboot-এ হারিয়ে যায়।
#config
[[term title="server1 - firewalld"]]
[root@server1 ~]# firewall-cmd --get-default-zone
public
[root@server1 ~]# firewall-cmd --permanent --add-service=http
success
[root@server1 ~]# firewall-cmd --permanent --add-port=82/tcp
success
[root@server1 ~]# firewall-cmd --permanent --add-rich-rule='rule family=ipv4 source address=172.25.250.11 service name=ssh accept'
success
[root@server1 ~]# firewall-cmd --reload
success
[[/term]]
#explain
- `--permanent` → স্থায়ী; `--reload` → এখনই প্রয়োগ।
- Rich rule → নির্দিষ্ট source-এর জন্য নির্দিষ্ট service।
- শুধু server2 থেকে SSH চাইলে public zone থেকে `ssh` service সরান: `--permanent --remove-service=ssh` (console থেকে করুন)।
#expected
`firewall-cmd --list-all`-এ নতুন rule।

@step SSH key দিয়ে login
#purpose
Password ছাড়া, নিরাপদ ও script-এ ব্যবহারযোগ্য login।
#config
[[term title="server1 - key login to server2"]]
[student@server1 ~]$ ssh-keygen -t ed25519 -N '' -f ~/.ssh/id_ed25519
Your identification has been saved in /home/student/.ssh/id_ed25519
[student@server1 ~]$ ssh-copy-id student@server2
Number of key(s) added: 1
[student@server1 ~]$ ssh student@server2 hostname
server2.lab.example.com
[[/term]]
#explain
- `-N ''` → passphrase ছাড়া (lab/script-এর জন্য)।
- root-এর password login বন্ধ করতে /etc/ssh/sshd_config.d/-এ `PermitRootLogin prohibit-password` লিখে `systemctl reload sshd`।
#expected
Password ছাড়া server2-এর hostname।

@verify
Reboot-এর পরে:
[[term title="server1 - after reboot"]]
[root@server1 ~]# ip -4 -br addr show ens3; hostname
ens3             UP             172.25.250.10/24
server1.lab.example.com
[root@server1 ~]# firewall-cmd --list-all | grep -E 'services|ports|rule'
  services: cockpit dhcpv6-client http ssh
  ports: 82/tcp
	rule family="ipv4" source address="172.25.250.11" service name="ssh" accept
[root@server1 ~]# chronyc sources | tail -1
^* classroom.example.com         8   6   377    41    +8us[ +10us] +/-  190us
[[/term]]
**Lab সফল যদি:** reboot-এর পরে IP, hostname, firewall, time sync সব ঠিক এবং key দিয়ে server2-তে login হয়।

@trouble
Problem | Possible Cause | Solution
Reboot-এ IP DHCP-তে ফেরে | `con up` বা autoconnect দেওয়া হয়নি | `ipv4.method manual`, `con up`
DNS কাজ করে না | ipv4.dns নেই | `nmcli con mod ens3 ipv4.dns ...`
Firewall rule reboot-এ নেই | `--permanent` বাদ | আবার `--permanent` দিয়ে যোগ
chronyc `^?` দেখায় | NTP server পৌঁছানো যায় না | Network/DNS ও firewall check
ssh-copy-id fail | Password login বন্ধ বা user নেই | server2-এ user ও sshd setting check

@summary
আমরা nmcli দিয়ে static IP, gateway ও DNS, hostnamectl দিয়ে hostname, chrony দিয়ে NTP client, firewalld-এ service, port ও rich rule এবং SSH key login configure করেছি।

@outcomes
- RHEL 9-এ nmcli দিয়ে network configure করতে পারবেন
- firewalld rule স্থায়ীভাবে দিতে পারবেন
- chrony দিয়ে time sync করতে পারবেন
- SSH key login সেট করতে পারবেন

@practice
- server2-কে nmcli দিয়ে 172.25.250.11/24 দিন, reboot করে check করুন।
- public zone-এ https স্থায়ীভাবে যোগ করুন এবং cockpit সরান।
- natasha-র জন্য server2 থেকে server1-এ key login বানান।

@seo
description: RHCSA networking বাংলায় step-by-step: nmcli static IP, hostnamectl, chrony NTP, firewalld service port rich rule ও SSH key। RHEL 9 lab।
keywords: nmcli static IP, firewalld, chrony, hostnamectl, SSH key, RHCSA networking বাংলা
LAB,
];
