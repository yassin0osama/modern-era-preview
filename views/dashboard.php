<?php
// Prevent direct execution of view files without the application bootstrap.
if (!function_exists('h')) {
    $_SERVER['REQUEST_URI'] = '/admin/dashboard';
    require dirname(__DIR__) . '/index.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" sizes="64x64" href="/assets/favicon.png">
    <link rel="shortcut icon" href="/assets/favicon.ico">
    <link rel="apple-touch-icon" href="/assets/favicon.png">
    <title>لوحة التحكم - معرض الصور</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/css/admin.css">
    <style>
        .settings-list { display: flex; flex-direction: column; gap: 10px; margin-top: 1.5rem; }
        .settings-row {
            display: flex; align-items: center; gap: 16px;
            background: #fff; border: 1px solid rgba(246,116,31,0.15);
            border-radius: 8px; padding: 14px 18px;
        }
        .settings-row-icon {
            width: 42px; height: 42px; border-radius: 50%;
            background: rgba(246,116,31,0.1); color: var(--gold, #f6741f);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .settings-row-info { flex: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .settings-row-info strong { font-size: 0.95rem; }
        .settings-row-info span { font-size: 0.8rem; color: var(--text-muted, #777282); }
        .settings-row-path a { color: var(--gold, #f6741f); text-decoration: none; }
        .settings-row-actions { display: flex; gap: 8px; flex-shrink: 0; }
        .badge-you {
            font-size: 0.75rem; background: rgba(39,174,96,0.12); color: #27ae60;
            padding: 4px 10px; border-radius: 20px; font-weight: 600;
        }
        @media (max-width: 640px) {
            .settings-row { flex-wrap: wrap; }
            .settings-row-actions { width: 100%; justify-content: flex-end; }
        }
        .review-row {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
            background: #fff; border: 1px solid rgba(246,116,31,0.15);
            border-radius: 8px; padding: 16px 18px; margin-bottom: 10px;
        }
        .review-row-main { flex: 1; min-width: 0; }
        .review-row-head { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 6px; }
        .review-row-head strong { font-size: 1rem; }
        .review-row-phone, .review-row-date { font-size: 0.8rem; color: var(--text-muted, #777282); }
        .review-row-message { font-size: 0.9rem; line-height: 1.7; color: #333; margin-bottom: 8px; white-space: pre-wrap; }
        .review-row-images { display: flex; gap: 8px; flex-wrap: wrap; }
        .review-row-images img {
            width: 64px; height: 64px; object-fit: cover; border-radius: 6px;
            border: 1px solid rgba(246,116,31,0.2);
        }
        @media (max-width: 640px) {
            .review-row { flex-wrap: wrap; }
        }
    </style>
    <link rel="stylesheet" href="/css/premium-admin.css?v=20260905-hero-opacity">
</head>
<body class="site-admin">
    <!-- ══════════ SIDEBAR ══════════ -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon brand-logo-icon">
                <img src="/assets/logo-nasaq-light.png" alt="شعار نسق الهوية">
            </div>
            <div class="brand-text">
                <span class="brand-title">لوحة التحكم</span>
                <span class="brand-sub">نسق الهوية</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">المجلدات</span>
                <ul class="nav-list" id="categoryList">
                    <?php foreach ($categories as $cat):
                        $catStat = find_category_stat($stats, $cat);
                        $catCount = $catStat['count'] ?? 0;
                        $isActive = $cat === $currentCategory;
                        $catLabel = str_replace('-', ' ', str_replace('services/', 'خدمة: ', $cat)); ?>
                    <li class="nav-item<?= $isActive ? ' active' : '' ?>" data-category="<?= h($cat) ?>">
                        <a href="?category=<?= h(rawurlencode($cat)) ?>" class="nav-link" onclick="showView('gallery')">
                            <i class="fas fa-folder<?= $isActive ? '-open' : '' ?>"></i>
                            <span><?= h($catLabel) ?></span>
                            <span class="nav-badge"><?= h($catCount) ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="nav-section">
                <span class="nav-label">الإدارة</span>
                <ul class="nav-list">
                    <li class="nav-item" id="navServices">
                        <a href="#" class="nav-link" onclick="showView('services'); return false;">
                            <i class="fas fa-concierge-bell"></i>
                            <span>إدارة الخدمات</span>
                        </a>
                    </li>
                    <li class="nav-item" id="navContent">
                        <a href="#" class="nav-link" onclick="showView('content'); return false;">
                            <i class="fas fa-pen-ruler"></i>
                            <span>إدارة النصوص والمحتوى</span>
                        </a>
                    </li>
                    <li class="nav-item" id="navAdmins">
                        <a href="#" class="nav-link" onclick="showView('admins'); return false;">
                            <i class="fas fa-user-shield"></i>
                            <span>إدارة المشرفين</span>
                        </a>
                    </li>
                    <li class="nav-item" id="navReviews">
                        <a href="#" class="nav-link" onclick="showView('reviews'); return false;">
                            <i class="fas fa-comment-dots"></i>
                            <span>آراء العملاء</span>
                            <span class="nav-badge"><?= h(count($reviewsList)) ?></span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="user-details">
                    <span class="user-name"><?= h($user['username'] ?? '') ?></span>
                    <span class="user-role">مدير النظام</span>
                </div>
            </div>
            <a href="/admin/logout" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>تسجيل الخروج</span>
            </a>
        </div>
    </aside>

    <!-- ══════════ MOBILE OVERLAY ══════════ -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ══════════ MAIN CONTENT ══════════ -->
    <main class="main-content">
        <!-- Top Bar -->
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="قائمة">
                <i class="fas fa-bars"></i>
            </button>
            <h2 class="page-title">إدارة الصور</h2>
            <div class="topbar-actions">
                <a href="/" target="_blank" class="btn btn-outline btn-sm">
                    <i class="fas fa-external-link-alt"></i>
                    عرض الموقع
                </a>
            </div>
        </header>

        <!-- ══════════ GALLERY VIEW ══════════ -->
        <div id="galleryView">

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total"><i class="fas fa-images"></i></div>
                <div class="stat-info">
                    <span class="stat-number"><?= h($totalImages) ?></span>
                    <span class="stat-label">إجمالي الصور</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon folders"><i class="fas fa-folder"></i></div>
                <div class="stat-info">
                    <span class="stat-number"><?= h(count($categories)) ?></span>
                    <span class="stat-label">المجلدات</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon size"><i class="fas fa-hdd"></i></div>
                <div class="stat-info">
                    <span class="stat-number"><?= h($totalSize) ?></span>
                    <span class="stat-label">إجمالي الحجم</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon category"><i class="fas fa-folder-open"></i></div>
                <div class="stat-info">
                    <span class="stat-number"><?= h(count($currentImages)) ?></span>
                    <span class="stat-label">الصور الحالية</span>
                </div>
            </div>
        </div>

        <!-- Category Header -->
        <div class="category-header">
            <div class="category-title">
                <i class="fas fa-folder-open"></i>
                <h3><?= h(str_replace('-', ' ', str_replace('services/', 'خدمة: ', $currentCategory))) ?></h3>
                <span class="category-path">/uploads/<?= h($currentCategory) ?></span>
            </div>
            <div class="category-actions">
                <button class="btn btn-primary" id="uploadBtn">
                    <i class="fas fa-cloud-upload-alt"></i>
                    رفع صور
                </button>
                <button class="btn btn-outline" id="newFolderBtn">
                    <i class="fas fa-folder-plus"></i>
                    مجلد جديد
                </button>
                <?php if (!in_array($currentCategory, ['hero','about','partners'], true)): ?>
                <button class="btn btn-danger" id="deleteFolderBtn">
                    <i class="fas fa-trash-alt"></i>
                    حذف المجلد
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upload Zone -->
        <div class="upload-zone" id="uploadZone">
            <div class="upload-zone-inner">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>اسحب الصور هنا أو <span>انقر لاختيار الملفات</span></p>
                <small>PNG, JPG, GIF, WebP - الحد الأقصى <?= h($config['MAX_FILE_SIZE'] / (1024*1024)) ?>MB لكل ملف</small>
            </div>
            <input type="file" id="fileInput" multiple accept="image/*" hidden>
        </div>

        <!-- Upload Progress -->
        <div class="upload-progress" id="uploadProgress" style="display:none;">
            <div class="progress-header">
                <span id="progressText">جاري الرفع...</span>
                <span id="progressCount">0 / 0</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill"></div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar" id="toolbar">
            <div class="toolbar-info">
                <span id="selectedCount">لم يتم اختيار أي صورة</span>
            </div>
            <div class="toolbar-actions">
                <button class="btn btn-danger btn-sm" id="deleteSelectedBtn" disabled>
                    <i class="fas fa-trash-alt"></i>
                    حذف المحدد
                </button>
                <button class="btn btn-outline btn-sm" id="selectAllBtn">
                    <i class="fas fa-check-square"></i>
                    تحديد الكل
                </button>
                <button class="btn btn-outline btn-sm" id="deselectAllBtn" style="display:none;">
                    <i class="fas fa-square"></i>
                    إلغاء التحديد
                </button>
            </div>
        </div>

        <!-- Images Grid -->
        <div class="images-grid" id="imagesGrid" data-category="<?= h($currentCategory) ?>">
            <?php if (count($currentImages) === 0): ?>
            <div class="empty-state">
                <i class="fas fa-images"></i>
                <h4>لا توجد صور في هذا المجلد</h4>
                <p>استخدم زر "رفع صور" أو اسحب الملفات لبدء الرفع</p>
            </div>
            <?php else: ?>
                <?php foreach ($currentImages as $index => $image): ?>
                <div class="image-card" data-filename="<?= h($image['filename'] ?? '') ?>" data-index="<?= h($index) ?>">
                    <div class="image-card-inner">
                        <div class="image-select">
                            <input type="checkbox" class="image-checkbox" id="cb-<?= h($index) ?>" aria-label="تحديد <?= h($image['filename'] ?? '') ?>">
                        </div>
                        <div class="image-preview">
                            <img src="<?= h($image['url'] ?? '') ?>" alt="" loading="lazy">
                        </div>
                        <div class="image-overlay">
                            <div class="image-actions">
                                <button class="img-action-btn view-btn" title="عرض" data-filename="<?= h($image['filename'] ?? '') ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="img-action-btn rename-btn" title="إعادة تسمية" data-filename="<?= h($image['filename'] ?? '') ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="img-action-btn replace-btn" title="استبدال" data-filename="<?= h($image['filename'] ?? '') ?>">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                                <button class="img-action-btn delete-btn" title="حذف" data-filename="<?= h($image['filename'] ?? '') ?>">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="image-info">
                            <span class="image-name" title="<?= h($image['filename'] ?? '') ?>">
                                <?= h(u_substr((string)($image['filename'] ?? ''), 0, 30)) ?><?= u_strlen((string)($image['filename'] ?? '')) > 30 ? '...' : '' ?>
                            </span>
                            <span class="image-meta"><?= h(number_format(((float)($image['size'] ?? 0))/1024, 1, '.', '')) ?> KB &middot; <?= h(strtoupper((string)($image['ext'] ?? ''))) ?></span>
                        </div>
                        <div class="drag-handle" title="سحب لإعادة الترتيب">
                            <i class="fas fa-grip-vertical"></i>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        </div>
        <!-- ══════════ END GALLERY VIEW ══════════ -->

        <!-- ══════════ SERVICES VIEW ══════════ -->
        <div id="servicesView" style="display:none;">
            <div class="category-header">
                <div class="category-title">
                    <i class="fas fa-concierge-bell"></i>
                    <h3>إدارة الخدمات (المعارض)</h3>
                </div>
                <div class="category-actions">
                    <button class="btn btn-primary" id="newServiceBtn">
                        <i class="fas fa-plus"></i>
                        خدمة جديدة
                    </button>
                </div>
            </div>

            <div class="settings-list" id="servicesList">
                <?php if (count($servicesList) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-concierge-bell"></i>
                    <h4>لا توجد خدمات بعد</h4>
                    <p>اضغط "خدمة جديدة" لإضافة أول خدمة</p>
                </div>
                <?php endif; ?>
                <?php foreach ($servicesList as $s): ?>
                <div class="settings-row" data-slug="<?= h($s['slug'] ?? '') ?>">
                    <div class="settings-row-icon"><i class="fas fa-images"></i></div>
                    <div class="settings-row-info">
                        <strong><?= h($s['title'] ?? '') ?></strong>
                        <span><?= h(($s['desc'] ?? '') !== '' ? $s['desc'] : 'بدون وصف') ?></span>
                        <span class="settings-row-path">/uploads/<?= h($s['category'] ?? '') ?> &middot; <a href="/service/<?= h($s['slug'] ?? '') ?>" target="_blank">معاينة الصفحة <i class="fas fa-external-link-alt"></i></a></span>
                    </div>
                    <div class="settings-row-actions">
                        <button class="btn btn-outline btn-sm edit-service-btn" data-slug="<?= h($s['slug'] ?? '') ?>" data-title="<?= h($s['title'] ?? '') ?>" data-desc="<?= h($s['desc'] ?? '') ?>">
                            <i class="fas fa-edit"></i> تعديل
                        </button>
                        <button class="btn btn-outline btn-sm manage-images-btn" data-category="<?= h($s['category'] ?? '') ?>">
                            <i class="fas fa-images"></i> الصور
                        </button>
                        <button class="btn btn-danger btn-sm delete-service-btn" data-slug="<?= h($s['slug'] ?? '') ?>" data-title="<?= h($s['title'] ?? '') ?>">
                            <i class="fas fa-trash-alt"></i> حذف
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>


        <!-- ══════════ CONTENT VIEW ══════════ -->
        <div id="contentView" style="display:none;">
            <div class="category-header content-admin-header">
                <div class="category-title">
                    <i class="fas fa-pen-ruler"></i>
                    <div>
                        <h3>إدارة النصوص والمحتوى</h3>
                        <p class="content-admin-hint">غيّر كلام الموقع من هنا واضغط حفظ. التعديلات تظهر على الموقع مباشرة بدون تعديل كود.</p>
                    </div>
                </div>
                <div class="category-actions">
                    <button class="btn btn-primary" id="saveContentBtn" type="button">
                        <i class="fas fa-save"></i>
                        حفظ كل النصوص
                    </button>
                </div>
            </div>

            <?php
            $contentGroups = [
                'الهوية والقائمة' => [
                    ['brand_title','اسم العلامة','text'], ['brand_tagline','الوصف تحت اللوجو','text'],
                    ['nav_home','القائمة: الرئيسية','text'], ['nav_about','القائمة: من نحن','text'],
                    ['nav_services','القائمة: خدماتنا','text'], ['nav_partners','القائمة: شركاؤنا','text'],
                    ['nav_reviews','القائمة: آراء العملاء','text'], ['nav_contact','القائمة: تواصل معنا','text'],
                ],
                'الرئيسية' => [
                    ['hero_eyebrow','السطر الصغير أعلى العنوان','text'],
                    ['hero_title_top','العنوان الكبير - السطر الأول','text'],
                    ['hero_title_accent','العنوان البرتقالي - السطر الثاني','text'],
                    ['hero_title_font','نوع خط العنوان الرئيسي','select',[
                        'ibm'=>'IBM Plex Sans Arabic — عادي',
                        'cairo'=>'Cairo',
                        'tajawal'=>'Tajawal',
                    ]],
                    ['hero_title_gap','المسافة بين سطري العنوان (بكسل)','number'],
                    ['hero_background_opacity','وضوح خلفية الـ Hero','range'],
                    ['hero_subtitle','الوصف أسفل العنوان','textarea'],
                    ['hero_primary_cta','زر الخدمات','text'], ['hero_secondary_cta','زر التواصل','text'],
                    ['hero_stat_1_value','رقم الإحصائية 1','text'], ['hero_stat_1_label','اسم الإحصائية 1','text'],
                    ['hero_stat_2_value','رقم الإحصائية 2','text'], ['hero_stat_2_label','اسم الإحصائية 2','text'],
                    ['hero_stat_3_value','رقم الإحصائية 3','text'], ['hero_stat_3_label','اسم الإحصائية 3','text'],
                    ['scroll_hint','نص اكتشف المزيد','text'],
                ],
                'من نحن' => [
                    ['about_eyebrow','العنوان الصغير','text'], ['about_title_top','العنوان - السطر الأول','text'],
                    ['about_title_accent','العنوان المميز - السطر الثاني','text'], ['about_text','وصف من نحن','textarea'],
                    ['about_badge_value','رقم الخبرة','text'], ['about_badge_label','وصف الخبرة','text'],
                    ['feature_1','ميزة 1','text'], ['feature_2','ميزة 2','text'], ['feature_3','ميزة 3','text'],
                    ['feature_4','ميزة 4','text'], ['feature_5','ميزة 5','text'], ['feature_6','ميزة 6','text'],
                ],
                'الخدمات والشركاء' => [
                    ['services_eyebrow','الخدمات: العنوان الصغير','text'], ['services_title','الخدمات: العنوان الرئيسي','text'],
                    ['services_subtitle','الخدمات: الوصف','textarea'], ['service_details_label','نص زر تفاصيل الخدمة','text'],
                    ['partners_eyebrow','الشركاء: العنوان الصغير','text'], ['partners_title','الشركاء: العنوان الرئيسي','text'],
                    ['partners_subtitle','الشركاء: الوصف','textarea'], ['partners_empty','رسالة عدم وجود شركاء','text'],
                ],
                'آراء العملاء' => [
                    ['reviews_eyebrow','العنوان الصغير','text'], ['reviews_title','العنوان الرئيسي','text'],
                    ['reviews_subtitle','الوصف','textarea'], ['reviews_empty','رسالة عدم وجود آراء','text'],
                    ['reviews_cta','زر مشاركة الرأي','text'],
                ],
                'التواصل والفوتر' => [
                    ['contact_eyebrow','العنوان الصغير','text'], ['contact_title_top','عنوان التواصل - السطر الأول','text'],
                    ['contact_title_bottom','عنوان التواصل - السطر الثاني','text'], ['phone','رقم الهاتف','text'],
                    ['whatsapp','رقم واتساب المعروض','text'], ['address','العنوان','textarea'],
                    ['facebook_url','رابط فيسبوك','url'], ['instagram_url','رابط إنستغرام','url'],
                    ['whatsapp_url','رابط واتساب','url'], ['map_embed_url','رابط الخريطة المضمنة','url'],
                    ['map_open_url','رابط فتح الخريطة','url'], ['map_button_label','نص زر الخريطة','text'],
                    ['footer_company','اسم الشركة في الفوتر','text'],
                ],
            ];
            ?>
            <div class="content-groups">
                <?php foreach ($contentGroups as $groupTitle => $fields): ?>
                <section class="content-section-card">
                    <div class="content-section-head">
                        <h4><?= h($groupTitle) ?></h4>
                    </div>
                    <div class="content-fields-grid">
                        <?php foreach ($fields as $field):
                            [$key,$label,$type] = $field;
                            $options = $field[3] ?? [];
                        ?>
                        <div class="form-group content-field<?= in_array($type, ['textarea','range'], true) ? ' content-field-wide' : '' ?>">
                            <label for="content_<?= h($key) ?>"><?= h($label) ?></label>
                            <?php if ($type === 'textarea'): ?>
                            <textarea id="content_<?= h($key) ?>" class="form-input content-textarea" data-content-key="<?= h($key) ?>" rows="4"><?= h(content_value($content,$key)) ?></textarea>
                            <?php elseif ($type === 'range'): ?>
                            <?php $rangeValue = is_numeric(content_value($content,$key)) ? max(0, min(100, (int)content_value($content,$key))) : 22; ?>
                            <div class="content-range-control">
                                <input id="content_<?= h($key) ?>" type="range" class="content-range-input" data-content-key="<?= h($key) ?>" min="0" max="100" step="1" value="<?= h((string)$rangeValue) ?>">
                                <output class="content-range-value" for="content_<?= h($key) ?>"><?= h((string)$rangeValue) ?>%</output>
                            </div>
                            <small class="content-field-help">0% لإخفاء الخلفية، و100% لإظهار الصورة بأقصى وضوح.</small>
                            <?php elseif ($type === 'select'): ?>
                            <select id="content_<?= h($key) ?>" class="form-input" data-content-key="<?= h($key) ?>">
                                <?php $currentValue = content_value($content,$key); foreach ($options as $optionValue => $optionLabel): ?>
                                <option value="<?= h((string)$optionValue) ?>"<?= $currentValue === (string)$optionValue ? ' selected' : '' ?>><?= h((string)$optionLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php else: ?>
                            <input id="content_<?= h($key) ?>" type="<?= h($type) ?>" class="form-input" data-content-key="<?= h($key) ?>" value="<?= h(content_value($content,$key)) ?>"<?= $key === 'hero_title_gap' ? ' min="0" max="40" step="1"' : '' ?>>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endforeach; ?>
            </div>
            <div class="content-save-bar">
                <span><i class="fas fa-circle-info"></i> احفظ ثم افتح الموقع لمشاهدة التعديل.</span>
                <button class="btn btn-primary" id="saveContentBtnBottom" type="button"><i class="fas fa-save"></i> حفظ كل النصوص</button>
            </div>
        </div>

        <!-- ══════════ ADMINS VIEW ══════════ -->
        <div id="adminsView" style="display:none;">
            <div class="category-header">
                <div class="category-title">
                    <i class="fas fa-user-shield"></i>
                    <h3>إدارة المشرفين</h3>
                </div>
                <div class="category-actions">
                    <button class="btn btn-primary" id="newAdminBtn">
                        <i class="fas fa-user-plus"></i>
                        مشرف جديد
                    </button>
                </div>
            </div>

            <div class="settings-list" id="adminsList">
                <?php foreach ($adminsList as $a): ?>
                <div class="settings-row" data-username="<?= h($a['username'] ?? '') ?>">
                    <div class="settings-row-icon"><i class="fas fa-user"></i></div>
                    <div class="settings-row-info">
                        <strong><?= h($a['username'] ?? '') ?></strong>
                        <span>تم الإنشاء: <?= h(format_date_ar($a['createdAt'] ?? 0)) ?></span>
                    </div>
                    <div class="settings-row-actions">
                        <?php if (($a['username'] ?? '') === ($user['username'] ?? '')): ?>
                        <span class="badge-you">أنت الآن</span>
                        <?php else: ?>
                        <button class="btn btn-danger btn-sm delete-admin-btn" data-username="<?= h($a['username'] ?? '') ?>">
                            <i class="fas fa-trash-alt"></i> حذف
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ══════════ REVIEWS VIEW ══════════ -->
        <div id="reviewsView" style="display:none;">
            <div class="category-header">
                <div class="category-title">
                    <i class="fas fa-comment-dots"></i>
                    <h3>آراء العملاء</h3>
                </div>
            </div>

            <div class="settings-list" id="reviewsList">
                <?php if (count($reviewsList) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-comment-dots"></i>
                    <h4>لا توجد آراء بعد</h4>
                    <p>آراء العملاء اللي هتتبعت من الموقع هتظهر هنا</p>
                </div>
                <?php endif; ?>
                <?php foreach ($reviewsList as $r): ?>
                <div class="review-row" data-id="<?= h($r['id'] ?? '') ?>">
                    <div class="review-row-main">
                        <div class="review-row-head">
                            <strong><?= h($r['name'] ?? '') ?></strong>
                            <span class="review-row-phone"><i class="fas fa-phone-alt"></i> <?= h($r['phone'] ?? '') ?></span>
                            <span class="review-row-date"><?= h(format_date_ar($r['createdAt'] ?? 0, true)) ?></span>
                        </div>
                        <p class="review-row-message"><?= h($r['message'] ?? '') ?></p>
                        <?php if (!empty($r['images'])): ?>
                        <div class="review-row-images">
                            <?php foreach (($r['images'] ?? []) as $img): ?>
                            <a href="<?= h($img['url'] ?? '') ?>" target="_blank"><img src="<?= h($img['url'] ?? '') ?>" alt=""></a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="settings-row-actions">
                        <button class="btn btn-danger btn-sm delete-review-btn" data-id="<?= h($r['id'] ?? '') ?>" data-name="<?= h($r['name'] ?? '') ?>">
                            <i class="fas fa-trash-alt"></i> حذف
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Toast Notifications -->
        <div class="toast-container" id="toastContainer"></div>
    </main>

    <!-- ══════════ MODALS ══════════ -->

    <!-- Image Preview Modal -->
    <div class="modal" id="previewModal" role="dialog" aria-modal="true" aria-label="عرض الصورة">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-preview">
            <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            <img src="" alt="" class="preview-img" id="previewImg">
            <div class="preview-info" id="previewInfo"></div>
        </div>
    </div>

    <!-- Rename Modal -->
    <div class="modal" id="renameModal" role="dialog" aria-modal="true" aria-label="إعادة تسمية">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h4><i class="fas fa-edit"></i> إعادة تسمية الملف</h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="newFilename">الاسم الجديد (مع الامتداد)</label>
                    <input type="text" id="newFilename" class="form-input" placeholder="example.jpg">
                    <input type="hidden" id="oldFilename">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إلغاء</button>
                <button class="btn btn-primary" id="confirmRenameBtn">
                    <i class="fas fa-check"></i> حفظ
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal" role="dialog" aria-modal="true" aria-label="تأكيد الحذف">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h4><i class="fas fa-exclamation-triangle"></i> تأكيد الحذف</h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <p class="confirm-text">هل أنت متأكد من حذف <strong id="deleteTargetName"></strong>؟</p>
                <p class="confirm-hint">هذا الإجراء لا يمكن التراجع عنه.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إلغاء</button>
                <button class="btn btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash-alt"></i> حذف
                </button>
            </div>
        </div>
    </div>

    <!-- New Folder Modal -->
    <div class="modal" id="newFolderModal" role="dialog" aria-modal="true" aria-label="مجلد جديد">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h4><i class="fas fa-folder-plus"></i> مجلد جديد</h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="newFolderName">اسم المجلد</label>
                    <input type="text" id="newFolderName" class="form-input" placeholder="مثال: services/new-service">
                    <small class="form-hint">يمكنك استخدام / لإنشاء مجلد فرعي</small>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إلغاء</button>
                <button class="btn btn-primary" id="confirmNewFolderBtn">
                    <i class="fas fa-check"></i> إنشاء
                </button>
            </div>
        </div>
    </div>

    <!-- Service Modal (create/edit) -->
    <div class="modal" id="serviceModal" role="dialog" aria-modal="true" aria-label="الخدمة">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h4><i class="fas fa-concierge-bell"></i> <span id="serviceModalTitle">خدمة جديدة</span></h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="serviceTitle">اسم الخدمة</label>
                    <input type="text" id="serviceTitle" class="form-input" placeholder="مثال: أعمال النيون">
                    <input type="hidden" id="serviceSlug">
                </div>
                <div class="form-group">
                    <label for="serviceDesc">وصف مختصر (يظهر في بطاقة الرئيسية فقط - اختياري)</label>
                    <input type="text" id="serviceDesc" class="form-input" placeholder="جملة قصيرة عن الخدمة">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إلغاء</button>
                <button class="btn btn-primary" id="confirmServiceBtn">
                    <i class="fas fa-check"></i> حفظ
                </button>
            </div>
        </div>
    </div>

    <!-- New Admin Modal -->
    <div class="modal" id="adminModal" role="dialog" aria-modal="true" aria-label="مشرف جديد">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h4><i class="fas fa-user-plus"></i> مشرف جديد</h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="adminUsername">اسم المستخدم (إنجليزي)</label>
                    <input type="text" id="adminUsername" class="form-input" placeholder="username" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="adminPassword">كلمة المرور (6 أحرف على الأقل)</label>
                    <input type="password" id="adminPassword" class="form-input" placeholder="••••••••" autocomplete="new-password">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إلغاء</button>
                <button class="btn btn-primary" id="confirmAdminBtn">
                    <i class="fas fa-check"></i> إضافة
                </button>
            </div>
        </div>
    </div>

    <!-- Replace File Input -->
    <input type="file" id="replaceInput" accept="image/*" hidden>

    <script>
        // Pass server data to JavaScript (must run BEFORE admin.js loads it)
        window.adminConfig = {
            currentCategory: <?= json_encode($currentCategory, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            categories: <?= json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            uploadUrl: '/api/upload',
            deleteUrl: '/api/delete',
            renameUrl: '/api/rename',
            createCategoryUrl: '/api/create-category',
            saveOrderUrl: '/api/save-order',
            getImagesUrl: '/api/get-images',
            maxFileSize: <?= json_encode($config['MAX_FILE_SIZE']) ?>,
            allowedTypes: <?= json_encode(array_keys($config['ALLOWED_TYPES']), JSON_UNESCAPED_SLASHES) ?>,
        };
    </script>
    <script src="/js/admin.js"></script>
    <script>

        // ─── View switching (Gallery / Services / Admins) ───
        function showView(view) {
            document.getElementById('galleryView').style.display = view === 'gallery' ? '' : 'none';
            document.getElementById('servicesView').style.display = view === 'services' ? '' : 'none';
            document.getElementById('contentView').style.display = view === 'content' ? '' : 'none';
            document.getElementById('adminsView').style.display = view === 'admins' ? '' : 'none';
            document.getElementById('reviewsView').style.display = view === 'reviews' ? '' : 'none';

            document.getElementById('navServices').classList.toggle('active', view === 'services');
            document.getElementById('navContent').classList.toggle('active', view === 'content');
            document.getElementById('navAdmins').classList.toggle('active', view === 'admins');
            document.getElementById('navReviews').classList.toggle('active', view === 'reviews');
            document.querySelectorAll('#categoryList .nav-item').forEach((li) => {
                if (view !== 'gallery') li.classList.remove('active');
            });

            const titles = { gallery: 'إدارة الصور', services: 'إدارة الخدمات', content: 'إدارة النصوص والمحتوى', admins: 'إدارة المشرفين', reviews: 'آراء العملاء' };
            document.querySelector('.page-title').textContent = titles[view];
        }

        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        document.querySelectorAll('.modal .modal-close, .modal [data-dismiss="modal"], .modal .modal-backdrop').forEach((el) => {
            el.addEventListener('click', (e) => {
                const modal = e.target.closest('.modal');
                if (modal) modal.classList.remove('active');
            });
        });

        async function apiCall(url, data) {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(data || {}),
            });
            return res.json();
        }

        function showToast(message, type) {
            if (window.showAdminToast) return window.showAdminToast(message, type);
            alert(message);
        }

        // ─── Delete current folder ───
        const deleteFolderBtn = document.getElementById('deleteFolderBtn');
        if (deleteFolderBtn) {
            deleteFolderBtn.addEventListener('click', async () => {
                const category = window.adminConfig.currentCategory;
                if (!confirm(`متأكد إنك عايز تحذف المجلد "${category}" وكل الصور اللي فيه؟ الإجراء ده نهائي.`)) return;
                const result = await apiCall('/api/delete-category', { category });
                if (result.success) {
                    window.location.href = '/admin/dashboard';
                } else {
                    showToast(result.error || 'فشل حذف المجلد', 'error');
                }
            });
        }

        // ─── Services: create / edit ───
        const newServiceBtn = document.getElementById('newServiceBtn');
        if (newServiceBtn) {
            newServiceBtn.addEventListener('click', () => {
                document.getElementById('serviceModalTitle').textContent = 'خدمة جديدة';
                document.getElementById('serviceSlug').value = '';
                document.getElementById('serviceTitle').value = '';
                document.getElementById('serviceDesc').value = '';
                openModal('serviceModal');
            });
        }

        document.querySelectorAll('.edit-service-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('serviceModalTitle').textContent = 'تعديل الخدمة';
                document.getElementById('serviceSlug').value = btn.dataset.slug;
                document.getElementById('serviceTitle').value = btn.dataset.title;
                document.getElementById('serviceDesc').value = btn.dataset.desc;
                openModal('serviceModal');
            });
        });

        const confirmServiceBtn = document.getElementById('confirmServiceBtn');
        if (confirmServiceBtn) {
            confirmServiceBtn.addEventListener('click', async () => {
                const slug = document.getElementById('serviceSlug').value;
                const title = document.getElementById('serviceTitle').value.trim();
                const desc = document.getElementById('serviceDesc').value.trim();
                if (!title) { showToast('اسم الخدمة مطلوب', 'error'); return; }

                const url = slug ? '/api/services/rename' : '/api/services';
                const payload = slug ? { slug, title, desc } : { title, desc };
                const result = await apiCall(url, payload);
                if (result.success) {
                    window.location.reload();
                } else {
                    showToast(result.error || 'فشلت العملية', 'error');
                }
            });
        }

        document.querySelectorAll('.delete-service-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm(`متأكد إنك عايز تحذف خدمة "${btn.dataset.title}"؟ هيتم حذف كل صورها كمان.`)) return;
                const result = await apiCall('/api/services/delete', { slug: btn.dataset.slug });
                if (result.success) {
                    window.location.reload();
                } else {
                    showToast(result.error || 'فشل حذف الخدمة', 'error');
                }
            });
        });

        document.querySelectorAll('.manage-images-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                window.location.href = '/admin/dashboard?category=' + encodeURIComponent(btn.dataset.category);
            });
        });

        // ─── Website content: edit / save ───
        document.querySelectorAll('.content-range-input').forEach((range) => {
            const output = range.closest('.content-range-control')?.querySelector('.content-range-value');
            const syncRangeValue = () => { if (output) output.textContent = range.value + '%'; };
            range.addEventListener('input', syncRangeValue);
            syncRangeValue();
        });

        async function saveWebsiteContent(button) {
            const payload = {};
            document.querySelectorAll('[data-content-key]').forEach((field) => {
                payload[field.dataset.contentKey] = field.value;
            });
            const original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';
            try {
                const result = await apiCall('/api/content', payload);
                if (result.success) {
                    showToast('تم حفظ نصوص الموقع بنجاح.', 'success');
                } else {
                    showToast(result.error || 'فشل حفظ النصوص', 'error');
                }
            } catch (e) {
                showToast('تعذر الاتصال بالخادم أثناء الحفظ.', 'error');
            } finally {
                button.disabled = false;
                button.innerHTML = original;
            }
        }
        ['saveContentBtn','saveContentBtnBottom'].forEach((id) => {
            const btn = document.getElementById(id);
            if (btn) btn.addEventListener('click', () => saveWebsiteContent(btn));
        });

        // ─── Admins: create / delete ───
        const newAdminBtn = document.getElementById('newAdminBtn');
        if (newAdminBtn) {
            newAdminBtn.addEventListener('click', () => {
                document.getElementById('adminUsername').value = '';
                document.getElementById('adminPassword').value = '';
                openModal('adminModal');
            });
        }

        const confirmAdminBtn = document.getElementById('confirmAdminBtn');
        if (confirmAdminBtn) {
            confirmAdminBtn.addEventListener('click', async () => {
                const username = document.getElementById('adminUsername').value.trim();
                const password = document.getElementById('adminPassword').value;
                const result = await apiCall('/api/admins', { username, password });
                if (result.success) {
                    window.location.reload();
                } else {
                    showToast(result.error || 'فشلت العملية', 'error');
                }
            });
        }

        document.querySelectorAll('.delete-admin-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm(`متأكد إنك عايز تحذف المشرف "${btn.dataset.username}"؟`)) return;
                const result = await apiCall('/api/admins/delete', { username: btn.dataset.username });
                if (result.success) {
                    window.location.reload();
                } else {
                    showToast(result.error || 'فشل حذف المشرف', 'error');
                }
            });
        });

        // ─── Reviews: delete ───
        document.querySelectorAll('.delete-review-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm(`متأكد إنك عايز تحذف رأي "${btn.dataset.name}"؟ هيتم حذف صوره كمان.`)) return;
                const result = await apiCall('/api/reviews/delete', { id: btn.dataset.id });
                if (result.success) {
                    document.querySelector(`.review-row[data-id="${CSS.escape(btn.dataset.id)}"]`).remove();
                    showToast('تم حذف الرأي بنجاح.', 'success');
                } else {
                    showToast(result.error || 'فشل حذف الرأي', 'error');
                }
            });
        });
    </script>
</body>
</html>
