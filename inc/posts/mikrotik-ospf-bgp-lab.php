<?php
return [
    'title'   => 'MikroTik Lab 4: OSPF inside, eBGP to the ISP (RouterOS v7, CLI and Winbox)',
    'cat'     => 'mikrotik',
    'date'    => '2026-12-01',
    'level'   => 'Intermediate to advanced',
    'time'    => '75 min lab',
    'image'   => '/images/blog/mikrotik-ospf-bgp-lab.svg',
    'summary' => 'Build a real company design on MikroTik: three routers share routes with OSPF, the edge router peers with the ISP using eBGP, and the ISP default route reaches every branch. Every step shown as terminal commands and as Winbox screens.',
    'body'    => <<<'HTML'
<p class="lead">This is the design you find in many companies and ISPs: OSPF inside the network, so branches find each other automatically, and BGP at the edge, so the company can announce its own public IP block to the ISP. Each step below is shown twice: as RouterOS v7 commands you can paste into <strong>New Terminal</strong>, and as the same step in <strong>Winbox</strong>.</p>

<div class="warn"><strong>RouterOS v7 only.</strong> OSPF and BGP were completely rewritten in RouterOS 7. Commands such as <code>/routing ospf network</code> or <code>/routing bgp peer</code> are from v6 and do not exist in v7. Check your version with <code>/system resource print</code>.</div>

<h2>Lab plan</h2>
<div class="table-wrap"><table>
  <tr><th>Router</th><th>Loopback / Router ID</th><th>Interfaces</th><th>Role</th></tr>
  <tr><td>R1 Branch-A</td><td>1.1.1.1</td><td>ether1 10.0.13.1/30 (to R3), ether3 10.0.12.1/30 (to R2), ether2 LAN 192.168.1.1/24</td><td>OSPF</td></tr>
  <tr><td>R2 Branch-B</td><td>2.2.2.2</td><td>ether1 10.0.23.1/30 (to R3), ether3 10.0.12.2/30 (to R1), ether2 LAN 192.168.2.1/24</td><td>OSPF</td></tr>
  <tr><td>R3 Edge</td><td>3.3.3.3</td><td>ether2 10.0.13.2/30, ether3 10.0.23.2/30, ether1 WAN 203.0.113.2/30</td><td>OSPF + eBGP, AS 65001</td></tr>
  <tr><td>ISP</td><td>9.9.9.9</td><td>203.0.113.1/30</td><td>eBGP, AS 65002</td></tr>
</table></div>
<p>The company owns the public block <strong>198.51.100.0/24</strong> and announces it to the ISP with BGP. The ISP sends back only a default route. R3 passes that default route into OSPF, so R1 and R2 reach the internet without any static routes.</p>

<h2>Part 1: Addresses and a loopback</h2>
<p>A loopback is an address that never goes down, because it is not tied to a cable. We use it as the router ID. In RouterOS a loopback is simply an empty bridge.</p>
[[term title="R1 - identity, loopback and addresses"]]
[admin@MikroTik] > /system identity set name=R1
[admin@R1] > /interface bridge add name=loopback
[admin@R1] > /ip address add address=1.1.1.1/32 interface=loopback
[admin@R1] > /ip address add address=10.0.13.1/30 interface=ether1 comment="to R3"
[admin@R1] > /ip address add address=10.0.12.1/30 interface=ether3 comment="to R2"
[admin@R1] > /ip address add address=192.168.1.1/24 interface=ether2 comment="Branch-A LAN"
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/01-loopback-address.svg" alt="Winbox: IP, Addresses, add 1.1.1.1/32 on interface loopback" loading="lazy"><figcaption>Winbox: <strong>IP → Addresses → +</strong>, enter 1.1.1.1/32, choose interface <em>loopback</em>, OK. (Create the bridge first under Bridge → +.)</figcaption></figure>
<p>Do the same on R2 and R3 with their own addresses from the table.</p>

<h2>Part 2: OSPF instance</h2>
<p>In v7 OSPF has three building blocks: the <strong>instance</strong> (process and router ID), the <strong>area</strong>, and <strong>interface templates</strong> (which interfaces and networks join the area).</p>
[[term title="R1 - OSPF instance"]]
[admin@R1] > /routing ospf instance add name=ospf-1 version=2 router-id=1.1.1.1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/02-ospf-instance.svg" alt="Winbox: Routing, OSPF, Instances, new instance ospf-1 with router ID 1.1.1.1" loading="lazy"><figcaption>Winbox: <strong>Routing → OSPF → Instances → +</strong>. Name <em>ospf-1</em>, Version 2, Router ID <em>1.1.1.1</em>.</figcaption></figure>

<h2>Part 3: Backbone area</h2>
[[term title="R1 - area 0"]]
[admin@R1] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/03-ospf-area.svg" alt="Winbox: OSPF Areas tab, new area backbone with area ID 0.0.0.0" loading="lazy"><figcaption>Winbox: <strong>Areas</strong> tab → <strong>+</strong>. Name <em>backbone</em>, Instance <em>ospf-1</em>, Area ID <em>0.0.0.0</em>.</figcaption></figure>

<h2>Part 4: Interface templates</h2>
<p>The two router links use <code>type=ptp</code>: on a link with only two routers there is no need to elect a designated router, so neighbors come up faster. The loopback and the LAN are <code>passive</code>: they are advertised, but OSPF does not send hellos there, so nobody on the LAN can inject routes.</p>
[[term title="R1 - interface templates"]]
[admin@R1] > /routing ospf interface-template add area=backbone networks=1.1.1.1/32 passive
[admin@R1] > /routing ospf interface-template add area=backbone networks=192.168.1.0/24 passive
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether1 networks=10.0.13.0/30 type=ptp cost=10
[admin@R1] > /routing ospf interface-template add area=backbone interfaces=ether3 networks=10.0.12.0/30 type=ptp cost=10
[admin@R1] > /routing ospf interface-template print
Columns: AREA, INTERFACES, NETWORKS, TYPE, COST, PASSIVE
#  AREA      INTERFACES  NETWORKS        TYPE       COST  PASSIVE
0  backbone              1.1.1.1/32      broadcast     1  yes
1  backbone              192.168.1.0/24  broadcast     1  yes
2  backbone  ether1      10.0.13.0/30    ptp          10
3  backbone  ether3      10.0.12.0/30    ptp          10
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/04-ospf-interface-template.svg" alt="Winbox: OSPF Interface Templates tab, new template for network 10.0.13.0/30 type ptp" loading="lazy"><figcaption>Winbox: <strong>Interface Templates</strong> tab → <strong>+</strong>. Networks <em>10.0.13.0/30</em>, Area <em>backbone</em>, Type <em>ptp</em>. For the loopback and LAN, tick <em>Passive</em>.</figcaption></figure>

<h3>R2 and R3, the same pattern</h3>
[[term title="R2 - OSPF"]]
[admin@R2] > /routing ospf instance add name=ospf-1 version=2 router-id=2.2.2.2
[admin@R2] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@R2] > /routing ospf interface-template add area=backbone networks=2.2.2.2/32 passive
[admin@R2] > /routing ospf interface-template add area=backbone networks=192.168.2.0/24 passive
[admin@R2] > /routing ospf interface-template add area=backbone interfaces=ether1 networks=10.0.23.0/30 type=ptp cost=10
[admin@R2] > /routing ospf interface-template add area=backbone interfaces=ether3 networks=10.0.12.0/30 type=ptp cost=10
[[/term]]
[[term title="R3 - OSPF (the WAN ether1 is NOT added)"]]
[admin@R3-Edge] > /routing ospf instance add name=ospf-1 version=2 router-id=3.3.3.3
[admin@R3-Edge] > /routing ospf area add name=backbone area-id=0.0.0.0 instance=ospf-1
[admin@R3-Edge] > /routing ospf interface-template add area=backbone networks=3.3.3.3/32 passive
[admin@R3-Edge] > /routing ospf interface-template add area=backbone interfaces=ether2 networks=10.0.13.0/30 type=ptp cost=10
[admin@R3-Edge] > /routing ospf interface-template add area=backbone interfaces=ether3 networks=10.0.23.0/30 type=ptp cost=10
[[/term]]
<div class="warn"><strong>Never run OSPF towards the ISP.</strong> The WAN link uses BGP only. If you add ether1 to an OSPF template, you may form an OSPF neighborship with the ISP and leak your internal routes.</div>

