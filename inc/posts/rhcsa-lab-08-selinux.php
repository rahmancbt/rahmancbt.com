<?php
return [
    'title'   => 'RHCSA Lab 8: SELinux: modes, file contexts, booleans and ports',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:08',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-08.svg',
    'summary' => 'Keep SELinux enforcing and still make services work: serve a website from a custom folder, run Apache on a non-standard port, switch booleans, read AVC denials and fix them properly.',
    'body'    => <<<'HTML'
<p class="lead">"Just disable SELinux" fails the RHCSA: graders check that SELinux is enforcing after reboot. The exam instead gives a service that does not work because of SELinux, and you must find and fix the label, boolean or port. This lab is that scenario.</p>

<h2>Step 1: Check the mode</h2>
[[term title="server1 - SELinux mode"]]
[root@server1 ~]# getenforce
Enforcing
[root@server1 ~]# grep ^SELINUX= /etc/selinux/config
SELINUX=enforcing
[root@server1 ~]# setenforce 0; getenforce; setenforce 1
Permissive
[[/term]]
<p><code>setenforce</code> changes the mode until reboot; <code>/etc/selinux/config</code> sets it permanently. If a task says "SELinux must be enforcing", check both.</p>

<h2>Step 2: The broken scenario</h2>
<div class="tip"><strong>Task:</strong> Apache must serve the content in /web on port 82. The service fails. Fix it without disabling SELinux, and make it work after reboot.</div>
[[term title="server1 - see the problem"]]
[root@server1 ~]# mkdir /web && echo "RHCSA web" > /web/index.html
[root@server1 ~]# sed -i 's/^Listen 80/Listen 82/; s#DocumentRoot "/var/www/html"#DocumentRoot "/web"#' /etc/httpd/conf/httpd.conf
[root@server1 ~]# printf '<Directory "/web">\n  Require all granted\n</Directory>\n' > /etc/httpd/conf.d/web.conf
[root@server1 ~]# systemctl restart httpd
Job for httpd.service failed because the control process exited with error code.
[root@server1 ~]# ausearch -m AVC -ts recent | grep denied | tail -1
type=AVC msg=audit(1764570321.412:233): avc:  denied  { name_bind } for  pid=2412 comm="httpd" src=82 scontext=system_u:system_r:httpd_t:s0 tcontext=system_u:object_r:reserved_port_t:s0 tclass=tcp_socket permissive=0
[[/term]]
<p>The denial says httpd (<code>httpd_t</code>) may not bind port 82, because port 82 is not labelled as a web port.</p>

<h2>Step 3: Fix the port label</h2>
[[term title="server1 - port 82"]]
[root@server1 ~]# semanage port -l | grep ^http_port_t
http_port_t                    tcp      80, 81, 443, 488, 8008, 8009, 8443, 9000
[root@server1 ~]# semanage port -a -t http_port_t -p tcp 82
[root@server1 ~]# semanage port -l | grep ^http_port_t
http_port_t                    tcp      82, 80, 81, 443, 488, 8008, 8009, 8443, 9000
[root@server1 ~]# systemctl restart httpd && systemctl is-active httpd
active
[root@server1 ~]# firewall-cmd --permanent --add-port=82/tcp && firewall-cmd --reload
[[/term]]
<p>If <code>semanage</code> is missing, install <code>policycoreutils-python-utils</code>.</p>

<h2>Step 4: Fix the file context</h2>
[[term title="server1 - content label"]]
[root@server1 ~]# curl http://localhost:82
<title>403 Forbidden</title>
[root@server1 ~]# ls -Zd /web /var/www/html
unconfined_u:object_r:default_t:s0 /web
system_u:object_r:httpd_sys_content_t:s0 /var/www/html
[root@server1 ~]# semanage fcontext -a -t httpd_sys_content_t '/web(/.*)?'
[root@server1 ~]# restorecon -Rv /web
Relabeled /web from unconfined_u:object_r:default_t:s0 to unconfined_u:object_r:httpd_sys_content_t:s0
Relabeled /web/index.html from unconfined_u:object_r:default_t:s0 to unconfined_u:object_r:httpd_sys_content_t:s0
[root@server1 ~]# curl http://localhost:82
RHCSA web
[[/term]]
<div class="warn"><code>chcon</code> also changes a label, but only until the next relabel (for example after a root password reset with <code>/.autorelabel</code>). Always use <code>semanage fcontext</code> + <code>restorecon</code> so the fix is permanent.</div>
<p>A file moved with <code>mv</code> keeps its old label; a file created or copied gets the folder's label. That is why content moved from a home folder often breaks web servers.</p>

<h2>Step 5: Booleans</h2>
<p>Booleans switch optional behaviour on or off, for example letting Apache read users' public_html folders or connect to a database.</p>
[[term title="server1 - booleans"]]
[root@server1 ~]# getsebool -a | grep httpd_enable_homedirs
httpd_enable_homedirs --> off
[root@server1 ~]# setsebool -P httpd_enable_homedirs on
[root@server1 ~]# semanage boolean -l | grep httpd_can_network_connect_db
httpd_can_network_connect_db   (off  ,  off)  Allow httpd to can network connect db
[root@server1 ~]# setsebool -P httpd_can_network_connect_db on
[[/term]]
<p><code>-P</code> makes it permanent. Without it, the boolean resets at reboot and the task fails.</p>

<h2>Troubleshooting order</h2>
<ol>
  <li>Is the service configuration correct? (<code>httpd -t</code>, <code>journalctl -u httpd</code>)</li>
  <li>Is the firewall open?</li>
  <li>What does SELinux deny? (<code>ausearch -m AVC -ts recent</code>)</li>
  <li>Fix the <strong>port</strong>, the <strong>file context</strong> or the <strong>boolean</strong>, in that order of likelihood.</li>
</ol>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Serve /srv/site on port 8888 with Apache, SELinux enforcing.</li>
  <li>Move a file from /root into /var/www/html and fix the label it keeps.</li>
  <li>Allow Apache to send mail with the correct boolean.</li>
</ul>
HTML,
];
