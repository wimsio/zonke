<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use function Zonke\{emailValue,insert};
// Local interactive provisioning only. The password is never passed as a process argument.
function ask(string $label): string { echo $label; $s=fgets(STDIN); if($s===false) throw new RuntimeException('Input unavailable'); return trim($s); }
function secret(string $label): string {
    if(!function_exists('stream_isatty')||!stream_isatty(STDIN)||DIRECTORY_SEPARATOR!=='/'||!function_exists('exec')) throw new RuntimeException('A POSIX interactive terminal with stty is required.');
    echo $label; exec('stty -echo 2>/dev/null',$o,$status); if($status!==0) throw new RuntimeException('Cannot disable terminal echo.');
    try {$s=fgets(STDIN);if($s===false)throw new RuntimeException('Input unavailable');return rtrim($s,"\r\n");}finally{exec('stty echo 2>/dev/null');echo PHP_EOL;}
}
try {
    $email=emailValue(ask('Administrator email: ')); $username=strtolower(ask('Username: '));$name=ask('Display name: ');
    if(!preg_match('/^[a-z0-9_]{3,40}$/D',$username)||$name===''||strlen($name)>120)throw new RuntimeException('Invalid input');
    $p=secret('New password (12–72 bytes): '); $confirm=secret('Repeat password: ');
    if(strlen($p)<12||strlen($p)>72||!hash_equals($p,$confirm))throw new RuntimeException('Passwords do not meet requirements or match.');
    $id=\Zonke\tx(function()use($email,$username,$name,$p){$id=insert("INSERT INTO users(role,email,username,password_hash,display_name,email_verified_at) VALUES ('admin',?,?,?,?,UTC_TIMESTAMP())",[$email,$username,password_hash($p,PASSWORD_DEFAULT),$name]);\Zonke\run("INSERT INTO admin_access(user_id,access_role) VALUES (?,'none')",[$id]);return $id;});
    unset($p,$confirm); echo "Administrator created locally (account #$id). Use php bin/owner-access.php grant for the first owner, or assign a staff role from the owner UI. MFA enrollment is mandatory.\n";
} catch(Throwable $e) { fwrite(STDERR,"Administrator not created. Check local input, unique email/username and database setup.\n"); exit(1); }
