<?php
require dirname(__DIR__) . '/inc/lib.php';
start();
date_default_timezone_set('Asia/Baghdad');
header('X-Robots-Tag: noindex, nofollow');
$pdo=db(); $cats=cfg('cats'); $a=isset($_GET['a'])?$_GET['a']:'ov'; $msg=''; $err='';
$ST=['new'=>'جديدة','review'=>'قيد المعالجة','done'=>'منتهية'];
$MS=['new'=>'جديد','review'=>'قيد التدقيق','approved'=>'مقبول','rejected'=>'مرفوض']; $MSC=['new'=>'new','review'=>'review','approved'=>'done','rejected'=>'draft'];

function ic($n){
  $p=['home'=>'<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>','news'=>'<path d="M4 5h13a2 2 0 0 1 2 2v12H6a2 2 0 0 1-2-2zM19 9h1a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1M8 9h7M8 13h7"/>','inbox'=>'<path d="M3 13l3-8h12l3 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zM3 13h5l1 3h6l1-3h5"/>','link'=>'<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>','key'=>'<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>','plus'=>'<path d="M12 5v14M5 12h14"/>','upload'=>'<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>','eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>','heart'=>'<path d="M12 21s-8-5.3-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.7-8 11-8 11z"/>','out'=>'<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l-5-5 5-5M5 12h11"/>','globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>'];
  return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">'.(isset($p[$n])?$p[$n]:'').'</svg>';
}
function a_css(){ return <<<'CSS'
:root{--bg:#F2F6F5;--surface:#fff;--surface-2:#E8F0EE;--ink:#0D2230;--muted:#4D626B;--line:#D2DDDA;--primary:#0A5C55;--on-primary:#fff;--deep:#0B2433;--gold-bright:#D8B05A;--gold-soft:#F4EBD3;--blue:#1F63A8;--ok:#17794A;--warn:#9A5B00;--bad:#B3261E;--ok-soft:#DDF1E6;--warn-soft:#FBEBD0;--bad-soft:#F8DEDB;--info-soft:#DCE9F7;--shadow:0 1px 2px rgba(13,34,48,.06),0 10px 28px rgba(13,34,48,.08);--f-display:'Reem Kufi','IBM Plex Sans Arabic',system-ui,sans-serif;--f-body:'IBM Plex Sans Arabic','Segoe UI',Tahoma,system-ui,sans-serif;color-scheme:light}
@media (prefers-color-scheme:dark){:root{--bg:#08141B;--surface:#0F202A;--surface-2:#162E3A;--ink:#E4EDEF;--muted:#9CB1B9;--line:#223A46;--primary:#3DB6A4;--on-primary:#06201C;--deep:#050F15;--gold-bright:#D8B05A;--gold-soft:#2A2312;--blue:#78B0EA;--ok:#4CC38A;--warn:#E3A33C;--bad:#F28B82;--ok-soft:#12301F;--warn-soft:#33260E;--bad-soft:#3A1916;--info-soft:#14304B;--shadow:0 1px 2px rgba(0,0,0,.4),0 10px 28px rgba(0,0,0,.35);color-scheme:dark}}
*{box-sizing:border-box}[hidden]{display:none!important}
body{background:var(--bg);color:var(--ink);font-family:var(--f-body);font-size:16px;line-height:1.75;margin:0}
h1,h2,h3{font-family:var(--f-display);font-weight:700;line-height:1.35;margin:0}p{margin:0}a{color:inherit}
button,input,select,textarea{font:inherit;color:inherit}button{cursor:pointer}
:focus-visible{outline:3px solid var(--gold-bright);outline-offset:2px;border-radius:6px}
.wrap{max-width:1180px;margin-inline:auto;padding-inline:16px}.num{font-variant-numeric:tabular-nums}
.hdr{position:sticky;top:0;z-index:50;background:var(--surface);border-bottom:1px solid var(--line)}
.hdr-in{display:flex;align-items:center;gap:16px;min-height:64px}
.brand{display:flex;flex-direction:column;text-decoration:none;min-width:0}.brand b{font-family:var(--f-display);font-size:18px;line-height:1.2}.brand small{color:var(--muted);font-size:12px}
.actions{display:flex;gap:8px;align-items:center;margin-inline-start:auto}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:1px solid transparent;border-radius:10px;padding:10px 18px;font-weight:600;font-size:15px;text-decoration:none;background:var(--primary);color:var(--on-primary);white-space:nowrap;transition:filter .15s}
.btn:hover{filter:brightness(1.1)}.btn.ghost{background:transparent;color:var(--ink);border-color:var(--line)}.btn.ghost:hover{background:var(--surface-2);filter:none}
.btn.danger{background:transparent;color:var(--bad);border-color:var(--bad)}.btn.sm{padding:6px 12px;font-size:13.5px;border-radius:8px}
svg.ic{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex:none}
.dash{padding-block:24px 56px}.dash-g{display:grid;grid-template-columns:230px minmax(0,1fr);gap:24px;align-items:start}
.side{position:sticky;top:84px;background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:10px;display:grid;gap:2px}
.side a{display:flex;gap:10px;align-items:center;text-decoration:none;padding:10px 12px;border-radius:9px;font-weight:500;font-size:15px}
.side a:hover{background:var(--surface-2)}.side a[aria-current="true"]{background:var(--primary);color:var(--on-primary)}
.badge{margin-inline-start:auto;background:var(--gold-bright);color:#1B1405;border-radius:999px;font-size:12px;padding:0 8px;font-weight:700}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:22px}
.kpi{background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:16px 18px}.kpi b{font-family:var(--f-display);font-size:34px;line-height:1.2;display:block}.kpi span{color:var(--muted);font-size:14px}
.rows{display:grid;gap:10px}
.row{display:grid;grid-template-columns:64px minmax(0,1fr) auto;gap:14px;align-items:center;background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:10px 14px}
.row.nothumb{grid-template-columns:minmax(0,1fr) auto}.row .th{width:64px;height:48px;border-radius:8px;object-fit:cover;background:var(--surface-2)}
.row b{display:block;font-size:15.5px;line-height:1.5;overflow:hidden;text-overflow:ellipsis}.row small{color:var(--muted);font-size:13px}
.acts{display:flex;gap:6px;flex-wrap:wrap;align-items:center}.acts form{margin:0}
.pill{display:inline-block;font-size:12.5px;font-weight:700;padding:1px 10px;border-radius:999px}
.pill.new{background:var(--info-soft);color:var(--blue)}.pill.review,.pill.draft{background:var(--warn-soft);color:var(--warn)}.pill.done,.pill.pub{background:var(--ok-soft);color:var(--ok)}
.formp,.panel{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:20px;margin-bottom:18px}.formp{border:2px solid var(--primary)}
.formp h3,.panel h3{font-size:20px;margin-bottom:14px}
.fgrid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.fld{display:flex;flex-direction:column;gap:5px;min-width:0}.fld.w2{grid-column:1/-1}
label{font-size:14px;font-weight:600}
input,select,textarea{width:100%;background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:10px 12px;min-height:44px}
textarea{min-height:120px;resize:vertical;line-height:1.7}
input:focus,select:focus,textarea:focus{border-color:var(--primary);outline:2px solid color-mix(in srgb,var(--primary) 35%,transparent);outline-offset:0}
.empty{border:2px dashed var(--line);border-radius:14px;padding:28px;text-align:center;color:var(--muted)}
.sub-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}.sub-head h2{font-size:22px}
.note{font-size:13px;color:var(--muted);background:var(--surface-2);border-radius:10px;padding:10px 12px}
.flash{border-radius:12px;padding:12px 16px;margin-bottom:16px;font-weight:600}.flash.ok{background:var(--ok-soft);color:var(--ok)}.flash.er{background:var(--bad-soft);color:var(--bad)}
.inbox-item{background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:14px 16px;display:grid;gap:8px}
.inbox-item .hd{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.inbox-item .bd{white-space:pre-wrap;font-size:15px}
.inbox-item .kv{display:flex;gap:16px;flex-wrap:wrap;font-size:13.5px;color:var(--muted)}
.seg{display:inline-flex;background:var(--surface-2);border-radius:10px;padding:4px;gap:4px;margin-bottom:18px;flex-wrap:wrap}
.seg a{padding:6px 16px;border-radius:8px;font-weight:600;font-size:14.5px;text-decoration:none}.seg a[aria-current="true"]{background:var(--surface);box-shadow:0 1px 3px rgba(0,0,0,.15)}
.pg{display:flex;gap:6px;flex-wrap:wrap;margin-top:14px}.pg a,.pg span{padding:5px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);text-decoration:none}.pg span{background:var(--primary);color:var(--on-primary)}
.login{max-width:420px;margin:72px auto}.login .panel{display:grid;gap:14px}
.tr{display:grid;grid-template-columns:1fr 1.6fr;gap:8px}
@media (max-width:1020px){.dash-g{grid-template-columns:1fr}.side{position:sticky;top:65px;z-index:40;display:flex;overflow-x:auto;gap:4px;scrollbar-width:none}.side a{white-space:nowrap}}
@media (max-width:600px){.fgrid{grid-template-columns:1fr}.row{grid-template-columns:52px minmax(0,1fr)}.row .acts{grid-column:1/-1}.row.nothumb{grid-template-columns:minmax(0,1fr)}.brand small{display:none}.tr{grid-template-columns:1fr}}
CSS;
}
function a_head($t,$bare=false){
  echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><link rel="manifest" href="/admin/manifest.webmanifest"><link rel="apple-touch-icon" href="/icon-192.png"><meta name="theme-color" content="#0d172b"><title>'.e($t).' | لوحة التحكم</title><script>if("serviceWorker" in navigator)addEventListener("load",function(){navigator.serviceWorker.register("/admin/sw.js").catch(function(){})})</script>';
  echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Reem+Kufi:wght@500;600;700&display=swap"><style>'.a_css().'</style></head><body>';
  if($bare) echo '<header class="hdr"><div class="wrap hdr-in"><span class="brand"><b>لوحة التحكم</b><small>مؤسسة درع الوطن</small></span></div></header>';
}
function a_top($cur,$badge=0){
  echo '<header class="hdr"><div class="wrap hdr-in"><a class="brand" href="index.php"><b>لوحة التحكم</b><small>مؤسسة درع الوطن في العراق</small></a><div class="actions"><a class="btn ghost sm" href="../index.html" target="_blank">'.ic('globe').' عرض الموقع</a>';
  echo '<form method="post" action="index.php?a=logout" style="margin:0">'.csrf_field().'<button class="btn ghost sm">'.ic('out').' خروج</button></form></div></div></header>';
  $tabs=[['ov','home','نظرة عامة'],['news','news','الأخبار'],['inbox','inbox','الوارد'],['members','inbox','طلبات الانتماء'],['links','link','الروابط والتواصل'],['pw','key','كلمة المرور']];
  $map=['edit'=>'news','import'=>'news','member'=>'members'];
  $c=isset($map[$cur])?$map[$cur]:$cur;
  echo '<main class="wrap dash"><div class="dash-g"><nav class="side" aria-label="أقسام لوحة التحكم">';
  foreach($tabs as $t) echo '<a href="index.php?a='.$t[0].'"'.($c===$t[0]?' aria-current="true"':'').'>'.ic($t[1]).$t[2].($t[0]==='inbox'&&$badge?'<span class="badge">'.(int)$badge.'</span>':'').($t[0]==='members'&&($nm=newmem())?'<span class="badge">'.$nm.'</span>':'').'</a>';
  echo '</nav><section>';
}
function a_foot($bare=false){ echo $bare?'</body></html>':'</section></div></main></body></html>'; }
function flash($m,$e=''){ if($m) echo '<div class="flash ok" role="status">'.e($m).'</div>'; if($e) echo '<div class="flash er" role="alert">'.e($e).'</div>'; }
// حفظ ملف الأخبار: في Supabase Storage عند توفر المفتاح (دائم)، وإلا محلياً كما كان
function store_media($tmp,$n,$mime,&$er){
  if(sb_key()){ if(!sb_put('wattan-media',$n,$tmp,$mime)){ $er='تعذر حفظ الملف في التخزين الدائم'; return false; } return sb_media_url($n); }
  $dir=dirname(__DIR__).'/uploads'; if(!is_dir($dir)) mkdir($dir,0755,true);
  if(!move_uploaded_file($tmp,$dir.'/'.$n)){ $er='تعذر حفظ الملف على الخادم'; return false; }
  return $n;
}
function save_image($f,&$er){
  if(empty($f)||$f['error']===UPLOAD_ERR_NO_FILE) return null;
  if($f['error']!==UPLOAD_ERR_OK||$f['size']>3*1024*1024){ $er='تعذر رفع الصورة أو حجمها أكبر من 3MB'; return false; }
  $i=@getimagesize($f['tmp_name']); $map=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
  if(!$i||!isset($map[$i[2]])){ $er='صيغة الصورة غير مدعومة (JPG/PNG/WEBP فقط)'; return false; }
  $n=bin2hex(random_bytes(8)).'.'.$map[$i[2]];
  return store_media($f['tmp_name'],$n,image_type_to_mime_type($i[2]),$er);
}
function save_video($f,&$er){
  if(empty($f)||$f['error']===UPLOAD_ERR_NO_FILE) return null;
  if($f['error']!==UPLOAD_ERR_OK||$f['size']>25*1024*1024){ $er='تعذر رفع الفيديو أو حجمه أكبر من 25MB'; return false; }
  $mime=function_exists('finfo_open')?finfo_file(finfo_open(FILEINFO_MIME_TYPE),$f['tmp_name']):'';
  $map=['video/mp4'=>'mp4','video/webm'=>'webm'];
  if(!isset($map[$mime])){ $er='صيغة الفيديو غير مدعومة (MP4 أو WebM فقط)'; return false; }
  $n=bin2hex(random_bytes(8)).'.'.$map[$mime];
  return store_media($f['tmp_name'],$n,$mime,$er);
}
function del_image($n){
  $pre=sb_media_url('');
  if($n && strpos($n,$pre)===0){ if(sb_key()) sb_del('wattan-media',substr($n,strlen($pre))); return; }
  if($n && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|mp4|webm)$/',$n)){ $p=dirname(__DIR__).'/uploads/'.$n; if(is_file($p)) @unlink($p); } }
function newmem(){ return (int)db()->query("SELECT COUNT(*) AS c FROM wattan_members WHERE status='new'")->fetch()['c']; }
function wa_num($p){ $d=preg_replace('/\D/','',$p); if(strpos($p,'+')===0) return $d; if(strpos($d,'00')===0) return substr($d,2); if($d!==''&&$d[0]==='0') return '964'.substr($d,1); return $d; }
function newmsgs(){ return (int)db()->query("SELECT COUNT(*) AS c FROM wattan_messages WHERE status='new'")->fetch()['c']; }

// ---------- الإعداد الأول وتسجيل الدخول ----------
// تعيين كلمة المرور الأولى من متغير البيئة ADMIN_PASSWORD (يُستعمل فقط إذا لم تُعيَّن كلمة مرور بعد)
$envpw=getenv('ADMIN_PASSWORD');
if(!getset('pw') && $envpw!==false && strlen($envpw)>=10) setset('pw',password_hash($envpw,PASSWORD_DEFAULT));
$hash=getset('pw');
if(!$hash){
  if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
    $k=isset($_POST['key'])?$_POST['key']:''; $p1=isset($_POST['p1'])?$_POST['p1']:''; $p2=isset($_POST['p2'])?$_POST['p2']:'';
    if(!hash_equals((string)cfg('setup_key'),(string)$k)) $err='مفتاح الإعداد غير صحيح';
    elseif(strlen($p1)<10) $err='كلمة المرور يجب ألا تقل عن 10 أحرف';
    elseif($p1!==$p2) $err='كلمتا المرور غير متطابقتين';
    else { setset('pw',password_hash($p1,PASSWORD_DEFAULT)); header('Location: index.php'); exit; }
  }
  a_head('الإعداد الأول',true); echo '<div class="wrap"><div class="login"><form class="panel" method="post"><h1 style="font-size:26px">الإعداد الأول</h1><p style="color:var(--muted)">أدخل مفتاح الإعداد ثم اختر كلمة مرور.</p>';
  flash('',$err);
  echo csrf_field().'<div class="fld"><label>مفتاح الإعداد</label><input name="key" dir="ltr" required></div><div class="fld"><label>كلمة المرور الجديدة</label><input type="password" name="p1" dir="ltr" required></div><div class="fld"><label>تأكيد كلمة المرور</label><input type="password" name="p2" dir="ltr" required></div><button class="btn">حفظ</button></form></div></div>'; a_foot(true); exit;
}
if(!empty($_SESSION['ok']) && !hash_equals(hash('sha256',(string)$hash),(string)($_SESSION['ph']??''))) $_SESSION=[];
if($a==='login' || empty($_SESSION['ok'])){
  if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
    $fn=(int)getset('fail_n'); $ft=(int)getset('fail_t');
    if($fn>=5 && time()-$ft<900) $err='محاولات كثيرة. حاول بعد 15 دقيقة.';
    else {
      $u=isset($_POST['u'])?$_POST['u']:''; $p=isset($_POST['p'])?$_POST['p']:'';
      if(hash_equals((string)cfg('admin_user'),(string)$u) && password_verify($p,$hash)){
        setset('fail_n',0); session_regenerate_id(true); $_SESSION['ok']=1; $_SESSION['ph']=hash('sha256',$hash); header('Location: index.php'); exit;
      }
      setset('fail_n',(time()-$ft<900)?$fn+1:1); setset('fail_t',time()); $err='بيانات الدخول غير صحيحة';
    }
  }
  a_head('تسجيل الدخول',true); echo '<div class="wrap"><div class="login"><form class="panel" method="post" action="index.php?a=login"><h1 style="font-size:26px">دخول لوحة التحكم</h1><p style="color:var(--muted)">أدخل بيانات الإدارة.</p>';
  flash('',$err);
  echo csrf_field().'<div class="fld"><label>اسم المستخدم</label><input name="u" autocomplete="username" dir="ltr" required></div><div class="fld"><label>كلمة المرور</label><input type="password" name="p" autocomplete="current-password" dir="ltr" required></div><button class="btn">دخول</button></form></div></div>'; a_foot(true); exit;
}

// ---------- إجراءات (POST) ----------
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok()){ http_response_code(400); exit('طلب غير صالح'); }
  if($a==='logout'){ $_SESSION=[]; session_destroy(); header('Location: index.php'); exit; }
  if($a==='delete'){
    $id=(int)$_POST['id']; $r=$pdo->prepare('SELECT image,video FROM wattan_news WHERE id=?'); $r->execute([$id]); $row=$r->fetch();
    if($row){ del_image($row['image']); del_image($row['video']); }
    $pdo->prepare('DELETE FROM wattan_news WHERE id=?')->execute([$id]); $pdo->prepare('DELETE FROM wattan_likes WHERE nid=?')->execute([$id]); $pdo->prepare('DELETE FROM wattan_seen WHERE nid=?')->execute([$id]);
    header('Location: index.php?a=news&m=deleted'); exit;
  }
  if($a==='save'){
    $id=(int)$_POST['id']; $title=trim($_POST['title']); $cat=$_POST['category']; $date=$_POST['published_at'];
    $sum=trim($_POST['summary']); $con=trim($_POST['content']); $loc=trim($_POST['location']); $st=(int)(!empty($_POST['status']));
    $old=null; $oldv=null; if($id){ $r=$pdo->prepare('SELECT image,video FROM wattan_news WHERE id=?'); $r->execute([$id]); $o=$r->fetch(); $old=$o?$o['image']:null; $oldv=$o?$o['video']:null; }
    if($title===''||$con==='') $err='العنوان والنص مطلوبان';
    elseif(!isset($cats[$cat])) $err='القسم غير صحيح';
    elseif(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) $err='التاريخ غير صحيح';
    else {
      $img=save_image(isset($_FILES['image'])?$_FILES['image']:null,$err);
      $vid=($img!==false)?save_video(isset($_FILES['video'])?$_FILES['video']:null,$err):false;
      if($img!==false && $vid===false) del_image($img);
      if($img!==false && $vid!==false){
        $keep=$old; if($img){ del_image($old); $keep=$img; } elseif(!empty($_POST['rm_img'])){ del_image($old); $keep=null; }
        $keepv=$oldv; if($vid){ del_image($oldv); $keepv=$vid; } elseif(!empty($_POST['rm_vid'])){ del_image($oldv); $keepv=null; }
        $views=max(0,min(999999999,(int)(isset($_POST['views'])?$_POST['views']:0))); $likes=max(0,min(999999999,(int)(isset($_POST['likes'])?$_POST['likes']:0))); $shares=max(0,min(999999999,(int)(isset($_POST['shares'])?$_POST['shares']:0)));
        if($id){
          $rc=$pdo->prepare('SELECT COUNT(*) AS c FROM wattan_likes WHERE nid=?'); $rc->execute([$id]); $extra=$likes-(int)$rc->fetch()['c'];
          $pdo->prepare('UPDATE wattan_news SET title=?,category=?,summary=?,content=?,image=?,video=?,location=?,published_at=?,status=?,views=?,likes_extra=?,shares=? WHERE id=?')->execute([$title,$cat,$sum,$con,$keep,$keepv,$loc,$date,$st,$views,$extra,$shares,$id]);
        } else $pdo->prepare('INSERT INTO wattan_news(title,category,summary,content,image,video,location,published_at,status,views,likes_extra,shares) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$title,$cat,$sum,$con,$keep,$keepv,$loc,$date,$st,$views,$likes,$shares]);
        header('Location: index.php?a=news&m=saved'); exit;
      }
    }
    $a='edit'; $_GET['id']=$id;
  }
  if($a==='import'){
    $f=isset($_FILES['csv'])?$_FILES['csv']:null; $labels=array_flip($cats);
    if(!$f||$f['error']!==UPLOAD_ERR_OK) $err='اختر ملف CSV صالحاً';
    else {
      $h=fopen($f['tmp_name'],'r'); $first=true; $n=0; $bad=0;
      $ins=$pdo->prepare('INSERT INTO wattan_news(title,category,summary,content,location,published_at,status) VALUES(?,?,?,?,?,?,1)');
      $pdo->beginTransaction();
      while(($r=fgetcsv($h,0,',','"','\\'))!==false && $n<2000){
        if($first){ $first=false; $r[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$r[0]); if(trim($r[0])==='title') continue; }
        if(count($r)<5){ $bad++; continue; }
        $cat=trim($r[1]); if(isset($labels[$cat])) $cat=$labels[$cat];
        $d=trim($r[2]);
        if(trim($r[0])===''||!isset($cats[$cat])||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)){ $bad++; continue; }
        $ins->execute([trim($r[0]),$cat,trim($r[3]),trim($r[4]),isset($r[5])?trim($r[5]):'',$d]); $n++;
      }
      $pdo->commit(); fclose($h); $msg="تم استيراد $n خبر".($bad?" (تم تجاهل $bad صفاً غير صالح)":'');
    }
  }
  if($a==='pw'){
    $cur=$_POST['cur']; $p1=$_POST['p1']; $p2=$_POST['p2'];
    if(!password_verify($cur,getset('pw'))) $err='كلمة المرور الحالية غير صحيحة';
    elseif(strlen($p1)<10) $err='كلمة المرور الجديدة يجب ألا تقل عن 10 أحرف';
    elseif($p1!==$p2) $err='كلمتا المرور غير متطابقتين';
    else { $nh=password_hash($p1,PASSWORD_DEFAULT); setset('pw',$nh); $_SESSION['ph']=hash('sha256',$nh); $msg='تم تغيير كلمة المرور'; }
  }
  if($a==='mstat'){
    $id=(int)$_POST['id']; $st=isset($_POST['s'])?$_POST['s']:'';
    if(isset($MS[$st])) $pdo->prepare('UPDATE wattan_members SET status=? WHERE id=?')->execute([$st,$id]);
    header('Location: index.php?a=member&id='.$id); exit;
  }
  if($a==='mdel'){
    $id=(int)$_POST['id']; $r=$pdo->prepare('SELECT files FROM wattan_members WHERE id=?'); $r->execute([$id]); $row=$r->fetch();
    if($row){ foreach((array)json_decode($row['files'],true) as $pp) if(sb_key()) sb_del('wattan-members',$pp); $pdo->prepare('DELETE FROM wattan_members WHERE id=?')->execute([$id]); }
    header('Location: index.php?a=members'); exit;
  }
  if($a==='msgstat'){
    $id=(int)$_POST['id']; $s=isset($_POST['s'])?$_POST['s']:'';
    if(isset($ST[$s])) $pdo->prepare('UPDATE wattan_messages SET status=? WHERE id=?')->execute([$s,$id]);
    header('Location: index.php?a=inbox&f='.urlencode(isset($_POST['f'])?$_POST['f']:'')); exit;
  }
  if($a==='msgdel'){
    $pdo->prepare('DELETE FROM wattan_messages WHERE id=?')->execute([(int)$_POST['id']]);
    header('Location: index.php?a=inbox&f='.urlencode(isset($_POST['f'])?$_POST['f']:'')); exit;
  }
  if($a==='links'){
    $bad=false;
    foreach(['fb','x','ig','tg'] as $k){ $v=trim((string)$_POST['c_'.$k]); if($v!=='' && !safe_url($v)){ $err='رابط '.contact_keys()[$k].' غير صالح (يجب أن يبدأ بـ https://)'; $bad=true; } }
    $links=[];
    $t=isset($_POST['lt'])?(array)$_POST['lt']:[]; $u=isset($_POST['lu'])?(array)$_POST['lu']:[];
    foreach($t as $i=>$title){ $title=cut(trim((string)$title),80); $url=trim((string)(isset($u[$i])?$u[$i]:'')); if($title===''&&$url==='') continue;
      if($title===''||!safe_url($url)){ $err='كل رابط رسمي يحتاج عنواناً ورابطاً صحيحاً يبدأ بـ https://'; $bad=true; break; }
      $links[]=['t'=>$title,'u'=>$url]; }
    if(!$bad){
      foreach(contact_keys() as $k=>$_) setset('c_'.$k,cut(trim((string)$_POST['c_'.$k]),300));
      setset('links',json_encode(array_slice($links,0,12),JSON_UNESCAPED_UNICODE)); $msg='تم حفظ بيانات التواصل والروابط';
    }
  }
}

