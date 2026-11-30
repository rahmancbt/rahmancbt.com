<?php
// Receives the registration form from /contact.html.
// Saves each submission to a file outside public_html and emails a copy.

const NOTIFY_EMAIL = 'hello@rahmancbt.com';   // where registrations are emailed
const FROM_EMAIL   = 'no-reply@rahmancbt.com'; // must be an address on this domain

function go(string $url): void {
    header('Location: ' . $url, true, 303);
    exit;
}

function clean(string $v, int $max): string {
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    $v = trim($v);
    return mb_substr($v, 0, $max);
}

function csv_safe(string $v): string {
    // Stops spreadsheet programs from running a cell that starts with a formula character.
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('/contact.html');
}

// Bots fill hidden fields. Pretend it worked.
if (!empty($_POST['website'])) {
    go('/thanks.html');
}

$name    = clean((string)($_POST['name'] ?? ''), 100);
$phone   = clean((string)($_POST['phone'] ?? ''), 30);
$email   = clean((string)($_POST['email'] ?? ''), 120);
$course  = clean((string)($_POST['course'] ?? ''), 80);
$message = clean((string)($_POST['message'] ?? ''), 2000);

if (mb_strlen($name) < 2) {
    go('/contact.html?error=name');
}
if (!preg_match('/^[0-9+\-() ]{6,30}$/', $phone)) {
    go('/contact.html?error=phone');
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    go('/contact.html?error=email');
}
if (!preg_match('/^[a-z0-9-]*$/', $course)) {
    $course = '';
}

$base = dirname($_SERVER['DOCUMENT_ROOT']) . '/registrations';
if (!is_dir($base)) {
    @mkdir($base, 0700, true);
}

// One submission per visitor every 30 seconds.
$ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$lock = $base . '/last-' . md5($ip);
if (is_file($lock) && time() - filemtime($lock) < 30) {
    go('/contact.html?error=wait');
}
@touch($lock);

$saved = false;
$fh = @fopen($base . '/registrations.csv', 'ab');
if ($fh) {
    if (flock($fh, LOCK_EX)) {
        if (ftell($fh) === 0) {
            fputcsv($fh, ['time', 'name', 'phone', 'email', 'course', 'message']);
        }
        fputcsv($fh, [
            date('Y-m-d H:i:s'),
            csv_safe($name), csv_safe($phone), csv_safe($email), csv_safe($course), csv_safe($message),
        ]);
        fflush($fh);
        flock($fh, LOCK_UN);
        $saved = true;
    }
    fclose($fh);
}

$body = "New registration from rahmancbt.com\n\n"
      . "Name:    $name\n"
      . "Phone:   $phone\n"
      . "Email:   " . ($email !== '' ? $email : '(not given)') . "\n"
      . "Course:  " . ($course !== '' ? $course : '(not chosen)') . "\n\n"
      . "Message:\n" . ($message !== '' ? $message : '(none)') . "\n";

$headers  = "From: rahmancbt.com <" . FROM_EMAIL . ">\r\n";
if ($email !== '') {
    $headers .= "Reply-To: $email\r\n";
}
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$subject = '=?UTF-8?B?' . base64_encode('New registration: ' . $name) . '?=';
$mailed  = @mail(NOTIFY_EMAIL, $subject, $body, $headers);

if ($saved || $mailed) {
    go('/thanks.html');
}
go('/contact.html?error=server');
