<?php
// Prevent direct execution of view files without the application bootstrap.
if (!function_exists('h')) {
    $_SERVER['REQUEST_URI'] = '/admin/login';
    require dirname(__DIR__) . '/index.php';
    exit;
}
$siteLogoUrl = theme_versioned_url(content_media_url($content, 'site_logo_url', '/assets/logo-nasaq.png'));
$siteFaviconUrl = theme_versioned_url(content_media_url($content, 'site_favicon_url', '/assets/favicon.png'));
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
    <title>تسجيل الدخول - لوحة التحكم</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --danger: #e74c3c;
            --success: #27ae60;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 50%, var(--navy-light) 100%);
            color: var(--white);
            font-family: 'IBM Plex Sans Arabic', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .login-brand .logo-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--gold-dark), var(--gold));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.2rem;
            font-size: 1.8rem;
            color: var(--navy);
            box-shadow: 0 10px 40px rgba(246, 116, 31, 0.3);
        }

        .login-brand h1 {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.4rem;
        }

        .login-brand p {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .login-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(246, 116, 31, 0.15);
            border-radius: 12px;
            padding: 2.5rem;
            backdrop-filter: blur(10px);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.82rem;
            font-weight: 500;
            margin-bottom: 0.6rem;
            color: rgba(240, 248, 249, 0.8);
        }

        .form-input-wrapper {
            position: relative;
        }

        .form-input-wrapper i {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.9rem;
            transition: color 0.3s;
        }

        .form-input-wrapper input:focus ~ i,
        .form-input-wrapper input:focus + i {
            color: var(--gold);
        }

        .form-input {
            width: 100%;
            padding: 13px 42px 13px 14px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(246, 116, 31, 0.15);
            border-radius: 8px;
            color: var(--white);
            font-family: 'IBM Plex Sans Arabic', sans-serif;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-input::placeholder {
            color: rgba(122, 154, 158, 0.5);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--gold);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(246, 116, 31, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--gold-dark), var(--gold));
            color: var(--navy);
            border: none;
            border-radius: 8px;
            font-family: 'IBM Plex Sans Arabic', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(246, 116, 31, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: fadeIn 0.3s;
        }

        .alert-danger {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid rgba(231, 76, 60, 0.2);
            color: #e74c3c;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: var(--gold);
        }

        .password-toggle {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 0.85rem;
            padding: 4px;
            transition: color 0.3s;
        }

        .password-toggle:hover {
            color: var(--gold);
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 1.5rem;
            }
        }
    </style>
    <link rel="stylesheet" href="/css/premium-login.css?v=20260902-refined-owner">
</head>
<body class="site-login">
    <div class="login-wrapper">
        <div class="login-brand">
            <div class="logo-icon brand-login-logo">
                <img src="<?= h($siteLogoUrl) ?>" alt="<?= h(content_text($content, 'brand_title')) ?>">
            </div>
            <h1>لوحة التحكم</h1>
            <p><?= h(trim(content_text($content, 'brand_title') . ' ' . content_text($content, 'brand_tagline'))) ?></p>
        </div>

        <div class="login-card">
            <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?= h($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="/admin/login" autocomplete="off">
                <div class="form-group">
                    <label for="username">اسم المستخدم</label>
                    <div class="form-input-wrapper">
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-input" 
                            placeholder="أدخل اسم المستخدم"
                            value="<?= h($username) ?>"
                            required
                            autocomplete="username"
                        >
                        <i class="fas fa-user"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <div class="form-input-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="أدخل كلمة المرور"
                            required
                            autocomplete="current-password"
                        >
                        <i class="fas fa-lock" style="right:14px;left:auto;"></i>
                        <button type="button" class="password-toggle" onclick="togglePassword()" aria-label="إظهار/إخفاء كلمة المرور">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل الدخول
                </button>
            </form>
        </div>

        <a href="/" class="back-link">
            <i class="fas fa-arrow-right"></i> العودة إلى الموقع
        </a>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Auto-focus username on load
        document.getElementById('username').focus();
    </script>
</body>
</html>
