<?php
declare(strict_types=1);

function content_defaults(): array
{
    $defaults = [
        'brand_title' => 'مودرن ايرا',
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
        'about_text' => 'وكالة مودرن ايرا رائدة في تقديم حلول دعائية وإعلانية مبتكرة منذ تأسيسها. نضع نصب أعيننا رؤية عملائنا ونحولها إلى واقع ملموس بأعلى معايير الجودة والدقة والإبداع.',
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
        'footer_company' => 'مودرن ايرا للدعاية والإعلان والديكورات',
        'footer_company_url' => '',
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
        // Site settings. The website is Arabic only unless English is enabled.
        'site_english_enabled' => '0',
    ];

    // Website identity colors and typography controls live in the same content
    // store so the existing admin save endpoint can persist them without adding
    // a second settings system.
    $defaults = array_merge($defaults, content_theme_defaults(), content_typography_defaults());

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

function content_settings_keys(): array
{
    return ['site_english_enabled'];
}

/** English is an optional second language, switched on from the settings page. */
function content_english_enabled(?array $content = null): bool
{
    static $cached = null;
    if ($content !== null) return ((string)($content['site_english_enabled'] ?? '0')) === '1';
    if ($cached === null) {
        $saved = json_read_file(content_file_path(), []);
        $cached = ((string)($saved['site_english_enabled'] ?? '0')) === '1';
    }
    return $cached;
}

function content_is_translatable(string $key): bool
{
    return in_array($key, content_translatable_keys(), true);
}

function content_theme_defaults(): array
{
    // These are the exact colors already used by the approved public-site skin.
    // Keeping them as defaults means the website is visually unchanged until an
    // administrator deliberately selects a different identity color.
    return [
        'theme_dark' => '#170c35',
        'theme_main' => '#1e1558',
        'theme_secondary' => '#392283',
        'theme_secondary_alt' => '#462e8b',
        'theme_accent' => '#ec6c25',
        'theme_accent_soft' => '#f08a45',
        'theme_text' => '#eeeeef',
        'theme_text_soft' => '#b4afc9',
        'theme_card' => '#251b68',
        'theme_card_alt' => '#2d2178',
    ];
}

function content_typography_defaults(): array
{
    // Blank means: keep the current responsive CSS exactly as-is. A value is
    // emitted only after the administrator explicitly overrides that text group.
    return [
        'font_size_brand_title' => '',
        'font_size_brand_tagline' => '',
        'font_size_nav' => '',
        'font_size_hero_eyebrow' => '',
        'font_size_hero_title' => '',
        'font_size_hero_subtitle' => '',
        'font_size_buttons' => '',
        'font_size_stat_value' => '',
        'font_size_stat_label' => '',
        'font_size_section_eyebrow' => '',
        'font_size_section_title' => '',
        'font_size_section_body' => '',
        'font_size_card_title' => '',
        'font_size_card_body' => '',
        'font_size_feature' => '',
        'font_size_review_name' => '',
        'font_size_review_body' => '',
        'font_size_contact_label' => '',
        'font_size_contact_value' => '',
        'font_size_footer' => '',
        'font_size_service_hero_title' => '',
        'font_size_service_breadcrumb' => '',
        'font_size_form_title' => '',
        'font_size_form_hint' => '',
        'font_size_form_label' => '',
        'font_size_form_input' => '',
    ];
}

function content_is_theme_key(string $key): bool
{
    return array_key_exists($key, content_theme_defaults());
}

function content_is_typography_key(string $key): bool
{
    return array_key_exists($key, content_typography_defaults());
}


function content_current_language(): string
{
    if (!content_english_enabled()) return 'ar';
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
        if ($key === 'site_english_enabled') {
            $value = in_array(strtolower($value), ['1','true','on','yes'], true) ? '1' : '0';
        }
        if ($key === 'hero_background_opacity') {
            if (!is_numeric($value)) {
                return ['success'=>false, 'error'=>'قيمة وضوح خلفية الـ Hero غير صالحة.'];
            }
            $value = (string)max(0, min(100, (int)$value));
        }
        if (content_is_theme_key($key)) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                return ['success'=>false, 'error'=>'إحدى قيم ألوان الهوية غير صالحة.'];
            }
            $value = strtolower($value);
        }
        if (content_is_typography_key($key)) {
            if ($value !== '') {
                if (!is_numeric($value)) {
                    return ['success'=>false, 'error'=>'إحدى قيم أحجام النصوص غير صالحة.'];
                }
                $size = (float)$value;
                if ($size < 8 || $size > 120) {
                    return ['success'=>false, 'error'=>'حجم الخط يجب أن يكون بين 8 و120 بكسل.'];
                }
                $value = rtrim(rtrim(number_format($size, 1, '.', ''), '0'), '.');
            }
        }
        if ($key === 'footer_company_url' && $value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
            return ['success'=>false, 'error'=>'رابط اسم الشركة في الفوتر غير صالح.'];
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

function content_safe_theme_color(array $content, string $key): string
{
    $defaults = content_theme_defaults();
    $fallback = (string)($defaults[$key] ?? '#000000');
    $value = strtolower(trim((string)($content[$key] ?? $fallback)));
    return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : $fallback;
}

function content_color_rgba(string $hex, float $alpha): string
{
    $hex = ltrim($hex, '#');
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return 'rgba(0,0,0,' . $alpha . ')';
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $alpha = max(0, min(1, $alpha));
    return 'rgba(' . $r . ',' . $g . ',' . $b . ',' . rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.') . ')';
}

