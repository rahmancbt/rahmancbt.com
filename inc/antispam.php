<?php
// Spam protection for the registration form. No third-party service and no
// visible CAPTCHA for normal visitors. Layers:
//   1. signed form token: the form must be loaded first, submitted after a few
//      seconds and before it expires
//   2. JavaScript check field (visitors without JavaScript answer a small sum)
//   3. honeypot field that only bots fill in
//   4. same-site check on the Origin / Referer header
//   5. rate limits per IP address
//   6. content rules: links, spam words, odd names, phone format
//   7. duplicate phone numbers within 24 hours are not saved twice
// Blocked attempts are logged to registrations/spam.log (outside public_html).

const SPAM_MIN_SECONDS   = 3;        // faster than this = bot
const SPAM_MAX_AGE       = 7200;     // form older than 2 hours must be reloaded
const SPAM_LIMIT_SHORT   = 5;        // submissions per IP ...
const SPAM_WINDOW_SHORT  = 600;      // ... per 10 minutes
const SPAM_LIMIT_DAY     = 20;       // submissions per IP per day
const SPAM_MAX_LINKS     = 1;        // links allowed in the message
const SPAM_WORDS = ['viagra', 'cialis', 'casino', 'porn', 'escort', 'loan offer', 'bitcoin', 'crypto investment',
                    'seo service', 'backlink', 'rank your website', 'web traffic', 'whatsapp marketing', 'telegram @'];

function spam_dir(): string
{
    $dir = dirname($_SERVER['DOCUMENT_ROOT'] ?? __DIR__) . '/registrations';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function spam_secret(): string
{
    $file = spam_dir() . '/.form-secret';
    $s = is_file($file) ? trim((string)@file_get_contents($file)) : '';
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        if (@file_put_contents($file, $s, LOCK_EX) === false) {
            // Not writable: fall back to a value unique to this install.
            $s = hash('sha256', __FILE__ . php_uname() . (filemtime(__FILE__) ?: ''));
        }
        @chmod($file, 0600);
    }
    return $s;
}

function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/')); }

// Token = time.a.b.nonce + signature. a and b are the numbers of the no-JS sum.
function spam_token(): array
{
    $a = random_int(2, 9);
    $b = random_int(1, 9);
    $payload = time() . '.' . $a . '.' . $b . '.' . bin2hex(random_bytes(6));
    $sig = hash_hmac('sha256', $payload, spam_secret());
    return ['token' => b64u($payload) . '.' . $sig, 'a' => $a, 'b' => $b, 'js' => substr(hash_hmac('sha256', 'js' . $payload, spam_secret()), 0, 16)];
}

function spam_read_token(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 2) return null;
    $payload = b64u_dec($parts[0]);
    if (!hash_equals(hash_hmac('sha256', $payload, spam_secret()), $parts[1])) return null;
    $p = explode('.', $payload);
    if (count($p) !== 4) return null;
    return ['time' => (int)$p[0], 'a' => (int)$p[1], 'b' => (int)$p[2], 'js' => substr(hash_hmac('sha256', 'js' . $payload, spam_secret()), 0, 16)];
}

// Hidden fields for the form. Call inside <form>.
function spam_fields(): string
{
    $t = spam_token();
    $h = '<input type="hidden" name="form_token" value="' . htmlspecialchars($t['token'], ENT_QUOTES) . '">'
       . '<input type="hidden" name="human" id="human" value="" data-v="' . htmlspecialchars($t['js'], ENT_QUOTES) . '">'
       . '<div class="trap" aria-hidden="true"><label for="website">Leave this field empty</label>'
       . '<input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>'
       . '<noscript><div class="field"><label for="human_answer">Spam check: what is ' . $t['a'] . ' + ' . $t['b'] . '? *</label>'
       . '<input id="human_answer" name="human_answer" type="text" inputmode="numeric" maxlength="3" required></div></noscript>'
       . '<script>(function(){var h=document.getElementById("human");if(!h)return;var f=h.form,done=false;'
       . 'function set(){if(!done){h.value=h.getAttribute("data-v");done=true;}}'
       . '["keydown","pointerdown","touchstart","focusin"].forEach(function(e){f.addEventListener(e,set,{once:true});});'
       . 'f.addEventListener("submit",set);})();</script>';
    return $h;
}

