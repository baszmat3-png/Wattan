<?php
require dirname(__DIR__) . '/inc/lib.php';
start();
header('X-Robots-Tag: noindex, nofollow');
$pdo=db(); $cats=cfg('cats'); $a=isset($_GET['a'])?$_GET['a']:'list'; $msg=''; $err='';

function a_head($t){
  echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.e($t).' | لوحة التحكم</title>';
  echo '<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet"><style>';
  echo '*{box-sizing:border-box}body{margin:0;font-family:Cairo,Tahoma,sans-serif;background:#f1f5f9;color:#0f172a}a{color:inherit;text-decoration:none}';
  echo '.top{background:#0f172a;color:#fff;border-bottom:1px solid rgba(200,162,74,.35);padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.top .lg{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#d4af37,#a88332);padding:2px;display:flex;margin-left:6px}.top .lg span{flex:1;background:#0f172a;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}.top b{color:#d4af37;margin-left:auto;font-weight:800}';
  echo '.top a,.top button{background:#1e293b;color:#fff;border:0;border-radius:12px;padding:7px 14px;font:inherit;font-size:14px;cursor:pointer}.top a:hover{color:#d4af37}';
  echo '.m{max-width:1100px;margin:20px auto;padding:0 14px}.box{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;margin-bottom:16px}';
  echo '.st{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px}.st div{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:12px;text-align:center}.st b{display:block;font-size:26px;color:#a88332}';
  echo 'input,select,textarea{width:100%;font:inherit;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff}label{display:block;font-weight:700;margin:12px 0 4px}';
  echo '.btn{display:inline-block;background:linear-gradient(270deg,#d4af37,#c8a24a);color:#090e1a;border:0;border-radius:12px;padding:9px 20px;font:inherit;font-weight:700;cursor:pointer}.btn.r{background:#b91c1c;color:#fff;padding:5px 12px;font-size:13px}.btn.s{padding:5px 12px;font-size:13px}';
  echo '.fl{display:flex;gap:8px;flex-wrap:wrap}.fl>*{flex:1;min-width:140px}.ov{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:14px;background:#fff}th,td{padding:9px 8px;border-bottom:1px solid #e2e8f0;text-align:right;vertical-align:middle}th{background:#f8fafc}';
  echo '.ok{background:#dcfce7;color:#166534;padding:10px 14px;border-radius:10px;margin-bottom:12px}.er{background:#fee2e2;color:#991b1b;padding:10px 14px;border-radius:10px;margin-bottom:12px}.bg{padding:2px 10px;border-radius:20px;font-size:12px;font-weight:700}.pub{background:#dcfce7;color:#166534}.drf{background:#fef3c7;color:#92400e}';
  echo '.pg{display:flex;gap:6px;flex-wrap:wrap;margin-top:14px}.pg a,.pg span{padding:5px 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff}.pg span{background:#0f172a;color:#d4af37}';
  echo '</style></head><body>';
}
function a_top(){
  echo '<div class="top"><span class="lg"><span>🛡️</span></span><a href="index.php">الأخبار</a><a href="index.php?a=edit">+ خبر جديد</a><a href="index.php?a=import">استيراد CSV</a><a href="index.php?a=pw">كلمة المرور</a><a href="../news.php" target="_blank">عرض الموقع</a>';
  echo '<form method="post" action="index.php?a=logout" style="margin:0">'.csrf_field().'<button>خروج</button></form><b>لوحة التحكم</b></div><div class="m">';
}
function a_foot(){ echo '</div></body></html>'; }
function save_image($f,&$er){
  if(empty($f)||$f['error']===UPLOAD_ERR_NO_FILE) return null;
  if($f['error']!==UPLOAD_ERR_OK||$f['size']>3*1024*1024){ $er='تعذر رفع الصورة أو حجمها أكبر من 3MB'; return false; }
  $i=@getimagesize($f['tmp_name']); $map=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
  if(!$i||!isset($map[$i[2]])){ $er='صيغة الصورة غير مدعومة (JPG/PNG/WEBP فقط)'; return false; }
  $dir=dirname(__DIR__).'/uploads'; if(!is_dir($dir)) mkdir($dir,0755,true);
  $n=bin2hex(random_bytes(8)).'.'.$map[$i[2]];
  if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$n)){ $er='تعذر حفظ الصورة على الخادم'; return false; }
  return $n;
}
function del_image($n){ if($n && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/',$n)){ $p=dirname(__DIR__).'/uploads/'.$n; if(is_file($p)) @unlink($p); } }

// ---------- الإعداد الأول وتسجيل الدخول ----------
$hash=getset('pw');
if(!$hash){
  if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
    $k=isset($_POST['key'])?$_POST['key']:''; $p1=isset($_POST['p1'])?$_POST['p1']:''; $p2=isset($_POST['p2'])?$_POST['p2']:'';
    if(!hash_equals((string)cfg('setup_key'),(string)$k)) $err='مفتاح الإعداد غير صحيح (موجود في inc/config.php)';
    elseif(strlen($p1)<10) $err='كلمة المرور يجب ألا تقل عن 10 أحرف';
    elseif($p1!==$p2) $err='كلمتا المرور غير متطابقتين';
    else { setset('pw',password_hash($p1,PASSWORD_DEFAULT)); header('Location: index.php'); exit; }
  }
  a_head('الإعداد الأول'); echo '<div class="m" style="max-width:460px"><div class="box"><h2>الإعداد الأول</h2>';
  if($err) echo '<div class="er">'.e($err).'</div>';
  echo '<form method="post">'.csrf_field().'<label>مفتاح الإعداد (من ملف inc/config.php)</label><input name="key" required><label>كلمة المرور الجديدة</label><input type="password" name="p1" required><label>تأكيد كلمة المرور</label><input type="password" name="p2" required><p><button class="btn">حفظ</button></p></form></div></div>'; a_foot(); exit;
}
if($a==='login' || empty($_SESSION['ok'])){
  if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
    $fn=(int)getset('fail_n'); $ft=(int)getset('fail_t');
    if($fn>=5 && time()-$ft<900) $err='محاولات كثيرة. حاول بعد 15 دقيقة.';
    else {
      $u=isset($_POST['u'])?$_POST['u']:''; $p=isset($_POST['p'])?$_POST['p']:'';
      if(hash_equals((string)cfg('admin_user'),(string)$u) && password_verify($p,$hash)){
        setset('fail_n',0); session_regenerate_id(true); $_SESSION['ok']=1; header('Location: index.php'); exit;
      }
      setset('fail_n',(time()-$ft<900)?$fn+1:1); setset('fail_t',time()); $err='بيانات الدخول غير صحيحة';
    }
  }
  a_head('تسجيل الدخول'); echo '<div class="m" style="max-width:420px"><div class="box"><h2>🛡️ تسجيل الدخول</h2>';
  if($err) echo '<div class="er">'.e($err).'</div>';
  echo '<form method="post" action="index.php?a=login">'.csrf_field().'<label>اسم المستخدم</label><input name="u" autocomplete="username" required><label>كلمة المرور</label><input type="password" name="p" autocomplete="current-password" required><p><button class="btn">دخول</button></p></form></div></div>'; a_foot(); exit;
}

