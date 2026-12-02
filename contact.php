<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/antispam.php';
header('Cache-Control: no-store');

$errors = [
    'name'   => 'Please enter your full name.',
    'phone'  => 'Please enter a valid phone or WhatsApp number.',
    'email'  => 'The email address does not look right. Check it or leave it empty.',
    'wait'    => 'Too many forms were sent from your connection. Please try again later, or call or WhatsApp us.',
    'answer'  => 'The spam-check answer was wrong. Please solve the small sum and try again.',
    'expired' => 'The form expired or the spam check did not pass. Please fill it in again.',
    'server' => 'The form could not be sent. Please try again in a few minutes.',
];
$err = $errors[$_GET['error'] ?? ''] ?? '';
$picked = (string)($_GET['course'] ?? '');

page_header('Register or contact', 'Register for a course or send a question to MD Abdur Rahman Sumon, IT infrastructure and network security trainer in Dhaka.', 'contact');
page_banner('Register or ask a question', 'Fill in the form and I will contact you about the next batch, the fee and how to join.', [['Contact', '']], '/images/demo/web.svg');
?>
    <section class="section">
      <div class="wrap contact-grid">
        <div class="form-card reveal">
          <h2>Registration form</h2>
          <p class="muted">Fields marked with an asterisk are required.</p>
          <?php if ($err): ?><p class="notice" role="alert"><?= e($err) ?></p><?php endif; ?>
          <form class="form" action="/register.php" method="post">
            <div class="form-row">
              <div class="field">
                <label for="name">Full name *</label>
                <input id="name" name="name" type="text" autocomplete="name" required maxlength="100" placeholder="Your name">
              </div>
              <div class="field">
                <label for="phone">Phone or WhatsApp *</label>
                <input id="phone" name="phone" type="tel" autocomplete="tel" required maxlength="30" inputmode="tel" placeholder="01XXXXXXXXX">
              </div>
            </div>
            <div class="form-row">
              <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="120" placeholder="you@example.com">
              </div>
              <div class="field">
                <label for="course">Course</label>
                <select id="course" name="course">
                  <option value="">Choose a course</option>
                  <?php foreach ($GROUPS as $k => $gname): ?>
                  <optgroup label="<?= e($gname) ?>">
                    <?php foreach ($COURSES as $slug => $c): if ($c['group'] !== $k) continue; ?>
                    <option value="<?= e($slug) ?>"<?= $picked === $slug ? ' selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                  </optgroup>
                  <?php endforeach; ?>
                  <option value="not-sure"<?= $picked === 'not-sure' ? ' selected' : '' ?>>Not sure yet</option>
                </select>
              </div>
            </div>
            <div class="field">
              <label for="message">Message</label>
              <textarea id="message" name="message" rows="5" maxlength="2000" placeholder="Preferred time, questions, or anything else"></textarea>
            </div>
            <?= spam_fields() ?>
            <button class="btn btn-lg" type="submit">Send registration <?= icon('arrow') ?></button>
          </form>
        </div>

        <?php $mapQuery = rawurlencode($SITE['address'] . ', Bangladesh'); ?>
        <aside class="info-card reveal">
          <a class="info-map" href="https://www.google.com/maps/search/?api=1&query=<?= $mapQuery ?>" target="_blank" rel="noopener" aria-label="Open the location in Google Maps">
            <iframe src="https://maps.google.com/maps?q=<?= $mapQuery ?>&z=15&output=embed" title="Map of <?= e($SITE['address']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            <span class="info-map-pin"><?= icon('pin') ?> View on map</span>
          </a>
          <div class="info-body">
            <h2>Contact details</h2>
            <ul class="info-list">
              <li><span class="f-icon"><?= icon('pin') ?></span><span><strong>Location</strong><a href="https://www.google.com/maps/search/?api=1&query=<?= $mapQuery ?>" target="_blank" rel="noopener"><?= e($SITE['address']) ?></a></span></li>
              <?php if ($SITE['phone']): ?><li><span class="f-icon"><?= icon('phone') ?></span><span><strong>Phone</strong><?php foreach (array_filter([$SITE['phone'], $SITE['phone2'] ?? '']) as $ph): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ph)) ?>"><?= e($ph) ?></a><?php endforeach; ?></span></li><?php endif; ?>
              <?php if ($SITE['email']): ?><li><span class="f-icon"><?= icon('mail') ?></span><span><strong>Email</strong><a href="mailto:<?= e($SITE['email']) ?>"><?= e($SITE['email']) ?></a></span></li><?php endif; ?>
              <?php if ($SITE['training_site']): ?><li><span class="f-icon"><?= icon('globe') ?></span><span><strong>Class schedules</strong><a href="<?= e($SITE['training_site']) ?>" rel="noopener"><?= e(parse_url($SITE['training_site'], PHP_URL_HOST)) ?></a></span></li><?php endif; ?>
            </ul>
            <?php if ($SITE['facebook'] || ($SITE['facebook_profile'] ?? '')): ?>
            <div class="fb-links">
              <?php if ($SITE['facebook']): ?><a class="btn btn-fb" href="<?= e($SITE['facebook']) ?>" target="_blank" rel="noopener"><?= icon('facebook') ?> Facebook page</a><?php endif; ?>
              <?php if ($SITE['facebook_profile'] ?? ''): ?><a class="btn btn-fb-outline" href="<?= e($SITE['facebook_profile']) ?>" target="_blank" rel="noopener"><?= icon('user') ?> Facebook profile</a><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($SITE['whatsapp']): ?><a class="btn btn-wa btn-block" href="https://wa.me/<?= e($SITE['whatsapp']) ?>" target="_blank" rel="noopener"><?= icon('chat') ?> Chat on WhatsApp</a><?php endif; ?>
          </div>
        </aside>
      </div>
    </section>

<?php page_footer(); ?>
