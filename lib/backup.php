<?php
declare(strict_types=1);

function backup_root(): string { global $config; return rtrim((string)$config['APP_ROOT'], DIRECTORY_SEPARATOR); }

function backup_scope_files(bool $forUndo = false): array
{
    $root = backup_root();
    $prefixes = ['data','uploads','assets'];
    $out = [];
    foreach ($prefixes as $prefix) {
        $dir = $root . DIRECTORY_SEPARATOR . $prefix;
        if (!is_dir($dir)) continue;
        foreach (archive_collect_files($dir, $prefix === 'data' ? ['undo'] : []) as $entry) {
            $rel = $prefix . '/' . $entry['rel'];
            if ($forUndo && in_array($rel, ['data/analytics.json','data/admin-actions.json'], true)) continue;
            $out[] = ['abs'=>$entry['abs'],'rel'=>$rel,'mtime'=>$entry['mtime']];
        }
    }
    return $out;
}

function backup_build_payload(bool $forUndo = false): string
{
    $entries = [];
    foreach (backup_scope_files($forUndo) as $file) {
        $bytes = file_get_contents($file['abs']);
        if ($bytes === false) continue;
        $entries[] = ['path'=>$file['rel'],'mtime'=>$file['mtime'],'data'=>base64_encode($bytes)];
    }
    $payload = json_encode([
        'format'=>'nasaq-backup-v1',
        'created_at'=>time(),
        'scope'=>$forUndo ? 'undo' : 'full',
        'files'=>$entries,
    ], JSON_UNESCAPED_SLASHES);
    if ($payload === false) throw new RuntimeException('تعذر تجهيز النسخة الاحتياطية.');
    $compressed = gzencode($payload, 6);
    if ($compressed === false) throw new RuntimeException('تعذر ضغط النسخة الاحتياطية.');
    return $compressed;
}

