<?php
declare(strict_types=1);

function assets_directory(): string
{
    global $config;
    return (string)$config['APP_ROOT'] . '/assets';
}

function assets_sanitize_filename(string $filename): string
{
    $filename = basename(str_replace('\\', '/', $filename));
    $filename = str_replace("\0", '', $filename);
    $filename = preg_replace('/[^a-zA-Z0-9.\-_\x{0600}-\x{06FF}]/u', '_', $filename) ?? '';
    $filename = preg_replace('/\.{2,}/', '.', $filename) ?? '';
    $filename = preg_replace('/^\.+/', '', $filename) ?? '';
    if (u_strlen($filename) > 180) {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $filename = u_substr($base, 0, 170) . ($ext !== '' ? '.' . $ext : '');
    }
    return $filename;
}

function assets_allowed_extensions(): array
{
    return ['jpg','jpeg','png','gif','webp','ico'];
}

function assets_mime_for_extension(string $extension): array
{
    return match (strtolower($extension)) {
        'jpg', 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'ico' => ['image/x-icon','image/vnd.microsoft.icon','application/octet-stream'],
        default => [],
    };
}

function assets_usage(string $filename): array
{
    $usage = [];
    $url = '/assets/' . $filename;
    if (function_exists('content_get_all')) {
        $content = content_get_all();
        if (content_value($content, 'site_logo_url') === $url) $usage[] = 'لوجو الموقع';
        if (content_value($content, 'site_favicon_url') === $url) $usage[] = 'Favicon الموقع';
        if (content_value($content, 'hero_art_url') === $url) $usage[] = 'صورة الـ Hero ثلاثية الأبعاد';
    }
    return array_values(array_unique($usage));
}

function assets_update_content_references(string $oldFilename, string $newFilename): array
{
    if (!function_exists('content_get_all') || !function_exists('content_update')) return ['success'=>true];
    $oldUrl = '/assets/' . $oldFilename;
    $newUrl = '/assets/' . $newFilename;
    $content = content_get_all();
    $updates = [];
    foreach (['site_logo_url','site_favicon_url','hero_art_url'] as $key) {
        if (content_value($content, $key) === $oldUrl) $updates[$key] = $newUrl;
    }
    if (!$updates) return ['success'=>true];
    return content_update($updates);
}

function assets_list(): array
{
    $dir = assets_directory();
    if (!is_dir($dir)) return [];
    $items = [];
    foreach (scandir($dir) ?: [] as $filename) {
        if ($filename === '.' || $filename === '..' || str_starts_with($filename, '.')) continue;
        $path = $dir . '/' . $filename;
        if (!is_file($path)) continue;
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, assets_allowed_extensions(), true)) continue;
        $usage = assets_usage($filename);
        $items[] = [
            'filename'=>$filename,
            'url'=>'/assets/' . rawurlencode($filename),
            'size'=>filesize($path) ?: 0,
            'size_formatted'=>gallery_format_bytes(filesize($path) ?: 0),
            'modified'=>filemtime($path) ?: 0,
            'ext'=>$ext,
            'usage'=>$usage,
            'protected'=>count($usage) > 0,
        ];
    }
    usort($items, static fn(array $a, array $b): int => strcasecmp((string)$a['filename'], (string)$b['filename']));
    return $items;
}

