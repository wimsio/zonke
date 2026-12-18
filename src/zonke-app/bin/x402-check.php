<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/community.php';
require_once dirname(__DIR__).'/app/gateway064.php';
if(!Zonke\enabled64())exit("Preprod disabled\n");
foreach(Zonke\all("SELECT id FROM z64_orders WHERE state IN ('signed','pending') ORDER BY checked,id LIMIT 12") as $r){
    try{Zonke\reconcile64((int)$r['id']);}catch(Throwable){echo "Check deferred for #".(int)$r['id']."\n";}
}

foreach(Zonke\all("SELECT * FROM z64_orders WHERE state='quoted' AND rail IN ('ada','usdcx') AND expires>? ORDER BY checked,id LIMIT 8",[time()-300]) as $o){
    try{Zonke\discover64($o,Zonke\remote64());Zonke\reconcile64((int)$o['id']);}catch(Throwable){echo "Discovery deferred for #".(int)$o['id']."\n";}
}
