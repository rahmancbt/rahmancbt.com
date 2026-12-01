<?php
return [
    'title'   => 'RHCSA Lab 9: Containers with Podman, persistent storage and systemd services',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:09',
    'level'   => 'Intermediate to advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-09.svg',
    'summary' => 'Find and pull images, run rootless containers with ports, environment variables and persistent SELinux-labelled storage, then make a container start automatically at boot as a user systemd service.',
    'body'    => <<<'HTML'
<p class="lead">Containers are part of the RHEL 9 RHCSA. The typical task: run a container as a normal user, give it a folder for persistent data, and make it start automatically at boot without anyone logging in. Each of those three parts has one detail that people forget.</p>

<div class="tip"><strong>Task:</strong> As user <em>student</em>, run a container named <em>web</em> from the UBI 9 httpd image. Publish port 8080, store the website in ~/web on the host, and configure it to start automatically at boot as a systemd service.</div>

<h2>Step 1: Install and find images</h2>
[[term title="server1 - container tools"]]
[root@server1 ~]# dnf install -y container-tools
[root@server1 ~]# su - student
[student@server1 ~]$ podman login registry.access.redhat.com
[student@server1 ~]$ podman search ubi9 httpd --limit 3
NAME                                         DESCRIPTION
registry.access.redhat.com/ubi9/httpd-24     Platform for running Apache httpd 2.4 or...
[student@server1 ~]$ skopeo inspect docker://registry.access.redhat.com/ubi9/httpd-24 | grep -A2 ExposedPorts
[student@server1 ~]$ podman pull registry.access.redhat.com/ubi9/httpd-24
Writing manifest to image destination
[student@server1 ~]$ podman images
REPOSITORY                                TAG         IMAGE ID      CREATED      SIZE
registry.access.redhat.com/ubi9/httpd-24  latest      7c1f2a8e4b3d  2 weeks ago  384 MB
[[/term]]
<p>In the exam the registry, username and password are given in the task. <code>skopeo inspect</code> shows an image's details without downloading it.</p>

<h2>Step 2: Run with persistent storage</h2>
<p>The <code>:Z</code> at the end of the volume relabels the host folder for this container. Without it, SELinux blocks the container from reading the files.</p>
[[term title="server1 - run the container"]]
[student@server1 ~]$ mkdir ~/web && echo "Hello from a Podman container" > ~/web/index.html
[student@server1 ~]$ podman run -d --name web -p 8080:8080 -v ~/web:/var/www/html:Z -e TZ=Asia/Dhaka registry.access.redhat.com/ubi9/httpd-24
3f6b1c2d9e8a7f6e5d4c3b2a1908f7e6d5c4b3a2918273645f6e7d8c9b0a1f2e
[student@server1 ~]$ podman ps
CONTAINER ID  IMAGE                                            COMMAND               CREATED        STATUS        PORTS                   NAMES
3f6b1c2d9e8a  registry.access.redhat.com/ubi9/httpd-24:latest  /usr/bin/run-http...  8 seconds ago  Up 8 seconds  0.0.0.0:8080->8080/tcp  web
[student@server1 ~]$ curl http://localhost:8080
Hello from a Podman container
[student@server1 ~]$ podman logs web | tail -1
[Mon Dec 01 12:10:14.118 2026] [core:notice] [pid 1] AH00094: Command line: 'httpd -D FOREGROUND'
[[/term]]
<p>Rootless containers cannot use ports below 1024. That is why the UBI httpd image listens on 8080.</p>

<h2>Step 3: Useful container commands</h2>
[[term title="server1 - manage containers"]]
[student@server1 ~]$ podman exec -it web cat /etc/redhat-release
Red Hat Enterprise Linux release 9.4 (Plow)
[student@server1 ~]$ podman inspect web --format '{{.State.Status}} {{.HostConfig.RestartPolicy.Name}}'
running
[student@server1 ~]$ podman stop web && podman start web
web
web
[[/term]]

<h2>Step 4: Run it as a systemd user service</h2>
<p>Generate a unit file, then remove the hand-started container so systemd fully owns it. <code>--new</code> makes systemd create a fresh container each start.</p>
[[term title="server1 - systemd user service"]]
[student@server1 ~]$ mkdir -p ~/.config/systemd/user && cd ~/.config/systemd/user
[student@server1 user]$ podman generate systemd --name web --files --new
/home/student/.config/systemd/user/container-web.service
[student@server1 user]$ podman stop web && podman rm web
[student@server1 user]$ systemctl --user daemon-reload
[student@server1 user]$ systemctl --user enable --now container-web.service
Created symlink /home/student/.config/systemd/user/default.target.wants/container-web.service → /home/student/.config/systemd/user/container-web.service.
[student@server1 user]$ systemctl --user is-active container-web.service
active
[[/term]]
<div class="warn">Run <code>systemctl --user</code> from a real login of that user (SSH or console login as student). Using <code>su - student</code> often fails with "Failed to connect to bus". <code>ssh student@localhost</code> is the reliable way.</div>

<h2>Step 5: Start at boot without a login</h2>
<p>A user's services normally stop when they log out. Lingering keeps them running and starts them at boot.</p>
[[term title="server1 - enable lingering, then test with a reboot"]]
[root@server1 ~]# loginctl enable-linger student
[root@server1 ~]# loginctl show-user student | grep Linger
Linger=yes
[root@server1 ~]# reboot
[root@server1 ~]# curl http://localhost:8080
Hello from a Podman container
[[/term]]
<div class="tip"><strong>Quadlet:</strong> newer RHEL 9 releases also support Quadlet: a short <code>~/.config/containers/systemd/web.container</code> file that systemd turns into a service automatically. <code>podman generate systemd</code> still works and is what most exam preparation uses.</div>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Run a MariaDB container as user natasha with <code>-e MYSQL_ROOT_PASSWORD</code> and data in ~/db.</li>
  <li>Make it start at boot and survive a reboot.</li>
  <li>Build an image from a Containerfile with <code>podman build -t myimage .</code></li>
</ul>
HTML,
];
