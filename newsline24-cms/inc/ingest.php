<?php // Imports headline + short snippet + link from RSS/Atom feeds as DRAFTS. Never copies full text or images.
require_once __DIR__ . '/bootstrap.php';
function fetch_url(string $u): ?string {
  if (!preg_match('~^https?://~i', $u)) return null;
  $c = curl_init($u);
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => 12,
    CURLOPT_USERAGENT => 'Newsline24-FeedReader/1.0', CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 3000000]);
  $b = curl_exec($c); $ok = curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200; curl_close($c);
  return ($b !== false && $ok) ? (string)$b : null;
}
function clean(string $s, int $n): string {
  $s = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 1)) . '…' : $s;
}
function ingest_feed(array $f): int {
  $n = 0; $err = null; $body = fetch_url($f['feed_url']);
  libxml_use_internal_errors(true);
  $x = $body ? simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA) : false;
  if (!$x) $err = 'Could not fetch or parse feed';
  else {
    $items = isset($x->channel) ? $x->channel->item : $x->entry; $i = 0;
    $ins = db()->prepare("INSERT IGNORE INTO articles (category_id, source_id, slug, title, summary, source_url, status, external_id, published_at) VALUES (?,?,?,?,?,?, 'draft', ?, ?)");
    foreach ($items as $it) {
      if (++$i > 20) break;
      $title = clean((string)$it->title, 200); $link = (string)($it->link['href'] ?? '') ?: (string)$it->link;
      $guid = (string)($it->guid ?? '') ?: (string)($it->id ?? '') ?: $link;
      if ($title === '' || !preg_match('~^https?://~i', $link)) continue;
      $sum = clean((string)($it->description ?? $it->summary ?? ''), 280) ?: $title;
      $ts = strtotime((string)($it->pubDate ?? $it->published ?? $it->updated ?? ''));
      $ins->execute([$f['category_id'], $f['source_id'], substr(slugify($title), 0, 150) . '-' . substr(md5($guid), 0, 6), $title, $sum, $link, md5($guid), $ts ? date('Y-m-d H:i:s', $ts) : null]);
      $n += $ins->rowCount();
    }
  }
  db()->prepare('UPDATE feeds SET last_fetched_at = now(), last_error = ? WHERE id = ?')->execute([$err, $f['id']]);
  return $n;
}
function ingest_all(): int {
  $t = 0; foreach (db()->query('SELECT * FROM feeds WHERE active')->fetchAll() as $f) $t += ingest_feed($f); return $t;
}
