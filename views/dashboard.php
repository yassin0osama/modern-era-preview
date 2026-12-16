<?php
// Prevent direct execution of view files without the application bootstrap.
if (!function_exists('h')) {
    $_SERVER['REQUEST_URI'] = '/admin/dashboard';
    require dirname(__DIR__) . '/index.php';
    exit;
}
$siteLogoUrl = theme_versioned_url(content_media_url($content, 'site_logo_url', '/assets/logo-nasaq.png'));
$siteFaviconUrl = theme_versioned_url(content_media_url($content, 'site_favicon_url', '/assets/favicon.png'));
$can = static fn(string ...$p): bool => auth_can(...$p);
$permissionCatalog = permissions_catalog();
$isFullAdmin = count($permissions) === count($permissionCatalog);
// Views this admin may open, in sidebar order. The first is the landing view.
$allowedViews = [];
if ($can('stats', 'activity')) $allowedViews[] = 'dashboard';
if ($folders) $allowedViews[] = 'gallery';
foreach (['assets'=>'assets','services'=>'services','content'=>'content','reviews'=>'reviews','admins'=>'admins','backup'=>'backup','settings'=>'settings'] as $view => $perm) {
    if ($can($perm)) $allowedViews[] = $view;
}
if (!$allowedViews) $allowedViews[] = 'none';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="shortcut icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="apple-touch-icon" href="<?= h($siteFaviconUrl) ?>">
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

        .identity-settings-card { margin-bottom: 18px; }
        .identity-settings-card .content-section-head { align-items: flex-start; gap: 10px; }
        .identity-settings-note { margin: 5px 0 0; color: var(--text-muted, #777282); font-size: .82rem; line-height: 1.7; }
        .identity-colors-grid, .typography-settings-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px;
        }
        .identity-color-field, .typography-size-field {
            border: 1px solid rgba(246,116,31,.13); border-radius: 10px; padding: 13px 14px;
            background: rgba(255,255,255,.025);
        }
        .identity-color-field label, .typography-size-field label {
            display: block; font-weight: 700; margin-bottom: 8px; font-size: .88rem;
        }
        .identity-color-control { display: flex; align-items: center; gap: 10px; }
        .identity-color-control input[type="color"] {
            width: 58px; height: 42px; padding: 3px; border: 1px solid var(--border, #e5deed);
            border-radius: 9px; background: transparent; cursor: pointer; flex: 0 0 auto;
        }
        .identity-color-code {
            direction: ltr; text-align: left; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .82rem; color: var(--text-muted, #777282);
        }
        .typography-size-control { display: flex; align-items: center; gap: 8px; }
        .typography-size-control input { min-width: 0; }
        .typography-size-unit { color: var(--text-muted, #777282); font-size: .82rem; flex: 0 0 auto; }
        .typography-size-help { display:block; margin-top:6px; color:var(--text-muted,#777282); font-size:.75rem; }
        @media (max-width: 760px) {
            .identity-colors-grid, .typography-settings-grid { grid-template-columns: 1fr; }
        }

        #dashboardView{background:#f4f1fa;border:1px solid rgba(37,24,103,.10);border-radius:18px;padding:18px;color:#251867}#dashboardView .dashboard-card,#dashboardView .dashboard-panel{background:#fff!important;border-color:rgba(37,24,103,.12)!important;box-shadow:0 10px 28px rgba(37,24,103,.07)!important}#dashboardView .dashboard-card .num,#dashboardView h3,#dashboardView strong{color:#251867!important}#dashboardView .dashboard-card .lbl,#dashboardView .activity-item small,#dashboardView .muted,#dashboardView .device-head{color:#686276!important}#dashboardView .activity-item{background:#faf9fd;border-color:rgba(37,24,103,.10)!important;color:#312b3b}#dashboardView .device-bar{background:#e7e1ee!important}#dashboardView .btn-outline{background:#fff!important;color:#251867!important;border-color:rgba(37,24,103,.20)!important}#dashboardView .btn-outline:hover{color:#d95a18!important;border-color:#ec6c25!important;background:#fff7f2!important}@media(max-width:640px){#dashboardView{padding:12px}}
        .dashboard-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}.dashboard-card{background:#fff;border:1px solid rgba(246,116,31,.15);border-radius:12px;padding:18px;box-shadow:var(--shadow)}.dashboard-card .num{font-size:1.8rem;font-weight:800;color:var(--navy);display:block}.dashboard-card .lbl{font-size:.82rem;color:var(--text-muted)}.dashboard-panels{display:grid;grid-template-columns:1.2fr .8fr;gap:16px;margin-bottom:18px}.dashboard-panel{background:#fff;border:1px solid rgba(246,116,31,.15);border-radius:12px;padding:18px}.dashboard-panel h3{margin:0 0 14px}.device-row{margin:12px 0}.device-head{display:flex;justify-content:space-between;font-size:.84rem;margin-bottom:6px}.device-bar{height:9px;background:#eee8f2;border-radius:999px;overflow:hidden}.device-fill{height:100%;background:var(--gold);border-radius:inherit}.activity-list{display:flex;flex-direction:column;gap:9px}.activity-item{padding:10px 12px;border:1px solid var(--border);border-radius:8px}.activity-item small{display:block;color:var(--text-muted);margin-top:3px}.quick-actions{display:flex;flex-wrap:wrap;gap:9px}.backup-box{background:#fff;border:1px solid rgba(246,116,31,.15);border-radius:12px;padding:20px;margin-top:14px}.backup-actions{display:flex;gap:10px;flex-wrap:wrap}.undo-bar{position:fixed;top:12px;left:50%;transform:translateX(-50%);z-index:9999;background:#251867;color:#fff;padding:10px 14px;border-radius:10px;box-shadow:0 12px 35px rgba(0,0,0,.22);display:none;align-items:center;gap:12px;min-width:min(520px,92vw)}.undo-bar.active{display:flex}.undo-bar .undo-msg{flex:1}.undo-count{font-weight:800;color:#f6741f;min-width:32px;text-align:center}.review-translation{margin-top:10px;padding-top:10px;border-top:1px dashed var(--border)}.review-translation textarea{width:100%;min-height:72px;border:1px solid var(--border);border-radius:8px;padding:9px;font:inherit;resize:vertical}.translation-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:7px}.footer-link-note{font-size:.75rem;color:var(--text-muted);margin-top:4px}
        @media(max-width:900px){.dashboard-grid{grid-template-columns:repeat(2,1fr)}.dashboard-panels{grid-template-columns:1fr}}@media(max-width:520px){.dashboard-grid{grid-template-columns:1fr}}
        .dashboard-panels-single{grid-template-columns:1fr}
        .admins-note{margin:0 0 4px}
        .permission-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
        .permission-chip{display:inline-flex;align-items:center;gap:5px;font-size:.74rem;font-weight:600;padding:4px 9px;border-radius:999px;background:rgba(236,108,37,.12);color:#f08a45;border:1px solid rgba(236,108,37,.25)}
        .permission-chip-all{background:rgba(236,108,37,.2)}
        .permissions-picker{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:6px}
        .permission-option{display:block;cursor:pointer;margin:0}
        .permission-option input{position:absolute;opacity:0;pointer-events:none}
        .permission-option-box{display:flex;flex-direction:column;gap:3px;height:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(238,238,239,.14);background:rgba(238,238,239,.04);transition:.15s}
        .permission-option-box strong{font-size:.86rem;display:flex;gap:6px;align-items:center}
        .permission-option-box small{font-size:.72rem;opacity:.75;line-height:1.5}
        .permission-option input:checked + .permission-option-box{border-color:#ec6c25;background:rgba(236,108,37,.14);box-shadow:inset 0 0 0 1px #ec6c25}
        .permission-option input:focus-visible + .permission-option-box{outline:2px solid #f08a45;outline-offset:2px}
        .permissions-quick{display:flex;gap:8px;margin-top:10px}
        .modal-permissions{max-width:620px}
        /* Tall modals (new admin + permissions) scroll inside the window so the
           action buttons are always reachable on laptop and phone screens. */
        .modal .modal-content.modal-small{max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);display:flex;flex-direction:column}
        .modal .modal-content.modal-small .modal-header,.modal .modal-content.modal-small .modal-footer{flex:0 0 auto}
        .modal .modal-content.modal-small .modal-body{flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain}
        @media(max-width:560px){.permissions-picker{grid-template-columns:1fr}}
        .content-language-label-en{display:flex!important;align-items:center;justify-content:space-between;gap:8px}
        .content-translate-btn{padding:4px 10px!important;font-size:.75rem!important;min-height:0!important}
        .label-with-action{display:flex!important;align-items:center;justify-content:space-between;gap:8px}
        .settings-card{padding:20px}
        .backup-box{background:#251b68!important;border:1px solid rgba(238,238,239,.10)!important;color:#eeeeef!important;border-radius:16px!important;box-shadow:none!important}.backup-box h3,.backup-box strong{color:#eeeeef!important}.backup-box .identity-settings-note{color:#b4afc9!important}.backup-box .identity-settings-note b{color:#f08a45}
        .backup-auto-note{display:flex;gap:14px;align-items:flex-start;margin-bottom:14px}.backup-auto-note>i{font-size:1.3rem;color:#ec6c25;margin-top:3px}.backup-auto-note strong{display:block;margin-bottom:4px}.backup-auto-body{flex:1;min-width:0}.backup-auto-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}.backup-auto-head strong{margin:0;font-size:1.05rem}.backup-interval-row{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:12px}.backup-interval-row[hidden]{display:none}.backup-interval-row label{font-weight:700;color:#eeeeef}.backup-interval-row select{width:auto;min-width:160px;flex:0 1 220px}
        .settings-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:20px}
        .settings-toggle-text h4{margin:0 0 6px;display:flex;gap:8px;align-items:center}
        .switch-control{display:inline-flex;align-items:center;gap:10px;cursor:pointer;flex:0 0 auto}
        .switch-control input{position:absolute;opacity:0;pointer-events:none}
        .switch-track{width:52px;height:28px;border-radius:999px;background:rgba(238,238,239,.18);position:relative;transition:.2s}
        .switch-thumb{position:absolute;top:3px;right:3px;width:22px;height:22px;border-radius:50%;background:#fff;transition:.2s}
        .switch-control input:checked + .switch-track{background:#ec6c25}
        .switch-control input:checked + .switch-track .switch-thumb{right:27px}
        .switch-control input:focus-visible + .switch-track{outline:2px solid #f08a45;outline-offset:2px}
        .switch-label{font-weight:700;min-width:48px}
        @media(max-width:640px){.settings-toggle-row{flex-direction:column;align-items:flex-start}}
    </style>
    <link rel="stylesheet" href="/css/premium-admin.css?v=20260905-assets-preview-fix">
</head>
<body class="site-admin">
    <!-- ══════════ SIDEBAR ══════════ -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon brand-logo-icon">
                <img src="<?= h($siteLogoUrl) ?>" alt="<?= h(content_text($content, 'brand_title')) ?>">
            </div>
            <div class="brand-text">
                <span class="brand-title">لوحة التحكم</span>
                <span class="brand-sub"><?= h(content_text($content, 'brand_title')) ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php if ($folders): ?>
            <div class="nav-section">
                <span class="nav-label">الصور والمجلدات</span>
                <ul class="nav-list" id="categoryList">
                    <?php foreach ($folders as $folder):
                        $cat = (string)$folder['category'];
                        $catStat = find_category_stat($stats, $cat);
                        $catCount = $catStat['count'] ?? 0;
                        $isActive = $cat === $currentCategory; ?>
                    <li class="nav-item<?= $isActive ? ' active' : '' ?>" data-category="<?= h($cat) ?>">
                        <a href="?category=<?= h(rawurlencode($cat)) ?>" class="nav-link">
                            <i class="fas fa-folder<?= $isActive ? '-open' : '' ?>"></i>
                            <span><?= h($folder['label']) ?></span>
                            <span class="nav-badge"><?= h($catCount) ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="nav-section">
                <span class="nav-label">الإدارة</span>
                <ul class="nav-list">
                    <?php if ($can('stats', 'activity')): ?>
                    <li class="nav-item" id="navDashboard"><a href="#dashboard" class="nav-link" onclick="showView('dashboard'); return false;"><i class="fas fa-chart-line"></i><span>الرئيسية</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('assets')): ?>
                    <li class="nav-item" id="navAssets"><a href="#assets" class="nav-link" onclick="showView('assets'); return false;"><i class="fas fa-photo-film"></i><span>إدارة Assets</span><span class="nav-badge"><?= h(count($assetsList)) ?></span></a></li>
                    <?php endif; ?>
                    <?php if ($can('services')): ?>
                    <li class="nav-item" id="navServices"><a href="#services" class="nav-link" onclick="showView('services'); return false;"><i class="fas fa-concierge-bell"></i><span>إدارة الخدمات</span><span class="nav-badge"><?= h(count($servicesList)) ?></span></a></li>
                    <?php endif; ?>
                    <?php if ($can('content')): ?>
                    <li class="nav-item" id="navContent"><a href="#content" class="nav-link" onclick="showView('content'); return false;"><i class="fas fa-pen-ruler"></i><span>إدارة النصوص والمحتوى</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('reviews')): ?>
                    <li class="nav-item" id="navReviews"><a href="#reviews" class="nav-link" onclick="showView('reviews'); return false;"><i class="fas fa-comment-dots"></i><span>آراء العملاء</span><span class="nav-badge"><?= h(count($reviewsList)) ?></span></a></li>
                    <?php endif; ?>
                    <?php if ($can('admins')): ?>
                    <li class="nav-item" id="navAdmins"><a href="#admins" class="nav-link" onclick="showView('admins'); return false;"><i class="fas fa-user-shield"></i><span>المشرفين والصلاحيات</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('backup')): ?>
                    <li class="nav-item" id="navBackup"><a href="#backup" class="nav-link" onclick="showView('backup'); return false;"><i class="fas fa-box-archive"></i><span>النسخ الاحتياطي</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('settings')): ?>
                    <li class="nav-item" id="navSettings"><a href="#settings" class="nav-link" onclick="showView('settings'); return false;"><i class="fas fa-sliders"></i><span>إعدادات الموقع</span></a></li>
                    <?php endif; ?>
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
                    <span class="user-role"><?= $isFullAdmin ? 'مدير النظام' : 'مشرف بصلاحيات محددة' ?></span>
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

        <!-- ══════════ DASHBOARD HOME ══════════ -->
        <?php if ($can('stats', 'activity')): ?>
        <div id="dashboardView" style="display:none;">
            <?php if ($can('stats')): ?>
            <div class="dashboard-grid">
                <div class="dashboard-card"><span class="num"><?= h($analytics['total_views'] ?? 0) ?></span><span class="lbl">إجمالي مشاهدات الصفحات</span></div>
                <div class="dashboard-card"><span class="num"><?= h($analytics['unique_visits'] ?? 0) ?></span><span class="lbl">الزيارات الفريدة</span></div>
                <div class="dashboard-card"><span class="num"><?= h($analytics['clicks'] ?? 0) ?></span><span class="lbl">النقرات المسجلة</span></div>
                <div class="dashboard-card"><span class="num"><?= h(count($reviewsList)) ?></span><span class="lbl">آراء العملاء</span></div>
            </div>
            <?php endif; ?>
            <div class="dashboard-panels<?= ($can('activity') && $can('stats')) ? '' : ' dashboard-panels-single' ?>">
                <?php if ($can('activity')): ?>
                <section class="dashboard-panel"><h3><i class="fas fa-clock-rotate-left"></i> آخر النشاطات</h3><div class="activity-list">
                    <?php if (empty($recentActions)): ?><div class="muted">لا توجد نشاطات مسجلة بعد.</div><?php endif; ?>
                    <?php foreach (($recentActions ?? []) as $a): ?><div class="activity-item"><strong><?= h($a['action'] ?? '') ?></strong><small><?= h($a['username'] ?? '') ?> · <?= h(format_date_ar(($a['timestamp'] ?? 0) * 1000, true)) ?><?= !empty($a['details']) ? ' · '.h($a['details']) : '' ?></small></div><?php endforeach; ?>
                </div></section>
                <?php endif; ?>
                <?php if ($can('stats')): ?>
                <section class="dashboard-panel"><h3><i class="fas fa-mobile-screen"></i> أنواع الأجهزة</h3>
                    <?php $deviceNames=['mobile'=>'جوال','desktop'=>'كمبيوتر','tablet'=>'تابلت']; foreach($deviceNames as $key=>$label): $pct=(float)($analytics['device_percentages'][$key]??0); ?>
                    <div class="device-row"><div class="device-head"><span><?= h($label) ?></span><strong><?= h($pct) ?>%</strong></div><div class="device-bar"><div class="device-fill" style="width:<?= h($pct) ?>%"></div></div></div><?php endforeach; ?>
                </section>
                <?php endif; ?>
            </div>
            <div class="dashboard-panels">
                <?php if ($can('stats')): ?>
                <section class="dashboard-panel"><h3><i class="fas fa-comments"></i> أحدث الآراء</h3><div class="activity-list">
                    <?php foreach (array_slice($reviewsList,0,5) as $r): ?><div class="activity-item"><strong><?= h($r['name']??'') ?></strong><small><?= h(u_substr((string)($r['message']??''),0,110)) ?></small></div><?php endforeach; ?>
                    <?php if(empty($reviewsList)): ?><div class="muted">لا توجد آراء حتى الآن.</div><?php endif; ?>
                </div></section>
                <?php endif; ?>
                <section class="dashboard-panel"><h3><i class="fas fa-bolt"></i> إجراءات سريعة</h3><div class="quick-actions">
                    <?php if ($can('content')): ?><button class="btn btn-primary" onclick="showView('content')"><i class="fas fa-pen-ruler"></i> تعديل المحتوى</button><?php endif; ?>
                    <?php if ($can('assets')): ?><button class="btn btn-outline" onclick="showView('assets')"><i class="fas fa-photo-film"></i> إدارة Assets</button><?php endif; ?>
                    <?php if ($can('services')): ?><button class="btn btn-outline" onclick="showView('services')"><i class="fas fa-concierge-bell"></i> الخدمات</button><?php endif; ?>
                    <?php if ($can('reviews')): ?><button class="btn btn-outline" onclick="showView('reviews')"><i class="fas fa-comment-dots"></i> الآراء</button><?php endif; ?>
                    <?php if ($can('backup')): ?><button class="btn btn-outline" onclick="showView('backup')"><i class="fas fa-box-archive"></i> Backup</button><?php endif; ?>
                    <?php if ($can('settings')): ?><button class="btn btn-outline" onclick="showView('settings')"><i class="fas fa-sliders"></i> الإعدادات</button><?php endif; ?>
                </div></section>
            </div>
        </div>
        <?php endif; ?>

        <div id="noAccessView" style="display:none;">
            <div class="empty-state">
                <i class="fas fa-lock"></i>
                <h4>لا توجد صلاحيات لحسابك بعد</h4>
                <p>تواصل مع مدير الموقع ليحدد لك الصلاحيات المطلوبة.</p>
            </div>
        </div>

        <!-- ══════════ GALLERY VIEW ══════════ -->
        <?php if ($folders): ?>
        <div id="galleryView" style="display:none;">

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
                <h3><?= h($currentFolderLabel) ?></h3>
                <span class="category-path">/uploads/<?= h($currentCategory) ?></span>
            </div>
            <div class="category-actions">
                <button class="btn btn-primary" id="uploadBtn">
                    <i class="fas fa-cloud-upload-alt"></i>
                    رفع صور
                </button>
                <?php if ($can('gallery')): ?>
                <button class="btn btn-outline" id="newFolderBtn">
                    <i class="fas fa-folder-plus"></i>
                    مجلد جديد
                </button>
                <?php endif; ?>
                <?php if (!in_array($currentCategory, ['hero','about','partners'], true) && !str_starts_with($currentCategory, 'services/')): ?>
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
        <?php endif; ?>
        <!-- ══════════ END GALLERY VIEW ══════════ -->

        <!-- ══════════ ASSETS VIEW ══════════ -->
        <?php if ($can('assets')): ?>
        <div id="assetsView" style="display:none;">
            <div class="category-header assets-admin-header">
                <div class="category-title">
                    <i class="fas fa-photo-film"></i>
                    <div>
                        <h3>إدارة ملفات Assets</h3>
                        <p class="content-admin-hint">ارفع عدة صور مرة واحدة، أو استبدل أي صورة حتى لو امتداد الصورة الجديدة مختلف.</p>
                    </div>
                </div>
                <div class="category-actions">
                    <button class="btn btn-primary" id="assetUploadBtn" type="button">
                        <i class="fas fa-cloud-arrow-up"></i> رفع صور جديدة
                    </button>
                </div>
            </div>

            <div class="assets-safety-note">
                <i class="fas fa-shield-halved"></i>
                <span>الحذف متوقف لحماية الموقع. تقدر تستبدل أو تحمل أي صورة، ولو امتداد الصورة الجديدة مختلف يتم تحديث رابطها تلقائيًا.</span>
            </div>

            <input type="file" id="assetUploadInput" accept="image/png,image/jpeg,image/gif,image/webp,.ico" multiple hidden>
            <input type="file" id="assetReplaceInput" accept="image/png,image/jpeg,image/gif,image/webp,.ico" hidden>

            <div class="assets-admin-grid" id="assetsAdminGrid">
                <?php if (count($assetsList) === 0): ?>
                <div class="empty-state assets-empty-state">
                    <i class="fas fa-photo-film"></i>
                    <h4>لا توجد صور داخل Assets</h4>
                    <p>استخدم زر رفع صور جديدة لإضافة أول صورة.</p>
                </div>
                <?php endif; ?>
                <?php foreach ($assetsList as $asset): ?>
                <article class="asset-admin-card" data-asset-filename="<?= h($asset['filename'] ?? '') ?>">
                    <div class="asset-admin-preview">
                        <button class="asset-preview-open" type="button" data-url="<?= h($asset['url'] ?? '') ?>?v=<?= h($asset['modified'] ?? 0) ?>" data-download-url="<?= h($asset['url'] ?? '') ?>" data-filename="<?= h($asset['filename'] ?? '') ?>" aria-label="معاينة <?= h($asset['filename'] ?? '') ?> بالحجم الكامل">
                            <img src="<?= h($asset['url'] ?? '') ?>?v=<?= h($asset['modified'] ?? 0) ?>" alt="<?= h($asset['filename'] ?? '') ?>" loading="lazy">
                            <span class="asset-preview-hint"><i class="fas fa-expand"></i> معاينة كاملة</span>
                        </button>
                        <span class="asset-extension"><?= h(strtoupper((string)($asset['ext'] ?? ''))) ?></span>
                    </div>
                    <div class="asset-admin-body">
                        <strong class="asset-admin-name" title="<?= h($asset['filename'] ?? '') ?>"><?= h($asset['filename'] ?? '') ?></strong>
                        <span class="asset-admin-meta"><?= h($asset['size_formatted'] ?? '') ?></span>
                        <?php if (!empty($asset['usage'])): ?>
                        <span class="asset-usage"><i class="fas fa-link"></i> <?= h(implode('، ', $asset['usage'])) ?></span>
                        <?php else: ?>
                        <span class="asset-unused"><i class="fas fa-circle-check"></i> غير مستخدمة مباشرة</span>
                        <?php endif; ?>
                    </div>
                    <div class="asset-admin-actions">
                        <button class="btn btn-outline btn-sm asset-replace-btn" type="button" data-filename="<?= h($asset['filename'] ?? '') ?>" data-extension="<?= h($asset['ext'] ?? '') ?>">
                            <i class="fas fa-arrows-rotate"></i> استبدال
                        </button>
                        <a class="btn btn-outline btn-sm" href="<?= h($asset['url'] ?? '') ?>" download="<?= h($asset['filename'] ?? '') ?>">
                            <i class="fas fa-download"></i> تحميل
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <!-- ══════════ END ASSETS VIEW ══════════ -->

        <!-- ══════════ SERVICES VIEW ══════════ -->
        <?php if ($can('services')): ?>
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
                        <button class="btn btn-outline btn-sm edit-service-btn" data-slug="<?= h($s['slug'] ?? '') ?>" data-title="<?= h($s['title'] ?? '') ?>" data-desc="<?= h($s['desc'] ?? '') ?>" data-title-en="<?= h($s['title_en'] ?? '') ?>" data-desc-en="<?= h($s['desc_en'] ?? '') ?>">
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
        <?php endif; ?>

        <!-- ══════════ CONTENT VIEW ══════════ -->
        <?php if ($can('content')): ?>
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
                    <?php if ($englishEnabled): ?>
                    <button class="btn btn-outline" id="translateAllBtn" type="button" title="يترجم كل خانة إنجليزية فارغة من النص العربي المقابل لها">
                        <i class="fas fa-language"></i>
                        ترجمة كل الخانات الفارغة
                    </button>
                    <?php endif; ?>
                    <button class="btn btn-primary" id="saveContentBtn" type="button">
                        <i class="fas fa-save"></i>
                        حفظ كل الإعدادات
                    </button>
                </div>
            </div>

            <?php
            $themeFields = [
                ['theme_dark','الخلفية الداكنة'],
                ['theme_main','الخلفية الرئيسية'],
                ['theme_secondary','اللون الثانوي'],
                ['theme_secondary_alt','اللون الثانوي المساند'],
                ['theme_accent','لون الهوية البارز'],
                ['theme_accent_soft','لون الهوية البارز الفاتح'],
                ['theme_text','لون النص الأساسي'],
                ['theme_text_soft','لون النص الثانوي'],
                ['theme_card','لون البطاقات'],
                ['theme_card_alt','لون البطاقات المساند'],
            ];
            $typographyFields = [
                ['font_size_brand_title','اسم العلامة في الهيدر'],
                ['font_size_brand_tagline','الوصف تحت اللوجو'],
                ['font_size_nav','روابط القائمة'],
                ['font_size_hero_eyebrow','السطر الصغير في الـ Hero'],
                ['font_size_hero_title','العنوان الرئيسي في الـ Hero'],
                ['font_size_hero_subtitle','وصف الـ Hero'],
                ['font_size_buttons','الأزرار وروابط الإجراءات'],
                ['font_size_stat_value','أرقام الإحصائيات'],
                ['font_size_stat_label','تسميات الإحصائيات'],
                ['font_size_section_eyebrow','العناوين الصغيرة للأقسام'],
                ['font_size_section_title','العناوين الرئيسية للأقسام'],
                ['font_size_section_body','النصوص والوصف داخل الأقسام'],
                ['font_size_card_title','عناوين بطاقات الخدمات'],
                ['font_size_card_body','وصف بطاقات الخدمات'],
                ['font_size_feature','نصوص المميزات'],
                ['font_size_review_name','اسم العميل في الآراء'],
                ['font_size_review_body','نص وتاريخ آراء العملاء'],
                ['font_size_contact_label','عناوين بيانات التواصل'],
                ['font_size_contact_value','قيم بيانات التواصل'],
                ['font_size_footer','نصوص الفوتر'],
                ['font_size_service_hero_title','عنوان صفحة الخدمة'],
                ['font_size_service_breadcrumb','مسار التنقل بصفحة الخدمة'],
                ['font_size_form_title','عناوين نموذج الرأي'],
                ['font_size_form_hint','الوصف والتعليمات داخل النموذج'],
                ['font_size_form_label','عناوين حقول النموذج'],
                ['font_size_form_input','النص داخل حقول النموذج'],
            ];
            ?>

            <section class="content-section-card identity-settings-card">
                <div class="content-section-head">
                    <div>
                        <h4><i class="fas fa-palette"></i> ألوان هوية الموقع</h4>
                        <p class="identity-settings-note">غيّر ألوان الهوية الأساسية من هنا. القيم الحالية مطابقة للتصميم الموجود، لذلك لن يتغير شكل الموقع إلا عند تعديلك للألوان.</p>
                    </div>
                </div>
                <div class="identity-colors-grid">
                    <?php foreach ($themeFields as [$key,$label]): $colorValue = content_safe_theme_color($content, $key); ?>
                    <div class="identity-color-field">
                        <label for="content_<?= h($key) ?>"><?= h($label) ?></label>
                        <div class="identity-color-control">
                            <input id="content_<?= h($key) ?>" type="color" data-content-key="<?= h($key) ?>" value="<?= h($colorValue) ?>">
                            <output class="identity-color-code" for="content_<?= h($key) ?>"><?= h(strtoupper($colorValue)) ?></output>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="content-section-card identity-settings-card">
                <div class="content-section-head">
                    <div>
                        <h4><i class="fas fa-text-height"></i> أحجام كل نصوص الموقع</h4>
                        <p class="identity-settings-note">اكتب الحجم بالبكسل لأي مجموعة نصوص تريد التحكم بها. اترك الحقل فارغًا ليظل الحجم الأصلي المتجاوب كما هو بدون أي تغيير.</p>
                    </div>
                </div>
                <div class="typography-settings-grid">
                    <?php foreach ($typographyFields as [$key,$label]): ?>
                    <div class="typography-size-field">
                        <label for="content_<?= h($key) ?>"><?= h($label) ?></label>
                        <div class="typography-size-control">
                            <input id="content_<?= h($key) ?>" type="number" class="form-input" data-content-key="<?= h($key) ?>" value="<?= h(content_value($content,$key)) ?>" min="8" max="120" step="0.5" placeholder="الحجم الأصلي">
                            <span class="typography-size-unit">px</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php
            $contentGroups = [
                'الهوية والقائمة' => [
                    ['site_logo_url','لوجو الموقع','image',[
                        'category'=>'branding/logo',
                        'fallback'=>'/assets/logo-nasaq.png',
                        'help'=>'يظهر في القائمة الرئيسية وصفحات الخدمات ولوحة الدخول.',
                    ]],
                    ['site_favicon_url','أيقونة المتصفح (Favicon)','image',[
                        'category'=>'branding/favicon',
                        'fallback'=>'/assets/favicon.png',
                        'help'=>'يفضل استخدام صورة PNG مربعة وواضحة.',
                    ]],
                    ['hero_art_url','الصورة الجانبية في الواجهة الرئيسية','image',[
                        'category'=>'branding/hero-art',
                        'fallback'=>'/assets/nasaq-hero-3d.webp',
                        'help'=>'الصورة ثلاثية الأبعاد بجانب العنوان الرئيسي على الكمبيوتر. يفضل PNG أو WebP بخلفية شفافة.',
                    ]],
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
                    ['footer_company','اسم الشركة في الفوتر','text'], ['footer_company_url','رابط اسم الشركة في الفوتر','url'],
                ],
                'نصوص صفحات الخدمات والنماذج' => [
                    ['rights_reserved','عبارة حقوق النشر','text'],
                    ['contact_phone_label','بطاقة التواصل: الهاتف','text'],
                    ['contact_whatsapp_label','بطاقة التواصل: واتساب','text'],
                    ['contact_address_label','بطاقة التواصل: العنوان','text'],
                    ['contact_facebook_label','بطاقة التواصل: فيسبوك','text'],
                    ['contact_instagram_label','بطاقة التواصل: إنستغرام','text'],
                    ['contact_whatsapp_action','بطاقة واتساب: النص','text'],
                    ['contact_facebook_action','بطاقة فيسبوك: النص','text'],
                    ['contact_instagram_action','بطاقة إنستغرام: النص','text'],
                    ['service_gallery_eyebrow','صفحة الخدمة: العنوان الصغير','text'],
                    ['service_gallery_title','صفحة الخدمة: عنوان المعرض','text'],
                    ['service_gallery_subtitle','صفحة الخدمة: وصف المعرض','textarea'],
                    ['service_gallery_empty','صفحة الخدمة: رسالة المعرض الفارغ','textarea'],
                    ['service_cta_title','صفحة الخدمة: عنوان التواصل','text'],
                    ['service_cta_subtitle','صفحة الخدمة: وصف التواصل','textarea'],
                    ['service_cta_contact','صفحة الخدمة: زر التواصل','text'],
                    ['service_all_services','صفحة الخدمة: زر كل الخدمات','text'],
                    ['not_found_title','صفحة 404: العنوان','text'],
                    ['not_found_message','صفحة 404: الرسالة','text'],
                    ['not_found_back','صفحة 404: زر الرجوع','text'],
                    ['review_form_title','نموذج الرأي: العنوان','text'],
                    ['review_form_hint','نموذج الرأي: الوصف','textarea'],
                    ['review_name_label','نموذج الرأي: الاسم','text'],
                    ['review_name_placeholder','نموذج الرأي: مثال الاسم','text'],
                    ['review_phone_label','نموذج الرأي: الهاتف','text'],
                    ['review_message_label','نموذج الرأي: عنوان الرسالة','text'],
                    ['review_message_placeholder','نموذج الرأي: مثال الرسالة','text'],
                    ['review_images_label','نموذج الرأي: عنوان الصور','text'],
                    ['review_images_hint','نموذج الرأي: تعليمات الصور','text'],
                    ['review_clear_images','نموذج الرأي: حذف الصور','text'],
                    ['review_submit_label','نموذج الرأي: زر الإرسال','text'],
                    ['review_success_title','نموذج الرأي: عنوان النجاح','text'],
                    ['review_success_message','نموذج الرأي: رسالة النجاح','text'],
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
                        <?php $isTranslatable = $englishEnabled && content_is_translatable($key); ?>
                        <div class="form-group content-field<?= in_array($type, ['textarea','range','image'], true) || $isTranslatable ? ' content-field-wide' : '' ?>">
                            <label for="content_<?= h($key) ?>"><?= h($label) ?></label>
                            <?php if ($isTranslatable): ?>
                            <div class="content-language-pair">
                                <div class="content-language-field" dir="rtl">
                                    <span class="content-language-label"><i class="fas fa-language"></i> العربية</span>
                                    <?php if ($type === 'textarea'): ?>
                                    <textarea id="content_<?= h($key) ?>" class="form-input content-textarea" data-content-key="<?= h($key) ?>" rows="4"><?= h(content_value($content,$key)) ?></textarea>
                                    <?php else: ?>
                                    <input id="content_<?= h($key) ?>" type="text" class="form-input" data-content-key="<?= h($key) ?>" value="<?= h(content_value($content,$key)) ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="content-language-field" dir="ltr">
                                    <span class="content-language-label content-language-label-en">
                                        <span><i class="fas fa-globe"></i> English</span>
                                        <button type="button" class="btn btn-outline btn-sm content-translate-btn" data-source="content_<?= h($key) ?>" data-target="content_<?= h($key) ?>_en" title="ترجمة النص العربي إلى الإنجليزية">
                                            <i class="fas fa-language"></i> ترجمة
                                        </button>
                                    </span>
                                    <?php if ($type === 'textarea'): ?>
                                    <textarea id="content_<?= h($key) ?>_en" class="form-input content-textarea" data-content-key="<?= h($key) ?>_en" rows="4" placeholder="اكتب النص الإنجليزي هنا"><?= h(content_value($content,$key . '_en')) ?></textarea>
                                    <?php else: ?>
                                    <input id="content_<?= h($key) ?>_en" type="text" class="form-input" data-content-key="<?= h($key) ?>_en" value="<?= h(content_value($content,$key . '_en')) ?>" placeholder="Write the English text here">
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php elseif ($type === 'textarea'): ?>
                            <textarea id="content_<?= h($key) ?>" class="form-input content-textarea" data-content-key="<?= h($key) ?>" rows="4"><?= h(content_value($content,$key)) ?></textarea>
                            <?php elseif ($type === 'range'): ?>
                            <?php $rangeValue = is_numeric(content_value($content,$key)) ? max(0, min(100, (int)content_value($content,$key))) : 22; ?>
                            <div class="content-range-control">
                                <input id="content_<?= h($key) ?>" type="range" class="content-range-input" data-content-key="<?= h($key) ?>" min="0" max="100" step="1" value="<?= h((string)$rangeValue) ?>">
                                <output class="content-range-value" for="content_<?= h($key) ?>"><?= h((string)$rangeValue) ?>%</output>
                            </div>
                            <small class="content-field-help">0% لإخفاء الخلفية، و100% لإظهار الصورة بأقصى وضوح.</small>
                            <?php elseif ($type === 'image'): ?>
                            <?php
                                $mediaCategory = (string)($options['category'] ?? 'branding');
                                $mediaFallback = (string)($options['fallback'] ?? '');
                                $mediaHelp = (string)($options['help'] ?? '');
                                $mediaValue = content_media_url($content, $key, $mediaFallback);
                            ?>
                            <div class="content-image-control" data-media-key="<?= h($key) ?>" data-upload-category="<?= h($mediaCategory) ?>">
                                <div class="content-image-preview"><img src="<?= h(theme_versioned_url($mediaValue)) ?>" alt="<?= h($label) ?>"></div>
                                <div class="content-image-actions">
                                    <input type="hidden" data-content-key="<?= h($key) ?>" value="<?= h($mediaValue) ?>">
                                    <input type="file" class="content-image-input" accept="image/png,image/jpeg,image/webp,image/gif" hidden>
                                    <button type="button" class="btn btn-outline content-image-upload-btn"><i class="fas fa-cloud-arrow-up"></i> اختيار ورفع صورة</button>
                                    <?php if ($mediaHelp !== ''): ?><small class="content-field-help"><?= h($mediaHelp) ?></small><?php endif; ?>
                                </div>
                            </div>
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
                <button class="btn btn-primary" id="saveContentBtnBottom" type="button"><i class="fas fa-save"></i> حفظ كل الإعدادات</button>
            </div>
        </div>
        <?php endif; ?>

        <!-- ══════════ ADMINS VIEW ══════════ -->
        <?php if ($can('admins')): ?>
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

            <p class="identity-settings-note admins-note">حدد لكل مشرف الأقسام التي يستطيع رؤيتها والتعديل عليها، بما فيها الإحصائيات وآخر النشاطات. لا يمكنك تعديل صلاحيات حسابك أنت.</p>
            <div class="settings-list" id="adminsList">
                <?php if (count($adminsList) === 0): ?>
                <div class="empty-state"><i class="fas fa-user-shield"></i><h4>لا يوجد مشرفون بعد</h4><p>اضغط "مشرف جديد" لإضافة أول مشرف.</p></div>
                <?php endif; ?>
                <?php foreach ($adminsList as $a):
                    $adminPermissions = $a['permissions'] ?? [];
                    $isSelf = strcasecmp((string)($a['username'] ?? ''), (string)($user['username'] ?? '')) === 0; ?>
                <div class="settings-row admin-row" data-username="<?= h($a['username'] ?? '') ?>">
                    <div class="settings-row-icon"><i class="fas fa-user"></i></div>
                    <div class="settings-row-info">
                        <strong><?= h($a['username'] ?? '') ?></strong>
                        <span>تم الإنشاء: <?= h(format_date_ar($a['createdAt'] ?? 0)) ?></span>
                        <div class="permission-chips">
                            <?php if (count($adminPermissions) === count($permissionCatalog)): ?>
                            <span class="permission-chip permission-chip-all"><i class="fas fa-crown"></i> كل الصلاحيات</span>
                            <?php else: foreach ($adminPermissions as $perm): ?>
                            <span class="permission-chip"><i class="fas <?= h($permissionCatalog[$perm][2]) ?>"></i> <?= h($permissionCatalog[$perm][0]) ?></span>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                    <div class="settings-row-actions">
                        <?php if ($isSelf): ?>
                        <span class="badge-you">أنت الآن</span>
                        <?php else: ?>
                        <button class="btn btn-outline btn-sm edit-admin-permissions-btn" data-username="<?= h($a['username'] ?? '') ?>" data-permissions="<?= h(implode(',', $adminPermissions)) ?>">
                            <i class="fas fa-key"></i> الصلاحيات
                        </button>
                        <button class="btn btn-danger btn-sm delete-admin-btn" data-username="<?= h($a['username'] ?? '') ?>">
                            <i class="fas fa-trash-alt"></i> حذف
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ══════════ REVIEWS VIEW ══════════ -->
        <?php if ($can('reviews')): ?>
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
                        <div class="review-translation">
                            <label>الترجمة العربية</label><textarea class="review-translation-text" data-lang="ar"><?= h($r['message_ar'] ?? '') ?></textarea>
                            <div class="translation-actions"><button class="btn btn-outline btn-sm auto-review-translation" data-target="ar"><i class="fas fa-wand-magic-sparkles"></i> ترجمة تلقائية للعربي</button><button class="btn btn-outline btn-sm save-review-translation" data-id="<?= h($r['id']??'') ?>" data-lang="ar"><i class="fas fa-save"></i> حفظ العربي</button></div>
                            <?php if ($englishEnabled): ?>
                            <label style="display:block;margin-top:9px">English translation</label><textarea class="review-translation-text" data-lang="en" dir="ltr"><?= h($r['message_en'] ?? '') ?></textarea>
                            <div class="translation-actions"><button class="btn btn-outline btn-sm auto-review-translation" data-target="en"><i class="fas fa-wand-magic-sparkles"></i> Auto translate to English</button><button class="btn btn-outline btn-sm save-review-translation" data-id="<?= h($r['id']??'') ?>" data-lang="en"><i class="fas fa-save"></i> Save English</button></div>
                            <?php endif; ?>
                        </div>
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
        <?php endif; ?>

        <!-- ══════════ BACKUP VIEW ══════════ -->
        <?php if ($can('backup')): ?>
        <div id="backupView" style="display:none;">
            <div class="category-header"><div class="category-title"><i class="fas fa-box-archive"></i><div><h3>النسخ الاحتياطي والاستعادة</h3><p class="content-admin-hint">نسخ تلقائية محفوظة داخل الموقع، ونسخة يدوية في أي وقت.</p></div></div>
                <div class="category-actions"><button class="btn btn-primary" id="createStoredBackupBtn" type="button"><i class="fas fa-floppy-disk"></i> حفظ نسخة الآن</button></div>
            </div>
            <?php
                $backupSettings = $backupSettings ?? ['enabled'=>true,'interval_days'=>1];
                $backupIntervals = autobackup_interval_options();
                $backupNextAt = autobackup_next_run_at();
            ?>
            <div class="backup-box backup-auto-note">
                <i class="fas fa-clock"></i>
                <div class="backup-auto-body">
                    <div class="backup-auto-head">
                        <strong>النسخ التلقائي</strong>
                        <label class="switch-control" for="autoBackupEnabled">
                            <input type="checkbox" id="autoBackupEnabled"<?= $backupSettings['enabled'] ? ' checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                            <span class="switch-label" id="autoBackupEnabledLabel"><?= $backupSettings['enabled'] ? 'مفعّل' : 'متوقف' ?></span>
                        </label>
                    </div>
                    <div class="backup-interval-row" id="autoBackupIntervalRow"<?= $backupSettings['enabled'] ? '' : ' hidden' ?>>
                        <label for="autoBackupInterval">المدة بين كل نسخة والتالية</label>
                        <select id="autoBackupInterval" class="form-input">
                            <?php foreach ($backupIntervals as $days => $label): ?>
                            <option value="<?= (int)$days ?>"<?= (int)$backupSettings['interval_days'] === (int)$days ? ' selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary btn-sm" id="saveAutoBackupBtn" type="button"><i class="fas fa-save"></i> حفظ</button>
                    </div>
                    <p class="identity-settings-note">النسخة تُحفظ الساعة 11:55 مساءً بتوقيت السعودية بالتاريخ والساعة، <b>فقط إذا تم تغيير أي شيء منذ آخر نسخة</b> (نصوص، ألوان، صور، خدمات، آراء، مشرفين). يتم الاحتفاظ بآخر <?= h(autobackup_keep()) ?> نسخة تلقائية، والنسخ اليدوية لا تُحذف تلقائيًا.</p>
                    <p class="identity-settings-note" id="autoBackupNext"><?php if ($backupNextAt): ?>الفحص القادم: <?= h(autobackup_label($backupNextAt)) ?><?php else: ?>النسخ التلقائي متوقف حاليًا. يمكنك حفظ نسخة يدويًا في أي وقت.<?php endif; ?></p>
                    <?php if (!empty($backupState['last_backup_at'])): ?>
                    <p class="identity-settings-note">آخر نسخة تلقائية: <?= h(autobackup_label((int)$backupState['last_backup_at'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="settings-list" id="storedBackupsList">
                <?php if (!$storedBackups): ?>
                <div class="empty-state"><i class="fas fa-box-archive"></i><h4>لا توجد نسخ محفوظة بعد</h4><p>ستظهر هنا النسخ التلقائية بعد أول تعديل على الموقع، أو اضغط «حفظ نسخة الآن».</p></div>
                <?php endif; ?>
                <?php foreach ($storedBackups as $backup): ?>
                <div class="settings-row" data-backup="<?= h($backup['name']) ?>">
                    <div class="settings-row-icon"><i class="fas <?= $backup['kind'] === 'manual' ? 'fa-hand-pointer' : 'fa-clock-rotate-left' ?>"></i></div>
                    <div class="settings-row-info">
                        <strong><?= h(autobackup_label((int)$backup['created'])) ?></strong>
                        <span><?= $backup['kind'] === 'manual' ? 'نسخة يدوية' : 'نسخة تلقائية' ?> · <?= h(gallery_format_bytes((int)$backup['size'])) ?></span>
                    </div>
                    <div class="settings-row-actions">
                        <a class="btn btn-outline btn-sm" href="/api/backups/download?name=<?= h(rawurlencode($backup['name'])) ?>"><i class="fas fa-download"></i> تحميل</a>
                        <button class="btn btn-outline btn-sm restore-stored-backup-btn" data-name="<?= h($backup['name']) ?>" data-label="<?= h(autobackup_label((int)$backup['created'])) ?>"><i class="fas fa-rotate-left"></i> استعادة</button>
                        <button class="btn btn-danger btn-sm delete-stored-backup-btn" data-name="<?= h($backup['name']) ?>" data-label="<?= h(autobackup_label((int)$backup['created'])) ?>"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="backup-box"><h3>نسخة على جهازك</h3><p class="identity-settings-note">تنزيل نسخة كاملة على جهازك، أو استعادة نسخة سبق تنزيلها.</p><div class="backup-actions">
                <a class="btn btn-primary" href="/api/backup/export"><i class="fas fa-download"></i> تنزيل نسخة الآن</a>
                <button class="btn btn-outline" id="restoreBackupBtn"><i class="fas fa-upload"></i> رفع واستعادة نسخة</button>
                <input type="file" id="restoreBackupInput" accept=".zyrobackup,application/octet-stream" hidden>
            </div></div>
        </div>
        <?php endif; ?>

        <!-- ══════════ SETTINGS VIEW ══════════ -->
        <?php if ($can('settings')): ?>
        <div id="settingsView" style="display:none;">
            <div class="category-header"><div class="category-title"><i class="fas fa-sliders"></i><div><h3>إعدادات الموقع</h3><p class="content-admin-hint">إعدادات عامة تخص الموقع كله.</p></div></div></div>
            <section class="content-section-card settings-card">
                <div class="settings-toggle-row">
                    <div class="settings-toggle-text">
                        <h4><i class="fas fa-language"></i> اللغة الإنجليزية</h4>
                        <p class="identity-settings-note">الموقع يعمل باللغة العربية فقط. عند تفعيل الإنجليزية يظهر زر تبديل اللغة للزوار، وتظهر خانات النص الإنجليزي وزر الترجمة التلقائية في إدارة النصوص.</p>
                    </div>
                    <label class="switch-control" for="settingEnglishEnabled">
                        <input type="checkbox" id="settingEnglishEnabled"<?= $englishEnabled ? ' checked' : '' ?>>
                        <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                        <span class="switch-label" id="settingEnglishLabel"><?= $englishEnabled ? 'مفعّلة' : 'متوقفة' ?></span>
                    </label>
                </div>
            </section>
            <div class="content-save-bar">
                <span><i class="fas fa-circle-info"></i> بعد الحفظ يتم تحديث الموقع ولوحة التحكم مباشرة.</span>
                <button class="btn btn-primary" id="saveSettingsBtn" type="button"><i class="fas fa-save"></i> حفظ الإعدادات</button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Toast Notifications -->
        <div class="toast-container" id="toastContainer"></div>
        <div class="undo-bar" id="adminUndoBar"><span class="undo-msg">تم تنفيذ الإجراء.</span><button class="btn btn-primary btn-sm" id="adminUndoBtn">تراجع</button><span class="undo-count" id="adminUndoCount">15</span></div>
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

    <!-- Assets image preview -->
    <div class="modal" id="assetPreviewModal" role="dialog" aria-modal="true" aria-label="معاينة صورة Assets">
        <div class="modal-backdrop"></div>
        <div class="modal-content asset-preview-modal-content">
            <div class="modal-header">
                <h4><i class="fas fa-image"></i> <span id="assetPreviewName">معاينة الصورة</span></h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body asset-preview-modal-body">
                <img id="assetPreviewLargeImage" src="" alt="">
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إغلاق</button>
                <a class="btn btn-primary" id="assetPreviewDownload" href="#" download>
                    <i class="fas fa-download"></i> تحميل الصورة
                </a>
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
                    <label for="serviceTitle">اسم الخدمة بالعربي</label>
                    <input type="text" id="serviceTitle" class="form-input" placeholder="مثال: أعمال النيون">
                    <input type="hidden" id="serviceSlug">
                </div>
                <div class="form-group">
                    <label for="serviceDesc">الوصف بالعربي (يظهر في بطاقة الرئيسية فقط - اختياري)</label>
                    <input type="text" id="serviceDesc" class="form-input" placeholder="جملة قصيرة عن الخدمة">
                </div>
                <?php if ($englishEnabled): ?>
                <div class="form-group" dir="ltr">
                    <label for="serviceTitleEn" class="label-with-action"><span>Service name in English</span>
                        <button type="button" class="btn btn-outline btn-sm content-translate-btn" data-source="serviceTitle" data-target="serviceTitleEn"><i class="fas fa-language"></i> ترجمة</button>
                    </label>
                    <input type="text" id="serviceTitleEn" class="form-input" placeholder="Example: Neon Signs">
                </div>
                <div class="form-group" dir="ltr">
                    <label for="serviceDescEn" class="label-with-action"><span>Short description in English (optional)</span>
                        <button type="button" class="btn btn-outline btn-sm content-translate-btn" data-source="serviceDesc" data-target="serviceDescEn"><i class="fas fa-language"></i> ترجمة</button>
                    </label>
                    <input type="text" id="serviceDescEn" class="form-input" placeholder="A short description of the service">
                </div>
                <?php endif; ?>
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
                <div class="form-group">
                    <label>الصلاحيات</label>
                    <div class="permissions-picker" data-permissions-picker="create">
                        <?php foreach ($permissionCatalog as $permKey => [$permLabel, $permHelp, $permIcon]): ?>
                        <label class="permission-option">
                            <input type="checkbox" value="<?= h($permKey) ?>" checked>
                            <span class="permission-option-box">
                                <strong><i class="fas <?= h($permIcon) ?>"></i> <?= h($permLabel) ?></strong>
                                <small><?= h($permHelp) ?></small>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="permissions-quick"><button type="button" class="btn btn-outline btn-sm" data-perm-all>تحديد الكل</button><button type="button" class="btn btn-outline btn-sm" data-perm-none>إلغاء الكل</button></div>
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

    <!-- Admin permissions modal -->
    <?php if ($can('admins')): ?>
    <div class="modal" id="adminPermissionsModal" role="dialog" aria-modal="true" aria-label="صلاحيات المشرف">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-small modal-permissions">
            <div class="modal-header">
                <h4><i class="fas fa-key"></i> صلاحيات <span id="permissionsAdminName"></span></h4>
                <button class="modal-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="permissions-picker" data-permissions-picker="edit">
                    <?php foreach ($permissionCatalog as $permKey => [$permLabel, $permHelp, $permIcon]): ?>
                    <label class="permission-option">
                        <input type="checkbox" value="<?= h($permKey) ?>">
                        <span class="permission-option-box">
                            <strong><i class="fas <?= h($permIcon) ?>"></i> <?= h($permLabel) ?></strong>
                            <small><?= h($permHelp) ?></small>
                        </span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="permissions-quick"><button type="button" class="btn btn-outline btn-sm" data-perm-all>تحديد الكل</button><button type="button" class="btn btn-outline btn-sm" data-perm-none>إلغاء الكل</button></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" data-dismiss="modal">إلغاء</button>
                <button class="btn btn-primary" id="confirmPermissionsBtn"><i class="fas fa-check"></i> حفظ الصلاحيات</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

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

        // ─── View switching ───
        const allowedViews = <?= json_encode($allowedViews) ?>;
        const viewTitles = { dashboard: 'الرئيسية', gallery: 'إدارة الصور', backup: 'النسخ الاحتياطي', assets: 'إدارة Assets', services: 'إدارة الخدمات', content: 'إدارة النصوص والمحتوى', admins: 'المشرفين والصلاحيات', reviews: 'آراء العملاء', settings: 'إعدادات الموقع', none: 'لوحة التحكم' };
        const viewNav = { dashboard: 'navDashboard', assets: 'navAssets', services: 'navServices', content: 'navContent', admins: 'navAdmins', reviews: 'navReviews', backup: 'navBackup', settings: 'navSettings' };
        function showView(view) {
            if (!allowedViews.includes(view)) view = allowedViews[0];
            ['dashboard','gallery','assets','services','content','admins','reviews','backup','settings'].forEach((name) => {
                const el = document.getElementById(name + 'View');
                if (el) el.style.display = name === view ? '' : 'none';
            });
            const none = document.getElementById('noAccessView');
            if (none) none.style.display = view === 'none' ? '' : 'none';
            Object.entries(viewNav).forEach(([name, id]) => document.getElementById(id)?.classList.toggle('active', name === view));
            document.querySelectorAll('#categoryList .nav-item').forEach((li) => {
                if (view !== 'gallery') li.classList.remove('active');
                else li.classList.toggle('active', li.dataset.category === window.adminConfig.currentCategory);
            });
            document.querySelector('.page-title').textContent = viewTitles[view] || 'لوحة التحكم';
            if (view !== 'gallery' && view !== 'none' && location.hash !== '#' + view) history.replaceState(null, '', location.pathname + '#' + view);
            document.body.classList.remove('sidebar-open');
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
            const result = await res.json();
            if (result?.undo) window.registerAdminUndo?.(result.undo);
            return result;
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

        // ─── Assets: upload / replace / delete ───
        const assetUploadBtn = document.getElementById('assetUploadBtn');
        const assetUploadInput = document.getElementById('assetUploadInput');
        const assetReplaceInput = document.getElementById('assetReplaceInput');

        async function uploadAssetFiles(files, replaceFilename = '') {
            if (!files || files.length === 0) return;
            const formData = new FormData();
            Array.from(files).forEach((file) => formData.append('assets[]', file));
            if (replaceFilename) formData.append('replace', replaceFilename);
            const response = await fetch('/api/assets/upload', { method: 'POST', body: formData });
            const result = await response.json();
            if (result?.undo) window.registerAdminUndo?.(result.undo);
            if (!result.success) throw new Error(result.error || 'فشل رفع صورة Assets.');
            return result;
        }

        if (assetUploadBtn && assetUploadInput) {
            assetUploadBtn.addEventListener('click', () => assetUploadInput.click());
            assetUploadInput.addEventListener('change', async () => {
                const files = assetUploadInput.files;
                assetUploadInput.value = '';
                if (!files?.length) return;
                const original = assetUploadBtn.innerHTML;
                assetUploadBtn.disabled = true;
                assetUploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الرفع...';
                try {
                    const result = await uploadAssetFiles(files);
                    showToast(result.message || 'تم رفع الصور بنجاح.', 'success');
                    window.location.href = '/admin/dashboard#assets';
                } catch (error) {
                    showToast(error.message || 'تعذر رفع الصور.', 'error');
                } finally {
                    assetUploadBtn.disabled = false;
                    assetUploadBtn.innerHTML = original;
                }
            });
        }

        document.querySelectorAll('.asset-replace-btn').forEach((button) => {
            button.addEventListener('click', () => {
                if (!assetReplaceInput) return;
                assetReplaceInput.accept = 'image/png,image/jpeg,image/gif,image/webp,.ico';
                assetReplaceInput.dataset.replaceTarget = button.dataset.filename || '';
                assetReplaceInput.click();
            });
        });

        if (assetReplaceInput) {
            assetReplaceInput.addEventListener('change', async () => {
                const file = assetReplaceInput.files?.[0];
                const target = assetReplaceInput.dataset.replaceTarget || '';
                assetReplaceInput.value = '';
                if (!file || !target) return;
                const card = document.querySelector(`.asset-admin-card[data-asset-filename="${CSS.escape(target)}"]`);
                const button = card?.querySelector('.asset-replace-btn');
                const original = button?.innerHTML || '';
                if (button) {
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الاستبدال...';
                }
                try {
                    const result = await uploadAssetFiles([file], target);
                    showToast(result.message || 'تم استبدال الصورة بنجاح.', 'success');
                    window.location.href = '/admin/dashboard#assets';
                } catch (error) {
                    showToast(error.message || 'تعذر استبدال الصورة.', 'error');
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = original;
                    }
                }
            });
        }

        document.querySelectorAll('.asset-preview-open').forEach((button) => {
            button.addEventListener('click', () => {
                const image = document.getElementById('assetPreviewLargeImage');
                const name = document.getElementById('assetPreviewName');
                const download = document.getElementById('assetPreviewDownload');
                if (!image || !name || !download) return;
                image.src = button.dataset.url || '';
                image.alt = button.dataset.filename || '';
                name.textContent = button.dataset.filename || 'معاينة الصورة';
                download.href = button.dataset.downloadUrl || '#';
                download.setAttribute('download', button.dataset.filename || 'image');
                openModal('assetPreviewModal');
            });
        });

        function setValue(id, value) { const el = document.getElementById(id); if (el) el.value = value; }

        // ─── Services: create / edit ───
        const newServiceBtn = document.getElementById('newServiceBtn');
        if (newServiceBtn) {
            newServiceBtn.addEventListener('click', () => {
                document.getElementById('serviceModalTitle').textContent = 'خدمة جديدة';
                document.getElementById('serviceSlug').value = '';
                document.getElementById('serviceTitle').value = '';
                document.getElementById('serviceDesc').value = '';
                setValue('serviceTitleEn', '');
                setValue('serviceDescEn', '');
                openModal('serviceModal');
            });
        }

        document.querySelectorAll('.edit-service-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('serviceModalTitle').textContent = 'تعديل الخدمة';
                document.getElementById('serviceSlug').value = btn.dataset.slug;
                document.getElementById('serviceTitle').value = btn.dataset.title;
                document.getElementById('serviceDesc').value = btn.dataset.desc;
                setValue('serviceTitleEn', btn.dataset.titleEn || '');
                setValue('serviceDescEn', btn.dataset.descEn || '');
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
                // English fields only exist while English is enabled; otherwise
                // any saved translation is left untouched.
                const titleEnField = document.getElementById('serviceTitleEn');
                const descEnField = document.getElementById('serviceDescEn');
                if (titleEnField) payload.title_en = titleEnField.value.trim();
                if (descEnField) payload.desc_en = descEnField.value.trim();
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

        document.querySelectorAll('.content-image-control').forEach((control) => {
            const input = control.querySelector('.content-image-input');
            const button = control.querySelector('.content-image-upload-btn');
            const hidden = control.querySelector('[data-content-key]');
            const preview = control.querySelector('.content-image-preview img');
            if (!input || !button || !hidden || !preview) return;

            button.addEventListener('click', () => input.click());
            input.addEventListener('change', async () => {
                const file = input.files?.[0];
                input.value = '';
                if (!file) return;
                const allowed = window.adminConfig.allowedTypes || [];
                const maxSize = Number(window.adminConfig.maxFileSize || 10485760);
                if (!allowed.includes(file.type)) {
                    showToast('اختر صورة PNG أو JPG أو WebP أو GIF.', 'error');
                    return;
                }
                if (file.size > maxSize) {
                    showToast('حجم الصورة أكبر من الحد المسموح.', 'error');
                    return;
                }

                const original = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الرفع...';
                try {
                    const category = control.dataset.uploadCategory;
                    const formData = new FormData();
                    formData.append('files', file);
                    formData.append('category', category);
                    const categoryPrefix = '/uploads/' + category + '/';
                    if (hidden.value.startsWith(categoryPrefix)) {
                        formData.append('replace', decodeURIComponent(hidden.value.slice(categoryPrefix.length)));
                    }
                    const uploadResponse = await fetch('/api/upload', { method: 'POST', body: formData });
                    const uploadResult = await uploadResponse.json();
                    if (uploadResult?.undo) window.registerAdminUndo?.(uploadResult.undo);
                    const uploadedUrl = uploadResult?.results?.[0]?.result?.url || '';
                    if (!uploadResult.success || !uploadedUrl) throw new Error(uploadResult.error || 'فشل رفع الصورة');

                    const saveResult = await apiCall('/api/content', { [hidden.dataset.contentKey]: uploadedUrl });
                    if (!saveResult.success) throw new Error(saveResult.error || 'فشل حفظ الصورة');
                    hidden.value = uploadedUrl;
                    preview.src = uploadedUrl + '?v=' + Date.now();
                    if (hidden.dataset.contentKey === 'site_logo_url') {
                        const adminLogo = document.querySelector('.brand-logo-icon img');
                        if (adminLogo) adminLogo.src = preview.src;
                    }
                    if (hidden.dataset.contentKey === 'site_favicon_url') {
                        document.querySelectorAll('link[rel="icon"], link[rel="shortcut icon"], link[rel="apple-touch-icon"]').forEach((link) => {
                            link.href = preview.src;
                        });
                    }
                    showToast('تم تغيير الصورة وحفظها بنجاح.', 'success');
                } catch (error) {
                    showToast(error.message || 'تعذر رفع الصورة.', 'error');
                } finally {
                    button.disabled = false;
                    button.innerHTML = original;
                }
            });
        });

        document.querySelectorAll('.identity-color-control input[type="color"]').forEach((input) => {
            const output = input.parentElement ? input.parentElement.querySelector('.identity-color-code') : null;
            const syncColorCode = () => { if (output) output.textContent = String(input.value || '').toUpperCase(); };
            input.addEventListener('input', syncColorCode);
            syncColorCode();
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
                    showToast('تم حفظ إعدادات الموقع بنجاح.', 'success');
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
                document.querySelectorAll('[data-permissions-picker="create"] input').forEach((cb) => { cb.checked = true; });
                openModal('adminModal');
            });
        }

        const confirmAdminBtn = document.getElementById('confirmAdminBtn');
        if (confirmAdminBtn) {
            confirmAdminBtn.addEventListener('click', async () => {
                const username = document.getElementById('adminUsername').value.trim();
                const password = document.getElementById('adminPassword').value;
                const permissions = pickedPermissions('create');
                if (!permissions.length) { showToast('اختر صلاحية واحدة على الأقل.', 'error'); return; }
                const result = await apiCall('/api/admins', { username, password, permissions });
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

        function pickedPermissions(picker) {
            return Array.from(document.querySelectorAll(`[data-permissions-picker="${picker}"] input:checked`)).map((cb) => cb.value);
        }
        document.querySelectorAll('[data-perm-all], [data-perm-none]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const picker = btn.closest('.form-group, .modal-body')?.querySelector('.permissions-picker');
                picker?.querySelectorAll('input').forEach((cb) => { cb.checked = btn.hasAttribute('data-perm-all'); });
            });
        });
        let permissionsTarget = '';
        document.querySelectorAll('.edit-admin-permissions-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                permissionsTarget = btn.dataset.username || '';
                const current = (btn.dataset.permissions || '').split(',').filter(Boolean);
                document.getElementById('permissionsAdminName').textContent = permissionsTarget;
                document.querySelectorAll('[data-permissions-picker="edit"] input').forEach((cb) => { cb.checked = current.includes(cb.value); });
                openModal('adminPermissionsModal');
            });
        });
        document.getElementById('confirmPermissionsBtn')?.addEventListener('click', async () => {
            const permissions = pickedPermissions('edit');
            if (!permissions.length) { showToast('اختر صلاحية واحدة على الأقل.', 'error'); return; }
            const result = await apiCall('/api/admins/permissions', { username: permissionsTarget, permissions });
            if (result.success) { showToast('تم حفظ الصلاحيات.', 'success'); setTimeout(() => location.reload(), 400); }
            else showToast(result.error || 'فشل حفظ الصلاحيات.', 'error');
        });

        // ─── Arabic → English translation ───
        async function translateText(text) {
            const result = await apiCall('/api/translate', { text, target: 'en' });
            if (!result.success) throw new Error(result.error || 'تعذر الترجمة.');
            return result.text;
        }
        document.querySelectorAll('.content-translate-btn').forEach((btn) => {
            btn.addEventListener('click', async (event) => {
                event.preventDefault();
                const source = document.getElementById(btn.dataset.source);
                const target = document.getElementById(btn.dataset.target);
                if (!source || !target) return;
                if (!source.value.trim()) { showToast('اكتب النص العربي أولًا.', 'error'); return; }
                const original = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                try {
                    target.value = await translateText(source.value);
                    showToast('تمت الترجمة. راجع النص ثم اضغط حفظ.', 'success');
                } catch (error) {
                    showToast(error.message, 'error');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            });
        });
        document.getElementById('translateAllBtn')?.addEventListener('click', async (event) => {
            const btn = event.currentTarget;
            const pending = Array.from(document.querySelectorAll('#contentView .content-translate-btn')).filter((b) => {
                const source = document.getElementById(b.dataset.source);
                const target = document.getElementById(b.dataset.target);
                return source && target && source.value.trim() && !target.value.trim();
            });
            if (!pending.length) { showToast('كل الخانات الإنجليزية مكتوبة بالفعل.', 'success'); return; }
            const original = btn.innerHTML;
            btn.disabled = true;
            let done = 0, failed = 0;
            for (const b of pending) {
                btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${done + failed + 1} / ${pending.length}`;
                try {
                    document.getElementById(b.dataset.target).value = await translateText(document.getElementById(b.dataset.source).value);
                    done++;
                } catch (error) { failed++; }
            }
            btn.disabled = false;
            btn.innerHTML = original;
            showToast(`تمت ترجمة ${done} خانة${failed ? ' وتعذرت ' + failed : ''}. راجع النصوص ثم اضغط حفظ.`, failed && !done ? 'error' : 'success');
        });

        // ─── Site settings ───
        const englishToggle = document.getElementById('settingEnglishEnabled');
        englishToggle?.addEventListener('change', () => {
            document.getElementById('settingEnglishLabel').textContent = englishToggle.checked ? 'مفعّلة' : 'متوقفة';
        });
        document.getElementById('saveSettingsBtn')?.addEventListener('click', async (event) => {
            const btn = event.currentTarget;
            btn.disabled = true;
            const result = await apiCall('/api/settings', { site_english_enabled: englishToggle?.checked ? '1' : '0' });
            btn.disabled = false;
            if (result.success) { showToast('تم حفظ الإعدادات.', 'success'); setTimeout(() => { location.hash = '#settings'; location.reload(); }, 450); }
            else showToast(result.error || 'فشل حفظ الإعدادات.', 'error');
        });

        // ─── Automatic backup settings ───
        const autoBackupToggle = document.getElementById('autoBackupEnabled');
        async function saveAutoBackupSettings(btn) {
            if (btn) btn.disabled = true;
            const result = await apiCall('/api/backups/settings', {
                enabled: autoBackupToggle.checked,
                interval_days: Number(document.getElementById('autoBackupInterval').value || 1)
            });
            if (btn) btn.disabled = false;
            if (!result.success) { showToast(result.error || 'تعذر حفظ إعدادات النسخ.', 'error'); return; }
            document.getElementById('autoBackupNext').textContent = result.next_label
                ? 'الفحص القادم: ' + result.next_label
                : 'النسخ التلقائي متوقف حاليًا. يمكنك حفظ نسخة يدويًا في أي وقت.';
            showToast(result.settings.enabled ? 'تم حفظ إعدادات النسخ التلقائي.' : 'تم إيقاف النسخ التلقائي.', 'success');
        }
        autoBackupToggle?.addEventListener('change', () => {
            document.getElementById('autoBackupEnabledLabel').textContent = autoBackupToggle.checked ? 'مفعّل' : 'متوقف';
            document.getElementById('autoBackupIntervalRow').hidden = !autoBackupToggle.checked;
            saveAutoBackupSettings(null);
        });
        document.getElementById('saveAutoBackupBtn')?.addEventListener('click', (event) => saveAutoBackupSettings(event.currentTarget));

        // ─── Stored backups ───
        document.getElementById('createStoredBackupBtn')?.addEventListener('click', async (event) => {
            const btn = event.currentTarget; const original = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';
            const result = await apiCall('/api/backups/create', {});
            if (result.success) { showToast('تم حفظ النسخة داخل الموقع.', 'success'); setTimeout(() => { location.hash = '#backup'; location.reload(); }, 500); }
            else { showToast(result.error || 'تعذر حفظ النسخة.', 'error'); btn.disabled = false; btn.innerHTML = original; }
        });
        document.querySelectorAll('.restore-stored-backup-btn').forEach((btn) => btn.addEventListener('click', async () => {
            if (!confirm(`سيتم إرجاع الموقع بالكامل إلى حالته في: ${btn.dataset.label}\nأي تعديلات بعد هذا الوقت ستُستبدل. متابعة؟`)) return;
            btn.disabled = true;
            const result = await apiCall('/api/backups/restore', { name: btn.dataset.name });
            if (result.success) { showToast(result.message || 'تمت الاستعادة.', 'success'); setTimeout(() => { location.hash = '#backup'; location.reload(); }, 700); }
            else { showToast(result.error || 'فشلت الاستعادة.', 'error'); btn.disabled = false; }
        }));
        document.querySelectorAll('.delete-stored-backup-btn').forEach((btn) => btn.addEventListener('click', async () => {
            if (!confirm(`حذف النسخة المحفوظة بتاريخ ${btn.dataset.label} نهائيًا؟`)) return;
            const result = await apiCall('/api/backups/delete', { name: btn.dataset.name });
            if (result.success) { btn.closest('.settings-row')?.remove(); showToast('تم حذف النسخة.', 'success'); }
            else showToast(result.error || 'تعذر حذف النسخة.', 'error');
        }));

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

        // ─── 15-second Undo ───
        let undoTimer = null;
        const currentAdmin = <?= json_encode((string)($user['username'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
        window.registerAdminUndo = function(undo) {
            if (!undo?.token) return;
            const state = { token: undo.token, user: currentAdmin, expiresAt: Date.now() + (Number(undo.expires_in || 15) * 1000) };
            sessionStorage.setItem('nasaqAdminUndo', JSON.stringify(state));
            renderUndo(state);
        };
        function renderUndo(state) {
            const bar=document.getElementById('adminUndoBar'), count=document.getElementById('adminUndoCount');
            if(!bar||!count)return; clearInterval(undoTimer);
            const tick=()=>{const left=Math.max(0,Math.ceil((state.expiresAt-Date.now())/1000)); count.textContent=String(left); if(left<=0){bar.classList.remove('active');sessionStorage.removeItem('nasaqAdminUndo');clearInterval(undoTimer);}};
            bar.classList.add('active'); tick(); undoTimer=setInterval(tick,250);
        }
        try { const saved=JSON.parse(sessionStorage.getItem('nasaqAdminUndo')||'null'); if(saved?.token && saved.user===currentAdmin && saved.expiresAt>Date.now()) renderUndo(saved); else sessionStorage.removeItem('nasaqAdminUndo'); } catch(e){}
        document.getElementById('adminUndoBtn')?.addEventListener('click', async()=>{
            const saved=JSON.parse(sessionStorage.getItem('nasaqAdminUndo')||'null'); if(!saved?.token)return;
            const result=await apiCall('/api/undo',{token:saved.token});
            if(result.success){sessionStorage.removeItem('nasaqAdminUndo');showToast('تم التراجع وإعادة الحالة السابقة.','success');setTimeout(()=>location.reload(),350);}else showToast(result.error||'تعذر التراجع.','error');
        });

        // ─── Backup restore ───
        const restoreBtn=document.getElementById('restoreBackupBtn'), restoreInput=document.getElementById('restoreBackupInput');
        restoreBtn?.addEventListener('click',()=>restoreInput?.click());
        restoreInput?.addEventListener('change',async()=>{const file=restoreInput.files?.[0];restoreInput.value='';if(!file)return;if(!confirm('سيتم استبدال الإعدادات والمجلدات وملفات الرفع بالحالة الموجودة في النسخة. متابعة؟'))return;const fd=new FormData();fd.append('backup',file);const res=await fetch('/api/backup/restore',{method:'POST',body:fd});const result=await res.json();if(result?.undo)window.registerAdminUndo(result.undo);if(result.success){showToast(result.message||'تمت الاستعادة.','success');setTimeout(()=>location.reload(),700)}else showToast(result.error||'فشلت الاستعادة.','error');});

        // ─── Review translations ───
        document.querySelectorAll('.save-review-translation').forEach(btn=>btn.addEventListener('click',async()=>{const row=btn.closest('.review-row');const input=row?.querySelector(`.review-translation-text[data-lang="${btn.dataset.lang}"]`);if(!input)return;const result=await apiCall('/api/reviews/translation',{id:btn.dataset.id,language:btn.dataset.lang,text:input.value});if(result.success)showToast('تم حفظ ترجمة الرأي.','success');else showToast(result.error||'فشل حفظ الترجمة.','error');}));
        document.querySelectorAll('.auto-review-translation').forEach(btn=>btn.addEventListener('click',async()=>{const row=btn.closest('.review-row');const target=btn.dataset.target;const source=target==='en'?(row?.querySelector('.review-translation-text[data-lang="ar"]')?.value||row?.querySelector('.review-row-message')?.textContent||''):(row?.querySelector('.review-translation-text[data-lang="en"]')?.value||row?.querySelector('.review-row-message')?.textContent||'');const output=row?.querySelector(`.review-translation-text[data-lang="${target}"]`);if(!source.trim()||!output)return;const original=btn.innerHTML;btn.disabled=true;btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> جاري الترجمة...';try{const result=await apiCall('/api/reviews/auto-translate',{text:source,target});if(result.success){output.value=result.text;showToast('تمت الترجمة. راجع النص ثم اضغط حفظ.','success')}else showToast(result.error||'تعذر الترجمة.','error')}finally{btn.disabled=false;btn.innerHTML=original}}));

        if (new URLSearchParams(location.search).has('category') && allowedViews.includes('gallery')) showView('gallery');
        else {
            const fromHash = window.location.hash.replace('#', '');
            showView(allowedViews.includes(fromHash) ? fromHash : allowedViews[0]);
        }
        window.addEventListener('hashchange', () => {
            const fromHash = window.location.hash.replace('#', '');
            if (allowedViews.includes(fromHash)) showView(fromHash);
        });
    </script>
</body>
</html>
