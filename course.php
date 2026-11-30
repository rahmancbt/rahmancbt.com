<?php
require_once __DIR__ . '/includes/lib.php';
$slug = isset($_GET['c']) ? (string)$_GET['c'] : '';
$c = find_by_slug(all_courses(), $slug);
if (!$c) { require __DIR__ . '/404.php'; exit; }
$g = find_by_slug(all_groups(), $c['group']);

$title  = $c['title'];
$desc   = $c['summary'];
$active = 'courses';
require __DIR__ . '/includes/header.php';
$register = '/contact.php?course=' . rawurlencode($c['slug']);
?>
    <section class="course-hero" style="--a:<?= h($g['a']) ?>;--b:<?= h($g['b']) ?>">
      <div class="wrap course-hero-inner">
        <div>
          <p class="crumb"><a href="/courses.php">All courses</a> / <a href="/courses.php#<?= h($g['slug']) ?>"><?= h($g['name']) ?></a></p>
          <h1><?= h($c['title']) ?></h1>
          <p class="lead"><?= h($c['summary']) ?></p>
          <p class="actions"><a class="btn btn-light" href="<?= h($register) ?>">Register for this course</a><a class="btn btn-ghost" href="#outline">See the outline</a></p>
        </div>
        <img src="/img/<?= h($g['hero']) ?>" alt="" width="560" height="440">
      </div>
    </section>

    <section class="section">
      <div class="wrap detail">
        <div class="detail-main">
          <h2>What you will be able to do</h2>
          <ul class="ticks">
<?php foreach ($c['outcomes'] as $o): ?>
            <li><?= h($o) ?></li>
<?php endforeach; ?>
          </ul>

          <h2 id="outline">Course outline</h2>
          <ol class="outline">
<?php foreach ($c['modules'] as $m): ?>
            <li>
              <h3><?= h($m[0]) ?></h3>
              <ul>
<?php foreach ($m[1] as $t): ?>
                <li><?= h($t) ?></li>
<?php endforeach; ?>
              </ul>
            </li>
<?php endforeach; ?>
          </ol>

          <h2>How the course runs</h2>
          <p>Every module includes hands-on practice, so you configure, build and fix things yourself instead of only watching. Exam and vendor programmes change over time, so check the vendor's website for the current exam code before you book.</p>
        </div>

        <aside class="detail-side">
          <div class="side-box">
            <h2>At a glance</h2>
            <dl class="facts">
              <div><dt>Subject</dt><dd><?= h($g['name']) ?></dd></div>
              <div><dt>Level</dt><dd><?= h($c['level']) ?></dd></div>
              <div><dt>Who it is for</dt><dd><?= h($c['who']) ?></dd></div>
              <div><dt>Before you start</dt><dd><?= h($c['prereq']) ?></dd></div>
              <div><dt>Certification</dt><dd><?= h($c['cert']) ?></dd></div>
              <div><dt>Duration, fee and dates</dt><dd>Confirm these when you register. They are set by CloudBridge Technologies for each batch.</dd></div>
            </dl>
            <a class="btn btn-block" href="<?= h($register) ?>">Register for this course</a>
          </div>
        </aside>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
