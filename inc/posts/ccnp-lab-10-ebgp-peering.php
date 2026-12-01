<?php
return [
    'title'   => 'CCNP Lab 2: eBGP peering between three autonomous systems',
    'cat'     => 'ccnp',
    'date'    => '2026-09-28',
    'level'   => 'Advanced',
    'time'    => '60 min lab',
    'image'   => '/images/blog/ccnp-lab-10-ebgp-peering.svg',
    'summary' => 'Bring up eBGP sessions, advertise your own networks, read the BGP table and stop your company from accidentally becoming a transit network.',
    'body'    => <<<'HTML'
<p class="lead">BGP is the routing protocol of the internet. Any company with two ISPs or its own public IP block meets it sooner or later. This lab connects three autonomous systems (AS) and teaches the commands you use every time you turn up a new BGP customer or ISP link.</p>

<div class="table-wrap"><table>
  <tr><th>Router</th><th>AS</th><th>Advertises</th><th>Neighbors</th></tr>
  <tr><td>R1 (company)</td><td>65001</td><td>192.168.1.0/24</td><td>10.0.12.2 (AS 65002)</td></tr>
  <tr><td>R2 (ISP)</td><td>65002</td><td>–</td><td>10.0.12.1, 10.0.23.2</td></tr>
  <tr><td>R3 (other company)</td><td>65003</td><td>192.168.3.0/24</td><td>10.0.23.1 (AS 65002)</td></tr>
</table></div>

<h2>Step 1: The company router</h2>
<p>BGP does not discover neighbors automatically; you name each one with its AS number. The <code>network</code> command advertises a prefix only if that exact prefix is already in the routing table.</p>
[[term title="R1 - AS 65001"]]
R1(config)# router bgp 65001
R1(config-router)# bgp router-id 1.1.1.1
R1(config-router)# bgp log-neighbor-changes
R1(config-router)# neighbor 10.0.12.2 remote-as 65002
R1(config-router)# neighbor 10.0.12.2 description ISP-A
R1(config-router)# network 192.168.1.0 mask 255.255.255.0
R1(config-router)# end
[[/term]]

<h2>Step 2: The ISP and the other company</h2>
[[term title="R2 - AS 65002"]]
R2(config)# router bgp 65002
R2(config-router)# bgp router-id 2.2.2.2
R2(config-router)# neighbor 10.0.12.1 remote-as 65001
R2(config-router)# neighbor 10.0.12.1 description Customer-R1
R2(config-router)# neighbor 10.0.23.2 remote-as 65003
R2(config-router)# neighbor 10.0.23.2 description Customer-R3
R2(config-router)# end
%BGP-5-ADJCHANGE: neighbor 10.0.12.1 Up
%BGP-5-ADJCHANGE: neighbor 10.0.23.2 Up
[[/term]]
[[term title="R3 - AS 65003"]]
R3(config)# router bgp 65003
R3(config-router)# bgp router-id 3.3.3.3
R3(config-router)# neighbor 10.0.23.1 remote-as 65002
R3(config-router)# network 192.168.3.0 mask 255.255.255.0
R3(config-router)# end
[[/term]]

<h2>Verify the sessions</h2>
<p>The last column is the most useful one. A number means the session is up and shows how many prefixes you received. A word such as <em>Idle</em> or <em>Active</em> means the session is down.</p>
[[term title="R1 - BGP summary"]]
R1# show ip bgp summary
BGP router identifier 1.1.1.1, local AS number 65001
BGP table version is 3, main routing table version 3
2 network entries using 496 bytes of memory

Neighbor        V           AS MsgRcvd MsgSent   TblVer  InQ OutQ Up/Down  State/PfxRcd
10.0.12.2       4        65002      12      11        3    0    0 00:05:21        1
[[/term]]

<h2>Read the BGP table</h2>
[[term title="R1 - BGP table"]]
R1# show ip bgp
BGP table version is 3, local router ID is 1.1.1.1
Status codes: s suppressed, d damped, h history, * valid, > best, i - internal
Origin codes: i - IGP, e - EGP, ? - incomplete

     Network          Next Hop            Metric LocPrf Weight Path
 *>   192.168.1.0      0.0.0.0                  0         32768 i
 *>   192.168.3.0      10.0.12.2                              0 65002 65003 i
R1# ping 192.168.3.1 source 192.168.1.1
!!!!!
Success rate is 100 percent (5/5), round-trip min/avg/max = 1/2/4 ms
[[/term]]
<p>The <strong>Path</strong> column lists the AS numbers the route passed through. 192.168.3.0/24 came from AS 65003 via AS 65002. BGP uses this list to prevent loops: a router rejects any route that already contains its own AS number.</p>

<h2>Step 3: Do not become a transit AS</h2>
<p>If a company connects to two ISPs and advertises everything it learns, it can end up carrying traffic between the two ISPs. Always filter outbound so you only advertise your own prefixes:</p>
[[term title="R1 - outbound prefix-list"]]
R1(config)# ip prefix-list OUR-NETS seq 5 permit 192.168.1.0/24
R1(config)# router bgp 65001
R1(config-router)# neighbor 10.0.12.2 prefix-list OUR-NETS out
R1(config-router)# end
R1# clear ip bgp 10.0.12.2 soft out
R1# show ip bgp neighbors 10.0.12.2 advertised-routes
     Network          Next Hop            Metric LocPrf Weight Path
 *>   192.168.1.0      0.0.0.0                  0         32768 i

Total number of prefixes 1
[[/term]]

<h2>Troubleshooting checklist</h2>
<ul class="checklist">
  <li>Can you ping the neighbor address? eBGP runs over TCP 179 and needs basic connectivity first.</li>
  <li>Is the remote AS number correct on both sides?</li>
  <li>Is the prefix you want to advertise in the routing table with exactly the same mask?</li>
</ul>
HTML,
];
