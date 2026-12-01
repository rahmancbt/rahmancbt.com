<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/posts.php';

$cat = (string)($_GET['cat'] ?? '');
if (!isset($POST_CATS[$cat])) {
    $cat = '';
}
$counts = array_count_values(array_column($POSTS, 'cat'));
$list = $cat ? array_filter($POSTS, fn($p) => $p['cat'] === $cat) : $POSTS;

page_header($cat ? $POST_CATS[$cat] . ' training labs' : 'Training labs and tutorials',
    'Step-by-step lab tutorials with real commands: CCNA, CCNP, Windows Server, cyber security, MikroTik, AWS and Facebook marketing.', 'blog');
page_banner($cat ? $POST_CATS[$cat] : 'Training labs and tutorials',
    'Step-by-step hands-on labs with real commands and screen-by-screen pictures, plus practical guides from real office and training work.',
    $cat ? [['Training', '/blog'], [$POST_CATS[$cat], '']] : [['Training', '']], '/images/demo/lab.svg');
?>
    <section class="section">
      <div class="wrap">
        <nav class="filters" aria-label="Training categories">
          <a class="filter<?= $cat === '' ? ' is-on' : '' ?>" href="/blog"<?= $cat === '' ? ' aria-current="page"' : '' ?>>All labs <span><?= count($POSTS) ?></span></a>
          <?php foreach ($POST_CATS as $k => $name): if (empty($counts[$k])) continue; ?>
          <a class="filter<?= $cat === $k ? ' is-on' : '' ?>" href="/blog?cat=<?= e($k) ?>"<?= $cat === $k ? ' aria-current="page"' : '' ?>><?= e($name) ?> <span><?= $counts[$k] ?></span></a>
          <?php endforeach; ?>
        </nav>
        <div class="post-grid">
          <?php foreach ($list as $slug => $p): ?>
          <article class="post-card reveal">
            <a href="/blog/<?= e($slug) ?>" class="post-media" tabindex="-1" aria-hidden="true"><img src="<?= e($p['image']) ?>" alt="" loading="lazy"></a>
            <div class="post-body">
              <p class="meta"><a class="chip chip-soft" href="/blog?cat=<?= e($p['cat']) ?>"><?= e($p['tag']) ?></a> <span><?= icon('clock') ?> <?= e($p['time'] ?? '') ?></span></p>
              <h3><a href="/blog/<?= e($slug) ?>"><?= e($p['title']) ?></a></h3>
              <p><?= e($p['summary']) ?></p>
              <a class="more" href="/blog/<?= e($slug) ?>">Read the lab <?= icon('arrow') ?></a>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php cta_band(); page_footer(); ?>
