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
  $u=getenv('SUPABASE_DB_URL');
  if(!$u){ http_response_code(503); header('Content-Type: text/plain; charset=utf-8'); exit('SUPABASE_DB_URL is not set'); }
  $c=parse_url($u); parse_str(isset($c['query'])?$c['query']:'',$q); $ssl=preg_match('/^(require|disable|prefer)$/',isset($q['sslmode'])?$q['sslmode']:'')?$q['sslmode']:'require';
  $dsn='pgsql:host='.$c['host'].';port='.(isset($c['port'])?$c['port']:5432).';dbname='.ltrim(isset($c['path'])?$c['path']:'/postgres','/').';sslmode='.$ssl.';connect_timeout=10';
  $pdo=new PDO($dsn,rawurldecode(isset($c['user'])?$c['user']:''),rawurldecode(isset($c['pass'])?$c['pass']:''),[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>true,   // متوافق مع Supavisor (pooler)
    PDO::ATTR_PERSISTENT=>true,         // يتجنب كلفة إعادة الاتصال بكل طلب
  ]);
  legacy_import($pdo);
  return $pdo;
}
// نقل لمرة واحدة من قاعدة SQLite القديمة (إن وُجدت) إلى Supabase: الأخبار والإعدادات وكلمة المرور والرسائل والإعجابات
function legacy_import($pdo){
  $file=null; foreach([dirname(__DIR__).'/data/news.sqlite','/data/data/news.sqlite'] as $f){ if(@is_file($f)){ $file=$f; break; } }
  if(!$file) return;   // لا ملف قديم: لا استعلام إضافي
  try{
    $pdo->beginTransaction();
    $lk=$pdo->query("SELECT pg_try_advisory_xact_lock(7742001) AS l")->fetch();
    if(empty($lk['l']) || $pdo->query("SELECT 1 FROM wattan_settings WHERE k='legacy_done'")->fetch()){ $pdo->rollBack(); return; }
    $old=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $n=0;
    if(!(int)$pdo->query('SELECT COUNT(*) AS c FROM wattan_news')->fetch()['c']){
      $ins=$pdo->prepare('INSERT INTO wattan_news(id,title,category,summary,content,image,video,location,published_at,status,views) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
      $cols=array_column($old->query('PRAGMA table_info(news)')->fetchAll(),'name');
      foreach($old->query('SELECT * FROM news ORDER BY id')->fetchAll() as $r){
        $ins->execute([$r['id'],$r['title'],$r['category'],$r['summary'],$r['content'],$r['image'],in_array('video',$cols)?$r['video']:null,$r['location'],$r['published_at'],$r['status'],$r['views']]); $n++;
      }
      $pdo->exec("SELECT setval(pg_get_serial_sequence('wattan_news','id'), GREATEST((SELECT COALESCE(MAX(id),0) FROM wattan_news),1))");
      foreach($old->query('SELECT nid,vid FROM likes')->fetchAll() as $r) $pdo->prepare('INSERT INTO wattan_likes(nid,vid) VALUES(?,?) ON CONFLICT DO NOTHING')->execute([$r['nid'],$r['vid']]);
      foreach($old->query('SELECT nid,vid,at FROM seen')->fetchAll() as $r) $pdo->prepare('INSERT INTO wattan_seen(nid,vid,at) VALUES(?,?,?) ON CONFLICT DO NOTHING')->execute([$r['nid'],$r['vid'],$r['at']]);
      foreach($old->query('SELECT k,v FROM settings')->fetchAll() as $r) $pdo->prepare('INSERT INTO wattan_settings(k,v) VALUES(?,?) ON CONFLICT(k) DO NOTHING')->execute([$r['k'],$r['v']]);
      foreach($old->query('SELECT name,contact,subject,body,status,created_at FROM messages ORDER BY id')->fetchAll() as $r) $pdo->prepare('INSERT INTO wattan_messages(name,contact,subject,body,status,created_at) VALUES(?,?,?,?,?,?)')->execute([$r['name'],$r['contact'],$r['subject'],$r['body'],$r['status'],$r['created_at']]);
    }
    $pdo->prepare("INSERT INTO wattan_settings(k,v) VALUES('legacy_done',?) ON CONFLICT(k) DO NOTHING")->execute(["imported $n news"]);
    $pdo->commit();
    unset($old); @rename($file,$file.'.imported');   // لا يُعاد الاستيراد ولا تُفحص القاعدة كل طلب
    error_log("wattan: legacy sqlite imported ($n news)");
  }catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); error_log('wattan: legacy import skipped: '.$e->getMessage()); }
}
function getset($k){ $s=db()->prepare('SELECT v FROM wattan_settings WHERE k=?'); $s->execute([$k]); $r=$s->fetch(); return $r?$r['v']:null; }
function setset($k,$v){ db()->prepare('INSERT INTO wattan_settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=EXCLUDED.v')->execute([$k,(string)$v]); }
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
  $r=$pdo->prepare('SELECT n,t FROM wattan_rl WHERE k=?'); $r->execute([$k]); $x=$r->fetch();
  if(!$x || $now-(int)$x['t']>$secs){ $pdo->prepare('INSERT INTO wattan_rl(k,n,t) VALUES(?,1,?) ON CONFLICT(k) DO UPDATE SET n=1,t=EXCLUDED.t')->execute([$k,$now]); return true; }
  if((int)$x['n']>=$max) return false;
  $pdo->prepare('UPDATE wattan_rl SET n=n+1 WHERE k=?')->execute([$k]); return true;
}
function is_bot(){ return (bool)preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|embed|curl|wget|headless/i',(string)($_SERVER['HTTP_USER_AGENT']??'')); }
function count_view($id){
  $pdo=db(); $v=voter(); $now=time();
  $r=$pdo->prepare('SELECT at FROM wattan_seen WHERE nid=? AND vid=?'); $r->execute([$id,$v]); $x=$r->fetch();
  if($x && $now-(int)$x['at']<21600) return false;
  $pdo->prepare('INSERT INTO wattan_seen(nid,vid,at) VALUES(?,?,?) ON CONFLICT(nid,vid) DO UPDATE SET at=EXCLUDED.at')->execute([$id,$v,$now]);
  $pdo->prepare('UPDATE wattan_news SET views=views+1 WHERE id=?')->execute([$id]); return true;
}
// ---- إعدادات التواصل والروابط (تُعدَّل من لوحة التحكم) ----
function contact_keys(){ return ['addr'=>'العنوان','email'=>'البريد الإلكتروني','phone'=>'الهاتف','hours'=>'أوقات الدوام','fb'=>'فيسبوك','x'=>'إكس (تويتر)','ig'=>'إنستغرام','tg'=>'تيليغرام']; }
function safe_url($u){ $u=trim((string)$u); return preg_match('~^https?://[^\s<>"\']+$~i',$u)?$u:''; }
function official_links(){ $j=json_decode((string)getset('links'),true); return is_array($j)?$j:[]; }
// ---- التخزين الدائم: Supabase Storage (يتطلب المتغير SUPABASE_SERVICE_KEY) ----
function sb_base(){ return rtrim(getenv('SUPABASE_URL') ?: 'https://xlbgcvoldlmvkjlnqjun.supabase.co','/'); }
function sb_key(){ return (string)getenv('SUPABASE_SERVICE_KEY'); }
function sb_req($method,$path,$body=null,$ctype='application/json',$timeout=120){
  $ch=curl_init(sb_base().'/storage/v1/'.$path);
  $h=['apikey: '.sb_key()]; if(strpos(sb_key(),'sb_')!==0) $h[]='Authorization: Bearer '.sb_key();   // المفاتيح الجديدة sb_secret_ تُرسل في apikey فقط
  if($ctype) $h[]='Content-Type: '.$ctype;
  curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>$h,CURLOPT_TIMEOUT=>$timeout,CURLOPT_CONNECTTIMEOUT=>10]);
  if($body!==null) curl_setopt($ch,CURLOPT_POSTFIELDS,$body);
  $out=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
  return [$code,$out];
}
function sb_put($bucket,$path,$tmp,$mime){ list($c,$o)=sb_req('POST','object/'.$bucket.'/'.$path,file_get_contents($tmp),$mime); if($c<200||$c>=300) error_log("wattan: storage upload failed $c ".substr((string)$o,0,200)); return $c>=200&&$c<300; }
function sb_del($bucket,$path){ sb_req('DELETE','object/'.$bucket.'/'.$path); }
function sb_media_url($path){ return sb_base().'/storage/v1/object/public/wattan-media/'.$path; }
function sb_sign($bucket,$path,$secs=300){
  list($c,$o)=sb_req('POST','object/sign/'.$bucket.'/'.$path,json_encode(['expiresIn'=>$secs])); if($c!==200) return '';
  $j=json_decode((string)$o,true); return isset($j['signedURL'])?sb_base().'/storage/v1'.$j['signedURL']:'';
}
// الصور القديمة تبقى بأسمائها المحلية (uploads/)، والجديدة تُحفظ كرابط كامل في Supabase
function media_url($v,$pre=''){ if(!$v) return ''; return preg_match('~^https?://~',$v)?$v:$pre.'uploads/'.$v; }
// جلسة طويلة: 400 يوم (أقصى ما تقبله المتصفحات) وتتجدد مع كل زيارة، وتُحفظ في القرص الدائم حتى لا تضيع عند كل نشر
function start(){
  if(session_status()!==PHP_SESSION_NONE) return;
  $life=400*86400;
  $https=!empty($_SERVER['HTTPS'])||(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https');
  if(is_dir('/data')){
    if(!is_dir('/data/sessions')) @mkdir('/data/sessions',0700,true);
    if(is_dir('/data/sessions')) session_save_path('/data/sessions');
  }
  ini_set('session.gc_maxlifetime',(string)$life);
  ini_set('session.use_strict_mode','1');
  $opt=['path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>$https];
  session_set_cookie_params(['lifetime'=>$life]+$opt);
  session_start();
  if(!empty($_SESSION['ok'])){ $_SESSION['seen']=time(); setcookie(session_name(),session_id(),['expires'=>time()+$life]+$opt); }
}
function csrf(){ if(empty($_SESSION['t'])) $_SESSION['t']=bin2hex(random_bytes(16)); return $_SESSION['t']; }
function csrf_field(){ return '<input type="hidden" name="_t" value="'.e(csrf()).'">'; }
function csrf_ok(){ return isset($_POST['_t'],$_SESSION['t']) && hash_equals($_SESSION['t'],$_POST['_t']); }

function pub_head($title,$desc,$path,$img='/og-image.png',$extra='',$type='website'){
  $u=cfg('site_url');
  echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
  echo '<title>'.e($title).'</title><meta name="description" content="'.e($desc).'">';
  echo '<link rel="canonical" href="'.e($u.$path).'">';
  echo '<meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($desc).'"><meta property="og:type" content="'.e($type).'"><meta property="og:locale" content="ar_IQ"><meta property="og:url" content="'.e($u.$path).'"><meta property="og:image" content="'.e(preg_match('~^https?://~',$img)?$img:$u.$img).'"><meta name="twitter:card" content="summary_large_image">';
  echo $extra;
  echo '<link rel="icon" type="image/png" href="logo.png"><link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet"><style>'.pub_css().'</style></head><body>';
  echo '<header><div class="w bar"><a class="brand" href="index.html"><img src="logo.png" alt="" width="40" height="51" style="height:50px;width:auto;flex-shrink:0"><span class="bt"><b>مؤسسة درع الوطن</b><small>لدعم القوات المسلحة العراقية</small></span></a><nav id="nv"><a href="index.html#home">الرئيسية</a><a href="index.html#about">حول المؤسسة</a><a href="index.html#goals">الأهداف</a><a href="news.php" class="on">الأخبار</a><a href="index.html#structure">الهيكل التنظيمي</a><a href="index.html#contact" class="cta">تواصل معنا</a></nav><button id="mb" aria-label="القائمة" onclick="document.getElementById(\'nv\').classList.toggle(\'open\')"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button></div></header>';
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
.eng{display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:24px 0 4px;padding-top:14px;border-top:1px solid #e2e8f0;font-size:14px;color:#64748b}.eng .el{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:none;color:inherit;font:inherit;font-weight:700;border:0;text-decoration:none;transition:background .15s,color .15s}.eng button.el{cursor:pointer}.eng button.el:hover,.eng a.el:hover{background:#f1f5f9}.eng .el svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}.eng .el.on{color:#d6336c}.eng .el.on svg{fill:#d6336c;stroke:#d6336c}
.shr{margin:28px 0 8px;padding:16px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;display:flex;flex-direction:column;gap:10px}.shr b{font-size:15px}.shr input{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;font-size:13px;background:#f8fafc;color:#334155}.shr div{display:flex;gap:10px}.shr button,.shr a{flex:1;text-align:center;padding:11px 14px;border-radius:12px;font:inherit;font-weight:800;font-size:14px;cursor:pointer;border:0}.shr button{background:#0f172a;color:#d4af37}.shr a{background:#25d366;color:#052e16}
.hero{background:linear-gradient(135deg,rgba(13,23,43,.72),rgba(40,20,30,.66)),url(/img/bg-news.jpg) center/cover no-repeat #0d172b;color:#fff;text-align:center;padding:56px 0 64px;position:relative;overflow:hidden}
.hero::before{content:"";position:absolute;inset:0;opacity:.1;background-image:radial-gradient(#d4af37 1px,transparent 1px);background-size:32px 32px}.hero .w{position:relative}.hero .ht,.hero .hs{text-shadow:0 2px 8px rgba(0,0,0,.85)}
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
  $h='<a class="c" href="'.(isset($n['num'])?'/'.(int)$n['num']:'news.php?id='.(int)$n['id']).'">';
  if(!empty($n['image'])) $h.='<img src="'.e(media_url($n['image'],'/')).'" alt="'.e($n['title']).'" loading="lazy">';
  return $h.'<div class="cb"><div class="t"><span class="tag">'.e($lbl).'</span><span>'.ar_date($n['published_at']).'</span></div><h2>'.e($n['title']).'</h2><p>'.e(cut((string)$n['summary'],150)).'</p><span class="more">اقرأ التفاصيل ←</span></div></a>';
}
