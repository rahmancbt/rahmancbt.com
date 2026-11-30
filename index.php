<?php
$title  = 'Technology skills trainer';
$active = 'home';
$extra_js = array('/slider.js?v=3');
require __DIR__ . '/includes/header.php';

$groups  = all_groups();
$courses = all_courses();
$popular = array('cisco-ccna', 'fortinet-fortigate', 'windows-server', 'aws-cloud', 'cyber-security-fundamentals', 'digital-marketing');
?>
    <h1 class="sr-only">Rahman, technology skills trainer</h1>

    <section class="slider" id="slider" aria-roledescription="carousel" aria-label="Subjects I teach">
      <div class="slides" id="slides">
        <article class="slide s-networking" role="group" aria-roledescription="slide" aria-label="1 of 4">
          <div class="slide-inner">
            <div class="slide-copy">
              <h2>Build networks that work and fix the ones that don't</h2>
              <p>Cisco, MikroTik, Juniper, Palo Alto and Fortinet. Learn on real configurations, from cabling and subnets to firewalls and VPNs.</p>
              <p class="actions"><a class="btn btn-light" href="/courses.php#networking">See network courses</a><a class="btn btn-ghost" href="/contact.php">Register</a></p>
            </div>
            <img class="slide-art" src="/img/hero-network.svg" alt="" width="560" height="440">
          </div>
        </article>
        <article class="slide s-servers" role="group" aria-roledescription="slide" aria-label="2 of 4">
          <div class="slide-inner">
            <div class="slide-copy">
              <h2>Run servers on your own machine and in the cloud</h2>
              <p>Windows Server, Linux, virtualization, AWS, Google Cloud and Azure. Set it up, secure it and keep it running.</p>
              <p class="actions"><a class="btn btn-light" href="/courses.php#servers">See server and cloud courses</a><a class="btn btn-ghost" href="/contact.php">Register</a></p>
            </div>
            <img class="slide-art" src="/img/hero-cloud.svg" alt="" width="560" height="440">
          </div>
        </article>
        <article class="slide s-security" role="group" aria-roledescription="slide" aria-label="3 of 4">
          <div class="slide-inner">
            <div class="slide-copy">
              <h2>Learn how attacks work, then stop them</h2>
              <p>Cyber security fundamentals and ethical hacking in an authorised lab, with the defences that go with every technique.</p>
              <p class="actions"><a class="btn btn-light" href="/courses.php#security">See security courses</a><a class="btn btn-ghost" href="/contact.php">Register</a></p>
            </div>
            <img class="slide-art" src="/img/hero-security.svg" alt="" width="560" height="440">
          </div>
        </article>
        <article class="slide s-digital" role="group" aria-roledescription="slide" aria-label="4 of 4">
          <div class="slide-inner">
            <div class="slide-copy">
              <h2>Get found online and build a brand that looks the part</h2>
              <p>Digital marketing, graphic design and web development, from your first page to a live website with real visitors.</p>
              <p class="actions"><a class="btn btn-light" href="/courses.php#digital">See marketing and web courses</a><a class="btn btn-ghost" href="/contact.php">Register</a></p>
            </div>
            <img class="slide-art" src="/img/hero-marketing.svg" alt="" width="560" height="440">
          </div>
        </article>
      </div>
      <div class="slider-ui">
        <button class="arrow" id="prev" type="button" aria-label="Previous slide"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        <div class="dots" id="dots"></div>
        <button class="arrow" id="next" type="button" aria-label="Next slide"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
        <div class="section-head">
          <h2>Choose your subject</h2>
          <p>Four areas, <?= count($courses) ?> courses. Start with the one that fits the job you want.</p>
        </div>
        <ul class="tiles">