<h2>Part 5: Check OSPF</h2>
[[term title="R1 - neighbors and OSPF routes"]]
[admin@R1] > /routing ospf neighbor print
Flags: V - virtual; D - dynamic
 0  D instance=ospf-1 area=backbone address=10.0.13.2 router-id=3.3.3.3 state="Full" state-changes=5 adjacency=4m12s timeout=37s
 1  D instance=ospf-1 area=backbone address=10.0.12.2 router-id=2.2.2.2 state="Full" state-changes=5 adjacency=3m58s timeout=33s
[admin@R1] > /ip route print where ospf
Flags: D - DYNAMIC; A - ACTIVE; c - CONNECT, s - STATIC, o - OSPF, b - BGP
Columns: DST-ADDRESS, GATEWAY, DISTANCE
    DST-ADDRESS      GATEWAY           DISTANCE
DAo 2.2.2.2/32       10.0.12.2%ether3       110
DAo 3.3.3.3/32       10.0.13.2%ether1       110
DAo 10.0.23.0/30     10.0.13.2%ether1       110
DAo 192.168.2.0/24   10.0.12.2%ether3       110
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/05-ospf-neighbors.svg" alt="Winbox: OSPF Neighbors tab showing two neighbors in Full state" loading="lazy"><figcaption>Winbox: the <strong>Neighbors</strong> tab. Both neighbors must show state <em>Full</em>.</figcaption></figure>
<p>R1 reaches Branch-B's LAN directly over the R1–R2 link. If you disable that link, the route moves to the path through R3 within seconds; try it with <code>/interface disable ether3</code> and print the routes again.</p>

