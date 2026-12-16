<?php
declare(strict_types=1);

require __DIR__ . '/config/config.php';
require __DIR__ . '/lib/common.php';
require __DIR__ . '/lib/archive.php';
require __DIR__ . '/lib/backup.php';
require __DIR__ . '/lib/gallery.php';
require __DIR__ . '/lib/admins.php';
require __DIR__ . '/lib/services.php';
require __DIR__ . '/lib/content.php';
require __DIR__ . '/lib/theme.php';
require __DIR__ . '/lib/permissions.php';
require __DIR__ . '/lib/assets.php';
require __DIR__ . '/lib/reviews.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/fmana.php';
require __DIR__ . '/lib/racti.php';
require __DIR__ . '/lib/undo.php';
require __DIR__ . '/lib/analytics.php';
require __DIR__ . '/lib/autobackup.php';

auth_start_session();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: no-referrer');
header('X-DNS-Prefetch-Control: off');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

if (isset($_GET['lang']) && in_array(strtolower((string)$_GET['lang']), ['ar','en'], true) && content_english_enabled()) {
    setcookie('nasaq_lang', strtolower((string)$_GET['lang']), [
        'expires'=>time() + 31536000,
        'path'=>'/',
        'secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly'=>true,
        'samesite'=>'Lax',
    ]);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
if ($path !== '/') $path = rtrim($path, '/');

// End-of-day backup fallback for hosts without the background loop: the
// first page visit after the scheduled time runs the (once-a-day) check.
if ($method === 'GET' && !str_starts_with($path, '/api/') && !str_starts_with($path, '/theme-css/')) {
    autobackup_run_if_due();
}

if ($method === 'GET' && preg_match('#^/theme-css/([a-z0-9\-]+)\.css$#i', $path, $themeCssMatch)) {
    theme_serve_stylesheet($themeCssMatch[1]);
}

function route_is(string $route): bool
{
    global $path;
    return $path === $route;
}

function api_error(string $message, int $status = 400, array $extra = []): never
{
    json_response(['success'=>false,'error'=>$message] + $extra, $status);
}

function cleanup_temp_files(array $files): void
{
    foreach ($files as $file) {
        $tmp = (string)($file['path'] ?? '');
        if ($tmp !== '' && is_file($tmp)) @unlink($tmp);
    }
}

// ─────────────────────────────────────────────
// Public pages
// ─────────────────────────────────────────────
if ($method === 'GET' && route_is('/')) {
    analytics_track_view('/');
    $language = content_current_language();
    $heroImages = gallery_get_ordered_images('hero');
    $aboutImages = gallery_get_ordered_images('about');
    $partnerImages = gallery_get_ordered_images('partners');
    $serviceCards = [];
    foreach (services_get_all() as $idx => $service) {
        $slug = (string)($service['slug'] ?? '');
        $category = (string)($service['category'] ?? ('services/' . $slug));
        $serviceImages = gallery_get_ordered_images($category);
        $serviceCards[] = [
            'num'=>str_pad((string)($idx+1),2,'0',STR_PAD_LEFT),
            'title'=>service_text($service, 'title', $language),
            'desc'=>service_text($service, 'desc', $language),
            'link'=>'/service/' . $slug,
            // The first image in the saved gallery order is the service cover.
            'first_image'=>$serviceImages[0]['url'] ?? '',
        ];
    }
    render_view('index', [
        'heroImages'=>$heroImages,
        'aboutImages'=>$aboutImages,
        'partnerImages'=>$partnerImages,
        'services'=>$serviceCards,
        'reviews'=>reviews_get_all(),
        'content'=>content_get_all(),
        'year'=>(int)date('Y'),
    ]);
    exit;
}

if ($method === 'GET' && preg_match('#^/service/([^/]+)$#u', $path, $matches)) {
    analytics_track_view($path);
    $service = services_get_by_slug($matches[1]);
    if (!$service) {
        http_response_code(404);
        render_view('service-not-found', ['content'=>content_get_all(),'year'=>(int)date('Y')]);
        exit;
    }
    render_view('service', [
        'service'=>$service,
        'galleryImages'=>gallery_get_ordered_images((string)$service['category']),
        'content'=>content_get_all(),
        'year'=>(int)date('Y'),
    ]);
    exit;
}

$legacyMap = [
    'service-advertising'=>'advertising',
    'service-aswar'=>'aswar',
    'service-cement-board'=>'cement-board',
    'service-cladding'=>'cladding',
    'service-events'=>'events',
    'service-letters'=>'letters',
];
if ($method === 'GET' && preg_match('#^/(service-(?:advertising|aswar|cement-board|cladding|events|letters))(?:\.php)?$#', $path, $matches)) {
    redirect_to('/service/' . $legacyMap[$matches[1]], 301);
}

// ─────────────────────────────────────────────
// Admin pages
// ─────────────────────────────────────────────
if ($method === 'GET' && route_is('/admin/login')) {
    if (auth_is_authenticated()) redirect_to('/admin/dashboard');
    render_view('login', ['error'=>'','username'=>'','content'=>content_get_all()]);
    exit;
}

if ($method === 'POST' && route_is('/admin/login')) {
    if (auth_is_authenticated()) redirect_to('/admin/dashboard');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        render_view('login', ['error'=>'يرجى إدخال اسم المستخدم وكلمة المرور.','username'=>$username,'content'=>content_get_all()]);
        exit;
    }
    $result = auth_login($username, $password);
    if (($result['success'] ?? false) === true) { racti_log_action('تسجيل الدخول', '/admin', 'تم تسجيل دخول الأدمن إلى لوحة التحكم.'); redirect_to('/admin/dashboard'); }
    $error = (string)($result['error'] ?? 'فشل تسجيل الدخول.');
    if (isset($result['remaining_attempts']) && $result['remaining_attempts'] > 0) {
        $error .= ' (محاولات متبقية: ' . $result['remaining_attempts'] . ')';
    }
    render_view('login', ['error'=>$error,'username'=>$username,'content'=>content_get_all()]);
    exit;
}

