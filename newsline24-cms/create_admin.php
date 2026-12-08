<?php // Usage: php create_admin.php username 'password'
require __DIR__ . '/inc/bootstrap.php';
[$f, $u, $p] = $argv + [null, null, null];
if (!$u || !$p || strlen($p) < 10) exit("Usage: php create_admin.php username 'password-of-10+-chars'\n");
db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)')
    ->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
echo "Admin '$u' saved.\n";
