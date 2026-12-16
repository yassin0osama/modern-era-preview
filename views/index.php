<?php
// Prevent direct execution of view files without the application bootstrap.
if (!function_exists('h')) {
    $_SERVER['REQUEST_URI'] = '/';
    require dirname(__DIR__) . '/index.php';
    exit;
}

$language = content_current_language();
$isEnglish = $language === 'en';
$languageSwitchUrl = content_language_url($isEnglish ? 'ar' : 'en');
$languageSwitchLabel = $isEnglish ? 'العربية' : 'English';
$heroFontKey = content_text($content, 'hero_title_font');
$allowedHeroFonts = ['ibm','cairo','tajawal'];
if (!in_array($heroFontKey, $allowedHeroFonts, true)) $heroFontKey = 'ibm';
$heroGapRaw = content_text($content, 'hero_title_gap');
$heroTitleGap = is_numeric($heroGapRaw) ? max(0, min(40, (int)$heroGapRaw)) : 8;
$heroBackgroundOpacityRaw = content_text($content, 'hero_background_opacity');
$heroBackgroundOpacity = is_numeric($heroBackgroundOpacityRaw)
    ? max(0, min(100, (float)$heroBackgroundOpacityRaw))
    : 22;
$heroBackgroundOpacityCss = rtrim(rtrim(number_format($heroBackgroundOpacity / 100, 2, '.', ''), '0'), '.');
$siteLogoUrl = theme_versioned_url(content_media_url($content, 'site_logo_url', '/assets/logo-nasaq.png'));
$siteFaviconUrl = theme_versioned_url(content_media_url($content, 'site_favicon_url', '/assets/favicon.png'));
$heroArtUrl = theme_versioned_url(content_media_url($content, 'hero_art_url', '/assets/nasaq-hero-3d.webp'));

// Contact cards are rendered only when their destination is usable. This keeps
// empty platforms from leaving dead cards behind when cleared in the dashboard.
$validExternalUrl = static function (string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    $scheme = strtolower((string)(parse_url($value, PHP_URL_SCHEME) ?? ''));
    return in_array($scheme, ['http', 'https'], true) ? $value : '';
};
$contactPhone = trim(content_text($content, 'phone'));
$contactPhoneHref = $contactPhone !== ''
    ? 'tel:' . (string)preg_replace('/[^0-9+]/', '', $contactPhone)
    : '';
