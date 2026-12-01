<?php
return [
    'title'   => 'CCNA Lab 2: VLANs and 802.1Q trunks between two switches',
    'cat'     => 'ccna',
    'date'    => '2026-09-04',
    'level'   => 'Beginner',
    'time'    => '35 min lab',
    'image'   => '/images/blog/ccna-lab-02-vlans-and-trunks.svg',
    'summary' => 'Split one office network into Sales and Accounts VLANs, carry both across a trunk link and check that each department only sees its own traffic.',
    'body'    => <<<'HTML'
<p class="lead">VLANs let one physical switch behave like several separate switches. In a real office you put each department in its own VLAN, so a broadcast storm or a virus in Sales does not reach Accounts. A trunk link then carries every VLAN between switches.</p>

<div class="table-wrap"><table>
  <tr><th>VLAN</th><th>Name</th><th>Subnet</th><th>SW1 port</th><th>SW2 port</th></tr>
  <tr><td>10</td><td>SALES</td><td>192.168.10.0/24</td><td>Fa0/1 (PC1)</td><td>Fa0/1 (PC3)</td></tr>
  <tr><td>20</td><td>ACCOUNTS</td><td>192.168.20.0/24</td><td>Fa0/2 (PC2)</td><td>Fa0/2 (PC4)</td></tr>
  <tr><td>99</td><td>NATIVE</td><td>–</td><td colspan="2">native VLAN on the trunk Gi0/1</td></tr>
</table></div>

<h2>Step 1: Create the VLANs</h2>
<p>Create the same VLANs on both switches. VLAN 99 is used as the native VLAN, so untagged traffic never lands in VLAN 1.</p>
[[term title="SW1 - create VLANs"]]
SW1# configure terminal
SW1(config)# vlan 10
SW1(config-vlan)# name SALES
SW1(config-vlan)# vlan 20
SW1(config-vlan)# name ACCOUNTS
SW1(config-vlan)# vlan 99
SW1(config-vlan)# name NATIVE
SW1(config-vlan)# exit
[[/term]]

<h2>Step 2: Put PC ports into their VLANs</h2>
<p>Access ports belong to exactly one VLAN. Setting the mode to access also stops the port from forming a trunk on its own.</p>
[[term title="SW1 - access ports"]]
SW1(config)# interface fa0/1
SW1(config-if)# description PC1 Sales
SW1(config-if)# switchport mode access
SW1(config-if)# switchport access vlan 10
SW1(config-if)# interface fa0/2
SW1(config-if)# description PC2 Accounts
SW1(config-if)# switchport mode access
SW1(config-if)# switchport access vlan 20
SW1(config-if)# exit
[[/term]]

<h2>Step 3: Build the trunk</h2>
<p>On a Catalyst 2960 the trunk is always 802.1Q. On a 3560 or 3650 you must first type <code>switchport trunk encapsulation dot1q</code>, otherwise the switch refuses <code>switchport mode trunk</code>.</p>
[[term title="SW1 - 802.1Q trunk"]]
SW1(config)# interface g0/1
SW1(config-if)# description Trunk to SW2
SW1(config-if)# switchport mode trunk
SW1(config-if)# switchport trunk native vlan 99
SW1(config-if)# switchport trunk allowed vlan 10,20,99
SW1(config-if)# switchport nonegotiate
SW1(config-if)# end
SW1# write memory
[[/term]]
<p>Repeat steps 1 to 3 on SW2 with the same VLAN numbers. The native VLAN must match on both ends, or the switches log a native VLAN mismatch and traffic leaks between VLANs.</p>

<h2>Verify</h2>
[[term title="SW1 - show vlan and trunk"]]
SW1# show vlan brief
VLAN Name                             Status    Ports
---- -------------------------------- --------- -------------------------------
1    default                          active    Fa0/3, Fa0/4, Fa0/5, Fa0/6
10   SALES                            active    Fa0/1
20   ACCOUNTS                         active    Fa0/2
99   NATIVE                           active
SW1# show interfaces trunk
Port        Mode             Encapsulation  Status        Native vlan
Gi0/1       on               802.1q         trunking      99

Port        Vlans allowed on trunk
Gi0/1       10,20,99

Port        Vlans allowed and active in management domain
Gi0/1       10,20,99
[[/term]]
<p>Now test from the PCs. PC1 (VLAN 10) can reach PC3 (VLAN 10) on the other switch, but not PC2 in VLAN 20, because there is no router between the VLANs yet.</p>
[[term title="PC1 - ping test"]]
C:\> ping 192.168.10.12
Reply from 192.168.10.12: bytes=32 time<1ms TTL=128
Reply from 192.168.10.12: bytes=32 time<1ms TTL=128
C:\> ping 192.168.20.11
Request timed out.
Request timed out.
[[/term]]

<div class="tip"><strong>Next step:</strong> the VLANs are isolated, which is what we want. In Lab 3 we add a router so Sales and Accounts can talk in a controlled way.</div>

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Creating the VLAN on one switch only. A trunk only carries VLANs that exist on both sides.</li>
  <li>A port left in VLAN 1. Check <code>show vlan brief</code> after every change.</li>
  <li>Different native VLANs on each end of the trunk.</li>
</ul>
HTML,
];
