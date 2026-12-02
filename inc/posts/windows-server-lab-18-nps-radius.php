<?php
return [
    'title'   => 'Windows Server Lab 18: NPS ও RADIUS (802.1X) – Wi-Fi, Switch ও VPN Authentication',
    'cat'     => 'windows',
    'date'    => '2026-12-10',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/windows-server-lab-18-nps-radius.svg',
    'diagram' => false,
    'summary' => 'Network Policy Server (NPS)-কে RADIUS server বানিয়ে কেন্দ্রীয় authentication: RADIUS client (switch/AP) যোগ, connection request ও network policy, 802.1X (PEAP/EAP-TLS) দিয়ে Wi-Fi/switch port auth, এবং VLAN assignment – AD credential দিয়ে network access নিয়ন্ত্রণ।',
    'lab'     => <<<'LAB'
@overview
কে network-এ ঢুকবে তা port/Wi-Fi-তেই নিয়ন্ত্রণ করতে **802.1X + RADIUS** লাগে। Windows-এ NPS role সেই RADIUS server, যা AD-তে যাচাই করে।

@scenario
NPS01-কে RADIUS বানিয়ে একটা switch ও Wi-Fi AP যোগ করবেন; domain user PEAP দিয়ে authenticate করে সঠিক VLAN পাবে।

@objectives
- NPS role ও RADIUS client
- Connection request policy
- Network policy (condition, auth, VLAN)
- 802.1X (PEAP/EAP-TLS)
- Verification

@requirements
- NPS01, DC01, একটা 802.1X switch/AP, client
- (EAP-TLS হলে) PKI (Lab 17)

@topology
Client → switch/AP (authenticator) → NPS (RADIUS) → DC (AD)।

@step NPS role ও RADIUS client
#purpose
RADIUS server দাঁড় করানো ও authenticator যুক্ত করা।
#config
[[term title="NPS01 - install + client"]]
PS C:\> Install-WindowsFeature NPAS -IncludeManagementTools
# NPS AD-তে register (nps.msc > Register server in AD) বা:
PS C:\> netsh nps add registeredserver
# RADIUS client (switch):
PS C:\> New-NpsRadiusClient -Name "AccessSwitch" -Address "192.168.10.2" -SharedSecret "RadKey1"
[[/term]]
#explain
NPS-কে AD-তে register করলে user account পড়তে পারে। প্রতিটি switch/AP RADIUS client হিসেবে যোগ হয় shared secret সহ (device-এও একই secret)।
#expected
NPS registered, client যুক্ত।

@step Network policy ও VLAN
#purpose
কে connect করবে ও কোন VLAN পাবে।
#config
[[term title="NPS01 - network policy (steps)"]]
# nps.msc > Policies > Network Policies > New:
#   Condition: Windows Groups = "Domain Users" (বা "WiFi-Users")
#   Access: Grant
#   Constraints > Auth Methods: Microsoft PEAP (বা EAP-TLS)
#   Settings > RADIUS Attributes > Standard:
#     Tunnel-Type = VLAN(13), Tunnel-Medium-Type = 802(6), Tunnel-Pvt-Group-ID = 10
[[/term]]
#explain
Condition (group/time), authentication (PEAP/EAP-TLS) ও result (grant + VLAN) একসাথে policy বানায়। Dynamic VLAN assignment RADIUS attribute দিয়ে — authenticated user স্বয়ংক্রিয়ভাবে সঠিক VLAN-এ।
#expected
Group-ভিত্তিক access + VLAN।

@step 802.1X method (PEAP/EAP-TLS)
#purpose
Credential কীভাবে নিরাপদে যাচাই হবে।
#config
[[term title="auth methods"]]
# PEAP (MSCHAPv2): server-এ cert লাগে, client password দেয় (সহজ)
# EAP-TLS: client ও server দুজনেরই cert (সবচেয়ে নিরাপদ, PKI লাগে - Lab 17)
# NPS server-এ একটা server auth certificate (CA থেকে) PEAP-এ বাছুন
[[/term]]
#explain
PEAP user password দিয়ে কিন্তু TLS tunnel-এ (NPS-এর server cert লাগে)। EAP-TLS certificate-ভিত্তিক — password নেই, সবচেয়ে নিরাপদ (machine/user cert, Lab 17)।
#expected
নিরাপদ auth method।

@step Switch/AP side ও verify
#purpose
Authenticator-এ RADIUS নির্দেশ।
#config
[[term title="switch (Cisco) + verify"]]
# Cisco switch:
# radius server NPS / address ipv4 192.168.10.5 / key RadKey1
# aaa authentication dot1x default group radius
# dot1x system-auth-control; interface: authentication port-control auto; dot1x pae authenticator
PS C:\> Get-WinEvent -LogName Security -MaxEvents 20 | Where-Object Id -in 6272,6273
[[/term]]
#explain
Switch user-এর EAP NPS-এ পাঠায়; NPS AD-তে যাচাই করে grant/deny + VLAN ফেরত দেয়। NPS Security log (6272 granted / 6273 denied) troubleshooting-এর মূল।
#expected
Authenticated user network + VLAN পায়।

@verify
[[term title="verify"]]
# client Wi-Fi/port-এ domain credential দিয়ে connect
PS C:\> Get-WinEvent -LogName Security | Where-Object Id -eq 6272 | Select -First 1
# Event: Network Policy granted, user, policy name
[[/term]]
**Lab সফল যদি:** domain user authenticate করে সঠিক VLAN পায়, অননুমোদিত device আটকায়, NPS log grant/deny দেখায়।

@trouble
Problem | Possible Cause | Solution
সবাই deny | shared secret/registration | secret মিলান, NPS AD-তে register
PEAP fail | server cert | NPS-এ valid server cert
VLAN আসে না | RADIUS attribute | Tunnel-Type/Medium/Pvt-Group-ID
No log | client/switch config | 6272/6273 Security log

@summary
NPS-কে RADIUS বানিয়ে RADIUS client, network policy, 802.1X (PEAP/EAP-TLS) ও dynamic VLAN দিয়ে AD credential-ভিত্তিক network access control শিখলাম।

@outcomes
- NPS RADIUS সেট করতে পারবেন
- Network policy ও VLAN assign করবেন
- 802.1X auth troubleshoot করবেন

@practice
- একটা guest policy (deny/restricted VLAN) বানান।
- EAP-TLS-এ machine cert দিয়ে auth করুন।
- 6273 (deny) event বিশ্লেষণ করুন।

@seo
description: Windows Server Lab 18 বাংলায়: NPS RADIUS server, 802.1X, PEAP/EAP-TLS, network policy ও dynamic VLAN assignment – Windows network access control।
keywords: nps radius bangla, 802.1x windows, peap eap-tls, network policy server, dynamic vlan, dot1x
LAB,
];
