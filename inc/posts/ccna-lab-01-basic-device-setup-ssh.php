<?php
return [
    'title'   => 'CCNA Lab 1: Basic router and switch setup with SSH',
    'cat'     => 'ccna',
    'date'    => '2026-09-01',
    'level'   => 'Beginner',
    'time'    => '30 min lab',
    'image'   => '/images/blog/ccna-lab-01-basic-device-setup-ssh.svg',
    'summary' => 'The first thing you do on every new Cisco device: hostname, secure passwords, a login banner, SSH version 2 and saving the configuration.',
    'body'    => <<<'HTML'
<p class="lead">Every Cisco router and switch starts the same way. Before you touch VLANs or routing, you give the device a name, lock it down and make it reachable over SSH. This lab is the routine I teach on day one, and it is the same routine used on real office networks.</p>

<h2>What you need</h2>
<ul>
  <li>One Cisco router (R1), one Cisco switch (SW1) and one PC. Cisco Packet Tracer or a real lab both work.</li>
  <li>A console cable for the first login.</li>
</ul>

<div class="table-wrap"><table>
  <tr><th>Device</th><th>Interface</th><th>IP address</th><th>Gateway</th></tr>
  <tr><td>R1</td><td>G0/0</td><td>192.168.10.1/24</td><td>–</td></tr>
  <tr><td>SW1</td><td>VLAN 1</td><td>192.168.10.2/24</td><td>192.168.10.1</td></tr>
  <tr><td>Admin PC</td><td>NIC</td><td>192.168.10.10/24</td><td>192.168.10.1</td></tr>
</table></div>

<h2>Step 1: Name the router and secure privileged mode</h2>
<p><code>enable secret</code> stores the password as a hash. <code>service password-encryption</code> hides the other plain-text passwords in the configuration, and <code>no ip domain-lookup</code> stops the router freezing when you mistype a command.</p>
[[term title="R1 - hostname, passwords and banner"]]
Router> enable
Router# configure terminal
Enter configuration commands, one per line.  End with CNTL/Z.
Router(config)# hostname R1
R1(config)# enable secret Cisco@123
R1(config)# service password-encryption
R1(config)# no ip domain-lookup
R1(config)# banner motd # Authorized access only. Activity is logged. #
[[/term]]

<h2>Step 2: Create a local admin and turn on SSH</h2>
<p>SSH needs three things: a hostname, a domain name and an RSA key. Use a key of at least 2048 bits and force version 2.</p>
[[term title="R1 - SSH version 2"]]
R1(config)# ip domain-name lab.local
R1(config)# username admin privilege 15 secret Admin@123
R1(config)# crypto key generate rsa modulus 2048
The name for the keys will be: R1.lab.local
% The key modulus size is 2048 bits
% Generating 2048 bit RSA keys, keys will be non-exportable...
[OK] (elapsed time was 2 seconds)
R1(config)# ip ssh version 2
R1(config)# ip ssh time-out 60
R1(config)# ip ssh authentication-retries 3
[[/term]]

<h2>Step 3: Protect the console and remote lines</h2>
<p>The console keeps a simple password for emergencies. The VTY lines (remote access) use the local username and accept SSH only, never Telnet.</p>
[[term title="R1 - console and VTY lines"]]
R1(config)# line console 0
R1(config-line)# password Con@123
R1(config-line)# login
R1(config-line)# logging synchronous
R1(config-line)# exec-timeout 10 0
R1(config-line)# exit
R1(config)# line vty 0 4
R1(config-line)# login local
R1(config-line)# transport input ssh
R1(config-line)# exec-timeout 10 0
R1(config-line)# exit
[[/term]]

<h2>Step 4: Address the LAN interface and save</h2>
[[term title="R1 - interface and save"]]
R1(config)# interface g0/0
R1(config-if)# description LAN to SW1
R1(config-if)# ip address 192.168.10.1 255.255.255.0
R1(config-if)# no shutdown
%LINK-5-CHANGED: Interface GigabitEthernet0/0, changed state to up
R1(config-if)# end
R1# copy running-config startup-config
Destination filename [startup-config]?
Building configuration...
[OK]
[[/term]]

<h2>Step 5: The same basics on the switch</h2>
<p>A layer 2 switch gets its management address on a VLAN interface and needs a default gateway so you can reach it from other networks.</p>
[[term title="SW1 - management IP and SSH"]]
Switch> enable
Switch# configure terminal
Switch(config)# hostname SW1
SW1(config)# enable secret Cisco@123
SW1(config)# ip domain-name lab.local
SW1(config)# username admin privilege 15 secret Admin@123
SW1(config)# crypto key generate rsa modulus 2048
SW1(config)# ip ssh version 2
SW1(config)# interface vlan 1
SW1(config-if)# ip address 192.168.10.2 255.255.255.0
SW1(config-if)# no shutdown
SW1(config-if)# exit
SW1(config)# ip default-gateway 192.168.10.1
SW1(config)# line vty 0 15
SW1(config-line)# login local
SW1(config-line)# transport input ssh
SW1(config-line)# end
SW1# write memory
[[/term]]

<h2>Verify</h2>
[[term title="R1 - verification"]]
R1# show ip interface brief
Interface              IP-Address      OK? Method Status                Protocol
GigabitEthernet0/0     192.168.10.1    YES manual up                    up
GigabitEthernet0/1     unassigned      YES unset  administratively down down
R1# show ip ssh
SSH Enabled - version 2.0
Authentication timeout: 60 secs; Authentication retries: 3
[[/term]]
<p>Now log in from the PC. On Windows 10 and 11 the SSH client is built in:</p>
[[term title="Admin PC - SSH test"]]
C:\> ssh admin@192.168.10.1
Password:
Authorized access only. Activity is logged.
R1#
[[/term]]

<div class="tip"><strong>Exam tip:</strong> if SSH fails, check the four usual causes in order: no domain name, no RSA key, <code>transport input</code> still set to Telnet, or <code>login local</code> missing on the VTY lines.</div>

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Using <code>enable password</code> instead of <code>enable secret</code>. The secret is hashed; the password is not.</li>
  <li>Forgetting <code>no shutdown</code>. Router interfaces are shut down by default.</li>
  <li>Not saving. A reload without <code>copy running-config startup-config</code> loses everything.</li>
</ul>
HTML,
];
