<?php
return [
    'title'   => 'Cyber Security Lab 3: Stop LAN attacks on Cisco switches',
    'cat'     => 'security',
    'date'    => '2026-10-17',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/cyber-switch-port-security.svg',
    'summary' => 'Block rogue DHCP servers, ARP spoofing and unknown devices with port security, DHCP snooping and Dynamic ARP Inspection, the switch features attackers hope you never turn on.',
    'body'    => <<<'HTML'
<p class="lead">Most attacks on an office network start with someone plugging something in: a laptop running a fake DHCP server, a tool that poisons ARP tables, or a home router brought from home. Cisco switches can stop all three. These settings are part of every CCNA security topic and every audit checklist.</p>

<h2>The attacks</h2>
<div class="table-wrap"><table>
  <tr><th>Attack</th><th>What happens</th><th>Protection</th></tr>
  <tr><td>Rogue DHCP</td><td>Victims get the attacker as their gateway</td><td>DHCP snooping</td></tr>
  <tr><td>ARP spoofing</td><td>Attacker reads traffic between PC and gateway</td><td>Dynamic ARP Inspection</td></tr>
  <tr><td>MAC flooding / unknown device</td><td>Switch floods traffic, or a stranger joins</td><td>Port security</td></tr>
</table></div>

<h2>Step 1: Port security on user ports</h2>
<p>Allow two MAC addresses per port (a PC and an IP phone), learn them automatically with <code>sticky</code> and drop anything else. <code>restrict</code> drops and logs; <code>shutdown</code> disables the port completely.</p>
[[term title="SW1 - port security"]]
SW1(config)# interface range fa0/1 - 20
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 10
SW1(config-if-range)# switchport port-security
SW1(config-if-range)# switchport port-security maximum 2
SW1(config-if-range)# switchport port-security mac-address sticky
SW1(config-if-range)# switchport port-security violation restrict
SW1(config-if-range)# exit
[[/term]]

<h2>Step 2: DHCP snooping</h2>
<p>Only the uplink towards the real DHCP server is trusted. DHCP offers arriving on any other port are dropped, so a rogue DHCP server cannot answer clients. Snooping also builds a table of which IP belongs to which MAC on which port.</p>
[[term title="SW1 - DHCP snooping"]]
SW1(config)# ip dhcp snooping
SW1(config)# ip dhcp snooping vlan 10,20
SW1(config)# no ip dhcp snooping information option
SW1(config)# interface g0/1
SW1(config-if)# description Uplink to R1 - trusted
SW1(config-if)# ip dhcp snooping trust
SW1(config-if)# exit
SW1(config)# interface range fa0/1 - 20
SW1(config-if-range)# ip dhcp snooping limit rate 15
SW1(config-if-range)# exit
[[/term]]
<p><code>no ip dhcp snooping information option</code> stops the switch adding option 82, which many routers and Windows DHCP servers reject when there is no relay agent.</p>

<h2>Step 3: Dynamic ARP Inspection</h2>
<p>DAI checks every ARP reply against the DHCP snooping table. A device that claims to be the gateway's IP address with the wrong MAC is blocked.</p>
[[term title="SW1 - DAI"]]
SW1(config)# ip arp inspection vlan 10,20
SW1(config)# interface g0/1
SW1(config-if)# ip arp inspection trust
SW1(config-if)# exit
[[/term]]
<div class="warn"><strong>Static IP devices:</strong> printers or servers with static addresses are not in the snooping table, so DAI drops their ARP. Give them DHCP reservations, or add an ARP ACL for them.</div>

<h2>Step 4: Close the doors you do not use</h2>
[[term title="SW1 - unused ports"]]
SW1(config)# vlan 999
SW1(config-vlan)# name UNUSED
SW1(config-vlan)# exit
SW1(config)# interface range fa0/21 - 24
SW1(config-if-range)# switchport mode access
SW1(config-if-range)# switchport access vlan 999
SW1(config-if-range)# shutdown
SW1(config-if-range)# end
SW1# write memory
[[/term]]

<h2>Verify</h2>
[[term title="SW1 - verification"]]
SW1# show port-security
Secure Port  MaxSecureAddr  CurrentAddr  SecurityViolation  Security Action
                (Count)       (Count)          (Count)
---------------------------------------------------------------------------
      Fa0/1              2            1                  0         Restrict
      Fa0/2              2            2                  0         Restrict
      Fa0/3              2            1                 14         Restrict
SW1# show ip dhcp snooping binding
MacAddress          IpAddress        Lease(sec)  Type           VLAN  Interface
------------------  ---------------  ----------  -------------  ----  --------------------
00:50:56:A1:12:01   192.168.10.101   86211       dhcp-snooping   10    FastEthernet0/1
00:50:56:A1:12:02   192.168.10.102   86180       dhcp-snooping   10    FastEthernet0/2
SW1# show ip arp inspection statistics vlan 10
 Vlan      Forwarded        Dropped     DHCP Drops      ACL Drops
 ----      ---------        -------     ----------      ---------
   10           1532             23             23              0
[[/term]]
<p>Port Fa0/3 shows 14 violations and DAI dropped 23 ARP packets: something on that port is misbehaving. That is the port to visit first.</p>
HTML,
];
