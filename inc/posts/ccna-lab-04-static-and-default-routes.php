<?php
return [
    'title'   => 'CCNA Lab 4: Static, default and floating static routes',
    'cat'     => 'ccna',
    'date'    => '2026-09-10',
    'level'   => 'Beginner to intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-04-static-and-default-routes.svg',
    'summary' => 'Route between three routers by hand, send internet traffic with a default route, and add a backup path that takes over automatically when the main link fails.',
    'body'    => <<<'HTML'
<p class="lead">Static routes are still everywhere: branch offices, the default route to an ISP, and backup links. In this lab you build a primary path, a default route to the internet and a floating static route that only appears when the primary link goes down.</p>

<div class="table-wrap"><table>
  <tr><th>Link</th><th>Network</th><th>Addresses</th></tr>
  <tr><td>R1 – R2</td><td>10.0.12.0/30</td><td>R1 .1, R2 .2</td></tr>
  <tr><td>R2 – R3</td><td>10.0.23.0/30</td><td>R2 .1, R3 .2</td></tr>
  <tr><td>R1 – R3 (backup)</td><td>10.0.13.0/30</td><td>R1 .1, R3 .2</td></tr>
  <tr><td>LAN A (R1)</td><td>192.168.1.0/24</td><td>R1 .1</td></tr>
  <tr><td>LAN B (R2)</td><td>192.168.2.0/24</td><td>R2 .1</td></tr>
  <tr><td>"Internet" (R3)</td><td>Loopback 0</td><td>8.8.8.8/32</td></tr>
</table></div>

<h2>Step 1: Routes on R1</h2>
<p>R1 needs to reach LAN B and everything else (the internet). The default route <code>0.0.0.0 0.0.0.0</code> catches every destination that has no better match.</p>
[[term title="R1 - static and default routes"]]
R1(config)# ip route 192.168.2.0 255.255.255.0 10.0.12.2
R1(config)# ip route 0.0.0.0 0.0.0.0 10.0.12.2
[[/term]]

<h2>Step 2: Routes on R2 and R3</h2>
<p>Every router needs a way back. A very common mistake is to add routes in one direction only; the ping then fails because replies have no route home. On R3 one summary route covers both office LANs (192.168.0.0/22 includes 192.168.0.0 to 192.168.3.255).</p>
[[term title="R2 and R3 - return routes"]]
R2(config)# ip route 192.168.1.0 255.255.255.0 10.0.12.1
R2(config)# ip route 0.0.0.0 0.0.0.0 10.0.23.2
R3(config)# interface loopback 0
R3(config-if)# ip address 8.8.8.8 255.255.255.255
R3(config-if)# exit
R3(config)# ip route 192.168.0.0 255.255.252.0 10.0.23.1
R3(config)# ip route 10.0.12.0 255.255.255.252 10.0.23.1
[[/term]]

<h2>Step 3: A floating static route as backup</h2>
<p>A floating static route has a higher administrative distance than the main route for the <strong>same prefix</strong>, so it stays out of the routing table until the main route disappears. Static routes normally have a distance of 1; we give the backup 200.</p>
[[term title="R1 - floating default route"]]
R1(config)# ip route 0.0.0.0 0.0.0.0 10.0.13.2 200
[[/term]]
<p>The prefix must match exactly. A backup route for 0.0.0.0/0 only competes with the other 0.0.0.0/0 route. If you added, for example, a backup 192.168.1.0/24 on R3 while the main route is the 192.168.0.0/22 summary, the /24 would win immediately because the router always prefers the longest match, whatever the distance.</p>

<h2>Verify the primary path</h2>
[[term title="R1 - routing table"]]
R1# show ip route static
Gateway of last resort is 10.0.12.2 to network 0.0.0.0

S*    0.0.0.0/0 [1/0] via 10.0.12.2
S     192.168.2.0/24 [1/0] via 10.0.12.2
R1# traceroute 8.8.8.8 source g0/0
Type escape sequence to abort.
Tracing the route to 8.8.8.8
  1 10.0.12.2 1 msec 0 msec 1 msec
  2 10.0.23.2 1 msec 1 msec 0 msec
[[/term]]

<h2>Test the failover</h2>
<p>Shut down the R1 to R2 link and look again. The route with distance 1 is gone, so the backup with distance 200 is installed. Test with a plain ping from R1: it uses the 10.0.13.1 address of the backup link, which R3 can answer directly.</p>
[[term title="R1 - failover test"]]
R1(config)# interface g0/1
R1(config-if)# shutdown
R1(config-if)# end
R1# show ip route static
Gateway of last resort is 10.0.13.2 to network 0.0.0.0

S*    0.0.0.0/0 [200/0] via 10.0.13.2
R1# ping 8.8.8.8
Type escape sequence to abort.
Sending 5, 100-byte ICMP Echos to 8.8.8.8, timeout is 2 seconds:
!!!!!
Success rate is 100 percent (5/5), round-trip min/avg/max = 1/1/2 ms
[[/term]]

<div class="warn"><strong>Real-world note:</strong> static failover has two limits. First, the floating route only takes over when the interface goes down; if the failure is further away while your link stays up, nothing changes. Second, the return path: R3 still sends replies for LAN A towards R2, which can no longer reach R1. That is why production networks pair static routes with IP SLA and <code>track</code> on both sides, or simply run a routing protocol such as OSPF, which handles both directions automatically (see Lab 5).</div>

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>No return route on the far router.</li>
  <li>Using the wrong next-hop address. It must be on a directly connected subnet.</li>
  <li>Giving the backup route the same distance as the main one, which makes the router share traffic across both links.</li>
</ul>
HTML,
];
