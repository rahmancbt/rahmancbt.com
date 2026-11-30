<?php
http_response_code(404);
$title  = 'Page not found';
$active = '';
require __DIR__ . '/includes/header.php';
?>
    <section class="page-banner">
      <div class="wrap">
        <h1>This page could not be found</h1>
        <p>The link may be old or mistyped. Try the courses list or go back to the home page.</p>
        <p class="actions"><a class="btn btn-light" href="/courses.php">See courses</a><a class="btn btn-ghost" href="/">Home</a></p>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
