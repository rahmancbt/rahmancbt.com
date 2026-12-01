<?php
return [
    'title'   => 'RHCSA Lab 4: Software with dnf repositories and Flatpak',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:04',
    'level'   => 'Beginner',
    'time'    => '30 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-04.svg',
    'summary' => 'Configure the BaseOS and AppStream repositories by hand the way the exam does, install, update and remove packages, read dnf history, and install desktop apps with Flatpak.',
    'body'    => <<<'HTML'
<p class="lead">On the exam machines there is no Red Hat subscription and no internet. One of the first tasks is usually "configure the system to use these repositories". If you get it wrong, every later task that installs a package fails too, so do it carefully and first.</p>

<h2>Step 1: Configure the repositories</h2>
<div class="tip"><strong>Task:</strong> Configure server1 to use <code>http://content.example.com/rhel9/BaseOS</code> and <code>http://content.example.com/rhel9/AppStream</code> as default repositories.</div>
<p>Write a repo file by hand; it is faster than any tool and you control every setting:</p>
<pre class="code"><code># /etc/yum.repos.d/rhcsa.repo
[BaseOS]
name=BaseOS
baseurl=http://content.example.com/rhel9/BaseOS
enabled=1
gpgcheck=0

[AppStream]
name=AppStream
baseurl=http://content.example.com/rhel9/AppStream
enabled=1
gpgcheck=0</code></pre>
<p>If the task gives a GPG key URL, set <code>gpgcheck=1</code> and add <code>gpgkey=http://...</code>. A faster alternative:</p>
[[term title="server1 - repositories"]]
[root@server1 ~]# dnf config-manager --add-repo http://content.example.com/rhel9/BaseOS
Adding repo from: http://content.example.com/rhel9/BaseOS
[root@server1 ~]# dnf config-manager --add-repo http://content.example.com/rhel9/AppStream
Adding repo from: http://content.example.com/rhel9/AppStream
[root@server1 ~]# dnf repolist
repo id                                                    repo name
content.example.com_rhel9_AppStream                        created by dnf config-manager from http://content.example.com/rhel9/AppStream
content.example.com_rhel9_BaseOS                           created by dnf config-manager from http://content.example.com/rhel9/BaseOS
[[/term]]
<div class="warn">The <code>--add-repo</code> files do not contain a <code>gpgcheck</code> line, and RHEL checks signatures by default. If installs fail with a GPG error, add <code>gpgcheck=0</code> to each generated file in /etc/yum.repos.d/ or import the key with <code>rpm --import</code>.</div>

<h2>Step 2: Find, install and remove packages</h2>
[[term title="server1 - dnf basics"]]
[root@server1 ~]# dnf search tmux
tmux.x86_64 : A terminal multiplexer
[root@server1 ~]# dnf provides */semanage
policycoreutils-python-utils-3.6-2.1.el9.noarch : SELinux policy core python utilities
Repo        : BaseOS
Matched from:
Filename    : /usr/sbin/semanage
[root@server1 ~]# dnf install -y httpd policycoreutils-python-utils
Complete!
[root@server1 ~]# dnf group list --hidden | grep -i "development"
   Development Tools
[root@server1 ~]# dnf group install -y "Development Tools"
[root@server1 ~]# rpm -qf /usr/sbin/httpd
httpd-2.4.62-1.el9.x86_64
[root@server1 ~]# rpm -qc httpd | head -3
/etc/httpd/conf.d/autoindex.conf
/etc/httpd/conf.d/userdir.conf
/etc/httpd/conf.d/welcome.conf
[[/term]]
<p><code>dnf provides</code> answers "which package gives me this command?", which you will need when a tool such as <code>semanage</code> is missing.</p>

<h2>Step 3: History and undo</h2>
[[term title="server1 - dnf history"]]
[root@server1 ~]# dnf history
ID     | Command line                         | Date and time    | Action(s)      | Altered
--------------------------------------------------------------------------------------------
     4 | group install -y Development Tools   | 2026-12-01 11:02 | Install        |   58
     3 | install -y httpd policycoreutils-... | 2026-12-01 10:58 | Install        |   12
[root@server1 ~]# dnf history undo 4 -y
Complete!
[[/term]]

<h2>Step 4: Flatpak</h2>
<p>RHEL 9 objectives include installing applications with Flatpak. Flatpak apps run in a sandbox and come from a <em>remote</em> (repository).</p>
[[term title="server1 - flatpak"]]
[root@server1 ~]# dnf install -y flatpak
[root@server1 ~]# flatpak remote-add --if-not-exists flathub https://dl.flathub.org/repo/flathub.flatpakrepo
[root@server1 ~]# flatpak remotes
Name    Options
flathub system
[root@server1 ~]# flatpak search calculator | head -2
Name        Description                 Application ID          Version Branch Remotes
Calculator  Perform arithmetic...       org.gnome.Calculator    47.1    stable flathub
[root@server1 ~]# flatpak install -y flathub org.gnome.Calculator
Installation complete.
[root@server1 ~]# flatpak list --app
Name        Application ID          Version Branch Installation
Calculator  org.gnome.Calculator    47.1    stable system
[[/term]]
<p>In the exam the Flatpak remote will be a local URL given in the task. Add <code>--user</code> to install only for the current user instead of the whole system.</p>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Remove all repo files, then configure BaseOS and AppStream again from scratch.</li>
  <li>Find which package provides the <code>dig</code> command and install it.</li>
  <li>Install a Flatpak application for one user only.</li>
</ul>
HTML,
];
