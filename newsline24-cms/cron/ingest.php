<?php // Run every 30 min:  */30 * * * * php /path/to/cron/ingest.php
require __DIR__ . '/../inc/ingest.php';
echo date('c') . ' imported ' . ingest_all() . " new drafts\n";