// ---------- الصفحات ----------
if($a==='edit'){
  $id=isset($_GET['id'])?(int)$_GET['id']:0; $n=['title'=>'','category'=>'field','summary'=>'','content'=>'','image'=>'','location'=>'','published_at'=>date('Y-m-d'),'status'=>1];
  if($_SERVER['REQUEST_METHOD']==='POST' && $err){ $n=array_merge($n,['title'=>$_POST['title'],'category'=>$_POST['category'],'summary'=>$_POST['summary'],'content'=>$_POST['content'],'location'=>$_POST['location'],'published_at'=>$_POST['published_at'],'status'=>!empty($_POST['status'])?1:0]); }
  elseif($id){ $r=$pdo->prepare('SELECT * FROM wattan_news WHERE id=?'); $r->execute([$id]); $x=$r->fetch(); if($x) $n=$x; else $id=0; }
  a_head($id?'تعديل خبر':'خبر جديد'); a_top('edit',newmsgs()); flash('',$err);
  echo '<div class="formp"><h3>'.($id?'تعديل الخبر':'خبر جديد').'</h3><form method="post" action="index.php?a=save" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><div class="fgrid">';
  echo '<div class="fld w2"><label for="t">العنوان</label><input id="t" name="title" value="'.e($n['title']).'" required></div>';
  if($id && !empty($n['num'])) echo '<div class="fld w2"><label>رابط الخبر (رقم '.(int)$n['num'].' · المشاركات '.(int)$n['shares'].')</label><input readonly dir="ltr" value="'.e(cfg('site_url').'/'.(int)$n['num']).'" onfocus="this.select()"></div>';
  echo '<div class="fld"><label for="c">القسم</label><select id="c" name="category">'; foreach($cats as $k=>$v) echo '<option value="'.e($k).'"'.($n['category']===$k?' selected':'').'>'.e($v).'</option>';
  echo '</select></div><div class="fld"><label for="d">تاريخ النشر</label><input id="d" type="date" name="published_at" value="'.e($n['published_at']).'" required></div>';
  echo '<div class="fld"><label for="l">المكان</label><input id="l" name="location" value="'.e($n['location']).'"></div>';
  echo '<div class="fld"><label for="s">الحالة</label><select id="s" name="status"><option value="1"'.($n['status']?' selected':'').'>منشور</option><option value="0"'.($n['status']?'':' selected').'>مسودة</option></select></div>';
  $lk0=(int)(isset($n['id'])?(function($i){ $q=db()->prepare('SELECT GREATEST(0,(SELECT COUNT(*) FROM wattan_likes WHERE nid=?)+likes_extra) AS c FROM wattan_news WHERE id=?'); $q->execute([$i,$i]); $r=$q->fetch(); return $r?$r['c']:0; })($n['id']):0);
  $vw0=(int)(isset($n['views'])?$n['views']:0); $sh0=(int)(isset($n['shares'])?$n['shares']:0); if($_SERVER['REQUEST_METHOD']==='POST' && $err){ $vw0=max(0,(int)$_POST['views']); $lk0=max(0,(int)$_POST['likes']); $sh0=max(0,(int)(isset($_POST['shares'])?$_POST['shares']:0)); }
  echo '<div class="fld"><label for="vw">عدد المشاهدات</label><input id="vw" type="number" min="0" max="999999999" name="views" value="'.$vw0.'"></div>';
  echo '<div class="fld"><label for="lk">عدد الإعجابات</label><input id="lk" type="number" min="0" max="999999999" name="likes" value="'.$lk0.'"></div>';
  echo '<div class="fld"><label for="sh">عدد المشاركات</label><input id="sh" type="number" min="0" max="999999999" name="shares" value="'.$sh0.'"></div>';
  echo '<div class="fld w2"><div class="note" style="margin-top:0">يمكنك تحديد الرقم الذي يظهر للزوار؛ وتستمر مشاهدات وإعجابات الزوار الجدد بالإضافة فوقه.</div></div>';
  echo '<div class="fld w2"><label for="su">ملخص قصير (يظهر في البطاقات وجوجل)</label><textarea id="su" name="summary" style="min-height:80px">'.e($n['summary']).'</textarea></div>';
  echo '<div class="fld w2"><label for="co">نص الخبر</label><textarea id="co" name="content" style="min-height:220px" required>'.e($n['content']).'</textarea></div>';
  echo '<div class="fld w2"><label for="im">صورة الخبر (JPG/PNG/WEBP حتى 3MB)</label>';
  if(!empty($n['image'])) echo '<div><img src="'.e(media_url($n['image'],'../')).'" alt="" style="max-width:220px;border-radius:10px"><br><label style="font-weight:400"><input type="checkbox" name="rm_img" value="1" style="width:auto;min-height:0"> حذف الصورة الحالية</label></div>';
  echo '<input id="im" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>';
  echo '<div class="fld w2"><label for="vd">فيديو الخبر (اختياري، MP4 أو WebM حتى 25MB)</label>';
  if(!empty($n['video'])) echo '<div><video id="vcur" crossorigin="anonymous" src="'.e(media_url($n['video'],'../')).'" controls preload="metadata" style="max-width:260px;border-radius:10px"></video><br><label style="font-weight:400"><input type="checkbox" name="rm_vid" value="1" style="width:auto;min-height:0"> حذف الفيديو الحالي</label></div>';
  echo '<input id="vd" type="file" name="video" accept="video/mp4,video/webm"><div class="note">يعمل الفيديو تلقائياً وبلا صوت عند الوقوف على بطاقة الخبر، ويتوقف عند الابتعاد.</div></div></div><div class="acts" style="margin-top:16px"><button class="btn">حفظ</button><a class="btn ghost" href="index.php?a=news">إلغاء</a></div></form></div>';
  echo '<script>(function(){var vd=document.getElementById("vd"),im=document.getElementById("im"),has='.(empty($n['image'])?'false':'true').';
function grab(v){function go(){var w=v.videoWidth,h=v.videoHeight;if(!w||has||im.files.length)return;var k=Math.min(1,1280/w),c=document.createElement("canvas");c.width=Math.round(w*k);c.height=Math.round(h*k);
try{c.getContext("2d").drawImage(v,0,0,c.width,c.height);c.toBlob(function(b){if(!b||im.files.length)return;var d=new DataTransfer();d.items.add(new File([b],"video-frame.jpg",{type:"image/jpeg"}));im.files=d.files;has=true},"image/jpeg",.85)}catch(e){}}
v.addEventListener("seeked",go,{once:true});function seek(){v.currentTime=Math.min(1,(v.duration||1)/2)}if(v.readyState>=2)seek();else v.addEventListener("loadeddata",seek,{once:true})}
vd.addEventListener("change",function(){var f=vd.files[0];if(!f||has||im.files.length)return;var v=document.createElement("video");v.muted=true;v.playsInline=true;v.preload="auto";v.src=URL.createObjectURL(f);grab(v)});
var cur=document.getElementById("vcur");if(cur&&!has){cur.preload="auto";grab(cur)}})();</script>';
  a_foot(); exit;
}
if($a==='import'){
  a_head('استيراد'); a_top('import',newmsgs()); flash($msg,$err);
  echo '<div class="panel"><h3>استيراد أخبار من CSV</h3><p class="note" style="margin-bottom:14px">الأعمدة بالترتيب: title, category, date(YYYY-MM-DD), summary, content, location. النموذج: <a href="../news-import-template.csv" download>news-import-template.csv</a></p>';
  echo '<form method="post" action="index.php?a=import" enctype="multipart/form-data">'.csrf_field().'<div class="fld"><input type="file" name="csv" accept=".csv,text/csv" required></div><p style="margin-top:14px"><button class="btn">'.ic('upload').' استيراد</button></p></form></div>'; a_foot(); exit;
}
if($a==='pw'){
  a_head('كلمة المرور'); a_top('pw',newmsgs()); flash($msg,$err);
  echo '<div class="panel" style="max-width:520px"><h3>تغيير كلمة المرور</h3><form method="post" action="index.php?a=pw" style="display:grid;gap:14px">'.csrf_field().'<div class="fld"><label>الحالية</label><input type="password" name="cur" dir="ltr" required></div><div class="fld"><label>الجديدة (10 أحرف فأكثر)</label><input type="password" name="p1" dir="ltr" required></div><div class="fld"><label>تأكيد الجديدة</label><input type="password" name="p2" dir="ltr" required></div><div><button class="btn">حفظ</button></div></form></div>'; a_foot(); exit;
}
if($a==='links'){
  a_head('الروابط والتواصل'); a_top('links',newmsgs()); flash($msg,$err);
  $v=function($k){ return isset($_POST['c_'.$k])?$_POST['c_'.$k]:(string)getset('c_'.$k); };
  echo '<form method="post" action="index.php?a=links">'.csrf_field().'<div class="panel"><h3>بيانات التواصل</h3><p class="note" style="margin-bottom:14px">تظهر في قسم «تواصل معنا». الحقل الفارغ يبقى على قيمته الافتراضية في الموقع (وروابط المنصات الفارغة تُخفى).</p><div class="fgrid">';
  foreach(['addr','email','phone','hours'] as $k) echo '<div class="fld"><label>'.e(contact_keys()[$k]).'</label><input name="c_'.$k.'" value="'.e($v($k)).'"'.($k==='email'||$k==='phone'?' dir="ltr"':'').'></div>';
  echo '</div></div><div class="panel"><h3>المنصات الرسمية</h3><div class="fgrid">';
  foreach(['fb','x','ig','tg'] as $k) echo '<div class="fld"><label>'.e(contact_keys()[$k]).'</label><input name="c_'.$k.'" value="'.e($v($k)).'" dir="ltr" placeholder="https://"></div>';
  echo '</div></div><div class="panel"><h3>روابط رسمية أخرى</h3><p class="note" style="margin-bottom:14px">حتى 8 روابط تظهر أسفل المنصات في قسم التواصل.</p><div class="rows">';
  $L=isset($_POST['lt'])?array_map(null,(array)$_POST['lt'],(array)$_POST['lu']):array_map(function($x){return [$x['t'],$x['u']];},official_links());
  for($i=0;$i<8;$i++){ $t=isset($L[$i][0])?$L[$i][0]:''; $u=isset($L[$i][1])?$L[$i][1]:''; echo '<div class="tr"><input name="lt[]" value="'.e($t).'" placeholder="عنوان الرابط"><input name="lu[]" value="'.e($u).'" dir="ltr" placeholder="https://"></div>'; }
  echo '</div></div><button class="btn">حفظ</button></form>'; a_foot(); exit;
}
if($a==='mfile'){
  $id=(int)(isset($_GET['id'])?$_GET['id']:0); $k=isset($_GET['k'])?$_GET['k']:'';
  $r=$pdo->prepare('SELECT files FROM wattan_members WHERE id=?'); $r->execute([$id]); $row=$r->fetch(); $fs=$row?(array)json_decode($row['files'],true):[];
  $u=(isset($fs[$k])&&sb_key())?sb_sign('wattan-members',$fs[$k],300):'';
  if(!$u){ http_response_code(404); exit('الملف غير متوفر'); }
  header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer'); header('Location: '.$u); exit;
}
if($a==='members'){
  $f=isset($_GET['f'])?$_GET['f']:''; if(!isset($MS[$f])) $f='';
  $cn=[]; foreach($pdo->query('SELECT status,COUNT(*) AS c FROM wattan_members GROUP BY status')->fetchAll() as $r) $cn[$r['status']]=(int)$r['c'];
  $q=$pdo->prepare('SELECT id,mtype,name,phone,governorate,status,created_at FROM wattan_members'.($f?' WHERE status=?':'').' ORDER BY id DESC LIMIT 500'); $q->execute($f?[$f]:[]); $ms=$q->fetchAll();
  $types=cfg('member_types');
  a_head('طلبات الانتماء'); a_top('members',newmsgs());
  echo '<div class="sub-head"><h2>طلبات الانتماء</h2></div><div class="seg"><a href="index.php?a=members"'.($f===''?' aria-current="true"':'').'>الكل ('.array_sum($cn).')</a>';
  foreach($MS as $k=>$lb) echo '<a href="index.php?a=members&f='.$k.'"'.($f===$k?' aria-current="true"':'').'>'.$lb.' ('.(isset($cn[$k])?$cn[$k]:0).')</a>';
  echo '</div>';
  if(!$ms) echo '<div class="empty">لا توجد طلبات.</div>'; else {
    echo '<div class="rows">';
    foreach($ms as $m) echo '<div class="row nothumb"><div><b>'.e($m['name']).'</b><small>'.e(isset($types[$m['mtype']])?$types[$m['mtype']]:$m['mtype']).' · '.e($m['governorate']).' · <span dir="ltr">'.e($m['phone']).'</span> · '.date('Y-m-d H:i',(int)$m['created_at']).' · <span class="pill '.e($MSC[$m['status']]).'">'.e($MS[$m['status']]).'</span></small></div><div class="acts"><a class="btn ghost sm" href="index.php?a=member&id='.(int)$m['id'].'">فتح الطلب</a></div></div>';
    echo '</div>';
  }
  a_foot(); exit;
}
if($a==='member'){
  $id=(int)(isset($_GET['id'])?$_GET['id']:0); $r=$pdo->prepare('SELECT * FROM wattan_members WHERE id=?'); $r->execute([$id]); $m=$r->fetch();
  if(!$m){ header('Location: index.php?a=members'); exit; }
  $types=cfg('member_types'); $labels=cfg('member_files'); $fs=(array)json_decode($m['files'],true);
  a_head('طلب انتماء'); a_top('member',newmsgs());
  echo '<div class="sub-head"><h2>'.e($m['name']).'</h2><a class="btn ghost sm" href="index.php?a=members">رجوع للقائمة</a></div>';
  echo '<div class="panel"><div class="kv" style="flex-wrap:wrap;gap:8px 22px">';
  $rows=['نوع المنتمي'=>isset($types[$m['mtype']])?$types[$m['mtype']]:$m['mtype'],'المحافظة'=>$m['governorate'],'العمل الحالي'=>$m['job'],'المسمى الوظيفي'=>$m['job_title'],'العمر'=>$m['age'],'تاريخ الطلب'=>date('Y-m-d H:i',(int)$m['created_at'])];
  foreach($rows as $k=>$v) echo '<span><b>'.e($k).':</b> '.e($v).'</span>';
  echo '<span><b>واتساب:</b> <a dir="ltr" href="https://wa.me/'.e(wa_num($m['phone'])).'" target="_blank" rel="noopener">'.e($m['phone']).'</a></span></div>';
  echo '<div class="acts" style="margin-top:14px"><span class="pill '.e($MSC[$m['status']]).'">'.e($MS[$m['status']]).'</span>';
  foreach($MS as $k=>$lb) if($k!==$m['status']) echo '<form method="post" action="index.php?a=mstat">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="s" value="'.$k.'"><button class="btn ghost sm">'.e($lb).'</button></form>';
  echo '<a class="btn sm" target="_blank" rel="noopener" href="https://wa.me/'.e(wa_num($m['phone'])).'">مراسلة عبر واتساب</a>';
  echo '<form method="post" action="index.php?a=mdel" onsubmit="return confirm(\'حذف الطلب ومرفقاته نهائياً؟\')">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><button class="btn danger sm">حذف</button></form></div></div>';
  echo '<div class="sub-head" style="margin-top:22px"><h2>المرفقات</h2></div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px">';
  foreach($labels as $k=>$lb){
    echo '<div class="panel" style="padding:12px"><div style="font-weight:800;margin-bottom:8px">'.e($lb).'</div>';
    if(empty($fs[$k])) echo '<div class="note">لم يُرفق</div>';
    else { $u='index.php?a=mfile&id='.$id.'&k='.e($k);
      if(substr($fs[$k],-4)==='.pdf') echo '<a class="btn sm" target="_blank" rel="noopener" href="'.$u.'">فتح ملف PDF</a>';
      else echo '<a target="_blank" rel="noopener" href="'.$u.'"><img src="'.$u.'" alt="'.e($lb).'" style="width:100%;border-radius:10px;border:1px solid #e2e8f0"></a>'; }
    echo '</div>';
  }
  echo '</div>'; a_foot(); exit;
}
if($a==='inbox'){
  $f=isset($_GET['f'])?$_GET['f']:''; if(!isset($ST[$f])) $f='';
  $c=['']; $cn=[]; foreach($pdo->query('SELECT status,COUNT(*) AS c FROM wattan_messages GROUP BY status')->fetchAll() as $r) $cn[$r['status']]=(int)$r['c'];
  $q=$pdo->prepare('SELECT * FROM wattan_messages'.($f?' WHERE status=?':'').' ORDER BY id DESC LIMIT 200'); $q->execute($f?[$f]:[]); $ms=$q->fetchAll();
  a_head('الوارد'); a_top('inbox',newmsgs());
  echo '<div class="sub-head"><h2>الوارد</h2></div><div class="seg"><a href="index.php?a=inbox"'.($f===''?' aria-current="true"':'').'>الكل ('.array_sum($cn).')</a>';
  foreach($ST as $k=>$lb) echo '<a href="index.php?a=inbox&f='.$k.'"'.($f===$k?' aria-current="true"':'').'>'.$lb.' ('.(isset($cn[$k])?$cn[$k]:0).')</a>';
  echo '</div>';
  if(!$ms) echo '<div class="empty">لا توجد رسائل.</div>'; else {
    echo '<div class="rows">';
    foreach($ms as $m){
      echo '<article class="inbox-item"><div class="hd"><b>'.e($m['subject']!==''?$m['subject']:'بدون موضوع').'</b><span class="pill '.e($m['status']).'">'.e(isset($ST[$m['status']])?$ST[$m['status']]:$m['status']).'</span></div>';
      echo '<div class="kv"><span>'.e($m['name']).'</span><span dir="ltr">'.e($m['contact']).'</span><span class="num">'.date('Y-m-d H:i',(int)$m['created_at']).'</span></div><div class="bd">'.e($m['body']).'</div><div class="acts">';
      foreach($ST as $k=>$lb) if($k!==$m['status']) echo '<form method="post" action="index.php?a=msgstat">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$m['id'].'"><input type="hidden" name="s" value="'.$k.'"><input type="hidden" name="f" value="'.e($f).'"><button class="btn ghost sm">'.e($lb).'</button></form>';
      echo '<form method="post" action="index.php?a=msgdel" onsubmit="return confirm(\'حذف الرسالة نهائياً؟\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$m['id'].'"><input type="hidden" name="f" value="'.e($f).'"><button class="btn danger sm">حذف</button></form></div></article>';
    }
    echo '</div>';
  }
  a_foot(); exit;
}
if($a==='news'){
  $q=trim((string)(isset($_GET['q'])?$_GET['q']:'')); $fc=isset($_GET['cat'])?$_GET['cat']:''; $fs=isset($_GET['s'])?$_GET['s']:'';
  $page=max(1,(int)(isset($_GET['page'])?$_GET['page']:1)); $pp=25; $w='1=1'; $p=[];
  if(isset($cats[$fc])){ $w.=' AND category=?'; $p[]=$fc; } else { $fc=''; }
  if($fs==='1'||$fs==='0'){ $w.=' AND status=?'; $p[]=(int)$fs; } else { $fs=''; }
  if($q!==''){ $w.=' AND title ILIKE ?'; $p[]='%'.$q.'%'; }
  $c=$pdo->prepare("SELECT COUNT(*) AS c FROM wattan_news WHERE $w"); $c->execute($p); $total=(int)$c->fetch()['c']; $pages=max(1,(int)ceil($total/$pp)); if($page>$pages) $page=$pages;
  $s=$pdo->prepare("SELECT n.id,n.num,n.shares,n.title,n.category,n.published_at,n.status,n.views,n.image,GREATEST(0,(SELECT COUNT(*) FROM wattan_likes l WHERE l.nid=n.id)+n.likes_extra) AS likes FROM wattan_news n WHERE $w ORDER BY published_at DESC,id DESC LIMIT $pp OFFSET ".(($page-1)*$pp)); $s->execute($p); $rows=$s->fetchAll();
  a_head('الأخبار'); a_top('news',newmsgs());
  if(isset($_GET['m'])) flash($_GET['m']==='saved'?'تم حفظ الخبر':'تم حذف الخبر');
  echo '<div class="sub-head"><h2>الأخبار</h2><div class="acts"><a class="btn sm" href="index.php?a=edit">'.ic('plus').' خبر جديد</a><a class="btn ghost sm" href="index.php?a=import">'.ic('upload').' استيراد CSV</a></div></div>';
  echo '<form class="panel" method="get" style="display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="a" value="news"><input name="q" placeholder="بحث في العناوين" value="'.e($q).'" style="flex:2;min-width:160px"><select name="cat" style="flex:1;min-width:140px"><option value="">كل الأقسام</option>';
  foreach($cats as $k=>$v) echo '<option value="'.e($k).'"'.($fc===$k?' selected':'').'>'.e($v).'</option>';
  echo '</select><select name="s" style="flex:1;min-width:140px"><option value="">كل الحالات</option><option value="1"'.($fs==='1'?' selected':'').'>منشور</option><option value="0"'.($fs==='0'?' selected':'').'>مسودة</option></select><button class="btn">تصفية</button></form>';
  if(!$rows) echo '<div class="empty">لا توجد أخبار.</div>'; else {
    echo '<div class="rows">';
    foreach($rows as $r){
      echo '<div class="row'.($r['image']?'':' nothumb').'">'.($r['image']?'<img class="th" src="'.e(media_url($r['image'],'../')).'" alt="">':'');
      echo '<div><b>'.e($r['title']).'</b><small>#'.(int)$r['num'].' · '.e(isset($cats[$r['category']])?$cats[$r['category']]:$r['category']).' · '.e($r['published_at']).' · <span class="pill '.($r['status']?'pub">منشور':'draft">مسودة').'</span> · '.ic('eye').' <span class="num">'.(int)$r['views'].'</span> · '.ic('heart').' <span class="num">'.(int)$r['likes'].'</span></small></div><div class="acts">';
      echo '<a class="btn ghost sm" href="index.php?a=edit&id='.(int)$r['id'].'">تعديل</a><a class="btn ghost sm" href="../news.php?id='.(int)$r['id'].'" target="_blank">عرض</a>';
      echo '<form method="post" action="index.php?a=delete" onsubmit="return confirm(\'حذف هذا الخبر نهائياً؟\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger sm">حذف</button></form></div></div>';
    }
    echo '</div>';
  }
  if($pages>1){
    echo '<div class="pg">'; $b=array_filter(['a'=>'news','q'=>$q,'cat'=>$fc,'s'=>$fs]);
    for($i=1;$i<=$pages;$i++){ if($i==$page) echo '<span>'.$i.'</span>'; elseif($i<=2||$i>$pages-2||abs($i-$page)<=2) echo '<a href="?'.e(http_build_query(array_merge($b,['page'=>$i]))).'">'.$i.'</a>'; }
    echo '</div>';
  }
  a_foot(); exit;
}

