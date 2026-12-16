<?php
declare(strict_types=1);

function gallery_valid_category(string $category): bool
{
    if ($category === '' || str_contains($category, "\0") || str_contains($category, '\\')) return false;
    if (str_starts_with($category, '/') || str_contains($category, '..')) return false;
    foreach (explode('/', $category) as $part) {
        if ($part === '' || $part === '.' || $part === '..') return false;
    }
    return true;
}

function gallery_sanitize_filename(string $filename): string
{
    $filename = basename(str_replace('\\', '/', $filename));
    $filename = str_replace("\0", '', $filename);
    $filename = preg_replace('/[^a-zA-Z0-9.\-_\x{0600}-\x{06FF}]/u', '_', $filename) ?? '';
    $filename = preg_replace('/\.{2,}/', '.', $filename) ?? '';
    $filename = preg_replace('/^\.+/', '', $filename) ?? '';
    if (u_strlen($filename) > 200) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $filename = u_substr($base, 0, 195) . ($ext !== '' ? '.' . $ext : '');
    }
    return $filename;
}

function gallery_base36(int $number): string
{
    return strtolower(base_convert((string)$number, 10, 36));
}

function gallery_generate_safe_filename(string $originalName): string
{
    global $config;
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $config['ALLOWED_EXTENSIONS'], true)) $ext = 'jpg';
    $base = gallery_sanitize_filename(pathinfo($originalName, PATHINFO_FILENAME));
    if ($base === '') $base = 'image';
    $unique = gallery_base36((int)floor(microtime(true) * 1000)) . substr(bin2hex(random_bytes(5)), 0, 8);
    return $base . '_' . $unique . '.' . $ext;
}

function gallery_ensure_upload_dir(string $category): string
{
    global $config;
    if (!gallery_valid_category($category)) throw new RuntimeException('معرف المجلد غير صالح.');
    $dir = $config['UPLOAD_DIR'] . '/' . $category;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('فشل في إنشاء مجلد الرفع.');
    }
    $htaccess = $dir . '/.htaccess';
    if (!is_file($htaccess)) {
        file_put_contents($htaccess, "<FilesMatch \"\\.(php|php\\.|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)\">\nRequire all denied\n</FilesMatch>\n");
    }
    return $dir;
}

function gallery_format_bytes(int|float $bytes, int $precision = 2): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0; $value = (float)$bytes;
    while ($value > 1024 && $i < count($units)-1) { $value /= 1024; $i++; }
    return (string)round($value, $precision) . ' ' . $units[$i];
}

function gallery_mime_from_extension(string $filename): string
{
    return match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        default => '',
    };
}

function gallery_get_images(string $category): array
{
    global $config;
    if (!gallery_valid_category($category)) return [];
    $dir = $config['UPLOAD_DIR'] . '/' . $category;
    if (!is_dir($dir)) return [];
    $images = [];
    foreach (scandir($dir) ?: [] as $filename) {
        if ($filename === '.' || $filename === '..' || str_starts_with($filename, '.')) continue;
        $path = $dir . '/' . $filename;
        if (!is_file($path)) continue;
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, $config['ALLOWED_EXTENSIONS'], true)) continue;
        $mime = gallery_mime_from_extension($filename);
        if (!isset($config['ALLOWED_TYPES'][$mime])) continue;
        $images[] = [
            'filename' => $filename,
            'path' => $path,
            'url' => $config['UPLOAD_URL'] . '/' . $category . '/' . rawurlencode($filename),
            'size' => filesize($path) ?: 0,
            'modified' => filemtime($path) ?: 0,
            'ext' => $ext,
            'mime' => $mime,
        ];
    }
    usort($images, fn($a,$b) => ($b['modified'] <=> $a['modified']));
    return $images;
}

function gallery_get_ordered_images(string $category): array
{
    global $config;
    $images = gallery_get_images($category);
    if (!$images) return [];
    $orderFile = $config['UPLOAD_DIR'] . '/' . $category . '/.order.json';
    $order = json_read_file($orderFile, []);
    if (!array_is_list($order)) return $images;
    $lookup = [];
    foreach ($images as $image) $lookup[$image['filename']] = $image;
    $ordered = [];
    foreach ($order as $filename) {
        if (isset($lookup[$filename])) { $ordered[] = $lookup[$filename]; unset($lookup[$filename]); }
    }
    foreach ($lookup as $image) $ordered[] = $image;
    return $ordered;
}

