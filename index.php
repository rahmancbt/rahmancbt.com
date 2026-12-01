<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/slides.php';
require __DIR__ . '/inc/posts.php';
require __DIR__ . '/inc/certificates.php';

$featured = ['cisco-ccna', 'linux-server', 'aws-cloud', 'cyber-security-fundamentals', 'web-development', 'digital-marketing'];
$counts = array_count_values(array_column($COURSES, 'group'));

page_header('', 'MD Abdur Rahman Sumon, IT infrastructure and network security trainer in Dhaka. Hands-on courses in networking, servers, cyber security, cloud, web development and digital marketing.', 'home', ['body' => 'home']);
?>
    <section class="slider" aria-roledescription="carousel" aria-label="Featured training">
      <div class="slides">
        <?php foreach ($SLIDES as $i => $s): ?>
        <div class="slide<?= $i === 0 ? ' is-active' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($SLIDES) ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
          <img class="slide-bg" src="<?= e($s['image']) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
          <div class="wrap slide-in">
            <p class="eyebrow"><?= e($s['eyebrow']) ?></p>
            <?php if ($i === 0): ?><h1><?= e($s['title']) ?></h1><?php else: ?><h2 class="h1"><?= e($s['title']) ?></h2><?php endif; ?>
            <p class="slide-text"><?= e($s['text']) ?></p>
            <p class="actions">
              <a class="btn" href="<?= e($s['button'][1]) ?>"<?= $i ? ' tabindex="-1"' : '' ?>><?= e($s['button'][0]) ?> <?= icon('arrow') ?></a>
              <a class="btn btn-ghost" href="<?= e($s['link'][1]) ?>"<?= $i ? ' tabindex="-1"' : '' ?>><?= e($s['link'][0]) ?></a>
            </p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="wrap slider-ui">
        <div class="dots" role="tablist" aria-label="Choose a slide">
          <?php foreach ($SLIDES as $i => $s): ?>
          <button type="button" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Slide <?= $i + 1 ?>: <?= e($s['eyebrow']) ?>"><span></span></button>
          <?php endforeach; ?>
        </div>
        <div class="arrows">
          <button type="button" class="pause" aria-label="Pause slider"><?= icon('pause') ?></button>
          <button type="button" class="prev" aria-label="Previous slide"><?= icon('left') ?></button>
          <button type="button" class="next" aria-label="Next slide"><?= icon('right') ?></button>
        </div>
      </div>
    </section>

    <section class="stats-wrap">
      <div class="wrap">
        <ul class="stats">
          <li><?= icon('book') ?><strong><?= count($COURSES) ?></strong><span>Courses</span></li>
          <li><?= icon('network') ?><strong><?= count($GROUPS) ?></strong><span>Subject areas</span></li>
          <li><?= icon('lab') ?><strong>Hands-on</strong><span>Labs in every class</span></li>
          <li><?= icon('award') ?><strong>Exam prep</strong><span>Cisco, AWS, Microsoft and more</span></li>
        </ul>
      </div>
    </section>

    <?php $homeCerts = array_values(array_filter($CERTIFICATES, fn($c) => $c['home'])); ?>
    <?php if ($homeCerts): ?>
    <section class="certs" aria-labelledby="certs-title">
      <div class="wrap certs-head">
        <h2 id="certs-title"><?= icon('award') ?> Trainer certifications</h2>
        <a class="more" href="/gallery#certificates">View all <?= icon('arrow') ?></a>
      </div>
      <div class="cert-track-wrap">
        <ul class="cert-track">
          <?php foreach ([0, 1] as $copy): foreach ($homeCerts as $c): ?>
          <li<?= $copy ? ' aria-hidden="true"' : '' ?>>
            <a href="/gallery#certificates"<?= $copy ? ' tabindex="-1"' : '' ?>>
              <img src="/images/certificates/<?= e($c['file']) ?>-thumb.jpg" alt="<?= $copy ? '' : e($c['title'] . ' certificate') ?>" loading="lazy" width="180" height="138">
              <span><strong><?= e($c['title']) ?></strong><?= e($c['issuer']) ?> &middot; <?= e($c['year']) ?></span>
            </a>
          </li>
          <?php endforeach; endforeach; ?>
        </ul>
      </div>
    </section>
    <?php endif; ?>

    <section class="section">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">What I teach</p>
          <h2>Four subject areas, one practical way of teaching</h2>
          <p>Each subject can be taken on its own or combined into a path, such as networking then security, or web development then digital marketing.</p>
        </header>
        <div class="subjects">
          <?php foreach ($GROUPS as $k => $name): ?>
          <a class="subject reveal" href="/courses#<?= e($k) ?>">
            <img src="<?= e($GROUP_IMAGES[$k]) ?>" alt="" loading="lazy">
            <span class="subject-body">
              <span class="subject-icon"><?= icon(GROUP_ICONS[$k]) ?></span>
              <span class="subject-title"><?= e($name) ?></span>
              <span class="subject-text"><?= e($GROUP_BLURBS[$k]) ?></span>
              <span class="subject-more"><?= $counts[$k] ?? 0 ?> courses <?= icon('arrow') ?></span>
            </span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section section-alt">
      <div class="wrap about-split">
        <div class="about-media reveal">
          <div class="portrait">
            <span class="p-chip p1">Data Center Networking</span><span class="p-chip p2">Cloud Server</span><span class="p-chip p3">Cyber Security</span><span class="p-chip p4">NSDA Assessor</span>
            <img src="/images/md-abdur-rahman.jpg" alt="MD Abdur Rahman Sumon" width="300" height="300" loading="lazy">
            <p class="portrait-name"><strong><?= e($SITE['name']) ?></strong><?= e($SITE['tagline']) ?></p>
          </div>
        </div>
        <div class="reveal">
          <p class="eyebrow">Meet your trainer</p>
          <h2>Hi, I'm MD Abdur Rahman Sumon. I teach the skills people need to work in IT.</h2>
          <p>I have worked in IT, networking and training for over 15 years, and I hold CCNA, CompTIA Network+, Fortinet NSE 4 and MikroTik MTCNA certifications. Classes are practical: you work on real devices, servers and websites from the first week, make mistakes on purpose, and learn to find and fix them.</p>
          <ul class="ticks">
            <li><?= icon('check') ?> Real equipment and live labs, not only slides</li>
            <li><?= icon('check') ?> Plain language a beginner can follow</li>
            <li><?= icon('check') ?> Preparation for vendor certifications</li>
            <li><?= icon('check') ?> Help choosing the path that fits the job you want</li>
          </ul>
          <p class="actions"><a class="btn" href="/about">More about me <?= icon('arrow') ?></a></p>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div>
            <p class="eyebrow">Popular courses</p>
            <h2>Start with one of these</h2>
          </div>
          <a class="btn btn-outline" href="/courses">All <?= count($COURSES) ?> courses <?= icon('arrow') ?></a>
        </header>
        <div class="course-grid">
          <?php foreach ($featured as $slug) { if (isset($COURSES[$slug])) course_card($slug, $COURSES[$slug]); } ?>
        </div>
      </div>
    </section>

    <section class="section section-dark">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">How it works</p>
          <h2>From first enquiry to certified</h2>
        </header>
        <ol class="steps">
          <li class="reveal"><span class="step-n">01</span><h3>Choose a course</h3><p>Browse the outlines or ask me which path suits your goal.</p></li>
          <li class="reveal"><span class="step-n">02</span><h3>Register</h3><p>Send the form. I call you back with the batch date, fee and schedule.</p></li>
          <li class="reveal"><span class="step-n">03</span><h3>Learn hands-on</h3><p>Every module has labs where you configure, build and fix things yourself.</p></li>
          <li class="reveal"><span class="step-n">04</span><h3>Get certified</h3><p>Practice exams and review help you sit the vendor exam with confidence.</p></li>
        </ol>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div>
            <p class="eyebrow">Gallery</p>
            <h2>Inside the classroom and lab</h2>
          </div>
          <a class="btn btn-outline" href="/gallery">View gallery <?= icon('arrow') ?></a>
        </header>
        <?php
        $mosaic = array_slice(gallery_photos(), 0, 5);
        $demoPics = [
            ['src' => '/images/demo/classroom.svg', 'alt' => 'Students in a networking class'],
            ['src' => '/images/demo/lab.svg', 'alt' => 'Router lab with a laptop terminal'],
            ['src' => '/images/demo/networking.svg', 'alt' => 'Network rack and topology'],
            ['src' => '/images/demo/security.svg', 'alt' => 'Cyber security lab'],
            ['src' => '/images/demo/design.svg', 'alt' => 'Graphic design class'],
        ];
        $mosaic = array_merge($mosaic, array_slice($demoPics, count($mosaic)));
        ?>
        <div class="mosaic reveal">
          <?php foreach ($mosaic as $n => $m): ?>
          <a href="/gallery"<?= $n === 0 ? ' class="m-big"' : '' ?>><img src="<?= e($m['src']) ?>" alt="<?= e($m['alt']) ?>" loading="lazy"></a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <?php if ($LATEST_POSTS): ?>
    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div>
            <p class="eyebrow">From the blog</p>
            <h2>Tutorials and tips</h2>
          </div>
          <a class="btn btn-outline" href="/blog">All posts <?= icon('arrow') ?></a>
        </header>
        <div class="post-grid">
          <?php foreach (array_slice($LATEST_POSTS, 0, 3, true) as $slug => $p): ?>
          <article class="post-card reveal">
            <a href="/blog/<?= e($slug) ?>" class="post-media" tabindex="-1" aria-hidden="true"><img src="<?= e($p['image']) ?>" alt="" loading="lazy"></a>
            <div class="post-body">
              <p class="meta"><span class="chip chip-soft"><?= e($p['tag']) ?></span> <time datetime="<?= e($p['date']) ?>"><?= e(date('j M Y', strtotime($p['date']))) ?></time></p>
              <h3><a href="/blog/<?= e($slug) ?>"><?= e($p['title']) ?></a></h3>
              <p><?= e($p['summary']) ?></p>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

<?php cta_band(); page_footer(); ?>
