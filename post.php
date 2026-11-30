<?php
require_once __DIR__ . '/includes/lib.php';
$p = find_by_slug(all_posts(), isset($_GET['p']) ? (string)$_GET['p'] : '');
if (!$p) { require __DIR__ . '/404.php'; exit; }
$title  = $p['title'];
$desc   = $p['summary'];
$active = 'blog';
require __DIR__ . '/includes/header.php';
?>
    <section class="page-banner">
      <div class="wrap">
        <p class="crumb"><a href="/blog.php">Back to the blog</a></p>
        <h1><?= h($p['title']) ?></h1>
      </div>
    </section>
    <section class="section">
      <div class="wrap">
        <article class="prose post"><?= $p['body'] /* trusted: written by the site owner in data/posts.json */ ?></article>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
