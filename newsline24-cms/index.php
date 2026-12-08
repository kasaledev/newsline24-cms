<?php require __DIR__ . '/inc/site.php';
$latest = db()->query('SELECT * FROM v_latest ORDER BY published_at DESC LIMIT 7')->fetchAll();
$lead = db()->query('SELECT * FROM v_lead_story')->fetch() ?: ($latest[0] ?? null);
$most = db()->query('SELECT * FROM v_most_read ORDER BY views_7d DESC LIMIT 5')->fetchAll();
$secs = db()->query("SELECT name, slug FROM categories c WHERE EXISTS (SELECT 1 FROM articles a WHERE a.category_id = c.id AND a.status = 'published') ORDER BY sort_order LIMIT 6")->fetchAll();
site_head('Newsline24 – Latest news', 'Latest news from around the world');
if ($lead): ?>
<section class="hero"><a class="lead" href="/article.php?s=<?= e($lead['slug']) ?>">
  <?= $lead['image_url'] ? '<img src="' . e($lead['image_url']) . '" alt="">' : '<div class="ph"></div>' ?>
  <div class="t"><span class="tag"><?= e($lead['category_name']) ?></span><h1><?= e($lead['title']) ?></h1><p><?= e($lead['summary']) ?></p></div></a>
  <aside class="most"><h2>Most Read</h2><?php foreach ($most as $m): ?><a href="/article.php?s=<?= e($m['slug']) ?>"><?= e($m['title']) ?></a><?php endforeach ?></aside></section>
<h2 class="sec">Latest News</h2><div class="grid"><?php foreach (array_slice($latest, 0, 6) as $a) echo card($a); ?></div>
<?php foreach ($secs as $c): $r = db()->prepare('SELECT * FROM v_latest WHERE category_slug = ? ORDER BY published_at DESC LIMIT 4'); $r->execute([$c['slug']]); ?>
<h2 class="sec"><?= e($c['name']) ?> <a href="/category.php?c=<?= e($c['slug']) ?>">All →</a></h2><div class="grid g4"><?php foreach ($r as $a) echo card($a); ?></div>
<?php endforeach; else: ?><p class="empty">No stories published yet.</p><?php endif; site_foot();
