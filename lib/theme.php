<?php
declare(strict_types=1);

/*
 * Identity recolouring.
 *
 * The site was first built for another brand, so its stylesheets, inline
 * <style> blocks and the dashboard contain hundreds of hard-coded purple and
 * orange values. Rather than chasing every selector, every colour in the old
 * purple family is mapped onto the identity colours chosen in the dashboard
 * (main / dark / text-soft), and every colour in the old orange family is
 * mapped onto the accent colours. Neutral colours (white, black, greys,
 * success/error colours) are left untouched.
 *
 * Exact palette colours map exactly to their dashboard counterpart; shades
 * in between are interpolated by lightness, so tints and shadows keep their
 * relationship to the new palette.
 */

function theme_legacy_palette(): array
{
    // The original palette every stylesheet was written against.
    return [
        'theme_dark' => '#170c35',
        'theme_main' => '#1e1558',
        'theme_secondary' => '#392283',
        'theme_secondary_alt' => '#462e8b',
        'theme_accent' => '#ec6c25',
        'theme_accent_soft' => '#f08a45',
        'theme_text' => '#eeeeef',
        'theme_text_soft' => '#b4afc9',
        'theme_card' => '#251b68',
        'theme_card_alt' => '#2d2178',
    ];
}

function theme_current_palette(?array $content = null): array
{
    $content = $content ?? content_get_all();
    $palette = [];
    foreach (theme_legacy_palette() as $key => $_) {
        $palette[$key] = content_safe_theme_color($content, $key);
    }
    return $palette;
}

function theme_palette_hash(?array $content = null): string
{
    return substr(md5(json_encode(theme_current_palette($content)) . '|v3'), 0, 10);
}

function theme_is_legacy(array $palette): bool
{
    foreach (theme_legacy_palette() as $key => $hex) {
        if (strtolower($palette[$key] ?? '') !== $hex) return false;
    }
    return true;
}

function theme_hex_to_rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function theme_rgb_to_hsl(array $rgb): array
{
    [$r, $g, $b] = [$rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255];
    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    if ($max === $min) return [0.0, 0.0, $l];
    $d = $max - $min;
    $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
    if ($max === $r) $h = ($g - $b) / $d + ($g < $b ? 6 : 0);
    elseif ($max === $g) $h = ($b - $r) / $d + 2;
    else $h = ($r - $g) / $d + 4;
    return [$h * 60, $s, $l];
}

function theme_hsl_to_rgb(array $hsl): array
{
    [$h, $s, $l] = $hsl;
    $h = fmod(fmod($h, 360) + 360, 360) / 360;
    $s = max(0, min(1, $s));
    $l = max(0, min(1, $l));
    if ($s == 0) {
        $v = (int)round($l * 255);
        return [$v, $v, $v];
    }
    $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
    $p = 2 * $l - $q;
    $conv = static function (float $t) use ($p, $q): float {
        if ($t < 0) $t += 1;
        if ($t > 1) $t -= 1;
        if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
        if ($t < 1 / 2) return $q;
        if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;
        return $p;
    };
    return [
        (int)round($conv($h + 1 / 3) * 255),
        (int)round($conv($h) * 255),
        (int)round($conv($h - 1 / 3) * 255),
    ];
}

function theme_hue_delta(float $from, float $to): float
{
    $d = fmod($to - $from + 540, 360) - 180;
    return $d;
}

