<?php
$title  = 'About';
$desc   = 'About Rahman, a technology skills trainer at CloudBridge Technologies.';
$active = 'about';
require __DIR__ . '/includes/header.php';
?>
    <section class="page-banner">
      <div class="wrap">
        <h1>About me</h1>
        <p>I'm Rahman, a technology skills trainer at CloudBridge Technologies.</p>
      </div>
    </section>

    <section class="section">
      <div class="wrap about">
        <img class="portrait" src="/img/avatar-demo.svg" alt="Portrait of Rahman (demo image, replace with your photo)" width="400" height="400">
        <div class="prose">
          <h2>Who I am</h2>
          <p>I teach people the practical skills behind networks, servers, security, cloud, websites and online marketing. My aim is simple: after a class, you can do the work yourself.</p>
          <h2>How I teach</h2>
          <p>I start with something you can try on your own screen, then explain why it works. A VLAN, a firewall rule or a web page makes more sense once you have broken it and fixed it yourself.</p>
          <p>I keep classes practical and the language plain, so a beginner can follow and an experienced technician still learns something.</p>
          <h2>What I teach</h2>
          <p>Networking, servers and cloud, cyber security, web development, graphic design and digital marketing. Each subject can be learned alone, or combined into a path that fits the job you want.</p>
          <p class="actions"><a class="btn" href="/courses.php">See the courses</a><a class="btn btn-outline" href="/contact.php">Get in touch</a></p>
        </div>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