if ($method === 'GET' && route_is('/admin/logout')) {
    racti_log_action('تسجيل الخروج', '/admin', 'تم تسجيل خروج الأدمن من لوحة التحكم.');
    auth_logout();
    redirect_to('/admin/login');
}

if ($method === 'GET' && route_is('/admin/dashboard')) {
    auth_require();
    $user = auth_current_user();
    $servicesList = services_get_all();
    gallery_cleanup_legacy_categories($servicesList);
    $folders = gallery_dashboard_folders($servicesList);
    // Each admin only sees the folders their permissions cover.
    $folders = array_values(array_filter($folders, fn($f) => auth_can(...permissions_for_category((string)$f['category']))));
    $categories = array_column($folders, 'category');
    $allStats = gallery_get_category_stats();
    $stats = array_values(array_filter($allStats, fn($s) => in_array((string)($s['category'] ?? ''), $categories, true)));
    $totalImages = array_sum(array_column($stats, 'count'));
    $totalSize = gallery_format_bytes(array_sum(array_column($stats, 'total_size')));
    $requestedCategory = trim((string)($_GET['category'] ?? ''));
    $currentCategory = in_array($requestedCategory, $categories, true) ? $requestedCategory : ($categories[0] ?? '');
    $currentImages = $currentCategory !== '' ? gallery_get_ordered_images($currentCategory) : [];
    $currentFolderLabel = $currentCategory;
    foreach ($folders as $folder) if ($folder['category'] === $currentCategory) { $currentFolderLabel = $folder['label']; break; }
    render_view('dashboard', [
        'user'=>$user,
        'permissions'=>auth_current_permissions(),
        'folders'=>$folders,
        'categories'=>$categories,
        'stats'=>$stats,
        'totalImages'=>$totalImages,
        'totalSize'=>$totalSize,
        'currentCategory'=>$currentCategory,
        'currentFolderLabel'=>$currentFolderLabel,
        'currentImages'=>$currentImages,
        'servicesList'=>$servicesList,
        'adminsList'=>auth_can('admins') ? admins_list() : [],
        'reviewsList'=>auth_can('reviews', 'stats') ? reviews_get_all() : [],
        'assetsList'=>auth_can('assets') ? assets_list() : [],
        'content'=>content_get_all(),
        'englishEnabled'=>content_english_enabled(),
        'config'=>$config,
        'analytics'=>auth_can('stats') ? analytics_summary() : [],
        'recentActions'=>auth_can('activity') ? racti_actions(8) : [],
        'storedBackups'=>auth_can('backup') ? autobackup_list() : [],
        'backupState'=>auth_can('backup') ? autobackup_read_state() : [],
        'backupSettings'=>auth_can('backup') ? autobackup_settings() : ['enabled'=>true,'interval_days'=>1],
    ]);
    exit;
}

// ─────────────────────────────────────────────
// Private RACTI owner activity log
if (str_starts_with($path, '/racti') && auth_is_authenticated() && !auth_is_owner_current()) { http_response_code(403); echo 'Owner access only.'; exit; }
// ─────────────────────────────────────────────
if ($method === 'GET' && route_is('/racti')) {
    if (!racti_is_authenticated()) {
        render_view('racti', ['racti_error'=>'']);
        exit;
    }
    render_view('racti');
    exit;
}

