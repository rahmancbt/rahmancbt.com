<?php
require_once __DIR__ . '/inc/layout.php';
if (!headers_sent()) {
    http_response_code(404);
}
page_header('Page not found', 'This page could not be found. Browse the courses, training labs or contact page instead.', '', ['noindex' => true]);
?>
    <section class="section">
      <div class="wrap narrow center-card reveal">
        <span class="big-404">404</span>
        <h1>This page could not be found</h1>
        <p class="lead">The link may be old or mistyped. Try the courses list or go back to the home page.</p>
        <p class="actions center"><a class="btn" href="/courses">See courses <?= icon('arrow') ?></a><a class="btn btn-outline" href="/">Home</a></p>
      </div>
    </section>
<?php page_footer(); ?>
