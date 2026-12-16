<?php
declare(strict_types=1);

/*
 * Daily automatic backups.
 *
 * Once a day, at the end of the day (23:55 site time), the site checks
 * whether anything changed since the last saved backup: site texts, colours,
 * services, admins, reviews, images or assets. If something changed, a full
 * backup is saved inside the site (data/backups), named with the date and
 * time. If nothing changed that day, no backup is made.
 *
 * The check is triggered by a small background loop on Render/Docker
 * (docker-entrypoint.sh). On any other hosting, the same check also runs on
 * the first page visit after the scheduled time, and bin/daily-backup.php
 * can be called from a cron job.
 */

const AUTOBACKUP_HOUR = 23;
const AUTOBACKUP_MINUTE = 55;

function autobackup_timezone(): DateTimeZone
{
    $name = (string)(getenv('BACKUP_TIMEZONE') ?: 'Asia/Riyadh');
    try { return new DateTimeZone($name); } catch (Throwable) { return new DateTimeZone('Asia/Riyadh'); }
}

function autobackup_keep(): int
{
    $keep = (int)(getenv('BACKUP_KEEP') ?: 30);
    return max(1, min(365, $keep));
}

function autobackup_dir(): string
{
    return backup_root() . '/data/backups';
}

function autobackup_state_file(): string
{
    return autobackup_dir() . '/state.json';
}

function autobackup_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', autobackup_timezone());
}

/** The most recent day whose end-of-day check time has already passed. */
function autobackup_due_day(?DateTimeImmutable $now = null): string
{
    $now = $now ?? autobackup_now();
    $cutoff = $now->setTime(AUTOBACKUP_HOUR, AUTOBACKUP_MINUTE);
    return ($now >= $cutoff ? $now : $now->modify('-1 day'))->format('Y-m-d');
}

/**
 * A fingerprint of everything a backup contains. Visitor counters, the
 * activity log and rate-limit files are ignored, so page visits alone never
 * count as "something changed".
 */
function autobackup_fingerprint(): string
{
    $ignored = ['data/analytics.json', 'data/admin-actions.json', 'data/review-rate-limit.json'];
    $parts = [];
    foreach (backup_scope_files(false) as $file) {
        $rel = (string)$file['rel'];
        if (in_array($rel, $ignored, true)) continue;
        if (str_starts_with($rel, 'data/')) {
            // Small JSON files: compare the content itself.
            $parts[] = $rel . ':' . (string)@md5_file((string)$file['abs']);
        } else {
            $parts[] = $rel . ':' . (string)@filesize((string)$file['abs']) . ':' . (string)$file['mtime'];
        }
    }
    sort($parts, SORT_STRING);
    return md5(implode("\n", $parts));
}

function autobackup_read_state(): array
{
    return json_read_file(autobackup_state_file(), []);
}

function autobackup_write_state(array $state): void
{
    $dir = autobackup_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    json_write_file(autobackup_state_file(), $state);
}

/** Saves a full backup into data/backups. Returns the file name. */
function autobackup_create(string $kind = 'auto'): string
{
    $dir = autobackup_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('تعذر إنشاء مجلد النسخ الاحتياطية.');
    }
    $now = autobackup_now();
    $base = 'backup-' . $now->format('Y-m-d_H-i') . ($kind === 'manual' ? '-manual' : '');
    $name = $base . '.zyrobackup';
    for ($i = 2; is_file($dir . '/' . $name); $i++) $name = $base . '-' . $i . '.zyrobackup';

    $tmp = backup_export_temp();
    if (!@rename($tmp, $dir . '/' . $name)) {
        $copied = @copy($tmp, $dir . '/' . $name);
        @unlink($tmp);
        if (!$copied) throw new RuntimeException('تعذر حفظ النسخة الاحتياطية داخل الموقع.');
    }
    @chmod($dir . '/' . $name, 0644);
    autobackup_prune();
    return $name;
}

/** Keeps only the newest automatic backups. Manual backups are never removed here. */
function autobackup_prune(): void
{
    $auto = array_values(array_filter(autobackup_list(), static fn(array $b): bool => $b['kind'] === 'auto'));
    foreach (array_slice($auto, autobackup_keep()) as $old) {
        @unlink(autobackup_dir() . '/' . $old['name']);
    }
}

