<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path === '/healthz') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => true, 'brand' => 'modern-era'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return true;
}

// Uploaded files can have Arabic names (e.g. Arabic service folders or a logo
// named in Arabic). The browser sends them URL-encoded, so decode before the
// file check, otherwise every such image falls through to a 404 page.
$decoded = rawurldecode($path);
if (str_contains($decoded, "\0") || str_contains($decoded, '..')) {
    http_response_code(400);
    return true;
}

// Only public folders are served as files. The PHP server ignores .htaccess,
// so without this list data/ (admins, reviews with phone numbers, stored
// backups), config/ and lib/ could be downloaded or run directly.
$publicTypes = [
    '/css/'     => ['css'],
    '/js/'      => ['js'],
    '/assets/'  => ['png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'svg'],
    '/uploads/' => ['png', 'jpg', 'jpeg', 'gif', 'webp'],
];
$file = __DIR__ . $decoded;
foreach ($publicTypes as $prefix => $extensions) {
    if (!str_starts_with($decoded, $prefix)) continue;
    $basename = basename($decoded);
    $extension = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
    if ($basename !== '' && $basename[0] !== '.' && in_array($extension, $extensions, true) && is_file($file)) {
        return false;
    }
    break;
}
require __DIR__ . '/index.php';
