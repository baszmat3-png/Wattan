<?php
require __DIR__ . '/inc/lib.php';
header('Content-Type: application/xml; charset=utf-8');
$u=cfg('site_url');
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
echo '<url><loc>'.e($u.'/').'</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>'."\n";
echo '<url><loc>'.e($u.'/news.php').'</loc><changefreq>daily</changefreq><priority>0.9</priority></url>'."\n";
$s=db()->prepare('SELECT id,published_at FROM news WHERE status=1 AND published_at<=? ORDER BY published_at DESC,id DESC LIMIT 50000');
$s->execute([date('Y-m-d')]);
foreach($s->fetchAll() as $r) echo '<url><loc>'.e($u.'/news.php?id='.(int)$r['id']).'</loc><lastmod>'.e($r['published_at']).'</lastmod><priority>0.7</priority></url>'."\n";
echo '</urlset>';
