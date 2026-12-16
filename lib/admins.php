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

    // The reserved owner is virtual and must never be written to admins.json.
    if (strcasecmp($config['ADMIN_USERNAME'], $config['OWNER_ADMIN_USERNAME']) === 0) {
        json_write_file($path, []);
        return;
    }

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
    global $config;
    $visibleAdmins = array_filter(admins_read_all(), fn($a) =>
        strcasecmp((string)($a['username'] ?? ''), $config['OWNER_ADMIN_USERNAME']) !== 0
    );
    return array_map(fn($a) => [
        'username' => (string)($a['username'] ?? ''),
        'createdAt' => $a['createdAt'] ?? 0,
        'permissions' => permissions_for_admin($a),
    ], array_values($visibleAdmins));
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
    global $config;
    if (hash_equals(strtolower($config['OWNER_ADMIN_USERNAME']), strtolower($username))) {
        return password_verify($password, $config['OWNER_ADMIN_PASSWORD_HASH']);
    }

    $admin = admins_find_by_username($username);
    if (!$admin) return false;
    $hash = (string)($admin['passwordHash'] ?? '');
    return $hash !== '' && password_verify($password, $hash);
}

function admins_create(?string $username, ?string $password, mixed $permissions = null): array
{
    global $config;
    $username = trim((string)$username);
    $password = (string)$password;
    if ($username === '' || $password === '') return ['success'=>false,'error'=>'اسم المستخدم وكلمة المرور مطلوبان.'];
    if (strcasecmp($username, $config['OWNER_ADMIN_USERNAME']) === 0) return ['success'=>false,'error'=>'اسم المستخدم محجوز.'];
    if (!preg_match('/^[a-zA-Z0-9_.\-]{3,30}$/', $username)) return ['success'=>false,'error'=>'اسم المستخدم يجب أن يكون 3-30 حرفًا (إنجليزي، أرقام، . _ -).'];
    if (strlen($password) < 6) return ['success'=>false,'error'=>'كلمة المرور يجب أن تكون 6 أحرف على الأقل.'];
    if (!permissions_sanitize($permissions)) return ['success'=>false,'error'=>'اختر صلاحية واحدة على الأقل للمشرف.'];
    $admins = admins_read_all();
    foreach ($admins as $admin) {
        if (strcasecmp((string)($admin['username'] ?? ''), $username) === 0) return ['success'=>false,'error'=>'اسم المستخدم مستخدم بالفعل.'];
    }
    $admins[] = [
        'username'=>$username,
        'passwordHash'=>password_hash($password, PASSWORD_BCRYPT),
        'permissions'=>permissions_sanitize($permissions),
        'createdAt'=>(int)floor(microtime(true)*1000),
    ];
    if (!admins_write_all($admins)) return ['success'=>false,'error'=>'فشل في حفظ حساب المشرف.'];
    return ['success'=>true,'username'=>$username];
}

function admins_remove(?string $username): array
{
    global $config;
    $username = (string)$username;
    if (strcasecmp($username, $config['OWNER_ADMIN_USERNAME']) === 0) return ['success'=>false,'error'=>'هذا الحساب محمي.'];
    $admins = admins_read_all();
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

function admins_set_permissions(?string $username, mixed $permissions): array
{
    global $config;
    $username = (string)$username;
    if (strcasecmp($username, $config['OWNER_ADMIN_USERNAME']) === 0) return ['success'=>false,'error'=>'هذا الحساب محمي.'];
    $clean = permissions_sanitize($permissions);
    if (!$clean) return ['success'=>false,'error'=>'اختر صلاحية واحدة على الأقل للمشرف.'];
    $admins = admins_read_all();
    $found = false;
    foreach ($admins as $i => $admin) {
        if (($admin['username'] ?? '') === $username) {
            $admins[$i]['permissions'] = $clean;
            $found = true;
            break;
        }
    }
    if (!$found) return ['success'=>false,'error'=>'المشرف غير موجود.'];
    if (!admins_write_all($admins)) return ['success'=>false,'error'=>'فشل في حفظ الصلاحيات.'];
    return ['success'=>true,'permissions'=>$clean];
}
