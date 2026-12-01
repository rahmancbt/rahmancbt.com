<?php
return [
    'title'   => 'CCNP Lab 1: Multi-area OSPF with summarisation and stub areas',
    'cat'     => 'ccnp',
    'date'    => '2026-09-25',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-09-ospf-multi-area.svg',
    'summary' => 'Design OSPF in three areas, summarise four networks into one route at the ABR, and turn a branch area into a totally stubby area that only needs a default route.',
    'body'    => <<<'HTML'
<p class="lead">Large OSPF networks are split into areas so that a change in one branch does not force every router in the company to recalculate. In this ENCOR-level lab you build three areas, summarise at the area border and shrink a branch routing table to a single default route.</p>

<div class="table-wrap"><table>
  <tr><th>Router</th><th>Role</th><th>Areas</th><th>Router ID</th></tr>
  <tr><td>R1</td><td>internal, area 1</td><td>1</td><td>1.1.1.1</td></tr>
  <tr><td>R2</td><td>ABR</td><td>1 and 0</td><td>2.2.2.2</td></tr>
  <tr><td>R3</td><td>ABR</td><td>0 and 2</td><td>3.3.3.3</td></tr>
  <tr><td>R4</td><td>internal, branch</td><td>2</td><td>4.4.4.4</td></tr>
</table></div>

<h2>Step 1: R1 with four networks in area 1</h2>
<p>Loopbacks simulate four LANs, 172.16.0.0/24 to 172.16.3.0/24. By default OSPF advertises a loopback as a /32 host route, so we set the network type to point-to-point to advertise the real /24.</p>
[[term title="R1 - area 1"]]
R1(config)# router ospf 1
R1(config-router)# router-id 1.1.1.1
R1(config-router)# exit
R1(config)# interface loopback 0
R1(config-if)# ip address 172.16.0.1 255.255.255.0
R1(config-if)# ip ospf network point-to-point
R1(config-if)# ip ospf 1 area 1
R1(config-if)# interface loopback 1
R1(config-if)# ip address 172.16.1.1 255.255.255.0
R1(config-if)# ip ospf network point-to-point
R1(config-if)# ip ospf 1 area 1
R1(config-if)# interface g0/0
R1(config-if)# ip address 10.0.12.1 255.255.255.252
R1(config-if)# ip ospf 1 area 1
[[/term]]
<p>Repeat for loopback 2 (172.16.2.1/24) and loopback 3 (172.16.3.1/24).</p>

<h2>Step 2: R2, the ABR with a summary</h2>
<p><code>area 1 range</code> makes R2 advertise one /22 into area 0 instead of four /24 routes. If one of the /24 networks flaps, the rest of the company never notices.</p>
[[term title="R2 - ABR and summary"]]
R2(config)# router ospf 1
R2(config-router)# router-id 2.2.2.2
R2(config-router)# network 10.0.12.0 0.0.0.3 area 1
R2(config-router)# network 10.0.23.0 0.0.0.3 area 0
R2(config-router)# area 1 range 172.16.0.0 255.255.252.0
R2(config-router)# end
[[/term]]

<h2>Step 3: R3 and R4, a totally stubby area</h2>
<p>A branch with one exit does not need the full company routing table. <code>area 2 stub</code> must be set on every router in the area. Adding <code>no-summary</code> on the ABR also blocks inter-area routes and replaces them with one default route.</p>
[[term title="R3 - ABR for area 2"]]
R3(config)# router ospf 1
R3(config-router)# router-id 3.3.3.3
R3(config-router)# network 10.0.23.0 0.0.0.3 area 0
R3(config-router)# network 10.0.34.0 0.0.0.3 area 2
R3(config-router)# area 2 stub no-summary
R3(config-router)# end
[[/term]]
[[term title="R4 - branch router"]]
R4(config)# router ospf 1
R4(config-router)# router-id 4.4.4.4
R4(config-router)# network 10.0.34.0 0.0.0.3 area 2
R4(config-router)# network 192.168.4.0 0.0.0.255 area 2
R4(config-router)# passive-interface g0/1
R4(config-router)# area 2 stub
R4(config-router)# end
[[/term]]

<h2>Verify the summary on R3</h2>
[[term title="R3 - inter-area routes"]]
R3# show ip route ospf
      10.0.0.0/8 is variably subnetted, 5 subnets, 2 masks
O IA     10.0.12.0/30 [110/2] via 10.0.23.1, 00:03:12, GigabitEthernet0/0
      172.16.0.0/22 is subnetted, 1 subnets
O IA     172.16.0.0 [110/3] via 10.0.23.1, 00:03:12, GigabitEthernet0/0
O     192.168.4.0/24 [110/2] via 10.0.34.2, 00:01:40, GigabitEthernet0/1
[[/term]]
<p>One <strong>O IA</strong> (inter-area) route for 172.16.0.0/22 replaces four separate routes.</p>

<h2>Verify the stub area on R4</h2>
[[term title="R4 - only a default route"]]
R4# show ip route ospf
Gateway of last resort is 10.0.34.1 to network 0.0.0.0

O*IA  0.0.0.0/0 [110/2] via 10.0.34.1, 00:01:02, GigabitEthernet0/0
R4# show ip ospf | include Area|stub
    Area 2
        It is a stub area
[[/term]]
<p>R4 still reaches every network in the company, but its table holds a single OSPF route. On real branch routers with small memory this matters.</p>

<h2>Things that break multi-area OSPF</h2>
<ul class="checklist">
  <li>The stub flag set on only one side. Hellos carry the flag and the neighbors never come up.</li>
  <li>A summary range that does not cover all the networks, or covers addresses that live elsewhere.</li>
  <li>A non-backbone area not touching area 0. Every area must connect to area 0 (or use a virtual link).</li>
</ul>
HTML,
];
