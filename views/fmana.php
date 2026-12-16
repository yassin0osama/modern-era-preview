<?php
if (!function_exists('h')) { http_response_code(403); exit; }
$csrf = fmana_csrf_token();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>FMANA — File Manager</title>
<style>
:root{--bg:#0b1020;--panel:#11182b;--panel2:#151e35;--line:#273352;--text:#edf2ff;--muted:#8995b2;--accent:#6ea8fe;--danger:#ff6678;--ok:#53d69a}
*{box-sizing:border-box}body{margin:0;background:linear-gradient(135deg,#080d19,#101a32);color:var(--text);font:14px system-ui,-apple-system,Segoe UI,Arial,sans-serif;height:100vh;overflow:hidden}
button,input,textarea{font:inherit}button{cursor:pointer}.top{height:64px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 18px;background:rgba(10,15,28,.85);backdrop-filter:blur(16px)}
.brand{display:flex;gap:12px;align-items:center}.logo{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#6ea8fe,#8b7cff);display:grid;place-items:center;font-weight:900}.brand b{font-size:17px}.brand small{display:block;color:var(--muted);margin-top:1px}.top-actions{display:flex;gap:8px}.btn{border:1px solid var(--line);background:var(--panel2);color:var(--text);padding:9px 12px;border-radius:9px}.btn:hover{border-color:#49628f}.btn.primary{background:var(--accent);border-color:var(--accent);color:#07101f;font-weight:700}.btn.danger{color:#ffdce1;border-color:#6d2936}.layout{height:calc(100vh - 64px);display:grid;grid-template-columns:280px 1fr}.sidebar{border-left:1px solid var(--line);background:rgba(11,16,32,.7);padding:14px;overflow:auto}.root-title{color:var(--muted);font-size:12px;margin:5px 8px 10px}.tree{display:flex;flex-direction:column;gap:4px}.tree button{border:0;background:transparent;color:#cbd5ee;text-align:right;padding:9px 10px;border-radius:8px}.tree button:hover,.tree button.active{background:#19233d;color:white}.main{min-width:0;display:flex;flex-direction:column}.bar{padding:13px 16px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:8px;flex-wrap:wrap}.crumb{flex:1;min-width:220px;color:#b9c5df;direction:ltr;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.table{overflow:auto;flex:1}.row{display:grid;grid-template-columns:minmax(260px,1fr) 130px 190px 150px;align-items:center;border-bottom:1px solid rgba(39,51,82,.55);padding:11px 16px;gap:10px}.head{color:var(--muted);font-size:12px;position:sticky;top:0;background:#0f172a;z-index:2}.name{display:flex;align-items:center;gap:10px;min-width:0}.icon{width:30px;text-align:center;font-size:18px}.name span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;direction:ltr;text-align:left}.folder{color:#ffd66e}.code{color:#6ea8fe}.muted{color:var(--muted)}.actions{display:flex;justify-content:flex-end;gap:5px}.actions button{padding:6px 8px;font-size:12px}.editor{position:fixed;inset:64px 0 0;background:#0a1020;display:none;z-index:5}.editor.open{display:grid;grid-template-rows:48px 1fr 48px}.editor-head,.editor-foot{border-bottom:1px solid var(--line);display:flex;align-items:center;gap:10px;padding:8px 12px}.editor-foot{border-top:1px solid var(--line);border-bottom:0;justify-content:space-between}.editor-title{direction:ltr;text-align:left;flex:1;color:#c9d4ee}.editor textarea{width:100%;height:100%;resize:none;border:0;outline:0;background:#080d18;color:#dfe8ff;padding:18px;font:13px ui-monospace,SFMono-Regular,Consolas,monospace;line-height:1.65;direction:ltr;text-align:left;tab-size:4}.modal{position:fixed;inset:0;background:rgba(0,0,0,.65);display:none;place-items:center;z-index:10}.modal.open{display:grid}.card{width:min(440px,92vw);background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:18px}.card h3{margin:0 0 14px}.card label{display:block;color:#bac6df;font-size:12px;margin:10px 0 6px}.card input,.card textarea{width:100%;background:#0a1020;border:1px solid var(--line);border-radius:8px;color:white;padding:10px;direction:ltr;text-align:left}.msg{min-height:20px;color:var(--muted);margin-top:8px}.login{height:100vh;display:grid;place-items:center;padding:20px}.login-card{width:min(400px,100%);background:rgba(17,24,43,.9);border:1px solid var(--line);border-radius:18px;padding:28px;box-shadow:0 20px 70px rgba(0,0,0,.35)}.login-card .big{font-size:28px;font-weight:900;margin-bottom:4px}.login-card p{color:var(--muted);margin-top:0}.login-card label{display:block;margin:15px 0 6px;color:#bcc8e1}.login-card input{width:100%;padding:12px;background:#0a1020;border:1px solid var(--line);border-radius:9px;color:white;direction:ltr;text-align:left;outline:none}.login-card input:focus{border-color:var(--accent)}.login-card button{width:100%;margin-top:18px}.error{background:#321822;color:#ffb9c1;border:1px solid #66313d;border-radius:8px;padding:10px}.empty{padding:40px;text-align:center;color:var(--muted)}@media(max-width:800px){.layout{grid-template-columns:1fr}.sidebar{display:none}.row{grid-template-columns:minmax(220px,1fr) 90px 130px}.row>:nth-child(4){display:none}}
</style>
</head>
<body>
<?php if (!fmana_is_authenticated()): ?>
<div class="login">
  <div class="login-card">
    <div class="big">FMANA</div><p>Private File Manager</p>
    <?php if (!empty($fmana_error)): ?><div class="error"><?=h($fmana_error)?></div><?php endif; ?>
    <form method="post" action="/fmana">
      <label>اسم المستخدم</label><input name="username" autocomplete="username" required autofocus>
      <label>كلمة المرور</label><input name="password" type="password" autocomplete="current-password" required>
      <button class="btn primary" type="submit">دخول</button>
    </form>
  </div>
</div>
<?php else: ?>
<header class="top">
 <div class="brand"><div class="logo">F</div><div><b>FMANA</b><small>Full hosting file manager</small></div></div>
 <div class="top-actions"><button class="btn" onclick="downloadWholeSite()">تنزيل الموقع ZIP</button><button class="btn" onclick="newFolder()">مجلد جديد</button><button class="btn" onclick="newFile()">ملف جديد</button><button class="btn primary" onclick="uploadFiles()">رفع ملفات</button><button class="btn danger" onclick="location.href='/fmana/logout'">خروج</button></div>
</header>
<div class="layout">
 <aside class="sidebar"><div class="root-title">HOSTING ROOT / HTDOCS</div><div class="tree"><button class="active" id="rootBtn" onclick="go('')">📁 /htdocs</button></div></aside>
 <main class="main">
  <div class="bar"><div class="crumb" id="crumb">/htdocs</div><button class="btn" onclick="refresh()">↻ تحديث</button></div>
  <div class="table">
   <div class="row head"><div>الاسم</div><div>الحجم</div><div>آخر تعديل</div><div>إجراءات</div></div>
   <div id="list"></div>
  </div>
 </main>
</div>
<div class="editor" id="editor">
 <div class="editor-head"><button class="btn" onclick="closeEditor()">إغلاق</button><div class="editor-title" id="editorTitle"></div><button class="btn primary" onclick="saveEditor()">حفظ</button></div>
 <textarea id="code"></textarea>
 <div class="editor-foot"><span class="muted" id="editorStatus">جاهز</span><span class="muted">Ctrl/Cmd + S للحفظ</span></div>
</div>
<div class="modal" id="modal"><div class="card"><h3 id="modalTitle"></h3><div id="modalBody"></div><div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px"><button class="btn" onclick="closeModal()">إلغاء</button><button class="btn primary" id="modalOk">إنشاء</button></div></div></div>
<input type="file" id="uploadInput" multiple hidden>
<script>
const CSRF=<?=json_encode($csrf)?>;
let currentPath='', editingPath='';
const $=id=>document.getElementById(id);
function esc(s){return String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]))}
function fmtSize(n){if(n===null)return '—';let u=['B','KB','MB','GB'];let i=0;while(n>=1024&&i<3){n/=1024;i++}return n.toFixed(i?1:0)+' '+u[i]}
function fmtDate(ts){return new Date(ts*1000).toLocaleString('ar-SA')}
function icon(i,t){if(t==='folder')return '📁'; if(i==='code')return '💻'; if(i==='html')return '🌐'; if(i==='css')return '🎨'; if(i==='js')return '🟨'; if(i==='image')return '🖼️'; if(i==='archive')return '📦'; if(i==='pdf')return '📕'; return '📄'}
async function api(action, opts={}){opts.headers=opts.headers||{};opts.headers['X-FMANA-CSRF']=CSRF;let r=await fetch('/fmana/api/'+action,opts);let d=await r.json().catch(()=>({success:false,error:'استجابة غير صالحة'}));if(!r.ok||!d.success)throw Error(d.error||'حدث خطأ');return d}
async function refresh(){try{let d=await api('list?path='+encodeURIComponent(currentPath));$('crumb').textContent='/htdocs'+(currentPath?'/'+currentPath:'');$('list').innerHTML=d.items.length?d.items.map(x=>{const p=encodeURIComponent(x.path),n=encodeURIComponent(x.name);return `<div class="row"><div class="name" ondblclick="${x.type==='folder'?`go(decodeURIComponent('${p}'))`:`openFile(decodeURIComponent('${p}'))`}"><div class="icon ${x.type==='folder'?'folder':''}">${icon(x.icon,x.type)}</div><span title="${esc(x.path)}">${esc(x.name)}</span></div><div class="muted">${fmtSize(x.size)}</div><div class="muted">${fmtDate(x.modified)}</div><div class="actions">${x.type==='text'?`<button class="btn" onclick="openFile(decodeURIComponent('${p}'))">تحرير</button>`:`<button class="btn" onclick="downloadFile(decodeURIComponent('${p}'))">تحميل</button>`}<button class="btn" onclick="renameItem(decodeURIComponent('${p}'),decodeURIComponent('${n}'))">تسمية</button><button class="btn danger" onclick="deleteItem(decodeURIComponent('${p}'),decodeURIComponent('${n}'))">حذف</button></div></div>`}).join(''):'<div class="empty">المجلد فارغ</div>'}catch(e){alert(e.message)}}

function go(p){currentPath=p;refresh()}
async function openFile(p){try{let d=await api('read?path='+encodeURIComponent(p));editingPath=p;$('editorTitle').textContent='/htdocs/'+p;$('code').value=d.content;$('editorStatus').textContent='Loaded · '+fmtSize(d.size);$('editor').classList.add('open');}catch(e){alert(e.message)}}
async function saveEditor(){try{let d=await api('write',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({path:editingPath,content:$('code').value})});$('editorStatus').textContent='تم الحفظ ✓';setTimeout(()=>refresh(),400)}catch(e){alert(e.message)}}
function closeEditor(){$('editor').classList.remove('open')}
$('code').addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key==='s'){e.preventDefault();saveEditor()}});
function downloadFile(p){location.href='/fmana/api/download?path='+encodeURIComponent(p)+'&csrf='+encodeURIComponent(CSRF)}
function downloadWholeSite(){location.href='/fmana/api/download-site-zip?csrf='+encodeURIComponent(CSRF)}
function uploadFiles(){$('uploadInput').click()}
$('uploadInput').addEventListener('change',async()=>{if(!$('uploadInput').files.length)return;let fd=new FormData();for(let f of $('uploadInput').files)fd.append('files[]',f);fd.append('path',currentPath);fd.append('csrf',CSRF);try{let d=await api('upload',{method:'POST',body:fd});alert('تم رفع '+d.uploaded+' ملف');refresh()}catch(e){alert(e.message)}$('uploadInput').value=''})

