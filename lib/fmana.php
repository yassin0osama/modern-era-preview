<?php
declare(strict_types=1);

function fmana_root(): string
{
    global $config;
    return rtrim((string)$config['APP_ROOT'], DIRECTORY_SEPARATOR);
}

function fmana_clean_relative(string $path): string
{
    $path = str_replace(["\0", '\\'], ['', '/'], trim($path));
    $path = ltrim($path, '/');
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') throw new RuntimeException('مسار غير مسموح.');
        $parts[] = $part;
    }
    return implode('/', $parts);
}

function fmana_abs_existing(string $relative): string
{
    $relative = fmana_clean_relative($relative);
    $root = fmana_root();
    $candidate = $relative === '' ? $root : $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $real = realpath($candidate);
    if ($real === false) throw new RuntimeException('الملف أو المجلد غير موجود.');
    $rootReal = realpath($root);
    if ($rootReal === false || ($real !== $rootReal && !str_starts_with($real, $rootReal . DIRECTORY_SEPARATOR))) {
        throw new RuntimeException('المسار خارج مجلد الاستضافة غير مسموح.');
    }
    return $real;
}

function fmana_abs_new(string $relative): string
{
    $relative = fmana_clean_relative($relative);
    if ($relative === '') throw new RuntimeException('لا يمكن استخدام جذر الاستضافة كاسم ملف.');
    $root = realpath(fmana_root());
    if ($root === false) throw new RuntimeException('تعذر تحديد جذر الاستضافة.');
    $candidate = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $parent = realpath(dirname($candidate));
    if ($parent === false || ($parent !== $root && !str_starts_with($parent, $root . DIRECTORY_SEPARATOR))) {
        throw new RuntimeException('المجلد الأب غير صالح.');
    }
    return $candidate;
}

function fmana_rel(string $absolute): string
{
    $root = realpath(fmana_root());
    $real = realpath($absolute);
    if ($root === false || $real === false) return '';
    return ltrim(str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($root))), '/');
}

function fmana_file_type(string $path): string
{
    if (is_dir($path)) return 'folder';
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $code = ['php','phtml','php3','php4','php5','php7','php8','html','htm','css','js','mjs','cjs','json','xml','svg','txt','md','ini','conf','config','env','htaccess','user.ini','sql','yml','yaml','csv','log','sh','bat','py','cpp','h','java','ts','tsx','jsx','vue'];
    return in_array($ext, $code, true) || basename($path) === '.htaccess' || basename($path) === '.env' ? 'text' : 'file';
}

function fmana_icon(string $path): string
{
    if (is_dir($path)) return 'folder';
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'php','phtml' => 'code',
        'html','htm' => 'html',
        'css' => 'css',
        'js','mjs','cjs','ts','tsx','jsx' => 'js',
        'json','xml','yml','yaml' => 'data',
        'jpg','jpeg','png','gif','webp','svg','ico' => 'image',
        'zip','rar','7z','gz','tar' => 'archive',
        'pdf' => 'pdf',
        default => 'file',
    };
}

function fmana_list(string $relative = ''): array
{
    $dir = fmana_abs_existing($relative);
    if (!is_dir($dir)) throw new RuntimeException('المسار ليس مجلدًا.');
    $items = [];
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        $items[] = [
            'name'=>$name,
            'path'=>fmana_rel($path),
            'type'=>fmana_file_type($path),
            'icon'=>fmana_icon($path),
            'size'=>is_file($path) ? (int)filesize($path) : null,
            'modified'=>(int)@filemtime($path),
            'writable'=>is_writable($path),
        ];
    }
    usort($items, static function(array $a, array $b): int {
        if ($a['type'] === 'folder' && $b['type'] !== 'folder') return -1;
        if ($a['type'] !== 'folder' && $b['type'] === 'folder') return 1;
        return strnatcasecmp($a['name'], $b['name']);
    });
    return $items;
}

