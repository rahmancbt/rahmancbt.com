<?php
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/profile.php';
page_header('About', 'About MD Abdur Rahman, technical trainer and IT network professional with over 15 years of experience in networking, Windows Server and cyber security.', 'about');
page_banner('About MD Abdur Rahman', 'Technical trainer and IT network professional, Dhaka.', [['About', '']], '/images/demo/classroom.svg');
?>
    <section class="section">
      <div class="wrap about-split">
        <div class="about-media reveal">
          <div class="portrait">
            <span class="p-chip p1">CCNA</span><span class="p-chip p2">Network+</span><span class="p-chip p3">NSE 4</span><span class="p-chip p4">MTCNA</span>
            <img src="/images/md-abdur-rahman.jpg" alt="MD Abdur Rahman" width="300" height="300" loading="lazy">
            <p class="portrait-name"><strong>MD Abdur Rahman</strong>Technical Trainer &middot; IT Network Professional</p>
          </div>
        </div>
        <div class="reveal">
          <p class="eyebrow">Who I am</p>
          <h2>I'm MD Abdur Rahman, an IT network professional and technical trainer.</h2>
          <p><?= e($PROFILE['objective']) ?></p>
          <ul class="facts-row">
            <?php foreach ($PROFILE['facts'] as [$big, $small]): ?>
            <li><strong><?= e($big) ?></strong><span><?= e($small) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <p class="actions"><a class="btn" href="/contact">Get in touch <?= icon('arrow') ?></a><a class="btn btn-outline" href="/gallery#certificates">View certificates</a></p>
        </div>
      </div>
    </section>

    <section class="section section-alt">
      <div class="wrap">
        <header class="sec-head reveal">
          <p class="eyebrow">Experience</p>
          <h2>Work history</h2>
        </header>
        <ol class="timeline">
          <?php foreach ($PROFILE['jobs'] as $n => [$org, $role, $when]): ?>
          <li class="reveal<?= $n === 0 ? ' is-now' : '' ?>">
            <span class="tl-when"><?= e($when) ?></span>
            <h3><?= e($role) ?></h3>
            <p><?= e($org) ?></p>
          </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>

    <section class="section">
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
