<?php
require __DIR__ . '/inc/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=120');
$n=max(1,min(12,(int)(isset($_GET['latest'])?$_GET['latest']:3)));
$s=db()->prepare('SELECT id,title,category,summary,published_at FROM news WHERE status=1 AND published_at<=? ORDER BY published_at DESC,id DESC LIMIT '.$n);
$s->execute([date('Y-m-d')]); $cats=cfg('cats'); $out=[];
foreach($s->fetchAll() as $r){
  $out[]=['id'=>(int)$r['id'],'title'=>$r['title'],'summary'=>$r['summary'],'category'=>isset($cats[$r['category']])?$cats[$r['category']]:$r['category'],'date'=>ar_date($r['published_at']),'url'=>'news.php?id='.(int)$r['id']];
}
echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
