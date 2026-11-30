<?php
$title  = 'Gallery';
$desc   = 'Photos from classes and training sessions.';
$active = 'gallery';
require __DIR__ . '/includes/header.php';

// To add a photo, upload it to the gallery folder. No code change is needed.
$dir    = __DIR__ . '/gallery';
$allow  = array('jpg', 'jpeg', 'png', 'webp', 'gif', 'svg');
$photos = array();
if (is_dir($dir)) {
    foreach (scandir($dir) as $f) {
        if ($f[0] === '.') { continue; }
        if (!in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), $allow, true)) { continue; }
        $caption = trim(preg_replace('/[-_]+/', ' ', pathinfo($f, PATHINFO_FILENAME)));
        $photos[] = array('src' => '/gallery/' . rawurlencode($f), 'alt' => $caption, 'time' => filemtime($dir . '/' . $f));
    }
    usort($photos, function ($a, $b) { return $b['time'] - $a['time']; });
}
?>
    <section class="page-banner">
      <div class="wrap">
        <h1>Gallery</h1>
        <p>Moments from classes, labs and training sessions.</p>
      </div>
    </section>

    <section class="section">
      <div class="wrap">
<?php if (!$photos): ?>
        <p class="empty">No photos yet. Photos from classes will appear here soon.</p>
<?php else: ?>
        <ul class="gallery">
<?php foreach ($photos as $p): ?>
          <li>
            <a href="<?= h($p['src']) ?>" target="_blank" rel="noopener">
              <img src="<?= h($p['src']) ?>" alt="<?= h($p['alt']) ?>" loading="lazy">
              <span class="cap"><?= h($p['alt']) ?></span>
            </a>
          </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
