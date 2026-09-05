<?php
declare(strict_types=1);

function content_defaults(): array
{
    return [
        'brand_title' => 'نسق الهوية',
        'brand_tagline' => 'للدعاية والإعلان والديكورات',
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
    ];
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
        $result[$key] = $value;
    }

    if (!json_write_file(content_file_path(), $result)) {
        return ['success'=>false, 'error'=>'تعذر حفظ النصوص. تأكد من صلاحية الكتابة على مجلد data.'];
    }
    return ['success'=>true, 'content'=>$result];
}
