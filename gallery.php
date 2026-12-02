<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/certificates.php';

// Photos uploaded to the /gallery folder appear here automatically, newest first.
// Until real photos are uploaded, demo pictures are shown.
$photos = gallery_photos();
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
    ];
}

page_header('Gallery', 'Photos from classes, labs and training sessions, and the trainer\'s IT certificates.', 'gallery');
page_banner('Gallery', 'Moments from classes and labs, and my IT certificates.', [['Gallery', '']], '/images/demo/classroom.svg');
?>
    <section class="section">
      <div class="wrap">
        <nav class="filters" aria-label="Gallery sections">
          <a class="filter" href="#training">Training activities <span><?= count($photos) ?></span></a>
          <a class="filter" href="#certificates">IT certificates <span><?= count($CERTIFICATES) ?></span></a>
        </nav>

        <section id="training" class="gal-group">
          <h2 class="group-title"><span class="subject-icon"><?= icon('users') ?></span> Training activities</h2>
          <?php if ($demo): ?><p class="note">These are demo pictures. Upload real class photos to the <code>gallery</code> folder and they replace these automatically.</p><?php endif; ?>
          <ul class="gallery">
            <?php foreach ($photos as $p): ?>
            <li class="reveal"><a href="<?= e($p['src']) ?>" data-lightbox><img src="<?= e($p['src']) ?>" alt="<?= e($p['alt']) ?>" loading="lazy"><span class="cap"><?= e($p['alt']) ?></span></a></li>
            <?php endforeach; ?>
          </ul>
        </section>

        <section id="certificates" class="gal-group">
          <h2 class="group-title"><span class="subject-icon"><?= icon('award') ?></span> IT certificates</h2>
          <p class="muted">Industry certifications held by the trainer. Select a certificate to view it full size.</p>
          <ul class="gallery gallery-certs">
            <?php foreach ($CERTIFICATES as $c): ?>
            <li class="reveal">
              <a href="/images/certificates/<?= e($c['file']) ?>.jpg" data-lightbox>
                <picture><source type="image/webp" srcset="/images/certificates/<?= e($c['file']) ?>-thumb.webp"><img src="/images/certificates/<?= e($c['file']) ?>-thumb.jpg" alt="<?= e($c['title']) ?> (<?= e($c['issuer']) ?>, <?= e($c['year']) ?>)" loading="lazy" decoding="async"></picture>
              </a>
              <p class="cert-cap"><strong><?= e($c['title']) ?></strong><span><?= e($c['issuer']) ?> &middot; <?= e($c['year']) ?></span></p>
            </li>
            <?php endforeach; ?>
          </ul>
        </section>
      </div>
    </section>

    <div class="lightbox" hidden>
      <button type="button" class="lb-close" aria-label="Close"><?= icon('close') ?></button>
      <button type="button" class="lb-prev" aria-label="Previous photo"><?= icon('left') ?></button>
      <figure><img alt=""><figcaption></figcaption></figure>
      <button type="button" class="lb-next" aria-label="Next photo"><?= icon('right') ?></button>
    </div>

<?php page_footer(['/assets/js/gallery.js']); ?>
