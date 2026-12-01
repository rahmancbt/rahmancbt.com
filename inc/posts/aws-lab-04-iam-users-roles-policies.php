<?php
return [
    'title'   => 'AWS Cloud Lab 4: IAM – Root Account সুরক্ষা, User ও Group, Custom Policy, Role, MFA ও Access Key',
    'cat'     => 'aws',
    'date'    => '2026-11-12',
    'level'   => 'Beginner',
    'time'    => '55 min lab',
    'image'   => '/images/blog/aws-lab-04-iam-users-roles-policies.svg',
    'summary' => 'AWS-এর সবচেয়ে গুরুত্বপূর্ণ নিরাপত্তা ধাপ: root account lock করা ও MFA, admin IAM user, group ও managed policy, least-privilege custom policy, EC2-র জন্য IAM role (access key ছাড়া S3 access), access key ও rotation, এবং policy simulator দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
AWS-এ প্রায় প্রতিটা বড় দুর্ঘটনার মূলে থাকে **IAM** (Identity and Access Management)-এর ভুল: root account-এর key ফাঁস, সবাইকে `AdministratorAccess`, বা server-এ hard-coded access key। এই lab-এ **least privilege** নীতিতে account সাজাব।

IAM জিনিস | কী
Root user | account খোলার email; সর্বক্ষমতা – শুধু জরুরি কাজে
IAM user | একজন মানুষ (console/CLI login)
Group | user-দের দল, policy group-এ লাগে
Policy | JSON অনুমতি (Allow/Deny, Action, Resource)
Role | temporary credential; service বা cross-account-এর জন্য (key ছাড়া)
MFA | দ্বিতীয় ধাপ (authenticator app)

@scenario
আপনি GreenLeaf-এর নতুন AWS account খুলেছেন, এখন root email দিয়ে সব করছেন। লক্ষ্য: root lock করা, নিজের admin user, একটা developer group (IAM ছাড়া PowerUser), একজন developer, একটা billing-only user, এবং EC2 server-এর জন্য S3-read role।

@objectives
- Root account সুরক্ষা ও MFA
- Admin IAM user ও group
- Managed policy group-এ লাগানো
- Least-privilege custom policy (JSON)
- IAM role (EC2 → S3)
- Access key ও rotation
- Policy simulator ও CLI যাচাই

@requirements
- AWS account (free tier)
- Authenticator app (Google/Microsoft Authenticator)
- Web browser; AWS CLI (Lab 5-এ বিস্তারিত setup)

@topology
Root → groups (Admins, Developers, Billing) → users ও EC2 role। (উপরের diagram)

@table
Principal | Access
Root | lock + MFA, শুধু billing/account
Admins group | AdministratorAccess
Developers group | PowerUserAccess (IAM বাদে সব)
Billing group | custom billing policy
rahman (user) | Admins, MFA
nadia (user) | Developers, MFA
ec2-s3-read (role) | AmazonS3ReadOnlyAccess

@step Root account সুরক্ষা
#purpose
Root-এর credential ফাঁস হলে পুরো account ও bill আপনার হাতছাড়া।
#config
Root দিয়ে login → উপরে ডানে account নাম → **Security credentials**:
1. **MFA**: Assign MFA device → Authenticator app → QR scan → দুটো consecutive code।
2. Root-এর **access key থাকলে delete** (root-এর কখনো access key রাখবেন না)।
3. শক্তিশালী password।
<figure class="lab-fig"><img src="/images/blog/cloud/aws-iam-mfa.svg" alt="AWS IAM user security credentials with MFA enabled and access keys" loading="lazy"><figcaption>MFA ছাড়া কোনো privileged account নয়; root ও admin দুটোতেই MFA।</figcaption></figure>
#explain
Root দিয়ে দৈনন্দিন কাজ করবেন না; শুধু billing, account বন্ধ, support plan-এর মতো যা শুধু root পারে।
#expected
Root-এ MFA, কোনো access key নেই।

@step Admin IAM user ও group
#purpose
নিজের জন্য আলাদা admin user, যাতে root বন্ধ রাখা যায়।
#config
IAM console → **User groups → Create group** "Admins" → attach policy **AdministratorAccess**।
**Users → Create user** "rahman" → Console access on → add to group Admins → MFA assign।
CLI:
[[term title="Create admin group and user"]]
$ aws iam create-group --group-name Admins
$ aws iam attach-group-policy --group-name Admins \
    --policy-arn arn:aws:iam::aws:policy/AdministratorAccess
$ aws iam create-user --user-name rahman
$ aws iam add-user-to-group --user-name rahman --group-name Admins
[[/term]]
#explain
Policy **group-এ** লাগান, user-এ সরাসরি নয়; পরে নতুন user শুধু group-এ দিলেই হয়।
#expected
rahman console-এ login করে সব দেখতে পায় (MFA সহ)।

@step Developer group ও user
#purpose
Developer-রা resource বানাবে কিন্তু IAM/billing বদলাতে পারবে না।
#config
Group "Developers" → policy **PowerUserAccess** → user "nadia" → MFA।
[[term title="Developers"]]
$ aws iam create-group --group-name Developers
$ aws iam attach-group-policy --group-name Developers \
    --policy-arn arn:aws:iam::aws:policy/PowerUserAccess
$ aws iam create-user --user-name nadia
$ aws iam add-user-to-group --user-name nadia --group-name Developers
[[/term]]
#explain
PowerUserAccess = IAM ও Organizations ছাড়া প্রায় সব। Developer-কে IAM দিলে সে নিজেকে admin বানাতে পারে।
#expected
nadia EC2/S3 বানাতে পারে, নতুন IAM user বানাতে পারে না।

@step Least-privilege custom policy
#purpose
Managed policy প্রায়ই বেশি অনুমতি দেয়; নির্দিষ্ট কাজে নিজের policy লিখুন।
#config
Billing-only policy `billing-readonly.json`:
<pre class="code"><code>{
  "Version": "2012-10-17",
  "Statement": [
    { "Sid": "BillingView",
      "Effect": "Allow",
      "Action": ["aws-portal:ViewBilling", "aws-portal:ViewUsage", "ce:Get*", "budgets:ViewBudget"],
      "Resource": "*" }
  ]
}</code></pre>
[[term title="Custom policy"]]
$ aws iam create-policy --policy-name BillingReadOnly \
    --policy-document file://billing-readonly.json
$ aws iam create-group --group-name Billing
$ aws iam attach-group-policy --group-name Billing \
    --policy-arn arn:aws:iam::123456789012:policy/BillingReadOnly
[[/term]]
#explain
Policy-র অংশ: **Effect** (Allow/Deny), **Action** (কী করতে পারবে), **Resource** (কোন resource-এ), ঐচ্ছিক **Condition** (যেমন শুধু নির্দিষ্ট IP/MFA থাকলে)। Explicit **Deny** সবসময় Allow-কে হারায়।
#expected
Billing group শুধু খরচ দেখতে পারে।

@step EC2-র জন্য IAM role
#purpose
Server-এ access key রাখা সবচেয়ে বড় ভুল (git-এ ফাঁস হয়)। Role দিলে EC2 নিজে থেকে temporary credential পায়।
#config
[[term title="Create an EC2 role for S3 read"]]
$ cat trust-ec2.json
{ "Version": "2012-10-17",
  "Statement": [{ "Effect": "Allow",
    "Principal": { "Service": "ec2.amazonaws.com" },
    "Action": "sts:AssumeRole" }] }
$ aws iam create-role --role-name ec2-s3-read \
    --assume-role-policy-document file://trust-ec2.json
$ aws iam attach-role-policy --role-name ec2-s3-read \
    --policy-arn arn:aws:iam::aws:policy/AmazonS3ReadOnlyAccess
$ aws iam create-instance-profile --instance-profile-name ec2-s3-read
$ aws iam add-role-to-instance-profile \
    --instance-profile-name ec2-s3-read --role-name ec2-s3-read
[[/term]]
EC2 launch করার সময় (Lab 6) **IAM instance profile = ec2-s3-read** দিন। তখন server-এ:
[[term title="On the EC2 instance – no keys needed"]]
$ aws s3 ls
$ curl http://169.254.169.254/latest/meta-data/iam/security-credentials/ec2-s3-read
[[/term]]
#explain
**Trust policy** বলে কে role নিতে পারবে (এখানে EC2 service); **permission policy** বলে role কী পারবে (S3 read)। Credential ঘণ্টায় ঘণ্টায় auto-rotate হয়।
#expected
EC2 থেকে key ছাড়াই `aws s3 ls` কাজ করে।

@step Access key ও rotation
#purpose
CLI-র জন্য access key লাগে; এটা গোপন ও নিয়মিত বদলানোর জিনিস।
#config
IAM → user → Security credentials → **Create access key** (CLI use case) → একবারই দেখায়, নিরাপদে রাখুন (`~/.aws/credentials`, Lab 5)।
[[term title="List and rotate keys"]]
$ aws iam list-access-keys --user-name nadia
$ aws iam create-access-key --user-name nadia      # নতুন key
$ aws iam update-access-key --user-name nadia --access-key-id AKIA... --status Inactive
$ aws iam delete-access-key --user-name nadia --access-key-id AKIA...   # পুরনো
[[/term]]
#explain
Rotation: নতুন key বানিয়ে, app-এ বসিয়ে, কাজ নিশ্চিত হলে পুরনোটা Inactive তারপর delete। Key কখনো code/git-এ রাখবেন না; সম্ভব হলে IAM Identity Center (SSO) ব্যবহার করুন।
#expected
Key rotate করতে পারেন, পুরনোটা মুছে যায়।

@verify
[[term title="Verify access"]]
$ aws iam get-account-summary | grep -E "Users|Groups|MFADevices"
$ aws iam simulate-principal-policy \
    --policy-source-arn arn:aws:iam::123456789012:user/nadia \
    --action-names iam:CreateUser s3:PutObject
[[/term]]
- Policy simulator-এ nadia-র `iam:CreateUser` **denied**, `s3:PutObject` **allowed**।
- rahman সব পারে, root বন্ধ।
- Credential report: `aws iam generate-credential-report` → সবার MFA আছে কিনা।

@trouble
Problem | Cause | Fix
Access denied যদিও policy আছে | explicit Deny বা SCP (Organizations) | effective policy দেখুন, Deny সরান
Root key খুঁজে পাচ্ছি | পুরনো account | Security credentials → delete
EC2 থেকে S3 কাজ করে না | instance profile লাগানো হয়নি | launch-এ IAM role, বা attach করুন
Console login fail | wrong account ID/alias | sign-in URL-এ account alias
MFA হারিয়ে গেছে | device বদল | root/admin দিয়ে deactivate ও re-add

@summary
Root lock ও MFA করলাম, admin ও developer group-ভিত্তিক user, least-privilege custom billing policy, EC2-র জন্য key-ছাড়া S3 role, access key rotation এবং policy simulator দিয়ে যাচাই করলাম – AWS নিরাপত্তার ভিত্তি।

@outcomes
- IAM user, group, policy, role-এর পার্থক্য বুঝবেন
- Least-privilege policy লিখতে পারবেন
- Service role দিয়ে key ছাড়া access দিতে পারবেন
- Access key নিরাপদে rotate করতে পারবেন

@practice
1. একটা policy লিখুন যা শুধু "GreenLeaf-" দিয়ে শুরু S3 bucket-এ access দেয় (Resource ARN দিয়ে)।
2. Condition যোগ করুন: MFA ছাড়া কোনো delete নয় (`aws:MultiFactorAuthPresent`)।
3. Cross-account role বানিয়ে অন্য account-কে আপনার S3 read দিন।

@seo
description: AWS Cloud Lab 4 বাংলায়: IAM root account security, MFA, user group policy, least privilege custom policy JSON, EC2 IAM role, access key rotation ও policy simulator – AWS CLI step-by-step।
keywords: AWS IAM bangla, IAM role, least privilege policy, MFA AWS, access key rotation, IAM group policy, AWS security lab
LAB,
];
