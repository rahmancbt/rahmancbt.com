<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/posts.php';

$cat = (string)($_GET['cat'] ?? '');
if (!isset($POST_CATS[$cat])) {
    $cat = '';
}
$counts = array_count_values(array_column($POSTS, 'cat'));

// Card markup, reused in both views.
$card = function (string $slug, array $p): void {
    ?>
          <article class="post-card reveal">
            <a href="/blog/<?= e($slug) ?>" class="post-media" tabindex="-1" aria-hidden="true"><img src="<?= e($p['image']) ?>" alt="" loading="lazy"></a>
            <div class="post-body">
              <p class="meta"><a class="chip chip-soft" href="/blog?cat=<?= e($p['cat']) ?>"><?= e($p['tag']) ?></a> <span><?= icon('clock') ?> <?= e($p['time'] ?? '') ?></span></p>
              <h3><a href="/blog/<?= e($slug) ?>"><?= e($p['title']) ?></a></h3>
              <p><?= e($p['summary']) ?></p>
              <a class="more" href="/blog/<?= e($slug) ?>">Read the lab <?= icon('arrow') ?></a>
            </div>
          </article>
    <?php
};

page_header($cat ? $POST_CATS[$cat] . ' training labs' : 'Training labs and tutorials',
    'Step-by-step lab tutorials with real commands: CCNA, CCNP, Windows Server, cyber security, MikroTik, AWS and digital marketing.', 'blog');
page_banner($cat ? $POST_CATS[$cat] : 'Training labs and tutorials',
    'Step-by-step hands-on labs with real commands and screen-by-screen pictures, plus practical guides from real office and training work.',
    $cat ? [['Training', '/blog'], [$POST_CATS[$cat], '']] : [['Training', '']], '/images/demo/lab.svg');
?>
    <section class="section">
      <div class="wrap">
        <nav class="filters" aria-label="Training categories">
          <a class="filter<?= $cat === '' ? ' is-on' : '' ?>" href="/blog"<?= $cat === '' ? ' aria-current="page"' : '' ?>>All categories</a>
          <?php foreach ($POST_CATS as $k => $name): if (empty($counts[$k])) continue; ?>
          <a class="filter<?= $cat === $k ? ' is-on' : '' ?>" href="/blog?cat=<?= e($k) ?>"<?= $cat === $k ? ' aria-current="page"' : '' ?>><?= e($name) ?> <span><?= $counts[$k] ?></span></a>
          <?php endforeach; ?>
        </nav>

        <?php if ($cat): // one category: show every lab ?>
        <div class="post-grid">
          <?php foreach (array_filter($POSTS, fn($p) => $p['cat'] === $cat) as $slug => $p) $card($slug, $p); ?>
        </div>
        <?php else: // overview: each category, first 4 labs, with "view all" ?>
        <?php foreach ($POST_CATS as $k => $name): if (empty($counts[$k])) continue;
            $labs = array_filter($POSTS, fn($p) => $p['cat'] === $k);
            $preview = array_slice($labs, 0, 4, true);
        ?>
        <section class="cat-sec reveal" id="<?= e($k) ?>">
          <header class="cat-head">
            <h2><?= e($name) ?> <span class="cat-count"><?= $counts[$k] ?> labs</span></h2>
            <?php if ($counts[$k] > 4): ?><a class="btn btn-outline btn-sm" href="/blog?cat=<?= e($k) ?>">View all <?= $counts[$k] ?> <?= icon('arrow') ?></a><?php endif; ?>
          </header>
          <div class="cat-grid">
            <?php foreach ($preview as $slug => $p) $card($slug, $p); ?>
          </div>
        </section>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

<?php cta_band(); page_footer(); ?>
