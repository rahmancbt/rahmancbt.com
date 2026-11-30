<?php
require __DIR__ . '/inc/layout.php';
page_header('Courses', 'Courses in networking, servers and cloud, cyber security, digital marketing, graphic design and web development.', 'courses');
page_banner('Courses', 'Choose a course to see its full outline, what you will learn and how to register.', [['Courses', '']], '/images/demo/networking.svg');
?>
    <section class="section">
      <div class="wrap">
        <div class="filters" role="toolbar" aria-label="Filter courses by subject">
          <button type="button" class="filter is-on" data-filter="all" aria-pressed="true">All courses <span><?= count($COURSES) ?></span></button>
          <?php foreach ($GROUPS as $k => $name): ?>
          <button type="button" class="filter" data-filter="<?= e($k) ?>" aria-pressed="false"><?= e($name) ?> <span><?= count(array_filter($COURSES, fn($c) => $c['group'] === $k)) ?></span></button>
          <?php endforeach; ?>
        </div>

        <?php foreach ($GROUPS as $k => $name): ?>
        <section class="course-group" id="<?= e($k) ?>" data-group="<?= e($k) ?>">
          <h2 class="group-title"><span class="subject-icon"><?= icon(GROUP_ICONS[$k]) ?></span> <?= e($name) ?></h2>
          <div class="course-grid">
            <?php foreach ($COURSES as $slug => $c) { if ($c['group'] === $k) course_card($slug, $c); } ?>
          </div>
        </section>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="section section-alt">
      <div class="wrap help-box reveal">
        <span class="f-icon"><?= icon('chat') ?></span>
        <div>
          <h2>Not sure where to start?</h2>
          <p>Tell me what you want to do, such as work in networking, run servers or build websites, and I will suggest a path.</p>
        </div>
        <a class="btn" href="/contact?course=not-sure">Ask a question <?= icon('arrow') ?></a>
      </div>
    </section>

<?php page_footer(['/assets/js/courses.js']); ?>
