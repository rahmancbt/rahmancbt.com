<?php
return [
    'title'   => 'Cyber Security Lab 2: Harden a Linux server in 30 minutes',
    'cat'     => 'security',
    'date'    => '2026-10-14',
    'level'   => 'Intermediate',
    'time'    => '30 min lab',
    'image'   => '/images/blog/cyber-linux-server-hardening.svg',
    'summary' => 'Replace passwords with SSH keys, close every port you do not need with UFW, ban password guessers with fail2ban and switch on automatic security updates.',
    'body'    => <<<'HTML'
<p class="lead">A new server on the internet receives login attempts within minutes of going online. These five steps stop the vast majority of automated attacks. I apply them to every Ubuntu server, whether it runs in the office or on AWS.</p>

<div class="warn"><strong>Keep a session open:</strong> while you change SSH and firewall settings, keep your current SSH session open and test from a second window. If something is wrong, you can still fix it.</div>

<h2>Step 1: Log in with an SSH key</h2>
<p>Keys are far stronger than passwords and cannot be guessed. Create the key on your own laptop and copy the public half to the server.</p>
[[term title="Your laptop - create and copy the key"]]
user@laptop:~$ ssh-keygen -t ed25519 -C "admin@office"
Generating public/private ed25519 key pair.
Enter file in which to save the key (/home/user/.ssh/id_ed25519):
Enter passphrase (empty for no passphrase):
Your identification has been saved in /home/user/.ssh/id_ed25519
user@laptop:~$ ssh-copy-id admin@203.0.113.50
Number of key(s) added: 1
user@laptop:~$ ssh admin@203.0.113.50
admin@web01:~$
[[/term]]

<h2>Step 2: Lock down the SSH server</h2>
<p>Put your settings in their own file under <code>/etc/ssh/sshd_config.d/</code> so system updates never overwrite them:</p>
<pre class="code"><code># /etc/ssh/sshd_config.d/10-hardening.conf
PermitRootLogin no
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
<p><code>sshd -t</code> tests the configuration first. If it prints an error, do not reload.</p>

<h2>Step 3: Firewall with UFW</h2>
<p>Deny everything coming in, then open only what the server is for. Allow SSH <em>before</em> enabling the firewall.</p>
[[term title="web01 - UFW"]]
admin@web01:~$ sudo ufw default deny incoming
Default incoming policy changed to 'deny'
admin@web01:~$ sudo ufw default allow outgoing
Default outgoing policy changed to 'allow'
admin@web01:~$ sudo ufw allow OpenSSH
Rules updated
admin@web01:~$ sudo ufw allow 'Nginx Full'
Rules updated
admin@web01:~$ sudo ufw enable
Command may disrupt existing ssh connections. Proceed with operation (y|n)? y
Firewall is active and enabled on system startup
admin@web01:~$ sudo ufw status numbered
Status: active
     To                         Action      From
     --                         ------      ----
[ 1] OpenSSH                    ALLOW IN    Anywhere
[ 2] Nginx Full                 ALLOW IN    Anywhere
[[/term]]
<p>Even better: if your office has a fixed IP, allow SSH only from it with <code>sudo ufw allow from 198.51.100.25 to any port 22</code> and delete the general OpenSSH rule.</p>

<h2>Step 4: Ban password guessers with fail2ban</h2>
<p>fail2ban watches the logs and blocks IP addresses that fail to log in repeatedly. On Ubuntu the SSH jail is enabled as soon as the package is installed.</p>
[[term title="web01 - fail2ban"]]
admin@web01:~$ sudo apt install -y fail2ban
admin@web01:~$ sudo systemctl enable --now fail2ban
admin@web01:~$ sudo fail2ban-client status sshd
Status for the jail: sshd
|- Filter
|  |- Currently failed: 2
|  |- Total failed:     47
|  `- File list:        /var/log/auth.log
`- Actions
   |- Currently banned: 3
   |- Total banned:     11
   `- Banned IP list:   45.148.10.7 185.220.101.4 92.118.39.12
[[/term]]

<h2>Step 5: Automatic security updates</h2>
[[term title="web01 - unattended upgrades"]]
admin@web01:~$ sudo apt install -y unattended-upgrades
admin@web01:~$ sudo dpkg-reconfigure -plow unattended-upgrades
admin@web01:~$ cat /etc/apt/apt.conf.d/20auto-upgrades
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
[[/term]]

<h2>Final check</h2>
[[term title="web01 - what is listening"]]
admin@web01:~$ sudo ss -tulpn | grep LISTEN
tcp   LISTEN 0  511   0.0.0.0:80     0.0.0.0:*  users:(("nginx",pid=812,fd=6))
tcp   LISTEN 0  4096  0.0.0.0:22     0.0.0.0:*  users:(("sshd",pid=644,fd=3))
tcp   LISTEN 0  511   0.0.0.0:443    0.0.0.0:*  users:(("nginx",pid=812,fd=7))
[[/term]]
<ul class="checklist">
  <li>Root login disabled, passwords disabled, keys only.</li>
  <li>Only ports 22, 80 and 443 open.</li>
  <li>Brute-force attempts banned automatically.</li>
  <li>Security patches installed every day.</li>
</ul>
HTML,
];