<?php foreach ($groups as $g):
        $n = 0; foreach ($courses as $c) { if ($c['group'] === $g['slug']) { $n++; } } ?>
          <li>
            <a class="tile" href="/courses.php#<?= h($g['slug']) ?>" style="--a:<?= h($g['a']) ?>;--b:<?= h($g['b']) ?>">
              <img src="/img/<?= h($g['hero']) ?>" alt="" width="560" height="440" loading="lazy">
              <span class="tile-name"><?= h($g['name']) ?></span>
              <span class="tile-text"><?= h($g['blurb']) ?></span>
              <span class="tile-count"><?= $n ?> courses</span>
            </a>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="section alt">
      <div class="wrap">
        <div class="section-head">
          <h2>Popular courses</h2>
          <p>Each course page has the full outline, what you will learn and how to register.</p>
        </div>
        <div class="cards">
<?php foreach ($popular as $slug):
        $c = find_by_slug($courses, $slug); if (!$c) { continue; }
        $g = find_by_slug($groups, $c['group']);
        echo course_card($c, $g);
      endforeach; ?>
        </div>
        <p class="center"><a class="btn" href="/courses.php">See all courses</a></p>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
        <div class="section-head">
          <h2>How I teach</h2>
        </div>
        <ul class="features">
          <li>
            <svg viewBox="0 0 48 48" width="44" height="44" aria-hidden="true"><rect x="4" y="8" width="40" height="28" rx="5" fill="#1e6bff"/><path d="M16 20l-5 5 5 5M32 20l5 5-5 5M27 17l-6 16" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><rect x="14" y="39" width="20" height="4" rx="2" fill="#1e6bff"/></svg>
            <h3>Hands-on from day one</h3>
            <p>You configure devices, servers and websites yourself, so the skill stays with you after the class.</p>
          </li>
          <li>
            <svg viewBox="0 0 48 48" width="44" height="44" aria-hidden="true"><circle cx="24" cy="24" r="20" fill="#12b5a6"/><path d="M14 24l7 7 13-14" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <h3>Plain, clear explanations</h3>
            <p>Complex topics are explained step by step in simple language, so beginners can follow and keep up.</p>
          </li>
          <li>
            <svg viewBox="0 0 48 48" width="44" height="44" aria-hidden="true"><path d="M24 4l6 12 14 2-10 10 2 14-12-6-12 6 2-14L4 18l14-2z" fill="#ffb020"/></svg>
            <h3>Built around certifications</h3>
            <p>Courses follow the topics of the vendor exams, such as CCNA, AWS, Azure and Fortinet, so you know what to study.</p>
          </li>
        </ul>
      </div>
    </section>

    <section class="section dark">
      <div class="wrap path">
        <div>
          <h2>A path from first cable to the cloud</h2>
          <p>Start with networking, add servers, then move to the cloud and security. Each step builds on the one before.</p>
          <p class="actions"><a class="btn btn-light" href="/courses.php">Plan your path</a></p>
        </div>
        <figure class="terminal" aria-label="A traceroute that lists the subjects Rahman teaches, ending at this site">
          <div class="bar"><span></span><span></span><span></span><b>rahman@cbt</b></div>
          <pre id="trace"><span class="ln cmd">$ traceroute rahmancbt.com</span>
<span class="ln dim">traceroute to rahmancbt.com, 30 hops max</span>
<span class="ln"><i> 1</i>  networking       switching, routing, CCNA</span>
<span class="ln"><i> 2</i>  servers          setup and administration</span>
<span class="ln"><i> 3</i>  cloud            cloud servers and hosting</span>
<span class="ln"><i> 4</i>  security         firewalls and cyber security</span>
<span class="ln"><i> 5</i>  web              website development</span>
<span class="ln"><i> 6</i>  marketing        digital marketing</span>
<span class="ln"><i> 7</i>  trainingcbt.com  CloudBridge Technologies</span>
<span class="ln here"><i> 8</i>  rahmancbt.com    you are here</span></pre>
        </figure>
      </div>
    </section>

    <section class="section">
      <div class="wrap cta">
        <div>
          <h2>Ready to join a class?</h2>
          <p>Fill in the registration form and I will contact you about the next batch, the fee and how to join.</p>
        </div>
        <a class="btn btn-lg" href="/contact.php">Register now</a>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
