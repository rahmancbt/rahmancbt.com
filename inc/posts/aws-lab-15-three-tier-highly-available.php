<?php
return [
    'title'   => 'AWS Cloud Lab 15: Capstone – Highly Available 3-Tier Architecture (VPC, ALB, ASG, RDS Multi-AZ) ও Well-Architected Review',
    'cat'     => 'aws',
    'date'    => '2026-12-04',
    'level'   => 'Advanced',
    'time'    => '90 min lab',
    'image'   => '/images/blog/aws-lab-15-three-tier-highly-available.svg',
    'summary' => 'সব lab জোড়া দিয়ে একটা production-গ্রেড 3-tier app: দুই AZ-র VPC, public ALB (HTTPS), private app tier (ASG), Multi-AZ RDS, Route 53, CloudWatch, Secrets Manager, Terraform দিয়ে পুরোটা; তারপর Well-Architected পাঁচ স্তম্ভে review ও cleanup।',
    'lab'     => <<<'LAB'
@overview
এই capstone-এ Lab 2–14-এর সব অংশ একসাথে এনে একটা **highly available 3-tier architecture** বানাব যা একটা পুরো AZ পড়ে গেলেও চলে, auto-scale করে, নিরাপদ এবং monitored। তারপর AWS **Well-Architected Framework**-এর পাঁচ স্তম্ভে নিজেদের design যাচাই করব।

Tier | কী | কোথায়
Web/entry | Route 53 + ALB (HTTPS) | public subnet
Application | EC2 (ASG) বা container | private subnet
Data | RDS Multi-AZ | private subnet (DB)

@scenario
GreenLeaf-এর website production-এ যাচ্ছে। চাহিদা: AZ-ভিত্তিক redundancy, HTTPS custom domain, auto-scaling app, Multi-AZ database, monitoring ও alert, secret নিরাপদ, এবং পুরোটা IaC-তে যাতে staging/prod এক কোড থেকে।

@objectives
- দুই AZ-র VPC (public + private app + private db subnet)
- ALB (HTTPS, Lab 10) → ASG app (Lab 8)
- Multi-AZ RDS (Lab 9) + Secrets Manager
- Route 53 + ACM (Lab 10)
- CloudWatch + SNS (Lab 13)
- Terraform দিয়ে পুরোটা (Lab 14)
- Well-Architected review
- Cost ও cleanup

@requirements
- Lab 2–14 সম্পন্ন
- Terraform, CLI, একটা domain
- ধৈর্য (full stack ~২০ মিনিট deploy)

@topology
Users → Route 53 → ALB (2 AZ) → app ASG (2 AZ) → RDS primary/standby (2 AZ)। (উপরের diagram)

@table
Tier | Resource | HA
Entry | Route 53 alias + ALB (2 subnet) | multi-AZ
App | ASG min 2 (2 AZ), golden AMI | multi-AZ, self-healing
Data | RDS MySQL Multi-AZ | sync standby, auto failover
Secret | Secrets Manager (db creds) | –
Monitor | CloudWatch alarms + SNS | –

@step Network foundation (Terraform module)
#purpose
দুই AZ-তে তিন স্তরের subnet।
#config
Terraform structure:
<pre class="code"><code>modules/
  network/   # VPC, 2x public, 2x app-private, 2x db-private, IGW, NAT, routes
  web/       # ALB, target group, listener (80->443, 443 cert), ALB SG
  app/       # launch template (AMI), ASG, app SG, scaling policy
  data/      # RDS subnet group, Multi-AZ RDS, db SG, secret
envs/
  prod/      main.tf (calls modules), prod.tfvars</code></pre>
network module output: vpc_id, public_subnet_ids, app_subnet_ids, db_subnet_ids।
#explain
Module দিয়ে আলাদা করলে staging ও prod এক module, ভিন্ন tfvars। দুই AZ = একটা AZ পড়লেও subnet অন্যটায় আছে।
#expected
`terraform apply` network তৈরি করে।

@step Web ও app tier
#purpose
HTTPS ALB → private app ASG।
#config
- web module: ALB (public subnet × 2), ACM cert (Lab 10), 443 listener, 80→443 redirect, ALB-sg (443 from all)।
- app module: launch template (golden AMI, Lab 6), ASG (app private subnet × 2, min 2 max 6), app-sg (80 from ALB-sg reference), target-tracking CPU 60 % (Lab 8), ELB health check।
[[term title="Deploy web + app"]]
$ cd envs/prod && terraform apply -var-file=prod.tfvars
# outputs: alb_dns, app_asg_name
[[/term]]
#explain
App instance private subnet-এ, internet update NAT দিয়ে; শুধু ALB internet-facing। SG reference দিয়ে ALB→app, app→db chain।
#expected
ALB-এর পেছনে ২ AZ-তে app instance healthy।

@step Data tier ও secret
#purpose
Multi-AZ database, password Secrets Manager-এ।
#config
- data module: DB subnet group (db private × 2), RDS MySQL Multi-AZ encrypted (Lab 9), db-sg (3306 from app-sg), `manage_master_user_password` → Secrets Manager।
- app-এর IAM role-কে `secretsmanager:GetSecretValue` (শুধু ঐ secret), যাতে app code-এ password নেই।
[[term title="App reads DB creds from Secrets Manager (in app code)"]]
$ aws secretsmanager get-secret-value --secret-id greenleaf/db --query SecretString --output text
[[/term]]
#explain
App boot/runtime-এ secret টেনে নেয় (role দিয়ে); password কখনো AMI/code/env-এ hard-coded নয়।
#expected
App database-এ connect করে (secret দিয়ে), Multi-AZ।

@step DNS, monitoring ও alert
#purpose
Custom domain ও production alert।
#config
- Route 53: apex ও `shop` → ALB alias (Lab 10)।
- CloudWatch: high-cpu, disk-full, nginx-5xx, RDS FreeStorageSpace ও CPU alarm → SNS email/SMS (Lab 13)।
- ALB alarm: UnHealthyHostCount > 0, TargetResponseTime, HTTPCode_Target_5XX।
- Dashboard: web-prod (সব tier)।
#explain
Composite alarm (`high 5xx AND high latency`) দিয়ে শুধু সত্যিকারের degradation-এ page। Log (nginx, app) CloudWatch Logs-এ।
#expected
HTTPS domain-এ site, alert ও dashboard সক্রিয়।

@step Resilience ও failover পরীক্ষা
#purpose
প্রমাণ করা যে HA সত্যিই কাজ করে।
#config
[[term title="Chaos test"]]
$ aws ec2 terminate-instances --instance-ids <one-app-instance>   # ASG নতুন বানায়
$ aws rds reboot-db-instance --db-instance-identifier greenleaf-db --force-failover
$ ab -n 300000 -c 300 https://shop.greenleaforganic.example/       # load → scale-out
[[/term]]
পরীক্ষার সময় site খোলা রাখুন (ping/curl loop) – অল্প hiccup ছাড়া চলতে থাকবে।
#explain
- App instance terminate → ASG replace, ALB unhealthy বাদ দেয়, downtime ≈ 0।
- RDS failover → endpoint একই, ~৬০–১২০s, app reconnect।
- Load → scale-out।
#expected
সব failure-এ site চালু থাকে।

@step Well-Architected review
#purpose
Design-কে AWS-এর পাঁচ স্তম্ভে যাচাই।
#config
স্তম্ভ | এই design-এ | উন্নতির সুযোগ
Operational Excellence | IaC, CloudWatch, alarm | runbook, CI/CD
Security | private subnet, SG reference, IAM role, Secrets Manager, HTTPS, encryption | WAF, GuardDuty, least-privilege audit
Reliability | Multi-AZ ALB/ASG/RDS, health check, backup | multi-region DR, auto-restore test
Performance Efficiency | ASG right-size, CloudFront (static), gp3 | caching, read replica
Cost Optimization | t3.micro, on-demand→savings plan, destroy staging | Budget, right-sizing, NAT cost
#explain
AWS Well-Architected Tool (console) দিয়ে প্রশ্নভিত্তিক review করা যায়; প্রতিটা "high risk" item-এর জন্য action।
#expected
পাঁচ স্তম্ভে নিজেদের score ও improvement তালিকা।

@verify
[[term title="Verify the full stack"]]
$ curl -I https://shop.greenleaforganic.example        # 200, valid cert
$ aws elbv2 describe-target-health --target-group-arn $TG --query "TargetHealthDescriptions[].TargetHealth.State"
$ aws rds describe-db-instances --db-instance-identifier greenleaf-db --query "DBInstances[0].[MultiAZ,DBInstanceStatus]"
$ aws cloudwatch describe-alarms --query "MetricAlarms[].[AlarmName,StateValue]" --output table
[[/term]]
- HTTPS custom domain কাজ করে, cert valid।
- দুই AZ-তে healthy app, Multi-AZ RDS।
- Alarm ও dashboard সক্রিয়।
- একটা AZ-র ব্যর্থতা সহ্য করে।

@step Cost ও cleanup
#purpose
Lab/portfolio শেষে খরচ থামানো।
#config
[[term title="Cost check and tear down"]]
$ aws ce get-cost-and-usage --time-period Start=2026-12-01,End=2026-12-05 \
    --granularity DAILY --metrics UnblendedCost --region us-east-1
$ terraform destroy -var-file=prod.tfvars -auto-approve
[[/term]]
#explain
NAT Gateway, Multi-AZ RDS, ALB সবচেয়ে বড় খরচ – portfolio/demo-র জন্য screenshot নিয়ে `destroy` করুন, পরে আবার `apply`। Production হলে চালু রাখুন।
#expected
Cleanup-এর পরে bill থামে।

@trouble
Problem | Cause | Fix
App unhealthy | SG reference বা health path | ALB-sg→app 80, /health
DB connect fail | db-sg বা subnet | app-sg 3306, private db subnet
Failover-এ error | app reconnect নেই | retry logic, connection pool
Terraform dependency cycle | module ref | output/input ঠিক করুন
বড় bill | NAT/RDS/ALB | destroy যখন লাগছে না

@summary
Lab 2–14 জোড়া দিয়ে দুই AZ-র VPC, HTTPS ALB, auto-scaling private app, Multi-AZ RDS, Secrets Manager, Route 53, CloudWatch alert – পুরোটা Terraform-এ – একটা production-গ্রেড HA 3-tier app বানালাম, failover পরীক্ষা করলাম এবং Well-Architected পাঁচ স্তম্ভে review করলাম। এর মাধ্যমে AWS Cloud course-এর সব ১৫টা lab সম্পূর্ণ।

@outcomes
- End-to-end HA architecture ডিজাইন ও বানাতে পারবেন
- সব AWS service একসাথে যুক্ত করতে পারবেন
- Failure test ও resilience প্রমাণ করতে পারবেন
- Well-Architected দিয়ে design যাচাই করতে পারবেন

@practice
1. App tier-কে ECS Fargate (container) দিয়ে বদলান।
2. Second region-এ Route 53 failover দিয়ে DR যোগ করুন।
3. এই architecture-এর একটা diagram ও README বানিয়ে portfolio-তে রাখুন।

@seo
description: AWS Cloud Lab 15 capstone বাংলায়: highly available 3-tier architecture, multi-AZ VPC, ALB HTTPS, auto scaling, RDS Multi-AZ, Secrets Manager, CloudWatch, Terraform ও Well-Architected review – step-by-step।
keywords: AWS 3-tier architecture, highly available AWS, multi-AZ, well-architected framework, terraform aws stack, production AWS, AWS capstone lab
LAB,
];
