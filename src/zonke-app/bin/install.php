<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
try { if(PHP_VERSION_ID<80300||PHP_INT_SIZE!==8||!in_array('mysql',PDO::getAvailableDrivers(),true))throw new RuntimeException('64-bit PHP 8.3+ and pdo_mysql required');\Zonke\initializeSecurityKey();\Zonke\migrate();echo "Schema installed. Next: php bin/create-admin.php\n"; }
catch(Throwable $e){fwrite(STDERR,'Installation failed. Check private storage, MySQL and migration prerequisites. Reference: '.\Zonke\logFailure($e).PHP_EOL);exit(1);}