// ---------- نظرة عامة ----------
$one=function($sql){ return (int)db()->query($sql)->fetch()['c']; };
$pubn=$one('SELECT COUNT(*) AS c FROM wattan_news WHERE status=1'); $draft=$one('SELECT COUNT(*) AS c FROM wattan_news WHERE status=0');
$vw=$one('SELECT COALESCE(SUM(views),0) AS c FROM wattan_news'); $lk=$one('SELECT (SELECT COUNT(*) FROM wattan_likes)+COALESCE((SELECT SUM(likes_extra) FROM wattan_news),0) AS c');
$mn=$one("SELECT COUNT(*) AS c FROM wattan_messages WHERE status='new'"); $mr=$one("SELECT COUNT(*) AS c FROM wattan_messages WHERE status='review'");
$nl=count(official_links());
$top=$pdo->query('SELECT n.id,n.title,n.views,GREATEST(0,(SELECT COUNT(*) FROM wattan_likes l WHERE l.nid=n.id)+n.likes_extra) AS likes FROM wattan_news n WHERE n.status=1 ORDER BY n.views DESC LIMIT 5')->fetchAll();
$lm=$pdo->query('SELECT * FROM wattan_messages ORDER BY id DESC LIMIT 4')->fetchAll();
a_head('نظرة عامة'); a_top('ov',$mn);
echo '<div class="kpis"><div class="kpi"><b class="num">'.$pubn.'</b><span>خبراً منشوراً</span></div><div class="kpi"><b class="num">'.$draft.'</b><span>مسودات</span></div><div class="kpi"><b class="num">'.$vw.'</b><span>إجمالي المشاهدات</span></div><div class="kpi"><b class="num">'.$lk.'</b><span>إجمالي الإعجابات</span></div><div class="kpi"><b class="num">'.$mn.'</b><span>رسالة جديدة</span></div><div class="kpi"><b class="num">'.$mr.'</b><span>قيد المعالجة</span></div><div class="kpi"><b class="num">'.$nl.'</b><span>روابط رسمية مضافة</span></div></div>';
echo '<div class="sub-head"><h2>أحدث الرسائل</h2><a class="btn ghost sm" href="index.php?a=inbox">فتح الوارد</a></div>';
if(!$lm) echo '<div class="empty">لم تصل أي رسالة بعد.</div>'; else { echo '<div class="rows">'; foreach($lm as $m) echo '<div class="row nothumb"><div><b>'.e($m['subject']!==''?$m['subject']:'بدون موضوع').'</b><small>'.e($m['name']).' · '.date('Y-m-d H:i',(int)$m['created_at']).'</small></div><span class="pill '.e($m['status']).'">'.e(isset($ST[$m['status']])?$ST[$m['status']]:$m['status']).'</span></div>'; echo '</div>'; }
echo '<div class="sub-head" style="margin-top:26px"><h2>الأكثر مشاهدة</h2></div>';
if(!$top) echo '<div class="empty">لا توجد أخبار منشورة.</div>'; else { echo '<div class="rows">'; foreach($top as $t) echo '<div class="row nothumb"><div><b>'.e($t['title']).'</b><small>'.ic('eye').' <span class="num">'.(int)$t['views'].'</span> · '.ic('heart').' <span class="num">'.(int)$t['likes'].'</span></small></div><a class="btn ghost sm" href="index.php?a=edit&id='.(int)$t['id'].'">تعديل</a></div>'; echo '</div>'; }
echo '<div class="sub-head" style="margin-top:26px"><h2>إجراءات سريعة</h2></div><div class="acts"><a class="btn sm" href="index.php?a=edit">'.ic('plus').' إضافة خبر</a><a class="btn ghost sm" href="index.php?a=links">'.ic('link').' بيانات التواصل والروابط</a><a class="btn ghost sm" href="index.php?a=pw">'.ic('key').' كلمة المرور</a></div>';
a_foot();
