<?php
// Blog posts. Each post is one file in inc/posts/ that returns its details.
// To add a post: copy any file there, rename it (the file name becomes the web address), edit it.
//
// In a post body, a terminal that types itself out is written like this:
//   [[term title="R1 - basic setup"]]
//   R1(config)# hostname R1
//   output lines are shown without typing
//   [[/term]]
// Lines that start with a device prompt (R1#, SW1(config)#, PS C:\>, $, [admin@MikroTik] >, ...)
// are typed as commands; every other line appears as output.

$POST_CATS = [
    'ccna'       => 'CCNA Labs',
    'ccnp'       => 'CCNP Labs',
    'windows'    => 'Windows Server',
    'rhcsa'      => 'Red Hat RHCSA',
    'security'   => 'Cyber Security',
    'mtcna'      => 'MikroTik MTCNA',
    'mtcre'      => 'MikroTik MTCRE',
    'mikrotik'   => 'MikroTik Projects',
    'aws'        => 'AWS Cloud',
    'marketing'  => 'Digital Marketing',
    'graphics'   => 'Graphics Design',
    'itsupport'  => 'IT Support',
];

require_once __DIR__ . '/lab.php';

$POSTS = [];
foreach (glob(__DIR__ . '/posts/*.php') as $file) {
    $p = require $file;
    $p['tag'] = $POST_CATS[$p['cat']] ?? 'Blog';
    $POSTS[basename($file, '.php')] = $p;
}
// Newest first, for the home page.
$LATEST_POSTS = $POSTS;
uasort($LATEST_POSTS, fn($a, $b) => strcmp($b['date'], $a['date']));

// Blog order: category by category (the order of $POST_CATS), and inside each
// category in lab order, Lab 1 first. A post's date sets its place in the series.
$catOrder = array_flip(array_keys($POST_CATS));
uasort($POSTS, fn($a, $b) => [$catOrder[$a['cat']] ?? 99, $a['date']] <=> [$catOrder[$b['cat']] ?? 99, $b['date']]);

// Turns [[term]] blocks into animated terminal windows.
function render_post_body(string $html): string
{
    return preg_replace_callback('/\[\[term(?: title="([^"]*)")?\]\]\n?(.*?)\n?\[\[\/term\]\]/s', function ($m) {
        $title = $m[1] !== '' ? $m[1] : 'Terminal';
        $prompt = '/^((?:switch_root:[^#]*#)|(?:\(Cisco Controller\) >)|(?:msf\d* [^>]*>)|(?:meterpreter >)|(?:smb: [^>]*>)|(?:\*Evil-WinRM\* PS [^>]*>)|(?:PS [^>]*>)|(?:[A-Z]:\\\\[^>]*>)|(?:\[[^\]]+\]\s*[^>$#]*>)|(?:\[[^\]]+\][$#])|(?:[a-z][a-z0-9_-]*@[^\s$#]+[$#])|(?:\$)|(?:[A-Za-z0-9_-]+(?: \([^)]*\))? #)|(?:[A-Za-z0-9_.-]+(?:\([a-z0-9\/.\-]+\))?[#>]))\s?(.*)$/';
        $lines = '';
        foreach (explode("\n", rtrim($m[2])) as $ln) {
            if (preg_match($prompt, $ln, $p)) {
                $lines .= '<span class="tl tc"><span class="tp">' . e($p[1]) . '</span> <span class="tx">' . e($p[2]) . '</span></span>';
            } else {
                $lines .= '<span class="tl to">' . ($ln === '' ? '&nbsp;' : e($ln)) . '</span>';
            }
        }
        return '<figure class="term"><div class="term-bar"><span class="term-dots"><i></i><i></i><i></i></span><b>' . e($title) . '</b>'
             . '<span class="term-actions"><button type="button" class="t-replay">Replay</button><button type="button" class="t-copy">Copy commands</button></span></div>'
             . '<pre class="term-body"><code>' . $lines . '</code></pre></figure>';
    }, $html);
}
