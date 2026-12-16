<?php
declare(strict_types=1);

function analytics_file(): string { return backup_root() . '/data/analytics.json'; }
function analytics_read(): array
{
    return json_read_file(analytics_file(), ['total_views'=>0,'unique_visits'=>0,'clicks'=>0,'devices'=>['mobile'=>0,'desktop'=>0,'tablet'=>0],'pages'=>[],'days'=>[],'recent_clicks'=>[]]);
}
function analytics_write(array $data): void { json_write_file(analytics_file(), $data); }
function analytics_device(): string
{
    $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (preg_match('/ipad|tablet|kindle|silk/', $ua)) return 'tablet';
    if (preg_match('/iphone|ipod|android|mobile|windows phone/', $ua)) return 'mobile';
    return 'desktop';
}
function analytics_track_view(string $page): void
{
    $data = analytics_read();
    $day = date('Y-m-d');
    $device = analytics_device();
    $data['total_views'] = (int)($data['total_views'] ?? 0) + 1;
    $data['devices'][$device] = (int)($data['devices'][$device] ?? 0) + 1;
    $data['pages'][$page] = (int)($data['pages'][$page] ?? 0) + 1;
    $data['days'][$day]['views'] = (int)($data['days'][$day]['views'] ?? 0) + 1;
    $visitKey = 'analytics_visit_' . $day;
    if (empty($_SESSION[$visitKey])) { $_SESSION[$visitKey] = true; $data['unique_visits'] = (int)($data['unique_visits'] ?? 0) + 1; $data['days'][$day]['visits'] = (int)($data['days'][$day]['visits'] ?? 0) + 1; }
    if (count($data['days']) > 90) { ksort($data['days']); $data['days'] = array_slice($data['days'], -90, null, true); }
    analytics_write($data);
}
function analytics_track_click(string $target, string $page): void
{
    $target = u_substr(trim($target), 0, 160); $page = u_substr(trim($page), 0, 160);
    if ($target === '') return;
    $data = analytics_read();
    $data['clicks'] = (int)($data['clicks'] ?? 0) + 1;
    $data['recent_clicks'][] = ['target'=>$target,'page'=>$page,'time'=>time()];
    if (count($data['recent_clicks']) > 100) $data['recent_clicks'] = array_slice($data['recent_clicks'], -100);
    analytics_write($data);
}
function analytics_summary(): array
{
    $data = analytics_read();
    $devices = (array)($data['devices'] ?? []); $deviceTotal = max(1, array_sum(array_map('intval', $devices)));
    $percentages = [];
    foreach (['mobile','desktop','tablet'] as $key) $percentages[$key] = round(((int)($devices[$key] ?? 0) / $deviceTotal) * 100, 1);
    $days = (array)($data['days'] ?? []); ksort($days); $last7 = array_slice($days, -7, null, true);
    $recentClicks = array_reverse(array_slice((array)($data['recent_clicks'] ?? []), -8));
    return ['total_views'=>(int)($data['total_views'] ?? 0),'unique_visits'=>(int)($data['unique_visits'] ?? 0),'clicks'=>(int)($data['clicks'] ?? 0),'devices'=>$devices,'device_percentages'=>$percentages,'last7'=>$last7,'pages'=>(array)($data['pages'] ?? []),'recent_clicks'=>$recentClicks];
}
