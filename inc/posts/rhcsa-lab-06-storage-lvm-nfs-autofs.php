<?php
return [
    'title'   => 'RHCSA Lab 6: Linux Storage – Partition, LVM, Swap, NFS Mount ও autofs (RHEL 9)',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:06',
    'level'   => 'Intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-06.svg',
    'diagram' => false,
    'summary' => 'GPT partition, নির্দিষ্ট extent size-এ LVM তৈরি ও বড় করা, swap যোগ, UUID দিয়ে স্থায়ী mount, NFS share mount এবং autofs দিয়ে user-দের home directory।',
    'lab'     => <<<'LAB'
@overview
Storage RHCSA-র সবচেয়ে বেশি নম্বরের অংশ এবং পুরো exam হারানোর সবচেয়ে সহজ জায়গা: /etc/fstab-এ একটা ভুল machine-কে boot করতে দেয় না, তখন কিছুই grade হয় না। ধীরে কাজ করুন এবং reboot-এর আগে সবসময় `mount -a` দিয়ে test করুন।

<figure class="lab-fig"><img src="/images/blog/rhcsa/rhcsa-lvm-layers.svg" alt="LVM layers: physical volumes, volume group, logical volumes, file systems" loading="lazy"><figcaption>LVM কীভাবে কাজ করে: disk → physical volume → volume group → logical volume → file system।</figcaption></figure>

@scenario
Company-র server1-এ data রাখার জায়গা কম। নতুন দুটো 5 GB disk (vdb, vdc) যোগ করা হয়েছে। Admin-কে LVM দিয়ে /data বানাতে হবে যা পরে বড় করা যাবে, অতিরিক্ত swap দিতে হবে, file server (server2)-এর share mount করতে হবে, আর remote user-দের home directory তারা login করলেই নিজে থেকে mount হতে হবে।

@objectives
- `lsblk` দিয়ে disk দেখা ও parted দিয়ে GPT partition
- নির্দিষ্ট extent size-এ PV, VG ও LV তৈরি
- UUID দিয়ে /etc/fstab-এ স্থায়ী mount
- File system না হারিয়ে LV বড় করা
- Swap partition যোগ করা
- NFS share mount ও autofs configure করা

@requirements
- server1-এ দুটো খালি disk (vdb, vdc), প্রতিটা 5 GB
- server2-এ NFS export: /exports/share ও /rhome (practice-এর জন্য বানিয়ে নিন)
- `nfs-utils`, `autofs` package

@topology
server1-এর vdb → partition vdb1 (LVM) ও vdb2 (swap) → datavg → datalv → /data। server2:/exports/share → /mnt/share। server2:/rhome/remoteuser → autofs → /rhome/remoteuser।

@table
Item | Value | Mount point
Partition vdb1 | 1 MiB – 3 GiB, lvm flag | PV
Partition vdb2 | 3 GiB – 4 GiB, swap | swap
VG | datavg, extent 16 MiB | –
LV | datalv, 50 extents (800 MiB) → 1 GiB | /data (xfs)
NFS | server2:/exports/share | /mnt/share
autofs | server2:/rhome/* | /rhome/<user>

@step Disk দেখা ও partition তৈরি
#purpose
কোন disk খালি তা নিশ্চিত হয়ে partition বানানো। ভুল disk-এ কাজ করলে data হারাবে।
#config
[[term title="server1 - disks and GPT partitions"]]
[root@server1 ~]# lsblk
NAME          MAJ:MIN RM  SIZE RO TYPE MOUNTPOINTS
vda           252:0    0   20G  0 disk
├─vda1        252:1    0    1G  0 part /boot
└─vda2        252:2    0   19G  0 part
vdb           252:16   0    5G  0 disk
vdc           252:32   0    5G  0 disk
[root@server1 ~]# parted -s /dev/vdb mklabel gpt
[root@server1 ~]# parted -s /dev/vdb mkpart lvmpart 1MiB 3GiB
[root@server1 ~]# parted -s /dev/vdb set 1 lvm on
[root@server1 ~]# parted -s /dev/vdb mkpart swappart linux-swap 3GiB 4GiB
[root@server1 ~]# udevadm settle
[root@server1 ~]# parted /dev/vdb print
Number  Start   End     Size    File system     Name      Flags
 1      1049kB  3221MB  3220MB                  lvmpart   lvm
 2      3221MB  4295MB  1074MB  linux-swap(v1)  swappart  swap
[[/term]]
#explain
- `mklabel gpt` → নতুন partition table।
- `set 1 lvm on` → partition 1 LVM-এর জন্য চিহ্নিত।
- `udevadm settle` → kernel নতুন partition চিনে নেওয়া পর্যন্ত অপেক্ষা।
- Disk-এ ফাঁকা জায়গা রাখুন; পরের task-এ আরো partition লাগতে পারে।
#expected
vdb1 ও vdb2।

@step LVM তৈরি করা
#purpose
Exam task: "datavg volume group, physical extent 16 MiB; datalv logical volume, 50 extents; xfs; /data-তে স্থায়ী mount।"
#config
[[term title="server1 - PV, VG and LV"]]
[root@server1 ~]# pvcreate /dev/vdb1
  Physical volume "/dev/vdb1" successfully created.
[root@server1 ~]# vgcreate -s 16M datavg /dev/vdb1
  Volume group "datavg" successfully created
[root@server1 ~]# lvcreate -n datalv -l 50 datavg
  Logical volume "datalv" created.
[root@server1 ~]# lvs datavg
  LV     VG     Attr       LSize
  datalv datavg -wi-a----- 800.00m
[root@server1 ~]# mkfs.xfs /dev/datavg/datalv
[root@server1 ~]# mkdir /data
[[/term]]
#explain
- `-s 16M` → extent size; ৫০ × ১৬ MiB = ৮০০ MiB।
- `-l` (ছোট L) = extent সংখ্যা, `-L` (বড়) = size (যেমন `-L 800M`)।
#expected
datalv 800 MiB।

@step UUID দিয়ে স্থায়ী mount
#purpose
fstab-এ লিখলে reboot-এর পরেও mount থাকে। UUID device নাম বদলালেও ঠিক থাকে।
#config
[[term title="server1 - fstab"]]
[root@server1 ~]# blkid /dev/datavg/datalv
/dev/datavg/datalv: UUID="9d3c1a7e-5b2f-4e8a-9c61-2f0e7d1c9b33" TYPE="xfs"
[root@server1 ~]# echo 'UUID=9d3c1a7e-5b2f-4e8a-9c61-2f0e7d1c9b33 /data xfs defaults 0 0' >> /etc/fstab
[root@server1 ~]# systemctl daemon-reload
[root@server1 ~]# mount -a
[root@server1 ~]# findmnt /data
TARGET SOURCE                    FSTYPE OPTIONS
/data  /dev/mapper/datavg-datalv xfs    rw,relatime,seclabel,attr2,inode64
[[/term]]
#explain
fstab-এর ৬টা column: device, mount point, type, option, dump, fsck order।
> warn: `mount -a` কিছু না দেখালে ঠিক আছে। Error দেখালে **reboot-এর আগে** fstab ঠিক করুন। LVM-এর জন্য `/dev/datavg/datalv` path-ও গ্রহণযোগ্য।
#expected
findmnt-এ /data।

@step Data না হারিয়ে LV বড় করা
#purpose
Exam task: "datalv 1000 MiB করুন; 950–1050 MiB গ্রহণযোগ্য।"
#config
[[term title="server1 - grow the LV and file system"]]
[root@server1 ~]# vgs datavg
  VG     #PV #LV #SN Attr   VSize  VFree
  datavg   1   1   0 wz--n- <3.00g <2.22g
[root@server1 ~]# lvextend -r -L 1000M /dev/datavg/datalv
  Rounding size to boundary between physical extents: 1008.00 MiB.
  Logical volume datavg/datalv successfully resized.
[root@server1 ~]# df -h /data
Filesystem                 Size  Used Avail Use% Mounted on
/dev/mapper/datavg-datalv  1003M   39M  965M   4% /data
[[/term]]
#explain
- `-r` → LV-র সাথে file system-ও বড় করে (xfs_growfs/resize2fs নিজে চালায়)।
- VG-তে জায়গা না থাকলে: `pvcreate /dev/vdc1` → `vgextend datavg /dev/vdc1`।
- XFS বড় করা যায়, ছোট করা যায় না।
#expected
/data প্রায় 1 GiB, data অক্ষত।

@step Swap যোগ করা
#purpose
Memory কম পড়লে swap ব্যবহার হয়; exam-এ "X MiB swap যোগ করুন, boot-এ সক্রিয়"।
#config
[[term title="server1 - add 1 GiB swap"]]
[root@server1 ~]# mkswap /dev/vdb2
Setting up swapspace version 1, size = 1024 MiB (1073737728 bytes)
no label, UUID=6a1e2d3c-4b5f-4a6e-8d7c-9b0a1f2e3d4c
[root@server1 ~]# echo 'UUID=6a1e2d3c-4b5f-4a6e-8d7c-9b0a1f2e3d4c none swap defaults 0 0' >> /etc/fstab
[root@server1 ~]# swapon -a
[root@server1 ~]# swapon --show
NAME      TYPE      SIZE USED PRIO
/dev/dm-1 partition   2G   0B   -2
/dev/vdb2 partition 1024M  0B   -3
[[/term]]
#explain
Swap-এর mount point `none`, type `swap`। `swapon -a` fstab থেকে সব swap চালু করে, তাই fstab লাইনও test হয়ে যায়।
#expected
swapon তালিকায় vdb2।

@step NFS share mount করা
#purpose
File server-এর share স্থায়ীভাবে mount করা।
#config
[[term title="server1 - NFS"]]
[root@server1 ~]# dnf install -y nfs-utils
[root@server1 ~]# showmount -e server2.lab.example.com
Export list for server2.lab.example.com:
/exports/share *
/rhome         *
[root@server1 ~]# mkdir /mnt/share
[root@server1 ~]# echo 'server2.lab.example.com:/exports/share /mnt/share nfs defaults,_netdev 0 0' >> /etc/fstab
[root@server1 ~]# mount -a && df -h /mnt/share
Filesystem                              Size  Used Avail Use% Mounted on
server2.lab.example.com:/exports/share   17G  2.3G   15G  14% /mnt/share
[[/term]]
#explain
`_netdev` → network চালু হওয়ার পরে mount; boot আটকে যায় না।
#expected
df-এ NFS share।

@step autofs দিয়ে home directory
#purpose
Exam task: remoteuser-এর home server2:/rhome/remoteuser থেকে, login করলে নিজে থেকে read-write mount।
#config
[[term title="server1 - autofs"]]
[root@server1 ~]# dnf install -y autofs
[root@server1 ~]# echo '/rhome /etc/auto.rhome' > /etc/auto.master.d/rhome.autofs
[root@server1 ~]# echo '* -rw,sync server2.lab.example.com:/rhome/&' > /etc/auto.rhome
[root@server1 ~]# systemctl enable --now autofs
[[/term]]
#explain
- Master file: `/rhome` folder-এর নিয়ম /etc/auto.rhome-এ।
- `*` = যেকোনো নাম, `&` = একই নাম; এক লাইনে সব user।
- /rhome খালি দেখায় যতক্ষণ না কেউ access করে, এটা স্বাভাবিক।
#expected
autofs service active।

@verify
[[term title="server1 - verify (reboot করার পরেও)"]]
[root@server1 ~]# lvs datavg; findmnt -n /data
  LV     VG     Attr       LSize
  datalv datavg -wi-ao---- 1008.00m
/data /dev/mapper/datavg-datalv xfs rw,relatime,seclabel
[root@server1 ~]# swapon --show | grep vdb2
/dev/vdb2 partition 1024M  0B   -3
[root@server1 ~]# su - remoteuser -c 'pwd; df -h . | tail -1'
/rhome/remoteuser
server2.lab.example.com:/rhome/remoteuser   17G  2.3G   15G  14% /rhome/remoteuser
[[/term]]
**Lab সফল যদি:** reboot-এর পরে /data (~1 GiB), swap, /mnt/share সব mounted এবং remoteuser login-এ home পায়।

@trouble
Problem | Possible Cause | Solution
Reboot-এর পরে emergency mode | fstab-এ ভুল লাইন | Root password দিয়ে ঢুকে fstab ঠিক করুন, `mount -a`
"Insufficient free space" | VG-তে জায়গা নেই | `vgextend` দিয়ে নতুন PV
LV size ভুল | `-l` ও `-L` গুলিয়েছেন | extent হলে `-l`, MiB হলে `-L`
autofs home mount হয় না | Master বা map file-এর path ভুল | `systemctl restart autofs`; `journalctl -u autofs`
NFS boot-এ আটকায় | `_netdev` নেই | fstab option-এ `_netdev`

@summary
আমরা parted দিয়ে GPT partition, নির্দিষ্ট extent size-এ LVM তৈরি, UUID দিয়ে স্থায়ী mount, data না হারিয়ে LV বড় করা, swap যোগ, NFS mount এবং autofs দিয়ে home directory configure করেছি।

@outcomes
- Linux-এ disk partition ও LVM manage করতে পারবেন
- fstab নিরাপদে edit ও test করতে পারবেন
- Swap ও NFS configure করতে পারবেন
- autofs দিয়ে on-demand mount বানাতে পারবেন

@practice
- 8 MiB extent-এর myvg ও 60 extent-এর mylv বানিয়ে ext4-এ /mnt/mylv-তে mount করুন।
- এটা 200 MiB বাড়িয়ে reboot করে check করুন।
- 512 MiB-এর আরেকটা swap partition যোগ করুন।

@seo
description: RHCSA storage বাংলায় step-by-step: parted GPT partition, LVM pvcreate vgcreate lvcreate lvextend, swap, fstab UUID, NFS mount ও autofs। RHEL 9 lab।
keywords: RHCSA LVM, lvextend, Linux swap, fstab UUID, NFS mount, autofs, RHCSA বাংলা
LAB,
];
