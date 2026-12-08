<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
// Config via environment variables (or edit the fallbacks)
define('DB_DSN',  getenv('DB_DSN')  ?: 'mysql:host=localhost;dbname=newsline24-cms;charset=utf8mb4');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('ADSENSE_CLIENT', getenv('ADSENSE_CLIENT') ?: '');  // e.g. ca-pub-1234567890123456
define('ADSENSE_SLOT',   getenv('ADSENSE_SLOT')   ?: '');  // bottom-of-page unit
define('ADSENSE_SLOT_ARTICLE', getenv('ADSENSE_SLOT_ARTICLE') ?: '');  // in-article unit (falls back to ADSENSE_SLOT)  // e.g. 1234567890
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

function db(): PDO {
  static $p; return $p ??= new PDO(DB_DSN, DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function check_csrf(): void { if (!hash_equals($_SESSION['t'] ?? '', $_POST['t'] ?? '')) { http_response_code(400); exit('Invalid form token. Go back and retry.'); } }
function require_admin(): void { if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; } }
function slugify(string $s): string { $s = (string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s); $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $s), '-')); return $s ?: 'story'; }
function flash(?string $m = null): ?string { if ($m !== null) { $_SESSION['f'] = $m; return null; } $x = $_SESSION['f'] ?? null; unset($_SESSION['f']); return $x; }
function ago(?string $t): string { if (!$t) return ''; $d = time() - strtotime($t); return $d < 3600 ? max(1, intdiv($d, 60)) . 'm ago' : ($d < 86400 ? intdiv($d, 3600) . 'h ago' : intdiv($d, 86400) . 'd ago'); }

function admin_head(string $title): void { $f = flash(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · Newsline24 Admin</title><link rel="stylesheet" href="/assets/admin.css"></head><body>
<header class="bar"><a class="brand" href="index.php"><b>NL</b>Admin</a>
<nav><a href="index.php">Stories</a><a href="feeds.php">Feeds</a><a href="/" target="_blank" rel="noopener">View site ↗</a><a href="logout.php">Log out</a><a class="btn" href="edit.php">+ New story</a></nav></header>
<main class="wrap"><?php if ($f): ?><div class="flash" role="status"><?= e($f) ?></div><?php endif;
}
function admin_foot(): void { echo '</main></body></html>'; }
