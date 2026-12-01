<?php
return [
    'title'   => 'AWS Cloud Lab 6: EC2 গভীরে – Key Pair, User-data Bootstrap, EBS Volume, Snapshot, AMI ও Elastic IP',
    'cat'     => 'aws',
    'date'    => '2026-11-16',
    'level'   => 'Beginner to intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/aws-lab-06-ec2-ami-ebs-snapshots.svg',
    'summary' => 'EC2 instance type ও pricing, key pair ও SSH, user-data দিয়ে boot-এ স্বয়ংক্রিয় setup, extra EBS volume যোগ ও mount, snapshot ও lifecycle backup, নিজের golden AMI তৈরি এবং Elastic IP – সব AWS CLI দিয়ে।',
    'lab'     => <<<'LAB'
@overview
Lab 1-এ একটা EC2 web server চালিয়েছিলাম। এখন EC2-র গভীরে: কীভাবে একটা server reproducible ও টেকসই করা যায় – **user-data** দিয়ে স্বয়ংক্রিয় setup, **EBS** দিয়ে আলাদা data disk, **snapshot** দিয়ে backup, **AMI** দিয়ে golden image যা থেকে এক click-এ নতুন server।

EC2 ধারণা | কী
Instance type | CPU/RAM-এর আকার (t3.micro, m5.large…)
AMI | server-এর template (OS + software)
Key pair | SSH-এর public/private key
EBS | network disk (gp3), instance মুছলেও থাকতে পারে
Snapshot | EBS-এর incremental backup (S3-এ)
Elastic IP | স্থির public IP

@scenario
GreenLeaf-এর web server বানাব এমনভাবে যে (১) boot হলেই nginx চালু, (২) website-এর data আলাদা disk-এ (reinstall-এ হারাবে না), (৩) প্রতিদিন backup, (৪) একই setup-এর নতুন server এক click-এ, (৫) IP কখনো বদলাবে না।

@objectives
- Instance type ও pricing model
- Key pair তৈরি ও SSH
- Security group (web + SSH)
- User-data bootstrap script
- Extra EBS volume attach, format, mount, fstab
- Snapshot ও Data Lifecycle Manager
- Golden AMI তৈরি ও launch
- Elastic IP

@requirements
- Lab 4 (IAM role ec2-s3-read), Lab 5 (CLI)
- একটা VPC/subnet (default চলবে, বা Lab 2-এর)
- SSH client

@topology
AMI → EC2 (user-data) + EBS data volume → snapshot; Elastic IP → Internet। (উপরের diagram)

@table
Item | Value
Instance | t3.micro, Amazon Linux 2023
Key pair | greenleaf-key
Security group | web-sg (22 from my IP, 80/443 from all)
Root volume | 8 GB gp3
Data volume | 20 GB gp3 → /dev/xvdf → /data
Elastic IP | web01-এ লাগানো

@step Key pair ও security group
#purpose
SSH-এর জন্য key, এবং কোন port খোলা তা নিয়ন্ত্রণ।
#config
[[term title="Key pair and security group"]]
$ aws ec2 create-key-pair --key-name greenleaf-key \
    --query "KeyMaterial" --output text > greenleaf-key.pem
$ chmod 400 greenleaf-key.pem
$ aws ec2 create-security-group --group-name web-sg \
    --description "web + ssh" --vpc-id vpc-xxxx
$ MYIP=$(curl -s https://checkip.amazonaws.com)
$ aws ec2 authorize-security-group-ingress --group-id sg-xxxx \
    --protocol tcp --port 22 --cidr ${MYIP}/32
$ aws ec2 authorize-security-group-ingress --group-id sg-xxxx \
    --protocol tcp --port 80 --cidr 0.0.0.0/0
[[/term]]
#explain
SSH শুধু নিজের IP থেকে (`/32`); web সবার জন্য। Private key `.pem` কাউকে দেবেন না, git-এ রাখবেন না।
#expected
Key pair ও web-sg তৈরি।

@step User-data bootstrap
#purpose
Boot-এ স্বয়ংক্রিয়ভাবে software install – হাতে SSH করে setup করার দরকার নেই।
#config
`user-data.sh`:
<pre class="code"><code>#!/bin/bash
dnf -y update
dnf -y install nginx
systemctl enable --now nginx
TOKEN=$(curl -s -X PUT "http://169.254.169.254/latest/api/token" -H "X-aws-ec2-metadata-token-ttl-seconds: 60")
IID=$(curl -s -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/instance-id)
echo "&lt;h1&gt;GreenLeaf Organic — $IID&lt;/h1&gt;" &gt; /usr/share/nginx/html/index.html</code></pre>
[[term title="Launch with user-data and IAM role"]]
$ aws ec2 run-instances --image-id ami-0abcd1234 --instance-type t3.micro \
    --key-name greenleaf-key --security-group-ids sg-xxxx --subnet-id subnet-xxxx \
    --iam-instance-profile Name=ec2-s3-read \
    --user-data file://user-data.sh \
    --tag-specifications 'ResourceType=instance,Tags=[{Key=Name,Value=web01}]'
[[/term]]
#explain
User-data **প্রথম boot-এ একবার** root হিসেবে চলে। IMDSv2 (token) ব্যবহার করুন। IAM role দেওয়ায় server থেকে key ছাড়াই `aws s3` কাজ করে (Lab 4)।
#expected
`http://<public-ip>`-এ nginx page।

@step Extra EBS volume: attach, format, mount
#purpose
Website data root disk-এ না রেখে আলাদা volume-এ; instance terminate হলেও (data volume রাখলে) data থাকে।
#config
[[term title="Create and attach a 20 GB gp3 volume"]]
$ aws ec2 create-volume --availability-zone ap-south-1a \
    --size 20 --volume-type gp3 \
    --tag-specifications 'ResourceType=volume,Tags=[{Key=Name,Value=web01-data}]'
$ aws ec2 attach-volume --volume-id vol-xxxx --instance-id i-xxxx --device /dev/xvdf
[[/term]]
[[term title="On the instance: format and mount"]]
$ sudo mkfs -t xfs /dev/xvdf
$ sudo mkdir /data
$ sudo mount /dev/xvdf /data
$ echo '/dev/xvdf /data xfs defaults,nofail 0 2' | sudo tee -a /etc/fstab
$ df -h /data
[[/term]]
#explain
- Volume ও instance **একই AZ**-এ হতে হবে।
- `/etc/fstab`-এ `nofail` দিলে volume না থাকলেও boot আটকায় না।
- নতুন server-এ data চাইলে: snapshot থেকে volume বানিয়ে attach।
#expected
`/data` 20 GB, reboot-এর পরেও mounted।

@step Snapshot ও lifecycle backup
#purpose
EBS-এর backup; incremental (শুধু পরিবর্তন)।
#config
[[term title="Manual snapshot"]]
$ aws ec2 create-snapshot --volume-id vol-xxxx \
    --description "web01-data 2026-11-16" \
    --tag-specifications 'ResourceType=snapshot,Tags=[{Key=Name,Value=web01-data-daily}]'
[[/term]]
স্বয়ংক্রিয়: **Data Lifecycle Manager** policy (console) – tag `Name=web01-data`-এর volume রোজ ০২:০০-এ snapshot, ৭ দিন রাখা।
#explain
Snapshot S3-এ থাকে (আপনি bucket দেখেন না), incremental তাই সস্তা। অন্য region-এ copy করলে disaster recovery।
#expected
Snapshot "completed"; DLM policy enabled।

@step Golden AMI তৈরি
#purpose
Configured server থেকে image, যাতে নতুন server-এ আবার setup না করতে হয় (Lab 8-এর Auto Scaling-এ লাগবে)।
#config
[[term title="Create an AMI from the running instance"]]
$ aws ec2 create-image --instance-id i-xxxx \
    --name "greenleaf-web-2026-11-16" --no-reboot \
    --description "nginx + app baked in"
$ aws ec2 describe-images --owners self \
    --query "Images[].[ImageId,Name,State]" --output table
[[/term]]
এই AMI থেকে নতুন instance:
[[term title="Launch from the golden AMI"]]
$ aws ec2 run-instances --image-id ami-NEW --instance-type t3.micro \
    --key-name greenleaf-key --security-group-ids sg-xxxx --subnet-id subnet-xxxx
[[/term]]
#explain
Best practice: AMI-তে software বেক করুন, user-data-তে শুধু environment-নির্দিষ্ট জিনিস (config, secret from SSM)। `--no-reboot` production-এ data consistency-র জন্য সতর্কভাবে।
#expected
নতুন instance nginx নিয়ে চালু হয় (user-data ছাড়াই)।

@step Elastic IP
#purpose
Instance stop/start-এ public IP বদলায়; Elastic IP স্থির।
#config
[[term title="Allocate and associate an Elastic IP"]]
$ aws ec2 allocate-address --domain vpc
$ aws ec2 associate-address --instance-id i-xxxx --allocation-id eipalloc-xxxx
[[/term]]
#explain
Elastic IP **চালু instance-এ লাগানো থাকলে ফ্রি**; কোনো instance-এ না লাগানো থাকলে টাকা লাগে (Lab 5)। আরও ভালো: DNS নাম (Lab 10) ব্যবহার, EIP কম।
#expected
IP instance stop/start-এও একই থাকে।

@verify
[[term title="Verify"]]
$ aws ec2 describe-instances --instance-ids i-xxxx \
    --query "Reservations[].Instances[].[InstanceId,State.Name,PublicIpAddress]" --output table
$ curl http://<elastic-ip>
$ aws ec2 describe-volumes --filters Name=attachment.instance-id,Values=i-xxxx \
    --query "Volumes[].[VolumeId,Size,Attachments[0].Device]" --output table
[[/term]]
- nginx page Elastic IP-তে খোলে।
- /data mounted, reboot-এও থাকে।
- Snapshot ও AMI self-owned তালিকায়।

@trouble
Problem | Cause | Fix
SSH timeout | SG-তে 22 নেই বা ভুল IP | my IP /32, key chmod 400
User-data চলেনি | syntax বা শুধু first boot | `/var/log/cloud-init-output.log`
Volume attach fail | ভিন্ন AZ | একই AZ-তে volume
Reboot-এ /data নেই | fstab নেই | fstab + nofail
IP বদলে গেছে | Elastic IP নেই | allocate + associate

@summary
Key pair ও SG দিয়ে EC2 launch করলাম, user-data দিয়ে boot bootstrap, আলাদা EBS volume mount, snapshot ও DLM backup, golden AMI তৈরি করে নতুন server এবং Elastic IP দিয়ে স্থির IP – সব CLI দিয়ে।

@outcomes
- Reproducible server (user-data + AMI) বানাতে পারবেন
- EBS volume ও snapshot পরিচালনা করতে পারবেন
- Golden AMI থেকে নতুন instance চালাতে পারবেন
- Instance lifecycle ও IP বুঝবেন

@practice
1. Snapshot থেকে নতুন volume বানিয়ে দ্বিতীয় instance-এ attach করুন।
2. User-data-তে S3 থেকে website টেনে আনুন (IAM role ব্যবহার করে)।
3. AMI অন্য region-এ copy করে সেখানে launch করুন।

@seo
description: AWS Cloud Lab 6 বাংলায়: EC2 key pair SSH, user-data bootstrap, EBS volume attach mount fstab, snapshot DLM backup, golden AMI ও Elastic IP – AWS CLI step-by-step।
keywords: AWS EC2 bangla, user-data bootstrap, EBS volume snapshot, golden AMI, elastic IP, EC2 CLI, AWS compute lab
LAB,
];
