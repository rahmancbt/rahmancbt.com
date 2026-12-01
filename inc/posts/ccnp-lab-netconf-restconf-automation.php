<?php
return [
    'title'   => 'CCNP Lab 10: Network Automation – IOS XE-এ NETCONF ও RESTCONF, YANG Model, curl ও Python দিয়ে Configuration পড়া ও বদলানো',
    'cat'     => 'ccnp',
    'date'    => '2026-10-06',
    'level'   => 'Advanced',
    'time'    => '70 min lab',
    'image'   => '/images/blog/ccnp-lab-netconf-restconf-automation.svg',
    'summary' => 'ENCOR-এর automation অংশ: CSR1000v/Cat8000v-এ NETCONF ও RESTCONF চালু, YANG model (ietf-interfaces, Cisco-IOS-XE-native) বোঝা, curl দিয়ে JSON-এ interface পড়া, PUT দিয়ে loopback তৈরি, HTTP status code, Python requests ও ncclient script এবং CLI দিয়ে যাচাই।',
    'lab'     => <<<'LAB'
@overview
CLI দিয়ে একটা router configure করা সহজ, কিন্তু ২০০টায় একই পরিবর্তন? **Model-driven programmability**-তে device-এর configuration ও অবস্থা **YANG** model অনুযায়ী structured data (XML/JSON), এবং তা পড়া/লেখা হয় API দিয়ে।

বিষয় | NETCONF | RESTCONF
Transport | SSH, port 830 | HTTPS, port 443
Encoding | XML | JSON বা XML
Operation | get, get-config, edit-config, commit… | GET, POST, PUT, PATCH, DELETE
বৈশিষ্ট্য | transaction, candidate datastore, lock | সহজ, browser/curl/Postman দিয়ে

HTTP method | কাজ | সফল হলে
GET | পড়া | 200 OK
POST | নতুন তৈরি (না থাকলে) | 201 Created
PUT | তৈরি বা পুরো বদলানো | 201 / 204
PATCH | একটা অংশ merge | 204 No Content
DELETE | মোছা | 204 No Content

@scenario
Network team প্রতিটা branch router-এ monitoring-এর জন্য একটা loopback (Loopback100) যোগ করবে এবং সব interface-এর অবস্থা script দিয়ে সংগ্রহ করবে। প্রথমে একটা CSR1000v-এ API চালু করে curl ও Python দিয়ে পরীক্ষা।

@objectives
- IOS XE-এ NETCONF ও RESTCONF চালু
- YANG model ও URL গঠন বোঝা
- curl দিয়ে RESTCONF GET (JSON)
- PUT দিয়ে interface তৈরি ও DELETE
- HTTP status code পড়া
- Python requests দিয়ে RESTCONF
- Python ncclient দিয়ে NETCONF
- CLI দিয়ে ফল যাচাই

@requirements
- Cisco CSR1000v / Catalyst 8000v (IOS XE 16.x+) – CML-এ বা VirtualBox-এ (Packet Tracer-এ নেই), অথবা Cisco DevNet Always-On sandbox
- Linux/Windows PC: curl, Python 3, `pip install requests ncclient`
- CCNA automation ধারণা (REST, JSON)

@topology
Automation PC (192.168.56.1) ↔ CSR1 G1 192.168.56.101 (management)।

@table
Item | Value
Router | CSR1 192.168.56.101
API user | apiadmin / Api#Admin-2026 (privilege 15)
RESTCONF base URL | https://192.168.56.101/restconf/data/
NETCONF | ssh port 830
Test interface | Loopback100 10.100.100.1/32

@step Router-এ API চালু
#purpose
NETCONF ও RESTCONF-এর জন্য privilege 15 user ও HTTPS server।
#config
[[term title="CSR1 - enable NETCONF and RESTCONF"]]
CSR1(config)# username apiadmin privilege 15 secret Api#Admin-2026
CSR1(config)# aaa new-model
CSR1(config)# aaa authentication login default local
CSR1(config)# aaa authorization exec default local
CSR1(config)# ip http secure-server
CSR1(config)# ip http authentication local
CSR1(config)# netconf-yang
CSR1(config)# restconf
CSR1(config)# end
CSR1# show platform software yang-management process
confd            : Running
nesd             : Running
syncfd           : Running
ncsshd           : Running
dmiauthd         : Running
nginx            : Running
ndbmand          : Running
pubd             : Running
[[/term]]
#explain
- `netconf-yang` চালুর পরে process-গুলো চালু হতে ১–২ মিনিট লাগে।
- nginx = RESTCONF-এর HTTPS server; ncsshd = NETCONF SSH।
- Production-এ API শুধু management network থেকে (ACL) এবং self-signed-এর বদলে সঠিক certificate।
#expected
সব process Running।

@step YANG model ও RESTCONF URL
#purpose
কোন data কোন path-এ আছে বোঝা।
#config
URL গঠন: `https://<device>/restconf/data/<module>:<container>/<list>=<key>`

Model | কী আছে | উদাহরণ path
ietf-interfaces | standard interface config | `ietf-interfaces:interfaces/interface=GigabitEthernet1`
Cisco-IOS-XE-native | পুরো running-config (Cisco) | `Cisco-IOS-XE-native:native/hostname`
Cisco-IOS-XE-interfaces-oper | interface counter ও অবস্থা | `Cisco-IOS-XE-interfaces-oper:interfaces`
openconfig-interfaces | vendor-neutral | `openconfig-interfaces:interfaces`
#explain
- Model খোঁজার জন্য YANG Suite, `pyang`, বা GitHub-এর YangModels/yang repository।
- List-এর key URL-এ `=` দিয়ে; `/` থাকলে encode করতে হয় (GigabitEthernet1/0/1 → `GigabitEthernet1%2F0%2F1`)।
#expected
কোন model-এ কী থাকে জানা।

@step curl দিয়ে RESTCONF GET
#purpose
প্রথম API call: hostname ও interface তালিকা।
#config
[[term title="Automation PC - RESTCONF GET"]]
rahman@automation:~$ curl -k -s -u apiadmin:'Api#Admin-2026' -H "Accept: application/yang-data+json" https://192.168.56.101/restconf/data/Cisco-IOS-XE-native:native/hostname
{
  "Cisco-IOS-XE-native:hostname": "CSR1"
}
rahman@automation:~$ curl -k -s -u apiadmin:'Api#Admin-2026' -H "Accept: application/yang-data+json" https://192.168.56.101/restconf/data/ietf-interfaces:interfaces/interface=GigabitEthernet1
{
  "ietf-interfaces:interface": {
    "name": "GigabitEthernet1",
    "type": "iana-if-type:ethernetCsmacd",
    "enabled": true,
    "ietf-ip:ipv4": {
      "address": [ { "ip": "192.168.56.101", "netmask": "255.255.255.0" } ]
    }
  }
}
[[/term]]
#explain
- `-k` → self-signed certificate মেনে নেওয়া (lab-এ)।
- **Accept** header না দিলে XML আসে। JSON-এর জন্য `application/yang-data+json`।
- JSON-এ `{}` = object, `[]` = list (CCNA automation-এর JSON নিয়ম)।
#expected
JSON-এ hostname ও interface।

@step PUT দিয়ে Loopback100 তৈরি
#purpose
API দিয়ে configuration বদলানো।
#config
[[term title="Automation PC - RESTCONF PUT"]]
rahman@automation:~$ curl -k -s -o /dev/null -w "%{http_code}\n" -u apiadmin:'Api#Admin-2026' -X PUT -H "Content-Type: application/yang-data+json" -H "Accept: application/yang-data+json" https://192.168.56.101/restconf/data/ietf-interfaces:interfaces/interface=Loopback100 -d '{"ietf-interfaces:interface":{"name":"Loopback100","description":"monitoring - created by RESTCONF","type":"iana-if-type:softwareLoopback","enabled":true,"ietf-ip:ipv4":{"address":[{"ip":"10.100.100.1","netmask":"255.255.255.255"}]}}}'
201
[[/term]]
[[term title="CSR1 - check with CLI"]]
CSR1# show running-config interface loopback 100
interface Loopback100
 description monitoring - created by RESTCONF
 ip address 10.100.100.1 255.255.255.255
end
[[/term]]
#explain
- `201 Created` = নতুন তৈরি। একই PUT আবার পাঠালে `204 No Content` (বদলানো হয়েছে)।
- **PUT idempotent**: যতবার পাঠান ফল একই; তাই automation-এ নিরাপদ।
- ভুল JSON-এ `400 Bad Request`, ভুল path-এ `404`, ভুল password-এ `401`।
#expected
Router-এ Loopback100।

@step Python requests দিয়ে সব interface-এর অবস্থা
#purpose
অনেক router-এ একই কাজ loop দিয়ে করার ভিত্তি।
#config
`interfaces_report.py`:
<pre class="code"><code>import requests, urllib3
urllib3.disable_warnings()

ROUTERS = ["192.168.56.101"]          # add more routers here
AUTH = ("apiadmin", "Api#Admin-2026")
HEAD = {"Accept": "application/yang-data+json"}

for host in ROUTERS:
    url = f"https://{host}/restconf/data/ietf-interfaces:interfaces-state"
    r = requests.get(url, auth=AUTH, headers=HEAD, verify=False, timeout=10)
    r.raise_for_status()
    for intf in r.json()["ietf-interfaces:interfaces-state"]["interface"]:
        print(f'{host:16} {intf["name"]:20} {intf["oper-status"]:6} in={intf["statistics"]["in-octets"]}')</code></pre>
[[term title="Automation PC - run the script"]]
rahman@automation:~$ python3 interfaces_report.py
192.168.56.101   GigabitEthernet1     up     in=18420531
192.168.56.101   GigabitEthernet2     down   in=0
192.168.56.101   Loopback100          up     in=0
[[/term]]
#explain
- `interfaces-state` (পুরনো ietf model) operational data দেয়; নতুন IOS XE-তে `Cisco-IOS-XE-interfaces-oper` বেশি বিস্তারিত।
- Password script-এ না রেখে environment variable বা vault-এ রাখুন।
#expected
প্রতিটা interface-এর অবস্থা ও counter।

@step NETCONF: SSH hello ও Python ncclient
#purpose
একই কাজ NETCONF দিয়ে, যা transaction ও XML filter সমর্থন করে।
#config
[[term title="Automation PC - NETCONF hello"]]
rahman@automation:~$ ssh -p 830 apiadmin@192.168.56.101 -s netconf
<?xml version="1.0" encoding="UTF-8"?>
<hello xmlns="urn:ietf:params:xml:ns:netconf:base:1.0">
<capabilities>
<capability>urn:ietf:params:netconf:base:1.1</capability>
<capability>urn:ietf:params:netconf:capability:candidate:1.0</capability>
]]>]]>
[[/term]]
`netconf_get.py`:
<pre class="code"><code>from ncclient import manager

