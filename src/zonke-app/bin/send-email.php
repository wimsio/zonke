<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
try {
    $r=\Zonke\processMailQueue(10);
    echo 'Email worker: accepted='.$r['accepted'].'; failed attempts='.$r['failed'].'; '.$r['status'].PHP_EOL;
    exit($r['failed']===0&&in_array($r['status'],['accepted','empty','busy'],true)?0:1);
}catch(Throwable $e){fwrite(STDERR,'Email worker unavailable. Check configuration, schema and transport privately. Reference: '.\Zonke\logFailure($e).PHP_EOL);exit(1);}