function gallery_get_all_categories(): array
{
    global $config;
    $categories = [];
    $walk = function(string $dir, string $base = '') use (&$walk, &$categories): void {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) ?: [] as $name) {
            if ($name === '.' || $name === '..' || str_starts_with($name, '.')) continue;
            $full = $dir . '/' . $name;
            if (!is_dir($full)) continue;
            $relative = $base !== '' ? $base . '/' . $name : $name;
            $categories[$relative] = true;
            $walk($full, $relative);
        }
    };
    $walk($config['UPLOAD_DIR']);
    // Only the fixed site sections are guaranteed. Service folders come from
    // the services list itself; the old template's sample services (letters,
    // events, ...) are no longer recreated on every dashboard visit.
    $defaults = ['hero','about','partners'];
    foreach ($defaults as $cat) { gallery_ensure_upload_dir($cat); $categories[$cat] = true; }
    $result = array_keys($categories); sort($result, SORT_STRING); return $result;
}

function gallery_get_category_stats(): array
{
    $stats = [];
    foreach (gallery_get_all_categories() as $category) {
        $images = gallery_get_images($category);
        $size = array_sum(array_column($images, 'size'));
        $stats[] = ['category'=>$category,'count'=>count($images),'total_size'=>$size,'size_formatted'=>gallery_format_bytes($size)];
    }
    return $stats;
}

function gallery_validate_uploaded_file(array $file): array
{
    global $config;
    $errors = [];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errors[] = 'حدث خطأ أثناء رفع الملف.';
        return $errors;
    }
    if (($file['size'] ?? 0) > $config['MAX_FILE_SIZE']) {
        $errors[] = 'حجم الملف (' . gallery_format_bytes((int)$file['size']) . ') يتجاوز الحد الأقصى المسموح به (' . gallery_format_bytes($config['MAX_FILE_SIZE']) . ').';
    }
    $extMime = gallery_mime_from_extension((string)($file['originalname'] ?? ''));
    $actualMime = '';
    if (is_file((string)($file['path'] ?? ''))) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $actualMime = (string)$finfo->file((string)$file['path']);
    }
    $browserMime = (string)($file['mimetype'] ?? '');
    if (!isset($config['ALLOWED_TYPES'][$actualMime]) && !isset($config['ALLOWED_TYPES'][$browserMime]) && !isset($config['ALLOWED_TYPES'][$extMime])) {
        $errors[] = 'نوع الملف غير مسموح به. الأنواع المسموحة: JPEG, PNG, GIF, WebP.';
    }
    return $errors;
}

function gallery_process_upload(array $file, string $category): array
{
    global $config;
    $errors = gallery_validate_uploaded_file($file);
    if ($errors) { if (is_file($file['path'] ?? '')) @unlink($file['path']); return ['success'=>false,'errors'=>$errors]; }
    try {
        $targetDir = gallery_ensure_upload_dir($category);
        $safeName = gallery_generate_safe_filename((string)$file['originalname']);
        $targetPath = $targetDir . '/' . $safeName;
        $moved = is_uploaded_file((string)$file['path'])
            ? move_uploaded_file((string)$file['path'], $targetPath)
            : @rename((string)$file['path'], $targetPath);
        if (!$moved) {
            $moved = @copy((string)$file['path'], $targetPath);
            if ($moved) @unlink((string)$file['path']);
        }
        if (!$moved || !is_file($targetPath)) throw new RuntimeException('فشل نقل الملف إلى مجلد الرفع.');
        @chmod($targetPath, 0644);
        return ['success'=>true,'filename'=>$safeName,'original'=>$file['originalname'],'url'=>$config['UPLOAD_URL'].'/'.$category.'/'.rawurlencode($safeName),'size'=>filesize($targetPath) ?: 0];
    } catch (Throwable $e) {
        return ['success'=>false,'errors'=>[$e->getMessage()]];
    }
}

