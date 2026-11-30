<?php
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function load_json($file) {
    $path = __DIR__ . '/../data/' . $file;
    if (!is_file($path)) { return array(); }
    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : array();
}
function all_groups()  { static $g = null; if ($g === null) { $g = load_json('groups.json'); }  return $g; }
function all_courses() { static $c = null; if ($c === null) { $c = load_json('courses.json'); } return $c; }
function all_posts()   { static $p = null; if ($p === null) { $p = load_json('posts.json'); }   return $p; }

function find_by_slug($list, $slug) {
    foreach ($list as $item) { if (isset($item['slug']) && $item['slug'] === $slug) { return $item; } }
    return null;
}
function course_url($slug) { return '/course.php?c=' . rawurlencode($slug); }

function course_card($c, $group) {
    ob_start(); ?>
    <a class="card" href="<?= h(course_url($c['slug'])) ?>">
      <img src="/img/thumbs/<?= h($c['slug']) ?>.svg" alt="" width="400" height="240" loading="lazy">
      <span class="card-body">
        <span class="chip"><?= h($group['name']) ?></span>
        <span class="card-title"><?= h($c['title']) ?></span>
        <span class="card-text"><?= h($c['summary']) ?></span>
        <span class="card-more">View outline</span>
      </span>
    </a>
<?php
    return ob_get_clean();
}
