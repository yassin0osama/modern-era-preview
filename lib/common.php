<?php
declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $payload, int $status = 200): never
{
    if (($payload['success'] ?? false) === true && !empty($GLOBALS['adminUndoToken']) && !isset($payload['undo'])) {
        $payload['undo'] = ['token'=>(string)$GLOBALS['adminUndoToken'],'expires_in'=>15];
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect_to(string $url, int $status = 302): never
{
    header('Location: ' . $url, true, $status);
    exit;
}

function render_view(string $view, array $variables = []): void
{
    extract($variables, EXTR_SKIP);
    // Owner tools keep their own neutral look; every other page follows the
    // identity colours chosen in the dashboard.
    $recolor = function_exists('theme_recolor_html') && !in_array($view, ['racti', 'fmana'], true);
    if ($recolor) ob_start();
    require dirname(__DIR__) . '/views/' . $view . '.php';
    if ($recolor) {
        $html = (string)ob_get_clean();
        $themeContent = content_get_all();
        echo theme_recolor_html(
            $html,
            theme_build_mapper(theme_current_palette($themeContent)),
            theme_palette_hash($themeContent)
        );
    }
}

function request_data(): array
{
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '{}', true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

function json_read_file(string $path, array $fallback = []): array
{
    if (!is_file($path)) {
        return $fallback;
    }
    $handle = fopen($path, 'rb');
    if (!$handle) {
        return $fallback;
    }
    try {
        flock($handle, LOCK_SH);
        $content = stream_get_contents($handle);
        flock($handle, LOCK_UN);
    } finally {
        fclose($handle);
    }
    $decoded = json_decode($content ?: '', true);
    return is_array($decoded) ? $decoded : $fallback;
}

function json_write_file(string $path, array $data): bool
{
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
    $ok = file_put_contents($tmp, $json, LOCK_EX) !== false;
    if (!$ok) {
        @unlink($tmp);
        return false;
    }
    $ok = @rename($tmp, $path);
    if (!$ok) {
        @unlink($tmp);
    }
    return $ok;
}

function u_chars(string $value): array
{
    return preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
}

function u_strlen(string $value): int
{
    return count(u_chars($value));
}

function u_substr(string $value, int $start, ?int $length = null): string
{
    $chars = u_chars($value);
    return implode('', array_slice($chars, $start, $length));
}

function arabic_digits(string $value): string
{
    return strtr($value, [
        '0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤',
        '5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩',
    ]);
}

function format_date_ar(int|float|string|null $milliseconds, bool $withTime = false): string
{
    $ms = is_numeric($milliseconds) ? (float)$milliseconds : 0;
    $timestamp = $ms > 100000000000 ? (int)floor($ms / 1000) : (int)$ms;
    if ($timestamp <= 0) {
        return '';
    }
    $date = date('j/n/Y', $timestamp);
    if ($withTime) {
        $hour = (int)date('G', $timestamp);
        $suffix = $hour >= 12 ? 'م' : 'ص';
        $hour12 = $hour % 12 ?: 12;
        $date .= '، ' . $hour12 . ':' . date('i:s', $timestamp) . ' ' . $suffix;
    }
    return arabic_digits($date);
}

function first_unicode_char(string $value): string
{
    return u_substr(trim($value), 0, 1);
}

function find_category_stat(array $stats, string $category): ?array
{
    foreach ($stats as $stat) {
        if (($stat['category'] ?? null) === $category) {
            return $stat;
        }
    }
    return null;
}

function client_ip(): string
{
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($forwarded !== '') {
        return trim(explode(',', $forwarded)[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function normalize_uploaded_files(string $field): array
{
    if (!isset($_FILES[$field])) {
        return [];
    }
    $f = $_FILES[$field];
    if (!is_array($f['name'])) {
        return [[
            'originalname' => (string)$f['name'],
            'path' => (string)$f['tmp_name'],
            'size' => (int)$f['size'],
            'mimetype' => (string)$f['type'],
            'error' => (int)$f['error'],
        ]];
    }
    $files = [];
    foreach ($f['name'] as $i => $name) {
        $files[] = [
            'originalname' => (string)$name,
            'path' => (string)($f['tmp_name'][$i] ?? ''),
            'size' => (int)($f['size'][$i] ?? 0),
            'mimetype' => (string)($f['type'][$i] ?? ''),
            'error' => (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE),
        ];
    }
    return $files;
}

function remove_tree(string $path): bool
{
    if (!file_exists($path)) {
        return true;
    }
    if (is_file($path) || is_link($path)) {
        return @unlink($path);
    }
    $items = scandir($path);
    if ($items === false) {
        return false;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        if (!remove_tree($path . DIRECTORY_SEPARATOR . $item)) return false;
    }
    return @rmdir($path);
}

/**
 * Empties a directory but keeps the directory itself. On Render, data/,
 * uploads/ and assets/ are symlinks to the persistent disk: removing the
 * directory would delete the link and send every later write to the
 * temporary container filesystem, losing it on the next restart.
 */
function clear_directory_contents(string $dir): void
{
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') continue;
        remove_tree($dir . DIRECTORY_SEPARATOR . $item);
    }
}
