<?php
declare(strict_types=1);

/**
 * Per-admin permissions.
 *
 * Each admin in data/admins.json may carry a "permissions" list. Admins
 * created before permissions existed have no list and keep full access, so
 * nobody is locked out after the update. The private owner account always
 * has every permission.
 */
function permissions_catalog(): array
{
    return [
        'stats'    => ['الإحصائيات', 'المشاهدات والزيارات والنقرات وأنواع الأجهزة', 'fa-chart-line'],
        'activity' => ['آخر النشاطات', 'سجل ما قام به المشرفون داخل لوحة التحكم', 'fa-clock-rotate-left'],
        'gallery'  => ['الصور والمجلدات', 'صور الواجهة ومن نحن والشركاء والمجلدات', 'fa-images'],
        'services' => ['الخدمات', 'إضافة وتعديل وحذف الخدمات وصورها', 'fa-concierge-bell'],
        'content'  => ['النصوص والألوان', 'نصوص الموقع والشعار وألوان الهوية وأحجام الخطوط', 'fa-pen-ruler'],
        'assets'   => ['ملفات Assets', 'رفع واستبدال ملفات الهوية', 'fa-photo-film'],
        'reviews'  => ['آراء العملاء', 'مراجعة وحذف وترجمة آراء العملاء', 'fa-comment-dots'],
        'backup'   => ['النسخ الاحتياطي', 'تنزيل واستعادة نسخة كاملة من الموقع', 'fa-box-archive'],
        'settings' => ['إعدادات الموقع', 'تفعيل أو إيقاف اللغة الإنجليزية', 'fa-sliders'],
        'admins'   => ['إدارة المشرفين', 'إضافة وحذف المشرفين وتحديد صلاحياتهم', 'fa-user-shield'],
    ];
}

function permissions_all(): array
{
    return array_keys(permissions_catalog());
}

function permissions_sanitize(mixed $permissions): array
{
    if (!is_array($permissions)) return [];
    $valid = permissions_all();
    $clean = [];
    foreach ($permissions as $permission) {
        $permission = (string)$permission;
        if (in_array($permission, $valid, true)) $clean[$permission] = true;
    }
    // Keep catalog order for stable display.
    return array_values(array_filter($valid, static fn(string $p): bool => isset($clean[$p])));
}

/** Permissions of a stored admin record (missing list = legacy full access). */
function permissions_for_admin(?array $admin): array
{
    if (!$admin) return [];
    if (!array_key_exists('permissions', $admin)) return permissions_all();
    return permissions_sanitize($admin['permissions']);
}

function auth_current_permissions(): array
{
    static $cache = null;
    if (!auth_is_authenticated()) return [];
    $username = (string)($_SESSION['username'] ?? '');
    if ($cache !== null && $cache[0] === $username) return $cache[1];
    if (auth_is_owner_current()) {
        $permissions = permissions_all();
    } else {
        $admin = null;
        foreach (admins_read_all() as $candidate) {
            if (strcasecmp((string)($candidate['username'] ?? ''), $username) === 0) { $admin = $candidate; break; }
        }
        $permissions = permissions_for_admin($admin);
    }
    $cache = [$username, $permissions];
    return $permissions;
}

/** True when the signed-in admin has at least one of the given permissions. */
function auth_can(string ...$permissions): bool
{
    $granted = auth_current_permissions();
    foreach ($permissions as $permission) {
        if (in_array($permission, $granted, true)) return true;
    }
    return false;
}

/** API guard: signed in, and holding at least one of the given permissions. */
function auth_require_permission(string ...$permissions): void
{
    auth_require(true);
    if (!auth_can(...$permissions)) {
        json_response(['success'=>false,'error'=>'ليس لديك صلاحية لتنفيذ هذا الإجراء. تواصل مع مدير الموقع.'], 403);
    }
}

/** Which permission manages a given uploads folder. */
function permissions_for_category(string $category): array
{
    if ($category === 'branding' || str_starts_with($category, 'branding/')) return ['content'];
    if (str_starts_with($category, 'services/')) return ['services', 'gallery'];
    return ['gallery'];
}

function auth_require_category_permission(string $category): void
{
    auth_require_permission(...permissions_for_category($category));
}
