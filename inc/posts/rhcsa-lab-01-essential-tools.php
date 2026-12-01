<?php
return [
    'title'   => 'RHCSA Lab 1: Essential tools: files, find, grep, archives and links',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:01',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-01.svg',
    'summary' => 'The command-line skills every RHCSA task is built on: redirection, finding files by owner and size, grep with regular expressions, tar archives, hard and soft links, and finding help fast.',
    'body'    => <<<'HTML'
<p class="lead">The RHCSA (EX200) is a hands-on exam: you get real RHEL 9 machines and a list of tasks, and the result is checked after a reboot. Speed on the command line decides whether you finish. This first lab covers the "essential tools" objectives that appear inside almost every other task.</p>

<h2>Lab setup for the whole series</h2>
<div class="table-wrap"><table>
  <tr><th>Machine</th><th>Use</th></tr>
  <tr><td>server1.lab.example.com</td><td>RHEL 9 (or Rocky / AlmaLinux 9 for practice), 2 GB RAM, two extra 5 GB disks (vdb, vdc)</td></tr>
  <tr><td>server2.lab.example.com</td><td>Second RHEL 9 machine for NFS, SSH and the mock exam</td></tr>
</table></div>
<p>Red Hat gives a free <strong>Red Hat Developer subscription</strong> for RHEL, which is the closest to the real exam. Rocky Linux and AlmaLinux behave the same for almost every objective.</p>

<h2>Step 1: Redirection and pipes</h2>
[[term title="server1 - redirection"]]
[root@server1 ~]# ls /etc /nonexistent > /root/out.txt 2> /root/err.txt
[root@server1 ~]# cat /root/err.txt
ls: cannot access '/nonexistent': No such file or directory
[root@server1 ~]# ls /etc /nonexistent &> /root/all.txt
[root@server1 ~]# df -h | grep -v tmpfs | tee /root/disks.txt
Filesystem             Size  Used Avail Use% Mounted on
/dev/mapper/rhel-root   17G  2.1G   15G  13% /
/dev/vda1             1014M  287M  728M  29% /boot
[[/term]]
<div class="table-wrap"><table>
  <tr><th>Symbol</th><th>Meaning</th></tr>
  <tr><td><code>&gt;</code> / <code>&gt;&gt;</code></td><td>Write / append standard output to a file</td></tr>
  <tr><td><code>2&gt;</code></td><td>Write errors to a file (<code>2&gt;/dev/null</code> hides them)</td></tr>
  <tr><td><code>&amp;&gt;</code></td><td>Output and errors to the same file</td></tr>
  <tr><td><code>|</code> and <code>tee</code></td><td>Pass output to the next command; tee also saves it</td></tr>
</table></div>

<h2>Step 2: Find files (a classic exam task)</h2>
<p><strong>Task:</strong> "Find all files owned by user harry and copy them to /root/found, keeping their attributes."</p>
[[term title="server1 - find"]]
[root@server1 ~]# mkdir /root/found
[root@server1 ~]# find / -user harry -type f -exec cp -p {} /root/found/ \; 2>/dev/null
[root@server1 ~]# ls -l /root/found
-rw-r--r--. 1 harry harry  512 Nov 28 09:10 notes.txt
-rw-rw-r--. 1 harry harry 2048 Nov 29 14:02 report.csv
[root@server1 ~]# find /usr/share -type f -size +5M -name "*.gz"
/usr/share/doc/kernel/linux.tar.gz
[root@server1 ~]# find /etc -type f -mmin -60
/etc/resolv.conf
[root@server1 ~]# find / -perm -4000 -type f 2>/dev/null | head -3
/usr/bin/passwd
/usr/bin/sudo
/usr/bin/su
[[/term]]
<p><code>-perm -4000</code> lists SUID programs, a common security check. <code>-mmin -60</code> means changed in the last 60 minutes.</p>

<h2>Step 3: grep and regular expressions</h2>
<p><strong>Task:</strong> "Save every line of /usr/share/dict/words that contains <em>strato</em> to /root/lines, in the original order."</p>
[[term title="server1 - grep"]]
[root@server1 ~]# grep strato /usr/share/dict/words > /root/lines
[root@server1 ~]# wc -l /root/lines
6 /root/lines
[root@server1 ~]# grep -E '^(root|harry):' /etc/passwd
root:x:0:0:root:/root:/bin/bash
harry:x:1002:1002::/home/harry:/bin/bash
[root@server1 ~]# grep -v '^#' /etc/ssh/sshd_config | grep -v '^$' | head -3
Include /etc/ssh/sshd_config.d/*.conf
AuthorizedKeysFile	.ssh/authorized_keys
Subsystem	sftp	/usr/libexec/openssh/sftp-server
[[/term]]
<p>If <code>/usr/share/dict/words</code> is missing, install it with <code>dnf install words</code>. <code>^</code> means start of line, <code>$</code> end of line, <code>-v</code> inverts the match, <code>-E</code> enables extended patterns.</p>

<h2>Step 4: Archives and compression</h2>
<p><strong>Task:</strong> "Create a bzip2-compressed archive of /usr/local named /root/backup.tar.bz2."</p>
[[term title="server1 - tar"]]
[root@server1 ~]# tar -cjf /root/backup.tar.bz2 /usr/local
tar: Removing leading `/' from member names
[root@server1 ~]# tar -tjf /root/backup.tar.bz2 | head -3
usr/local/
usr/local/bin/
usr/local/etc/
[root@server1 ~]# tar -czf /root/etc.tar.gz /etc
[root@server1 ~]# mkdir /tmp/restore && tar -xzf /root/etc.tar.gz -C /tmp/restore
[root@server1 ~]# file /root/backup.tar.bz2
/root/backup.tar.bz2: bzip2 compressed data, block size = 900k
[[/term]]
<p>Letters to remember: <code>c</code> create, <code>x</code> extract, <code>t</code> list, <code>f</code> file, and <code>z</code> gzip, <code>j</code> bzip2, <code>J</code> xz.</p>

<h2>Step 5: Hard and soft links</h2>
[[term title="server1 - links"]]
[root@server1 ~]# echo "lab" > /root/original.txt
[root@server1 ~]# ln /root/original.txt /root/hard.txt
[root@server1 ~]# ln -s /root/original.txt /root/soft.txt
[root@server1 ~]# ls -li /root/original.txt /root/hard.txt /root/soft.txt
67153409 -rw-r--r--. 2 root root  4 Dec  1 10:20 /root/hard.txt
67153409 -rw-r--r--. 2 root root  4 Dec  1 10:20 /root/original.txt
67153412 lrwxrwxrwx. 1 root root 18 Dec  1 10:20 /root/soft.txt -> /root/original.txt
[[/term]]
<p>The hard link shares the same inode number (67153409) and survives if the original is deleted. The soft link is a pointer and breaks when the target is removed. Soft links can cross file systems and point to directories; hard links cannot.</p>

<h2>Step 6: Help when you forget an option</h2>
<p>There is no internet in the exam, but the documentation is on the machine.</p>
[[term title="server1 - documentation"]]
[root@server1 ~]# man -k partition | grep 8
fdisk (8)            - manipulate disk partition table
parted (8)           - a partition manipulation program
[root@server1 ~]# man 5 fstab
[root@server1 ~]# tar --help | grep -- --exclude
      --exclude=PATTERN      exclude files, given as a PATTERN
[root@server1 ~]# ls /usr/share/doc/ | head -3
[[/term]]
<p>Inside <code>man</code>, type <code>/word</code> to search and <code>n</code> for the next match. The EXAMPLES section near the end is the fastest way to remember a syntax.</p>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Find all files under /etc larger than 1 MB and save the list to /root/bigfiles.</li>
  <li>Archive /home with gzip compression to /root/home.tgz, then list its contents.</li>
  <li>Save all lines of /etc/passwd that end in <code>/bin/bash</code> to /root/bashusers.</li>
</ul>
HTML,
];
