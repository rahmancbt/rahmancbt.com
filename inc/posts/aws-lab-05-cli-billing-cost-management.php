<?php
return [
    'title'   => 'AWS Cloud Lab 5: AWS CLI Setup, Free Tier, Budget, Billing Alarm ও Cost Management',
    'cat'     => 'aws',
    'date'    => '2026-11-14',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/aws-lab-05-cli-billing-cost-management.svg',
    'summary' => 'AWS CLI v2 install ও named profile, free tier কী চলে, Budget দিয়ে মাসিক সীমা, CloudWatch billing alarm + SNS email, Cost Explorer দিয়ে কোথায় খরচ, এবং surprise bill এড়ানোর নিয়ম ও resource cleanup।',
    'lab'     => <<<'LAB'
@overview
AWS "pay-as-you-go": যা ব্যবহার করবেন তার বিল। নতুনদের সবচেয়ে বড় ভয় **surprise bill** (ভুলে বড় instance, NAT gateway, বা RDS চালু রেখে)। এই lab-এ CLI সেট করে খরচ নিয়ন্ত্রণের ব্যবস্থা করব – এটাই বাকি সব lab-এর ভিত্তি।

@scenario
Lab 4-এর IAM user দিয়ে আপনি CLI চালাবেন। লক্ষ্য: profile সেট, মাসিক $10 budget, $8 হলে email, free tier কী কী আর সেগুলো কীভাবে পার না হয়ে যায়।

@objectives
- AWS CLI v2 install ও `aws configure`
- Named profile ও MFA session
- Free tier বোঝা
- Budget (CLI ও console)
- CloudWatch billing alarm + SNS
- Cost Explorer ও cost allocation tag
- Resource cleanup checklist

@requirements
- Lab 4-এর IAM user + access key
- Linux/macOS/Windows terminal
- Billing data চালু (root → Billing preferences → "Receive Billing Alerts")

@topology
PC (CLI) → IAM user → Budget ও CloudWatch alarm → SNS email।

@table
Item | Value
CLI profile | greenleaf (region ap-south-1, output json)
Budget | monthly-10-usd, $10, alert 80 % ও forecast 100 %
Alarm | EstimatedCharges > $8 (region us-east-1)
Free tier (12 mo) | EC2 t2/t3.micro 750h, RDS 750h, S3 5 GB, EBS 30 GB
Always free | Lambda 1M req, DynamoDB 25 GB, CloudWatch 10 metrics

@step AWS CLI install ও configure
#purpose
Console-এ click-এর চেয়ে CLI দ্রুত, repeatable ও script-যোগ্য।
#config
[[term title="Install AWS CLI v2 (Linux)"]]
$ curl "https://awscli.amazonaws.com/awscli-exe-linux-x86_64.zip" -o awscliv2.zip
$ unzip awscliv2.zip && sudo ./aws/install
$ aws --version
aws-cli/2.17.0 Python/3.11 Linux/x86_64
[[/term]]
[[term title="Configure a named profile"]]
$ aws configure --profile greenleaf
AWS Access Key ID [None]: AKIA................
AWS Secret Access Key [None]: ****************************************
Default region name [None]: ap-south-1
Default output format [None]: json
$ aws sts get-caller-identity --profile greenleaf
{ "UserId": "AIDA...", "Account": "123456789012",
  "Arn": "arn:aws:iam::123456789012:user/nadia" }
[[/term]]
#explain
- Profile আলাদা করলে একাধিক account/role চালানো সহজ; `export AWS_PROFILE=greenleaf` দিলে প্রতিবার `--profile` লাগে না।
- Credential থাকে `~/.aws/credentials`, config `~/.aws/config`-এ।
- আরও নিরাপদ: access key-র বদলে IAM Identity Center (`aws configure sso`)।
#expected
`get-caller-identity` আপনার user দেখায়।

@step MFA দিয়ে CLI session (ঐচ্ছিক, নিরাপদ)
#purpose
Policy-তে MFA বাধ্যতামূলক করলে CLI-তেও temporary session লাগে।
#config
[[term title="Get a temporary MFA session"]]
$ aws sts get-session-token --serial-number arn:aws:iam::123456789012:mfa/nadia \
    --token-code 123456 --profile greenleaf
# AccessKeyId, SecretAccessKey, SessionToken পাবেন
[[/term]]
#explain
এই temporary credential একটা আলাদা profile-এ বসালে MFA ছাড়া কাজ হবে না – key চুরি হলেও সুরক্ষা।
#expected
Temporary credential পাওয়া যায়।

@step Free tier বোঝা
#purpose
কোনটা ফ্রি, কোনটা টাকা – না জানলে বিল আসে।
#config
Free tier ধরন | উদাহরণ | ফাঁদ
12 months | EC2 t3.micro 750h, RDS 750h | **বড় instance বা দুটো instance = 750h পার**
Always free | Lambda, DynamoDB 25 GB | সীমা পার হলে টাকা
Trials | কিছু service ৩০/৯০ দিন | মেয়াদ শেষে টাকা
**সবসময় টাকা লাগে** (free tier নেই): NAT Gateway (~$32/মাস + data), Elastic IP যদি কোনো চালু instance-এ না লাগানো থাকে, বড় EBS, inter-AZ/internet data transfer।
#explain
750 ঘণ্টা = প্রায় একটা instance সারা মাস; **দুটো চালালে** অর্ধেক মাসেই ফ্রি শেষ। Lab শেষে instance **stop/terminate** করুন।
#expected
কোন resource ফ্রি, কোনটা নয় তালিকা জানা।

@step Budget তৈরি
#purpose
মাসিক সীমা ও alert – খরচ লক্ষ্য ছাড়ালে email।
#config
Console: **Billing → Budgets → Create budget → Cost budget**।
<figure class="lab-fig"><img src="/images/blog/cloud/aws-cost-explorer.svg" alt="AWS Budgets monthly cost budget with alerts and free tier card" loading="lazy"><figcaption>Budget: $10/মাস, actual 80 % ও forecast 100 %-এ email।</figcaption></figure>
CLI:
[[term title="Create a budget"]]
$ aws budgets create-budget --account-id 123456789012 \
  --budget '{"BudgetName":"monthly-10-usd","BudgetLimit":{"Amount":"10","Unit":"USD"},"TimeUnit":"MONTHLY","BudgetType":"COST"}' \
  --notifications-with-subscribers '[{"Notification":{"NotificationType":"ACTUAL","ComparisonOperator":"GREATER_THAN","Threshold":80},"Subscribers":[{"SubscriptionType":"EMAIL","Address":"it@example.com"}]}]'
[[/term]]
#explain
**ACTUAL** = এ পর্যন্ত খরচ; **FORECASTED** = মাস শেষে অনুমান। দুটোই রাখুন, forecast আগেই সতর্ক করে।
#expected
Budget তৈরি, test email।

@step CloudWatch billing alarm + SNS
#purpose
Budget-এর পাশাপাশি তাৎক্ষণিক metric-ভিত্তিক alarm।
#config
Billing metric **শুধু us-east-1**-এ থাকে।
[[term title="SNS topic and billing alarm"]]
$ aws sns create-topic --name billing-alerts --region us-east-1
$ aws sns subscribe --topic-arn arn:aws:sns:us-east-1:123456789012:billing-alerts \
    --protocol email --notification-endpoint it@example.com --region us-east-1
# email-এ confirm link ক্লিক করুন
$ aws cloudwatch put-metric-alarm --region us-east-1 \
    --alarm-name billing-over-8 --namespace AWS/Billing \
    --metric-name EstimatedCharges --dimensions Name=Currency,Value=USD \
    --statistic Maximum --period 21600 --evaluation-periods 1 \
    --threshold 8 --comparison-operator GreaterThanThreshold \
    --alarm-actions arn:aws:sns:us-east-1:123456789012:billing-alerts
[[/term]]
#explain
`period 21600` = ৬ ঘণ্টা (billing metric ধীরে আপডেট হয়)। SNS subscription email-এ confirm না করলে alert আসবে না।
#expected
Estimated charge $8 ছাড়ালে email।

@step Cost Explorer ও tag
#purpose
কোন service/project-এ খরচ দেখা।
#config
Billing → **Cost Explorer** চালু → group by Service / Tag। Resource-এ cost allocation tag দিন (যেমন `Project=GreenLeaf`), Billing → Cost allocation tags-এ activate।
[[term title="Quick cost check"]]
$ aws ce get-cost-and-usage --time-period Start=2026-11-01,End=2026-11-30 \
    --granularity MONTHLY --metrics "UnblendedCost" \
    --group-by Type=DIMENSION,Key=SERVICE --region us-east-1
[[/term]]
#explain
Tag দিয়ে একাধিক project/client-এর খরচ আলাদা দেখা যায় (freelancer-দের জন্য দরকারি)।
#expected
Service অনুযায়ী খরচ।

@step Resource cleanup checklist
#purpose
Lab শেষে চালু থাকা resource = চলমান বিল।
#config
[[term title="What is still running / costing?"]]
$ aws ec2 describe-instances --query "Reservations[].Instances[].[InstanceId,State.Name,InstanceType]" --output table
$ aws ec2 describe-addresses --query "Addresses[].[PublicIp,InstanceId]" --output table   # unattached EIP = টাকা
$ aws ec2 describe-nat-gateways --query "NatGateways[].[NatGatewayId,State]" --output table
$ aws rds describe-db-instances --query "DBInstances[].[DBInstanceIdentifier,DBInstanceStatus]" --output table
[[/term]]
Checklist: EC2 stop/terminate, unattached Elastic IP release, NAT Gateway delete, RDS stop/delete, বড় EBS/snapshot delete, S3 বড় object।
#explain
NAT Gateway ও চালু RDS সবচেয়ে বেশি "নীরব" বিল আনে। প্রতিটা lab শেষে এই checklist চালান।
#expected
অপ্রয়োজনীয় resource বন্ধ।

@verify
- `aws sts get-caller-identity` profile দিয়ে কাজ করে।
- Budget ও billing alarm তৈরি, email confirmed।
- Cost Explorer-এ খরচ দেখা যায়।
- Cleanup-এর পরে describe command-এ অপ্রয়োজনীয় কিছু নেই।

@trouble
Problem | Cause | Fix
"Unable to locate credentials" | profile/region নেই | `aws configure`, `AWS_PROFILE`
Billing metric দেখা যায় না | us-east-1 নয় বা alerts off | region us-east-1, root-এ billing alerts on
SNS email আসে না | subscription confirm হয়নি | email-এর confirm link
হঠাৎ বড় bill | NAT GW/EIP/RDS চালু | cleanup checklist
Free tier পার | বড়/একাধিক instance | t3.micro, একটা, stop যখন লাগছে না

@summary
AWS CLI v2 ও named profile সেট করলাম, free tier বুঝলাম, Budget ও CloudWatch billing alarm + SNS email দিয়ে খরচ নিয়ন্ত্রণ করলাম, Cost Explorer দিয়ে খরচ দেখলাম এবং resource cleanup checklist শিখলাম।

@outcomes
- AWS CLI profile দিয়ে কাজ করতে পারবেন
- Free tier-এর সীমা জানবেন
- Budget ও billing alarm বানাতে পারবেন
- Surprise bill এড়াতে পারবেন

@practice
1. দুটো profile (dev, prod) বানিয়ে switch করুন।
2. $0.01 threshold-এ alarm বানিয়ে email পরীক্ষা করুন।
3. `aws ce` দিয়ে গত মাসের top 3 service বের করুন।

@seo
description: AWS Cloud Lab 5 বাংলায়: AWS CLI v2 install configure, named profile, free tier, Budget, CloudWatch billing alarm SNS email, Cost Explorer ও resource cleanup – surprise bill এড়ানোর উপায়।
keywords: AWS CLI bangla, aws configure profile, AWS free tier, AWS budget billing alarm, cost explorer, AWS cost management, surprise bill
LAB,
];
