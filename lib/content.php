<?php
declare(strict_types=1);

function content_defaults(): array
{
    $defaults = [
        'brand_title' => 'نسق الهوية',
        'brand_tagline' => 'للدعاية والإعلان والديكورات',
        'site_logo_url' => '/assets/logo-nasaq.png',
        'site_favicon_url' => '/assets/favicon.png',
        'hero_art_url' => '/assets/nasaq-hero-3d.webp',
        'nav_home' => 'الرئيسية',
        'nav_about' => 'من نحن',
        'nav_services' => 'خدماتنا',
        'nav_partners' => 'شركاؤنا',
        'nav_reviews' => 'آراء عملائنا',
        'nav_contact' => 'تواصل معنا',
        'hero_eyebrow' => 'الدمام · المملكة العربية السعودية',
        'hero_title_top' => 'رواد صناعة',
        'hero_title_accent' => 'الإعلان والواجهات',
        'hero_title_font' => 'ibm',
        'hero_title_gap' => '8',
        'hero_background_opacity' => '22',
        'hero_subtitle' => 'حلول دعائية مبتكرة تجعل علامتك التجارية تتألق. من الواجهات المعمارية إلى اللوحات الإعلانية — نصنع الانطباع الأول.',
        'hero_primary_cta' => 'استعرض خدماتنا',
        'hero_secondary_cta' => 'اتصل بنا الآن',
        'hero_stat_1_value' => '+5000',
        'hero_stat_1_label' => 'مشروع منجز',
        'hero_stat_2_value' => '+4000',
        'hero_stat_2_label' => 'شريك استراتيجي',
        'hero_stat_3_value' => '100%',
        'hero_stat_3_label' => 'رضا العملاء',
        'scroll_hint' => 'اكتشف المزيد',
        'about_eyebrow' => 'من نحن',
        'about_title_top' => 'نحول أفكارك',
        'about_title_accent' => 'إلى واجهات لا تُنسى',
        'about_text' => 'وكالة نسق الهوية رائدة في تقديم حلول دعائية وإعلانية مبتكرة منذ تأسيسها. نضع نصب أعيننا رؤية عملائنا ونحولها إلى واقع ملموس بأعلى معايير الجودة والدقة والإبداع.',
        'about_badge_value' => '+15',
        'about_badge_label' => 'سنوات خبرة',
        'feature_1' => 'سرعة ودقة في التنفيذ',
        'feature_2' => 'أعلى معايير الجودة',
        'feature_3' => 'أسعار تنافسية',
        'feature_4' => 'التزام بمواعيد التسليم',
        'feature_5' => 'أطول فترة ضمان',
        'feature_6' => 'فريق محترف متخصص',
        'services_eyebrow' => 'ما نقدمه',
        'services_title' => 'خدماتنا المتكاملة',
        'services_subtitle' => 'من الفكرة إلى التنفيذ — نقدم حلولاً إعلانية شاملة تناسب كل احتياجاتك',
        'service_details_label' => 'تفاصيل أكثر',
        'partners_eyebrow' => 'ثقة متبادلة',
        'partners_title' => 'شركاء النجاح',
        'partners_subtitle' => 'نفخر بشراكتنا مع أبرز الشركات والمؤسسات الرائدة في المجال',
        'partners_empty' => 'لا يوجد شركاء مسجلين بعد',
        'reviews_eyebrow' => 'آراء عملاؤنا',
        'reviews_title' => 'ماذا يقول عملاؤنا',
        'reviews_subtitle' => 'آراء حقيقية من عملاء تعاملوا معنا، ونسعد بمشاركتك تجربتك أيضًا',
        'reviews_empty' => 'لا توجد آراء بعد. كن أول من يشاركنا رأيه!',
        'reviews_cta' => 'شاركنا رأيك',
        'contact_eyebrow' => 'تواصل معنا',
        'contact_title_top' => 'نحن هنا',
        'contact_title_bottom' => 'لخدمتك',
        'phone' => '+966 54 264 6055',
        'whatsapp' => '+966 54 264 6055',
        'address' => 'الدمام – طريق الملك فهد – خلف الاستاد',
        'facebook_url' => 'https://www.facebook.com/profile.php?id=61578140592691',
        'instagram_url' => 'https://www.instagram.com/identity.layout',
        'whatsapp_url' => 'https://wa.me/966542646055',
        'map_embed_url' => 'https://maps.google.com/maps?q=26.420592,50.105369&z=16&output=embed',
        'map_open_url' => 'https://maps.app.goo.gl/nLbHnyw9UsXRqeKQ9',
        'map_button_label' => 'افتح في خرائط Google',
        'footer_company' => 'نسق الهوية للدعاية والإعلان والديكورات',
        'rights_reserved' => 'جميع الحقوق محفوظة',
        'contact_phone_label' => 'الهاتف',
        'contact_whatsapp_label' => 'واتساب',
        'contact_address_label' => 'العنوان',
        'contact_facebook_label' => 'فيسبوك',
        'contact_instagram_label' => 'إنستغرام',
        'contact_whatsapp_action' => 'تواصل معنا عبر واتساب',
        'contact_facebook_action' => 'افتح صفحتنا على فيسبوك',
        'contact_instagram_action' => 'افتح حسابنا على إنستغرام',
        'service_gallery_eyebrow' => 'أعمالنا',
        'service_gallery_title' => 'معرض أعمالنا',
        'service_gallery_subtitle' => 'نماذج من مشاريعنا المنفذة في هذا المجال',
        'service_gallery_empty' => 'لا توجد صور في هذا المعرض بعد. سيتم عرض الصور هنا بمجرد رفعها من لوحة التحكم.',
        'service_cta_title' => 'هل لديك مشروع مماثل؟',
        'service_cta_subtitle' => 'تواصل معنا الآن واحصل على استشارة مجانية وعرض سعر مخصص',
        'service_cta_contact' => 'تواصل معنا',
        'service_all_services' => 'جميع الخدمات',
        'not_found_title' => 'الخدمة غير موجودة',
        'not_found_message' => 'هذه الخدمة غير موجودة أو تم حذفها.',
        'not_found_back' => 'العودة للرئيسية',
        'review_form_title' => 'شاركنا رأيك',
        'review_form_hint' => 'رأيك يهمنا فشاركنا به، وإن أحببت إرفق صورًا له.',
        'review_name_label' => 'الاسم',
        'review_name_placeholder' => 'اسمك واسم مشروعك',
        'review_phone_label' => 'رقم هاتفك (لن يظهر للناس)',
        'review_message_label' => 'رأيك في عملنا',
        'review_message_placeholder' => 'اكتب رأيك هنا...',
        'review_images_label' => 'صور العمل (اختياري - حد أقصى 6 صور)',
        'review_images_hint' => 'اسحب الصور هنا أو انقر للاختيار',
        'review_clear_images' => 'حذف كل الصور',
        'review_submit_label' => 'إرسال رأيك',
        'review_success_title' => 'شكرًا لك!',
        'review_success_message' => 'تم نشر رأيك بنجاح على الصفحة الرئيسية.',
    ];

    // Every editable phrase gets its own English value. Empty English fields
    // deliberately fall back to Arabic until the owner writes the translation.
    foreach (content_translatable_keys() as $key) {
        $defaults[$key . '_en'] = '';
    }

    return $defaults;
}

