<?php
// Shared header, footer and helpers for every page.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/courses.php';

function e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Adds the file's last-changed time to its address, so browsers fetch the new
// version as soon as a file changes instead of using an old cached copy.
function asset(string $path): string
{
    $file = dirname(__DIR__) . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function course_image(string $slug): string
{
    global $COURSES, $COURSE_IMAGES, $GROUP_IMAGES;
    return $COURSE_IMAGES[$slug] ?? $GROUP_IMAGES[$COURSES[$slug]['group']] ?? '/images/demo/classroom.svg';
}

function icon(string $name): string
{
    $p = [
        'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'left'    => '<path d="M15 18l-6-6 6-6"/>',
        'right'   => '<path d="M9 18l6-6-6-6"/>',
        'check'   => '<path d="M20 6L9 17l-5-5"/>',
        'phone'   => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'mail'    => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/>',
        'image'   => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.8"/><path d="M21 15l-5-5L5 21"/>',
        'pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'globe'   => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>',
        'network' => '<rect x="9" y="2" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="16" y="16" width="6" height="6" rx="1"/><path d="M12 8v4M5 16v-4h14v4"/>',
        'server'  => '<rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/><path d="M6 7h.01M6 17h.01"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'code'    => '<path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>',
        'lab'     => '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4M6 9l3 2-3 2M11 13h4"/>',
        'award'   => '<circle cx="12" cy="8" r="6"/><path d="M8.2 13.4L7 22l5-3 5 3-1.2-8.6"/>',
        'users'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'book'    => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15zM20 17v5H6.5a2.5 2.5 0 0 1 0-5"/>',
        'clock'   => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'chat'    => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.2A8.4 8.4 0 0 1 12.5 3 8.4 8.4 0 0 1 21 11.5z"/>',
        'menu'    => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close'   => '<path d="M18 6L6 18M6 6l12 12"/>',
        'facebook'=> '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'user'    => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'cap'     => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
        'pause'   => '<path d="M8 5v14M16 5v14"/>',
        'play'    => '<path d="M7 4l13 8-13 8z"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($p[$name] ?? '') . '</svg>';
}

// Photos uploaded to /gallery, newest first. The file name becomes the caption.
function gallery_photos(): array
{
    $out = [];
    $dir = dirname(__DIR__) . '/gallery';
    if (!is_dir($dir)) {
        return $out;
    }
    foreach (scandir($dir) as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($file[0] === '.' || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            continue;
        }
        $alt = trim(preg_replace('/[-_]+/', ' ', pathinfo($file, PATHINFO_FILENAME)) ?? '');
        $alt = preg_replace(['/\bcctv\b/i', '/\bip\b/i', '/\bccna\b/i'], ['CCTV', 'IP', 'CCNA'], $alt);
        $out[] = ['src' => '/gallery/' . rawurlencode($file), 'alt' => ucfirst($alt), 'mtime' => filemtime($dir . '/' . $file)];
    }
    usort($out, fn($a, $b) => [$b['mtime'], $a['alt']] <=> [$a['mtime'], $b['alt']]);
    return $out;
}

const GROUP_ICONS = ['networking' => 'network', 'servers' => 'server', 'security' => 'shield', 'digital' => 'code'];

function page_header(string $title, string $desc, string $active = '', array $opt = []): void
{
    global $SITE;
    $full = $title === '' ? $SITE['name'] . ' | ' . $SITE['tagline'] : $title . ' | ' . $SITE['name'];
    $nav  = ['home' => ['Home', '/'], 'about' => ['About', '/about'], 'courses' => ['Courses', '/courses'],
             'blog' => ['Training', '/blog'], 'gallery' => ['Gallery', '/gallery'], 'contact' => ['Contact', '/contact']];

    // Canonical URL and social-share image (absolute).
    $host = preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? 'rahmancbt.com');
    $scheme = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'https';
    $origin = $scheme . '://' . $host;
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $canonical = $opt['canonical'] ?? ($origin . $path);
    $ogimg = $origin . ($opt['image'] ?? '/images/og-cover.jpg');
    $phoneIntl = '+' . preg_replace('/\D/', '', $SITE['whatsapp'] ?: $SITE['phone']);
    $sameAs = array_values(array_filter([$SITE['facebook'] ?? '', $SITE['facebook_profile'] ?? '', $SITE['youtube'] ?? '', $SITE['linkedin'] ?? '']));
    $addr = ['@type' => 'PostalAddress', 'streetAddress' => 'Agargaon, Sher-e-Bangla Nagar', 'addressLocality' => 'Dhaka', 'postalCode' => '1207', 'addressRegion' => 'Dhaka', 'addressCountry' => 'BD'];
    $ld = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'Person', '@id' => $origin . '/#person', 'name' => $SITE['name'], 'jobTitle' => $SITE['tagline_short'] ?? 'IT Trainer',
         'url' => $origin, 'image' => $ogimg, 'telephone' => $phoneIntl, 'address' => $addr, 'sameAs' => $sameAs,
         'knowsAbout' => ['Networking', 'Cisco CCNA', 'Cisco CCNP', 'MikroTik', 'Windows Server', 'Linux RHCSA', 'Cyber Security', 'AWS Cloud', 'CCTV', 'Digital Marketing', 'Graphics Design']],
        ['@type' => ['LocalBusiness', 'EducationalOrganization'], '@id' => $origin . '/#business', 'name' => $SITE['name'] . ' — IT Training', 'image' => $ogimg,
         'url' => $origin, 'telephone' => $phoneIntl, 'priceRange' => '৳৳', 'address' => $addr, 'areaServed' => 'Dhaka, Bangladesh',
         'founder' => ['@id' => $origin . '/#person'], 'sameAs' => $sameAs],
        ['@type' => 'WebSite', '@id' => $origin . '/#website', 'url' => $origin, 'name' => $SITE['name'], 'inLanguage' => 'en', 'publisher' => ['@id' => $origin . '/#person']],
    ]];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($full) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <?php $kw = !empty($opt['keywords']) ? $opt['keywords'] : ($SITE['keywords'] ?? []); if ($kw): ?><meta name="keywords" content="<?= e(implode(', ', $kw)) ?>"><?php endif; ?>
  <meta name="author" content="<?= e($SITE['name']) ?>">
  <?php if (!empty($SITE['google_verify'])): ?><meta name="google-site-verification" content="<?= e($SITE['google_verify']) ?>"><?php endif; ?>
  <meta name="robots" content="<?= !empty($opt['noindex']) ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1' ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <meta property="og:type" content="<?= $active === 'blog' && isset($opt['keywords']) ? 'article' : 'website' ?>">
  <meta property="og:site_name" content="<?= e($SITE['name']) ?>">
  <meta property="og:locale" content="en_US">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:title" content="<?= e($full) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta property="og:image" content="<?= e($ogimg) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($full) ?>">
  <meta name="twitter:description" content="<?= e($desc) ?>">
  <meta name="twitter:image" content="<?= e($ogimg) ?>">
  <meta name="theme-color" content="#0b1640">
  <link rel="icon" href="/images/favicon.svg" type="image/svg+xml">
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <?php $fontsHref = 'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Hind+Siliguri:wght@400;500;600;700&display=swap'; ?>
  <link rel="preload" as="style" href="<?= $fontsHref ?>">
  <link rel="stylesheet" href="<?= $fontsHref ?>" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="<?= $fontsHref ?>"></noscript>
  <?php if (!empty($opt['preload_image'])): $b = e($opt['preload_image']); ?>
  <link rel="preload" as="image" fetchpriority="high" imagesrcset="<?= $b ?>-480.webp 480w, <?= $b ?>-800.webp 800w, <?= $b ?>-1280.webp 1280w" imagesizes="100vw">
  <?php endif; ?>
  <?php $cssFile = dirname(__DIR__) . '/assets/css/style.css'; $cssInline = @file_get_contents($cssFile); ?>
  <?php if ($cssInline !== false): ?><style><?= $cssInline ?></style><?php else: ?><link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>"><?php endif; ?>
  <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($opt['body'] ?? '') ?>">
  <a class="skip" href="#main">Skip to content</a>

  <?php if ($SITE['phone'] || $SITE['email']): ?>
  <div class="topbar">
    <div class="wrap topbar-in">
      <p><?= icon('pin') ?> <?= e($SITE['address']) ?></p>
      <p>
        <?php if ($SITE['phone']): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $SITE['phone'])) ?>"><?= icon('phone') ?> <?= e($SITE['phone']) ?></a><?php endif; ?>
        <?php if ($SITE['email']): ?><a href="mailto:<?= e($SITE['email']) ?>"><?= icon('mail') ?> <?= e($SITE['email']) ?></a><?php endif; ?>
        <?php if ($SITE['facebook']): ?><a class="tb-fb" href="<?= e($SITE['facebook']) ?>" target="_blank" rel="noopener" aria-label="Facebook page"><?= icon('facebook') ?></a><?php endif; ?>
      </p>
    </div>
  </div>
  <?php endif; ?>

  <header class="site-head" id="top">
    <div class="wrap head-in">
      <a class="logo" href="/" aria-label="<?= e($SITE['brand']) ?> home">
        <span class="logo-mark">R</span>
        <span class="logo-text"><?= e($SITE['brand']) ?><small><?= e($SITE['tagline_short'] ?? $SITE['tagline']) ?></small></span>
      </a>
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
        <?= icon('menu') ?><span class="sr">Menu</span>
      </button>
      <nav id="site-nav" class="site-nav" aria-label="Main">
        <?php foreach ($nav as $key => [$label, $href]): ?>
          <a href="<?= $href ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <a class="btn btn-sm nav-cta" href="/contact">Register now</a>
      </nav>
    </div>
  </header>

  <main id="main">
