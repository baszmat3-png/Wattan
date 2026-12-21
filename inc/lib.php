<?php
$CFG = require __DIR__ . '/config.php';
function cfg($k){ global $CFG; return $CFG[$k]; }
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cut($s,$n){ return function_exists('mb_substr') ? mb_substr($s,0,$n,'UTF-8') : substr($s,0,$n); }
function ar_date($d){
  $m=['كانون الثاني','شباط','آذار','نيسان','أيار','حزيران','تموز','آب','أيلول','تشرين الأول','تشرين الثاني','كانون الأول'];
  $t=strtotime($d); if(!$t) return e($d);
  return date('j',$t).' '.$m[(int)date('n',$t)-1].' '.date('Y',$t);
}
function db(){
  static $pdo=null; if($pdo) return $pdo;
  $path=cfg('db'); $new=!file_exists($path);
  $dd=dirname($path);
  if(!is_dir($dd) && !@mkdir($dd,0755,true) && !is_dir($dd)){
    error_log('wattan: data dir problem '.$dd.' link='.var_export(@readlink($dd),true).' exists='.var_export(file_exists($dd),true));
  }
  $pdo=new PDO('sqlite:'.$path);
  $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
  $pdo->exec("CREATE TABLE IF NOT EXISTS news(id INTEGER PRIMARY KEY AUTOINCREMENT,title TEXT NOT NULL,category TEXT NOT NULL,summary TEXT,content TEXT,image TEXT,location TEXT,published_at TEXT NOT NULL,status INTEGER NOT NULL DEFAULT 1,views INTEGER NOT NULL DEFAULT 0)");
  $cols=array_column($pdo->query('PRAGMA table_info(news)')->fetchAll(),'name');
  if(!in_array('video',$cols)) $pdo->exec('ALTER TABLE news ADD COLUMN video TEXT');
  $pdo->exec("CREATE INDEX IF NOT EXISTS i_news ON news(status,published_at,id)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY,v TEXT)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS messages(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL,contact TEXT NOT NULL,subject TEXT,body TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'new',created_at INTEGER NOT NULL)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS likes(nid INTEGER NOT NULL,vid TEXT NOT NULL,PRIMARY KEY(nid,vid))");
  $pdo->exec("CREATE TABLE IF NOT EXISTS seen(nid INTEGER NOT NULL,vid TEXT NOT NULL,at INTEGER NOT NULL,PRIMARY KEY(nid,vid))");
  $pdo->exec("CREATE TABLE IF NOT EXISTS rl(k TEXT PRIMARY KEY,n INTEGER NOT NULL,t INTEGER NOT NULL)");
  if($new){
    $st=$pdo->prepare("INSERT INTO news(title,category,summary,content,location,published_at,status) VALUES(?,?,?,?,?,?,1)");
    $st->execute(['تغطية إعلامية موسعة للجهود الأمنية لقيادات وزارتي الدفاع والداخلية','field','شاركت فرق اللجنة الإعلامية لمؤسسة درع الوطن في تغطية الفعاليات والمؤتمرات الأمنية المشتركة لتعزيز الأمن والاستقرار.',"نفذت فرق اللجنة الإعلامية في مؤسسة درع الوطن في العراق تغطية ميدانية موسعة لنشاطات قيادات وزارتي الدفاع والداخلية، مؤكدة الالتزام التام بالبيانات الرسمية الصادرة عن الجهات الأمنية المختصة.\n\nوتأتي هذه التغطية ضمن رسالة المؤسسة الهادفة إلى نقل الصورة الحقيقية لبطولات وتضحيات قادة ومنتسبي الجيش والشرطة بكافة صنوفها وتشكيلاتها.",'بغداد','2026-12-18']);
    $st->execute(['بيان رسمي حول الالتزام بالتصريحات الأمنية ورفض الإساءة لقياداتنا العسكرية','statement','تؤكد مؤسسة درع الوطن في العراق أن هيبة القوات المسلحة العراقية خط أحمر، ولن تسمح بأي تطاول يطال عناصرها وقادتها.',"أصدرت الإدارة العليا لمؤسسة درع الوطن في العراق بياناً رسمياً جددت فيه موقفها الثابت الداعم لقادة الجيش والشرطة العراقية بكافة صنوفهم.\n\nودعت المؤسسة جميع المنصات الإعلامية والناشطين إلى الاعتماد الحصري على البيانات الصادرة عن وزارتي الدفاع والداخلية.",'بغداد','2026-12-12']);
    $st->execute(['توضيح للرأي العام وتفنيد أخبار زائفة تداولتها صفحات مغرضة','factcheck','رصدت لجنة الرصد وتفنيد الشائعات حملة إعلامية مضللة استهدفت تشويه منجزات الأجهزة الأمنية وقدمت التوضيح الموثق.',"في إطار عملها المستمر رصدت لجنة الرصد وتفنيد الشائعات منشورات زائفة جرى تداولها عبر منصات التواصل الاجتماعي.\n\nوتهيب المؤسسة بالمواطنين الكرام استقاء المعلومات من القنوات الرسمية فقط.",'عموم العراق','2026-12-05']);
  }
  return $pdo;
}
function getset($k){ $s=db()->prepare('SELECT v FROM settings WHERE k=?'); $s->execute([$k]); $r=$s->fetch(); return $r?$r['v']:null; }
function setset($k,$v){ db()->prepare('REPLACE INTO settings(k,v) VALUES(?,?)')->execute([$k,(string)$v]); }
// ---- زوار الموقع: معرّف مجهول في كوكي، مشاهدة واحدة لكل زائر كل 6 ساعات، إعجاب واحد لكل زائر ----
function voter(){
  if(!empty($_COOKIE['vid']) && preg_match('/^[a-f0-9]{32}$/',$_COOKIE['vid'])) return $_COOKIE['vid'];
  $v=bin2hex(random_bytes(16));
  if(!headers_sent()) setcookie('vid',$v,['expires'=>time()+31536000,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])||(isset($_SERVER['HTTP_X_FORWARDED_PROTO'])&&$_SERVER['HTTP_X_FORWARDED_PROTO']==='https')]);
  $_COOKIE['vid']=$v; return $v;
}
function client_ip(){ $f=isset($_SERVER['HTTP_X_FORWARDED_FOR'])?trim(explode(',',$_SERVER['HTTP_X_FORWARDED_FOR'])[0]):''; return $f!==''?$f:(isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'0'); }
function rate_ok($key,$max,$secs){
  $pdo=db(); $now=time(); $k=hash('sha256',$key.'|'.client_ip());
  $r=$pdo->prepare('SELECT n,t FROM rl WHERE k=?'); $r->execute([$k]); $x=$r->fetch();
  if(!$x || $now-(int)$x['t']>$secs){ $pdo->prepare('REPLACE INTO rl(k,n,t) VALUES(?,1,?)')->execute([$k,$now]); return true; }
  if((int)$x['n']>=$max) return false;
  $pdo->prepare('UPDATE rl SET n=n+1 WHERE k=?')->execute([$k]); return true;
}
function count_view($id){
  $pdo=db(); $v=voter(); $now=time();
  $r=$pdo->prepare('SELECT at FROM seen WHERE nid=? AND vid=?'); $r->execute([$id,$v]); $x=$r->fetch();
  if($x && $now-(int)$x['at']<21600) return false;
  $pdo->prepare('REPLACE INTO seen(nid,vid,at) VALUES(?,?,?)')->execute([$id,$v,$now]);
  $pdo->prepare('UPDATE news SET views=views+1 WHERE id=?')->execute([$id]); return true;
}
// ---- إعدادات التواصل والروابط (تُعدَّل من لوحة التحكم) ----
function contact_keys(){ return ['addr'=>'العنوان','email'=>'البريد الإلكتروني','phone'=>'الهاتف','hours'=>'أوقات الدوام','fb'=>'فيسبوك','x'=>'إكس (تويتر)','ig'=>'إنستغرام','tg'=>'تيليغرام']; }
function safe_url($u){ $u=trim((string)$u); return preg_match('~^https?://[^\s<>"\']+$~i',$u)?$u:''; }
function official_links(){ $j=json_decode((string)getset('links'),true); return is_array($j)?$j:[]; }
function start(){
  if(session_status()===PHP_SESSION_NONE){
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
    session_start();
  }
}
function csrf(){ if(empty($_SESSION['t'])) $_SESSION['t']=bin2hex(random_bytes(16)); return $_SESSION['t']; }
function csrf_field(){ return '<input type="hidden" name="_t" value="'.e(csrf()).'">'; }
function csrf_ok(){ return isset($_POST['_t'],$_SESSION['t']) && hash_equals($_SESSION['t'],$_POST['_t']); }

