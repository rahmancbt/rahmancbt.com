<?php
return [
    'title'   => 'AWS Cloud Lab 1: Amazon EC2-তে Web Server Launch করা (AWS CLI, Step-by-Step)',
    'cat'     => 'aws',
    'date'    => '2026-11-02',
    'level'   => 'Beginner',
    'time'    => '30 min lab',
    'image'   => '/images/blog/aws-ec2-web-server.svg',
    'summary' => 'Mumbai region-এ key pair ও security group তৈরি করে Amazon Linux 2023 EC2 instance চালু করা, nginx install করে প্রথম cloud web page খোলা এবং কাজ শেষে resource মুছে খরচ বন্ধ করা।',
    'lab'     => <<<'LAB'
@overview
**Amazon EC2** হলো ঘণ্টা হিসেবে ভাড়া নেওয়া virtual server। এই lab-এ আমরা বাংলাদেশের সবচেয়ে কাছের AWS region **Mumbai (ap-south-1)**-এ একটা web server চালু করব। Console দিয়েও করা যায়, কিন্তু AWS CLI দিয়ে করলে প্রতিটা step-এ ভেতরে কী হচ্ছে তা পরিষ্কার বোঝা যায়।

@scenario
একটা training center তাদের course-এর একটা simple landing page cloud-এ রাখতে চায়, নিজস্ব server না কিনে। খরচ কম রাখতে হবে, আর শুধু admin-এর IP থেকে server-এ SSH করা যাবে।

@objectives
- AWS CLI configure করা
- EC2 key pair তৈরি করা
- Security group দিয়ে instance-এর firewall বানানো
- Amazon Linux 2023 instance launch করা
- nginx install করে web page publish করা
- Resource মুছে খরচ বন্ধ করা

@requirements
- AWS account (root-এ MFA চালু, daily কাজের জন্য আলাদা IAM user)
- AWS CLI v2 installed, `aws configure` দিয়ে region `ap-south-1`
- Linux/macOS terminal বা Windows-এ Git Bash/WSL
- Billing alarm (Budgets) সেট করা

@topology
Your laptop → Internet → AWS ap-south-1 → default VPC → security group web-sg → EC2 instance web01।

@table
Resource | Value | Purpose
Region | ap-south-1 (Mumbai) | সবচেয়ে কম latency
Instance | web01, t3.micro | Small web server
AMI | Amazon Linux 2023 (latest) | OS
Key pair | training-key | SSH login
Security group | web-sg: 22 from your IP, 80 from all | Firewall

@step Key pair তৈরি করা
#purpose
EC2-তে password দিয়ে login হয় না; key pair দিয়ে SSH হয়। Private key শুধু একবার দেখানো হয়।
#config
[[term title="Your laptop - key pair"]]
$ aws ec2 create-key-pair --key-name training-key --key-type ed25519 --query KeyMaterial --output text > training-key.pem
$ chmod 400 training-key.pem
[[/term]]
#explain
- `--query KeyMaterial --output text` → শুধু private key অংশ file-এ save।
- `chmod 400` → শুধু আপনি পড়তে পারবেন; SSH এর কম permission-এ key গ্রহণ করে না।
#expected
`training-key.pem` file তৈরি হবে।

@step Security group তৈরি করা
#purpose
Security group হলো instance-এর firewall। SSH শুধু নিজের IP থেকে, web (80) সবার জন্য।
#config
[[term title="Your laptop - security group"]]
$ VPC=$(aws ec2 describe-vpcs --filters Name=isDefault,Values=true --query "Vpcs[0].VpcId" --output text)
$ SG=$(aws ec2 create-security-group --group-name web-sg --description "Web server" --vpc-id $VPC --query GroupId --output text)
$ MYIP=$(curl -s https://checkip.amazonaws.com)
$ aws ec2 authorize-security-group-ingress --group-id $SG --protocol tcp --port 22 --cidr $MYIP/32
$ aws ec2 authorize-security-group-ingress --group-id $SG --protocol tcp --port 80 --cidr 0.0.0.0/0
$ echo $SG
sg-0b7c2f6a1d94e3c58
[[/term]]
#explain
- প্রথম লাইন default VPC-র ID বের করে variable-এ রাখে।
- `$MYIP/32` → শুধু আপনার একটা public IP।
- `0.0.0.0/0` → সবার জন্য খোলা (website-এর জন্য ঠিক আছে, SSH-এর জন্য কখনো নয়)।
#expected
একটা security group ID (sg-...)।

@step EC2 instance launch করা
#purpose
Server চালু করা। AMI ID সরাসরি না লিখে SSM parameter ব্যবহার করলে সবসময় সর্বশেষ Amazon Linux 2023 পাওয়া যায়।
#config
[[term title="Your laptop - run-instances"]]
$ aws ec2 run-instances --image-id resolve:ssm:/aws/service/ami-amazon-linux-latest/al2023-ami-kernel-default-x86_64 --instance-type t3.micro --key-name training-key --security-group-ids $SG --associate-public-ip-address --tag-specifications 'ResourceType=instance,Tags=[{Key=Name,Value=web01}]' --query "Instances[0].InstanceId" --output text
i-0a12b34c56d78e90f
$ aws ec2 wait instance-running --instance-ids i-0a12b34c56d78e90f
$ aws ec2 describe-instances --instance-ids i-0a12b34c56d78e90f --query "Reservations[0].Instances[0].PublicIpAddress" --output text
13.233.10.25
[[/term]]
#explain
- `t3.micro` → ছোট ও সস্তা; account-এর free tier eligible type ব্যবহার করুন।
- `--associate-public-ip-address` → internet থেকে পৌঁছানোর জন্য public IP।
- `wait instance-running` → instance চালু না হওয়া পর্যন্ত অপেক্ষা।
#expected
Instance ID এবং public IP।

@step SSH করে nginx install করা
#purpose
Server-এ web server software বসানো ও প্রথম page তৈরি করা।
#config
[[term title="web01 - nginx"]]
$ ssh -i training-key.pem ec2-user@13.233.10.25
[ec2-user@ip-172-31-5-20 ~]$ sudo dnf install -y nginx
Complete!
[ec2-user@ip-172-31-5-20 ~]$ sudo systemctl enable --now nginx
[ec2-user@ip-172-31-5-20 ~]$ echo "<h1>Hello from web01 in Mumbai</h1>" | sudo tee /usr/share/nginx/html/index.html
[ec2-user@ip-172-31-5-20 ~]$ exit
[[/term]]
#explain
- Amazon Linux-এর default user `ec2-user`; Ubuntu-তে `ubuntu`।
- `systemctl enable --now` → এখনই চালু এবং reboot-এর পরেও চালু।
#expected
nginx চলবে এবং নতুন index page তৈরি হবে।

@step কাজ শেষে resource মুছে ফেলা
#purpose
Cloud-এ চালু রাখা প্রতিটা resource-এর জন্য টাকা লাগে। Lab শেষে মুছে ফেলা অভ্যাস করুন।
#config
[[term title="Your laptop - clean up"]]
$ aws ec2 terminate-instances --instance-ids i-0a12b34c56d78e90f
$ aws ec2 wait instance-terminated --instance-ids i-0a12b34c56d78e90f
$ aws ec2 delete-security-group --group-id $SG
[[/term]]
#explain
- **Stop** করলে compute খরচ বন্ধ, কিন্তু disk (EBS)-এর খরচ চলে।
- **Terminate** করলে instance ও তার root disk মুছে যায়।
#expected
Console-এ instance "terminated"।

@verify
[[term title="Your laptop - test"]]
$ curl -I http://13.233.10.25
HTTP/1.1 200 OK
Server: nginx/1.24.0
Content-Type: text/html
[[/term]]
- Browser-এ `http://13.233.10.25` → "Hello from web01 in Mumbai"।
- `ping` কাজ করবে না, কারণ security group-এ ICMP নেই; এটাই স্বাভাবিক।
- অন্য IP থেকে SSH → timeout (শুধু আপনার IP allowed)।

**Lab সফল যদি:** HTTP 200 পাওয়া যায় এবং শুধু আপনার IP থেকে SSH হয়।

@trouble
Problem | Possible Cause | Solution
SSH timeout | Security group-এ আপনার বর্তমান IP নেই | নতুন IP দিয়ে port 22 rule যোগ করুন
"Permissions are too open" | Key file permission | `chmod 400 training-key.pem`
Website খোলে না | Port 80 rule নেই বা nginx বন্ধ | Security group ও `systemctl status nginx`
"UnauthorizedOperation" | IAM user-এর EC2 permission নেই | IAM policy-তে EC2 অনুমতি দিন

@summary
আমরা AWS CLI দিয়ে key pair, নিজের IP-তে সীমিত SSH সহ security group আর Amazon Linux 2023 EC2 instance তৈরি করেছি, nginx install করে web page publish করেছি এবং কাজ শেষে সব resource মুছে খরচ বন্ধ করেছি।

@outcomes
- AWS CLI দিয়ে EC2 instance চালু করতে পারবেন
- Key pair ও security group-এর ভূমিকা বুঝবেন
- Cloud server-এ web server install করতে পারবেন
- Cloud খরচ নিয়ন্ত্রণের অভ্যাস তৈরি হবে

@practice
- Instance-এ Elastic IP যুক্ত করে restart-এর পরেও IP একই থাকে কিনা দেখুন।
- User data script দিয়ে launch-এর সময় nginx নিজে থেকে install করুন।
- Port 443 খুলে Let's Encrypt দিয়ে HTTPS চালু করুন (domain লাগবে)।

@seo
description: AWS EC2 web server launch বাংলায় step-by-step: AWS CLI, key pair, security group, Amazon Linux 2023, nginx ও cost cleanup। AWS cloud beginner lab।
keywords: AWS EC2 tutorial, AWS CLI EC2, security group, Amazon Linux 2023, AWS বাংলা, cloud server lab
LAB,
];