// ---------- إجراءات (POST) ----------
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok()){ http_response_code(400); exit('طلب غير صالح'); }
  if($a==='logout'){ $_SESSION=[]; session_destroy(); header('Location: index.php'); exit; }
  if($a==='delete'){
    $id=(int)$_POST['id']; $r=$pdo->prepare('SELECT image FROM news WHERE id=?'); $r->execute([$id]); $row=$r->fetch();
    if($row) del_image($row['image']);
    $pdo->prepare('DELETE FROM news WHERE id=?')->execute([$id]); header('Location: index.php?m=deleted'); exit;
  }
  if($a==='save'){
    $id=(int)$_POST['id']; $title=trim($_POST['title']); $cat=$_POST['category']; $date=$_POST['published_at'];
    $sum=trim($_POST['summary']); $con=trim($_POST['content']); $loc=trim($_POST['location']); $st=(int)(!empty($_POST['status']));
    $old=null; if($id){ $r=$pdo->prepare('SELECT image FROM news WHERE id=?'); $r->execute([$id]); $o=$r->fetch(); $old=$o?$o['image']:null; }
    if($title===''||$con==='') $err='العنوان والنص مطلوبان';
    elseif(!isset($cats[$cat])) $err='القسم غير صحيح';
    elseif(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) $err='التاريخ غير صحيح';
    else {
      $img=save_image(isset($_FILES['image'])?$_FILES['image']:null,$err);
      if($img!==false){
        $keep=$old; if($img){ del_image($old); $keep=$img; } elseif(!empty($_POST['rm_img'])){ del_image($old); $keep=null; }
        if($id) $pdo->prepare('UPDATE news SET title=?,category=?,summary=?,content=?,image=?,location=?,published_at=?,status=? WHERE id=?')->execute([$title,$cat,$sum,$con,$keep,$loc,$date,$st,$id]);
        else $pdo->prepare('INSERT INTO news(title,category,summary,content,image,location,published_at,status) VALUES(?,?,?,?,?,?,?,?)')->execute([$title,$cat,$sum,$con,$keep,$loc,$date,$st]);
        header('Location: index.php?m=saved'); exit;
      }
    }
    $a='edit'; $_GET['id']=$id;
  }
  if($a==='import'){
    $f=isset($_FILES['csv'])?$_FILES['csv']:null; $labels=array_flip($cats);
    if(!$f||$f['error']!==UPLOAD_ERR_OK) $err='اختر ملف CSV صالحاً';
    else {
      $h=fopen($f['tmp_name'],'r'); $first=true; $n=0; $bad=0;
      $ins=$pdo->prepare('INSERT INTO news(title,category,summary,content,location,published_at,status) VALUES(?,?,?,?,?,?,1)');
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
    else { setset('pw',password_hash($p1,PASSWORD_DEFAULT)); $msg='تم تغيير كلمة المرور'; }
  }
}

