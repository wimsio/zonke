<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
try { if(!in_array('mysql',PDO::getAvailableDrivers(),true))throw new RuntimeException('pdo_mysql required');$r=\Zonke\migrate(in_array('--status',$argv,true));foreach($r['history'] as $m)echo $m['version'].' '.$m['state'].PHP_EOL;echo 'Tables: '.$r['tables'].PHP_EOL; }
catch(Throwable $e){fwrite(STDERR,'Migration failed. No automatic rollback. Review docs/CPANEL.md and database schema locally. Reference: '.\Zonke\logFailure($e).PHP_EOL);exit(1);}