function spam_log(string $reason): void
{
    $line = date('Y-m-d H:i:s') . "\t" . ($_SERVER['REMOTE_ADDR'] ?? '-') . "\t" . $reason . "\t"
          . substr(preg_replace('/\s+/', ' ', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 120) . "\n";
    @file_put_contents(spam_dir() . '/spam.log', $line, FILE_APPEND | LOCK_EX);
}

// Returns null when the request looks human, otherwise a short reason.
function spam_check(array $post, string $name, string $phone, string $email, string $message): ?string
{
    // same-site request
    $host = strtolower((string)preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $hdr) {
        if (!empty($_SERVER[$hdr])) {
            $h = strtolower((string)parse_url($_SERVER[$hdr], PHP_URL_HOST));
            if ($h !== '' && $h !== $host && $h !== 'www.' . $host && 'www.' . $h !== $host) return 'foreign-origin';
            break;
        }
    }
    if (!empty($post['website'])) return 'honeypot';

    $t = spam_read_token((string)($post['form_token'] ?? ''));
    if (!$t) return 'bad-token';
    $age = time() - $t['time'];
    if ($age < SPAM_MIN_SECONDS) return 'too-fast';
    if ($age > SPAM_MAX_AGE) return 'expired';

    $human = (string)($post['human'] ?? '');
    $answer = trim((string)($post['human_answer'] ?? ''));
    if (!hash_equals($t['js'], $human) && $answer !== (string)($t['a'] + $t['b'])) return 'no-human-check';

    $all = $name . ' ' . $email . ' ' . $message;
    if (preg_match('~https?://|www\.|\.(com|ru|xyz|top|info)\b~i', $name)) return 'link-in-name';
    if (preg_match('/\d{3,}/', $name)) return 'digits-in-name';
    if (preg_match_all('~https?://|www\.~i', $message) > SPAM_MAX_LINKS) return 'too-many-links';
    if (preg_match('/<\s*(a|script|iframe)\b|\[url=|\[link=/i', $all)) return 'markup';
    $low = mb_strtolower($all);
    foreach (SPAM_WORDS as $w) {
        if (strpos($low, $w) !== false) return 'spam-word';
    }

    // Bangladesh numbers must be a valid mobile number; others 8-15 digits.
    $digits = preg_replace('/\D/', '', $phone);
    if (preg_match('/^(\+?880|0)1/', preg_replace('/[\s()-]/', '', $phone))) {
        if (!preg_match('/^(?:880)?0?1[3-9]\d{8}$/', $digits)) return 'bad-phone';
    } elseif (strlen($digits) < 8 || strlen($digits) > 15) {
        return 'bad-phone';
    }
    return null;
}

// Per-IP limits. Returns true when the visitor is over a limit.
function spam_rate_limited(): bool
{
    $file = spam_dir() . '/rate.json';
    $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '-') . spam_secret());
    $now = time();
    $fh = @fopen($file, 'c+');
    if (!$fh) return false;
    flock($fh, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fh), true) ?: [];
    foreach ($data as $k => $times) {
        $data[$k] = array_values(array_filter($times, fn($t) => $t > $now - 86400));
        if (!$data[$k]) unset($data[$k]);
    }
    $mine = $data[$ip] ?? [];
    $recent = count(array_filter($mine, fn($t) => $t > $now - SPAM_WINDOW_SHORT));
    $limited = $recent >= SPAM_LIMIT_SHORT || count($mine) >= SPAM_LIMIT_DAY;
    if (!$limited) {
        $mine[] = $now;
        $data[$ip] = $mine;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $limited;
}

// True if this phone number already registered in the last 24 hours.
function spam_duplicate(string $phone): bool
{
    $file = spam_dir() . '/recent-phones.json';
    $key = hash('sha256', preg_replace('/\D/', '', $phone) . spam_secret());
    $now = time();
    $fh = @fopen($file, 'c+');
    if (!$fh) return false;
    flock($fh, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fh), true) ?: [];
    $data = array_filter($data, fn($t) => $t > $now - 86400);
    $dup = isset($data[$key]);
    $data[$key] = $now;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $dup;
}
