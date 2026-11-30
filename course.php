<?php
require __DIR__ . '/inc/layout.php';

$slug = (string)($_GET['slug'] ?? '');
if (!isset($COURSES[$slug])) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$c = $COURSES[$slug];

page_header($c['title'], $c['summary'], 'courses');
?>
    <section class="banner banner-course">
      <img class="banner-bg" src="<?= e(course_image($slug)) ?>" alt="" aria-hidden="true">
      <div class="wrap banner-in">
        <nav class="crumbs" aria-label="Breadcrumb">
          <a href="/">Home</a><span aria-hidden="true">/</span><a href="/courses">Courses</a><span aria-hidden="true">/</span><a href="/courses#<?= e($c['group']) ?>"><?= e($GROUPS[$c['group']]) ?></a>
        </nav>
        <p class="eyebrow"><?= e($GROUPS[$c['group']]) ?></p>
        <h1><?= e($c['title']) ?></h1>
        <p class="lead"><?= e($c['summary']) ?></p>
        <p class="actions"><a class="btn" href="/contact?course=<?= e($slug) ?>">Register for this course <?= icon('arrow') ?></a><a class="btn btn-ghost" href="#outline">See the outline</a></p>
      </div>
    </section>

    <section class="section">
      <div class="wrap course-layout">
        <div class="course-main">
          <h2>What you will be able to do</h2>
          <ul class="outcomes">
            <?php foreach ($c['outcomes'] as $o): ?><li><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?>
          </ul>

          <h2 id="outline">Course outline</h2>
          <p class="muted"><?= count($c['modules']) ?> modules. Select a module to see its topics.</p>
          <div class="accordion">
            <?php foreach ($c['modules'] as $i => [$title, $topics]): ?>
            <details<?= $i === 0 ? ' open' : '' ?>>
              <summary><span class="mod-n"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span class="mod-t"><?= e($title) ?></span><span class="mod-c"><?= count($topics) ?> topics</span></summary>
              <ul>
                <?php foreach ($topics as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
              </ul>
            </details>
            <?php endforeach; ?>
          </div>

          <h2>How the course runs</h2>
          <p>Every module includes hands-on practice, so you configure, build and fix things yourself instead of only watching. Exam and vendor programmes change over time, so check the vendor's website for the current exam code before you book.</p>
        </div>

        <aside class="course-side">
          <div class="side-card">
            <img src="<?= e(course_image($slug)) ?>" alt="" loading="lazy">
            <dl class="facts">
              <div><dt><?= icon('network') ?> Subject</dt><dd><?= e($GROUPS[$c['group']]) ?></dd></div>
              <div><dt><?= icon('award') ?> Level</dt><dd><?= e($c['level']) ?></dd></div>
              <div><dt><?= icon('users') ?> Who it is for</dt><dd><?= e($c['who']) ?></dd></div>
              <div><dt><?= icon('book') ?> Before you start</dt><dd><?= e($c['prereq']) ?></dd></div>
              <div><dt><?= icon('shield') ?> Certification</dt><dd><?= e($c['cert']) ?></dd></div>
              <div><dt><?= icon('clock') ?> Duration and fee</dt><dd>Confirmed when you register. Set by CloudBridge Technologies for each batch.</dd></div>
            </dl>
            <a class="btn btn-block" href="/contact?course=<?= e($slug) ?>">Register now <?= icon('arrow') ?></a>
          </div>
        </aside>
      </div>
    </section>

    <?php
    $related = array_filter($COURSES, fn($x, $s) => $x['group'] === $c['group'] && $s !== $slug, ARRAY_FILTER_USE_BOTH);
    if ($related): ?>
    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head reveal"><p class="eyebrow">Related</p><h2>More <?= e(strtolower($GROUPS[$c['group']])) ?> courses</h2></header>
        <div class="course-grid">
          <?php foreach (array_slice($related, 0, 3, true) as $s => $x) course_card($s, $x); ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

<?php cta_band(); page_footer(); ?>
