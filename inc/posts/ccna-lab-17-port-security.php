<?php
return [
    'title'   => 'CCNA Lab 17: Switchport Port Security – Sticky MAC, Violation Mode ও Access Port সুরক্ষা',
    'cat'     => 'ccna',
    'date'    => '2026-12-05',
    'level'   => 'Intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-port-security.svg',
    'summary' => 'Access port-এ port security দিয়ে অননুমোদিত device আটকানো: maximum MAC, sticky learning, তিন violation mode (protect/restrict/shutdown), err-disabled recovery এবং verification – CCNA security fundamentals।',
    'lab'     => <<<'LAB'
@overview
যেকোনো ব্যক্তি একটা access port-এ hub/rogue switch লাগিয়ে অনেক device যুক্ত করতে পারে। **Port security** প্রতি port-এ কয়টি ও কোন MAC allowed তা নিয়ন্ত্রণ করে।

@scenario
SW1-এর Fa0/1 ও Fa0/2 বৈধ PC-র জন্য; কেউ Fa0/3-এ rogue device লাগালে port shut হবে। Sticky দিয়ে MAC শেখানো হবে।

@objectives
- Access port-এ port security চালু
- Maximum MAC ও sticky learning
- Violation mode (protect/restrict/shutdown)
- err-disabled recovery
- Verification

@requirements
- Cisco switch (SW1), কয়েকটা PC
- Packet Tracer/CML/real switch

@topology
SW1 Fa0/1→PC1, Fa0/2→PC2 (sticky, allowed); Fa0/3→rogue (violation → err-disabled)।

@table
Port | Setting
Fa0/1-0/2 | access VLAN 10, port-security, sticky, max 1
Violation | shutdown (default)
Recovery | errdisable recovery cause psecure-violation

@step Access port ও port security
#purpose
Port security শুধু access (বা nonegotiate trunk) port-এ চলে।
#config
[[term title="SW1 - enable port security"]]
SW1(config)# interface range fa0/1 - 2
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 10
SW1(config-if-range)# switchport port-security
SW1(config-if-range)# switchport port-security maximum 1
SW1(config-if-range)# switchport port-security mac-address sticky
SW1(config-if-range)# switchport port-security violation shutdown
[[/term]]
#explain
- `maximum 1` → port-এ একটি MAC।
- `sticky` → প্রথম শেখা MAC running-config-এ বসে (save করলে স্থায়ী)।
- `violation shutdown` (default) → লঙ্ঘনে port err-disabled।
#expected
Port-security সক্রিয়, sticky MAC শেখে।

@step Violation mode
#purpose
লঙ্ঘন হলে কী হবে তা নির্ধারণ।
#config
[[term title="SW1 - violation modes"]]
! protect  → অতিরিক্ত MAC-এর traffic ফেলে দেয়, log নেই
! restrict → ফেলে দেয় + log/SNMP + counter বাড়ে
! shutdown → port err-disabled (default, সবচেয়ে কড়া)
SW1(config-if)# switchport port-security violation restrict
[[/term]]
#explain
`shutdown` নিরাপদতম কিন্তু manual/auto recovery লাগে; `restrict` চালু রেখে alert দেয়।
#expected
নির্বাচিত mode অনুযায়ী আচরণ।

@step err-disabled recovery
#purpose
Shutdown-এ যাওয়া port ফেরানো।
#config
[[term title="SW1 - recovery"]]
! ম্যানুয়াল: shut / no shut
SW1(config)# interface fa0/3
SW1(config-if)# shutdown
SW1(config-if)# no shutdown
! অটো recovery:
SW1(config)# errdisable recovery cause psecure-violation
SW1(config)# errdisable recovery interval 300
[[/term]]
#explain
লঙ্ঘন ঠিক করার পরে manual `shut/no shut`, অথবা auto-recovery timer দিয়ে ৩০০s পরে নিজে ফেরে।
#expected
Port আবার up।

@verify
[[term title="SW1 - verify"]]
SW1# show port-security
SW1# show port-security interface fa0/1
Port Security              : Enabled
Port Status                : Secure-up
Violation Mode             : Shutdown
Maximum MAC Addresses      : 1
Total MAC Addresses        : 1
SW1# show port-security address
[[/term]]
**Lab সফল যদি:** বৈধ PC কাজ করে, অতিরিক্ত MAC লাগালে port security আচরণ দেখায়।

@trouble
Problem | Possible Cause | Solution
Port security লাগে না | port dynamic/trunk | `switchport mode access`
PC বদলালে port down | sticky MAC পুরনো | sticky MAC মুছে আবার শিখান
err-disabled থেকে ফেরে না | auto-recovery নেই | shut/no shut বা recovery cause
Secure MAC save হয় না | write বাদ | `copy run start`

@summary
Access port-এ port security, sticky MAC, violation mode ও err-disabled recovery configure করে অননুমোদিত device আটকানো শিখলাম।

@outcomes
- Port security ও sticky MAC সেট করতে পারবেন
- সঠিক violation mode বাছবেন
- err-disabled port recover করবেন

@practice
- Fa0/2-তে max 2 MAC দিন (PC + phone)।
- violation restrict দিয়ে counter দেখুন।
- auto-recovery ৬০s দিন ও test করুন।

@seo
description: CCNA Lab 17 বাংলায়: switchport port security, sticky MAC, violation mode (protect/restrict/shutdown) ও err-disabled recovery – Cisco access port সুরক্ষা।
keywords: port security ccna bangla, sticky mac, violation mode, err-disabled recovery, switchport security, cisco
LAB,
];
