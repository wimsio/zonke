<?php
declare(strict_types=1);
// Temporary browser installer for Zonke Native v0.3.x. No default access code.
ini_set('display_errors','0');
ini_set('log_errors','0');
date_default_timezone_set('UTC');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Robots-Tag: noindex, nofollow, noarchive');
const SETUP_ROOT = __DIR__;
const SETUP_TTL = 3600;
const SESSION_TTL = 900;
final class SetupError extends RuntimeException {}
function h(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function disabled(): never { http_response_code(404); echo 'Setup is disabled. Hosting operator: check HTTPS, the private activation file (mode 600), and its one-hour expiry. Do not change application.key.'; exit; }
function httpsRequest(): bool { return in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true) || (string)($_SERVER['SERVER_PORT']??'')==='443'; }
function markerPath(): string { return SETUP_ROOT.'/storage/security/browser-setup.enable'; }
function markerHash(): ?string {
    $p=markerPath(); clearstatcache(true,$p);
    if(is_link(dirname($p))||is_link($p)||!is_file($p)||!is_readable($p))return null;
    $perms=@fileperms($p); $size=@filesize($p); $mtime=@filemtime($p);
    if($perms===false||($perms&0077)!==0||$size===false||$size<40||$size>130||$mtime===false||$mtime>time()+5||time()-$mtime>=SETUP_TTL)return null;
    $text=@file_get_contents($p,false,null,0,131);
    if(!is_string($text))return null;
    $token=rtrim($text,"\r\n");
    if(!preg_match('/\A[!-~]{40,128}\z/D',$token))return null;
    return hash('sha256',$token);
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function post(string $key): string { $v=$_POST[$key]??''; return is_string($v)?$v:''; }
function shell(string $body): never {
    echo '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Zonke Setup Studio</title><style>body{margin:0;background:#f4f6fb;color:#142039;font:16px/1.5 system-ui,sans-serif}main{max-width:860px;margin:32px auto;padding:0 16px}header{background:#101a30;color:white;padding:24px;border-radius:16px;margin-bottom:18px}header p{color:#cbd5e1;margin:0}h1{font-size:24px;margin:0}h2{font-size:18px;margin-top:0}section{background:white;border:1px solid #dce3ef;border-radius:14px;padding:20px;margin:16px 0}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px;border-bottom:1px solid #e2e8f0;vertical-align:top;overflow-wrap:anywhere}th{width:44%;color:#475569}label{display:block;margin:12px 0}input:not([type=checkbox]){display:block;box-sizing:border-box;width:100%;max-width:480px;padding:10px;border:1px solid #94a3b8;border-radius:8px;font:inherit}button{background:#5145cd;color:white;border:0;border-radius:8px;padding:12px 16px;font:inherit;cursor:pointer}button.danger{background:#334155}.notice{background:#fff7e6;border:1px solid #e8c57f;padding:12px;border-radius:10px}.good{background:#eaf8ef;padding:12px;border-radius:10px}.bad{color:#991b1b}small{color:#475569}code{overflow-wrap:anywhere}</style></head><body><main><header><h1>Zonke Setup Studio</h1><p>Temporary protected browser installer &middot; v0.3.1 clean installation</p></header>'.$body.'</main></body></html>';exit;
}
function numericError(Throwable $e): int { if(!$e instanceof PDOException)return 0; $v=$e->errorInfo[1]??$e->getCode();return is_numeric($v)?(int)$v:0; }
function errorText(Throwable $e): string {
    if($e instanceof SetupError)return $e->getMessage();
    $n=numericError($e);
    if($n===0)return 'Application prerequisite or validation failed. Check the diagnostic results and private configuration. No raw exception is displayed.';
    $message=match($n){1044,1142,1143,1227=>'Insufficient database privileges. Assign the configured database account to the dedicated database in your hosting panel.',1045,1698=>'Database authentication rejected. Check the connection settings privately.',1049=>'Configured database does not exist.',1046=>'No database selected.',2002,2003,2005=>'Database host or socket unavailable. Check the host with your provider.',2006,2013=>'Database connection interrupted.',1146=>'Required database table missing.',1054=>'Required database column missing.',1062=>'Duplicate record; choose a unique account or inspect the migration state.',1273=>'Unsupported collation. Do not edit recorded migration files.',1213,1205=>'Database lock conflict; retry after other operations have finished.',default=>'Database operation failed. Check hosting support and migration status.'};
    return 'Database error '.$n.': '.$message;
}
function row(string $k,string $v): string {return '<tr><th>'.h($k).'</th><td>'.h($v).'</td></tr>';}
function expectedTables(): array {return \Zonke\expectedSchemaTables();}
function tableState(): array {
    $tables=\Zonke\migrationTables(); $expected=expectedTables(); $history=[]; $shape=false; $issues=[];
    if(in_array('schema_migrations',$tables,true)){
        foreach(\Zonke\all('SELECT version,state,checksum FROM schema_migrations') as $r){$history[(string)$r['version']]=$r;}
    }
    $files=\Zonke\migrationFiles();$valid=true;$status=[];
    foreach($files as $v=>$f){$r=$history[$v]??null;$sum=is_file($f)?hash_file('sha256',$f):false;
        $matches=$r&&is_string($sum)&&is_string($r['checksum'])&&hash_equals($sum,$r['checksum']);
        $status[$v]=$r?($matches?strtoupper((string)$r['state']):'CHECKSUM MISMATCH'):'MISSING';
        if(!$r||!$matches||$r['state']!=='applied')$valid=false;
    }
    $optional=[];try{$optional=\Zonke\finKnownTables($tables);}catch(Throwable){}try{$optional=array_merge($optional,\Zonke\wLabKnownTables($tables));}catch(Throwable){}$unknown=(bool)array_diff($tables,array_merge($expected,$optional));$unknownHistory=(bool)array_diff(array_keys($history),array_keys($files));
    try{$actual=\Zonke\actualSchema();$present=array_values(array_intersect(array_keys(\Zonke\schemaManifest()),$tables));$issues=\Zonke\schemaDifferences($actual,$present);$shape=!$issues&&!array_diff($expected,$tables);}catch(Throwable){$issues=['Unable to verify schema metadata'];}
    $ready=$valid&&$shape&&!$unknown&&!$unknownHistory;
    return ['tables'=>$tables,'history'=>$history,'status'=>$status,'unknown'=>$unknown,'unknownHistory'=>$unknownHistory,'ready'=>$ready,'shape'=>$shape,'issues'=>$issues,'complete'=>!array_diff($expected,$tables)];
}
function collationAvailable(): bool {return (bool)\Zonke\one("SELECT COLLATION_NAME FROM information_schema.COLLATIONS WHERE COLLATION_NAME='utf8mb4_0900_ai_ci'");}
function keyState(): string {
    $p=\Zonke\keyPath(); clearstatcache(true,$p);
    if(!file_exists($p)&&!is_link($p))return 'MISSING - installation can create a key if no encrypted data exists';
    try{\Zonke\securityKey();return 'PASS';}catch(Throwable){return 'FAIL - preserve original key; check permissions and integrity';}
}
function ownerCounts(): array {return ['admins'=>(int)(\Zonke\one("SELECT COUNT(*) n FROM users WHERE role='admin'")['n']??0),'owners'=>(int)(\Zonke\one("SELECT COUNT(*) n FROM admin_access WHERE access_role='owner'")['n']??0)];}
function install(): void {
    if(post('confirm')!=='yes')throw new SetupError('Confirm that the selected database is dedicated and any existing data and key have been backed up.');
    if(PHP_VERSION_ID<80300||PHP_INT_SIZE!==8||!extension_loaded('pdo_mysql')||!extension_loaded('sodium')||!extension_loaded('fileinfo')||!extension_loaded('openssl'))throw new SetupError('Enable the required PHP 8.3+ extensions and use 64-bit PHP.');
    $s=tableState();
    if($s['unknown']||$s['unknownHistory']||in_array('CHECKSUM MISMATCH',$s['status'],true))throw new SetupError('Unrelated tables or a migration checksum mismatch detected. Do not modify migration history; select the correct database.');
    if(!$s['ready']&&!collationAvailable()&&($s['status']['001_baseline']??'')!=='APPLIED')throw new SetupError('Required collation is unavailable. Ask your hosting provider about MariaDB/MySQL compatibility.');
    if($s['issues'])throw new SetupError('Existing schema differs from expected structure. Review the structural checks below; no tables will be overwritten.');
    if(array_diff($s['tables'],['schema_migrations'])&&!isset($s['history']['001_baseline'])){try{\Zonke\assertBaselineShape();}catch(Throwable){throw new SetupError('Existing tables lack a complete recognized baseline. Do not overwrite or delete them. Check the selected database.');}}
    \Zonke\initializeSecurityKey(); \Zonke\migrate();
    if(!tableState()['ready'])throw new SetupError('Migrations ran but the schema is not ready. Review diagnostic rows; do not manually mark migrations as applied.');
}
function firstOwner(bool $existing): void {
    if(!tableState()['ready'])throw new SetupError('Install or migrate the schema before creating an owner.');
    \Zonke\securityKey();
    $email=\Zonke\emailValue(trim(post('email')));$pw=post('password');
    if(strlen($pw)<12||strlen($pw)>72||str_contains($pw,"\0"))throw new SetupError('Password must be 12 to 72 bytes and must not contain a null byte.');
    $dbName=\Zonke\one('SELECT DATABASE() n')['n'];$lock='zonke:owner:'.substr(hash('sha256',(string)$dbName),0,44);
    if((int)(\Zonke\one('SELECT GET_LOCK(?,10) ok',[$lock])['ok']??0)!==1)throw new SetupError('Another owner setup operation is running. Try again later.');
    try{\Zonke\tx(function()use($existing,$email,$pw){
        $counts=ownerCounts();if($counts['owners']!==0)throw new SetupError('An owner already exists. Browser setup cannot grant another owner or reset MFA.');
        if($existing){
            $u=\Zonke\one("SELECT id,password_hash,status FROM users WHERE role='admin' AND email=? FOR UPDATE",[$email]);
            if(!$u||$u['status']!=='active'||!password_verify($pw,$u['password_hash']))throw new SetupError('Existing administrator could not be verified. Check your local account details.');
            $id=(int)$u['id'];
            \Zonke\run('UPDATE users SET session_version=session_version+1 WHERE id=?',[$id]);
        }else{
            if($counts['admins']!==0)throw new SetupError('An administrator already exists. Use the existing-administrator authorization form.');
            $username=strtolower(trim(post('username')));$name=trim(post('display_name'));
            if(!preg_match('/\A[a-z0-9_]{3,40}\z/D',$username)||$name===''||strlen($name)>120||!preg_match('//u',$name)||!hash_equals($pw,post('confirm_password')))throw new SetupError('Check the username, display name and matching passwords.');
            $id=\Zonke\insert("INSERT INTO users(role,email,username,password_hash,display_name,email_verified_at) VALUES ('admin',?,?,?,?,UTC_TIMESTAMP())",[$email,$username,password_hash($pw,PASSWORD_DEFAULT),$name]);
        }
        \Zonke\run("INSERT INTO admin_access(user_id,access_role) VALUES (?,'owner') ON DUPLICATE KEY UPDATE access_role='owner'",[$id]);
        \Zonke\run("INSERT INTO audit_events(actor_id,event_type,resource_type,resource_id) VALUES (NULL,'browser_owner_setup','user',?)",[$id]);
    });}finally{\Zonke\one('SELECT RELEASE_LOCK(?)',[$lock]);}
}
function freshConfigValues(): array {
    $host=trim(post('db_host'));$name=trim(post('db_name'));$account=trim(post('db_account'));$password=post('db_pass');
    if(!preg_match('/\A[a-zA-Z0-9.-]{1,253}\z/D',$host)||!preg_match('/\A[a-zA-Z0-9_]{1,64}\z/D',$name)||!preg_match('/\A[a-zA-Z0-9_]{1,128}\z/D',$account)||$password===''||strlen($password)>1024||str_contains($password,"\0"))throw new SetupError('Check the database host and full account/database names privately. A nonempty database password is required.');
    $sender=trim(post('mail_from'));if($sender!==''&&(!filter_var($sender,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$sender)))throw new SetupError('Enter a valid mail sender or leave it blank for later.');
    if(post('confirm_empty')!=='yes')throw new SetupError('Confirm that the database is new, empty and dedicated to this installation.');
    return ['db_dsn'=>'mysql:host='.$host.';dbname='.$name.';charset=utf8mb4','db_user'=>$account,'db_password'=>$password,'base_url'=>'https://zonke.me','secure_cookies'=>true,'allow_registration'=>false,'sandbox_projects'=>true,'mail_transport'=>'mail','mail_from'=>$sender,'private_storage_path'=>''];
}
function saveFreshConfiguration(): void {
    if(PHP_VERSION_ID<80300||PHP_INT_SIZE!==8||!extension_loaded('pdo_mysql')||!extension_loaded('sodium')||!extension_loaded('fileinfo')||!extension_loaded('openssl'))throw new SetupError('Required PHP extensions or PHP 8.3+ are missing.');
    $dir=SETUP_ROOT.'/config';$path=$dir.'/local.php';
    if(!is_dir($dir)||is_link($dir)||!is_writable($dir)||file_exists($path)||is_link($path))throw new SetupError('Private configuration already exists or is not writable. It will not be overwritten.');
    $cfg=freshConfigValues();$pdo=new PDO($cfg['db_dsn'],$cfg['db_user'],$cfg['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    if((int)$pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new SetupError('This is not an empty database. Create a new dedicated database. No changes were made.');
    if((int)$pdo->query("SELECT COUNT(*) FROM information_schema.COLLATIONS WHERE COLLATION_NAME='utf8mb4_0900_ai_ci'")->fetchColumn()===0)throw new SetupError('Required database collation is unavailable. No configuration was saved.');
    $pdo=null;
    // Exclusive create with private permissions. Do not print or log connection values.
    $data="<?php\ndeclare(strict_types=1);\nreturn ".var_export($cfg,true).";\n";$old=umask(0077);$handle=null;$created=false;
    try{$handle=@fopen($path,'xb');if(!$handle)throw new SetupError('Configuration already exists or cannot be created.');$created=true;if(!chmod($path,0600)||fwrite($handle,$data)!==strlen($data)||!fflush($handle))throw new SetupError('Private configuration could not be saved securely.');fclose($handle);$handle=null;}
    catch(Throwable $e){if(is_resource($handle))fclose($handle);if($created)@unlink($path);throw $e;}finally{umask($old);unset($data,$cfg);}
}
function configurationForm(string $notice=''): never {
    $body='<section><h2>Step 1 of 3 - Connect a new empty database</h2><p>Create a dedicated database in DirectAdmin first. Connection details are saved privately outside the web root; never send them to chat or support.</p>'.$notice.'<form method="post" action="index.php">'.csrfField().'<input type="hidden" name="action" value="save-config"><label>Database host<input name="db_host" value="localhost" required maxlength="253"></label><label>Database name (full hosting name)<input name="db_name" required maxlength="64" autocomplete="off"></label><label>Database account (full hosting name)<input name="db_account" required maxlength="128" autocomplete="off"></label><label>Database password<input name="db_pass" type="password" maxlength="1024" required autocomplete="new-password"></label><label>Mail sender (optional)<input name="mail_from" type="email" maxlength="254"></label><label><input type="checkbox" name="confirm_empty" value="yes" required> This is a new empty database, separate from my previous installation.</label><button>Test connection and save</button></form></section><section><p>Website: https://zonke.me/ &middot; PHP mail initially &middot; registration closed &middot; sandbox payments only.</p></section>';
    $body.='<section><form method="post" action="index.php">'.csrfField().'<input type="hidden" name="action" value="disable"><button class="danger">Disable setup now</button></form></section>';
    shell($body);
}
function closeSetup(): bool {
    $ok=@unlink(markerPath()); $_SESSION=[]; session_destroy();
    setcookie('zonke_setup_sid','',['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    return $ok;
}
// Fail closed if the private application has been placed under the document root.
$privateRoot=realpath(SETUP_ROOT);$docRoot=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
if(!$privateRoot||!$docRoot||$privateRoot===$docRoot||str_starts_with($privateRoot,$docRoot.DIRECTORY_SEPARATOR))disabled();
// Fail closed unless the hosting operator explicitly enabled setup for one hour.
if(!httpsRequest()||!extension_loaded('session'))disabled();
$marker=markerHash();if($marker===null)disabled();
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
session_name('zonke_setup_sid');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
if(!@session_start())disabled();
$_SESSION['csrf']??=bin2hex(random_bytes(32));
$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
$authorized=isset($_SESSION['marker'],$_SESSION['until'])&&is_string($_SESSION['marker'])&&hash_equals($marker,$_SESSION['marker'])&&(int)$_SESSION['until']>time();
if($method==='POST'&&(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))){http_response_code(403);shell('<section>Invalid or expired request. Reload the setup page.</section>');}
if(!$authorized){
    unset($_SESSION['marker'],$_SESSION['until']);
    $error='';
    if($method==='POST'&&post('action')==='unlock'){
        $candidate=post('code');
        if(strlen($candidate)>=40&&strlen($candidate)<=128&&hash_equals($marker,hash('sha256',$candidate))){if(!session_regenerate_id(true))disabled();$_SESSION['marker']=$marker;$_SESSION['until']=time()+SESSION_TTL;$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: ./index.php',true,303);exit;}
        usleep(750000);$error='<p class="bad">Access code rejected.</p>';
    }
    shell('<section><h2>Unlock setup</h2><p>Use the temporary access code you created in your private hosting file. Never share it.</p>'.$error.'<form method="post" action="index.php">'.csrfField().'<input type="hidden" name="action" value="unlock"><label>Temporary access code<input type="password" name="code" minlength="40" maxlength="128" required autocomplete="off"></label><button>Unlock setup</button></form></section>');
}
if($method==='POST'&&post('action')==='disable'){
    $ok=closeSetup();shell('<section><h2>Setup session closed</h2><p>'.($ok?'The activation file was removed.':'Delete the activation file manually now.').'</p><p>Remove the public_html/setup/ directory from File Manager and return to your normal Zonke sign-in page.</p></section>');
}
// The fresh database form is available only after successful setup authorization.
$configPath=SETUP_ROOT.'/config/local.php';
if(!file_exists($configPath)&&!is_link($configPath)){
    $notice='';if($method==='POST'&&post('action')==='save-config'){
        try{saveFreshConfiguration();header('Location: ./index.php',true,303);exit;}catch(Throwable $e){$notice='<p class="notice">'.h(errorText($e)).'</p>';}
    }configurationForm($notice);
}
$body='';$details='';$dbOk=false;$state=null;$counts=null;$collation=false;$key='NOT CHECKED';$loaded=false;
$details.=row('PHP runtime',PHP_VERSION.(PHP_VERSION_ID>=80300&&PHP_INT_SIZE===8?' - PASS':' - PHP 8.3+ 64-bit required'));
foreach(['pdo_mysql','sodium','openssl','fileinfo','session'] as $ext)$details.=row($ext,extension_loaded($ext)?'PASS':'MISSING');
foreach(['storage/private','storage/logs','storage/security'] as $dir)$details.=row($dir,is_dir(SETUP_ROOT.'/'.$dir)&&is_writable(SETUP_ROOT.'/'.$dir)?'WRITABLE':'CHECK PERMISSIONS');
try{require_once SETUP_ROOT.'/app/bootstrap.php';$cfg=\Zonke\config();$loaded=true;$details.=row('Private configuration','PASS');$details.=row('Private attachment location',\Zonke\attachmentStorageStatus());$details.=row('GD image processing',extension_loaded('gd')?'AVAILABLE':'OPTIONAL - enable for profile photos');$details.=row('Mail transport setting',in_array($cfg['mail_transport'],['mail','smtp'],true)?'VALID':'INVALID - set mail_transport to mail or smtp privately');unset($cfg);}catch(Throwable $e){$details.=row('Private configuration','FAIL - check config/local.php privately and install configuration hotfix if needed');}
$notice='';
if($loaded){
    try{
        \Zonke\one('SELECT 1 n');$dbOk=true;$details.=row('Database connection','PASS');
        $raw=(string)(\Zonke\one('SELECT VERSION() v')['v']??'');preg_match('/[0-9]+\.[0-9]+(?:\.[0-9]+)?/',$raw,$matches);
        $details.=row('Database server',(stripos($raw,'MariaDB')!==false?'MariaDB ':'MySQL-compatible ').($matches[0]??'unknown'));
        $collation=collationAvailable();$details.=row('Required collation',$collation?'SUPPORTED':'NOT LISTED');
        $details.=row('Migration files',is_file(SETUP_ROOT.'/database/schema.sql')&&is_file(SETUP_ROOT.'/database/migrations/002_security.sql')&&is_file(SETUP_ROOT.'/database/schema-manifest.json')&&is_file(SETUP_ROOT.'/database/migrations/003_marketplace.sql')&&is_file(SETUP_ROOT.'/database/marketplace-manifest.json')?'PRESENT':'MISSING');
        if($method==='POST'){
            try{switch(post('action')){
                case 'install':install();$notice='<p class="good">Installation/migration completed and schema verified.</p>';break;
                case 'create-owner':case 'grant-owner':
                    firstOwner(post('action')==='grant-owner');$closed=closeSetup();shell('<section><h2>First owner is ready</h2><p>Sign in using the normal Zonke login and complete mandatory authenticator enrollment. <a href="../index.php?r=login">Open sign-in</a>.</p><p>'.($closed?'Setup has been disabled.':'Delete the activation file now to disable setup.').'</p><p>Remove the public_html/setup/ directory from File Manager. No account credentials are displayed.</p></section>');
                default:throw new SetupError('Invalid setup action.');
            }}catch(Throwable $e){$notice='<p class="notice">'.h(errorText($e)).' Review the checks below. If migration failed partway, keep the database and migration files intact.</p>';}
        }
        $state=tableState();$details.=row('Database tables',(string)count($state['tables']));
        $details.=row('Dedicated Zonke schema',$state['unknown']?'FAIL - unrelated tables present':'No unrelated tables detected');
        if($state['unknownHistory'])$details.=row('Migration history','FAIL - unknown migration versions');
        foreach($state['status'] as $v=>$st)$details.=row($v,$st);
        $details.=row('Schema gate',$state['ready']?'PASS':'NOT READY');
        foreach(array_slice($state['issues'],0,12)as $issue)$details.=row('Schema structure',$issue);
        if(count($state['issues'])>12)$details.=row('Schema structure','Additional structural mismatches detected');
        $key=keyState();$details.=row('Private encryption key',$key);
        if($state['ready']){$counts=ownerCounts();$details.=row('Administrator accounts',(string)$counts['admins']);$details.=row('Owner accounts',(string)$counts['owners']);}
    }catch(Throwable $e){$details.=row($dbOk?'Database/schema check':'Database connection',errorText($e));}
}
$body.=$notice.'<section><h2>Deployment diagnostics</h2><table>'.$details.'</table><p><small>No configured connection values, secret contents, email addresses, paths or raw exception messages are displayed. You may share the status rows.</small></p></section>';
if($state!==null&&!$state['issues']&&!$state['unknown']&&!$state['unknownHistory']&&!in_array('CHECKSUM MISMATCH',$state['status'],true)&&($collation||($state['status']['001_baseline']??'')==='APPLIED')){
    if(!$state['ready']||$key!=='PASS')$body.='<section><h2>Step 2 of 3 - Initialize the database</h2><p>Runs the v0.3 migration engine and initializes the local encryption key if safe. Existing recorded migrations are not edited. MySQL/MariaDB DDL can commit in stages.</p><form method="post" action="index.php">'.csrfField().'<input type="hidden" name="action" value="install"><label><input type="checkbox" name="confirm" value="yes" required> I selected a dedicated Zonke Native database and backed up any existing data and private key.</label><button>Run installation / migrations</button></form></section>';
    if($state['ready']&&$key==='PASS'&&$counts!==null&&$counts['owners']===0){
        $existing=$counts['admins']>0;$body.='<section><h2>'.($existing?'Authorize existing first owner':'Step 3 of 3 - Create first platform owner').'</h2><p>This operation is available only when no owner exists. Credentials stay on your server. MFA remains mandatory.</p><form method="post" action="index.php">'.csrfField().'<input type="hidden" name="action" value="'.($existing?'grant-owner':'create-owner').'"><label>Administrator email<input name="email" type="email" maxlength="254" required autocomplete="off"></label>';
        if(!$existing)$body.='<label>Username<input name="username" required minlength="3" maxlength="40" pattern="[a-zA-Z0-9_]+" autocomplete="off"></label><label>Display name<input name="display_name" maxlength="120" required></label>';
        $body.='<label>'.($existing?'Existing administrator password':'New password (12-72 bytes)').'<input name="password" type="password" minlength="12" maxlength="72" required autocomplete="'.($existing?'current-password':'new-password').'"></label>';
        if(!$existing)$body.='<label>Repeat password<input name="confirm_password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>';
        $body.='<button>'.($existing?'Grant first owner':'Create first owner').'</button></form></section>';
    }
}
$body.='<section><h2>Finish</h2><p>Disable setup when you are done. Access expires automatically after one hour from the activation file timestamp, and each session expires after 15 minutes.</p><form method="post" action="index.php">'.csrfField().'<input type="hidden" name="action" value="disable"><button class="danger">Disable setup now</button></form></section>';
shell($body);
