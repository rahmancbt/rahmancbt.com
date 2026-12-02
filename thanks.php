<?php
require_once __DIR__ . '/inc/layout.php';
page_header('Thank you', 'Your registration was received — MD Abdur Rahman Sumon will call you back with the next batch date, fee and schedule. For anything urgent, call or WhatsApp 01886-275274.', 'contact', ['noindex' => true]);
?>
    <section class="section">
      <div class="wrap narrow center-card reveal">
        <span class="big-check"><?= icon('check') ?></span>
        <h1>Thank you, your registration was received</h1>
        <?php if (!empty($_GET['again'])): ?><p class="lead">We already have a registration from this phone number today, so there is no need to send it again. We will contact you soon.</p><?php else: ?><p class="lead">I will contact you on the phone number or email you gave. If you need to add something, send the form again.</p><?php endif; ?>
        <p class="actions center"><a class="btn" href="/courses">Back to courses <?= icon('arrow') ?></a><a class="btn btn-outline" href="/">Home</a></p>
      </div>
    </section>
<?php page_footer(); ?>
