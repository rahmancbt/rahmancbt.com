<?php
return [
    'title'   => 'MikroTik Lab 3: Bandwidth control with Simple Queues and PCQ',
    'cat'     => 'mikrotik',
    'date'    => '2026-10-29',
    'level'   => 'Intermediate',
    'time'    => '35 min lab',
    'image'   => '/images/blog/mikrotik-bandwidth-simple-queue-pcq.svg',
    'summary' => 'Stop one download from slowing the whole office: give a PC a fixed limit with a Simple Queue, and share the rest fairly between everyone with PCQ.',
    'body'    => <<<'HTML'
<p class="lead">"The internet is slow" usually means one person is downloading or streaming and using the whole line. MikroTik queues fix this. A Simple Queue limits one address or network; PCQ automatically divides the bandwidth equally between every active user.</p>

<div class="table-wrap"><table>
  <tr><th>Who</th><th>Address</th><th>Rule</th></tr>
  <tr><td>Internet line</td><td>ether1</td><td>40 Mbps up / 100 Mbps down</td></tr>
  <tr><td>Accounts PC</td><td>192.168.88.50</td><td>Fixed: 5M up / 10M down</td></tr>
  <tr><td>Guest Wi-Fi</td><td>192.168.90.0/24</td><td>Max 10M / 20M, shared fairly</td></tr>
  <tr><td>Staff LAN</td><td>192.168.88.0/24</td><td>Shared fairly</td></tr>
</table></div>

<h2>How Simple Queue limits are written</h2>
<p><code>max-limit=5M/10M</code> means <strong>upload/download</strong> as seen by the target. Queues are checked from top to bottom and the first match wins, so put specific rules (one PC) above general ones (the whole LAN).</p>

<h2>Step 1: A fixed limit for one PC</h2>
[[term title="MikroTik - Simple Queue for one PC"]]
[admin@Office-GW] > /queue simple add name=Accounts-PC target=192.168.88.50/32 max-limit=5M/10M comment="Accounts PC fixed limit"
[[/term]]

<h2>Step 2: PCQ queue types</h2>
<p>PCQ creates a sub-queue for every user on the fly. With <code>pcq-rate=0</code> there is no per-user cap; the available bandwidth is simply divided equally. Classify downloads by destination address and uploads by source address.</p>
[[term title="MikroTik - PCQ types"]]
[admin@Office-GW] > /queue type add name=pcq-download kind=pcq pcq-rate=0 pcq-classifier=dst-address
[admin@Office-GW] > /queue type add name=pcq-upload kind=pcq pcq-rate=0 pcq-classifier=src-address
[[/term]]

<h2>Step 3: Fair sharing for guests and staff</h2>
[[term title="MikroTik - PCQ queues"]]
[admin@Office-GW] > /queue simple add name=Guest-WiFi target=192.168.90.0/24 max-limit=10M/20M queue=pcq-upload/pcq-download comment="Guests: capped and fair"
[admin@Office-GW] > /queue simple add name=Staff-LAN target=192.168.88.0/24 max-limit=40M/100M queue=pcq-upload/pcq-download comment="Staff: fair share of the line"
[[/term]]
<p>Now if three staff are online, each gets about 33 Mbps download. If one leaves, the other two get 50 Mbps each, automatically.</p>

<h2>Verify</h2>
[[term title="MikroTik - queue status"]]
[admin@Office-GW] > /queue simple print
Flags: X - DISABLED, I - INVALID, D - DYNAMIC
 0    ;;; Accounts PC fixed limit
      name="Accounts-PC" target=192.168.88.50/32 parent=none
      queue=default-small/default-small max-limit=5M/10M
 1    ;;; Guests: capped and fair
      name="Guest-WiFi" target=192.168.90.0/24 parent=none
      queue=pcq-upload/pcq-download max-limit=10M/20M
 2    ;;; Staff: fair share of the line
      name="Staff-LAN" target=192.168.88.0/24 parent=none
      queue=pcq-upload/pcq-download max-limit=40M/100M
[admin@Office-GW] > /queue simple print stats where name=Accounts-PC
 0 name="Accounts-PC" rate=1.2Mbps/9.8Mbps total-rate=0bps packet-rate=210/870
[[/term]]

<h2>Find who is using the bandwidth</h2>
<p>Torch shows live traffic per address. Run it on the LAN bridge when someone complains:</p>
[[term title="MikroTik - Torch"]]
[admin@Office-GW] > /tool torch interface=bridge-lan src-address=0.0.0.0/0
SRC-ADDRESS        TX        RX         TX-PACKETS  RX-PACKETS
192.168.88.112     1.1Mbps   48.6Mbps   1 905       4 210
192.168.88.50      310kbps   9.7Mbps    401         860
192.168.88.131     52kbps    410kbps    61          88
[[/term]]
<p>192.168.88.112 is using almost half the line. Check the DHCP lease list to see which PC it is.</p>

<div class="tip"><strong>FastTrack note:</strong> the default MikroTik configuration has a FastTrack rule in the firewall. FastTracked connections skip Simple Queues, so your limits seem to do nothing. Disable the FastTrack rule (<code>/ip firewall filter disable [find action=fasttrack-connection]</code>) when you use queues on a busy router.</div>
HTML,
];
