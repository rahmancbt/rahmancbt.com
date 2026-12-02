<?php
// Renders lab posts written in the lab format (a post with a 'lab' key).
//
// Sections start with a line "@name". Allowed names, shown in this order:
//   @overview @scenario @objectives @requirements @topology @table
//   @step <step title>   (repeat; inside: #purpose #config #explain #expected)
//   @verify @trouble @summary @outcomes @practice @seo
// Inside a section you can write:
//   - item            -> bullet list        1. item  -> numbered list
//   A | B | C         -> table (first row is the header)
//   > tip: text       -> tip box            > warn: text -> warning box
//   `code`  **bold**  -> inline code / bold
//   [[term title="..."]] ... [[/term]]      -> animated terminal
//   lines starting with "<" are kept as HTML (figures, pre blocks ...)
// @seo takes "description: ..." and "keywords: a, b, c" lines.

const LAB_SECTIONS = [
    'overview'     => 'Lab Overview',
    'scenario'     => 'Lab Scenario',
    'objectives'   => 'Lab Objectives',
    'requirements' => 'Lab Requirements',
    'topology'     => 'Lab Topology',
    'table'        => 'IP Addressing / Configuration Table',
    'steps'        => 'Step-by-Step Lab Configuration',
    'verify'       => 'Verification & Testing',
    'trouble'      => 'Troubleshooting',
    'summary'      => 'Final Lab Summary',
    'outcomes'     => 'Learning Outcome',
    'practice'     => 'Practice Task',
];

// Section and step labels that differ by category (marketing labs are not network configs).
const LAB_LABELS = [
    'itsupport' => [
        'sections' => ['topology' => 'Setup Overview', 'table' => 'What You Need', 'steps' => 'Step-by-Step',
                       'verify' => 'Check It Works', 'trouble' => 'Common Problems ও সমাধান'],
        'parts'    => ['config' => 'যা করবেন'],
    ],
    'marketing' => [
        'sections' => ['topology' => 'Workflow / Funnel', 'table' => 'Plan, Tools ও Setup Table', 'steps' => 'Step-by-Step Hands-on',
                       'verify' => 'Result Check', 'trouble' => 'Common Mistakes ও সমাধান'],
        'parts'    => ['config' => 'কী করবেন'],
    ],
    'graphics' => [
        'sections' => ['topology' => 'Design Workflow', 'table' => 'Tools, Size ও Setup', 'steps' => 'Step-by-Step Design',
                       'verify' => 'Result Check', 'trouble' => 'Common Mistakes ও সমাধান'],
        'parts'    => ['config' => 'কী করবেন'],
    ],
];

const LAB_STEP_PARTS = [
    'purpose'  => 'Purpose',
    'config'   => 'Configuration',
    'explain'  => 'Explanation',
    'expected' => 'Expected Result',
];

function lab_parse(string $src): array
{
    $out = ['steps' => []];
    $cur = null;
    $step = null;
    $part = null;
    $raw = false;   // inside [[term]] or <pre>
    $add = function (string $line) use (&$out, &$cur, &$step, &$part) {
        if ($cur === 'step' && $step !== null) {
            $out['steps'][$step]['parts'][$part ?? 'config'] = ($out['steps'][$step]['parts'][$part ?? 'config'] ?? '') . $line . "\n";
        } elseif ($cur !== null) {
            $out[$cur] = ($out[$cur] ?? '') . $line . "\n";
        }
    };
    foreach (preg_split('/\r?\n/', $src) as $line) {
        if (!$raw && preg_match('/^@(overview|scenario|objectives|requirements|topology|table|verify|trouble|summary|outcomes|practice|seo)\s*$/', $line, $m)) {
            $cur = $m[1]; $step = null; $part = null;
            continue;
        }
        if (!$raw && preg_match('/^@step\s+(.+)$/', $line, $m)) {
            $cur = 'step';
            $out['steps'][] = ['title' => trim($m[1]), 'parts' => []];
            $step = count($out['steps']) - 1;
            $part = null;
            continue;
        }
        if (!$raw && $cur === 'step' && preg_match('/^#(purpose|config|explain|expected)\s*$/', $line, $m)) {
            $part = $m[1];
            continue;
        }
        if (preg_match('/^\[\[term/', $line) || preg_match('/^<pre/', $line)) {
            $raw = true;
        }
        $add($line);
        if (preg_match('/^\[\[\/term\]\]/', $line) || preg_match('/<\/pre>\s*$/', $line)) {
            $raw = false;
        }
    }
    return $out;
}

