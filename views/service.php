<?php
// Prevent direct execution of view files without the application bootstrap.
if (!function_exists('h')) {
    $_SERVER['REQUEST_URI'] = '/';
    require dirname(__DIR__) . '/index.php';
    exit;
}
$siteLogoUrl = theme_versioned_url(content_media_url($content, 'site_logo_url', '/assets/logo-nasaq.png'));
$siteFaviconUrl = theme_versioned_url(content_media_url($content, 'site_favicon_url', '/assets/favicon.png'));
$language = content_current_language();
$isEnglish = $language === 'en';
$languageSwitchUrl = content_language_url($isEnglish ? 'ar' : 'en');
$languageSwitchLabel = $isEnglish ? 'العربية' : 'English';
$serviceTitle = service_text($service, 'title', $language);
?>
<!DOCTYPE html>
<html lang="<?= h($language) ?>" dir="<?= $isEnglish ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="shortcut icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="apple-touch-icon" href="<?= h($siteFaviconUrl) ?>">
    <title><?= h($serviceTitle) ?> - <?= h(content_text($content, 'brand_title')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --gold: #f6741f;
            --gold-light: #f58a45;
            --gold-dark: #d95a18;
            --navy: #251867;
            --navy-mid: #3F3279;
            --navy-light: #83709f;
            --white: #efebf8;
            --cream: #d8cbe7;
            --text-muted: #777282;
            --border: rgba(246, 116, 31, 0.2);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            background-color: var(--cream);
            color: var(--navy);
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            overflow-x: hidden;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: var(--navy); }
        ::-webkit-scrollbar-thumb { background: var(--gold); border-radius: 10px; }

        /* Header */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            padding: 0 2rem;
            transition: all 0.5s ease;
        }
        header.scrolled {
            background: rgba(37, 24, 103, 0.97);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: 0 2rem;
        }
        .header-inner {
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 80px;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
        }
        .logo-img {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--gold);
            transition: transform 0.3s;
        }
        .logo:hover .logo-img { transform: rotate(5deg) scale(1.05); }
        .logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }
        .logo-text .brand {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--white);
            letter-spacing: 0.02em;
        }
        .logo-text .tagline {
            font-size: 0.7rem;
            color: var(--gold);
            font-weight: 300;
            letter-spacing: 0.08em;
        }
        nav { display: flex; gap: 2.5rem; align-items: center; }
        nav a {
            color: rgba(244, 241, 235, 0.8);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            letter-spacing: 0.03em;
            position: relative;
            transition: color 0.3s;
        }
        nav a::after {
            content: '';
            position: absolute;
            bottom: -4px;
            right: 0;
            width: 0;
            height: 1px;
            background: var(--gold);
            transition: width 0.3s ease;
        }
        nav a:hover { color: var(--gold); }
        nav a:hover::after { width: 100%; }
        .nav-cta {
            background: linear-gradient(135deg, var(--gold-dark), var(--gold));
            color: var(--navy) !important;
            padding: 9px 24px;
            border-radius: 3px;
            font-weight: 700 !important;
            font-size: 0.85rem !important;
            transition: all 0.3s ease !important;
        }
        .nav-cta::after { display: none !important; }
        .nav-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(200, 169, 110, 0.4);
            color: var(--navy) !important;
        }

        /* Hero */
        .hero {
            min-height: 50vh;
            position: relative;
            display: flex;
            align-items: center;
            background: var(--navy);
            overflow: hidden;
        }
        .hero-bg {
            position: absolute;
            inset: 0;
            opacity: 0.3;
        }
        .hero-bg img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .hero-bg::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(37, 24, 103, 0.95) 0%, rgba(37, 24, 103, 0.85) 100%);
        }
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 1300px;
            margin: 0 auto;
            padding: 120px 2rem 60px;
            width: 100%;
        }
        .hero-breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .hero-breadcrumb a {
            color: var(--gold);
            text-decoration: none;
            transition: opacity 0.3s;
        }
        .hero-breadcrumb a:hover { opacity: 0.7; }
        .hero h1 {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: clamp(2rem, 4vw, 3.5rem);
            font-weight: 900;
            color: var(--white);
            line-height: 1.2;
            margin-bottom: 1rem;
        }
        .hero h1 em {
            font-style: normal;
            color: var(--gold);
        }
        .hero-desc {
            color: rgba(244, 241, 235, 0.7);
            max-width: 600px;
            line-height: 1.8;
            font-size: 1.05rem;
            font-weight: 300;
        }

        /* Gallery Section */
        .gallery-section {
            padding: 6rem 0;
            background: var(--cream);
        }
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        .section-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 1rem;
        }
        .section-eyebrow span {
            font-size: 0.72rem;
            letter-spacing: 0.22em;
            color: var(--gold);
            font-weight: 700;
            text-transform: uppercase;
        }
        .eyebrow-dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: var(--gold);
            opacity: 0.5;
        }
        .section-header h2 {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 900;
            color: var(--navy);
            margin-bottom: 0.75rem;
        }
        .section-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.8;
        }

        /* Service Info */
        .service-info {
            background: white;
            padding: 4rem 0;
            border-top: 1px solid var(--border);
        }
        .service-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: start;
        }
        .service-info h3 {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--navy);
            margin-bottom: 1.5rem;
        }
        .service-info h3 em {
            font-style: normal;
            color: var(--gold-dark);
        }
        .service-info p {
            color: #555;
            line-height: 1.9;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        .features-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .feature-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px;
            border-radius: 4px;
            background: var(--cream);
            border: 1px solid rgba(200, 169, 110, 0.12);
            transition: all 0.3s;
        }
        .feature-item:hover {
            border-color: rgba(200, 169, 110, 0.4);
            box-shadow: 0 4px 20px rgba(10, 22, 40, 0.08);
            transform: translateY(-2px);
        }
        .feature-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
            background: linear-gradient(135deg, var(--gold-dark), var(--gold));
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--navy);
            font-size: 0.85rem;
        }
        .feature-item span {
            font-size: 0.85rem;
            color: var(--navy);
            font-weight: 500;
            line-height: 1.5;
            margin-top: 2px;
        }
        .service-image {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(37, 24, 103, 0.1);
        }
        .service-image img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            padding: 5rem 0;
            text-align: center;
        }
        .cta-section h2 {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 2rem;
            font-weight: 900;
            color: var(--white);
            margin-bottom: 1rem;
        }
        .cta-section p {
            color: rgba(244, 241, 235, 0.6);
            margin-bottom: 2rem;
            font-size: 1rem;
        }

        /* Buttons */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--gold-dark), var(--gold-light));
            color: var(--navy);
            padding: 15px 36px;
            border-radius: 3px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.03em;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(200, 169, 110, 0.4);
        }
        .btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: transparent;
            color: var(--white);
            padding: 14px 36px;
            border-radius: 3px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            border: 1px solid rgba(244, 241, 235, 0.3);
            transition: all 0.3s ease;
            cursor: pointer;
            margin-right: 1rem;
        }
        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--gold);
            transform: translateY(-3px);
        }

        /* Footer */
        footer {
            background: #1e1249;
            padding: 2.5rem 0;
            border-top: 1px solid rgba(246, 116, 31, 0.1);
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .footer-copy {
            font-size: 0.82rem;
            color: rgba(244, 241, 235, 0.35);
        }
        .footer-copy strong { color: var(--gold); font-weight: 600; }
        .footer-copy a { color: inherit; text-decoration: none; }
        .footer-links {
            display: flex;
            gap: 2rem;
        }
        .footer-links a {
            font-size: 0.8rem;
            color: rgba(244, 241, 235, 0.35);
            text-decoration: none;
            transition: color 0.3s;
        }
        .footer-links a:hover { color: var(--gold); }

        /* Animations */
        .reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.7s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .service-info-grid { grid-template-columns: 1fr; gap: 3rem; }
            .features-list { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            nav { display: none; }
            .hero-content { padding-top: 100px; padding-bottom: 40px; }
            .footer-inner { flex-direction: column; text-align: center; }
            .footer-links { justify-content: center; }
            .cta-section h2 { font-size: 1.5rem; }
        }
        @media (max-width: 480px) {
            .hero h1 { font-size: 1.8rem; }
            .hero-desc { font-size: 0.9rem; }
            .btn-outline { margin-right: 0; margin-top: 1rem; }
            .cta-section .btn-primary, .cta-section .btn-outline { width: 100%; justify-content: center; }
        }
    </style>
    <link rel="stylesheet" href="/css/gallery.css">
    <link rel="stylesheet" href="/css/premium.css?v=20260905-bilingual">
    <?php $siteCustomizationCss = content_site_customization_css($content); if ($siteCustomizationCss !== ''): ?>
    <style id="site-admin-customization">
<?= $siteCustomizationCss ?>
    </style>
    <?php endif; ?>
</head>
<body class="site-service lang-<?= h($language) ?>">

    <!-- ══════════ HEADER ══════════ -->
    <header id="header">
        <div class="header-inner">
            <a href="/" class="logo">
                <img src="<?= h($siteLogoUrl) ?>" alt="<?= h(content_text($content, 'brand_title')) ?>" class="logo-img">
                <div class="logo-text">
                    <span class="brand"><?= h(content_text($content, 'brand_title')) ?></span>
                    <span class="tagline"><?= h(content_text($content, 'brand_tagline')) ?></span>
                </div>
            </a>
            <nav>
                <?php if (content_english_enabled()): ?>
                <a href="<?= h($languageSwitchUrl) ?>" class="language-switch" data-language-switch aria-label="<?= $isEnglish ? 'عرض الموقع بالعربية' : 'View site in English' ?>">
                    <i class="fas fa-globe"></i><span><?= h($languageSwitchLabel) ?></span>
                </a>
                <?php endif; ?>
                <a href="/"><?= h(content_text($content, 'nav_home')) ?></a>
                <a href="/#about"><?= h(content_text($content, 'nav_about')) ?></a>
                <a href="/#services"><?= h(content_text($content, 'nav_services')) ?></a>
                <a href="/#partners"><?= h(content_text($content, 'nav_partners')) ?></a>
                <a href="/#contact" class="nav-cta"><?= h(content_text($content, 'nav_contact')) ?></a>
            </nav>
        </div>
    </header>

    <!-- ══════════ HERO ══════════ -->
    <section class="hero">
        <div class="hero-bg">
            <?php if (!empty($galleryImages[0])): ?>
            <img src="<?= h($galleryImages[0]['url'] ?? '') ?>" alt="" loading="eager">
            <?php endif; ?>
        </div>
        <div class="hero-content">
            <div class="hero-breadcrumb">
                <a href="/"><?= h(content_text($content, 'nav_home')) ?></a>
                <i class="fas fa-chevron-left" style="font-size:0.65rem;"></i>
                <a href="/#services"><?= h(content_text($content, 'nav_services')) ?></a>
                <i class="fas fa-chevron-left" style="font-size:0.65rem;"></i>
                <span><?= h($serviceTitle) ?></span>
            </div>
            <h1><?= h($serviceTitle) ?></h1>
        </div>
    </section>

    <!-- ══════════ GALLERY ══════════ -->
    <section class="gallery-section">
        <div class="container">
            <div class="section-header reveal">
                <div class="section-eyebrow">
                    <div class="eyebrow-dot"></div>
                    <span><?= h(content_text($content, 'service_gallery_eyebrow')) ?></span>
                    <div class="eyebrow-dot"></div>
                </div>
                <h2><?= h(content_text($content, 'service_gallery_title')) ?></h2>
                <p><?= h(content_text($content, 'service_gallery_subtitle')) ?></p>
            </div>

            <?php if (count($galleryImages) > 0): ?>
            <div class="gallery gallery--grid gallery--cols-3" id="serviceGallery" data-gallery-category="<?= h($service['category'] ?? '') ?>">
                <?php foreach ($galleryImages as $index => $img): ?>
                <div class="gallery-item" data-index="<?= h($index) ?>" data-src="<?= h($img['url'] ?? '') ?>">
                    <div class="gallery-item-inner">
                        <img src="<?= h($img['url'] ?? '') ?>" alt="<?= h(pathinfo((string)($img['filename'] ?? ''), PATHINFO_FILENAME)) ?>" loading="lazy" class="gallery-img">
                        <div class="gallery-overlay">
                            <div class="gallery-overlay-content">
                                <button class="gallery-view-btn" aria-label="عرض الصورة">
                                    <i class="fas fa-expand"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="gallery-empty">
                <div class="gallery-empty-inner">
                    <i class="fas fa-images"></i>
                    <p><?= h(content_text($content, 'service_gallery_empty')) ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ══════════ CTA ══════════ -->
    <section class="cta-section">
        <div class="container">
            <h2 class="reveal"><?= h(content_text($content, 'service_cta_title')) ?></h2>
            <p class="reveal"><?= h(content_text($content, 'service_cta_subtitle')) ?></p>
            <div class="reveal">
                <a href="/#contact" class="btn-primary">
                    <i class="fas fa-phone-alt"></i>
                    <?= h(content_text($content, 'service_cta_contact')) ?>
                </a>
                <a href="/#services" class="btn-outline">
                    <i class="fas fa-th-large"></i>
                    <?= h(content_text($content, 'service_all_services')) ?>
                </a>
            </div>
        </div>
    </section>

    <!-- ══════════ FOOTER ══════════ -->
    <footer>
        <div class="container footer-inner">
            <p class="footer-copy">
                <?= h(content_text($content, 'rights_reserved')) ?> &copy; <?= h($year) ?>
                <?php $footerCompanyUrl = trim(content_value($content, 'footer_company_url')); ?>
                <?php if ($footerCompanyUrl !== ''): ?><a href="<?= h($footerCompanyUrl) ?>" target="_blank" rel="noopener noreferrer"><strong><?= h(content_text($content, 'footer_company')) ?></strong></a><?php else: ?><strong><?= h(content_text($content, 'footer_company')) ?></strong><?php endif; ?>
            </p>
            <div class="footer-links">
                <a href="/"><?= h(content_text($content, 'nav_home')) ?></a>
                <a href="/#about"><?= h(content_text($content, 'nav_about')) ?></a>
                <a href="/#services"><?= h(content_text($content, 'nav_services')) ?></a>
                <a href="/#contact"><?= h(content_text($content, 'nav_contact')) ?></a>
            </div>
        </div>
    </footer>

    <script src="/js/gallery.js"></script>
    <script src="/js/premium.js?v=20260902-refined-owner"></script>
    <script>
        document.querySelectorAll('[data-language-switch]').forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                const target = new URL(link.href, window.location.href);
                target.hash = window.location.hash;
                window.location.href = target.toString();
            });
        });

        // Header scroll effect
        const header = document.getElementById('header');
        window.addEventListener('scroll', () => {
            header.classList.toggle('scrolled', window.scrollY > 30);
        });
        header.classList.toggle('scrolled', window.scrollY > 30);

        // Reveal on scroll
        const reveals = document.querySelectorAll('.reveal');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });
        reveals.forEach(el => observer.observe(el));
    </script>

<script>
(function(){
  document.addEventListener('click', function(e){
    const el=e.target.closest('a,button'); if(!el)return;
    const target=(el.getAttribute('href')||el.id||el.textContent||el.tagName).trim().slice(0,160);
    const payload=JSON.stringify({target:target,page:location.pathname});
    try{ if(navigator.sendBeacon){ navigator.sendBeacon('/api/analytics/click',new Blob([payload],{type:'application/json'})); } else { fetch('/api/analytics/click',{method:'POST',headers:{'Content-Type':'application/json'},body:payload,keepalive:true}); } }catch(_e){}
  },{capture:true});
})();
</script>

</body>
</html>