function content_translatable_keys(): array
{
    return [
        'brand_title','brand_tagline',
        'nav_home','nav_about','nav_services','nav_partners','nav_reviews','nav_contact',
        'hero_eyebrow','hero_title_top','hero_title_accent','hero_subtitle',
        'hero_primary_cta','hero_secondary_cta',
        'hero_stat_1_label','hero_stat_2_label','hero_stat_3_label','scroll_hint',
        'about_eyebrow','about_title_top','about_title_accent','about_text','about_badge_label',
        'feature_1','feature_2','feature_3','feature_4','feature_5','feature_6',
        'services_eyebrow','services_title','services_subtitle','service_details_label',
        'partners_eyebrow','partners_title','partners_subtitle','partners_empty',
        'reviews_eyebrow','reviews_title','reviews_subtitle','reviews_empty','reviews_cta',
        'contact_eyebrow','contact_title_top','contact_title_bottom','address','map_button_label',
        'footer_company','rights_reserved',
        'contact_phone_label','contact_whatsapp_label','contact_address_label',
        'contact_facebook_label','contact_instagram_label','contact_whatsapp_action',
        'contact_facebook_action','contact_instagram_action',
        'service_gallery_eyebrow','service_gallery_title','service_gallery_subtitle',
        'service_gallery_empty','service_cta_title','service_cta_subtitle',
        'service_cta_contact','service_all_services',
        'not_found_title','not_found_message','not_found_back',
        'review_form_title','review_form_hint','review_name_label','review_name_placeholder',
        'review_phone_label','review_message_label','review_message_placeholder',
        'review_images_label','review_images_hint','review_clear_images','review_submit_label',
        'review_success_title','review_success_message',
    ];
}

