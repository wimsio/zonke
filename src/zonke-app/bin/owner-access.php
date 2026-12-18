<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
try {
 if(!function_exists('stream_isatty')||!stream_isatty(STDIN))throw new RuntimeException('Interactive terminal required');
 $action=$argv[1]??'';if(!in_array($action,['grant','reset-mfa'],true))throw new RuntimeException('Usage: grant or reset-mfa');
 if($action==='grant')foreach(\Zonke\all("SELECT u.id,COALESCE(a.access_role,'none') access_role FROM users u LEFT JOIN admin_access a ON a.user_id=u.id WHERE u.role='admin' ORDER BY u.id")as $u)echo 'Administrator #'.$u['id'].' - '.$u['access_role'].PHP_EOL;
 echo "Account numeric ID: ";$id=\Zonke\integer(trim((string)fgets(STDIN)));echo "This is a trusted server-console operation. Verify identity and authorization independently. Type CONFIRM: ";if(trim((string)fgets(STDIN))!=='CONFIRM')throw new RuntimeException('Cancelled');
 \Zonke\tx(function()use($action,$id){$u=\Zonke\one('SELECT id,role,status FROM users WHERE id=? FOR UPDATE',[$id]);if(!$u||$u['status']!=='active')throw new RuntimeException('Account unavailable');if($action==='grant'){if($u['role']!=='admin')throw new RuntimeException('Administrator required');\Zonke\run("INSERT INTO admin_access(user_id,access_role) VALUES (?,'owner') ON DUPLICATE KEY UPDATE access_role='owner'",[$id]);}else{\Zonke\run('DELETE FROM mfa_recovery_codes WHERE user_id=?',[$id]);\Zonke\run('DELETE FROM user_mfa WHERE user_id=?',[$id]);}\Zonke\run('UPDATE users SET session_version=session_version+1 WHERE id=?',[$id]);\Zonke\run('INSERT INTO audit_events(actor_id,event_type,resource_type,resource_id) VALUES (NULL,?,\'user\',?)',[$action==='grant'?'console_owner_grant':'console_mfa_reset',$id]);});
 echo "Completed. Account sessions revoked. Mandatory MFA enrollment still applies to administrators.\n";
}catch(Throwable $e){fwrite(STDERR,"Operation failed or cancelled. Use a private interactive terminal with a migrated database.\n");exit(1);}
