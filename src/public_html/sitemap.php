<?php
declare(strict_types=1);
// Public XML sitemap: only public routes and public listings. No session or mutations.
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');header('X-Robots-Tag: noindex');
function sitemapUnavailable(): never { http_response_code(503);header('Content-Type: text/plain; charset=UTF-8');header('Retry-After: 300');echo 'Sitemap temporarily unavailable.';exit; }
$root=realpath(dirname(__DIR__).'/zonke-app');$doc=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
if(!$root||!$doc||$root===$doc||str_starts_with($root,$doc.DIRECTORY_SEPARATOR)||!is_file($root.'/app/bootstrap.php'))sitemapUnavailable();
try {
    require $root.'/app/bootstrap.php';
    if(is_file($root.'/storage/security/maintenance.enable'))sitemapUnavailable();
    $base=\Zonke\config()['base_url'];\Zonke\schemaReady();
    $cms=\Zonke\studioLive();$urls=[];foreach(['home','jobs','talents'] as $r)$urls[]=\Zonke\publicSiteUrl($base,$r);$urls[]=\Zonke\publicSiteUrl($base,'home',['lang'=>'fr']);foreach(['blog'=>(bool)\Zonke\studioPublicEntries($cms,'article'),'faq'=>(bool)$cms['faqs']]as $r=>$visible)if($visible){$urls[]=\Zonke\publicSiteUrl($base,$r);$urls[]=\Zonke\publicSiteUrl($base,$r,['lang'=>'fr']);}foreach($cms['entries']as $r)if($r['published']){foreach(['en','fr']as $l)$urls[]=\Zonke\publicSiteUrl($base,$r['kind'],['slug'=>$r['slug']]+($l==='fr'?['lang'=>'fr']:[]));}
    foreach(\Zonke\all('SELECT slug FROM content_pages WHERE published=1 ORDER BY id LIMIT 1000') as $r){if(!isset($cms['entries']['page:'.$r['slug']])&&preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$r['slug']))$urls[]=\Zonke\publicSiteUrl($base,'page',['slug'=>$r['slug']]);}
    // Bounded queries, using exactly the existing public visibility conditions.
    foreach(\Zonke\all('SELECT j.id FROM jobs j JOIN categories c ON c.id=j.category_id JOIN users u ON u.id=j.buyer_id LEFT JOIN market_job_details d ON d.job_id=j.id WHERE '.\Zonke\publicJobCondition().' ORDER BY j.id DESC LIMIT 1000') as $r)$urls[]=\Zonke\publicSiteUrl($base,'job',['id'=>(int)$r['id']]);
    foreach(\Zonke\all('SELECT u.id FROM users u WHERE '.\Zonke\talentCondition().' ORDER BY u.id DESC LIMIT 1000') as $r)$urls[]=\Zonke\publicSiteUrl($base,'talent',['id'=>(int)$r['id']]);
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach(array_unique($urls) as $u)echo '<url><loc>'.htmlspecialchars($u,ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</loc></url>'."\n";
    echo '</urlset>'."\n";
}catch(Throwable){sitemapUnavailable();}
