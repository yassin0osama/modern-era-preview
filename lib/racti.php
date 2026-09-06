<?php
declare(strict_types=1);

function racti_data_file(): string
{
    global $config;
    return $config['APP_ROOT'] . '/data/admin-actions.json';
}

function racti_read_actions(): array
{
    $data = json_read_file(racti_data_file(), []);
    if (!array_is_list($data)) return [];
    return $data;
}

function racti_log_action(string $action, string $target = '', string $details = ''): void
{
    $user = auth_current_user();
    if (!$user) return;

    $actions = racti_read_actions();
    $actions[] = [
        'id' => bin2hex(random_bytes(8)),
        'timestamp' => time(),
        'username' => (string)($user['username'] ?? 'admin'),
        'action' => $action,
        'target' => $target,
        'details' => $details,
        'ip' => client_ip(),
    ];

    // Keep the audit file compact while retaining the latest 500 actions.
    if (count($actions) > 500) {
        $actions = array_slice($actions, -500);
    }
    json_write_file(racti_data_file(), $actions);
}

function racti_actions(int $limit = 100): array
{
    $actions = racti_read_actions();
    usort($actions, static fn(array $a, array $b): int => ((int)($b['timestamp'] ?? 0)) <=> ((int)($a['timestamp'] ?? 0)));
    return array_slice($actions, 0, max(1, min($limit, 500)));
}

function racti_is_authenticated(): bool
{
    return ($_SESSION['racti_authenticated'] ?? false) === true;
}

function racti_login(string $username, string $password): array
{
    global $config;
    $attempts = (int)($_SESSION['racti_login_attempts'] ?? 0);
    if ($attempts >= 5) {
        $last = (int)($_SESSION['racti_last_attempt'] ?? 0);
        $elapsed = time() - $last;
        if ($elapsed < 300) {
            $remaining = (int)ceil((300 - $elapsed) / 60);
            return ['success'=>false,'error'=>"محاولات كثيرة. حاول بعد {$remaining} دقيقة."];
        }
        $_SESSION['racti_login_attempts'] = 0;
        $attempts = 0;
    }

    $expectedUser = (string)($config['OWNER_ADMIN_USERNAME'] ?? 'yassin');
    $hash = (string)($config['OWNER_ADMIN_PASSWORD_HASH'] ?? '');
    if (hash_equals($expectedUser, trim($username)) && $hash !== '' && password_verify($password, $hash)) {
        session_regenerate_id(true);
        $_SESSION['racti_authenticated'] = true;
        $_SESSION['racti_username'] = $expectedUser;
        $_SESSION['racti_login_time'] = time();
        unset($_SESSION['racti_login_attempts'], $_SESSION['racti_last_attempt']);
        return ['success'=>true];
    }

    $_SESSION['racti_login_attempts'] = $attempts + 1;
    $_SESSION['racti_last_attempt'] = time();
    return ['success'=>false,'error'=>'اسم المستخدم أو كلمة المرور غير صحيحة.'];
}

function racti_logout(): void
{
    unset(
        $_SESSION['racti_authenticated'],
        $_SESSION['racti_username'],
        $_SESSION['racti_login_time'],
        $_SESSION['racti_login_attempts'],
        $_SESSION['racti_last_attempt'],
        $_SESSION['racti_csrf']
    );
}

function racti_csrf_token(): string
{
    if (empty($_SESSION['racti_csrf'])) {
        $_SESSION['racti_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['racti_csrf'];
}

function racti_check_csrf(string $token): bool
{
    return $token !== '' && !empty($_SESSION['racti_csrf']) && hash_equals((string)$_SESSION['racti_csrf'], $token);
}