FILTER = """&lt;filter&gt;
  &lt;interfaces xmlns="urn:ietf:params:xml:ns:yang:ietf-interfaces"&gt;
    &lt;interface&gt;&lt;name&gt;Loopback100&lt;/name&gt;&lt;/interface&gt;
  &lt;/interfaces&gt;
&lt;/filter&gt;"""

with manager.connect(host="192.168.56.101", port=830, username="apiadmin",
                     password="Api#Admin-2026", hostkey_verify=False) as m:
    reply = m.get_config(source="running", filter=FILTER)
    print(reply.xml)</code></pre>
#explain
- Router প্রথমে **hello**-তে তার capability (সমর্থিত YANG model) জানায়; `]]>]]>` = NETCONF 1.0 message শেষ।
- Hello দেখার পরে Ctrl+C দিয়ে বের হন।
- `edit_config(target="running", config=...)` দিয়ে পরিবর্তন; candidate datastore থাকলে `commit()`।
#expected
Script Loopback100-এর XML দেখায়।

@step DELETE ও পরিষ্কার
#purpose
API দিয়ে পরিবর্তন ফেরত নেওয়া।
#config
[[term title="Automation PC - RESTCONF DELETE"]]
rahman@automation:~$ curl -k -s -o /dev/null -w "%{http_code}\n" -u apiadmin:'Api#Admin-2026' -X DELETE https://192.168.56.101/restconf/data/ietf-interfaces:interfaces/interface=Loopback100
204
[[/term]]
#explain
API দিয়ে বদলানো config-ও running-config; স্থায়ী করতে `write memory` বা RESTCONF operation `cisco-ia:save-config` (POST `/restconf/operations/cisco-ia:save-config`)।
#expected
`show ip interface brief`-এ Loopback100 নেই।

