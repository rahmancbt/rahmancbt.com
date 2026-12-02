<?php
return [
    'title'   => 'RHCSA Lab 19: Advanced Podman – Image, Registry, Volume, Environment ও Systemd Auto-start',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:19',
    'level'   => 'Intermediate to advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-19.svg',
    'diagram' => false,
    'summary' => 'Podman আরও গভীরে: registry login ও image pull/search, environment variable ও port mapping সহ container চালানো, named volume ও bind mount (:Z), এবং rootless container-কে systemd service বানিয়ে boot-এ auto-start (loginctl enable-linger) – exam-এর container objective।',
    'lab'     => <<<'LAB'
@overview
Lab 9-এ rootless container-এর ভিত্তি করেছি; এখানে registry, image, volume, env ও systemd auto-start – container objective সম্পূর্ণ করা।

@scenario
student user রেজিস্ট্রি থেকে একটা database image নিয়ে, environment variable ও persistent volume সহ চালাবে এবং reboot-এ auto-start করাবে।

@objectives
- Registry login ও image pull/search
- Env variable ও port mapping
- Named volume ও bind mount (:Z)
- generate systemd + enable-linger
- Image ব্যবস্থাপনা

@requirements
- RHEL 9 server1, container-tools, student user

@topology
Registry → podman pull → container (env, volume, port) → systemd user service (boot auto-start)।

@table
Task | Command
Login | podman login registry.lab.example.com
Pull | podman pull ubi9/httpd-24
Run | podman run -d -e VAR=val -p 8080:8080 -v data:/path:Z
Auto-start | generate systemd + enable-linger

@step Registry ও image
#purpose
Image খুঁজে নামানো ও তালিকা।
#config
[[term title="server1 - images"]]
[student@server1 ~]$ podman login registry.lab.example.com
Username: student
Login Succeeded!
[student@server1 ~]$ podman search ubi9/httpd
[student@server1 ~]$ podman pull registry.access.redhat.com/ubi9/httpd-24
[student@server1 ~]$ podman images
REPOSITORY                     TAG   IMAGE ID   SIZE
registry.access.redhat.com/ubi9/httpd-24  latest ...  ...
[[/term]]
#explain
- `podman login` credential `~/.config/containers/auth.json`-এ রাখে।
- `search`/`pull`/`images` – image জীবনচক্র।
#expected
Image নামানো ও তালিকায়।

@step Env, port ও volume
#purpose
Container-কে data ও config দেওয়া, বাইরে থেকে access।
#config
[[term title="server1 - run with volume"]]
[student@server1 ~]$ mkdir -p ~/web
[student@server1 ~]$ echo "Hello RHCSA" > ~/web/index.html
[student@server1 ~]$ podman run -d --name web -p 8080:8080 \
  -e HTTPD_SERVER_NAME=server1 \
  -v ~/web:/var/www/html:Z \
  ubi9/httpd-24
[student@server1 ~]$ curl -s http://localhost:8080/
Hello RHCSA
[[/term]]
#explain
- `-e` → environment variable; `-p host:container` → port mapping।
- **`:Z`** → bind mount-এ SELinux label ঠিক করে (এটা ভুললে permission denied – exam-এ মনে রাখুন)।
- Named volume: `-v webdata:/var/www/html:Z` (podman managed)।
#expected
Container চলছে, curl উত্তর দেয়।

@step Systemd auto-start
#purpose
Reboot-এ container নিজে থেকে চালু – exam-এ প্রায় নিশ্চিত।
#config
[[term title="server1 - systemd user service"]]
[student@server1 ~]$ mkdir -p ~/.config/systemd/user
[student@server1 ~]$ cd ~/.config/systemd/user
[student@server1 ~]$ podman generate systemd --name web --files --new
/home/student/.config/systemd/user/container-web.service
[student@server1 ~]$ systemctl --user daemon-reload
[student@server1 ~]$ systemctl --user enable --now container-web.service
[root@server1 ~]# loginctl enable-linger student
[[/term]]
#explain
- `generate systemd --new` → pull/run সহ unit বানায়।
- `systemctl --user enable` → ঐ user login-এ চালু।
- **`loginctl enable-linger`** → user login না করলেও (boot-এ) service চলে – না দিলে reboot-এ container উঠবে না।
#expected
Boot-এ container auto-start।

@step Image ব্যবস্থাপনা
#purpose
জায়গা ও version সামলানো।
#config
[[term title="server1 - manage"]]
[student@server1 ~]$ podman ps --format "{{.Names}} {{.Status}}"
web Up 3 minutes
[student@server1 ~]$ podman stop web; podman rm web
[student@server1 ~]$ podman rmi ubi9/httpd-24
[student@server1 ~]$ podman image prune -f
[[/term]]
#explain
`ps`/`stop`/`rm`/`rmi`/`prune` – container ও image জীবনচক্র।
#expected
Container/image ঠিকভাবে সরানো যায়।

@verify
[[term title="server1 - verify after reboot"]]
[student@server1 ~]$ systemctl --user is-enabled container-web.service
enabled
[student@server1 ~]$ curl -s http://localhost:8080/ | head -1
Hello RHCSA
[[/term]]
**Lab সফল যদি:** reboot-এর পরেও container চলে ও volume-এর data থাকে।

@trouble
Problem | Possible Cause | Solution
Volume-এ permission denied | `:Z` বাদ | `-v path:dest:Z`
Reboot-এ container নেই | linger নেই | `loginctl enable-linger <user>`
generate systemd খালি | `--new` বাদ | `--files --new`
pull fail | login/registry ভুল | `podman login`, registry নাম

@summary
Registry/image, env+port+volume (:Z), generate systemd ও enable-linger দিয়ে rootless container চালানো ও auto-start শিখলাম – RHCSA container objective সম্পূর্ণ।

@outcomes
- Registry থেকে image নিয়ে container চালাতে পারবেন
- Persistent volume ও env দিতে পারবেন
- Container-কে boot-এ auto-start করাবেন

@practice
- একটা postgres container env+volume সহ চালান।
- সেটিকে systemd service বানিয়ে enable-linger দিন।
- reboot করে data ও container টিকে আছে কিনা দেখুন।

@seo
description: RHCSA Lab 19 বাংলায়: advanced Podman, registry login, image, volume (:Z), environment, generate systemd ও enable-linger auto-start – RHEL 9 EX200 containers।
keywords: podman bangla, podman volume Z, generate systemd, enable-linger, rootless container, rhcsa container, ex200
LAB,
];
