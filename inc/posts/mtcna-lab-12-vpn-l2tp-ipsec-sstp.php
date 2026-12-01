<?php
return [
    'title'   => 'MTCNA Lab 12: VPN – L2TP/IPsec Remote Access, Branch Site-to-Site ও SSTP (Certificate সহ)',
    'cat'     => 'mtcna',
    'date'    => '2026-11-12',
    'level'   => 'Intermediate',
    'time'    => '60 min lab',
    'image'   => '/images/blog/mtcna-lab-12-vpn-l2tp-ipsec-sstp.svg',
    'summary' => 'বাসা থেকে staff-রা Windows-এর built-in VPN দিয়ে office-এ যুক্ত হবে (L2TP/IPsec), branch router স্থায়ী VPN-এ head office-এর সাথে যুক্ত হবে (route সহ), এবং কঠিন firewall-এর পেছন থেকে কাজ করে এমন SSTP VPN certificate দিয়ে।',
    'lab'     => <<<'LAB'
@overview
MTCNA tunnels module-এর দ্বিতীয় অংশ: PPP-ভিত্তিক VPN। PPPoE (Lab 11)-এর মতোই **pool + profile + secret** লাগে, শুধু server type আলাদা।

VPN | Transport | সুবিধা | অসুবিধা
PPTP | TCP 1723 + GRE | সহজ | **ভাঙা encryption, ব্যবহার করবেন না**
L2TP/IPsec | UDP 500, 4500 (+ESP) | Windows/phone-এ built-in, নিরাপদ | কিছু hotel/মোবাইল network UDP block করে
SSTP | TCP 443 (TLS) | প্রায় সব firewall পার হয় | certificate লাগে, TCP-over-TCP একটু ধীর
OpenVPN | TCP/UDP | cross-platform | client install লাগে

এই lab-এ L2TP/IPsec ও SSTP করব; WireGuard MTCRE Lab 6-এ।

@scenario
HQ-GW (public IP 203.0.113.10, LAN 192.168.10.0/24)। চাহিদা:

- Staff বাসা থেকে Windows laptop দিয়ে VPN করে office-এর file server (192.168.10.20) ব্যবহার করবে।
- Branch-GW (LAN 192.168.20.0/24) স্থায়ীভাবে HQ-র সাথে VPN-এ যুক্ত থাকবে; দুই LAN একে অপরকে দেখবে।
- কিছু staff hotel Wi-Fi থেকে কাজ করে যেখানে শুধু HTTPS খোলা, তাদের জন্য SSTP।

@objectives
- VPN pool, profile ও secret
- L2TP server IPsec সহ
- Firewall-এ VPN port খোলা
- Windows L2TP/IPsec client
- Branch router-এ L2TP client ও দুই দিকে route
- Certificate তৈরি ও SSTP server
- Active connection ও IPsec peer যাচাই

@requirements
- Lab 8-এর firewall-সহ HQ-GW, static public IP (বা DDNS)
- Branch-এ দ্বিতীয় MikroTik
- Windows 10/11 laptop
- **Safe Mode** ব্যবহার করুন firewall বদলানোর সময়

@topology
Home laptop ও Branch-GW internet দিয়ে HQ-GW-এর WAN 203.0.113.10-এ VPN করে। VPN subnet 10.99.0.0/24 (HQ = 10.99.0.1)।

@table
Item | Value
VPN pool | 10.99.0.10–10.99.0.100
Profile vpn-profile | local 10.99.0.1, DNS 192.168.10.1, encryption required
L2TP IPsec secret | `L2tp#Shared-Key-2026`
User rahman (road warrior) | service l2tp, dynamic IP
User branch1 (site) | remote-address 10.99.0.2, route 192.168.20.0/24
SSTP | TCP 443, certificate CN = 203.0.113.10
Branch-GW | l2tp-client → 203.0.113.10, route 192.168.10.0/24

@step VPN pool ও profile
#purpose
VPN client-রা কোন IP পাবে, কোন DNS, এবং encryption বাধ্যতামূলক।
#config
[[term title="HQ-GW - pool and profile"]]
[admin@HQ-GW] > /ip pool add name=vpn-pool ranges=10.99.0.10-10.99.0.100
[admin@HQ-GW] > /ppp profile add name=vpn-profile local-address=10.99.0.1 remote-address=vpn-pool dns-server=192.168.10.1 use-encryption=required change-tcp-mss=yes
[admin@HQ-GW] > /interface list member add list=LAN interface=all-ppp
[[/term]]
#explain
- `use-encryption=required` → MPPE ছাড়া connection নেবে না (L2TP-এ IPsec মূল সুরক্ষা)।
- VPN interface-গুলোকে LAN list-এ যোগ করলে Lab 8-এর LAN rule (DNS ইত্যাদি) তাদের ক্ষেত্রেও কাজ করবে। (`all-ppp` হলো বিশেষ নাম, সব dynamic PPP interface।)
#expected
Profile তৈরি।

@step User account (secret)
#purpose
একজন road warrior user এবং একটা branch router account, branch-এর LAN route সহ।
#config
[[term title="HQ-GW - secrets"]]
[admin@HQ-GW] > /ppp secret add name=rahman password="Vpn#Rahman-2026" service=any profile=vpn-profile comment="IT - laptop"
[admin@HQ-GW] > /ppp secret add name=branch1 password="Vpn#Branch1-2026" service=l2tp profile=vpn-profile remote-address=10.99.0.2 routes="192.168.20.0/24 10.99.0.2 1" comment="Branch office router"
[[/term]]
#explain
- `routes=` → branch1 যুক্ত হলে HQ-তে নিজে থেকে 192.168.20.0/24 route যোগ হয়, বিচ্ছিন্ন হলে মুছে যায়।
- `service=any` → rahman L2TP ও SSTP দুটোতেই login করতে পারবে।
#expected
দুটো secret।

@step L2TP server IPsec সহ চালু
#purpose
L2TP নিজে encryption দেয় না; IPsec সেটাকে সুরক্ষিত করে। RouterOS-এ এক setting-এ দুটো।
#config
[[term title="HQ-GW - L2TP server"]]
[admin@HQ-GW] > /interface l2tp-server server set enabled=yes default-profile=vpn-profile authentication=mschap2 use-ipsec=required ipsec-secret="L2tp#Shared-Key-2026"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-12-a-l2tp-server.svg" alt="Winbox PPP Interface tab, L2TP Server dialog with IPsec required" loading="lazy"><figcaption>Winbox: <strong>PPP → Interface → L2TP Server</strong> → Enabled ✓, Default Profile, Use IPsec <em>required</em>, IPsec Secret → OK।</figcaption></figure>
#explain
`use-ipsec=required` হলে RouterOS নিজে IPsec peer/identity তৈরি করে; IPsec ছাড়া L2TP connection প্রত্যাখ্যান করে।
#expected
`/interface l2tp-server server print` → enabled: yes, use-ipsec: required।

@step Firewall-এ VPN অনুমতি
#purpose
Lab 8-এর input chain সব বন্ধ রেখেছে; VPN-এর port drop rule-এর **আগে** খুলতে হবে।
#config
[[term title="HQ-GW - firewall for VPN"]]
[admin@HQ-GW] > /ip firewall filter add chain=input protocol=udp dst-port=500,4500 action=accept comment="input: IPsec IKE/NAT-T" place-before=[find comment="input: drop everything else"]
[admin@HQ-GW] > /ip firewall filter add chain=input protocol=ipsec-esp action=accept comment="input: IPsec ESP" place-before=[find comment="input: drop everything else"]
[admin@HQ-GW] > /ip firewall filter add chain=input protocol=udp dst-port=1701 ipsec-policy=in,ipsec action=accept comment="input: L2TP only inside IPsec" place-before=[find comment="input: drop everything else"]
[admin@HQ-GW] > /ip firewall filter add chain=input protocol=tcp dst-port=443 action=accept comment="input: SSTP" place-before=[find comment="input: drop everything else"]
[[/term]]
#explain
- `ipsec-policy=in,ipsec` → port 1701 শুধু IPsec-এর ভেতর দিয়ে এলে খোলা; সরাসরি unencrypted L2TP বন্ধ।
- SSTP rule step 7-এর জন্য।
#expected
Rule-গুলো drop-এর উপরে।

@step Windows laptop থেকে L2TP/IPsec
#purpose
Windows-এর নিজস্ব VPN client দিয়ে যুক্ত হওয়া।
#config
1. **Settings → Network & Internet → VPN → Add VPN**।
2. VPN provider: *Windows (built-in)*; Server: `203.0.113.10`; VPN type: *L2TP/IPsec with pre-shared key*; Pre-shared key: `L2tp#Shared-Key-2026`; Username `rahman`, password।
3. **Connect**।
Laptop যদি বাসার router-এর পেছনে থাকে (NAT), Windows-এ একবার registry লাগে (Administrator PowerShell, তারপর restart):
[[term title="Windows - NAT-T for L2TP/IPsec"]]
PS C:\> Set-ItemProperty -Path "HKLM:\SYSTEM\CurrentControlSet\Services\PolicyAgent" -Name AssumeUDPEncapsulationContextOnSendRule -Type DWord -Value 2
PS C:\> Restart-Computer
[[/term]]
#explain
- Android: VPN → L2TP/IPSec PSK; iPhone: L2TP।
- Windows by default সব traffic VPN দিয়ে পাঠায় ("use default gateway on remote network")। শুধু office-এর traffic চাইলে adapter settings থেকে বন্ধ করে route যোগ করুন।
#expected
Laptop 10.99.0.x পায়, `ping 192.168.10.20` কাজ করে।

@step Branch router: স্থায়ী site-to-site
#purpose
Branch-GW সবসময় HQ-তে যুক্ত থাকবে; দুই LAN একে অপরকে দেখবে।
#config
[[term title="Branch-GW - L2TP client"]]
[admin@Branch-GW] > /interface l2tp-client add name=l2tp-hq connect-to=203.0.113.10 user=branch1 password="Vpn#Branch1-2026" use-ipsec=yes ipsec-secret="L2tp#Shared-Key-2026" add-default-route=no disabled=no
[admin@Branch-GW] > /ip route add dst-address=192.168.10.0/24 gateway=l2tp-hq comment="HQ LAN via VPN"
[admin@Branch-GW] > /interface l2tp-client monitor l2tp-hq once
       status: connected
       uptime: 1m2s
     encoding: cbc(aes) + hmac(sha1)
  local-address: 10.99.0.2
 remote-address: 10.99.0.1
[[/term]]
[[term title="HQ-GW - check routes"]]
[admin@HQ-GW] > /ip route print where dst-address=192.168.20.0/24
Flags: D - DYNAMIC; A - ACTIVE; s - STATIC
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS      GATEWAY    DISTANCE
DAs 192.168.20.0/24  10.99.0.2         1
[[/term]]
#explain
- HQ-তে route secret-এর `routes=` থেকে, branch-এ হাতে দেওয়া static route।
- উভয় দিকের NAT rule-এ VPN traffic যেন masquerade না হয়: NAT-এ `out-interface-list=WAN` থাকলে VPN interface বাদ পড়ে, ঠিক আছে।
- Firewall forward chain-এ LAN list-এ all-ppp থাকায় traffic চলবে।
#expected
Branch PC থেকে HQ file server ping হয় এবং উল্টোটা।

@step SSTP: certificate ও server
#purpose
Hotel/office Wi-Fi যেখানে শুধু HTTPS খোলা, সেখানেও কাজ করে এমন VPN।
#config
[[term title="HQ-GW - certificates and SSTP"]]
[admin@HQ-GW] > /certificate add name=hq-ca common-name=HQ-CA key-usage=key-cert-sign,crl-sign days-valid=3650
[admin@HQ-GW] > /certificate sign hq-ca
[admin@HQ-GW] > /certificate add name=sstp-server common-name=203.0.113.10 subject-alt-name=IP:203.0.113.10 days-valid=825
[admin@HQ-GW] > /certificate sign sstp-server ca=hq-ca
[admin@HQ-GW] > /certificate print
Flags: K - PRIVATE-KEY; A - AUTHORITY; T - TRUSTED
Columns: NAME, COMMON-NAME
#     NAME         COMMON-NAME
0 KAT hq-ca        HQ-CA
1 K T sstp-server  203.0.113.10
[admin@HQ-GW] > /interface sstp-server server set enabled=yes certificate=sstp-server default-profile=vpn-profile authentication=mschap2 tls-version=only-1.2
[admin@HQ-GW] > /certificate export-certificate hq-ca file-name=hq-ca
[[/term]]
#explain
- Signing-এ কয়েক সেকেন্ড লাগে।
- `hq-ca.crt` file **Files** থেকে নামিয়ে Windows-এ double-click → Install → *Local Machine* → *Trusted Root Certification Authorities*।
- Windows VPN type: *Secure Socket Tunneling Protocol (SSTP)*, server 203.0.113.10।
- Let's Encrypt certificate (`/certificate enable-ssl-certificate dns-name=vpn.example.com`) দিলে client-এ CA install লাগে না, তবে DNS নাম ও port 80 লাগে।
#expected
Windows SSTP-তে যুক্ত হয়ে 10.99.0.x পায়।

@verify
[[term title="HQ-GW - verification"]]
[admin@HQ-GW] > /ppp active print
Columns: NAME, SERVICE, CALLER-ID, ADDRESS, UPTIME, ENCODING
# NAME     SERVICE  CALLER-ID     ADDRESS     UPTIME   ENCODING
0 rahman   l2tp     37.111.200.9  10.99.0.10  8m11s    cbc(aes) + hmac(sha1)
1 branch1  l2tp     198.51.100.2  10.99.0.2   2h44m20s cbc(aes) + hmac(sha1)
[admin@HQ-GW] > /ip ipsec active-peers print
Columns: REMOTE-ADDRESS, STATE, PH2-TOTAL
# REMOTE-ADDRESS  STATE        PH2-TOTAL
0 37.111.200.9    established          1
1 198.51.100.2    established          1
[admin@HQ-GW] > /ping 192.168.20.1 src-address=192.168.10.1 count=3
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/mtcna-12-b-active.svg" alt="Winbox PPP Active Connections showing l2tp users with IPsec encoding" loading="lazy"><figcaption>Winbox <strong>PPP → Active Connections</strong>: Encoding কলামে IPsec cipher।</figcaption></figure>

@trouble
Problem | Cause | Fix
Windows error 789 | IPsec PSK ভুল বা UDP 500/4500 বন্ধ | Secret মিলিয়ে দেখুন, firewall rule drop-এর উপরে
Error 809 | Client NAT-এর পেছনে, registry নেই | AssumeUDPEncapsulationContextOnSendRule=2, restart
Connected কিন্তু LAN দেখা যায় না | Route বা firewall forward | `routes=`, branch-এ static route, LAN list-এ all-ppp
SSTP "certificate chain" error | CA trust নেই বা CN/IP মেলে না | CA Trusted Root-এ install, CN = server IP/নাম
Branch VPN মাঝে মাঝে কেটে যায় | ISP NAT timeout | `keepalive-timeout`, IPsec NAT-T; বিকল্প WireGuard (MTCRE)

@summary
Pool, encrypted profile ও secret বানিয়ে IPsec-সহ L2TP server চালু করলাম, firewall-এ শুধু প্রয়োজনীয় port খুললাম, Windows থেকে road warrior VPN, branch router-এর স্থায়ী site-to-site link দুই দিকের route সহ, এবং certificate দিয়ে SSTP server বানালাম।

@outcomes
- PPP-ভিত্তিক VPN-এর ধরন ও নিরাপত্তা তুলনা করতে পারবেন
- L2TP/IPsec remote access ও site-to-site configure করতে পারবেন
- RouterOS-এ CA ও server certificate তৈরি করতে পারবেন
- VPN সমস্যা PPP ও IPsec দুই দিক থেকে নির্ণয় করতে পারবেন

@practice
1. শুধু VPN user-রা file server-এ যেতে পারবে, অন্য server-এ নয় – forward chain rule লিখুন।
2. DDNS (`/ip cloud`) চালু করে IP-র বদলে নাম দিয়ে VPN করুন।
3. দ্বিতীয় branch যোগ করুন এবং branch-দের মধ্যে HQ হয়ে traffic চালান (hub-and-spoke)।

@seo
description: MTCNA Lab 12 বাংলায়: MikroTik L2TP IPsec VPN server, Windows VPN client, branch site-to-site route, SSTP certificate VPN, firewall port – RouterOS v7 Winbox ও CLI step-by-step।
keywords: MikroTik L2TP IPsec, MikroTik VPN server, MikroTik SSTP certificate, site to site VPN MikroTik, Windows L2TP error 809, MTCNA VPN lab bangla
LAB,
];
