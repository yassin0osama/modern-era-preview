<?php
declare(strict_types=1);

function services_data_file(): string
{
    return dirname(__DIR__) . '/data/services.json';
}

function services_defaults(): array
{
    return [
        ['slug'=>'aswar','title'=>'الأسوار الدعائية للمواقع الإنشائية','desc'=>'تصنيع وتركيب أسوار حديدية مثبتة بصبيات خرسانية، مزودة بطباعة بانر أو استيكر عالية الجودة.'],
        ['slug'=>'cement-board','title'=>'أعمال السمنت بورد للواجهات','desc'=>'تصميم وتنفيذ واجهات العمارات والمحلات والشركات حسب اشتراطات البلدية بجودة فائقة.'],
        ['slug'=>'cladding','title'=>'أعمال الكلادينج المتكاملة','desc'=>'تركيب واجهات عمارات ومحلات وشركات ومحطات البنزين وماكينات الصراف الآلي.'],
        ['slug'=>'advertising','title'=>'حلول الدعاية والإعلان الشاملة','desc'=>'لوحات إعلانية، حروف بارزة، استيكر وبانر وفلكس مضيء، لوحات إرشادية مرورية.'],
        ['slug'=>'letters','title'=>'حروف بارزة بجميع أشكالها','desc'=>'حروف مضيئة بأعلى جودة مع ليدات من شركات مختلفة منها LED SAMSUNG بتصنيع احترافي.'],
        ['slug'=>'events','title'=>'تجهيز الفعاليات والمؤتمرات','desc'=>'بوثات المعارض، مؤتمرات، بوب أب، رول أب، إعلام خارجي وديكوري متكامل.'],
    ];
}

function services_ensure_data_file(): void
{
    $path = services_data_file();
    if (is_file($path)) return;
    $now = (int)floor(microtime(true)*1000);
    $seeded = [];
    foreach (services_defaults() as $s) {
        $s['category'] = 'services/' . $s['slug'];
        $s['title_en'] = '';
        $s['desc_en'] = '';
        $s['createdAt'] = $now;
        $seeded[] = $s;
        gallery_ensure_upload_dir($s['category']);
    }
    json_write_file($path, $seeded);
}

function services_read_all(): array
{
    services_ensure_data_file();
    return json_read_file(services_data_file(), []);
}

function services_write_all(array $services): bool
{
    return json_write_file(services_data_file(), array_values($services));
}

function services_slugify(string $title): string
{
    $title = strtolower(trim($title));
    $slug = preg_replace('/[^\x{0600}-\x{06FF}a-z0-9]+/u', '-', $title) ?? '';
    $slug = trim($slug, '-');
    return u_substr($slug, 0, 60);
}

function services_get_all(): array
{
    return services_read_all();
}

function services_get_by_slug(string $slug): ?array
{
    foreach (services_read_all() as $service) {
        if (($service['slug'] ?? '') === $slug) return $service;
    }
    return null;
}

function service_text(array $service, string $key, ?string $language = null): string
{
    $language = $language ?? (function_exists('content_current_language') ? content_current_language() : 'ar');
    if ($language === 'en') {
        $english = trim((string)($service[$key . '_en'] ?? ''));
        if ($english !== '') return $english;
    }
    return trim((string)($service[$key] ?? ''));
}

function services_create(?string $title, ?string $desc = '', ?string $titleEn = '', ?string $descEn = ''): array
{
    $title = trim((string)$title);
    if ($title === '') return ['success'=>false,'error'=>'اسم الخدمة مطلوب.'];
    $slug = services_slugify($title);
    if ($slug === '') return ['success'=>false,'error'=>'اسم الخدمة غير صالح.'];
    $services = services_read_all();
    $finalSlug = $slug; $n = 2;
    $exists = fn(string $test): bool => count(array_filter($services, fn($s) => ($s['slug'] ?? '') === $test)) > 0;
    while ($exists($finalSlug)) { $finalSlug = $slug . '-' . $n; $n++; }
    $service = [
        'slug'=>$finalSlug,
        'title'=>$title,
        'desc'=>trim((string)$desc),
        'title_en'=>trim((string)$titleEn),
        'desc_en'=>trim((string)$descEn),
        'category'=>'services/'.$finalSlug,
        'createdAt'=>(int)floor(microtime(true)*1000),
    ];
    $services[] = $service;
    if (!services_write_all($services)) return ['success'=>false,'error'=>'فشل في حفظ الخدمة.'];
    gallery_ensure_upload_dir($service['category']);
    return ['success'=>true,'service'=>$service];
}

function services_rename(?string $slug, ?string $newTitle, mixed $newDesc = null, mixed $newTitleEn = null, mixed $newDescEn = null): array
{
    $services = services_read_all();
    $index = null;
    foreach ($services as $i => $service) if (($service['slug'] ?? '') === (string)$slug) { $index = $i; break; }
    if ($index === null) return ['success'=>false,'error'=>'الخدمة غير موجودة.'];
    $newTitle = trim((string)$newTitle);
    if ($newTitle === '') return ['success'=>false,'error'=>'اسم الخدمة مطلوب.'];
    $services[$index]['title'] = $newTitle;
    if ($newDesc !== null) $services[$index]['desc'] = trim((string)$newDesc);
    if ($newTitleEn !== null) $services[$index]['title_en'] = trim((string)$newTitleEn);
    if ($newDescEn !== null) $services[$index]['desc_en'] = trim((string)$newDescEn);
    if (!services_write_all($services)) return ['success'=>false,'error'=>'فشل في حفظ الخدمة.'];
    return ['success'=>true,'service'=>$services[$index]];
}

function services_remove(?string $slug): array
{
    $services = services_read_all();
    $removed = null; $kept = [];
    foreach ($services as $service) {
        if (($service['slug'] ?? '') === (string)$slug) { $removed = $service; continue; }
        $kept[] = $service;
    }
    if (!$removed) return ['success'=>false,'error'=>'الخدمة غير موجودة.'];
    if (!services_write_all($kept)) return ['success'=>false,'error'=>'فشل في حذف الخدمة.'];
    gallery_delete_category((string)$removed['category']);
    return ['success'=>true];
}
