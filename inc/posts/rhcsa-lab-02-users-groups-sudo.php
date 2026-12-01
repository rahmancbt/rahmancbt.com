<?php
return [
    'title'   => 'RHCSA Lab 2: Users, groups, password aging and sudo',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:02',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-02.svg',
    'summary' => 'Create users with exact UIDs and secondary groups, users without a login shell, password expiry rules for new and existing accounts, and sudo rules that are validated before they can lock you out.',
    'body'    => <<<'HTML'
<p class="lead">Every RHCSA exam has an account task, and the wording is precise: a specific UID, a secondary group, no interactive shell, a password expiry. Miss one detail and the task scores zero. This lab practises the exact patterns.</p>

<h2>Typical exam task</h2>
<div class="tip">Create a group <strong>sysadmins</strong> with GID 3000. Create users <strong>natasha</strong> (UID 2001) and <strong>harry</strong>, both with <em>sysadmins</em> as a secondary group. Create user <strong>sarah</strong> with no interactive shell who is not a member of sysadmins. All three have the password <em>flectrag</em>. Members of sysadmins can run any command with sudo.</div>

<h2>Step 1: Group and users</h2>
[[term title="server1 - create the accounts"]]
[root@server1 ~]# groupadd -g 3000 sysadmins
[root@server1 ~]# useradd -u 2001 -G sysadmins natasha
[root@server1 ~]# useradd -G sysadmins harry
[root@server1 ~]# useradd -s /sbin/nologin sarah
[root@server1 ~]# for u in natasha harry sarah; do echo "flectrag" | passwd --stdin $u; done
Changing password for user natasha.
passwd: all authentication tokens updated successfully.
Changing password for user harry.
passwd: all authentication tokens updated successfully.
Changing password for user sarah.
passwd: all authentication tokens updated successfully.
[[/term]]
<p><code>-G</code> (capital) sets <strong>secondary</strong> groups. <code>-g</code> (small) would change the primary group, which is a common mistake. To add a group to an existing user without removing their other groups, always use <code>usermod -aG</code>.</p>

<h2>Step 2: Verify</h2>
[[term title="server1 - check"]]
[root@server1 ~]# id natasha
uid=2001(natasha) gid=2001(natasha) groups=2001(natasha),3000(sysadmins)
[root@server1 ~]# id sarah
uid=2003(sarah) gid=2003(sarah) groups=2003(sarah)
[root@server1 ~]# getent passwd sarah
sarah:x:2003:2003::/home/sarah:/sbin/nologin
[root@server1 ~]# su - sarah
This account is currently not available.
[[/term]]

<h2>Step 3: Password aging</h2>
<p>Two different tasks: rules for <strong>new</strong> users go into <code>/etc/login.defs</code>; rules for an <strong>existing</strong> user are set with <code>chage</code>.</p>
[[term title="server1 - password expiry"]]
[root@server1 ~]# sed -i 's/^PASS_MAX_DAYS.*/PASS_MAX_DAYS   90/' /etc/login.defs
[root@server1 ~]# grep ^PASS_MAX_DAYS /etc/login.defs
PASS_MAX_DAYS   90
[root@server1 ~]# chage -M 90 -W 7 natasha
[root@server1 ~]# chage -d 0 harry
[root@server1 ~]# chage -E 2026-12-31 sarah
[root@server1 ~]# chage -l natasha
Last password change                                    : Dec 01, 2026
Password expires                                        : Mar 01, 2027
Password inactive                                       : never
Account expires                                         : never
Minimum number of days between password change          : 0
Maximum number of days between password change          : 90
Number of days of warning before password expires       : 7
[[/term]]
<p><code>chage -d 0</code> forces a password change at the next login. <code>-E</code> sets the date the account stops working.</p>

<h2>Step 4: sudo for a group</h2>
<p>Never edit <code>/etc/sudoers</code> directly. Put the rule in its own file and check the syntax; a broken sudoers file can stop everyone using sudo.</p>
[[term title="server1 - sudo rule"]]
[root@server1 ~]# echo '%sysadmins ALL=(ALL) ALL' > /etc/sudoers.d/sysadmins
[root@server1 ~]# chmod 440 /etc/sudoers.d/sysadmins
[root@server1 ~]# visudo -cf /etc/sudoers.d/sysadmins
/etc/sudoers.d/sysadmins: parsed OK
[root@server1 ~]# su - natasha
[natasha@server1 ~]$ sudo -l
User natasha may run the following commands on server1:
    (ALL) ALL
[natasha@server1 ~]$ exit
[[/term]]
<p>Variations the exam may ask for:</p>
<ul>
  <li>No password: <code>%sysadmins ALL=(ALL) NOPASSWD: ALL</code></li>
  <li>Only one command: <code>harry ALL=(root) /usr/bin/systemctl restart httpd</code></li>
  <li>RHEL also has the <code>wheel</code> group already enabled: <code>usermod -aG wheel harry</code> gives full sudo.</li>
</ul>

<h2>Step 5: Change and remove accounts</h2>
[[term title="server1 - modify and delete"]]
[root@server1 ~]# usermod -aG wheel harry
[root@server1 ~]# usermod -L sarah
[root@server1 ~]# passwd -S sarah
sarah LK 2026-12-01 0 99999 7 -1 (Password locked.)
[root@server1 ~]# usermod -U sarah
[root@server1 ~]# userdel -r olduser
[[/term]]

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Create user <em>alex</em> with UID 3456 whose password must be changed every 30 days.</li>
  <li>Make all new users' passwords expire after 20 days.</li>
  <li>Allow group <em>helpdesk</em> to restart only the sshd service with sudo, without a password.</li>
</ul>
HTML,
];
