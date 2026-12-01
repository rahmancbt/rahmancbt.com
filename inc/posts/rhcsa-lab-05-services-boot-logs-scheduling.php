<?php
return [
    'title'   => 'RHCSA Lab 5: Services, boot targets, root password reset, logs, tuned and scheduling',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:05',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-05.svg',
    'summary' => 'Control services with systemd, set the default boot target, reset a forgotten root password, keep logs after reboot, apply a tuned profile, and schedule jobs with cron, at and systemd timers.',
    'body'    => <<<'HTML'
<p class="lead">This lab combines several exam objectives that all touch systemd. The most important one is the root password reset: in the exam you may start with a machine whose root password you do not know, and every other task on that machine depends on it.</p>

<h2>Part 1: Reset the root password</h2>
<ol>
  <li>Reboot. At the GRUB menu press <kbd>e</kbd> on the first entry.</li>
  <li>Find the line that starts with <code>linux</code>. Go to the end of it and add <code>rd.break</code>.</li>
  <li>Press <kbd>Ctrl</kbd>+<kbd>X</kbd> to boot. You get a <code>switch_root:/#</code> prompt.</li>
</ol>
[[term title="server1 - emergency shell"]]
switch_root:/# mount -o remount,rw /sysroot
switch_root:/# chroot /sysroot
sh-5.1# passwd root
New password:
Retype new password:
passwd: all authentication tokens updated successfully.
sh-5.1# touch /.autorelabel
sh-5.1# exit
switch_root:/# exit
[[/term]]
<div class="warn"><strong>Never skip <code>touch /.autorelabel</code>.</strong> Changing /etc/shadow outside the running system leaves it with the wrong SELinux label, and you cannot log in. The relabel takes a minute or two on the next boot; let it finish.</div>

<h2>Part 2: Services and boot targets</h2>
[[term title="server1 - systemd services"]]
[root@server1 ~]# systemctl enable --now httpd
Created symlink /etc/systemd/system/multi-user.target.wants/httpd.service → /usr/lib/systemd/system/httpd.service.
[root@server1 ~]# systemctl is-active httpd; systemctl is-enabled httpd
active
enabled
[root@server1 ~]# systemctl status sshd --no-pager | head -3
● sshd.service - OpenSSH server daemon
     Loaded: loaded (/usr/lib/systemd/system/sshd.service; enabled; preset: enabled)
     Active: active (running) since Mon 2026-12-01 09:02:11 +06; 2h ago
[root@server1 ~]# systemctl mask cups
Created symlink /etc/systemd/system/cups.service → /dev/null.
[root@server1 ~]# systemctl get-default
graphical.target
[root@server1 ~]# systemctl set-default multi-user.target
Removed "/etc/systemd/system/default.target".
Created symlink /etc/systemd/system/default.target → /usr/lib/systemd/system/multi-user.target.
[[/term]]
<p>"enable" starts at boot; "--now" also starts it immediately. The exam checks after a reboot, so a service that is started but not enabled counts as failed.</p>

<h2>Part 3: Processes and priority</h2>
[[term title="server1 - processes"]]
[root@server1 ~]# ps aux --sort=-%cpu | head -3
USER         PID %CPU %MEM    VSZ   RSS TTY      STAT START   TIME COMMAND
root        2211 98.7  0.1 223456  1024 pts/0    R    11:20   1:02 dd if=/dev/zero of=/dev/null
root           1  0.1  0.6 174532 12100 ?        Ss   09:02   0:03 /usr/lib/systemd/systemd
[root@server1 ~]# renice -n 10 -p 2211
2211 (process ID) old priority 0, new priority 10
[root@server1 ~]# kill 2211
[root@server1 ~]# nice -n 15 tar -czf /tmp/big.tgz /usr &
[[/term]]

<h2>Part 4: Logs that survive a reboot</h2>
<div class="tip"><strong>Task:</strong> Make the journal persistent across reboots.</div>
[[term title="server1 - persistent journal"]]
[root@server1 ~]# mkdir -p /var/log/journal
[root@server1 ~]# sed -i 's/^#Storage=.*/Storage=persistent/' /etc/systemd/journald.conf
[root@server1 ~]# systemctl restart systemd-journald
[root@server1 ~]# ls /var/log/journal/
4f1c2b8e9d7a4e3fa1b2c3d4e5f60718
[root@server1 ~]# journalctl -u sshd --since today --no-pager | tail -2
Dec 01 11:24:03 server1 sshd[2301]: Accepted password for natasha from 172.25.250.11 port 51022 ssh2
Dec 01 11:24:03 server1 sshd[2301]: pam_unix(sshd:session): session opened for user natasha
[root@server1 ~]# journalctl -p err -b --no-pager | tail -2
[[/term]]

<h2>Part 5: tuned profile</h2>
[[term title="server1 - tuned"]]
[root@server1 ~]# dnf install -y tuned && systemctl enable --now tuned
[root@server1 ~]# tuned-adm recommend
virtual-guest
[root@server1 ~]# tuned-adm profile virtual-guest
[root@server1 ~]# tuned-adm active
Current active profile: virtual-guest
[[/term]]

<h2>Part 6: Scheduling with cron, at and timers</h2>
<div class="tip"><strong>Task:</strong> User natasha runs <code>logger "EX200 in progress"</code> every 2 minutes between 09:00 and 17:00, Monday to Friday.</div>
[[term title="server1 - cron and at"]]
[root@server1 ~]# crontab -e -u natasha
[root@server1 ~]# crontab -l -u natasha
*/2 9-17 * * 1-5 logger "EX200 in progress"
[root@server1 ~]# echo "date >> /tmp/at-test.log" | at now + 5 minutes
job 1 at Mon Dec  1 11:35:00 2026
[root@server1 ~]# atq
1	Mon Dec  1 11:35:00 2026 a root
[[/term]]
<p>Cron fields: minute, hour, day of month, month, day of week. <code>9-17</code> runs from 09:00 to 17:58; if the task says "until 17:00" strictly, use <code>9-16</code>.</p>
<p>A systemd timer does the same job with logging and dependencies. Two files in /etc/systemd/system:</p>
<pre class="code"><code># backup.service
[Unit]
Description=Nightly etc backup
[Service]
Type=oneshot
ExecStart=/bin/bash -c 'tar -czf /root/etc-$(date +%%F).tgz /etc'

# backup.timer
[Unit]
Description=Run backup.service every night
[Timer]
OnCalendar=*-*-* 02:00:00
Persistent=true
[Install]
WantedBy=timers.target</code></pre>
[[term title="server1 - enable the timer"]]
[root@server1 ~]# systemctl daemon-reload
[root@server1 ~]# systemctl enable --now backup.timer
[root@server1 ~]# systemctl list-timers backup.timer --no-pager
NEXT                        LEFT     LAST PASSED UNIT         ACTIVATES
Tue 2026-12-02 02:00:00 +06 14h left -    -      backup.timer backup.service
[[/term]]

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Reset the root password of server2 without the old password.</li>
  <li>Make server2 boot to the text target by default.</li>
  <li>Schedule a job for harry at 14:23 every day that writes the date to /tmp/harry.log.</li>
</ul>
HTML,
];
