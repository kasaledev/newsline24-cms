<?php require __DIR__ . '/../inc/bootstrap.php'; $err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  $r = db()->prepare('SELECT * FROM admins WHERE username = ?'); $r->execute([trim($_POST['u'] ?? '')]); $u = $r->fetch();
  if ($u && password_verify($_POST['p'] ?? '', $u['password_hash'])) { session_regenerate_id(true); $_SESSION['admin'] = $u['id']; header('Location: index.php'); exit; }
  usleep(500000); $err = 'Wrong username or password.';
} ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Log in · Newsline24 Admin</title><link rel="stylesheet" href="/assets/admin.css"></head>
<body class="login"><form method="post" class="card narrow"><h1><span class="brand"><b>NL</b></span> Admin log in</h1>
<?php if ($err): ?><div class="flash err" role="alert"><?= e($err) ?></div><?php endif; ?>
<input type="hidden" name="t" value="<?= csrf() ?>">
<label>Username<input name="u" autocomplete="username" required autofocus></label>
<label>Password<input type="password" name="p" autocomplete="current-password" required></label>
<button>Log in</button></form></body></html>
