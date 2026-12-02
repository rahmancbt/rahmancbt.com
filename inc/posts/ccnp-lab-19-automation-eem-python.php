<?php
return [
    'title'   => 'CCNP Lab 19: On-box Automation – EEM Applet, Guest Shell/Python, Ansible ও Model-driven Config',
    'cat'     => 'ccnp',
    'date'    => '2026-12-13',
    'level'   => 'Advanced',
    'time'    => '55 min lab',
    'image'   => '/images/blog/ccnp-lab-automation-eem-python.svg',
    'summary' => 'CCNP automation: Embedded Event Manager (EEM) applet দিয়ে event-driven auto-action, IOS XE Guest Shell-এ Python, off-box Ansible playbook, এবং NETCONF/RESTCONF + YANG model-driven configuration – network-কে স্বয়ংক্রিয় ও event-aware করা।',
    'lab'     => <<<'LAB'
@overview
Automation শুধু push নয় — device নিজেও event-এ react করতে পারে (EEM) এবং model-driven API দিয়ে configure হতে পারে।

@scenario
R1-এ একটা EEM applet দিয়ে interface down হলে auto-action, Guest Shell-এ Python, এবং off-box Ansible/RESTCONF দিয়ে config পরিচালনা করবেন।

@objectives
- EEM applet (event + action)
- Guest Shell ও Python
- Ansible playbook
- NETCONF/RESTCONF + YANG
- কখন কোনটা

@requirements
- R1 (IOS XE), automation PC

@topology
Automation PC → Ansible/RESTCONF → R1; R1-এ EEM + Guest Shell।

@step EEM applet
#purpose
Device নিজেই event-এ সাড়া দেয় (মানুষ ছাড়া)।
#config
[[term title="R1 - EEM"]]
R1(config)# event manager applet IF-DOWN
R1(config-applet)# event syslog pattern "Interface GigabitEthernet0/1, changed state to down"
R1(config-applet)# action 1.0 cli command "enable"
R1(config-applet)# action 2.0 cli command "show ip interface brief | append flash:iflog.txt"
R1(config-applet)# action 3.0 syslog msg "EEM: G0/1 down, snapshot saved"
[[/term]]
#explain
EEM: **event** (syslog/timer/counter/track) ঘটলে **action** (CLI/syslog/email) চালায় — auto-remediation, logging, alert।
#expected
Event-এ applet চলে।

@step Guest Shell ও Python
#purpose
Device-এর ভেতরেই Python script চালানো।
#config
[[term title="R1 - guest shell"]]
R1(config)# iox
R1# guestshell enable
R1# guestshell run python3
>>> import cli
>>> print(cli.execute("show version | include uptime"))
>>> cli.configure("interface loop0\n ip address 1.1.1.1 255.255.255.255")
[[/term]]
#explain
IOS XE Guest Shell একটা Linux container; `cli` module দিয়ে Python থেকে device configure/পড়া যায় — on-box automation।
#expected
Python থেকে device নিয়ন্ত্রণ।

@step Ansible (off-box)
#purpose
একসাথে অনেক device declaratively configure।
#config
[[term title="PC - ansible playbook (YAML)"]]
- name: Configure interface
  hosts: routers
  gather_facts: no
  tasks:
    - name: set description
      cisco.ios.ios_config:
        lines:
          - description WAN-UPLINK
        parents: interface GigabitEthernet0/1
[[/term]]
#explain
Ansible agentless (SSH/NETCONF), YAML playbook, idempotent — অনেক device একসাথে, একই অবস্থায় আনে।
#expected
Playbook device configure করে।

@step NETCONF/RESTCONF + YANG
#purpose
Structured, model-driven config।
#config
[[term title="PC - RESTCONF"]]
R1(config)# netconf-yang
R1(config)# restconf
R1(config)# ip http secure-server
$ curl -k -u admin:pass https://R1/restconf/data/ietf-interfaces:interfaces \
    -H "Accept: application/yang-data+json"
[[/term]]
#explain
YANG model device-এর config/state structured ভাবে বর্ণনা করে; NETCONF (SSH/XML) ও RESTCONF (HTTPS/JSON) দিয়ে সেই model পড়া/বদলানো যায় — vendor-neutral, programmatic।
#expected
API দিয়ে config পড়া/বদলানো।

@verify
[[term title="verify"]]
R1# show event manager policy registered
R1# show running-config | section netconf|restconf
R1# guestshell run python3 -c "import cli; print('ok')"
[[/term]]
**Lab সফল যদি:** EEM applet event-এ চলে, Guest Shell Python কাজ করে, Ansible/RESTCONF দিয়ে config পরিবর্তন হয়।

@trouble
Problem | Possible Cause | Solution
EEM চলে না | pattern mismatch | syslog pattern হুবহু মিলান
Guest Shell নেই | iox/resource | `iox`, মেমরি/platform সমর্থন
RESTCONF 401 | auth/http server | https server + credential
Ansible fail | connection/network_os | ansible_network_os=ios

@summary
EEM applet, Guest Shell Python, Ansible ও NETCONF/RESTCONF+YANG দিয়ে on-box ও off-box, event-driven ও model-driven automation শিখলাম।

@outcomes
- EEM দিয়ে auto-action বানাতে পারবেন
- Guest Shell-এ Python চালাবেন
- Ansible ও RESTCONF দিয়ে config করবেন

@practice
- একটা EEM timer applet বানিয়ে প্রতি ঘণ্টায় backup নিন।
- Python দিয়ে loopback তৈরি করুন।
- RESTCONF দিয়ে একটা interface description বদলান।

@seo
description: CCNP Lab 19 বাংলায়: EEM applet, Guest Shell Python, Ansible playbook ও NETCONF/RESTCONF YANG – Cisco network automation (ENCOR)।
keywords: eem ccnp bangla, guest shell python, ansible ios, netconf restconf yang, network automation, encor
LAB,
];
