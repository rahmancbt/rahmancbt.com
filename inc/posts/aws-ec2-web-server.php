<?php
return [
    'title'   => 'AWS Cloud Lab 1: Launch a web server on Amazon EC2',
    'cat'     => 'aws',
    'date'    => '2026-11-02',
    'level'   => 'Beginner',
    'time'    => '30 min lab',
    'image'   => '/images/blog/aws-ec2-web-server.svg',
    'summary' => 'Create a key pair and security group, launch an Amazon Linux 2023 instance, install nginx and open your first cloud web page, all with the AWS CLI.',
    'body'    => <<<'HTML'
<p class="lead">EC2 is a virtual server you rent by the hour. In this lab you launch one in the Mumbai region (ap-south-1, the closest AWS region to Bangladesh), lock it down with a security group and publish a web page. You can do the same in the AWS console; the CLI version below shows exactly what happens at each step.</p>

<h2>Before you start</h2>
<ul>
  <li>An AWS account. Turn on MFA for the root user and create a separate IAM user for daily work.</li>
  <li>The AWS CLI v2 installed and configured with <code>aws configure</code> (region <code>ap-south-1</code>).</li>
  <li>Set a billing alarm. Small instances are cheap, but forgotten ones are not.</li>
</ul>

<h2>Step 1: Key pair</h2>
<p>The private key is shown only once. Save it and keep it private.</p>
[[term title="Your laptop - key pair"]]
$ aws ec2 create-key-pair --key-name training-key --key-type ed25519 --query KeyMaterial --output text > training-key.pem
$ chmod 400 training-key.pem
[[/term]]

<h2>Step 2: Security group</h2>
<p>A security group is the instance firewall. SSH is allowed only from your own public IP (find it at <em>checkip.amazonaws.com</em>); HTTP is open to everyone.</p>
[[term title="Your laptop - security group"]]
$ VPC=$(aws ec2 describe-vpcs --filters Name=isDefault,Values=true --query "Vpcs[0].VpcId" --output text)
$ SG=$(aws ec2 create-security-group --group-name web-sg --description "Web server" --vpc-id $VPC --query GroupId --output text)
$ MYIP=$(curl -s https://checkip.amazonaws.com)
$ aws ec2 authorize-security-group-ingress --group-id $SG --protocol tcp --port 22 --cidr $MYIP/32
$ aws ec2 authorize-security-group-ingress --group-id $SG --protocol tcp --port 80 --cidr 0.0.0.0/0
$ echo $SG
sg-0b7c2f6a1d94e3c58
[[/term]]

<h2>Step 3: Launch the instance</h2>
<p>The image ID is read from AWS Systems Manager, so you always get the latest Amazon Linux 2023. Use a free-tier-eligible instance type for your account if you are learning.</p>
[[term title="Your laptop - run-instances"]]
$ aws ec2 run-instances --image-id resolve:ssm:/aws/service/ami-amazon-linux-latest/al2023-ami-kernel-default-x86_64 --instance-type t3.micro --key-name training-key --security-group-ids $SG --associate-public-ip-address --tag-specifications 'ResourceType=instance,Tags=[{Key=Name,Value=web01}]' --query "Instances[0].InstanceId" --output text
i-0a12b34c56d78e90f
$ aws ec2 wait instance-running --instance-ids i-0a12b34c56d78e90f
$ aws ec2 describe-instances --instance-ids i-0a12b34c56d78e90f --query "Reservations[0].Instances[0].PublicIpAddress" --output text
13.233.10.25
[[/term]]

<h2>Step 4: Connect and install nginx</h2>
[[term title="web01 - nginx"]]
$ ssh -i training-key.pem ec2-user@13.233.10.25
[ec2-user@ip-172-31-5-20 ~]$ sudo dnf install -y nginx
Complete!
[ec2-user@ip-172-31-5-20 ~]$ sudo systemctl enable --now nginx
Created symlink /etc/systemd/system/multi-user.target.wants/nginx.service
[ec2-user@ip-172-31-5-20 ~]$ echo "<h1>Hello from web01 in Mumbai</h1>" | sudo tee /usr/share/nginx/html/index.html
<h1>Hello from web01 in Mumbai</h1>
[ec2-user@ip-172-31-5-20 ~]$ exit
[[/term]]

<h2>Step 5: Test from your laptop</h2>
[[term title="Your laptop - test"]]
$ curl -I http://13.233.10.25
HTTP/1.1 200 OK
Server: nginx/1.24.0
Content-Type: text/html
[[/term]]
<p>Open the address in a browser and you see your page. Ping does not work, because the security group does not allow ICMP; that is expected.</p>

<h2>Step 6: Stop paying when you finish</h2>
<p>A stopped instance costs nothing for compute but still pays for its disk. A terminated instance is deleted completely.</p>
[[term title="Your laptop - clean up"]]
$ aws ec2 terminate-instances --instance-ids i-0a12b34c56d78e90f
$ aws ec2 wait instance-terminated --instance-ids i-0a12b34c56d78e90f
$ aws ec2 delete-security-group --group-id $SG
[[/term]]

<h2>For a real website</h2>
<ul class="checklist">
  <li>Attach an Elastic IP so the address does not change when the instance restarts.</li>
  <li>Point your domain to it and add HTTPS with a free Let's Encrypt certificate.</li>
  <li>Harden the server (see the Linux hardening lab) and take regular EBS snapshots.</li>
</ul>
HTML,
];
