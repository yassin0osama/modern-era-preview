<?php
declare(strict_types=1);

require __DIR__ . '/config/config.php';
require __DIR__ . '/lib/common.php';
require __DIR__ . '/lib/gallery.php';
require __DIR__ . '/lib/admins.php';
require __DIR__ . '/lib/services.php';
require __DIR__ . '/lib/content.php';
require __DIR__ . '/lib/reviews.php';
require __DIR__ . '/lib/auth.php';

auth_start_session();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: no-referrer');
header('X-DNS-Prefetch-Control: off');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
if ($path !== '/') $path = rtrim($path, '/');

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
            'title'=>$service['title'] ?? '',
            'desc'=>$service['desc'] ?? '',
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
    $service = services_get_by_slug($matches[1]);
    if (!$service) {
        http_response_code(404);
        render_view('service-not-found', ['year'=>(int)date('Y')]);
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
    render_view('login', ['error'=>'','username'=>'']);
    exit;
}

if ($method === 'POST' && route_is('/admin/login')) {
    if (auth_is_authenticated()) redirect_to('/admin/dashboard');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        render_view('login', ['error'=>'يرجى إدخال اسم المستخدم وكلمة المرور.','username'=>$username]);
        exit;
    }
    $result = auth_login($username, $password);
    if (($result['success'] ?? false) === true) redirect_to('/admin/dashboard');
    $error = (string)($result['error'] ?? 'فشل تسجيل الدخول.');
    if (isset($result['remaining_attempts']) && $result['remaining_attempts'] > 0) {
        $error .= ' (محاولات متبقية: ' . $result['remaining_attempts'] . ')';
    }
    render_view('login', ['error'=>$error,'username'=>$username]);
    exit;
}

if ($method === 'GET' && route_is('/admin/logout')) {
    auth_logout();
    redirect_to('/admin/login');
}

if ($method === 'GET' && route_is('/admin/dashboard')) {
    auth_require();
    $user = auth_current_user();
    $allCategories = gallery_get_all_categories();
    $categories = array_values(array_filter($allCategories, fn($cat) => $cat !== '' && !str_starts_with($cat, 'reviews/')));
    $allStats = gallery_get_category_stats();
    $stats = array_values(array_filter($allStats, fn($s) => !empty($s['category']) && !str_starts_with((string)$s['category'], 'reviews/')));
    $totalImages = array_sum(array_column($stats, 'count'));
    $totalSize = gallery_format_bytes(array_sum(array_column($stats, 'total_size')));
    $defaultCategory = $categories[0] ?? '';
    $currentCategory = trim((string)($_GET['category'] ?? $defaultCategory));
    $currentImages = $currentCategory !== '' ? gallery_get_ordered_images($currentCategory) : [];
    render_view('dashboard', [
        'user'=>$user,
        'categories'=>$categories,
        'stats'=>$stats,
        'totalImages'=>$totalImages,
        'totalSize'=>$totalSize,
        'currentCategory'=>$currentCategory,
        'currentImages'=>$currentImages,
        'servicesList'=>services_get_all(),
        'adminsList'=>admins_list(),
        'reviewsList'=>reviews_get_all(),
        'content'=>content_get_all(),
        'config'=>$config,
    ]);
    exit;
}

