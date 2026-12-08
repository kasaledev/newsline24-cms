<?php require __DIR__ . '/../inc/bootstrap.php'; require_admin();
$id = (int)($_GET['id'] ?? 0);
$a = ['title'=>'','summary'=>'','body'=>'','category_id'=>'','author'=>'','source_url'=>'','image_url'=>'','is_lead'=>false,'status'=>'draft','published_at'=>null];
if ($id) { $r = db()->prepare('SELECT * FROM articles WHERE id = ?'); $r->execute([$id]); $a = $r->fetch(); if (!$a) exit('Story not found.'); }
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  $d = array_map('trim', array_intersect_key($_POST, array_flip(['title','summary','body','author','source_url'])));
  $d['category_id'] = (int)($_POST['category_id'] ?? 0); $lead = isset($_POST['is_lead']);
  $status = ($_POST['do'] ?? '') === 'publish' ? 'published' : 'draft'; $img = $a['image_url'];
  if (!empty($_FILES['image']['tmp_name'])) {
    $f = $_FILES['image'];
    $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? null;
    if ($f['error'] !== UPLOAD_ERR_OK || !$ext || $f['size'] > 4000000) $err = 'Image must be JPG, PNG or WebP, under 4 MB.';
    else { if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true); $n = bin2hex(random_bytes(8)) . ".$ext"; move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $n); $img = "/uploads/$n"; }
  }
  if (!$err && ($d['title'] === '' || $d['summary'] === '' || !$d['category_id'])) $err = 'Title, summary and section are required.';
  if (!$err && $d['source_url'] !== '' && !filter_var($d['source_url'], FILTER_VALIDATE_URL)) $err = 'Source link must be a full URL (https://…).';
  $a = array_merge($a, $d, ['is_lead' => $lead, 'image_url' => $img]);
  if (!$err) {
    $pdo = db(); $pdo->beginTransaction();
    if ($lead && $status === 'published') $pdo->exec('UPDATE articles SET is_lead = false');
    $pa = $status === 'published' ? ($a['published_at'] ?: date('Y-m-d H:i:s')) : $a['published_at'];
    $p = [$d['category_id'], $d['title'], $d['summary'], $d['body'], $d['author'] ?: null, $d['source_url'] ?: null, $img ?: null, $status, ($lead && $status === 'published') ? 1 : 0, $pa];
    if ($id) { $p[] = $id; $pdo->prepare('UPDATE articles SET category_id=?, title=?, summary=?, body=?, author=?, source_url=?, image_url=?, status=?, is_lead=?, published_at=? WHERE id=?')->execute($p); $nid = $id; }
    else {
      $slug = substr(slugify($d['title']), 0, 200); $x = $pdo->prepare('SELECT 1 FROM articles WHERE slug = ?'); $x->execute([$slug]);
      if ($x->fetch()) $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 5);
      $ins = $pdo->prepare('INSERT INTO articles (category_id, title, summary, body, author, source_url, image_url, status, is_lead, published_at, slug) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
      $ins->execute([...$p, $slug]); $nid = (int)$pdo->lastInsertId();
    }
    $pdo->commit(); flash($status === 'published' ? 'Story published.' : 'Draft saved.');
    header('Location: ' . ($status === 'published' ? 'index.php' : "edit.php?id=$nid")); exit;
  }
}
$cats = db()->query('SELECT id, name FROM categories ORDER BY sort_order')->fetchAll();
admin_head($id ? 'Edit story' : 'New story'); ?>
<?php if ($err): ?><div class="flash err" role="alert"><?= e($err) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" id="f" class="editor">
<input type="hidden" name="t" value="<?= csrf() ?>">
<div class="main card">
  <input class="title" name="title" value="<?= e($a['title']) ?>" placeholder="Headline" required maxlength="200" aria-label="Headline">
  <label>Summary <small id="cnt"></small><textarea name="summary" rows="3" maxlength="300" required placeholder="One or two sentences shown on cards and in search results"><?= e($a['summary']) ?></textarea></label>
  <label>Story<textarea name="body" rows="16" placeholder="Write the full story. Leave a blank line between paragraphs."><?= e($a['body']) ?></textarea></label>
</div>
<aside class="side">
  <div class="card sticky">
    <strong>Status: <span class="badge <?= e($a['status']) ?>"><?= e($a['status']) ?></span></strong>
    <button name="do" value="publish"><?= $a['status'] === 'published' ? 'Update story' : 'Publish now' ?></button>
    <button name="do" value="draft" class="alt"><?= $a['status'] === 'published' ? 'Move to drafts' : 'Save draft' ?></button>
    <label>Section<select name="category_id" required><option value="">Choose…</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)$a['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
    <label>Cover image<input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="img"></label>
    <img id="prev" class="prev" alt="" <?= $a['image_url'] ? 'src="' . e($a['image_url']) . '"' : 'hidden' ?>>
    <label>Author<input name="author" value="<?= e($a['author']) ?>"></label>
    <label>Source link<input name="source_url" value="<?= e($a['source_url']) ?>" placeholder="https://…"></label>
    <label class="chk"><input type="checkbox" name="is_lead" <?= $a['is_lead'] ? 'checked' : '' ?>> Make this the lead story</label>
  </div>
</aside></form>
<script>
const f=document.getElementById('f'),s=f.summary,c=document.getElementById('cnt');
const n=()=>c.textContent=s.value.length+'/300';n();s.oninput=n;
let dirty=false;f.oninput=()=>dirty=true;f.onsubmit=()=>dirty=false;onbeforeunload=e=>{if(dirty){e.preventDefault();return''}};
document.getElementById('img').onchange=e=>{const p=document.getElementById('prev'),x=e.target.files[0];if(x){p.src=URL.createObjectURL(x);p.hidden=false}};
</script>
<?php admin_foot();
