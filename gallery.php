<?php
require_once __DIR__ . '/inc/layout.php';

// Photos uploaded to the /gallery folder appear here automatically, newest first.
// Until real photos are uploaded, demo pictures are shown.
$photos = [];
$dir = __DIR__ . '/gallery';
if (is_dir($dir)) {
    foreach (scandir($dir) as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($file[0] === '.' || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            continue;
        }
        $photos[] = [
            'src'   => '/gallery/' . rawurlencode($file),
            'alt'   => trim(preg_replace('/[-_]+/', ' ', pathinfo($file, PATHINFO_FILENAME)) ?? ''),
            'mtime' => filemtime($dir . '/' . $file),
        ];
    }
    usort($photos, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
}
$demo = !$photos;
if ($demo) {
    $photos = [
        ['src' => '/images/demo/classroom.svg',  'alt' => 'Networking class at the whiteboard'],
        ['src' => '/images/demo/lab.svg',        'alt' => 'Router lab session'],
        ['src' => '/images/demo/networking.svg', 'alt' => 'Network rack and cabling'],
        ['src' => '/images/demo/cloud.svg',      'alt' => 'Cloud servers workshop'],
        ['src' => '/images/demo/security.svg',   'alt' => 'Cyber security lab'],
        ['src' => '/images/demo/web.svg',        'alt' => 'Web development project'],
        ['src' => '/images/demo/design.svg',     'alt' => 'Graphic design class'],
        ['src' => '/images/demo/trainer.svg',    'alt' => 'Trainer portrait'],
    ];
}

page_header('Gallery', 'Photos from classes, labs and training sessions.', 'gallery');
page_banner('Gallery', 'Moments from classes, labs and training sessions.', [['Gallery', '']], '/images/demo/classroom.svg');
?>
    <section class="section">
      <div class="wrap">
        <?php if ($demo): ?><p class="note">These are demo pictures. Upload real class photos to the <code>gallery</code> folder and they replace these automatically.</p><?php endif; ?>
        <ul class="gallery">
          <?php foreach ($photos as $i => $p): ?>
          <li class="reveal"><a href="<?= e($p['src']) ?>" data-lightbox="<?= $i ?>"><img src="<?= e($p['src']) ?>" alt="<?= e($p['alt']) ?>" loading="lazy"><span class="cap"><?= e($p['alt']) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <div class="lightbox" hidden>
      <button type="button" class="lb-close" aria-label="Close"><?= icon('close') ?></button>
      <button type="button" class="lb-prev" aria-label="Previous photo"><?= icon('left') ?></button>
      <figure><img alt=""><figcaption></figcaption></figure>
      <button type="button" class="lb-next" aria-label="Next photo"><?= icon('right') ?></button>
    </div>

<?php page_footer(['/assets/js/gallery.js']); ?>
