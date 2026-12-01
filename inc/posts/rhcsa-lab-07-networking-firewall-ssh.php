<?php
return [
    'title'   => 'RHCSA Lab 7: Networking with nmcli, hostname, time sync, firewalld and SSH keys',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:07',
    'level'   => 'Beginner to intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-07.svg',
    'summary' => 'Set a static IPv4 address, gateway and DNS with nmcli, set the hostname, sync time with chrony, open services and ports in firewalld, and log in with SSH keys.',
    'body'    => <<<'HTML'
<p class="lead">On the exam one machine often starts with no network at all, and you configure it from the console. Every later task (repositories, NFS, containers) depends on getting this right, so it usually comes first.</p>

<div class="table-wrap"><table>
  <tr><th>Setting</th><th>Value</th></tr>
  <tr><td>IP / prefix</td><td>172.25.250.10/24</td></tr>
  <tr><td>Gateway</td><td>172.25.250.254</td></tr>
  <tr><td>DNS</td><td>172.25.250.254</td></tr>
  <tr><td>Hostname</td><td>server1.lab.example.com</td></tr>
</table></div>

<h2>Step 1: Static IP with nmcli</h2>
[[term title="server1 - nmcli"]]
[root@server1 ~]# nmcli device status
DEVICE  TYPE      STATE                   CONNECTION
ens3    ethernet  connected               ens3
lo      loopback  connected (externally)  lo
[root@server1 ~]# nmcli con mod ens3 ipv4.method manual ipv4.addresses 172.25.250.10/24 ipv4.gateway 172.25.250.254 ipv4.dns 172.25.250.254 connection.autoconnect yes
[root@server1 ~]# nmcli con up ens3
Connection successfully activated (D-Bus active path: /org/freedesktop/NetworkManager/ActiveConnection/3)
[root@server1 ~]# ip -4 addr show ens3 | grep inet
    inet 172.25.250.10/24 brd 172.25.250.255 scope global noprefixroute ens3
[root@server1 ~]# ip route | head -1
default via 172.25.250.254 dev ens3 proto static metric 100
[[/term]]
<p>If you are connected over SSH, the session may drop when the address changes; do this from the console. On the exam console, the text tool <code>nmtui</code> is an easy alternative. The settings are saved in <code>/etc/NetworkManager/system-connections/ens3.nmconnection</code>.</p>

<h2>Step 2: Hostname and name resolution</h2>
[[term title="server1 - hostname"]]
[root@server1 ~]# hostnamectl set-hostname server1.lab.example.com
[root@server1 ~]# hostname
server1.lab.example.com
[root@server1 ~]# echo '172.25.250.11 server2.lab.example.com server2' >> /etc/hosts
[root@server1 ~]# ping -c 2 server2
PING server2.lab.example.com (172.25.250.11) 56(84) bytes of data.
64 bytes from server2.lab.example.com (172.25.250.11): icmp_seq=1 ttl=64 time=0.412 ms
64 bytes from server2.lab.example.com (172.25.250.11): icmp_seq=2 ttl=64 time=0.388 ms
[[/term]]

<h2>Step 3: Time with chrony</h2>
<div class="tip"><strong>Task:</strong> Configure server1 as an NTP client of classroom.example.com.</div>
[[term title="server1 - chrony"]]
[root@server1 ~]# sed -i 's/^pool .*/server classroom.example.com iburst/' /etc/chrony.conf
[root@server1 ~]# grep ^server /etc/chrony.conf
server classroom.example.com iburst
[root@server1 ~]# systemctl enable --now chronyd && systemctl restart chronyd
[root@server1 ~]# chronyc sources
MS Name/IP address         Stratum Poll Reach LastRx Last sample
===============================================================================
^* classroom.example.com         8   6   377    23    +12us[  +15us] +/-  210us
[root@server1 ~]# timedatectl set-timezone Asia/Dhaka
[[/term]]
<p><code>^*</code> means this is the selected, synchronised source.</p>

<h2>Step 4: firewalld</h2>
<p>Every change needs <code>--permanent</code> to survive a reboot, then <code>--reload</code> to apply it now.</p>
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
[root@server1 ~]# firewall-cmd --list-all
public (active)
  target: default
  interfaces: ens3
  services: cockpit dhcpv6-client http ssh
  ports: 82/tcp
  rich rules:
	rule family="ipv4" source address="172.25.250.11" service name="ssh" accept
[[/term]]

<h2>Step 5: SSH keys</h2>
[[term title="server1 - key login to server2"]]
[student@server1 ~]$ ssh-keygen -t ed25519 -N '' -f ~/.ssh/id_ed25519
Your identification has been saved in /home/student/.ssh/id_ed25519
[student@server1 ~]$ ssh-copy-id student@server2
Number of key(s) added: 1
[student@server1 ~]$ ssh student@server2 hostname
server2.lab.example.com
[[/term]]
<p>To stop root logging in with a password, set <code>PermitRootLogin prohibit-password</code> in a file under <code>/etc/ssh/sshd_config.d/</code> and run <code>systemctl reload sshd</code>.</p>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Give server2 the address 172.25.250.11/24 with nmcli, then reboot and check it.</li>
  <li>Allow HTTPS permanently and remove the cockpit service from the public zone.</li>
  <li>Set up key-based SSH from server2 to server1 for user natasha.</li>
</ul>
HTML,
];