/** Piecewise-linear interpolation over sorted [x => y] anchor pairs. */
function theme_interpolate(array $anchors, float $x): float
{
    usort($anchors, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
    if ($x <= $anchors[0][0]) return $anchors[0][1];
    for ($i = 1, $n = count($anchors); $i < $n; $i++) {
        [$x1, $y1] = $anchors[$i];
        [$x0, $y0] = $anchors[$i - 1];
        if ($x <= $x1) {
            if ($x1 == $x0) return $y1;
            return $y0 + ($y1 - $y0) * (($x - $x0) / ($x1 - $x0));
        }
    }
    return $anchors[count($anchors) - 1][1];
}

/** Builds the colour mapper for the current palette. Returns null when nothing changes. */
function theme_build_mapper(array $palette): ?Closure
{
    if (theme_is_legacy($palette)) return null;
    $legacy = theme_legacy_palette();

    $exact = [];
    foreach ($legacy as $key => $hex) $exact[$hex] = strtolower($palette[$key]);

    $hsl = static fn(string $hex): array => theme_rgb_to_hsl(theme_hex_to_rgb($hex));
    $L = [];
    $N = [];
    foreach ($legacy as $key => $hex) {
        $L[$key] = $hsl($hex);
        $N[$key] = $hsl($palette[$key]);
    }

    // Purple family anchors: dark → main → card → secondary → text-soft → text.
    $purpleKeys = ['theme_dark', 'theme_main', 'theme_card', 'theme_secondary', 'theme_text_soft', 'theme_text'];
    $purpleLight = [[0.0, 0.0], [1.0, 1.0]];
    foreach ($purpleKeys as $key) $purpleLight[] = [$L[$key][2], $N[$key][2]];
    // Keep the mapping monotonic so lighter stays lighter.
    usort($purpleLight, static fn($a, $b) => $a[0] <=> $b[0]);
    for ($i = 1; $i < count($purpleLight); $i++) {
        if ($purpleLight[$i][1] < $purpleLight[$i - 1][1]) $purpleLight[$i][1] = $purpleLight[$i - 1][1];
    }
    $mainHueShift = theme_hue_delta($L['theme_main'][0], $N['theme_main'][0]);
    $softHueShift = $N['theme_text_soft'][1] > 0.04
        ? theme_hue_delta($L['theme_text_soft'][0], $N['theme_text_soft'][0])
        : $mainHueShift;
    $mainSatRatio = $L['theme_main'][1] > 0 ? $N['theme_main'][1] / $L['theme_main'][1] : 1;
    $softSatRatio = $L['theme_text_soft'][1] > 0 ? $N['theme_text_soft'][1] / $L['theme_text_soft'][1] : 1;
    $mainL = $L['theme_main'][2];
    $softL = $L['theme_text_soft'][2];

    // Orange family anchors: accent and accent-soft.
    $orangeLight = [[0.0, 0.0], [1.0, 1.0],
        [$L['theme_accent'][2], $N['theme_accent'][2]],
        [$L['theme_accent_soft'][2], $N['theme_accent_soft'][2]]];
    usort($orangeLight, static fn($a, $b) => $a[0] <=> $b[0]);
    for ($i = 1; $i < count($orangeLight); $i++) {
        if ($orangeLight[$i][1] < $orangeLight[$i - 1][1]) $orangeLight[$i][1] = $orangeLight[$i - 1][1];
    }
    $accentHueShift = theme_hue_delta($L['theme_accent'][0], $N['theme_accent'][0]);
    $accentSatRatio = $L['theme_accent'][1] > 0 ? $N['theme_accent'][1] / $L['theme_accent'][1] : 1;

    $cache = [];
    return static function (int $r, int $g, int $b) use (
        &$cache, $exact, $purpleLight, $mainHueShift, $softHueShift, $mainSatRatio, $softSatRatio,
        $mainL, $softL, $orangeLight, $accentHueShift, $accentSatRatio
    ): array {
        $key = $r . ',' . $g . ',' . $b;
        if (isset($cache[$key])) return $cache[$key];
        $hex = sprintf('#%02x%02x%02x', $r, $g, $b);
        if (isset($exact[$hex])) return $cache[$key] = theme_hex_to_rgb($exact[$hex]);

        [$h, $s, $l] = theme_rgb_to_hsl([$r, $g, $b]);
        $out = [$r, $g, $b];
        if ($s >= 0.12 && $h >= 225 && $h <= 300 && $l > 0.02 && $l < 0.985) {
            // Old indigo / violet / lavender family.
            $t = $softL > $mainL ? max(0, min(1, ($l - $mainL) / ($softL - $mainL))) : 0;
            $hueShift = $mainHueShift + ($softHueShift - $mainHueShift) * $t;
            $satRatio = $mainSatRatio + ($softSatRatio - $mainSatRatio) * $t;
            $out = theme_hsl_to_rgb([$h + $hueShift, min(1, $s * $satRatio), theme_interpolate($purpleLight, $l)]);
        } elseif ($s >= 0.35 && $h >= 8 && $h <= 45 && $l > 0.15 && $l < 0.97) {
            // Old orange family (including the old gold accent).
            $out = theme_hsl_to_rgb([$h + $accentHueShift, min(1, $s * $accentSatRatio), theme_interpolate($orangeLight, $l)]);
        }
        return $cache[$key] = $out;
    };
}

/** Rewrites every colour literal inside a chunk of CSS. */
function theme_recolor_css(string $css, ?Closure $mapper): string
{
    if ($mapper === null || $css === '') return $css;

    // rgb()/rgba() with comma or space syntax.
    $css = preg_replace_callback(
        '/\brgba?\(\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*(?:([,\/])\s*([0-9.]+%?)\s*)?\)/i',
        static function (array $m) use ($mapper): string {
            [$r, $g, $b] = $mapper(min(255, (int)$m[1]), min(255, (int)$m[2]), min(255, (int)$m[3]));
            if (isset($m[5]) && $m[5] !== '') return "rgba($r,$g,$b,{$m[5]})";
            return "rgb($r,$g,$b)";
        },
        $css
    ) ?? $css;

    // #rgb, #rrggbb and #rrggbbaa. The look-behind avoids ids like "#fff-box"
    // and URL fragments are not affected because they never sit in CSS values.
    $css = preg_replace_callback(
        '/(?<![\w&])#([0-9a-f]{8}|[0-9a-f]{6}|[0-9a-f]{3})(?![\w-])/i',
        static function (array $m) use ($mapper): string {
            $hex = $m[1];
            $alpha = '';
            if (strlen($hex) === 8) {
                $alpha = substr($hex, 6, 2);
                $hex = substr($hex, 0, 6);
            }
            [$r, $g, $b] = $mapper(...theme_hex_to_rgb($hex));
            return sprintf('#%02x%02x%02x', $r, $g, $b) . $alpha;
        },
        $css
    ) ?? $css;

    return $css;
}

/** Recolours <style> blocks and style="" attributes of a rendered page. */
function theme_recolor_html(string $html, ?Closure $mapper, string $hash): string
{
    // Stylesheets from /css/ are served recoloured through /theme-css/.
    $html = preg_replace_callback(
        '#href="/css/([a-z0-9\-]+)\.css(?:\?[^"]*)?"#i',
        static fn(array $m): string => 'href="/theme-css/' . $m[1] . '.css?t=' . $hash . '"',
        $html
    ) ?? $html;

    if ($mapper === null) return $html;

    $html = preg_replace_callback(
        '#(<style\b[^>]*>)(.*?)(</style>)#is',
        static fn(array $m): string => $m[1] . theme_recolor_css($m[2], $mapper) . $m[3],
        $html
    ) ?? $html;

    $html = preg_replace_callback(
        '#(\sstyle=")([^"]*)(")#i',
        static fn(array $m): string => $m[1] . theme_recolor_css($m[2], $mapper) . $m[3],
        $html
    ) ?? $html;

    return $html;
}

/** Serves /theme-css/<name>.css: a stylesheet from /css recoloured to the identity. */
function theme_serve_stylesheet(string $name): never
{
    global $config;
    $file = (string)$config['APP_ROOT'] . '/css/' . $name . '.css';
    if (!preg_match('/^[a-z0-9\-]+$/i', $name) || !is_file($file)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not found';
        exit;
    }
    $content = content_get_all();
    $palette = theme_current_palette($content);
    $etag = '"' . md5($name . filemtime($file) . filesize($file) . theme_palette_hash($content)) . '"';
    header('Content-Type: text/css; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    header('ETag: ' . $etag);
    if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);
        exit;
    }
    echo theme_recolor_css((string)file_get_contents($file), theme_build_mapper($palette));
    exit;
}

/** Adds ?v=<mtime> to a local media URL so a replaced logo is never served from cache. */
function theme_versioned_url(string $url): string
{
    global $config;
    $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
    if ($path === '' || (!str_starts_with($path, '/assets/') && !str_starts_with($path, '/uploads/'))) return $url;
    $file = (string)$config['APP_ROOT'] . rawurldecode($path);
    if (!is_file($file)) return $url;
    return $path . '?v=' . (string)filemtime($file);
}
