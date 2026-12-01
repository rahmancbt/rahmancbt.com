<?php
return [
    'title'   => 'MikroTik Lab 2: PPPoE server for a local ISP',
    'cat'     => 'mikrotik',
    'date'    => '2026-10-26',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/mikrotik-pppoe-server-isp.svg',
    'summary' => 'Run a PPPoE server like a local ISP: speed profiles, one account per customer, NAT, and the daily jobs of disconnecting unpaid users and checking who is online.',
    'body'    => <<<'HTML'
<p class="lead">Most local ISPs and building internet providers in Bangladesh use MikroTik PPPoE servers. Each customer's router logs in with a username and password, gets a speed package and appears in an online list. This lab builds that setup from scratch.</p>

<div class="table-wrap"><table>
  <tr><th>Item</th><th>Value</th></tr>
  <tr><td>Upstream (internet)</td><td>ether1</td></tr>
  <tr><td>Customer side</td><td>ether3, to the access switch or OLT</td></tr>
  <tr><td>Server address</td><td>10.10.0.1</td></tr>
  <tr><td>Customer pool</td><td>10.10.0.2 – 10.10.3.254 (about 1,000 customers)</td></tr>
  <tr><td>Packages</td><td>5M and 10M</td></tr>
</table></div>

<h2>Step 1: Address pool</h2>
[[term title="MikroTik - pool"]]
[admin@ISP-PPPoE] > /ip pool add name=pppoe-pool ranges=10.10.0.2-10.10.3.254
[[/term]]

<h2>Step 2: One profile per package</h2>
<p>The profile holds everything that is the same for a package: the server address, the pool, DNS and the speed limit. <code>rate-limit=5M/5M</code> is upload/download from the customer's point of view. <code>only-one=yes</code> stops a customer sharing their login with a neighbour.</p>
[[term title="MikroTik - PPP profiles"]]
[admin@ISP-PPPoE] > /ppp profile add name=5M local-address=10.10.0.1 remote-address=pppoe-pool dns-server=8.8.8.8,1.1.1.1 rate-limit=5M/5M only-one=yes
[admin@ISP-PPPoE] > /ppp profile add name=10M local-address=10.10.0.1 remote-address=pppoe-pool dns-server=8.8.8.8,1.1.1.1 rate-limit=10M/10M only-one=yes
[admin@ISP-PPPoE] > /ppp profile add name=expired local-address=10.10.0.1 remote-address=pppoe-pool rate-limit=64k/64k only-one=yes
[[/term]]

<h2>Step 3: Start the PPPoE server</h2>
<p>An MTU of 1480 avoids the common problem where some websites open and others hang.</p>
[[term title="MikroTik - PPPoE server"]]
[admin@ISP-PPPoE] > /interface pppoe-server server add service-name=ISP interface=ether3 default-profile=5M authentication=pap,chap,mschap2 one-session-per-host=yes max-mtu=1480 max-mru=1480 disabled=no
[[/term]]

<h2>Step 4: Customer accounts</h2>
[[term title="MikroTik - PPP secrets"]]
[admin@ISP-PPPoE] > /ppp secret add name=client001 password=Kx7!pq21 service=pppoe profile=5M comment="Rahim, House 12, Flat 3B, 01700000001"
[admin@ISP-PPPoE] > /ppp secret add name=client002 password=Mz4@tt98 service=pppoe profile=10M comment="Office, Road 5, 01800000002"
[admin@ISP-PPPoE] > /ppp secret add name=client003 password=Qa9#lp33 service=pppoe profile=5M comment="Karim, House 7, 01900000003"
[[/term]]
<p>Use the comment field for the customer's name, address and phone number. When someone calls about a problem, you find them in seconds.</p>

<h2>Step 5: NAT to the internet</h2>
[[term title="MikroTik - NAT for customers"]]
[admin@ISP-PPPoE] > /ip firewall nat add chain=srcnat src-address=10.10.0.0/22 out-interface=ether1 action=masquerade comment="PPPoE customers"
[[/term]]

<h2>Daily work: who is online</h2>
[[term title="MikroTik - active sessions"]]
[admin@ISP-PPPoE] > /ppp active print
Columns: NAME, SERVICE, CALLER-ID, ADDRESS, UPTIME
# NAME       SERVICE  CALLER-ID          ADDRESS     UPTIME
0 client001  pppoe    E4:C3:2A:11:5B:01  10.10.0.2   2d4h12m
1 client002  pppoe    50:D4:F7:9C:02:7E  10.10.0.3   18h3m5s
[admin@ISP-PPPoE] > /interface pppoe-server print
Columns: NAME, USER, MTU, CLIENT-ADDRESS, UPTIME
# NAME                USER       MTU   CLIENT-ADDRESS     UPTIME
0 <pppoe-client001>   client001  1480  E4:C3:2A:11:5B:01  2d4h12m
1 <pppoe-client002>   client002  1480  50:D4:F7:9C:02:7E  18h3m5s
[[/term]]

<h2>Daily work: unpaid bills and upgrades</h2>
<p>Move an unpaid customer to the slow "expired" profile (they can still reach your payment page) and kick the current session so the change takes effect. When they pay, move them back.</p>
[[term title="MikroTik - change a customer's package"]]
[admin@ISP-PPPoE] > /ppp secret set client003 profile=expired
[admin@ISP-PPPoE] > /ppp active remove [find name=client003]
[admin@ISP-PPPoE] > /ppp secret set client003 profile=10M
[admin@ISP-PPPoE] > /ppp active remove [find name=client003]
[[/term]]

<h2>Checklist for a real ISP</h2>
<ul class="checklist">
  <li>Back up every night: <code>/system backup save name=pppoe-daily</code> with a scheduler.</li>
  <li>With hundreds of customers, use RADIUS (for example with a billing system) instead of local secrets.</li>
  <li>Watch CPU with <code>/system resource print</code>; plan a bigger router before it reaches 70 percent at peak time.</li>
</ul>
HTML,
];
