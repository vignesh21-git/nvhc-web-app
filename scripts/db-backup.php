<?php
/**
 * WAL-safe SQLite backup using the online backup API (consistent while the
 * server is running). Verifies the copy with PRAGMA integrity_check.
 * Usage: php scripts/db-backup.php [label]
 */
$root = dirname(__DIR__);
$src  = "$root/data/nvhc.sqlite";
$label = preg_replace('/[^a-z0-9-]/i', '', $argv[1] ?? 'manual');
@mkdir("$root/backups", 0700, true);
$dst = sprintf('%s/backups/nvhc-%s-%s.sqlite', $root, $label, gmdate('Ymd-His'));
$from = new SQLite3($src, SQLITE3_OPEN_READONLY);
$from->busyTimeout(5000);
$to = new SQLite3($dst);
if (!$from->backup($to)) { fwrite(STDERR, "Backup failed\n"); exit(1); }
// Make the copy self-contained: no -wal/-shm side files when it is opened later.
$to->exec('PRAGMA journal_mode=DELETE');
$to->close(); $from->close();
chmod($dst, 0600);
$chk = new SQLite3($dst, SQLITE3_OPEN_READONLY);
$ok = $chk->querySingle('PRAGMA integrity_check');
$posts = $chk->querySingle('SELECT COUNT(*) FROM wp_posts');
$live = (new SQLite3($src, SQLITE3_OPEN_READONLY))->querySingle('SELECT COUNT(*) FROM wp_posts');
echo "backup: $dst\nintegrity_check: $ok\nwp_posts rows: backup=$posts live=$live\n";
exit($ok === 'ok' && $posts === $live ? 0 : 1);