function assets_validate_upload(array $file, ?string $replacement = null): array
{
    global $config;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) return ['حدث خطأ أثناء رفع الصورة.'];
    if ((int)($file['size'] ?? 0) <= 0) return ['ملف الصورة فارغ.'];
    if ((int)($file['size'] ?? 0) > (int)$config['MAX_FILE_SIZE']) return ['حجم الصورة أكبر من الحد المسموح.'];

    $sourceExt = strtolower(pathinfo((string)($file['originalname'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($sourceExt, assets_allowed_extensions(), true)) return ['نوع الصورة غير مسموح. استخدم PNG أو JPG أو GIF أو WebP أو ICO.'];
    $path = (string)($file['path'] ?? '');
    if (!is_file($path)) return ['تعذر قراءة الصورة المرفوعة.'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $actualMime = strtolower((string)$finfo->file($path));
    if (!in_array($actualMime, assets_mime_for_extension($sourceExt), true)) return ['محتوى الملف لا يطابق امتداد الصورة.'];
    if ($sourceExt === 'ico') {
        $head = file_get_contents($path, false, null, 0, 4);
        if ($head !== "\x00\x00\x01\x00") return ['ملف ICO غير صالح.'];
    } elseif (@getimagesize($path) === false) {
        return ['ملف الصورة غير صالح أو تالف.'];
    }
    return [];
}

function assets_store_upload(array $file, ?string $replacement = null): array
{
    $replacement = $replacement !== null ? assets_sanitize_filename($replacement) : null;
    if ($replacement === '') $replacement = null;
    $errors = assets_validate_upload($file, $replacement);
    if ($errors) return ['success'=>false,'error'=>implode(' ', $errors)];

    $dir = assets_directory();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) return ['success'=>false,'error'=>'تعذر إنشاء مجلد Assets.'];
    $sourceFilename = assets_sanitize_filename((string)$file['originalname']);
    $sourceExt = strtolower(pathinfo($sourceFilename, PATHINFO_EXTENSION));
    $filename = $replacement ?? $sourceFilename;
    if ($replacement !== null) {
        $oldExt = strtolower(pathinfo($replacement, PATHINFO_EXTENSION));
        $sameJpegFamily = in_array($sourceExt, ['jpg','jpeg'], true) && in_array($oldExt, ['jpg','jpeg'], true);
        if ($sourceExt !== $oldExt && !$sameJpegFamily) {
            $filename = pathinfo($replacement, PATHINFO_FILENAME) . '.' . $sourceExt;
        }
    }
    if ($filename === '') return ['success'=>false,'error'=>'اسم الصورة غير صالح.'];
    $target = $dir . '/' . $filename;
    if ($replacement === null && is_file($target)) return ['success'=>false,'error'=>'يوجد ملف بنفس الاسم. استخدم زر الاستبدال أو غيّر اسم الصورة.'];
    $replacementPath = $replacement !== null ? $dir . '/' . $replacement : null;
    if ($replacementPath !== null && !is_file($replacementPath)) return ['success'=>false,'error'=>'الصورة المطلوب استبدالها غير موجودة.'];
    if ($replacement !== null && $filename !== $replacement && is_file($target)) {
        $base = pathinfo($replacement, PATHINFO_FILENAME);
        $counter = 2;
        do {
            $filename = $base . '-' . $counter . '.' . $sourceExt;
            $target = $dir . '/' . $filename;
            $counter++;
        } while (is_file($target));
    }

    $tempTarget = $dir . '/.' . $filename . '.tmp-' . bin2hex(random_bytes(4));
    $source = (string)$file['path'];
    $moved = is_uploaded_file($source) ? move_uploaded_file($source, $tempTarget) : @rename($source, $tempTarget);
    if (!$moved) {
        $moved = @copy($source, $tempTarget);
        if ($moved) @unlink($source);
    }
    if (!$moved || !is_file($tempTarget)) return ['success'=>false,'error'=>'تعذر حفظ الصورة داخل Assets.'];
    @chmod($tempTarget, 0644);
    if (!@rename($tempTarget, $target)) {
        @unlink($tempTarget);
        return ['success'=>false,'error'=>'تعذر استبدال صورة Assets.'];
    }
    if ($replacement !== null && $filename !== $replacement) {
        $updated = assets_update_content_references($replacement, $filename);
        if (!($updated['success'] ?? false)) {
            @unlink($target);
            return ['success'=>false,'error'=>$updated['error'] ?? 'تعذر تحديث رابط الصورة الجديدة داخل الموقع.'];
        }
        @unlink((string)$replacementPath);
    }
    clearstatcache(true, $target);
    return [
        'success'=>true,
        'filename'=>$filename,
        'url'=>'/assets/' . rawurlencode($filename),
        'size'=>filesize($target) ?: 0,
        'replaced'=>$replacement !== null,
    ];
}

function assets_delete(string $filename): array
{
    $safe = assets_sanitize_filename($filename);
    if ($safe === '' || $safe !== $filename) return ['success'=>false,'error'=>'اسم الملف غير صالح.'];
    $usage = assets_usage($safe);
    if ($usage) return ['success'=>false,'error'=>'لا يمكن حذف الصورة لأنها مستخدمة حاليًا: ' . implode('، ', $usage) . '. يمكنك استبدالها بدلًا من حذفها.'];
    $dir = assets_directory();
    $path = $dir . '/' . $safe;
    $realDir = realpath($dir);
    $realPath = realpath($path);
    if (!$realDir || !$realPath || !is_file($realPath) || !str_starts_with($realPath, $realDir . DIRECTORY_SEPARATOR)) {
        return ['success'=>false,'error'=>'ملف Assets غير موجود.'];
    }
    if (!@unlink($realPath)) return ['success'=>false,'error'=>'تعذر حذف الصورة.'];
    return ['success'=>true,'message'=>'تم حذف صورة Assets بنجاح.'];
}
