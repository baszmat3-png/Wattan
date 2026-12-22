<?php
require __DIR__ . '/inc/lib.php';
header('Content-Type: application/json; charset=utf-8');
$a=isset($_GET['a'])?$_GET['a']:'';
function out($d,$code=200,$cache='no-store'){ http_response_code($code); header('Cache-Control: '.$cache); echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function mine_likes($pdo){
  $v=voter(); $s=$pdo->prepare('SELECT nid FROM wattan_likes WHERE vid=?'); $s->execute([$v]);
  return array_map('intval',array_column($s->fetchAll(),'nid'));
}
$pdo=db(); $cats=cfg('cats');

// قائمة الأخبار المنشورة مع المشاهدات والإعجابات
if($a==='list'){
  $n=max(1,min(5000,(int)(isset($_GET['limit'])?$_GET['limit']:5000)));
  $s=$pdo->prepare('SELECT n.id,n.num,n.shares,n.title,n.category,n.summary,n.content,n.image,n.video,n.location,n.published_at,n.views,GREATEST(0,(SELECT COUNT(*) FROM wattan_likes l WHERE l.nid=n.id)+n.likes_extra) AS likes FROM wattan_news n WHERE n.status=1 AND n.published_at<=? ORDER BY n.published_at DESC,n.id DESC LIMIT '.$n);
  $s->execute([date('Y-m-d')]); $items=[];
  foreach($s->fetchAll() as $r){
    $items[]=['id'=>(int)$r['id'],'num'=>(int)$r['num'],'shares'=>(int)$r['shares'],'cat'=>$r['category'],'catLabel'=>isset($cats[$r['category']])?$cats[$r['category']]:$r['category'],'title'=>$r['title'],'summary'=>$r['summary'],'content'=>$r['content'],'image'=>media_url($r['image']),'video'=>media_url($r['video']),'location'=>$r['location'],'date'=>ar_date($r['published_at']),'views'=>(int)$r['views'],'likes'=>(int)$r['likes'],'url'=>'news.php?id='.(int)$r['id']];
  }
  out(['items'=>$items,'mine'=>mine_likes($pdo)]);
}
// تسجيل مشاهدة / إعجاب
if(($a==='view'||$a==='like') && $_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)(isset($_GET['id'])?$_GET['id']:0);
  if(!rate_ok('eng',120,600)) out(['error'=>'too_many'],429);
  $r=$pdo->prepare('SELECT id FROM wattan_news WHERE id=? AND status=1'); $r->execute([$id]); if(!$r->fetch()) out(['error'=>'not_found'],404);
  $v=voter();
  if($a==='view') count_view($id);
  else {
    $d=$pdo->prepare('DELETE FROM wattan_likes WHERE nid=? AND vid=?'); $d->execute([$id,$v]);
    if(!$d->rowCount()) $pdo->prepare('INSERT INTO wattan_likes(nid,vid) VALUES(?,?) ON CONFLICT DO NOTHING')->execute([$id,$v]);
  }
  $q=$pdo->prepare('SELECT views,GREATEST(0,(SELECT COUNT(*) FROM wattan_likes WHERE nid=?)+likes_extra) AS likes,(SELECT COUNT(*) FROM wattan_likes WHERE nid=? AND vid=?) AS liked FROM wattan_news WHERE id=?'); $q->execute([$id,$id,$v,$id]); $x=$q->fetch();
  out(['views'=>(int)$x['views'],'likes'=>(int)$x['likes'],'liked'=>(bool)$x['liked']]);
}
// تسجيل مشاركة (نسخ الرابط أو واتساب): مرة واحدة لكل زائر لكل خبر كل 6 ساعات
if($a==='share' && $_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)(isset($_GET['id'])?$_GET['id']:0);
  if(!rate_ok('shr',60,600)) out(['error'=>'too_many'],429);
  $r=$pdo->prepare('SELECT id FROM wattan_news WHERE id=? AND status=1'); $r->execute([$id]); if(!$r->fetch()) out(['error'=>'not_found'],404);
  if(!is_bot() && rate_ok('shr'.$id.'-'.voter(),1,21600)) $pdo->prepare('UPDATE wattan_news SET shares=shares+1 WHERE id=?')->execute([$id]);
  $q=$pdo->prepare('SELECT shares FROM wattan_news WHERE id=?'); $q->execute([$id]);
  out(['shares'=>(int)$q->fetch()['shares']]);
}
// بيانات التواصل والروابط الرسمية (عامة)
if($a==='settings'){
  $o=[]; foreach(contact_keys() as $k=>$_) $o[$k]=(string)getset('c_'.$k);
  $o['links']=official_links();
  out($o,200,'public, max-age=60');
}
// استقبال رسالة من نموذج التواصل
if($a==='submit' && $_SERVER['REQUEST_METHOD']==='POST'){
  if(!rate_ok('msg',5,3600)) out(['error'=>'too_many'],429);
  $in=$_POST; if(!$in){ $j=json_decode(file_get_contents('php://input'),true); $in=is_array($j)?$j:[]; }
  if(!empty($in['website'])) out(['ok'=>true]); // فخ للروبوتات
  $g=function($k,$m) use($in){ return cut(trim((string)(isset($in[$k])?$in[$k]:'')),$m); };
  $name=$g('name',100); $contact=$g('contact',150); $subject=$g('subject',100); $body=$g('message',3000);
  if($name===''||$contact===''||$body==='') out(['error'=>'missing'],422);
  $pdo->prepare('INSERT INTO wattan_messages(name,contact,subject,body,created_at) VALUES(?,?,?,?,?)')->execute([$name,$contact,$subject,$body,time()]);
  out(['ok'=>true]);
}
// طلب انتماء: بيانات + مرفقات تُحفظ في مخزن خاص (غير علني) ولا تُعرض إلا في لوحة التحكم
if($a==='join' && $_SERVER['REQUEST_METHOD']==='POST'){
  if(!rate_ok('join',4,3600)) out(['error'=>'too_many'],429);
  if(!empty($_POST['website'])) out(['ok'=>true]); // فخ للروبوتات
  if(!$_POST && !$_FILES) out(['error'=>'too_large'],413);
  if(!sb_key()) out(['error'=>'storage'],503);
  $g=function($k,$m){ return cut(trim((string)(isset($_POST[$k])?$_POST[$k]:'')),$m); };
  $types=cfg('member_types'); $govs=cfg('govs'); $labels=cfg('member_files');
  $type=$g('type',20); $name=$g('name',100); $phone=preg_replace('/[^\d+]/','',$g('phone',30)); $gov=$g('governorate',30); $job=$g('job',120); $title=$g('job_title',120); $age=(int)$g('age',3);
  if(!isset($types[$type])||mb_strlen($name,'UTF-8')<3||!preg_match('/^\+?\d{9,15}$/',$phone)||!in_array($gov,$govs,true)||mb_strlen($job,'UTF-8')<2||mb_strlen($title,'UTF-8')<2||$age<15||$age>90) out(['error'=>'invalid'],422);
  $uid=bin2hex(random_bytes(12)); $saved=[]; $paths=[];
  $fail=function($code,$status) use(&$paths){ foreach($paths as $pp) sb_del('wattan-members',$pp); out(['error'=>$code],$status); };
  foreach($labels as $k=>$_){
    $f=isset($_FILES[$k])?$_FILES[$k]:null;
    if(!$f||$f['error']===UPLOAD_ERR_NO_FILE){ if($k==='cert'&&$type==='student') continue; $fail('missing_'.$k,422); }
    if($f['error']!==UPLOAD_ERR_OK||$f['size']>8*1024*1024||$f['size']<1) $fail('bad_'.$k,422);
    $mime=finfo_file(finfo_open(FILEINFO_MIME_TYPE),$f['tmp_name']);
    $ok=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']; if($k==='cert') $ok['application/pdf']='pdf';
    if(!isset($ok[$mime])) $fail('type_'.$k,422);
    $path='m/'.$uid.'/'.$k.'.'.$ok[$mime];
    if(!sb_put('wattan-members',$path,$f['tmp_name'],$mime)) $fail('storage',502);
    $paths[]=$path; $saved[$k]=$path;
  }
  $pdo->prepare('INSERT INTO wattan_members(mtype,name,phone,governorate,job,job_title,age,files,created_at) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$type,$name,$phone,$gov,$job,$title,$age,json_encode($saved),time()]);
  out(['ok'=>true]);
}
// الواجهة القديمة: ?latest=N
header('Cache-Control: public, max-age=120');
$n=max(1,min(12,(int)(isset($_GET['latest'])?$_GET['latest']:3)));
$s=$pdo->prepare('SELECT id,title,category,summary,published_at FROM wattan_news WHERE status=1 AND published_at<=? ORDER BY published_at DESC,id DESC LIMIT '.$n);
$s->execute([date('Y-m-d')]); $outl=[];
foreach($s->fetchAll() as $r){
  $outl[]=['id'=>(int)$r['id'],'title'=>$r['title'],'summary'=>$r['summary'],'category'=>isset($cats[$r['category']])?$cats[$r['category']]:$r['category'],'date'=>ar_date($r['published_at']),'url'=>'news.php?id='.(int)$r['id']];
}
echo json_encode($outl,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