function fmana_read(string $relative): array
{
    $path = fmana_abs_existing($relative);
    if (!is_file($path)) throw new RuntimeException('ليس ملفًا.');
    $size = (int)filesize($path);
    if ($size > 5 * 1024 * 1024) throw new RuntimeException('الملف أكبر من 5MB ولا يمكن فتحه في المحرر.');
    $content = file_get_contents($path);
    if ($content === false) throw new RuntimeException('تعذر قراءة الملف.');
    if (str_contains(substr($content, 0, 8192), "\0")) throw new RuntimeException('هذا الملف ثنائي ولا يمكن تحريره كنص.');
    return ['path'=>fmana_rel($path), 'name'=>basename($path), 'content'=>$content, 'size'=>$size];
}

function fmana_write(string $relative, string $content): void
{
    $path = fmana_abs_existing($relative);
    if (!is_file($path)) throw new RuntimeException('ليس ملفًا.');
    if (strlen($content) > 10 * 1024 * 1024) throw new RuntimeException('الملف أكبر من 10MB.');
    if (@file_put_contents($path, $content, LOCK_EX) === false) throw new RuntimeException('تعذر حفظ الملف. تحقق من صلاحيات الكتابة.');
}

function fmana_create_file(string $relative, string $content = ''): void
{
    $path = fmana_abs_new($relative);
    if (file_exists($path)) throw new RuntimeException('الملف موجود بالفعل.');
    if (strlen($content) > 10 * 1024 * 1024) throw new RuntimeException('الملف أكبر من 10MB.');
    if (@file_put_contents($path, $content, LOCK_EX) === false) throw new RuntimeException('تعذر إنشاء الملف.');
}

function fmana_mkdir(string $relative): void
{
    $path = fmana_abs_new($relative);
    if (file_exists($path)) throw new RuntimeException('المجلد موجود بالفعل.');
    if (!@mkdir($path, 0755, true)) throw new RuntimeException('تعذر إنشاء المجلد.');
}

function fmana_rename(string $old, string $new): void
{
    $oldPath = fmana_abs_existing($old);
    if ($oldPath === realpath(fmana_root())) throw new RuntimeException('لا يمكن إعادة تسمية جذر الاستضافة.');
    $newPath = fmana_abs_new($new);
    if (file_exists($newPath)) throw new RuntimeException('الاسم الجديد مستخدم بالفعل.');
    if (!@rename($oldPath, $newPath)) throw new RuntimeException('تعذر إعادة التسمية.');
}

function fmana_delete(string $relative): void
{
    $path = fmana_abs_existing($relative);
    if ($path === realpath(fmana_root())) throw new RuntimeException('لا يمكن حذف جذر الاستضافة.');
    if (!remove_tree($path)) throw new RuntimeException('تعذر حذف العنصر. تحقق من الصلاحيات.');
}

function fmana_upload(string $directory, array $files): array
{
    $dir = fmana_abs_existing($directory);
    if (!is_dir($dir)) throw new RuntimeException('المجلد المستهدف غير صالح.');
    $results = [];
    foreach ($files as $file) {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $name = basename((string)($file['name'] ?? ''));
        if ($error !== UPLOAD_ERR_OK) { $results[]=['name'=>$name,'ok'=>false,'error'=>'فشل الرفع.']; continue; }
        if ($name === '' || $name === '.' || $name === '..') { $results[]=['name'=>$name,'ok'=>false,'error'=>'اسم ملف غير صالح.']; continue; }
        if (str_contains($name, "\0") || str_contains($name, '/') || str_contains($name, '\\')) { $results[]=['name'=>$name,'ok'=>false,'error'=>'اسم ملف غير صالح.']; continue; }
        $target = $dir . DIRECTORY_SEPARATOR . $name;
        if (file_exists($target)) { $results[]=['name'=>$name,'ok'=>false,'error'=>'الملف موجود بالفعل.']; continue; }
        if (!@move_uploaded_file((string)$file['tmp_name'], $target)) { $results[]=['name'=>$name,'ok'=>false,'error'=>'تعذر حفظ الملف.']; continue; }
        @chmod($target, 0644);
        $results[]=['name'=>$name,'ok'=>true];
    }
    return $results;
}