function content_site_customization_css(array $content): string
{
    $rules = [];
    $themeDefaults = content_theme_defaults();
    $themeChanged = false;
    foreach ($themeDefaults as $key => $fallback) {
        if (content_safe_theme_color($content, $key) !== strtolower($fallback)) {
            $themeChanged = true;
            break;
        }
    }

    if ($themeChanged) {
        $dark = content_safe_theme_color($content, 'theme_dark');
        $main = content_safe_theme_color($content, 'theme_main');
        $secondary = content_safe_theme_color($content, 'theme_secondary');
        $secondaryAlt = content_safe_theme_color($content, 'theme_secondary_alt');
        $accent = content_safe_theme_color($content, 'theme_accent');
        $accentSoft = content_safe_theme_color($content, 'theme_accent_soft');
        $text = content_safe_theme_color($content, 'theme_text');
        $textSoft = content_safe_theme_color($content, 'theme_text_soft');
        $card = content_safe_theme_color($content, 'theme_card');
        $cardAlt = content_safe_theme_color($content, 'theme_card_alt');

        $rules[] = ":root{--nasaq-black-purple:$dark;--nasaq-main:$main;--nasaq-royal:$secondary;--nasaq-violet:$secondaryAlt;--nasaq-orange:$accent;--nasaq-orange-soft:$accentSoft;--nasaq-text:$text;--nasaq-text-soft:$textSoft;--nasaq-card:$card;--nasaq-card-2:$cardAlt;--premium-orange:$accent;--premium-orange-2:$accentSoft;--premium-ink:$dark;--premium-ink-2:$main;--premium-ink-3:$textSoft;--premium-paper:$main;--premium-white:$text;--gold:$accent;--gold-light:$accentSoft;--navy:$main;--navy-mid:$secondary;--navy-light:$secondaryAlt;--white:$text;--cream:$main;--text-muted:$textSoft;}";
        $rules[] = "body.site-home,body.site-service{background:$main!important;color:$text!important;}";
        $rules[] = "body.site-home::before,body.site-service::before{background:radial-gradient(circle at 10% 12%," . content_color_rgba($secondaryAlt,.26) . ",transparent 24%),radial-gradient(circle at 86% 38%," . content_color_rgba($accent,.055) . ",transparent 24%),linear-gradient(180deg,$main 0%,$dark 100%)!important;}";
        $rules[] = ".site-home .services,.site-home .contact,.site-service .hero,.site-service footer{background:linear-gradient(180deg,$dark 0%,$main 100%)!important;}";
        $rules[] = ".site-home .hero{background:radial-gradient(circle at 16% 42%," . content_color_rgba($secondaryAlt,.42) . ",transparent 34%),linear-gradient(110deg,$dark 0%,$main 58%,$secondary 100%)!important;}";
        $rules[] = ".site-home .hero h1,.site-home .section-header h2,.site-home .about h2,.site-home .reviews h2,.site-service .hero h1,.site-service .gallery-section h2,.site-service .cta-section h2{color:$text!important;}";
        $rules[] = ".site-home .hero h1 em,.site-home .stat-num,.site-home .section-eyebrow span,.site-home .service-arrow,.site-home .about-badge .num,.site-service .section-eyebrow span{color:$accent!important;}";
        $rules[] = ".site-home .hero-sub,.site-home .stat-label,.site-home .scroll-hint span,.site-home .about p,.site-home .section-header p,.site-home .reviews p,.site-service .gallery-section p,.site-service .cta-section p{color:$textSoft!important;}";
        $rules[] = "#header .header-inner,#header.scrolled .header-inner,.site-service #header .header-inner{background:" . content_color_rgba($dark,.82) . "!important;border-color:" . content_color_rgba($text,.11) . "!important;}";
        $rules[] = "#header nav a,#header.scrolled nav a,.site-service #header nav a,#header .logo-text .brand,#header.scrolled .logo-text .brand,.site-service #header .logo-text .brand{color:" . content_color_rgba($text,.90) . "!important;}";
        $rules[] = "#header .logo-text .tagline,#header.scrolled .logo-text .tagline,.site-service #header .logo-text .tagline{color:$accentSoft!important;}";
        $rules[] = "#header nav a:hover,#header nav a.is-active:not(.nav-cta){color:$text!important;background:" . content_color_rgba($secondaryAlt,.28) . "!important;}";
        $rules[] = "#header nav a.is-active:not(.nav-cta),#header.scrolled nav a.is-active:not(.nav-cta){color:$accentSoft!important;background:" . content_color_rgba($accent,.13) . "!important;box-shadow:inset 0 0 0 1px " . content_color_rgba($accent,.18) . "!important;}";
        $rules[] = ".btn-primary,#header nav .nav-cta,.site-home .map-open-btn,#header nav a.nav-cta.is-active,#header.scrolled nav a.nav-cta.is-active{background:linear-gradient(135deg,$accentSoft,$accent)!important;color:$text!important;box-shadow:0 12px 34px " . content_color_rgba($accent,.24) . ";}";
        $rules[] = ".btn-outline{color:$text!important;border-color:" . content_color_rgba($text,.28) . "!important;}.btn-outline:hover{color:$accentSoft!important;border-color:$accent!important;}";
        $rules[] = ".site-home .about-img-main,.site-home .about-image-frame,.site-home .review-card,.site-service .gallery-item,.gallery-empty{background:$card!important;border-color:" . content_color_rgba($text,.10) . "!important;}";
        $rules[] = ".site-home .feature-item{background:" . content_color_rgba($card,.82) . "!important;border-color:" . content_color_rgba($text,.09) . "!important;}.site-home .feature-icon{color:$accent!important;background:" . content_color_rgba($accent,.11) . "!important;}";
        $rules[] = ".site-home .service-card{background:linear-gradient(160deg," . content_color_rgba($cardAlt,.90) . "," . content_color_rgba($main,.94) . ")!important;border-color:" . content_color_rgba($text,.10) . "!important;}.site-home .service-card:hover{background:linear-gradient(160deg," . content_color_rgba($secondary,.92) . "," . content_color_rgba($card,.96) . ")!important;}";
        $rules[] = ".site-home .service-card h3,.site-home .review-card-name,.site-home .review-card-message,.site-home .feature-item span,.site-home .contact-info-text strong,.site-home .social-btn{color:$text!important;}.site-home .service-card p,.site-home .review-card-date,.site-home .contact-info-text small{color:$textSoft!important;}";
        $rules[] = ".site-home .review-avatar{background:$accent!important;color:$text!important;}.site-home .contact-icon,.site-home .social-btn{background:" . content_color_rgba($secondaryAlt,.22) . "!important;border-color:" . content_color_rgba($text,.10) . "!important;}";
        $rules[] = ".site-home footer{background:$dark!important;border-top-color:" . content_color_rgba($text,.08) . "!important;}.site-home .footer-copy,.site-home .footer-links a,.site-service .footer-copy,.site-service .footer-links a{color:" . content_color_rgba($text,.70) . "!important;}.site-home .footer-copy strong,.site-service .footer-copy strong{color:$accentSoft!important;}";
        $rules[] = ".site-home .partners{background:radial-gradient(circle at 100% 34%," . content_color_rgba($accent,.07) . ",transparent 24%),radial-gradient(circle at 0 78%," . content_color_rgba($secondaryAlt,.055) . ",transparent 23%),#fff!important;color:$main!important;}.site-home .partners .section-header h2{color:$main!important;}.site-home .partners .section-eyebrow span{color:$accent!important;}";
        $rules[] = ".site-home .contact-link-arrow{color:$accentSoft!important;}.site-home .contact-info-link:focus-visible{outline-color:$accentSoft!important;}";
        $rules[] = "#header nav a.language-switch{border-color:" . content_color_rgba($accent,.48) . ";color:$accentSoft!important;background:" . content_color_rgba($accent,.08) . "!important;}#header nav a.language-switch:hover,#header nav a.language-switch.is-active{color:$text!important;background:" . content_color_rgba($accent,.22) . "!important;border-color:$accent!important;}";
        $rules[] = ".site-not-found{background:radial-gradient(circle at 20% 25%," . content_color_rgba($accent,.22) . ",transparent 28%),radial-gradient(circle at 82% 75%," . content_color_rgba($secondaryAlt,.24) . ",transparent 30%),linear-gradient(135deg,$dark,$main 65%,$secondaryAlt)!important;color:$text!important;}.site-not-found h1{background:linear-gradient(135deg,$accent,$accentSoft)!important;-webkit-background-clip:text!important;background-clip:text!important;}.site-not-found p{color:" . content_color_rgba($text,.70) . "!important;}.site-not-found a{background:linear-gradient(135deg,$accentSoft,$accent)!important;color:$text!important;}";
    }

    $typographySelectors = [
        'font_size_brand_title' => '#header .logo-text .brand',
        'font_size_brand_tagline' => '#header .logo-text .tagline',
        'font_size_nav' => '#header nav a,.site-service .hero-breadcrumb,.site-service .hero-breadcrumb a',
        'font_size_hero_eyebrow' => '.site-home .hero-eyebrow span',
        'font_size_hero_title' => '.site-home .hero h1',
        'font_size_hero_subtitle' => '.site-home .hero-sub',
        'font_size_buttons' => '.site-home .btn-primary,.site-home .btn-outline,.site-home .service-arrow,.site-home .map-open-btn,.site-service .btn-primary,.site-service .btn-outline,.site-not-found a',
        'font_size_stat_value' => '.site-home .stat-num,.site-home .about-badge .num',
        'font_size_stat_label' => '.site-home .stat-label,.site-home .about-badge .lbl,.site-home .scroll-hint span',
        'font_size_section_eyebrow' => '.site-home .section-eyebrow span,.site-service .section-eyebrow span',
        'font_size_section_title' => '.site-home .section-header h2,.site-home .about-text h2,.site-service .gallery-section h2,.site-service .cta-section h2',
        'font_size_section_body' => '.site-home .section-header p,.site-home .about-text>p,.site-home .partners-empty p,.site-home .reviews-empty p,.site-service .gallery-section .section-header>p,.site-service .gallery-empty p,.site-service .cta-section>div>p,.site-not-found p',
        'font_size_card_title' => '.site-home .service-card h3',
        'font_size_card_body' => '.site-home .service-card p',
        'font_size_feature' => '.site-home .feature-item span',
        'font_size_review_name' => '.site-home .review-card-name',
        'font_size_review_body' => '.site-home .review-card-message,.site-home .review-card-date',
        'font_size_contact_label' => '.site-home .contact-info-text small',
        'font_size_contact_value' => '.site-home .contact-info-text strong',
        'font_size_footer' => '.site-home .footer-copy,.site-home .footer-links a,.site-service .footer-copy,.site-service .footer-links a',
        'font_size_service_hero_title' => '.site-service .hero h1',
        'font_size_service_breadcrumb' => '.site-service .hero-breadcrumb,.site-service .hero-breadcrumb a',
        'font_size_form_title' => '.site-home .review-modal h3,.site-home .review-form-success h3',
        'font_size_form_hint' => '.site-home .review-modal .hint,.site-home .review-photo-zone p',
        'font_size_form_label' => '.site-home .review-form label,.site-home .review-clear-all-btn',
        'font_size_form_input' => '.site-home .review-form input,.site-home .review-form textarea,.site-home .review-form input::placeholder,.site-home .review-form textarea::placeholder',
    ];

    foreach ($typographySelectors as $key => $selector) {
        $raw = trim((string)($content[$key] ?? ''));
        if ($raw === '' || !is_numeric($raw)) continue;
        $size = (float)$raw;
        if ($size < 8 || $size > 120) continue;
        $sizeValue = rtrim(rtrim(number_format($size, 1, '.', ''), '0'), '.');
        $rules[] = $selector . '{font-size:' . $sizeValue . 'px!important;}';
    }

    return implode("\n", $rules);
}