if ($method === 'POST' && route_is('/racti')) {
    if (racti_is_authenticated()) redirect_to('/racti');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $result = racti_login($username, $password);
    if (($result['success'] ?? false) === true) redirect_to('/racti');
    render_view('racti', ['racti_error'=>(string)($result['error'] ?? 'فشل تسجيل الدخول.')]);
    exit;
}

if ($method === 'GET' && route_is('/racti/logout')) {
    racti_logout();
    redirect_to('/racti');
}

// ─────────────────────────────────────────────
// Private FMANA owner file manager
if (str_starts_with($path, '/fmana') && auth_is_authenticated() && !auth_is_owner_current()) { http_response_code(403); echo 'Owner access only.'; exit; }
// ─────────────────────────────────────────────
if ($method === 'GET' && route_is('/fmana')) {
    if (!fmana_is_authenticated()) {
        render_view('fmana', ['fmana_error'=>'']);
        exit;
    }
    render_view('fmana');
    exit;
}

if ($method === 'POST' && route_is('/fmana')) {
    if (fmana_is_authenticated()) redirect_to('/fmana');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $result = fmana_login($username, $password);
    if (($result['success'] ?? false) === true) redirect_to('/fmana');
    render_view('fmana', ['fmana_error'=>(string)($result['error'] ?? 'فشل تسجيل الدخول.')]);
    exit;
}

if ($method === 'GET' && route_is('/fmana/logout')) {
    fmana_logout();
    redirect_to('/fmana');
}

if (str_starts_with($path, '/fmana/api/')) {
    if (!fmana_is_authenticated()) json_response(['success'=>false,'error'=>'غير مصرح.'],401);
    $csrfHeader = (string)($_SERVER['HTTP_X_FMANA_CSRF'] ?? $_POST['csrf'] ?? $_GET['csrf'] ?? '');
    if (!fmana_check_csrf($csrfHeader)) json_response(['success'=>false,'error'=>'جلسة غير صالحة. أعد تحميل الصفحة.'],403);

    try {
        $sub = substr($path, strlen('/fmana/api/'));
        if ($method === 'GET' && $sub === 'list') {
            $items = fmana_list((string)($_GET['path'] ?? ''));
            json_response(['success'=>true,'items'=>$items]);
        }
        if ($method === 'GET' && $sub === 'read') {
            json_response(['success'=>true] + fmana_read((string)($_GET['path'] ?? '')));
        }
        if ($method === 'GET' && $sub === 'download') {
            $file = fmana_abs_existing((string)($_GET['path'] ?? ''));
            if (!is_file($file)) throw new RuntimeException('ليس ملفًا.');
            header('Content-Type: application/octet-stream');
            header('Content-Length: '.(string)filesize($file));
            header('Content-Disposition: attachment; filename="'.str_replace('"','',basename($file)).'"');
            readfile($file);
            exit;
        }
        if ($method === 'GET' && $sub === 'download-site-zip') {
            $zip = archive_create_zip(fmana_root(), ['data/undo']);
            header('Content-Type: application/zip');
            header('Content-Length: '.(string)filesize($zip));
            header('Content-Disposition: attachment; filename="website-backup-'.date('Ymd-His').'.zip"');
            readfile($zip); @unlink($zip); exit;
        }
        if ($method === 'POST' && $sub === 'write') {
            $data=request_data(); fmana_write((string)($data['path']??''),(string)($data['content']??''));
            json_response(['success'=>true]);
        }
        if ($method === 'POST' && $sub === 'create') {
            $data=request_data(); fmana_create_file((string)($data['path']??''),(string)($data['content']??''));
            json_response(['success'=>true]);
        }
        if ($method === 'POST' && $sub === 'mkdir') {
            $data=request_data(); fmana_mkdir((string)($data['path']??''));
            json_response(['success'=>true]);
        }
        if ($method === 'POST' && $sub === 'rename') {
            $data=request_data(); fmana_rename((string)($data['old_path']??''),(string)($data['new_path']??''));
            json_response(['success'=>true]);
        }
        if ($method === 'POST' && $sub === 'delete') {
            $data=request_data(); fmana_delete((string)($data['path']??''));
            json_response(['success'=>true]);
        }
        if ($method === 'POST' && $sub === 'upload') {
            $pathRel = (string)($_POST['path'] ?? '');
            $results=fmana_upload($pathRel,$_FILES['files'] ?? []);
            $uploaded=count(array_filter($results,fn($r)=>($r['ok']??false)));
            json_response(['success'=>$uploaded>0 || count($results)===0,'uploaded'=>$uploaded,'results'=>$results]);
        }
        json_response(['success'=>false,'error'=>'المسار غير موجود.'],404);
    } catch (Throwable $e) {
        json_response(['success'=>false,'error'=>$e->getMessage()],400);
    }
}

