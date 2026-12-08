<?php require __DIR__ . '/../inc/bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf(); $id = (int)($_POST['id'] ?? 0);
  if (($_POST['do'] ?? '') === 'delete') { db()->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]); flash('Story deleted.'); }
  else { db()->prepare("UPDATE articles SET published_at = CASE WHEN status <> 'published' THEN COALESCE(published_at, NOW()) ELSE published_at END,
        status = CASE WHEN status = 'published' THEN 'draft' ELSE 'published' END WHERE id = ?")->execute([$id]); flash('Status updated.'); }
  header('Location: index.php?' . ($_SERVER['QUERY_STRING'] ?? '')); exit;
}
$st = db()->query("SELECT coalesce(sum(status='published'),0) pub, coalesce(sum(status='draft'),0) dr, coalesce(sum(view_count),0) views FROM articles")->fetch();
$wk = db()->query("SELECT count(*) FROM article_views WHERE viewed_at > NOW() - INTERVAL 7 DAY")->fetchColumn();
$s = $_GET['s'] ?? ''; $q = trim($_GET['q'] ?? ''); $w = []; $a = [];
if (in_array($s, ['published', 'draft'], true)) { $w[] = 'a.status = ?'; $a[] = $s; }
if ($q !== '') { $w[] = 'a.title LIKE ?'; $a[] = "%$q%"; }
$sql = 'SELECT a.id, a.title, a.status, (a.external_id IS NOT NULL) imp, a.view_count, a.published_at, a.created_at, c.name cat FROM articles a JOIN categories c ON c.id = a.category_id'
     . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.created_at DESC LIMIT 100';
$rows = db()->prepare($sql); $rows->execute($a); $rows = $rows->fetchAll();
admin_head('Stories'); ?>
<section class="stats">
  <div class="card"><small>Published</small><strong><?= (int)$st['pub'] ?></strong></div>
  <div class="card"><small>Drafts</small><strong><?= (int)$st['dr'] ?></strong></div>
  <div class="card"><small>Views, 7 days</small><strong><?= number_format((int)$wk) ?></strong></div>
  <div class="card"><small>Views, all time</small><strong><?= number_format((int)$st['views']) ?></strong></div>
</section>
<form class="filters" method="get">
  <div class="tabs"><?php foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Drafts'] as $k => $l): ?><a href="?s=<?= $k ?>" class="<?= $s === $k ? 'on' : '' ?>"><?= $l ?></a><?php endforeach ?></div>
  <input type="hidden" name="s" value="<?= e($s) ?>"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search titles…" aria-label="Search titles">
</form>
<div class="card tablewrap"><table>
<thead><tr><th>Title</th><th>Section</th><th>Status</th><th>Views</th><th>Date</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><a href="edit.php?id=<?= $r['id'] ?>"><strong><?= e($r['title']) ?></strong></a> <?= $r['imp'] ? '<span class="badge">imported</span>' : '' ?></td><td><?= e($r['cat']) ?></td>
  <td><span class="badge <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= number_format((int)$r['view_count']) ?></td>
  <td><?= e(ago($r['published_at'] ?: $r['created_at'])) ?></td>
  <td class="act"><form method="post"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <button class="link" name="do" value="toggle"><?= $r['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
    <button class="link danger" name="do" value="delete" onclick="return confirm('Delete this story permanently?')">Delete</button></form></td>
</tr><?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">No stories yet. <a href="edit.php">Write your first one →</a></td></tr><?php endif ?>
</tbody></table></div>
<?php admin_foot();
