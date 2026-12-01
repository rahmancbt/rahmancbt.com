<?php
return [
    'title'   => 'AWS Cloud Lab 9: Amazon RDS (MySQL) – Multi-AZ, Subnet Group, Backup, Parameter Group, Read Replica ও Secrets Manager',
    'cat'     => 'aws',
    'date'    => '2026-11-22',
    'level'   => 'Intermediate',
    'time'    => '65 min lab',
    'image'   => '/images/blog/aws-lab-09-rds-mysql-multi-az.svg',
    'summary' => 'Managed database: DB subnet group ও SG, Multi-AZ MySQL instance, app থেকে private connect, automated backup ও snapshot, parameter group, Multi-AZ failover পরীক্ষা, read replica এবং password Secrets Manager-এ।',
    'lab'     => <<<'LAB'
@overview
নিজে EC2-তে MySQL চালানো মানে patch, backup, replication, failover সব নিজের দায়িত্ব। **Amazon RDS** এগুলো managed করে: automated backup, Multi-AZ failover, এক click-এ scale। এই lab-এ GreenLeaf-এর database RDS-এ।

RDS feature | কী
Multi-AZ | অন্য AZ-তে sync standby, master fail করলে auto failover
Automated backup | রোজ snapshot + transaction log (point-in-time restore)
Read replica | async copy, read traffic/report-এর জন্য
Parameter group | DB engine settings (my.cnf-এর মতো)
Subnet group | কোন subnet-এ DB থাকবে (private, দুই AZ)

@scenario
GreenLeaf-এর website EC2 (private subnet)-এ, database এখন ঐ EC2-তেই। লক্ষ্য: RDS MySQL (Multi-AZ, private), app সেখানে connect করবে, password Secrets Manager-এ, backup ও failover পরীক্ষা।

@objectives
- DB subnet group ও SG
- RDS MySQL (Multi-AZ) তৈরি
- App থেকে private connect
- Automated backup ও manual snapshot
- Parameter group
- Multi-AZ failover পরীক্ষা
- Read replica
- Secrets Manager

@requirements
- Lab 2-এর VPC (দুই AZ private subnet), Lab 7-এর app instance ও SG
- MySQL client (`mysql`/`mariadb`)
- CLI

@topology
app (private) → RDS primary (AZ-a) ↔ standby (AZ-b); backup ও read replica। (উপরের diagram)

@table
Item | Value
DB subnet group | greenleaf-db-subnets (private AZ-a, AZ-b)
DB SG | db-sg (3306 from app-sg)
Engine | MySQL 8.0, db.t3.micro, Multi-AZ
Storage | 20 GB gp3, autoscaling max 100
Backup | 7 days, window 18:00 UTC
Secret | greenleaf/db (username, password, host)

@step DB subnet group ও SG
#purpose
RDS দুই AZ-র private subnet জানতে হবে এবং শুধু app-এর থেকে connection নেবে।
#config
[[term title="Subnet group and security group"]]
$ aws rds create-db-subnet-group --db-subnet-group-name greenleaf-db-subnets \
    --db-subnet-group-description "private db subnets" \
    --subnet-ids subnet-PRIV-A subnet-PRIV-B
$ DSG=$(aws ec2 create-security-group --group-name db-sg --description "rds" --vpc-id vpc-xxxx --query GroupId --output text)
$ aws ec2 authorize-security-group-ingress --group-id $DSG \
    --protocol tcp --port 3306 --source-group sg-app
[[/term]]
#explain
DB কখনো public subnet-এ বা `PubliclyAccessible=true`-তে রাখবেন না। SG reference দিয়ে শুধু app।
#expected
Subnet group ও db-sg তৈরি।

@step Multi-AZ MySQL instance তৈরি
#purpose
High-availability database।
#config
[[term title="Create RDS MySQL (Multi-AZ)"]]
$ aws rds create-db-instance --db-instance-identifier greenleaf-db \
    --engine mysql --engine-version 8.0 --db-instance-class db.t3.micro \
    --allocated-storage 20 --storage-type gp3 --max-allocated-storage 100 \
    --master-username admin --manage-master-user-password \
    --db-subnet-group-name greenleaf-db-subnets \
    --vpc-security-group-ids $DSG \
    --multi-az --backup-retention-period 7 \
    --no-publicly-accessible --storage-encrypted
[[/term]]
#explain
- `--manage-master-user-password` → RDS নিজে Secrets Manager-এ password রাখে ও rotate করে (সবচেয়ে সহজ ও নিরাপদ)।
- `--multi-az` → standby; `--storage-encrypted` → at-rest encryption।
- তৈরি হতে ~10 মিনিট।
#expected
Status "available", endpoint পাওয়া গেছে।

@step App থেকে connect
#purpose
Private endpoint দিয়ে database ব্যবহার।
#config
[[term title="Get secret and connect from app (via bastion)"]]
$ ENDPOINT=$(aws rds describe-db-instances --db-instance-identifier greenleaf-db \
    --query "DBInstances[0].Endpoint.Address" --output text)
$ SECRET=$(aws rds describe-db-instances --db-instance-identifier greenleaf-db \
    --query "DBInstances[0].MasterUserSecret.SecretArn" --output text)
$ aws secretsmanager get-secret-value --secret-id $SECRET --query SecretString --output text
# app instance থেকে:
$ mysql -h $ENDPOINT -u admin -p
mysql> CREATE DATABASE greenleaf;
mysql> CREATE USER 'app'@'%' IDENTIFIED BY '...';
mysql> GRANT ALL ON greenleaf.* TO 'app'@'%';
[[/term]]
#explain
App-কে master নয়, একটা সীমিত `app` user দিন। App-এর IAM role-কে `secretsmanager:GetSecretValue` দিলে app নিজে secret পড়তে পারে (code-এ password নেই)।
#expected
App database-এ connect করে, laptop থেকে সরাসরি নয়।

@step Backup ও snapshot
#purpose
Point-in-time restore ও manual backup।
#config
[[term title="Manual snapshot and restore test"]]
$ aws rds create-db-snapshot --db-instance-identifier greenleaf-db \
    --db-snapshot-identifier greenleaf-db-2026-11-22
$ aws rds restore-db-instance-from-db-snapshot \
    --db-instance-identifier greenleaf-db-restore \
    --db-snapshot-identifier greenleaf-db-2026-11-22 \
    --db-subnet-group-name greenleaf-db-subnets --no-publicly-accessible
[[/term]]
#explain
Automated backup (৭ দিন) দিয়ে যেকোনো সেকেন্ডে restore (point-in-time)। Restore সবসময় **নতুন instance** বানায়; পুরনোটা overwrite হয় না।
#expected
Snapshot ও restore test instance।

@step Parameter group
#purpose
DB engine settings বদলানো (default group edit করা যায় না)।
#config
[[term title="Custom parameter group"]]
$ aws rds create-db-parameter-group --db-parameter-group-name greenleaf-mysql80 \
    --db-parameter-group-family mysql8.0 --description "custom"
$ aws rds modify-db-parameter-group --db-parameter-group-name greenleaf-mysql80 \
    --parameters "ParameterName=max_connections,ParameterValue=200,ApplyMethod=pending-reboot"
$ aws rds modify-db-instance --db-instance-identifier greenleaf-db \
    --db-parameter-group-name greenleaf-mysql80 --apply-immediately
[[/term]]
#explain
কিছু parameter dynamic (সাথে সাথে), কিছু static (reboot লাগে, `pending-reboot`)।
#expected
Parameter group যুক্ত, reboot-এর পরে কার্যকর।

@step Failover ও read replica
#purpose
Multi-AZ-র failover পরীক্ষা এবং read load আলাদা করা।
#config
[[term title="Force failover and add read replica"]]
$ aws rds reboot-db-instance --db-instance-identifier greenleaf-db --force-failover
$ aws rds create-db-instance-read-replica \
    --db-instance-identifier greenleaf-db-read \
    --source-db-instance-identifier greenleaf-db --db-instance-class db.t3.micro
[[/term]]
#explain
- Force failover: standby master হয়ে যায়, endpoint একই থাকে (DNS বদলায়), downtime ~৬০–১২০ সেকেন্ড। App reconnect handle করতে হবে।
- Read replica: async copy; report/analytics ঐ replica-তে পাঠিয়ে primary-র load কমানো।
#expected
Failover-এর পরেও একই endpoint; read replica "available"।

@verify
[[term title="Verify"]]
$ aws rds describe-db-instances --db-instance-identifier greenleaf-db \
    --query "DBInstances[0].[DBInstanceStatus,MultiAZ,Endpoint.Address]" --output table
$ mysql -h $ENDPOINT -u app -p greenleaf -e "SELECT NOW();"
$ aws rds describe-events --source-identifier greenleaf-db --source-type db-instance --duration 60
[[/term]]
- Multi-AZ true, encrypted, private।
- App connect করে, laptop থেকে সরাসরি timeout।
- Failover event log-এ দেখা যায়।

@trouble
Problem | Cause | Fix
Connect timeout | db-sg-তে app-sg নেই, public subnet | SG reference, private subnet group
Public accessible warning | `--publicly-accessible` | `--no-publicly-accessible`
Backup নেই | retention 0 | `--backup-retention-period 7`
Failover-এ app crash | reconnect handling নেই | connection pool retry
Password code-এ | hard-coded | Secrets Manager + IAM

@summary
DB subnet group ও SG দিয়ে Multi-AZ encrypted RDS MySQL বানালাম, app থেকে private connect, automated backup ও snapshot restore, parameter group, failover পরীক্ষা, read replica এবং Secrets Manager-এ password – একটা managed, HA database।

@outcomes
- Managed vs self-managed database বুঝবেন
- Multi-AZ RDS নিরাপদে বানাতে পারবেন
- Backup, restore ও failover পরিচালনা করতে পারবেন
- Read replica ও secret ব্যবহার করতে পারবেন

@practice
1. Point-in-time restore করে ৫ মিনিট আগের অবস্থায় ফিরে যান।
2. App-এর IAM role-কে secret read দিয়ে code থেকে password সরান।
3. Read replica-কে promote করে standalone বানান।

@seo
description: AWS Cloud Lab 9 বাংলায়: Amazon RDS MySQL Multi-AZ, DB subnet group, security group, automated backup snapshot, parameter group, failover, read replica ও Secrets Manager – AWS CLI step-by-step।
keywords: AWS RDS bangla, RDS Multi-AZ, managed database, read replica, RDS backup restore, secrets manager, RDS MySQL
LAB,
];
