<?php
// Prevent direct execution of view files without the application bootstrap.
if (!function_exists('h')) {
    $_SERVER['REQUEST_URI'] = '/';
    require dirname(__DIR__) . '/index.php';
    exit;
}
$siteFaviconUrl = theme_versioned_url(content_media_url($content, 'site_favicon_url', '/assets/favicon.png'));
$language = content_current_language();
$isEnglish = $language === 'en';
?>
<!DOCTYPE html>
<html lang="<?= h($language) ?>" dir="<?= $isEnglish ? 'ltr' : 'rtl' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="shortcut icon" href="<?= h($siteFaviconUrl) ?>">
    <link rel="apple-touch-icon" href="<?= h($siteFaviconUrl) ?>">
    <title><?= h(content_text($content, 'not_found_title')) ?> - <?= h(content_text($content, 'brand_title')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --gold: #f6741f; --navy: #251867; --cream: #d8cbe7; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: var(--navy);
            color: #efebf8;
            font-family: 'IBM Plex Sans Arabic', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 2rem;
        }
        h1 { font-size: 5rem; color: var(--gold); margin-bottom: 1rem; }
        p { color: rgba(240,248,249,0.7); margin-bottom: 2rem; }
        a {
            display: inline-block;
            background: linear-gradient(135deg, #d95a18, var(--gold));
            color: var(--navy);
            text-decoration: none;
            font-weight: 700;
            padding: 12px 32px;
            border-radius: 4px;
        }
    </style>
    <link rel="stylesheet" href="/css/premium-not-found.css?v=20260715">
    <?php $siteCustomizationCss = content_site_customization_css($content); if ($siteCustomizationCss !== ''): ?>
    <style id="site-admin-customization">
<?= $siteCustomizationCss ?>
    </style>
    <?php endif; ?>
</head>
<body class="site-not-found">
    <div>
        <h1>404</h1>
        <p><?= h(content_text($content, 'not_found_message')) ?></p>
        <a href="/"><?= h(content_text($content, 'not_found_back')) ?></a>
    </div>
</body>
</html>
