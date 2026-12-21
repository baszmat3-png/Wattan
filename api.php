<?php
require __DIR__ . '/inc/lib.php';
header('Content-Type: application/json; charset=utf-8');
$a=isset($_GET['a'])?$_GET['a']:'';
function out($d,$code=200,$cache='no-store'){ http_response_code($code); header('Cache-Control: '.$cache); echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function mine_likes($pdo){
  $v=voter(); $s=$pdo->prepare('SELECT nid FROM likes WHERE vid=?'); $s->execute([$v]);
  return array_map('intval',array_column($s->fetchAll(),'nid'));
}
$pdo=db(); $cats=cfg('cats');

// قائمة الأخبار المنشورة مع المشاهدات والإعجابات
if($a==='list'){
  $n=max(1,min(100,(int)(isset($_GET['limit'])?$_GET['limit']:50)));
  $s=$pdo->prepare('SELECT n.id,n.title,n.category,n.summary,n.content,n.image,n.video,n.location,n.published_at,n.views,(SELECT COUNT(*) FROM likes l WHERE l.nid=n.id) AS likes FROM news n WHERE n.status=1 AND n.published_at<=? ORDER BY n.published_at DESC,n.id DESC LIMIT '.$n);
  $s->execute([date('Y-m-d')]); $items=[];
  foreach($s->fetchAll() as $r){
    $items[]=['id'=>(int)$r['id'],'cat'=>$r['category'],'catLabel'=>isset($cats[$r['category']])?$cats[$r['category']]:$r['category'],'title'=>$r['title'],'summary'=>$r['summary'],'content'=>$r['content'],'image'=>$r['image']?'uploads/'.$r['image']:'','video'=>$r['video']?'uploads/'.$r['video']:'','location'=>$r['location'],'date'=>ar_date($r['published_at']),'views'=>(int)$r['views'],'likes'=>(int)$r['likes'],'url'=>'news.php?id='.(int)$r['id']];
  }
  out(['items'=>$items,'mine'=>mine_likes($pdo)]);
}
// تسجيل مشاهدة / إعجاب
if(($a==='view'||$a==='like') && $_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)(isset($_GET['id'])?$_GET['id']:0);
  if(!rate_ok('eng',120,600)) out(['error'=>'too_many'],429);
  $r=$pdo->prepare('SELECT id FROM news WHERE id=? AND status=1'); $r->execute([$id]); if(!$r->fetch()) out(['error'=>'not_found'],404);
  $v=voter();
  if($a==='view') count_view($id);
  else {
    $d=$pdo->prepare('DELETE FROM likes WHERE nid=? AND vid=?'); $d->execute([$id,$v]);
    if(!$d->rowCount()) $pdo->prepare('INSERT OR IGNORE INTO likes(nid,vid) VALUES(?,?)')->execute([$id,$v]);
  }
  $q=$pdo->prepare('SELECT views,(SELECT COUNT(*) FROM likes WHERE nid=?) AS likes,(SELECT COUNT(*) FROM likes WHERE nid=? AND vid=?) AS liked FROM news WHERE id=?'); $q->execute([$id,$id,$v,$id]); $x=$q->fetch();
  out(['views'=>(int)$x['views'],'likes'=>(int)$x['likes'],'liked'=>(bool)$x['liked']]);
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
  $pdo->prepare('INSERT INTO messages(name,contact,subject,body,created_at) VALUES(?,?,?,?,?)')->execute([$name,$contact,$subject,$body,time()]);
  out(['ok'=>true]);
}
// الواجهة القديمة: ?latest=N
header('Cache-Control: public, max-age=120');
$n=max(1,min(12,(int)(isset($_GET['latest'])?$_GET['latest']:3)));
$s=$pdo->prepare('SELECT id,title,category,summary,published_at FROM news WHERE status=1 AND published_at<=? ORDER BY published_at DESC,id DESC LIMIT '.$n);
$s->execute([date('Y-m-d')]); $outl=[];
foreach($s->fetchAll() as $r){
  $outl[]=['id'=>(int)$r['id'],'title'=>$r['title'],'summary'=>$r['summary'],'category'=>isset($cats[$r['category']])?$cats[$r['category']]:$r['category'],'date'=>ar_date($r['published_at']),'url'=>'news.php?id='.(int)$r['id']];
}
echo json_encode($outl,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