$contactWhatsapp = trim(content_text($content, 'whatsapp'));
$contactAddress = trim(content_text($content, 'address'));
$facebookUrl = $validExternalUrl(content_text($content, 'facebook_url'));
$instagramUrl = $validExternalUrl(content_text($content, 'instagram_url'));
$whatsappUrl = $validExternalUrl(content_text($content, 'whatsapp_url'));
$mapEmbedUrl = $validExternalUrl(content_text($content, 'map_embed_url'));
$mapOpenUrl = $validExternalUrl(content_text($content, 'map_open_url'));
?>
<!DOCTYPE html>
<html lang="<?= h($language) ?>" dir="<?= $isEnglish ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="shortcut icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="apple-touch-icon" href="<?= h($siteFaviconUrl) ?>">
    <title><?= h(content_text($content, 'brand_title')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=IBM+Plex+Sans:wght@300;400;500;600;700&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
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

        /* ─── SCROLLBAR ─── */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: var(--navy); }
        ::-webkit-scrollbar-thumb { background: var(--gold); border-radius: 10px; }

        /* ─── HEADER ─── */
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

        nav {
            display: flex;
            gap: 2.5rem;
            align-items: center;
        }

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

        /* ─── HERO ─── */
        .hero {
            min-height: 100vh;
            position: relative;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            background: center/cover no-repeat;
            background-attachment: fixed;
            transform: scale(1.05);
            transition: transform 8s ease;
        }

        .hero-bg::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(37, 24, 103, 0.92) 0%,
                rgba(37, 24, 103, 0.7) 50%,
                rgba(37, 24, 103, 0.85) 100%
            );
        }

        .hero-lines {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .hero-lines::before {
            content: '';
            position: absolute;
            top: 0; right: -10%;
            width: 60%;
            height: 100%;
            background: repeating-linear-gradient(
                -60deg,
                transparent,
                transparent 60px,
                rgba(246, 116, 31, 0.04) 60px,
                rgba(246, 116, 31, 0.04) 61px
            );
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 2rem;
            width: 100%;
            padding-top: 80px;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 2rem;
            opacity: 0;
            animation: fadeUp 0.8s 0.2s forwards;
        }

        .hero-eyebrow span {
            font-size: 0.75rem;
            letter-spacing: 0.2em;
            color: var(--gold);
            font-weight: 600;
            text-transform: uppercase;
        }

        .eyebrow-line {
            width: 60px;
            height: 1px;
            background: var(--gold);
            opacity: 0.6;
        }

        .hero h1 {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: clamp(2.8rem, 6vw, 5.5rem);
            font-weight: 900;
            color: var(--white);
            line-height: 1.1;
            margin-bottom: 1.5rem;
            opacity: 0;
            animation: fadeUp 0.8s 0.4s forwards;
        }

        .hero h1 em {
            font-style: normal;
            color: var(--gold);
            position: relative;
        }

        .hero-sub {
            font-size: 1.2rem;
            color: rgba(244, 241, 235, 0.7);
            max-width: 550px;
            line-height: 1.8;
            margin-bottom: 3rem;
            opacity: 0;
            animation: fadeUp 0.8s 0.6s forwards;
            font-weight: 300;
        }

        .hero-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            opacity: 0;
            animation: fadeUp 0.8s 0.8s forwards;
        }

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
        }

        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--gold);
            transform: translateY(-3px);
        }

        .hero-stats {
            position: absolute;
            bottom: 60px;
            left: 2rem;
            right: 2rem;
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            gap: 3rem;
            opacity: 0;
            animation: fadeUp 0.8s 1s forwards;
            z-index: 5;
        }

        .stat-item {
            display: flex;
            flex-direction: column;
        }

        .stat-num {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 2.2rem;
            font-weight: 900;
            color: var(--gold);
            line-height: 1;
        }

        .stat-label {
            font-size: 0.8rem;
            color: rgba(244, 241, 235, 0.6);
            letter-spacing: 0.05em;
            margin-top: 4px;
        }

        .stat-divider {
            width: 1px;
            background: rgba(200, 169, 110, 0.3);
            align-self: stretch;
        }

        .scroll-hint {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            opacity: 0;
            animation: fadeIn 1s 1.5s forwards;
            z-index: 5;
        }

        .scroll-hint span {
            font-size: 0.65rem;
            letter-spacing: 0.15em;
            color: rgba(244, 241, 235, 0.4);
        }

        .scroll-line {
            width: 1px;
            height: 50px;
            background: linear-gradient(to bottom, var(--gold), transparent);
            animation: scrollPulse 2s infinite;
        }

        /* ─── HERO SLIDESHOW ─── */
        .hero-slideshow {
            position: absolute;
            inset: 0;
            z-index: 0;
        }

        .hero-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1.5s ease-in-out;
        }

        .hero-slide.active {
            opacity: 1;
        }

        .hero-dots {
            position: absolute;
            bottom: 100px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
            z-index: 10;
        }

        .hero-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.5);
            background: transparent;
            cursor: pointer;
            transition: all 0.3s;
            padding: 0;
        }

        .hero-dot.active {
            background: var(--gold);
            border-color: var(--gold);
        }

        .hero-dot:hover {
            border-color: var(--gold);
        }

        /* ─── SECTION COMMONS ─── */
        section { position: relative; }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .section-header {
            text-align: center;
            margin-bottom: 5rem;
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
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 900;
            color: var(--navy);
            margin-bottom: 1rem;
        }

        .section-header p {
            color: var(--text-muted);
            font-size: 1rem;
            max-width: 550px;
            margin: 0 auto;
            line-height: 1.8;
        }

        /* ─── ABOUT ─── */
        .about {
            padding: 8rem 0;
            background: var(--cream);
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6rem;
            align-items: center;
        }

        .about-visual {
            position: relative;
        }

        .about-img-main {
            width: 100%;
            aspect-ratio: 4/3;
            object-fit: cover;
            border-radius: 4px;
            display: block;
        }

        .about-img-frame {
            position: absolute;
            top: -20px;
            right: -20px;
            width: 100%;
            height: 100%;
            border: 2px solid var(--gold);
            border-radius: 4px;
            opacity: 0.3;
            pointer-events: none;
        }

        .about-badge {
            position: absolute;
            bottom: -30px;
            left: -30px;
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--navy), var(--navy-light));
            border: 1px solid var(--border);
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-shadow: 0 20px 60px rgba(10, 22, 40, 0.3);
        }

        .about-badge .num {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 1.8rem;
            font-weight: 900;
            color: var(--gold);
            line-height: 1;
        }

        .about-badge .lbl {
            font-size: 0.62rem;
            color: rgba(244, 241, 235, 0.6);
            letter-spacing: 0.05em;
            margin-top: 2px;
        }

        .about-text h2 {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--navy);
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .about-text h2 em {
            font-style: normal;
            color: var(--gold-dark);
        }

        .about-text p {
            color: #555;
            line-height: 1.9;
            margin-bottom: 2.5rem;
            font-size: 0.98rem;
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
            background: white;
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

        /* ─── SERVICES ─── */
        .services {
            padding: 8rem 0;
            background: var(--navy);
            overflow: hidden;
        }

        .services .section-header h2 { color: var(--white); }
        .services .section-header p { color: rgba(244, 241, 235, 0.5); }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5px;
            background: rgba(246, 116, 31, 0.15);
            border: 1px solid rgba(246, 116, 31, 0.15);
        }

        .service-card {
            background: var(--navy-mid);
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
            display: block;
            transition: all 0.4s ease;
        }

        .service-card:hover {
            background: var(--navy-light);
            z-index: 2;
        }

        .service-card-inner {
            padding: 2.5rem;
            height: 100%;
            position: relative;
        }

        .service-num {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 3.5rem;
            font-weight: 900;
            color: rgba(246, 116, 31, 0.08);
            line-height: 1;
            margin-bottom: -10px;
            transition: color 0.4s;
        }

        .service-card:hover .service-num {
            color: rgba(246, 116, 31, 0.15);
        }

        .service-img-wrap {
            width: 100%;
            height: 180px;
            overflow: hidden;
            border-radius: 3px;
            margin-bottom: 1.5rem;
        }

        .service-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
            filter: brightness(0.85);
        }

        .service-card:hover .service-img-wrap img {
            transform: scale(1.08);
            filter: brightness(1);
        }

        .service-card h3 {
            font-family: 'IBM Plex Sans Arabic', 'IBM Plex Sans', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 0.8rem;
            line-height: 1.4;
            transition: color 0.3s;
        }

        .service-card:hover h3 { color: var(--gold-light); }

        .service-card p {
            font-size: 0.83rem;
            color: rgba(244, 241, 235, 0.5);
            line-height: 1.8;
        }

        .service-arrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 1.2rem;
            font-size: 0.8rem;
            color: var(--gold);
            font-weight: 600;
            opacity: 0;
            transform: translateX(-10px);
            transition: all 0.3s ease;
        }

        .service-card:hover .service-arrow {
            opacity: 1;
            transform: translateX(0);
        }

        /* ─── PARTNERS ─── */
        .partners {
            padding: 8rem 0;
            background: white;
        }

        .partners-strip {
            overflow: hidden;
            margin-top: 3rem;
            padding: 10px 0;
            direction: ltr;
        }

        .partners-strip:hover .partners-track { animation-play-state: paused; }

        .partners-track {
            display: flex;
            align-items: center;
            width: max-content;
            will-change: transform;
            transform: translateZ(0);
        }

        .partner-slide {
            flex-shrink: 0;
            width: 180px;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            border-right: 1px solid rgba(37, 24, 103, 0.08);
        }

        .partner-slide img {
            height: 60px;
            width: auto;
            max-width: 148px;
            object-fit: contain;
            filter: none;
            opacity: 1;
            transition: transform 0.4s ease;
        }

        .partner-slide:hover img {
            transform: scale(1.1);
        }

        .partners-empty {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }

        /* ─── REVIEWS ─── */
        .reviews {
            padding: 8rem 0;
            background: var(--cream);
        }

        .reviews-top {
            display: flex;
            justify-content: center;
            margin-bottom: 3rem;
        }

        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.75rem;
            margin-bottom: 3rem;
        }

        .review-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .review-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .review-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold-dark), var(--gold-light));
            color: var(--navy);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .review-card-name { font-weight: 700; color: var(--navy); }
        .review-card-date { font-size: 0.75rem; color: var(--text-muted); }

        .review-card-message {
            color: #4a5c5e;
            line-height: 1.8;
            font-size: 0.92rem;
            flex: 1;
        }

        .review-card-images {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .review-card-images img {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid var(--border);
            cursor: pointer;
        }

        .reviews-empty {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
            grid-column: 1 / -1;
        }

        /* ─── REVIEW MODAL ─── */
        .review-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(37, 24, 103, 0.75);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            z-index: 2000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.25s ease;
        }

        .review-modal-overlay.active { opacity: 1; visibility: visible; }

        .review-modal {
            background: var(--cream);
            border-radius: 10px;
            max-width: 560px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 2.5rem;
            position: relative;
            transform: translateY(20px);
            transition: transform 0.25s ease;
        }

        .review-modal-overlay.active .review-modal { transform: translateY(0); }

        .review-modal-close {
            position: absolute;
            top: 1.2rem;
            left: 1.2rem;
            background: transparent;
            border: none;
            font-size: 1.2rem;
            color: var(--text-muted);
            cursor: pointer;
        }

        .review-modal h3 {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--navy);
            margin-bottom: 0.4rem;
        }

        .review-modal p.hint {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }

        .review-form .form-group { margin-bottom: 1.1rem; }

        .review-form label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .review-form input[type="text"],
        .review-form input[type="tel"],
        .review-form textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.92rem;
            background: white;
            color: var(--navy);
        }

        .review-form input:focus,
        .review-form textarea:focus {
            outline: none;
            border-color: var(--gold);
        }

        .review-form textarea { resize: vertical; min-height: 100px; }

        .review-photo-zone {
            border: 2px dashed var(--border);
            border-radius: 8px;
            padding: 1.2rem;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s ease;
        }

        .review-photo-zone:hover, .review-photo-zone.dragover { border-color: var(--gold); }

        .review-photo-zone i { color: var(--gold); font-size: 1.4rem; margin-bottom: 6px; }
        .review-photo-zone p { font-size: 0.85rem; color: var(--text-muted); margin: 0; }

        .review-photo-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
        }

        .review-photo-count { font-size: 0.8rem; color: var(--text-muted); }

        .review-clear-all-btn {
            background: none;
            border: none;
            color: var(--gold-dark);
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            display: none;
            align-items: center;
            gap: 5px;
        }

        .review-photo-previews {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        .review-photo-thumb {
            position: relative;
            width: 72px;
            height: 72px;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .review-photo-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }

        .review-photo-thumb .remove-photo-btn {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: rgba(37, 24, 103, 0.85);
            color: white;
            border: none;
            font-size: 0.65rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .review-photo-thumb .remove-photo-btn:hover { background: var(--gold-dark); }

        .review-form-error {
            background: rgba(220, 53, 69, 0.1);
            color: #c0392b;
            border-radius: 6px;
            padding: 10px 14px;
            font-size: 0.85rem;
            margin-bottom: 1rem;
            display: none;
        }

        .review-form-success {
            text-align: center;
            padding: 2rem 0;
            display: none;
        }

        .review-form-success i {
            font-size: 3rem;
            color: #27ae60;
            margin-bottom: 1rem;
        }

        .review-submit-btn {
            width: 100%;
            justify-content: center;
        }

        .review-submit-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none !important; }

        @media (max-width: 900px) {
            .reviews-grid { grid-template-columns: 1fr 1fr; }
        }

        /* ─── CONTACT ─── */
        .contact {
            padding: 8rem 0;
            background: var(--navy);
            position: relative;
            overflow: hidden;
        }

        .contact::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: 5rem;
            align-items: start;
        }

        .contact .section-header {
            text-align: right;
            margin-bottom: 3rem;
        }

        .contact .section-header h2 { color: var(--white); }

        .contact-info-block { margin-bottom: 2rem; }

        .contact-info-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 18px 0;
            border-bottom: 1px solid rgba(246, 116, 31, 0.12);
            transition: all 0.3s;
        }

        .contact-info-item:first-child { border-top: 1px solid rgba(246, 116, 31, 0.12); }
        .contact-info-item:hover { padding-right: 8px; }

        .contact-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border: 1px solid rgba(246, 116, 31, 0.3);
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold);
            font-size: 1rem;
            transition: all 0.3s;
        }

        .contact-info-item:hover .contact-icon {
            background: var(--gold);
            color: var(--navy);
            border-color: var(--gold);
        }

        .contact-info-text small {
            font-size: 0.68rem;
            color: rgba(244, 241, 235, 0.4);
            letter-spacing: 0.1em;
            display: block;
            margin-bottom: 2px;
        }

        .contact-info-text strong {
            color: var(--white);
            font-size: 0.95rem;
            font-weight: 600;
            direction: ltr;
            display: block;
        }

        .social-row {
            display: flex;
            gap: 12px;
            margin-top: 2rem;
        }

        .social-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            border: 1px solid rgba(246, 116, 31, 0.25);
            border-radius: 3px;
            text-decoration: none;
            color: rgba(244, 241, 235, 0.7);
            font-size: 0.82rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .social-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
            background: rgba(246, 116, 31, 0.05);
            transform: translateY(-2px);
        }

        .map-container {
            border-radius: 4px;
            overflow: hidden;
            height: 420px;
            border: 1px solid rgba(246, 116, 31, 0.2);
            position: relative;
        }

        .map-open-btn {
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--gold);
            color: white;
            padding: 10px 22px;
            border-radius: 3px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 20px rgba(246, 116, 31, 0.4);
            transition: all 0.3s;
            white-space: nowrap;
            z-index: 10;
        }

        .map-open-btn:hover {
            background: var(--gold-dark);
            transform: translateX(-50%) translateY(-2px);
            box-shadow: 0 8px 30px rgba(246, 116, 31, 0.5);
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
            filter: grayscale(0.3);
        }

        /* ─── FOOTER ─── */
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

        /* ─── ANIMATIONS ─── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes scrollPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        @keyframes marquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.7s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 1024px) {
            .about-grid { grid-template-columns: 1fr; gap: 4rem; }
            .about-visual { max-width: 500px; }
            .services-grid { grid-template-columns: repeat(2, 1fr); }
            .contact-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            nav { display: none; }
            .hero h1 { font-size: 2.5rem; }
            .hero-stats { flex-wrap: wrap; gap: 1.5rem; bottom: 30px; }
            .services-grid { grid-template-columns: 1fr; }
            .reviews-grid { grid-template-columns: 1fr; }
            .review-modal { padding: 1.75rem; }
            .features-list { grid-template-columns: 1fr; }
            .hero-bg { background-attachment: scroll; }
            .footer-inner { flex-direction: column; text-align: center; }
            .footer-links { justify-content: center; }
            .about-badge { width: 90px; height: 90px; bottom: -20px; left: -15px; }
            .about-badge .num { font-size: 1.4rem; }
            .hero-dots { bottom: 75px; }
            .hero-slideshow + .hero-lines + .hero-content { padding-top: 60px; }
        }

        @media (max-width: 480px) {
            .social-row { flex-direction: column; }
            .hero-actions { flex-direction: column; }
            .partner-slide { padding: 16px 24px; }
            .partner-slide img { height: 45px; }
            .stat-num { font-size: 1.8rem; }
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
<body class="site-home lang-<?= h($language) ?>">

    <!-- ══════════ HEADER ══════════ -->
    <header id="header">
        <div class="header-inner">
            <a href="#home" class="logo">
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
                <a href="#home"><?= h(content_text($content, 'nav_home')) ?></a>
                <a href="#about"><?= h(content_text($content, 'nav_about')) ?></a>
                <a href="#services"><?= h(content_text($content, 'nav_services')) ?></a>
                <a href="#partners"><?= h(content_text($content, 'nav_partners')) ?></a>
                <a href="#reviews"><?= h(content_text($content, 'nav_reviews')) ?></a>
                <a href="#contact" class="nav-cta"><?= h(content_text($content, 'nav_contact')) ?></a>
            </nav>
        </div>
    </header>

    <!-- ══════════ HERO ══════════ -->
    <section class="hero" id="home" style="--hero-background-opacity:<?= h($heroBackgroundOpacityCss) ?>">
        <?php if (count($heroImages) > 0): ?>
        <div class="hero-slideshow" id="heroSlideshow">
            <?php foreach ($heroImages as $index => $img): ?>
            <div class="hero-slide<?= $index === 0 ? ' active' : '' ?>" data-index="<?= h($index) ?>" style="background-image: url('<?= h($img['url'] ?? '') ?>');"></div>
            <?php endforeach; ?>
            <?php if (count($heroImages) > 1): ?>
            <div class="hero-dots">
                <?php foreach ($heroImages as $index => $_): ?>
                <button class="hero-dot<?= $index === 0 ? ' active' : '' ?>" data-index="<?= h($index) ?>" aria-label="الشريحة <?= h($index + 1) ?>"></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="hero-bg" id="heroBg" style="background-image: url('https://i.postimg.cc/GmxYZW1w/Generated-Image-October-01-2025-8-41-PM.png');"></div>
        <?php endif; ?>
        <div class="hero-lines"></div>
        <div class="container hero-content">
            <div class="hero-copy">
            <div class="hero-eyebrow">
                <div class="eyebrow-line"></div>
                <span><?= h(content_text($content, 'hero_eyebrow')) ?></span>
                <div class="eyebrow-line"></div>
            </div>
            <h1 class="hero-title-stack hero-font-<?= h($heroFontKey) ?>" style="--hero-title-gap:<?= h((string)$heroTitleGap) ?>px">
                <span class="hero-title-line"><?= h(content_text($content, 'hero_title_top')) ?></span>
                <em class="hero-title-line"><?= h(content_text($content, 'hero_title_accent')) ?></em>
            </h1>
            <p class="hero-sub"><?= h(content_text($content, 'hero_subtitle')) ?></p>
            <div class="hero-actions">
                <a href="#services" class="btn-primary">
                    <i class="fas fa-th-large"></i>
                    <?= h(content_text($content, 'hero_primary_cta')) ?>
                </a>
                <a href="#contact" class="btn-outline">
                    <i class="fas fa-phone-alt"></i>
                    <?= h(content_text($content, 'hero_secondary_cta')) ?>
                </a>
            </div>
            <div class="hero-stats hero-stats-mobile" aria-label="<?= h(content_text($content, 'brand_title')) ?>">
                <div class="stat-item">
                    <span class="stat-num"><?= h(content_text($content, 'hero_stat_1_value')) ?></span>
                    <span class="stat-label"><?= h(content_text($content, 'hero_stat_1_label')) ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-num"><?= h(content_text($content, 'hero_stat_2_value')) ?></span>
                    <span class="stat-label"><?= h(content_text($content, 'hero_stat_2_label')) ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-num"><?= h(content_text($content, 'hero_stat_3_value')) ?></span>
                    <span class="stat-label"><?= h(content_text($content, 'hero_stat_3_label')) ?></span>
                </div>
            </div>
                    </div>
            <div class="hero-art" aria-hidden="true">
                <img src="<?= h($heroArtUrl) ?>" alt="">
            </div>
        </div>

        <div class="hero-stats hero-stats-desktop container">
            <div class="stat-item">
                <span class="stat-num"><?= h(content_text($content, 'hero_stat_1_value')) ?></span>
                <span class="stat-label"><?= h(content_text($content, 'hero_stat_1_label')) ?></span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-num"><?= h(content_text($content, 'hero_stat_2_value')) ?></span>
                <span class="stat-label"><?= h(content_text($content, 'hero_stat_2_label')) ?></span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-num"><?= h(content_text($content, 'hero_stat_3_value')) ?></span>
                <span class="stat-label"><?= h(content_text($content, 'hero_stat_3_label')) ?></span>
            </div>
        </div>

        <div class="scroll-hint">
            <span><?= h(content_text($content, 'scroll_hint')) ?></span>
            <div class="scroll-line"></div>
        </div>
    </section>

    <!-- ══════════ ABOUT ══════════ -->
    <section class="about" id="about">
        <div class="container">
            <div class="about-grid">
                <div class="about-visual reveal">
                    <?php if (count($aboutImages) > 0): ?>
                    <img src="<?= h($aboutImages[0]['url'] ?? '') ?>" alt="<?= h(content_text($content, 'brand_title')) ?>" class="about-img-main">
                    <?php else: ?>
                    <img src="https://i.postimg.cc/9fdpRtks/Whats-App-Image-2026-07-14-at-3-49-21-PM.jpg" alt="" class="about-img-main">
                    <?php endif; ?>
                    <div class="about-img-frame"></div>
                    <div class="about-badge">
                        <span class="num"><?= h(content_text($content, 'about_badge_value')) ?></span>
                        <span class="lbl"><?= h(content_text($content, 'about_badge_label')) ?></span>
                    </div>
                </div>
                <div class="about-text reveal">
                    <div class="section-eyebrow" style="margin-bottom:1rem">
                        <div class="eyebrow-dot"></div>
                        <span><?= h(content_text($content, 'about_eyebrow')) ?></span>
                        <div class="eyebrow-dot"></div>
                    </div>
                    <h2><?= h(content_text($content, 'about_title_top')) ?><br><em><?= h(content_text($content, 'about_title_accent')) ?></em></h2>
                    <p><?= h(content_text($content, 'about_text')) ?></p>
                    <div class="features-list">
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-bolt"></i></div>
                            <span><?= h(content_text($content, 'feature_1')) ?></span>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-gem"></i></div>
                            <span><?= h(content_text($content, 'feature_2')) ?></span>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-tag"></i></div>
                            <span><?= h(content_text($content, 'feature_3')) ?></span>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-calendar-check"></i></div>
                            <span><?= h(content_text($content, 'feature_4')) ?></span>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                            <span><?= h(content_text($content, 'feature_5')) ?></span>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-users"></i></div>
                            <span><?= h(content_text($content, 'feature_6')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════ SERVICES ══════════ -->
    <section class="services" id="services">
        <div class="container">
            <div class="section-header reveal">
                <div class="section-eyebrow">
                    <div class="eyebrow-dot"></div>
                    <span><?= h(content_text($content, 'services_eyebrow')) ?></span>
                    <div class="eyebrow-dot"></div>
                </div>
                <h2><?= h(content_text($content, 'services_title')) ?></h2>
                <p><?= h(content_text($content, 'services_subtitle')) ?></p>
            </div>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                <a href="<?= h($service['link'] ?? '') ?>" class="service-card reveal">
                    <div class="service-card-inner">
                        <div class="service-num"><?= h($service['num'] ?? '') ?></div>
                        <div class="service-img-wrap">
                            <?php if (!empty($service['first_image'])): ?>
                            <img src="<?= h($service['first_image'] ?? '') ?>" alt="<?= h($service['title'] ?? '') ?>">
                            <?php else: ?>
                            <div style="width:100%;height:100%;background:linear-gradient(135deg,var(--navy),var(--navy-light));display:flex;align-items:center;justify-content:center;color:var(--gold);">
                                <i class="fas fa-image" style="font-size:2rem;opacity:0.3;"></i>
                            </div>
                            <?php endif; ?>
                        </div>                        <h3><?= h($service['title'] ?? '') ?></h3>
                        <p><?= h($service['desc'] ?? '') ?></p>
                        <div class="service-arrow"><i class="fas fa-arrow-left"></i> <?= h(content_text($content, 'service_details_label')) ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ══════════ PARTNERS ══════════ -->
    <section class="partners" id="partners">
        <div class="container">
            <div class="section-header reveal">
                <div class="section-eyebrow">
                    <div class="eyebrow-dot"></div>
                    <span><?= h(content_text($content, 'partners_eyebrow')) ?></span>
                    <div class="eyebrow-dot"></div>
                </div>
                <h2><?= h(content_text($content, 'partners_title')) ?></h2>
                <p><?= h(content_text($content, 'partners_subtitle')) ?></p>
            </div>
            <div class="partners-strip">
                <?php if (count($partnerImages) > 0): ?>
                <div class="partners-track">
                    <?php foreach ($partnerImages as $img): ?>
                    <div class="partner-slide">
                        <img src="<?= h($img['url'] ?? '') ?>" alt="<?= h(pathinfo((string)($img['filename'] ?? ''), PATHINFO_FILENAME)) ?>" loading="lazy">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="partners-empty">
                    <p><?= h(content_text($content, 'partners_empty')) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ══════════ REVIEWS ══════════ -->
    <section class="reviews" id="reviews">
        <div class="container">
            <div class="section-header reveal">
                <div class="section-eyebrow">
                    <div class="eyebrow-dot"></div>
                    <span><?= h(content_text($content, 'reviews_eyebrow')) ?></span>
                    <div class="eyebrow-dot"></div>
                </div>
                <h2><?= h(content_text($content, 'reviews_title')) ?></h2>
                <p><?= h(content_text($content, 'reviews_subtitle')) ?></p>
            </div>

            <div class="reviews-grid" id="reviewsGrid">
                <?php if (count($reviews) === 0): ?>
                <div class="reviews-empty">
                    <p><?= h(content_text($content, 'reviews_empty')) ?></p>
                </div>
                <?php endif; ?>
                <?php foreach ($reviews as $r): ?>
                <div class="review-card reveal">
                    <div class="review-card-head">
                        <div class="review-avatar"><?= h(first_unicode_char((string)($r['name'] ?? ''))) ?></div>
                        <div>
                            <div class="review-card-name"><?= h($r['name'] ?? '') ?></div>
                            <div class="review-card-date"><?= h(format_date_ar($r['createdAt'] ?? 0)) ?></div>
                        </div>
                    </div>
                    <p class="review-card-message"><?= h(reviews_message_for_language($r)) ?></p>
                    <?php if (!empty($r['images'])): ?>
                    <div class="review-card-images">
                        <?php foreach (($r['images'] ?? []) as $img): ?>
                        <img src="<?= h($img['url'] ?? '') ?>" alt="صورة من العميل" loading="lazy" class="review-gallery-image">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="reviews-top">
                <button class="btn-primary" id="openReviewModalBtn" type="button">
                    <i class="fas fa-pen"></i> <?= h(content_text($content, 'reviews_cta')) ?>
                </button>
            </div>
        </div>
    </section>

    <!-- ══════════ CONTACT ══════════ -->
    <section class="contact" id="contact">
        <div class="container">
            <div class="contact-grid">
                <div class="reveal">
                    <div class="section-header">
                        <div class="section-eyebrow">
                            <div class="eyebrow-dot" style="background:var(--gold)"></div>
                            <span><?= h(content_text($content, 'contact_eyebrow')) ?></span>
                            <div class="eyebrow-dot" style="background:var(--gold)"></div>
                        </div>
                        <h2><?= h(content_text($content, 'contact_title_top')) ?><br><?= h(content_text($content, 'contact_title_bottom')) ?></h2>
                    </div>
                    <div class="contact-info-block">
                        <?php if ($contactPhoneHref !== ''): ?>
                        <a class="contact-info-item contact-info-link contact-phone" href="<?= h($contactPhoneHref) ?>">
                            <div class="contact-icon"><i class="fas fa-phone-alt"></i></div>
                            <div class="contact-info-text">
                                <small><?= h(content_text($content, 'contact_phone_label')) ?></small>
                                <strong><?= h($contactPhone) ?></strong>
                            </div>
                            <i class="fas fa-arrow-up-left-from-square contact-link-arrow" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>

                        <?php if ($whatsappUrl !== ''): ?>
                        <a class="contact-info-item contact-info-link contact-whatsapp" href="<?= h($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <div class="contact-icon"><i class="fab fa-whatsapp"></i></div>
                            <div class="contact-info-text">
                                <small><?= h(content_text($content, 'contact_whatsapp_label')) ?></small>
                                <strong><?= h($contactWhatsapp !== '' ? $contactWhatsapp : content_text($content, 'contact_whatsapp_action')) ?></strong>
                            </div>
                            <i class="fas fa-arrow-up-left-from-square contact-link-arrow" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>

                        <?php if ($mapOpenUrl !== '' && $contactAddress !== ''): ?>
                        <a class="contact-info-item contact-info-link contact-address" href="<?= h($mapOpenUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div class="contact-info-text">
                                <small><?= h(content_text($content, 'contact_address_label')) ?></small>
                                <strong><?= h($contactAddress) ?></strong>
                            </div>
                            <i class="fas fa-arrow-up-left-from-square contact-link-arrow" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>

                        <?php if ($facebookUrl !== ''): ?>
                        <a class="contact-info-item contact-info-link contact-facebook" href="<?= h($facebookUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <div class="contact-icon"><i class="fab fa-facebook-f"></i></div>
                            <div class="contact-info-text">
                                <small><?= h(content_text($content, 'contact_facebook_label')) ?></small>
                                <strong><?= h(content_text($content, 'contact_facebook_action')) ?></strong>
                            </div>
                            <i class="fas fa-arrow-up-left-from-square contact-link-arrow" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>

                        <?php if ($instagramUrl !== ''): ?>
                        <a class="contact-info-item contact-info-link contact-instagram" href="<?= h($instagramUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <div class="contact-icon"><i class="fab fa-instagram"></i></div>
                            <div class="contact-info-text">
                                <small><?= h(content_text($content, 'contact_instagram_label')) ?></small>
                                <strong><?= h(content_text($content, 'contact_instagram_action')) ?></strong>
                            </div>
                            <i class="fas fa-arrow-up-left-from-square contact-link-arrow" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="map-container reveal">
                    <?php if ($mapEmbedUrl !== ''): ?>
                    <iframe
                        src="<?= h($mapEmbedUrl) ?>"
                        title="<?= h(content_text($content, 'brand_title')) ?>"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                    <?php endif; ?>
                    <?php if ($mapOpenUrl !== ''): ?>
                    <a href="<?= h($mapOpenUrl) ?>" target="_blank" rel="noopener noreferrer" class="map-open-btn">
                        <i class="fas fa-map-marker-alt"></i> <?= h(content_text($content, 'map_button_label')) ?>
                    </a>
                    <?php endif; ?>
                </div>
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
                <a href="#home"><?= h(content_text($content, 'nav_home')) ?></a>
                <a href="#about"><?= h(content_text($content, 'nav_about')) ?></a>
                <a href="#services"><?= h(content_text($content, 'nav_services')) ?></a>
                <a href="#reviews"><?= h(content_text($content, 'nav_reviews')) ?></a>
                <a href="#contact"><?= h(content_text($content, 'nav_contact')) ?></a>
            </div>
        </div>
    </footer>

    <!-- ══════════ REVIEW SUBMISSION MODAL ══════════ -->
    <div class="review-modal-overlay" id="reviewModalOverlay">
        <div class="review-modal">
            <button class="review-modal-close" id="reviewModalClose" aria-label="إغلاق"><i class="fas fa-times"></i></button>

            <div id="reviewFormWrap">
                <h3><?= h(content_text($content, 'review_form_title')) ?></h3>
                <p class="hint"><?= h(content_text($content, 'review_form_hint')) ?></p>

                <div class="review-form-error" id="reviewFormError"></div>

                <form class="review-form" id="reviewForm">
                    <div class="form-group">
                        <label for="reviewName"><?= h(content_text($content, 'review_name_label')) ?></label>
                        <input type="text" id="reviewName" name="name" placeholder="<?= h(content_text($content, 'review_name_placeholder')) ?>" maxlength="50" required>
                    </div>
                    <div class="form-group">
                        <label for="reviewPhone"><?= h(content_text($content, 'review_phone_label')) ?></label>
                        <input type="tel" id="reviewPhone" name="phone" placeholder="05xxxxxxxx" maxlength="12" required>
                    </div>
                    <div class="form-group">
                        <label for="reviewMessage"><?= h(content_text($content, 'review_message_label')) ?></label>
                        <textarea id="reviewMessage" name="message" placeholder="<?= h(content_text($content, 'review_message_placeholder')) ?>" maxlength="1000" required></textarea>
                    </div>
                    <div class="form-group">
                        <label><?= h(content_text($content, 'review_images_label')) ?></label>
                        <div class="review-photo-zone" id="reviewPhotoZone">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p><?= h(content_text($content, 'review_images_hint')) ?></p>
                        </div>
                        <input type="file" id="reviewPhotoInput" name="images[]" accept="image/*" multiple hidden>
                        <div class="review-photo-toolbar">
                            <span class="review-photo-count" id="reviewPhotoCount"></span>
                            <button type="button" class="review-clear-all-btn" id="reviewClearAllBtn">
                                <i class="fas fa-trash-alt"></i> <?= h(content_text($content, 'review_clear_images')) ?>
                            </button>
                        </div>
                        <div class="review-photo-previews" id="reviewPhotoPreviews"></div>
                    </div>

                    <button type="submit" class="btn-primary review-submit-btn" id="reviewSubmitBtn">
                        <i class="fas fa-paper-plane"></i> <?= h(content_text($content, 'review_submit_label')) ?>
                    </button>
                </form>
            </div>

            <div class="review-form-success" id="reviewFormSuccess">
                <i class="fas fa-check-circle"></i>
                <h3><?= h(content_text($content, 'review_success_title')) ?></h3>
                <p class="hint"><?= h(content_text($content, 'review_success_message')) ?></p>
            </div>
        </div>
    </div>

    <script src="/js/gallery.js?v=20260714-review-gallery"></script>
    <script>
        window.reviewConfig = {
            submitUrl: '/api/reviews',
            maxFileSize: <?= json_encode(10 * 1024 * 1024) ?>,
            maxFiles: 6,
            allowedTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        };
    </script>
    <script src="/js/reviews.js?v=20260714-multi-images"></script>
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
