<?php
return [
    'title'   => 'AWS Cloud Lab 3: Amazon S3 static website and nightly office backups',
    'cat'     => 'aws',
    'date'    => '2026-11-10',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/aws-s3-static-website-backup.svg',
    'summary' => 'Host a simple website straight from an S3 bucket, then use a second, private bucket with versioning and lifecycle rules to back up office file shares every night.',
    'body'    => <<<'HTML'
<p class="lead">Amazon S3 stores files ("objects") in buckets. Two everyday uses: hosting a simple website without a server, and keeping an off-site copy of office data so a fire, theft or ransomware attack does not destroy everything.</p>

<h2>Part 1: Static website</h2>
<p>Bucket names are global, so pick something unique.</p>
[[term title="AWS CLI - website bucket"]]
$ aws s3 mb s3://rahman-training-site-2026 --region ap-south-1
make_bucket: rahman-training-site-2026
$ aws s3 website s3://rahman-training-site-2026 --index-document index.html --error-document 404.html
$ aws s3api put-public-access-block --bucket rahman-training-site-2026 --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=false,RestrictPublicBuckets=false
[[/term]]
<p>New buckets block all public access. For a public website we allow a bucket policy, while still blocking old-style ACLs. Save this policy as <code>policy.json</code>; it allows anyone to read files, but not to list, change or delete them:</p>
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
upload: site/css/style.css to s3://rahman-training-site-2026/css/style.css
$ curl -I http://rahman-training-site-2026.s3-website.ap-south-1.amazonaws.com
HTTP/1.1 200 OK
Content-Type: text/html
Server: AmazonS3
[[/term]]
<div class="tip"><strong>For a real domain with HTTPS:</strong> put CloudFront in front of the bucket and attach a free certificate from AWS Certificate Manager. The S3 website endpoint itself only supports HTTP.</div>

<h2>Part 2: Nightly backups of office shares</h2>
<p>The backup bucket stays fully private. Versioning keeps old copies when a file is changed or deleted, which protects you if ransomware encrypts the shares and the encrypted files are synced.</p>
[[term title="AWS CLI - backup bucket"]]
$ aws s3 mb s3://office-backup-dhaka-2026 --region ap-south-1
make_bucket: office-backup-dhaka-2026
$ aws s3api put-bucket-versioning --bucket office-backup-dhaka-2026 --versioning-configuration Status=Enabled
$ aws s3api get-bucket-versioning --bucket office-backup-dhaka-2026
{
    "Status": "Enabled"
}
[[/term]]
<p>A lifecycle rule keeps costs low: after 30 days files move to the cheaper Glacier Instant Retrieval class, and old versions are deleted after 90 days. Save as <code>lifecycle.json</code>:</p>
<pre class="code"><code>{
  "Rules": [{
    "ID": "backup-tiering",
    "Status": "Enabled",
    "Filter": { "Prefix": "shares/" },
    "Transitions": [{ "Days": 30, "StorageClass": "GLACIER_IR" }],
    "NoncurrentVersionExpiration": { "NoncurrentDays": 90 }
  }]
}</code></pre>
[[term title="AWS CLI - lifecycle and first backup"]]
$ aws s3api put-bucket-lifecycle-configuration --bucket office-backup-dhaka-2026 --lifecycle-configuration file://lifecycle.json
$ aws s3 sync /srv/shares s3://office-backup-dhaka-2026/shares --only-show-errors
$ aws s3 ls s3://office-backup-dhaka-2026/shares/ --recursive --summarize | tail -2
Total Objects: 18342
   Total Size: 41728301920
[[/term]]

<h2>Run it every night</h2>
<p>On the Linux file server, add a cron job (<code>crontab -e</code>) that runs at 2 a.m.:</p>
<pre class="code"><code>0 2 * * * aws s3 sync /srv/shares s3://office-backup-dhaka-2026/shares --only-show-errors >> /var/log/s3-backup.log 2>&1</code></pre>
<p>On a Windows file server, the same <code>aws s3 sync D:\Shares s3://…</code> command runs from Task Scheduler.</p>

<h2>Restore a file</h2>
[[term title="AWS CLI - restore"]]
$ aws s3api list-object-versions --bucket office-backup-dhaka-2026 --prefix shares/Accounts/salary-2026.xlsx --query "Versions[].[VersionId,LastModified]" --output text
3HL4kqtJlcpXroDTDmJ.rmSpXd3dIbrHY  2026-11-28T20:00:14+00:00
Gm2fZt8b0kY0QpR1jL6nXvW9sAe7cUdH  2026-11-27T20:00:11+00:00
$ aws s3api get-object --bucket office-backup-dhaka-2026 --key shares/Accounts/salary-2026.xlsx --version-id Gm2fZt8b0kY0QpR1jL6nXvW9sAe7cUdH salary-2026.xlsx
[[/term]]

<h2>Backup checklist</h2>
<ul class="checklist">
  <li>Use a dedicated IAM user for backups with access to this one bucket only.</li>
  <li>Test a restore every month. A backup you have never restored is only a hope.</li>
  <li>Keep at least one copy off-site (S3) and one local copy for fast restores.</li>
</ul>
HTML,
];
