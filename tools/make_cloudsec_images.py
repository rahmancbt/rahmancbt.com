#!/usr/bin/env python3
"""Diagrams and console/dashboard illustrations for the AWS Cloud and Cyber
Security lab series. Architecture diagrams -> images/blog/<slug>.svg;
dashboard/console screens (drawn illustrations, not screenshots) ->
images/blog/cloud/*.svg and images/blog/sec/*.svg.
Run from the repo root: python3 tools/make_cloudsec_images.py"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make_blog_images as mb
import make_marketing_images as mk

N, L, make = mb.N, mb.L, mb.make
CLOUD = os.path.join(mb.ROOT, 'images', 'blog', 'cloud')
SEC = os.path.join(mb.ROOT, 'images', 'blog', 'sec')
os.makedirs(CLOUD, exist_ok=True)
os.makedirs(SEC, exist_ok=True)

AWS = '#ff9900'   # AWS orange
AWSB = '#232f3e'  # AWS navy
GRN = '#16a34a'
RED = '#dc2626'
PUR = '#7c3aed'
BLU = '#2563eb'

def screen(outdir, *a, **k):
    old = mk.OUT
    mk.OUT = outdir
    try:
        mk.screen(*a, **k)
    finally:
        mk.OUT = old

# =====================================================================
# AWS architecture diagrams (lab 4-15)
# =====================================================================
def svc(x, y, abbr, label, sub=(), color=AWS, size=92, fs=22, lp='below'):
    return N('box', x, y, label, list(sub), text=abbr, color=color, size=size, fs=fs, lp=lp)

# Lab 4 - IAM
make('aws-lab-04-iam-users-roles-policies', 'AWS Cloud Lab 4', 'IAM: users, groups, roles, policies and MFA',
     'Stop using the root account; least-privilege access for people and services',
     {'root': svc(800, 200, 'ROOT', 'Root account', ['lock away + MFA'], color=RED, lp='above'),
      'admin': svc(380, 470, 'IAM', 'Admins group', ['AdministratorAccess'], color=AWSB),
      'dev': svc(800, 470, 'IAM', 'Developers group', ['PowerUser, no IAM'], color=AWSB),
      'bill': svc(1220, 470, 'IAM', 'Billing group', ['Billing only'], color=AWSB),
      'u1': svc(380, 740, 'USER', 'rahman', ['MFA on'], color=GRN, size=76, fs=18),
      'u2': svc(800, 740, 'USER', 'nadia', ['MFA on'], color=GRN, size=76, fs=18),
      'role': svc(1220, 740, 'ROLE', 'EC2 role', ['S3 read, no keys'], color=PUR, size=86)},
     [L('root', 'admin', style='flow'), L('root', 'dev', style='flow'), L('root', 'bill', style='flow'),
      L('admin', 'u1'), L('dev', 'u2'), L('bill', 'u2', style='flow'), L('dev', 'role', style='flow', mid='assumes', mc='#c4b5fd')])

# Lab 5 - billing / cost
make('aws-lab-05-cli-billing-cost-management', 'AWS Cloud Lab 5', 'AWS CLI, budgets, billing alarms and the free tier',
     'Set up the CLI and never get a surprise bill',
     {'pc': N('laptop', 320, 470, 'Your PC', ['aws cli + profiles'], lp='left'),
      'iam': svc(720, 470, 'IAM', 'CLI user', ['access key', 'MFA'], color=AWSB),
      'bud': svc(1120, 320, 'BUDGET', 'Budgets', ['$10 / month'], color=AWS, size=100),
      'cw': svc(1120, 640, 'CW', 'CloudWatch alarm', ['EstimatedCharges > $8'], color=PUR),
      'sns': svc(1440, 480, 'SNS', 'Email alert', [], color=GRN, size=80, fs=18, lp='below')},
     [L('pc', 'iam', mid='aws configure', mc='#fbbf24'), L('iam', 'bud', style='flow'), L('iam', 'cw', style='flow'),
      L('bud', 'sns', style='flow'), L('cw', 'sns', style='flow')])

# Lab 6 - EC2 deep
make('aws-lab-06-ec2-ami-ebs-snapshots', 'AWS Cloud Lab 6', 'EC2 in depth: AMI, user-data, EBS, snapshots and Elastic IP',
     'Build a reusable server image and protect its data',
     {'ami': svc(320, 320, 'AMI', 'Golden AMI', ['nginx + app baked in'], color=AWSB, lp='above'),
      'ec2': svc(800, 470, 'EC2', 'web01', ['t3.micro', 'user-data bootstrap'], color=AWS, size=104, fs=24),
      'ebs': svc(800, 760, 'EBS', 'gp3 volume', ['/dev/xvdf  20 GB'], color=BLU, lp='below'),
      'snap': svc(1230, 760, 'SNAP', 'Snapshots', ['daily, DLM'], color=PUR),
      'eip': svc(1230, 320, 'EIP', 'Elastic IP', ['13.x.x.x'], color=GRN, lp='above'),
      'net': N('cloud', 1230, 470, text='Internet')},
     [L('ami', 'ec2', style='flow', mid='launch', mc='#fbbf24'), L('ec2', 'ebs'), L('ebs', 'snap', style='flow', mid='backup', mc='#c4b5fd'),
      L('ec2', 'eip'), L('eip', 'net', style='wan')])

# Lab 7 - SG / NACL / bastion
make('aws-lab-07-security-groups-nacl-bastion', 'AWS Cloud Lab 7', 'Security Groups, NACLs and a bastion host',
     'Only the bastion is exposed; app and database stay private',
     {'net': N('cloud', 220, 470, text='Admin IP'),
      'bast': svc(640, 320, 'EC2', 'Bastion', ['public subnet', 'SSH 22 from my IP'], color=AWS, lp='above'),
      'app': svc(1050, 470, 'EC2', 'app01', ['private subnet', 'SSH from bastion SG'], color=AWSB),
      'db': svc(1400, 470, 'RDS', 'database', ['3306 from app SG'], color=BLU, lp='below')},
     [L('net', 'bast', style='wan', mid='SSH', mc='#34d399'), L('bast', 'app', mid='SSH (SG ref)', mc='#fbbf24'), L('app', 'db', mid='3306', mc='#60a5fa')],
     [dict(box=(430, 230, 400, 420), label='Public subnet', color='#34d399'), dict(box=(900, 300, 620, 340), label='Private subnet', color='#f87171')])

# Lab 8 - ALB + ASG
make('aws-lab-08-alb-auto-scaling', 'AWS Cloud Lab 8', 'Load balancing and auto scaling (ALB + ASG)',
     'Traffic spreads across servers; the group grows and shrinks on demand',
     {'net': N('cloud', 240, 470, text='Users'),
      'alb': svc(640, 470, 'ALB', 'Application LB', ['2 AZs, health checks'], color=AWS, size=104, fs=22),
      'a': svc(1080, 300, 'EC2', 'web (AZ-a)', [], color=AWSB, size=82, fs=18),
      'b': svc(1080, 470, 'EC2', 'web (AZ-b)', [], color=AWSB, size=82, fs=18),
      'c': svc(1080, 640, 'EC2', 'web (scale-out)', [], color=GRN, size=82, fs=18),
      'asg': svc(1420, 470, 'ASG', 'Auto Scaling', ['min 2 max 6', 'CPU > 60 %'], color=PUR)},
     [L('net', 'alb', style='wan'), L('alb', 'a'), L('alb', 'b'), L('alb', 'c'), L('asg', 'c', style='flow', mid='adds / removes', mc='#c4b5fd')],
     [dict(box=(1000, 230, 540, 500), label='Auto Scaling Group (target group)', color='#22d3ee')])

# Lab 9 - RDS
make('aws-lab-09-rds-mysql-multi-az', 'AWS Cloud Lab 9', 'Managed database: Amazon RDS (MySQL, Multi-AZ)',
     'A highly available database with automatic backups and failover',
     {'app': svc(360, 470, 'EC2', 'app server', ['private subnet'], color=AWSB),
      'rds': svc(840, 350, 'RDS', 'Primary', ['db.t3.micro', 'AZ-a'], color=BLU, size=104, fs=22),
      'stby': svc(840, 640, 'RDS', 'Standby', ['AZ-b, sync'], color=PUR, size=92, lp='below'),
      'bk': svc(1270, 350, 'BK', 'Backups', ['7-day, snapshots'], color=GRN),
      'read': svc(1270, 640, 'RDS', 'Read replica', ['reports'], color='#0891b2', lp='below')},
     [L('app', 'rds', mid='3306', mc='#60a5fa'), L('rds', 'stby', style='flow', mid='sync replicate', mc='#c4b5fd'), L('rds', 'bk', style='flow'), L('rds', 'read', style='flow', mid='async', mc='#67e8f9')])

# Lab 10 - Route 53 + ACM + HTTPS
make('aws-lab-10-route53-acm-https', 'AWS Cloud Lab 10', 'DNS and HTTPS: Route 53 + ACM certificate',
     'A custom domain with a free TLS certificate on the load balancer',
     {'user': N('laptop', 280, 470, 'Visitor', ['shop.example.com']),
      'r53': svc(680, 470, 'R53', 'Route 53', ['A / alias record'], color=AWS, size=100),
      'acm': svc(680, 760, 'ACM', 'Certificate', ['*.example.com'], color=GRN, lp='below'),
      'alb': svc(1120, 470, 'ALB', 'HTTPS LB', ['443, cert attached', '80 -> 443'], color=AWSB, size=100),
      'ec2': svc(1460, 470, 'EC2', 'web', [], color=BLU, size=80, fs=18)},
     [L('user', 'r53', mid='DNS lookup', mc='#fbbf24'), L('r53', 'alb', style='wan', mid='alias', mc='#34d399'), L('acm', 'alb', style='flow', mid='TLS cert', mc='#86efac'), L('alb', 'ec2')])

# Lab 11 - CloudFront + S3
make('aws-lab-11-cloudfront-s3-static-site', 'AWS Cloud Lab 11', 'Global CDN: CloudFront + private S3 (OAC)',
     'A fast, cached, HTTPS static site; the bucket stays private',
     {'user': N('users', 260, 470, 'Visitors', ['worldwide']),
      'edge': svc(700, 470, 'CF', 'CloudFront', ['edge cache', 'HTTPS, OAC'], color=AWS, size=104, fs=22),
      's3': svc(1180, 470, 'S3', 'site bucket', ['private', 'Block Public Access ON'], color=GRN, size=100),
      'acm2': svc(700, 760, 'ACM', 'Certificate', ['us-east-1'], color=BLU, lp='below')},
     [L('user', 'edge', style='wan', mid='HTTPS', mc='#34d399'), L('edge', 's3', mid='OAC (signed)', mc='#fbbf24'), L('acm2', 'edge', style='flow')])

# Lab 12 - serverless
make('aws-lab-12-lambda-api-gateway-dynamodb', 'AWS Cloud Lab 12', 'Serverless: Lambda + API Gateway + DynamoDB',
     'A REST API with no servers to manage, pay per request',
     {'user': N('laptop', 260, 470, 'Client', ['GET / POST']),
      'api': svc(660, 470, 'API', 'API Gateway', ['/contacts', 'throttling'], color=AWS, size=100),
      'fn': svc(1080, 470, 'λ', 'Lambda', ['Python handler', 'IAM role'], color=AWSB, size=100, fs=30),
      'ddb': svc(1460, 470, 'DDB', 'DynamoDB', ['contacts table'], color=BLU, size=96)},
     [L('user', 'api', style='wan', mid='HTTPS', mc='#34d399'), L('api', 'fn', mid='invoke', mc='#fbbf24'), L('fn', 'ddb', mid='put / query', mc='#60a5fa')])

# Lab 13 - CloudWatch
make('aws-lab-13-cloudwatch-monitoring-alerts', 'AWS Cloud Lab 13', 'Monitoring and alerts: CloudWatch + SNS',
     'Metrics, logs, dashboards and alarms that email you before users complain',
     {'ec2': svc(340, 330, 'EC2', 'servers', ['CWAgent: CPU, mem, disk'], color=AWSB, lp='above'),
      'rds': svc(340, 640, 'RDS', 'database', ['connections, CPU'], color=BLU, lp='below'),
      'cw': svc(820, 470, 'CW', 'CloudWatch', ['metrics + Logs Insights', 'dashboard'], color=AWS, size=110, fs=22),
      'alarm': svc(1230, 320, 'ALARM', 'Alarms', ['CPU > 80 % 5 min'], color=RED, lp='above'),
      'sns': svc(1230, 640, 'SNS', 'SNS topic', ['email + SMS'], color=GRN, lp='below')},
     [L('ec2', 'cw', style='flow'), L('rds', 'cw', style='flow'), L('cw', 'alarm', style='flow'), L('alarm', 'sns', style='flow', mid='trigger', mc='#fca5a5')])

# Lab 14 - IaC
make('aws-lab-14-infrastructure-as-code', 'AWS Cloud Lab 14', 'Infrastructure as Code: CloudFormation / Terraform',
     'Build and tear down the whole stack from a text file',
     {'pc': N('laptop', 300, 470, 'Your PC', ['main.tf / template.yaml'], lp='left'),
      'tf': svc(720, 470, 'IaC', 'terraform apply', ['plan -> apply'], color=PUR, size=104, fs=20),
      'vpc': svc(1120, 300, 'VPC', 'VPC + subnets', [], color=AWSB, size=80, fs=18),
      'ec2': svc(1120, 470, 'EC2', 'instances', [], color=AWS, size=80, fs=18),
      'sg': svc(1120, 640, 'SG', 'security groups', [], color=GRN, size=80, fs=18)},
     [L('pc', 'tf', mid='code', mc='#c4b5fd'), L('tf', 'vpc', style='flow'), L('tf', 'ec2', style='flow'), L('tf', 'sg', style='flow')],
     [dict(box=(1040, 230, 320, 500), label='Created from code (repeatable)', color='#22d3ee')])

# Lab 15 - 3-tier capstone
make('aws-lab-15-three-tier-highly-available', 'AWS Cloud Lab 15', 'Capstone: a highly available 3-tier architecture',
     'Public web tier, private app tier and a Multi-AZ database across two zones',
     {'net': N('cloud', 220, 470, text='Users'),
      'r53': svc(430, 470, 'R53', 'Route 53', [], color=AWS, size=74, fs=16, lp='above'),
      'alb': svc(650, 470, 'ALB', 'ALB (public)', ['2 AZ'], color=AWSB, size=84, fs=18),
      'wa': svc(950, 300, 'EC2', 'web AZ-a', [], color=AWS, size=72, fs=15),
      'wb': svc(950, 640, 'EC2', 'web AZ-b', [], color=AWS, size=72, fs=15),
      'aa': svc(1210, 300, 'EC2', 'app AZ-a', [], color='#0891b2', size=72, fs=15),
      'ab': svc(1210, 640, 'EC2', 'app AZ-b', [], color='#0891b2', size=72, fs=15),
      'db': svc(1440, 300, 'RDS', 'primary', [], color=BLU, size=74, fs=16),
      'db2': svc(1440, 640, 'RDS', 'standby', [], color=PUR, size=74, fs=16)},
     [L('net', 'r53', style='wan'), L('r53', 'alb'), L('alb', 'wa'), L('alb', 'wb'), L('wa', 'aa'), L('wb', 'ab'),
      L('aa', 'db', mc='#60a5fa'), L('ab', 'db', mc='#60a5fa'), L('db', 'db2', style='flow', mid='sync', mc='#c4b5fd')],
     [dict(box=(880, 230, 700, 240), label='Availability Zone A', color='#34d399'), dict(box=(880, 560, 700, 240), label='Availability Zone B', color='#fbbf24')])

print('aws diagrams written')

# =====================================================================
# Cyber Security diagrams (lab 5-20)
# =====================================================================
def host(x, y, abbr, label, sub=(), color=AWSB, size=90, fs=20, lp='below'):
    return N('box', x, y, label, list(sub), text=abbr, color=color, size=size, fs=fs, lp=lp)

KALI = '#367bf0'
VICT = '#dc2626'
WIN = '#2563eb'

# Lab 5 - home pentest lab
make('sec-lab-05-build-pentest-lab', 'Cyber Security Lab 5', 'Build your own pentest lab (isolated)',
     'Kali, Metasploitable and a Windows AD on a host-only network you own',
     {'host': host(800, 220, 'HOST', 'Your laptop', ['VirtualBox / VMware'], color='#334155', lp='above', size=104, fs=20),
      'kali': host(380, 500, 'KALI', 'Kali attacker', ['192.168.56.10'], color=KALI),
      'meta': host(800, 500, 'META', 'Metasploitable 2', ['192.168.56.20'], color=VICT),
      'dc': host(1220, 500, 'DC', 'Windows Server AD', ['192.168.56.30'], color=WIN),
      'win': host(1220, 760, 'WIN', 'Windows 10 client', ['192.168.56.31'], color='#0891b2', lp='below')},
     [L('kali', 'meta', mid='attack', mc='#fca5a5'), L('kali', 'dc', mid='attack', mc='#fca5a5'), L('dc', 'win')],
     [dict(box=(250, 400, 1150, 480), label='host-only network 192.168.56.0/24 (no internet)', color='#f87171')])

# Lab 6 - recon / OSINT
make('sec-lab-06-reconnaissance-osint', 'Cyber Security Lab 6', 'Reconnaissance and OSINT',
     'Map the target from public sources before touching it',
     {'t': host(800, 480, 'TGT', 'target.com', ['authorised scope'], color=VICT, size=110, fs=22),
      'who': host(360, 300, 'WHOIS', 'whois / DNS', ['dig, dnsrecon'], color=KALI, size=84, fs=16, lp='above'),
      'sub': host(360, 660, 'SUB', 'subdomains', ['amass, crt.sh'], color=KALI, size=84, fs=16, lp='below'),
      'mail': host(1240, 300, 'MAIL', 'theHarvester', ['emails, names'], color=PUR, size=84, fs=16, lp='above'),
      'shod': host(1240, 660, 'SHODAN', 'Shodan / Google', ['open ports, dorks'], color=GRN, size=84, fs=16, lp='below')},
     [L('who', 't', style='flow'), L('sub', 't', style='flow'), L('mail', 't', style='flow'), L('shod', 't', style='flow')])

# Lab 7 - vuln scan / enum
make('sec-lab-07-vulnerability-scanning-enumeration', 'Cyber Security Lab 7', 'Vulnerability scanning and enumeration',
     'From open ports to named weaknesses and user lists',
     {'kali': host(300, 480, 'KALI', 'Kali', ['nmap -sV -sC'], color=KALI),
      'nmap': host(720, 300, 'NMAP', 'Service + NSE', ['versions, scripts'], color=BLU, lp='above'),
      'nessus': host(720, 660, 'NESSUS', 'Nessus / OpenVAS', ['CVE report'], color=GRN, lp='below'),
      'enum': host(1150, 300, 'SMB', 'enum4linux', ['shares, users'], color=PUR, lp='above'),
      'web': host(1150, 660, 'WEB', 'gobuster / nikto', ['hidden paths'], color='#ea580c', lp='below'),
      't': host(1500, 480, 'TGT', 'target', [], color=VICT, size=80, fs=18)},
     [L('kali', 'nmap', style='flow'), L('kali', 'nessus', style='flow'), L('nmap', 'enum'), L('nmap', 'web'), L('enum', 't'), L('web', 't'), L('nessus', 't', style='flow')])

# Lab 8 - web hacking 1
make('sec-lab-08-web-owasp-sql-injection', 'Cyber Security Lab 8', 'Web hacking 1: OWASP Top 10 and SQL injection',
     'Intercept with Burp, find and exploit an injection in DVWA',
     {'kali': host(320, 480, 'KALI', 'Browser + Burp', ['proxy 127.0.0.1:8080'], color=KALI, size=104, fs=18),
      'burp': host(760, 480, 'BURP', 'Burp Suite', ['intercept, repeater'], color='#ea580c', size=104, fs=20),
      'app': host(1180, 480, 'DVWA', 'Web app', ['login form'], color=VICT, size=96),
      'db': host(1500, 480, 'SQL', 'database', ['dumped users'], color=BLU, size=80, fs=18)},
     [L('kali', 'burp', mid='HTTP', mc='#fbbf24'), L('burp', 'app', mid="' OR 1=1 --", mc='#fca5a5'), L('app', 'db', mid='leaks', mc='#60a5fa')])

# Lab 9 - web hacking 2
make('sec-lab-09-web-xss-upload-command-injection', 'Cyber Security Lab 9', 'Web hacking 2: XSS, file upload and command injection',
     'Three more OWASP classes that lead to full compromise',
     {'a': host(360, 300, 'XSS', 'Stored XSS', ['steal session'], color=PUR, lp='above'),
      'b': host(360, 660, 'UPLOAD', 'File upload', ['web shell .php'], color='#ea580c', lp='below'),
      'c': host(360, 480, 'CMD', 'Command inj.', ['; id ; cat /etc/passwd'], color=VICT, lp='left'),
      'app': host(900, 480, 'APP', 'Vulnerable app', [], color=AWSB, size=100),
      'shell': host(1360, 480, 'SHELL', 'Reverse shell', ['www-data@victim'], color=GRN, size=96)},
     [L('a', 'app', style='flow'), L('b', 'app', style='flow'), L('c', 'app', style='flow'), L('app', 'shell', mid='RCE', mc='#86efac')])

# Lab 10 - password attacks
make('sec-lab-10-password-attacks-cracking', 'Cyber Security Lab 10', 'Password attacks and cracking',
     'Online brute force with Hydra, offline cracking with John and Hashcat',
     {'word': host(320, 480, 'LIST', 'Wordlist', ['rockyou.txt', 'rules'], color='#334155'),
      'hydra': host(720, 300, 'HYDRA', 'Online (Hydra)', ['SSH, HTTP form'], color=VICT, lp='above'),
      'hash': host(720, 660, 'HASH', 'Offline', ['John, Hashcat'], color=KALI, lp='below'),
      'svc': host(1150, 300, 'SVC', 'Live service', ['rate-limited'], color=AWSB, lp='above'),
      'file': host(1150, 660, 'FILE', 'Captured hashes', ['/etc/shadow, NTLM'], color=BLU, lp='below'),
      'pw': host(1500, 480, 'PW', 'Password', ['cracked!'], color=GRN, size=80, fs=18)},
     [L('word', 'hydra', style='flow'), L('word', 'hash', style='flow'), L('hydra', 'svc'), L('hash', 'file'), L('svc', 'pw', style='flow'), L('file', 'pw', style='flow')])

# Lab 11 - metasploit
make('sec-lab-11-metasploit-exploitation', 'Cyber Security Lab 11', 'Exploitation with Metasploit and Meterpreter',
     'From a known CVE to a session, then post-exploitation',
     {'kali': host(340, 480, 'MSF', 'Kali + msfconsole', ['search, use, set, run'], color=KALI, size=108, fs=18),
      'exp': host(800, 300, 'EXPLOIT', 'Exploit module', ['payload + LHOST'], color=VICT, lp='above'),
      'meta': host(800, 660, 'META', 'Metasploitable', ['vulnerable service'], color=AWSB, lp='below'),
      'sess': host(1260, 480, 'SESS', 'Meterpreter', ['sysinfo, hashdump', 'pivot'], color=GRN, size=100)},
     [L('kali', 'exp', style='flow'), L('exp', 'meta', mid='run', mc='#fca5a5'), L('meta', 'sess', style='flow', mid='session opened', mc='#86efac')])

# Lab 12 - windows privesc
make('sec-lab-12-windows-privilege-escalation', 'Cyber Security Lab 12', 'Windows privilege escalation (OSCP style)',
     'From a low user to SYSTEM using WinPEAS findings',
     {'low': host(340, 480, 'USER', 'Low-priv shell', ['user@WIN10'], color='#0891b2', size=100),
      'enum': host(780, 480, 'WINPEAS', 'Enumerate', ['WinPEAS, whoami /priv'], color=KALI, size=108, fs=18),
      'v1': host(1180, 300, 'SVC', 'Unquoted service', ['writable path'], color=PUR, lp='above'),
      'v2': host(1180, 480, 'TOKEN', 'Token / privilege', ['SeImpersonate'], color='#ea580c'),
      'v3': host(1180, 660, 'AU', 'AlwaysInstall', ['Elevated MSI'], color=VICT, lp='below'),
      'sys': host(1520, 480, 'SYS', 'SYSTEM', ['full control'], color=GRN, size=84, fs=18)},
     [L('low', 'enum', style='flow'), L('enum', 'v1'), L('enum', 'v2'), L('enum', 'v3'), L('v2', 'sys', style='flow', mid='escalate', mc='#86efac')])

# Lab 13 - linux privesc
make('sec-lab-13-linux-privilege-escalation', 'Cyber Security Lab 13', 'Linux privilege escalation',
     'From www-data to root with LinPEAS findings',
     {'low': host(340, 480, 'WWW', 'www-data shell', [], color='#0891b2', size=96),
      'enum': host(780, 480, 'LINPEAS', 'Enumerate', ['LinPEAS, sudo -l'], color=KALI, size=108, fs=18),
      'v1': host(1180, 300, 'SUID', 'SUID binary', ['GTFOBins'], color=PUR, lp='above'),
      'v2': host(1180, 480, 'SUDO', 'sudo misconfig', ['NOPASSWD'], color='#ea580c'),
      'v3': host(1180, 660, 'CRON', 'Writable cron', ['runs as root'], color=VICT, lp='below'),
      'root': host(1520, 480, 'ROOT', 'root', ['# whoami'], color=GRN, size=84, fs=18)},
     [L('low', 'enum', style='flow'), L('enum', 'v1'), L('enum', 'v2'), L('enum', 'v3'), L('v2', 'root', style='flow', mid='escalate', mc='#86efac')])

# Lab 14 - AD attacks
make('sec-lab-14-active-directory-attacks', 'Cyber Security Lab 14', 'Active Directory attacks',
     'Kerberoasting, BloodHound paths and pass-the-hash to Domain Admin',
     {'kali': host(300, 480, 'KALI', 'Attacker', ['low-priv domain user'], color=KALI),
      'kerb': host(720, 300, 'KERB', 'Kerberoast', ['crack SPN TGS'], color='#ea580c', lp='above'),
      'bh': host(720, 660, 'BH', 'BloodHound', ['shortest path'], color=PUR, lp='below'),
      'pth': host(1150, 480, 'PTH', 'Pass-the-hash', ['NTLM reuse'], color=VICT),
      'da': host(1520, 480, 'DA', 'Domain Admin', ['full domain'], color=GRN, size=90, fs=18)},
     [L('kali', 'kerb', style='flow'), L('kali', 'bh', style='flow'), L('kerb', 'pth'), L('bh', 'pth'), L('pth', 'da', style='flow', mid='compromise', mc='#86efac')])

# Lab 15 - wireless
make('sec-lab-15-wireless-security-wpa2', 'Cyber Security Lab 15', 'Wireless security: WPA2 handshake capture',
     'Capture a 4-way handshake on your own AP and test its passphrase',
     {'ap': host(800, 250, 'AP', 'Your test AP', ['WPA2-PSK'], color=AWSB, lp='above', size=96),
      'client': host(1200, 500, 'STA', 'Your phone', ['reconnect'], color='#0891b2'),
      'kali': host(400, 500, 'KALI', 'Kali + monitor', ['airodump-ng'], color=KALI, size=104, fs=18),
      'cap': host(760, 720, 'CAP', '.cap handshake', ['aircrack-ng / hashcat'], color=VICT, lp='below')},
     [L('kali', 'ap', style='flow', mid='listen', mc='#fbbf24'), L('client', 'ap', style='flow', mid='4-way', mc='#67e8f9'), L('ap', 'cap', style='flow'), L('cap', 'kali', style='flow', mid='crack', mc='#fca5a5')])

# Lab 16 - phishing
make('sec-lab-16-social-engineering-phishing', 'Cyber Security Lab 16', 'Social engineering and phishing simulation',
     'An authorised awareness campaign with GoPhish, then training',
     {'gp': host(360, 480, 'GOPHISH', 'GoPhish server', ['campaign, tracking'], color=PUR, size=108, fs=18),
      'mail': host(800, 300, 'MAIL', 'Phishing email', ['lookalike sender'], color='#ea580c', lp='above'),
      'page': host(800, 660, 'PAGE', 'Landing page', ['captured (no real pw)'], color=VICT, lp='below'),
      'staff': host(1200, 480, 'STAFF', 'Employees', ['who clicked?'], color='#0891b2', size=96),
      'train': host(1520, 480, 'TRAIN', 'Awareness', ['training'], color=GRN, size=84, fs=18)},
     [L('gp', 'mail', style='flow'), L('gp', 'page', style='flow'), L('mail', 'staff'), L('page', 'staff'), L('staff', 'train', style='flow', mid='result', mc='#86efac')])

# Lab 17 - SIEM
make('sec-lab-17-siem-log-monitoring-soc', 'Cyber Security Lab 17', 'SIEM and log monitoring (SOC analyst)',
     'Ship logs to Wazuh/ELK, alert on attacks and triage like a SOC',
     {'ep': host(340, 300, 'EP', 'Endpoints', ['Wazuh agent'], color='#0891b2', lp='above'),
      'srv': host(340, 660, 'SRV', 'Servers / firewall', ['syslog'], color=AWSB, lp='below'),
      'siem': host(820, 480, 'SIEM', 'Wazuh + ELK', ['rules, correlation', 'dashboards'], color=PUR, size=112, fs=20),
      'alert': host(1240, 300, 'ALERT', 'Detections', ['brute force, IoC'], color=VICT, lp='above'),
      'soc': host(1240, 660, 'SOC', 'Analyst', ['triage, escalate'], color=GRN, lp='below')},
     [L('ep', 'siem', style='flow'), L('srv', 'siem', style='flow'), L('siem', 'alert', style='flow'), L('alert', 'soc', style='flow', mid='investigate', mc='#fca5a5')])

# Lab 18 - IDS/IPS
make('sec-lab-18-ids-ips-network-detection', 'Cyber Security Lab 18', 'Network detection: Suricata, Zeek and Security Onion',
     'See the attack on the wire with signature and behaviour detection',
     {'tap': host(800, 250, 'TAP', 'SPAN / tap', ['mirror traffic'], color='#334155', lp='above', size=90),
      'att': host(360, 500, 'ATT', 'Attacker', ['nmap, exploit'], color=VICT),
      'srv': host(1240, 500, 'SRV', 'Protected host', [], color=AWSB),
      'ids': host(800, 520, 'IDS', 'Security Onion', ['Suricata + Zeek', 'alerts'], color=PUR, size=112, fs=20, lp='below')},
     [L('att', 'srv', style='flow', mid='attack', mc='#fca5a5'), L('tap', 'ids', style='flow', mid='copy', mc='#c4b5fd')])

# Lab 19 - IR / forensics
make('sec-lab-19-incident-response-forensics', 'Cyber Security Lab 19', 'Incident response and digital forensics',
     'Contain, collect, analyse memory and disk, map to MITRE ATT&CK',
     {'det': host(300, 480, 'ALERT', 'Detection', ['SIEM alert'], color=VICT, size=88, fs=18),
      'cont': host(640, 480, 'CONTAIN', 'Isolate host', ['preserve'], color='#ea580c', size=92, fs=16),
      'mem': host(1000, 300, 'MEM', 'Volatility', ['memory dump'], color=KALI, lp='above'),
      'disk': host(1000, 660, 'DISK', 'Autopsy', ['disk image'], color=BLU, lp='below'),
      'att': host(1380, 480, 'ATT&CK', 'MITRE map', ['TTPs, report'], color=GRN, size=92, fs=16)},
     [L('det', 'cont', style='flow'), L('cont', 'mem', style='flow'), L('cont', 'disk', style='flow'), L('mem', 'att'), L('disk', 'att')])

# Lab 20 - reporting capstone
make('sec-lab-20-pentest-reporting-methodology', 'Cyber Security Lab 20', 'Capstone: pentest methodology and reporting',
     'Run a full engagement and write the report that makes it useful',
     {'s': host(1,1,'','',color='#334155',size=1,fs=1)},
     [], [])
# redo lab 20 with a proper flow
mk2 = make
make('sec-lab-20-pentest-reporting-methodology', 'Cyber Security Lab 20', 'Capstone: pentest methodology and reporting',
     'Recon to report: the full engagement and a professional deliverable',
     {'a': host(240, 480, 'SCOPE', 'Scope + rules', [], color='#334155', size=86, fs=15),
      'b': host(520, 480, 'RECON', 'Recon', [], color=KALI, size=80, fs=15),
      'c': host(780, 480, 'EXPLOIT', 'Exploit', [], color=VICT, size=84, fs=14),
      'd': host(1050, 480, 'PRIVESC', 'Priv-esc', [], color='#ea580c', size=84, fs=14),
      'e': host(1320, 480, 'REPORT', 'Report + CVSS', ['retest'], color=GRN, size=96, fs=16)},
     [L('a', 'b', style='flow'), L('b', 'c', style='flow'), L('c', 'd', style='flow'), L('d', 'e', style='flow')])

print('security diagrams written')

# =====================================================================
# Console / dashboard illustrations (drawn, not screenshots)
# =====================================================================
# ---- AWS console screens
AWSNAV = ['Dashboard', 'Instances', 'Images (AMI)', 'Volumes', 'Snapshots', 'Security Groups', 'Elastic IPs', 'Load Balancers', 'Auto Scaling']
screen(CLOUD, 'aws-iam-mfa', 'AWS Console', 'console.aws.amazon.com/iam/home#/security_credentials', AWS,
       ['Dashboard', 'Users', 'User groups', 'Roles', 'Policies', 'Identity providers', 'Account settings'], 'Users',
       title='IAM > Users > rahman > Security credentials',
       blocks=[dict(t='fields', items=[('Console access', 'Enabled', 'check'), ('Multi-factor authentication (MFA)', 'Authenticator app assigned', 'check'),
                                        ('Access keys', '1 active (CLI) – rotate every 90 days', 'text'), ('Permissions', 'Group: Developers (PowerUserAccess)', 'text')]),
               dict(t='text', s='Root account: no access keys, hardware/virtual MFA on, used only for billing and account settings.', size=15)],
       marks=['Multi-factor authentication (MFA)', 'Access keys'],
       note=('Least privilege: give the group a policy, put users in the group.', ['An EC2 role gives the server temporary credentials – never put access keys on a server.']))
screen(CLOUD, 'aws-cost-explorer', 'AWS Console', 'console.aws.amazon.com/billing  ·  Budgets', AWS,
       ['Home', 'Bills', 'Payments', 'Cost Explorer', 'Budgets', 'Free Tier', 'Billing preferences'], 'Budgets',
       title='Billing > Budgets > Monthly cost budget',
       blocks=[dict(t='fields', items=[('Budget name', 'monthly-10-usd', 'text'), ('Period', 'Monthly', 'drop'), ('Budgeted amount', '$10.00', 'text'),
                                        ('Alert 1', 'Actual > 80 % ($8) → email', 'text'), ('Alert 2', 'Forecasted > 100 % → email', 'text')]),
               dict(t='cards', items=[('This month', '$3.42', 'of $10'), ('Forecast', '$7.90', 'under budget'), ('Free Tier', '12 months', 'EC2 t2/t3.micro 750h')])],
       marks=['Budgeted amount', 'Alert 1'])
screen(CLOUD, 'aws-cloudwatch-dashboard', 'AWS Console', 'console.aws.amazon.com/cloudwatch  ·  Dashboards', AWS,
       ['Dashboards', 'Alarms', 'Logs', 'Logs Insights', 'Metrics', 'Events'], 'Dashboards',
       title='CloudWatch > Dashboard: web-prod',
       blocks=[dict(t='cards', items=[('CPUUtilization (avg)', '34 %', 'ok'), ('ALB 5xx (5 min)', '2', 'ok'), ('Healthy hosts', '2 / 2', ''), ('RDS connections', '18', '')]),
               dict(t='row', items=[dict(t='chart', kind='line', label='EC2 CPU %', values=[22, 28, 31, 55, 78, 62, 40, 35, 33, 30, 29, 34]),
                                    dict(t='table', cols=[('Alarm', 240), ('State', 130), ('Metric', 180)], hl=1, rows=[['high-cpu', 'OK', 'CPU > 80 % 5m'], ['alb-5xx', '~In alarm', '5xx > 10'], ['low-healthy', 'OK', 'Healthy < 2']])])],
       marks=['card:CPUUtilization (avg)', 'row:1'])

# ---- Security tool screens
screen(SEC, 'sec-nessus-scan', 'Nessus', 'https://kali:8834  ·  Scans > Office internal', GRN,
       ['Scans', 'Policies', 'Plugins', 'Settings'], 'Scans', title='Scan results – Metasploitable 2 (192.168.56.20)',
       blocks=[dict(t='cards', items=[('Critical', '7', ''), ('High', '12', ''), ('Medium', '24', ''), ('Info', '96', '')]),
               dict(t='table', cols=[('Severity', 140), ('Name', 440), ('CVE', 220), ('Port', 120)], hl=0, rows=[
                   ['~Critical', 'vsftpd 2.3.4 backdoor', 'CVE-2011-2523', '21/tcp'], ['~Critical', 'UnrealIRCd backdoor', 'CVE-2010-2075', '6667/tcp'],
                   ['~High', 'Samba usermap script RCE', 'CVE-2007-2447', '445/tcp'], ['High', 'Apache Tomcat default creds', '–', '8180/tcp']])],
       marks=['card:Critical', 'row:0'],
       note=('A scanner finds and names weaknesses; it does not prove exploitability.', ['Verify each critical finding by hand (Lab 11) before you report it.']))
screen(SEC, 'sec-burp-repeater', 'Burp Suite', 'Burp Suite Community  ·  Repeater', '#ea580c',
       ['Dashboard', 'Target', 'Proxy', 'Intruder', 'Repeater', 'Decoder', 'Comparer'], 'Repeater',
       title='Repeater – SQL injection in the login form',
       blocks=[dict(t='row', items=[
           dict(t='code', lines=['POST /vulnerabilities/sqli/ HTTP/1.1', 'Host: dvwa.local', 'Cookie: security=low; PHPSESSID=…', '',
                                  "id=1' UNION SELECT user,password", '   FROM users-- -&Submit=Submit']),
           dict(t='code', lines=['HTTP/1.1 200 OK', '', 'First name: admin', 'Surname: 5f4dcc3b5aa765d61d8327', '', 'First name: gordonb', 'Surname: e99a18c428cb38d5f260…'])]),
           dict(t='text', s='The UNION query returns usernames and password hashes in the page – a classic in-band SQL injection.', size=15)],
       marks=['code'],
       note=('Only test apps you own or are authorised to test (DVWA on your lab).', ['Then crack the hashes offline in Lab 10 and report the fix: parameterised queries.']))
screen(SEC, 'sec-bloodhound', 'BloodHound', 'BloodHound  ·  Analysis', PUR,
       title='Shortest path to Domain Admins', dark=True,
       blocks=[dict(t='text', s='LOWPRIV@CORP.LOCAL  — MemberOf →  HELPDESK\nHELPDESK  — GenericAll →  SVC_SQL (Kerberoastable)\nSVC_SQL  — AdminTo →  SRV-DB01\nSRV-DB01  — HasSession →  DOMAIN ADMIN  ✦', size=17, fill='#111827', weight=700),
               dict(t='table', cols=[('Node', 300), ('Type', 180), ('Risk', 300)], hl=1, rows=[
                   ['LOWPRIV', 'User', 'our foothold'], ['SVC_SQL', 'Service account', '~Kerberoastable (crackable TGS)'], ['Domain Admins', 'Group', '~goal']])],
       marks=['row:1'],
       note=('BloodHound turns AD into a graph and finds the easiest path to Domain Admin.', ['Defenders use the same map to cut those edges (tiering, LAPS, no reused admin rights).']))
WZNAV = ['Overview', 'Security events', 'Integrity monitoring', 'Vulnerabilities', 'MITRE ATT&CK', 'Agents']
screen(SEC, 'sec-wazuh-dashboard', 'Wazuh', 'https://wazuh.local  ·  Security events', PUR, WZNAV, 'Security events',
       title='Security events – last 24 hours',
       blocks=[dict(t='cards', items=[('Total alerts', '4,812', ''), ('Level 12+ (critical)', '9', ''), ('Authentication failures', '1,204', '+'), ('Agents active', '14 / 14', '')]),
               dict(t='table', cols=[('Time', 120), ('Agent', 150), ('Rule', 120), ('Description', 430), ('Level', 100)], hl=2, rows=[
                   ['10:12', 'web01', '5712', 'sshd: possible breakin – many failed logins', '10'], ['10:14', 'web01', '5720', 'sshd: brute force (multiple auth failures)', '~12'],
                   ['10:31', 'dc01', '60122', 'Windows: multiple logon failures (4625)', '~12'], ['11:02', 'web01', '554', 'File added to /var/www (FIM)', '7']])],
       marks=['card:Level 12+ (critical)', 'row:1'],
       note=('A SOC analyst triages: is this a real attack, what is the scope, what next?', ['Rule 5720 = brute force → check source IP, block it, confirm no success (Lab 19 if compromised).']))
screen(SEC, 'sec-security-onion', 'Security Onion', 'https://securityonion.local  ·  Alerts', '#16a34a',
       ['Overview', 'Alerts', 'Dashboards', 'Hunt', 'PCAP', 'Grid'], 'Alerts', title='Suricata alerts – attack from 192.168.56.10',
       blocks=[dict(t='table', cols=[('Count', 100), ('Rule (signature)', 460), ('Category', 220), ('Src', 160), ('Dst', 160)], hl=1, rows=[
           ['214', 'ET SCAN Nmap Scripting Engine', 'Attempted Recon', '…56.10', '…56.20'], ['3', 'ET EXPLOIT VSFTPD Backdoor User Login', '~A Network Trojan', '…56.10', '…56.20'],
           ['1', 'GPL ATTACK_RESPONSE id check returned root', '~Successful Admin', '…56.20', '…56.10'], ['42', 'ET POLICY Suspicious inbound to mySQL', 'Policy', '…56.10', '…56.20']])],
       marks=['row:1'],
       note=('Signature IDS (Suricata) matches known attacks; Zeek logs the behaviour for hunting.', ['The "id check returned root" alert means the exploit worked – escalate to incident response.']))
screen(SEC, 'sec-volatility', 'Terminal', 'analyst@soc:~  ·  Volatility 3 memory analysis', '#334155', dark=True,
       title='Volatility 3 – analysing memory.raw',
       blocks=[dict(t='code', lines=['$ vol -f memory.raw windows.pslist | grep -i powershell',
                                      '  4812  3120  powershell.exe   0x...  10  ...',
                                      '$ vol -f memory.raw windows.netscan | grep ESTABLISHED',
                                      '  TCP  10.0.0.5:51022  45.33.x.x:4444  ESTABLISHED  4812',
                                      '$ vol -f memory.raw windows.cmdline --pid 4812',
                                      '  powershell -enc SQBFAFgAIAAo...   (base64 download-cradle)'])],
       marks=['code'],
       note=('Memory shows what disk hides: a PowerShell process with a C2 connection on port 4444.', ['Map it to MITRE ATT&CK (T1059.001, T1071) and write the timeline in the report.']))

print('cloud/sec dashboards written')
