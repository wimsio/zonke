<?php
declare(strict_types=1);
namespace Zonke;
use PDO; use RuntimeException; use Throwable;
const ROOT = __DIR__ . '/..';
final class HttpError extends RuntimeException { public function __construct(public int $status, string $message) { parent::__construct($message); } }
// Keep runtime defaults independent of the editable example template.
function configDefaults(): array {
    return [
        'base_url'=>'http://127.0.0.1:8080','secure_cookies'=>false,
        'allow_registration'=>false,'sandbox_projects'=>true,
        'mail_from'=>'','session_idle_seconds'=>1800,
        'require_marketplace_mfa'=>false,'session_absolute_seconds'=>43200,
        'mail_transport'=>'mail','smtp_host'=>'','smtp_port'=>587,
        'smtp_tls'=>'starttls','smtp_user'=>'','smtp_password'=>'',
        'mail_helo'=>'localhost','upload_scan_mode'=>'basic',
        'clamav_socket'=>'/var/run/clamav/clamd.ctl',
        'max_project_upload_bytes'=>50*1024*1024,'max_user_upload_bytes'=>100*1024*1024,
        'max_upload_bytes'=>5*1024*1024,'private_storage_path'=>'',
    ];
}
function loadConfigFile(string $path): array {
    if (!is_file($path) || !is_readable($path)) {
        throw new HttpError(503, 'Configuration file missing or unreadable. Check config/local.php privately.');
    }
    // Isolate include scope and suppress accidental output from malformed config.
    ob_start();
    try {
        $local = (static function(string $file): mixed { return @require $file; })($path);
        $unexpectedOutput = ob_get_length() !== 0;
    } catch (Throwable $e) {
        throw new HttpError(503, 'Configuration PHP could not be loaded. Check the private file syntax.');
    } finally {
        ob_end_clean();
    }
    if ($unexpectedOutput || !is_array($local)) {
        throw new HttpError(503, 'Configuration must be a PHP file returning an array, with no output. See config/config.example.php.');
    }
    // Explicit connection settings only; never fall back to example credentials.
    foreach (['db_dsn','db_user','db_password'] as $field) {
        if (!array_key_exists($field,$local) || !is_string($local[$field])) {
            throw new HttpError(503, 'Database connection settings are missing or invalid. Check local configuration privately.');
        }
    }
    if (!str_starts_with($local['db_dsn'],'mysql:') || trim($local['db_user'])==='') {
        throw new HttpError(503, 'Database connection settings are invalid. Check local configuration privately.');
    }
    if (!array_key_exists('base_url',$local) || !array_key_exists('secure_cookies',$local)) {
        throw new HttpError(503, 'Configure base_url and secure_cookies explicitly in the private configuration.');
    }
    $defaults=configDefaults();
    $merged=array_replace($defaults,$local);
    foreach ($defaults as $name=>$default) {
        if (gettype($merged[$name])!==gettype($default)) {
            // The name comes from this fixed allowlist; never display a configured value.
            throw new HttpError(503, 'Invalid configuration type for '.$name.'. Check the private configuration template.');
        }
    }
    if (!filter_var($merged['base_url'],FILTER_VALIDATE_URL) || !in_array(parse_url($merged['base_url'],PHP_URL_SCHEME),['http','https'],true)) {
        throw new HttpError(503, 'Invalid base_url configuration.');
    }
    return $merged;
}
function config(): array {
    static $c=null;
    if ($c===null) {
        $p=PHP_SAPI==='cli'&&defined('ZONKE_INTEGRATION_CONFIG')?constant('ZONKE_INTEGRATION_CONFIG'):ROOT.'/config/local.php';
        if (!is_string($p)) throw new HttpError(503, 'Invalid configuration path.');
        $c=loadConfigFile($p);
    }
    return $c;
}
function db(): PDO { static $db; if(!$db) { $c=config(); $db=new PDO($c['db_dsn'],$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_STRINGIFY_FETCHES=>false]); $db->exec("SET time_zone = '+00:00'"); } return $db; }
function run(string $sql,array $params=[]): \PDOStatement { $s=db()->prepare($sql); $s->execute($params); return $s; }
function one(string $sql,array $params=[]): ?array { $r=run($sql,$params)->fetch(); return $r===false?null:$r; }
function all(string $sql,array $params=[]): array { return run($sql,$params)->fetchAll(); }
function insert(string $sql,array $params=[]): int { run($sql,$params); return (int)db()->lastInsertId(); }
function tx(callable $fn): mixed { $d=db(); $d->beginTransaction(); try { $v=$fn(); $d->commit(); return $v; } catch(Throwable $e) { if($d->inTransaction()) $d->rollBack(); throw $e; } }
function fail(int $code,string $message): never { throw new HttpError($code,$message); }
function e(mixed $v): string { return htmlspecialchars((string)($v??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function url(string $route,array $params=[]): string { return '?'.http_build_query(['r'=>$route]+$params,'','&',PHP_QUERY_RFC3986); }
function go(string $route,array $params=[]): never { header('Location: '.url($route,$params),true,303); exit; }
function flash(string $m): void { $_SESSION['flash']=$m; }
function input(string $name, int $max=1000, bool $required=true): string { $v=$_POST[$name]??''; if(!is_string($v)) fail(422,'Invalid input.'); $v=trim($v); if(($required&&$v==='')||strlen($v)>$max||!preg_match('//u',$v)) fail(422,'Please check '.str_replace('_',' ',$name).'.'); return $v; }
function integer(mixed $v,int $min=1,int $max=PHP_INT_MAX): int { if(!is_scalar($v) || !preg_match('/^[0-9]{1,18}$/D',(string)$v)) fail(422,'Invalid number.'); $n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]); if($n===false) fail(422,'Number out of range.'); return $n; }
function id(): int { return integer($_GET['id']??$_POST['id']??null); }
function page(): int { return integer($_GET['page']??1,1,1000); }
function offset(): int { return (page()-1)*20; }
function minor(string $value): int { if(!preg_match('/^(0|[1-9][0-9]{0,8})(?:\.([0-9]{1,2}))?$/D',$value,$m)) fail(422,'Enter a valid USD amount with up to two decimal places.'); $n=((int)$m[1])*100+(int)str_pad($m[2]??'',2,'0'); if($n<1) fail(422,'Amount must be positive.'); return $n; }
function money(mixed $value,string $currency='USD'): string { $n=(int)$value; return $currency.' '.intdiv($n,100).'.'.str_pad((string)($n%100),2,'0',STR_PAD_LEFT); }
function dateValue(string $value): ?string { if($value==='') return null; $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$value); if(!$d||$d->format('Y-m-d')!==$value) fail(422,'Invalid date.'); return $value; }
function emailValue(string $email): string { $email=strtolower($email); if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)) fail(422,'Enter a valid email address.'); return $email; }
function passwordValue(): string { $p=$_POST['password']??''; if(!is_string($p)||strlen($p)<12||strlen($p)>72) fail(422,'Use a password of 12 to 72 bytes.'); return $p; }
function rate(string $name,string $identity,int $limit,int $seconds): void { $now=time(); $window=intdiv($now,$seconds); $key=hash('sha256',$name.'|'.$identity.'|'.$window); $expires=gmdate('Y-m-d H:i:s',($window+1)*$seconds); run('INSERT INTO rate_limits(bucket,hits,expires_at) VALUES (?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1',[$key,$expires]); $r=one('SELECT hits FROM rate_limits WHERE bucket=?',[$key]); if((int)$r['hits']>$limit) fail(429,'Too many attempts. Try again later.'); }
function ip(): string { return $_SERVER['REMOTE_ADDR']??'local'; }
function csrf(): string { return $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function checkCsrf(): void { $s=$_POST['_csrf']??null; if(!is_string($s)||!hash_equals(csrf(),$s)) fail(403,'Request expired. Reload the page and try again.'); }
function current(): ?array { static $loaded=false,$user=null; if($loaded) return $user; $loaded=true; if(empty($_SESSION['uid'])) return null; $u=one('SELECT u.id,u.role,u.email,u.username,u.display_name,u.headline,u.bio,u.country,u.status,u.email_verified_at,u.session_version,(m.user_id IS NOT NULL) mfa_enabled,COALESCE(a.access_role,\'none\') access_role FROM users u LEFT JOIN user_mfa m ON m.user_id=u.id LEFT JOIN admin_access a ON a.user_id=u.id WHERE u.id=?',[$_SESSION['uid']]); if($u)$u=principal762($u); if(!$u||!staffSession75($u,$_SESSION)||$u['status']!=='active'||(int)$u['session_version']!==(int)($_SESSION['version']??0)) { $_SESSION=[];session_regenerate_id(true); return null; } return $user=$u; }
function user(?string $role=null,bool $verified=true): array { $u=current(); if(!$u) go('login'); if($role!==null&&$u['role']!==$role) fail(403,'Access denied.'); if($verified&&!$u['email_verified_at']) go('verify'); return $u; }
function audit(string $event,string $resource,?int $id=null,?int $actor=null): void { run('INSERT INTO audit_events(actor_id,event_type,resource_type,resource_id) VALUES (?,?,?,?)',[$actor??(current()['id']??null),$event,$resource,$id]); }
function notify(int $recipient,string $body): void { run('INSERT INTO notifications(user_id,body) VALUES (?,?)',[$recipient,$body]); }
function issueToken(array $u,string $purpose): int { return registrationIssueToken($u,$purpose); }
function validToken(string $code): string { if(!preg_match('/^[a-f0-9]{48}$/D',$code)) fail(422,'Invalid or expired code.'); return hash('sha256',$code,true); }
function headers(): void { header('Content-Type: text/html; charset=UTF-8'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: no-referrer'); header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'"); header('Permissions-Policy: camera=(), microphone=(), geolocation=()'); header('Cache-Control: no-store'); }
function boot(): void { ini_set('display_errors','0'); date_default_timezone_set('UTC'); headers(); $c=config(); if(PHP_INT_SIZE<8) fail(503,'64-bit PHP is required.'); if((!$c['secure_cookies']&&!in_array(parse_url($c['base_url'],PHP_URL_HOST),['localhost','127.0.0.1','::1'],true))||($c['secure_cookies']&&!str_starts_with($c['base_url'],'https://'))) fail(503,'HTTPS configuration required.'); ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); session_name('zonke_sid'); session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>(bool)$c['secure_cookies'],'httponly'=>true,'samesite'=>'Lax']); session_start(); if(isset($_SESSION['last'])&&time()-$_SESSION['last']>(int)$c['session_idle_seconds']) { $_SESSION=[]; session_regenerate_id(true); } if(isset($_SESSION['started'])&&time()-$_SESSION['started']>(int)$c['session_absolute_seconds']) { $_SESSION=[];session_regenerate_id(true); } $_SESSION['started']??=time(); $_SESSION['last']=time(); csrf(); }
function logFailure(Throwable $e): string { $id=bin2hex(random_bytes(8)); // Log class and reference only; never SQL values or raw user inputs.
 $detail='';
 if($e instanceof \PDOException){
    $detail=' driver='.(int)($e->errorInfo[1]??0);
    foreach($e->getTrace() as $frame){
        if(!isset($frame['file'])||$frame['file']===__FILE__)continue;
        $detail.=' caller='.basename($frame['file']).':'.(int)($frame['line']??0);
        break;
    }
 }
 error_log(gmdate('c').' '.$id.' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine().$detail.PHP_EOL,3,ROOT.'/storage/logs/application.log'); return $id; }
function findOrFail(?array $row): array { if(!$row) fail(404,'Record not found.'); return $row; }
function enum(string $v,array $allowed): string { if(!in_array($v,$allowed,true)) fail(422,'Invalid selection.'); return $v; }