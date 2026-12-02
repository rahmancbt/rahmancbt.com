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

    <?php
      // High-demand IT roles showcase (the card auto-rotates on the home page).
      // 'trend' is the demand outlook for 2027 → 2035 (nine years); 'peak' names the
      //  hottest year. These power the animated year-by-year bars.
      $TREND_START = 2027;
      $SKILLS = [
        ['name' => 'AI & Machine Learning Engineer', 'color' => '#7c3aed', 'link' => '/courses',
         'jobs' => 'ML Engineer · NLP / AI Developer · Automation Engineer', 'salary' => '৳50,000 – ৳2,00,000 / month',
         'future' => 'Explosive — the fastest-rising field; demand keeps climbing to 2035',
         'demand' => 97, 'trend' => [78, 83, 88, 91, 93, 95, 96, 97, 98], 'peak' => 2035],
        ['name' => 'Cybersecurity / Security Analyst', 'color' => '#dc2626', 'link' => '/courses#security',
         'jobs' => 'SOC Analyst · Penetration Tester · Information Security Analyst', 'salary' => '৳40,000 – ৳1,50,000 / month',
         'future' => 'Critical — a worldwide skills shortage keeps demand very high', 'demand' => 95,
         'trend' => [80, 84, 87, 90, 92, 93, 94, 95, 96], 'peak' => 2035],
        ['name' => 'Cloud & DevOps Engineer', 'color' => '#2563eb', 'link' => '/courses#servers',
         'jobs' => 'Cloud Engineer · DevOps · Site Reliability Engineer', 'salary' => '৳45,000 – ৳1,80,000 / month',
         'future' => 'Very high — AWS / Google Cloud and CI/CD skills are in short supply', 'demand' => 94,
         'trend' => [76, 81, 85, 88, 90, 92, 93, 94, 95], 'peak' => 2035],
        ['name' => 'Data Scientist & Data Engineer', 'color' => '#0891b2', 'link' => '/courses',
         'jobs' => 'Data Analyst · Data Scientist · Data / Pipeline Engineer', 'salary' => '৳40,000 – ৳1,70,000 / month',
         'future' => 'Booming — every business decision now leans on data', 'demand' => 92,
         'trend' => [74, 79, 83, 86, 88, 90, 91, 92, 93], 'peak' => 2035],
        ['name' => 'Software Engineer / Developer', 'color' => '#ea580c', 'link' => '/courses#digital',
         'jobs' => 'Front-End · Back-End · Full-Stack Developer', 'salary' => '৳30,000 – ৳1,50,000 / month',
         'future' => 'Always in demand — the largest job pool, with a huge freelance market', 'demand' => 90,
         'trend' => [82, 84, 85, 86, 87, 88, 89, 89, 90], 'peak' => 2035],
        ['name' => 'IT Support · Network & Systems Admin', 'color' => '#16a34a', 'link' => '/courses#networking',
         'jobs' => 'IT Support · Network Engineer · System Administrator', 'salary' => '৳25,000 – ৳1,00,000 / month',
         'future' => 'Steady & reliable — every company and ISP needs it running daily', 'demand' => 85,
         'trend' => [80, 81, 82, 83, 83, 84, 84, 85, 85], 'peak' => 2035],
        ['name' => 'IT / Product / Project Manager', 'color' => '#db2777', 'link' => '/courses',
         'jobs' => 'IT Manager · Product Manager · Project / Delivery Lead', 'salary' => '৳60,000 – ৳2,50,000 / month',
         'future' => 'Growing — teams need leaders who can ship products and delivery', 'demand' => 83,
         'trend' => [72, 74, 76, 78, 79, 80, 81, 82, 83], 'peak' => 2035],
        ['name' => 'IoT & Embedded Systems Engineer', 'color' => '#0d9488', 'link' => '/courses#networking',
         'jobs' => 'IoT Engineer · Embedded Developer · Firmware Engineer', 'salary' => '৳35,000 – ৳1,40,000 / month',
         'future' => 'Rising fast — smart devices, telecom and automation are expanding', 'demand' => 86,
         'trend' => [70, 74, 78, 80, 82, 83, 84, 85, 86], 'peak' => 2035],
        ['name' => 'Database Administrator (DBA)', 'color' => '#b45309', 'link' => '/courses#servers',
         'jobs' => 'Oracle / SQL DBA · Database Engineer · Data Platform Admin', 'salary' => '৳40,000 – ৳1,60,000 / month',
         'future' => 'Steady & well-paid — banks, telecom and ERP all run on databases', 'demand' => 84,
         'trend' => [76, 78, 79, 80, 81, 82, 83, 83, 84], 'peak' => 2035],
        ['name' => 'QA / Software Test Engineer', 'color' => '#4f46e5', 'link' => '/courses#digital',
         'jobs' => 'QA Engineer · Automation Tester · SDET', 'salary' => '৳28,000 – ৳1,20,000 / month',
         'future' => 'Growing — every software team needs quality and test automation', 'demand' => 82,
         'trend' => [70, 72, 74, 76, 77, 79, 80, 81, 82], 'peak' => 2035],
      ];
      // Notable tech, datacenter & telecom employers hiring in Bangladesh.
      $EMPLOYERS = [
        'Brain Station 23', 'Therap BD', 'Enosis Solutions', 'Kaz Software', 'Cefalo Bangladesh',
        'bKash', 'Pathao', 'DataSoft', 'Tiger IT', 'ShopUp',
        // Telecom
        'Grameenphone', 'Robi Axiata', 'Banglalink', 'Teletalk', 'Summit Communications',
        'Fiber@Home', 'Link3 Technologies', 'aamra networks', 'ADN Telecom',
        // Datacenter & IT
        'BDCCL National Data Center', 'REVE Systems', 'BJIT', 'Selise', 'Dohatec New Media', 'Southtech',
      ];
      $s0 = $SKILLS[0];
      $years = range($TREND_START, $TREND_START + 8);
      // Exaggerate the bar heights so the year-on-year rise is easy to read.
      $barH = fn($v) => max(10, min(100, (int)round(($v - 60) * 100 / 40)));
    ?>
    <section class="section section-alt skills-sec" aria-label="High-demand IT roles 2027 to 2035">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">Career outlook · 2027 → 2035</p>
          <h2>High-demand &amp; high-paying IT roles</h2>
          <p class="sec-sub">The careers my training leads to — the jobs, typical salaries in Bangladesh, and an animated look at how demand grows from 2027 to 2035. Ranges are indicative; remote and freelance work often pays more.</p>
        </header>
        <div class="skill-stage reveal" id="skillStage" data-skills="<?= e(json_encode($SKILLS, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" data-year="<?= $TREND_START ?>">
          <article class="skill-card" style="--sc: <?= e($s0['color']) ?>">
            <div class="skill-head">
              <span class="skill-badge">In demand</span>
              <h3 class="skill-name"><?= e($s0['name']) ?></h3>
            </div>
            <dl class="skill-facts">
              <div><dt><?= icon('users') ?> Roles</dt><dd class="s-jobs"><?= e($s0['jobs']) ?></dd></div>
              <div><dt><?= icon('award') ?> Typical salary</dt><dd class="s-salary"><?= e($s0['salary']) ?></dd></div>
              <div><dt><?= icon('clock') ?> Outlook</dt><dd class="s-future"><?= e($s0['future']) ?></dd></div>
            </dl>
            <div class="skill-trend">
              <div class="trend-top">
                <span class="m-label">Demand outlook <?= $TREND_START ?>–<?= $TREND_START + 8 ?></span>
                <b class="s-demand"><?= (int)$s0['demand'] ?>%</b>
              </div>
              <div class="trend-bars" role="img" aria-label="Yearly demand trend from <?= $TREND_START ?> to <?= $TREND_START + 8 ?>">
                <?php foreach ($years as $k => $yr): ?>
                <span class="tbar" style="--h: <?= $barH($s0['trend'][$k]) ?>%"><i></i><em><?= substr((string)$yr, 2) ?></em></span>
                <?php endforeach; ?>
              </div>
              <p class="trend-note">Peak demand around <b class="s-peak"><?= (int)$s0['peak'] ?></b> <?= icon('arrow') ?></p>
            </div>
            <a class="btn btn-sm s-link" href="<?= e($s0['link']) ?>">Explore this path <?= icon('arrow') ?></a>
          </article>
        </div>
        <div class="skill-tabs reveal" id="skillTabs" role="tablist" aria-label="Choose a role">
          <?php foreach ($SKILLS as $i => $sk): ?>
          <button type="button" class="skill-tab<?= $i === 0 ? ' is-on' : '' ?>" data-i="<?= $i ?>" style="--sc: <?= e($sk['color']) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($sk['name']) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="market-strip reveal">
          <p class="market-lead"><?= icon('pin') ?> <b>Hiring in Dhaka &amp; across Bangladesh</b> — front-end &amp; back-end developers, AI / IoT engineers, IT executives, network &amp; infrastructure leads and IT security leads are in steady demand.</p>
          <div class="market-logos" aria-label="Companies hiring tech talent in Bangladesh">
            <?php foreach ($EMPLOYERS as $co): ?><span class="market-chip"><?= e($co) ?></span><?php endforeach; ?>
          </div>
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
