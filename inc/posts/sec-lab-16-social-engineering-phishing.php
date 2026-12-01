<?php
return [
    'title'   => 'Cyber Security Lab 16: Social Engineering ও Phishing – Authorised Awareness Campaign (GoPhish) ও Defence',
    'cat'     => 'security',
    'date'    => '2026-11-15',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/sec-lab-16-social-engineering-phishing.svg',
    'summary' => 'মানুষই দুর্বলতম স্তর: social engineering-এর ধরন, GoPhish দিয়ে একটা authorised phishing awareness campaign (sending profile, landing page, template, tracking), ফলাফল বিশ্লেষণ, এবং কারিগরি ও মানবিক defence (SPF/DKIM/DMARC, MFA, training, reporting)।',
    'lab'     => <<<'LAB'
@overview
সবচেয়ে উন্নত firewall-ও কাজ করে না যদি একজন কর্মী malicious link-এ click করে password দিয়ে দেয়। **Social engineering** মানুষের মনস্তত্ত্ব (ভয়, কৌতূহল, কর্তৃত্ব, জরুরিতা) কাজে লাগায়। SOC ও pentest দুই দিকেই এটা গুরুত্বপূর্ণ।

> warn: Phishing campaign **শুধু লিখিত অনুমতি (নিজের organisation/authorised client)-এ**। অনুমতি ছাড়া phishing, credential capture, বা impersonation গুরুতর অপরাধ। এই lab-এ password আসলে **capture করা হয় না** – শুধু click/submit tracking।

ধরন | কী
Phishing | mass email, malicious link/attachment
Spear phishing | নির্দিষ্ট ব্যক্তি, গবেষণাভিত্তিক
Vishing/Smishing | phone/SMS
Pretexting | নকল পরিচয় (IT support)
Baiting | USB drop, free offer

@scenario
আপনার নিজের organisation (বা authorised client) একটা **security awareness** program চায়: কে phishing-এ click করে জানতে এবং তাদের training দিতে। লক্ষ্য: GoPhish দিয়ে একটা নিয়ন্ত্রিত campaign।

@objectives
- Social engineering ধরন ও মনস্তত্ত্ব
- GoPhish setup
- Sending profile (নিজের test SMTP)
- Landing page (credential capture ছাড়া বা শুধু awareness)
- Email template
- Campaign ও tracking
- ফলাফল ও training
- কারিগরি defence

@requirements
- Authorisation (নিজের/client-এর লিখিত অনুমতি)
- GoPhish (self-host, lab-এ)
- test SMTP (Mailhog/own test server), test recipient (নিজের email)

@topology
GoPhish → phishing email + landing page → staff (click/submit) → awareness। (উপরের diagram)

@table
GoPhish অংশ | কাজ
Sending profile | SMTP (কোথা থেকে email)
Landing page | যে page-এ যায় (awareness message)
Email template | email-এর বিষয়বস্তু + tracking
Users & groups | recipient তালিকা
Campaign | সব জোড়া + schedule + result

@step Social engineering মনস্তত্ত্ব
#purpose
কেন মানুষ click করে বোঝা – campaign ও defence দুটোতেই লাগে।
#config
Trigger | উদাহরণ
Authority | "CEO/IT থেকে জরুরি নির্দেশ"
Urgency | "২৪ ঘণ্টায় password বদলান নাহলে account বন্ধ"
Fear | "আপনার account hacked"
Curiosity | "আপনার জন্য একটা document"
Reward | "bonus/gift claim করুন"
#explain
ভালো awareness campaign এই trigger-গুলো ব্যবহার করে বাস্তব phishing-এর মতো – যাতে কর্মীরা আসল আক্রমণ চিনতে শেখে।
#expected
Trigger বুঝে একটা pretext ঠিক করা।

@step GoPhish setup ও sending profile
#purpose
Campaign platform ও কোথা থেকে email।
#config
[[term title="Run GoPhish"]]
$ ./gophish          # admin UI https://127.0.0.1:3333
[[/term]]
Sending Profiles → New: name, SMTP host (নিজের test SMTP/Mailhog), from address (lookalike, যেমন `it-support@c0rp.example` – নিজের test domain)।
#explain
Lab-এ Mailhog/local SMTP ব্যবহার করুন যাতে email বাইরে না যায়। বাস্তব campaign-এ organisation-এর অনুমোদিত mail infra।
#expected
Sending profile test-এ কাজ করে।

@step Landing page (awareness, credential নয়)
#purpose
Click করলে কী দেখবে।
#config
Landing Pages → New → import একটা login-এর মতো page, কিন্তু:
- **"Capture Submitted Data" ও "Capture Passwords" বন্ধ রাখুন** (শুধু click/visit track) – বা submit-এর সাথে সাথে awareness page-এ redirect।
- Redirect to: একটা "You just experienced a phishing simulation" training page।
#explain
আসল password capture করার দরকার নেই (এবং ঝুঁকিপূর্ণ)। শুধু জানা দরকার কে click/submit করল, তারপর সঙ্গে সঙ্গে শিক্ষা।
#expected
Landing page submit-এ training message দেখায়।

@step Email template ও tracking
#purpose
Phishing email + কে খুলল/click করল tracking।
#config
Email Templates → New:
<pre class="code"><code>Subject: [Action Required] Your mailbox is almost full
Body:
আপনার mailbox ৯৮% পূর্ণ। এখনই পরিষ্কার না করলে নতুন email আসবে না।
এখানে login করে quota বাড়ান: {{.URL}}
— IT Support
{{.Tracker}}</code></pre>
#explain
`{{.URL}}` per-recipient unique link (কে click করল জানা যায়), `{{.Tracker}}` invisible pixel (কে email খুলল)। বাস্তব phishing-এর চিহ্ন (ভুল domain, urgency) ইচ্ছাকৃত রাখুন যাতে পরে শেখানো যায়।
#expected
Template তৈরি, tracking সহ।

@step Campaign ও ফলাফল
#purpose
পাঠানো ও কে কী করল।
#config
Users & Groups → recipient (test: নিজের email)। Campaigns → New → template + landing + profile + group → Launch।
Result timeline: Sent → Opened → Clicked → Submitted Data।
#explain
Metric: open rate, click rate, submit rate। লক্ষ্য "ধরা" নয়, **ঝুঁকি মাপা ও কমানো**। বারবার campaign-এ click rate কমা উচিত।
#expected
Campaign-এর result timeline।

@step Training ও defence
#purpose
Campaign-এর আসল উদ্দেশ্য।
#config
যারা click করল | কী
তাৎক্ষণিক | awareness page: কী সন্দেহ করা উচিত ছিল (domain, urgency, link)
Follow-up | short training module
পুনরাবৃত্তি | বেশি click-কারীদের জন্য আলাদা session
কারিগরি defence:
- **SPF, DKIM, DMARC** (Lab marketing-10) – spoofed email reject।
- **MFA** – password ফাঁস হলেও ঢোকা যায় না।
- Email filtering, link rewriting, attachment sandbox।
- "Report phishing" button, দ্রুত IR (Lab 19)।
#explain
Technology + training একসাথে। DMARC `p=reject` আপনার domain-এর নামে spoof ঠেকায়; MFA phishing-এর সবচেয়ে বড় প্রতিরোধ।
#expected
Training ও defence পরিকল্পনা।

@verify
- GoPhish campaign পাঠানো ও tracked।
- Landing page password capture করে না (awareness only)।
- Open/click metric দেখা যায়।
- Defence তালিকা (DMARC, MFA, training)।

@trouble
Problem | Cause | Fix
Email পাঠানো যায় না | SMTP ভুল | test SMTP/Mailhog
Tracking কাজ করে না | image block | {{.URL}} click ভিত্তিক
scope সংশয় | অনুমতি অস্পষ্ট | লিখিত অনুমতি, HR/legal জড়িত
real credential capture | ঝুঁকি/আইন | বন্ধ রাখুন
spoof email reject | DMARC (ভালো) | অনুমোদিত infra

@summary
Social engineering-এর মনস্তত্ত্ব বুঝে GoPhish দিয়ে একটা authorised awareness campaign (sending profile, awareness landing page, tracking template) বানিয়ে ফলাফল মাপলাম এবং training + কারিগরি defence (DMARC, MFA) শিখলাম – শুধু অনুমোদিত পরিসরে।

@outcomes
- Social engineering ধরন ও trigger বুঝবেন
- Authorised phishing simulation চালাতে পারবেন
- ফলাফল দিয়ে ঝুঁকি মাপতে পারবেন
- মানবিক ও কারিগরি defence পরিকল্পনা করতে পারবেন

@practice
1. দুটো ভিন্ন pretext-এর click rate তুলনা করুন।
2. নিজের domain-এ DMARC `p=reject` সেট করে spoof test করুন।
3. একটা ৫-মিনিটের awareness training outline লিখুন।

@seo
description: Cyber Security Lab 16 বাংলায়: social engineering, phishing awareness campaign GoPhish, sending profile landing page template tracking, result ও defence DMARC MFA training – authorised ethical।
keywords: phishing awareness bangla, gophish, social engineering, security awareness training, DMARC MFA, phishing simulation, spear phishing
LAB,
];
