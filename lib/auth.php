<?php
declare(strict_types=1);

function auth_start_session(): void
{
    global $config;
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name($config['SESSION_NAME']);
    ini_set('session.gc_maxlifetime', (string)$config['SESSION_LIFETIME']);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime'=>$config['SESSION_LIFETIME'],
        'path'=>'/',
        'secure'=>$secure,
        'httponly'=>true,
        'samesite'=>'Strict',
    ]);
    session_start();
}

function auth_is_authenticated(): bool
{
    global $config;
    static $verifiedUser = null;
    if (($_SESSION['authenticated'] ?? false) !== true) return false;
    $username = (string)($_SESSION['username'] ?? '');
    if ($verifiedUser === $username) return true;
    if (strcasecmp($username, (string)$config['OWNER_ADMIN_USERNAME']) !== 0) {
        // A deleted admin loses access immediately, not when the session expires.
        $exists = false;
        foreach (admins_read_all() as $admin) {
            if (strcasecmp((string)($admin['username'] ?? ''), $username) === 0) { $exists = true; break; }
        }
        if (!$exists) {
            $_SESSION['authenticated'] = false;
            return false;
        }
    }
    $verifiedUser = $username;
    return true;
}

function auth_require(bool $api = false): void
{
    if (auth_is_authenticated()) return;
    if ($api || str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/api/')) {
        json_response(['success'=>false,'error'=>'غير مصرح.','redirect'=>'/admin/login'],401);
    }
    redirect_to('/admin/login');
}

function auth_login(string $username, string $password): array
{
    $attempts = (int)($_SESSION['login_attempts'] ?? 0);
    if ($attempts >= 5) {
        $last = (int)($_SESSION['last_attempt'] ?? 0);
        $elapsed = time() - $last;
        if ($elapsed < 300) {
            $remaining = (int)ceil((300-$elapsed)/60);
            return ['success'=>false,'error'=>"محاولات تسجيل دخول كثيرة. يرجى الانتظار {$remaining} دقيقة."];
        }
        $_SESSION['login_attempts'] = 0;
    }
    if (admins_verify_password($username,$password)) {
        session_regenerate_id(true);
        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['login_time'] = (int)floor(microtime(true)*1000);
        $_SESSION['ip_address'] = client_ip();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        unset($_SESSION['login_attempts'],$_SESSION['last_attempt']);
        return ['success'=>true,'message'=>'تم تسجيل الدخول بنجاح.'];
    }
    $_SESSION['login_attempts'] = ((int)($_SESSION['login_attempts'] ?? 0))+1;
    $_SESSION['last_attempt'] = time();
    return ['success'=>false,'error'=>'اسم المستخدم أو كلمة المرور غير صحيحة.','remaining_attempts'=>max(0,5-(int)$_SESSION['login_attempts'])];
}

function auth_logout(): void
{
    global $config;
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie($config['SESSION_NAME'],'',time()-42000,$p['path'],$p['domain'] ?? '',(bool)$p['secure'],(bool)$p['httponly']);
    }
    session_destroy();
}

function auth_is_owner_current(): bool
{
    global $config;
    if (!auth_is_authenticated()) return false;
    return strcasecmp((string)($_SESSION['username'] ?? ''), (string)$config['OWNER_ADMIN_USERNAME']) === 0;
}

function auth_current_user(): ?array
{
    if (!auth_is_authenticated()) return null;
    return [
        'username'=>$_SESSION['username'] ?? 'admin',
        'login_time'=>$_SESSION['login_time'] ?? (int)floor(microtime(true)*1000),
        'ip_address'=>$_SESSION['ip_address'] ?? '',
    ];
}


function fmana_is_authenticated(): bool
{
    return ($_SESSION['fmana_authenticated'] ?? false) === true;
}

function fmana_login(string $username, string $password): array
{
    global $config;
    $attempts = (int)($_SESSION['fmana_login_attempts'] ?? 0);
    if ($attempts >= 5) {
        $last = (int)($_SESSION['fmana_last_attempt'] ?? 0);
        $elapsed = time() - $last;
        if ($elapsed < 300) {
            $remaining = (int)ceil((300 - $elapsed) / 60);
            return ['success'=>false,'error'=>"محاولات كثيرة. حاول بعد {$remaining} دقيقة."];
        }
        $_SESSION['fmana_login_attempts'] = 0;
    }

    $expectedUser = (string)($config['OWNER_ADMIN_USERNAME'] ?? 'yassin');
    $hash = (string)($config['OWNER_ADMIN_PASSWORD_HASH'] ?? '');
    if (hash_equals($expectedUser, trim($username)) && $hash !== '' && password_verify($password, $hash)) {
        session_regenerate_id(true);
        $_SESSION['fmana_authenticated'] = true;
        $_SESSION['fmana_username'] = $expectedUser;
        $_SESSION['fmana_login_time'] = time();
        unset($_SESSION['fmana_login_attempts'], $_SESSION['fmana_last_attempt']);
        return ['success'=>true];
    }

    $_SESSION['fmana_login_attempts'] = $attempts + 1;
    $_SESSION['fmana_last_attempt'] = time();
    return ['success'=>false,'error'=>'اسم المستخدم أو كلمة المرور غير صحيحة.'];
}

function fmana_require(): void
{
    if (fmana_is_authenticated()) return;
    redirect_to('/fmana');
}

function fmana_logout(): void
{
    unset(
        $_SESSION['fmana_authenticated'],
        $_SESSION['fmana_username'],
        $_SESSION['fmana_login_time'],
        $_SESSION['fmana_login_attempts'],
        $_SESSION['fmana_last_attempt'],
        $_SESSION['fmana_csrf']
    );
}

function fmana_csrf_token(): string
{
    if (empty($_SESSION['fmana_csrf'])) {
        $_SESSION['fmana_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['fmana_csrf'];
}

function fmana_check_csrf(string $token): bool
{
    return $token !== '' && !empty($_SESSION['fmana_csrf']) && hash_equals((string)$_SESSION['fmana_csrf'], $token);
}
