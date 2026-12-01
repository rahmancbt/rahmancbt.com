<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/posts.php';
page_header('Blog', 'Tutorials and technology tips from MD Abdur Rahman Sumon.', 'blog');
page_banner('Blog and tutorials', 'Short, practical write-ups on networking, servers, security and the web.', [['Blog', '']], '/images/demo/lab.svg');
?>
    <section class="section">
      <div class="wrap">
        <div class="post-grid">
          <?php foreach ($POSTS as $slug => $p): ?>
          <article class="post-card reveal">
            <a href="/blog/<?= e($slug) ?>" class="post-media" tabindex="-1" aria-hidden="true"><img src="<?= e($p['image']) ?>" alt="" loading="lazy"></a>
            <div class="post-body">
              <p class="meta"><span class="chip chip-soft"><?= e($p['tag']) ?></span> <time datetime="<?= e($p['date']) ?>"><?= e(date('j M Y', strtotime($p['date']))) ?></time></p>
              <h3><a href="/blog/<?= e($slug) ?>"><?= e($p['title']) ?></a></h3>
              <p><?= e($p['summary']) ?></p>
              <a class="more" href="/blog/<?= e($slug) ?>">Read more <?= icon('arrow') ?></a>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php cta_band(); page_footer(); ?>
