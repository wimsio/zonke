<?php
declare(strict_types=1);
namespace Zonke;
function allowedUploadTypes(): array { return ['pdf'=>'application/pdf','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','txt'=>'text/plain']; }
function safeUploadName(string $name): string {
    if(strlen($name)>255||str_contains($name,'/')||str_contains($name,'\\')||str_contains($name,"\0")||preg_match('/[\x00-\x1F\x7F]/',$name))fail(422,'Invalid attachment filename.');
    $extension=strtolower(pathinfo($name,PATHINFO_EXTENSION));if(!isset(allowedUploadTypes()[$extension]))fail(422,'Unsupported attachment extension.');
    $stem=pathinfo($name,PATHINFO_FILENAME);if($stem===''||$stem[0]==='.'||preg_match('/\.(?:php\d*|phtml|phar|cgi|pl|sh|exe|js|html?|svg|asp|jsp)(?:\.|$)/i',$stem))fail(422,'Unsafe attachment filename.');
    $stem=trim(preg_replace('/[^A-Za-z0-9._ -]/','_',$stem),'. ');if($stem==='')$stem='attachment';return substr($stem,0,150).'.'.$extension;
}
function inspectAttachment(string $path,string $name,int $max): array {
    $name=safeUploadName($name);$size=filesize($path);if($size===false||$size<1||$size>$max)fail(422,'Invalid attachment size.');
    $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));if($mime!==allowedUploadTypes()[$ext])fail(422,'Attachment extension and file content do not match.');
    if($ext==='png'||$ext==='jpg'||$ext==='jpeg'){$info=@getimagesize($path);if(!$info||($info['mime']??null)!==$mime||$info[0]<1||$info[1]<1||$info[0]>8000||$info[1]>8000||$info[0]*$info[1]>25000000)fail(422,'Invalid or oversized image.');}
    elseif($ext==='txt'){$text=file_get_contents($path);if($text===false||!preg_match('//u',$text)||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$text))fail(422,'Only valid UTF-8 text is accepted.');}
    else {$h=fopen($path,'rb');if(!$h)fail(422,'Invalid PDF.');try{$head=fread($h,8);fseek($h,-min(2048,$size),SEEK_END);$tail=stream_get_contents($h);if(!str_starts_with($head,'%PDF-')||!str_contains($tail,'%%EOF'))fail(422,'Invalid PDF structure.');}finally{fclose($h);}}
    $hash=hash_file('sha256',$path,true);if($hash===false)fail(422,'File integrity check failed.');return ['name'=>$name,'size'=>$size,'mime'=>$mime,'hash'=>$hash];
}
function privateDirectory(): string {
    $configured=config()['private_storage_path'];$dir=$configured!==''?$configured:ROOT.'/storage/private';
    if(!str_starts_with($dir,'/')||is_link($dir))fail(503,'Private storage must be an absolute non-symlink directory.');
    $path=realpath($dir);$doc=PHP_SAPI!=='cli'&&!empty($_SERVER['DOCUMENT_ROOT'])?realpath($_SERVER['DOCUMENT_ROOT']):false;
    if(!$path||!is_dir($path)||!is_writable($path)||($doc&&($path===$doc||str_starts_with($path,$doc.DIRECTORY_SEPARATOR)))||(fileperms($path)&0077)!==0)fail(503,'Private attachment storage must be outside the document root and have owner-only permissions. Configure private_storage_path in File Manager.');return $path;
}
function attachmentStorageStatus(): string {try{privateDirectory();return 'Ready';}catch(\Throwable){return 'Configure private directory outside web root';}}
function uploadField(): string {return '<label>Private attachment (PDF, PNG, JPEG, UTF-8 text)<input type="file" name="file" required accept=".pdf,.png,.jpg,.jpeg,.txt"></label>';}
function userUploadBytes(int $uid): int {return (int)one('SELECT COALESCE(SUM(byte_size),0) n FROM attachments WHERE owner_id=?',[$uid])['n']+(int)one('SELECT COALESCE(SUM(byte_size),0) n FROM message_attachments WHERE owner_id=?',[$uid])['n'];}
function privateFile(string $key): string { if(!preg_match('/^[a-f0-9]{64}$/D',$key))fail(404,'File not found.');$dir=privateDirectory();$path=$dir.'/'.$key;if(is_link($path)||!is_file($path)||realpath($path)!==$path)fail(404,'File not found.');return $path; }
// Only an explicitly configured local ClamAV Unix socket, no shell or external upload service.
function clamScan(string $path,string $socket): bool {
    if(!str_starts_with($socket,'/')||preg_match('/[\r\n\0]/',$socket))throw new \RuntimeException('Invalid scanner socket');$s=@stream_socket_client('unix://'.$socket,$errno,$error,3);if(!$s)throw new \RuntimeException('Scanner unavailable');stream_set_timeout($s,5);$deadline=microtime(true)+25;$h=fopen($path,'rb');if(!$h){fclose($s);throw new \RuntimeException('File unavailable');}
    try{socketWrite($s,"zINSTREAM\0",$deadline);while(!feof($h)){$chunk=fread($h,65536);if($chunk===false)throw new \RuntimeException('Scan read failed');if($chunk!=='')socketWrite($s,pack('N',strlen($chunk)).$chunk,$deadline);}socketWrite($s,pack('N',0),$deadline);$r='';while(!str_contains($r,"\0")&&strlen($r)<4096&&microtime(true)<$deadline){$chunk=fread($s,256);if(!$chunk)break;$r.=$chunk;}if(str_ends_with($r," OK\0"))return true;if(str_ends_with($r," FOUND\0"))return false;throw new \RuntimeException('Scanner did not complete');}finally{fclose($h);fclose($s);}
}
function scanAttachment(string $path): string { $c=config();if($c['upload_scan_mode']==='basic')return 'basic';if($c['upload_scan_mode']!=='required')fail(503,'Attachment scanner configuration invalid.');try{$ok=clamScan($path,$c['clamav_socket']);}catch(\Throwable){fail(503,'Attachment scanner unavailable. Try again later.');}if(!$ok)fail(422,'Attachment rejected by malware scanner.');return 'clean'; }
function allowedScan(?string $status,string $mode): bool { return in_array($mode,['basic','required'],true)&&($status==='clean'||($mode==='basic'&&$status==='basic'));  }
function secureUpload(): never {
    $u=user();$uid=(int)$u['id'];rate('upload',(string)$uid,15,3600);$pid=id();$p=project($pid,$u);if(!in_array($p['status'],['active','submitted','changes_requested'],true))fail(409,'Uploads are closed.');
    $f=$_FILES['file']??null;if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_string($f['name']??null)||!is_uploaded_file($f['tmp_name']))fail(422,'Upload failed. Check the server upload limits.');
    $c=config();$info=inspectAttachment($f['tmp_name'],$f['name'],min(10*1024*1024,(int)$c['max_upload_bytes']));$scan=scanAttachment($f['tmp_name']);$key=bin2hex(random_bytes(32));$path=privateDirectory().'/'.$key;$stored=false;
    try{tx(function()use($u,$uid,$pid,$info,$scan,$key,$path,$f,$c,&$stored){$p=project($pid,$u,true);if(!in_array($p['status'],['active','submitted','changes_requested'],true))fail(409,'Uploads are closed.');findOrFail(one('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]));$projectBytes=(int)one('SELECT COALESCE(SUM(byte_size),0) n FROM attachments WHERE project_id=?',[$pid])['n'];$userBytes=userUploadBytes($uid);if($projectBytes+$info['size']>(int)$c['max_project_upload_bytes']||$userBytes+$info['size']>(int)$c['max_user_upload_bytes'])fail(409,'Private storage quota reached.');
        if(file_exists($path)||!move_uploaded_file($f['tmp_name'],$path))fail(500,'Private upload storage failed.');$stored=true;if(!chmod($path,0600))fail(500,'Private upload permissions failed.');
        $aid=insert('INSERT INTO attachments(owner_id,project_id,storage_key,original_name,media_type,byte_size,sha256) VALUES (?,?,?,?,?,?,?)',[$uid,$pid,$key,$info['name'],$info['mime'],$info['size'],$info['hash']]);run('INSERT INTO attachment_checks(attachment_id,scan_status) VALUES (?,?)',[$aid,$scan]);audit('attachment_uploaded','attachment',$aid,$uid);
    });}catch(\Throwable $ex){if($stored&&is_file($path))@unlink($path);throw $ex;}flash($scan==='clean'?'Private attachment scanned and uploaded.':'Private attachment uploaded after basic validation. Malware scanning is not enabled.');go('project',['id'=>$pid]);
}
function verifiedAttachmentStream(array $a) { $path=privateFile($a['storage_key']);$h=fopen($path,'rb');if(!$h)fail(404,'File not found.');try{$stat=fstat($h);if(!$stat||$stat['size']!=(int)$a['byte_size'])fail(409,'Attachment integrity check failed.');$hash=hash_init('sha256');hash_update_stream($hash,$h);if(!hash_equals($a['sha256'],hash_final($hash,true)))fail(409,'Attachment integrity check failed.');rewind($h);return $h;}catch(\Throwable $e){fclose($h);throw $e;} }
function secureDownload(): never {
    $u=user();rate('download',(string)$u['id'],120,3600);$a=findOrFail(one('SELECT a.*,c.scan_status FROM attachments a JOIN projects p ON p.id=a.project_id LEFT JOIN attachment_checks c ON c.attachment_id=a.id WHERE a.id=? AND (p.buyer_id=? OR p.freelancer_id=?)',[id(),$u['id'],$u['id']]));if(!allowedScan($a['scan_status'],config()['upload_scan_mode']))fail(409,'Attachment is awaiting security validation.');$name=safeUploadName($a['original_name']);$h=verifiedAttachmentStream($a);session_write_close();header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="'.$name.'"');header('Content-Length: '.(int)$a['byte_size']);fpassthru($h);fclose($h);exit;
}
