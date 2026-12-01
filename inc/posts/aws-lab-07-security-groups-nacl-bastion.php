<?php
return [
    'title'   => 'AWS Cloud Lab 7: Security Group, Network ACL ও Bastion Host – Private Server-এ নিরাপদ Access',
    'cat'     => 'aws',
    'date'    => '2026-11-18',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/aws-lab-07-security-groups-nacl-bastion.svg',
    'summary' => 'Security Group (stateful) ও NACL (stateless)-এর পার্থক্য, SG reference দিয়ে layered access, public subnet-এ bastion host, private subnet-এ app ও database, SSH ProxyJump/agent forwarding এবং SSH hardening।',
    'lab'     => <<<'LAB'
@overview
AWS-এ firewall দুই স্তরে: **Security Group** (instance-এর চারপাশে, stateful) ও **Network ACL** (subnet-এর চারপাশে, stateless)। Private server-এ সরাসরি internet থেকে ঢোকা যায় না; **bastion host** (jump box) দিয়ে ঢুকতে হয় – শুধু সেটাই exposed।

| | Security Group | Network ACL |
|---|---|---|
| যেখানে | instance (ENI) | subnet |
| state | stateful (reply auto-allow) | stateless (দুই দিক আলাদা) |
| rule | শুধু allow | allow + deny, order (rule #) |
| default | সব outbound allow, inbound deny | default সব allow |

@scenario
Lab 2-এর VPC: public subnet-এ bastion, private subnet-এ app ও database। লক্ষ্য: internet থেকে শুধু bastion-এ SSH (নিজের IP), app-এ SSH শুধু bastion থেকে, database-এ 3306 শুধু app থেকে – SG reference দিয়ে।

@objectives
- SG inbound/outbound ও stateful আচরণ
- SG reference (SG-কে source হিসেবে)
- NACL দিয়ে subnet-level deny
- Bastion host
- SSH ProxyJump ও agent forwarding
- SSH hardening
- Least-exposure নীতি

@requirements
- Lab 2-এর VPC (public + private subnet, IGW, NAT)
- Lab 6-এর key pair
- SSH client

@topology
Admin IP → bastion (public) → app (private) → database (private)। (উপরের diagram)

@table
Resource | Subnet | SG inbound
bastion | public | 22 from MY_IP/32
app01 | private | 22 from bastion-sg
database (RDS) | private | 3306 from app-sg
NACL (private) | private subnet | deny inbound from internet, allow from VPC

@step Security Group তৈরি (layered)
#purpose
প্রতিটা tier-এর জন্য আলাদা SG, একটা আরেকটাকে source হিসেবে চেনে।
#config
[[term title="Three security groups"]]
$ BSG=$(aws ec2 create-security-group --group-name bastion-sg --description bastion --vpc-id vpc-xxxx --query GroupId --output text)
$ ASG=$(aws ec2 create-security-group --group-name app-sg --description app --vpc-id vpc-xxxx --query GroupId --output text)
$ DSG=$(aws ec2 create-security-group --group-name db-sg --description db --vpc-id vpc-xxxx --query GroupId --output text)
$ MYIP=$(curl -s https://checkip.amazonaws.com)
$ aws ec2 authorize-security-group-ingress --group-id $BSG --protocol tcp --port 22 --cidr ${MYIP}/32
$ aws ec2 authorize-security-group-ingress --group-id $ASG --protocol tcp --port 22 --source-group $BSG
$ aws ec2 authorize-security-group-ingress --group-id $DSG --protocol tcp --port 3306 --source-group $ASG
[[/term]]
#explain
`--source-group` = **SG reference**: IP নয়, "যে instance-এ bastion-sg লাগানো তার থেকে"। Auto Scaling-এ IP বদলালেও rule ঠিক থাকে। Stateful তাই reply-র জন্য আলাদা rule লাগে না।
#expected
তিনটা SG, chain করা অনুমতি।

@step Bastion ও private instance launch
#purpose
Bastion public subnet-এ (SSH), app private subnet-এ।
#config
[[term title="Launch bastion (public) and app (private)"]]
$ aws ec2 run-instances --image-id ami-xxxx --instance-type t3.micro \
    --key-name greenleaf-key --security-group-ids $BSG --subnet-id subnet-PUBLIC \
    --associate-public-ip-address \
    --tag-specifications 'ResourceType=instance,Tags=[{Key=Name,Value=bastion}]'
$ aws ec2 run-instances --image-id ami-xxxx --instance-type t3.micro \
    --key-name greenleaf-key --security-group-ids $ASG --subnet-id subnet-PRIVATE \
    --tag-specifications 'ResourceType=instance,Tags=[{Key=Name,Value=app01}]'
[[/term]]
#explain
Private instance-এ public IP নেই; internet-এ যেতে NAT Gateway (Lab 2) ব্যবহার করে (update, package)।
#expected
Bastion-এর public IP আছে, app01-এর নেই।

@step SSH ProxyJump দিয়ে private-এ ঢোকা
#purpose
Bastion হয়ে এক command-এ app-এ SSH, private key bastion-এ না রেখে।
#config
[[term title="Jump through the bastion"]]
$ ssh -i greenleaf-key.pem -J ec2-user@<bastion-ip> ec2-user@<app-private-ip>
[[/term]]
`~/.ssh/config`:
<pre class="code"><code>Host bastion
  HostName 13.x.x.x
  User ec2-user
  IdentityFile ~/greenleaf-key.pem
Host app01
  HostName 10.0.2.10
  User ec2-user
  IdentityFile ~/greenleaf-key.pem
  ProxyJump bastion</code></pre>
তারপর `ssh app01`।
#explain
`-J`/ProxyJump bastion-কে শুধু tunnel হিসেবে ব্যবহার করে; key আপনার মেশিনেই থাকে (bastion-এ private key রাখা ঝুঁকি)। আরও ভালো: **SSM Session Manager** (bastion/SSH পোর্ট ছাড়াই, IAM দিয়ে)।
#expected
`ssh app01` সরাসরি private server-এ।

@step NACL দিয়ে subnet-level সুরক্ষা
#purpose
SG-র বাইরে দ্বিতীয় স্তর; পুরো private subnet-এ internet থেকে সরাসরি কিছু ঢুকবে না।
#config
[[term title="Private subnet NACL"]]
$ NACL=$(aws ec2 create-network-acl --vpc-id vpc-xxxx --query NetworkAcl.NetworkAclId --output text)
$ aws ec2 create-network-acl-entry --network-acl-id $NACL --rule-number 100 \
    --protocol tcp --port-range From=0,To=65535 --cidr-block 10.0.0.0/16 --rule-action allow --ingress
$ aws ec2 create-network-acl-entry --network-acl-id $NACL --rule-number 200 \
    --protocol -1 --cidr-block 0.0.0.0/0 --rule-action deny --ingress
$ aws ec2 create-network-acl-entry --network-acl-id $NACL --rule-number 100 \
    --protocol -1 --cidr-block 0.0.0.0/0 --rule-action allow --egress
$ aws ec2 associate-network-acl --network-acl-id $NACL --subnet-id subnet-PRIVATE
[[/term]]
#explain
- NACL **stateless**: outbound reply-র জন্য **ephemeral port (1024–65535)** inbound allow লাগে; তাই আগে VPC CIDR allow, তারপর internet deny।
- Rule নম্বর ছোট থেকে বড় evaluate হয়; প্রথম match জেতে।
- বেশিরভাগ ক্ষেত্রে SG-ই যথেষ্ট; NACL subnet-wide blunt ban-এর জন্য।
#expected
Private subnet internet থেকে সরাসরি unreachable।

@step SSH hardening ও least exposure
#purpose
Bastion-ই একমাত্র দরজা, তাই সেটা শক্ত করুন।
#config
Bastion-এ `/etc/ssh/sshd_config`:
<pre class="code"><code>PermitRootLogin no
PasswordAuthentication no
AllowUsers ec2-user
MaxAuthTries 3</code></pre>
`sudo systemctl restart sshd`। আরও: bastion-এ fail2ban (Cyber Security Lab 2), SG-তে শুধু অফিসের static IP, অথবা bastion বাদ দিয়ে **SSM Session Manager** (port 22 বন্ধ)।
#explain
সবচেয়ে নিরাপদ: কোনো SSH port না খুলে SSM দিয়ে access (audit log সহ, IAM-নিয়ন্ত্রিত)। Bastion ঐতিহ্যবাহী কিন্তু আজও প্রচলিত।
#expected
Bastion-এ শুধু key-login, root বন্ধ।

@verify
[[term title="Verify the chain"]]
$ ssh app01 'curl -s -m 3 http://example.com -o /dev/null && echo "internet via NAT: ok"'
$ ssh app01 'nc -zv <db-private-ip> 3306'          # app → db allowed
$ nc -zv <app-private-ip> 22                        # direct from laptop → timeout (blocked)
[[/term]]
- Laptop থেকে সরাসরি app-এ SSH timeout; bastion হয়ে কাজ করে।
- app → database 3306 খোলা, অন্য কোথাও থেকে নয়।
- Private instance NAT দিয়ে internet-এ যেতে পারে, internet থেকে আসতে পারে না।

@trouble
Problem | Cause | Fix
app-এ SSH timeout bastion থেকেও | app-sg-তে bastion-sg reference নেই | `--source-group $BSG`
Private instance update হয় না | NAT/route নেই | Lab 2-এর NAT ও route table
ProxyJump fail | key/agent | `ssh -J`, config-এ IdentityFile
NACL-এর পরে সব বন্ধ | ephemeral port deny | VPC CIDR allow আগে, egress allow
DB তে সবাই ঢুকছে | 3306 0.0.0.0/0 | শুধু app-sg reference

@summary
SG (stateful) ও NACL (stateless)-এর পার্থক্য বুঝে SG reference দিয়ে tiered access বানালাম, public bastion ও private app/database সাজালাম, ProxyJump দিয়ে নিরাপদ SSH, NACL দিয়ে subnet-level deny এবং SSH hardening করলাম।

@outcomes
- SG ও NACL কখন কোনটা ব্যবহার বুঝবেন
- SG reference দিয়ে tiered security বানাতে পারবেন
- Bastion/ProxyJump বা SSM দিয়ে private access দিতে পারবেন
- Attack surface কমাতে পারবেন

@practice
1. Bastion বাদ দিয়ে SSM Session Manager দিয়ে app-এ ঢুকুন (port 22 বন্ধ করে)।
2. NACL-এ একটা নির্দিষ্ট malicious IP block করুন (SG দিয়ে যা যায় না)।
3. app-sg-তে web (80) যোগ করে ALB-sg থেকে only allow করুন (Lab 8-এর প্রস্তুতি)।

@seo
description: AWS Cloud Lab 7 বাংলায়: Security Group vs NACL, stateful stateless, SG reference, bastion host, SSH ProxyJump, SSM, network ACL ও SSH hardening – AWS CLI step-by-step।
keywords: AWS security group bangla, network ACL, bastion host, SG reference, SSH ProxyJump, SSM session manager, AWS network security
LAB,
];
