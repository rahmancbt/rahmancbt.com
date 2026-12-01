<?php
return [
    'title'   => 'AWS Cloud Lab 11: CloudFront CDN ও Private S3 – Static Website, OAC, HTTPS, Cache ও Invalidation',
    'cat'     => 'aws',
    'date'    => '2026-11-26',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/aws-lab-11-cloudfront-s3-static-site.svg',
    'summary' => 'Private S3 bucket (Block Public Access), CloudFront distribution, Origin Access Control দিয়ে শুধু CloudFront-কে bucket access, us-east-1 ACM certificate ও custom domain, cache behavior ও TTL, invalidation, এবং security header।',
    'lab'     => <<<'LAB'
@overview
Static website (HTML/CSS/JS, images) EC2-তে রাখার দরকার নেই। **S3** সস্তায় file রাখে, **CloudFront** সেগুলো বিশ্বজুড়ে edge location-এ cache করে – দ্রুত, HTTPS, সস্তা, auto-scale। নিরাপদ pattern: bucket **private**, শুধু CloudFront access করে (**OAC**)।

অংশ | কাজ
S3 bucket | file storage (private)
CloudFront | global CDN, cache, HTTPS, custom domain
OAC (Origin Access Control) | শুধু CloudFront-কে private bucket পড়তে দেয়
Cache / TTL | কতক্ষণ edge-এ রাখবে
Invalidation | নতুন file-এর জন্য cache মুছে ফেলা

@scenario
GreenLeaf-এর marketing landing page ও সব ছবি static। লক্ষ্য: private S3-তে রেখে CloudFront দিয়ে `www.greenleaforganic.example`-এ দ্রুত HTTPS site, bucket কখনো public নয়।

@objectives
- S3 bucket (Block Public Access on)
- Static file upload
- CloudFront distribution
- OAC ও bucket policy
- us-east-1 ACM + alternate domain
- Default root object ও error page
- Cache behavior, TTL ও invalidation
- Security header

@requirements
- Lab 10-এর hosted zone
- CLI
- কিছু static file (index.html, css, images)

@topology
Visitors → CloudFront (edge, HTTPS, OAC) → private S3 bucket। (উপরের diagram)

@table
Item | Value
Bucket | greenleaf-site-2026 (private, BPA on)
CloudFront | custom domain www.greenleaforganic.example
OAC | CloudFront → bucket (signed)
Certificate | ACM us-east-1 (*.greenleaforganic.example)
Default root | index.html; 404 → error.html

@step Private S3 bucket ও upload
#purpose
File রাখা, কিন্তু public নয় (CloudFront হয়ে access)।
#config
[[term title="Create a private bucket"]]
$ aws s3api create-bucket --bucket greenleaf-site-2026 \
    --region ap-south-1 --create-bucket-configuration LocationConstraint=ap-south-1
$ aws s3api put-public-access-block --bucket greenleaf-site-2026 \
    --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true
$ aws s3 sync ./site/ s3://greenleaf-site-2026/ --cache-control "max-age=86400"
[[/term]]
#explain
**Block Public Access** চারটাই true = bucket কখনো accidentally public হবে না। পুরনো "S3 static website hosting" public bucket চায়; আধুনিক ও নিরাপদ উপায় CloudFront + OAC।
#expected
File upload, bucket private।

@step CloudFront distribution ও OAC
#purpose
CDN তৈরি এবং শুধু তাকে bucket পড়তে দেওয়া।
#config
Console-এ সবচেয়ে সহজ: **CloudFront → Create distribution** → Origin = S3 bucket → **Origin access: Origin access control (OAC)** → "Create new OAC" → CloudFront "copy policy" দেখাবে → bucket policy-তে বসান।
CLI-তে OAC:
[[term title="Origin access control"]]
$ aws cloudfront create-origin-access-control --origin-access-control-config '{
    "Name":"greenleaf-oac","OriginAccessControlOriginType":"s3",
    "SigningBehavior":"always","SigningProtocol":"sigv4"}'
[[/term]]
Bucket policy (শুধু এই distribution-কে):
<pre class="code"><code>{ "Version":"2012-10-17","Statement":[{
  "Effect":"Allow",
  "Principal":{"Service":"cloudfront.amazonaws.com"},
  "Action":"s3:GetObject",
  "Resource":"arn:aws:s3:::greenleaf-site-2026/*",
  "Condition":{"StringEquals":{"AWS:SourceArn":"arn:aws:cloudfront::123456789012:distribution/EDFDVBD6"}}
}]}</code></pre>
#explain
OAC CloudFront-এর request-কে sign করে; bucket policy শুধু ঐ distribution-এর request গ্রহণ করে। সরাসরি S3 URL দিলে Access Denied।
#expected
Distribution তৈরি, OAC যুক্ত।

