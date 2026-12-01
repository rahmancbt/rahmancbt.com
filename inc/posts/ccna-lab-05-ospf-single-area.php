<?php
return [
    'title'   => 'CCNA Lab 5: OSPFv2 in a single area',
    'cat'     => 'ccna',
    'date'    => '2026-09-13',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-05-ospf-single-area.svg',
    'summary' => 'Configure OSPF on three routers so every network is learned automatically, set router IDs, protect LAN ports with passive interfaces and read the neighbor table.',
    'body'    => <<<'HTML'
<p class="lead">With three routers you can still manage static routes. With thirty you cannot. OSPF lets routers tell each other about their networks and recalculate paths in seconds when a link fails. This is the single-area OSPF configuration tested in the CCNA exam and used in many company networks.</p>

<div class="table-wrap"><table>
  <tr><th>Router</th><th>Router ID</th><th>LAN</th><th>Links</th></tr>
  <tr><td>R1</td><td>1.1.1.1</td><td>192.168.1.0/24</td><td>10.0.12.0/30, 10.0.13.0/30</td></tr>
  <tr><td>R2</td><td>2.2.2.2</td><td>192.168.2.0/24</td><td>10.0.12.0/30, 10.0.23.0/30</td></tr>
  <tr><td>R3</td><td>3.3.3.3</td><td>192.168.3.0/24</td><td>10.0.13.0/30, 10.0.23.0/30</td></tr>
</table></div>

<h2>Step 1: Start OSPF and set the router ID</h2>
<p>Always set the router ID by hand. If you do not, OSPF picks the highest IP address, and the ID can change when interfaces change, which makes troubleshooting confusing.</p>
[[term title="R1 - OSPF process 1"]]
R1(config)# router ospf 1
R1(config-router)# router-id 1.1.1.1
R1(config-router)# network 192.168.1.0 0.0.0.255 area 0
R1(config-router)# network 10.0.12.0 0.0.0.3 area 0
R1(config-router)# network 10.0.13.0 0.0.0.3 area 0
R1(config-router)# passive-interface g0/0
R1(config-router)# end
[[/term]]
<p>The <code>network</code> command uses a wildcard mask (the opposite of a subnet mask). <code>0.0.0.3</code> matches a /30, <code>0.0.0.255</code> matches a /24. The <code>passive-interface</code> line still advertises the LAN but stops sending OSPF hello packets to the PCs, which is both cleaner and safer.</p>

<h2>Step 2: R2 and R3, using the interface method</h2>
<p>You can also enable OSPF directly on each interface. Many engineers prefer this because it is obvious which interfaces run OSPF.</p>
[[term title="R2 - OSPF on interfaces"]]
R2(config)# router ospf 1
R2(config-router)# router-id 2.2.2.2
R2(config-router)# passive-interface g0/0
R2(config-router)# exit
R2(config)# interface g0/0
R2(config-if)# ip ospf 1 area 0
R2(config-if)# interface g0/1
R2(config-if)# ip ospf 1 area 0
R2(config-if)# interface g0/2
R2(config-if)# ip ospf 1 area 0
R2(config-if)# end
[[/term]]
[[term title="R3 - OSPF"]]
R3(config)# router ospf 1
R3(config-router)# router-id 3.3.3.3
R3(config-router)# network 192.168.3.0 0.0.0.255 area 0
R3(config-router)# network 10.0.13.0 0.0.0.3 area 0
R3(config-router)# network 10.0.23.0 0.0.0.3 area 0
R3(config-router)# passive-interface g0/0
R3(config-router)# end
%OSPF-5-ADJCHG: Process 1, Nbr 1.1.1.1 on GigabitEthernet0/1 from LOADING to FULL, Loading Done
%OSPF-5-ADJCHG: Process 1, Nbr 2.2.2.2 on GigabitEthernet0/2 from LOADING to FULL, Loading Done
[[/term]]

<h2>Verify neighbors and routes</h2>
[[term title="R1 - neighbors and OSPF routes"]]
R1# show ip ospf neighbor
Neighbor ID     Pri   State           Dead Time   Address         Interface
2.2.2.2           1   FULL/DR         00:00:35    10.0.12.2       GigabitEthernet0/1
3.3.3.3           1   FULL/DR         00:00:33    10.0.13.2       GigabitEthernet0/2
R1# show ip route ospf
      10.0.0.0/8 is variably subnetted, 5 subnets, 2 masks
O        10.0.23.0/30 [110/2] via 10.0.13.2, 00:02:41, GigabitEthernet0/2
                      [110/2] via 10.0.12.2, 00:02:41, GigabitEthernet0/1
O     192.168.2.0/24 [110/2] via 10.0.12.2, 00:02:41, GigabitEthernet0/1
O     192.168.3.0/24 [110/2] via 10.0.13.2, 00:02:41, GigabitEthernet0/2
[[/term]]
<p>Read the numbers in brackets as <strong>[administrative distance / cost]</strong>. OSPF has a distance of 110. The 10.0.23.0/30 network has two equal-cost paths, so R1 load-balances across both.</p>

<h2>Make the costs realistic</h2>
<p>By default OSPF treats every interface of 100 Mbps or faster as cost 1, so a 1 Gbps link and a 10 Gbps link look the same. Raise the reference bandwidth on every router so faster links win:</p>
[[term title="All routers - reference bandwidth"]]
R1(config)# router ospf 1
R1(config-router)# auto-cost reference-bandwidth 10000
% OSPF: Reference bandwidth is changed.
        Please ensure reference bandwidth is consistent across all routers.
[[/term]]

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Mismatched hello or dead timers, area numbers or subnet masks. Neighbors stay stuck and never reach FULL.</li>
  <li>Two routers with the same router ID.</li>
  <li>Making the WAN interface passive by accident, which stops the neighborship.</li>
</ul>
HTML,
];
