<?php
declare(strict_types=1);

function reviews_data_file(): string
{
    return dirname(__DIR__) . '/data/reviews.json';
}

function reviews_ensure_data_file(): void
{
    if (!is_file(reviews_data_file())) json_write_file(reviews_data_file(), []);
}

function reviews_read_all(): array
{
    reviews_ensure_data_file();
    return json_read_file(reviews_data_file(), []);
}

function reviews_write_all(array $reviews): bool
{
    return json_write_file(reviews_data_file(), array_values($reviews));
}

function reviews_get_all(): array
{
    $reviews = reviews_read_all();
    usort($reviews, fn($a,$b) => (($b['createdAt'] ?? 0) <=> ($a['createdAt'] ?? 0)));
    return $reviews;
}

function reviews_is_valid_phone(string $phone): bool
{
    return preg_match('/^[0-9+\s-]{7,20}$/', $phone) === 1;
}

function reviews_create(array $fields, array $files = []): array
{
    $name = trim((string)($fields['name'] ?? ''));
    $phone = trim((string)($fields['phone'] ?? ''));
    $message = trim((string)($fields['message'] ?? ''));
    $errors = [];
    if ($name === '') $errors[] = 'الاسم مطلوب.';
    if ($phone === '') $errors[] = 'رقم التليفون مطلوب.';
    elseif (!reviews_is_valid_phone($phone)) $errors[] = 'رقم التليفون غير صالح.';
    if ($message === '') $errors[] = 'يجب كتابة رأيك في الخدمة.';
    if (u_strlen($name) > 100) $errors[] = 'الاسم طويل جدًا.';
    if (u_strlen($message) > 1000) $errors[] = 'الرأي طويل جدًا (الحد الأقصى 1000 حرف).';
    if (count($files) > 6) $errors[] = 'الحد الأقصى 6 صور لكل رأي.';
    if ($errors) return ['success'=>false,'errors'=>$errors];

    $id = gallery_base36((int)floor(microtime(true)*1000)) . substr(bin2hex(random_bytes(4)),0,6);
    $category = 'reviews/' . $id;
    $images = [];
    foreach ($files as $file) {
        $result = gallery_process_upload($file, $category);
        if (($result['success'] ?? false) === true) $images[] = ['filename'=>$result['filename'],'url'=>$result['url']];
    }
    $review = [
        'id'=>$id,'name'=>$name,'phone'=>$phone,'message'=>$message,'images'=>$images,
        'createdAt'=>(int)floor(microtime(true)*1000),
    ];
    $reviews = reviews_read_all(); $reviews[] = $review;
    if (!reviews_write_all($reviews)) return ['success'=>false,'errors'=>['فشل في حفظ الرأي.']];
    return ['success'=>true,'review'=>$review];
}

function reviews_remove(?string $id): array
{
    $reviews = reviews_read_all(); $removed = null; $kept = [];
    foreach ($reviews as $review) {
        if (($review['id'] ?? '') === (string)$id) { $removed = $review; continue; }
        $kept[] = $review;
    }
    if (!$removed) return ['success'=>false,'error'=>'الرأي غير موجود.'];
    if (!reviews_write_all($kept)) return ['success'=>false,'error'=>'فشل في حذف الرأي.'];
    gallery_delete_category('reviews/' . $removed['id']);
    return ['success'=>true];
}

function reviews_rate_file(): string
{
    return dirname(__DIR__) . '/data/review-rate-limit.json';
}

function reviews_is_rate_limited(string $ip): bool
{
    $now = time(); $window = 600;
    $all = json_read_file(reviews_rate_file(), []);
    foreach ($all as $key => $timestamps) {
        $all[$key] = array_values(array_filter((array)$timestamps, fn($t) => $now-(int)$t < $window));
        if (!$all[$key]) unset($all[$key]);
    }
    json_write_file(reviews_rate_file(), $all);
    return count($all[hash('sha256',$ip)] ?? []) >= 3;
}

function reviews_record_submission(string $ip): void
{
    $all = json_read_file(reviews_rate_file(), []); $key = hash('sha256',$ip);
    $all[$key] = array_values((array)($all[$key] ?? [])); $all[$key][] = time();
    json_write_file(reviews_rate_file(), $all);
}
