<?php
// Daily backup for a cPanel/Hostinger cron job:
//   php /home/USER/path/to/app/scripts/backup.php
// Keeps the newest 30 copies in data/backups/.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

$dir = ROOT . '/data/backups';
if (!is_dir($dir)) {
    mkdir($dir, 0750, true);
}
$file = $dir . '/app-' . date('Y-m-d_His') . '.db';
db()->exec('VACUUM INTO ' . db()->quote($file));
echo "Backup written: $file\n";

$all = glob($dir . '/app-*.db') ?: [];
sort($all);
foreach (array_slice($all, 0, max(0, count($all) - 30)) as $old) {
    unlink($old);
}