// ─────────────────────────────────────────────
// API
// ─────────────────────────────────────────────
if (str_starts_with($path, '/api/')) {
    if (undo_should_snapshot($path, $method)) {
        $GLOBALS['adminUndoToken'] = undo_create_snapshot();
    }
    if ($method === 'POST' && route_is('/api/assets/upload')) {
        auth_require_permission('assets');
        $files = normalize_uploaded_files('assets');
        if (!$files) api_error('لم يتم اختيار أي صور للرفع.');
        $replace = trim((string)($_POST['replace'] ?? ''));
        if ($replace !== '' && count($files) !== 1) api_error('يمكن استبدال صورة واحدة فقط في كل مرة.');
        $results = [];
        $successCount = 0;
        foreach ($files as $file) {
            $result = assets_store_upload($file, $replace !== '' ? $replace : null);
            if ($result['success'] ?? false) $successCount++;
            $results[] = ['original_name'=>$file['originalname'] ?? '', 'result'=>$result];
        }
        if ($successCount > 0) {
            racti_log_action('رفع Assets', '/assets', ($replace !== '' ? 'تم استبدال الصورة ' . $replace . '.' : 'تم رفع ' . $successCount . ' صورة.'));
            json_response([
                'success'=>true,
                'uploaded'=>$successCount,
                'failed'=>count($files) - $successCount,
                'results'=>$results,
                'message'=>$replace !== ''
                    ? 'تم استبدال صورة Assets بنجاح.'
                    : ('تم رفع ' . $successCount . ' صورة بنجاح' . (count($files) > $successCount ? ' وفشل ' . (count($files) - $successCount) : '') . '.'),
            ]);
        }
        $errors = [];
        foreach ($results as $entry) {
            $error = trim((string)($entry['result']['error'] ?? ''));
            if ($error !== '') $errors[$error] = true;
        }
        api_error(implode(' ', array_keys($errors)) ?: 'فشل رفع صور Assets.');
    }

    if ($method === 'POST' && route_is('/api/assets/delete')) {
        auth_require_permission('assets');
        api_error('حذف ملفات Assets غير متاح. يمكنك استبدال الصور أو تحميلها فقط.', 403);
    }

    if ($method === 'GET' && route_is('/api/get-images')) {
        $category = trim((string)($_GET['category'] ?? ''));
        $isAdmin = ($_GET['admin'] ?? '') === '1';
        if ($category === '') api_error('معرف المجلد (category) مطلوب.');
        if (!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        if ($isAdmin) auth_require_category_permission($category);
        $images = gallery_get_ordered_images($category);
        $mapped = [];
        foreach ($images as $image) {
            $data = [
                'filename'=>$image['filename'],
                'url'=>$image['url'],
                'alt'=>pathinfo((string)$image['filename'], PATHINFO_FILENAME),
            ];
            if ($isAdmin) {
                $data += [
                    'size'=>$image['size'],
                    'size_formatted'=>gallery_format_bytes((int)$image['size']),
                    'modified'=>$image['modified'],
                    'modified_date'=>date('Y-m-d H:i:s',(int)$image['modified']),
                    'ext'=>$image['ext'],
                    'mime'=>$image['mime'],
                ];
            }
            $mapped[] = $data;
        }
        json_response(['success'=>true,'category'=>$category,'count'=>count($mapped),'images'=>$mapped]);
    }

    if ($method === 'POST' && route_is('/api/upload')) {
        auth_require(true);
        $category = trim((string)($_POST['category'] ?? ''));
        if ($category === '') api_error('يجب اختيار المجلد المستهدف.');
        if (!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        auth_require_category_permission($category);
        $files = normalize_uploaded_files('files');
        if (!$files) api_error('لم يتم اختيار أي ملفات للرفع.');
        $replaceFile = !empty($_POST['replace']) ? gallery_sanitize_filename((string)$_POST['replace']) : null;
        $results=[]; $successCount=0; $errorCount=0;
        foreach ($files as $file) {
            $forUpload = $file;
            if ($replaceFile && count($files) === 1) $forUpload['originalname'] = $replaceFile;
            $result = gallery_process_upload($forUpload,$category);
            if (($result['success'] ?? false) === true) {
                $successCount++;
                if ($replaceFile && $replaceFile !== ($result['filename'] ?? '')) {
                    $oldFile = $config['UPLOAD_DIR'].'/'.$category.'/'.$replaceFile;
                    if (is_file($oldFile)) @unlink($oldFile);
                }
            } else $errorCount++;
            $results[]=['original_name'=>$file['originalname'],'result'=>$result];
        }
        if ($successCount > 0) {
            $message='تم رفع '.$successCount.' ملف'.($successCount>1?'ات':'').' بنجاح'.($errorCount>0?' وفشل '.$errorCount:'').'.';
            racti_log_action('رفع صور', '/uploads/' . $category, 'تم رفع ' . $successCount . ' ملف.');
            json_response(['success'=>true,'uploaded'=>$successCount,'failed'=>$errorCount,'results'=>$results,'category'=>$category,'message'=>$message]);
        }
        $errors=[];
        foreach($results as $entry) foreach(($entry['result']['errors'] ?? []) as $error) $errors[$error]=true;
        api_error(implode(' ',array_keys($errors)) ?: 'فشل رفع جميع الملفات.');
    }

    if ($method === 'POST' && route_is('/api/delete-many')) {
        auth_require(true); $data=request_data(); $category=trim((string)($data['category']??'')); $filenames=is_array($data['filenames']??null)?$data['filenames']:[];
        if($category===''||!$filenames) api_error('المجلد وقائمة الملفات مطلوبان.'); if(!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        auth_require_category_permission($category);
        $deleted=0; $errors=[]; foreach($filenames as $filename){$result=gallery_delete_image($category,(string)$filename); if($result['success']??false)$deleted++; else $errors[]=$result['error']??'فشل الحذف';}
        if($deleted>0){racti_log_action('حذف صور متعددة','/uploads/'.$category,'تم حذف '.$deleted.' صورة.');json_response(['success'=>true,'deleted'=>$deleted,'failed'=>count($filenames)-$deleted,'errors'=>$errors]);}
        api_error(implode(' ',array_unique($errors))?:'فشل حذف الصور.');
    }

    if ($method === 'POST' && route_is('/api/delete')) {
        auth_require(true); $data=request_data();
        $category=trim((string)($data['category']??'')); $filename=(string)($data['filename']??'');
        if($category===''||$filename==='') api_error('المجلد واسم الملف مطلوبان.');
        if(!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        auth_require_category_permission($category);
        $result=gallery_delete_image($category,$filename);
        if($result['success']??false) { racti_log_action('حذف صورة', '/uploads/' . $category . '/' . $filename, 'تم حذف الصورة بنجاح.'); json_response(['success'=>true]+$result); }
        api_error($result['error']??'فشل في حذف الملف.');
    }

    if ($method === 'POST' && route_is('/api/rename')) {
        auth_require(true); $data=request_data();
        $category=trim((string)($data['category']??''));$old=(string)($data['old_name']??'');$new=(string)($data['new_name']??'');
        if($category===''||$old===''||$new==='') api_error('جميع الحقول مطلوبة: المجلد، الاسم القديم، الاسم الجديد.');
        if(!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        auth_require_category_permission($category);
        $result=gallery_rename_image($category,$old,$new);
        if($result['success']??false) { racti_log_action('إعادة تسمية صورة', '/uploads/' . $category, $old . ' → ' . $new); json_response(['success'=>true]+$result); }
        api_error($result['error']??'فشل في إعادة تسمية الملف.');
    }

    if ($method === 'POST' && route_is('/api/save-order')) {
        auth_require(true);$data=request_data();$category=trim((string)($data['category']??''));$filenames=is_array($data['filenames']??null)?$data['filenames']:[];
        if($category==='')api_error('معرف المجلد مطلوب.');if(!$filenames)api_error('قائمة أسماء الملفات مطلوبة.');if(!gallery_valid_category($category))api_error('معرف المجلد غير صالح.',403);
        auth_require_category_permission($category);
        $result=gallery_save_order($category,$filenames);if($result['success']??false) { racti_log_action('تغيير ترتيب الصور', '/uploads/' . $category, 'تم حفظ ترتيب ' . count($filenames) . ' صورة.'); json_response(['success'=>true]+$result); }api_error($result['error']??'فشل في حفظ الترتيب.');
    }

    if ($method === 'POST' && route_is('/api/delete-category')) {
        auth_require(true);$data=request_data();$category=trim((string)($data['category']??''));
        if($category==='')api_error('معرف المجلد مطلوب.');if(in_array($category,['hero','about','partners','branding'],true)||str_starts_with($category,'branding/'))api_error('لا يمكن حذف هذا المجلد النظامي.',403);if(!gallery_valid_category($category))api_error('معرف المجلد غير صالح.',403);
        auth_require_category_permission($category);
        $related=null;foreach(services_get_all() as $s)if(($s['category']??'')===$category){$related=$s;break;}
        $result=$related?services_remove($related['slug']):gallery_delete_category($category);
        if($result['success']??false) { racti_log_action('حذف مجلد', '/uploads/' . $category, $related ? 'تم حذف الخدمة والمجلد المرتبط بها.' : 'تم حذف المجلد.'); json_response(['success'=>true,'message'=>$related?'تم حذف الخدمة والمجلد بنجاح.':($result['message']??'تم الحذف.')]); }api_error($result['error']??'فشل في حذف المجلد.');
    }

    if ($method === 'GET' && route_is('/api/content')) {
        auth_require_permission('content');
        json_response(['success'=>true,'content'=>content_get_all()]);
    }
    if ($method === 'POST' && route_is('/api/content')) {
        auth_require_permission('content');
        $data=request_data();
        // Site settings have their own endpoint and permission.
        foreach (content_settings_keys() as $settingKey) unset($data[$settingKey]);
        $result=content_update($data);
        if($result['success']??false) { racti_log_action('تعديل المحتوى', '/content', 'تم حفظ نصوص ومحتوى الموقع.'); json_response(['success'=>true,'content'=>$result['content']]); }
        api_error($result['error']??'فشل في حفظ النصوص.');
    }

    if ($method === 'GET' && route_is('/api/services')) {
        auth_require_permission('services');json_response(['success'=>true,'services'=>services_get_all()]);
    }
    if ($method === 'POST' && route_is('/api/services')) {
        auth_require_permission('services');$data=request_data();$result=services_create($data['title']??null,$data['desc']??'',$data['title_en']??'',$data['desc_en']??'');
        if($result['success']??false) { racti_log_action('إنشاء خدمة', '/services/' . ($result['service']['slug'] ?? ''), 'تم إنشاء خدمة جديدة.'); json_response(['success'=>true,'service'=>$result['service']]); }api_error($result['error']??'فشل في إنشاء الخدمة.');
    }
    if ($method === 'POST' && route_is('/api/services/rename')) {
        auth_require_permission('services');$data=request_data();if(empty($data['slug']))api_error('معرف الخدمة مطلوب.');$result=services_rename($data['slug'],$data['title']??null,$data['desc']??null,$data['title_en']??null,$data['desc_en']??null);
        if($result['success']??false) { racti_log_action('تعديل خدمة', '/services/' . ($data['slug'] ?? ''), 'تم تعديل بيانات الخدمة.'); json_response(['success'=>true,'service'=>$result['service']]); }api_error($result['error']??'فشل في تعديل الخدمة.');
    }
    if ($method === 'POST' && route_is('/api/services/delete')) {
        auth_require_permission('services');$data=request_data();if(empty($data['slug']))api_error('معرف الخدمة مطلوب.');$result=services_remove($data['slug']);if($result['success']??false) { racti_log_action('حذف خدمة', '/services/' . ($data['slug'] ?? ''), 'تم حذف الخدمة.'); json_response(['success'=>true]); }api_error($result['error']??'فشل في حذف الخدمة.');
    }

    if ($method === 'GET' && route_is('/api/admins')) {
        auth_require_permission('admins');json_response(['success'=>true,'admins'=>admins_list()]);
    }
    if ($method === 'POST' && route_is('/api/admins')) {
        auth_require_permission('admins');$data=request_data();$result=admins_create($data['username']??null,$data['password']??null,$data['permissions']??[]);if($result['success']??false) { racti_log_action('إنشاء مشرف', '/admins/' . ($result['username'] ?? ''), 'تم إنشاء حساب مشرف جديد.'); json_response(['success'=>true,'username'=>$result['username']]); }api_error($result['error']??'فشل في إنشاء المشرف.');
    }
    if ($method === 'POST' && route_is('/api/admins/permissions')) {
        auth_require_permission('admins');$data=request_data();$username=(string)($data['username']??'');$current=auth_current_user();
        if($current&&strcasecmp((string)($current['username']??''),$username)===0)api_error('لا يمكنك تعديل صلاحيات حسابك الحالي. اطلب ذلك من مشرف آخر.');
        $result=admins_set_permissions($username,$data['permissions']??[]);
        if($result['success']??false){ racti_log_action('تعديل صلاحيات مشرف','/admins/'.$username,'الصلاحيات: '.implode('، ',array_map(fn($p)=>permissions_catalog()[$p][0],$result['permissions']))); json_response(['success'=>true,'permissions'=>$result['permissions']]); }
        api_error($result['error']??'فشل في حفظ الصلاحيات.');
    }
    if ($method === 'POST' && route_is('/api/admins/delete')) {
        auth_require_permission('admins');$data=request_data();$username=(string)($data['username']??'');$current=auth_current_user();if($current&&($current['username']??'')===$username)api_error('لا يمكنك حذف حسابك الحالي أثناء تسجيل الدخول به.');$result=admins_remove($username);if($result['success']??false) { racti_log_action('حذف مشرف', '/admins/' . $username, 'تم حذف حساب المشرف.'); json_response(['success'=>true]); }api_error($result['error']??'فشل في حذف المشرف.');
    }

    if ($method === 'POST' && route_is('/api/create-category')) {
        auth_require(true);$data=request_data();$name=trim((string)($data['name']??''));if($name==='')api_error('اسم المجلد مطلوب.');auth_require_category_permission($name);$result=gallery_create_category($name);if($result['success']??false) { racti_log_action('إنشاء مجلد', '/uploads/' . $name, 'تم إنشاء مجلد جديد.'); json_response(['success'=>true]+$result); }api_error($result['error']??'فشل في إنشاء المجلد.');
    }

    if ($method === 'POST' && route_is('/api/reviews')) {
        $files=normalize_uploaded_files('images');
        if(reviews_is_rate_limited(client_ip())){cleanup_temp_files($files);api_error('تم إرسال آراء كثيرة من نفس الجهاز. حاول مرة أخرى بعد قليل.',429);}
        $result=reviews_create($_POST,$files);
        if(!($result['success']??false)){cleanup_temp_files($files);json_response(['success'=>false,'errors'=>$result['errors']??['فشل إرسال الرأي.']],400);}
        reviews_record_submission(client_ip());json_response(['success'=>true,'review'=>$result['review'],'message'=>'شكرًا لك! تم نشر رأيك بنجاح.']);
    }

    if ($method === 'POST' && route_is('/api/reviews/delete')) {
        auth_require_permission('reviews');$data=request_data();if(empty($data['id']))api_error('معرف الرأي مطلوب.');$result=reviews_remove($data['id']);if($result['success']??false) { racti_log_action('حذف رأي', '/reviews/' . ($data['id'] ?? ''), 'تم حذف رأي عميل.'); json_response(['success'=>true]); }api_error($result['error']??'فشل في حذف الرأي.');
    }

    if ($method === 'POST' && route_is('/api/reviews/auto-translate')) {
        auth_require_permission('reviews'); $data=request_data(); $result=reviews_auto_translate_text((string)($data['text']??''),(string)($data['target']??''));
        if($result['success']??false) json_response(['success'=>true,'text'=>$result['text']]);
        api_error($result['error']??'تعذر الترجمة.');
    }

    if ($method === 'POST' && route_is('/api/translate')) {
        auth_require_permission('content','services');
        $data=request_data(); $result=reviews_auto_translate_text((string)($data['text']??''),(string)($data['target']??'en'));
        if($result['success']??false) json_response(['success'=>true,'text'=>$result['text']]);
        api_error($result['error']??'تعذر الترجمة.');
    }

    if ($method === 'POST' && route_is('/api/settings')) {
        auth_require_permission('settings');
        $data=request_data(); $settings=[];
        foreach (content_settings_keys() as $settingKey) if (array_key_exists($settingKey,$data)) $settings[$settingKey]=$data[$settingKey];
        if(!$settings) api_error('لا توجد إعدادات للحفظ.');
        $result=content_update($settings);
        if($result['success']??false){ racti_log_action('تعديل إعدادات الموقع','/settings',content_english_enabled($result['content'])?'تم تفعيل اللغة الإنجليزية.':'تم جعل الموقع باللغة العربية فقط.'); json_response(['success'=>true]); }
        api_error($result['error']??'فشل حفظ الإعدادات.');
    }

    if ($method === 'POST' && route_is('/api/reviews/translation')) {
        auth_require_permission('reviews'); $data=request_data();
        $result=reviews_save_translation((string)($data['id']??''),(string)($data['language']??''),(string)($data['text']??''));
        if($result['success']??false){ racti_log_action('ترجمة رأي', '/reviews/' . ($data['id']??''), 'تم حفظ ترجمة رأي العميل.'); json_response(['success'=>true,'review'=>$result['review']]); }
        api_error($result['error']??'فشل حفظ الترجمة.');
    }

    if ($method === 'POST' && route_is('/api/analytics/click')) {
        $data=request_data(); analytics_track_click((string)($data['target']??''),(string)($data['page']??'')); json_response(['success'=>true]);
    }

    if ($method === 'GET' && route_is('/api/backup/export')) {
        auth_require_permission('backup'); $tmp=backup_export_temp();
        header('Content-Type: application/octet-stream'); header('Content-Length: '.(string)filesize($tmp));
        header('Content-Disposition: attachment; filename="zyro-backup-'.date('Ymd-His').'.zyrobackup"'); readfile($tmp); @unlink($tmp); exit;
    }

    if ($method === 'POST' && route_is('/api/backup/restore')) {
        auth_require_permission('backup'); if(empty($_FILES['backup'])) api_error('اختر ملف النسخة الاحتياطية.');
        try { backup_restore_uploaded($_FILES['backup']); racti_log_action('استعادة نسخة احتياطية','/backup','تمت استعادة إعدادات وملفات الموقع من نسخة احتياطية.'); json_response(['success'=>true,'message'=>'تمت استعادة النسخة الاحتياطية بنجاح.']); }
        catch(Throwable $e){ api_error($e->getMessage()); }
    }

    if ($method === 'GET' && route_is('/api/backups/download')) {
        auth_require_permission('backup');
        $file = autobackup_path((string)($_GET['name'] ?? ''));
        if (!$file) api_error('النسخة الاحتياطية غير موجودة.', 404);
        header('Content-Type: application/octet-stream'); header('Content-Length: '.(string)filesize($file));
        header('Content-Disposition: attachment; filename="'.basename($file).'"'); readfile($file); exit;
    }
    if ($method === 'POST' && route_is('/api/backups/settings')) {
        auth_require_permission('backup'); $data=request_data();
        $enabled = filter_var($data['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        try { $saved = autobackup_save_settings($enabled, (int)($data['interval_days'] ?? 1)); }
        catch (InvalidArgumentException $e) { api_error($e->getMessage()); }
        $labels = autobackup_interval_options();
        racti_log_action('إعدادات النسخ التلقائي','/backups', $saved['enabled'] ? 'تم تفعيل النسخ التلقائي: '.$labels[$saved['interval_days']].'.' : 'تم إيقاف النسخ التلقائي.');
        $next = autobackup_next_run_at();
        json_response(['success'=>true,'settings'=>$saved,'next_label'=>$next ? autobackup_label($next) : null]);
    }
    if ($method === 'POST' && route_is('/api/backups/create')) {
        auth_require_permission('backup');
        try { $name = autobackup_create('manual'); racti_log_action('نسخة احتياطية يدوية','/backups/'.$name,'تم حفظ نسخة احتياطية داخل الموقع.'); json_response(['success'=>true,'name'=>$name]); }
        catch (Throwable $e) { api_error($e->getMessage()); }
    }
    if ($method === 'POST' && route_is('/api/backups/restore')) {
        auth_require_permission('backup'); $data=request_data(); $name=(string)($data['name']??'');
        $file = autobackup_path($name); if (!$file) api_error('النسخة الاحتياطية غير موجودة.', 404);
        try { backup_restore_streaming_file($file); racti_log_action('استعادة نسخة محفوظة','/backups/'.$name,'تمت استعادة الموقع من نسخة محفوظة.'); json_response(['success'=>true,'message'=>'تمت استعادة النسخة بنجاح.']); }
        catch (Throwable $e) { api_error($e->getMessage()); }
    }
    if ($method === 'POST' && route_is('/api/backups/delete')) {
        auth_require_permission('backup'); $data=request_data(); $name=(string)($data['name']??'');
        $file = autobackup_path($name); if (!$file) api_error('النسخة الاحتياطية غير موجودة.', 404);
        if (!@unlink($file)) api_error('تعذر حذف النسخة.');
        racti_log_action('حذف نسخة محفوظة','/backups/'.$name,'تم حذف نسخة احتياطية محفوظة.'); json_response(['success'=>true]);
    }

    if ($method === 'POST' && route_is('/api/undo')) {
        auth_require(true); $data=request_data(); $result=undo_restore((string)($data['token']??''));
        if($result['success']??false){ racti_log_action('تراجع عن إجراء','/admin','تم استرجاع الحالة السابقة خلال مهلة التراجع.'); json_response(['success'=>true]); }
        api_error($result['error']??'تعذر التراجع.');
    }

    api_error('المسار غير موجود.',404);
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'الصفحة غير موجودة';