<?php
}

function page_banner(string $title, string $lead, array $crumbs = [], string $image = '/images/demo/classroom.svg', string $eyebrow = ''): void
{
    ?>
    <section class="banner">
      <img class="banner-bg" src="<?= e($image) ?>" alt="" aria-hidden="true">
      <div class="wrap banner-in">
        <?php if ($crumbs): ?>
        <nav class="crumbs" aria-label="Breadcrumb">
          <a href="/">Home</a>
          <?php foreach ($crumbs as [$label, $href]): ?>
            <span aria-hidden="true">/</span>
            <?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?>
          <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <?php if ($eyebrow): ?><p class="eyebrow"><?= e($eyebrow) ?></p><?php endif; ?>
        <h1><?= e($title) ?></h1>
        <?php if ($lead): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?>
      </div>
    </section>
<?php
}

function cta_band(): void
{
    ?>
    <section class="cta-band">
      <div class="wrap cta-in reveal">
        <div>
          <h2>Ready to start your IT career?</h2>
          <p>Tell me which course you are interested in. I will call you back with the next batch date, fee and schedule.</p>
        </div>
        <div class="cta-actions">
          <a class="btn btn-light" href="/contact">Register for a class <?= icon('arrow') ?></a>
          <a class="btn btn-ghost" href="/courses">Browse courses</a>
        </div>
      </div>
    </section>
<?php
}

