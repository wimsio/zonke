<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
try{\Zonke\initializeSecurityKey();echo "Security key ready. Keep the private key file in your encrypted backups; do not display it.\n";}catch(Throwable){fwrite(STDERR,"Security setup failed. Check Sodium and storage/security permissions.\n");exit(1);}
