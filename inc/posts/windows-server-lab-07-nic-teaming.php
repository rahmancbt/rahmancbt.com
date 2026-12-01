<?php
return [
    'title'   => 'Windows Server Lab 7: NIC Teaming – Load Balancing ও Failover Configuration',
    'cat'     => 'windows',
    'date'    => '2026-11-26',
    'level'   => 'Intermediate',
    'time'    => '35 min lab',
    'image'   => '/images/blog/windows/19-new-nic-team.svg',
    'diagram' => false,
    'summary' => 'দুটো network card একসাথে team করে server-কে cable বা switch port নষ্ট হওয়া থেকে রক্ষা করা ও দুই link-এ traffic ভাগ করা; Hyper-V host-এর জন্য Switch Embedded Teaming (SET)।',
    'lab'     => <<<'LAB'
@overview
একটা network cable-এ চলা file server বা Hyper-V host-এর plug আলগা হলেই পুরো office বন্ধ। **NIC teaming** দুই বা ততোধিক network adapter-কে একটা logical adapter বানায়: একটা link নষ্ট হলে প্রায় এক সেকেন্ডে traffic অন্যটায় যায়, আর দুটো চললে load ভাগ হয়।

@scenario
Company-র file server FS01-এ দুটো network port আছে কিন্তু একটাই ব্যবহার হচ্ছে। গত মাসে cleaner-এর হাতে cable খুলে যাওয়ায় দুই ঘণ্টা কেউ file খুলতে পারেনি। IT admin চান দুই port একসাথে ব্যবহার করে redundancy আর বেশি throughput।

@objectives
- Teaming mode ও load balancing mode বোঝা
- GUI ও PowerShell দিয়ে LBFO team তৈরি করা
- Team interface-এ IP দেওয়া
- LACP mode-এর জন্য switch configure করা
- Cable খুলে failover test করা
- Hyper-V host-এ SET তৈরি করা

@requirements
- Windows Server 2019/2022/2025, কমপক্ষে ২টা network adapter
- Lab-এ VM-এ দুটো virtual NIC যোগ করুন
- LACP mode-এর জন্য managed switch (Cisco)

@topology
FS01-এর Ethernet0 ও Ethernet1 → office switch (সম্ভব হলে দুটো আলাদা switch-এ)। দুটো মিলে Team-LAN, IP 192.168.10.30।

@table
Mode | Switch configuration | কখন ব্যবহার
Switch Independent | কিছু লাগে না | বেশিরভাগ office; দুই adapter দুই switch-এ যেতে পারে
LACP | Switch-এ EtherChannel/LACP | দুই adapter একই switch বা stack-এ
Static | Static port-channel | পুরনো switch যেখানে LACP নেই
Load balancing: Dynamic | – | প্রায় সব ক্ষেত্রে recommended

> warn: Windows Server 2022/2025-এ classic LBFO team Hyper-V virtual switch-এ ব্যবহার করা যায় না; Hyper-V host-এ Step 5-এর **SET** ব্যবহার করুন। সাধারণ server-এ LBFO ঠিক আছে।

@step Adapter দেখা ও team তৈরি করা
#purpose
কোন adapter team-এ যাবে তা আগে নিশ্চিত হওয়া, তারপর team বানানো।
#config
<figure class="lab-fig"><img src="/images/blog/windows/18-local-server-nic-teaming.svg" alt="Server Manager Local Server, NIC Teaming Disabled" loading="lazy"><figcaption>GUI: <strong>Server Manager → Local Server</strong>, NIC Teaming-এর পাশে <strong>Disabled</strong>-এ click → <strong>TASKS → New Team</strong>।</figcaption></figure>
<figure class="lab-fig"><img src="/images/blog/windows/19-new-nic-team.svg" alt="New team: name, adapters, Switch Independent, Dynamic" loading="lazy"><figcaption>Team name, দুই adapter tick, <em>Additional properties</em>-এ <strong>Switch Independent</strong> ও <strong>Dynamic</strong>।</figcaption></figure>
PowerShell পদ্ধতি:
[[term title="FS01 - create the team"]]
PS C:\> Get-NetAdapter | Format-Table Name, InterfaceDescription, Status, LinkSpeed
Name      InterfaceDescription                    Status LinkSpeed
Ethernet0 Intel(R) Ethernet Connection I219-LM    Up     1 Gbps
Ethernet1 Intel(R) I210 Gigabit Network Connection Up     1 Gbps
PS C:\> New-NetLbfoTeam -Name "Team-LAN" -TeamMembers "Ethernet0","Ethernet1" -TeamingMode SwitchIndependent -LoadBalancingAlgorithm Dynamic -Confirm:$false
Name                   : Team-LAN
Members                : {Ethernet1, Ethernet0}
TeamingMode            : SwitchIndependent
LoadBalancingAlgorithm : Dynamic
Status                 : Up
[[/term]]
#explain
- `-TeamingMode SwitchIndependent` → switch-এ কিছু করতে হয় না।
- `-LoadBalancingAlgorithm Dynamic` → traffic flow অনুযায়ী দুই adapter-এ ভাগ।
#expected
"Team-LAN" নামে নতুন adapter, Status Up।

@step Team interface-এ IP দেওয়া
#purpose
Team তৈরি হলে আগের adapter-এর IP চলে যায়; IP এখন team interface-এ দিতে হয়।
#config
[[term title="FS01 - IP on the team"]]
PS C:\> New-NetIPAddress -InterfaceAlias "Team-LAN" -IPAddress 192.168.10.30 -PrefixLength 24 -DefaultGateway 192.168.10.1
PS C:\> Set-DnsClientServerAddress -InterfaceAlias "Team-LAN" -ServerAddresses 192.168.10.10
PS C:\> Get-NetLbfoTeamMember | Format-Table Name, Team, AdministrativeMode, OperationalStatus
Name      Team     AdministrativeMode OperationalStatus
Ethernet0 Team-LAN Active             Active
Ethernet1 Team-LAN Active             Active
[[/term]]
> warn: Remote desktop দিয়ে করলে IP বদলানোর সময় connection কাটতে পারে; console থেকে করুন।
#explain
দুই member **Active/Active** মানে দুটোই traffic বহন করছে।
#expected
Server 192.168.10.30-এ ping হবে।

@step (Optional) LACP mode-এর জন্য switch configure করা
#purpose
`-TeamingMode Lacp` দিলে switch-এর দুই port একটা LACP port-channel-এ থাকতে হবে, নাহলে link আসবে না।
#config
[[term title="Cisco switch - LACP for the server"]]
SW1(config)# interface range g1/0/10 - 11
SW1(config-if-range)# description FS01 team
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 10
SW1(config-if-range)# channel-group 10 mode active
SW1(config-if-range)# end
[[/term]]
#explain
`channel-group 10 mode active` → switch-এ LACP (CCNA Lab 10-এর মতো)।
#expected
`show etherchannel summary`-এ দুই port bundled।

@step Failover test করা
#purpose
Team সত্যিই একটা link হারালে কাজ চালিয়ে যায় কিনা নিশ্চিত হওয়া।
#config
একটা PC থেকে `ping -t 192.168.10.30` চালু রাখুন, তারপর server-এ:
[[term title="FS01 - simulate a cable failure"]]
PS C:\> Disable-NetAdapter -Name "Ethernet0" -Confirm:$false
PS C:\> Get-NetLbfoTeam | Format-Table Name, Status
Name     Status
Team-LAN Degraded
PS C:\> Enable-NetAdapter -Name "Ethernet0"
[[/term]]
[[term title="PC-ACC01 - ping during the test"]]
C:\> ping -t 192.168.10.30
Reply from 192.168.10.30: bytes=32 time<1ms TTL=128
Request timed out.
Reply from 192.168.10.30: bytes=32 time<1ms TTL=128
[[/term]]
#explain
**Degraded** মানে একটা member দিয়ে team চলছে। User কিছু টের পায় না, তাই এই status monitor করা জরুরি; নাহলে দ্বিতীয় cable নষ্ট না হওয়া পর্যন্ত কেউ জানবে না।
#expected
সর্বোচ্চ একটা ping miss।

@step Hyper-V host-এ Switch Embedded Teaming (SET)
#purpose
Hyper-V host-এ team virtual switch-এর ভেতরে বানাতে হয়।
#config
[[term title="HV01 - SET switch"]]
PS C:\> New-VMSwitch -Name "SET-Switch" -NetAdapterName "Ethernet0","Ethernet1" -EnableEmbeddedTeaming $true -AllowManagementOS $true
PS C:\> Set-VMSwitchTeam -Name "SET-Switch" -LoadBalancingAlgorithm Dynamic
PS C:\> Get-VMSwitchTeam -Name "SET-Switch" | Format-List Name, TeamingMode, LoadBalancingAlgorithm
Name                   : SET-Switch
TeamingMode            : SwitchIndependent
LoadBalancingAlgorithm : Dynamic
[[/term]]
#explain
SET-এ সব adapter একই model ও speed হতে হয়; SET শুধু Switch Independent mode সমর্থন করে।
#expected
VM-গুলো SET-Switch ব্যবহার করবে এবং দুই link-এর redundancy পাবে।

@verify
[[term title="FS01 - team status"]]
PS C:\> Get-NetLbfoTeam | Format-Table Name, TeamingMode, LoadBalancingAlgorithm, Status
Name     TeamingMode       LoadBalancingAlgorithm Status
Team-LAN SwitchIndependent Dynamic                Up
[[/term]]
- Status **Up**, দুই member **Active**।
- এক adapter disable → status **Degraded**, ping প্রায় নিরবচ্ছিন্ন।
- আবার enable → **Up**।

**Lab সফল যদি:** একটা link হারালেও server reachable থাকে।

@trouble
Problem | Possible Cause | Solution
LACP team down | Switch-এ port-channel নেই | Switch-এ `channel-group ... mode active`
Hyper-V switch তৈরি হয় না | LBFO team-এর উপর vSwitch | SET ব্যবহার করুন
Speed বাড়েনি | একটা file copy একটা link-ই ব্যবহার করে | স্বাভাবিক; অনেক user একসাথে দুই link ব্যবহার করে
IP নেই | IP আগের adapter-এ ছিল | Team-LAN-এ IP দিন

@summary
আমরা দুটো adapter দিয়ে Switch Independent + Dynamic mode-এ LBFO team বানিয়েছি, team interface-এ IP দিয়েছি, LACP-এর জন্য switch configuration দেখেছি, cable খুলে failover test করেছি এবং Hyper-V host-এর জন্য SET তৈরি করেছি।

@outcomes
- NIC teaming mode বেছে নিয়ে configure করতে পারবেন
- LBFO ও SET-এর পার্থক্য বুঝবেন
- Server ও switch-এর LACP মিলিয়ে configure করতে পারবেন
- Failover test ও team monitoring করতে পারবেন

@practice
- একটা adapter-কে standby (`Set-NetLbfoTeamMember -AdministrativeMode Standby`) বানিয়ে active/standby team করুন।
- Team-এ VLAN interface (`Add-NetLbfoTeamNic -VlanID 20`) যোগ করুন।
- Degraded হলে email পাঠানোর একটা scheduled script লিখুন।

@seo
description: Windows Server NIC teaming বাংলায় step-by-step: LBFO team, Switch Independent, LACP, Dynamic load balancing, failover test ও Hyper-V SET।
keywords: NIC teaming Windows Server, LBFO, Switch Embedded Teaming, LACP, load balancing failover, Windows Server বাংলা
LAB,
];
