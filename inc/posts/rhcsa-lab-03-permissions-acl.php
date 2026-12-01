<?php
return [
    'title'   => 'RHCSA Lab 3: Permissions, SGID collaborative folders, sticky bit, umask and ACLs',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:03',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-03.svg',
    'summary' => 'Build shared team folders where new files automatically belong to the team, stop users deleting each other\'s files, set default permissions with umask, and give one extra person access with an ACL.',
    'body'    => <<<'HTML'
<p class="lead">Permissions questions in the RHCSA are rarely "chmod 755". They are about shared folders: a team directory where every new file belongs to the group, where only the owner can delete, and where one extra user gets access without changing the group.</p>

<h2>Read a permission string</h2>
<div class="table-wrap"><table>
  <tr><th>Symbol</th><th>Number</th><th>On a file</th><th>On a directory</th></tr>
  <tr><td>r</td><td>4</td><td>read content</td><td>list names</td></tr>
  <tr><td>w</td><td>2</td><td>change content</td><td>create and delete files inside</td></tr>
  <tr><td>x</td><td>1</td><td>run it</td><td>enter it (cd)</td></tr>
  <tr><td>SUID / SGID / sticky</td><td>4 / 2 / 1 (fourth digit)</td><td>run as owner / group</td><td>SGID: new files inherit the group. Sticky: only owners delete</td></tr>
</table></div>

<h2>Step 1: A collaborative folder (exam favourite)</h2>
<div class="tip"><strong>Task:</strong> Create /shared/sysadmins owned by group sysadmins. Members can read and write; others have no access. New files must belong to the sysadmins group automatically.</div>
[[term title="server1 - SGID folder"]]
[root@server1 ~]# mkdir -p /shared/sysadmins
[root@server1 ~]# chgrp sysadmins /shared/sysadmins
[root@server1 ~]# chmod 2770 /shared/sysadmins
[root@server1 ~]# ls -ld /shared/sysadmins
drwxrws---. 2 root sysadmins 6 Dec  1 10:41 /shared/sysadmins
[root@server1 ~]# su - natasha -c "touch /shared/sysadmins/plan.txt"
[root@server1 ~]# ls -l /shared/sysadmins
-rw-r--r--. 1 natasha sysadmins 0 Dec  1 10:42 plan.txt
[[/term]]
<p>The small <code>s</code> in <code>rws</code> on the group part is SGID. The new file belongs to group <em>sysadmins</em>, not natasha's own group.</p>

<h2>Step 2: Sticky bit: only owners can delete</h2>
[[term title="server1 - sticky bit"]]
[root@server1 ~]# mkdir /shared/public
[root@server1 ~]# chmod 1777 /shared/public
[root@server1 ~]# ls -ld /shared/public /tmp
drwxrwxrwt. 2 root root  6 Dec  1 10:44 /shared/public
drwxrwxrwt. 9 root root 4096 Dec  1 10:44 /tmp
[root@server1 ~]# su - natasha -c "touch /shared/public/natasha.txt"
[root@server1 ~]# su - harry -c "rm -f /shared/public/natasha.txt"
rm: cannot remove '/shared/public/natasha.txt': Operation not permitted
[[/term]]

<h2>Step 3: Default permissions with umask</h2>
<p>New files start from 666 and directories from 777; the umask removes bits. A umask of 027 gives files 640 and directories 750.</p>
[[term title="server1 - umask for one user"]]
[root@server1 ~]# su - natasha
[natasha@server1 ~]$ umask
0022
[natasha@server1 ~]$ echo "umask 027" >> ~/.bashrc
[natasha@server1 ~]$ source ~/.bashrc
[natasha@server1 ~]$ touch f1 && mkdir d1 && ls -ld f1 d1
drwxr-x---. 2 natasha natasha 6 Dec  1 10:47 d1
-rw-r-----. 1 natasha natasha 0 Dec  1 10:47 f1
[natasha@server1 ~]$ exit
[[/term]]

<h2>Step 4: ACLs for one extra person</h2>
<div class="tip"><strong>Task:</strong> Copy /etc/fstab to /var/tmp/fstab. natasha can read and write it, harry can neither read nor write it, everyone else can read it.</div>
[[term title="server1 - ACLs"]]
[root@server1 ~]# cp /etc/fstab /var/tmp/fstab
[root@server1 ~]# chown root:root /var/tmp/fstab
[root@server1 ~]# chmod 644 /var/tmp/fstab
[root@server1 ~]# setfacl -m u:natasha:rw /var/tmp/fstab
[root@server1 ~]# setfacl -m u:harry:--- /var/tmp/fstab
[root@server1 ~]# getfacl /var/tmp/fstab
# file: var/tmp/fstab
# owner: root
# group: root
user::rw-
user:natasha:rw-
user:harry:---
group::r--
mask::rw-
other::r--
[root@server1 ~]# ls -l /var/tmp/fstab
-rw-rw-r--+ 1 root root 579 Dec  1 10:50 /var/tmp/fstab
[[/term]]
<p>The <code>+</code> at the end of the permissions shows an ACL exists. A <strong>default ACL</strong> (<code>setfacl -m d:g:sales:rwx /shared/sales</code>) is inherited by every new file in a folder. Remove all ACLs with <code>setfacl -b</code>.</p>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Create /common/admin for group <em>admins</em> with SGID and permissions 2770.</li>
  <li>Give user <em>sarah</em> read-only access to /common/admin with an ACL.</li>
  <li>Set a default umask of 007 for user <em>harry</em>.</li>
</ul>
HTML,
];