@step Certificate, custom domain ও root object
#purpose
HTTPS custom domain ও default page।
#config
- **Certificate us-east-1-এ** request করুন (CloudFront শুধু us-east-1 cert নেয়) – Lab 10-এর মতো DNS validation।
- Distribution settings: **Alternate domain (CNAME)** = www.greenleaforganic.example, custom SSL certificate বাছুন।
- **Default root object** = index.html।
- Error page: 403/404 → /error.html (SPA হলে 403→/index.html 200)।
- Route 53-তে `www` → CloudFront alias (Lab 10-এর মতো)।
#explain
S3-এ "folder" open করলে index.html দেখানোর জন্য CloudFront Function বা default root object লাগে (CloudFront subfolder index স্বয়ংক্রিয় দেখায় না)।
#expected
`https://www.greenleaforganic.example` site দেখায়।

@step Cache behavior, TTL ও security header
#purpose
Cache tuning ও browser নিরাপত্তা।
#config
- Cache policy: HTML ছোট TTL (যেমন 300s), hashed asset (app.abc123.js) লম্বা TTL (১ বছর, immutable)।
- Compression (gzip/brotli) on।
- **Response headers policy**: HSTS, X-Content-Type-Options, X-Frame-Options, CSP।
[[term title="Attach a security headers policy (console: Response headers policies)"]]
$ aws cloudfront list-response-headers-policies --type managed \
    --query "ResponseHeadersPolicyList.Items[].ResponseHeadersPolicy.ResponseHeadersPolicyConfig.Name"
# e.g. "SecurityHeadersPolicy" distribution-এর behavior-এ attach
[[/term]]
#explain
`Cache-Control` header (S3 object-এ বা CloudFront policy-তে) ঠিক করলে hit ratio বাড়ে, origin-এ কম যায়, দ্রুত ও সস্তা।
#expected
HTML আপডেট দ্রুত, asset লম্বা cache; security header আসে।

@step Invalidation
#purpose
নতুন file deploy-এর পরে পুরনো cache মুছে ফেলা।
#config
[[term title="Deploy and invalidate"]]
$ aws s3 sync ./site/ s3://greenleaf-site-2026/ --delete
$ aws cloudfront create-invalidation --distribution-id EDFDVBD6 --paths "/*"
[[/term]]
#explain
প্রতি মাসে ১০০০ path invalidation ফ্রি। ভালো উপায়: file নাম hash করা (app.abc123.js); তখন index.html শুধু invalidate করলেই হয়, বাকিটা নতুন নামে auto।
#expected
আপডেট কয়েক সেকেন্ডে সব edge-এ।

@verify
[[term title="Verify"]]
$ curl -I https://www.greenleaforganic.example | grep -i "x-cache\|strict-transport"
#  X-Cache: Hit from cloudfront
$ curl -s https://greenleaf-site-2026.s3.ap-south-1.amazonaws.com/index.html   # Access Denied (private)
[[/term]]
- CloudFront দিয়ে site খোলে, X-Cache: Hit।
- সরাসরি S3 URL → Access Denied (private)।
- Security header আসে, HTTPS valid।

@trouble
Problem | Cause | Fix
AccessDenied CloudFront-এও | bucket policy OAC-কে allow করে না | policy-তে SourceArn
সরাসরি S3 খোলে | bucket public | Block Public Access on
Certificate পছন্দ করা যায় না | cert us-east-1-এ নয় | us-east-1-এ request
পুরনো content থেকে যায় | cache | invalidation বা hashed নাম
Subfolder 403 | default root/index নেই | default root object, CloudFront Function

@summary
Private S3 bucket (Block Public Access) + CloudFront + OAC দিয়ে নিরাপদ static site বানালাম, us-east-1 certificate ও custom domain, cache/TTL ও security header, এবং invalidation দিয়ে deploy শিখলাম।

@outcomes
- নিরাপদ static site hosting (S3 private + CloudFront) করতে পারবেন
- OAC ও bucket policy বুঝবেন
- Cache tuning ও invalidation করতে পারবেন
- CDN-এর সুবিধা ব্যাখ্যা করতে পারবেন

@practice
1. CloudFront Function দিয়ে subfolder-এ index.html auto-serve করুন।
2. S3 → CloudFront deploy GitHub Actions/CLI script-এ বানান।
3. একটা ছবির TTL ছোট ও বড় করে X-Cache ও load time তুলনা করুন।

@seo
description: AWS Cloud Lab 11 বাংলায়: CloudFront CDN, private S3 bucket OAC, static website HTTPS, ACM us-east-1 certificate, cache TTL, invalidation ও security headers – AWS CLI step-by-step।
keywords: AWS CloudFront bangla, S3 static website, origin access control OAC, CloudFront HTTPS, cache invalidation, CDN AWS, private S3
LAB,
];
