<?php
declare(strict_types=1);

function load_env_file(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (($value[0] ?? '') === '"' && str_ends_with($value, '"')) {
            $value = stripcslashes(substr($value, 1, -1));
        } elseif (($value[0] ?? '') === "'" && str_ends_with($value, "'")) {
            $value = substr($value, 1, -1);
        }
        $values[$key] = $value;
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
    return $values;
}

$APP_ROOT = dirname(__DIR__);
$env = load_env_file($APP_ROOT . '/.env');

$config = [
    'APP_ROOT' => $APP_ROOT,
    'UPLOAD_DIR' => $APP_ROOT . '/uploads',
    'UPLOAD_URL' => '/uploads',
    'MAX_FILE_SIZE' => 10 * 1024 * 1024,
    'ALLOWED_TYPES' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ],
    'ALLOWED_EXTENSIONS' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    'ADMIN_USERNAME' => getenv('ADMIN_USERNAME') ?: 'admin',
    'ADMIN_PASSWORD' => getenv('ADMIN_PASSWORD') ?: 'admin123',
    'ADMIN_PASSWORD_HASH' => getenv('ADMIN_PASSWORD_HASH') ?: '',
    // Private owner account. It is authenticated separately and is never
    // persisted to, or exposed through, the administrators list.
    'OWNER_ADMIN_USERNAME' => getenv('OWNER_ADMIN_USERNAME') ?: 'yassin',
    'OWNER_ADMIN_PASSWORD_HASH' => getenv('OWNER_ADMIN_PASSWORD_HASH') ?: '$2y$12$ULhVxkaTJzNj4itYruR1Ue2l.ytWUj1Egq7YJlpCRWe8Idfa7XNJi',
    'SESSION_NAME' => 'ModernEraGallerySession',
    'SESSION_LIFETIME' => 3600,
    'SESSION_SECRET' => getenv('SESSION_SECRET') ?: 'change-this-secret-in-.env',
];

if (!is_dir($config['UPLOAD_DIR'])) {
    mkdir($config['UPLOAD_DIR'], 0755, true);
}