function gallery_delete_image(string $category, string $filename): array
{
    global $config;
    if (!gallery_valid_category($category)) return ['success'=>false,'error'=>'مسار الملف غير صالح.'];
    $safe = gallery_sanitize_filename($filename);
    $dir = $config['UPLOAD_DIR'].'/'.$category;
    $path = $dir.'/'.$safe;
    if (!is_dir($dir) || !is_file($path)) return ['success'=>false,'error'=>'مسار الملف غير صالح.'];
    $realDir = realpath($dir); $realPath = realpath($path);
    if (!$realDir || !$realPath || !str_starts_with($realPath, $realDir . DIRECTORY_SEPARATOR)) return ['success'=>false,'error'=>'مسار الملف غير صالح.'];
    if (!@unlink($path)) return ['success'=>false,'error'=>'فشل في حذف الملف.'];
    $orderFile = $dir.'/.order.json';
    if (is_file($orderFile)) {
        $order = array_values(array_filter(json_read_file($orderFile, []), fn($n) => $n !== $safe));
        json_write_file($orderFile, $order);
    }
    return ['success'=>true,'message'=>'تم حذف الصورة بنجاح.'];
}

function gallery_rename_image(string $category, string $oldFilename, string $newFilename): array
{
    global $config;
    if (!gallery_valid_category($category)) return ['success'=>false,'error'=>'المجلد غير موجود.'];
    $old = gallery_sanitize_filename($oldFilename); $new = gallery_sanitize_filename($newFilename);
    $oldExt = strtolower(pathinfo($old, PATHINFO_EXTENSION)); $newExt = strtolower(pathinfo($new, PATHINFO_EXTENSION));
    if ($newExt === '' && $oldExt !== '') $new .= '.'.$oldExt;
    elseif ($newExt !== '' && !in_array($newExt, $config['ALLOWED_EXTENSIONS'], true)) $new = pathinfo($new, PATHINFO_FILENAME).'.'.$oldExt;
    $dir = $config['UPLOAD_DIR'].'/'.$category; $oldPath=$dir.'/'.$old; $newPath=$dir.'/'.$new;
    if (!is_dir($dir)) return ['success'=>false,'error'=>'المجلد غير موجود.'];
    if (!is_file($oldPath)) return ['success'=>false,'error'=>'الملف الأصلي غير موجود.'];
    if (is_file($newPath) && $old !== $new) return ['success'=>false,'error'=>'يوجد ملف بنفس الاسم الجديد.'];
    if (!@rename($oldPath,$newPath)) return ['success'=>false,'error'=>'فشل في إعادة تسمية الملف.'];
    $orderFile=$dir.'/.order.json';
    if (is_file($orderFile)) {
        $order=json_read_file($orderFile,[]); $idx=array_search($old,$order,true); if($idx!==false){$order[$idx]=$new;json_write_file($orderFile,$order);}
    }
    return ['success'=>true,'new_name'=>$new,'url'=>$config['UPLOAD_URL'].'/'.$category.'/'.rawurlencode($new),'message'=>'تم إعادة تسمية الملف بنجاح.'];
}

function gallery_save_order(string $category, array $filenames): array
{
    global $config;
    if (!gallery_valid_category($category)) return ['success'=>false,'error'=>'المجلد غير موجود.'];
    $dir=$config['UPLOAD_DIR'].'/'.$category; if(!is_dir($dir)) return ['success'=>false,'error'=>'المجلد غير موجود.'];
    $valid=[]; foreach($filenames as $name){$safe=gallery_sanitize_filename((string)$name);if(is_file($dir.'/'.$safe))$valid[]=$safe;}
    if (!json_write_file($dir.'/.order.json',$valid)) return ['success'=>false,'error'=>'فشل في حفظ الترتيب.'];
    return ['success'=>true,'message'=>'تم حفظ الترتيب بنجاح.'];
}

