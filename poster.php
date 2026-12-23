<?php
// صورة معاينة من لقطة داخل الفيديو (للمشاركة على واتساب وفيسبوك وتيليغرام) — تُولَّد مرة واحدة وتُحفظ
require __DIR__ . '/inc/lib.php';
$num=(int)($_GET['num']??0);
$dir=__DIR__.'/uploads/posters'; $file=$dir.'/'.$num.'.jpg';
function out($f){ header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=604800'); header('Content-Length: '.filesize($f)); readfile($f); exit; }
if($num<=0){ http_response_code(404); exit; }
if(is_file($file) && filesize($file)>1000) out($file);
$s=db()->prepare("SELECT video FROM wattan_news WHERE num=? AND status=1 AND video IS NOT NULL AND video<>''");
$s->execute([$num]); $v=$s->fetchColumn();
if(!$v){ http_response_code(404); exit; }
$src=preg_match('~^https://~',$v)?$v:(preg_match('~^[\w.\-]+$~',$v)&&is_file(__DIR__.'/uploads/'.$v)?__DIR__.'/uploads/'.$v:'');
if($src===''){ header('Location: /og-image.png',true,302); exit; }
if(!is_dir($dir)) @mkdir($dir,0775,true);
$tmp=$file.'.'.getmypid().'.tmp';
foreach(['1','0'] as $ss){
  $cmd='timeout 25 ffmpeg -loglevel error -y -ss '.$ss.' -i '.escapeshellarg($src).' -frames:v 1 -vf '.escapeshellarg('scale=1200:-2').' -q:v 3 -f image2 '.escapeshellarg($tmp).' 2>&1';
  @exec($cmd,$o,$rc);
  if($rc===0 && is_file($tmp) && filesize($tmp)>1000) break;
}
if(is_file($tmp) && filesize($tmp)>1000){ rename($tmp,$file); out($file); }
@unlink($tmp);
header('Location: /og-image.png',true,302);