function lab_inline(string $s): string
{
    $s = preg_replace_callback('/`([^`]+)`/', fn($m) => '<code>' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '</code>', $s);
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    return $s;
}

function lab_table(array $lines): string
{
    // split on " | " but not inside `code`
    $split = function (string $l): array {
        $cells = []; $cur = ''; $code = false; $len = strlen($l);
        for ($i = 0; $i < $len; $i++) {
            $c = $l[$i];
            if ($c === '`') $code = !$code;
            if (!$code && substr($l, $i, 3) === ' | ') { $cells[] = trim($cur); $cur = ''; $i += 2; continue; }
            $cur .= $c;
        }
        $cells[] = trim($cur);
        return $cells;
    };
    $rows = array_map(fn($l) => $split(trim($l)), $lines);
    $head = array_shift($rows);
    $h = '<div class="table-wrap"><table><tr>' . implode('', array_map(fn($c) => '<th>' . lab_inline($c) . '</th>', $head)) . '</tr>';
    foreach ($rows as $r) {
        $h .= '<tr>' . implode('', array_map(fn($c) => '<td>' . lab_inline($c) . '</td>', $r)) . '</tr>';
    }
    return $h . '</table></div>';
}

// Turns a section's text into HTML.
function lab_blocks(string $text): string
{
    $html = '';
    $lines = preg_split('/\r?\n/', rtrim($text));
    $i = 0;
    $n = count($lines);
    while ($i < $n) {
        $l = $lines[$i];
        if (trim($l) === '') { $i++; continue; }
        // raw blocks: terminal, pre, figure, div
        if (preg_match('/^\[\[term/', $l)) {
            $buf = [];
            while ($i < $n) { $buf[] = $lines[$i]; if (preg_match('/^\[\[\/term\]\]/', $lines[$i++])) break; }
            $html .= implode("\n", $buf) . "\n";
            continue;
        }
        if (preg_match('/^<(pre|figure|div|table|ol|ul|p|h3|h4)\b/', $l, $m)) {
            $tag = $m[1];
            $buf = [];
            while ($i < $n) { $buf[] = $lines[$i]; if (strpos($lines[$i++], "</$tag>") !== false) break; }
            $html .= implode("\n", $buf) . "\n";
            continue;
        }
        if (preg_match('/^>\s*(tip|warn|note):\s*(.*)$/i', $l, $m)) {
            $cls = strtolower($m[1]) === 'warn' ? 'warn' : 'tip';
            $html .= '<div class="' . $cls . '">' . lab_inline($m[2]) . '</div>';
            $i++;
            continue;
        }
        if (preg_match('/^- /', $l)) {
            $html .= '<ul>';
            while ($i < $n && preg_match('/^- (.*)$/', $lines[$i], $m)) { $html .= '<li>' . lab_inline($m[1]) . '</li>'; $i++; }
            $html .= '</ul>';
            continue;
        }
        if (preg_match('/^\d+\. /', $l)) {
            $start = (int)$l;
            $html .= $start > 1 ? '<ol start="' . $start . '">' : '<ol>';
            while ($i < $n && preg_match('/^\d+\. (.*)$/', $lines[$i], $m)) { $html .= '<li>' . lab_inline($m[1]) . '</li>'; $i++; }
            $html .= '</ol>';
            continue;
        }
        if (strpos($l, ' | ') !== false) {
            $buf = [];
            while ($i < $n && strpos($lines[$i], ' | ') !== false) { $buf[] = $lines[$i++]; }
            $html .= lab_table($buf);
            continue;
        }
        $buf = [];
        while ($i < $n && trim($lines[$i]) !== '' && !preg_match('/^(- |\d+\. |>\s*(tip|warn|note):|\[\[term|<(pre|figure|div|table)\b)/i', $lines[$i]) && strpos($lines[$i], ' | ') === false) {
            $buf[] = $lines[$i++];
        }
        $html .= '<p>' . lab_inline(implode(' ', $buf)) . '</p>';
    }
    return $html;
}

