<?php require __DIR__ . '/bootstrap.php'; require __DIR__ . '/ads.php';
function site_head(string $t, string $desc = ''): void {
  $cats = db()->query('SELECT slug, name FROM categories WHERE in_nav ORDER BY sort_order LIMIT 8')->fetchAll(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($t) ?></title><meta name="description" content="<?= e($desc) ?>"><link rel="stylesheet" href="/assets/site.css"></head><body>
<header class="top"><div class="wrap"><a class="logo" href="/"><b>NL</b>Newsline24</a><span><?= date('l, j F Y') ?></span></div></header>
<nav class="nav"><div class="wrap"><a href="/">Home</a><?php foreach ($cats as $c): ?><a href="/category.php?c=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach ?></div></nav>
<main class="wrap"><?php }
function site_foot(bool $ads = true): void { if ($ads) ad(ADSENSE_SLOT); ?></main><footer><div class="wrap">© <?= date('Y') ?> Newsline24</div></footer></body></html><?php }
function card(array $a): string {
  $img = $a['image_url'] ? '<img loading="lazy" src="' . e($a['image_url']) . '" alt="">' : '<div class="ph"></div>';
  return '<a class="card" href="/article.php?s=' . e($a['slug']) . '">' . $img . '<div class="t"><span class="tag">' . e($a['category_name']) . '</span><h3>' . e($a['title']) . '</h3><small>' . ago($a['published_at']) . '</small></div></a>';
}
