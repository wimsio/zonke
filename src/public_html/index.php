<?php
declare(strict_types=1);
use function Zonke\{boot,checkCsrf,fail,errorPage,logFailure};
ini_set('display_errors','0');
$private=realpath(dirname(__DIR__).'/zonke-app');
$doc=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
if(!$private||!$doc||$private===$doc||str_starts_with($private,$doc.DIRECTORY_SEPARATOR)||!is_file($private.'/app/bootstrap.php')){http_response_code(503);echo 'Private application missing or not outside the web root. See the clean installation guide.';exit;}
require $private.'/app/bootstrap.php';
try {
    if(is_file($private.'/storage/security/maintenance.enable')) fail(503,'Maintenance in progress. Please return later.');
    if(!is_file($private.'/config/local.php')){http_response_code(503);echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Zonke setup required</title><h1>Zonke installation required</h1><p>Hosting operator: <a href="setup/index.php">Open protected Setup Studio</a>.</p></html>';exit;}
    boot();
    $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
    $base=rtrim((string)(parse_url(\Zonke\config()['base_url'],PHP_URL_PATH)??''),'/');
    if(!in_array($path,[$base.'/', $base.'/index.php'],true)) fail(404,'Page not found.');
    $routes=require $private.'/app/routes.php';
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    $route=$_GET['r']??'home';
    if(!is_string($route)||!preg_match('/^[a-z][a-z0-9-]{0,50}$/D',$route)) fail(404,'Page not found.');
    if(!isset($routes[$method][$route])) {
        if(isset($routes['GET'][$route])||isset($routes['POST'][$route])) fail(405,'Method not allowed.');
        fail(404,'Page not found.');
    }
    if($method==='POST') checkCsrf();
    \Zonke\schemaReady();
    \Zonke\enforceEnrollment($route);
    $routes[$method][$route]();
} catch (\Zonke\HttpError $e) { \Zonke\headers(); errorPage($e->status,$e->getMessage()); }
catch (\Throwable $e) { $ref=logFailure($e); errorPage(500,'An unexpected error occurred. Reference: '.$ref); }