function gallery_create_category(string $categoryName): array
{
    global $config;
    $safe=preg_replace('~[^a-zA-Z0-9_/-]~','-',$categoryName) ?? '';
    $safe=trim($safe,'/');
    if($safe==='' || !gallery_valid_category($safe)) return ['success'=>false,'error'=>'اسم المجلد غير صالح.'];
    $dir=$config['UPLOAD_DIR'].'/'.$safe; if(is_dir($dir)) return ['success'=>false,'error'=>'المجلد موجود بالفعل.'];
    try { gallery_ensure_upload_dir($safe); return ['success'=>true,'category'=>$safe,'message'=>'تم إنشاء المجلد بنجاح.']; }
    catch(Throwable){ return ['success'=>false,'error'=>'فشل في إنشاء المجلد.']; }
}

function gallery_delete_category(string $category): array
{
    global $config;
    if (!gallery_valid_category($category)) return ['success'=>false,'error'=>'معرف المجلد غير صالح.'];
    $dir=$config['UPLOAD_DIR'].'/'.$category;
    if(!file_exists($dir)) return ['success'=>false,'error'=>'المجلد غير موجود.'];
    $root=realpath($config['UPLOAD_DIR']); $real=realpath($dir);
    if(!$root || !$real || $real===$root || !str_starts_with($real,$root.DIRECTORY_SEPARATOR)) return ['success'=>false,'error'=>'مسار المجلد غير صالح.'];
    if(!remove_tree($real)) return ['success'=>false,'error'=>'فشل في حذف المجلد.'];
    return ['success'=>true,'message'=>'تم حذف المجلد بنجاح.'];
}

/** Old sample-service folders that shipped with the original template. */
function gallery_legacy_service_categories(): array
{
    return ['services/aswar','services/cement-board','services/cladding','services/letters','services/events','services/advertising'];
}

function gallery_category_has_images(string $category): bool
{
    return count(gallery_get_images($category)) > 0;
}

/**
 * Removes the old template's sample-service folders when they are empty and
 * no current service uses them, so they stop showing up in the dashboard.
 */
function gallery_cleanup_legacy_categories(array $services): void
{
    global $config;
    $used = array_map(static fn(array $s): string => (string)($s['category'] ?? ''), $services);
    foreach (gallery_legacy_service_categories() as $category) {
        if (in_array($category, $used, true)) continue;
        $dir = $config['UPLOAD_DIR'] . '/' . $category;
        if (!is_dir($dir) || gallery_category_has_images($category)) continue;
        remove_tree($dir);
    }
}

/**
 * The folders shown in the dashboard: the fixed site sections, one folder
 * per real service (in the services order), then any other folder that
 * still holds images so nothing uploaded is ever hidden.
 *
 * @return array<int, array{category:string,label:string,type:string}>
 */
function gallery_dashboard_folders(array $services): array
{
    $folders = [
        ['category'=>'hero','label'=>'صور الواجهة الرئيسية (Hero)','type'=>'system'],
        ['category'=>'about','label'=>'صورة من نحن','type'=>'system'],
        ['category'=>'partners','label'=>'شعارات الشركاء','type'=>'system'],
    ];
    $seen = ['hero'=>true,'about'=>true,'partners'=>true];
    foreach ($services as $service) {
        $category = (string)($service['category'] ?? '');
        if ($category === '' || isset($seen[$category])) continue;
        $seen[$category] = true;
        $folders[] = ['category'=>$category,'label'=>'خدمة: ' . (string)($service['title'] ?? $category),'type'=>'service'];
    }
    foreach (gallery_get_all_categories() as $category) {
        if (isset($seen[$category]) || $category === 'services' || $category === 'branding') continue;
        if (str_starts_with($category, 'branding/') || str_starts_with($category, 'reviews/') || $category === 'reviews') continue;
        $isServiceFolder = str_starts_with($category, 'services/');
        // Orphan service folders are only listed while they still hold images.
        if ($isServiceFolder && !gallery_category_has_images($category)) continue;
        if (!$isServiceFolder && str_contains($category, '/') && !gallery_category_has_images($category)) continue;
        $seen[$category] = true;
        $folders[] = ['category'=>$category,'label'=>str_replace('-', ' ', str_replace('services/', 'مجلد قديم: ', $category)),'type'=>'other'];
    }
    return $folders;
}
