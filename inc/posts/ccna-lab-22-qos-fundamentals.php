<?php
return [
    'title'   => 'CCNA Lab 22: QoS Fundamentals – Classification, Marking, Queuing, Policing ও Shaping',
    'cat'     => 'ccna',
    'date'    => '2026-12-10',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-qos-fundamentals.svg',
    'summary' => 'QoS-এর ধারণা ও মৌলিক configuration: কেন QoS, trust boundary ও DSCP/CoS marking, MQC (class-map/policy-map/service-policy), priority queue (voice), policing vs shaping – congestion-এ voice/video রক্ষা।',
    'lab'     => <<<'LAB'
@overview
Link ব্যস্ত হলে voice/video আটকে যায়। **QoS** গুরুত্বপূর্ণ traffic-কে আগে পাঠায় – কিন্তু আগে চিনতে (classify) ও চিহ্নিত (mark) করতে হয়।

@scenario
R1 (WAN edge)-এ voice-কে EF mark ও priority queue, বাকি traffic bulk; WAN-এ shaping – যাতে congestion-এ call পরিষ্কার থাকে।

@objectives
- QoS কেন ও মডেল
- Classification ও marking (DSCP)
- MQC (class/policy/service)
- Priority queue
- Policing vs shaping

@requirements
- Router R1, voice ও data source
- WAN link

@topology
Voice (EF) + Data → R1 MQC policy → WAN (shape + mark)।

@table
Traffic | Marking | Treatment
Voice | EF (DSCP 46) | priority (LLQ)
Signaling | CS3 | guaranteed
Data | default (0) | bulk

@step QoS কেন ও trust boundary
#purpose
Delay/jitter/loss কোন traffic-এ ক্ষতিকর বোঝা।
#config
[[term title="concept"]]
! Voice: কম bandwidth, কিন্তু delay < 150ms, jitter < 30ms, loss < 1%
! Trust boundary: কোথা থেকে marking বিশ্বাস করব (IP phone), কোথায় নয় (PC)
R1(config)# mls qos        ! (switch-এ) qos চালু
[[/term]]
#explain
Voice কম bandwidth চায় কিন্তু দেরি সহ্য করে না; তাই priority। Marking যত কাছে (edge-এ) তত ভালো।
#expected
QoS-এর লক্ষ্য স্পষ্ট।

@step Classification ও marking (MQC)
#purpose
Traffic চিনে DSCP mark করা।
#config
[[term title="R1 - class/policy"]]
R1(config)# class-map match-any VOICE
R1(config-cmap)# match protocol rtp
R1(config)# class-map match-any DATA
R1(config-cmap)# match protocol http
R1(config)# policy-map WAN-OUT
R1(config-pmap)# class VOICE
R1(config-pmap-c)# set dscp ef
R1(config-pmap-c)# priority percent 20
R1(config-pmap)# class DATA
R1(config-pmap-c)# bandwidth percent 40
R1(config-pmap)# class class-default
R1(config-pmap-c)# fair-queue
[[/term]]
#explain
- **class-map** traffic চেনে; **policy-map** কী করবে; **service-policy** interface-এ লাগায়।
- `priority` → Low Latency Queue (voice আগে, নির্দিষ্ট ceiling সহ)।
- `set dscp ef` → voice-কে EF mark।
#expected
Voice EF ও priority পায়।

@step Policy প্রয়োগ
#purpose
Interface-এ policy লাগানো।
#config
[[term title="R1 - apply"]]
R1(config)# interface g0/1
R1(config-if)# service-policy output WAN-OUT
[[/term]]
#explain
`output` → বেরোনো traffic-এ। সাধারণত congestion outbound WAN-এ হয়, তাই output।
#expected
Interface-এ policy সক্রিয়।

@step Policing vs shaping
#purpose
Rate সীমিত করার দুই উপায় বোঝা।
#config
[[term title="R1 - police / shape"]]
! Policing: সীমা ছাড়ালে drop/remark (hard)
R1(config-pmap-c)# police 2000000 conform-action transmit exceed-action drop
! Shaping: সীমা ছাড়ালে buffer করে পরে পাঠায় (smooth)
R1(config-pmap-c)# shape average 2000000
[[/term]]
#explain
- **Policing** drop করে (bursty, ISP ingress-এ)।
- **Shaping** buffer করে মসৃণ করে (outbound, drop কম)। Voice-এর জন্য shaping+LLQ ভালো।
#expected
Rate নিয়ন্ত্রণ বোঝা।

@verify
[[term title="verify"]]
R1# show policy-map interface g0/1
  Class-map: VOICE
    ... Match: protocol rtp
    priority: 20%
R1# show mls qos interface   (switch)
[[/term]]
**Lab সফল যদি:** policy interface-এ কাজ করে, voice EF ও priority পায়, congestion-এ data আগে drop হয়।

@trouble
Problem | Possible Cause | Solution
Policy লাগে না | service-policy বাদ | interface-এ apply
Voice তবু আটকায় | priority নেই/কম | LLQ ও ceiling বাড়ান
Marking হারায় | trust boundary ভুল | edge-এ mark, core-এ trust
Shape কাজ করে না | ভুল direction | outbound-এ shape

@summary
QoS-এর ধারণা, trust boundary, DSCP marking, MQC (class/policy/service), priority queue এবং policing vs shaping শিখলাম – congestion-এ গুরুত্বপূর্ণ traffic রক্ষা।

@outcomes
- Traffic classify ও mark করতে পারবেন
- MQC policy বানাবেন
- Policing ও shaping-এর পার্থক্য বুঝবেন

@practice
- একটা video class (AF41) যোগ করুন।
- class-default-এ shaping দিন।
- `show policy-map interface` দিয়ে drop দেখুন।

@seo
description: CCNA Lab 22 বাংলায়: QoS fundamentals, classification, DSCP marking, MQC class-map/policy-map, priority queue (LLQ), policing vs shaping – Cisco QoS।
keywords: qos ccna bangla, dscp marking, mqc class-map policy-map, llq priority queue, policing shaping, qos cisco
LAB,
];
