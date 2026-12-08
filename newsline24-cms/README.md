# Newsline24 CMS (PHP 8.1+ / MySQL 5.7+ or MariaDB 10.3+)
1. phpMyAdmin: select your database -> Import -> choose sql/newsline24_mysql.sql -> Go.
2. Edit inc/bootstrap.php (DB name, user, password) or set DB_DSN / DB_USER / DB_PASS env vars.
3. Upload the project to your web root (make uploads/ writable), open /setup.php, create your admin, then DELETE setup.php.
4. Dashboard: /admin/   Feeds: /admin/feeds.php   (cron optional: php cron/ingest.php every 30 min)
Ads: set ADSENSE_CLIENT, ADSENSE_SLOT, ADSENSE_SLOT_ARTICLE; put your publisher ID in ads.txt after approval.
