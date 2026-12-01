<?php
return [
    'title'   => 'CCNA Lab 3: Inter-VLAN routing with router-on-a-stick',
    'cat'     => 'ccna',
    'date'    => '2026-09-07',
    'level'   => 'Beginner to intermediate',
    'time'    => '30 min lab',
    'image'   => '/images/blog/ccna-lab-03-router-on-a-stick.svg',
    'summary' => 'Let VLAN 10 and VLAN 20 talk through one router port using 802.1Q sub-interfaces, then see how a layer 3 switch does the same job.',
    'body'    => <<<'HTML'
<p class="lead">VLANs keep departments apart, but people still need to reach shared printers and servers in other VLANs. Router-on-a-stick solves this with one physical router port split into one sub-interface per VLAN. It is common in small offices and appears on every CCNA exam.</p>

<div class="table-wrap"><table>
  <tr><th>VLAN</th><th>Subnet</th><th>Router sub-interface</th><th>Default gateway for PCs</th></tr>
  <tr><td>10</td><td>192.168.10.0/24</td><td>G0/0.10</td><td>192.168.10.1</td></tr>
  <tr><td>20</td><td>192.168.20.0/24</td><td>G0/0.20</td><td>192.168.20.1</td></tr>
  <tr><td>99</td><td>native</td><td>G0/0.99</td><td>–</td></tr>
</table></div>

<h2>Step 1: Make the switch port to the router a trunk</h2>
[[term title="SW1 - trunk to R1"]]
SW1(config)# interface g0/1
SW1(config-if)# description Trunk to R1
SW1(config-if)# switchport mode trunk
SW1(config-if)# switchport trunk native vlan 99
SW1(config-if)# switchport trunk allowed vlan 10,20,99
SW1(config-if)# end
[[/term]]

<h2>Step 2: Create one sub-interface per VLAN</h2>
<p>The physical interface has no IP address; it only needs <code>no shutdown</code>. Each sub-interface gets the VLAN tag with <code>encapsulation dot1Q</code> and the gateway address for that VLAN.</p>
[[term title="R1 - sub-interfaces"]]
R1# configure terminal
R1(config)# interface g0/0
R1(config-if)# no shutdown
R1(config-if)# interface g0/0.10
R1(config-subif)# description Gateway VLAN 10 Sales
R1(config-subif)# encapsulation dot1Q 10
R1(config-subif)# ip address 192.168.10.1 255.255.255.0
R1(config-subif)# interface g0/0.20
R1(config-subif)# description Gateway VLAN 20 Accounts
R1(config-subif)# encapsulation dot1Q 20
R1(config-subif)# ip address 192.168.20.1 255.255.255.0
R1(config-subif)# interface g0/0.99
R1(config-subif)# encapsulation dot1Q 99 native
R1(config-subif)# end
R1# copy running-config startup-config
[[/term]]

<h2>Verify</h2>
[[term title="R1 - interfaces and routes"]]
R1# show ip interface brief
Interface              IP-Address      OK? Method Status                Protocol
GigabitEthernet0/0     unassigned      YES unset  up                    up
GigabitEthernet0/0.10  192.168.10.1    YES manual up                    up
GigabitEthernet0/0.20  192.168.20.1    YES manual up                    up
GigabitEthernet0/0.99  unassigned      YES unset  up                    up
R1# show ip route connected
      192.168.10.0/24 is variably subnetted, 2 subnets, 2 masks
C        192.168.10.0/24 is directly connected, GigabitEthernet0/0.10
L        192.168.10.1/32 is directly connected, GigabitEthernet0/0.10
      192.168.20.0/24 is variably subnetted, 2 subnets, 2 masks
C        192.168.20.0/24 is directly connected, GigabitEthernet0/0.20
L        192.168.20.1/32 is directly connected, GigabitEthernet0/0.20
[[/term]]
<p>The traceroute from PC1 to PC2 now shows the router as the first hop, which proves traffic is being routed between the VLANs:</p>
[[term title="PC1 - tracert"]]
C:\> tracert -d 192.168.20.10
Tracing route to 192.168.20.10 over a maximum of 30 hops
  1    <1 ms    <1 ms    <1 ms  192.168.10.1
  2     1 ms    <1 ms    <1 ms  192.168.20.10
Trace complete.
[[/term]]

<h2>The same job on a layer 3 switch</h2>
<p>In bigger offices the core switch routes between VLANs with switched virtual interfaces (SVIs). It is faster because routing happens in hardware and there is no single trunk bottleneck.</p>
[[term title="Core switch - SVIs"]]
CORE(config)# ip routing
CORE(config)# interface vlan 10
CORE(config-if)# ip address 192.168.10.1 255.255.255.0
CORE(config-if)# no shutdown
CORE(config-if)# interface vlan 20
CORE(config-if)# ip address 192.168.20.1 255.255.255.0
CORE(config-if)# no shutdown
[[/term]]

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Wrong VLAN number in <code>encapsulation dot1Q</code>. The sub-interface number does not matter; the dot1Q tag does.</li>
  <li>PCs with the wrong default gateway. Each VLAN uses its own sub-interface address.</li>
  <li>The switch port to the router left as an access port.</li>
</ul>
HTML,
];
