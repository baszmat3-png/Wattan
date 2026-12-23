<?php
require __DIR__ . '/inc/lib.php';
$pdo=db(); $cats=cfg('cats'); $today=date('Y-m-d');

if(isset($_GET['id'])||isset($_GET['num'])){
  $byNum=isset($_GET['num']);
  $s=$pdo->prepare('SELECT * FROM wattan_news WHERE '.($byNum?'num':'id').'=? AND status=1 AND published_at<=?');
  $s->execute([(int)($byNum?$_GET['num']:$_GET['id']),$today]); $n=$s->fetch();
  if(!$n){
    http_response_code(404);
    pub_head('الخبر غير موجود | مؤسسة درع الوطن','','/news.php');
    echo '<main class="w"><h1>الخبر غير موجود</h1><p><a class="more" href="news.php">← العودة إلى الأخبار</a></p></main>';
    pub_foot(); exit;
  }
  if(!$byNum){ header('Location: /'.(int)$n['num'],true,301); exit; }   // الرابط القديم يتحول إلى الرابط الرقمي
  if(!is_bot()) count_view((int)$n['id']);
  $vv=voter();
  $q=$pdo->prepare('SELECT views,shares,GREATEST(0,(SELECT COUNT(*) FROM wattan_likes WHERE nid=?)+likes_extra) AS likes,(SELECT COUNT(*) FROM wattan_likes WHERE nid=? AND vid=?) AS liked FROM wattan_news WHERE id=?');
  $q->execute([(int)$n['id'],(int)$n['id'],$vv,(int)$n['id']]); $cn=$q->fetch();
  $u=cfg('site_url'); $path='/'.(int)$n['num'];
  $catimg=['field'=>'/img/news-field.jpg','statement'=>'/img/news-statement.jpg','factcheck'=>'/img/news-factcheck.jpg'];
  $dimg=isset($catimg[$n['category']])?$catimg[$n['category']]:'/og-image.png';
  $img=$n['image']?media_url($n['image'],'/'):($n['video']?'/poster.php?num='.(int)$n['num']:$dimg);
  $desc=$n['summary']?$n['summary']:cut(strip_tags($n['content']),160);
  $ld=['@context'=>'https://schema.org','@type'=>'NewsArticle','headline'=>$n['title'],'datePublished'=>$n['published_at'],'inLanguage'=>'ar','mainEntityOfPage'=>$u.$path,'image'=>[$u.$img],
    'author'=>['@type'=>'Organization','name'=>'مؤسسة درع الوطن'],
    'publisher'=>['@type'=>'Organization','name'=>'مؤسسة درع الوطن في العراق لدعم القوات المسلحة العراقية','logo'=>['@type'=>'ImageObject','url'=>$u.'/og-image.png']]];
  $extra='<script type="application/ld+json">'.json_encode($ld,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG).'</script>';
  if(!empty($n['video'])){ $vu=media_url($n['video'],$u.'/'); $vu=preg_match('~^https?://~',$vu)?$vu:$u.'/'.ltrim($vu,'/');
    $extra.='<meta property="og:video" content="'.e($vu).'"><meta property="og:video:secure_url" content="'.e($vu).'"><meta property="og:video:type" content="'.(preg_match('~\.webm($|\?)~i',$vu)?'video/webm':'video/mp4').'"><meta property="og:video:width" content="720"><meta property="og:video:height" content="1280">'; }
  pub_head($n['title'].' | مؤسسة درع الوطن',$desc,$path,$img,$extra,'article');
  $lbl=isset($cats[$n['category']])?$cats[$n['category']]:$n['category'];
  pub_hero('أرشيف الأخبار والنشاطات','تغطيات وبيانات وتوضيحات مؤسسة درع الوطن',false);
  echo '<main class="w"><article><div class="t"><span class="tag">'.e($lbl).'</span><span>'.ar_date($n['published_at']).($n['location']?' • '.e($n['location']):'').'</span><span>• خبر رقم '.(int)$n['num'].'</span></div><h1>'.e($n['title']).'</h1>';
  if(!empty($n['video'])) echo '<video class="hero" src="'.e(media_url($n['video'])).'"'.($n['image']?' poster="'.e(media_url($n['image'])).'"':'').' controls playsinline preload="metadata" style="background:#000;object-fit:contain"></video>';
  elseif($n['image']) echo '<img class="hero" src="'.e(media_url($n['image'])).'" alt="'.e($n['title']).'">';
  elseif($dimg!=='/og-image.png') echo '<img class="hero" src="'.e($dimg).'" alt="">';
  echo '<div class="ct">'.nl2br(e($n['content'])).'</div>';
  echo '<div class="eng"><span class="el" title="المشاهدات"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><b id="nvw">'.number_format((int)$cn['views']).'</b></span>'
    .'<button type="button" class="el'.($cn['liked']?' on':'').'" id="nlk" aria-label="إعجاب" title="إعجاب"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-8-5.3-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.7-8 11-8 11z"/></svg><b id="nlc">'.number_format((int)$cn['likes']).'</b></button>'
    .'<a class="el" href="#shr" title="المشاركات"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg><b id="nsh">'.number_format((int)$cn['shares']).'</b></a></div>';
  $shareUrl=$u.$path; $waUrl='https://wa.me/?text='.rawurlencode($n['title']."\n".$shareUrl);
  echo '<div class="shr" id="shr"><b>مشاركة الخبر رقم '.(int)$n['num'].'</b><input id="shu" readonly dir="ltr" value="'.e($shareUrl).'"><div><button type="button" id="shc">نسخ الرابط</button><a id="shw" href="'.e($waUrl).'" target="_blank" rel="noopener">واتساب</a></div></div></article>';
  echo '<script>(function(){var id='.(int)$n['id'].',u=document.getElementById("shu"),c=document.getElementById("shc");function fm(x){return Number(x||0).toLocaleString("en-US")}function cnt(){try{fetch("/api.php?a=share&id="+id,{method:"POST"}).then(function(r){return r.json()}).then(function(d){if(d&&typeof d.shares==="number")document.getElementById("nsh").textContent=fm(d.shares)}).catch(function(){})}catch(e){}}var lk=document.getElementById("nlk");lk.onclick=function(){try{fetch("/api.php?a=like&id="+id,{method:"POST"}).then(function(r){return r.json()}).then(function(d){if(d&&typeof d.likes==="number"){document.getElementById("nlc").textContent=fm(d.likes);lk.classList.toggle("on",!!d.liked)}}).catch(function(){})}catch(e){}};c.onclick=function(){u.select();var ok=false;try{ok=navigator.clipboard?(navigator.clipboard.writeText(u.value),true):document.execCommand("copy")}catch(e){try{ok=document.execCommand("copy")}catch(_){}}c.textContent=ok?"تم النسخ ✓":"انسخه يدوياً";setTimeout(function(){c.textContent="نسخ الرابط"},2000);cnt()};document.getElementById("shw").onclick=cnt})()</script>';
  $r=$pdo->prepare('SELECT * FROM wattan_news WHERE status=1 AND published_at<=? AND category=? AND id<>? ORDER BY published_at DESC,id DESC LIMIT 3');
  $r->execute([$today,$n['category'],$n['id']]); $rel=$r->fetchAll();
  if($rel){ echo '<div class="rel"><h2>أخبار ذات صلة</h2><div class="g">'; foreach($rel as $x) echo news_card($x); echo '</div></div>'; }
  echo '<p><a class="more" href="news.php">← جميع الأخبار</a></p></main>';
  pub_foot(); exit;
}