// ---------- الصفحات ----------
if($a==='edit'){
  $id=isset($_GET['id'])?(int)$_GET['id']:0; $n=['title'=>'','category'=>'field','summary'=>'','content'=>'','image'=>'','location'=>'','published_at'=>date('Y-m-d'),'status'=>1];
  if($_SERVER['REQUEST_METHOD']==='POST' && $err){ $n=array_merge($n,['title'=>$_POST['title'],'category'=>$_POST['category'],'summary'=>$_POST['summary'],'content'=>$_POST['content'],'location'=>$_POST['location'],'published_at'=>$_POST['published_at'],'status'=>!empty($_POST['status'])?1:0]); }
  elseif($id){ $r=$pdo->prepare('SELECT * FROM news WHERE id=?'); $r->execute([$id]); $x=$r->fetch(); if($x) $n=$x; else $id=0; }
  a_head($id?'تعديل خبر':'خبر جديد'); a_top(); echo '<div class="box"><h2>'.($id?'تعديل الخبر':'خبر جديد').'</h2>';
  if($err) echo '<div class="er">'.e($err).'</div>';
  echo '<form method="post" action="index.php?a=save" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'">';
  echo '<label>العنوان</label><input name="title" value="'.e($n['title']).'" required>';
  echo '<div class="fl"><div><label>القسم</label><select name="category">'; foreach($cats as $k=>$v) echo '<option value="'.e($k).'"'.($n['category']===$k?' selected':'').'>'.e($v).'</option>';
  echo '</select></div><div><label>تاريخ النشر</label><input type="date" name="published_at" value="'.e($n['published_at']).'" required></div><div><label>المكان</label><input name="location" value="'.e($n['location']).'"></div>';
  echo '<div><label>الحالة</label><select name="status"><option value="1"'.($n['status']?' selected':'').'>منشور</option><option value="0"'.($n['status']?'':' selected').'>مسودة</option></select></div></div>';
  echo '<label>ملخص قصير (يظهر في البطاقات وجوجل)</label><textarea name="summary" rows="2">'.e($n['summary']).'</textarea>';
  echo '<label>نص الخبر</label><textarea name="content" rows="12" required>'.e($n['content']).'</textarea>';
  echo '<label>صورة الخبر (JPG/PNG/WEBP حتى 3MB)</label>';
  if(!empty($n['image'])) echo '<p><img src="../uploads/'.e($n['image']).'" style="max-width:220px;border-radius:10px"><br><label style="font-weight:400"><input type="checkbox" name="rm_img" value="1" style="width:auto"> حذف الصورة الحالية</label></p>';
  echo '<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><p><button class="btn">حفظ</button> <a href="index.php">إلغاء</a></p></form></div>'; a_foot(); exit;
}
if($a==='import'){
  a_head('استيراد'); a_top(); echo '<div class="box"><h2>استيراد أخبار من CSV</h2>';
  if($msg) echo '<div class="ok">'.e($msg).'</div>'; if($err) echo '<div class="er">'.e($err).'</div>';
  echo '<p>ملف CSV بترميز UTF-8 وأعمدته بالترتيب: <b>title, category, date, summary, content, location</b>. القسم: field أو statement أو factcheck (أو اسمه بالعربية). التاريخ بصيغة 2026-12-31. الحد الأقصى 2000 صف.</p>';
  echo '<form method="post" action="index.php?a=import" enctype="multipart/form-data">'.csrf_field().'<input type="file" name="csv" accept=".csv,text/csv" required><p><button class="btn">استيراد</button></p></form></div>'; a_foot(); exit;
}
if($a==='pw'){
  a_head('كلمة المرور'); a_top(); echo '<div class="box" style="max-width:460px"><h2>تغيير كلمة المرور</h2>';
  if($msg) echo '<div class="ok">'.e($msg).'</div>'; if($err) echo '<div class="er">'.e($err).'</div>';
  echo '<form method="post" action="index.php?a=pw">'.csrf_field().'<label>الحالية</label><input type="password" name="cur" required><label>الجديدة (10 أحرف فأكثر)</label><input type="password" name="p1" required><label>تأكيد الجديدة</label><input type="password" name="p2" required><p><button class="btn">حفظ</button></p></form></div>'; a_foot(); exit;
}

