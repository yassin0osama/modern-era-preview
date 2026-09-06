<?php
if (!function_exists('h')) { http_response_code(403); exit; }
$csrf = racti_csrf_token();
$actions = racti_actions(100);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>RACTI — Admin Activity</title>
<style>
:root{--bg:#0b1020;--panel:#11182b;--panel2:#151e35;--line:#273352;--text:#edf2ff;--muted:#8995b2;--accent:#6ea8fe;--danger:#ff6678;--ok:#53d69a}
*{box-sizing:border-box}body{margin:0;background:linear-gradient(135deg,#080d19,#101a32);color:var(--text);font:14px system-ui,-apple-system,Segoe UI,Arial,sans-serif;min-height:100vh}
button,input{font:inherit}button{cursor:pointer}.top{height:68px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 22px;background:rgba(10,15,28,.88);backdrop-filter:blur(16px);position:sticky;top:0;z-index:3}
.brand{display:flex;gap:12px;align-items:center}.logo{width:40px;height:40px;border-radius:11px;background:linear-gradient(135deg,#6ea8fe,#8b7cff);display:grid;place-items:center;font-weight:900}.brand b{font-size:18px}.brand small{display:block;color:var(--muted);margin-top:1px}.top-actions{display:flex;gap:8px}.btn{border:1px solid var(--line);background:var(--panel2);color:var(--text);padding:9px 12px;border-radius:9px;text-decoration:none}.btn:hover{border-color:#49628f}.btn.primary{background:var(--accent);border-color:var(--accent);color:#07101f;font-weight:700}
.wrap{max-width:1250px;margin:0 auto;padding:28px 18px}.hero{display:flex;justify-content:space-between;gap:20px;align-items:end;margin-bottom:20px}.hero h1{margin:0 0 5px;font-size:28px}.hero p{margin:0;color:var(--muted)}.card{background:rgba(17,24,43,.86);border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:0 18px 60px rgba(0,0,0,.18)}.toolbar{padding:14px 16px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:10px;flex-wrap:wrap}.toolbar .count{color:var(--muted);margin-left:auto}.table{overflow:auto}.row{display:grid;grid-template-columns:190px 150px minmax(180px,1fr) minmax(220px,1.5fr) 150px;gap:12px;align-items:center;padding:13px 16px;border-bottom:1px solid rgba(39,51,82,.55);min-width:900px}.row:last-child{border-bottom:0}.head{color:var(--muted);font-size:12px;background:#0f172a;position:sticky;top:68px;z-index:2}.cell{min-width:0}.action{font-weight:700}.target,.details{direction:ltr;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.details{color:#c5d0e7}.meta{color:var(--muted);font-size:12px}.empty{text-align:center;padding:60px 20px;color:var(--muted)}.login{min-height:100vh;display:grid;place-items:center;padding:20px}.login-card{width:min(410px,100%);background:rgba(17,24,43,.92);border:1px solid var(--line);border-radius:18px;padding:28px;box-shadow:0 20px 70px rgba(0,0,0,.35)}.login-card .big{font-size:30px;font-weight:900}.login-card p{color:var(--muted);margin-top:4px}.login-card label{display:block;margin:15px 0 6px;color:#bcc8e1}.login-card input{width:100%;padding:12px;background:#0a1020;border:1px solid var(--line);border-radius:9px;color:white;direction:ltr;text-align:left;outline:none}.login-card input:focus{border-color:var(--accent)}.login-card button{width:100%;margin-top:18px}.error{background:#321822;color:#ffb9c1;border:1px solid #66313d;border-radius:8px;padding:10px;margin-top:12px}.pill{display:inline-flex;padding:4px 9px;border-radius:999px;background:rgba(110,168,254,.12);color:#a9caff;font-size:12px}
@media(max-width:800px){.wrap{padding:18px 10px}.hero{align-items:start;flex-direction:column}.hero h1{font-size:24px}.row{grid-template-columns:150px 130px 180px 220px 130px}}
</style>
</head>
<body>
<?php if (!racti_is_authenticated()): ?>
<div class="login"><div class="login-card">
  <div class="big">RACTI</div><p>Admin Activity — سجل إجراءات لوحة التحكم</p>
  <?php if (!empty($racti_error)): ?><div class="error"><?=h($racti_error)?></div><?php endif; ?>
  <form method="post" action="/racti">
    <label>اسم المستخدم</label><input name="username" autocomplete="username" required autofocus>
    <label>كلمة المرور</label><input name="password" type="password" autocomplete="current-password" required>
    <button class="btn primary" type="submit">دخول</button>
  </form>
</div></div>
<?php else: ?>
<header class="top"><div class="brand"><div class="logo">R</div><div><b>RACTI</b><small>Recent Admin Control Actions & Activity</small></div></div><div class="top-actions"><a class="btn" href="/admin/dashboard">لوحة التحكم</a><a class="btn" href="/fmana">FMANA</a><button class="btn" onclick="location.href='/racti/logout'">خروج</button></div></header>
<main class="wrap">
  <section class="hero"><div><h1>آخر إجراءات الأدمن</h1><p>سجل محفوظ لآخر العمليات الناجحة التي تمت من لوحة تحكم الموقع <span class="pill">آخر 100 عملية</span></p></div><button class="btn primary" onclick="location.reload()">↻ تحديث</button></section>
  <section class="card"><div class="toolbar"><strong>سجل النشاط</strong><span class="count"><?=h(count($actions))?> عملية معروضة</span></div>
  <?php if (!$actions): ?><div class="empty">لسه مفيش إجراءات مسجلة من لوحة التحكم.</div>
  <?php else: ?>
  <div class="table"><div class="row head"><div>التاريخ والوقت</div><div>الأدمن</div><div>الإجراء</div><div>التفاصيل / الهدف</div><div>IP</div></div>
  <?php foreach ($actions as $entry): ?>
    <div class="row">
      <div class="cell meta"><?=h(date('Y-m-d H:i:s', (int)($entry['timestamp'] ?? 0)))?></div>
      <div class="cell"><strong><?=h($entry['username'] ?? '')?></strong></div>
      <div class="cell action"><?=h($entry['action'] ?? '')?></div>
      <div class="cell"><div class="target" title="<?=h($entry['target'] ?? '')?>"><?=h($entry['target'] ?? '—')?></div><div class="details" title="<?=h($entry['details'] ?? '')?>"><?=h($entry['details'] ?? '')?></div></div>
      <div class="cell meta" dir="ltr"><?=h($entry['ip'] ?? '')?></div>
    </div>
  <?php endforeach; ?></div>
  <?php endif; ?></section>
</main>
<?php endif; ?>
</body></html>
