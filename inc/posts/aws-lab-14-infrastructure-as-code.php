<?php
return [
    'title'   => 'AWS Cloud Lab 14: Infrastructure as Code – Terraform (ও CloudFormation) দিয়ে পুরো Stack বানানো ও মুছে ফেলা',
    'cat'     => 'aws',
    'date'    => '2026-12-02',
    'level'   => 'Advanced',
    'time'    => '75 min lab',
    'image'   => '/images/blog/aws-lab-14-infrastructure-as-code.svg',
    'summary' => 'Click-এর বদলে code: Terraform দিয়ে VPC, subnet, security group ও EC2 এক file থেকে, variable ও output, plan/apply/destroy, remote state (S3 + DynamoDB lock), এবং একই stack CloudFormation template-এ – repeatable, version-controlled infrastructure।',
    'lab'     => <<<'LAB'
@overview
Console-এ click করে বানানো infrastructure মনে রাখা, নকল করা বা মুছে ফেলা কঠিন। **Infrastructure as Code (IaC)**-এ সব একটা text file-এ: `terraform apply` দিলে বানায়, `destroy` দিলে পুরো মুছে ফেলে – repeatable, reviewable (git), এবং lab-এর খরচ নিয়ন্ত্রণে (কাজ শেষে destroy)।

Tool | ভাষা | বৈশিষ্ট্য
Terraform | HCL | multi-cloud, বিশাল community, state file
CloudFormation | YAML/JSON | AWS-native, console integration, no extra tool
CDK | Python/TS | code দিয়ে CloudFormation তৈরি

@scenario
Lab 2+6-এ হাতে বানানো VPC+EC2 এখন code-এ। লক্ষ্য: একটা Terraform project যা VPC, public subnet, SG ও web EC2 বানায়, variable দিয়ে region/type, output-এ public IP, এবং কাজ শেষে এক command-এ সব মুছে ফেলে।

@objectives
- Terraform install ও provider
- Resource, variable, output
- plan / apply / destroy
- Remote state (S3 + DynamoDB lock)
- Module ধারণা
- একই stack CloudFormation-এ
- Drift ও best practice

@requirements
- AWS CLI configured (Lab 5)
- Terraform install
- একটা VPC/subnet বা নতুন বানানো (এই lab নতুন বানাবে)

@topology
Your PC (code) → terraform apply → VPC + subnet + SG + EC2। (উপরের diagram)

@table
File | কাজ
main.tf | provider + resources
variables.tf | input (region, instance_type, my_ip)
outputs.tf | public IP, instance id
terraform.tfvars | মান (git-এ নয় যদি secret থাকে)
backend | S3 state + DynamoDB lock

@step Terraform install ও provider
#purpose
Tool ও AWS provider প্রস্তুত।
#config
[[term title="Install and init"]]
$ wget https://releases.hashicorp.com/terraform/1.9.0/terraform_1.9.0_linux_amd64.zip
$ unzip terraform_1.9.0_linux_amd64.zip && sudo mv terraform /usr/local/bin/
$ terraform version
[[/term]]
`main.tf` (provider):
<pre class="code"><code>terraform {
  required_providers { aws = { source = "hashicorp/aws", version = "~&gt; 5.0" } }
}
provider "aws" {
  region  = var.region
  profile = "greenleaf"
}</code></pre>
[[term title="Init"]]
$ terraform init
[[/term]]
#explain
`init` provider plugin নামায়। Version pin (`~> 5.0`) করলে অপ্রত্যাশিত breaking change এড়ানো যায়।
#expected
Init successful।

@step Variable ও resource
#purpose
VPC, subnet, SG, EC2 code-এ।
#config
`variables.tf`:
<pre class="code"><code>variable "region"        { default = "ap-south-1" }
variable "instance_type" { default = "t3.micro" }
variable "my_ip"         { description = "your public IP /32" }
variable "ami"           { default = "ami-0abcd1234" }</code></pre>
`main.tf` (resources):
<pre class="code"><code>resource "aws_vpc" "main" {
  cidr_block = "10.20.0.0/16"
  tags = { Name = "greenleaf-vpc" }
}
resource "aws_subnet" "public" {
  vpc_id                  = aws_vpc.main.id
  cidr_block              = "10.20.1.0/24"
  map_public_ip_on_launch = true
}
resource "aws_internet_gateway" "igw" { vpc_id = aws_vpc.main.id }
resource "aws_route_table" "public" {
  vpc_id = aws_vpc.main.id
  route { cidr_block = "0.0.0.0/0", gateway_id = aws_internet_gateway.igw.id }
}
resource "aws_route_table_association" "a" {
  subnet_id = aws_subnet.public.id, route_table_id = aws_route_table.public.id
}
resource "aws_security_group" "web" {
  name = "web-sg", vpc_id = aws_vpc.main.id
  ingress { from_port = 80, to_port = 80, protocol = "tcp", cidr_blocks = ["0.0.0.0/0"] }
  ingress { from_port = 22, to_port = 22, protocol = "tcp", cidr_blocks = [var.my_ip] }
  egress  { from_port = 0,  to_port = 0,  protocol = "-1", cidr_blocks = ["0.0.0.0/0"] }
}
resource "aws_instance" "web" {
  ami                    = var.ami
  instance_type          = var.instance_type
  subnet_id              = aws_subnet.public.id
  vpc_security_group_ids = [aws_security_group.web.id]
  user_data = "#!/bin/bash\ndnf -y install nginx\nsystemctl enable --now nginx"
  tags = { Name = "web01" }
}</code></pre>
#explain
Resource-রা একে অপরকে reference করে (`aws_vpc.main.id`); Terraform নিজেই নির্ভরতার ক্রম বের করে। Tag দিয়ে সব resource চেনা।
#expected
Config লেখা।

@step plan ও apply
#purpose
কী বানাবে আগে দেখা, তারপর বানানো।
#config
`outputs.tf`:
<pre class="code"><code>output "web_public_ip" { value = aws_instance.web.public_ip }
output "vpc_id"        { value = aws_vpc.main.id }</code></pre>
[[term title="Plan and apply"]]
$ terraform plan -var "my_ip=$(curl -s https://checkip.amazonaws.com)/32"
# Plan: 7 to add, 0 to change, 0 to destroy.
$ terraform apply -var "my_ip=$(curl -s https://checkip.amazonaws.com)/32" -auto-approve
Outputs:
web_public_ip = "13.x.x.x"
[[/term]]
#explain
`plan` dry-run – কী যোগ/বদল/মুছবে দেখায়; সবসময় apply-এর আগে পড়ুন। State file (`terraform.tfstate`) বর্তমান অবস্থা রাখে – এটাই Terraform-এর "সত্য"।
#expected
nginx EC2 চালু, output-এ IP।

@step Remote state ও lock
#purpose
দলে কাজ করলে state file শেয়ার ও একসাথে দুইজন apply ঠেকানো।
#config
`backend.tf`:
<pre class="code"><code>terraform {
  backend "s3" {
    bucket         = "greenleaf-tfstate"
    key            = "web/terraform.tfstate"
    region         = "ap-south-1"
    dynamodb_table = "tf-lock"
    encrypt        = true
  }
}</code></pre>
আগে bucket ও DynamoDB lock table বানিয়ে `terraform init -migrate-state`।
#explain
Remote state (S3) শেয়ার করা যায়, encrypt থাকে; DynamoDB lock একসাথে দুইজন apply করলে একজনকে আটকায়। State file-এ secret থাকতে পারে – কখনো git-এ নয়, S3 encrypt + restricted।
#expected
State S3-তে, lock কাজ করে।

@step CloudFormation-এ একই জিনিস (তুলনা)
#purpose
AWS-native বিকল্প।
#config
`web.yaml` (অংশ):
<pre class="code"><code>Resources:
  WebSG:
    Type: AWS::EC2::SecurityGroup
    Properties:
      GroupDescription: web
      VpcId: !Ref Vpc
      SecurityGroupIngress:
        - { IpProtocol: tcp, FromPort: 80, ToPort: 80, CidrIp: 0.0.0.0/0 }
  Web:
    Type: AWS::EC2::Instance
    Properties:
      InstanceType: t3.micro
      ImageId: !Ref AmiId
      SecurityGroupIds: [ !Ref WebSG ]
Outputs:
  PublicIp: { Value: !GetAtt Web.PublicIp }</code></pre>
[[term title="Deploy a CloudFormation stack"]]
$ aws cloudformation deploy --template-file web.yaml \
    --stack-name greenleaf-web --parameter-overrides AmiId=ami-0abcd1234
$ aws cloudformation delete-stack --stack-name greenleaf-web
[[/term]]
#explain
CloudFormation extra tool লাগে না, console-এ drift/event দেখায়; Terraform multi-cloud ও বেশি নমনীয়। যেকোনো একটা বেছে নিয়ে দক্ষ হোন।
#expected
একই stack দুই উপায়ে।

@step Destroy (খরচ শূন্য)
#purpose
Lab শেষে সব মুছে ফেলা – সবচেয়ে বড় সুবিধা।
#config
[[term title="Tear down"]]
$ terraform destroy -var "my_ip=$(curl -s https://checkip.amazonaws.com)/32" -auto-approve
# Destroy complete! Resources: 7 destroyed.
[[/term]]
#explain
IaC-র সবচেয়ে বড় উপকার: lab শেষে এক command-এ সব গেল, surprise bill নেই (Lab 5)। পরে লাগলে আবার `apply`।
#expected
সব resource মুছে গেছে, bill থামল।

@verify
[[term title="Verify"]]
$ terraform state list
$ aws ec2 describe-instances --filters Name=tag:Name,Values=web01 \
    --query "Reservations[].Instances[].State.Name"
$ terraform plan     # "No changes" = drift নেই
[[/term]]
- apply-এর পরে nginx IP-তে খোলে।
- `terraform plan` "No changes" (console-এ হাতে বদলালে drift দেখাবে)।
- destroy-এর পরে কিছু চালু নেই।

@trouble
Problem | Cause | Fix
"No valid credential" | profile/region | AWS_PROFILE, provider region
State lock error | আগের apply আটকে | `terraform force-unlock` সাবধানে
apply-এ dependency error | reference ভুল | resource ref ঠিক করুন
Drift | console-এ হাতে বদল | plan দেখুন, import বা revert
secret state-এ | tfstate git-এ | S3 encrypt, .gitignore

@summary
Terraform দিয়ে VPC+subnet+SG+EC2 code-এ লিখলাম, variable ও output, plan/apply/destroy, remote state ও lock, এবং একই stack CloudFormation-এ – repeatable, version-controlled, এক command-এ তৈরি ও মুছে ফেলা যায় এমন infrastructure।

@outcomes
- IaC-র সুবিধা ব্যাখ্যা করতে পারবেন
- Terraform দিয়ে AWS resource বানাতে পারবেন
- State ও lock পরিচালনা করতে পারবেন
- CloudFormation-এর সাথে তুলনা করতে পারবেন

@practice
1. Lab 8-এর ALB+ASG Terraform-এ লিখুন।
2. একটা reusable module বানান (vpc module) ও দুই environment-এ ব্যবহার করুন।
3. GitHub Actions-এ `terraform plan` PR-এ ও `apply` merge-এ চালান।

@seo
description: AWS Cloud Lab 14 বাংলায়: Infrastructure as Code Terraform, VPC EC2 security group code, variable output, plan apply destroy, remote state S3 DynamoDB lock ও CloudFormation তুলনা – step-by-step।
keywords: terraform bangla, infrastructure as code, cloudformation, terraform state, terraform aws, IaC, terraform plan apply destroy
LAB,
];
