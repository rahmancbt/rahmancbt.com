<?php
return [
    'title'   => 'AWS Cloud Lab 10: Route 53 DNS ও HTTPS – Hosted Zone, Record, ACM Certificate, ALB-এ TLS ও HTTP→HTTPS Redirect',
    'cat'     => 'aws',
    'date'    => '2026-11-24',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/aws-lab-10-route53-acm-https.svg',
    'summary' => 'Route 53 hosted zone ও record type (A, alias, CNAME, MX), domain-কে ALB-এ alias, ACM দিয়ে free TLS certificate (DNS validation), ALB-এ 443 listener ও certificate, 80→443 redirect, এবং health check ও failover routing।',
    'lab'     => <<<'LAB'
@overview
মানুষ IP মনে রাখে না, নাম মনে রাখে – **Route 53** হলো AWS-এর DNS। আর আজকের web-এ **HTTPS** বাধ্যতামূলক; **ACM** (Certificate Manager) free TLS certificate দেয় ও auto-renew করে। এই lab-এ GreenLeaf-এর ALB-কে custom domain ও HTTPS দেব।

DNS record | কাজ
A | নাম → IPv4
Alias (Route 53) | নাম → AWS resource (ALB, CloudFront, S3) – ফ্রি, apex domain-এ কাজ করে
CNAME | নাম → আরেক নাম (apex-এ নয়)
MX | mail server
TXT | verification, SPF (Lab marketing-10)

@scenario
GreenLeaf-এর domain `greenleaforganic.example`। লক্ষ্য: `shop.greenleaforganic.example` ও apex domain ALB-এ, HTTPS সহ, HTTP এলে HTTPS-এ redirect।

@objectives
- Hosted zone ও name server
- Record type (A, alias, CNAME, MX)
- Domain → ALB alias
- ACM certificate (DNS validation)
- ALB 443 listener + certificate
- HTTP→HTTPS redirect
- Health check ও failover routing

@requirements
- একটা domain (Route 53-তে register বা অন্য registrar)
- Lab 8-এর ALB
- CLI

@topology
Visitor → Route 53 (alias) → HTTPS ALB (ACM cert) → EC2। (উপরের diagram)

@table
Record | Type | Value
greenleaforganic.example | A (alias) | web-alb
shop.greenleaforganic.example | A (alias) | web-alb
www | CNAME | greenleaforganic.example
Certificate | ACM | greenleaforganic.example + *.greenleaforganic.example
ALB listener | 443 (cert), 80 → redirect 443

@step Hosted zone
#purpose
Domain-এর DNS record রাখার জায়গা।
#config
[[term title="Create hosted zone"]]
$ aws route53 create-hosted-zone --name greenleaforganic.example \
    --caller-reference $(date +%s)
$ aws route53 list-resource-record-sets --hosted-zone-id Z123 \
    --query "ResourceRecordSets[?Type=='NS']"
[[/term]]
#explain
Route 53 ৪টা name server (NS) দেয়। Domain অন্য registrar-এ থাকলে সেখানে এই NS বসান; Route 53-তে register করলে auto। Propagation-এ কয়েক ঘণ্টা লাগতে পারে।
#expected
Hosted zone ও NS record।

@step ACM certificate (DNS validation)
#purpose
Free TLS certificate; auto-renew।
#config
[[term title="Request certificate"]]
$ aws acm request-certificate --domain-name greenleaforganic.example \
    --subject-alternative-names "*.greenleaforganic.example" \
    --validation-method DNS --region ap-south-1
$ aws acm describe-certificate --certificate-arn arn:...:certificate/xxxx \
    --query "Certificate.DomainValidationOptions[].ResourceRecord"
[[/term]]
ACM-এর দেওয়া CNAME record Route 53-তে যোগ করুন (console-এ "Create records in Route 53" এক click করে):
[[term title="Add validation CNAME (Route 53 does it automatically from console)"]]
$ aws route53 change-resource-record-sets --hosted-zone-id Z123 --change-batch '{
  "Changes":[{"Action":"UPSERT","ResourceRecordSet":{
    "Name":"_abc.greenleaforganic.example","Type":"CNAME","TTL":300,
    "ResourceRecords":[{"Value":"_xyz.acm-validations.aws."}]}}]}'
[[/term]]
#explain
- **ALB-এর জন্য certificate ALB-র region-এ**; CloudFront-এর জন্য (Lab 11) **us-east-1**-এ।
- DNS validation হলে certificate নিজে renew হয় (email validation-এ হয় না)।
- কয়েক মিনিটে "Issued"।
#expected
Certificate status "Issued"।

@step Domain → ALB alias record
#purpose
নাম লিখলে ALB-তে যাবে।
#config
[[term title="Alias record to ALB"]]
$ ALBDNS=$(aws elbv2 describe-load-balancers --names web-alb --query "LoadBalancers[0].DNSName" --output text)
$ ALBZONE=$(aws elbv2 describe-load-balancers --names web-alb --query "LoadBalancers[0].CanonicalHostedZoneId" --output text)
$ aws route53 change-resource-record-sets --hosted-zone-id Z123 --change-batch '{
  "Changes":[{"Action":"UPSERT","ResourceRecordSet":{
    "Name":"shop.greenleaforganic.example","Type":"A",
    "AliasTarget":{"HostedZoneId":"'$ALBZONE'","DNSName":"'$ALBDNS'","EvaluateTargetHealth":true}}}]}'