// ─────────────────────────────────────────────
// API
// ─────────────────────────────────────────────
if (str_starts_with($path, '/api/')) {
    if ($method === 'GET' && route_is('/api/get-images')) {
        $category = trim((string)($_GET['category'] ?? ''));
        $isAdmin = ($_GET['admin'] ?? '') === '1';
        if ($category === '') api_error('معرف المجلد (category) مطلوب.');
        if (!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        if ($isAdmin && !auth_is_authenticated()) api_error('غير مصرح. يرجى تسجيل الدخول.',401);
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
            json_response(['success'=>true,'uploaded'=>$successCount,'failed'=>$errorCount,'results'=>$results,'category'=>$category,'message'=>$message]);
        }
        $errors=[];
        foreach($results as $entry) foreach(($entry['result']['errors'] ?? []) as $error) $errors[$error]=true;
        api_error(implode(' ',array_keys($errors)) ?: 'فشل رفع جميع الملفات.');
    }

    if ($method === 'POST' && route_is('/api/delete')) {
        auth_require(true); $data=request_data();
        $category=trim((string)($data['category']??'')); $filename=(string)($data['filename']??'');
        if($category===''||$filename==='') api_error('المجلد واسم الملف مطلوبان.');
        if(!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        $result=gallery_delete_image($category,$filename);
        if($result['success']??false) json_response(['success'=>true]+$result);
        api_error($result['error']??'فشل في حذف الملف.');
    }

    if ($method === 'POST' && route_is('/api/rename')) {
        auth_require(true); $data=request_data();
        $category=trim((string)($data['category']??''));$old=(string)($data['old_name']??'');$new=(string)($data['new_name']??'');
        if($category===''||$old===''||$new==='') api_error('جميع الحقول مطلوبة: المجلد، الاسم القديم، الاسم الجديد.');
        if(!gallery_valid_category($category)) api_error('معرف المجلد غير صالح.',403);
        $result=gallery_rename_image($category,$old,$new);
        if($result['success']??false) json_response(['success'=>true]+$result);
        api_error($result['error']??'فشل في إعادة تسمية الملف.');
    }

    if ($method === 'POST' && route_is('/api/save-order')) {
        auth_require(true);$data=request_data();$category=trim((string)($data['category']??''));$filenames=is_array($data['filenames']??null)?$data['filenames']:[];
        if($category==='')api_error('معرف المجلد مطلوب.');if(!$filenames)api_error('قائمة أسماء الملفات مطلوبة.');if(!gallery_valid_category($category))api_error('معرف المجلد غير صالح.',403);
        $result=gallery_save_order($category,$filenames);if($result['success']??false)json_response(['success'=>true]+$result);api_error($result['error']??'فشل في حفظ الترتيب.');
    }

    if ($method === 'POST' && route_is('/api/delete-category')) {
        auth_require(true);$data=request_data();$category=trim((string)($data['category']??''));
        if($category==='')api_error('معرف المجلد مطلوب.');if(in_array($category,['hero','about','partners'],true))api_error('لا يمكن حذف هذا المجلد النظامي.',403);if(!gallery_valid_category($category))api_error('معرف المجلد غير صالح.',403);
        $related=null;foreach(services_get_all() as $s)if(($s['category']??'')===$category){$related=$s;break;}
        $result=$related?services_remove($related['slug']):gallery_delete_category($category);
        if($result['success']??false)json_response(['success'=>true,'message'=>$related?'تم حذف الخدمة والمجلد بنجاح.':($result['message']??'تم الحذف.')]);api_error($result['error']??'فشل في حذف المجلد.');
    }

    if ($method === 'GET' && route_is('/api/content')) {
        auth_require(true);
        json_response(['success'=>true,'content'=>content_get_all()]);
    }
    if ($method === 'POST' && route_is('/api/content')) {
        auth_require(true);
        $data=request_data();
        $result=content_update($data);
        if($result['success']??false)json_response(['success'=>true,'content'=>$result['content']]);
        api_error($result['error']??'فشل في حفظ النصوص.');
    }

    if ($method === 'GET' && route_is('/api/services')) {
        auth_require(true);json_response(['success'=>true,'services'=>services_get_all()]);
    }
    if ($method === 'POST' && route_is('/api/services')) {
        auth_require(true);$data=request_data();$result=services_create($data['title']??null,$data['desc']??'');
        if($result['success']??false)json_response(['success'=>true,'service'=>$result['service']]);api_error($result['error']??'فشل في إنشاء الخدمة.');
    }
    if ($method === 'POST' && route_is('/api/services/rename')) {
        auth_require(true);$data=request_data();if(empty($data['slug']))api_error('معرف الخدمة مطلوب.');$result=services_rename($data['slug'],$data['title']??null,$data['desc']??null);
        if($result['success']??false)json_response(['success'=>true,'service'=>$result['service']]);api_error($result['error']??'فشل في تعديل الخدمة.');
    }
    if ($method === 'POST' && route_is('/api/services/delete')) {
        auth_require(true);$data=request_data();if(empty($data['slug']))api_error('معرف الخدمة مطلوب.');$result=services_remove($data['slug']);if($result['success']??false)json_response(['success'=>true]);api_error($result['error']??'فشل في حذف الخدمة.');
    }

    if ($method === 'GET' && route_is('/api/admins')) {
        auth_require(true);json_response(['success'=>true,'admins'=>admins_list()]);
    }
    if ($method === 'POST' && route_is('/api/admins')) {
        auth_require(true);$data=request_data();$result=admins_create($data['username']??null,$data['password']??null);if($result['success']??false)json_response(['success'=>true,'username'=>$result['username']]);api_error($result['error']??'فشل في إنشاء المشرف.');
    }
    if ($method === 'POST' && route_is('/api/admins/delete')) {
        auth_require(true);$data=request_data();$username=(string)($data['username']??'');$current=auth_current_user();if($current&&($current['username']??'')===$username)api_error('لا يمكنك حذف حسابك الحالي أثناء تسجيل الدخول به.');$result=admins_remove($username);if($result['success']??false)json_response(['success'=>true]);api_error($result['error']??'فشل في حذف المشرف.');
    }

    if ($method === 'POST' && route_is('/api/create-category')) {
        auth_require(true);$data=request_data();$name=trim((string)($data['name']??''));if($name==='')api_error('اسم المجلد مطلوب.');$result=gallery_create_category($name);if($result['success']??false)json_response(['success'=>true]+$result);api_error($result['error']??'فشل في إنشاء المجلد.');
    }

    if ($method === 'POST' && route_is('/api/reviews')) {
        $files=normalize_uploaded_files('images');
        if(reviews_is_rate_limited(client_ip())){cleanup_temp_files($files);api_error('تم إرسال آراء كثيرة من نفس الجهاز. حاول مرة أخرى بعد قليل.',429);}
        $result=reviews_create($_POST,$files);
        if(!($result['success']??false)){cleanup_temp_files($files);json_response(['success'=>false,'errors'=>$result['errors']??['فشل إرسال الرأي.']],400);}
        reviews_record_submission(client_ip());json_response(['success'=>true,'review'=>$result['review'],'message'=>'شكرًا لك! تم نشر رأيك بنجاح.']);
    }

    if ($method === 'POST' && route_is('/api/reviews/delete')) {
        auth_require(true);$data=request_data();if(empty($data['id']))api_error('معرف الرأي مطلوب.');$result=reviews_remove($data['id']);if($result['success']??false)json_response(['success'=>true]);api_error($result['error']??'فشل في حذف الرأي.');
    }

    api_error('المسار غير موجود.',404);
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'الصفحة غير موجودة';
