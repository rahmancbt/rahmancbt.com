<?php
return [
    'title'   => 'CCNA Lab 8: EtherChannel with LACP and Rapid PVST+',
    'cat'     => 'ccna',
    'date'    => '2026-09-22',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-08-etherchannel-and-stp.svg',
    'summary' => 'Bundle two links into one with LACP, choose the spanning-tree root bridge on purpose, and protect access ports with PortFast and BPDU Guard.',
    'body'    => <<<'HTML'
<p class="lead">Redundant links stop a single cable failure from taking down the office, but redundant links also create loops. Spanning Tree blocks the loops and EtherChannel turns parallel links into one logical link so none of the bandwidth is wasted.</p>

<h2>The plan</h2>
<ul>
  <li>DSW1 and DSW2 are distribution switches joined by two links bundled into Port-channel 1 with LACP.</li>
  <li>DSW1 is the root bridge for VLAN 10 and 20, DSW2 is the backup root.</li>
  <li>ASW1 is the access switch with uplinks to both. User ports get PortFast and BPDU Guard.</li>
</ul>

<h2>Step 1: EtherChannel with LACP</h2>
<p>Both ports must have identical settings: speed, duplex, mode and allowed VLANs. <code>mode active</code> means LACP actively negotiates. Configure the same on DSW2.</p>
[[term title="DSW1 - Port-channel 1"]]
DSW1(config)# interface range g0/1 - 2
DSW1(config-if-range)# description Link to DSW2
DSW1(config-if-range)# channel-group 1 mode active
Creating a port-channel interface Port-channel 1
DSW1(config-if-range)# exit
DSW1(config)# interface port-channel 1
DSW1(config-if)# switchport trunk encapsulation dot1q
DSW1(config-if)# switchport mode trunk
DSW1(config-if)# switchport trunk allowed vlan 10,20,99
DSW1(config-if)# exit
[[/term]]

<h2>Step 2: Rapid PVST+ and the root bridge</h2>
<p>Never let the oldest switch in the cupboard become the root by accident. <code>root primary</code> sets a low priority (24576 plus the VLAN number) so DSW1 wins.</p>
[[term title="DSW1 and DSW2 - root bridge"]]
DSW1(config)# spanning-tree mode rapid-pvst
DSW1(config)# spanning-tree vlan 10,20 root primary
DSW2(config)# spanning-tree mode rapid-pvst
DSW2(config)# spanning-tree vlan 10,20 root secondary
[[/term]]

<h2>Step 3: Protect the access ports</h2>
<p>PortFast lets PCs start sending immediately instead of waiting for spanning tree. BPDU Guard shuts the port if someone plugs in a switch, which prevents loops from home routers and cheap desktop switches.</p>
[[term title="ASW1 - PortFast and BPDU Guard"]]
ASW1(config)# spanning-tree mode rapid-pvst
ASW1(config)# interface range fa0/1 - 24
ASW1(config-if-range)# switchport mode access
ASW1(config-if-range)# spanning-tree portfast
%Warning: portfast should only be enabled on ports connected to a single host.
ASW1(config-if-range)# spanning-tree bpduguard enable
ASW1(config-if-range)# exit
ASW1(config)# errdisable recovery cause bpduguard
ASW1(config)# errdisable recovery interval 300
[[/term]]

<h2>Verify</h2>
[[term title="DSW1 - EtherChannel and root"]]
DSW1# show etherchannel summary
Flags:  D - down        P - bundled in port-channel
        S - Layer2      U - in use
Number of channel-groups in use: 1
Number of aggregators:           1

Group  Port-channel  Protocol    Ports
------+-------------+-----------+-----------------------------------------------
1      Po1(SU)         LACP      Gi0/1(P)    Gi0/2(P)
DSW1# show spanning-tree vlan 10
VLAN0010
  Spanning tree enabled protocol rstp
  Root ID    Priority    24586
             Address     0050.0f11.aa01
             This bridge is the root
[[/term]]
<p>On the access switch one uplink forwards and the other is the alternate path, ready to take over in under a second:</p>
[[term title="ASW1 - port roles"]]
ASW1# show spanning-tree vlan 10
Interface           Role Sts Cost      Prio.Nbr Type
------------------- ---- --- --------- -------- --------------------------------
Gi0/1               Root FWD 4         128.25   P2p
Gi0/2               Altn BLK 4         128.26   P2p
Fa0/1               Desg FWD 19        128.1    P2p Edge
[[/term]]

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Mixing modes: <code>active</code> on one side and <code>on</code> on the other never forms a channel.</li>
  <li>Different allowed VLANs or native VLAN on member ports, which suspends them.</li>
  <li>PortFast on an uplink between switches.</li>
</ul>
HTML,
];
