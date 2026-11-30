<?php
// Blog posts, newest first. 'body' is HTML.

$POSTS = [
    'read-a-traceroute' => [
        'title'   => 'How to read a traceroute',
        'date'    => '2026-11-01',
        'image'   => '/images/demo/lab.svg',
        'tag'     => 'Networking',
        'summary' => 'What each line means, what the asterisks mean, and how to spot where a connection slows down.',
        'body'    => <<<'HTML'
<p class="lead">A traceroute shows the path your data takes to reach a destination, one router at a time.</p>

<h2>Run it</h2>
<p>On Windows, open Command Prompt and type <code>tracert rahmancbt.com</code>. On Linux or macOS, type <code>traceroute rahmancbt.com</code>.</p>

<h2>Read each line</h2>
<p>Every line is a hop, which is one router between you and the destination. The first hop is usually your own router. The numbers on the line are how long the reply took, in milliseconds. Most tools send three probes per hop, so you see three times.</p>

<h2>What the asterisks mean</h2>
<p>An asterisk means that probe got no reply in time. That is not always a fault. Many routers and firewalls are set to ignore these probes while still passing normal traffic. If later hops reply, the path is working.</p>

<h2>Find where it slows down</h2>
<p>Look for the hop where the time jumps and stays high on every hop after it. That is where the delay starts. A single slow hop followed by fast ones is usually just a router that answers probes slowly.</p>

<h2>When it stops</h2>
<p>If every line ends in asterisks from one hop onward, the problem is at or just after the last hop that replied. Note that hop's address, because it is the first place to check or to report to your provider.</p>
HTML,
    ],
];
