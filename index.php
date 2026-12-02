<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/slides.php';
require __DIR__ . '/inc/posts.php';
require __DIR__ . '/inc/certificates.php';
require __DIR__ . '/inc/profile.php';

$featured = ['cisco-ccna', 'linux-server', 'aws-cloud', 'cyber-security-fundamentals', 'web-development', 'digital-marketing'];
$counts = array_count_values(array_column($COURSES, 'group'));

// Hero slides: scroll through every gallery photo, cycling the slide messages
// (inc/slides.php) across them. New photos in /gallery are added automatically.
$galPhotos = gallery_photos();
if (!$galPhotos) {
    $galPhotos = [
        ['src' => '/gallery/networking-training-batch-in-the-lab.jpg', 'alt' => 'Networking training batch in the lab'],
        ['src' => '/images/demo/networking.svg', 'alt' => 'Networking'],
        ['src' => '/images/demo/cloud.svg',      'alt' => 'Servers and cloud'],
        ['src' => '/images/demo/security.svg',   'alt' => 'Cyber security'],
    ];
}
// Use landscape photos for the full-width hero (portraits get their subject
// cropped in a wide banner); tall photos still show fully in the gallery.
$heroPhotos = array_values(array_filter($galPhotos, function ($ph) {
    $path = __DIR__ . ($ph['src'][0] === '/' ? $ph['src'] : '/' . $ph['src']);
    if (!is_file($path)) {
        return true; // demo SVGs etc. — keep
    }
    $size = @getimagesize($path);
    return !$size || $size[0] >= $size[1]; // keep landscape/square only
}));
if (!$heroPhotos) {
    $heroPhotos = $galPhotos;
}
$HERO_SLIDES = [];
$msgCount = count($SLIDES);
foreach ($heroPhotos as $i => $ph) {
    $m = $SLIDES[$i % $msgCount];
    $m['image'] = $ph['src'];
    $m['photo'] = true;
    // Small responsive WebP variant for fast mobile LCP, if it exists.
    $base = '/images/hero/' . pathinfo($ph['src'], PATHINFO_FILENAME);
    $m['webp'] = is_file(__DIR__ . $base . '-800.webp') ? $base : '';
    $HERO_SLIDES[] = $m;
}
$heroPreload = $HERO_SLIDES[0]['webp'] ?? '';

