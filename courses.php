<?php
$title  = 'Courses';
$desc   = 'Courses in networking, servers and cloud, cyber security, digital marketing, graphic design and web development.';
$active = 'courses';
require __DIR__ . '/includes/header.php';
$groups  = all_groups();
$courses = all_courses();
?>
    <section class="page-banner">
      <div class="wrap">
        <h1>Courses</h1>
        <p>Choose a course to see its full outline, what you will learn and how to register.</p>
      </div>
    </section>

<?php foreach ($groups as $i => $g): ?>
    <section class="section<?= $i % 2 ? ' alt' : '' ?>" id="<?= h($g['slug']) ?>">
      <div class="wrap">
        <div class="section-head">
          <h2><?= h($g['name']) ?></h2>
          <p><?= h($g['blurb']) ?></p>
        </div>
        <div class="cards">
<?php foreach ($courses as $c) { if ($c['group'] === $g['slug']) { echo course_card($c, $g); } } ?>
        </div>
      </div>
    </section>
<?php endforeach; ?>

    <section class="section">
      <div class="wrap cta">
        <div>
          <h2>Not sure where to start?</h2>
          <p>Tell me what you want to do, such as work in networking, run servers or build websites, and I will suggest a path.</p>
        </div>
        <a class="btn btn-lg" href="/contact.php">Ask a question</a>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
