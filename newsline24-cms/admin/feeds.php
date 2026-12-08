<?php require __DIR__ . '/../inc/ingest.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf(); $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
  if ($do === 'add') {
    $u = trim($_POST['feed_url'] ?? ''); $n = trim($_POST['name'] ?? ''); $c = (int)($_POST['category_id'] ?? 0);
    if (!preg_match('~^https?://~i', $u) || $n === '' || !$c) flash('Enter a name, a full http(s) feed URL and a section.');
    else {
      $s = db()->prepare('INSERT INTO sources (name, url) VALUES (?, ?) ON DUPLICATE KEY UPDATE url = VALUES(url), id = LAST_INSERT_ID(id)'); $s->execute([$n, $u]);
      db()->prepare('INSERT IGNORE INTO feeds (name, feed_url, source_id, category_id) VALUES (?,?,?,?)')->execute([$n, $u, db()->lastInsertId(), $c]);
      flash('Feed added. Click "Fetch now" to import.');
    }
  } elseif ($do === 'toggle') db()->prepare('UPDATE feeds SET active = NOT active WHERE id = ?')->execute([$id]);
  elseif ($do === 'delete') db()->prepare('DELETE FROM feeds WHERE id = ?')->execute([$id]);
  elseif ($do === 'fetch') flash('Imported ' . ingest_all() . ' new drafts. Review them under Stories → Drafts.');
  header('Location: feeds.php'); exit;
}
$feeds = db()->query('SELECT f.*, c.name cat FROM feeds f JOIN categories c ON c.id = f.category_id ORDER BY f.name')->fetchAll();
$cats = db()->query('SELECT id, name FROM categories ORDER BY sort_order')->fetchAll();
admin_head('Feeds'); ?>
<div class="card" style="margin-bottom:16px"><strong>Import from RSS/Atom feeds</strong>
<p style="color:var(--mute);margin:4px 0 12px">Only the headline, a short snippet and a link to the original are saved, as drafts for you to review. Check each publisher's feed terms before using it commercially.</p>
<form method="post" class="filters" style="margin:0"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="do" value="add">
<input name="name" placeholder="Source name" required style="width:180px"><input name="feed_url" type="url" placeholder="https://example.com/feed.xml" required style="width:300px">
<select name="category_id" required style="width:180px"><option value="">Section…</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach ?></select><button>Add feed</button></form></div>
<form method="post" style="margin-bottom:12px"><input type="hidden" name="t" value="<?= csrf() ?>"><button name="do" value="fetch">Fetch now</button></form>
<div class="card tablewrap"><table><thead><tr><th>Source</th><th>Section</th><th>Last fetched</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($feeds as $f): ?><tr><td><strong><?= e($f['name']) ?></strong><br><small style="color:var(--mute)"><?= e($f['feed_url']) ?></small></td><td><?= e($f['cat']) ?></td>
<td><?= $f['last_fetched_at'] ? e(ago($f['last_fetched_at'])) : 'Never' ?></td>
<td><span class="badge <?= $f['active'] && !$f['last_error'] ? 'published' : '' ?>"><?= $f['last_error'] ? e($f['last_error']) : ($f['active'] ? 'Active' : 'Paused') ?></span></td>
<td class="act"><form method="post"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= $f['id'] ?>">
<button class="link" name="do" value="toggle"><?= $f['active'] ? 'Pause' : 'Resume' ?></button><button class="link danger" name="do" value="delete" onclick="return confirm('Remove this feed?')">Remove</button></form></td></tr>
<?php endforeach; if (!$feeds): ?><tr><td colspan="5" class="empty">No feeds yet. Add one above.</td></tr><?php endif ?></tbody></table></div>
<?php admin_foot();
