<?php
return [
    'title'   => 'AWS Cloud Lab 8: Application Load Balancer ও Auto Scaling Group – High Availability ও স্বয়ংক্রিয় Scaling',
    'cat'     => 'aws',
    'date'    => '2026-11-20',
    'level'   => 'Intermediate',
    'time'    => '70 min lab',
    'image'   => '/images/blog/aws-lab-08-alb-auto-scaling.svg',
    'summary' => 'Launch template, target group ও health check, দুই AZ-তে Application Load Balancer, Auto Scaling Group (min/max/desired), target-tracking scaling policy (CPU), load test দিয়ে scale-out দেখা এবং rolling update – real production pattern।',
    'lab'     => <<<'LAB'
@overview
একটা server = single point of failure এবং traffic বাড়লে crash। **ALB + Auto Scaling** এর সমাধান: ALB traffic কয়েকটা server-এ ভাগ করে ও unhealthy server বাদ দেয়; ASG load অনুযায়ী server সংখ্যা বাড়ায়/কমায়।

অংশ | কাজ
Launch template | নতুন instance কেমন হবে (AMI, type, SG, user-data)
Target group | ALB কোন instance-এ পাঠাবে + health check
ALB | HTTP/HTTPS traffic distribute, path/host routing
ASG | instance সংখ্যা min–max-এর মধ্যে রাখা
Scaling policy | কখন বাড়বে/কমবে (CPU, request count)

@scenario
GreenLeaf-এর website traffic দিনে কম, offer-এ হঠাৎ বেশি। লক্ষ্য: দুই AZ-তে কমপক্ষে ২টা server, CPU ৬০ % ছাড়ালে নিজে থেকে server যোগ, কমলে বাদ – কোনো downtime ছাড়া।

@objectives
- Launch template (Lab 6-এর AMI সহ)
- Target group ও health check
- Application Load Balancer, listener
- Auto Scaling Group (multi-AZ)
- Target-tracking scaling policy
- Load test দিয়ে scale-out
- Rolling update (instance refresh)

@requirements
- Lab 2-এর VPC (দুই AZ-তে subnet), Lab 6-এর golden AMI
- Lab 7-এর SG ধারণা
- CLI

@topology
Users → ALB (2 AZ) → Target group → ASG-এর EC2 (min 2, max 6)। (উপরের diagram)

@table
Item | Value
Launch template | greenleaf-web-lt (golden AMI, t3.micro, web-sg)
Target group | web-tg (HTTP 80, health /index.html)
ALB | web-alb, 2 public subnet (AZ-a, AZ-b)
ASG | min 2, desired 2, max 6
Scaling | target tracking, ASGAverageCPUUtilization 60 %

@step Launch template
#purpose
ASG প্রতিটা নতুন instance এই template থেকে বানাবে।
#config
[[term title="Create a launch template"]]
$ aws ec2 create-launch-template --launch-template-name greenleaf-web-lt \
    --version-description v1 \
    --launch-template-data '{
      "ImageId":"ami-GOLDEN",
      "InstanceType":"t3.micro",
      "KeyName":"greenleaf-key",
      "SecurityGroupIds":["sg-web"],
      "TagSpecifications":[{"ResourceType":"instance","Tags":[{"Key":"Name","Value":"web-asg"}]}]
    }'
[[/term]]
#explain
AMI-তে nginx বেক করা (Lab 6), তাই নতুন instance দ্রুত ready। Dynamic config user-data বা SSM-এ।
#expected
Launch template তৈরি।

@step Target group ও health check
#purpose
ALB কোন instance-এ পাঠাবে এবং কোনটা "সুস্থ" তা নির্ধারণ।
#config
[[term title="Target group"]]
$ aws elbv2 create-target-group --name web-tg --protocol HTTP --port 80 \
    --vpc-id vpc-xxxx --target-type instance \
    --health-check-path /index.html --health-check-interval-seconds 15 \
    --healthy-threshold-count 2 --unhealthy-threshold-count 2
[[/term]]
#explain
Health check fail করলে ALB ঐ instance-এ পাঠানো বন্ধ করে; ASG (ELB health check যুক্ত করলে) সেটাকে replace করে। Health path হালকা হওয়া ভালো (DB query নয়)।
#expected
Target group তৈরি (এখনো target নেই)।

@step Application Load Balancer ও listener
#purpose
Public entry point, দুই AZ-তে।
#config
[[term title="ALB and listener"]]
$ ALB=$(aws elbv2 create-load-balancer --name web-alb --type application \
    --subnets subnet-PUB-A subnet-PUB-B --security-groups sg-alb \
    --query "LoadBalancers[0].LoadBalancerArn" --output text)
$ TG=$(aws elbv2 describe-target-groups --names web-tg --query "TargetGroups[0].TargetGroupArn" --output text)
$ aws elbv2 create-listener --load-balancer-arn $ALB --protocol HTTP --port 80 \
    --default-actions Type=forward,TargetGroupArn=$TG
$ aws elbv2 describe-load-balancers --names web-alb --query "LoadBalancers[0].DNSName" --output text
[[/term]]
#explain
- ALB-sg: inbound 80/443 from all; web-sg: inbound 80 **from ALB-sg** (Lab 7 reference), SSH শুধু bastion থেকে।
- ALB-এর নিজের DNS নাম (web-alb-xxxx.elb.amazonaws.com); Lab 10-এ custom domain + HTTPS।
#expected
ALB active, DNS নাম পাওয়া গেছে।

