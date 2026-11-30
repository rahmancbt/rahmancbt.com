<?php
// Local preview without Apache: php -S localhost:8000 tools/dev-router.php
// Mirrors the rewrite rules in .htaccess.
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
chdir($root);

if (preg_match('#^/inc/#', $path)) { http_response_code(403); exit('Forbidden'); }
if ($path !== '/' && is_file($root . $path) && !str_ends_with($path, '.php')) {
    return false;
}
if (preg_match('#^/courses/([a-z0-9-]+)/?$#', $path, $m)) { $_GET['slug'] = $m[1]; require $root . '/course.php'; return true; }
if (preg_match('#^/blog/([a-z0-9-]+)/?$#', $path, $m)) { $_GET['slug'] = $m[1]; require $root . '/post.php'; return true; }
if (preg_match('#^/(about|courses|blog|gallery|contact|thanks)/?$#', $path, $m)) { require $root . "/{$m[1]}.php"; return true; }
if ($path === '/') { require $root . '/index.php'; return true; }
if (is_file($root . $path)) { require $root . $path; return true; }
require $root . '/404.php';
return true;
