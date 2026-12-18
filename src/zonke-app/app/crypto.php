<?php
declare(strict_types=1);
namespace Zonke;
function keyPath(): string { return PHP_SAPI==='cli'&&defined('ZONKE_INTEGRATION_KEY')?constant('ZONKE_INTEGRATION_KEY'):ROOT.'/storage/security/application.key'; }
function initializeSecurityKey(): void {
    if(!extension_loaded('sodium'))throw new \RuntimeException('Sodium extension required');
    $dir=dirname(keyPath());if(!is_dir($dir)||is_link($dir))throw new \RuntimeException('Private security directory required');
    if(file_exists(keyPath())||is_link(keyPath())){securityKey();return;}
    // Never silently replace a lost encryption key when encrypted application records exist.
    $tables=migrationTables();if(in_array('user_mfa',$tables,true)&&one('SELECT user_id FROM user_mfa LIMIT 1'))throw new \RuntimeException('Existing MFA records require the original key');
    if(in_array('secure_mail_queue',$tables,true)&&one('SELECT id FROM secure_mail_queue WHERE body_box IS NOT NULL LIMIT 1'))throw new \RuntimeException('Existing encrypted mail requires the original key');
    $old=umask(0077);try{$h=fopen(keyPath(),'xb');if(!$h)throw new \RuntimeException('Cannot create key');try{if(fwrite($h,random_bytes(32))!==32)throw new \RuntimeException('Key creation failed');}finally{fclose($h);}chmod(keyPath(),0600);}finally{umask($old);}
    securityKey();
}
function securityKey(): string { static $key;if($key!==null)return $key;$path=keyPath();if(!is_file($path)||is_link($path)||(fileperms($path)&0077)!==0||filesize($path)!==32)throw new \RuntimeException('Private security key unavailable or permissions invalid');$raw=file_get_contents($path);if(!is_string($raw)||strlen($raw)!==32)throw new \RuntimeException('Invalid security key');return $key=$raw; }
function seal(string $value,string $purpose): string { return sealWithKey($value,$purpose,securityKey()); }
function sealWithKey(string $value,string $purpose,string $master): string { $key=sodium_crypto_generichash('zonke-v2:'.$purpose,$master,32);$nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);try{return $nonce.sodium_crypto_secretbox($value,$nonce,$key);}finally{sodium_memzero($key);} }
function unseal(string $blob,string $purpose): string { return unsealWithKey($blob,$purpose,securityKey()); }
function unsealWithKey(string $blob,string $purpose,string $master): string { if(strlen($blob)<SODIUM_CRYPTO_SECRETBOX_NONCEBYTES+SODIUM_CRYPTO_SECRETBOX_MACBYTES)throw new \RuntimeException('Invalid encrypted data');$key=sodium_crypto_generichash('zonke-v2:'.$purpose,$master,32);try{$value=sodium_crypto_secretbox_open(substr($blob,24),substr($blob,0,24),$key);if($value===false)throw new \RuntimeException('Encrypted data authentication failed');return $value;}finally{sodium_memzero($key);} }