// القائمة الرئيسية
$q=trim((string)(isset($_GET['q'])?$_GET['q']:'')); $fc=isset($_GET['cat'])?$_GET['cat']:''; $fs=isset($_GET['s'])?$_GET['s']:'';
$page=max(1,(int)(isset($_GET['page'])?$_GET['page']:1)); $pp=25; $w='1=1'; $p=[];
if(isset($cats[$fc])){ $w.=' AND category=?'; $p[]=$fc; } else { $fc=''; }
if($fs==='1'||$fs==='0'){ $w.=' AND status=?'; $p[]=(int)$fs; } else { $fs=''; }
if($q!==''){ $w.=' AND title LIKE ?'; $p[]='%'.$q.'%'; }
$c=$pdo->prepare("SELECT COUNT(*) AS c FROM news WHERE $w"); $c->execute($p); $total=(int)$c->fetch()['c']; $pages=max(1,(int)ceil($total/$pp)); if($page>$pages) $page=$pages;
$s=$pdo->prepare("SELECT id,title,category,published_at,status,views FROM news WHERE $w ORDER BY published_at DESC,id DESC LIMIT $pp OFFSET ".(($page-1)*$pp)); $s->execute($p); $rows=$s->fetchAll();
$all=(int)$pdo->query('SELECT COUNT(*) AS c FROM news')->fetch()['c']; $pubn=(int)$pdo->query('SELECT COUNT(*) AS c FROM news WHERE status=1')->fetch()['c']; $vw=(int)$pdo->query('SELECT COALESCE(SUM(views),0) AS c FROM news')->fetch()['c'];
a_head('الأخبار'); a_top();
if(isset($_GET['m'])) echo '<div class="ok">'.($_GET['m']==='saved'?'تم حفظ الخبر':'تم حذف الخبر').'</div>';
echo '<div class="st"><div><b>'.$all.'</b>إجمالي الأخبار</div><div><b>'.$pubn.'</b>منشور</div><div><b>'.($all-$pubn).'</b>مسودات</div><div><b>'.$vw.'</b>إجمالي المشاهدات</div></div><br>';
echo '<form class="box fl" method="get"><input name="q" placeholder="بحث في العناوين" value="'.e($q).'"><select name="cat"><option value="">كل الأقسام</option>';
foreach($cats as $k=>$v) echo '<option value="'.e($k).'"'.($fc===$k?' selected':'').'>'.e($v).'</option>';
echo '</select><select name="s"><option value="">كل الحالات</option><option value="1"'.($fs==='1'?' selected':'').'>منشور</option><option value="0"'.($fs==='0'?' selected':'').'>مسودة</option></select><button class="btn">تصفية</button></form>';
echo '<div class="box ov"><table><tr><th>#</th><th>العنوان</th><th>القسم</th><th>التاريخ</th><th>الحالة</th><th>مشاهدات</th><th></th></tr>';
foreach($rows as $r){
  echo '<tr><td>'.(int)$r['id'].'</td><td>'.e($r['title']).'</td><td>'.e(isset($cats[$r['category']])?$cats[$r['category']]:$r['category']).'</td><td>'.e($r['published_at']).'</td><td><span class="bg '.($r['status']?'pub">منشور':'drf">مسودة').'</span></td><td>'.(int)$r['views'].'</td><td style="white-space:nowrap">';
  echo '<a class="btn s" href="index.php?a=edit&id='.(int)$r['id'].'">تعديل</a> <a class="btn s" href="../news.php?id='.(int)$r['id'].'" target="_blank">عرض</a> ';
  echo '<form method="post" action="index.php?a=delete" style="display:inline" onsubmit="return confirm(\'حذف هذا الخبر نهائياً؟\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn r">حذف</button></form></td></tr>';
}
if(!$rows) echo '<tr><td colspan="7" style="text-align:center;padding:30px">لا توجد أخبار</td></tr>';
echo '</table>';
if($pages>1){
  echo '<div class="pg">'; $b=array_filter(['q'=>$q,'cat'=>$fc,'s'=>$fs]);
  for($i=1;$i<=$pages;$i++){ if($i==$page) echo '<span>'.$i.'</span>'; elseif($i<=2||$i>$pages-2||abs($i-$page)<=2) echo '<a href="?'.e(http_build_query(array_merge($b,['page'=>$i]))).'">'.$i.'</a>'; }
  echo '</div>';
}
echo '</div>'; a_foot();
