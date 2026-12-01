<?php
return [
    'title'   => 'CCNA Lab 7: Standard and extended access control lists',
    'cat'     => 'ccna',
    'date'    => '2026-09-19',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/ccna-lab-07-access-control-lists.svg',
    'summary' => 'Keep guest Wi-Fi away from staff and servers with an extended ACL, and allow SSH to the router only from the admin PC with a standard ACL.',
    'body'    => <<<'HTML'
<p class="lead">Access control lists are the router's built-in firewall rules. In this lab we solve two everyday office requests: "guests should only get the internet" and "only the IT admin may log in to the router".</p>

<div class="table-wrap"><table>
  <tr><th>Interface</th><th>Network</th><th>Who</th></tr>
  <tr><td>G0/0</td><td>192.168.10.0/24</td><td>Staff (admin PC 192.168.10.50)</td></tr>
  <tr><td>G0/1</td><td>192.168.20.0/24</td><td>Guest Wi-Fi</td></tr>
  <tr><td>G0/2</td><td>192.168.100.0/24</td><td>Servers</td></tr>
  <tr><td>G0/3</td><td>public</td><td>Internet</td></tr>
</table></div>

<h2>How ACLs are processed</h2>
<ul>
  <li>Rules are checked from top to bottom, and the first match wins.</li>
  <li>Every ACL ends with an invisible <strong>deny any</strong>. If nothing matches, the packet is dropped.</li>
  <li>Place <strong>extended</strong> ACLs close to the source and <strong>standard</strong> ACLs close to the destination.</li>
</ul>

<h2>Step 1: Extended ACL for guests</h2>
<p>Named ACLs are easier to read and edit than numbered ones. The first line lets guests get an address from the router's DHCP server; without it the implicit deny would block DHCP.</p>
[[term title="R1 - GUEST-IN extended ACL"]]
R1(config)# ip access-list extended GUEST-IN
R1(config-ext-nacl)# remark Guests may only browse the internet
R1(config-ext-nacl)# permit udp any any eq bootps
R1(config-ext-nacl)# deny ip 192.168.20.0 0.0.0.255 192.168.10.0 0.0.0.255
R1(config-ext-nacl)# deny ip 192.168.20.0 0.0.0.255 192.168.100.0 0.0.0.255
R1(config-ext-nacl)# permit udp 192.168.20.0 0.0.0.255 any eq domain
R1(config-ext-nacl)# permit tcp 192.168.20.0 0.0.0.255 any eq www
R1(config-ext-nacl)# permit tcp 192.168.20.0 0.0.0.255 any eq 443
R1(config-ext-nacl)# deny ip any any log
R1(config-ext-nacl)# exit
R1(config)# interface g0/1
R1(config-if)# ip access-group GUEST-IN in
R1(config-if)# exit
[[/term]]
<p>The explicit <code>deny ip any any log</code> at the end does the same as the hidden deny, but it also counts and logs what is blocked, which helps when a guest says "something does not work".</p>

<h2>Step 2: Standard ACL for router management</h2>
<p>A standard ACL only checks the source address. Applied to the VTY lines with <code>access-class</code>, it decides who may open an SSH session to the router itself.</p>
[[term title="R1 - ADMIN-ONLY on VTY lines"]]
R1(config)# ip access-list standard ADMIN-ONLY
R1(config-std-nacl)# permit host 192.168.10.50
R1(config-std-nacl)# deny any log
R1(config-std-nacl)# exit
R1(config)# line vty 0 4
R1(config-line)# access-class ADMIN-ONLY in
R1(config-line)# end
[[/term]]

<h2>Verify</h2>
[[term title="R1 - show access-lists"]]
R1# show access-lists
Standard IP access list ADMIN-ONLY
    10 permit 192.168.10.50 (2 matches)
    20 deny   any log (1 match)
Extended IP access list GUEST-IN
    10 permit udp any any eq bootps (6 matches)
    20 deny ip 192.168.20.0 0.0.0.255 192.168.10.0 0.0.0.255 (14 matches)
    30 deny ip 192.168.20.0 0.0.0.255 192.168.100.0 0.0.0.255 (3 matches)
    40 permit udp 192.168.20.0 0.0.0.255 any eq domain (88 matches)
    50 permit tcp 192.168.20.0 0.0.0.255 any eq www (40 matches)
    60 permit tcp 192.168.20.0 0.0.0.255 any eq 443 (512 matches)
    70 deny ip any any log (9 matches)
R1# show ip interface g0/1 | include access list
  Outgoing access list is not set
  Inbound  access list is GUEST-IN
[[/term]]

<h2>Edit an ACL without retyping it</h2>
<p>Named ACLs use sequence numbers, so you can insert a line in the middle. For example, to let guests use the office printer at 192.168.10.30 before the deny rule:</p>
[[term title="R1 - insert a rule"]]
R1(config)# ip access-list extended GUEST-IN
R1(config-ext-nacl)# 15 permit tcp 192.168.20.0 0.0.0.255 host 192.168.10.30 eq 9100
R1(config-ext-nacl)# end
[[/term]]

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Applying the ACL in the wrong direction (<code>out</code> instead of <code>in</code>).</li>
  <li>Forgetting DHCP or DNS, so guests connect but nothing loads.</li>
  <li>Locking yourself out: always test management ACLs from a second session before you save.</li>
</ul>
HTML,
];
