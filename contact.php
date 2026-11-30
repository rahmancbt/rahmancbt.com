<?php
$title  = 'Register or contact';
$desc   = 'Register for a course or send a question to Rahman at CloudBridge Technologies.';
$active = 'contact';
require __DIR__ . '/includes/header.php';

$groups  = all_groups();
$courses = all_courses();
$chosen  = isset($_GET['course']) ? (string)$_GET['course'] : '';
$errors  = array(
    'name'   => 'Please enter your full name.',
    'phone'  => 'Please enter a valid phone or WhatsApp number.',
    'email'  => 'The email address does not look right. Check it or leave it empty.',
    'wait'   => 'You just sent a form. Please wait half a minute and try again.',
    'server' => 'The form could not be sent. Please try again in a few minutes.',
);
$err = isset($_GET['error']) && isset($errors[$_GET['error']]) ? $errors[$_GET['error']] : '';
?>
    <section class="page-banner">
      <div class="wrap">
        <h1>Register or ask a question</h1>
        <p>Fill in the form and I will contact you about the next batch, the fee and how to join.</p>
      </div>
    </section>

    <section class="section">
      <div class="wrap contact">
        <div>
<?php if ($err): ?>
          <p class="notice" role="alert"><?= h($err) ?></p>
<?php endif; ?>
          <form class="form" action="/register.php" method="post">
            <div class="field">
              <label for="name">Full name *</label>
              <input id="name" name="name" type="text" autocomplete="name" required maxlength="100">
            </div>
            <div class="field">
              <label for="phone">Phone or WhatsApp number *</label>
              <input id="phone" name="phone" type="tel" autocomplete="tel" required maxlength="30" inputmode="tel">
            </div>
            <div class="field">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" autocomplete="email" maxlength="120">
            </div>
            <div class="field">
              <label for="course">Course</label>
              <select id="course" name="course">
                <option value="">Choose a course</option>
<?php foreach ($groups as $g): ?>
                <optgroup label="<?= h($g['name']) ?>">
<?php foreach ($courses as $c) { if ($c['group'] === $g['slug']) { ?>
                  <option value="<?= h($c['slug']) ?>"<?= $chosen === $c['slug'] ? ' selected' : '' ?>><?= h($c['title']) ?></option>
<?php } } ?>
                </optgroup>
<?php endforeach; ?>
                <option value="not-sure"<?= $chosen === 'not-sure' ? ' selected' : '' ?>>Not sure yet</option>
              </select>
            </div>
            <div class="field">
              <label for="message">Message</label>
              <textarea id="message" name="message" rows="5" maxlength="2000"></textarea>
            </div>
            <div class="trap" aria-hidden="true">
              <label for="website">Leave this field empty</label>
              <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>
            <button class="btn btn-lg" type="submit">Send registration</button>
            <p class="small">Fields marked with an asterisk are required.</p>
          </form>
        </div>
        <aside class="side-box">
          <h2>Class details</h2>
          <p>Schedules, fees and enrolment for CloudBridge Technologies classes are also listed on the training site.</p>
          <p><a class="link" href="https://trainingcbt.com/">Visit trainingcbt.com</a></p>
          <h2>What happens next</h2>
          <p>I read every registration and contact you on the phone number or email you give.</p>
        </aside>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