function lab_seo(array $post): array
{
    $d = lab_parse($post['lab']);
    $seo = ['description' => $post['summary'], 'keywords' => []];
    foreach (preg_split('/\r?\n/', $d['seo'] ?? '') as $l) {
        if (preg_match('/^description:\s*(.+)$/i', $l, $m)) $seo['description'] = trim($m[1]);
        if (preg_match('/^keywords:\s*(.+)$/i', $l, $m)) $seo['keywords'] = array_map('trim', explode(',', $m[1]));
    }
    return $seo;
}

function render_lab(array $post): string
{
    $d = lab_parse($post['lab']);
    $seo = lab_seo($post);
    $diagram = $post['diagram'] ?? true;
    $labels = LAB_LABELS[$post['cat'] ?? ''] ?? [];
    $sections = array_merge(LAB_SECTIONS, $labels['sections'] ?? []);
    $stepParts = array_merge(LAB_STEP_PARTS, $labels['parts'] ?? []);
    $h = '';

    // contents box
    $h .= '<nav class="lab-toc" aria-label="Lab contents"><p>এই lab-এ যা আছে</p><ol>';
    foreach ($sections as $k => $label) {
        if ($k === 'steps' ? $d['steps'] : !empty($d[$k]) || ($k === 'topology' && $diagram)) {
            $h .= '<li><a href="#' . $k . '">' . $label . '</a></li>';
        }
    }
    $h .= '</ol></nav>';

    if (!$diagram) {
        $h .= '<figure class="lab-fig"><img src="' . e($post['image']) . '" alt="' . e($post['title']) . '"></figure>';
    }

    foreach ($sections as $k => $label) {
        if ($k === 'steps') {
            if (!$d['steps']) continue;
            $h .= '<section class="lab-sec" id="steps"><h2>' . $label . '</h2>';
            foreach ($d['steps'] as $n => $st) {
                $h .= '<div class="step-card" id="step-' . ($n + 1) . '"><div class="step-head"><span class="step-no">Step ' . ($n + 1) . '</span><h3>' . lab_inline(e($st['title'])) . '</h3></div>';
                foreach ($stepParts as $pk => $plabel) {
                    if (empty($st['parts'][$pk])) continue;
                    $h .= '<div class="step-part step-' . $pk . '"><h4>' . $plabel . ':</h4>' . lab_blocks($st['parts'][$pk]) . '</div>';
                }
                $h .= '</div>';
            }
            $h .= '</section>';
            continue;
        }
        $body = trim($d[$k] ?? '');
        $fig = ($k === 'topology' && $diagram)
            ? '<figure class="lab-fig"><img src="' . e($post['image']) . '" alt="Lab topology: ' . e($post['title']) . '"><figcaption>Lab topology diagram</figcaption></figure>'
            : '';
        if ($body === '' && $fig === '') continue;
        $cls = in_array($k, ['objectives', 'outcomes'], true) ? ' lab-ticks' : '';
        $h .= '<section class="lab-sec' . $cls . '" id="' . $k . '"><h2>' . $label . '</h2>' . $fig . lab_blocks($body) . '</section>';
    }

    if ($seo['keywords']) {
        $h .= '<section class="lab-sec lab-tags" id="seo"><h2>Tags</h2><p>';
        foreach ($seo['keywords'] as $kw) {
            $h .= '<span class="tag">' . e($kw) . '</span>';
        }
        $h .= '</p></section>';
    }
    return render_post_body($h);
}