[[/term]]
#explain
**Alias** record AWS resource-এ পয়েন্ট করে, ফ্রি, এবং apex domain-এও কাজ করে (CNAME যেখানে পারে না)। `EvaluateTargetHealth` দিলে ALB unhealthy হলে DNS সাড়া দেয় না।
#expected
`dig shop.greenleaforganic.example` ALB-র IP দেখায়।

@step ALB 443 listener + certificate
#purpose
HTTPS চালু করা।
#config
[[term title="HTTPS listener"]]
$ CERT=$(aws acm list-certificates --query "CertificateSummaryList[?DomainName=='greenleaforganic.example'].CertificateArn" --output text)
$ TG=$(aws elbv2 describe-target-groups --names web-tg --query "TargetGroups[0].TargetGroupArn" --output text)
$ ALB=$(aws elbv2 describe-load-balancers --names web-alb --query "LoadBalancers[0].LoadBalancerArn" --output text)
$ aws elbv2 create-listener --load-balancer-arn $ALB --protocol HTTPS --port 443 \
    --certificates CertificateArn=$CERT \
    --ssl-policy ELBSecurityPolicy-TLS13-1-2-2021-06 \
    --default-actions Type=forward,TargetGroupArn=$TG
[[/term]]
#explain
ALB-sg-তে 443 inbound খুলুন। SSL policy দিয়ে পুরনো TLS (1.0/1.1) বন্ধ। EC2 পর্যন্ত HTTP (TLS termination at ALB) বা re-encrypt – এখানে termination।
#expected
`https://shop.greenleaforganic.example` padlock সহ খোলে।

@step HTTP→HTTPS redirect
#purpose
কেউ http:// দিলে স্বয়ংক্রিয়ভাবে https://।
#config
[[term title="Modify port 80 to redirect"]]
$ L80=$(aws elbv2 describe-listeners --load-balancer-arn $ALB --query "Listeners[?Port==\`80\`].ListenerArn" --output text)
$ aws elbv2 modify-listener --listener-arn $L80 \
    --default-actions '[{"Type":"redirect","RedirectConfig":{"Protocol":"HTTPS","Port":"443","StatusCode":"HTTP_301"}}]'
[[/term]]
#explain
301 (permanent) redirect SEO-র জন্য ভালো। HSTS header (app/nginx-এ) দিলে browser পরেরবার সরাসরি HTTPS।
#expected
`http://` দিলে `https://`-এ redirect।

@step Health check ও failover routing (ঐচ্ছিক)
#purpose
Primary region down হলে backup-এ পাঠানো।
#config
[[term title="Route 53 health check + failover"]]
$ aws route53 create-health-check --caller-reference $(date +%s) --health-check-config '{
    "Type":"HTTPS","FullyQualifiedDomainName":"shop.greenleaforganic.example","Port":443,"ResourcePath":"/"}'
# primary record: Failover=PRIMARY + health check; secondary: Failover=SECONDARY (অন্য region ALB/S3)
[[/term]]
#explain
Routing policy: Simple, Weighted (A/B), Latency (নিকটতম region), Failover (DR), Geolocation। Failover disaster recovery-র জন্য।
#expected
Primary unhealthy হলে secondary-তে যায়।

@verify
[[term title="Verify"]]
$ dig +short shop.greenleaforganic.example
$ curl -I http://shop.greenleaforganic.example        # 301 → https
$ curl -I https://shop.greenleaforganic.example       # 200, valid cert
$ aws acm describe-certificate --certificate-arn $CERT --query "Certificate.Status"
[[/term]]
- HTTPS valid certificate সহ কাজ করে।
- HTTP → HTTPS redirect।
- Apex ও shop দুটোই ALB-তে।

@trouble
Problem | Cause | Fix
Certificate "Pending validation" | CNAME record নেই | validation record যোগ
NET::ERR_CERT | ভুল region cert বা domain mismatch | ALB region-এ cert, SAN ঠিক
Domain resolve হয় না | registrar-এ NS বসানো হয়নি | Route 53-র NS registrar-এ
443 timeout | ALB-sg-তে 443 নেই | inbound 443 allow
Mixed content warning | page-এ http:// link | সব https://, HSTS

@summary
Hosted zone ও record বুঝে domain-কে ALB-তে alias করলাম, ACM দিয়ে free TLS certificate (DNS validation), ALB-তে 443 listener ও certificate, 80→443 redirect এবং health-check-ভিত্তিক failover routing শিখলাম।

@outcomes
- Route 53 record ও alias ব্যবহার করতে পারবেন
- ACM certificate নিয়ে HTTPS চালু করতে পারবেন
- HTTP→HTTPS redirect করতে পারবেন
- Routing policy বুঝবেন

@practice
1. `www`-কে apex-এ redirect করুন।
2. Weighted routing দিয়ে ১০ % traffic নতুন version-এ পাঠান।
3. MX ও SPF/DKIM record যোগ করুন (email-এর জন্য)।

@seo
description: AWS Cloud Lab 10 বাংলায়: Route 53 hosted zone, DNS record alias CNAME, ACM TLS certificate DNS validation, ALB HTTPS listener, HTTP to HTTPS redirect ও failover routing – AWS CLI।
keywords: AWS Route 53 bangla, ACM certificate, HTTPS ALB, alias record, DNS validation, http to https redirect, route 53 failover
LAB,
];
