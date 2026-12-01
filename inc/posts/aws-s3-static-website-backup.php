<?php
return [
    'title'   => 'AWS Cloud Lab 3: Amazon S3 Static Website ও প্রতিরাতের Office Backup',
    'cat'     => 'aws',
    'date'    => '2026-11-10',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/aws-s3-static-website-backup.svg',
    'summary' => 'S3 bucket থেকে server ছাড়াই website host করা, তারপর versioning ও lifecycle rule সহ আরেকটা private bucket-এ office file share-এর প্রতিরাতের backup এবং দরকারে পুরনো version restore।',
    'lab'     => <<<'LAB'
@overview
**Amazon S3** file (object) রাখে bucket-এ। দুটো প্রতিদিনের ব্যবহার: server ছাড়া simple website host করা, আর office data-র off-site copy রাখা, যাতে আগুন, চুরি বা ransomware-এ সব হারিয়ে না যায়।

@scenario
একটা training center-এর দুটো চাহিদা: (১) একটা simple course website কম খরচে online রাখা, (২) office file server (/srv/shares)-এর data প্রতিরাতে cloud-এ backup রাখা, যাতে কেউ ভুল করে file মুছলে বা ransomware এলে পুরনো version ফেরত আনা যায়।

@objectives
- S3 bucket-এ static website hosting চালু করা
- Bucket policy দিয়ে শুধু public read অনুমতি দেওয়া
- Private backup bucket-এ versioning চালু করা
- Lifecycle rule দিয়ে খরচ কমানো
- `aws s3 sync` ও cron দিয়ে প্রতিরাতে backup
- পুরনো version থেকে file restore করা

@requirements
- AWS account ও AWS CLI v2
- Website-এর file (index.html, 404.html, css)
- Linux file server (backup-এর জন্য) বা Windows server
- Backup-এর জন্য আলাদা IAM user (শুধু ওই bucket-এর অনুমতি)

@topology
Visitors → S3 website bucket (HTTP)। Office file server → `aws s3 sync` প্রতিরাত ২টায় → S3 backup bucket (versioning) → ৩০ দিন পরে Glacier Instant Retrieval।

@table
Bucket | Access | Settings | Purpose
rahman-training-site-2026 | Public read | Static website hosting | Course website
office-backup-dhaka-2026 | Private | Versioning + lifecycle | Office backup

@step Website bucket তৈরি ও hosting চালু করা
#purpose
S3 নিজেই web server হিসেবে HTML file serve করতে পারে।
#config
[[term title="AWS CLI - website bucket"]]
$ aws s3 mb s3://rahman-training-site-2026 --region ap-south-1
make_bucket: rahman-training-site-2026
$ aws s3 website s3://rahman-training-site-2026 --index-document index.html --error-document 404.html
$ aws s3api put-public-access-block --bucket rahman-training-site-2026 --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=false,RestrictPublicBuckets=false
[[/term]]
#explain
- Bucket নাম সারা বিশ্বে unique হতে হয়।
- নতুন bucket-এ সব public access বন্ধ থাকে; website-এর জন্য শুধু bucket policy অনুমতি দিচ্ছি, পুরনো ACL বন্ধই থাকছে।
#expected
Bucket তৈরি এবং website configuration সেট।

@step Public read bucket policy দেওয়া ও file upload
#purpose
Visitor শুধু file পড়তে পারবে; list, পরিবর্তন বা মুছতে পারবে না।
#config
`policy.json`:
<pre class="code"><code>{
  "Version": "2012-10-17",
  "Statement": [{
    "Sid": "PublicReadForWebsite",
    "Effect": "Allow",
    "Principal": "*",
    "Action": "s3:GetObject",
    "Resource": "arn:aws:s3:::rahman-training-site-2026/*"
  }]
}</code></pre>
[[term title="AWS CLI - publish the site"]]
$ aws s3api put-bucket-policy --bucket rahman-training-site-2026 --policy file://policy.json
$ aws s3 sync ./site s3://rahman-training-site-2026 --delete
upload: site/index.html to s3://rahman-training-site-2026/index.html
upload: site/404.html to s3://rahman-training-site-2026/404.html
[[/term]]
#explain
- `s3:GetObject` → শুধু পড়া।
- `sync --delete` → local folder-এ নেই এমন file bucket থেকেও মুছে দেয়, ফলে website হুবহু local-এর মতো।
#expected
Website endpoint খুললে index page দেখাবে।

@step Backup bucket-এ versioning চালু করা
#purpose
Versioning থাকলে file বদলালে বা মুছলে পুরনো version থেকে যায়। Ransomware file encrypt করে sync হয়ে গেলেও আগের ভালো version ফিরে পাওয়া যায়।
#config
[[term title="AWS CLI - backup bucket"]]
$ aws s3 mb s3://office-backup-dhaka-2026 --region ap-south-1
$ aws s3api put-bucket-versioning --bucket office-backup-dhaka-2026 --versioning-configuration Status=Enabled
$ aws s3api get-bucket-versioning --bucket office-backup-dhaka-2026
{
    "Status": "Enabled"
}
[[/term]]
#explain
Backup bucket সম্পূর্ণ private থাকবে; কোনো public policy নয়।
#expected
Status "Enabled"।

@step Lifecycle rule দিয়ে খরচ কমানো
#purpose
পুরনো backup কম দামের storage class-এ নেওয়া আর অনেক পুরনো version মুছে ফেলা।
#config
`lifecycle.json`:
<pre class="code"><code>{
  "Rules": [{
    "ID": "backup-tiering",
    "Status": "Enabled",
    "Filter": { "Prefix": "shares/" },
    "Transitions": [{ "Days": 30, "StorageClass": "GLACIER_IR" }],
    "NoncurrentVersionExpiration": { "NoncurrentDays": 90 }
  }]
}</code></pre>
[[term title="AWS CLI - lifecycle"]]
$ aws s3api put-bucket-lifecycle-configuration --bucket office-backup-dhaka-2026 --lifecycle-configuration file://lifecycle.json
[[/term]]
#explain
- ৩০ দিন পরে file **Glacier Instant Retrieval**-এ (সস্তা, কিন্তু দ্রুত ফেরত পাওয়া যায়)।
- ৯০ দিনের বেশি পুরনো non-current version মুছে যাবে।
#expected
কোনো error নেই।

@step প্রথম backup ও প্রতিরাতের schedule
#purpose
File server-এর data cloud-এ পাঠানো এবং প্রতিদিন নিজে থেকে চালানো।
#config
[[term title="File server - first backup"]]
$ aws s3 sync /srv/shares s3://office-backup-dhaka-2026/shares --only-show-errors
$ aws s3 ls s3://office-backup-dhaka-2026/shares/ --recursive --summarize | tail -2
Total Objects: 18342
   Total Size: 41728301920
[[/term]]
তারপর `crontab -e`-এ যোগ করুন (প্রতিরাত ২টায়):
<pre class="code"><code>0 2 * * * aws s3 sync /srv/shares s3://office-backup-dhaka-2026/shares --only-show-errors >> /var/log/s3-backup.log 2>&1</code></pre>
#explain
- `sync` শুধু নতুন বা বদলানো file পাঠায়, তাই প্রথমবারের পরে দ্রুত হয়।
- Windows server-এ একই command Task Scheduler দিয়ে চালান (`aws s3 sync D:\Shares s3://...`)।
#expected
প্রথম sync শেষে total object ও size দেখাবে।

@verify
**১. Website:**
[[term title="Your laptop - website check"]]
$ curl -I http://rahman-training-site-2026.s3-website.ap-south-1.amazonaws.com
HTTP/1.1 200 OK
Server: AmazonS3
[[/term]]
**২. পুরনো version থেকে restore:**
[[term title="AWS CLI - restore a file"]]
$ aws s3api list-object-versions --bucket office-backup-dhaka-2026 --prefix shares/Accounts/salary-2026.xlsx --query "Versions[].[VersionId,LastModified]" --output text
3HL4kqtJlcpXroDTDmJ.rmSpXd3dIbrHY  2026-11-28T20:00:14+00:00
Gm2fZt8b0kY0QpR1jL6nXvW9sAe7cUdH  2026-11-27T20:00:11+00:00
$ aws s3api get-object --bucket office-backup-dhaka-2026 --key shares/Accounts/salary-2026.xlsx --version-id Gm2fZt8b0kY0QpR1jL6nXvW9sAe7cUdH salary-2026.xlsx
[[/term]]
**৩. Backup bucket private কিনা:** browser-এ bucket-এর object URL খুললে "Access Denied" আসা উচিত।

**Lab সফল যদি:** Website খোলে, backup প্রতিরাতে চলে, এবং পুরনো version থেকে file ফেরত আনা যায়।

> tip: HTTPS ও নিজের domain-এর জন্য S3-এর সামনে CloudFront আর AWS Certificate Manager-এর free certificate ব্যবহার করুন; S3 website endpoint শুধু HTTP।

@trouble
Problem | Possible Cause | Solution
Website-এ 403 Forbidden | Bucket policy নেই বা public access block চালু | Policy দিন ও BlockPublicPolicy=false
Website-এ 404 | index.html নেই বা নাম ভুল | File-এর নাম ও location check
"BucketAlreadyExists" | নাম অন্য কেউ ব্যবহার করছে | Unique নাম দিন
Cron backup চলে না | Cron-এ AWS credential/PATH নেই | Full path (`/usr/local/bin/aws`) ও root-এর credential ব্যবহার করুন

@summary
আমরা S3 bucket থেকে static website host করেছি এবং শুধু read অনুমতি দিয়েছি। আলাদা private bucket-এ versioning ও lifecycle rule দিয়ে office data-র প্রতিরাতের backup বানিয়েছি এবং পুরনো version থেকে file restore করেছি। এটা 3-2-1 backup নিয়মের off-site অংশ।

@outcomes
- S3 static website hosting configure করতে পারবেন
- Bucket policy ও public access block বুঝবেন
- Versioning ও lifecycle দিয়ে নিরাপদ ও সাশ্রয়ী backup বানাতে পারবেন
- S3 থেকে file-এর নির্দিষ্ট version restore করতে পারবেন

@practice
- শুধু backup bucket-এ লেখার অনুমতি সহ একটা IAM policy লিখুন।
- Object Lock চালু করে backup-কে ransomware-proof করার ধারণা নিন।
- CloudFront দিয়ে website-এ HTTPS দিন।

@seo
description: Amazon S3 static website hosting ও office backup বাংলায় step-by-step: bucket policy, versioning, lifecycle rule, aws s3 sync ও restore। AWS S3 lab।
keywords: Amazon S3 tutorial, S3 static website, S3 backup, S3 versioning, lifecycle rule, AWS বাংলা
LAB,
];
