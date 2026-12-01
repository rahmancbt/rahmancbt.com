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

// Previous and next post in the same category, in reading order (oldest first).
$same = array_keys(array_filter($POSTS, fn($x) => $x['cat'] === $p['cat']));
$pos = array_search($slug, $same, true);
$prev = $pos > 0 ? $same[$pos - 1] : null;
$next = $pos < count($same) - 1 ? $same[$pos + 1] : null;
$after = array_slice($same, $pos + 1, 3);
if (count($after) < 3) {
    $after = array_merge($after, array_slice(array_diff($same, [$slug], $after), 0, 3 - count($after)));
}
$related = array_intersect_key($POSTS, array_flip($after));

$seo = isset($p['lab']) ? lab_seo($p) : ['description' => $p['summary'], 'keywords' => []];
page_header($p['title'], $seo['description'], 'blog', ['keywords' => $seo['keywords']]);
?>
    <section class="banner banner-post">
      <img class="banner-bg" src="<?= e($p['image']) ?>" alt="" aria-hidden="true">
      <div class="wrap banner-in">
        <nav class="crumbs" aria-label="Breadcrumb">
          <a href="/">Home</a><span aria-hidden="true">/</span><a href="/blog">Training</a><span aria-hidden="true">/</span><a href="/blog?cat=<?= e($p['cat']) ?>"><?= e($p['tag']) ?></a>
        </nav>
        <h1><?= e($p['title']) ?></h1>
        <p class="lead"><?= e($p['summary']) ?></p>
        <p class="post-facts">
          <span><?= icon('book') ?> <?= e($p['tag']) ?></span>
          <?php if (!empty($p['level'])): ?><span><?= icon('award') ?> <?= e($p['level']) ?></span><?php endif; ?>
          <?php if (!empty($p['time'])): ?><span><?= icon('clock') ?> <?= e($p['time']) ?></span><?php endif; ?>
          <span><?= icon('user') ?> <?= e($SITE['name']) ?></span>
        </p>
      </div>
    </section>

    <section class="section">
      <div class="wrap narrow">
        <article class="prose">
          <?php if (isset($p['lab'])): ?>
          <?= render_lab($p) ?>
          <?php else: ?>
          <figure class="lab-fig">
            <img src="<?= e($p['image']) ?>" alt="<?= e($p['image_alt'] ?? ('Diagram: ' . $p['title'])) ?>">
            <figcaption><?= e($p['image_caption'] ?? 'Lab diagram') ?></figcaption>
          </figure>
          <?= render_post_body($p['body']) ?>
          <?php endif; ?>

          <nav class="post-nav" aria-label="More in <?= e($p['tag']) ?>">
            <?php if ($prev): ?><a class="pn-prev" href="/blog/<?= e($prev) ?>"><small><?= icon('left') ?> Previous</small><?= e($POSTS[$prev]['title']) ?></a><?php else: ?><span></span><?php endif; ?>
            <?php if ($next): ?><a class="pn-next" href="/blog/<?= e($next) ?>"><small>Next <?= icon('right') ?></small><?= e($POSTS[$next]['title']) ?></a><?php endif; ?>
          </nav>
        </article>
      </div>
    </section>

    <?php if ($related): ?>
    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div><p class="eyebrow">Keep learning</p><h2>More <?= e($p['tag']) ?></h2></div>
          <a class="btn btn-outline" href="/blog?cat=<?= e($p['cat']) ?>">All <?= e($p['tag']) ?> <?= icon('arrow') ?></a>
        </header>
        <div class="post-grid">
          <?php foreach ($related as $s => $x): ?>
          <article class="post-card reveal">
            <a href="/blog/<?= e($s) ?>" class="post-media" tabindex="-1" aria-hidden="true"><img src="<?= e($x['image']) ?>" alt="" loading="lazy"></a>
            <div class="post-body">
              <p class="meta"><span class="chip chip-soft"><?= e($x['tag']) ?></span> <span><?= icon('clock') ?> <?= e($x['time'] ?? '') ?></span></p>
              <h3><a href="/blog/<?= e($s) ?>"><?= e($x['title']) ?></a></h3>
              <p><?= e($x['summary']) ?></p>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

<?php cta_band(); page_footer(['/assets/js/terminal.js']); ?>