function backup_export_temp(): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'zyro_backup_');
    if ($tmp === false) throw new RuntimeException('تعذر إنشاء ملف النسخة الاحتياطية.');
    $out = @fopen($tmp, 'w+b');
    if (!$out) { @unlink($tmp); throw new RuntimeException('تعذر فتح ملف النسخة الاحتياطية للكتابة.'); }

    try {
        if (fwrite($out, "ZYROBACKUP1\n") === false) throw new RuntimeException('تعذر بدء كتابة النسخة الاحتياطية.');
        foreach (backup_scope_files(false) as $file) {
            $size = @filesize($file['abs']);
            if ($size === false) continue;
            $header = json_encode([
                'path'=>$file['rel'],
                'mtime'=>(int)$file['mtime'],
                'size'=>(int)$size,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($header === false || fwrite($out, $header . "\n") === false) throw new RuntimeException('تعذر كتابة بيانات أحد الملفات في النسخة الاحتياطية.');

            $in = @fopen($file['abs'], 'rb');
            if (!$in) throw new RuntimeException('تعذر قراءة أحد ملفات الموقع أثناء النسخ الاحتياطي.');
            try {
                $copied = stream_copy_to_stream($in, $out);
                if ($copied === false || $copied !== (int)$size) throw new RuntimeException('تعذر نسخ أحد ملفات الموقع بالكامل.');
            } finally {
                fclose($in);
            }
            if (fwrite($out, "\n") === false) throw new RuntimeException('تعذر إكمال النسخة الاحتياطية.');
        }
        if (fwrite($out, "{\"end\":true}\n") === false) throw new RuntimeException('تعذر إنهاء النسخة الاحتياطية.');
        fflush($out);
    } catch (Throwable $e) {
        fclose($out);
        @unlink($tmp);
        throw $e;
    }
    fclose($out);
    return $tmp;
}

function backup_stream_exact($in, $out, int $bytes): void
{
    $remaining = $bytes;
    while ($remaining > 0) {
        $chunk = fread($in, min(1024 * 1024, $remaining));
        if ($chunk === false || $chunk === '') throw new RuntimeException('ملف النسخة الاحتياطية ناقص أو تالف.');
        $written = fwrite($out, $chunk);
        if ($written === false || $written !== strlen($chunk)) throw new RuntimeException('تعذر تجهيز الملفات للاستعادة.');
        $remaining -= strlen($chunk);
    }
}

function backup_restore_streaming_file(string $source): void
{
    $in = @fopen($source, 'rb');
    if (!$in) throw new RuntimeException('تعذر قراءة ملف النسخة الاحتياطية.');
    $magic = fgets($in);
    if ($magic !== "ZYROBACKUP1\n") { fclose($in); throw new RuntimeException('صيغة النسخة الاحتياطية غير مدعومة.'); }

    $stageBase = tempnam(sys_get_temp_dir(), 'zyro_restore_');
    if ($stageBase === false) { fclose($in); throw new RuntimeException('تعذر تجهيز مساحة مؤقتة للاستعادة.'); }
    @unlink($stageBase);
    if (!@mkdir($stageBase, 0755, true) && !is_dir($stageBase)) { fclose($in); throw new RuntimeException('تعذر تجهيز مساحة مؤقتة للاستعادة.'); }

    $seenEnd = false;
    try {
        while (($line = fgets($in)) !== false) {
            $line = trim($line);
            if ($line === '') continue;
            $header = json_decode($line, true);
            if (!is_array($header)) throw new RuntimeException('بيانات النسخة الاحتياطية تالفة.');
            if (($header['end'] ?? false) === true) { $seenEnd = true; break; }

            $rel = backup_safe_rel((string)($header['path'] ?? ''));
            $size = (int)($header['size'] ?? -1);
            if ($size < 0 || $size > 2 * 1024 * 1024 * 1024) throw new RuntimeException('حجم ملف داخل النسخة غير صالح.');
            $target = $stageBase . '/' . $rel;
            $parent = dirname($target);
            if (!is_dir($parent) && !mkdir($parent, 0755, true) && !is_dir($parent)) throw new RuntimeException('تعذر تجهيز مجلد مؤقت أثناء الاستعادة.');
            $out = @fopen($target, 'w+b');
            if (!$out) throw new RuntimeException('تعذر تجهيز أحد الملفات للاستعادة.');
            try { backup_stream_exact($in, $out, $size); } finally { fclose($out); }
            $separator = fread($in, 1);
            if ($separator !== "\n") throw new RuntimeException('ملف النسخة الاحتياطية تالف.');
            if (!empty($header['mtime'])) @touch($target, (int)$header['mtime']);
        }
        if (!$seenEnd) throw new RuntimeException('ملف النسخة الاحتياطية غير مكتمل.');
        fclose($in);

        $root = backup_root();
        foreach (['uploads','assets'] as $dirName) {
            $dir = $root . '/' . $dirName;
            if (is_dir($dir)) remove_tree($dir);
            @mkdir($dir, 0755, true);
        }
        $dataDir = $root . '/data';
        @mkdir($dataDir, 0755, true);
        foreach (glob($dataDir . '/*.json') ?: [] as $file) @unlink($file);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($stageBase, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $info) {
            if (!$info->isFile()) continue;
            $rel = ltrim(str_replace('\\', '/', substr($info->getPathname(), strlen($stageBase))), '/');
            $rel = backup_safe_rel($rel);
            $target = $root . '/' . $rel;
            $parent = dirname($target);
            if (!is_dir($parent) && !mkdir($parent, 0755, true) && !is_dir($parent)) throw new RuntimeException('تعذر إنشاء مجلد أثناء الاستعادة.');
            if (!copy($info->getPathname(), $target)) throw new RuntimeException('تعذر استعادة أحد الملفات.');
            @touch($target, (int)$info->getMTime());
        }
        backup_sanitize_htaccess_files();
    } finally {
        if (is_resource($in)) fclose($in);
        if (is_dir($stageBase)) remove_tree($stageBase);
    }
}

function backup_safe_rel(string $rel): string
{
    $rel = str_replace(["\0", '\\'], ['', '/'], trim($rel));
    $rel = ltrim($rel, '/');
    if ($rel === '' || str_contains($rel, '..')) throw new RuntimeException('النسخة الاحتياطية تحتوي مسارًا غير صالح.');
    if (!str_starts_with($rel, 'data/') && !str_starts_with($rel, 'uploads/') && !str_starts_with($rel, 'assets/')) throw new RuntimeException('النسخة تحتوي ملفًا خارج النطاق المسموح.');
    return $rel;
}

function backup_restore_bytes(string $bytes, bool $forUndo = false): void
{
    $json = gzdecode($bytes);
    if ($json === false) throw new RuntimeException('ملف النسخة الاحتياطية غير صالح أو تالف.');
    $payload = json_decode($json, true);
    if (!is_array($payload) || ($payload['format'] ?? '') !== 'nasaq-backup-v1' || !is_array($payload['files'] ?? null)) throw new RuntimeException('صيغة النسخة الاحتياطية غير مدعومة.');
    $root = backup_root();

    // Clear mutable targets first. Undo intentionally preserves analytics/audit log.
    foreach (['uploads','assets'] as $dirName) {
        $dir = $root . '/' . $dirName;
        if (is_dir($dir)) remove_tree($dir);
        @mkdir($dir, 0755, true);
    }
    $dataDir = $root . '/data';
    @mkdir($dataDir, 0755, true);
    foreach (glob($dataDir . '/*.json') ?: [] as $file) {
        if ($forUndo && in_array(basename($file), ['analytics.json','admin-actions.json'], true)) continue;
        @unlink($file);
    }

    foreach ($payload['files'] as $entry) {
        if (!is_array($entry)) continue;
        $rel = backup_safe_rel((string)($entry['path'] ?? ''));
        if ($forUndo && in_array($rel, ['data/analytics.json','data/admin-actions.json'], true)) continue;
        $decoded = base64_decode((string)($entry['data'] ?? ''), true);
        if ($decoded === false) throw new RuntimeException('يوجد ملف تالف داخل النسخة الاحتياطية.');
        $target = $root . '/' . $rel;
        $parent = dirname($target);
        if (!is_dir($parent) && !mkdir($parent, 0755, true) && !is_dir($parent)) throw new RuntimeException('تعذر إنشاء مجلد أثناء الاستعادة.');
        if (file_put_contents($target, $decoded, LOCK_EX) === false) throw new RuntimeException('تعذر استعادة أحد الملفات.');
        if (!empty($entry['mtime'])) @touch($target, (int)$entry['mtime']);
    }
    backup_sanitize_htaccess_files();
}

function backup_restore_uploaded(array $file): void
{
    if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('فشل رفع ملف النسخة الاحتياطية. تأكد من أن حجم الملف مسموح به على الاستضافة.');
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 500 * 1024 * 1024) throw new RuntimeException('حجم ملف النسخة الاحتياطية غير صالح.');
    $name = strtolower((string)($file['name'] ?? ''));
    if ($name !== '' && !str_ends_with($name, '.zyrobackup')) throw new RuntimeException('اختر ملف نسخة احتياطية بامتداد .zyrobackup');
    backup_restore_streaming_file((string)$file['tmp_name']);
}

function backup_sanitize_htaccess_files(): void
{
    $root = backup_root();
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $info) {
        if (!$info->isFile() || $info->getFilename() !== '.htaccess') continue;
        $path = $info->getPathname(); $text = @file_get_contents($path); if ($text === false) continue;
        $lines = preg_split('/\R/', $text) ?: []; $clean = [];
        foreach ($lines as $line) if (strtolower(trim($line)) !== 'options -indexes') $clean[] = $line;
        @file_put_contents($path, rtrim(implode("\n", $clean)) . "\n", LOCK_EX);
    }
}
