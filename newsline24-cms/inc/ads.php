<?php
function ad(string $slot): void {
  static $loaded = false;
  if (!ADSENSE_CLIENT || $slot === '') return; ?>
<aside class="ad" aria-label="Advertisement"><small>Advertisement</small>
<?php if (!$loaded): $loaded = true; ?><script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e(ADSENSE_CLIENT) ?>" crossorigin="anonymous"></script><?php endif ?>
<ins class="adsbygoogle" style="display:block" data-ad-client="<?= e(ADSENSE_CLIENT) ?>" data-ad-slot="<?= e($slot) ?>" data-ad-format="auto" data-full-width-responsive="true"></ins>
<script>(adsbygoogle = window.adsbygoogle || []).push({});</script></aside>
<?php }
