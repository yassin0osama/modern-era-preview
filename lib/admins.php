<?php
declare(strict_types=1);

function admins_data_file(): string
{
    return dirname(__DIR__) . '/data/admins.json';
}

function admins_ensure_data_file(): void
{
    global $config;
    $path = admins_data_file();
    if (is_file($path)) return;
    $hash = $config['ADMIN_PASSWORD_HASH'];
    if ($hash === '') $hash = password_hash($config['ADMIN_PASSWORD'], PASSWORD_BCRYPT);
    json_write_file($path, [[
        'username' => $config['ADMIN_USERNAME'],
        'passwordHash' => $hash,
        'createdAt' => (int)floor(microtime(true) * 1000),
    ]]);
}

function admins_read_all(): array
{
    admins_ensure_data_file();
    return json_read_file(admins_data_file(), []);
}

function admins_write_all(array $admins): bool
{
    return json_write_file(admins_data_file(), array_values($admins));
}

function admins_list(): array
{
    return array_map(fn($a) => [
        'username' => (string)($a['username'] ?? ''),
        'createdAt' => $a['createdAt'] ?? 0,
    ], admins_read_all());
}

function admins_find_by_username(string $username): ?array
{
    foreach (admins_read_all() as $admin) {
        if (($admin['username'] ?? '') === $username) return $admin;
    }
    return null;
}

function admins_verify_password(string $username, string $password): bool
{
    $admin = admins_find_by_username($username);
    if (!$admin) return false;
    $hash = (string)($admin['passwordHash'] ?? '');
    return $hash !== '' && password_verify($password, $hash);
}

function admins_create(?string $username, ?string $password): array
{
    $username = trim((string)$username);
    $password = (string)$password;
    if ($username === '' || $password === '') return ['success'=>false,'error'=>'اسم المستخدم وكلمة المرور مطلوبان.'];
    if (!preg_match('/^[a-zA-Z0-9_.\-]{3,30}$/', $username)) return ['success'=>false,'error'=>'اسم المستخدم يجب أن يكون 3-30 حرفًا (إنجليزي، أرقام، . _ -).'];
    if (strlen($password) < 6) return ['success'=>false,'error'=>'كلمة المرور يجب أن تكون 6 أحرف على الأقل.'];
    $admins = admins_read_all();
    foreach ($admins as $admin) {
        if (strcasecmp((string)($admin['username'] ?? ''), $username) === 0) return ['success'=>false,'error'=>'اسم المستخدم مستخدم بالفعل.'];
    }
    $admins[] = [
        'username'=>$username,
        'passwordHash'=>password_hash($password, PASSWORD_BCRYPT),
        'createdAt'=>(int)floor(microtime(true)*1000),
    ];
    if (!admins_write_all($admins)) return ['success'=>false,'error'=>'فشل في حفظ حساب المشرف.'];
    return ['success'=>true,'username'=>$username];
}

function admins_remove(?string $username): array
{
    $username = (string)$username;
    $admins = admins_read_all();
    if (count($admins) <= 1) return ['success'=>false,'error'=>'لا يمكن حذف آخر مشرف في النظام.'];
    $found = false;
    $filtered = [];
    foreach ($admins as $admin) {
        if (($admin['username'] ?? '') === $username) { $found = true; continue; }
        $filtered[] = $admin;
    }
    if (!$found) return ['success'=>false,'error'=>'المشرف غير موجود.'];
    if (!admins_write_all($filtered)) return ['success'=>false,'error'=>'فشل في حذف المشرف.'];
    return ['success'=>true];
}