function page_footer(array $scripts = []): void
{
    global $SITE, $GROUPS;
    $year = date('Y');
    ?>
  </main>

  <footer class="site-foot">
    <div class="wrap foot-grid">
      <div class="foot-brand">
        <a class="logo logo-light" href="/">
          <span class="logo-mark">R</span>
          <span class="logo-text"><?= e($SITE['brand']) ?><small><?= e($SITE['tagline_short'] ?? $SITE['tagline']) ?></small></span>
        </a>
        <p>Hands-on training in networking, Windows and Linux servers, cloud, cyber security, CCTV, web development and digital marketing, with preparation for Cisco, CompTIA, Fortinet, MikroTik and NSDA certifications.</p>
        <?php $social = array_filter(['Facebook page' => $SITE['facebook'], 'Facebook profile' => $SITE['facebook_profile'] ?? '', 'YouTube' => $SITE['youtube'], 'LinkedIn' => $SITE['linkedin']]); ?>
        <?php if ($social): ?>
        <p class="social">
          <?php foreach ($social as $label => $url): ?><a href="<?= e($url) ?>" rel="noopener" target="_blank"><?= icon(str_starts_with($label, 'Facebook') ? 'facebook' : 'globe') ?> <?= e($label) ?></a><?php endforeach; ?>
        </p>
        <?php endif; ?>
      </div>
      <div>
        <h2>Explore</h2>
        <ul>
          <li><a href="/about">About me</a></li>
          <li><a href="/courses">All courses</a></li>
          <li><a href="/blog">Training labs</a></li>
          <li><a href="/gallery">Gallery</a></li>
          <li><a href="/contact">Register</a></li>
        </ul>
      </div>
      <div>
        <h2>Subjects</h2>
        <ul>
          <?php foreach ($GROUPS as $k => $name): ?><li><a href="/courses#<?= e($k) ?>"><?= e($name) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h2>Contact</h2>
        <ul class="foot-contact">
          <li><?= icon('pin') ?> <?= e($SITE['address']) ?></li>
          <?php foreach (array_filter([$SITE['phone'], $SITE['phone2'] ?? '']) as $ph): ?><li><?= icon('phone') ?> <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ph)) ?>"><?= e($ph) ?></a></li><?php endforeach; ?>
          <?php if ($SITE['email']): ?><li><?= icon('mail') ?> <a href="mailto:<?= e($SITE['email']) ?>"><?= e($SITE['email']) ?></a></li><?php endif; ?>
          <?php if ($SITE['training_site']): ?><li><?= icon('globe') ?> <a href="<?= e($SITE['training_site']) ?>" rel="noopener"><?= e(parse_url($SITE['training_site'], PHP_URL_HOST)) ?></a></li><?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="wrap foot-bottom">
      <p>&copy; <?= $year ?> <?= e($SITE['name']) ?>. All rights reserved.</p>
      <a href="#top" class="to-top">Back to top &uarr;</a>
    </div>
  </footer>

  <?php if ($SITE['whatsapp']): ?>
  <a class="wa-float" href="https://wa.me/<?= e($SITE['whatsapp']) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><?= icon('chat') ?></a>
  <?php endif; ?>

  <script src="<?= asset('/assets/js/main.js') ?>" defer></script>
  <?php foreach ($scripts as $s): ?><script src="<?= e(asset($s)) ?>" defer></script><?php endforeach; ?>
</body>
</html>
<?php
}

function course_card(string $slug, array $c): void
{
    global $GROUPS;
    ?>
          <article class="course-card reveal" data-group="<?= e($c['group']) ?>">
            <a class="course-media" href="/courses/<?= e($slug) ?>" tabindex="-1" aria-hidden="true">
              <img src="<?= e(course_image($slug)) ?>" alt="" loading="lazy">
              <span class="chip"><?= e($GROUPS[$c['group']]) ?></span>
            </a>
            <div class="course-body">
              <p class="level"><?= icon('award') ?> <?= e($c['level']) ?></p>
              <h3><a href="/courses/<?= e($slug) ?>"><?= e($c['title']) ?></a></h3>
              <p><?= e($c['summary']) ?></p>
              <p class="course-foot">
                <span><?= icon('book') ?> <?= count($c['modules']) ?> modules</span>
                <a class="more" href="/courses/<?= e($slug) ?>">Details <?= icon('arrow') ?></a>
              </p>
            </div>
          </article>
<?php
}
