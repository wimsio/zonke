<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
$ok=true;function result(string $label,bool $pass):void{global $ok;echo ($pass?'PASS ':'FAIL ').$label.PHP_EOL;if(!$pass)$ok=false;}
result('64-bit PHP 8.3 or newer',PHP_VERSION_ID>=80300&&PHP_INT_SIZE===8);foreach(['pdo_mysql','fileinfo','openssl','sodium','session']as $extension)result($extension,extension_loaded($extension));
try{$c=\Zonke\config();result('Local configuration available',true);result('Private storage writable',\Zonke\attachmentStorageStatus()==='Ready');result('Restricted logs writable',is_writable(\Zonke\ROOT.'/storage/logs'));result('Private security directory writable',is_writable(\Zonke\ROOT.'/storage/security'));result('Mail transport selected',in_array($c['mail_transport'],['mail','smtp'],true));result('Mail sender configured',is_string($c['mail_from'])&&(bool)filter_var($c['mail_from'],FILTER_VALIDATE_EMAIL));result('Public origin uses secure cookies',str_starts_with($c['base_url'],'https://')&&$c['secure_cookies']);result('Attachment policy configured',in_array($c['upload_scan_mode'],['basic','required'],true));try{\Zonke\securityKey();result('Private encryption key readable',true);}catch(Throwable){result('Private encryption key readable',false);}try{\Zonke\one('SELECT 1 n');result('Database connection',true);\Zonke\schemaReady();result('Schema current',true);}catch(Throwable){result('Database/schema ready',false);}}
catch(Throwable){result('Local configuration available',false);}
echo "No credentials or raw database errors displayed. Mail acceptance and malware scanning require separate live tests.\n";exit($ok?0:1);
