<?php
return [
    'title'   => 'RHCSA Lab 9: Podman Container, Persistent Storage ও Systemd Service (Rootless)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:09',
    'level'   => 'Intermediate to advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-09.svg',
    'diagram' => false,
    'summary' => 'Image খোঁজা ও pull, port, environment variable ও SELinux-labelled persistent storage সহ rootless container চালানো, এবং container-কে boot-এ নিজে থেকে চালু হওয়া user systemd service বানানো।',
    'lab'     => <<<'LAB'
@overview
RHEL 9-এর RHCSA-তে container আছে। সাধারণ task: normal user হিসেবে container চালাও, persistent data-র জন্য একটা folder দাও, এবং কেউ login না করলেও boot-এ নিজে থেকে চালু হওয়ার ব্যবস্থা করো। তিনটা অংশেই একটা করে detail আছে যা মানুষ ভুলে যায়।

@scenario
Web team চায় company-র একটা ছোট website container-এ চলুক, root হিসেবে নয় (security-র জন্য) বরং student user হিসেবে। Website-এর file host-এর ~/web folder-এ থাকবে যাতে container মুছলেও data থাকে, আর server reboot হলে website নিজে থেকে চালু হবে।

@objectives
- container-tools install ও image খোঁজা/pull করা
- Port, environment ও volume সহ rootless container চালানো
- SELinux-এর জন্য `:Z` volume option বোঝা
- Container manage (logs, exec, inspect) করা
- `podman generate systemd` দিয়ে user service বানানো
- `loginctl enable-linger` দিয়ে boot-এ চালু করা

@requirements
- RHEL 9 server1, student user
- Registry access (registry.access.redhat.com; exam-এ registry, username, password দেওয়া থাকে)
- SSH দিয়ে student হিসেবে login (systemctl --user-এর জন্য)

@topology
Client → server1:8080 → container "web" (ubi9/httpd-24, port 8080) → volume ~/web (host) → /var/www/html (container)।

@table
Item | Value | Purpose
User | student (rootless) | নিরাপদ container
Image | registry.access.redhat.com/ubi9/httpd-24 | Apache
Container | web, port 8080:8080 | Website
Volume | ~/web:/var/www/html:Z | Persistent data
Service | container-web.service (user) | Boot-এ চালু

@step container-tools install ও image pull
#purpose
Podman, skopeo, buildah একসাথে পাওয়া এবং দরকারি image নামানো।
#config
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
#explain
- `skopeo inspect` → image না নামিয়েই port ইত্যাদি দেখা।
- Exam-এ registry ও login তথ্য task-এ দেওয়া থাকে।
#expected
`podman images`-এ httpd-24।

@step Persistent storage সহ container চালানো
#purpose
Container মুছলে ভেতরের data হারায়; host folder volume হিসেবে দিলে data থাকে। SELinux-এর জন্য `:Z` জরুরি।
#config
[[term title="server1 - run the container"]]
[student@server1 ~]$ mkdir ~/web && echo "Hello from a Podman container" > ~/web/index.html
[student@server1 ~]$ podman run -d --name web -p 8080:8080 -v ~/web:/var/www/html:Z -e TZ=Asia/Dhaka registry.access.redhat.com/ubi9/httpd-24
3f6b1c2d9e8a7f6e5d4c3b2a1908f7e6d5c4b3a2918273645f6e7d8c9b0a1f2e
[student@server1 ~]$ podman ps
CONTAINER ID  IMAGE                                            STATUS        PORTS                   NAMES
3f6b1c2d9e8a  registry.access.redhat.com/ubi9/httpd-24:latest  Up 8 seconds  0.0.0.0:8080->8080/tcp  web
[student@server1 ~]$ curl http://localhost:8080
Hello from a Podman container
[[/term]]
#explain
- `-d` background, `--name` নাম, `-p host:container` port।
- `-v ~/web:/var/www/html:Z` → host folder container-এ; `:Z` SELinux label বদলে দেয় যাতে container পড়তে পারে।
- `-e` → environment variable।
- Rootless container 1024-এর নিচের port খুলতে পারে না; তাই UBI httpd 8080 ব্যবহার করে।
#expected
curl-এ website-এর লেখা।

@step Container manage করা
#purpose
Container-এর অবস্থা দেখা, ভেতরে command চালানো ও log পড়া।
#config
[[term title="server1 - manage containers"]]
[student@server1 ~]$ podman logs web | tail -1
[Mon Dec 01 12:10:14.118 2026] [core:notice] [pid 1] AH00094: Command line: 'httpd -D FOREGROUND'
[student@server1 ~]$ podman exec -it web cat /etc/redhat-release
Red Hat Enterprise Linux release 9.4 (Plow)
[student@server1 ~]$ podman inspect web --format '{{.State.Status}}'
running
[student@server1 ~]$ podman stop web && podman start web
[[/term]]
#explain
`logs`, `exec`, `inspect`, `stop/start` → প্রতিদিনের container কাজ।
#expected
Container running।

@step Container-কে user systemd service বানানো
#purpose
Systemd service হলে container crash-এ restart হয় এবং boot-এ চালু হয়।
#config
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
#explain
- `--new` → প্রতিবার service start-এ নতুন container তৈরি, তাই হাতে চালানো container মুছে ফেলতে হয়।
- `~/.config/systemd/user` → user service-এর জায়গা।
> warn: `systemctl --user` আসল login থেকে চালান (`ssh student@localhost`)। `su - student` দিয়ে প্রায়ই "Failed to connect to bus" error আসে।
#expected
Service active এবং container আবার চলছে।

@step Boot-এ চালু হওয়ার জন্য linger
#purpose
Normal user logout করলে তার service বন্ধ হয়। Linger চালু করলে user login না করলেও boot-এ service চালু হয়।
#config
[[term title="server1 - enable lingering"]]
[root@server1 ~]# loginctl enable-linger student
[root@server1 ~]# loginctl show-user student | grep Linger
Linger=yes
[[/term]]
#explain
এটা ছাড়া reboot-এর পরে website চালু হবে না যতক্ষণ না student login করে, exam-এ fail।
> tip: নতুন RHEL 9-এ **Quadlet**-ও আছে: `~/.config/containers/systemd/web.container` নামে ছোট file থেকে systemd নিজে service বানায়। `podman generate systemd` এখনো কাজ করে এবং বেশিরভাগ exam প্রস্তুতিতে এটাই ব্যবহার হয়।
#expected
Linger=yes।

@verify
[[term title="server1 - reboot test"]]
[root@server1 ~]# reboot
[root@server1 ~]# curl http://localhost:8080
Hello from a Podman container
[root@server1 ~]# ls -Z /home/student/web/index.html
system_u:object_r:container_file_t:s0:c123,c456 /home/student/web/index.html
[[/term]]
- Reboot-এর পরে কেউ login না করেও website চলে।
- File-এর label `container_file_t` (`:Z`-এর ফল)।
- `~/web/index.html` বদলালে website-এও বদলায় (persistent storage)।

**Lab সফল যদি:** rootless container reboot-এর পরে নিজে থেকে চালু এবং data host folder-এ থাকে।

@trouble
Problem | Possible Cause | Solution
Container file পড়তে পারে না (403) | `:Z` দেওয়া হয়নি | `-v ~/web:/var/www/html:Z`
"Failed to connect to bus" | `su` দিয়ে login | `ssh student@localhost`
Reboot-এ চালু হয় না | Linger বন্ধ বা service enable নয় | `loginctl enable-linger student`; `--user enable`
Port bind error | 1024-এর নিচে port | 8080-এর মতো উঁচু port
Service start fail, নাম conflict | হাতে চালানো container রয়ে গেছে | `podman rm web` তারপর service start

@summary
আমরা container-tools install করে image খুঁজে pull করেছি, port, environment ও `:Z` volume সহ rootless container চালিয়েছি, logs/exec/inspect দিয়ে manage করেছি, `podman generate systemd` দিয়ে user service বানিয়েছি এবং linger চালু করে boot-এ চালু হওয়া নিশ্চিত করেছি।

@outcomes
- Podman দিয়ে rootless container চালাতে পারবেন
- Persistent storage ও SELinux label বুঝবেন
- Container-কে systemd service বানাতে পারবেন
- Reboot-এর পরে container চালু রাখার ব্যবস্থা করতে পারবেন

@practice
- natasha হিসেবে MariaDB container চালান `-e MYSQL_ROOT_PASSWORD` ও ~/db volume দিয়ে।
- সেটা boot-এ চালু হওয়ার ব্যবস্থা করে reboot test করুন।
- Containerfile লিখে `podman build -t myimage .` দিয়ে নিজের image বানান।

@seo
description: RHCSA Podman container বাংলায় step-by-step: rootless container, persistent volume :Z, podman generate systemd, systemctl --user ও loginctl enable-linger। RHEL 9 lab।
keywords: Podman RHCSA, rootless container, podman generate systemd, persistent storage, enable-linger, Podman বাংলা
LAB,
];