page_header('', 'MD Abdur Rahman Sumon, IT infrastructure and network security trainer in Dhaka. Hands-on courses in networking, servers, cyber security, cloud, web development and digital marketing.', 'home', ['body' => 'home', 'preload_image' => $heroPreload]);
?>
    <section class="slider" aria-roledescription="carousel" aria-label="Featured training">
      <div class="slides">
        <?php foreach ($HERO_SLIDES as $i => $s): ?>
        <div class="slide<?= $i === 0 ? ' is-active' : '' ?><?= !empty($s['photo']) ? ' slide-photo' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($HERO_SLIDES) ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
          <?php if (!empty($s['webp'])): ?>
          <picture>
            <source type="image/webp" srcset="<?= e($s['webp']) ?>-480.webp 480w, <?= e($s['webp']) ?>-800.webp 800w, <?= e($s['webp']) ?>-1280.webp 1280w" sizes="100vw">
            <img class="slide-bg" src="<?= e($s['image']) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
          </picture>
          <?php else: ?>
          <img class="slide-bg" src="<?= e($s['image']) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
          <?php endif; ?>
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
          <?php foreach ($HERO_SLIDES as $i => $s): ?>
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
        <?php $labCount = count(array_filter($POSTS, fn($p) => isset($p['lab']))); ?>
        <ul class="stats">
          <li><?= icon('clock') ?><strong>18+ years</strong><span>In IT, networking and training</span></li>
          <li><?= icon('award') ?><strong>8+ certifications</strong><span>Cisco, CompTIA, Fortinet, MikroTik, Microsoft</span></li>
          <li><?= icon('users') ?><strong>NSDA Assessor</strong><span>Competency-based training (CBT&amp;A)</span></li>
          <li><?= icon('lab') ?><strong><?= $labCount ?> free labs</strong><span>Step-by-step with real commands</span></li>
        </ul>
      </div>
    </section>

    <?php $homeCerts = array_values(array_filter($CERTIFICATES, fn($c) => $c['home'])); ?>
    <?php if ($homeCerts): ?>
    <section class="certs" aria-labelledby="certs-title">
      <div class="wrap">
        <div class="certs-head">
          <div>
            <p class="eyebrow">Verified credentials</p>
            <h2 id="certs-title">Certified by industry leaders</h2>
          </div>
          <a class="btn btn-outline" href="/gallery#certificates">View certificates <?= icon('arrow') ?></a>
        </div>
        <p class="vendors" aria-label="Certification vendors"><span>Cisco</span><span>CompTIA</span><span>Fortinet</span><span>MikroTik</span><span>Microsoft</span><span>ICSI</span><span>NSDA</span></p>
        <ul class="cert-grid">
          <?php foreach ($homeCerts as $c): ?>
          <li class="reveal">
            <a href="/gallery#certificates">
              <span class="cert-img"><picture><source type="image/webp" srcset="/images/certificates/<?= e($c['file']) ?>-thumb.webp"><img src="/images/certificates/<?= e($c['file']) ?>-thumb.jpg" alt="<?= e($c['title']) ?> certificate" loading="lazy" decoding="async" width="280" height="216"></picture></span>
              <span class="cert-txt"><strong><?= e($c['title']) ?></strong><?= e($c['issuer']) ?> &middot; <?= e($c['year']) ?></span>
            </a>
          </li>
          <?php endforeach; ?>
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
          <p>I have worked in IT, networking and training for over 18 years, and I hold CCNA, CompTIA Network+, Fortinet NSE 4 and MikroTik MTCNA certifications. Classes are practical: you work on real devices, servers and websites from the first week, make mistakes on purpose, and learn to find and fix them.</p>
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

    <section class="experience" aria-label="Work experience">
      <div class="wrap exp-in">
        <p class="exp-label">Experience at</p>
        <ul>
          <?php foreach (array_slice($PROFILE['jobs'], 0, 5) as $job): ?><li><strong><?= e($job[0]) ?></strong><span><?= e($job[1]) ?></span></li><?php endforeach; ?>
        </ul>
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

    <?php
    $labCats = [];
    foreach ($POSTS as $slug => $p) {
        if (!isset($p['lab'])) continue;
        $labCats[$p['cat']] ??= ['count' => 0, 'first' => $slug];
        $labCats[$p['cat']]['count']++;
    }
    $catIcons = ['ccna' => 'network', 'ccnp' => 'network', 'windows' => 'server', 'rhcsa' => 'code', 'security' => 'shield', 'mtcna' => 'globe', 'mtcre' => 'network', 'mikrotik' => 'globe', 'aws' => 'server', 'marketing' => 'chat', 'graphics' => 'image', 'itsupport' => 'users'];
    ?>
    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div>
            <p class="eyebrow">Free lab library</p>
            <h2><?= $labCount ?> step-by-step labs with real commands</h2>
            <p>Every lab follows the same structure: scenario, topology, IP plan, configuration with explanations, verification and troubleshooting.</p>
          </div>
          <a class="btn btn-outline" href="/blog">Browse all labs <?= icon('arrow') ?></a>
        </header>
        <div class="lab-lib">
          <?php foreach ($labCats as $k => $c): ?>
          <a class="lib-card reveal" href="/blog?cat=<?= e($k) ?>">
            <span class="f-icon"><?= icon($catIcons[$k] ?? 'book') ?></span>
            <span class="lib-name"><?= e($POST_CATS[$k]) ?></span>
            <span class="lib-count"><?= $c['count'] ?> labs</span>
            <span class="lib-go">Start with Lab 1 <?= icon('arrow') ?></span>
          </a>
          <?php endforeach; ?>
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

    <?php if ($LATEST_POSTS): ?>
    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div>
            <p class="eyebrow">Start here</p>
            <h2>Begin with Lab 1 of each track</h2>
          </div>
          <a class="btn btn-outline" href="/blog">All training labs <?= icon('arrow') ?></a>
        </header>
        <div class="post-grid">
          <?php $featuredPosts = array_intersect_key($POSTS, array_flip(['ccna-lab-ipv4-address-subnet-mask', 'windows-server-ad-ds-domain-setup', 'rhcsa-lab-01-essential-tools'])); ?>
          <?php foreach ($featuredPosts ?: array_slice($LATEST_POSTS, 0, 3, true) as $slug => $p): ?>
          <article class="post-card reveal">
            <a href="/blog/<?= e($slug) ?>" class="post-media" tabindex="-1" aria-hidden="true"><img src="<?= e($p['image']) ?>" alt="" loading="lazy"></a>
            <div class="post-body">
              <p class="meta"><span class="chip chip-soft"><?= e($p['tag']) ?></span> <span><?= icon('clock') ?> <?= e($p['time'] ?? '') ?></span></p>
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
