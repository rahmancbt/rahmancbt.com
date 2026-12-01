<?php
return [
    'title'   => 'MikroTik Lab 1: Set up an office router from zero',
    'cat'     => 'mikrotik',
    'date'    => '2026-10-23',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/mikrotik-basic-internet-setup.svg',
    'summary' => 'Configure a MikroTik router for a small office with RouterOS v7: WAN by DHCP, a LAN bridge, DHCP server, DNS, NAT and a firewall that keeps the router safe.',
    'body'    => <<<'HTML'
<p class="lead">MikroTik routers are everywhere in Bangladesh: offices, ISPs and hotels. They are cheap and powerful, but a badly configured MikroTik is also a favourite target for attackers. This lab builds a clean office setup from a blank configuration, the same way I teach it in the MTCNA course.</p>

<div class="table-wrap"><table>
  <tr><th>Port</th><th>Use</th><th>Address</th></tr>
  <tr><td>ether1</td><td>WAN to ISP</td><td>DHCP client</td></tr>
  <tr><td>ether2 – ether5</td><td>LAN, in bridge-lan</td><td>192.168.88.1/24</td></tr>
  <tr><td>DHCP pool</td><td>office PCs</td><td>192.168.88.100 – 192.168.88.200</td></tr>
</table></div>

<p>Connect with Winbox to the router's MAC address, open <strong>New Terminal</strong> and type the commands below. If the router has a default configuration, you can reset it first with <code>/system reset-configuration no-defaults=yes</code> (this deletes everything).</p>

<h2>Step 1: Name and admin password</h2>
<p>Do this first. A MikroTik with an empty admin password must never be connected to the internet.</p>
[[term title="MikroTik - identity and password"]]
[admin@MikroTik] > /system identity set name=Office-GW
[admin@Office-GW] > /user set admin password="Str0ng#Office2026"
[admin@Office-GW] > /user add name=rahman group=full password="An0ther#Pass"
[[/term]]

<h2>Step 2: LAN bridge and address</h2>
<p>A bridge joins several ports into one LAN, like a small switch inside the router.</p>
[[term title="MikroTik - LAN bridge"]]
[admin@Office-GW] > /interface bridge add name=bridge-lan
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether2
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether3
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether4
[admin@Office-GW] > /interface bridge port add bridge=bridge-lan interface=ether5
[admin@Office-GW] > /ip address add address=192.168.88.1/24 interface=bridge-lan
[[/term]]

<h2>Step 3: WAN by DHCP from the ISP</h2>
<p>If your ISP gives a static IP or PPPoE instead, use <code>/ip address add</code> with a default route, or <code>/interface pppoe-client add</code>.</p>
[[term title="MikroTik - WAN"]]
[admin@Office-GW] > /ip dhcp-client add interface=ether1 add-default-route=yes use-peer-dns=no disabled=no
[admin@Office-GW] > /ip dhcp-client print
Columns: INTERFACE, USE-PEER-DNS, ADD-DEFAULT-ROUTE, STATUS, ADDRESS
# INTERFACE  USE-PEER-DNS  ADD-DEFAULT-ROUTE  STATUS  ADDRESS
0 ether1     no            yes                bound   203.0.113.18/24
[[/term]]

<h2>Step 4: DHCP server and DNS for the LAN</h2>
[[term title="MikroTik - DHCP server and DNS"]]
[admin@Office-GW] > /ip pool add name=lan-pool ranges=192.168.88.100-192.168.88.200
[admin@Office-GW] > /ip dhcp-server add name=lan-dhcp interface=bridge-lan address-pool=lan-pool lease-time=1d disabled=no
[admin@Office-GW] > /ip dhcp-server network add address=192.168.88.0/24 gateway=192.168.88.1 dns-server=192.168.88.1
[admin@Office-GW] > /ip dns set servers=8.8.8.8,1.1.1.1 allow-remote-requests=yes
[[/term]]
<p><code>allow-remote-requests=yes</code> makes the router a DNS cache for the office. That is why the firewall in step 6 must block DNS from the internet, or your router becomes an open DNS resolver used in attacks.</p>

<h2>Step 5: NAT so the LAN can use the internet</h2>
[[term title="MikroTik - masquerade"]]
[admin@Office-GW] > /ip firewall nat add chain=srcnat out-interface=ether1 action=masquerade comment="LAN to internet"
[[/term]]

<h2>Step 6: Firewall to protect the router</h2>
<p>The <em>input</em> chain is traffic to the router itself. Accept replies and pings, accept everything from the LAN, drop everything else from the WAN. Order matters: rules are read from top to bottom.</p>
[[term title="MikroTik - input firewall"]]
[admin@Office-GW] > /ip firewall filter add chain=input connection-state=established,related action=accept comment="accept established"
[admin@Office-GW] > /ip firewall filter add chain=input connection-state=invalid action=drop comment="drop invalid"
[admin@Office-GW] > /ip firewall filter add chain=input protocol=icmp action=accept comment="accept ping"
[admin@Office-GW] > /ip firewall filter add chain=input in-interface=bridge-lan action=accept comment="accept from LAN"
[admin@Office-GW] > /ip firewall filter add chain=input action=drop comment="drop everything else"
[admin@Office-GW] > /ip service disable telnet,ftp,www,api,api-ssl
[[/term]]

<h2>Verify</h2>
[[term title="MikroTik - checks"]]
[admin@Office-GW] > /ip address print
Flags: D - DYNAMIC
Columns: ADDRESS, NETWORK, INTERFACE
#   ADDRESS            NETWORK        INTERFACE
0   192.168.88.1/24    192.168.88.0   bridge-lan
1 D 203.0.113.18/24    203.0.113.0    ether1
[admin@Office-GW] > /ip dhcp-server lease print
Columns: ADDRESS, MAC-ADDRESS, HOST-NAME, SERVER, STATUS
# ADDRESS          MAC-ADDRESS        HOST-NAME   SERVER    STATUS
0 192.168.88.199   3C:52:82:1A:9F:10  PC-ACC01    lan-dhcp  bound
[admin@Office-GW] > /ping 8.8.8.8 count=3
  SEQ HOST                                     SIZE TTL TIME       STATUS
    0 8.8.8.8                                    56 117 4ms320us
    1 8.8.8.8                                    56 117 4ms101us
    2 8.8.8.8                                    56 117 4ms77us
    sent=3 received=3 packet-loss=0% min-rtt=4ms77us avg-rtt=4ms166us max-rtt=4ms320us
[[/term]]

<h2>Checklist</h2>
<ul class="checklist">
  <li>Strong admin password, unused services disabled.</li>
  <li>Input firewall drops everything from the WAN.</li>
  <li>RouterOS updated: <code>/system package update install</code>.</li>
  <li>Export a backup: <code>/export file=office-gw-backup</code>.</li>
</ul>
HTML,
];
