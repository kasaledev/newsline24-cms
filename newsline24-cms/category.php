<?php require __DIR__ . '/inc/site.php';
$r = db()->prepare('SELECT * FROM v_latest WHERE category_slug = ? ORDER BY published_at DESC LIMIT 30'); $r->execute([$_GET['c'] ?? '']); $rows = $r->fetchAll();
$n = db()->prepare('SELECT name FROM categories WHERE slug = ?'); $n->execute([$_GET['c'] ?? '']); $name = $n->fetchColumn();
if (!$name) http_response_code(404);
site_head(($name ?: 'Not found') . ' – Newsline24'); ?>
<h2 class="sec"><?= e($name ?: 'Section not found') ?></h2><div class="grid"><?php foreach ($rows as $a) echo card($a); ?></div>
<?php if (!$rows) echo '<p class="empty">Nothing published here yet.</p>'; site_foot();
