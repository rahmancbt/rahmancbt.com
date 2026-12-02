<?php
return [
    'title'   => 'Windows Server Lab 17: AD Certificate Services (PKI) – Enterprise CA, Template ও Auto-Enrollment',
    'cat'     => 'windows',
    'date'    => '2026-12-09',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/windows-server-lab-17-ad-cs-pki.svg',
    'diagram' => false,
    'summary' => 'নিজের PKI: Enterprise Root CA install, certificate template তৈরি/duplicate, GPO দিয়ে computer/user auto-enrollment, web server-এর জন্য TLS certificate issue, এবং CRL/revocation – internal সেবায় বিশ্বাসযোগ্য certificate।',
    'lab'     => <<<'LAB'
@overview
Internal web, RDP, 802.1X, code signing — সবই certificate চায়। নিজের **AD CS** দিয়ে domain-wide trusted certificate issue করা যায় (প্রতিটা cert কেনা ছাড়া)।

@scenario
office.local-এ একটা Enterprise Root CA বসাবেন, auto-enrollment দিয়ে সব domain PC-তে cert দেবেন এবং একটা web server-এ TLS cert issue করবেন।

@objectives
- Enterprise Root CA install
- Certificate template
- Auto-enrollment (GPO)
- Web server TLS cert
- CRL ও revocation

@requirements
- CA01 (member server), DC01, একটা web/IIS server
- Domain admin

@topology
CA01 (Enterprise CA) → auto-enroll domain PC; web server TLS cert; CRL publish।

@step Enterprise Root CA install
#purpose
Domain-trusted CA — issued cert সব domain member বিশ্বাস করে।
#config
[[term title="CA01 - install CA"]]
PS C:\> Install-WindowsFeature AD-Certificate -IncludeManagementTools
PS C:\> Install-AdcsCertificationAuthority -CAType EnterpriseRootCA `
  -CACommonName "office-CA01" -KeyLength 2048 -HashAlgorithm SHA256 -ValidityPeriod Years -ValidityPeriodUnits 10
[[/term]]
#explain
**Enterprise** CA AD-integrated — template, auto-enrollment ও publishing পায় (Standalone পায় না)। Root CA-র নিজের cert সব domain member-এ auto trust হয়।
#expected
CA install, AD-এ publish।

@step Certificate template
#purpose
কোন ধরনের cert, কাকে, কী permission।
#config
[[term title="CA01 - template (steps)"]]
# certtmpl.msc: "Web Server" / "Computer" template duplicate করুন
#   Compatibility, Subject Name (build from AD), Security:
#     "Domain Computers" > Read, Enroll, Autoenroll
# certsrv.msc > Certificate Templates > New > Certificate Template to Issue > আপনার template
[[/term]]
#explain
Template দিয়ে key length, validity, subject, কে enroll করতে পারবে ঠিক হয়। Auto-enroll permission দিলে GPO দিয়ে স্বয়ংক্রিয় issue।
#expected
Published, issuable template।

@step Auto-enrollment (GPO)
#purpose
হাত ছাড়াই সব machine/user-এ cert।
#config
[[term title="GPO - auto-enroll"]]
# GPO (Default Domain বা নতুন):
# Computer Config > Policies > Windows Settings > Security Settings > Public Key Policies:
#   "Certificate Services Client - Auto-Enrollment" = Enabled
#   Renew expired, update certificates টিক
PS C:\> gpupdate /force
PS C:\> certlm.msc   # Personal > Certificates-এ issued cert
[[/term]]
#explain
Auto-enrollment policy + template permission মিলে machine/user background-এ cert পায় ও renew করে — manual কাজ শূন্য।
#expected
Domain PC-তে auto cert।

@step Web server TLS ও CRL
#purpose
Internal HTTPS ও revocation।
#config
[[term title="web TLS + CRL"]]
PS C:\> Get-Certificate -Template WebServer -DnsName "intranet.office.local" -CertStoreLocation Cert:\LocalMachine\My
# IIS > Bindings > https > এই cert
# CRL:
PS C:\> certutil -crl        # CRL publish
PS C:\> certutil -revoke <serial>   # cert revoke
[[/term]]
#explain
Web server cert চেয়ে নিয়ে IIS HTTPS binding-এ দিন → browser warning ছাড়া internal HTTPS। CRL cancelled cert-এর তালিকা; client CRL দেখে revoked cert বর্জন করে।
#expected
Trusted internal HTTPS, CRL চালু।

@verify
[[term title="verify"]]
PS C:\> certutil -ping        # CA online?
PS C:\> Get-ChildItem Cert:\LocalMachine\My
# browser-এ https://intranet.office.local → trusted (padlock)
[[/term]]
**Lab সফল যদি:** domain PC auto cert পায়, web server internal HTTPS trusted, revocation কাজ করে।

@trouble
Problem | Possible Cause | Solution
Auto-enroll হয় না | template permission/GPO | Autoenroll permission + GPO
Browser warning | cert chain/SAN | SAN-এ সঠিক নাম, root trusted
CA offline | service/AD | certsvc service, AD connectivity
Revoked তবু কাজ করে | CRL বাসি | CRL publish ও distribution point

@summary
Enterprise Root CA, certificate template, GPO auto-enrollment, web server TLS ও CRL/revocation দিয়ে একটা internal PKI দাঁড় করানো শিখলাম – domain-wide trusted certificate।

@outcomes
- Enterprise CA install করতে পারবেন
- Template ও auto-enrollment সেট করবেন
- Internal TLS cert issue করবেন

@practice
- একটা user certificate template (email/EFS) দিন।
- RDP-র জন্য computer cert auto-enroll করুন।
- একটা cert revoke করে CRL-এ দেখুন।

@seo
description: Windows Server Lab 17 বাংলায়: AD Certificate Services, Enterprise CA, certificate template, auto-enrollment, web TLS cert ও CRL – Windows PKI।
keywords: ad cs bangla, enterprise ca, certificate template, auto-enrollment, pki windows, crl revocation
LAB,
];
