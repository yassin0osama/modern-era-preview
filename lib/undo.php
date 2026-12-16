<?php
declare(strict_types=1);

function undo_dir(): string { return backup_root() . '/data/undo'; }
function undo_cleanup(): void
{
    $dir = undo_dir();
    if (!is_dir($dir)) return;
    foreach (glob($dir . '/*.zyrobackup') ?: [] as $file) {
        if (time() - (int)@filemtime($file) > 30) @unlink($file);
    }
}
function undo_create_snapshot(): ?string
{
    undo_cleanup();
    $dir = undo_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) return null;
    try { $bytes = backup_build_payload(true); } catch (Throwable) { return null; }
    $token = bin2hex(random_bytes(12));
    if (file_put_contents($dir . '/' . $token . '.zyrobackup', $bytes, LOCK_EX) === false) return null;
    return $token;
}
function undo_restore(string $token): array
{
    if (!preg_match('/^[a-f0-9]{24}$/', $token)) return ['success'=>false,'error'=>'رمز التراجع غير صالح.'];
    $path = undo_dir() . '/' . $token . '.zyrobackup';
    if (!is_file($path)) return ['success'=>false,'error'=>'انتهت مهلة التراجع أو لم تعد النسخة متاحة.'];
    if (time() - (int)filemtime($path) > 15) { @unlink($path); return ['success'=>false,'error'=>'انتهت مهلة التراجع (15 ثانية).']; }
    $bytes = file_get_contents($path);
    if ($bytes === false) return ['success'=>false,'error'=>'تعذر قراءة نسخة التراجع.'];
    try { backup_restore_bytes($bytes, true); } catch (Throwable $e) { return ['success'=>false,'error'=>$e->getMessage()]; }
    foreach (glob(undo_dir() . '/*.zyrobackup') ?: [] as $file) @unlink($file);
    return ['success'=>true];
}
function undo_should_snapshot(string $path, string $method): bool
{
    if ($method !== 'POST' || !auth_is_authenticated()) return false;
    return in_array($path, [
        '/api/assets/upload','/api/upload','/api/delete','/api/rename','/api/save-order','/api/delete-category',
        '/api/content','/api/services','/api/services/rename','/api/services/delete','/api/admins','/api/admins/delete',
        '/api/create-category','/api/reviews/delete','/api/reviews/translation','/api/delete-many','/api/backup/restore',
        '/api/backups/restore','/api/settings','/api/admins/permissions'
    ], true);
}
