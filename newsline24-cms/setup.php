<?php // One-time: creates the first admin when none exists. DELETE this file afterwards.
require __DIR__ . '/inc/bootstrap.php'; $msg = '';
if ((int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) { http_response_code(403); exit('Setup already done. Delete setup.php from the server.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf(); $u = trim($_POST['u'] ?? ''); $p = $_POST['p'] ?? '';
  if ($u === '' || strlen($p) < 10) $msg = 'Enter a username and a password of 10+ characters.';
  else { db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
    exit('Admin created. Now DELETE setup.php from the server, then <a href="/admin/login.php">log in</a>.'); }
} ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup</title><link rel="stylesheet" href="/assets/admin.css"></head>
<body class="login"><form method="post" class="card narrow"><h1>Create admin account</h1>
<?php if ($msg): ?><div class="flash err"><?= e($msg) ?></div><?php endif ?><input type="hidden" name="t" value="<?= csrf() ?>">
<label>Username<input name="u" required autofocus></label><label>Password (10+ characters)<input type="password" name="p" required></label><button>Create admin</button></form></body></html>