<h2>Part 6: Prepare BGP on the edge router</h2>
<p>Three things come before the BGP connection itself:</p>
<ol>
  <li><strong>A route for the block you announce.</strong> BGP only announces a prefix that exists in the routing table. A blackhole route for the whole /24 is the standard way to do this.</li>
  <li><strong>An address list</strong> naming what to announce. The BGP connection reads it with <code>output.network</code>.</li>
  <li><strong>An input filter</strong> that accepts only the default route from the ISP. Never accept everything an ISP sends unless you have planned for a full internet table.</li>
</ol>
[[term title="R3 - announce list and input filter"]]
[admin@R3-Edge] > /ip address add address=203.0.113.2/30 interface=ether1 comment="WAN to ISP"
[admin@R3-Edge] > /ip route add dst-address=198.51.100.0/24 blackhole comment="our public block, for BGP"
[admin@R3-Edge] > /ip firewall address-list add list=bgp-networks address=198.51.100.0/24
[admin@R3-Edge] > /routing filter rule add chain=isp-in rule="if (dst == 0.0.0.0/0) { accept }"
[admin@R3-Edge] > /routing filter rule add chain=isp-in rule="reject"
[[/term]]

<h2>Part 7: The eBGP connection</h2>
[[term title="R3 - BGP connection to the ISP"]]
[admin@R3-Edge] > /routing bgp connection add name=to-ISP as=65001 router-id=3.3.3.3 remote.address=203.0.113.1 remote.as=65002 local.role=ebgp output.network=bgp-networks input.filter=isp-in
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/06-bgp-connection.svg" alt="Winbox: Routing, BGP, Connections, new connection to-ISP with remote address 203.0.113.1, remote AS 65002, local role ebgp" loading="lazy"><figcaption>Winbox: <strong>Routing → BGP → Connections → +</strong>. Remote address and AS are on the <em>Remote</em> tab, Role on the <em>Local</em> tab, Output Network and Input Filter on the <em>Filter</em> tab.</figcaption></figure>

<p>In the lab, the ISP router is also a MikroTik. Its side sends a default route to the customer and accepts only the customer's block:</p>
[[term title="ISP - BGP connection to the customer"]]
[admin@ISP] > /routing filter rule add chain=customer-in rule="if (dst in 198.51.100.0/24 && dst-len == 24) { accept }"
[admin@ISP] > /routing filter rule add chain=customer-in rule="reject"
[admin@ISP] > /routing bgp connection add name=to-customer as=65002 router-id=9.9.9.9 remote.address=203.0.113.2 remote.as=65001 local.role=ebgp output.default-originate=always input.filter=customer-in
[[/term]]

