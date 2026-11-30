<?php
// Returns the photos in the /gallery folder as JSON, newest first.
// To add a photo, upload it to public_html/gallery. No code change is needed.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

$dir   = __DIR__ . '/gallery';
$allow = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$out   = [];

if (is_dir($dir)) {
    foreach (scandir($dir) as $file) {
        if ($file[0] === '.') {
            continue;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allow, true)) {
            continue;
        }
        $alt = pathinfo($file, PATHINFO_FILENAME);
        $alt = trim(preg_replace('/[-_]+/', ' ', $alt) ?? '');
        $out[] = [
            'src'   => '/gallery/' . rawurlencode($file),
            'alt'   => $alt,
            'mtime' => filemtime($dir . '/' . $file),
        ];
    }
}

usort($out, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
