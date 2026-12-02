<?php
// Dynamic XML sitemap: home, main pages, every course and every training lab.
// Served at /sitemap.xml via the .htaccess rewrite.
require __DIR__ . '/inc/courses.php';   // $COURSES
require __DIR__ . '/inc/posts.php';     // $POSTS

header('Content-Type: application/xml; charset=utf-8');
$host = preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? 'rahmancbt.com');
$origin = 'https://' . $host;
$today = date('Y-m-d');

$urls = [
    ['/', '1.0', $today],
    ['/about', '0.8', $today],
    ['/courses', '0.9', $today],
    ['/blog', '0.9', $today],
    ['/gallery', '0.6', $today],
    ['/contact', '0.7', $today],
];
foreach (array_keys($COURSES ?? []) as $slug) {
    $urls[] = ['/courses/' . $slug, '0.7', $today];
}
foreach (($POSTS ?? []) as $slug => $p) {
    $d = substr((string)($p['date'] ?? $today), 0, 10) ?: $today;
    $urls[] = ['/blog/' . $slug, '0.6', $d];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $pri, $mod]) {
    $u = htmlspecialchars($origin . $loc, ENT_XML1);
    echo "  <url><loc>$u</loc><lastmod>$mod</lastmod><priority>$pri</priority></url>\n";
}
echo "</urlset>\n";
