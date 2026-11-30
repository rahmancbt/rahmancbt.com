<?php
require_once __DIR__ . '/inc/layout.php';
page_header('Thank you', 'Your registration was received.', 'contact');
?>
    <section class="section">
      <div class="wrap narrow center-card reveal">
        <span class="big-check"><?= icon('check') ?></span>
        <h1>Thank you, your registration was received</h1>
        <p class="lead">I will contact you on the phone number or email you gave. If you need to add something, send the form again.</p>
        <p class="actions center"><a class="btn" href="/courses">Back to courses <?= icon('arrow') ?></a><a class="btn btn-outline" href="/">Home</a></p>
      </div>
    </section>
<?php page_footer(); ?>
