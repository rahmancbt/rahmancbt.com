<?php
require __DIR__ . '/inc/layout.php';
page_header('About', 'About Rahman, a technology skills trainer at CloudBridge Technologies.', 'about');
page_banner('About me', 'Technology skills trainer at CloudBridge Technologies.', [['About', '']], '/images/demo/classroom.svg');
?>
    <section class="section">
      <div class="wrap about-split">
        <div class="about-media reveal">
          <img src="/images/demo/trainer.svg" alt="Rahman, technology trainer" loading="lazy">
          <div class="about-badge"><?= icon('award') ?><span><strong>Certification focused</strong>CCNA, AWS, Microsoft and more</span></div>
        </div>
        <div class="reveal">
          <p class="eyebrow">Who I am</p>
          <h2>I'm Rahman. I teach the practical skills behind modern IT.</h2>
          <p>I teach people the skills behind networks, servers, security, cloud, websites and online marketing. My students include beginners who have never opened a command line and technicians who want their next certification.</p>
          <p>I keep classes practical and the language plain, so a beginner can follow and an experienced technician still learns something.</p>
          <p class="actions"><a class="btn" href="/contact">Get in touch <?= icon('arrow') ?></a><a class="btn btn-outline" href="/courses">See the courses</a></p>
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
          <div class="feature reveal"><span class="f-icon"><?= icon('server') ?></span><h3>Real equipment</h3><p>Students work on real devices, servers and websites from the first week, not only slides and videos.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('chat') ?></span><h3>Plain language</h3><p>Technical ideas explained simply, in English or Bangla, with time for every question.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('award') ?></span><h3>Exam ready</h3><p>Mock exams, reviews and exam technique for Cisco, Microsoft, AWS, MikroTik and other certifications.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('users') ?></span><h3>Teams and offices</h3><p>I also plan training for a team or an office, built around the equipment you actually use.</p></div>
          <div class="feature reveal"><span class="f-icon"><?= icon('globe') ?></span><h3>Clear paths</h3><p>Each subject can be learned alone, or combined into a path that fits the job you want.</p></div>
        </div>
      </div>
    </section>

<?php cta_band(); page_footer(); ?>