/**
 * The end-of-day check. Safe to call often: it does real work at most once
 * per day, and only one process can run it at a time.
 *
 * @return array{ran:bool, created:?string, reason:string}
 */
function autobackup_run_if_due(): array
{
    $dir = autobackup_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) return ['ran'=>false,'created'=>null,'reason'=>'no-dir'];

    $dueDay = autobackup_due_day();
    $state = autobackup_read_state();
    // Cheap exit for the common case, before taking the lock.
    if (($state['last_checked_day'] ?? '') === $dueDay) return ['ran'=>false,'created'=>null,'reason'=>'already-checked'];

    $lock = @fopen($dir . '/.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return ['ran'=>false,'created'=>null,'reason'=>'busy'];
    try {
        $state = autobackup_read_state();
        if (($state['last_checked_day'] ?? '') === $dueDay) return ['ran'=>false,'created'=>null,'reason'=>'already-checked'];

        $fingerprint = autobackup_fingerprint();
        if (!isset($state['last_fingerprint'])) {
            // First run after installation: remember the current state as the
            // starting point, so only real changes from now on trigger backups.
            autobackup_write_state(['last_checked_day'=>$dueDay,'last_fingerprint'=>$fingerprint,'installed_at'=>time()]);
            return ['ran'=>true,'created'=>null,'reason'=>'initialized'];
        }
        if ($fingerprint === $state['last_fingerprint']) {
            autobackup_write_state(['last_checked_day'=>$dueDay] + $state);
            return ['ran'=>true,'created'=>null,'reason'=>'no-changes'];
        }
        $name = autobackup_create('auto');
        autobackup_write_state(['last_checked_day'=>$dueDay,'last_fingerprint'=>$fingerprint,'last_backup'=>$name,'last_backup_at'=>time()] + $state);
        if (function_exists('racti_log_action')) racti_log_action('نسخة احتياطية يومية', '/backups/' . $name, 'تم حفظ نسخة احتياطية تلقائية لتغييرات اليوم.');
        return ['ran'=>true,'created'=>$name,'reason'=>'changes'];
    } catch (Throwable $e) {
        error_log('Daily backup failed: ' . $e->getMessage());
        return ['ran'=>false,'created'=>null,'reason'=>'error: ' . $e->getMessage()];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/** @return array<int, array{name:string,kind:string,size:int,created:int}> newest first */
function autobackup_list(): array
{
    $dir = autobackup_dir();
    if (!is_dir($dir)) return [];
    $items = [];
    foreach (glob($dir . '/backup-*.zyrobackup') ?: [] as $path) {
        $name = basename($path);
        if (!preg_match('/^backup-(\d{4})-(\d{2})-(\d{2})_(\d{2})-(\d{2})(-manual)?(?:-\d+)?\.zyrobackup$/', $name, $m)) continue;
        $created = (new DateTimeImmutable("{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}:{$m[5]}:00", autobackup_timezone()))->getTimestamp();
        $items[] = ['name'=>$name,'kind'=>!empty($m[6]) ? 'manual' : 'auto','size'=>(int)@filesize($path),'created'=>$created];
    }
    usort($items, static fn(array $a, array $b): int => [$b['created'], $b['name']] <=> [$a['created'], $a['name']]);
    return $items;
}

/** Resolves a stored backup name to its path, or null when invalid. */
function autobackup_path(string $name): ?string
{
    if (!preg_match('/^backup-[0-9_\-]+(?:-manual)?(?:-\d+)?\.zyrobackup$/', $name)) return null;
    $path = autobackup_dir() . '/' . $name;
    return is_file($path) ? $path : null;
}

/** Arabic label such as "الثلاثاء 16 ديسمبر 2026 — 11:55 م". */
function autobackup_label(int $timestamp): string
{
    $days = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
    $months = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
    $d = (new DateTimeImmutable('@' . $timestamp))->setTimezone(autobackup_timezone());
    $hour = (int)$d->format('G');
    $suffix = $hour >= 12 ? 'م' : 'ص';
    $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;
    return $days[(int)$d->format('w')] . ' ' . $d->format('j') . ' ' . $months[(int)$d->format('n') - 1] . ' ' . $d->format('Y')
        . ' — ' . $hour12 . ':' . $d->format('i') . ' ' . $suffix;
}
