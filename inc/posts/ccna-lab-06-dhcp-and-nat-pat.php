<?php
return [
    'title'   => 'CCNA Lab 6: DHCP server and NAT/PAT on a Cisco router',
    'cat'     => 'ccna',
    'date'    => '2026-09-16',
    'level'   => 'Intermediate',
    'time'    => '40 min lab',
    'image'   => '/images/blog/ccna-lab-06-dhcp-and-nat-pat.svg',
    'summary' => 'Hand out IP addresses automatically, share one public IP with the whole office using PAT, and publish an internal web server with a port forward.',
    'body'    => <<<'HTML'
<p class="lead">Almost every small office router does three jobs: it gives PCs their IP settings (DHCP), it lets the whole office share one public IP (PAT, also called NAT overload) and it forwards a port to an internal server. Here is the complete setup on a Cisco router.</p>

<div class="table-wrap"><table>
  <tr><th>Item</th><th>Value</th></tr>
  <tr><td>LAN (inside) G0/0</td><td>192.168.10.1/24</td></tr>
  <tr><td>WAN (outside) G0/1</td><td>203.0.113.2/30, ISP gateway 203.0.113.1</td></tr>
  <tr><td>Reserved for servers and printers</td><td>192.168.10.1 – 192.168.10.20</td></tr>
  <tr><td>Web server</td><td>192.168.10.5 (static)</td></tr>
</table></div>

<h2>Step 1: DHCP pool</h2>
<p>Exclude the addresses you assign by hand first, so DHCP never hands them out. Then build the pool with the gateway, DNS servers and lease time.</p>
[[term title="R1 - DHCP server"]]
R1(config)# ip dhcp excluded-address 192.168.10.1 192.168.10.20
R1(config)# ip dhcp pool LAN
R1(dhcp-config)# network 192.168.10.0 255.255.255.0
R1(dhcp-config)# default-router 192.168.10.1
R1(dhcp-config)# dns-server 8.8.8.8 1.1.1.1
R1(dhcp-config)# domain-name office.local
R1(dhcp-config)# lease 7
R1(dhcp-config)# exit
[[/term]]

<h2>Step 2: Mark inside and outside interfaces</h2>
[[term title="R1 - NAT interfaces"]]
R1(config)# interface g0/0
R1(config-if)# ip address 192.168.10.1 255.255.255.0
R1(config-if)# ip nat inside
R1(config-if)# no shutdown
R1(config-if)# interface g0/1
R1(config-if)# ip address 203.0.113.2 255.255.255.252
R1(config-if)# ip nat outside
R1(config-if)# no shutdown
R1(config-if)# exit
R1(config)# ip route 0.0.0.0 0.0.0.0 203.0.113.1
[[/term]]

<h2>Step 3: PAT for the whole LAN</h2>
<p>An access list selects which inside addresses may be translated. The keyword <code>overload</code> lets thousands of sessions share the single outside address by using different port numbers.</p>
[[term title="R1 - PAT (NAT overload)"]]
R1(config)# access-list 1 permit 192.168.10.0 0.0.0.255
R1(config)# ip nat inside source list 1 interface g0/1 overload
[[/term]]

<h2>Step 4: Publish the web server</h2>
<p>A static NAT entry with a port forwards web traffic arriving on the public IP to the internal server.</p>
[[term title="R1 - port forward TCP 80"]]
R1(config)# ip nat inside source static tcp 192.168.10.5 80 interface g0/1 80
R1(config)# end
R1# copy running-config startup-config
[[/term]]

<h2>Verify DHCP</h2>
[[term title="PC1 and R1 - DHCP check"]]
C:\> ipconfig /renew
C:\> ipconfig
   IPv4 Address. . . . . . . . . . . : 192.168.10.21
   Subnet Mask . . . . . . . . . . . : 255.255.255.0
   Default Gateway . . . . . . . . . : 192.168.10.1
R1# show ip dhcp binding
Bindings from all pools not associated with VRF:
IP address      Client-ID/              Lease expiration        Type       State      Interface
                Hardware address/
                User name
192.168.10.21   0100.50b6.1a2b.3c       Dec 08 2026 10:15 AM    Automatic  Active     GigabitEthernet0/0
[[/term]]

<h2>Verify NAT</h2>
[[term title="R1 - NAT translations"]]
R1# show ip nat translations
Pro  Inside global      Inside local       Outside local      Outside global
icmp 203.0.113.2:1      192.168.10.21:1    8.8.8.8:1          8.8.8.8:1
tcp  203.0.113.2:51012  192.168.10.21:51012 142.250.4.100:443 142.250.4.100:443
tcp  203.0.113.2:80     192.168.10.5:80    ---                ---
R1# show ip nat statistics
Total active translations: 3 (1 static, 2 dynamic; 2 extended)
Outside interfaces:
  GigabitEthernet0/1
Inside interfaces:
  GigabitEthernet0/0
[[/term]]

<div class="tip"><strong>How to read it:</strong> "inside local" is the real private address; "inside global" is what the internet sees. Every PC appears as 203.0.113.2 with a different port number.</div>

<h2>Common mistakes</h2>
<ul class="checklist">
  <li>Swapping <code>ip nat inside</code> and <code>ip nat outside</code>.</li>
  <li>An access list that does not match the LAN subnet, so nothing is translated.</li>
  <li>No default route to the ISP.</li>
  <li>Excluding addresses after clients have already received them. Exclude first.</li>
</ul>
HTML,
];
