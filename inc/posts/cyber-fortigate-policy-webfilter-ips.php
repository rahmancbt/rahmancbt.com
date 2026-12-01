<?php
return [
    'title'   => 'Cyber Security Lab 4: FortiGate firewall policy, web filter and IPS',
    'cat'     => 'security',
    'date'    => '2026-10-20',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/cyber-fortigate-policy-webfilter-ips.svg',
    'summary' => 'Build a staff internet policy on a FortiGate from the CLI: interfaces, address objects, NAT, and the security profiles that block malware sites and known attacks.',
    'body'    => <<<'HTML'
<p class="lead">A firewall policy that only says "allow LAN to internet" stops very little. FortiGate's security profiles add web filtering, intrusion prevention and antivirus to that same policy. This is the configuration I build first on every new FortiGate, and it matches what the FortiGate Administrator (NSE 4) exam expects you to know.</p>

<div class="table-wrap"><table>
  <tr><th>Port</th><th>Role</th><th>Address</th></tr>
  <tr><td>port1</td><td>WAN</td><td>203.0.113.2/30, gateway 203.0.113.1</td></tr>
  <tr><td>port2</td><td>LAN</td><td>192.168.10.1/24</td></tr>
</table></div>

<h2>Step 1: Interfaces</h2>
<p>Allow management (HTTPS, SSH, ping) only on the LAN side. Never allow HTTPS or SSH management on the WAN port unless you restrict it to trusted IPs.</p>
[[term title="FortiGate - interfaces"]]
FGT # config system interface
FGT (interface) # edit port1
FGT (port1) # set alias WAN
FGT (port1) # set mode static
FGT (port1) # set ip 203.0.113.2 255.255.255.252
FGT (port1) # set allowaccess ping
FGT (port1) # set role wan
FGT (port1) # next
FGT (interface) # edit port2
FGT (port2) # set alias LAN
FGT (port2) # set ip 192.168.10.1 255.255.255.0
FGT (port2) # set allowaccess ping https ssh
FGT (port2) # set role lan
FGT (port2) # next
FGT (interface) # end
[[/term]]

<h2>Step 2: Default route</h2>
[[term title="FortiGate - static route"]]
FGT # config router static
FGT (static) # edit 1
new entry '1' added
FGT (1) # set gateway 203.0.113.1
FGT (1) # set device "port1"
FGT (1) # next
FGT (static) # end
[[/term]]

<h2>Step 3: Address object for staff</h2>
[[term title="FortiGate - address object"]]
FGT # config firewall address
FGT (address) # edit "LAN-Staff"
new entry 'LAN-Staff' added
FGT (LAN-Staff) # set subnet 192.168.10.0 255.255.255.0
FGT (LAN-Staff) # next
FGT (address) # end
[[/term]]

<h2>Step 4: The policy with security profiles</h2>
<p>Allow only the services staff need, translate to the WAN address with NAT, and attach the security profiles. <code>certificate-inspection</code> lets the web filter see which HTTPS site is visited without decrypting the traffic.</p>
[[term title="FortiGate - staff internet policy"]]
FGT # config firewall policy
FGT (policy) # edit 1
new entry '1' added
FGT (1) # set name "Staff-to-Internet"
FGT (1) # set srcintf "port2"
FGT (1) # set dstintf "port1"
FGT (1) # set srcaddr "LAN-Staff"
FGT (1) # set dstaddr "all"
FGT (1) # set action accept
FGT (1) # set schedule "always"
FGT (1) # set service "DNS" "HTTP" "HTTPS"
FGT (1) # set nat enable
FGT (1) # set ssl-ssh-profile "certificate-inspection"
FGT (1) # set av-profile "default"
FGT (1) # set webfilter-profile "default"
FGT (1) # set ips-sensor "default"
FGT (1) # set application-list "default"
FGT (1) # set logtraffic all
FGT (1) # next
FGT (policy) # end
[[/term]]
<p>The default web filter profile already blocks categories such as malicious websites, phishing and spam URLs. Edit it in the GUI under <em>Security Profiles → Web Filter</em> to add company rules, for example blocking gambling or adult content.</p>

<h2>Verify</h2>
[[term title="FortiGate - checks"]]
FGT # execute ping 8.8.8.8
PING 8.8.8.8 (8.8.8.8): 56 data bytes
64 bytes from 8.8.8.8: icmp_seq=0 ttl=117 time=4.1 ms
64 bytes from 8.8.8.8: icmp_seq=1 ttl=117 time=3.9 ms
FGT # show firewall policy 1
config firewall policy
    edit 1
        set name "Staff-to-Internet"
        set srcintf "port2"
        set dstintf "port1"
        set action accept
        set nat enable
    next
end
FGT # diagnose sniffer packet port1 'host 8.8.8.8 and icmp' 4 4
interfaces=[port1]
filters=[host 8.8.8.8 and icmp]
2.105 port1 out 203.0.113.2 -> 8.8.8.8: icmp: echo request
2.109 port1 in 8.8.8.8 -> 203.0.113.2: icmp: echo reply
[[/term]]
<p>The sniffer shows the staff PC traffic leaving as 203.0.113.2, which proves NAT works. Blocked websites appear in <em>Log &amp; Report → Security Events → Web Filter</em>.</p>

<h2>Good habits</h2>
<ul class="checklist">
  <li>Give every policy a clear name and turn on logging.</li>
  <li>Allow specific services instead of <code>ALL</code>.</li>
  <li>Keep FortiGuard subscriptions and firmware up to date; the profiles are only as good as their signatures.</li>
  <li>Back up the configuration before every change: <code>execute backup config tftp</code> or from the GUI.</li>
</ul>
HTML,
];
