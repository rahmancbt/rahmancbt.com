<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/posts.php';

$slug = (string)($_GET['slug'] ?? '');
if (!isset($POSTS[$slug])) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$p = $POSTS[$slug];

page_header($p['title'], $p['summary'], 'blog');
page_banner($p['title'], '', [['Blog', '/blog'], [$p['title'], '']], $p['image']);
?>
    <section class="section">
      <div class="wrap narrow">
        <article class="prose">
          <p class="meta"><span class="chip chip-soft"><?= e($p['tag']) ?></span> <time datetime="<?= e($p['date']) ?>"><?= e(date('j F Y', strtotime($p['date']))) ?></time></p>
          <img class="prose-img" src="<?= e($p['image']) ?>" alt="">
          <?= $p['body'] ?>
          <p class="back"><a class="more" href="/blog"><?= icon('left') ?> Back to the blog</a></p>
        </article>
      </div>
    </section>

<?php cta_band(); page_footer(); ?>
