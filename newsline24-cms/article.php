<?php require __DIR__ . '/inc/site.php';
$r = db()->prepare("SELECT a.*, c.name category_name, c.slug category_slug FROM articles a JOIN categories c ON c.id = a.category_id WHERE a.slug = ? AND a.status = 'published'");
$r->execute([$_GET['s'] ?? '']); $a = $r->fetch();
if (!$a) { http_response_code(404); site_head('Not found'); echo '<p class="empty">Story not found.</p>'; site_foot(); exit; }
db()->prepare('INSERT INTO article_views (article_id) VALUES (?)')->execute([$a['id']]); db()->prepare('UPDATE articles SET view_count = view_count + 1 WHERE id = ?')->execute([$a['id']]);
$rel = db()->prepare('SELECT * FROM v_latest WHERE category_slug = ? AND id <> ? ORDER BY published_at DESC LIMIT 3'); $rel->execute([$a['category_slug'], $a['id']]);
site_head($a['title'] . ' – Newsline24', $a['summary']); ?>
<article class="story"><span class="tag"><?= e($a['category_name']) ?></span><h1><?= e($a['title']) ?></h1>
<p class="meta"><?= e($a['author'] ?: 'Newsline24 Desk') ?> · <?= date('j M Y, H:i', strtotime($a['published_at'])) ?></p>
<?php if ($a['image_url']): ?><img class="cover" src="<?= e($a['image_url']) ?>" alt=""><?php endif ?>
<p class="deck"><?= e($a['summary']) ?></p>
<?php $long = mb_strlen((string)$a['body']) >= 600; $k = 0;
foreach (preg_split('/\n\s*\n/', (string)$a['body']) as $p) if (trim($p) !== '') { echo '<p>' . nl2br(e(trim($p))) . '</p>'; if (++$k === 2 && $long) ad(ADSENSE_SLOT_ARTICLE ?: ADSENSE_SLOT); } ?>
<?php if ($a['source_url']): ?><p class="meta"><?= $long ? 'Source: ' : 'Read the full report at ' ?><a href="<?= e($a['source_url']) ?>" rel="noopener nofollow" target="_blank"><?= e(parse_url($a['source_url'], PHP_URL_HOST)) ?></a></p><?php endif ?></article>
<h2 class="sec">More in <?= e($a['category_name']) ?></h2><div class="grid"><?php foreach ($rel as $x) echo card($x); ?></div>
<?php site_foot($long);
