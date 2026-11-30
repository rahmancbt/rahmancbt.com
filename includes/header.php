<?php
require_once __DIR__ . '/lib.php';
$title  = isset($title) ? $title : 'Technology skills trainer';
$desc   = isset($desc) ? $desc : 'Rahman trains people in networking, servers, cloud, cyber security, web development and digital marketing at CloudBridge Technologies.';
$active = isset($active) ? $active : '';
$nav = array(
    'home'    => array('/', 'Home'),
    'about'   => array('/about.php', 'About'),
    'courses' => array('/courses.php', 'Courses'),
    'blog'    => array('/blog.php', 'Blog'),
    'gallery' => array('/gallery.php', 'Gallery'),
);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> | Rahman</title>
  <meta name="description" content="<?= h($desc) ?>">
  <link rel="icon" type="image/svg+xml" href="/img/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/style.css?v=3">
</head>
<body>
  <script>document.body.classList.add("has-js");</script>
  <a class="skip" href="#main">Skip to content</a>
  <header class="top">
    <div class="top-inner">
      <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="34" height="34"><span>rahmancbt</span></a>
      <nav aria-label="Main">
<?php foreach ($nav as $key => $item): ?>
        <a href="<?= $item[0] ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= $item[1] ?></a>
<?php endforeach; ?>
        <a class="nav-cta" href="/contact.php"<?= $active === 'contact' ? ' aria-current="page"' : '' ?>>Register</a>
      </nav>
    </div>
  </header>
  <main id="main">