@verify
- `show platform software yang-management process`: সব Running।
- curl GET JSON দেয়, PUT 201/204, DELETE 204।
- Python script interface report দেয়; ncclient XML দেয়।
- `show running-config | section netconf|restconf` এ দুটোই চালু।

@trouble
Problem | Cause | Fix
`401 Unauthorized` | user privilege 15 নয় বা aaa authorization নেই | `privilege 15`, `aaa authorization exec default local`
`404 Not Found` | path/model নাম ভুল বা `/` encode হয়নি | module:container সঠিক, `%2F`
Connection refused 443 | `ip http secure-server` নেই, process চালু হয়নি | command দিন, ১–২ মিনিট অপেক্ষা
`400 Bad Request` | JSON-এ ভুল বা model-এর প্রয়োজনীয় field নেই | JSON validator, type field
NETCONF hello আসে না | `netconf-yang` বন্ধ বা port 830 block | চালু করুন, ACL দেখুন

@summary
IOS XE-এ NETCONF ও RESTCONF চালু করলাম, YANG model ও URL বুঝলাম, curl দিয়ে JSON-এ data পড়লাম, PUT দিয়ে loopback তৈরি ও DELETE দিয়ে মুছলাম, Python requests দিয়ে interface report এবং ncclient দিয়ে NETCONF get-config করলাম।

@outcomes
- NETCONF ও RESTCONF-এর পার্থক্য ও ব্যবহার ব্যাখ্যা করতে পারবেন
- YANG model অনুযায়ী API path বানাতে পারবেন
- curl ও Python দিয়ে device পড়া ও configure করতে পারবেন
- HTTP status code দিয়ে automation সমস্যা নির্ণয় করতে পারবেন

@practice
1. PATCH দিয়ে GigabitEthernet2-এর description বদলান।
2. CSV file থেকে router তালিকা পড়ে সবগুলোতে Loopback100 বানান এমন Python script লিখুন।
3. একই কাজ Ansible `cisco.ios.ios_interfaces` বা `ansible.netcommon.restconf_config` দিয়ে করুন।

@seo
description: CCNP Lab 10 বাংলায়: Cisco IOS XE NETCONF ও RESTCONF, YANG model, curl JSON GET PUT DELETE, HTTP status code, Python requests ও ncclient script দিয়ে network automation – ENCOR step-by-step।
keywords: RESTCONF Cisco, NETCONF IOS XE, YANG model, network automation Python, ncclient, curl RESTCONF JSON, ENCOR automation lab, CCNP lab bangla
LAB,
];
