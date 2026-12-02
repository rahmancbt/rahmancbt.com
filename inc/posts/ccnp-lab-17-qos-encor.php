<?php
return [
    'title'   => 'CCNP Lab 17: Enterprise QoS – Classification, Marking, Policing, Shaping ও Queuing',
    'cat'     => 'ccnp',
    'date'    => '2026-12-11',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-qos-encor.svg',
    'summary' => 'ENCOR QoS: QoS model (IntServ/DiffServ), trust boundary ও DSCP/CoS, MQC দিয়ে classification ও marking, congestion management (CBWFQ/LLQ), policing vs shaping এবং WRED – WAN edge-এ voice/video/data কে সঠিক treatment দেওয়া।',
    'lab'     => <<<'LAB'
@overview
WAN link সীমিত; congestion-এ voice/video আগে চাই। QoS DiffServ model-এ traffic কে class-এ ভাগ করে mark ও schedule করে।

@scenario
R1 (WAN edge)-এ voice (EF), video (AF41), business data ও bulk আলাদা class-এ ভাগ করে LLQ/CBWFQ, shaping ও WRED দিয়ে treatment দেবেন।

@objectives
- QoS model ও DiffServ
- Trust boundary, DSCP/CoS
- MQC classify + mark
- CBWFQ/LLQ
- Policing, shaping, WRED

@requirements
- R1 (WAN edge), voice/video/data source

@topology
Voice/Video/Data → R1 MQC → WAN (shape + queue + mark)।

@table
Class | Marking | Treatment
Voice | EF (46) | LLQ priority
Video | AF41 (34) | CBWFQ guaranteed
Business | AF21 (18) | CBWFQ
Bulk/BE | 0 | fair-queue + WRED

@step Trust boundary ও marking
#purpose
কোথায় mark বিশ্বাস করব ও mark করব।
#config
[[term title="SW1 - trust"]]
SW1(config-if)# mls qos trust dscp        ! phone/trusted device থেকে
! অথবা conditional:
SW1(config-if)# mls qos trust device cisco-phone
[[/term]]
#explain
Marking edge-এ (access) করা ভালো; core trust করে। অবিশ্বস্ত PC থেকে marking বিশ্বাস করবেন না (re-mark/trust নয়)।
#expected
Trust boundary নির্ধারিত।

@step Classify ও mark (MQC)
#purpose
Traffic চিনে DSCP mark।
#config
[[term title="R1 - classify + mark"]]
R1(config)# class-map match-any VOICE
R1(config-cmap)# match dscp ef
R1(config)# class-map match-any VIDEO
R1(config-cmap)# match dscp af41
R1(config)# class-map match-any BUSINESS
R1(config-cmap)# match protocol http
R1(config)# policy-map MARK-IN
R1(config-pmap)# class BUSINESS
R1(config-pmap-c)# set dscp af21
[[/term]]
#explain
class-map traffic চেনে (ACL/NBAR/DSCP); policy-map mark বা treatment দেয়। NBAR (`match protocol`) application চেনে।
#expected
Traffic সঠিকভাবে marked।

@step Congestion management (LLQ/CBWFQ)
#purpose
Congestion-এ কে আগে, কে কত bandwidth।
#config
[[term title="R1 - queuing"]]
R1(config)# policy-map WAN-OUT
R1(config-pmap)# class VOICE
R1(config-pmap-c)# priority percent 20
R1(config-pmap)# class VIDEO
R1(config-pmap-c)# bandwidth percent 25
R1(config-pmap)# class BUSINESS
R1(config-pmap-c)# bandwidth percent 25
R1(config-pmap)# class class-default
R1(config-pmap-c)# fair-queue
R1(config-pmap-c)# random-detect dscp-based
[[/term]]
#explain
- **LLQ** (`priority`) → voice-এর strict priority (ceiling সহ, starvation রোধে policed)।
- **CBWFQ** (`bandwidth`) → নির্দিষ্ট গ্যারান্টি।
- **WRED** (`random-detect`) → queue ভরার আগে কিছু packet drop করে TCP global sync এড়ায়।
#expected
Class-ভিত্তিক scheduling।

@step Shaping ও apply
#purpose
Sub-rate WAN-এ rate মসৃণ করা।
#config
[[term title="R1 - shape + apply"]]
R1(config)# policy-map SHAPE
R1(config-pmap)# class class-default
R1(config-pmap-c)# shape average 10000000
R1(config-pmap-c)# service-policy WAN-OUT
R1(config)# interface g0/1
R1(config-if)# service-policy output SHAPE
[[/term]]
#explain
Hierarchical: parent shape (10 Mbps) করে, child (WAN-OUT) ঐ shaped rate-এর মধ্যে queue করে — sub-rate WAN-এ সঠিক QoS।
#expected
Shaped + queued output।

@verify
[[term title="verify"]]
R1# show policy-map interface g0/1
  Class-map: VOICE ... priority ... drops
R1# show mls qos interface gi0/1
[[/term]]
**Lab সফল যদি:** voice LLQ priority পায়, class গুলো bandwidth পায়, WRED drop দেখায়, shaping rate ধরে রাখে।

@trouble
Problem | Possible Cause | Solution
Voice তবু jitter | priority কম/নেই | LLQ percent বাড়ান
Mark হারায় | trust boundary ভুল | edge-এ mark, core trust
Shaping নেই | child-এ shape | parent-এ shape, child-এ queue
WRED সব drop | threshold কম | dscp-based threshold tune

@summary
DiffServ model, trust boundary, MQC classify/mark, LLQ/CBWFQ, policing/shaping ও WRED দিয়ে WAN edge QoS বানানো শিখলাম।

@outcomes
- Traffic classify ও mark করতে পারবেন
- LLQ/CBWFQ দিয়ে queue করবেন
- Shaping ও WRED প্রয়োগ করবেন

@practice
- একটা scavenger class (CS1) যোগ করে কম bandwidth দিন।
- hierarchical shaping-এ parent rate বদলে দেখুন।
- `show policy-map interface` drop বিশ্লেষণ করুন।

@seo
description: CCNP Lab 17 বাংলায়: enterprise QoS, DiffServ, DSCP marking, MQC, LLQ/CBWFQ, policing/shaping ও WRED – Cisco ENCOR QoS।
keywords: qos ccnp bangla, llq cbwfq, dscp marking, policing shaping, wred, mqc, encor qos
LAB,
];
