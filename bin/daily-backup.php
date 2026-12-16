<?php
// End-of-day backup check, for the background loop (docker-entrypoint.sh)
// or a cron job on other hosting, e.g. every 10 minutes:
//   */10 * * * * php /path/to/site/bin/daily-backup.php
// It saves a backup at most once a day, and only when something changed.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$_SERVER['REQUEST_METHOD'] = 'CLI';
$_SERVER['REQUEST_URI'] = '/__daily-backup';
$root = dirname(__DIR__);
require $root . '/config/config.php';
foreach (['common','archive','backup','gallery','admins','services','content','auth','racti','autobackup'] as $lib) {
    require_once $root . '/lib/' . $lib . '.php';
}
$result = autobackup_run_if_due();
if ($result['ran'] || str_starts_with($result['reason'], 'error')) {
    fwrite(STDOUT, date('c') . ' daily-backup: ' . $result['reason'] . ($result['created'] ? ' -> ' . $result['created'] : '') . PHP_EOL);
}