function content_is_translatable(string $key): bool
{
    return in_array($key, content_translatable_keys(), true);
}

function content_current_language(): string
{
    $requested = strtolower(trim((string)($_GET['lang'] ?? '')));
    if (in_array($requested, ['ar','en'], true)) return $requested;
    $saved = strtolower(trim((string)($_COOKIE['nasaq_lang'] ?? 'ar')));
    return $saved === 'en' ? 'en' : 'ar';
}

function content_text(array $content, string $key, ?string $language = null): string
{
    $language = $language ?? content_current_language();
    if ($language === 'en' && content_is_translatable($key)) {
        $english = trim(content_value($content, $key . '_en'));
        if ($english !== '') return $english;
    }
    return content_value($content, $key);
}

function content_language_url(string $language): string
{
    $language = $language === 'en' ? 'en' : 'ar';
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
    $query = [];
    parse_str((string)(parse_url($uri, PHP_URL_QUERY) ?? ''), $query);
    $query['lang'] = $language;
    return $path . '?' . http_build_query($query);
}

function content_file_path(): string
{
    global $config;
    return (string)$config['APP_ROOT'] . '/data/content.json';
}

function content_get_all(): array
{
    $defaults = content_defaults();
    $saved = json_read_file(content_file_path(), []);
    return array_merge($defaults, array_intersect_key($saved, $defaults));
}

function content_value(array $content, string $key): string
{
    $defaults = content_defaults();
    return (string)($content[$key] ?? $defaults[$key] ?? '');
}

function content_media_url(array $content, string $key, string $fallback): string
{
    $value = trim(content_value($content, $key));
    if ($value === '' || str_contains($value, "\0") || str_contains($value, '..')) return $fallback;
    if (!str_starts_with($value, '/assets/') && !str_starts_with($value, '/uploads/')) return $fallback;
    $path = (string)(parse_url($value, PHP_URL_PATH) ?? '');
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg','jpeg','png','gif','webp','ico'], true) ? $value : $fallback;
}

function content_update(array $incoming): array
{
    $defaults = content_defaults();
    $current = content_get_all();
    $result = $current;

    foreach ($defaults as $key => $fallback) {
        if (!array_key_exists($key, $incoming)) continue;
        $value = trim((string)$incoming[$key]);
        // Keep the admin flexible while preventing accidental huge payloads.
        if (u_strlen($value) > 1500) {
            return ['success'=>false, 'error'=>'أحد الحقول أطول من الحد المسموح.'];
        }
        if ($key === 'hero_background_opacity') {
            if (!is_numeric($value)) {
                return ['success'=>false, 'error'=>'قيمة وضوح خلفية الـ Hero غير صالحة.'];
            }
            $value = (string)max(0, min(100, (int)$value));
        }
        if (in_array($key, ['site_logo_url','site_favicon_url','hero_art_url'], true)
            && content_media_url([$key=>$value], $key, '') === '') {
            return ['success'=>false, 'error'=>'مسار صورة الهوية غير صالح.'];
        }
        $result[$key] = $value;
    }

    if (!json_write_file(content_file_path(), $result)) {
        return ['success'=>false, 'error'=>'تعذر حفظ النصوص. تأكد من صلاحية الكتابة على مجلد data.'];
    }
    return ['success'=>true, 'content'=>$result];
}