<h2>Part 8: Check BGP</h2>
[[term title="R3 - session and BGP routes"]]
[admin@R3-Edge] > /routing bgp session print
Flags: E - established
 0 E name="to-ISP-1"
     remote.address=203.0.113.1 .as=65002 .id=9.9.9.9 .capabilities=mp,rr,gr,as4 .afi=ip .messages=14 .bytes=412
     local.role=ebgp .address=203.0.113.2 .as=65001 .id=3.3.3.3 .capabilities=mp,rr,gr,as4 .afi=ip .messages=13 .bytes=318
     output.procid=20 .network=bgp-networks
     input.procid=20 .filter=isp-in ebgp
     hold-time=3m keepalive-time=1m uptime=6m12s prefix-count=1
[admin@R3-Edge] > /ip route print where bgp
    DST-ADDRESS  GATEWAY      DISTANCE
DAb 0.0.0.0/0    203.0.113.1        20
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/07-bgp-session.svg" alt="Winbox: BGP Sessions tab, session to-ISP-1 established with prefix count 1" loading="lazy"><figcaption>Winbox: the <strong>Sessions</strong> tab. <em>Established</em> means the session is up; <em>Prefix Count 1</em> is the default route.</figcaption></figure>
[[term title="ISP - the customer block arrived"]]
[admin@ISP] > /ip route print where bgp
    DST-ADDRESS       GATEWAY      DISTANCE
DAb 198.51.100.0/24   203.0.113.2        20
[[/term]]

<h2>Part 9: Give the default route to the branches</h2>
<p><code>originate-default=if-installed</code> tells R3 to advertise a default route into OSPF only while it has one itself. If the BGP session drops, the default disappears from the branches too, which is exactly what you want when a second exit exists.</p>
[[term title="R3 - default route into OSPF, and NAT"]]
[admin@R3-Edge] > /routing ospf instance set ospf-1 originate-default=if-installed
[admin@R3-Edge] > /ip firewall nat add chain=srcnat out-interface=ether1 src-address=192.168.0.0/16 action=src-nat to-addresses=198.51.100.1 comment="branches to internet"
[[/term]]
<p>The NAT rule makes branch traffic leave with an address from the company's own block, which the ISP now knows how to route back.</p>

<h2>Part 10: Final test from a branch</h2>
[[term title="R1 - default route and ping"]]
[admin@R1] > /ip route print where dst-address=0.0.0.0/0
    DST-ADDRESS  GATEWAY           DISTANCE
DAo 0.0.0.0/0    10.0.13.2%ether1       110
[admin@R1] > /ping 203.0.113.1 src-address=192.168.1.1 count=3
  SEQ HOST                                     SIZE TTL TIME       STATUS
    0 203.0.113.1                                56  63 1ms210us
    1 203.0.113.1                                56  63 1ms87us
    2 203.0.113.1                                56  63 1ms102us
    sent=3 received=3 packet-loss=0% min-rtt=1ms87us avg-rtt=1ms133us max-rtt=1ms210us
[[/term]]
<figure class="lab-fig"><img src="/images/blog/winbox/08-route-list.svg" alt="Winbox: IP, Routes on R1 showing the default route and 192.168.2.0/24 learned by OSPF" loading="lazy"><figcaption>Winbox: <strong>IP → Routes</strong> on R1. The <em>o</em> flag marks routes learned by OSPF, including the default route that came from the ISP through BGP and R3.</figcaption></figure>

<h2>Troubleshooting</h2>
<div class="table-wrap"><table>
  <tr><th>Symptom</th><th>Check</th></tr>
  <tr><td>OSPF neighbor missing</td><td>Same area ID and same network type (ptp) on both ends; the link subnet in both templates; the interface is not passive</td></tr>
  <tr><td>Neighbor stuck in ExStart</td><td>MTU differs between the two ends</td></tr>
  <tr><td>BGP session not Established</td><td>Ping the neighbor address; check remote.as on both sides; firewall must allow TCP 179 in the input chain</td></tr>
  <tr><td>Prefix not announced</td><td>The blackhole route exists and is active; the address list name matches <code>output.network</code></td></tr>
  <tr><td>Branches have no default route</td><td><code>originate-default</code> is set and R3 has an active BGP default route</td></tr>
</table></div>

<p class="muted">Winbox pictures in this post are drawn illustrations of the Winbox screens, made to show where to click. Field positions can differ slightly between RouterOS versions.</p>
HTML,
];
