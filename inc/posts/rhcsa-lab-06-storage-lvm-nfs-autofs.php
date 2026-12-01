<?php
return [
    'title'   => 'RHCSA Lab 6: Storage: partitions, LVM, swap, NFS and autofs',
    'cat'     => 'rhcsa',
    'date'    => '2026-12-01 09:06',
    'level'   => 'Intermediate',
    'time'    => '75 min lab',
    'image'   => '/images/blog/rhcsa/rhcsa-lab-06.svg',
    'summary' => 'Create GPT partitions, build and extend LVM volumes with a set extent size, add swap, mount everything permanently by UUID, mount NFS shares and set up autofs home directories.',
    'body'    => <<<'HTML'
<p class="lead">Storage is the highest-value part of the RHCSA and the easiest place to lose the whole exam: a typo in /etc/fstab can stop the machine from booting, and then nothing is graded. Work slowly, and always test with <code>mount -a</code> before rebooting.</p>

<figure class="lab-fig"><img src="/images/blog/rhcsa/rhcsa-lvm-layers.svg" alt="LVM layers: physical volumes, volume group, logical volumes, file systems" loading="lazy"><figcaption>How LVM fits together: disks become physical volumes, pooled into a volume group, carved into logical volumes that hold file systems.</figcaption></figure>

<h2>Step 1: Look before you touch</h2>
[[term title="server1 - current disks"]]
[root@server1 ~]# lsblk
NAME          MAJ:MIN RM  SIZE RO TYPE MOUNTPOINTS
vda           252:0    0   20G  0 disk
├─vda1        252:1    0    1G  0 part /boot
└─vda2        252:2    0   19G  0 part
  ├─rhel-root 253:0    0   17G  0 lvm  /
  └─rhel-swap 253:1    0    2G  0 lvm  [SWAP]
vdb           252:16   0    5G  0 disk
vdc           252:32   0    5G  0 disk
[[/term]]

<h2>Step 2: Partitions with parted</h2>
<div class="tip"><strong>Task:</strong> Create a volume group <em>datavg</em> with a physical extent size of 16 MiB. Create a logical volume <em>datalv</em> of 50 extents, format it xfs and mount it permanently on /data.</div>
[[term title="server1 - GPT partitions"]]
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
<p>Leave free space on the disk; later tasks often ask for another partition. <code>fdisk</code> works too if you prefer interactive mode.</p>

<h2>Step 3: LVM</h2>
[[term title="server1 - PV, VG and LV"]]
[root@server1 ~]# pvcreate /dev/vdb1
  Physical volume "/dev/vdb1" successfully created.
[root@server1 ~]# vgcreate -s 16M datavg /dev/vdb1
  Volume group "datavg" successfully created
[root@server1 ~]# lvcreate -n datalv -l 50 datavg
  Logical volume "datalv" created.
[root@server1 ~]# lvs datavg
  LV     VG     Attr       LSize   Pool Origin Data%  Meta%  Move Log Cpy%Sync Convert
  datalv datavg -wi-a----- 800.00m
[root@server1 ~]# mkfs.xfs /dev/datavg/datalv
[root@server1 ~]# mkdir /data
[[/term]]
<p>50 extents × 16 MiB = 800 MiB. Use <code>-l</code> (small L) for extents and <code>-L</code> for a size such as <code>-L 800M</code>.</p>

<h2>Step 4: Mount permanently with UUID</h2>
[[term title="server1 - fstab"]]
[root@server1 ~]# blkid /dev/datavg/datalv
/dev/datavg/datalv: UUID="9d3c1a7e-5b2f-4e8a-9c61-2f0e7d1c9b33" TYPE="xfs"
[root@server1 ~]# echo 'UUID=9d3c1a7e-5b2f-4e8a-9c61-2f0e7d1c9b33 /data xfs defaults 0 0' >> /etc/fstab
[root@server1 ~]# systemctl daemon-reload
[root@server1 ~]# mount -a
[root@server1 ~]# findmnt /data
TARGET SOURCE                    FSTYPE OPTIONS
/data  /dev/mapper/datavg-datalv xfs    rw,relatime,seclabel,attr2,inode64,logbufs=8,logbsize=32k
[[/term]]
<div class="warn"><code>mount -a</code> must return silently. If it prints an error, fix /etc/fstab <strong>before</strong> any reboot. Using the device path <code>/dev/datavg/datalv</code> instead of the UUID is also accepted for LVM.</div>

<h2>Step 5: Extend a logical volume</h2>
<div class="tip"><strong>Task:</strong> Resize <em>datalv</em> to 1000 MiB without losing data. A size between 950 and 1050 MiB is accepted.</div>
[[term title="server1 - grow the LV and file system"]]
[root@server1 ~]# vgs datavg
  VG     #PV #LV #SN Attr   VSize  VFree
  datavg   1   1   0 wz--n- <3.00g <2.22g
[root@server1 ~]# lvextend -r -L 1000M /dev/datavg/datalv
  Rounding size to boundary between physical extents: 1008.00 MiB.
  Size of logical volume datavg/datalv changed from 800.00 MiB (50 extents) to 1008.00 MiB (63 extents).
  Logical volume datavg/datalv successfully resized.
meta-data=/dev/mapper/datavg-datalv isize=512    agcount=4, agsize=51200 blks
data blocks changed from 204800 to 258048
[root@server1 ~]# df -h /data
Filesystem                 Size  Used Avail Use% Mounted on
/dev/mapper/datavg-datalv  1003M   39M  965M   4% /data
[[/term]]
<p><code>-r</code> grows the file system in the same step. If the VG is full, add a disk first: <code>pvcreate /dev/vdc1</code> and <code>vgextend datavg /dev/vdc1</code>. XFS can grow but cannot shrink.</p>

<h2>Step 6: Swap</h2>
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

<h2>Step 7: Mount an NFS share</h2>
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

<h2>Step 8: autofs home directories</h2>
<div class="tip"><strong>Task:</strong> User <em>remoteuser</em>'s home is /rhome/remoteuser, exported from server2:/rhome/remoteuser. Mount it automatically when the user logs in, read-write.</div>
[[term title="server1 - autofs"]]
[root@server1 ~]# dnf install -y autofs
[root@server1 ~]# echo '/rhome /etc/auto.rhome' > /etc/auto.master.d/rhome.autofs
[root@server1 ~]# echo '* -rw,sync server2.lab.example.com:/rhome/&' > /etc/auto.rhome
[root@server1 ~]# systemctl enable --now autofs
[root@server1 ~]# su - remoteuser -c 'pwd; df -h . | tail -1'
/rhome/remoteuser
server2.lab.example.com:/rhome/remoteuser   17G  2.3G   15G  14% /rhome/remoteuser
[[/term]]
<p>The <code>*</code> and <code>&amp;</code> mean "any name" and "the same name", so every user under /rhome works with one line. The /rhome folder looks empty until someone accesses it; that is normal.</p>

<h2>Practice tasks</h2>
<ul class="checklist">
  <li>Create VG <em>myvg</em> with 8 MiB extents and LV <em>mylv</em> of 60 extents, formatted ext4 on /mnt/mylv.</li>
  <li>Extend it by 200 MiB, then reboot and check it is still mounted.</li>
  <li>Add a 512 MiB swap partition that is active after reboot.</li>
</ul>
HTML,
];
