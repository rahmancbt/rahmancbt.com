<?php
return [
    'title'   => 'RHCSA Lab 10: Shell scripting and a full mock exam',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:10',
    'level'   => 'Intermediate to advanced',
    'time'    => '3 hour mock exam',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-10.svg',
    'summary' => 'Write the kind of shell scripts the RHCSA asks for (arguments, conditions, loops, exit codes), then sit a timed mock exam covering every objective, with a checklist to grade yourself and exam-day strategy.',
    'body'    => <<<'HTML'
<p class="lead">This final lab turns the previous nine into exam practice. First the scripting objective, then a timed mock exam. Do it on fresh machines, without notes, with a three-hour timer.</p>

<h2>Part 1: Shell scripting</h2>
<div class="tip"><strong>Task:</strong> Create /usr/local/bin/userreport. It takes usernames as arguments and prints "&lt;name&gt; exists" or "&lt;name&gt; missing" for each. With no arguments it prints a usage line and exits with status 1.</div>
<pre class="code"><code>#!/bin/bash
# userreport - check whether users exist
if [ $# -eq 0 ]; then
    echo "Usage: $0 user1 [user2 ...]" >&2
    exit 1
fi

for u in "$@"; do
    if id "$u" &>/dev/null; then
        echo "$u exists"
    else
        echo "$u missing"
    fi
done</code></pre>
[[term title="server1 - test the script"]]
[root@server1 ~]# vim /usr/local/bin/userreport
[root@server1 ~]# chmod +x /usr/local/bin/userreport
[root@server1 ~]# userreport natasha harry nobody2
natasha exists
harry exists
nobody2 missing
[root@server1 ~]# userreport; echo "exit status: $?"
Usage: /usr/local/bin/userreport user1 [user2 ...]
exit status: 1
[[/term]]
<h3>A second common pattern: process a file</h3>
<div class="tip"><strong>Task:</strong> Create /root/findbig.sh that finds files larger than 30 KB and smaller than 50 KB in /usr/share and saves their paths to /root/bigfiles.txt.</div>
<pre class="code"><code>#!/bin/bash
find /usr/share -type f -size +30k -size -50k > /root/bigfiles.txt
echo "$(wc -l < /root/bigfiles.txt) files found"</code></pre>
[[term title="server1 - run it"]]
[root@server1 ~]# chmod +x /root/findbig.sh && /root/findbig.sh
1842 files found
[[/term]]
<div class="table-wrap"><table>
  <tr><th>Syntax</th><th>Meaning</th></tr>
  <tr><td><code>$1 $2 … $@ $#</code></td><td>Arguments, all arguments, number of arguments</td></tr>
  <tr><td><code>$?</code></td><td>Exit status of the last command (0 = success)</td></tr>
  <tr><td><code>[ -f file ] [ -d dir ] [ "$a" = "$b" ] [ $n -gt 5 ]</code></td><td>Tests: file, directory, text equal, number greater than</td></tr>
  <tr><td><code>for x in …; do …; done</code></td><td>Loop over a list</td></tr>
  <tr><td><code>while read line; do …; done &lt; file</code></td><td>Loop over lines of a file</td></tr>
</table></div>

<h2>Part 2: Mock exam (3 hours)</h2>
<p>Two machines. All work must survive a reboot. The root password of server2 is unknown.</p>
<h3>server1</h3>
<ol>
  <li>Configure the network: 172.25.250.10/24, gateway and DNS 172.25.250.254, hostname server1.lab.example.com.</li>
  <li>Configure BaseOS and AppStream repositories from http://content.example.com/rhel9/.</li>
  <li>Apache serves /web on port 82; SELinux stays enforcing; the firewall allows it.</li>
  <li>Group <em>sysadmins</em>; users natasha (UID 2001) and harry in it; sarah with no login shell; password <em>flectrag</em>; sysadmins have full sudo.</li>
  <li>Cron: natasha runs <code>logger "EX200 in progress"</code> every 2 minutes, 09:00–17:00, Monday to Friday.</li>
  <li>Collaborative folder /common/admin for sysadmins: group-owned, SGID, no access for others.</li>
  <li>NTP client of classroom.example.com.</li>
  <li>autofs: remoteuser's home from server2:/rhome/remoteuser on /rhome/remoteuser.</li>
  <li>Find files owned by harry and copy them to /root/found.</li>
  <li>Save lines containing <em>strato</em> from /usr/share/dict/words to /root/lines.</li>
  <li>Container <em>web</em> as user student, port 8080, ~/web persistent, starts at boot.</li>
  <li>Script /usr/local/bin/userreport as in Part 1.</li>
</ol>
<h3>server2</h3>
<ol start="13">
  <li>Reset the root password to <em>redhat</em>.</li>
  <li>Configure the repositories.</li>
  <li>VG <em>datavg</em> with 16 MiB extents; LV <em>datalv</em> of 50 extents, xfs, on /data permanently.</li>
  <li>Resize LV <em>datalv</em> to 1 GiB (950–1050 MiB accepted).</li>
  <li>Add 512 MiB of swap that is active at boot.</li>
  <li>Apply the recommended tuned profile.</li>
  <li>Make the journal persistent.</li>
  <li>Set the default boot target to multi-user.</li>
</ol>

<h2>Part 3: Grade yourself after a reboot</h2>
[[term title="server1 - quick self-check after reboot"]]
[root@server1 ~]# hostname; ip -4 -br addr show ens3
server1.lab.example.com
ens3             UP             172.25.250.10/24
[root@server1 ~]# dnf repolist -q | wc -l
3
[root@server1 ~]# curl -s localhost:82; getenforce
RHCSA web
Enforcing
[root@server1 ~]# id natasha; getent passwd sarah | cut -d: -f7; sudo -lU natasha | tail -1
uid=2001(natasha) gid=2001(natasha) groups=2001(natasha),3000(sysadmins)
/sbin/nologin
    (ALL) ALL
[root@server1 ~]# ls -ld /common/admin; crontab -lu natasha; chronyc sources | tail -1
drwxrws---. 2 root sysadmins 6 Dec  1 12:40 /common/admin
*/2 9-17 * * 1-5 logger "EX200 in progress"
^* classroom.example.com         8   6   377    41    +8us[ +10us] +/-  190us
[root@server1 ~]# curl -s localhost:8080; su - remoteuser -c pwd
Hello from a Podman container
/rhome/remoteuser
[[/term]]
[[term title="server2 - quick self-check after reboot"]]
[root@server2 ~]# lvs datavg; findmnt -n /data; swapon --show | wc -l
  LV     VG     Attr       LSize
  datalv datavg -wi-ao---- 1008.00m
/data /dev/mapper/datavg-datalv xfs rw,relatime,seclabel
3
[root@server2 ~]# tuned-adm active; systemctl get-default; ls /var/log/journal | wc -l
Current active profile: virtual-guest
multi-user.target
1
[[/term]]

<h2>Exam strategy</h2>
<ul class="checklist">
  <li><strong>First:</strong> root password, network and repositories. Everything else depends on them.</li>
  <li><strong>Storage carefully:</strong> run <code>mount -a</code> after every fstab change. A broken fstab can cost the whole machine.</li>
  <li><strong>Reboot halfway</strong> and fix anything that did not come back, then reboot again at the end with time to spare.</li>
  <li><strong>Read every word:</strong> UID numbers, "secondary group", "persistent", sizes and extents.</li>
  <li><strong>Skip and return:</strong> if a task takes more than 10 minutes, move on.</li>
  <li><strong>Use man pages:</strong> the EXAMPLES section of <code>man nmcli-examples</code>, <code>man 5 fstab</code> and <code>man semanage-fcontext</code> answer most syntax doubts.</li>
</ul>
<p>Red Hat updates the exam objectives from time to time. Check the current EX200 objectives on the Red Hat website before you book.</p>
HTML,
];
