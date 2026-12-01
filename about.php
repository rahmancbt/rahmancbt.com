<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/profile.php';
page_header('About', 'About MD Abdur Rahman Sumon: IT professional and certified technical trainer with over 15 years of experience in networking, servers, cloud and cyber security.', 'about');
page_banner($SITE['name'], $SITE['tagline'], [['About', '']], '/images/demo/classroom.svg', 'About me');
?>
    <section class="section">
      <div class="wrap about-split">
        <div class="about-media reveal">
          <div class="portrait">
            <span class="p-chip p1">Data Center Networking</span><span class="p-chip p2">Cloud Server</span><span class="p-chip p3">Cyber Security</span><span class="p-chip p4">NSDA Assessor</span>
            <img src="/images/md-abdur-rahman.jpg" alt="MD Abdur Rahman Sumon" width="300" height="300" loading="lazy">
            <p class="portrait-name"><strong><?= e($SITE['name']) ?></strong><?= e($SITE['tagline']) ?></p>
          </div>
        </div>
        <div class="reveal">
          <p class="eyebrow">Who I am</p>
          <h2><?= e($PROFILE['heading']) ?></h2>
          <p><?= e($PROFILE['objective']) ?></p>
          <ul class="facts-list">
            <?php foreach ($PROFILE['facts'] as $f): ?><li><?= icon('check') ?><span><?= e($f) ?></span></li><?php endforeach; ?>
          </ul>
          <p class="actions"><a class="btn" href="/contact">Get in touch <?= icon('arrow') ?></a><a class="btn btn-outline" href="/gallery#certificates">View certificates</a></p>
          <?php if ($SITE['facebook'] || ($SITE['facebook_profile'] ?? '')): ?>
          <p class="follow">Follow me:
            <?php if ($SITE['facebook']): ?><a href="<?= e($SITE['facebook']) ?>" target="_blank" rel="noopener"><?= icon('facebook') ?> Facebook page</a><?php endif; ?>
            <?php if ($SITE['facebook_profile'] ?? ''): ?><a href="<?= e($SITE['facebook_profile']) ?>" target="_blank" rel="noopener"><?= icon('user') ?> Facebook profile</a><?php endif; ?>
          </p>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">Experience</p>
          <h2>Work history</h2>
        </header>
        <div class="jobs">
          <?php foreach ($PROFILE['jobs'] as $n => [$org, $role, $when, $desc]): ?>
          <article class="job reveal<?= $n === 0 ? ' is-now' : '' ?>">
            <dl class="job-rows">
              <div><dt>Organization</dt><dd class="job-org"><?= e($org) ?><?= $n === 0 ? ' <span class="now">Current</span>' : '' ?></dd></div>
              <div><dt>Position</dt><dd class="job-role"><?= e($role) ?></dd></div>
              <div><dt>Time Period</dt><dd class="job-when"><?= icon('clock') ?> <?= e($when) ?></dd></div>
            </dl>
            <h3 class="job-desc-title">Job Description</h3>
            <p class="job-desc-text"><?= e($desc) ?></p>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">Education</p>
          <h2>Academic background</h2>
        </header>
        <div class="edu">
          <div class="degrees">
            <?php foreach ($PROFILE['education'] as $d): ?>
            <article class="degree reveal">
              <span class="deg-icon"><?= icon('cap') ?></span>
              <div>
                <h3><?= e($d[0]) ?></h3>
                <p><?= e($d[1]) ?></p>
                <?php if (!empty($d[2])): ?><p class="deg-meta"><?= e($d[2]) ?><?= !empty($d[3]) ? ' &middot; ' . e($d[3]) : '' ?></p><?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
          <div class="focus reveal">
            <h3>Core focus</h3>
            <ul class="tags">
              <?php foreach ($PROFILE['study_core'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
            </ul>
            <h3>Advanced electives and research</h3>
            <ul class="tags tags-hot">
              <?php foreach ($PROFILE['study_advanced'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head sec-head-row reveal">
          <div>
            <p class="eyebrow">Certifications</p>
            <h2>Professional and NSDA certificates</h2>
          </div>
          <a class="btn btn-outline" href="/gallery#certificates">See the certificates <?= icon('arrow') ?></a>
        </header>
        <div class="cert-cols">
          <div class="cert-box reveal">
            <h3><span class="f-icon"><?= icon('award') ?></span> Vendor certifications</h3>
            <ul class="ticks">
              <?php foreach ($PROFILE['vendor_certs'] as $c): ?><li><?= icon('check') ?> <?= e($c) ?></li><?php endforeach; ?>
            </ul>
          </div>
          <div class="cert-box reveal">
            <h3><span class="f-icon"><?= icon('book') ?></span> NSDA certificates</h3>
            <ul class="ticks">
              <?php foreach ($PROFILE['nsda_certs'] as $c): ?><li><?= icon('check') ?> <?= e($c) ?></li><?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <section class="section section-dark">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">Technical experience</p>
          <h2>What I work with every day</h2>
        </header>
        <div class="skills">
          <?php foreach ($PROFILE['skills'] as [$ic, $title, $text]): ?>
          <div class="skill reveal"><span class="f-icon"><?= icon($ic) ?></span><div><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">How I teach</p>
          <h2>Break it, fix it, understand it</h2>
        </header>
        <div class="features">
          <div class="feature reveal"><span class="f-icon"><?= icon('lab') ?></span><h3>Try it first</h3><p>I start with something you can try on your own screen, then explain why it works. A VLAN, a firewall rule or a web page makes more sense once you have broken it and fixed it yourself.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('server') ?></span><h3>Real equipment</h3><p>Students work on real routers, switches, servers and CCTV systems from the first week, not only slides and videos.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('chat') ?></span><h3>Plain language</h3><p>Technical ideas explained simply, in English or Bangla, with time for every question.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('award') ?></span><h3>Exam ready</h3><p>Mock exams, reviews and exam technique for Cisco, CompTIA, Microsoft, Fortinet, MikroTik and NSDA assessments.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('users') ?></span><h3>Teams and offices</h3><p>I also plan training for a team or an office, built around the equipment you actually use.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('globe') ?></span><h3>Clear paths</h3><p>Each subject can be learned alone, or combined into a path that fits the job you want.</p></div>
        </div>
      </div>
    </section>

<?php cta_band(); page_footer(); ?>
