<?php
return [
    'title'   => 'AWS Cloud Lab 13: CloudWatch Monitoring ও Alerts – Metric, CloudWatch Agent, Log, Alarm, SNS ও Dashboard',
    'cat'     => 'aws',
    'date'    => '2026-11-30',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/aws-lab-13-cloudwatch-monitoring-alerts.svg',
    'summary' => 'EC2-তে CloudWatch Agent দিয়ে memory/disk metric, application log ship, metric filter দিয়ে log থেকে alarm, SNS email/SMS, composite alarm, CloudWatch Logs Insights query এবং একটা dashboard – production monitoring।',
    'lab'     => <<<'LAB'
@overview
"Server ঠিক আছে তো?" – না জানলে user আগে জানবে। **CloudWatch** AWS-এর monitoring: **metric** (CPU, memory…), **logs**, **alarm** (সীমা ছাড়ালে action) ও **dashboard**। ঠিকমতো সেট করলে সমস্যা user-এর আগেই আপনি জানবেন।

অংশ | কাজ
Metric | সংখ্যা সময়ের সাথে (CPUUtilization…)
CloudWatch Agent | EC2-র memory/disk/custom metric ও log পাঠায়
Logs / Logs Insights | কেন্দ্রীয় log + query
Alarm | metric সীমা ছাড়ালে OK/ALARM, action
SNS | email/SMS/Lambda
Dashboard | এক পাতায় সব

@scenario
GreenLeaf-এর EC2 ও RDS চলছে, কিন্তু কোনো alert নেই; গত সপ্তাহে disk ভরে site down হয়েছিল কেউ জানত না। লক্ষ্য: CPU/memory/disk metric, nginx error log, high-CPU ও disk-full alarm, email alert, এবং একটা dashboard।

@objectives
- Default metric বোঝা
- CloudWatch Agent (memory, disk)
- Application log ship
- Metric alarm + SNS
- Metric filter (log → metric → alarm)
- Composite alarm
- Logs Insights query
- Dashboard

@requirements
- Lab 6-এর EC2 (IAM role-এ CloudWatchAgentServerPolicy), Lab 9-এর RDS
- CLI

@topology
EC2/RDS → CloudWatch (metric + log) → Alarm → SNS email। (উপরের diagram)

@table
Item | Value
Namespace | AWS/EC2 (default), CWAgent (memory/disk)
Log group | /greenleaf/nginx
Alarms | high-cpu (>80 %), disk-full (>85 %), nginx-5xx (log filter)
SNS | ops-alerts (email)
Dashboard | web-prod

@step Default metric ও CloudWatch Agent
#purpose
EC2 default-এ CPU/network দেয়, কিন্তু **memory ও disk দেয় না** – agent লাগে।
#config
EC2-র IAM role-এ `CloudWatchAgentServerPolicy` যোগ করুন, তারপর instance-এ:
[[term title="Install and start CloudWatch Agent"]]
$ sudo dnf install -y amazon-cloudwatch-agent
$ sudo /opt/aws/amazon-cloudwatch-agent/bin/amazon-cloudwatch-agent-config-wizard
# অথবা config file:
$ cat /opt/aws/amazon-cloudwatch-agent/etc/config.json
{ "metrics": { "metrics_collected": {
    "mem": {"measurement": ["mem_used_percent"]},
    "disk": {"measurement": ["used_percent"], "resources": ["/"]} } },
  "logs": { "logs_collected": { "files": { "collect_list": [
    {"file_path":"/var/log/nginx/error.log","log_group_name":"/greenleaf/nginx","log_stream_name":"{instance_id}"} ]}}}}
$ sudo /opt/aws/amazon-cloudwatch-agent/bin/amazon-cloudwatch-agent-ctl \
    -a fetch-config -m ec2 -c file:/opt/.../config.json -s
[[/term]]
#explain
Agent memory/disk-কে `CWAgent` namespace-এ custom metric হিসেবে পাঠায় এবং nginx log-কে log group-এ। Agent নিজেও sends via IAM role (key ছাড়া)।
#expected
CWAgent namespace-এ mem_used_percent, disk used_percent।

@step SNS topic
#purpose
Alarm-এর গন্তব্য।
#config
[[term title="SNS for alerts"]]
$ aws sns create-topic --name ops-alerts
$ aws sns subscribe --topic-arn arn:aws:sns:ap-south-1:123456789012:ops-alerts \
    --protocol email --notification-endpoint ops@example.com
# email confirm
[[/term]]
#explain
একই topic-এ SMS, Lambda (auto-remediation), বা chat (Slack via Lambda/Chatbot) যোগ করা যায়।
#expected
Confirmed subscription।

@step Metric alarm: high CPU ও disk full
#purpose
সীমা ছাড়ালে email।
#config
[[term title="CPU and disk alarms"]]
$ aws cloudwatch put-metric-alarm --alarm-name high-cpu \
    --namespace AWS/EC2 --metric-name CPUUtilization \
    --dimensions Name=InstanceId,Value=i-xxxx \
    --statistic Average --period 300 --evaluation-periods 2 \
    --threshold 80 --comparison-operator GreaterThanThreshold \
    --alarm-actions arn:aws:sns:ap-south-1:123456789012:ops-alerts \
    --ok-actions arn:aws:sns:ap-south-1:123456789012:ops-alerts
$ aws cloudwatch put-metric-alarm --alarm-name disk-full \
    --namespace CWAgent --metric-name disk_used_percent \
    --dimensions Name=InstanceId,Value=i-xxxx Name=path,Value=/ \
    --statistic Average --period 300 --evaluation-periods 1 \
    --threshold 85 --comparison-operator GreaterThanThreshold \
    --alarm-actions arn:aws:sns:ap-south-1:123456789012:ops-alerts
[[/term]]
#explain
`evaluation-periods 2` × `period 300` = পরপর দুই ৫-মিনিট high হলে তবেই alarm (ক্ষণিক spike-এ নয়)। `ok-actions` দিলে ঠিক হলেও email।
#expected
Alarm OK; CPU/disk বাড়ালে ALARM ও email।

@step Metric filter: log থেকে alarm
#purpose
Metric নেই এমন জিনিস (nginx 5xx, "ERROR") log থেকে alarm করা।
#config
[[term title="Log metric filter + alarm"]]
$ aws logs put-metric-filter --log-group-name /greenleaf/nginx \
    --filter-name nginx-5xx --filter-pattern '" 500 " ?" 502 " ?" 503 "' \
    --metric-transformations metricName=Nginx5xx,metricNamespace=GreenLeaf,metricValue=1
$ aws cloudwatch put-metric-alarm --alarm-name nginx-5xx \
    --namespace GreenLeaf --metric-name Nginx5xx \
    --statistic Sum --period 300 --evaluation-periods 1 \
    --threshold 10 --comparison-operator GreaterThanThreshold \
    --alarm-actions arn:aws:sns:...:ops-alerts
[[/term]]
#explain
Log-এ pattern মিললে metric বাড়ে; সেই metric-এ alarm। application error, failed login ইত্যাদির জন্য দরকারি।
#expected
৫ মিনিটে ১০+ 5xx হলে email।

@step Composite alarm ও Logs Insights
#purpose
Alarm noise কমানো এবং log দ্রুত খোঁজা।
#config
[[term title="Composite alarm"]]
$ aws cloudwatch put-composite-alarm --alarm-name site-degraded \
    --alarm-rule "ALARM(high-cpu) AND ALARM(nginx-5xx)" \
    --alarm-actions arn:aws:sns:...:ops-alerts
[[/term]]
[[term title="Logs Insights query"]]
$ aws logs start-query --log-group-name /greenleaf/nginx \
    --start-time $(date -d '1 hour ago' +%s) --end-time $(date +%s) \
    --query-string 'fields @timestamp, @message | filter @message like /500/ | sort @timestamp desc | limit 20'
[[/term]]
#explain
Composite alarm একাধিক শর্ত একসাথে – শুধু সত্যিকারের সমস্যায় page করে। Logs Insights SQL-এর মতো query দিয়ে millions log-এ উত্তর।
#expected
Composite alarm ও query ফল।

@step Dashboard
#purpose
এক পাতায় সব, client/দলকে দেখানোর জন্য।
#config
<figure class="lab-fig"><img src="/images/blog/cloud/aws-cloudwatch-dashboard.svg" alt="CloudWatch dashboard with CPU, ALB 5xx, healthy hosts, RDS connections cards, CPU chart and alarms table" loading="lazy"><figcaption>Dashboard web-prod: KPI, CPU graph ও alarm অবস্থা এক পাতায়।</figcaption></figure>
[[term title="Create a dashboard (JSON widgets)"]]
$ aws cloudwatch put-dashboard --dashboard-name web-prod \
    --dashboard-body file://dashboard.json
[[/term]]
#explain
Widget: CPU/memory/disk line, ALB request/5xx, RDS connections, alarm status. Cross-account/region dashboard-ও করা যায়।
#expected
Dashboard-এ সব metric।

@verify
[[term title="Verify"]]
$ aws cloudwatch describe-alarms --query "MetricAlarms[].[AlarmName,StateValue]" --output table
$ stress --cpu 2 --timeout 400   # instance-এ CPU বাড়িয়ে alarm trigger
$ aws cloudwatch describe-alarm-history --alarm-name high-cpu --max-records 5
[[/term]]
- Agent memory/disk পাঠাচ্ছে।
- CPU বাড়ালে alarm ALARM হয়, email আসে, কমলে OK।
- Dashboard-এ সব দেখা যায়।

@trouble
Problem | Cause | Fix
Memory metric নেই | agent নেই/role নেই | agent install, CloudWatchAgentServerPolicy
Alarm INSUFFICIENT_DATA | metric আসছে না বা dimension ভুল | namespace/dimension মিলান
Email আসে না | SNS confirm হয়নি | confirm link
Log আসে না | agent log config ভুল | file_path, log group
Alarm বারবার flap | period/eval কম | evaluation-periods বাড়ান

@summary
CloudWatch Agent দিয়ে memory/disk ও nginx log পাঠালাম, CPU/disk metric alarm ও log metric filter alarm বানিয়ে SNS email দিলাম, composite alarm ও Logs Insights ব্যবহার করলাম এবং একটা dashboard বানালাম – production monitoring।

@outcomes
- Default ও custom metric বুঝবেন
- Log ship ও log-ভিত্তিক alarm করতে পারবেন
- Alarm ও SNS দিয়ে alert বানাতে পারবেন
- Dashboard ও Logs Insights ব্যবহার করতে পারবেন

@practice
1. RDS-এর FreeStorageSpace ও CPU-তে alarm দিন।
2. Alarm ALARM হলে Lambda দিয়ে auto-remediation (যেমন log clean) করুন।
3. ALB-র TargetResponseTime-এ alarm দিয়ে latency নজরে রাখুন।

@seo
description: AWS Cloud Lab 13 বাংলায়: CloudWatch metrics, CloudWatch Agent memory disk, log ship, metric alarm, log metric filter, SNS alert, composite alarm, Logs Insights ও dashboard – AWS CLI step-by-step।
keywords: AWS CloudWatch bangla, cloudwatch agent, metric alarm, SNS alert, log metric filter, logs insights, cloudwatch dashboard, AWS monitoring
LAB,
];