@step Auto Scaling Group
#purpose
Launch template থেকে ২টা instance দুই AZ-তে, target group-এ যুক্ত।
#config
[[term title="Auto Scaling Group"]]
$ aws autoscaling create-auto-scaling-group --auto-scaling-group-name web-asg \
    --launch-template LaunchTemplateName=greenleaf-web-lt,Version='$Latest' \
    --min-size 2 --max-size 6 --desired-capacity 2 \
    --vpc-zone-identifier "subnet-PRIV-A,subnet-PRIV-B" \
    --target-group-arns $TG \
    --health-check-type ELB --health-check-grace-period 120
[[/term]]
#explain
- `--vpc-zone-identifier` দুই AZ → একটা AZ পড়ে গেলেও চলে (high availability)।
- `--health-check-type ELB` → ALB-র health check fail করলে ASG instance replace করে।
- Instance private subnet-এ; শুধু ALB internet-facing।
#expected
২টা instance চালু, target group-এ healthy।

@step Target-tracking scaling policy
#purpose
CPU লক্ষ্যে রাখতে নিজে থেকে instance বাড়ানো/কমানো।
#config
[[term title="Target tracking on CPU 60%"]]
$ aws autoscaling put-scaling-policy --auto-scaling-group-name web-asg \
    --policy-name cpu60 --policy-type TargetTrackingScaling \
    --target-tracking-configuration '{
      "PredefinedMetricSpecification":{"PredefinedMetricType":"ASGAverageCPUUtilization"},
      "TargetValue":60.0
    }'
[[/term]]
#explain
ASG CPU ৬০ %-এ ধরে রাখতে চেষ্টা করে: বেশি হলে instance যোগ (scale-out), কম হলে বাদ (scale-in)। Request-count-per-target policy ও জনপ্রিয়।
#expected
Policy তৈরি।

@step Load test ও scale-out যাচাই
#purpose
প্রমাণ করা যে load বাড়লে server বাড়ে।
#config
[[term title="Generate load"]]
$ ALBDNS=web-alb-xxxx.ap-south-1.elb.amazonaws.com
$ ab -n 200000 -c 200 http://$ALBDNS/      # Apache Bench, বা hey/k6
$ watch -n 10 'aws autoscaling describe-auto-scaling-groups \
    --auto-scaling-group-names web-asg \
    --query "AutoScalingGroups[0].Instances[].[InstanceId,LifecycleState,HealthStatus]" --output table'
[[/term]]
#explain
কয়েক মিনিট পরে CPU ৬০ % ছাড়ালে desired capacity বাড়ে, নতুন instance "Pending → InService"। Load থামলে cooldown-এর পরে scale-in।
#expected
Instance ২ → ৩/৪; load থামলে আবার ২।

@verify
[[term title="Verify HA and scaling"]]
$ aws elbv2 describe-target-health --target-group-arn $TG \
    --query "TargetHealthDescriptions[].[Target.Id,TargetHealth.State]" --output table
$ curl -s http://$ALBDNS/ | grep -o 'i-[0-9a-f]*'    # বারবার চালান – ভিন্ন instance id
[[/term]]
- সব target healthy, দুই AZ-তে।
- একটা instance terminate করলে ASG নতুন বানায়, downtime ছাড়াই।
- Load-এ scale-out, idle-এ scale-in।

@trouble
Problem | Cause | Fix
Target unhealthy | health path 404 বা SG | /index.html আছে, web-sg-তে ALB-sg 80
502/504 | app down বা SG | instance-এ nginx, SG reference
Scale হয় না | policy নেই বা CPU কম | load বাড়ান, policy দেখুন
সব এক AZ-তে | একটাই subnet | দুই AZ subnet
ALB DNS খোলে না | ALB-sg 80 বন্ধ | inbound 80 allow

@step Rolling update (instance refresh)
#purpose
নতুন AMI/config সব instance-এ downtime ছাড়াই।
#config
[[term title="Instance refresh after a new AMI"]]
$ aws ec2 create-launch-template-version --launch-template-name greenleaf-web-lt \
    --source-version 1 --launch-template-data '{"ImageId":"ami-NEWER"}'
$ aws autoscaling start-instance-refresh --auto-scaling-group-name web-asg \
    --preferences '{"MinHealthyPercentage":90,"InstanceWarmup":120}'
[[/term]]
#explain
Instance refresh ধাপে ধাপে পুরনো instance replace করে, কমপক্ষে ৯০ % healthy রেখে – blue/green-এর সহজ রূপ।
#expected
সব instance নতুন AMI-তে, service চালু থাকে।

@summary
Launch template, target group ও health check, দুই AZ-তে ALB, min 2/max 6-এর ASG, CPU target-tracking policy, load test দিয়ে scale-out এবং instance refresh দিয়ে rolling update – একটা production-গ্রেড HA web tier বানালাম।

@outcomes
- ALB দিয়ে load balance ও HA করতে পারবেন
- ASG ও scaling policy configure করতে পারবেন
- Health check ও self-healing বুঝবেন
- Downtime ছাড়া update করতে পারবেন

@practice
1. Path-based routing: `/api/*` আলাদা target group-এ পাঠান।
2. Scheduled scaling: প্রতিদিন সন্ধ্যায় desired 4।
3. একটা instance manually terminate করে ASG-র self-healing সময় মাপুন।

@seo
description: AWS Cloud Lab 8 বাংলায়: Application Load Balancer, target group health check, Auto Scaling Group multi-AZ, target tracking scaling policy, load test scale-out ও instance refresh rolling update – AWS CLI।
keywords: AWS ALB bangla, auto scaling group, target group health check, scaling policy, high availability AWS, load balancer, instance refresh
LAB,
];