function pub_head($title,$desc,$path,$img='/og-image.png',$extra='',$type='website'){
  $u=cfg('site_url');
  echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
  echo '<title>'.e($title).'</title><meta name="description" content="'.e($desc).'">';
  echo '<link rel="canonical" href="'.e($u.$path).'">';
  echo '<meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($desc).'"><meta property="og:type" content="'.e($type).'"><meta property="og:locale" content="ar_IQ"><meta property="og:url" content="'.e($u.$path).'"><meta property="og:image" content="'.e($u.$img).'"><meta name="twitter:card" content="summary_large_image">';
  echo $extra;
  echo '<link rel="icon" type="image/svg+xml" href="favicon.svg"><link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet"><style>'.pub_css().'</style></head><body>';
  echo '<header><div class="w bar"><a class="brand" href="index.html"><span class="lg"><span><svg width="24" height="24" fill="none" stroke="#d4af37" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7.5 3.25v5.5c0 4.95-3.2 9.4-7.5 11.25-4.3-1.85-7.5-6.3-7.5-11.25v-5.5L12 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg></span></span><span class="bt"><b>مؤسسة درع الوطن</b><small>لدعم القوات المسلحة العراقية</small></span></a><nav id="nv"><a href="index.html#home">الرئيسية</a><a href="index.html#about">حول المؤسسة</a><a href="index.html#goals">الأهداف</a><a href="news.php" class="on">الأخبار</a><a href="index.html#structure">الهيكل التنظيمي</a><a href="index.html#contact" class="cta">تواصل معنا</a></nav><button id="mb" aria-label="القائمة" onclick="document.getElementById(\'nv\').classList.toggle(\'open\')"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button></div></header>';
}
function pub_hero($title,$sub,$h1=true){
  $t=$h1?'h1':'p';
  echo '<section class="hero"><div class="w"><span class="pill">● أخبار ونشاطات المؤسسة</span><'.$t.' class="ht">'.e($title).'</'.$t.'><p class="hs">'.e($sub).'</p></div></section>';
}
function pub_foot(){
  echo '<footer><div class="w">© '.date('Y').' جميع الحقوق محفوظة لمؤسسة درع الوطن في العراق لدعم القوات المسلحة العراقية</div></footer></body></html>';
}
function pub_css(){ return <<<'CSS'
*{box-sizing:border-box}body{margin:0;font-family:Cairo,Tahoma,sans-serif;background:#f8fafc;color:#0f172a;line-height:1.9}
a{color:inherit;text-decoration:none}.w{max-width:1100px;margin:auto;padding:0 18px}
header{background:rgba(15,23,42,.97);color:#fff;border-bottom:1px solid rgba(200,162,74,.3);position:sticky;top:0;z-index:50;box-shadow:0 4px 14px rgba(0,0,0,.25)}
.bar{display:flex;align-items:center;justify-content:space-between;gap:12px;height:80px}
.brand{display:flex;align-items:center;gap:12px}.lg{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#d4af37,#a88332);padding:2px;display:block;flex-shrink:0}.lg>span{width:100%;height:100%;background:#0f172a;border-radius:10px;display:flex;align-items:center;justify-content:center}
.bt{display:flex;flex-direction:column;line-height:1.3}.bt b{font-weight:800;font-size:17px;color:#fff}.bt small{color:#d4af37;font-size:12px;font-weight:700}
nav{display:flex;align-items:center;gap:26px;font-size:14px;font-weight:700;color:#e2e8f0}nav a:hover,nav a.on{color:#d4af37}
nav a.cta{padding:10px 20px;border-radius:12px;background:linear-gradient(270deg,#d4af37,#c8a24a);color:#090e1a}nav a.cta:hover{color:#090e1a;filter:brightness(1.1)}
#mb{display:none;background:none;color:#d4af37;border:1px solid rgba(200,162,74,.3);border-radius:12px;padding:10px;cursor:pointer}
@media(max-width:1023px){#mb{display:block}nav{display:none;position:absolute;top:80px;inset-inline:0;background:#0f172a;flex-direction:column;align-items:stretch;gap:0;padding:10px 18px 16px;border-bottom:1px solid rgba(200,162,74,.3)}nav.open{display:flex}nav a{padding:12px 14px;border-radius:12px}nav a.cta{text-align:center;margin-top:8px}}
.hero{background:radial-gradient(circle at 20% 50%,rgba(200,162,74,.15),transparent 50%),linear-gradient(135deg,rgba(15,23,42,.97),rgba(20,43,36,.95));color:#fff;text-align:center;padding:56px 0 64px;position:relative;overflow:hidden}
.hero::before{content:"";position:absolute;inset:0;opacity:.1;background-image:radial-gradient(#d4af37 1px,transparent 1px);background-size:32px 32px}.hero .w{position:relative}
.pill{display:inline-block;padding:6px 18px;border-radius:99px;background:rgba(200,162,74,.15);border:1px solid rgba(212,175,55,.35);color:#d4af37;font-size:13px;font-weight:700;margin-bottom:16px}
.ht{font-size:clamp(26px,5vw,44px);font-weight:900;line-height:1.5;margin:0 0 8px;background:linear-gradient(90deg,#d4af37,#f3e5ab,#c8a24a);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.hs{color:#e2e8f0;font-size:clamp(15px,2.4vw,19px);margin:0 auto;max-width:640px}
h1{font-size:30px;margin:0 0 6px;font-weight:800}.bd{width:70px;height:4px;background:#c8a24a;border-radius:2px;margin-bottom:22px}
main{padding-top:30px}
.f{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:22px}.f input,.f select,.f button{font-family:inherit;font-size:15px;padding:9px 14px;border-radius:10px;border:1px solid #cbd5e1;background:#fff}
.f input{flex:1;min-width:180px}.f button{background:linear-gradient(270deg,#d4af37,#c8a24a);color:#090e1a;border-color:transparent;font-weight:800;cursor:pointer;border-radius:12px}
.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:20px}
.c{background:#fff;border:1px solid #e2e8f0;border-radius:16px;border-top:4px solid #c8a24a;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 2px 8px rgba(0,0,0,.06)}
.c:hover{box-shadow:0 8px 22px rgba(0,0,0,.12)}.c img{width:100%;height:170px;object-fit:cover}.cb{padding:18px;display:flex;flex-direction:column;flex:1}
.t{display:flex;justify-content:space-between;gap:8px;font-size:12px;color:#64748b;margin-bottom:8px}
.tag{background:#0f172a;color:#d4af37;padding:1px 10px;border-radius:20px;font-weight:700}
.c h2{font-size:17px;margin:0 0 8px;line-height:1.6}.c p{margin:0 0 12px;color:#475569;font-size:14px;flex:1}.more{font-weight:800;font-size:14px;color:#a88332}
.pg{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;margin:30px 0}.pg a,.pg span{padding:6px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff}.pg span{background:#0f172a;color:#d4af37;border-color:#0f172a}
article{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:26px;margin:30px 0}article h1{margin-top:6px;line-height:1.6}
.ct{font-size:17px}.hero{width:100%;max-height:420px;object-fit:cover;border-radius:12px;margin:12px 0}.rel{margin-bottom:40px}
footer{background:#090e1a;color:#cbd5e1;text-align:center;padding:22px 0;font-size:13px;margin-top:40px;border-top:3px solid #c8a24a}.empty{padding:50px;text-align:center;color:#64748b}
CSS;
}
function news_card($n){
  $c=cfg('cats'); $lbl=isset($c[$n['category']])?$c[$n['category']]:$n['category'];
  $h='<a class="c" href="news.php?id='.(int)$n['id'].'">';
  if(!empty($n['image'])) $h.='<img src="uploads/'.e($n['image']).'" alt="'.e($n['title']).'" loading="lazy">';
  return $h.'<div class="cb"><div class="t"><span class="tag">'.e($lbl).'</span><span>'.ar_date($n['published_at']).'</span></div><h2>'.e($n['title']).'</h2><p>'.e(cut((string)$n['summary'],150)).'</p><span class="more">اقرأ التفاصيل ←</span></div></a>';
}
