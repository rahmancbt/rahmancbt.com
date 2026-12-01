<?php
return [
    'title'   => 'AWS Cloud Lab 2: Public ও Private Subnet সহ VPC তৈরি (Internet Gateway, NAT Gateway, Route Table)',
    'cat'     => 'aws',
    'date'    => '2026-11-06',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/aws-vpc-public-private-subnets.svg',
    'summary' => 'Company-র মতো করে AWS network design: web server public subnet-এ, database private subnet-এ, internet gateway, NAT gateway এবং route table, সব AWS CLI দিয়ে।',
    'lab'     => <<<'LAB'
@overview
Default VPC সব কিছু internet-এ খোলা রাখে। বাস্তব application-এ database ও application server **private subnet**-এ থাকে, বাইরে থেকে পৌঁছানো যায় না। CCNA-র routing জানা থাকলে VPC সহজ লাগবে: subnet, route table আর gateway।

@scenario
একটা company তাদের ERP cloud-এ নিচ্ছে। Security team-এর শর্ত: web server internet থেকে পৌঁছানো যাবে, কিন্তু app ও database server-এর কোনো public IP থাকবে না। তবু ওই server-গুলোর software update-এর জন্য internet-এ বের হওয়া লাগবে।

@objectives
- Custom VPC ও দুটো subnet তৈরি করা
- Internet gateway ও public route table বানানো
- NAT gateway দিয়ে private subnet-কে শুধু outbound internet দেওয়া
- Route table associate করা ও verify করা
- NAT gateway-র খরচ বুঝে cleanup করা

@requirements
- AWS account ও AWS CLI v2 (region ap-south-1)
- AWS Cloud Lab 1-এর ধারণা
- CIDR ও routing-এর মৌলিক জ্ঞান

@topology
Internet ↔ IGW ↔ VPC 10.0.0.0/16। Public subnet 10.0.1.0/24-এ web server ও NAT gateway। Private subnet 10.0.2.0/24-এ app ও database, শুধু NAT দিয়ে বাইরে যায়।

@table
Part | CIDR / ID | Purpose
VPC | 10.0.0.0/16 | পুরো private network
Public subnet | 10.0.1.0/24 (ap-south-1a) | Web server, NAT gateway
Private subnet | 10.0.2.0/24 (ap-south-1a) | App ও database
Internet gateway | igw-… | Public subnet-এর internet
NAT gateway | nat-… | Private subnet-এর শুধু outbound internet

@step VPC ও subnet তৈরি করা
#purpose
নিজের IP range দিয়ে আলাদা network বানানো এবং তাকে public ও private অংশে ভাগ করা।
#config
[[term title="AWS CLI - VPC and subnets"]]
$ VPC=$(aws ec2 create-vpc --cidr-block 10.0.0.0/16 --tag-specifications 'ResourceType=vpc,Tags=[{Key=Name,Value=office-vpc}]' --query Vpc.VpcId --output text)
$ aws ec2 modify-vpc-attribute --vpc-id $VPC --enable-dns-hostnames
$ PUB=$(aws ec2 create-subnet --vpc-id $VPC --cidr-block 10.0.1.0/24 --availability-zone ap-south-1a --query Subnet.SubnetId --output text)
$ PRIV=$(aws ec2 create-subnet --vpc-id $VPC --cidr-block 10.0.2.0/24 --availability-zone ap-south-1a --query Subnet.SubnetId --output text)
$ echo $VPC $PUB $PRIV
vpc-0c1d2e3f4a5b6c7d8 subnet-0a1b2c3d4e5f60001 subnet-0a1b2c3d4e5f60002
[[/term]]
#explain
- ID-গুলো shell variable-এ রাখছি, পরের command-এ ব্যবহার হবে।
- `enable-dns-hostnames` → instance-গুলো DNS নাম পাবে।
#expected
তিনটা ID।

@step Internet gateway ও public route table
#purpose
Subnet "public" হয় শুধু একটা কারণে: তার route table-এ 0.0.0.0/0 internet gateway-তে যায়।
#config
[[term title="AWS CLI - public routing"]]
$ IGW=$(aws ec2 create-internet-gateway --query InternetGateway.InternetGatewayId --output text)
$ aws ec2 attach-internet-gateway --internet-gateway-id $IGW --vpc-id $VPC
$ RT_PUB=$(aws ec2 create-route-table --vpc-id $VPC --query RouteTable.RouteTableId --output text)
$ aws ec2 create-route --route-table-id $RT_PUB --destination-cidr-block 0.0.0.0/0 --gateway-id $IGW
{
    "Return": true
}
$ aws ec2 associate-route-table --route-table-id $RT_PUB --subnet-id $PUB
$ aws ec2 modify-subnet-attribute --subnet-id $PUB --map-public-ip-on-launch
[[/term]]
#explain
- IGW তৈরি করে VPC-তে attach।
- Route table-এ default route → IGW, তারপর public subnet-এর সাথে associate।
- `map-public-ip-on-launch` → এই subnet-এর নতুন instance নিজে থেকে public IP পাবে।
#expected
`"Return": true`।

@step NAT gateway দিয়ে private subnet-এর outbound internet
#purpose
Private server update download করতে পারবে, কিন্তু বাইরে থেকে কেউ তাদের সাথে connection শুরু করতে পারবে না। এটা Cisco router-এর PAT-এর মতোই।
#config
[[term title="AWS CLI - NAT gateway"]]
$ EIP=$(aws ec2 allocate-address --domain vpc --query AllocationId --output text)
$ NAT=$(aws ec2 create-nat-gateway --subnet-id $PUB --allocation-id $EIP --query NatGateway.NatGatewayId --output text)
$ aws ec2 wait nat-gateway-available --nat-gateway-ids $NAT
$ RT_PRIV=$(aws ec2 create-route-table --vpc-id $VPC --query RouteTable.RouteTableId --output text)
$ aws ec2 create-route --route-table-id $RT_PRIV --destination-cidr-block 0.0.0.0/0 --nat-gateway-id $NAT
{
    "Return": true
}
$ aws ec2 associate-route-table --route-table-id $RT_PRIV --subnet-id $PRIV
[[/term]]
#explain
- NAT gateway থাকে **public** subnet-এ এবং Elastic IP লাগে।
- Private route table-এর default route → NAT gateway।
#expected
NAT gateway "available" হওয়ার পর route তৈরি হবে।

@verify
[[term title="AWS CLI - route tables"]]
$ aws ec2 describe-route-tables --route-table-ids $RT_PUB $RT_PRIV --query "RouteTables[].Routes[]" --output table
|  10.0.0.0/16         |  local                  |  active   |
|  0.0.0.0/0           |  igw-0f1e2d3c4b5a69788  |  active   |
|  10.0.0.0/16         |  local                  |  active   |
|  0.0.0.0/0           |  nat-0123abcd4567ef890  |  active   |
[[/term]]
Test পদ্ধতি:
1. `$PUB`-এ একটা web instance আর `$PRIV`-এ একটা app instance চালু করুন।
2. Laptop থেকে web instance-এ SSH করুন।
3. সেখান থেকে app instance-এর private IP (10.0.2.x)-এ SSH করুন (jump host)।
4. App instance-এ `sudo dnf update` → NAT দিয়ে কাজ করবে।
5. App instance-এর কোনো public IP নেই, তাই বাইরে থেকে সরাসরি পৌঁছানো যায় না।

> warn: NAT gateway ঘণ্টা ও GB হিসেবে খরচ হয়, অলস থাকলেও। Lab শেষে `aws ec2 delete-nat-gateway --nat-gateway-id $NAT` এবং `aws ec2 release-address --allocation-id $EIP` দিন।

**Lab সফল যদি:** Public route table IGW-তে, private route table NAT-এ, এবং private instance update পায় কিন্তু public IP নেই।

@trouble
Problem | Possible Cause | Solution
Web instance-এ SSH হয় না | Public IP নেই বা route table associate হয়নি | `map-public-ip-on-launch` ও association check
Private instance update পায় না | NAT এখনো available নয় বা route ভুল | `wait nat-gateway-available`; route NAT-এ
NAT gateway তৈরি হয় না | Elastic IP নেই বা private subnet-এ দেওয়া | Public subnet ও EIP ব্যবহার করুন
খরচ বাড়ছে | NAT gateway চালু রয়ে গেছে | Delete করে EIP release করুন

@summary
আমরা custom VPC-তে public ও private subnet বানিয়েছি, internet gateway ও public route table দিয়ে public subnet-কে internet দিয়েছি, আর NAT gateway ও private route table দিয়ে private subnet-কে শুধু outbound internet দিয়েছি। এটা AWS-এ বেশিরভাগ production application-এর ভিত্তি।

@outcomes
- AWS VPC design করতে পারবেন
- Public ও private subnet-এর পার্থক্য route table দিয়ে ব্যাখ্যা করতে পারবেন
- Internet gateway ও NAT gateway configure করতে পারবেন
- Cloud network-এর খরচ বুঝে পরিকল্পনা করতে পারবেন

@practice
- দ্বিতীয় availability zone (ap-south-1b)-এ আরেক জোড়া subnet তৈরি করুন।
- Database-এর জন্য এমন security group বানান যা শুধু app security group থেকে port 3306 অনুমতি দেয়।
- NAT gateway-র বদলে VPC endpoint দিয়ে S3 access করুন।

@seo
description: AWS VPC public ও private subnet, internet gateway, NAT gateway ও route table configuration বাংলায় AWS CLI দিয়ে step-by-step। AWS networking lab।
keywords: AWS VPC tutorial, public private subnet, NAT gateway, internet gateway, route table, AWS বাংলা
LAB,
];