// قائمة الأخبار مع بحث وتصفية وترقيم
$q=trim((string)(isset($_GET['q'])?$_GET['q']:'')); $cat=isset($_GET['cat'])?(string)$_GET['cat']:'';
$page=max(1,(int)(isset($_GET['page'])?$_GET['page']:1)); $pp=(int)cfg('per_page');
$w='status=1 AND published_at<=?'; $p=[$today];
if($cat!=='' && isset($cats[$cat])){ $w.=' AND category=?'; $p[]=$cat; } else { $cat=''; }
if($q!==''){ $w.=' AND (title ILIKE ? OR summary ILIKE ? OR content ILIKE ?)'; $like='%'.$q.'%'; array_push($p,$like,$like,$like); }
$c=$pdo->prepare("SELECT COUNT(*) AS c FROM wattan_news WHERE $w"); $c->execute($p); $total=(int)$c->fetch()['c'];
$pages=max(1,(int)ceil($total/$pp)); if($page>$pages) $page=$pages;
$s=$pdo->prepare("SELECT * FROM wattan_news WHERE $w ORDER BY published_at DESC,id DESC LIMIT $pp OFFSET ".(($page-1)*$pp)); $s->execute($p); $rows=$s->fetchAll();
$base=array_filter(['q'=>$q,'cat'=>$cat]);
$path='/news.php'.($page>1?'?page='.$page:'');
pub_head('الأخبار والنشاطات'.($page>1?' - صفحة '.$page:'').' | مؤسسة درع الوطن','آخر أخبار ونشاطات وبيانات مؤسسة درع الوطن في العراق لدعم القوات المسلحة العراقية.',$path);
pub_hero('الأخبار والنشاطات','آخر التغطيات والبيانات الرسمية وتفنيد الشائعات');
echo '<main class="w">';
echo '<form class="f" method="get"><input name="q" value="'.e($q).'" placeholder="ابحث في الأخبار..."><select name="cat"><option value="">كل الأقسام</option>';
foreach($cats as $k=>$v) echo '<option value="'.e($k).'"'.($cat===$k?' selected':'').'>'.e($v).'</option>';
echo '</select><button>بحث</button></form>';
if(!$rows) echo '<div class="empty">لا توجد أخبار مطابقة.</div>';
else { echo '<div class="g">'; foreach($rows as $n) echo news_card($n); echo '</div>'; }
if($pages>1){
  echo '<div class="pg">';
  $lk=function($i,$t) use($base){ return '<a href="?'.e(http_build_query(array_merge($base,['page'=>$i]))).'">'.$t.'</a>'; };
  if($page>1) echo $lk($page-1,'السابق');
  for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++) echo $i==$page?'<span>'.$i.'</span>':$lk($i,$i);
  if($page<$pages) echo $lk($page+1,'التالي');
  echo '</div>';
}
echo '</main>'; pub_foot();
