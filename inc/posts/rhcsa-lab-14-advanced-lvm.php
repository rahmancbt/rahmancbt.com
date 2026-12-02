<?php
return [
    'title'   => 'RHCSA Lab 14: Advanced LVM – Extend, Reduce ও Mount by UUID/Label (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-04 10:14',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-14.svg',
    'diagram' => false,
    'summary' => 'LVM আরও গভীরে: volume group-এ নতুন disk যোগ (vgextend), logical volume বাড়ানো/কমানো (lvextend -r / lvreduce -r), filesystem resize, এবং UUID/label দিয়ে persistent mount (/etc/fstab) – reboot-এ টিকে থাকা storage।',
    'lab'     => <<<'LAB'
@overview
Lab 6-এ LVM তৈরি করেছিলাম; এখানে চলমান volume বাড়ানো/কমানো ও নিরাপদে mount – exam-এ প্রায়ই "datalv-কে ২৫০ MiB বড় করুন" টাইপ task আসে।

@scenario
datavg-এ জায়গা কম; নতুন disk যোগ করে datalv বড় করবেন, একটা log volume ছোট করবেন এবং সব UUID দিয়ে fstab-এ mount করবেন।

@objectives
- vgextend দিয়ে VG বড়
- lvextend -r দিয়ে LV + filesystem বড়
- lvreduce -r দিয়ে LV ছোট (ext4)
- UUID/label দিয়ে mount
- fstab যাচাই

@requirements
- RHEL 9 server1, অতিরিক্ত disk (/dev/vdb, /dev/vdc)
- Lab 6-এর datavg/datalv

@topology
PV (/dev/vdb1, /dev/vdc1) → VG datavg → LV datalv (xfs), loglv (ext4) → mount।

@table
Task | Command
VG বড় | vgextend datavg /dev/vdc1
LV বড় | lvextend -r -L +500M /dev/datavg/datalv
LV ছোট (ext4) | lvreduce -r -L -200M /dev/datavg/loglv
Mount | UUID=... in /etc/fstab

@step নতুন disk ও vgextend
#purpose
VG-তে জায়গা না থাকলে LV বাড়ানো যায় না; নতুন PV যোগ করতে হয়।
#config
[[term title="server1 - add PV"]]
[root@server1 ~]# parted -s /dev/vdc mklabel gpt mkpart data 1MiB 2GiB set 1 lvm on
[root@server1 ~]# pvcreate /dev/vdc1
  Physical volume "/dev/vdc1" successfully created.
[root@server1 ~]# vgextend datavg /dev/vdc1
  Volume group "datavg" successfully extended
[root@server1 ~]# vgs datavg
  VG     #PV #LV #SN Attr   VSize  VFree
  datavg   2   2   0 wz--n- <3.98g <2.50g
[[/term]]
#explain
- partition-এ `lvm` flag → PV হওয়ার উপযুক্ত।
- `vgextend` নতুন PV-কে VG-তে যোগ করে VFree বাড়ায়।
#expected
VFree বেড়েছে।

@step lvextend দিয়ে LV + filesystem বড়
#purpose
Volume ও তার উপরের filesystem একসাথে বড় করা।
#config
[[term title="server1 - extend LV"]]
[root@server1 ~]# lvextend -r -L +500M /dev/datavg/datalv
  Size of logical volume datavg/datalv changed ...
  meta-data ... resized
[root@server1 ~]# df -h /data
Filesystem                   Size  Used Avail Use% Mounted on
/dev/mapper/datavg-datalv    1.0G   40M  985M   4% /data
[[/term]]
#explain
- `-r` (--resizefs) → LV বড় করার সাথে filesystem-ও resize (xfs_growfs/resize2fs নিজে চালায়)।
- `-L +500M` যোগ করে; `-L 1G` নির্দিষ্ট আকার; `-l +100%FREE` সব free।
#expected
/data বড় হয়েছে।

@step lvreduce দিয়ে LV ছোট (ext4)
#purpose
ext4 ছোট করা যায় (xfs যায় না – মনে রাখুন)।
#config
[[term title="server1 - reduce LV"]]
[root@server1 ~]# lvreduce -r -L -200M /dev/datavg/loglv
  Do you want to unmount "/logs"? [Y|n] y
  ...
  Size of logical volume datavg/loglv changed ...
[[/term]]
#explain
- `-r` → filesystem আগে ছোট করে তারপর LV।
- **xfs ছোট করা যায় না**; শুধু বড়। ছোট করা শুধু ext4-এ (exam-এ সতর্ক থাকুন)।
#expected
loglv ছোট হয়েছে।

@step UUID দিয়ে persistent mount
#purpose
Device নাম বদলাতে পারে; UUID স্থায়ী, তাই fstab-এ UUID ব্যবহার করুন।
#config
[[term title="server1 - fstab by UUID"]]
[root@server1 ~]# blkid /dev/datavg/datalv
/dev/datavg/datalv: UUID="a1b2c3d4-..." TYPE="xfs"
[root@server1 ~]# vi /etc/fstab
UUID=a1b2c3d4-...  /data  xfs  defaults  0 0
[root@server1 ~]# systemctl daemon-reload
[root@server1 ~]# umount /data && mount -a && findmnt /data
[[/term]]
#explain
- `blkid` → UUID; fstab-এ `UUID=...`।
- `mount -a` fstab-এর সব mount করে; `daemon-reload` systemd-কে fstab পুনঃপড়ায়।
- **ভুল fstab reboot আটকাতে পারে** – তাই `mount -a` দিয়ে আগে test করুন।
#expected
mount -a error ছাড়া কাজ করে।

@verify
[[term title="server1 - verify"]]
[root@server1 ~]# lvs; findmnt /data /logs
[root@server1 ~]# mount -a && echo "fstab OK"
fstab OK
[[/term]]
**Lab সফল যদি:** LV বড়/ছোট হয়েছে এবং UUID দিয়ে mount reboot-safe।

@trouble
Problem | Possible Cause | Solution
lvextend "insufficient free" | VG-তে জায়গা নেই | vgextend করুন
xfs reduce fail | xfs ছোট হয় না | শুধু বড় করুন / ext4
mount -a fails | fstab-এ ভুল UUID | blkid মিলিয়ে ঠিক করুন
Reboot আটকায় | fstab ভুল | emergency mode-এ fstab ঠিক

@summary
vgextend দিয়ে VG বড়, lvextend -r দিয়ে LV+fs বড়, lvreduce -r দিয়ে ext4 ছোট এবং UUID দিয়ে persistent mount শিখলাম – reboot-এ টিকে থাকা storage ব্যবস্থাপনা।

@outcomes
- VG-তে নতুন disk যোগ করতে পারবেন
- LV ও filesystem resize করতে পারবেন
- UUID দিয়ে নিরাপদে mount করবেন

@practice
- datalv-কে VG-র সব free জায়গা দিয়ে বড় করুন (`-l +100%FREE`)।
- একটা ext4 LV ১০০ MiB ছোট করুন।
- label দিয়ে (`xfs_admin -L`) mount করে দেখুন।

@seo
description: RHCSA Lab 14 বাংলায়: advanced LVM, vgextend, lvextend -r, lvreduce, filesystem resize ও UUID দিয়ে persistent mount – RHEL 9 EX200 storage।
keywords: lvm extend reduce bangla, lvextend lvreduce, mount uuid fstab, rhcsa storage, rhel 9 lvm, ex200
LAB,
];