function modal(title,body,ok){$('modalTitle').textContent=title;$('modalBody').innerHTML=body;$('modal').classList.add('open');$('modalOk').onclick=ok}
function closeModal(){$('modal').classList.remove('open')}
function newFolder(){modal('مجلد جديد','<label>المسار</label><input id="modalPath" placeholder="مثال: assets/new-folder">',async()=>{try{await api('mkdir',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({path:$('modalPath').value})});closeModal();refresh()}catch(e){alert(e.message)}})}
function newFile(){modal('ملف جديد','<label>المسار</label><input id="modalPath" placeholder="مثال: test.php"><label>المحتوى (اختياري)</label><textarea id="modalContent" rows="7"></textarea>',async()=>{try{await api('create',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({path:$('modalPath').value,content:$('modalContent').value||''})});closeModal();refresh()}catch(e){alert(e.message)}})}
function renameItem(p,n){modal('إعادة تسمية','<label>المسار الجديد</label><input id="modalPath" value="'+esc(p)+'">',async()=>{try{await api('rename',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({old_path:p,new_path:$('modalPath').value})});closeModal();refresh()}catch(e){alert(e.message)}})}
function deleteItem(p,n){if(!confirm('حذف '+n+' نهائيًا؟'))return;api('delete',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({path:p})}).then(()=>refresh()).catch(e=>alert(e.message))}
refresh();
</script>
<?php endif; ?>
</body>
</html>
