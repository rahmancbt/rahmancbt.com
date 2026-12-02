<?php
return [
    'title'   => 'CCNA Lab 23: Network Automation ও Programmability – JSON, REST API, Ansible ও SDN/DNA Center',
    'cat'     => 'ccna',
    'date'    => '2026-12-11',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/ccna-lab-network-automation.svg',
    'summary' => 'CCNA automation domain: traditional vs controller-based network, SDN (underlay/overlay, Cisco DNA Center), REST API ও HTTP verb/response code, JSON vs YAML/XML data format, এবং Ansible/Puppet/Chef-এর পার্থক্য ও configuration management।',
    'lab'     => <<<'LAB'
@overview
আধুনিক network হাতে একটা একটা device configure করে নয়, **automation** দিয়ে চালানো হয়। CCNA-তে এর ধারণা, data format ও tool জানা লাগে।

@scenario
আপনি বুঝবেন controller-based network কীভাবে কাজ করে, REST API দিয়ে data আনা, JSON পড়া এবং Ansible playbook-এর গঠন।

@objectives
- Traditional vs controller-based (SDN)
- REST API (verb, response code, auth)
- JSON vs XML vs YAML
- Ansible/Puppet/Chef পার্থক্য
- Configuration management ধারণা

@requirements
- একটা PC (curl/Postman/Python)
- (ঐচ্ছিক) DNA Center/sandbox

@topology
Automation PC → REST API/JSON → SDN controller (DNA Center) → device push।

@table
বিষয় | সারাংশ
SDN | control plane কেন্দ্রীভূত (controller)
Northbound API | app ↔ controller (REST)
Southbound API | controller ↔ device (NETCONF, CLI)
Data format | JSON (বেশি), XML, YAML

@step Traditional vs controller-based
#purpose
SDN কেন তা বোঝা।
#config
[[term title="concept"]]
! Traditional: প্রতিটি device-এর নিজের control plane, হাতে CLI
! Controller-based (SDN): কেন্দ্রীয় controller (Cisco DNA Center)
!   - Northbound API: app → controller (REST/JSON)
!   - Southbound API: controller → device (NETCONF/RESTCONF/CLI)
[[/term]]
#explain
SDN control plane device থেকে আলাদা করে controller-এ নেয় → কেন্দ্রীয় policy, দ্রুত পরিবর্তন, কম মানুষ-ভুল।
#expected
দুই model-এর পার্থক্য স্পষ্ট।

@step REST API
#purpose
App/script কীভাবে controller/device থেকে data নেয়/বদলায়।
#config
[[term title="PC - REST API"]]
$ curl -k -X POST https://dnac/dna/system/api/v1/auth/token -u admin:pass
{ "Token": "eyJ..." }
$ curl -k -H "X-Auth-Token: eyJ..." https://dnac/dna/intent/api/v1/network-device
! HTTP verbs: GET(পড়া) POST(তৈরি) PUT(replace) PATCH(আংশিক) DELETE
! Response: 200 OK, 201 Created, 401 Unauthorized, 404 Not Found
[[/term]]
#explain
REST HTTP-এর উপরে: verb দিয়ে কাজ, token দিয়ে auth, JSON-এ data। Response code সফলতা/ব্যর্থতা বলে।
#expected
API call ও response বোঝা।

@step Data format: JSON
#purpose
API-এর data পড়া ও লেখা।
#config
[[term title="JSON vs YAML"]]
// JSON (key:value, {} object, [] array)
{
  "device": { "hostname": "R1", "ip": "10.0.0.1", "interfaces": ["G0/0","G0/1"] }
}
# YAML (indentation, Ansible/config)
device:
  hostname: R1
  ip: 10.0.0.1
  interfaces:
    - G0/0
    - G0/1
[[/term]]
#explain
JSON machine/API-র জন্য; YAML মানুষ-পাঠযোগ্য (Ansible)। XML পুরনো (NETCONF)। তিনটাই structured data।
#expected
JSON/YAML পড়তে পারা।

@step Configuration management tools
#purpose
Ansible/Puppet/Chef-এর ভূমিকা বোঝা।
#config
[[term title="ansible playbook (YAML)"]]
- name: Configure VLAN
  hosts: switches
  tasks:
    - name: add vlan 10
      cisco.ios.ios_vlans:
        config:
          - name: SALES
            vlan_id: 10
[[/term]]
#explain
Tool | বৈশিষ্ট্য
Ansible | agentless (SSH), push, YAML playbook — সহজ
Puppet | agent-based, pull, declarative
Chef | agent-based, pull, Ruby "recipes"
Terraform-ও infra provision-এ।
#expected
Tool-গুলোর পার্থক্য জানা।

@verify
[[term title="verify understanding"]]
! প্রশ্ন: GET vs POST? JSON object চিহ্ন? Ansible agent লাগে?
! উত্তর: GET পড়ে/POST তৈরি; {} object; Ansible agentless (SSH)
[[/term]]
**Lab সফল যদি:** SDN model, REST verb/response, JSON/YAML ও config tool-গুলো ব্যাখ্যা করতে পারেন।

@trouble
Problem | Possible Cause | Solution
401 Unauthorized | token নেই/expired | আগে auth token নিন
JSON parse error | ভুল comma/bracket | validator দিয়ে যাচাই
Ansible fail | SSH/inventory ভুল | host ও credential দেখুন
পরিবর্তন device-এ যায় না | southbound/CLI সমস্যা | controller ↔ device link

@summary
Traditional vs controller-based network, SDN ও DNA Center, REST API (verb/response), JSON/YAML data format এবং Ansible/Puppet/Chef – CCNA automation domain-এর মূল ধারণা শিখলাম।

@outcomes
- SDN ও controller-based network বুঝবেন
- REST API ও JSON পড়তে পারবেন
- Config management tool-গুলো আলাদা করতে পারবেন

@practice
- একটা public REST API (যেমন DevNet sandbox) থেকে GET করে JSON দেখুন।
- একটা JSON validator-এ নিজের JSON যাচাই করুন।
- একটা ছোট Ansible playbook লিখুন (VLAN যোগ)।

@seo
description: CCNA Lab 23 বাংলায়: network automation, SDN ও Cisco DNA Center, REST API, JSON/YAML/XML ও Ansible/Puppet/Chef – CCNA automation & programmability।
keywords: network automation ccna bangla, rest api json, sdn dna center, ansible puppet chef, programmability, ccna automation
LAB,
];
