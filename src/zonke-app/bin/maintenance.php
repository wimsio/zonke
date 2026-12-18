<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use function Zonke\run;
try {
 run('DELETE FROM rate_limits WHERE expires_at<UTC_TIMESTAMP()');
 run('DELETE FROM auth_tokens WHERE expires_at<UTC_TIMESTAMP()-INTERVAL 1 DAY');
 run("DELETE FROM email_outbox WHERE status IN ('sent','failed') AND created_at<UTC_TIMESTAMP()-INTERVAL 7 DAY");
 \Zonke\recoverMailLeases();
 run("DELETE FROM secure_mail_queue WHERE status IN ('sent','failed') AND created_at<UTC_TIMESTAMP()-INTERVAL 7 DAY");
 echo "Maintenance complete.\n";
} catch(Throwable $e){fwrite(STDERR,"Maintenance failed.\n");exit(1);}
