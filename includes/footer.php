  </main>

  <footer class="foot">
    <div class="foot-inner">
      <div class="foot-about">
        <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="34" height="34"><span>rahmancbt</span></a>
        <p>Rahman is a technology skills trainer at CloudBridge Technologies, teaching networking, servers, cloud, cyber security, web development and digital marketing.</p>
      </div>
      <div>
        <h2>Pages</h2>
        <ul>
          <li><a href="/about.php">About</a></li>
          <li><a href="/courses.php">Courses</a></li>
          <li><a href="/blog.php">Blog</a></li>
          <li><a href="/gallery.php">Gallery</a></li>
          <li><a href="/contact.php">Register</a></li>
        </ul>
      </div>
      <div>
        <h2>Subjects</h2>
        <ul>
<?php foreach (all_groups() as $g): ?>
          <li><a href="/courses.php#<?= h($g['slug']) ?>"><?= h($g['name']) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h2>CloudBridge Technologies</h2>
        <ul>
          <li><a href="https://trainingcbt.com/">trainingcbt.com</a></li>
        </ul>
      </div>
    </div>
    <p class="foot-note">&copy; <?= date('Y') ?> Rahman. Technology skills trainer.</p>
  </footer>

  <script src="/script.js?v=3"></script>
<?php if (!empty($extra_js)) { foreach ((array)$extra_js as $src) { echo '  <script src="' . h($src) . '"></script>' . "\n"; } } ?>
</body>
</html>
