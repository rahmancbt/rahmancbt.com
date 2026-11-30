<?php
$title  = 'Blog and tutorials';
$desc   = 'Tutorials and technology tips from Rahman.';
$active = 'blog';
require __DIR__ . '/includes/header.php';
?>
    <section class="page-banner">
      <div class="wrap">
        <h1>Blog and tutorials</h1>
        <p>Short, practical write-ups on networking, servers, security and the web.</p>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
        <ul class="posts">
<?php foreach (all_posts() as $p): ?>
          <li>
            <a href="/post.php?p=<?= h(rawurlencode($p['slug'])) ?>"><?= h($p['title']) ?></a>
            <p><?= h($p['summary']) ?></p>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
